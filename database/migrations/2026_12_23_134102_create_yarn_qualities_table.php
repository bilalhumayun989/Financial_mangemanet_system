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
        Schema::create('yarn_qualities', function (Blueprint $table) {
            $table->id();
            $table->string('sku', 40)->unique();
            $table->string('name', 100);
            $table->string('name_key', 120)->unique();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });
        Schema::create('yarn_quality_code_backups', function (Blueprint $table) {
            $table->unsignedBigInteger('business_entry_id')->primary();
            $table->string('original_quality_code', 40)->nullable();
        });

        $entries = DB::table('business_entries')
            ->whereNotNull('yarn_type')
            ->whereRaw("TRIM(yarn_type) <> ''")
            ->orderBy('id')
            ->get(['id', 'yarn_type', 'quality_code']);
        $qualities = $entries->groupBy(fn (object $entry): string => mb_strtolower(trim($entry->yarn_type)))
            ->map(function ($rows): array {
                $nameCounts = $rows->countBy(fn (object $entry): string => trim($entry->yarn_type));
                $name = $nameCounts->sortDesc()->keys()->first();
                $codeCounts = $rows->filter(fn (object $entry): bool => trim((string) $entry->quality_code) !== '')
                    ->countBy(fn (object $entry): string => mb_strtoupper(trim($entry->quality_code)));

                return ['name' => $name, 'codes' => $codeCounts->sortDesc()];
            })
            ->sortKeys();
        $codeOwners = [];
        foreach ($qualities as $key => $quality) {
            foreach ($quality['codes'] as $code => $count) {
                $codeOwners[$code][$key] = $count;
            }
        }

        $assignedCodes = [];
        foreach ($codeOwners as $code => $owners) {
            $code = (string) $code;
            if (count($owners) !== 1) {
                continue;
            }
            $key = array_key_first($owners);
            $assignedCodes[$key] = $code;
        }

        $sequence = 1;
        foreach ($qualities as $key => $quality) {
            if (! isset($assignedCodes[$key])) {
                do {
                    $sku = 'YRN-'.str_pad((string) $sequence++, 6, '0', STR_PAD_LEFT);
                } while (isset($codeOwners[$sku]) || in_array($sku, $assignedCodes, true));
            }
            $sku = $assignedCodes[$key] ?? $sku;
            $assignedCodes[$key] = $sku;
            DB::table('yarn_qualities')->insert([
                'sku' => $sku,
                'name' => $quality['name'],
                'name_key' => $key,
                'is_active' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        foreach ($entries as $entry) {
            $key = mb_strtolower(trim($entry->yarn_type));
            if ($entry->quality_code !== $assignedCodes[$key]) {
                DB::table('yarn_quality_code_backups')->insert([
                    'business_entry_id' => $entry->id,
                    'original_quality_code' => $entry->quality_code,
                ]);
            }
            DB::table('business_entries')->where('id', $entry->id)->update(['quality_code' => $assignedCodes[$key]]);
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (Schema::hasTable('yarn_quality_code_backups')) {
            DB::table('yarn_quality_code_backups')->orderBy('business_entry_id')->get()->each(function (object $backup): void {
                DB::table('business_entries')->where('id', $backup->business_entry_id)
                    ->update(['quality_code' => $backup->original_quality_code]);
            });
            Schema::dropIfExists('yarn_quality_code_backups');
        }
        Schema::dropIfExists('yarn_qualities');
    }
};
