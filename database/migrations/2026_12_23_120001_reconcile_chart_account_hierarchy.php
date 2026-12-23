<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::transaction(function (): void {
            $groupIds = DB::table('chart_accounts')->whereIn('code', [
                '1000', '4000', '9000', '10000', '11000', '12000', '14000', '15000',
                '16000', '17000', '23000', '24000', '25000', '27000',
            ])->pluck('id', 'code');

            DB::table('chart_accounts')->where('code', '14000')->update([
                'category' => 'cost_of_goods_sold',
                'normal_balance' => 'debit',
                'updated_at' => now(),
            ]);
            DB::table('chart_accounts')->where('code', '15000')->update([
                'category' => 'equity',
                'normal_balance' => 'debit',
                'updated_at' => now(),
            ]);

            $parentGroups = [
                '1100' => '11000', '1200' => '9000', '3100' => '1000',
                '3200' => '1000', '3300' => '1000', '3400' => '1000',
                '4100' => '17000', '4200' => '27000', '5100' => '14000',
                '6100' => '24000', '7100' => '27000', '8100' => '24000',
                '9100' => '25000', '14001' => '14000', '24001' => '24000',
            ];

            foreach ($parentGroups as $accountCode => $groupCode) {
                $accountId = DB::table('chart_accounts')->where('code', $accountCode)->value('id');
                if ($accountId) {
                    DB::table('chart_accounts')->where('id', $accountId)->update([
                        'parent_id' => $groupIds[$groupCode],
                        'updated_at' => now(),
                    ]);
                }
            }

            DB::table('chart_accounts')->where('code', '14001')->update([
                'category' => 'cost_of_goods_sold',
                'normal_balance' => 'debit',
                'updated_at' => now(),
            ]);

            $groupIdsByRole = [
                'owner_capital' => '1000', 'cash_in_hand' => '10000', 'cash_at_bank' => '10000',
                'cheque_on_hand' => '10000', 'input_tax' => '11000', 'inventory' => '12000',
                'output_tax' => '25000', 'brokerage_expense' => '4000', 'home_expenses' => '15000',
                'drawings' => '16000', 'sales_revenue' => '17000', 'other_income' => '27000',
                'other_expenses' => '24000', 'cost_of_goods_sold' => '14000',
                'operating_expenses' => '24000', 'trading_account' => '1000',
                'profit_loss_account' => '1000', 'partners_distribution' => '1000',
                'retained_earnings' => '1000', 'partner_current_accounts' => '1000',
            ];
            foreach ($groupIdsByRole as $role => $groupCode) {
                DB::table('chart_accounts')->where('posting_role', $role)->update([
                    'parent_id' => $groupIds[$groupCode],
                    'updated_at' => now(),
                ]);
            }

            DB::table('chart_accounts')->where('posting_role', 'home_expenses')->update([
                'category' => 'equity',
                'normal_balance' => 'debit',
                'updated_at' => now(),
            ]);
            DB::table('chart_accounts')->where('posting_role', 'cost_of_goods_sold')->update([
                'category' => 'cost_of_goods_sold',
                'normal_balance' => 'debit',
                'updated_at' => now(),
            ]);
        });
    }

    public function down(): void
    {
        throw new RuntimeException('The reconciled account hierarchy cannot be safely rolled back after journal activity is present.');
    }
};
