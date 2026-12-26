<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * The group numbers in use before this migration, for putting them back.
     *
     * @var list<int>
     */
    private array $previousBlocks = [
        1000, 2000, 3000, 4000, 5000, 6000, 8000, 9000, 10000, 11000, 12000,
        14000, 15000, 16000, 17000, 22000, 23000, 24000, 25000, 26000, 27000, 28000,
    ];

    /**
     * Groups follow each other without gaps: 1000, 2000, 3000 and so on. Every account
     * moves with its group and keeps its id and its last three digits.
     */
    public function up(): void
    {
        $this->moveBlocks(fn (int $position): int => ($position + 1) * 1000);
    }

    public function down(): void
    {
        $this->moveBlocks(fn (int $position): int => $this->previousBlocks[$position]
            ?? end($this->previousBlocks) + ($position + 1 - count($this->previousBlocks)) * 1000);
    }

    /**
     * @param  Closure(int): int  $blockAt  new block start for the group at this position
     */
    private function moveBlocks(Closure $blockAt): void
    {
        DB::transaction(function () use ($blockAt): void {
            $accounts = DB::table('chart_accounts')->lockForUpdate()->get();
            $newBlocks = $accounts
                ->flatMap(fn (object $account): array => [
                    $this->blockOf($account->code),
                    ...array_map('intval', json_decode($account->extra_code_blocks ?? '[]', true) ?? []),
                ])
                ->unique()->sort()->values()
                ->mapWithKeys(fn (int $block, int $position): array => [$block => $blockAt($position)]);
            $move = fn (?string $code): ?string => $code === null
                ? null
                : (string) (($newBlocks[$this->blockOf($code)] ?? $this->blockOf($code)) + (int) $code % 1000);

            foreach ($accounts as $account) {
                DB::table('chart_accounts')->where('id', $account->id)->update(['code' => 'T'.$account->id]);
            }
            foreach ($accounts as $account) {
                $code = $move($account->code);
                $extraBlocks = json_decode($account->extra_code_blocks ?? 'null', true);
                DB::table('chart_accounts')->where('id', $account->id)->update([
                    'code' => $code,
                    'party_code_start' => $move($account->party_code_start),
                    'party_code_end' => $move($account->party_code_end),
                    'subaccount_code_start' => $move($account->subaccount_code_start),
                    'subaccount_code_end' => $move($account->subaccount_code_end),
                    'extra_code_blocks' => $extraBlocks === null
                        ? null
                        : json_encode(array_map(fn (int $block): int => $newBlocks[$block], $extraBlocks)),
                    'sort_order' => (int) $code,
                    'updated_at' => now(),
                ]);
                if ($account->party_id) {
                    DB::table('parties')->where('id', $account->party_id)->update(['account_code' => $code]);
                    DB::table('journal_entries')->where('source_party_id', $account->party_id)
                        ->where('reference', 'like', 'OPENING-%')
                        ->update(['reference' => 'OPENING-'.$code]);
                }
            }
        });
    }

    private function blockOf(string $code): int
    {
        return intdiv((int) $code, 1000) * 1000;
    }
};
