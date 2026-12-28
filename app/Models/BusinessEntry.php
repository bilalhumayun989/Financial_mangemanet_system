<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Collection;

class BusinessEntry extends Model
{
    protected $fillable = ['page', 'entry_date', 'reference', 'party_id', 'broker_id', 'entry_type', 'description', 'yarn_type', 'quantity', 'unit_price', 'amount', 'lifted', 'posted', 'notes', 'voucher_number', 'contract_number', 'delivery_order_number', 'due_date', 'booking_ref', 'inventory_number', 'quality_code', 'line_narration', 'tax_percent', 'tax_rate', 'sales_tax', 'commission_account', 'commission_pb', 'invoice_name', 'invoice_party_id', 'sold_to', 'sold_to_party_id', 'invoice_sold', 'invoice_rate_percent', 'it_amount', 'it_received_amount', 'freight', 'invoice_rate', 'invoice_received_amount', 'invoice_sale_date', 'remarks', 'bilty_amount', 'delivery_schedule', 'brokerage', 'payment_terms', 'payment_method', 'cheque_number', 'confirmed_at', 'confirmation_override', 'confirmation_warning', 'debit_account_id', 'credit_account_id'];

    protected function casts(): array
    {
        return ['entry_date' => 'date', 'due_date' => 'date', 'invoice_sale_date' => 'date', 'confirmed_at' => 'datetime', 'quantity' => 'decimal:3', 'unit_price' => 'decimal:2', 'amount' => 'decimal:2', 'tax_percent' => 'decimal:2', 'tax_rate' => 'decimal:2', 'sales_tax' => 'decimal:2', 'lifted' => 'boolean', 'posted' => 'boolean', 'confirmation_override' => 'boolean', 'invoice_sold' => 'boolean', 'freight' => 'boolean'];
    }

    /**
     * Invoice names and "sold to" firms already used on purchase and sale vouchers, for suggestions.
     *
     * @return Collection<int, string>
     */
    public static function invoiceFirms(): Collection
    {
        $vouchers = self::query()->whereIn('page', ['purchase-voucher', 'sale-voucher'])
            ->where(fn (Builder $query) => $query->whereNotNull('invoice_name')->orWhereNotNull('sold_to'))
            ->get(['invoice_name', 'sold_to']);

        return $vouchers->pluck('invoice_name')->merge($vouchers->pluck('sold_to'))
            ->map(fn (?string $name): string => trim((string) $name))->filter()
            ->unique(fn (string $name): string => mb_strtolower($name))
            ->sort(SORT_NATURAL | SORT_FLAG_CASE)->values();
    }

    public function party(): BelongsTo
    {
        return $this->belongsTo(Party::class);
    }

    public function broker(): BelongsTo
    {
        return $this->belongsTo(Party::class, 'broker_id');
    }

    /**
     * The party whose name is on the invoice. It is a reference only: the amount is owed by `party`.
     */
    public function invoiceParty(): BelongsTo
    {
        return $this->belongsTo(Party::class, 'invoice_party_id');
    }

    /**
     * The party the invoice is sold to. A reference only, like invoiceParty().
     */
    public function soldToParty(): BelongsTo
    {
        return $this->belongsTo(Party::class, 'sold_to_party_id');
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
