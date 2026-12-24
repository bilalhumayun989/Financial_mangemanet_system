<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * A party's separate brokerage account ("B.Ali" for party Ali) lives under
     * 26000 Brokery Khata with codes 26001-26999, apart from pure broker accounts.
     */
    public function up(): void
    {
        DB::transaction(function (): void {
            $control = DB::table('chart_accounts')->where('code', '26000')->first();
            if (! $control) {
                $controlId = DB::table('chart_accounts')->insertGetId([
                    'code' => '26000',
                    'name' => 'Brokery Khata (Total)',
                    'category' => 'liabilities',
                    'normal_balance' => 'credit',
                    'is_active' => true,
                    'is_system' => true,
                    'sort_order' => 26000,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
                $control = DB::table('chart_accounts')->where('id', $controlId)->first();
            }

            DB::table('chart_accounts')->where('id', $control->id)->update([
                'party_type' => 'Brokerage',
                'party_code_start' => '26001',
                'party_code_end' => '26999',
                'posting_role' => null,
                'is_active' => true,
                'updated_at' => now(),
            ]);

            $usedCodes = DB::table('chart_accounts')->pluck('code')->flip();
            $nextCode = 26001;
            $brokerageParties = DB::table('parties')
                ->whereNotNull('main_party_id')
                ->where('type', 'Broker')
                ->orderBy('id')
                ->get();

            foreach ($brokerageParties as $brokerage) {
                $mainName = DB::table('parties')->where('id', $brokerage->main_party_id)->value('name');
                $name = 'B.'.($mainName ?? preg_replace('/^B\./i', '', $brokerage->name));
                DB::table('parties')->where('id', $brokerage->id)->update(['name' => $name, 'updated_at' => now()]);

                $account = DB::table('chart_accounts')->where('party_id', $brokerage->id)->first();
                if (! $account) {
                    continue;
                }

                while ($usedCodes->has((string) $nextCode)) {
                    $nextCode++;
                }
                if ($nextCode > 26999) {
                    throw new RuntimeException('The Brokery Khata account range 26001-26999 is full.');
                }

                $code = (string) $nextCode;
                $usedCodes->put($code, true);
                DB::table('chart_accounts')->where('id', $account->id)->update([
                    'code' => $code,
                    'name' => $name,
                    'parent_id' => $control->id,
                    'category' => 'liabilities',
                    'normal_balance' => 'credit',
                    'sort_order' => (int) $code,
                    'updated_at' => now(),
                ]);
                DB::table('parties')->where('id', $brokerage->id)->update(['account_code' => $code]);
            }
        });
    }

    /**
     * Move brokerage accounts back under the Broker control account.
     */
    public function down(): void
    {
        DB::transaction(function (): void {
            $brokerControl = DB::table('chart_accounts')->where('party_type', 'Broker')->first();
            $brokerageControl = DB::table('chart_accounts')->where('party_type', 'Brokerage')->first();
            if (! $brokerControl || ! $brokerageControl) {
                return;
            }

            $usedCodes = DB::table('chart_accounts')->pluck('code')->flip();
            $nextCode = (int) $brokerControl->party_code_start;
            $accounts = DB::table('chart_accounts')->where('parent_id', $brokerageControl->id)->whereNotNull('party_id')->orderBy('id')->get();
            foreach ($accounts as $account) {
                while ($usedCodes->has((string) $nextCode)) {
                    $nextCode++;
                }
                $code = (string) $nextCode;
                $usedCodes->put($code, true);
                $mainName = DB::table('parties as brokerage')
                    ->join('parties as main', 'main.id', '=', 'brokerage.main_party_id')
                    ->where('brokerage.id', $account->party_id)
                    ->value('main.name');
                $name = $mainName ?? preg_replace('/^B\./i', '', $account->name);
                DB::table('chart_accounts')->where('id', $account->id)->update([
                    'code' => $code,
                    'name' => $name,
                    'parent_id' => $brokerControl->id,
                    'sort_order' => (int) $code,
                    'updated_at' => now(),
                ]);
                DB::table('parties')->where('id', $account->party_id)->update(['name' => $name, 'account_code' => $code]);
            }

            DB::table('chart_accounts')->where('id', $brokerageControl->id)->update([
                'party_type' => null,
                'party_code_start' => null,
                'party_code_end' => null,
                'updated_at' => now(),
            ]);
        });
    }
};
