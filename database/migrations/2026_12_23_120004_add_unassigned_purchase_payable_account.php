<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        if (DB::table('chart_accounts')->where('posting_role', 'unassigned_purchase_payable')->exists()) {
            return;
        }

        $parentId = DB::table('chart_accounts')->where('code', '8000')->value('id');
        if (! $parentId) {
            throw new RuntimeException('The Other Liability group is required before adding the unassigned purchase payable account.');
        }

        $code = 8001;
        while (DB::table('chart_accounts')->where('code', (string) $code)->exists() && $code <= 8999) {
            $code++;
        }
        if ($code > 8999) {
            throw new RuntimeException('The Other Liability group has no available code for unassigned purchase payables.');
        }

        DB::table('chart_accounts')->insert([
            'code' => (string) $code,
            'name' => 'Unassigned Purchase Payable',
            'category' => 'liabilities',
            'normal_balance' => 'credit',
            'parent_id' => $parentId,
            'posting_role' => 'unassigned_purchase_payable',
            'is_active' => true,
            'is_system' => true,
            'sort_order' => $code,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    public function down(): void
    {
        $accountId = DB::table('chart_accounts')->where('posting_role', 'unassigned_purchase_payable')->value('id');
        if (! $accountId) {
            return;
        }

        if (DB::table('journal_lines')->where('chart_account_id', $accountId)->exists()) {
            throw new RuntimeException('Unassigned purchase payables have journal activity and cannot be removed.');
        }

        DB::table('chart_accounts')->where('id', $accountId)->delete();
    }
};
