<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('chart_accounts', function (Blueprint $table): void {
            $table->string('subaccount_code_start', 5)->nullable()->after('party_code_end');
            $table->string('subaccount_code_end', 5)->nullable()->after('subaccount_code_start');
            $table->decimal('profit_share_percentage', 5, 2)->nullable()->after('subaccount_code_end');
        });

        Schema::create('year_end_closes', function (Blueprint $table): void {
            $table->id();
            $table->date('from_date');
            $table->date('to_date');
            $table->string('status', 20)->default('closed');
            $table->foreignId('close_journal_entry_id')->nullable()->constrained('journal_entries')->restrictOnDelete();
            $table->foreignId('reversal_journal_entry_id')->nullable()->constrained('journal_entries')->restrictOnDelete();
            $table->foreignId('closed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('reopened_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('closed_at')->nullable();
            $table->timestamp('reopened_at')->nullable();
            $table->text('reopen_reason')->nullable();
            $table->json('summary')->nullable();
            $table->timestamps();
            $table->index(['status', 'from_date', 'to_date']);
        });

        $accounts = [
            ['3130', 'Home Expenses', '3100', 'home_expenses', null, null],
            ['3200', 'Partner Current Accounts', '3000', 'partner_current_accounts', '3210', '3299'],
            ['3300', 'Retained Earnings', '3000', null, null, null],
            ['3320', 'Retained Earnings', '3300', 'retained_earnings', null, null],
            ['3400', 'Period Closing Accounts', '3000', null, null, null],
            ['3410', 'Trading A/C', '3400', 'trading_account', null, null],
            ['3420', 'Profit & Loss A/C', '3400', 'profit_loss_account', null, null],
            ['3430', 'Partners Distribution', '3400', 'partners_distribution', null, null],
        ];

        foreach ($accounts as [$code, $name, $parentCode, $role, $rangeStart, $rangeEnd]) {
            $existingRole = $role
                ? DB::table('chart_accounts')->where('posting_role', $role)->first()
                : null;
            if ($existingRole) {
                if ($role === 'partner_current_accounts'
                    && (! $existingRole->subaccount_code_start || ! $existingRole->subaccount_code_end)) {
                    DB::table('chart_accounts')->where('id', $existingRole->id)->update([
                        'subaccount_code_start' => $rangeStart,
                        'subaccount_code_end' => $rangeEnd,
                        'updated_at' => now(),
                    ]);
                }

                continue;
            }

            if (DB::table('chart_accounts')->where('code', $code)->exists()) {
                throw new RuntimeException("Account code {$code} is already in use; move it before installing year-end profit distribution.");
            }

            DB::table('chart_accounts')->insert([
                'code' => $code,
                'name' => $name,
                'category' => 'equity',
                'normal_balance' => $code === '3130' ? 'debit' : 'credit',
                'parent_id' => DB::table('chart_accounts')->where('code', $parentCode)->value('id'),
                'posting_role' => $role,
                'subaccount_code_start' => $rangeStart,
                'subaccount_code_end' => $rangeEnd,
                'is_active' => true,
                'is_system' => true,
                'sort_order' => (int) $code,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('year_end_closes');
        Schema::table('chart_accounts', function (Blueprint $table): void {
            $table->dropColumn([
                'subaccount_code_start',
                'subaccount_code_end',
                'profit_share_percentage',
            ]);
        });
    }
};
