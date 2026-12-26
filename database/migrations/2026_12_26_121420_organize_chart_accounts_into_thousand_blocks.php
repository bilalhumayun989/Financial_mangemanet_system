<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Account => [new code, short explanation]. Accounts keep their id, so every
     * posted entry stays on the same account; only the number changes.
     *
     * @var array<string, array{0: string, 1: string}>
     */
    private array $roleAccounts = [
        'owner_capital' => ['1001', 'Money the owner invested'],
        'retained_earnings' => ['1002', 'Old profits kept inside'],
        'trading_account' => ['1003', 'Year-end gross profit'],
        'profit_loss_account' => ['1004', 'Year-end net profit'],
        'partners_distribution' => ['1005', 'Year-end profit sharing'],
        'brokerage_expense' => ['4001', 'Brokerage cost, posted automatically'],
        'unassigned_purchase_payable' => ['8001', 'Purchases without a supplier'],
        'cash_in_hand' => ['10001', 'Cash with us'],
        'cash_at_bank' => ['10002', 'Money in the bank'],
        'cheque_on_hand' => ['10003', 'Cheques not cleared yet'],
        'input_tax' => ['11001', 'Tax paid on purchases'],
        'inventory' => ['12001', 'Value of all yarn'],
        'cost_of_goods_sold' => ['14001', 'Purchase cost of sales'],
        'home_expenses' => ['15001', 'Daily house expense entries'],
        'drawings' => ['16001', 'Money taken for self'],
        'sales_revenue' => ['17001', 'All sale voucher amounts'],
        'operating_expenses' => ['24001', 'General office expenses'],
        'other_expenses' => ['24005', 'Bank fees and interest'],
        'output_tax' => ['25002', 'Tax collected on sales'],
        'other_income' => ['27002', 'Interest and other income'],
        'partner_current_accounts' => ['28000', 'Each partner\'s profit share'],
    ];

    /**
     * Old code => [expected name, new code, parent group, short explanation].
     *
     * @var array<string, array{0: string, 1: string, 2: string, 3: string}>
     */
    private array $plainAccounts = [
        '2210' => ['Long-Term Loans', '2001', '2000', 'Bank and other loans'],
        '1210' => ['Land and Buildings', '3001', '3000', 'Office, godown and land'],
        '2160' => ['Accrued Expenses', '8002', '8000', 'Bills not paid yet'],
        '1220' => ['Furniture and Fixtures', '9001', '9000', 'Tables, chairs and fittings'],
        '1230' => ['Machinery and Equipment', '9002', '9000', 'Machines and tools'],
        '1240' => ['Vehicles', '9003', '9000', 'Cars, bikes and trucks'],
        '1250' => ['Computer and IT Equipment', '9004', '9000', 'Computers and printers'],
        '1160' => ['Prepaid Expenses', '11002', '11000', 'Paid before due date'],
        '1260' => ['Long-Term Deposits', '11003', '11000', 'Security deposits we gave'],
        '4120' => ['Other Sales Revenue', '17002', '17000', 'Sales without a voucher'],
        '6120' => ['Salaries and Wages', '24002', '24000', 'Staff pay'],
        '6130' => ['Rent and Utilities', '24003', '24000', 'Rent, electricity and gas'],
        '6140' => ['Freight and Delivery', '24004', '24000', 'Transport and delivery cost'],
        '9110' => ['Income Tax Payable', '25001', '25000', 'Income tax we owe'],
        '4210' => ['Service Revenue', '27001', '27000', 'Income from services'],
    ];

    /**
     * Empty duplicates of a thousand group or of another account: old code => [name, group].
     *
     * @var array<string, array{0: string, 1: string}>
     */
    private array $duplicates = [
        '1100' => ['Current Assets', '11000'],
        '1130' => ['Accounts Receivable', '23000'],
        '1200' => ['Non-Current Assets', '9000'],
        '2100' => ['Current Liabilities', '2000'],
        '2110' => ['Accounts Payable', '6000'],
        '2150' => ['Broker Commission Payable', '5000'],
        '2200' => ['Non-Current Liabilities', '2000'],
        '3100' => ['Owner\'s Equity', '1000'],
        '3300' => ['Retained Earnings', '1000'],
        '3400' => ['Period Closing Accounts', '1000'],
        '4100' => ['Operating Revenue', '17000'],
        '4200' => ['Other Revenue', '27000'],
        '7100' => ['Non-Operating Income', '27000'],
        '8100' => ['Finance and Other Expenses', '24000'],
        '9100' => ['Tax Accounts', '25000'],
        '14001' => ['Cost of Sales', '14000'],
        '24001' => ['General Operating Expenses', '24000'],
    ];

    /**
     * @var array<string, string>
     */
    private array $groupDescriptions = [
        '1000' => 'Owner\'s money in business',
        '2000' => 'Loans over one year',
        '3000' => 'Land and buildings owned',
        '4000' => 'Brokerage we spend',
        '5000' => 'Outside brokers we pay',
        '6000' => 'Suppliers we pay',
        '7000' => 'PC mills only',
        '8000' => 'Other money we owe',
        '9000' => 'Furniture, machines and vehicles',
        '10000' => 'Cash, bank and cheques',
        '11000' => 'Advances and refunds due',
        '12000' => 'Main yarn stock',
        '13000' => 'Second yarn stock',
        '14000' => 'Cost of yarn sold',
        '15000' => 'Owner\'s house spending',
        '16000' => 'Money owner takes out',
        '17000' => 'Main sales group',
        '18000' => 'Hassan Aslam sales only',
        '19000' => 'Extra sales group',
        '20000' => 'Extra sales group',
        '21000' => 'Extra sales group',
        '22000' => 'Temporary entries only',
        '23000' => 'Buyers who owe us',
        '24000' => 'Office running costs',
        '25000' => 'Taxes we owe',
        '26000' => 'B.name brokerage accounts',
        '27000' => 'Income other than sales',
    ];

    public function up(): void
    {
        Schema::table('chart_accounts', function (Blueprint $table): void {
            $table->string('description', 60)->nullable()->after('name');
            $table->json('extra_code_blocks')->nullable()->after('subaccount_code_end');
        });
        Schema::create('chart_account_code_backups', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('chart_account_id');
            $table->json('original');
            $table->timestamps();
        });

        DB::transaction(function (): void {
            $accounts = DB::table('chart_accounts')->orderBy('id')->get();
            foreach ($accounts as $account) {
                DB::table('chart_account_code_backups')->insert([
                    'chart_account_id' => $account->id,
                    'original' => json_encode($account),
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }

            $byCode = $accounts->keyBy('code');
            $groupIds = $accounts->filter(fn (object $account): bool => (int) $account->code % 1000 === 0
                && $account->parent_id === null)->pluck('id', 'code');
            $newCodes = [];

            foreach ($this->plainAccounts as $oldCode => [$name, $newCode, $groupCode, $description]) {
                $account = $byCode->get((string) $oldCode);
                if ($account && $account->name === $name && ! $account->posting_role && $groupIds->has($groupCode)) {
                    $newCodes[$account->id] = $newCode;
                    $this->update($account->id, ['parent_id' => $groupIds[$groupCode], 'description' => $description]);
                }
            }

            foreach ($this->roleAccounts as $role => [$newCode, $description]) {
                $account = $accounts->firstWhere('posting_role', $role);
                $groupCode = (string) (intdiv((int) $newCode, 1000) * 1000);
                $isGroup = $newCode === $groupCode;
                if (! $account || (! $isGroup && ! $groupIds->has($groupCode)) || ($isGroup && $byCode->has($newCode))) {
                    continue;
                }
                $newCodes[$account->id] = $newCode;
                $this->update($account->id, [
                    'parent_id' => $isGroup ? null : $groupIds[$groupCode],
                    'description' => $description,
                    ...($isGroup ? ['subaccount_code_start' => '28001', 'subaccount_code_end' => '28999'] : []),
                ]);
            }

            foreach ($this->groupDescriptions as $code => $description) {
                if ($groupIds->has((string) $code)) {
                    $this->update($groupIds[(string) $code], ['description' => $description]);
                }
            }

            foreach ($this->duplicates as $oldCode => [$name, $groupCode]) {
                $duplicate = $byCode->get((string) $oldCode);
                if ($duplicate
                    && $duplicate->name === $name
                    && ! $duplicate->posting_role
                    && $groupIds->has($groupCode)
                    && ! isset($newCodes[$duplicate->id])
                    && ! $this->isUsed($duplicate->id)) {
                    $this->mergeInto($duplicate, $groupIds[$groupCode]);
                }
            }

            $this->applyCodes($newCodes);
        });
    }

    /**
     * Puts the old numbers, parents and merged accounts back.
     */
    public function down(): void
    {
        DB::transaction(function (): void {
            $backups = DB::table('chart_account_code_backups')->orderBy('id')->get()
                ->map(fn (object $backup): array => json_decode($backup->original, true));
            foreach ($backups as $original) {
                DB::table('chart_accounts')->where('id', $original['id'])
                    ->update(['code' => 'T'.$original['id'], 'party_type' => null]);
            }
            foreach ($backups as $original) {
                DB::table('chart_accounts')->updateOrInsert(['id' => $original['id']], [...$original, 'parent_id' => null]);
            }
            foreach ($backups as $original) {
                $this->update($original['id'], ['parent_id' => $original['parent_id']]);
            }
        });

        Schema::dropIfExists('chart_account_code_backups');
        Schema::table('chart_accounts', function (Blueprint $table): void {
            $table->dropColumn(['description', 'extra_code_blocks']);
        });
    }

    /**
     * @param  array<string, mixed>  $values
     */
    private function update(int $accountId, array $values): void
    {
        DB::table('chart_accounts')->where('id', $accountId)->update([...$values, 'updated_at' => now()]);
    }

    private function isUsed(int $accountId): bool
    {
        return DB::table('journal_lines')->where('chart_account_id', $accountId)->exists()
            || DB::table('business_entries')->where('debit_account_id', $accountId)->orWhere('credit_account_id', $accountId)->exists();
    }

    /**
     * Moves everything under the duplicate to its group and removes the duplicate.
     */
    private function mergeInto(object $duplicate, int $groupId): void
    {
        $group = DB::table('chart_accounts')->where('id', $groupId)->first();
        if ($duplicate->party_type && ($group->party_type || $group->posting_role || $this->isUsed($groupId))) {
            return;
        }

        DB::table('chart_accounts')->where('parent_id', $duplicate->id)->update(['parent_id' => $groupId, 'updated_at' => now()]);
        DB::table('chart_accounts')->where('id', $duplicate->id)->delete();
        if ($duplicate->party_type) {
            $this->update($groupId, [
                'party_type' => $duplicate->party_type,
                'party_code_start' => $duplicate->party_code_start,
                'party_code_end' => $duplicate->party_code_end,
                'is_active' => $duplicate->is_active,
            ]);
        }
    }

    /**
     * Writes the new numbers, then moves any other account that still sits outside its
     * group's thousand (for example one added by hand) to the next free number there.
     *
     * @param  array<int, string>  $newCodes
     */
    private function applyCodes(array $newCodes): void
    {
        $current = DB::table('chart_accounts')->orderByRaw('code + 0')->get()->keyBy('id');
        $codes = $current->map(fn (object $account): string => $newCodes[$account->id] ?? $account->code)->all();
        $reserved = array_fill_keys(array_values($newCodes), true);

        foreach ($current as $account) {
            if (isset($newCodes[$account->id])) {
                continue;
            }
            $root = $account;
            while ($root->parent_id && ! $root->party_type) {
                $root = $current[$root->parent_id];
            }
            if ($root->party_type && $root->id !== $account->id) {
                continue;
            }

            $code = (int) $account->code;
            if ($root->id === $account->id) {
                $isInPlace = $code % 1000 === 0;
            } else {
                $block = intdiv((int) $codes[$root->id], 1000) * 1000;
                $isInPlace = $code > $block && $code <= $block + 999;
            }
            if ($isInPlace && ! isset($reserved[$account->code])) {
                $reserved[$account->code] = true;

                continue;
            }

            $others = $codes;
            unset($others[$account->id]);
            $taken = $reserved + array_fill_keys($others, true);
            if ($root->id === $account->id) {
                $next = (intdiv(max(array_map('intval', array_keys($taken))), 1000) + 1) * 1000;
            } else {
                $next = $block + 1;
                while (isset($taken[(string) $next])) {
                    $next++;
                }
                if ($next > $block + 999) {
                    throw new RuntimeException("Group {$block} has no free number for account {$account->code} {$account->name}.");
                }
            }
            $codes[$account->id] = (string) $next;
            $reserved[(string) $next] = true;
        }

        $changed = array_filter($codes, fn (string $code, int $id): bool => $current[$id]->code !== $code, ARRAY_FILTER_USE_BOTH);
        foreach (array_keys($changed) as $id) {
            $this->update($id, ['code' => 'T'.$id]);
        }
        foreach ($changed as $id => $code) {
            $this->update($id, ['code' => $code]);
            if ($current[$id]->party_id) {
                DB::table('parties')->where('id', $current[$id]->party_id)->update(['account_code' => $code]);
            }
        }
        DB::table('chart_accounts')->update(['sort_order' => DB::raw('code + 0')]);
    }
};
