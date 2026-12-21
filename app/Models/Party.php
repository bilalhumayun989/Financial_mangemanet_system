<?php

namespace App\Models;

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
}
