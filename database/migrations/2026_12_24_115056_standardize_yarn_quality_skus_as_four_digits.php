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
        Schema::create('yarn_quality_sku_backups', function (Blueprint $table): void {
            $table->unsignedBigInteger('yarn_quality_id')->primary();
            $table->string('original_sku', 40);
        });

        DB::transaction(function (): void {
            $qualities = DB::table('yarn_qualities')->orderBy('name_key')->get(['id', 'sku']);
            $used = $qualities->filter(fn (object $quality): bool => preg_match('/^\d{4}$/', $quality->sku) === 1)
                ->pluck('sku')->flip();
            $sequence = 1000;

            foreach ($qualities as $quality) {
                if (preg_match('/^\d{4}$/', $quality->sku) === 1) {
                    continue;
                }

                do {
                    if ($sequence > 9999) {
                        throw new RuntimeException('No four-digit yarn SKUs are available for existing qualities.');
                    }
                    $sku = str_pad((string) $sequence++, 4, '0', STR_PAD_LEFT);
                } while ($used->has($sku));

                DB::table('yarn_quality_sku_backups')->insert([
                    'yarn_quality_id' => $quality->id,
                    'original_sku' => $quality->sku,
                ]);
                DB::table('yarn_qualities')->where('id', $quality->id)->update(['sku' => $sku]);
                DB::table('business_entries')->where('quality_code', $quality->sku)->update(['quality_code' => $sku]);
                $used->put($sku, true);
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (! Schema::hasTable('yarn_quality_sku_backups')) {
            return;
        }

        DB::transaction(function (): void {
            DB::table('yarn_quality_sku_backups')->orderBy('yarn_quality_id')->get()->each(function (object $backup): void {
                $currentSku = DB::table('yarn_qualities')->where('id', $backup->yarn_quality_id)->value('sku');
                if ($currentSku !== null) {
                    DB::table('business_entries')->where('quality_code', $currentSku)->update(['quality_code' => $backup->original_sku]);
                    DB::table('yarn_qualities')->where('id', $backup->yarn_quality_id)->update(['sku' => $backup->original_sku]);
                }
            });
        });

        Schema::dropIfExists('yarn_quality_sku_backups');
    }
};
