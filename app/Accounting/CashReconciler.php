<?php

namespace App\Accounting;

use App\Models\BusinessEntry;
use App\Models\CashReconciliation;
use App\Models\ChartAccount;
use App\Models\JournalEntry;
use App\Models\JournalLine;
use App\Models\User;
use Carbon\CarbonInterface;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Cash in hand and cheques in hand: the opening balance, what the books say, and the log of counts.
 */
class CashReconciler
{
    /**
     * Entry pages that move Cash in Hand or Cheques on Hand once they are posted.
     */
    private const CASH_PAGES = ['cash-payment', 'cash-receipt', 'cash-detail', 'capital-tracking', 'business-expenses', 'home-expenses', 'drawings'];

    public function __construct(
        private ChartAccountService $accounts,
        private YearEndProfitDistributionService $yearEnd,
    ) {}

    /**
     * The opening balance in use. Older ones stay in the log.
     */
    public function opening(): ?CashReconciliation
    {
        return CashReconciliation::query()->where('is_opening', true)->latest('id')->first();
    }

    /**
     * @return Collection<string, ChartAccount> Keyed by posting role.
     */
    public function handAccounts(): Collection
    {
        return ChartAccount::query()->whereIn('posting_role', ['cash_in_hand', 'cheque_on_hand'])->get()->toBase()->keyBy('posting_role');
    }

    /**
     * What the books say is in hand at the end of a date, from posted entries only.
     *
     * @return array{cash: float, cheque: float}
     */
    public function bookBalances(CarbonInterface $date): array
    {
        return $this->balances(fn ($journal) => $journal->whereDate('entry_date', '<=', $date->toDateString()));
    }

    /**
     * Cash entries up to a date that are not posted yet, so they are missing from the book balance.
     *
     * @return Collection<int, BusinessEntry>
     */
    public function unpostedEntries(CarbonInterface $date): Collection
    {
        return BusinessEntry::query()->whereIn('page', self::CASH_PAGES)->where('posted', false)
            ->whereDate('entry_date', '<=', $date->toDateString())->orderBy('entry_date')->get(['id', 'entry_date'])->toBase();
    }

    /**
     * Makes the books start the given day with the typed amounts. The difference with what the books
     * had before that day goes against Owner Capital, the same as a party's opening balance.
     */
    public function saveOpening(CarbonInterface $date, float $cash, float $cheque, ?string $notes, User $user): CashReconciliation
    {
        return DB::transaction(function () use ($date, $cash, $cheque, $notes, $user): CashReconciliation {
            $cashAccount = ChartAccount::query()->lockForUpdate()->findOrFail($this->accounts->activePostingAccount('cash_in_hand')->id);
            $chequeAccount = $this->accounts->activePostingAccount('cheque_on_hand');
            $previous = $this->opening();
            $journal = $previous?->journalEntry;
            $this->assertDateOpen($date);
            if ($journal) {
                $this->assertDateOpen($journal->entry_date);
            }

            $before = $this->balances(fn ($query) => $query->whereDate('entry_date', '<', $date->toDateString())
                ->when($journal, fn ($query) => $query->whereKeyNot($journal->id)));
            $capital = $this->accounts->activePostingAccount('owner_capital');
            $lines = collect([[$cashAccount, round($cash - $before['cash'], 2)], [$chequeAccount, round($cheque - $before['cheque'], 2)]])
                ->filter(fn (array $change): bool => $change[1] !== 0.0)
                ->flatMap(function (array $change) use ($capital): array {
                    [$account, $amount] = $change;
                    [$debit, $credit] = [max(0, $amount), max(0, -$amount)];

                    return [
                        ['chart_account_id' => $account->id, 'description' => 'Opening balance', 'debit' => $debit, 'credit' => $credit],
                        ['chart_account_id' => $capital->id, 'description' => 'Opening balance offset · '.$account->name, 'debit' => $credit, 'credit' => $debit],
                    ];
                });

            $previous?->update(['journal_entry_id' => null]);
            if ($lines->isEmpty()) {
                $journal?->delete();
                $journal = null;
            } else {
                $journal ??= new JournalEntry;
                $journal->fill([
                    'entry_date' => $date->toDateString(),
                    'reference' => 'OPENING-CASH',
                    'description' => 'Cash and cheques in hand opening balance',
                    'posted_at' => now(),
                ])->save();
                $journal->lines()->delete();
                $journal->lines()->createMany($lines->all());
            }

            return CashReconciliation::query()->create([
                'reconciled_on' => $date->toDateString(),
                'is_opening' => true,
                'system_cash' => $before['cash'],
                'counted_cash' => $cash,
                'system_cheque' => $before['cheque'],
                'counted_cheque' => $cheque,
                'notes' => $notes,
                'user_id' => $user->id,
                'journal_entry_id' => $journal?->id,
            ]);
        });
    }

    /**
     * Writes one count into the log. A difference is only noted; it never changes the books.
     *
     * @param  array{counted_cash?: float, counted_cheque?: float, counted_total?: float}  $counted  cash and cheques, or one total
     */
    public function record(CarbonInterface $date, array $counted, ?string $notes, User $user): CashReconciliation
    {
        $books = $this->bookBalances($date);

        return CashReconciliation::query()->create([
            'reconciled_on' => $date->toDateString(),
            'is_opening' => false,
            'system_cash' => $books['cash'],
            'system_cheque' => $books['cheque'],
            ...$counted,
            'notes' => $notes,
            'user_id' => $user->id,
        ]);
    }

    private function assertDateOpen(CarbonInterface $date): void
    {
        try {
            $this->yearEnd->assertDateOpen($date);
        } catch (ValidationException) {
            throw ValidationException::withMessages([
                'reconciled_on' => $date->format('d/m/Y').' is in a closed year. Choose a later date, or reopen that year first.',
            ]);
        }
    }

    /**
     * @param  callable  $journals  limits the journal entries that are counted
     * @return array{cash: float, cheque: float}
     */
    private function balances(callable $journals): array
    {
        $accounts = $this->handAccounts();
        $totals = JournalLine::totalsByAccount(JournalLine::query()
            ->whereIn('chart_account_id', $accounts->pluck('id'))->whereHas('journalEntry', $journals));
        $balance = function (string $role) use ($accounts, $totals): float {
            $total = $totals->get($accounts->get($role)?->id);

            return round((float) $total?->debit_total - (float) $total?->credit_total, 2);
        };

        return ['cash' => $balance('cash_in_hand'), 'cheque' => $balance('cheque_on_hand')];
    }
}
