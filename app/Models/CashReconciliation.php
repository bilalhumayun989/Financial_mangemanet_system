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
        'counted_total',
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
            'counted_total' => 'decimal:2',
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
     * The lines of the log: cash, cheques, and both together. A count typed as one total has only
     * that line. The difference is counted minus books: below zero is short, above zero is extra.
     *
     * @return list<array{name: string, system: float, counted: float, difference: float}>
     */
    public function results(): array
    {
        $line = fn (string $name, float $system, float $counted): array => [
            'name' => $name, 'system' => round($system, 2), 'counted' => round($counted, 2), 'difference' => round($counted - $system, 2),
        ];

        $systemTotal = (float) $this->system_cash + (float) $this->system_cheque;
        if ($this->counted_total !== null) {
            return [$line('Total', $systemTotal, (float) $this->counted_total)];
        }

        return [
            $line('Cash in hand', (float) $this->system_cash, (float) $this->counted_cash),
            $line('Cheques in hand', (float) $this->system_cheque, (float) $this->counted_cheque),
            $line('Total', $systemTotal, (float) $this->counted_cash + (float) $this->counted_cheque),
        ];
    }
}
