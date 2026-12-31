<?php

use App\Models\BusinessEntry;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Cash vouchers remember the bank they were paid through, and every cash count is kept.
     * The amounts and remarks of a count are text columns because they are stored encrypted.
     */
    public function up(): void
    {
        Schema::table('business_entries', function (Blueprint $table) {
            $table->foreignId('bank_account_id')->nullable()->constrained('chart_accounts')->restrictOnDelete();
        });

        Schema::create('cash_reconciliations', function (Blueprint $table) {
            $table->id();
            $table->date('reconciled_on')->index();
            $table->boolean('is_opening')->default(false);
            $table->text('system_cash');
            $table->text('counted_cash');
            $table->text('system_cheque');
            $table->text('counted_cheque');
            $table->text('notes')->nullable();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('journal_entry_id')->nullable()->constrained()->nullOnDelete();
            $table->timestamps();
        });

        BusinessEntry::query()->where('payment_method', 'Cheque on Hand')->update(['payment_method' => 'Cheque']);
    }

    public function down(): void
    {
        if (DB::table('business_entries')->whereNotNull('bank_account_id')->exists() || DB::table('cash_reconciliations')->exists()) {
            throw new RuntimeException('Banks on vouchers or cash reconciliations are already saved. Rolling back would lose them.');
        }

        Schema::drop('cash_reconciliations');
        Schema::table('business_entries', function (Blueprint $table) {
            $table->dropConstrainedForeignId('bank_account_id');
        });
    }
};
