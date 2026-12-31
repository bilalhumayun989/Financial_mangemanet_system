<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * One line of the cash log: the opening balance, or one count of the cash and cheques in hand
 * with what the books said at that moment.
 */
class CashReconciliation extends Model
{
    protected $fillable = [
        'reconciled_on',
        'is_opening',
        'system_cash',
        'counted_cash',
        'system_cheque',
        'counted_cheque',
        'banks',
        'notes',
        'user_id',
        'journal_entry_id',
    ];

    protected function casts(): array
    {
        return [
            'reconciled_on' => 'date',
            'is_opening' => 'boolean',
            'system_cash' => 'decimal:2',
            'counted_cash' => 'decimal:2',
            'system_cheque' => 'decimal:2',
            'counted_cheque' => 'decimal:2',
            'banks' => 'array',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function journalEntry(): BelongsTo
    {
        return $this->belongsTo(JournalEntry::class);
    }

    /**
     * Everything that was checked: cash, cheques, then each bank. The difference is counted minus
     * books: below zero is short, above zero is extra.
     *
     * @return list<array{name: string, system: float, counted: float, difference: float}>
     */
    public function results(): array
    {
        return array_map(fn (array $line): array => [
            'name' => $line['name'],
            'system' => (float) $line['system'],
            'counted' => (float) $line['counted'],
            'difference' => round((float) $line['counted'] - (float) $line['system'], 2),
        ], [
            ['name' => 'Cash in hand', 'system' => $this->system_cash, 'counted' => $this->counted_cash],
            ['name' => 'Cheques in hand', 'system' => $this->system_cheque, 'counted' => $this->counted_cheque],
            ...$this->banks ?? [],
        ]);
    }

    /**
     * @return array<int, string> The typed bank balances by account id.
     */
    public function countedBanks(): array
    {
        return array_column($this->banks ?? [], 'counted', 'id');
    }
}
