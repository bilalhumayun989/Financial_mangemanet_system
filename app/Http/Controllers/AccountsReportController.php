<?php

namespace App\Http\Controllers;

use App\Accounting\AccountCodeBlocks;
use App\Accounting\BusinessEntryRemover;
use App\Accounting\ChartAccountService;
use App\Accounting\JournalPostingService;
use App\Accounting\PartyBalances;
use App\Accounting\YearEndProfitDistributionService;
use App\Models\BusinessEntry;
use App\Models\ChartAccount;
use App\Models\JournalLine;
use App\Models\Party;
use App\Models\YarnQuality;
use Carbon\CarbonInterface;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class AccountsReportController extends Controller
{
    private const REPORTS = [
        'income-statement' => 'Income Statement',
        'balance-sheet' => 'Balance Sheet',
        'asset-management' => 'Asset Management',
        'chart-of-accounts' => 'Chart of A/C',
        'account-index' => 'Account Index',
        'trial-balance' => 'Trial Balance',
        'ledger-summary' => 'Ledger Summary',
        'selected-ledger' => 'Main Ledger',
        'selected-ledger-cash-flow' => 'Main Ledger (Cash Flow Only)',
        'expense-ledger' => 'Expense Ledger',
        'day-book' => 'Day Book',
        'stock-report' => 'Stock Report',
        'not-lifted-dos-setup' => 'Not Lifted D.O’s (Set)',
        'stock-not-lifted' => 'Stock Not Lifted (Report)',
        'daily-sale-paper' => 'Daily Sale Paper',
        'purchase-paper' => 'Purchase Paper',
        'invoice-report' => 'Invoice Report',
        'cash-payment-report' => 'Cash Payment Report',
        'cash-receipt-report' => 'Cash Receipt Report',
        'recovery-report' => 'Recovery Report',
        'total-receivable' => 'Total Receivable',
        'total-payable' => 'Total Payable',
        'monthly-brokerage' => 'Monthly Brokerage',
    ];

    /**
     * Everything that can wait in the Day Book.
     */
    public const DAY_BOOK_PAGES = [
        'cash-payment' => 'Cash Payment', 'cash-receipt' => 'Cash Receipt', 'cash-detail' => 'Cash Detail',
        'purchase-contract' => 'Purchase Contract', 'purchase-voucher' => 'Purchase Voucher',
        'sale-contract' => 'Sale Contract', 'sale-voucher' => 'Sale Voucher', 'delivery-order' => 'Delivery Order',
        'capital-tracking' => 'Capital Tracking', 'business-expenses' => 'Business Expense', 'home-expenses' => 'Home Expenses',
        'journal-voucher' => 'Journal Voucher',
    ];

    /**
     * The qualities a typed SKU or name means: exactly that one, or else every SKU that starts with it
     * and every name that contains it. A full SKU that is not in stock finds nothing.
     *
     * @param  Collection<int, array{type: string, code: string}>  $qualities
     * @return Collection<int, string>
     */
    private function matchingQualities(Collection $qualities, string $search): Collection
    {
        $search = mb_strtolower($search);
        $exact = $qualities->filter(fn (array $quality): bool => in_array($search, [mb_strtolower($quality['type']), $quality['code']], true));
        if ($exact->isEmpty() && preg_match('/^\d{4}$/', $search) !== 1) {
            $exact = $qualities->filter(fn (array $quality): bool => str_starts_with($quality['code'], $search) || str_contains(mb_strtolower($quality['type']), $search));
        }

        return $exact->pluck('type')->values();
    }

    /**
     * Post, unpost, complete or delete every ticked Day Book entry. Each entry stands alone: one that
     * cannot be changed is reported and the others still go through.
     */
    public function updateSelectedDayBookEntries(Request $request, JournalPostingService $posting, BusinessEntryRemover $remover): RedirectResponse
    {
        $data = $request->validate([
            'action' => ['required', 'in:post,unpost,complete,delete'],
            'entries' => ['required', 'string', 'regex:/^\d+(,\d+)*$/'],
        ], ['entries.*' => 'Tick at least one entry first.']);
        $entries = BusinessEntry::query()
            ->whereIn('page', [...array_keys(self::DAY_BOOK_PAGES), 'drawings'])
            ->whereIn('id', explode(',', $data['entries']))
            ->orderBy('entry_date')->orderBy('id')->get();

        $done = 0;
        $waitingDos = 0;
        $problems = [];
        foreach ($entries as $entry) {
            try {
                DB::transaction(function () use ($entry, $data, $posting, $remover): void {
                    $lockedEntry = BusinessEntry::query()->lockForUpdate()->find($entry->id);
                    if (! $lockedEntry) {
                        // Another line of the same cash voucher already deleted it.
                        return;
                    }

                    match ($data['action']) {
                        'post' => $this->setPosted($lockedEntry, true, $posting),
                        'unpost' => $this->setPosted($lockedEntry, false, $posting),
                        'complete' => $this->completeWork($lockedEntry, $posting),
                        'delete' => $remover->remove($lockedEntry),
                    };
                });
                $done++;
                $waitingDos += $data['action'] === 'post' && $this->isSaleDispatch($entry) && ! $entry->confirmed_at ? 1 : 0;
            } catch (ValidationException $exception) {
                $label = $entry->voucher_number ?: $entry->delivery_order_number ?: $entry->reference ?: $entry->description;
                $problems[] = $label.': '.collect($exception->errors())->flatten()->implode(' ');
            }
        }

        $response = redirect()->back();
        if ($done > 0) {
            $verb = ['post' => 'posted', 'unpost' => 'unposted', 'complete' => 'marked work complete', 'delete' => 'deleted'][$data['action']];
            $response->with('success', $done.' '.str('entry')->plural($done)." {$verb}."
                .($waitingDos ? " {$waitingDos} ".str('D.O.')->append($waitingDos > 1 ? 's' : '').' now '.($waitingDos > 1 ? 'wait' : 'waits').' on the Dashboard for confirmation.' : ''));
        }

        return $problems === [] ? $response : $response->withErrors($problems);
    }

    private function setPosted(BusinessEntry $entry, bool $isPosted, JournalPostingService $posting): void
    {
        if ($this->isSaleDispatch($entry) && $entry->confirmed_at) {
            throw ValidationException::withMessages(['posted' => 'A confirmed D.O. cannot be unposted.']);
        }

        DB::transaction(function () use ($entry, $isPosted, $posting): void {
            $entry->update(['posted' => $isPosted]);
            $posting->sync($entry->fresh());
        });
    }

    private function completeWork(BusinessEntry $entry, JournalPostingService $posting): void
    {
        if (! $this->isSaleDispatch($entry) || ! $entry->confirmed_at) {
            throw ValidationException::withMessages(['lifted' => 'Confirm this D.O. on the Dashboard before marking its work complete.']);
        }

        DB::transaction(function () use ($entry, $posting): void {
            if (! $entry->lifted) {
                $entry->update(['lifted' => true]);
            }
            $posting->sync($entry->fresh());
        });
    }

    public function toggleDayBookPosted(BusinessEntry $entry, JournalPostingService $posting): RedirectResponse
    {
        $isPosted = ! $entry->posted;
        $this->setPosted($entry, $isPosted, $posting);

        if ($this->isSaleDispatch($entry)) {
            return redirect()->back()->with('success', $isPosted
                ? 'D.O. posted. Confirm it from the Dashboard to book the sale.'
                : 'D.O. unposted and removed from the Dashboard confirmation list.');
        }

        return redirect()->back()->with('success', $isPosted ? 'Entry marked as posted.' : 'Entry marked as unposted.');
    }

    public function confirmDayBookEntry(Request $request, BusinessEntry $entry, JournalPostingService $posting, PartyBalances $balances): RedirectResponse
    {
        abort_unless($this->isSaleDispatch($entry), 404);
        $validated = $request->validate([
            'override_pin' => ['nullable', 'string', 'max:255'],
        ]);

        $result = DB::transaction(function () use ($entry, $validated, $posting, $balances): array {
            $lockedEntry = BusinessEntry::query()->lockForUpdate()->findOrFail($entry->id);
            if ($lockedEntry->confirmed_at) {
                return ['already_confirmed' => true];
            }
            if (! $lockedEntry->posted) {
                return ['error' => 'Post this D.O. in the Day Book first, then confirm it from the Dashboard.'];
            }
            $contractError = $this->contractOverIssueError($lockedEntry);
            if ($contractError) {
                return ['error' => $contractError];
            }

            $party = Party::query()->lockForUpdate()->findOrFail($lockedEntry->party_id);
            $balance = $balances->creditUsed($party);
            $balanceAfterConfirmation = round($balance + (float) $lockedEntry->amount, 2);
            $creditLimit = (float) $party->credit_limit;
            $overLimit = $creditLimit > 0 && $balanceAfterConfirmation > $creditLimit;
            $configuredPin = trim((string) config('app.sale_do_override_pin'));
            $providedPin = (string) ($validated['override_pin'] ?? '');
            $authorizedOverride = $configuredPin !== '' && $providedPin !== '' && hash_equals($configuredPin, $providedPin);

            if ($overLimit && ! $authorizedOverride) {
                $warning = 'Buyer A/C balance is Rs '.number_format($balance, 2)
                    .' and this D.O. would raise it to Rs '.number_format($balanceAfterConfirmation, 2)
                    .', above the Rs '.number_format($creditLimit, 2).' credit limit.';
                if ($configuredPin === '') {
                    $warning .= ' Receive a payment or raise the credit limit in Add Party, then confirm again.';
                } elseif ($providedPin !== '') {
                    $warning .= ' The override PIN was not accepted.';
                } else {
                    $warning .= ' Enter an authorized override PIN to continue.';
                }

                return ['warning' => $warning];
            }

            $lockedEntry->update([
                'confirmed_at' => now(),
                'confirmation_override' => $overLimit,
                'confirmation_warning' => $overLimit
                    ? 'Credit limit exceeded: balance Rs '.number_format($balance, 2)
                        .' + D.O. Rs '.number_format((float) $lockedEntry->amount, 2)
                        .' exceeds limit Rs '.number_format($creditLimit, 2).'.'
                    : null,
                'posted' => true,
            ]);
            $posting->sync($lockedEntry->fresh());

            return ['confirmed' => true, 'overridden' => $overLimit];
        });

        if (isset($result['error'])) {
            return redirect()->back()->withErrors(['quantity' => $result['error']]);
        }

        if (isset($result['warning'])) {
            return redirect()->back()
                ->with('confirmation_warning', $result['warning'])
                ->with('confirmation_warning_entry', $entry->id);
        }

        if ($result['already_confirmed'] ?? false) {
            return redirect()->back()->with('success', 'This D.O. is already approved.');
        }

        $label = $entry->delivery_order_number ?: $entry->voucher_number ?: 'D.O.';

        return redirect()->back()->with('success', $result['overridden']
            ? "{$label} confirmed with an authorized credit-limit override. The sale is booked and the D.O. is locked."
            : "{$label} confirmed. The sale is booked and the D.O. is locked.");
    }

    public function completeDayBookEntry(BusinessEntry $entry, JournalPostingService $posting): RedirectResponse
    {
        abort_unless($this->isSaleDispatch($entry), 404);
        $this->completeWork($entry, $posting);

        return redirect()->back()->with('success', 'D.O. work marked complete; the stock dispatch and brokerage reports can now include it.');
    }

    public function show(Request $request, string $report, AccountCodeBlocks $blocks, PartyBalances $balances): View
    {
        abort_unless(isset(self::REPORTS[$report]), 404);
        if ($report === 'expense-ledger') {
            return $this->expenseLedger($request);
        }

        $from = $request->date('from');
        $to = $request->date('to');
        if (in_array($report, ['selected-ledger', 'selected-ledger-cash-flow'], true)) {
            $this->openAccountLedger($request);
            $from ??= now()->subYear()->endOfYear();
            $to ??= now();
            if ($from->gt($to)) {
                $from = $to->copy()->startOfYear();
            }
        }
        $allParties = Party::with(['brokerAccount', 'chartAccount.parent'])->orderBy('type')->orderBy('name')->get();
        $parties = $allParties->whereNull('chart_account_id')->values();
        $startCode = max(1000, (int) $request->query('start_code', 1000));
        $lastCode = $report === 'chart-of-accounts' ? $blocks->nextBlock() - 1 : 99999;
        $endCode = min($lastCode, max($startCode, (int) $request->query('end_code', $lastCode)));
        $chartPreview = $request->boolean('preview');
        if ($report === 'chart-of-accounts') {
            $accounts = ChartAccount::query()
                ->with(['parent', 'parent.parent', 'party'])
                ->withCount(['children', 'journalLines'])
                ->whereDoesntHave('party', fn ($query) => $query
                    ->where('legacy_account_code', 'like', 'DEMO-%')
                    ->orWhere('name', 'like', '%(Seed)%')
                    ->orWhere('notes', 'like', '%Seed dataset%'))
                ->when($chartPreview, fn ($query) => $query
                    ->whereRaw('code + 0 >= ?', [$startCode])
                    ->whereRaw('code + 0 <= ?', [$endCode]))
                ->orderByCode()
                ->get();
            $lineTotals = JournalLine::totalsByAccount(JournalLine::query()->whereIn('chart_account_id', $accounts->modelKeys()));
            $accounts->each(fn (ChartAccount $account) => $account
                ->setAttribute('debit_total', $lineTotals->get($account->id)?->debit_total)
                ->setAttribute('credit_total', $lineTotals->get($account->id)?->credit_total));

            $groups = ChartAccount::query()->whereNull('parent_id')->orderByCode()->get();
            $usedCodes = $blocks->usedCodes();

            return view('reports.chart-of-accounts', [
                'accounts' => $accounts,
                'parents' => $groups->reject(fn (ChartAccount $group): bool => $group->party_type !== null)->values(),
                'groupInfo' => $groups->mapWithKeys(fn (ChartAccount $group): array => [$group->id => [
                    'ranges' => $blocks->describe($group),
                    'next' => $blocks->peekNextCode($group, $usedCodes),
                ]]),
                'nextGroupCode' => (string) $blocks->nextBlock(),
                'lastCode' => $lastCode,
                'categories' => ChartAccount::CATEGORIES,
                'postingRoles' => ChartAccount::POSTING_ROLES,
                'partyTypes' => ChartAccount::PARTY_TYPES,
                'startCode' => $startCode,
                'endCode' => $endCode,
                'chartPreview' => $chartPreview,
            ]);
        }
        if (in_array($report, ['trial-balance', 'income-statement', 'balance-sheet', 'asset-management'], true)) {
            return $this->journalFinancialReport($request, $report);
        }
        $entriesQuery = BusinessEntry::with(['party', 'broker'])
            ->where(fn ($query) => $query->where('page', '!=', 'sale-voucher')->orWhereNotNull('confirmed_at'))
            ->when($from, fn ($q) => $q->whereDate('entry_date', '>=', $from->toDateString()))
            ->when($to, fn ($q) => $q->whereDate('entry_date', '<=', $to->toDateString()));
        $entries = $report === 'day-book' ? collect() : (clone $entriesQuery)->latest('entry_date')->latest()->get();
        if ($report === 'day-book') {
            $transaction = (string) $request->query('transaction', '*');
            $voucherFrom = max(0, (int) $request->query('voucher_from', 1));
            $voucherTo = max($voucherFrom, (int) $request->query('voucher_to', 99999));
            $posted = in_array($request->query('posted'), ['yes', 'no'], true) ? $request->query('posted') : 'no';
            $transactionOptions = self::DAY_BOOK_PAGES;
            $matching = BusinessEntry::query()
                ->whereIn('page', [...array_keys($transactionOptions), 'drawings'])
                ->when($transaction !== '*', fn ($q) => $transaction === 'home-expenses'
                    ? $q->whereIn('page', ['home-expenses', 'drawings'])
                    : $q->where('page', $transaction))
                ->where('posted', $posted === 'yes');
            // Without chosen dates, cover every waiting entry so nothing old is missed.
            $waitingDates = $posted === 'no' ? (clone $matching)->toBase()->selectRaw('MIN(entry_date) as first, MAX(entry_date) as last')->first() : null;
            $firstWaiting = Carbon::parse($waitingDates?->first ?? now())->min(now())->startOfDay();
            $lastWaiting = Carbon::parse($waitingDates?->last ?? now())->max(now())->endOfDay();
            $from ??= $firstWaiting;
            $to ??= $lastWaiting;
            $usesVoucherRange = $voucherFrom > 1 || $voucherTo < 99999;
            $dayEntries = (clone $matching)->with(['party', 'broker'])
                ->whereDate('entry_date', '>=', $from->toDateString())
                ->whereDate('entry_date', '<=', $to->toDateString())
                ->orderBy('entry_date')->orderBy('id')->get()
                ->filter(function ($entry) use ($voucherFrom, $voucherTo, $usesVoucherRange) {
                    if (! $usesVoucherRange) {
                        return true;
                    }
                    $identifier = (string) ($entry->voucher_number ?: $entry->delivery_order_number ?: $entry->reference ?: '');
                    if (! preg_match('/(\\d+)\\s*$/', $identifier, $match)) {
                        return true;
                    }
                    $number = (int) $match[1];

                    return $number >= $voucherFrom && $number <= $voucherTo;
                })->values();

            $waitingOutside = $posted === 'no' ? (clone $matching)->count() - $dayEntries->count() : 0;

            return view('reports.day-book', ['waitingOutside' => $waitingOutside, 'firstWaiting' => $firstWaiting, 'lastWaiting' => $lastWaiting, 'title' => self::REPORTS[$report], 'from' => $from, 'to' => $to, 'transaction' => $transaction, 'transactionOptions' => $transactionOptions, 'voucherFrom' => $voucherFrom, 'voucherTo' => $voucherTo, 'posted' => $posted, 'dayEntries' => $dayEntries, 'preview' => $request->boolean('preview'), 'overridePinConfigured' => filled(config('app.sale_do_override_pin'))]);
        }
        if (in_array($report, ['stock-report', 'not-lifted-dos-setup', 'stock-not-lifted'], true)) {
            $upTo = $to ?? $request->date('up_to') ?? now();
            $stockFrom = $report === 'stock-report' ? $from : null;
            if ($stockFrom?->gt($upTo)) {
                [$stockFrom, $upTo] = [$upTo, $stockFrom];
            }
            $beforePeriod = fn (BusinessEntry $entry): bool => $stockFrom !== null && $entry->entry_date->lt($stockFrom->copy()->startOfDay());
            $lifted = in_array($request->query('lifted'), ['yes', 'no'], true) ? $request->query('lifted') : 'all';
            if ($report !== 'stock-report') {
                $lifted = 'no';
            }
            $showRate = $request->query('show_rate') === 'yes';
            $qualityQuery = $request->query('quality', '');
            $qualitySearch = is_string($qualityQuery) ? trim($qualityQuery) : '';
            $movements = BusinessEntry::whereIn('page', ['purchase-voucher', 'sale-voucher', 'delivery-order'])
                ->where(fn ($query) => $query->where('page', 'purchase-voucher')->orWhere(fn ($sale) => $sale->whereIn('page', ['sale-voucher', 'delivery-order'])->where('lifted', true)))
                ->where(fn ($query) => $query->where('page', '!=', 'delivery-order')->orWhereNotNull('contract_number'))
                ->ownTrade()->whereDate('entry_date', '<=', $upTo->toDateString())->with('party')->orderBy('id')->get();
            $movementGroups = $movements->groupBy(fn ($entry) => $entry->reference ? 'ref:'.$entry->reference : 'entry:'.$entry->id);
            $stockRows = $movementGroups->map(function ($group) {
                $entry = $group->first(fn ($row) => $row->page === 'delivery-order') ?? $group->first();
                $in = $entry->page === 'purchase-voucher';
                $entry->setAttribute('stock_direction', $in ? 'IN' : 'OUT');

                return $entry;
            })->values();
            $pendingDos = BusinessEntry::whereIn('page', ['delivery-order', 'sale-voucher'])->where(fn ($query) => $query->where('page', '!=', 'delivery-order')->orWhereNotNull('contract_number'))
                ->whereDate('entry_date', '<=', $upTo->toDateString())->where('lifted', false)->with(['party', 'soldToParty'])->orderBy('entry_date')->get()->unique(fn ($entry) => $entry->delivery_order_number ?: $entry->reference ?: 'entry:'.$entry->id)->values();
            $stockSummary = $stockRows->groupBy(fn ($entry) => $entry->yarn_type ?: $entry->description ?: 'Unspecified')->map(function ($rows, $type) use ($pendingDos, $beforePeriod) {
                $signedBags = fn ($row) => ($row->stock_direction === 'IN' ? 1 : -1) * (float) $row->quantity;
                $inStock = (float) $rows->sum($signedBags);
                [$earlierRows, $periodRows] = $rows->partition($beforePeriod);
                $incomingQty = (float) $rows->filter(fn ($row) => $row->stock_direction === 'IN')->sum('quantity');
                $incomingValue = (float) $rows->filter(fn ($row) => $row->stock_direction === 'IN')->sum(fn ($row) => (float) $row->amount - (float) $row->sales_tax);
                $avgRate = $incomingQty > 0 ? $incomingValue / $incomingQty : 0;
                $notLifted = (float) $pendingDos->filter(fn ($entry) => ! $entry->lifted && ($entry->yarn_type ?: $entry->description ?: 'Unspecified') === $type)->sum('quantity');

                return ['type' => $type, 'code' => $rows->first(fn ($row) => $row->quality_code)?->quality_code ?: '—', 'opening' => (float) $earlierRows->sum($signedBags), 'bags_in' => (float) $periodRows->where('stock_direction', 'IN')->sum('quantity'), 'bags_out' => (float) $periodRows->where('stock_direction', 'OUT')->sum('quantity'), 'in_stock' => $inStock, 'not_lifted' => $notLifted, 'godown' => $inStock, 'avg_rate' => $avgRate, 'estimated_value' => $inStock * $avgRate];
            });
            // A quality whose bags never moved yet can still have D.O.s waiting to be lifted.
            $stockSummary = $stockSummary->concat($pendingDos->groupBy(fn ($entry) => $entry->yarn_type ?: $entry->description ?: 'Unspecified')
                ->reject(fn ($rows, $type): bool => $stockSummary->has($type))
                ->map(fn ($rows, $type): array => ['type' => $type, 'code' => $rows->first(fn ($row) => $row->quality_code)?->quality_code ?: '—', 'opening' => 0.0, 'bags_in' => 0.0, 'bags_out' => 0.0, 'in_stock' => 0.0, 'not_lifted' => (float) $rows->sum('quantity'), 'godown' => 0.0, 'avg_rate' => 0, 'estimated_value' => 0])->values())
                ->sortBy('type')->values();
            $stockQualities = $stockSummary->map(fn (array $row): array => ['type' => $row['type'], 'code' => $row['code']]);
            $matchedQualities = $this->matchingQualities($stockQualities, $qualitySearch);
            // A search that finds one quality opens that quality.
            $quality = $qualitySearch !== '' && $matchedQualities->count() === 1 ? $matchedQualities->first() : '';
            if ($qualitySearch !== '') {
                $stockSummary = $stockSummary->filter(fn (array $row): bool => $matchedQualities->contains($row['type']))->values();
                $pendingDos = $pendingDos->filter(fn ($entry): bool => $matchedQualities->contains($entry->yarn_type ?: $entry->description ?: 'Unspecified'))->values();
            }
            if ($lifted === 'yes') {
                $stockSummary = $stockSummary->filter(fn (array $row): bool => $row['bags_out'] > 0)->values();
            }
            $qualityRows = $quality === '' ? collect() : $stockRows
                ->filter(fn ($entry) => mb_strtolower($entry->yarn_type ?: $entry->description ?: 'Unspecified') === mb_strtolower($quality))
                ->sortBy(fn ($entry) => [$entry->entry_date->format('Y-m-d'), $entry->id])->values();
            [$earlierQualityRows, $qualityRows] = $qualityRows->partition($beforePeriod);
            $qualityOpening = (float) $earlierQualityRows->sum(fn ($entry) => ($entry->stock_direction === 'IN' ? 1 : -1) * (float) $entry->quantity);

            // D.O.s not lifted yet are listed in the history too, but their bags are still in stock.
            $qualityPendingDos = $quality === '' || $lifted !== 'all' ? collect() : $pendingDos
                ->filter(fn ($entry) => mb_strtolower($entry->yarn_type ?: $entry->description ?: 'Unspecified') === mb_strtolower($quality))
                ->each(fn ($entry) => $entry->setAttribute('stock_direction', 'PENDING'));
            $qualityRows = $qualityRows->when($lifted === 'yes', fn ($rows) => $rows->where('stock_direction', 'OUT'))
                ->concat($qualityPendingDos)
                ->sortBy(fn ($entry) => [$entry->entry_date->format('Y-m-d'), $entry->id]);

            return view('reports.stock', ['quality' => $quality, 'qualitySearch' => $qualitySearch, 'qualityRows' => $qualityRows->values(), 'qualityOpening' => $qualityOpening, 'stockFrom' => $stockFrom, 'stockQualities' => $stockQualities, 'saleContractIds' => BusinessEntry::where('page', 'sale-contract')->whereIn('contract_number', $pendingDos->pluck('contract_number')->filter())->pluck('id', 'contract_number'), 'reportKey' => $report, 'title' => self::REPORTS[$report], 'stockRows' => $stockRows, 'pendingDos' => $pendingDos, 'stockSummary' => $stockSummary, 'upTo' => $upTo, 'liftedFilter' => $lifted, 'showRate' => $showRate, 'stockPreview' => $request->boolean('preview')]);
        }
        if (in_array($report, ['daily-sale-paper', 'purchase-paper'], true)) {
            $from ??= now()->subYear()->endOfYear();
            $to ??= now();
            $quality = trim((string) $request->query('quality', ''));
            $buyerId = $request->integer('buyer_id') ?: null;
            $rate = trim((string) $request->query('rate', '%'));
            $invoice = trim((string) $request->query('invoice', ''));
            $isSalePaper = $report === 'daily-sale-paper';
            $entryPage = $isSalePaper ? 'sale-voucher' : 'purchase-voucher';
            $partyType = $isSalePaper ? 'Buyer' : 'Supplier';
            $qualities = YarnQuality::query()->where('is_active', true)->orderBy('name')->get(['name', 'sku']);
            $saleRows = BusinessEntry::where('page', $entryPage)->whereDate('entry_date', '>=', $from->toDateString())->whereDate('entry_date', '<=', $to->toDateString())
                ->when($isSalePaper, fn ($query) => $query->whereNotNull('confirmed_at'))
                ->when($quality !== '' && $quality !== '%', fn ($q) => $q->where(fn ($sub) => $sub->where('yarn_type', 'like', '%'.$quality.'%')->orWhere('quality_code', 'like', '%'.$quality.'%')))
                ->when($buyerId, fn ($q) => $q->where('party_id', $buyerId))
                ->when($rate !== '' && $rate !== '%', fn ($q) => $q->where('unit_price', 'like', '%'.$rate.'%'))
                ->when($invoice !== '' && $invoice !== '%', fn ($q) => $q->where(fn ($sub) => $sub->where('invoice_name', 'like', '%'.$invoice.'%')->orWhere('inventory_number', 'like', '%'.$invoice.'%')->orWhere('sold_to', 'like', '%'.$invoice.'%')))
                ->with(['party', 'broker'])->orderBy('entry_date')->orderBy('id')->get();
            if ($isSalePaper) {
                // A sale made against a contract takes its broker from that contract.
                $contracts = BusinessEntry::where('page', 'sale-contract')->whereNotNull('broker_id')
                    ->whereIn('contract_number', $saleRows->pluck('contract_number')->filter())->with('broker')->get()->keyBy('contract_number');
                $saleRows->each(function (BusinessEntry $entry) use ($contracts): void {
                    $contract = $contracts->get($entry->contract_number);
                    if (! $entry->broker_id && $contract) {
                        $entry->setAttribute('broker_id', $contract->broker_id);
                        $entry->setRelation('broker', $contract->broker);
                    }
                });
            }

            return view('reports.daily-sale-paper', ['title' => self::REPORTS[$report], 'partyType' => $partyType, 'parties' => $this->partiesUsedOn($allParties, [$partyType], $entryPage), 'qualities' => $qualities, 'from' => $from, 'to' => $to, 'quality' => $quality, 'buyerId' => $buyerId, 'rate' => $rate, 'invoice' => $invoice, 'invoiceFirms' => BusinessEntry::invoiceFirms(), 'saleRows' => $saleRows, 'preview' => $request->boolean('preview'), 'isSalePaper' => $isSalePaper]);
        }
        if (in_array($report, ['cash-payment-report', 'cash-receipt-report'], true)) {
            return $this->cashVoucherReport($request, $report, $from, $to, $allParties);
        }
        if ($report === 'invoice-report') {
            return $this->invoiceReport($request, $from, $to, $allParties);
        }
        if ($report === 'recovery-report') {
            $asOf = $request->date('as_of') ?? now();
            $ledgerFrom = $asOf->copy()->subYear()->endOfYear();
            $status = in_array($request->query('status'), ['all', 'overdue'], true) ? $request->query('status') : 'overdue';
            $buyers = Party::where('type', 'Buyer')->orderBy('name')->get();
            $sales = BusinessEntry::where('page', 'sale-voucher')->whereNotNull('confirmed_at')->whereDate('entry_date', '<=', $asOf->toDateString())->with(['party', 'broker'])->orderBy('party_id')->orderBy('entry_date')->orderBy('id')->get();
            // Invoice Sold To owes us the purchases it took over from the supplier.
            $directPurchases = BusinessEntry::where('page', 'purchase-voucher')->directDeals()->where('posted', true)
                ->whereDate('entry_date', '<=', $asOf->toDateString())->with(['soldToParty', 'broker'])->get()
                ->each(fn (BusinessEntry $entry) => $entry->setAttribute('party_id', $entry->sold_to_party_id)->setRelation('party', $entry->soldToParty));
            $sales = $sales->toBase()->concat($directPurchases)
                ->sortBy(fn (BusinessEntry $entry): array => [$entry->party_id, $entry->entry_date->format('Y-m-d'), $entry->id])->values();
            $receipts = BusinessEntry::where('page', 'cash-receipt')->whereDate('entry_date', '<=', $asOf->toDateString())->get()->groupBy('party_id')->map(fn ($rows) => (float) $rows->sum('amount'));
            $recoveryRows = $sales->groupBy('party_id')->flatMap(function ($invoices, $partyId) use ($receipts, $asOf, $status) {
                $availableCredit = (float) ($receipts[$partyId] ?? 0);

                return $invoices->map(function ($invoice) use (&$availableCredit, $asOf) {
                    $amount = (float) $invoice->amount;
                    $applied = min($availableCredit, $amount);
                    $availableCredit -= $applied;
                    $due = $invoice->due_date ?: $invoice->entry_date;
                    $outstanding = max(0, $amount - $applied);
                    $invoice->setAttribute('recovery_due_date', $due);
                    $invoice->setAttribute('recovery_outstanding', $outstanding);
                    $invoice->setAttribute('recovery_overdue_days', max(0, (int) $due->diffInDays($asOf, false)));

                    return $invoice;
                })->filter(fn ($invoice) => $invoice->recovery_outstanding > 0 && ($status === 'all' || $invoice->recovery_due_date->lte($asOf)));
            })->sortBy(fn ($invoice) => [$invoice->party?->name, $invoice->recovery_due_date->format('Y-m-d')])->values();

            $partyBalances = $balances->upTo($asOf);

            return view('reports.recovery', ['title' => self::REPORTS[$report], 'asOf' => $asOf, 'ledgerFrom' => $ledgerFrom, 'status' => $status, 'recoveryRows' => $recoveryRows, 'buyers' => $buyers, 'recoveryTotal' => (float) $recoveryRows->sum('recovery_outstanding'), 'totalReceivable' => (float) $partyBalances->filter(fn (float $balance): bool => $balance > 0)->sum(), 'totalPayable' => abs((float) $partyBalances->filter(fn (float $balance): bool => $balance < 0)->sum()), 'preview' => $request->boolean('preview')]);
        }
        if (in_array($report, ['total-receivable', 'total-payable'], true)) {
            $asOf = $request->date('as_of') ?? now();
            $sign = $report === 'total-receivable' ? 1 : -1;
            $rows = $balances->upTo($asOf)
                ->map(fn (float $balance): float => $sign * $balance)
                ->filter(fn (float $amount): bool => $amount > 0)
                ->map(fn (float $amount, int $partyId): array => ['party' => $allParties->firstWhere('id', $partyId), 'amount' => $amount])
                ->sortBy(fn (array $row): string => mb_strtolower((string) $row['party']?->name))->values();

            return view('reports.party-balances', [
                'title' => self::REPORTS[$report],
                'isReceivable' => $sign === 1,
                'asOf' => $asOf,
                'ledgerFrom' => $asOf->copy()->subYear()->endOfYear(),
                'rows' => $rows,
                'total' => round((float) $rows->sum('amount'), 2),
            ]);
        }
        if ($report === 'monthly-brokerage') {
            $from ??= now()->startOfYear();
            $to ??= now();
            $brokerId = $request->integer('broker_id') ?: null;
            $paidFilter = in_array($request->query('paid'), ['yes', 'no', 'all'], true) ? $request->query('paid') : 'no';
            $brokers = $this->partiesUsedOn($allParties, ['Broker'], 'sale-contract', 'broker_id')
                ->merge($this->partiesUsedOn($allParties, [], 'sale-voucher', 'broker_id'))->unique('id')->sortBy('name')->values();
            $brokerageRows = $this->brokerageRows($from, $to, $brokerId, $paidFilter);

            return view('reports.monthly-brokerage', [
                'title' => self::REPORTS[$report],
                'brokers' => $brokers,
                'brokerId' => $brokerId,
                'selectedBroker' => $brokerId ? $brokers->firstWhere('id', $brokerId) : null,
                'from' => $from,
                'to' => $to,
                'paidFilter' => $paidFilter,
                'brokerageGroups' => $brokerageRows->groupBy('broker_id'),
                'brokerageCount' => $brokerageRows->count(),
                'brokerageTotal' => round((float) $brokerageRows->sum('brokerage_amount'), 2),
                'paidTotal' => round((float) $brokerageRows->sum('brokerage_paid'), 2),
                'dueTotal' => round((float) $brokerageRows->sum('brokerage_due'), 2),
                'preview' => $request->boolean('preview'),
            ]);
        }
        $partyJournalBalances = $balances->upTo($to);
        $partyRows = $parties->map(function (Party $party) use ($entries, $partyJournalBalances) {
            $partyEntries = $entries->where('party_id', $party->id);
            $sales = (float) $partyEntries->where('page', 'sale-voucher')->sum('amount');
            $purchases = (float) $partyEntries->where('page', 'purchase-voucher')->sum('amount');
            $cashIn = (float) $partyEntries->whereIn('page', ['cash-detail', 'cash-receipt'])->filter(fn ($e) => in_array($e->page, ['cash-receipt']) || in_array(strtolower((string) $e->entry_type), ['cash in', 'receipt', 'deposit'], true))->sum('amount');
            $cashOut = (float) $partyEntries->whereIn('page', ['cash-detail', 'cash-payment'])->filter(fn ($e) => in_array($e->page, ['cash-payment']) || in_array(strtolower((string) $e->entry_type), ['cash out', 'payment', 'withdrawal'], true))->sum('amount');
            $opening = (float) $party->opening_balance;
            $balance = round((float) ($partyJournalBalances[$party->id] ?? 0), 2);

            return ['party' => $party, 'opening' => $opening, 'sales' => $sales, 'purchases' => $purchases, 'cash_in' => $cashIn, 'cash_out' => $cashOut, 'balance' => $balance, 'debit' => max(0, $balance), 'credit' => max(0, -$balance)];
        });
        $trialBalanceParty = $report === 'trial-balance' && $request->filled('party_id')
            ? $parties->firstWhere('id', (int) $request->query('party_id'))
            : null;
        if ($trialBalanceParty) {
            $partyRows = $partyRows->filter(fn ($row) => $row['party']->id === $trialBalanceParty->id)->values();
        }
        $selectedParty = $request->filled('party_id') ? $parties->firstWhere('id', (int) $request->party_id) : null;
        $selectedAccount = ! $selectedParty && $request->filled('account_id')
            ? ChartAccount::query()->with(['party', 'accountParty', 'parent'])->withCount('children')->find((int) $request->query('account_id'))
            : null;

        if (in_array($report, ['selected-ledger', 'selected-ledger-cash-flow'], true)) {
            $ledgerAccounts = match (true) {
                $selectedParty !== null => ChartAccount::query()->with('party')
                    ->whereIn('party_id', array_filter([$selectedParty->id, $selectedParty->brokerAccount?->id]))->get(),
                $selectedAccount !== null => $this->accountWithDescendants($selectedAccount),
                default => collect(),
            };
            $invoicesOnly = $report === 'selected-ledger' && $selectedParty !== null && $request->boolean('invoice_only');
            [$openingBalance, $ledgerEntries] = $invoicesOnly
                ? $this->invoiceLedger($selectedParty->id, $from, $to)
                : $this->journalLedger($ledgerAccounts, $from, $to, $report === 'selected-ledger-cash-flow');

            $invoiceParty = $selectedParty ?? $selectedAccount?->party ?? $selectedAccount?->accountParty;
            $invoiceEntries = $invoiceParty && $report === 'selected-ledger' && ! $invoicesOnly
                ? $this->invoicesNamingParty($invoiceParty->id, $from, $to)
                : collect();

            return view('reports.selected-ledger', [
                'invoiceEntries' => $invoiceEntries,
                'invoiceParty' => $invoiceParty,
                'invoicesOnly' => $invoicesOnly,
                'invoicePartyIds' => $report === 'selected-ledger' ? $this->partyIdsOnInvoices(['invoice_party_id', 'sold_to_party_id']) : collect(),
                'accountOptions' => ChartAccount::query()->with(['parent', 'party'])->withCount('children')
                    ->where(fn ($query) => $query->whereNull('party_id')->when($selectedAccount, fn ($or) => $or->orWhere('id', $selectedAccount->id)))
                    ->orderByCode()->get(),
                'reportKey' => $report, 'title' => self::REPORTS[$report], 'parties' => $parties,
                'selectedParty' => $selectedParty, 'from' => $from, 'to' => $to, 'ledgerEntries' => $ledgerEntries,
                'selectedAccount' => $selectedAccount,
                'ledgerPreview' => $request->boolean('preview'), 'openingBalance' => $openingBalance,
            ]);
        }

        $cashNet = (float) $entries->whereIn('page', ['cash-detail', 'cash-payment', 'cash-receipt'])->sum(fn ($entry) => $entry->page === 'cash-payment' || in_array(strtolower((string) $entry->entry_type), ['cash out', 'payment', 'withdrawal'], true) ? -(float) $entry->amount : (float) $entry->amount);
        $ownTrade = $entries->reject(fn (BusinessEntry $entry): bool => $entry->isDirectDeal());
        $sales = (float) $ownTrade->where('page', 'sale-voucher')->sum('amount');
        $purchases = (float) $ownTrade->where('page', 'purchase-voucher')->sum('amount');
        $expenses = (float) $entries->where('page', 'expenses')->sum('amount');
        $receivables = (float) $partyRows->where('party.type', 'Buyer')->sum('debit');
        $payables = (float) $partyRows->where('party.type', 'Supplier')->sum('credit');
        $capital = (float) $entries->where('page', 'capital-tracking')->sum('amount')
            - (float) $entries->whereIn('page', ['home-expenses', 'drawings'])->sum('amount');
        $assets = (float) $entries->where('page', 'asset-management')->sum('amount');
        $stockGroups = $ownTrade->whereIn('page', ['purchase-voucher', 'sale-voucher', 'delivery-order'])
            ->filter(fn ($entry) => $entry->page === 'purchase-voucher' || $entry->lifted)
            ->filter(fn ($entry) => $entry->page !== 'delivery-order' || $entry->contract_number !== null)
            ->groupBy(fn ($entry) => $entry->reference ? 'ref:'.$entry->reference : 'entry:'.$entry->id);
        $stockQuantity = (float) $stockGroups->sum(function ($group) {
            $entry = $group->first(fn ($row) => $row->page === 'delivery-order') ?? $group->first();

            return $entry->page === 'purchase-voucher' ? (float) $entry->quantity : -(float) $entry->quantity;
        });
        $totals = ['debit' => (float) $partyRows->sum('debit'), 'credit' => (float) $partyRows->sum('credit'), 'cash' => $cashNet, 'sales' => $sales, 'purchases' => $purchases, 'expenses' => $expenses, 'net_income' => $sales - $purchases - $expenses, 'receivables' => $receivables, 'payables' => $payables, 'capital' => $capital, 'assets' => $assets, 'stock_quantity' => $stockQuantity];

        return view('reports.accounts', [
            'reportKey' => $report, 'title' => self::REPORTS[$report], 'parties' => $parties, 'partyRows' => $partyRows,
            'entries' => $entries, 'ledgerEntries' => collect(), 'selectedParty' => $selectedParty, 'from' => $from, 'to' => $to, 'totals' => $totals,
            'startCode' => $startCode, 'endCode' => $endCode, 'chartPreview' => $chartPreview, 'trialBalanceParty' => $trialBalanceParty,
        ]);
    }

    /**
     * The ledger picker lists parties and accounts together. An account ("account-<id>"), or a party
     * that only stands for an account, opens that account's own ledger. "invoice-<id>" opens only
     * the invoices of a party.
     */
    private function openAccountLedger(Request $request): void
    {
        $picked = (string) $request->query('party_id');
        if (preg_match('/^invoice-(\d+)$/', $picked, $matches)) {
            $request->merge(['party_id' => $matches[1], 'invoice_only' => 1]);

            return;
        }
        $accountId = preg_match('/^account-(\d+)$/', $picked, $matches)
            ? (int) $matches[1]
            : (ctype_digit($picked) ? Party::query()->whereKey($picked)->value('chart_account_id') : null);
        if ($accountId) {
            $request->merge(['party_id' => null, 'account_id' => $accountId]);
        }
    }

    /**
     * Every Cash Payment or Cash Receipt line for the dates, with the party, method and cheque.
     *
     * @param  Collection<int, Party>  $parties
     */
    private function cashVoucherReport(Request $request, string $report, ?CarbonInterface $from, ?CarbonInterface $to, Collection $parties): View
    {
        $isPayment = $report === 'cash-payment-report';
        $from ??= now()->startOfYear();
        $to ??= now();
        if ($from->gt($to)) {
            [$from, $to] = [$to, $from];
        }
        $methods = ['Cash' => 'cash_in_hand', 'Cheque' => 'cheque_on_hand', 'Bank' => 'cash_at_bank'];
        $method = array_key_exists((string) $request->query('method'), $methods) ? $request->query('method') : '';
        $posted = in_array($request->query('posted'), ['yes', 'no'], true) ? $request->query('posted') : 'all';
        $partyId = $request->integer('party_id') ?: null;
        $search = trim((string) $request->query('search', ''));
        $rows = BusinessEntry::query()->where('page', $isPayment ? 'cash-payment' : 'cash-receipt')
            ->whereDate('entry_date', '>=', $from->toDateString())
            ->whereDate('entry_date', '<=', $to->toDateString())
            ->when($partyId, fn ($query) => $query->where('party_id', $partyId))
            ->when($method !== '', fn ($query) => $query->where('payment_method', $method))
            ->when($posted !== 'all', fn ($query) => $query->where('posted', $posted === 'yes'))
            ->when($search !== '', fn ($query) => $query->where(fn ($sub) => $sub->where('voucher_number', 'like', '%'.$search.'%')
                ->orWhere('cheque_number', 'like', '%'.$search.'%')->orWhere('notes', 'like', '%'.$search.'%')))
            ->with(['party', 'bankAccount'])->orderBy('entry_date')->orderBy('id')->get();
        $methodLabel = fn (BusinessEntry $row): string => $row->bankAccount ? 'Bank · '.$row->bankAccount->name : ($row->payment_method ?: 'Not set');

        return view('reports.cash-vouchers', [
            'title' => self::REPORTS[$report],
            'isPayment' => $isPayment,
            'from' => $from,
            'to' => $to,
            'parties' => $this->partiesUsedOn($parties, $isPayment ? ['Supplier', 'Broker'] : ['Buyer'], $isPayment ? 'cash-payment' : 'cash-receipt')->sortBy('name')->values(),
            'partyId' => $partyId,
            'methods' => array_keys($methods),
            'method' => $method,
            'posted' => $posted,
            'search' => $search,
            'rows' => $rows,
            'methodAccountIds' => ChartAccount::query()->whereIn('posting_role', $methods)->pluck('id', 'posting_role')
                ->mapWithKeys(fn (int $id, string $role): array => [array_search($role, $methods, true) => $id]),
            'methodLabel' => $methodLabel,
            'methodTotals' => $rows->groupBy($methodLabel)
                ->map(fn (Collection $lines): float => round((float) $lines->sum('amount'), 2)),
            'total' => round((float) $rows->sum('amount'), 2),
            'preview' => $request->boolean('preview'),
        ]);
    }

    /**
     * Parties for a report filter: the usual types, plus any other party already saved on that page.
     *
     * @param  Collection<int, Party>  $parties
     * @param  list<string>  $types
     * @return Collection<int, Party>
     */
    private function partiesUsedOn(Collection $parties, array $types, string $page, string $column = 'party_id'): Collection
    {
        $usedIds = BusinessEntry::query()->where('page', $page)->whereNotNull($column)->distinct()->pluck($column);

        return $parties->filter(fn (Party $party): bool => in_array($party->type, $types, true) || $usedIds->contains($party->id))->values();
    }

    /**
     * Sale vouchers and D.O.s are approved through the Day Book confirmation
     * (credit check) instead of a plain post toggle, with or without a contract.
     */
    private function isSaleDispatch(BusinessEntry $entry): bool
    {
        return in_array($entry->page, ['sale-voucher', 'delivery-order'], true);
    }

    /**
     * Drafts only reserve contract bags once confirmed, so several drafts can be
     * saved against one contract. Re-check the remaining bags at approval time.
     */
    private function contractOverIssueError(BusinessEntry $entry): ?string
    {
        if (! $entry->contract_number) {
            return null;
        }

        $contract = BusinessEntry::query()->where('page', 'sale-contract')
            ->where('contract_number', $entry->contract_number)
            ->first();
        if (! $contract) {
            return null;
        }

        $dispatchKey = $entry->delivery_order_number ?: $entry->reference;
        $issued = (float) BusinessEntry::query()
            ->whereIn('page', ['sale-voucher', 'delivery-order'])
            ->where('contract_number', $contract->contract_number)
            ->whereNotNull('confirmed_at')
            ->where('id', '!=', $entry->id)
            ->get()
            ->reject(fn (BusinessEntry $row): bool => $dispatchKey && ($row->delivery_order_number ?: $row->reference) === $dispatchKey)
            ->unique(fn (BusinessEntry $row): string => $row->delivery_order_number ?: $row->reference ?: 'entry:'.$row->id)
            ->sum('quantity');
        $remaining = round((float) $contract->quantity - $issued, 3);
        if ((float) $entry->quantity <= $remaining + 0.0005) {
            return null;
        }

        return 'Contract '.$contract->contract_number.' has only '.number_format(max(0, $remaining), 3)
            .' bags remaining, but this D.O. issues '.number_format((float) $entry->quantity, 3)
            .' bags. Edit the D.O. quantity before confirming.';
    }

    /**
     * Brokerage earned on completed (confirmed and lifted) sale vouchers, at the contract's broker
     * and rate, or the voucher's own when it has no contract. Posted payments to each broker are applied oldest-first across all
     * brokerage earned up to the end date, so a row is only "paid" by money actually paid.
     *
     * @return Collection<int, BusinessEntry>
     */
    private function brokerageRows(CarbonInterface $from, CarbonInterface $to, ?int $brokerId, string $paidFilter): Collection
    {
        $contracts = BusinessEntry::query()->where('page', 'sale-contract')->whereNotNull('contract_number')
            ->whereNotNull('broker_id')->with('broker')->get()->keyBy('contract_number');
        $rows = BusinessEntry::query()->where('page', 'sale-voucher')->whereNotNull('confirmed_at')->where('lifted', true)
            ->where(fn ($query) => $query->whereIn('contract_number', $contracts->keys())
                ->orWhere(fn ($direct) => $direct->whereNull('contract_number')->whereNotNull('broker_id')))
            ->whereDate('entry_date', '<=', $to->toDateString())
            ->with(['party', 'broker'])->orderBy('entry_date')->orderBy('id')->get()
            ->map(function (BusinessEntry $entry) use ($contracts): BusinessEntry {
                $contract = $contracts->get($entry->contract_number);
                $rate = round((float) ($contract ?? $entry)->brokerage, 2);
                $entry->setAttribute('contract_id', $contract?->id);
                if ($contract) {
                    $entry->setAttribute('broker_id', $contract->broker_id);
                    $entry->setRelation('broker', $contract->broker);
                }
                $entry->setAttribute('brokerage_rate', $rate);
                $entry->setAttribute('brokerage_amount', round((float) $entry->quantity * $rate, 2));

                return $entry;
            })
            ->filter(fn (BusinessEntry $entry): bool => $entry->brokerage_amount > 0 && (! $brokerId || (int) $entry->broker_id === $brokerId))
            ->values();

        $paidByBroker = BusinessEntry::query()->where('page', 'cash-payment')->where('posted', true)
            ->whereIn('party_id', $rows->pluck('broker_id')->unique())
            ->whereDate('entry_date', '<=', $to->toDateString())
            ->get()->groupBy('party_id')->map(fn ($payments): float => (float) $payments->sum('amount'));
        $rows->groupBy('broker_id')->each(function (Collection $brokerRows, int|string $id) use ($paidByBroker): void {
            $remaining = (float) ($paidByBroker[$id] ?? 0);
            foreach ($brokerRows as $row) {
                $applied = round(min($remaining, (float) $row->brokerage_amount), 2);
                $remaining -= $applied;
                $row->setAttribute('brokerage_paid', $applied);
                $row->setAttribute('brokerage_due', round((float) $row->brokerage_amount - $applied, 2));
            }
        });

        return $rows
            ->filter(fn (BusinessEntry $row): bool => $row->entry_date->gte($from->copy()->startOfDay()))
            ->filter(fn (BusinessEntry $row): bool => match ($paidFilter) {
                'yes' => $row->brokerage_due <= 0,
                'no' => $row->brokerage_due > 0,
                default => true,
            })
            ->sortBy(fn (BusinessEntry $row): array => [$row->broker?->name, $row->entry_date->format('Y-m-d'), $row->id])
            ->values();
    }

    /**
     * An account together with every account below it, so a group account's ledger
     * shows the lines of all its children.
     *
     * @return Collection<int, ChartAccount>
     */
    private function accountWithDescendants(ChartAccount $account): Collection
    {
        $accounts = collect([$account]);
        $parentIds = collect([$account->id]);
        while ($parentIds->isNotEmpty()) {
            $children = ChartAccount::query()->with('party')->whereIn('parent_id', $parentIds)
                ->whereNotIn('id', $accounts->pluck('id'))->get();
            $accounts = $accounts->concat($children);
            $parentIds = $children->pluck('id');
        }

        return $accounts;
    }

    /**
     * Every purchase and sale voucher that carries an invoice, with the khata it cuts and the khata it adds to.
     *
     * @param  Collection<int, Party>  $parties
     */
    private function invoiceReport(Request $request, ?CarbonInterface $from, ?CarbonInterface $to, Collection $parties): View
    {
        $from ??= now()->startOfYear();
        $to ??= now();
        if ($from->gt($to)) {
            [$from, $to] = [$to, $from];
        }
        $type = in_array($request->query('type'), ['purchase', 'sale'], true) ? $request->query('type') : 'all';
        $party = $request->filled('party_id') ? $parties->firstWhere('id', $request->integer('party_id')) : null;
        $invoices = BusinessEntry::query()->whereIn('page', ['purchase-voucher', 'sale-voucher']);
        $partyColumns = ['party_id', 'broker_id', 'invoice_party_id', 'sold_to_party_id'];
        $rows = $invoices
            ->when($type !== 'all', fn ($query) => $query->where('page', $type.'-voucher'))
            ->where(fn ($query) => $query->whereNotNull('invoice_name')->orWhereNotNull('sold_to')->orWhereNotNull('inventory_number'))
            ->when($party, fn ($query) => $query->where(function ($named) use ($party, $partyColumns): void {
                foreach ($partyColumns as $column) {
                    $named->orWhere($column, $party->id);
                }
            }))
            ->whereDate('entry_date', '>=', $from->toDateString())->whereDate('entry_date', '<=', $to->toDateString())
            ->with(['party', 'soldToParty', 'broker'])->orderBy('entry_date')->orderBy('id')->get()
            ->each(function (BusinessEntry $entry): void {
                $entry->setAttribute('is_booked', $entry->page === 'purchase-voucher' ? $entry->posted : $entry->confirmed_at !== null);
                $this->setInvoiceSides($entry);
            });
        $booked = $rows->where('is_booked', true);

        return view('reports.invoices', [
            'title' => self::REPORTS['invoice-report'], 'from' => $from, 'to' => $to, 'type' => $type, 'party' => $party,
            'parties' => $parties->whereIn('id', $this->partyIdsOnInvoices($partyColumns))->sortBy('name')->values(), 'rows' => $rows,
            'partyDebit' => $party ? round((float) $booked->filter(fn (BusinessEntry $entry): bool => $entry->debitParty?->id === $party->id)->sum('amount'), 2) : 0.0,
            'partyCredit' => $party ? round((float) $booked->filter(fn (BusinessEntry $entry): bool => $entry->creditParty?->id === $party->id)->sum('amount'), 2) : 0.0,
            'preview' => $request->boolean('preview'),
        ]);
    }

    /**
     * The party that owes the amount of a voucher and the party it is owed to. Null is our own stock.
     */
    private function setInvoiceSides(BusinessEntry $entry): void
    {
        $isPurchase = $entry->page === 'purchase-voucher';
        $soldTo = $entry->isDirectDeal() ? $entry->soldToParty : null;
        $entry->setRelation('debitParty', $isPurchase ? $soldTo : $entry->party);
        $entry->setRelation('creditParty', $isPurchase ? $entry->party : $soldTo);
    }

    /**
     * Only the booked invoices with this party as Invoice Name or Sold To. An invoice another party
     * owes is listed with its amount but has no effect on the balance.
     *
     * @return array{0: float, 1: Collection<int, BusinessEntry>}
     */
    private function invoiceLedger(int $partyId, CarbonInterface $from, CarbonInterface $to): array
    {
        $invoices = BusinessEntry::query()
            ->where(fn ($query) => $query->where('invoice_party_id', $partyId)->orWhere('sold_to_party_id', $partyId))
            ->where(fn ($query) => $query
                ->where(fn ($purchase) => $purchase->where('page', 'purchase-voucher')->where('posted', true))
                ->orWhere(fn ($sale) => $sale->where('page', 'sale-voucher')->whereNotNull('confirmed_at')))
            ->whereDate('entry_date', '<=', $to->toDateString())
            ->with(['party', 'soldToParty'])->orderBy('entry_date')->orderBy('id')->get()
            ->each(function (BusinessEntry $entry) use ($partyId): void {
                $this->setInvoiceSides($entry);
                $entry->setAttribute('ledger_effect', round((float) $entry->amount * match ($partyId) {
                    $entry->debitParty?->id => 1,
                    $entry->creditParty?->id => -1,
                    default => 0,
                }, 2));
            });
        [$earlier, $rows] = $invoices->partition(fn (BusinessEntry $entry): bool => $entry->entry_date->lt($from->copy()->startOfDay()));

        return [round((float) $earlier->sum('ledger_effect'), 2), $rows->values()];
    }

    /**
     * Ids of the parties saved in any of the given columns of the purchase and sale vouchers.
     *
     * @param  list<string>  $columns
     * @return Collection<int, int>
     */
    private function partyIdsOnInvoices(array $columns): Collection
    {
        return collect($columns)->flatMap(fn (string $column) => BusinessEntry::query()
            ->whereIn('page', ['purchase-voucher', 'sale-voucher'])
            ->whereNotNull($column)->distinct()->pluck($column))->unique()->values();
    }

    /**
     * Posted purchases and confirmed sales whose Invoice Name is this party while others owe the
     * amount. Shown under the ledger for reference; they never change its balance. Invoices sold to
     * the party are ledger lines of their own.
     *
     * @return Collection<int, BusinessEntry>
     */
    private function invoicesNamingParty(int $partyId, ?CarbonInterface $from, ?CarbonInterface $to): Collection
    {
        return BusinessEntry::query()
            ->where('invoice_party_id', $partyId)
            ->where(fn ($query) => $query->whereNull('sold_to_party_id')->orWhere('sold_to_party_id', '!=', $partyId))
            ->where(fn ($query) => $query->whereNull('party_id')->orWhere('party_id', '!=', $partyId))
            ->where(fn ($query) => $query
                ->where(fn ($purchase) => $purchase->where('page', 'purchase-voucher')->where('posted', true))
                ->orWhere(fn ($sale) => $sale->whereIn('page', ['sale-voucher', 'delivery-order'])->whereNotNull('confirmed_at')))
            ->when($from, fn ($query) => $query->whereDate('entry_date', '>=', $from->toDateString()))
            ->when($to, fn ($query) => $query->whereDate('entry_date', '<=', $to->toDateString()))
            ->with('party')->orderBy('entry_date')->orderBy('id')->get();
    }

    /**
     * Ledger lines for the given accounts (a party's main and brokerage accounts, or any
     * account), read from posted journals so the ledger always agrees with the trial balance.
     *
     * @param  Collection<int, ChartAccount>  $ledgerAccounts
     * @return array{0: float, 1: Collection<int, object>}
     */
    private function journalLedger(Collection $ledgerAccounts, ?CarbonInterface $from, ?CarbonInterface $to, bool $cashOnly): array
    {
        $accounts = $ledgerAccounts->keyBy('id');
        $lines = JournalLine::query()
            ->join('journal_entries', 'journal_entries.id', '=', 'journal_lines.journal_entry_id')
            ->leftJoin('business_entries', 'business_entries.id', '=', 'journal_entries.source_business_entry_id')
            ->leftJoin('parties as entry_parties', 'entry_parties.id', '=', 'business_entries.party_id')
            ->whereIn('journal_lines.chart_account_id', $accounts->keys())
            ->when($to, fn ($query) => $query->whereDate('journal_entries.entry_date', '<=', $to->toDateString()))
            ->orderBy('journal_entries.entry_date')
            ->orderBy('journal_entries.id')
            ->orderBy('journal_lines.id')
            ->get([
                'journal_lines.chart_account_id',
                'journal_lines.description as line_description',
                'journal_lines.debit',
                'journal_lines.credit',
                'journal_entries.entry_date as journal_date',
                'journal_entries.reference as journal_reference',
                'journal_entries.description as journal_description',
                'business_entries.id as source_entry_id',
                'business_entries.page as source_page',
                'entry_parties.id as entry_party_id',
                'entry_parties.name as entry_party_name',
                'business_entries.voucher_number as source_voucher_number',
                'business_entries.due_date as source_due_date',
            ]);

        $openingBalance = 0.0;
        $rows = collect();
        foreach ($lines as $line) {
            $effect = round((float) $line->debit - (float) $line->credit, 2);
            $date = Carbon::parse($line->journal_date);
            if ($from && $date->lt($from->copy()->startOfDay())) {
                $openingBalance += $effect;

                continue;
            }
            if ($cashOnly && ! in_array($line->source_page, ['cash-detail', 'cash-payment', 'cash-receipt', 'business-expenses'], true)) {
                continue;
            }

            $account = $accounts->get($line->chart_account_id);
            $rows->push((object) [
                'entry_date' => $date,
                'voucher_number' => $line->source_voucher_number ?: $line->journal_reference,
                'reference' => $line->journal_reference,
                'line_narration' => $line->line_description,
                'description' => $line->journal_description,
                'ledger_effect' => $effect,
                'ledger_account_id' => $account->id,
                'ledger_account_label' => $account->party
                    ? ($account->parent?->party_type === ChartAccount::BROKERAGE_LEDGER ? 'Brokerage A/C ' : 'Main A/C ').$account->code
                    : $account->code.' · '.$account->name,
                'due_date' => $line->source_due_date ? Carbon::parse($line->source_due_date) : null,
                'source_page' => $line->source_page,
                'source_entry_id' => $line->source_entry_id,
                'entry_party_id' => $line->entry_party_id,
                'entry_party_name' => $line->entry_party_name,
            ]);
        }

        return [round($openingBalance, 2), $rows];
    }

    /**
     * The ledger of one expense account, or of all of them together with a total for each.
     */
    private function expenseLedger(Request $request): View
    {
        $to = $request->date('to') ?? now();
        $from = $request->date('from') ?? $to->copy()->startOfYear();
        if ($from->gt($to)) {
            $from = $to->copy()->startOfYear();
        }

        $expenseAccounts = app(YearEndProfitDistributionService::class)->expenseAccounts();
        $selectedAccount = $expenseAccounts->firstWhere('id', (int) $request->query('account_id'));
        [$openingBalance, $ledgerEntries] = $this->journalLedger(
            $selectedAccount ? collect([$selectedAccount]) : $expenseAccounts,
            $from,
            $to,
            false,
        );

        return view('reports.expense-ledger', [
            'title' => self::REPORTS['expense-ledger'],
            'ledgerPreview' => $request->boolean('preview'),
            'from' => $from,
            'to' => $to,
            'expenseAccounts' => $expenseAccounts,
            'selectedAccount' => $selectedAccount,
            'openingBalance' => $openingBalance,
            'ledgerEntries' => $ledgerEntries,
            'totalDebit' => round((float) $ledgerEntries->where('ledger_effect', '>', 0)->sum('ledger_effect'), 2),
            'totalCredit' => round(abs((float) $ledgerEntries->where('ledger_effect', '<', 0)->sum('ledger_effect')), 2),
            'accountTotals' => $ledgerEntries->groupBy('ledger_account_id')
                ->map(fn (Collection $rows): array => [
                    'label' => $rows->first()->ledger_account_label,
                    'entries' => $rows->count(),
                    'amount' => round((float) $rows->sum('ledger_effect'), 2),
                ])->sortBy('label', SORT_NATURAL),
        ]);
    }

    private function journalFinancialReport(Request $request, string $report): View
    {
        $from = $request->date('from');
        $to = $request->date('to') ?? now();
        $balances = JournalLine::totalsByAccount(JournalLine::query()
            ->whereHas('journalEntry', function ($query) use ($from, $to, $report): void {
                if (! in_array($report, ['balance-sheet', 'asset-management'], true) && $from) {
                    $query->whereDate('entry_date', '>=', $from->toDateString());
                }
                $query->whereDate('entry_date', '<=', $to->toDateString());
            }));

        $accounts = ChartAccount::query()
            ->whereDoesntHave('children')
            ->with(['party', 'parent'])
            ->orderByCode()
            ->get()
            ->map(function (ChartAccount $account) use ($balances): ChartAccount {
                $balance = $balances->get($account->id);
                $debit = round((float) ($balance?->debit_total ?? 0), 2);
                $credit = round((float) ($balance?->credit_total ?? 0), 2);
                $account->setAttribute('report_debit', $debit);
                $account->setAttribute('report_credit', $credit);
                $account->setAttribute('report_net', round($debit - $credit, 2));

                return $account;
            });

        $trialBalanceParty = null;
        $selectedAccount = null;
        $accountOptions = collect();
        if ($report === 'trial-balance') {
            $this->openAccountLedger($request);
            $accountOptions = ChartAccount::query()->with(['parent', 'party'])->withCount('children')->orderByCode()->get();
            $trialBalanceParty = $request->filled('party_id')
                ? Party::query()->with('brokerAccount')->find((int) $request->query('party_id'))
                : null;
            $partyIds = $trialBalanceParty
                ? collect([$trialBalanceParty->id, $trialBalanceParty->brokerAccount?->id])->filter()
                : null;
            $selectedAccount = $trialBalanceParty ? null : $accountOptions->firstWhere('id', (int) $request->query('account_id'));
            $selectedIds = $selectedAccount ? $this->accountWithDescendants($selectedAccount)->pluck('id') : null;
            $rows = $accounts
                ->when($selectedIds, fn ($rows) => $rows->whereIn('id', $selectedIds)->values())
                ->when($partyIds, fn ($rows) => $rows->filter(fn (ChartAccount $account): bool => $partyIds->contains($account->party_id))->values())
                ->map(function (ChartAccount $account): ChartAccount {
                    $net = (float) $account->report_net;
                    $account->setAttribute('balance_debit', max(0, $net));
                    $account->setAttribute('balance_credit', max(0, -$net));

                    return $account;
                });
            $totalDebit = (float) $rows->sum('balance_debit');
            $totalCredit = (float) $rows->sum('balance_credit');
            $totals = [
                'debit' => $totalDebit,
                'credit' => $totalCredit,
                'difference' => round($totalDebit - $totalCredit, 2),
            ];
            $rows = $this->underTheirHeaders($rows, $accountOptions);
        } elseif ($report === 'income-statement') {
            $incomeCategories = ['revenue', 'other_income'];
            $expenseCategories = ['cost_of_goods_sold', 'operating_expenses', 'other_expenses'];
            $rows = $accounts
                ->filter(fn (ChartAccount $account): bool => in_array($account->category, [...$incomeCategories, ...$expenseCategories], true))
                ->map(function (ChartAccount $account) use ($incomeCategories): ChartAccount {
                    $balance = in_array($account->category, $incomeCategories, true)
                        ? (float) $account->report_credit - (float) $account->report_debit
                        : (float) $account->report_debit - (float) $account->report_credit;
                    $account->setAttribute('statement_amount', round($balance, 2));

                    return $account;
                })->values();
            $totalIncome = (float) $rows->whereIn('category', $incomeCategories)->sum('statement_amount');
            $totalExpenses = (float) $rows->whereIn('category', $expenseCategories)->sum('statement_amount');
            $totals = [
                'income' => $totalIncome,
                'expenses' => $totalExpenses,
                'net_income' => round($totalIncome - $totalExpenses, 2),
            ];
        } elseif ($report === 'asset-management') {
            $rows = $accounts->where('category', 'assets')
                ->each(fn (ChartAccount $account): ChartAccount => $account->setAttribute('statement_amount', $account->report_net))->values();
            $totals = $this->assetTotals($rows);
        } else {
            $balanceSheetCategories = ['assets', 'liabilities', 'taxes_statutory', 'equity'];
            $rows = $accounts
                ->filter(fn (ChartAccount $account): bool => in_array($account->category, $balanceSheetCategories, true))
                ->map(function (ChartAccount $account): ChartAccount {
                    $balance = $account->category === 'assets'
                        ? (float) $account->report_debit - (float) $account->report_credit
                        : (float) $account->report_credit - (float) $account->report_debit;
                    $account->setAttribute('statement_amount', round($balance, 2));

                    return $account;
                })->values();

            $incomeCategories = ['revenue', 'other_income'];
            $expenseCategories = ['cost_of_goods_sold', 'operating_expenses', 'other_expenses'];
            $income = (float) $accounts
                ->whereIn('category', $incomeCategories)
                ->sum(fn (ChartAccount $account): float => (float) $account->report_credit - (float) $account->report_debit);
            $expenses = (float) $accounts
                ->whereIn('category', $expenseCategories)
                ->sum(fn (ChartAccount $account): float => (float) $account->report_debit - (float) $account->report_credit);
            $currentEarnings = round($income - $expenses, 2);
            $assets = (float) $rows->where('category', 'assets')->sum('statement_amount');
            $liabilities = (float) $rows->whereIn('category', ['liabilities', 'taxes_statutory'])->sum('statement_amount');
            $equity = (float) $rows->where('category', 'equity')->sum('statement_amount');
            if ($currentEarnings !== 0.0) {
                $rows->push((object) [
                    'code' => '—',
                    'name' => 'Retained earnings / accumulated net income',
                    'category' => 'equity',
                    'statement_amount' => $currentEarnings,
                ]);
            }
            $totals = [
                'assets' => $assets,
                'liabilities' => $liabilities,
                'equity' => round($equity + $currentEarnings, 2),
                'difference' => round($assets - $liabilities - $equity - $currentEarnings, 2),
            ];
        }

        return view('reports.journal-financial-statement', [
            'reportKey' => $report,
            'title' => self::REPORTS[$report],
            'rows' => $rows,
            'from' => $from,
            'to' => $to,
            'totals' => $totals,
            'categoryNames' => ChartAccount::CATEGORIES,
            'trialBalanceParty' => $trialBalanceParty,
            'selectedAccount' => $selectedAccount,
            'accountOptions' => $accountOptions,
        ]);
    }

    /**
     * The total of the assets, with cash, cheques and banks shown on their own.
     *
     * @param  Collection<int, ChartAccount>  $assets
     * @return array<string, float>
     */
    private function assetTotals(Collection $assets): array
    {
        $bankIds = app(ChartAccountService::class)->bankAccounts()->pluck('id');
        $sum = fn (Collection $accounts): float => round((float) $accounts->sum('statement_amount'), 2);
        $hand = $assets->whereIn('posting_role', ['cash_in_hand', 'cheque_on_hand']);

        return [
            ...$hand->mapWithKeys(fn (ChartAccount $account): array => [$account->name => (float) $account->statement_amount])->all(),
            'Banks' => $sum($assets->whereIn('id', $bankIds)),
            'Other assets' => $sum($assets->whereNotIn('id', [...$bankIds, ...$hand->pluck('id')])),
            'Total assets' => $sum($assets),
        ];
    }

    /**
     * Lists the accounts under their header accounts, in chart order. A header inside another header
     * is listed too, one step deeper.
     *
     * @param  Collection<int, ChartAccount>  $rows
     * @param  Collection<int, ChartAccount>  $chart
     * @return Collection<int, ChartAccount>
     */
    private function underTheirHeaders(Collection $rows, Collection $chart): Collection
    {
        $chart = $chart->keyBy('id');
        $listed = $rows->keyBy('id');
        foreach ($rows as $row) {
            for ($header = $chart->get($row->parent_id); $header && ! $listed->has($header->id); $header = $chart->get($header->parent_id)) {
                $listed->put($header->id, $header);
            }
        }

        $children = $listed->sortBy(fn (ChartAccount $account): int => (int) $account->code)
            ->groupBy(fn (ChartAccount $account): int => (int) $account->parent_id);
        $ordered = collect();
        $list = function (int $parentId, int $depth) use (&$list, $children, $ordered): void {
            foreach ($children->get($parentId, []) as $account) {
                $account->setAttribute('is_header', $account->parent_id === null || $children->has($account->id));
                $account->setAttribute('depth', $depth);
                $ordered->push($account);
                $list($account->id, $depth + 1);
            }
        };
        $list(0, 0);

        return $ordered;
    }
}
