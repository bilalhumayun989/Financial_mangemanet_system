<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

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
}
