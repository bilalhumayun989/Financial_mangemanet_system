<?php

use App\Accounting\JournalPostingService;
use App\Models\BusinessEntry;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Validation\ValidationException;

return new class extends Migration
{
    /**
     * Vouchers already in the khata with an Invoice Sold To party get the new debit and credit too.
     * Vouchers of a closed year stay as they were closed.
     */
    public function up(): void
    {
        BusinessEntry::query()->directDeals()
            ->where(fn ($query) => $query->where('posted', true)->orWhereNotNull('confirmed_at'))
            ->orderBy('id')->get()
            ->each(function (BusinessEntry $entry): void {
                try {
                    app(JournalPostingService::class)->sync($entry);
                } catch (ValidationException) {
                    // A closed period or an inactive account: the voucher keeps its old posting.
                }
            });
    }

    /**
     * Journals are always made from the vouchers, so there is nothing to take back.
     */
    public function down(): void {}
};
