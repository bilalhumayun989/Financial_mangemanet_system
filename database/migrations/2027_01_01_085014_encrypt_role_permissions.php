<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Lock the saved permissions. A locked value is not JSON, so the column becomes text first.
     */
    public function up(): void
    {
        $this->changeType('longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL');
        $this->rewrite(fn (string $permissions): string => DB::connection()->fieldCipher()->encryptFor('roles', 'permissions', $permissions));
        $this->changeType('longtext CHARACTER SET ascii COLLATE ascii_bin NOT NULL');
    }

    public function down(): void
    {
        $this->changeType('longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL');
        $this->rewrite(fn (string $permissions): string => $permissions);
        $this->changeType('json NOT NULL');
    }

    private function changeType(string $type): void
    {
        // SQLite keeps text in a column of any type.
        if (DB::getDriverName() !== 'sqlite') {
            DB::statement('ALTER TABLE `'.DB::getTablePrefix().'roles` MODIFY `permissions` '.$type);
        }
    }

    /**
     * Rows are read opened and written as given, so running twice is safe.
     *
     * @param  Closure(string): string  $stored
     */
    private function rewrite(Closure $stored): void
    {
        foreach (DB::table('roles')->get(['id', 'permissions']) as $role) {
            DB::update('update '.DB::getTablePrefix().'roles set permissions = ? where id = ?', [$stored($role->permissions), $role->id]);
        }
    }
};
