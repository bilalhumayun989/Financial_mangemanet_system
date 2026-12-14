<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Party extends Model
{
    protected $fillable = ['type', 'name', 'phone', 'address', 'city', 'opening_balance', 'notes'];

    protected function casts(): array
    {
        return ['opening_balance' => 'decimal:2'];
    }
}
