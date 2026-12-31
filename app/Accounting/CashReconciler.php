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
 * Cash in hand, cheques in hand and the banks: the opening balance, what the books say, and the log of counts.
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
        return $this->inHand($this->balancesUntil($date));
    }

    /**
     * What the books say is in each bank at the end of a date.
     *
     * @return array<int, float>
     */
    public function bankBalances(CarbonInterface $date): array
    {
        $balances = $this->balancesUntil($date);

        return $this->accounts->bankAccounts()->mapWithKeys(fn (ChartAccount $bank): array => [$bank->id => $balances[$bank->id] ?? 0.0])->all();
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
     * A bank that is left out keeps the balance the books already have.
     *
     * @param  array<int, float>  $banks  balance by bank account id
     */
    public function saveOpening(CarbonInterface $date, float $cash, float $cheque, array $banks, ?string $notes, User $user): CashReconciliation
    {
        return DB::transaction(function () use ($date, $cash, $cheque, $banks, $notes, $user): CashReconciliation {
            $cashAccount = ChartAccount::query()->lockForUpdate()->findOrFail($this->accounts->activePostingAccount('cash_in_hand')->id);
            $chequeAccount = $this->accounts->activePostingAccount('cheque_on_hand');
            $previous = $this->opening();
            $journal = $previous?->journalEntry;
            $this->assertDateOpen($date);
            if ($journal) {
                $this->assertDateOpen($journal->entry_date);
            }

            // A bank that is switched off is not on the form any more; its opening balance stays.
            $listedIds = $this->accounts->bankAccounts()->pluck('id')->all();
            $banks += array_map(floatval(...), array_diff_key($previous?->countedBanks() ?? [], array_flip($listedIds)));

            $before = $this->balances(fn ($query) => $query->whereDate('entry_date', '<', $date->toDateString())
                ->when($journal, fn ($query) => $query->whereKeyNot($journal->id)));
            $capital = $this->accounts->activePostingAccount('owner_capital');
            $lines = ChartAccount::query()->whereKey([$cashAccount->id, $chequeAccount->id, ...array_keys($banks)])->orderByCode()->get()->toBase()
                ->flatMap(function (ChartAccount $account) use ($capital, $before, $cashAccount, $chequeAccount, $cash, $cheque, $banks): array {
                    $opening = match ($account->id) {
                        $cashAccount->id => $cash,
                        $chequeAccount->id => $cheque,
                        default => $banks[$account->id],
                    };
                    $amount = round($opening - ($before[$account->id] ?? 0.0), 2);
                    if ($amount === 0.0) {
                        return [];
                    }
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
                    'description' => 'Cash, cheques and bank opening balance',
                    'posted_at' => now(),
                ])->save();
                $journal->lines()->delete();
                $journal->lines()->createMany($lines->all());
            }

            return $this->log($date, $before, $cash, $cheque, $banks, $notes, $user, ['is_opening' => true, 'journal_entry_id' => $journal?->id]);
        });
    }

    /**
     * Writes one count into the log. A difference is only noted; it never changes the books.
     *
     * @param  array<int, float>  $banks  balance by bank account id; a bank left out was not checked
     */
    public function record(CarbonInterface $date, float $cash, float $cheque, array $banks, ?string $notes, User $user): CashReconciliation
    {
        return $this->log($date, $this->balancesUntil($date), $cash, $cheque, $banks, $notes, $user);
    }

    /**
     * @param  array<int, float>  $books
     * @param  array<int, float>  $banks
     * @param  array<string, mixed>  $values
     */
    private function log(CarbonInterface $date, array $books, float $cash, float $cheque, array $banks, ?string $notes, User $user, array $values = []): CashReconciliation
    {
        $inHand = $this->inHand($books);
        $names = ChartAccount::query()->whereKey(array_keys($banks))->orderByCode()->get()->pluck('name', 'id');

        return CashReconciliation::query()->create([
            'reconciled_on' => $date->toDateString(),
            'is_opening' => false,
            'system_cash' => $inHand['cash'],
            'counted_cash' => $cash,
            'system_cheque' => $inHand['cheque'],
            'counted_cheque' => $cheque,
            // The name is kept too, so the log reads the same after a bank is renamed.
            'banks' => $names->isEmpty() ? null : $names->map(fn (string $name, int $id): array => [
                'id' => $id, 'name' => $name, 'system' => $books[$id] ?? 0.0, 'counted' => $banks[$id],
            ])->values()->all(),
            'notes' => $notes,
            'user_id' => $user->id,
            ...$values,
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
     * @return array<int, float>
     */
    private function balancesUntil(CarbonInterface $date): array
    {
        return $this->balances(fn ($journal) => $journal->whereDate('entry_date', '<=', $date->toDateString()));
    }

    /**
     * @param  callable  $journals  limits the journal entries that are counted
     * @return array<int, float> Balance of cash, cheques and every account beside them, by account id.
     */
    private function balances(callable $journals): array
    {
        $accounts = $this->handAccounts();
        $accountIds = ChartAccount::query()->whereIn('id', $accounts->pluck('id'))
            ->orWhereIn('parent_id', $accounts->pluck('parent_id')->filter())->pluck('id');

        return JournalLine::totalsByAccount(JournalLine::query()->whereIn('chart_account_id', $accountIds)->whereHas('journalEntry', $journals))
            ->map(fn (JournalLine $total): float => round((float) $total->debit_total - (float) $total->credit_total, 2))->all();
    }

    /**
     * @param  array<int, float>  $balances
     * @return array{cash: float, cheque: float}
     */
    private function inHand(array $balances): array
    {
        $accounts = $this->handAccounts();

        return [
            'cash' => $balances[$accounts->get('cash_in_hand')?->id] ?? 0.0,
            'cheque' => $balances[$accounts->get('cheque_on_hand')?->id] ?? 0.0,
        ];
    }
}
