<?php

namespace App\Http\Controllers;

use App\Models\BusinessEntry;
use App\Models\Party;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __invoke(Request $request): View
    {
        $range = in_array($request->query('range'), ['today','month','year'], true) ? $request->query('range') : 'month';
        $now = now();
        $from = match ($range) {
            'today' => $now->copy()->startOfDay(),
            'year' => $now->copy()->startOfYear(),
            default => $now->copy()->startOfMonth(),
        };
        $to = $now->copy()->endOfDay();
        $filtered = fn () => BusinessEntry::whereBetween('entry_date', [$from->toDateString(), $to->toDateString()]);
        $salePages = ['sale-voucher','bags-sale'];
        $purchasePages = ['purchase-voucher','bags-purchase'];
        $sale = (float) $filtered()->whereIn('page', $salePages)->sum('amount');
        $purchase = (float) $filtered()->whereIn('page', $purchasePages)->sum('amount');
        $hasSale = $filtered()->whereIn('page', $salePages)->exists();
        $hasPurchase = $filtered()->whereIn('page', $purchasePages)->exists();
        $cashEntries = $filtered()->whereIn('page',['cash-detail','cash-payment','cash-receipt'])->get();
        $cashBalance = (float) $cashEntries->sum(fn ($e) => (in_array($e->page,['cash-payment']) || in_array(strtolower((string)$e->entry_type), ['cash out','withdrawal','payment'], true) ? -1 : 1) * (float)$e->amount);
        $movements = BusinessEntry::whereIn('page', ['purchase-order','purchase-voucher','bags-purchase','sale-voucher','delivery-order','bags-sale'])->whereBetween('entry_date', [$from->toDateString(), $to->toDateString()])->orderBy('id')->get();
        $movementGroups = $movements->groupBy(fn ($entry) => $entry->reference ? 'ref:'.$entry->reference : 'entry:'.$entry->id);
        $effective = $movementGroups->map(function ($group) {
            return $group->first(fn ($row) => in_array($row->page, ['bags-purchase','bags-sale'], true))
                ?? $group->first(fn ($row) => in_array($row->page, ['purchase-order','delivery-order'], true))
                ?? $group->first();
        });
        $stock = $effective->sum(fn ($entry) => in_array($entry->page, ['purchase-order','purchase-voucher','bags-purchase'], true) ? (float)$entry->quantity : -(float)$entry->quantity);
        $stockTypes = $effective->groupBy(fn ($e) => $e->yarn_type ?: 'Unspecified')->map(fn ($group) => $group->sum(fn ($e) => in_array($e->page, ['purchase-order','purchase-voucher','bags-purchase'], true) ? (float)$e->quantity : -(float)$e->quantity))->filter(fn ($n) => $n > 0)->sortDesc();
        $pendingDos = $filtered()->whereIn('page',['delivery-order','sale-voucher'])->where('lifted',false)->with('party')->get();
        $pendingAmount = (float) $pendingDos->sum('amount');
        $receivable = (float) $filtered()->where('page','sale-voucher')->sum('amount');
        $payable = (float) $filtered()->where('page','purchase-voucher')->sum('amount');

        $year = $now->year;
        $yearEntries = BusinessEntry::whereBetween('entry_date', [$now->copy()->startOfYear()->toDateString(), $now->copy()->endOfYear()->toDateString()])->get();
        $months = collect(range(1,12))->map(fn ($month) => Carbon::create($year,$month,1)->format('M'));
        $monthlySale = collect(range(1,12))->map(fn ($month) => (float)$yearEntries->where('page','sale-voucher')->filter(fn ($e) => $e->entry_date->month === $month)->sum('amount'));
        $monthlyPurchase = collect(range(1,12))->map(fn ($month) => (float)$yearEntries->where('page','purchase-voucher')->filter(fn ($e) => $e->entry_date->month === $month)->sum('amount'));
        $monthlyProfit = $monthlySale->zip($monthlyPurchase)->map(fn ($pair) => $pair[0] - $pair[1]);
        $topBuyers = $filtered()->where('page','sale-voucher')->whereNotNull('party_id')->selectRaw('party_id, SUM(amount) as total')->groupBy('party_id')->orderByDesc('total')->with('party')->limit(5)->get();
        $recent = $filtered()->whereIn('page',['sale-voucher','purchase-voucher'])->with('party')->latest('entry_date')->latest()->limit(8)->get();
        $duePayments = $filtered()->whereIn('page',['purchase-voucher','sale-voucher'])->whereNotNull('party_id')->with('party')->latest('entry_date')->limit(8)->get();

        $hasReceivable = $filtered()->where('page','sale-voucher')->exists();
        $hasPayable = $filtered()->where('page','purchase-voucher')->exists();
        return view('dashboard', compact('range','sale','purchase','cashBalance','stock','stockTypes','pendingDos','pendingAmount','receivable','payable','months','monthlySale','monthlyPurchase','monthlyProfit','topBuyers','recent','duePayments','yearEntries','hasSale','hasPurchase','cashEntries','hasReceivable','hasPayable','effective'));
    }
}

