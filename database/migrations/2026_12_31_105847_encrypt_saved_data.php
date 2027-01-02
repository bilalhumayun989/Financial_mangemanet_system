<?php

use App\Database\EncryptedColumns;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * The type of every encrypted column before it was encrypted.
     */
    private const ORIGINAL_TYPES = [
        'business_entries' => [
            'reference' => 'varchar(255) NULL', 'entry_type' => 'varchar(255) NULL', 'description' => 'varchar(255) NOT NULL',
            'yarn_type' => 'varchar(255) NULL', 'quantity' => 'decimal(14,3) NULL', 'unit_price' => 'decimal(14,2) NULL',
            'amount' => 'decimal(14,2) NOT NULL DEFAULT 0.00', 'notes' => 'text NULL', 'voucher_number' => 'varchar(60) NULL',
            'contract_number' => 'varchar(60) NULL', 'delivery_order_number' => 'varchar(60) NULL', 'booking_ref' => 'varchar(60) NULL',
            'inventory_number' => 'varchar(60) NULL', 'quality_code' => 'varchar(40) NULL', 'line_narration' => 'varchar(200) NULL',
            'tax_percent' => 'decimal(7,2) NULL', 'tax_rate' => 'decimal(14,2) NULL', 'sales_tax' => 'decimal(14,2) NULL',
            'commission_account' => 'varchar(100) NULL', 'commission_pb' => 'varchar(100) NULL', 'invoice_name' => 'varchar(150) NULL',
            'sold_to' => 'varchar(150) NULL', 'invoice_rate_percent' => 'decimal(7,2) NULL', 'it_amount' => 'decimal(14,2) NULL',
            'it_received_amount' => 'decimal(14,2) NULL', 'invoice_rate' => 'decimal(14,2) NULL',
            'invoice_received_amount' => 'decimal(14,2) NULL', 'remarks' => 'text NULL', 'bilty_amount' => 'decimal(14,2) NULL',
            'delivery_schedule' => 'text NULL', 'brokerage' => 'decimal(14,2) NULL', 'payment_terms' => 'varchar(100) NULL',
            'payment_method' => 'varchar(30) NULL', 'cheque_number' => 'varchar(100) NULL', 'confirmation_warning' => 'text NULL',
        ],
        'parties' => [
            'name' => 'varchar(150) NOT NULL', 'phone' => 'varchar(40) NULL', 'address' => 'varchar(500) NULL', 'city' => 'varchar(100) NULL',
            'opening_balance' => 'decimal(12,2) NOT NULL DEFAULT 0.00', 'notes' => 'text NULL', 'credit_limit' => 'decimal(14,2) NOT NULL DEFAULT 0.00',
        ],
        'chart_accounts' => [
            'name' => 'varchar(150) NOT NULL', 'description' => 'varchar(60) NULL', 'profit_share_percentage' => 'decimal(5,2) NULL',
            'fixed_distribution_amount' => 'decimal(14,2) NULL',
        ],
        'journal_entries' => ['reference' => 'varchar(100) NULL', 'description' => 'varchar(200) NOT NULL'],
        'journal_lines' => [
            'description' => 'varchar(200) NULL', 'debit' => 'decimal(14,2) NOT NULL DEFAULT 0.00', 'credit' => 'decimal(14,2) NOT NULL DEFAULT 0.00',
        ],
        'yarn_qualities' => ['sku' => 'varchar(40) NOT NULL', 'name' => 'varchar(100) NOT NULL', 'name_key' => 'varchar(120) NOT NULL'],
        'users' => ['name' => 'varchar(255) NOT NULL', 'email' => 'varchar(255) NOT NULL'],
        'roles' => ['name' => 'varchar(60) NOT NULL', 'permissions' => 'json NOT NULL'],
        'year_end_closes' => ['reopen_reason' => 'text NULL', 'summary' => 'json NULL'],
        'chart_account_code_backups' => ['original' => 'json NOT NULL'],
        'yarn_quality_code_backups' => ['original_quality_code' => 'varchar(40) NULL'],
        'yarn_quality_sku_backups' => ['original_sku' => 'varchar(40) NOT NULL'],
    ];

    private const ROW_KEYS = ['yarn_quality_code_backups' => 'business_entry_id', 'yarn_quality_sku_backups' => 'yarn_quality_id'];

    /**
     * Lock everything already saved. From here on the software locks new values itself.
     */
    public function up(): void
    {
        $cipher = DB::connection()->fieldCipher();
        if (! Schema::hasTable(EncryptedColumns::MARKER_TABLE)) {
            Schema::create(EncryptedColumns::MARKER_TABLE, function (Blueprint $table): void {
                $table->id();
                $table->text('verifier');
                $table->timestamps();
            });
        }

        $this->changeTypes($this->openType(...));

        DB::transaction(function () use ($cipher): void {
            $this->rewriteRows(fn (string $table, string $column, mixed $value): ?string => $cipher->encryptFor($table, $column, $value));
            if (Schema::hasTable('cache')) {
                DB::table('cache')->where('key', 'like', '%login:%')->delete();
            }
            DB::table(EncryptedColumns::MARKER_TABLE)->insert(['verifier' => $cipher->verifier(), 'created_at' => now(), 'updated_at' => now()]);
        });
        DB::connection()->forgetFieldEncryption();

        // Locked values are plain ASCII, so the columns can be narrowed only now.
        $this->changeTypes(fn (string $table, string $column, string $original): string => (match (true) {
            EncryptedColumns::isSearchable($table, $column) => 'varchar(1500)',
            str_starts_with($original, 'json') => 'longtext',
            default => 'text',
        }).' CHARACTER SET ascii COLLATE ascii_bin '.$this->nullability($original));
    }

    /**
     * Open everything again and give the columns their old types back.
     */
    public function down(): void
    {
        $cipher = DB::connection()->fieldCipher();
        $this->changeTypes($this->openType(...));
        DB::transaction(function () use ($cipher): void {
            DB::table(EncryptedColumns::MARKER_TABLE)->delete();
            DB::connection()->forgetFieldEncryption();
            $this->rewriteRows(fn (string $table, string $column, mixed $value): ?string => $cipher->plainText($table, $column, $value));
        });
        $this->changeTypes(fn (string $table, string $column, string $original): string => $original);
        Schema::drop(EncryptedColumns::MARKER_TABLE);
        DB::connection()->forgetFieldEncryption();
    }

    /**
     * A type that holds both a locked value and an open one with any sign or language ("·", Urdu).
     * Indexed columns are binary for that moment: as utf8mb4 they would be too long for an index.
     */
    private function openType(string $table, string $column, string $original): string
    {
        return (match (true) {
            EncryptedColumns::isSearchable($table, $column) => 'varbinary(1500) ',
            str_starts_with($original, 'json') => 'longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci ',
            default => 'text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci ',
        }).$this->nullability($original);
    }

    private function nullability(string $original): string
    {
        return str_contains($original, 'NOT NULL') ? 'NOT NULL' : 'NULL';
    }

    /**
     * @param  Closure(string, string, string): string  $type
     */
    private function changeTypes(Closure $type): void
    {
        // SQLite keeps text in a column of any type.
        if (DB::getDriverName() === 'sqlite') {
            return;
        }

        foreach (self::ORIGINAL_TYPES as $table => $columns) {
            $changes = [];
            foreach ($columns as $column => $original) {
                $changes[] = "MODIFY `{$column}` ".$type($table, $column, $original);
            }
            DB::statement('ALTER TABLE `'.DB::getTablePrefix().$table.'` '.implode(', ', $changes));
        }
    }

    /**
     * Rows are read opened (the connection opens locked values by itself), so running twice is safe.
     *
     * @param  Closure(string, string, mixed): ?string  $stored
     */
    private function rewriteRows(Closure $stored): void
    {
        foreach (EncryptedColumns::all() as $table => $columns) {
            // A table that a later update adds does not exist yet on a new installation. Reset links have
            // their own later migration and live for an hour only.
            if (! Schema::hasTable($table) || $table === 'password_reset_tokens') {
                continue;
            }
            $key = self::ROW_KEYS[$table] ?? 'id';
            DB::table($table)->select([$key, ...$columns])->chunkById(500, function ($rows) use ($table, $columns, $key, $stored): void {
                foreach ($rows as $row) {
                    $values = [];
                    foreach ($columns as $column) {
                        if ($row->{$column} !== null) {
                            $values[$column] = $stored($table, $column, $row->{$column});
                        }
                    }
                    if ($values !== []) {
                        if ($table === 'journal_entries') {
                            // MariaDB sets the first timestamp of a table to now on every update unless it is written too.
                            $values['posted_at'] = DB::raw('posted_at');
                        }
                        DB::table($table)->where($key, $row->{$key})->update($values);
                    }
                }
            }, $key);
        }
    }
};
