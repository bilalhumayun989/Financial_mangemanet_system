<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Party extends Model
{
    protected $fillable = ['type', 'name', 'account_code', 'phone', 'address', 'city', 'opening_balance', 'credit_limit', 'notes'];

    protected function casts(): array
    {
        return ['opening_balance' => 'decimal:2', 'credit_limit' => 'decimal:2'];
    }

    public function businessEntries(): HasMany
    {
        return $this->hasMany(BusinessEntry::class);
    }

    public function brokerAccount(): HasOne
    {
        return $this->hasOne(self::class, 'main_party_id')->where('type', 'Broker');
    }

    public function mainParty(): BelongsTo
    {
        return $this->belongsTo(self::class, 'main_party_id');
    }

    public function chartAccount(): HasOne
    {
        return $this->hasOne(ChartAccount::class);
    }

    /**
     * The chart account this record stands for, when a voucher uses an account such as a loan,
     * capital or expense in a party box. Empty for normal buyers, suppliers and brokers.
     */
    public function ledgerAccount(): BelongsTo
    {
        return $this->belongsTo(ChartAccount::class, 'chart_account_id');
    }

    /**
     * Real buyers, suppliers and brokers, without the records that stand for a chart account.
     */
    public function scopeContacts(Builder $query): void
    {
        $query->whereNull('chart_account_id');
    }

    /**
     * A "B.<name>" account under Brokery Khata, with or without a main party.
     */
    public function isBrokerageAccount(): bool
    {
        return $this->type === 'Broker'
            && ($this->main_party_id !== null || $this->chartAccount?->parent?->party_type === ChartAccount::BROKERAGE_LEDGER);
    }

    /**
     * Brokerage accounts opened before (or without) a main party of that name.
     */
    public function scopeUnlinkedBrokerageOf(Builder $query, string $mainPartyName): void
    {
        $query->where('type', 'Broker')
            ->whereNull('main_party_id')
            ->whereRaw('LOWER(TRIM(name)) = ?', ['b.'.mb_strtolower(trim($mainPartyName))])
            ->whereHas('chartAccount', fn (Builder $account) => $account->where('is_active', true)
                ->whereHas('parent', fn (Builder $parent) => $parent->where('party_type', ChartAccount::BROKERAGE_LEDGER)));
    }
}
