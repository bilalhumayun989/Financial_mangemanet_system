<?php

namespace App\Database;

/**
 * Which columns are stored encrypted. A searchable column keeps a keyed fingerprint next to the
 * encrypted value, so equal values can still be looked up; the rest look different on every save.
 */
class EncryptedColumns
{
    public const MARKER_TABLE = 'data_encryption';

    /**
     * Columns looked up by an exact value, grouped, or covered by an index.
     */
    private const SEARCHABLE = [
        'business_entries' => ['reference', 'yarn_type', 'voucher_number', 'contract_number', 'delivery_order_number', 'quality_code', 'payment_method'],
        'parties' => ['name'],
        'journal_entries' => ['reference'],
        'yarn_qualities' => ['sku', 'name_key'],
        'users' => ['email'],
        'password_reset_tokens' => ['email'],
        'roles' => ['name'],
    ];

    /**
     * Every other encrypted column that holds text.
     */
    private const TEXT = [
        'business_entries' => ['entry_type', 'description', 'notes', 'booking_ref', 'inventory_number', 'line_narration', 'commission_account', 'commission_pb', 'invoice_name', 'sold_to', 'remarks', 'delivery_schedule', 'payment_terms', 'cheque_number', 'confirmation_warning'],
        'parties' => ['phone', 'address', 'city', 'notes'],
        'chart_accounts' => ['name', 'description'],
        'journal_entries' => ['description'],
        'journal_lines' => ['description'],
        'yarn_qualities' => ['name'],
        'users' => ['name'],
        'roles' => ['permissions'],
        'year_end_closes' => ['reopen_reason', 'summary'],
        'chart_account_code_backups' => ['original'],
        'yarn_quality_code_backups' => ['original_quality_code'],
        'yarn_quality_sku_backups' => ['original_sku'],
        'cash_reconciliations' => ['notes'],
    ];

    /**
     * Encrypted numbers with the decimals each one keeps.
     */
    private const DECIMALS = [
        'business_entries' => [
            'quantity' => 3, 'unit_price' => 2, 'amount' => 2, 'tax_percent' => 2, 'tax_rate' => 2, 'sales_tax' => 2,
            'invoice_rate_percent' => 2, 'it_amount' => 2, 'it_received_amount' => 2, 'invoice_rate' => 2,
            'invoice_received_amount' => 2, 'bilty_amount' => 2, 'brokerage' => 2,
        ],
        'parties' => ['opening_balance' => 2, 'credit_limit' => 2],
        'chart_accounts' => ['profit_share_percentage' => 2, 'fixed_distribution_amount' => 2],
        'journal_lines' => ['debit' => 2, 'credit' => 2],
        'cash_reconciliations' => ['system_cash' => 2, 'counted_cash' => 2, 'system_cheque' => 2, 'counted_cheque' => 2, 'counted_total' => 2],
    ];

    /**
     * Encrypted columns that may not be empty and are saved as this value when a new row leaves them out.
     */
    private const DEFAULTS = [
        'business_entries' => ['amount' => '0.00'],
        'parties' => ['opening_balance' => '0.00', 'credit_limit' => '0.00'],
        'journal_lines' => ['debit' => '0.00', 'credit' => '0.00'],
    ];

    /**
     * @return array<string, list<string>>
     */
    public static function all(): array
    {
        $columns = [];
        foreach ([self::SEARCHABLE, self::TEXT, array_map(array_keys(...), self::DECIMALS)] as $group) {
            foreach ($group as $table => $names) {
                $columns[$table] = [...$columns[$table] ?? [], ...$names];
            }
        }

        return $columns;
    }

    public static function has(string $table, string $column): bool
    {
        return self::isSearchable($table, $column)
            || self::decimals($table, $column) !== null
            || in_array($column, self::TEXT[$table] ?? [], true);
    }

    public static function isSearchable(string $table, string $column): bool
    {
        return in_array($column, self::SEARCHABLE[$table] ?? [], true);
    }

    public static function decimals(string $table, string $column): ?int
    {
        return self::DECIMALS[$table][$column] ?? null;
    }

    /**
     * @return array<string, string>
     */
    public static function defaults(string $table): array
    {
        return self::DEFAULTS[$table] ?? [];
    }

    /**
     * Whether any table encrypts a column of this name.
     */
    public static function isKnownName(string $column): bool
    {
        foreach (self::all() as $columns) {
            if (in_array($column, $columns, true)) {
                return true;
            }
        }

        return false;
    }
}
