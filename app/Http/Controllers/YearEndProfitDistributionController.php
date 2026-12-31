<?php

namespace App\Http\Controllers;

use App\Accounting\JournalPostingService;
use App\Accounting\YearEndProfitDistributionService;
use App\Models\BusinessEntry;
use App\Models\ChartAccount;
use App\Models\YearEndClose;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class YearEndProfitDistributionController extends Controller
{
    private const STATEMENTS = [
        'trading' => 'Trading A/C',
        'profit-loss' => 'P&L A/C',
        'business-expenses' => 'Business Expenses',
        'home-expenses' => 'Home Expense Statement',
        'partners-distribution' => 'Partners Distribution Statement',
        'balance-sheet' => 'Balance Sheet',
    ];

    public function index(Request $request, YearEndProfitDistributionService $distribution, JournalPostingService $posting): View|RedirectResponse
    {
        $validated = $request->validate([
            'from' => ['nullable', 'date_format:Y-m-d'],
            'to' => ['nullable', 'date_format:Y-m-d'],
            'statement' => ['nullable', Rule::in(array_keys(self::STATEMENTS))],
        ]);
        $to = isset($validated['to']) ? $request->date('to') : now();
        $from = isset($validated['from']) ? $request->date('from') : $to->copy()->startOfMonth();
        if ($from->gt($to)) {
            return redirect()->route('year-end.index', [
                'from' => $from->toDateString(),
                'to' => $to->toDateString(),
                'statement' => $validated['statement'] ?? 'profit-loss',
            ])->withErrors(['from' => 'The start date must be on or before the end date.']);
        }

        $legacyPostingWarnings = $this->postLegacyTransactions($from->toDateString(), $to->toDateString(), $posting);
        $preview = $distribution->preview($from, $to);
        $preview['warnings'] = [...$preview['warnings'], ...$legacyPostingWarnings];
        $tradingVoucherLines = DB::table('journal_entries as journals')
            ->join('journal_lines as lines', 'lines.journal_entry_id', '=', 'journals.id')
            ->join('chart_accounts as accounts', 'accounts.id', '=', 'lines.chart_account_id')
            ->leftJoin('business_entries as entries', 'entries.id', '=', 'journals.source_business_entry_id')
            ->whereBetween('journals.entry_date', [$from->toDateString(), $to->toDateString()])
            ->whereIn('entries.page', ['purchase-voucher', 'sale-voucher', 'delivery-order', 'bags-purchase', 'bags-sale'])
            ->orderBy('journals.entry_date')
            ->orderBy('journals.id')
            ->orderBy('lines.id')
            ->get([
                'journals.entry_date',
                'journals.reference',
                'journals.description as journal_description',
                'entries.id as entry_id',
                'entries.page',
                'entries.voucher_number',
                'entries.delivery_order_number',
                'entries.reference as entry_reference',
                'entries.description as entry_description',
                'accounts.id as account_id',
                'accounts.code as account_code',
                'accounts.name as account_name',
                'lines.description as line_description',
                'lines.debit',
                'lines.credit',
            ]);
        $latestPeriod = YearEndClose::query()
            ->whereDate('from_date', $from->toDateString())
            ->whereDate('to_date', $to->toDateString())
            ->latest('id')
            ->first();
        if ($latestPeriod?->status === 'closed' && $latestPeriod->summary) {
            $preview['summary'] = $latestPeriod->summary['results'] ?? $preview['summary'];
            $preview['statements'] = $latestPeriod->summary['statements'] ?? $preview['statements'];
            $preview['warnings'] = [];
        }

        return view('reports.year-end-profit-distribution', [
            'from' => $from,
            'to' => $to,
            'statement' => $validated['statement'] ?? 'profit-loss',
            'statementLabels' => self::STATEMENTS,
            'preview' => $preview,
            'tradingVoucherLines' => $tradingVoucherLines,
            'latestPeriod' => $latestPeriod,
            'accountIds' => ChartAccount::query()->pluck('id', 'code'),
            'periodHistory' => YearEndClose::query()->latest('id')->limit(20)->get(),
        ]);
    }

    /**
     * @return list<string>
     */
    private function postLegacyTransactions(string $from, string $to, JournalPostingService $posting): array
    {
        $warnings = [];
        BusinessEntry::query()
            ->where('posted', true)
            ->whereDate('entry_date', '>=', $from)
            ->whereDate('entry_date', '<=', $to)
            ->whereIn('page', ['purchase-voucher', 'sale-voucher', 'delivery-order', 'bags-purchase', 'bags-sale'])
            ->whereExists(fn ($query) => $query->selectRaw('1')
                ->from('parties')
                ->whereColumn('parties.id', 'business_entries.party_id')
                ->where(function ($types): void {
                    $types->where(function ($purchase): void {
                        $purchase->whereIn('business_entries.page', ['purchase-voucher', 'bags-purchase'])
                            ->where('parties.type', 'Supplier');
                    })->orWhere(function ($sale): void {
                        $sale->whereIn('business_entries.page', ['sale-voucher', 'delivery-order', 'bags-sale'])
                            ->where('parties.type', 'Buyer');
                    });
                }))
            ->whereNotExists(fn ($query) => $query->selectRaw('1')
                ->from('year_end_closes')
                ->where('status', 'closed')
                ->whereColumn('year_end_closes.from_date', '<=', 'business_entries.entry_date')
                ->whereColumn('year_end_closes.to_date', '>=', 'business_entries.entry_date'))
            ->orderBy('id')
            ->get()
            ->each(function (BusinessEntry $entry) use ($posting, &$warnings): void {
                try {
                    $posting->sync($entry);
                } catch (ValidationException $exception) {
                    $warnings[] = 'Saved transaction '.$entry->reference.' could not be added to the accounting reports: '.$exception->getMessage();
                }
            });

        return $warnings;
    }

    public function close(Request $request, YearEndProfitDistributionService $distribution): RedirectResponse
    {
        $validated = $request->validate([
            'from' => ['required', 'date_format:Y-m-d'],
            'to' => ['required', 'date_format:Y-m-d', 'after_or_equal:from'],
            'statement' => ['nullable', Rule::in(array_keys(self::STATEMENTS))],
        ]);
        $close = $distribution->close(
            $request->date('from'),
            $request->date('to'),
        );

        return redirect()->route('year-end.index', [
            'from' => $close->from_date->toDateString(),
            'to' => $close->to_date->toDateString(),
            'statement' => $validated['statement'] ?? 'profit-loss',
        ])->with('success', 'Year-end closing journal '.$close->close_journal_entry_id.' posted and the period is locked.');
    }

    public function reopen(Request $request, YearEndClose $yearEndClose, YearEndProfitDistributionService $distribution): RedirectResponse
    {
        $validated = $request->validate([
            'reason' => ['required', 'string', 'min:5', 'max:1000'],
            'statement' => ['nullable', Rule::in(array_keys(self::STATEMENTS))],
        ]);
        $close = $distribution->reopen($yearEndClose, $validated['reason']);

        return redirect()->route('year-end.index', [
            'from' => $close->from_date->toDateString(),
            'to' => $close->to_date->toDateString(),
            'statement' => $validated['statement'] ?? 'profit-loss',
        ])->with('success', 'Period reopened. Reversal journal '.$close->reversal_journal_entry_id.' was posted and recorded.');
    }
}
