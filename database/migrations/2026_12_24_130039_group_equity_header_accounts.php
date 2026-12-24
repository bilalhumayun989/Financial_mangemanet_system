<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Header account code => child account codes that belong under it.
     * These headers already exist but were left empty, while their accounts
     * sat directly under 1000 Capital A/C.
     *
     * @var array<string, list<string>>
     */
    private array $groups = [
        '3100' => ['3110'],
        '3300' => ['3320'],
        '3400' => ['3410', '3420', '3430'],
    ];

    public function up(): void
    {
        DB::transaction(function (): void {
            foreach ($this->groups as $headerCode => $childCodes) {
                $header = DB::table('chart_accounts')->where('code', $headerCode)->first();
                if (! $header
                    || $header->category !== 'equity'
                    || $header->posting_role !== null
                    || $header->party_type !== null
                    || DB::table('journal_lines')->where('chart_account_id', $header->id)->exists()) {
                    continue;
                }

                DB::table('chart_accounts')
                    ->whereIn('code', $childCodes)
                    ->where('category', 'equity')
                    ->where('id', '!=', $header->id)
                    ->update(['parent_id' => $header->id, 'updated_at' => now()]);
            }
        });
    }

    public function down(): void
    {
        $capitalId = DB::table('chart_accounts')->where('code', '1000')->value('id');
        if (! $capitalId) {
            return;
        }

        foreach ($this->groups as $childCodes) {
            DB::table('chart_accounts')->whereIn('code', $childCodes)->update(['parent_id' => $capitalId, 'updated_at' => now()]);
        }
    }
};
