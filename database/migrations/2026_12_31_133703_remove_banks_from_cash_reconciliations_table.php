<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Cash Reconciliation is for cash and cheques only. Bank balances somebody already saved are not deleted.
     */
    public function up(): void
    {
        if (DB::table('cash_reconciliations')->whereNotNull('banks')->exists()) {
            return;
        }

        Schema::table('cash_reconciliations', function (Blueprint $table) {
            $table->dropColumn('banks');
        });
    }

    public function down(): void
    {
        if (! Schema::hasColumn('cash_reconciliations', 'banks')) {
            Schema::table('cash_reconciliations', function (Blueprint $table) {
                $table->longText('banks')->nullable();
            });
        }
    }
};
