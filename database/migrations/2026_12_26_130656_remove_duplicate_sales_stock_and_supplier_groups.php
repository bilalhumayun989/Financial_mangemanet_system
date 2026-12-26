<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Empty accounts that repeat another one: code => [name, category, normal balance, parent, explanation].
     *
     * @var array<int, array{0: string, 1: string, 2: string, 3: ?string, 4: string}>
     */
    private array $duplicates = [
        7000 => ['PC mills Suppliers', 'liabilities', 'credit', null, 'PC mills only'],
        13000 => ['Stock Cotton Yarn 2', 'assets', 'debit', null, 'Second yarn stock'],
        17002 => ['Other Sales Revenue', 'revenue', 'credit', '17000', 'Sales without a voucher'],
        18000 => ['Hassan Aslam Yarn MKT', 'revenue', 'credit', null, 'Hassan Aslam sales only'],
        19000 => ['Sales Accounts 2', 'revenue', 'credit', null, 'Extra sales group'],
        20000 => ['Sales Accounts 3', 'revenue', 'credit', null, 'Extra sales group'],
        21000 => ['Sales Account', 'revenue', 'credit', null, 'Extra sales group'],
    ];

    /**
     * Code => [old name, new name, old explanation, new explanation].
     *
     * @var array<int, array{0: string, 1: string, 2: string, 3: string}>
     */
    private array $renames = [
        6000 => ['Cotton mills Suppliers', 'Suppliers', 'Suppliers we pay', 'All mills we pay'],
        17000 => ['Sales Accounts 1', 'Sales', 'Main sales group', 'All yarn sales'],
    ];

    public function up(): void
    {
        DB::transaction(function (): void {
            foreach ($this->duplicates as $code => [$name]) {
                $account = DB::table('chart_accounts')->where('code', (string) $code)->where('name', $name)->first();
                if ($account && ! $account->posting_role && ! $account->party_type && ! $this->isUsed($account->id)) {
                    DB::table('chart_accounts')->where('id', $account->id)->delete();
                }
            }
            foreach ($this->renames as $code => [$oldName, $newName, $oldText, $newText]) {
                $this->rename($code, $oldName, $newName, $oldText, $newText);
            }
        });
    }

    public function down(): void
    {
        DB::transaction(function (): void {
            foreach ($this->duplicates as $code => [$name, $category, $normalBalance, $parentCode, $description]) {
                DB::table('chart_accounts')->insertOrIgnore([
                    'code' => (string) $code,
                    'name' => $name,
                    'description' => $description,
                    'category' => $category,
                    'normal_balance' => $normalBalance,
                    'parent_id' => $parentCode ? DB::table('chart_accounts')->where('code', $parentCode)->value('id') : null,
                    'is_active' => true,
                    'is_system' => true,
                    'sort_order' => $code,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }
            foreach ($this->renames as $code => [$oldName, $newName, $oldText, $newText]) {
                $this->rename($code, $newName, $oldName, $newText, $oldText);
            }
        });
    }

    private function rename(int $code, string $fromName, string $toName, string $fromText, string $toText): void
    {
        $account = DB::table('chart_accounts')->where('code', (string) $code);
        (clone $account)->where('name', $fromName)->update(['name' => $toName, 'updated_at' => now()]);
        (clone $account)->where('description', $fromText)->update(['description' => $toText, 'updated_at' => now()]);
    }

    private function isUsed(int $accountId): bool
    {
        return DB::table('journal_lines')->where('chart_account_id', $accountId)->exists()
            || DB::table('chart_accounts')->where('parent_id', $accountId)->exists()
            || DB::table('business_entries')->where('debit_account_id', $accountId)->orWhere('credit_account_id', $accountId)->exists();
    }
};
