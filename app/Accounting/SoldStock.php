<?php

namespace App\Accounting;

use App\Models\BusinessEntry;
use Illuminate\Support\Collection;

class SoldStock
{
    /**
     * Bags purchased and sold per yarn quality, counting every saved purchase and every saved D.O.
     * Bags sold above the purchased bags are oversold; the rest was sold from stock. Direct deals
     * (Invoice Sold To) never touch the stock.
     *
     * @return Collection<string, array{type: string, code: ?string, purchased: float, sold: float, from_stock: float, oversold: float}>
     */
    public function byQuality(?string $yarnType = null): Collection
    {
        return BusinessEntry::query()
            ->whereIn('page', ['purchase-voucher', 'sale-voucher', 'delivery-order'])
            ->where(fn ($query) => $query->where('page', '!=', 'delivery-order')->orWhereNotNull('contract_number'))
            ->ownTrade()
            ->when($yarnType !== null, fn ($query) => $query->where('yarn_type', $yarnType))
            ->orderBy('id')
            ->get(['id', 'page', 'reference', 'yarn_type', 'quality_code', 'description', 'quantity'])
            // An old D.O. and its sale voucher share one reference and are the same bags.
            ->groupBy(fn (BusinessEntry $entry): string => $entry->reference ? 'ref:'.$entry->reference : 'entry:'.$entry->id)
            ->map(fn (Collection $group): BusinessEntry => $group->firstWhere('page', 'delivery-order') ?? $group->first())
            ->groupBy(fn (BusinessEntry $entry): string => mb_strtolower(trim($this->qualityName($entry))))
            ->map(function (Collection $entries): array {
                [$purchases, $sales] = $entries->partition('page', 'purchase-voucher');
                $purchased = (float) $purchases->sum('quantity');
                $sold = (float) $sales->sum('quantity');
                $oversold = max(0.0, $sold - $purchased);

                return [
                    'type' => $this->qualityName($entries->first()),
                    'code' => $entries->firstWhere('quality_code', '!=', null)?->quality_code,
                    'purchased' => $purchased,
                    'sold' => $sold,
                    'from_stock' => $sold - $oversold,
                    'oversold' => $oversold,
                ];
            });
    }

    private function qualityName(BusinessEntry $entry): string
    {
        return $entry->yarn_type ?: $entry->description ?: 'Unspecified';
    }
}
