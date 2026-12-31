<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Collection;

class JournalLine extends Model
{
    protected $fillable = [
        'journal_entry_id',
        'chart_account_id',
        'description',
        'debit',
        'credit',
    ];

    protected function casts(): array
    {
        return [
            'debit' => 'decimal:2',
            'credit' => 'decimal:2',
        ];
    }

    public function journalEntry(): BelongsTo
    {
        return $this->belongsTo(JournalEntry::class);
    }

    public function chartAccount(): BelongsTo
    {
        return $this->belongsTo(ChartAccount::class);
    }

    /**
     * Debit and credit totals of the given lines per account. The amounts are encrypted in the
     * database, so they are added up here.
     *
     * @param  Builder<self>  $lines
     * @return Collection<int, self>
     */
    public static function totalsByAccount(Builder $lines): Collection
    {
        return $lines->toBase()->get(['chart_account_id', 'debit', 'credit'])
            ->groupBy('chart_account_id')
            ->map(fn (Collection $accountLines, int $accountId): self => (new self)->forceFill([
                'chart_account_id' => $accountId,
                'debit_total' => round((float) $accountLines->sum('debit'), 2),
                'credit_total' => round((float) $accountLines->sum('credit'), 2),
            ]));
    }
}
