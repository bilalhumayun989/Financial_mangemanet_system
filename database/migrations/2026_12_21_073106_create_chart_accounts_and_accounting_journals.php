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
        $partyCounts = DB::table('parties')
            ->select('type', DB::raw('COUNT(*) as party_count'))
            ->groupBy('type')
            ->pluck('party_count', 'type');
        $unsupportedPartyType = $partyCounts->keys()->first(fn (string $type): bool => ! in_array($type, ['Buyer', 'Supplier', 'Broker'], true));
        if ($unsupportedPartyType) {
            throw new RuntimeException("Party type {$unsupportedPartyType} is unsupported; map it before migrating.");
        }

        $partyCodeCapacities = ['Buyer' => 65, 'Supplier' => 87, 'Broker' => 48];
        foreach ($partyCodeCapacities as $type => $capacity) {
            if ((int) ($partyCounts[$type] ?? 0) > $capacity) {
                throw new RuntimeException("The four-digit {$type} subledger range is full; adjust the party control account code before migrating.");
            }
        }

        Schema::table('parties', function (Blueprint $table) {
            $table->string('legacy_account_code', 20)->nullable()->after('account_code');
        });

        Schema::create('chart_accounts', function (Blueprint $table) {
            $table->id();
            $table->string('code', 5)->unique();
            $table->string('name', 150);
            $table->string('category', 30);
            $table->string('normal_balance', 6)->default('debit');
            $table->foreignId('parent_id')->nullable()->constrained('chart_accounts')->restrictOnDelete();
            $table->string('party_type', 20)->nullable()->unique();
            $table->foreignId('party_id')->nullable()->unique()->constrained('parties')->nullOnDelete();
            $table->string('posting_role', 40)->nullable()->unique();
            $table->boolean('is_active')->default(true);
            $table->boolean('is_system')->default(false);
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->timestamps();
            $table->index(['category', 'is_active']);
        });

        Schema::table('business_entries', function (Blueprint $table) {
            $table->foreignId('debit_account_id')->nullable()->constrained('chart_accounts')->restrictOnDelete();
            $table->foreignId('credit_account_id')->nullable()->constrained('chart_accounts')->restrictOnDelete();
        });

        Schema::create('journal_entries', function (Blueprint $table) {
            $table->id();
            $table->foreignId('source_business_entry_id')->nullable()->unique()->constrained('business_entries')->cascadeOnDelete();
            $table->foreignId('source_party_id')->nullable()->unique()->constrained('parties')->cascadeOnDelete();
            $table->date('entry_date')->index();
            $table->string('reference', 100)->nullable()->index();
            $table->string('description', 200);
            $table->timestamp('posted_at');
            $table->timestamps();
        });

        Schema::create('journal_lines', function (Blueprint $table) {
            $table->id();
            $table->foreignId('journal_entry_id')->constrained()->cascadeOnDelete();
            $table->foreignId('chart_account_id')->constrained('chart_accounts')->restrictOnDelete();
            $table->string('description', 200)->nullable();
            $table->decimal('debit', 14, 2)->default(0);
            $table->decimal('credit', 14, 2)->default(0);
            $table->timestamps();
            $table->index(['chart_account_id', 'journal_entry_id']);
        });

        $accounts = [
            ['1000', 'Assets', 'assets', null, null, 'debit'],
            ['1100', 'Current Assets', 'assets', '1000', null, 'debit'],
            ['1110', 'Cash in Hand', 'assets', '1100', 'cash_in_hand', 'debit'],
            ['1120', 'Cash at Bank', 'assets', '1100', 'cash_at_bank', 'debit'],
            ['1130', 'Accounts Receivable', 'assets', '1100', null, 'debit'],
            ['1140', 'Inventory', 'assets', '1100', 'inventory', 'debit'],
            ['1150', 'Tax Receivables', 'assets', '1100', 'input_tax', 'debit'],
            ['1160', 'Prepaid Expenses', 'assets', '1100', null, 'debit'],
            ['1170', 'Cheques on Hand', 'assets', '1100', 'cheque_on_hand', 'debit'],
            ['1200', 'Non-Current Assets', 'assets', '1000', null, 'debit'],
            ['1210', 'Land and Buildings', 'assets', '1200', null, 'debit'],
            ['1220', 'Furniture and Fixtures', 'assets', '1200', null, 'debit'],
            ['1230', 'Machinery and Equipment', 'assets', '1200', null, 'debit'],
            ['1240', 'Vehicles', 'assets', '1200', null, 'debit'],
            ['1250', 'Computer and IT Equipment', 'assets', '1200', null, 'debit'],
            ['1260', 'Long-Term Deposits', 'assets', '1200', null, 'debit'],
            ['2000', 'Liabilities', 'liabilities', null, null, 'credit'],
            ['2100', 'Current Liabilities', 'liabilities', '2000', null, 'credit'],
            ['2110', 'Accounts Payable', 'liabilities', '2100', null, 'credit'],
            ['2150', 'Broker Commission Payable', 'liabilities', '2100', null, 'credit'],
            ['2160', 'Accrued Expenses', 'liabilities', '2100', null, 'credit'],
            ['2200', 'Non-Current Liabilities', 'liabilities', '2000', null, 'credit'],
            ['2210', 'Long-Term Loans', 'liabilities', '2200', null, 'credit'],
            ['3000', 'Equity', 'equity', null, null, 'credit'],
            ['3100', "Owner's Equity", 'equity', '3000', null, 'credit'],
            ['3110', 'Owner Capital', 'equity', '3100', 'owner_capital', 'credit'],
            ['3120', 'Drawings', 'equity', '3100', 'drawings', 'debit'],
            ['4000', 'Revenue', 'revenue', null, null, 'credit'],
            ['4100', 'Operating Revenue', 'revenue', '4000', null, 'credit'],
            ['4110', 'Sales Revenue', 'revenue', '4100', 'sales_revenue', 'credit'],
            ['4120', 'Other Sales Revenue', 'revenue', '4100', null, 'credit'],
            ['4200', 'Other Revenue', 'revenue', '4000', null, 'credit'],
            ['4210', 'Service Revenue', 'revenue', '4200', null, 'credit'],
            ['5000', 'Cost of Goods Sold', 'cost_of_goods_sold', null, null, 'debit'],
            ['5100', 'Cost of Sales', 'cost_of_goods_sold', '5000', null, 'debit'],
            ['5110', 'Cost of Goods Sold', 'cost_of_goods_sold', '5100', 'cost_of_goods_sold', 'debit'],
            ['6000', 'Operating Expenses', 'operating_expenses', null, null, 'debit'],
            ['6100', 'General Operating Expenses', 'operating_expenses', '6000', null, 'debit'],
            ['6110', 'Operating Expenses', 'operating_expenses', '6100', 'operating_expenses', 'debit'],
            ['6120', 'Salaries and Wages', 'operating_expenses', '6100', null, 'debit'],
            ['6130', 'Rent and Utilities', 'operating_expenses', '6100', null, 'debit'],
            ['6140', 'Freight and Delivery', 'operating_expenses', '6100', null, 'debit'],
            ['6150', 'Brokerage Commission Expense', 'operating_expenses', '6100', 'brokerage_expense', 'debit'],
            ['7000', 'Other Income', 'other_income', null, null, 'credit'],
            ['7100', 'Non-Operating Income', 'other_income', '7000', null, 'credit'],
            ['7110', 'Interest Received', 'other_income', '7100', 'other_income', 'credit'],
            ['8000', 'Other Expenses', 'other_expenses', null, null, 'debit'],
            ['8100', 'Finance and Other Expenses', 'other_expenses', '8000', null, 'debit'],
            ['8110', 'Interest and Bank Charges', 'other_expenses', '8100', 'other_expenses', 'debit'],
            ['9000', 'Taxes and Statutory Accounts', 'taxes_statutory', null, null, 'credit'],
            ['9100', 'Tax Accounts', 'taxes_statutory', '9000', null, 'credit'],
            ['9110', 'Income Tax Payable', 'taxes_statutory', '9100', null, 'credit'],
            ['9120', 'Sales Tax Payable', 'taxes_statutory', '9100', 'output_tax', 'credit'],
        ];

        foreach ($accounts as [$code, $name, $category, $parentCode, $role, $normalBalance]) {
            DB::table('chart_accounts')->insert([
                'code' => $code,
                'name' => $name,
                'category' => $category,
                'normal_balance' => $normalBalance,
                'parent_id' => $parentCode ? DB::table('chart_accounts')->where('code', $parentCode)->value('id') : null,
                'posting_role' => $role,
                'is_active' => true,
                'is_system' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        DB::table('chart_accounts')->where('code', '1130')->update(['party_type' => 'Buyer']);
        DB::table('chart_accounts')->where('code', '2110')->update(['party_type' => 'Supplier']);
        DB::table('chart_accounts')->where('code', '2150')->update(['party_type' => 'Broker']);

        $parties = DB::table('parties')->orderBy('id')->get();
        $unsupportedParty = $parties->first(fn ($party) => ! in_array($party->type, ['Buyer', 'Supplier', 'Broker'], true));
        if ($unsupportedParty) {
            throw new RuntimeException("Party {$unsupportedParty->id} uses unsupported type {$unsupportedParty->type}; map it before migrating.");
        }

        $partyCodes = [];
        foreach (['Buyer', 'Supplier', 'Broker'] as $type) {
            $parent = DB::table('chart_accounts')->where('party_type', $type)->first();
            if (! $parent) {
                throw new RuntimeException("Add a chart account flagged for {$type} party ledgers before migrating.");
            }

            $groupStart = intdiv((int) $parent->code, 100) * 100;
            $start = (int) $parent->code + 1;
            $end = $groupStart + 99;
            $availableCodes = collect(range($start, $end))
                ->map(fn (int $code): string => (string) $code)
                ->reject(fn (string $code): bool => DB::table('chart_accounts')->where('code', $code)->exists())
                ->values();
            $matchingParties = $parties->where('type', $type)->values();
            if ($matchingParties->count() > $availableCodes->count()) {
                throw new RuntimeException("The four-digit {$type} subledger range is full; adjust the party control account code before migrating.");
            }

            foreach ($matchingParties as $index => $party) {
                $code = $availableCodes[$index];
                $partyCodes[$party->id] = $code;
                DB::table('chart_accounts')->insert([
                    'code' => $code,
                    'name' => $party->name,
                    'category' => $parent->category,
                    'normal_balance' => $parent->normal_balance,
                    'parent_id' => $parent->id,
                    'party_id' => $party->id,
                    'is_active' => true,
                    'is_system' => true,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }
        }

        DB::table('parties')->update(['legacy_account_code' => DB::raw('account_code')]);
        DB::table('parties')->update(['account_code' => null]);
        foreach ($partyCodes as $partyId => $code) {
            DB::table('parties')->where('id', $partyId)->update(['account_code' => $code]);
        }

        foreach ($parties as $party) {
            $openingBalance = (float) $party->opening_balance;
            if ($openingBalance === 0.0) {
                continue;
            }
            $partyCode = $partyCodes[$party->id];
            $partyAccountId = DB::table('chart_accounts')->where('party_id', $party->id)->value('id');
            $capitalAccountId = DB::table('chart_accounts')->where('posting_role', 'owner_capital')->value('id');
            $openingIsDebit = $party->type === 'Buyer';
            $partyDebit = ($openingIsDebit === ($openingBalance > 0)) ? abs($openingBalance) : 0;
            $partyCredit = $partyDebit === 0 ? abs($openingBalance) : 0;
            $journalId = DB::table('journal_entries')->insertGetId([
                'source_party_id' => $party->id,
                'entry_date' => now()->startOfYear()->toDateString(),
                'reference' => 'OPENING-'.$partyCode,
                'description' => 'Party opening balance',
                'posted_at' => now(),
                'created_at' => now(),
                'updated_at' => now(),
            ]);
            DB::table('journal_lines')->insert([
                ['journal_entry_id' => $journalId, 'chart_account_id' => $partyAccountId, 'description' => 'Opening balance', 'debit' => $partyDebit, 'credit' => $partyCredit, 'created_at' => now(), 'updated_at' => now()],
                ['journal_entry_id' => $journalId, 'chart_account_id' => $capitalAccountId, 'description' => 'Opening balance offset', 'debit' => $partyCredit, 'credit' => $partyDebit, 'created_at' => now(), 'updated_at' => now()],
            ]);
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        DB::table('parties')->whereNotNull('legacy_account_code')->update([
            'account_code' => DB::raw('legacy_account_code'),
        ]);
        Schema::dropIfExists('journal_lines');
        Schema::dropIfExists('journal_entries');
        Schema::table('business_entries', function (Blueprint $table) {
            $table->dropConstrainedForeignId('debit_account_id');
            $table->dropConstrainedForeignId('credit_account_id');
        });
        Schema::dropIfExists('chart_accounts');
        Schema::table('parties', function (Blueprint $table) {
            $table->dropColumn('legacy_account_code');
        });
    }
};
