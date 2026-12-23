<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * @var array<int, array{0: string, 1: string, 2: string}>
     */
    private array $groups = [
        ['1000', 'Capital A/C', 'equity'],
        ['2000', 'Long term liability', 'liabilities'],
        ['3000', 'Property', 'assets'],
        ['4000', 'Brokers Accounts (Selling Expense)', 'operating_expenses'],
        ['5000', 'Brokers', 'liabilities'],
        ['6000', 'Cotton mills Suppliers', 'liabilities'],
        ['7000', 'PC mills Suppliers', 'liabilities'],
        ['8000', 'Other Liability', 'liabilities'],
        ['9000', 'Fixed Assets - Tangible', 'assets'],
        ['10000', 'Cash & Bank', 'assets'],
        ['11000', 'Advances & Other Receivable', 'assets'],
        ['12000', 'Stock Cotton Yarn', 'assets'],
        ['13000', 'Stock Cotton Yarn 2', 'assets'],
        ['14000', 'Stock Cotton', 'assets'],
        ['15000', 'Home Expense', 'operating_expenses'],
        ['16000', 'Drawings Partners', 'equity'],
        ['17000', 'Sales Accounts 1', 'revenue'],
        ['18000', 'Hassan Aslam Yarn MKT', 'revenue'],
        ['19000', 'Sales Accounts 2', 'revenue'],
        ['20000', 'Sales Accounts 3', 'revenue'],
        ['21000', 'Sales Account', 'revenue'],
        ['22000', 'Transaction Account', 'assets'],
        ['23000', 'Other Receivable (Suspense A/C)', 'assets'],
        ['24000', 'Administrative Exp Office', 'operating_expenses'],
        ['25000', 'Property Tax', 'taxes_statutory'],
        ['26000', 'Brokery Khata (Total)', 'liabilities'],
        ['27000', 'MISC & Commission Income', 'other_income'],
    ];

    public function up(): void
    {
        Schema::table('chart_accounts', function (Blueprint $table): void {
            $table->string('code', 5)->change();
            $table->string('party_code_start', 5)->nullable()->change();
            $table->string('party_code_end', 5)->nullable()->change();
            $table->string('subaccount_code_start', 5)->nullable()->change();
            $table->string('subaccount_code_end', 5)->nullable()->change();
            $table->unsignedInteger('sort_order')->default(0)->change();
        });

        DB::transaction(function (): void {
            foreach ([
                '5100' => ['14001', 'assets', 'Stock Cotton'],
                '5110' => ['14002', 'assets', 'Stock Cotton'],
                '6100' => ['24001', 'operating_expenses', 'Administrative Exp Office'],
                '6150' => ['24002', 'operating_expenses', 'Administrative Exp Office'],
            ] as $oldCode => [$newCode, $category, $parentName]) {
                $accountId = DB::table('chart_accounts')->where('code', $oldCode)->value('id');
                $parentId = DB::table('chart_accounts')->where('name', $parentName)->value('id');
                if ($accountId && ! DB::table('chart_accounts')->where('code', $newCode)->exists()) {
                    DB::table('chart_accounts')->where('id', $accountId)->update([
                        'code' => $newCode,
                        'category' => $category,
                        'updated_at' => now(),
                    ]);
                }
            }

            $ids = [];
            foreach ($this->groups as [$code, $name, $category]) {
                $id = DB::table('chart_accounts')->where('code', $code)->value('id');
                $values = [
                    'name' => $name,
                    'category' => $category,
                    'normal_balance' => in_array($category, ['assets', 'cost_of_goods_sold', 'operating_expenses', 'other_expenses'], true) ? 'debit' : 'credit',
                    'parent_id' => null,
                    'party_type' => null,
                    'party_code_start' => null,
                    'party_code_end' => null,
                    'party_id' => null,
                    'posting_role' => null,
                    'subaccount_code_start' => null,
                    'subaccount_code_end' => null,
                    'is_active' => true,
                    'is_system' => true,
                    'sort_order' => (int) $code,
                    'updated_at' => now(),
                ];

                if ($id) {
                    DB::table('chart_accounts')->where('id', $id)->update($values);
                } else {
                    $id = DB::table('chart_accounts')->insertGetId([
                        ...$values,
                        'code' => $code,
                        'created_at' => now(),
                    ]);
                }

                $ids[$code] = $id;
            }

            $roleGroups = [
                'owner_capital' => '1000', 'cash_in_hand' => '10000', 'cash_at_bank' => '10000',
                'cheque_on_hand' => '10000', 'input_tax' => '11000', 'inventory' => '12000',
                'output_tax' => '25000', 'brokerage_expense' => '4000', 'home_expenses' => '15000',
                'drawings' => '16000', 'sales_revenue' => '17000', 'other_income' => '27000',
                'other_expenses' => '24000', 'cost_of_goods_sold' => '14000',
                'operating_expenses' => '24000', 'trading_account' => '1000',
                'profit_loss_account' => '1000', 'partners_distribution' => '1000',
                'retained_earnings' => '1000', 'partner_current_accounts' => '1000',
            ];

            foreach ($roleGroups as $role => $groupCode) {
                DB::table('chart_accounts')->where('posting_role', $role)->update([
                    'parent_id' => $ids[$groupCode],
                    'updated_at' => now(),
                ]);
            }

            $partyGroups = ['Buyer' => '23000', 'Supplier' => '6000', 'Broker' => '5000'];
            foreach ($partyGroups as $type => $groupCode) {
                $control = DB::table('chart_accounts')->where('party_type', $type)->first();
                if (! $control) {
                    continue;
                }

                $start = (int) $groupCode + 1;
                $end = (int) $groupCode + 999;
                DB::table('chart_accounts')->where('id', $control->id)->update([
                    'parent_id' => $ids[$groupCode],
                    'party_code_start' => (string) $start,
                    'party_code_end' => (string) $end,
                    'updated_at' => now(),
                ]);

                $children = DB::table('chart_accounts')->where('parent_id', $control->id)->orderBy('id')->get();
                $nextCode = $start;
                foreach ($children as $child) {
                    if ($nextCode > $end) {
                        throw new RuntimeException("The {$type} account range is full.");
                    }
                    DB::table('chart_accounts')->where('id', $child->id)->update([
                        'code' => (string) $nextCode,
                        'updated_at' => now(),
                    ]);
                    if ($child->party_id) {
                        DB::table('parties')->where('id', $child->party_id)->update([
                            'account_code' => (string) $nextCode,
                            'updated_at' => now(),
                        ]);
                    }
                    $nextCode++;
                }
            }

        });
    }

    public function down(): void
    {
        throw new RuntimeException('The chart range migration cannot be safely rolled back after account codes are reassigned.');
    }
};
