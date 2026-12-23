<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

class BusinessEntry extends Model
{
    protected $fillable = ['page', 'entry_date', 'reference', 'party_id', 'broker_id', 'entry_type', 'description', 'yarn_type', 'quantity', 'unit_price', 'amount', 'lifted', 'posted', 'notes', 'voucher_number', 'contract_number', 'delivery_order_number', 'due_date', 'booking_ref', 'inventory_number', 'quality_code', 'line_narration', 'tax_percent', 'tax_rate', 'sales_tax', 'commission_account', 'commission_pb', 'invoice_name', 'sold_to', 'invoice_sold', 'invoice_rate_percent', 'it_amount', 'it_received_amount', 'freight', 'invoice_rate', 'invoice_received_amount', 'invoice_sale_date', 'remarks', 'bilty_amount', 'delivery_schedule', 'brokerage', 'payment_terms', 'payment_method', 'confirmed_at', 'confirmation_override', 'confirmation_warning', 'debit_account_id', 'credit_account_id'];

    protected function casts(): array
    {
        return ['entry_date' => 'date', 'due_date' => 'date', 'invoice_sale_date' => 'date', 'confirmed_at' => 'datetime', 'quantity' => 'decimal:3', 'unit_price' => 'decimal:2', 'amount' => 'decimal:2', 'tax_percent' => 'decimal:2', 'tax_rate' => 'decimal:2', 'sales_tax' => 'decimal:2', 'lifted' => 'boolean', 'posted' => 'boolean', 'confirmation_override' => 'boolean', 'invoice_sold' => 'boolean', 'freight' => 'boolean'];
    }

    public function party(): BelongsTo
    {
        return $this->belongsTo(Party::class);
    }

    public function broker(): BelongsTo
    {
        return $this->belongsTo(Party::class, 'broker_id');
    }

    public function journalEntry(): HasOne
    {
        return $this->hasOne(JournalEntry::class, 'source_business_entry_id');
    }

    public function yarnQuality(): BelongsTo
    {
        return $this->belongsTo(YarnQuality::class, 'quality_code', 'sku');
    }

    public function debitAccount(): BelongsTo
    {
        return $this->belongsTo(ChartAccount::class, 'debit_account_id');
    }

    public function creditAccount(): BelongsTo
    {
        return $this->belongsTo(ChartAccount::class, 'credit_account_id');
    }
}
