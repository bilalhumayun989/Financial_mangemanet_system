<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Invoice Name and Sold To become links to a saved party. Names already typed on vouchers are
     * linked when exactly one buyer or supplier has that name; any other name stays as text.
     */
    public function up(): void
    {
        Schema::table('business_entries', function (Blueprint $table) {
            $table->foreignId('invoice_party_id')->nullable()->after('invoice_name')->constrained('parties')->nullOnDelete();
            $table->foreignId('sold_to_party_id')->nullable()->after('sold_to')->constrained('parties')->nullOnDelete();
        });

        $partyIds = DB::table('parties')->whereIn('type', ['Buyer', 'Supplier'])->get(['id', 'name'])
            ->groupBy(fn (object $party): string => mb_strtolower(trim($party->name)))
            ->filter(fn ($parties): bool => $parties->count() === 1)
            ->map(fn ($parties): int => $parties->first()->id);

        foreach (['invoice_name' => 'invoice_party_id', 'sold_to' => 'sold_to_party_id'] as $nameColumn => $idColumn) {
            DB::table('business_entries')->whereIn('page', ['purchase-voucher', 'sale-voucher', 'delivery-order'])
                ->whereNotNull($nameColumn)->distinct()->pluck($nameColumn)
                ->each(function (string $name) use ($partyIds, $nameColumn, $idColumn): void {
                    if ($partyId = $partyIds->get(mb_strtolower(trim($name)))) {
                        DB::table('business_entries')->whereIn('page', ['purchase-voucher', 'sale-voucher', 'delivery-order'])
                            ->where($nameColumn, $name)->update([$idColumn => $partyId]);
                    }
                });
        }
    }

    public function down(): void
    {
        Schema::table('business_entries', function (Blueprint $table) {
            $table->dropConstrainedForeignId('invoice_party_id');
            $table->dropConstrainedForeignId('sold_to_party_id');
        });
    }
};
