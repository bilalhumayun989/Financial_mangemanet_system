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
     * Counted minus books: below zero is short, above zero is extra.
     */
    public function cashDifference(): float
    {
        return round((float) $this->counted_cash - (float) $this->system_cash, 2);
    }

    public function chequeDifference(): float
    {
        return round((float) $this->counted_cheque - (float) $this->system_cheque, 2);
    }
}
