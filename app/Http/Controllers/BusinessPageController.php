<?php

namespace App\Http\Controllers;

use App\Models\BusinessEntry;
use App\Models\Party;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class BusinessPageController extends Controller
{
    public function show(Request $request, string $page): View|RedirectResponse
    {
        $config = config("business.pages.{$page}");
        abort_unless($config, 404);

        $entries = BusinessEntry::when($page !== 'searching-program', fn ($q) => $q->where('page', $page))
            ->when($request->filled('search'), fn ($q) => $q->where(fn ($sub) => $sub->where('reference', 'like', '%'.$request->search.'%')->orWhere('description', 'like', '%'.$request->search.'%')->orWhere('notes', 'like', '%'.$request->search.'%')))
            ->latest('entry_date')->latest()->get();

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

        return view('business.page', ['pageKey' => $page, 'title' => $config[0], 'group' => $config[1], 'shortcut' => $config[2], 'effect' => $config[3], 'entries' => $entries, 'parties' => Party::orderBy('name')->get(), 'totals' => $totals]);
    }

    public function store(Request $request, string $page): RedirectResponse
    {
        $config = config("business.pages.{$page}"); abort_unless($config, 404);
        $data = $this->validated($request, $config[3]);
        $data['page'] = $page;
        BusinessEntry::create($data);
        return redirect()->route('business.page', $page)->with('success', 'Entry saved.');
    }

    public function update(Request $request, string $page, BusinessEntry $entry): RedirectResponse
    {
        abort_unless(config("business.pages.{$page}") && $entry->page === $page, 404);
        $entry->update($this->validated($request, config("business.pages.{$page}")[3]));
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
            'party_id' => ['nullable','exists:parties,id'], 'entry_type' => ['nullable','string','max:60'],
            'description' => ['required','string','max:200'], 'yarn_type' => ['nullable','string','max:100'],
            'quantity' => [$effect === 'goods_in' || $effect === 'goods_out' || $effect === 'bags_in' || $effect === 'bags_out' ? 'required' : 'nullable','numeric','min:0'],
            'unit_price' => ['nullable','numeric','min:0'], 'amount' => ['nullable','numeric','min:0'], 'lifted' => ['nullable','boolean'], 'notes' => ['nullable','string','max:2000'],
        ]);
    }
}
