<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class BusinessEntry extends Model
{
    protected $fillable = ['page', 'entry_date', 'reference', 'party_id', 'entry_type', 'description', 'yarn_type', 'quantity', 'unit_price', 'amount', 'lifted', 'notes'];

    protected function casts(): array
    {
        return ['entry_date' => 'date', 'quantity' => 'decimal:3', 'unit_price' => 'decimal:2', 'amount' => 'decimal:2', 'lifted' => 'boolean'];
    }

    public function party(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(Party::class);
    }
}
