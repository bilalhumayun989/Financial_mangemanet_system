<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * The software saves the email of a reset link encrypted, which is longer than the email itself.
     * Links live for an hour only, so open ones are dropped instead of rewritten.
     */
    public function up(): void
    {
        $this->changeType('varchar(1500) CHARACTER SET ascii COLLATE ascii_bin NOT NULL');
    }

    public function down(): void
    {
        $this->changeType('varchar(255) NOT NULL');
    }

    private function changeType(string $type): void
    {
        DB::table('password_reset_tokens')->delete();

        // SQLite keeps text of any length in every column.
        if (DB::getDriverName() !== 'sqlite') {
            DB::statement('ALTER TABLE `'.DB::getTablePrefix().'password_reset_tokens` MODIFY `email` '.$type);
        }
    }
};
