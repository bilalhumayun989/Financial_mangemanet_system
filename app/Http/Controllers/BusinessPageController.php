<?php

namespace App\Http\Controllers;

use App\Models\BusinessEntry;
use App\Models\Party;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Illuminate\Validation\Rule;

class BusinessPageController extends Controller
{
    public function show(Request $request, string $page): View|RedirectResponse
    {
        $config = config("business.pages.{$page}");
        abort_unless($config, 404);

        $entries = BusinessEntry::when($page !== 'searching-program', fn ($q) => $q->where('page', $page))
            ->when($request->filled('search'), fn ($q) => $q->where(fn ($sub) => $sub->where('reference', 'like', '%'.$request->search.'%')->orWhere('voucher_number', 'like', '%'.$request->search.'%')->orWhere('delivery_order_number', 'like', '%'.$request->search.'%')->orWhere('yarn_type', 'like', '%'.$request->search.'%')->orWhere('description', 'like', '%'.$request->search.'%')->orWhere('notes', 'like', '%'.$request->search.'%')->orWhereHas('party', fn ($party) => $party->where('name', 'like', '%'.$request->search.'%'))->orWhereHas('broker', fn ($broker) => $broker->where('name', 'like', '%'.$request->search.'%'))))
            ->with(['party','broker'])->latest('entry_date')->latest()->get();

        $movements = BusinessEntry::whereIn('page', ['purchase-order','purchase-voucher','bags-purchase','sale-voucher','delivery-order','bags-sale'])->orderBy('id')->get();
        $groups = $movements->groupBy(fn ($entry) => $entry->reference ? 'ref:'.$entry->reference : 'entry:'.$entry->id);
        $inventory = $groups->sum(function ($group) {
            $entry = $group->first(fn ($row) => in_array($row->page, ['bags-purchase','bags-sale'], true))
                ?? $group->first(fn ($row) => in_array($row->page, ['purchase-order','delivery-order'], true))
                ?? $group->first();
            return in_array($entry->page, ['purchase-order','purchase-voucher','bags-purchase'], true) ? (float) $entry->quantity : -(float) $entry->quantity;
        });
        $totals = [
            'inventory' => $inventory,
            'capital' => BusinessEntry::whereIn('page', ['capital-tracking','drawings'])->selectRaw("COALESCE(SUM(CASE WHEN page='drawings' THEN -amount ELSE amount END),0) as total")->value('total'),
        ];
        if ($page === 'balance-sheet') {
            $totals['party_balances'] = Party::query()->withSum(['businessEntries as activity_balance' => fn ($q) => $q->whereIn('page', ['cash-detail','purchase-voucher','sale-voucher'])], 'amount')->get();
        }

        $parties = Party::orderBy('name')->get();
        return view('business.page', ['pageKey' => $page, 'title' => $config[0], 'group' => $config[1], 'shortcut' => $config[2], 'effect' => $config[3], 'entries' => $entries, 'parties' => $parties, 'brokers' => $parties->where('type', 'Broker'), 'buyers' => $parties->where('type', 'Buyer'), 'suppliers' => $parties->where('type', 'Supplier'), 'totals' => $totals]);
    }

    public function store(Request $request, string $page): RedirectResponse
    {
        $config = config("business.pages.{$page}"); abort_unless($config, 404);
        $data = $this->validated($request, $config[3]);
        $data['page'] = $page;
        $data = $this->prepareVoucher($data, $page);
        BusinessEntry::create($data);
        return redirect()->route('business.page', $page)->with('success', 'Entry saved.');
    }

    public function update(Request $request, string $page, BusinessEntry $entry): RedirectResponse
    {
        abort_unless(config("business.pages.{$page}") && $entry->page === $page, 404);
        $data = $this->validated($request, config("business.pages.{$page}")[3]);
        $entry->update($this->prepareVoucher($data, $page));
        return redirect()->route('business.page', $page)->with('success', 'Entry updated.')->with('selected_entry', $entry->id);
    }

    public function destroy(string $page, BusinessEntry $entry): RedirectResponse
    {
        abort_unless(config("business.pages.{$page}") && $entry->page === $page, 404);
        $entry->delete();
        return redirect()->route('business.page', $page)->with('success', 'Entry deleted.');
    }

    private function validated(Request $request, string $effect): array
    {
        return $request->validate([
            'entry_date' => ['required', 'date'], 'reference' => ['nullable','string','max:100'],
            'party_id' => [in_array($request->route('page'), ['sale-voucher','purchase-voucher'], true) ? 'required' : 'nullable', Rule::exists('parties','id')->when($request->route('page') === 'sale-voucher', fn ($rule) => $rule->where('type','Buyer'))->when($request->route('page') === 'purchase-voucher', fn ($rule) => $rule->where('type','Supplier'))],
            'broker_id' => ['nullable', Rule::exists('parties','id')->where('type','Broker')], 'entry_type' => ['nullable','string','max:60'],
            'description' => ['required','string','max:200'], 'yarn_type' => ['nullable','string','max:100'],
            'quantity' => [$effect === 'goods_in' || $effect === 'goods_out' || $effect === 'bags_in' || $effect === 'bags_out' ? 'required' : 'nullable','numeric','min:0'],
            'unit_price' => [in_array($request->route('page'), ['sale-voucher','purchase-voucher'], true) ? 'required' : 'nullable','numeric','min:0'], 'amount' => ['nullable','numeric','min:0'], 'lifted' => ['nullable','boolean'], 'notes' => ['nullable','string','max:2000'],
            'voucher_number' => ['nullable','string','max:60'], 'contract_number' => ['nullable','string','max:60'], 'delivery_order_number' => ['nullable','string','max:60'],
            'due_date' => ['nullable','date'], 'booking_ref' => ['nullable','string','max:60'], 'inventory_number' => ['nullable','string','max:60'],
            'quality_code' => ['nullable','string','max:40'], 'line_narration' => ['nullable','string','max:200'],
            'tax_percent' => ['nullable','numeric','min:0','max:100'], 'tax_rate' => ['nullable','numeric','min:0'], 'sales_tax' => ['nullable','numeric','min:0'],
            'commission_account' => ['nullable','string','max:100'], 'commission_pb' => ['nullable','string','max:100'], 'invoice_name' => ['nullable','string','max:150'], 'sold_to' => ['nullable','string','max:150'],
            'invoice_sold' => ['nullable','boolean'], 'invoice_rate_percent' => ['nullable','numeric','min:0','max:100'], 'it_amount' => ['nullable','numeric','min:0'], 'it_received_amount' => ['nullable','numeric','min:0'], 'freight' => ['nullable','boolean'],
            'invoice_rate' => ['nullable','numeric','min:0'], 'invoice_received_amount' => ['nullable','numeric','min:0'], 'invoice_sale_date' => ['nullable','date'], 'remarks' => ['nullable','string','max:2000'], 'bilty_amount' => ['nullable','numeric','min:0'],
        ]);
    }

    private function prepareVoucher(array $data, string $page): array
    {
        if (! in_array($page, ['sale-voucher','purchase-voucher'], true)) return $data;
        $base = (float) ($data['quantity'] ?? 0) * (float) ($data['unit_price'] ?? 0);
        $tax = round($base * (float) ($data['tax_percent'] ?? 0) / 100, 2);
        $data['sales_tax'] = $tax;
        $data['amount'] = round($base + $tax, 2);
        $data['entry_type'] = $data['entry_type'] ?: ($page === 'sale-voucher' ? 'Outward' : 'Inward');
        $data['description'] = $data['description'] ?: ($data['yarn_type'] ?? 'Sale voucher');
        $data['reference'] = $data['voucher_number'] ?: $data['reference'];
        return $data;
    }
}
