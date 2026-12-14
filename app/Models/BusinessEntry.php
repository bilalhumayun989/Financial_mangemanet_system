<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class BusinessEntry extends Model
{
    protected $fillable = ['page', 'entry_date', 'reference', 'party_id', 'broker_id', 'entry_type', 'description', 'yarn_type', 'quantity', 'unit_price', 'amount', 'lifted', 'notes', 'voucher_number', 'contract_number', 'delivery_order_number', 'due_date', 'booking_ref', 'inventory_number', 'quality_code', 'line_narration', 'tax_percent', 'tax_rate', 'sales_tax'];

    protected function casts(): array
    {
        return ['entry_date' => 'date', 'due_date' => 'date', 'quantity' => 'decimal:3', 'unit_price' => 'decimal:2', 'amount' => 'decimal:2', 'tax_percent' => 'decimal:2', 'tax_rate' => 'decimal:2', 'sales_tax' => 'decimal:2', 'lifted' => 'boolean'];
    }

    public function party(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(Party::class);
    }

    public function broker(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(Party::class, 'broker_id');
    }
}
