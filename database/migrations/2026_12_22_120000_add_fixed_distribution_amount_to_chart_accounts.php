<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('chart_accounts', function (Blueprint $table): void {
            $table->decimal('fixed_distribution_amount', 14, 2)->nullable()->after('profit_share_percentage');
        });
    }

    public function down(): void
    {
        Schema::table('chart_accounts', function (Blueprint $table): void {
            $table->dropColumn('fixed_distribution_amount');
        });
    }
};
