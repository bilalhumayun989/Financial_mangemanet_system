<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * The bank balances of an opening or a count, as an encrypted list.
     */
    public function up(): void
    {
        Schema::table('cash_reconciliations', function (Blueprint $table) {
            $table->longText('banks')->nullable();
        });
    }

    public function down(): void
    {
        if (DB::table('cash_reconciliations')->whereNotNull('banks')->exists()) {
            throw new RuntimeException('Bank balances are already saved in the reconciliation log. Rolling back would lose them.');
        }

        Schema::table('cash_reconciliations', function (Blueprint $table) {
            $table->dropColumn('banks');
        });
    }
};
