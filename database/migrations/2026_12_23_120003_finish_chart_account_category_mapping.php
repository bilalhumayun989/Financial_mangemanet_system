<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::table('chart_accounts')->where('code', '4210')->update([
            'category' => 'other_income',
            'normal_balance' => 'credit',
            'updated_at' => now(),
        ]);
    }

    public function down(): void
    {
        throw new RuntimeException('The chart category mapping cannot be safely rolled back after journal activity is present.');
    }
};
