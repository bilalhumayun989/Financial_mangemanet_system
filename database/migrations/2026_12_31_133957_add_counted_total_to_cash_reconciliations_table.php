<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * A count can be one total. Its cash and cheques are then not known separately.
     */
    public function up(): void
    {
        Schema::table('cash_reconciliations', function (Blueprint $table) {
            $table->text('counted_total')->nullable();
            $table->text('counted_cash')->nullable()->change();
            $table->text('counted_cheque')->nullable()->change();
        });
    }

    public function down(): void
    {
        if (DB::table('cash_reconciliations')->whereNotNull('counted_total')->exists()) {
            throw new RuntimeException('Some counts were saved as one total. Rolling back would lose them.');
        }

        Schema::table('cash_reconciliations', function (Blueprint $table) {
            $table->dropColumn('counted_total');
            $table->text('counted_cash')->nullable(false)->change();
            $table->text('counted_cheque')->nullable(false)->change();
        });
    }
};
