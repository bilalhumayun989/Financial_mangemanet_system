<?php

namespace App\Http\Controllers;

use App\Accounting\BusinessEntryRemover;
use App\Accounting\ChartAccountService;
use App\Accounting\JournalPostingService;
use App\Accounting\PartyBalances;
use App\Accounting\SoldStock;
use App\Accounting\YarnQualityCatalog;
use App\Models\BusinessEntry;
use App\Models\ChartAccount;
use App\Models\Party;
use App\Models\YarnQuality;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Fluent;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class BusinessPageController extends Controller
{
    /**
     * Trade pages where bags are required (at least 1) and the rate has at most two decimals.
     * Bags are whole numbers on every page.
     */
    private const CONTRACT_PAGES = ['purchase-contract', 'sale-contract'];

    private const WHOLE_BAG_PAGES = ['purchase-contract', 'sale-contract', 'sale-voucher', 'delivery-order', 'purchase-voucher'];

    public function show(Request $request, string $page, ChartAccountService $accounts): View|RedirectResponse
    {
        if ($page === 'delivery-order') {
            return redirect()->route('business.page', 'sale-voucher')->with('success', 'Delivery Orders are now managed from Sale Voucher / D.O.');
        }
        if ($page === 'drawings') {
            return redirect()->route('business.page', 'home-expenses');
        }
        $config = config("business.pages.{$page}");
        abort_unless($config, 404);

        $searchablePages = ['cash-payment', 'cash-receipt', 'journal-voucher', 'cash-detail', 'capital-tracking', 'business-expenses', 'home-expenses', 'drawings', 'purchase-contract', 'purchase-voucher', 'sale-contract', 'sale-voucher', 'delivery-order'];
        // Search finds only entries of pages this user may see.
        $searchablePages = array_values(array_filter($searchablePages, fn (string $searchable): bool => $request->user()->hasAccess(['drawings' => 'home-expenses', 'delivery-order' => 'sale-voucher'][$searchable] ?? $searchable)));
        $entries = BusinessEntry::when(! in_array($page, ['searching-program', 'sale-voucher', 'home-expenses'], true), fn ($q) => $q->where('page', $page))
            ->when($page === 'home-expenses', fn ($q) => $q->whereIn('page', ['home-expenses', 'drawings']))
            ->when($page === 'sale-voucher', fn ($q) => $q->whereIn('page', ['sale-voucher', 'delivery-order']))
            ->when($page === 'searching-program', fn ($q) => $q->whereIn('page', $searchablePages))
            ->when(in_array($page, ['cash-payment', 'cash-receipt'], true), fn ($q) => $q->whereNotNull('voucher_number'))
            ->with(['party', 'broker', ...in_array($page, ['cash-payment', 'cash-receipt'], true) ? ['bankAccount'] : []])->latest('entry_date')->latest()->get();

        $movements = BusinessEntry::whereIn('page', ['purchase-voucher', 'sale-voucher', 'delivery-order'])
            ->where(fn ($query) => $query->where('page', 'purchase-voucher')->orWhere(fn ($sale) => $sale->whereIn('page', ['sale-voucher', 'delivery-order'])->where('lifted', true)))
            ->where(fn ($query) => $query->where('page', '!=', 'delivery-order')->orWhereNotNull('contract_number'))
            ->ownTrade()->orderBy('id')->get();
        $groups = $movements->groupBy(fn ($entry) => $entry->reference ? 'ref:'.$entry->reference : 'entry:'.$entry->id);
        $inventory = $groups->sum(function ($group) {
            $entry = $group->first(fn ($row) => $row->page === 'delivery-order') ?? $group->first();

            return $entry->page === 'purchase-voucher' ? (float) $entry->quantity : -(float) $entry->quantity;
        });
        $totals = [
            'inventory' => $inventory,
            'capital' => round((float) BusinessEntry::where('page', 'capital-tracking')->sum('amount')
                - (float) BusinessEntry::whereIn('page', ['home-expenses', 'drawings'])->sum('amount'), 2),
        ];
        if ($page === 'balance-sheet') {
            $activityAmounts = BusinessEntry::query()->whereNotNull('party_id')
                ->whereIn('page', ['cash-detail', 'purchase-voucher', 'sale-voucher'])
                ->where(fn ($sale) => $sale->where('page', '!=', 'sale-voucher')->orWhereNotNull('confirmed_at'))
                ->get(['party_id', 'amount'])->groupBy('party_id');
            $totals['party_balances'] = Party::query()->contacts()->get()->each(fn (Party $party) => $party
                ->setAttribute('activity_balance', $activityAmounts->get($party->id)?->sum('amount')));
        }

        $availableParties = $accounts->activePartyQuery()->orderBy('name')->get();
        $accountOptions = $accounts->accountPartyOptions();
        // Every party box offers every party and every other account; the types the box is usually for come first.
        $partiesFirst = fn (array $types) => $availableParties->sortBy(fn (Party $party): int => in_array($party->type, $types, true) ? 0 : 1)
            ->values()->toBase()->concat($accountOptions);
        $parties = match ($page) {
            'cash-payment' => $partiesFirst(['Supplier', 'Broker']),
            'cash-receipt' => $partiesFirst(['Buyer']),
            default => $partiesFirst([]),
        };
        $availablePartyCodes = in_array($page, ['cash-payment', 'cash-receipt', 'cash-detail', 'capital-tracking', 'sale-contract', 'sale-voucher', 'purchase-contract', 'purchase-voucher'], true)
            ? $accounts->availablePartyCodes(['Supplier', 'Broker', 'Buyer'])
            : [];
        $newAccountCodes = $availablePartyCodes === [] ? [] : [...$availablePartyCodes, ...$accounts->availableAccountCodes()];
        $saleContracts = BusinessEntry::where('page', 'sale-contract')->with(['party', 'broker'])->orderByDesc('entry_date')->get();
        $saleContracts->each(function ($contract) {
            $dispatches = BusinessEntry::whereIn('page', ['sale-voucher', 'delivery-order'])
                ->where('contract_number', $contract->contract_number)
                ->where('party_id', $contract->party_id)
                ->where('quality_code', $contract->quality_code)
                ->where('yarn_type', $contract->yarn_type)
                ->get()
                ->sortByDesc(fn ($entry) => $entry->confirmed_at !== null)
                ->unique(fn ($entry) => $entry->delivery_order_number ?: $entry->reference ?: 'entry:'.$entry->id);
            $issued = $dispatches->whereNotNull('confirmed_at')->sum('quantity');
            $contract->setAttribute('issued_quantity', (float) $issued);
            $contract->setAttribute('waiting_quantity', (float) $dispatches->whereNull('confirmed_at')->sum('quantity'));
            $contract->setAttribute('remaining_quantity', max(0, (float) $contract->quantity - (float) $issued));
        });
        if ($page === 'sale-contract') {
            $entries->each(function (BusinessEntry $entry) use ($saleContracts): void {
                $contract = $saleContracts->find($entry->id);
                $entry->setAttribute('issued_quantity', $contract?->issued_quantity);
                $entry->setAttribute('remaining_quantity', $contract?->remaining_quantity);
            });
        }
        if ($page === 'purchase-contract') {
            $receivedBags = BusinessEntry::query()->where('page', 'purchase-voucher')->whereNotNull('contract_number')
                ->get(['contract_number', 'quantity'])->groupBy('contract_number')->map(fn ($vouchers): float => (float) $vouchers->sum('quantity'));
            $entries->each(function (BusinessEntry $entry) use ($receivedBags): void {
                $received = (float) ($receivedBags[$entry->reference] ?? 0);
                $entry->setAttribute('received_quantity', $received);
                $entry->setAttribute('remaining_quantity', max(0, (float) $entry->quantity - $received));
            });
        }
        $receivedByContract = $page === 'purchase-voucher'
            ? $entries->whereNotNull('contract_number')->groupBy('contract_number')->map(fn ($vouchers): float => (float) $vouchers->sum('quantity'))
            : collect();
        $purchaseContracts = $page === 'purchase-voucher'
            ? BusinessEntry::where('page', 'purchase-contract')->with(['party', 'broker'])->orderByDesc('entry_date')->get()
            : collect();
        $isCashVoucher = in_array($page, ['cash-payment', 'cash-receipt'], true);
        $cashVouchers = $isCashVoucher ? $entries->groupBy('voucher_number')->map(fn ($lines) => ['header' => $lines->first(), 'lines' => $lines, 'total' => (float) $lines->sum('amount')])->values() : collect();
        $saleContractOptions = $saleContracts->map(fn ($contract) => [
            'number' => $contract->contract_number,
            'quality_code' => $contract->quality_code,
            'party_id' => $contract->party_id,
            'party_name' => $contract->party?->name,
            'broker_id' => $contract->broker_id,
            'broker_name' => $contract->broker?->name,
            'brokerage' => (float) $contract->brokerage,
            'tax_percent' => (float) $contract->tax_percent,
            'quantity' => (float) $contract->quantity,
            'yarn_type' => $contract->yarn_type,
            'quality_code' => $contract->quality_code,
            'unit_price' => (float) $contract->unit_price,
            'description' => $contract->description,
            'remaining' => (float) $contract->remaining_quantity,
            'done' => (float) $contract->issued_quantity,
            'waiting' => (float) $contract->waiting_quantity,
        ])->values();
        $purchaseContractOptions = $purchaseContracts->map(fn ($contract) => [
            'number' => $contract->reference,
            'date' => $contract->entry_date?->toDateString(),
            'party_id' => $contract->party_id,
            'party_name' => $contract->party?->name,
            'broker_id' => $contract->broker_id,
            'broker_name' => $contract->broker?->name,
            'description' => $contract->description,
            'yarn_type' => $contract->yarn_type,
            'quality_code' => $contract->quality_code,
            'quantity' => (float) $contract->quantity,
            'done' => (float) $receivedByContract->get($contract->reference, 0),
            'unit_price' => (float) $contract->unit_price,
            'amount' => (float) $contract->amount,
            'notes' => $contract->notes,
        ])->values();
        $suggestedVoucherNumber = in_array($page, ['cash-payment', 'cash-receipt', 'purchase-voucher', 'purchase-contract', 'sale-voucher', 'sale-contract'], true)
            ? $this->nextVoucherNumber($page)
            : null;
        $suggestedDeliveryOrderNumber = $page === 'sale-voucher'
            ? $this->nextDeliveryOrderNumber()
            : null;
        $creditPositions = $page === 'sale-voucher' ? app(PartyBalances::class)->creditPositions() : collect();
        $yarnQualities = YarnQuality::query()->where('is_active', true)->orderBy('name')->get(['sku', 'name']);
        $invoiceParties = in_array($page, ['purchase-voucher', 'sale-voucher'], true)
            ? $partiesFirst([])->map(fn (Party|Fluent $party) => ['id' => $party->id, 'code' => $party->account_code, 'name' => $party->name, 'type' => $party->type])->values()
            : collect();

        $postingAccounts = $page === 'journal-voucher'
            ? ChartAccount::query()->where('is_active', true)->whereNull('party_type')->whereDoesntHave('children')
                ->where(fn ($query) => $query->whereNull('party_id')->orWhereIn('party_id', $accounts->activePartyQuery()->select('parties.id')))
                ->orderByCode()->get()
            : collect();

        return view('business.page', ['pageKey' => $page, 'title' => $config[0], 'group' => $config[1], 'effect' => $config[3], 'shortcut' => config('business.shortcuts')[$page] ?? null, 'entries' => $entries, 'parties' => $parties, 'brokers' => $partiesFirst(['Broker']), 'buyers' => $partiesFirst(['Buyer']), 'suppliers' => $partiesFirst(['Supplier']), 'availablePartyCodes' => $availablePartyCodes, 'newAccountCodes' => $newAccountCodes, 'saleContracts' => $saleContracts, 'saleContractOptions' => $saleContractOptions, 'purchaseContracts' => $purchaseContracts, 'purchaseContractOptions' => $purchaseContractOptions, 'cashVouchers' => $cashVouchers, 'bankAccounts' => $isCashVoucher ? $accounts->bankAccounts() : collect(), 'nextBankCode' => $isCashVoucher ? $accounts->nextBankCode() : null, 'chequeAccountName' => $isCashVoucher ? (ChartAccount::query()->where('posting_role', 'cheque_on_hand')->first()->name ?? 'Cheque') : null, 'totals' => $totals, 'suggestedVoucherNumber' => $suggestedVoucherNumber, 'suggestedDeliveryOrderNumber' => $suggestedDeliveryOrderNumber, 'postingAccounts' => $postingAccounts, 'yarnQualities' => $yarnQualities, 'invoiceParties' => $invoiceParties, 'creditPositions' => $creditPositions]);
    }

    public function store(Request $request, string $page, JournalPostingService $posting, ChartAccountService $accounts, YarnQualityCatalog $qualities): RedirectResponse
    {
        $config = config("business.pages.{$page}");
        abort_unless($config, 404);
        $this->useAccountsAsParties($request, $accounts);
        if (in_array($page, ['cash-payment', 'cash-receipt'], true)) {
            return $this->saveCashVoucher($request, $page, null, $posting, $accounts);
        }
        if ($page === 'sale-voucher') {
            $request->merge(['delivery_order_number' => $this->nextDeliveryOrderNumber()]);
        }
        if ($page === 'purchase-contract') {
            $request->merge(['reference' => $this->nextVoucherNumber($page)]);
        }
        if ($page === 'sale-contract') {
            $request->merge(['contract_number' => $this->nextVoucherNumber($page)]);
        }
        $data = $this->validated($request, $config[3]);
        $data = $this->applyPurchaseContract($data, $page);
        $this->validatePartyLedgers($data, $page, $accounts);
        if (in_array($page, ['purchase-voucher', 'sale-voucher'], true)) {
            $data['voucher_number'] = $this->nextVoucherNumber($page);
        }
        $data = $this->prepareVoucher($data, $page);
        $data = $qualities->resolve($data, false);
        $this->ensureSaleDispatchAvailable($data, $page);
        $data['page'] = $page;
        $entry = DB::transaction(function () use ($data, $posting, $qualities): BusinessEntry {
            $data = $qualities->resolve($data);
            $entry = BusinessEntry::query()->create($data);
            $posting->sync($entry);

            return $entry;
        });

        return redirect()->route('business.page', $page)->with('success', 'Entry saved.')->with('warning', $this->saleWarnings($entry));
    }

    public function update(Request $request, string $page, BusinessEntry $entry, JournalPostingService $posting, ChartAccountService $accounts, YarnQualityCatalog $qualities): RedirectResponse
    {
        $legacyDeliveryOrder = $page === 'sale-voucher' && $entry->page === 'delivery-order';
        $legacyHomeExpense = $page === 'home-expenses' && $entry->page === 'drawings';
        abort_unless(config("business.pages.{$page}") && ($entry->page === $page || $legacyDeliveryOrder || $legacyHomeExpense), 404);
        abort_if($entry->confirmed_at, 403, 'Confirmed D.O.s are locked and cannot be edited.');
        $this->useAccountsAsParties($request, $accounts);
        if (in_array($page, ['cash-payment', 'cash-receipt'], true)) {
            return $this->saveCashVoucher($request, $page, $entry, $posting, $accounts);
        }
        if ($page === 'purchase-contract') {
            $request->merge(['reference' => $entry->reference]);
        }
        if ($page === 'sale-contract') {
            $request->merge(['contract_number' => $entry->contract_number]);
        }
        $data = $this->validated($request, config("business.pages.{$page}")[3]);
        $data = $this->applyPurchaseContract($data, $page);
        $this->validatePartyLedgers($data, $page, $accounts);
        $data = $this->prepareVoucher($data, $page);
        $data = $qualities->resolve($data, false);
        if ($legacyHomeExpense) {
            $data['page'] = $page;
        }
        if (in_array($page, ['sale-voucher', 'delivery-order'], true)) {
            $oldDo = $entry->delivery_order_number ?: $entry->reference;
            $newDo = $data['delivery_order_number'] ?: ($data['reference'] ?? null);
            if ($oldDo !== $newDo && BusinessEntry::whereIn('page', ['sale-voucher', 'delivery-order'])
                ->where('contract_number', $entry->contract_number)
                ->where(function ($query) use ($oldDo) {
                    $query->where('delivery_order_number', $oldDo)->orWhere('reference', $oldDo);
                })
                ->where('id', '!=', $entry->id)->exists()) {
                throw ValidationException::withMessages(['delivery_order_number' => 'This D.O. is linked to another saved dispatch. Keep its number unchanged.']);
            }
        }
        if ($page === 'sale-contract') {
            $dispatches = BusinessEntry::whereIn('page', ['sale-voucher', 'delivery-order'])->where('contract_number', $entry->contract_number)->get();
            $issued = (float) $dispatches->unique(fn ($row) => $row->delivery_order_number ?: $row->reference ?: 'entry:'.$row->id)->sum('quantity');
            if ($issued > 0 && ($data['contract_number'] ?? null) !== $entry->contract_number) {
                throw ValidationException::withMessages(['contract_number' => 'A contract with issued delivery orders cannot be renumbered.']);
            }
            if ((float) ($data['quantity'] ?? 0) < $issued) {
                throw ValidationException::withMessages(['quantity' => "At least {$issued} bags are already issued against this contract."]);
            }
        }
        $this->ensureSaleDispatchAvailable($data, $page, $entry);
        if ($legacyDeliveryOrder) {
            $data['page'] = 'sale-voucher';
        }
        DB::transaction(function () use ($entry, $data, $posting, $qualities): void {
            $data = $qualities->resolve($data);
            $entry->update($data);
            $posting->sync($entry->fresh());
        });

        return redirect()->route('business.page', $page)->with('success', 'Entry updated.')->with('selected_entry', $entry->id)->with('warning', $this->saleWarnings($entry->fresh()));
    }

    public function destroy(Request $request, string $page, BusinessEntry $entry, BusinessEntryRemover $remover): RedirectResponse
    {
        $legacyDeliveryOrder = $page === 'sale-voucher' && $entry->page === 'delivery-order';
        $legacyHomeExpense = $page === 'home-expenses' && $entry->page === 'drawings';
        abort_unless(config("business.pages.{$page}") && ($entry->page === $page || $legacyDeliveryOrder || $legacyHomeExpense), 404);
        abort_if($entry->confirmed_at, 403, 'Confirmed D.O.s are locked and cannot be deleted.');
        $remover->remove($entry);

        $message = in_array($page, ['cash-payment', 'cash-receipt'], true)
            ? config("business.pages.{$page}")[0].' voucher deleted.'
            : 'Entry deleted.';
        if ($request->input('return') === 'back') {
            return redirect()->back()->with('success', $message);
        }

        return redirect()->route('business.page', $page)->with('success', $message);
    }

    private function validated(Request $request, string $effect): array
    {
        $contractUnique = Rule::unique('business_entries', 'contract_number')->where(fn ($query) => $query->where('page', 'sale-contract'));
        $purchaseContractUnique = Rule::unique('business_entries', 'reference')->where(fn ($query) => $query->where('page', 'purchase-contract'));
        $deliveryOrderUnique = Rule::unique('business_entries', 'delivery_order_number')->where(fn ($query) => $query->where('page', $request->route('page')));
        $referenceRules = $request->route('page') === 'purchase-contract'
            ? ['required', 'string', 'max:100', $purchaseContractUnique]
            : ['nullable', 'string', 'max:100'];
        if ($request->route('entry') instanceof BusinessEntry) {
            $contractUnique->ignore($request->route('entry')->id);
            $purchaseContractUnique->ignore($request->route('entry')->id);
            $deliveryOrderUnique->ignore($request->route('entry')->id);
        }

        $page = $request->route('page');
        $partyRequired = in_array($page, ['sale-voucher', 'delivery-order', 'purchase-contract', 'sale-contract'], true)
            || ($page === 'purchase-voucher' && ! $request->filled('contract_number'));
        $isTradePage = in_array($page, self::WHOLE_BAG_PAGES, true);
        if (preg_match('/^\s*(\d+)(?:\.0*)?\s*$/', (string) $request->input('quantity'), $wholeBags)) {
            $request->merge(['quantity' => $wholeBags[1]]);
        }
        $this->useInvoicePartyNames($request, $page);
        $data = $request->validate([
            'entry_date' => ['required', 'date_format:Y-m-d', 'after_or_equal:2000-01-01', 'before_or_equal:2099-12-31'], 'reference' => $referenceRules,
            'party_id' => [$partyRequired ? 'required' : 'nullable', Rule::exists('parties', 'id')],
            'broker_id' => ['nullable', Rule::exists('parties', 'id')], 'entry_type' => ['nullable', 'string', 'max:60'],
            'description' => [in_array($page, ['sale-voucher', 'purchase-voucher', ...self::CONTRACT_PAGES], true) ? 'nullable' : 'required', 'string', 'max:200'],
            'yarn_type' => [in_array($page, self::CONTRACT_PAGES, true) ? 'required' : 'nullable', 'string', 'max:100'],
            'quantity' => $isTradePage
                ? ['required', 'integer', 'min:1']
                : [in_array($effect, ['goods_in', 'goods_out', 'bags_in', 'bags_out'], true) ? 'required' : 'nullable', 'integer', 'min:0'],
            'unit_price' => $isTradePage
                ? ['required', 'numeric', 'min:0', 'decimal:0,2']
                : ['nullable', 'numeric', 'min:0'], 'amount' => [in_array($request->route('page'), ['journal-voucher', 'business-expenses', 'home-expenses'], true) ? 'required' : 'nullable', 'numeric', in_array($request->route('page'), ['journal-voucher', 'business-expenses', 'home-expenses'], true) ? 'gt:0' : 'min:0', 'decimal:0,2'], 'lifted' => ['nullable', 'boolean'], 'notes' => ['nullable', 'string', 'max:2000'],
            'debit_account_id' => [Rule::requiredIf($request->route('page') === 'journal-voucher'), 'nullable', 'integer', Rule::exists('chart_accounts', 'id')->where('is_active', true)],
            'credit_account_id' => [Rule::requiredIf($request->route('page') === 'journal-voucher'), 'nullable', 'integer', Rule::exists('chart_accounts', 'id')->where('is_active', true)],
            'voucher_number' => ['nullable', 'string', 'max:60'], 'contract_number' => ['nullable', 'string', 'max:60'], 'delivery_order_number' => [in_array($request->route('page'), ['sale-voucher', 'delivery-order'], true) ? 'required' : 'nullable', 'string', 'max:60', $deliveryOrderUnique],
            'due_date' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:2000-01-01', 'before_or_equal:2099-12-31', ...($page === 'sale-voucher' ? ['after_or_equal:entry_date'] : [])], 'booking_ref' => ['nullable', 'string', 'max:60'], 'inventory_number' => ['nullable', 'string', 'max:60'],
            'quality_code' => ['nullable', 'regex:/^\d{4}$/'], 'line_narration' => ['nullable', 'string', 'max:200'],
            'tax_percent' => ['nullable', 'numeric', 'min:0', 'max:100', 'decimal:0,2'], 'tax_rate' => ['nullable', 'numeric', 'min:0'], 'sales_tax' => ['nullable', 'numeric', 'min:0'],
            'commission_account' => ['nullable', 'string', 'max:100'], 'commission_pb' => ['nullable', 'string', 'max:100'], 'invoice_name' => ['nullable', 'string', 'max:150'], 'sold_to' => ['nullable', 'string', 'max:150'],
            'invoice_party_id' => ['nullable', 'integer', Rule::exists('parties', 'id')],
            'sold_to_party_id' => ['nullable', 'integer', Rule::exists('parties', 'id')],
            'invoice_sold' => ['nullable', 'boolean'], 'invoice_rate_percent' => ['nullable', 'numeric', 'min:0', 'max:100'], 'it_amount' => ['nullable', 'numeric', 'min:0'], 'it_received_amount' => ['nullable', 'numeric', 'min:0'], 'freight' => ['nullable', 'boolean'],
            'invoice_rate' => ['nullable', 'numeric', 'min:0'], 'invoice_received_amount' => ['nullable', 'numeric', 'min:0'], 'invoice_sale_date' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:2000-01-01', 'before_or_equal:2099-12-31'], 'remarks' => ['nullable', 'string', 'max:2000'], 'bilty_amount' => ['nullable', 'numeric', 'min:0'],
            'delivery_schedule' => ['nullable', 'string', 'max:5000'], 'brokerage' => ['nullable', 'numeric', 'min:0', 'decimal:0,2'],
            'payment_terms' => ['nullable', 'string', 'max:100'],
            'contract_number' => $request->route('page') === 'sale-contract'
                ? ['required', 'string', 'max:60', $contractUnique]
                : (in_array($request->route('page'), ['sale-voucher', 'delivery-order'], true)
                    ? ['nullable', 'string', 'max:60', Rule::exists('business_entries', 'contract_number')->where('page', 'sale-contract')]
                    : ($request->route('page') === 'purchase-voucher'
                        ? ['nullable', 'string', 'max:60', Rule::exists('business_entries', 'reference')->where('page', 'purchase-contract')]
                        : ['nullable', 'string', 'max:60'])),
        ], [
            'due_date.after_or_equal' => 'The due date cannot be before the voucher date.',
            ...($page === 'purchase-voucher' ? ['party_id.required' => 'Choose the supplier first.'] : []),
        ]);

        if ($request->route('page') === 'journal-voucher') {
            if ((int) $data['debit_account_id'] === (int) $data['credit_account_id']) {
                throw ValidationException::withMessages([
                    'credit_account_id' => 'Choose two different accounts for a Journal Voucher.',
                ]);
            }

            // A journal voucher posts only Debit A/C -> Credit A/C for the amount.
            $data = [
                ...$data,
                'party_id' => null, 'broker_id' => null, 'entry_type' => 'Journal',
                'yarn_type' => null, 'quality_code' => null, 'quantity' => null, 'unit_price' => null, 'lifted' => false,
            ];
        }

        return $data;
    }

    /**
     * A party box can hold a chart account (loan, capital, expense…), sent as "account-<id>".
     * It becomes the party that stands for that account, so the rest of the voucher works as usual.
     */
    private function useAccountsAsParties(Request $request, ChartAccountService $accounts): void
    {
        foreach (['party_id', 'broker_id', 'invoice_party_id', 'sold_to_party_id'] as $field) {
            $value = $request->input($field);
            if (is_string($value) && preg_match('/^account-(\d+)$/', $value, $matches)) {
                $request->merge([$field => $accounts->partyForAccount((int) $matches[1], $field)->id]);
            }
        }
    }

    /**
     * Invoice Name and Sold To on a voucher are parties. A chosen party gives its saved name; a name
     * sent alone is linked when exactly one party has it, and otherwise stays as text.
     */
    private function useInvoicePartyNames(Request $request, string $page): void
    {
        foreach (['invoice_name' => 'invoice_party_id', 'sold_to' => 'sold_to_party_id'] as $nameField => $idField) {
            if (! in_array($page, ['purchase-voucher', 'sale-voucher'], true)) {
                $request->merge([$idField => null]);

                continue;
            }

            $parties = Party::query();
            if ($request->filled($idField)) {
                $party = $parties->find($request->integer($idField));
            } else {
                $name = $request->input($nameField);
                $matches = is_string($name) && trim($name) !== ''
                    ? $parties->contacts()->where('name', trim($name))->limit(2)->get()
                    : collect();
                $party = $matches->count() === 1 ? $matches->first() : null;
            }
            if ($party) {
                $request->merge([$idField => $party->id, $nameField => $party->name]);
            } elseif ($request->has($nameField) && ! $request->filled($idField)) {
                $request->merge([$idField => null]);
            }
        }
    }

    private function applyPurchaseContract(array $data, string $page): array
    {
        if ($page !== 'purchase-voucher' || empty($data['contract_number'])) {
            return $data;
        }

        $contract = BusinessEntry::where('page', 'purchase-contract')
            ->where('reference', $data['contract_number'])
            ->firstOrFail();
        if (! $contract->party_id) {
            throw ValidationException::withMessages(['party_id' => 'This contract has no supplier. Add the supplier in the Purchase Contract first.']);
        }

        $data['party_id'] = $contract->party_id;
        $data['broker_id'] = $contract->broker_id;
        $data['description'] = $contract->description ?: ($contract->yarn_type ?: 'Purchase voucher');
        $data['yarn_type'] = $contract->yarn_type;
        $data['quality_code'] = $contract->quality_code;
        $data['unit_price'] = $contract->unit_price;
        $data['notes'] = $contract->notes;

        return $data;
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function validatePartyLedgers(array $data, string $page, ChartAccountService $accounts): void
    {
        if (in_array($page, self::WHOLE_BAG_PAGES, true) && ! empty($data['party_id'])) {
            $accounts->assertNotAutomaticSide(
                $accounts->activePartyAccount(Party::query()->findOrFail($data['party_id'])),
                in_array($page, ['purchase-contract', 'purchase-voucher'], true) ? ['inventory', 'input_tax'] : ['sales_revenue', 'output_tax'],
            );
        }
        if (in_array($page, ['purchase-voucher', 'sale-voucher'], true)) {
            $this->validateSoldTo($data, $page, $accounts);
        }
        if (in_array($page, ['cash-detail', 'capital-tracking'], true) && ! empty($data['party_id'])) {
            $accounts->assertNotAutomaticSide($accounts->activePartyAccount(Party::query()->findOrFail($data['party_id'])), ['cash_in_hand']);
        }

        if (! empty($data['broker_id'])) {
            $accounts->assertNotAutomaticSide(
                $accounts->activePartyAccount(Party::query()->findOrFail($data['broker_id'])),
                ['brokerage_expense'],
                'broker_id',
            );
        }
    }

    /**
     * Invoice Sold To is debited or credited, so it must be a saved party other than the supplier or buyer.
     */
    private function validateSoldTo(array $data, string $page, ChartAccountService $accounts): void
    {
        if (empty($data['sold_to_party_id'])) {
            if (filled($data['sold_to'] ?? null)) {
                throw ValidationException::withMessages(['sold_to' => 'Choose the Invoice Sold To party from the list, or press + to add it. Its khata is used for this voucher.']);
            }

            return;
        }
        if ((int) $data['sold_to_party_id'] === (int) ($data['party_id'] ?? 0)) {
            throw ValidationException::withMessages(['sold_to' => 'Invoice Sold To cannot be the same party as the '.($page === 'purchase-voucher' ? 'supplier' : 'buyer').'. Choose another party or leave it empty.']);
        }

        $accounts->activePartyAccount(Party::query()->findOrFail($data['sold_to_party_id']));
    }

    private function prepareVoucher(array $data, string $page): array
    {
        if (in_array($page, self::CONTRACT_PAGES, true)) {
            $data['description'] = (string) ($data['description'] ?? '');
        }
        if ($page === 'purchase-contract') {
            $data['entry_type'] = 'Contract';
            $data['amount'] = round((float) ($data['quantity'] ?? 0) * (float) ($data['unit_price'] ?? 0), 2);

            return $data;
        }
        if ($page === 'sale-contract') {
            $data['entry_type'] = 'Contract';
            $data['reference'] = $data['contract_number'];
            $base = (float) ($data['quantity'] ?? 0) * (float) ($data['unit_price'] ?? 0);
            $data['amount'] = round($base + ($base * (float) ($data['tax_percent'] ?? 0) / 100), 2);

            return $data;
        }
        if ($page === 'delivery-order') {
            $data['entry_type'] = 'Outward';
            $data['reference'] = $data['delivery_order_number'] ?: $data['reference'];
            $data['description'] = $data['description'] ?: ($data['yarn_type'] ?? 'Delivery order');
            $data['amount'] = round((float) ($data['quantity'] ?? 0) * (float) ($data['unit_price'] ?? 0), 2);

            return $data;
        }
        if (! in_array($page, ['sale-voucher', 'purchase-voucher'], true)) {
            return $data;
        }
        $base = (float) ($data['quantity'] ?? 0) * (float) ($data['unit_price'] ?? 0);
        $data['tax_percent'] = $data['tax_percent'] ?? 0;
        $data['sales_tax'] = round($base * (float) $data['tax_percent'] / 100, 2);
        $data['amount'] = round(round($base, 2) + $data['sales_tax'], 2);
        if ($page === 'sale-voucher') {
            $data['lifted'] = false;
            $data['tax_rate'] = 0;
            if (! empty($data['contract_number'])) {
                // The contract decides the broker and rate; reports read them from the contract.
                $data['broker_id'] = null;
                $data['brokerage'] = null;
            } elseif (empty($data['broker_id']) && (float) ($data['brokerage'] ?? 0) > 0) {
                throw ValidationException::withMessages(['broker_id' => 'Choose the broker who earns this brokerage, or clear the brokerage rate.']);
            }
            $data['booking_ref'] = null;
            $data['commission_account'] = null;
            $data['commission_pb'] = null;
            $data['invoice_sold'] = false;
            $data['invoice_rate_percent'] = null;
            $data['it_amount'] = null;
            $data['it_received_amount'] = null;
            $data['freight'] = false;
            $data['invoice_rate'] = null;
            $data['invoice_received_amount'] = null;
            $data['invoice_sale_date'] = null;
            $data['bilty_amount'] = null;
        }
        $data['entry_type'] = ($data['entry_type'] ?? null) ?: ($page === 'sale-voucher' ? 'Outward' : 'Inward');
        $data['description'] = ($data['description'] ?? null) ?: (($data['yarn_type'] ?? null) ?: ($page === 'sale-voucher' ? 'Sale voucher' : 'Purchase voucher'));
        $data['reference'] = $page === 'sale-voucher'
            ? ($data['delivery_order_number'] ?: $data['voucher_number'] ?: ($data['reference'] ?? null))
            : ($data['voucher_number'] ?: ($data['reference'] ?? null));

        return $data;
    }

    private function ensureSaleDispatchAvailable(array $data, string $page, ?BusinessEntry $editing = null): void
    {
        if (! in_array($page, ['sale-voucher', 'delivery-order'], true)) {
            return;
        }

        $contract = BusinessEntry::where('page', 'sale-contract')->where('contract_number', $data['contract_number'] ?? null)->first();
        if (! $contract) {
            if (empty($data['party_id'])) {
                throw ValidationException::withMessages(['party_id' => 'Choose a buyer for a delivery order without a contract.']);
            }

            return;
        }
        if ((float) ($data['quantity'] ?? 0) > (float) $contract->quantity) {
            throw ValidationException::withMessages(['quantity' => 'Delivery quantity cannot exceed the contract quantity.']);
        }
        if (trim((string) ($data['yarn_type'] ?? '')) !== trim((string) $contract->yarn_type)) {
            throw ValidationException::withMessages(['yarn_type' => 'Quality must match the selected sale contract.']);
        }
        if (trim((string) ($data['quality_code'] ?? '')) !== trim((string) $contract->quality_code)) {
            throw ValidationException::withMessages(['quality_code' => 'Quality code must match the selected sale contract.']);
        }
        if ((int) $contract->party_id !== (int) ($data['party_id'] ?? 0)) {
            throw ValidationException::withMessages(['party_id' => 'The buyer must match the selected sale contract.']);
        }

        $dispatches = BusinessEntry::whereIn('page', ['sale-voucher', 'delivery-order'])
            ->where('contract_number', $contract->contract_number)
            ->where('party_id', $contract->party_id)
            ->where('quality_code', $contract->quality_code)
            ->where('yarn_type', $contract->yarn_type)
            ->whereNotNull('confirmed_at')
            ->get();
        $dispatches = $dispatches->reject(fn ($row) => $editing && $row->id === $editing->id);
        $dispatchKey = $data['delivery_order_number'] ?: ($data['reference'] ?? null);
        $sameDispatch = $dispatchKey ? $dispatches->filter(fn ($row) => ($row->delivery_order_number ?: $row->reference) === $dispatchKey) : collect();
        if ($sameDispatch->isNotEmpty()) {
            $existing = $sameDispatch->first();
            if ((int) $existing->party_id !== (int) ($data['party_id'] ?? 0)) {
                throw ValidationException::withMessages(['party_id' => 'The buyer must match the existing delivery order.']);
            }
            if (abs((float) $existing->quantity - (float) ($data['quantity'] ?? 0)) > 0.0005) {
                throw ValidationException::withMessages(['quantity' => 'A sale voucher linked to an existing D.O. must use the same bag quantity.']);
            }
        }
        $issued = $dispatches
            ->reject(fn ($row) => $dispatchKey && ($row->delivery_order_number ?: $row->reference) === $dispatchKey)
            ->unique(fn ($row) => $row->delivery_order_number ?: $row->reference ?: 'entry:'.$row->id)
            ->sum('quantity');
        $remaining = (float) $contract->quantity - $issued;
        if ((float) ($data['quantity'] ?? 0) > $remaining) {
            $available = max(0, $remaining);
            $message = $remaining > 0
                ? "This contract has {$available} bags remaining, but this D.O. requests {$data['quantity']} bags."
                : 'No bags remain on this contract. Its confirmed D.O.s have already issued '.number_format($issued, 3).' of '.number_format((float) $contract->quantity, 3).' contracted bags.'.($issued > (float) $contract->quantity ? ' The contract is over-issued by '.number_format($issued - (float) $contract->quantity, 3).' bags; review the confirmed D.O.s before adding another one.' : '');
            throw ValidationException::withMessages(['quantity' => $message]);
        }
    }

    private function saveCashVoucher(Request $request, string $page, ?BusinessEntry $editing, JournalPostingService $posting, ChartAccountService $accounts): RedirectResponse
    {
        if (! $editing) {
            $request->merge(['voucher_number' => $this->nextVoucherNumber($page)]);
        }
        $data = $request->validate([
            'voucher_number' => ['required', 'string', 'max:60'], 'entry_date' => ['required', 'date_format:Y-m-d', 'after_or_equal:2000-01-01', 'before_or_equal:2099-12-31'],
            'notes' => ['nullable', 'string', 'max:2000'],
            'party_id' => ['required', Rule::exists('parties', 'id')],
            'lines' => ['required', 'array', 'min:1'],
            'lines.*.payment_method' => ['required', Rule::in(['Cash', 'Cheque', 'Bank'])],
            'lines.*.bank_account_id' => ['nullable', 'integer'],
            'lines.*.cheque_number' => ['nullable', 'required_if:lines.*.payment_method,Cheque', 'string', 'max:100'],
            'lines.*.amount' => ['required', 'numeric', 'gt:0', 'decimal:0,2'],
        ], ['lines.*.cheque_number.required_if' => 'Enter the cheque number.']);
        $duplicate = BusinessEntry::where('page', $page)->where('voucher_number', $data['voucher_number'])
            ->when($editing, fn ($query) => $query->where('voucher_number', '!=', $editing->voucher_number))->exists();
        if ($duplicate) {
            throw ValidationException::withMessages(['voucher_number' => 'This voucher number is already saved.']);
        }

        DB::transaction(function () use ($data, $editing, $page, $posting, $accounts) {
            $wasPosted = $editing?->posted ?? false;
            if ($editing) {
                BusinessEntry::where('page', $page)->where('voucher_number', $editing->voucher_number)->delete();
            }
            $party = Party::findOrFail($data['party_id']);
            $partyAccount = $accounts->activePartyAccount($party);
            foreach ($data['lines'] as $index => $line) {
                $methodAccount = $accounts->paymentAccount($line['payment_method'], isset($line['bank_account_id']) ? (int) $line['bank_account_id'] : null, "lines.{$index}.bank_account_id");
                if ($methodAccount->is($partyAccount)) {
                    throw ValidationException::withMessages([
                        'party_id' => "{$partyAccount->code} · {$partyAccount->name} is already the other side of this entry. Choose a different account.",
                    ]);
                }
                $chequeNumber = $line['payment_method'] === 'Cash' ? null : ($line['cheque_number'] ?? null);
                $entry = BusinessEntry::create([
                    'page' => $page, 'voucher_number' => $data['voucher_number'], 'entry_date' => $data['entry_date'],
                    'notes' => $data['notes'] ?? null, 'party_id' => $party->id,
                    'entry_type' => $page === 'cash-payment' ? 'Cash Out' : 'Cash In',
                    'description' => ($page === 'cash-payment' ? 'Cash payment via ' : 'Cash receipt via ').$line['payment_method']
                        .($line['payment_method'] === 'Bank' && ! empty($line['bank_account_id']) ? ' · '.$methodAccount->name : '').($chequeNumber ? ' · Cheque '.$chequeNumber : ''),
                    'payment_method' => $line['payment_method'], 'cheque_number' => $chequeNumber,
                    'bank_account_id' => $line['payment_method'] === 'Bank' ? $methodAccount->id : null,
                    'amount' => $line['amount'], 'quantity' => null, 'posted' => $wasPosted,
                ]);
                $posting->sync($entry);
            }
        });
        $label = $page === 'cash-payment' ? 'Cash payment' : 'Cash receipt';

        return redirect()->route('business.page', $page)->with('success', $label.($editing ? ' voucher updated.' : ' voucher saved.'));
    }

    private function nextVoucherNumber(string $page): string
    {
        $prefix = match ($page) {
            'cash-payment' => 'CP-',
            'cash-receipt' => 'CR-',
            'purchase-voucher' => 'PV-',
            'purchase-contract' => 'PC-',
            'sale-voucher' => 'SV-',
            'sale-contract' => 'SC-',
        };
        $numberColumn = match ($page) {
            'sale-contract' => 'contract_number',
            'purchase-contract' => 'reference',
            default => 'voucher_number',
        };
        $latest = BusinessEntry::where('page', $page)
            ->where($numberColumn, 'like', $prefix.'%')
            ->pluck($numberColumn)
            ->map(function ($voucherNumber) use ($prefix): int {
                preg_match('/^'.preg_quote($prefix, '/').'([0-9]+)$/', (string) $voucherNumber, $matches);

                return isset($matches[1]) ? (int) $matches[1] : 0;
            })
            ->max() ?? 0;

        $sequence = (int) $latest + 1;
        do {
            $voucherNumber = $prefix.str_pad((string) $sequence, 4, '0', STR_PAD_LEFT);
            $sequence++;
        } while (BusinessEntry::where('page', $page)->where($numberColumn, $voucherNumber)->exists());

        return $voucherNumber;
    }

    private function nextDeliveryOrderNumber(): string
    {
        $prefix = 'DO-';
        $latest = BusinessEntry::whereIn('page', ['sale-voucher', 'delivery-order'])
            ->where('delivery_order_number', 'like', $prefix.'%')
            ->pluck('delivery_order_number')
            ->map(function ($deliveryOrderNumber): int {
                preg_match('/^DO-([0-9]+)$/', (string) $deliveryOrderNumber, $matches);

                return isset($matches[1]) ? (int) $matches[1] : 0;
            })
            ->max() ?? 0;

        $sequence = (int) $latest + 1;
        do {
            $deliveryOrderNumber = $prefix.str_pad((string) $sequence, 4, '0', STR_PAD_LEFT);
            $sequence++;
        } while (BusinessEntry::whereIn('page', ['sale-voucher', 'delivery-order'])
            ->where('delivery_order_number', $deliveryOrderNumber)
            ->exists());

        return $deliveryOrderNumber;
    }

    /**
     * Warnings after a D.O. is saved: bags sold above the purchased stock, and a buyer above the
     * credit limit. The D.O. stays saved; the credit limit is enforced when it is confirmed.
     */
    private function saleWarnings(BusinessEntry $entry): ?string
    {
        if ($entry->page !== 'sale-voucher') {
            return null;
        }

        $warnings = [];
        $stock = $entry->yarn_type && ! $entry->isDirectDeal() ? app(SoldStock::class)->byQuality($entry->yarn_type)->first() : null;
        if ($stock && $stock['oversold'] > 0) {
            $warnings[] = "Oversold: {$stock['type']} is sold ".number_format($stock['sold']).' bags but only '
                .number_format($stock['purchased']).' are purchased, so '.number_format($stock['oversold']).' bags are oversold.';
        }

        $limit = (float) $entry->party?->credit_limit;
        if ($limit > 0 && ! $entry->confirmed_at) {
            $balance = app(PartyBalances::class)->creditUsed($entry->party);
            $after = round($balance + (float) $entry->amount, 2);
            if ($after > $limit) {
                $warnings[] = "Credit limit: {$entry->party->name} has a balance of Rs ".number_format($balance, 2)
                    .' and this D.O. would raise it to Rs '.number_format($after, 2)
                    .', above the Rs '.number_format($limit, 2).' limit. It cannot be confirmed on the Dashboard until this is solved.';
            }
        }

        return $warnings === [] ? null : implode(' ', $warnings);
    }
}
