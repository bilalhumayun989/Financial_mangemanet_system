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
        Schema::table('chart_accounts', function (Blueprint $table) {
            $table->string('party_code_start', 5)->nullable()->after('party_type');
            $table->string('party_code_end', 5)->nullable()->after('party_code_start');
        });

        DB::transaction(function (): void {
            $ranges = [
                'Buyer' => ['1301', '1399'],
                'Supplier' => ['2301', '2399'],
                'Broker' => ['2601', '2699'],
            ];
            $controls = [];

            foreach ($ranges as $type => [$start, $end]) {
                $control = DB::table('chart_accounts')->where('party_type', $type)->first();
                if (! $control) {
                    throw new RuntimeException("A {$type} control account is required before configuring party ledger ranges.");
                }

                $controls[$type] = $control;
                DB::table('chart_accounts')->where('id', $control->id)->update([
                    'party_code_start' => $start,
                    'party_code_end' => $end,
                ]);
            }

            $parties = DB::table('parties')->orderBy('id')->get();
            $unsupportedParty = $parties->first(fn (object $party): bool => ! isset($ranges[$party->type]));
            if ($unsupportedParty) {
                throw new RuntimeException("Party {$unsupportedParty->id} uses unsupported type {$unsupportedParty->type}; map it before migrating.");
            }

            $plans = [];
            foreach ($ranges as $type => [$start, $end]) {
                $matchingParties = $parties->where('type', $type)->values();
                if ($matchingParties->count() > ((int) $end - (int) $start + 1)) {
                    throw new RuntimeException("Range full for {$type}; increase the configured range before migrating.");
                }

                $collision = DB::table('chart_accounts')
                    ->whereBetween('code', [$start, $end])
                    ->whereNull('party_id')
                    ->exists();
                if ($collision) {
                    throw new RuntimeException("The configured {$type} range {$start}-{$end} contains a non-party account; resolve the collision before migrating.");
                }

                foreach ($matchingParties as $index => $party) {
                    $plans[] = [
                        'party' => $party,
                        'control' => $controls[$type],
                        'code' => (string) ((int) $start + $index),
                        'account_id' => DB::table('chart_accounts')->where('party_id', $party->id)->value('id'),
                    ];
                }
            }

            $usedCodes = DB::table('chart_accounts')->pluck('code')->flip();
            $targetCodes = collect($plans)->pluck('code')->flip();
            $temporaryCodes = collect(range(1000, 9999))
                ->map(fn (int $code): string => (string) $code)
                ->reject(fn (string $code): bool => $usedCodes->has($code) || $targetCodes->has($code))
                ->values();
            $existingPlans = collect($plans)->filter(fn (array $plan): bool => $plan['account_id'] !== null)->values();

            if ($temporaryCodes->count() < $existingPlans->count()) {
                throw new RuntimeException('Unable to safely reassign existing party account codes.');
            }

            foreach ($existingPlans as $index => $plan) {
                DB::table('chart_accounts')->where('id', $plan['account_id'])->update([
                    'code' => $temporaryCodes[$index],
                ]);
            }

            foreach ($plans as $plan) {
                if ($plan['account_id'] === null) {
                    $accountId = DB::table('chart_accounts')->insertGetId([
                        'code' => $plan['code'],
                        'name' => $plan['party']->name,
                        'category' => $plan['control']->category,
                        'normal_balance' => $plan['control']->normal_balance,
                        'parent_id' => $plan['control']->id,
                        'party_id' => $plan['party']->id,
                        'is_active' => true,
                        'is_system' => true,
                        'created_at' => now(),
                        'updated_at' => now(),
                    ]);
                } else {
                    $accountId = $plan['account_id'];
                    DB::table('chart_accounts')->where('id', $accountId)->update([
                        'code' => $plan['code'],
                        'name' => $plan['party']->name,
                        'category' => $plan['control']->category,
                        'normal_balance' => $plan['control']->normal_balance,
                        'parent_id' => $plan['control']->id,
                        'updated_at' => now(),
                    ]);
                }

                DB::table('parties')->where('id', $plan['party']->id)->update([
                    'account_code' => $plan['code'],
                ]);
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // Assigned ledger codes are retained so rollback cannot make a code reusable.
        Schema::table('chart_accounts', function (Blueprint $table) {
            $table->dropColumn(['party_code_start', 'party_code_end']);
        });
    }
};
