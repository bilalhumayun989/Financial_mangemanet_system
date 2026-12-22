<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class YearEndClose extends Model
{
    protected $fillable = [
        'from_date',
        'to_date',
        'status',
        'close_journal_entry_id',
        'reversal_journal_entry_id',
        'closed_by',
        'reopened_by',
        'closed_at',
        'reopened_at',
        'reopen_reason',
        'summary',
    ];

    protected function casts(): array
    {
        return [
            'from_date' => 'date',
            'to_date' => 'date',
            'closed_at' => 'datetime',
            'reopened_at' => 'datetime',
            'summary' => 'array',
        ];
    }

    public function closeJournalEntry(): BelongsTo
    {
        return $this->belongsTo(JournalEntry::class, 'close_journal_entry_id');
    }

    public function reversalJournalEntry(): BelongsTo
    {
        return $this->belongsTo(JournalEntry::class, 'reversal_journal_entry_id');
    }
}
