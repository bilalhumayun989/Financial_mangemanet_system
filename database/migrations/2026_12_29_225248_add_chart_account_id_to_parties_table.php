<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('parties', function (Blueprint $table) {
            $table->foreignId('chart_account_id')->nullable()->unique()->constrained()->restrictOnDelete();
        });
    }

    public function down(): void
    {
        if (DB::table('parties')->whereNotNull('chart_account_id')->exists()) {
            throw new RuntimeException('Some vouchers use a chart account as their party. Rolling back would lose that link.');
        }

        Schema::table('parties', function (Blueprint $table) {
            $table->dropConstrainedForeignId('chart_account_id');
        });
    }
};
