<?php

namespace App\Accounting;

use App\Models\BusinessEntry;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class BusinessEntryRemover
{
    public function __construct(private YearEndProfitDistributionService $yearEnd) {}

    /**
     * Deletes a saved entry and its journal. A cash voucher is deleted whole, with all its lines.
     */
    public function remove(BusinessEntry $entry): void
    {
        DB::transaction(function () use ($entry): void {
            $lockedEntry = BusinessEntry::query()->lockForUpdate()->findOrFail($entry->id);
            if ($lockedEntry->confirmed_at) {
                throw ValidationException::withMessages(['confirmed_at' => 'Confirmed D.O.s are locked and cannot be deleted.']);
            }
            $this->yearEnd->assertDateOpen($lockedEntry->entry_date);

            if (in_array($lockedEntry->page, ['cash-payment', 'cash-receipt'], true)) {
                BusinessEntry::query()->where('page', $lockedEntry->page)
                    ->where('voucher_number', $lockedEntry->voucher_number)
                    ->get()
                    ->each(function (BusinessEntry $voucherLine): void {
                        $this->yearEnd->assertDateOpen($voucherLine->entry_date);
                        $voucherLine->delete();
                    });

                return;
            }
            if ($lockedEntry->page === 'sale-contract' && BusinessEntry::whereIn('page', ['sale-voucher', 'delivery-order'])->where('contract_number', $lockedEntry->contract_number)->exists()) {
                throw ValidationException::withMessages(['contract_number' => 'This contract has issued delivery orders and cannot be deleted.']);
            }
            $lockedEntry->delete();
        });
    }
}
