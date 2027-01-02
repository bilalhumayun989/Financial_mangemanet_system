<?php

namespace App\Http\Controllers;

use App\Accounting\SoldStock;
use App\Models\BusinessEntry;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __invoke(Request $request, SoldStock $soldStock): View
    {
        $range = in_array($request->query('range'), ['today', 'month', 'year'], true) ? $request->query('range') : 'month';
        $now = now();
        $from = match ($range) {
            'today' => $now->copy()->startOfDay(),
            'year' => $now->copy()->startOfYear(),
            default => $now->copy()->startOfMonth(),
        };
        $to = $now->copy()->endOfDay();
        $filtered = fn () => BusinessEntry::whereDate('entry_date', '>=', $from->toDateString())
            ->whereDate('entry_date', '<=', $to->toDateString());
        $salePages = ['sale-voucher'];
        $purchasePages = ['purchase-voucher'];
        $sale = (float) $filtered()->whereIn('page', $salePages)->ownTrade()->whereNotNull('confirmed_at')->sum('amount');
        $purchase = (float) $filtered()->whereIn('page', $purchasePages)->ownTrade()->sum('amount');
        $hasSale = $filtered()->whereIn('page', $salePages)->ownTrade()->whereNotNull('confirmed_at')->exists();
        $hasPurchase = $filtered()->whereIn('page', $purchasePages)->ownTrade()->exists();
        $cashEntries = $filtered()->whereIn('page', ['cash-detail', 'cash-payment', 'cash-receipt'])->get();
        $cashBalance = (float) $cashEntries->sum(fn ($e) => (in_array($e->page, ['cash-payment']) || in_array(strtolower((string) $e->entry_type), ['cash out', 'withdrawal', 'payment'], true) ? -1 : 1) * (float) $e->amount);
        $movements = BusinessEntry::whereIn('page', ['purchase-voucher', 'sale-voucher', 'delivery-order'])
            ->where(fn ($query) => $query->where('page', 'purchase-voucher')->orWhere(fn ($sale) => $sale->whereIn('page', ['sale-voucher', 'delivery-order'])->where('lifted', true)))
            ->where(fn ($query) => $query->where('page', '!=', 'delivery-order')->orWhereNotNull('contract_number'))
            ->whereDate('entry_date', '>=', $from->toDateString())
            ->whereDate('entry_date', '<=', $to->toDateString())
            ->ownTrade()->orderBy('id')->get();
        $movementGroups = $movements->groupBy(fn ($entry) => $entry->reference ? 'ref:'.$entry->reference : 'entry:'.$entry->id);
        $effective = $movementGroups->map(function ($group) {
            return $group->first(fn ($row) => $row->page === 'delivery-order') ?? $group->first();
        });
        $stock = $effective->sum(fn ($entry) => $entry->page === 'purchase-voucher' ? (float) $entry->quantity : -(float) $entry->quantity);
        $stockTypes = $effective->groupBy(fn ($entry) => ($entry->quality_code ? $entry->quality_code.' · ' : '').($entry->yarn_type ?: 'Unspecified'))->map(fn ($group) => $group->sum(fn ($entry) => $entry->page === 'purchase-voucher' ? (float) $entry->quantity : -(float) $entry->quantity))->filter(fn ($quantity) => $quantity > 0)->sortDesc();
        $unconfirmedDos = BusinessEntry::whereIn('page', ['delivery-order', 'sale-voucher'])
            ->where(fn ($query) => $query->where('page', '!=', 'delivery-order')->orWhereNotNull('contract_number'))
            ->whereNull('confirmed_at')->with('party')
            ->latest('entry_date')->latest()->get()
            ->unique(fn ($entry) => $entry->delivery_order_number ?: $entry->reference ?: 'entry:'.$entry->id)->values();
        $draftDos = $unconfirmedDos->where('posted', true)->values();
        $unpostedDoCount = $unconfirmedDos->where('posted', false)->count();
        // Everything the Day Book still waits to post, of every date.
        $dayBookEntries = BusinessEntry::query()->whereIn('page', [...array_keys(AccountsReportController::DAY_BOOK_PAGES), 'drawings'])
            ->where('posted', false)->with('party')->orderBy('entry_date')->orderBy('id')->get();
        $dayBookPages = AccountsReportController::DAY_BOOK_PAGES;
        $overridePinConfigured = filled(config('app.sale_do_override_pin'));
        $pendingDos = $filtered()->whereIn('page', ['delivery-order', 'sale-voucher'])->where(fn ($query) => $query->where('page', '!=', 'delivery-order')->orWhereNotNull('contract_number'))->whereNotNull('confirmed_at')->where('lifted', false)->with('party')->get()
            ->unique(fn ($entry) => $entry->delivery_order_number ?: $entry->reference ?: 'entry:'.$entry->id)->values();
        $pendingAmount = (float) $pendingDos->sum('amount');
        // In a direct deal the Invoice Sold To party owes us a purchase, and we owe it a sale.
        $directPurchases = (float) $filtered()->where('page', 'purchase-voucher')->directDeals()->sum('amount');
        $directSales = (float) $filtered()->where('page', 'sale-voucher')->directDeals()->whereNotNull('confirmed_at')->sum('amount');
        $receivable = $sale + $directSales + $directPurchases;
        $payable = $purchase + $directPurchases + $directSales;

        $year = $now->year;
        $yearEntries = BusinessEntry::whereDate('entry_date', '>=', $now->copy()->startOfYear()->toDateString())
            ->whereDate('entry_date', '<=', $now->copy()->endOfYear()->toDateString())->ownTrade()->get();
        $months = collect(range(1, 12))->map(fn ($month) => Carbon::create($year, $month, 1)->format('M'));
        $monthlySale = collect(range(1, 12))->map(fn ($month) => (float) $yearEntries->where('page', 'sale-voucher')->whereNotNull('confirmed_at')->filter(fn ($e) => $e->entry_date->month === $month)->sum('amount'));
        $monthlyPurchase = collect(range(1, 12))->map(fn ($month) => (float) $yearEntries->where('page', 'purchase-voucher')->filter(fn ($e) => $e->entry_date->month === $month)->sum('amount'));
        $monthlyProfit = $monthlySale->zip($monthlyPurchase)->map(fn ($pair) => $pair[0] - $pair[1]);
        $allBuyers = $filtered()->where('page', 'sale-voucher')->whereNotNull('confirmed_at')->whereNotNull('party_id')->with('party')->get()
            ->groupBy('party_id')->map(fn ($sales) => $sales->first()->setAttribute('total', round((float) $sales->sum('amount'), 2)))
            ->sortByDesc('total')->values();
        $topBuyers = $allBuyers->take(5);
        $otherBuyers = ['count' => $allBuyers->skip(5)->count(), 'total' => round((float) $allBuyers->skip(5)->sum('total'), 2)];
        $recent = $filtered()->where(fn ($query) => $query->where('page', 'purchase-voucher')->orWhere(fn ($sale) => $sale->where('page', 'sale-voucher')->whereNotNull('confirmed_at')))->with('party')->latest('entry_date')->latest()->limit(8)->get();
        $duePayments = $filtered()->where(fn ($query) => $query->where('page', 'purchase-voucher')->orWhere(fn ($sale) => $sale->where('page', 'sale-voucher')->whereNotNull('confirmed_at')))->whereNotNull('party_id')->with('party')->latest('entry_date')->limit(8)->get();

        $oversoldStock = $soldStock->byQuality()->where('oversold', '>', 0)->sortByDesc('oversold')->values();
        $hasReceivable = $receivable > 0;
        $hasPayable = $payable > 0;

        return view('dashboard', compact('range', 'sale', 'purchase', 'cashBalance', 'stock', 'stockTypes', 'draftDos', 'unpostedDoCount', 'dayBookEntries', 'dayBookPages', 'overridePinConfigured', 'pendingDos', 'pendingAmount', 'receivable', 'payable', 'months', 'monthlySale', 'monthlyPurchase', 'monthlyProfit', 'topBuyers', 'otherBuyers', 'recent', 'duePayments', 'yearEntries', 'hasSale', 'hasPurchase', 'cashEntries', 'hasReceivable', 'hasPayable', 'effective', 'oversoldStock'));
    }
}
