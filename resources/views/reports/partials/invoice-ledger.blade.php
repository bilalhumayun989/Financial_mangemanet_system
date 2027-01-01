{{-- One table of the invoices in a party's name. Amounts another party owes are listed without changing the balance. --}}
@php
  $side = fn (float $amount): string => $amount === 0.0 ? '—' : number_format(abs($amount), 2);
  $position = fn (float $amount): string => number_format(abs($amount), 2).($amount < 0 ? ' Cr' : ' Dr');
  $balance = $openingBalance;
@endphp
<style>@media screen{.sl-invoices{min-width:1120px}}.sl-invoices tbody .num,.sl-invoices tfoot .num{white-space:nowrap}</style>
<div class="sl-scroll">
  <table class="sl-table sl-invoices">
    <thead><tr><th>Date</th><th>Voucher</th><th>Type</th><th>Used as</th><th>Invoice #</th><th>Supplier / Buyer</th><th>Yarn Quality / SKU</th><th class="num">Bags</th><th class="num">Rate (Rs)</th><th class="num">Invoice Amount (Rs)</th><th class="num">Debit (Rs)</th><th class="num">Credit (Rs)</th><th class="num">Balance (Rs)</th></tr></thead>
    <tbody>
      @if($openingBalance !== 0.0)
      <tr><td>{{ $from->format('d/m/Y') }}</td><td>Opening</td><td colspan="10">Earlier invoices brought forward</td><td class="num {{ $balance < 0 ? 'negative' : 'positive' }}">{{ $position($balance) }}</td></tr>
      @endif
      @forelse($ledgerEntries as $entry)
      @php($balance = round($balance + $entry->ledger_effect, 2))
      <tr>
        <td>{{ $entry->entry_date->format('d/m/Y') }}</td>
        <td><x-record-link :page="$entry->page" :id="$entry->id">{{ $entry->voucher_number ?: $entry->delivery_order_number ?: $entry->reference ?: 'Open entry' }}</x-record-link></td>
        <td>{{ $entry->page === 'purchase-voucher' ? 'Purchase' : 'Sale' }}</td>
        <td>{{ implode(' + ', array_filter([$entry->invoice_party_id === $selectedParty->id ? 'Invoice Name' : null, $entry->sold_to_party_id === $selectedParty->id ? 'Sold To' : null])) }}</td>
        <td>{{ $entry->inventory_number ?: '—' }}</td>
        <td><x-ledger-link :party="$entry->party_id" :from="$from" :to="$to">{{ $entry->party?->name ?: '—' }}</x-ledger-link></td>
        <td><x-quality-link :quality="$entry->yarn_type">{{ ($entry->yarn_type ?: '—').' · '.($entry->quality_code ?: 'No SKU') }}</x-quality-link></td>
        <td class="num">{{ number_format((float) $entry->quantity) }}</td>
        <td class="num">{{ number_format((float) $entry->unit_price, 2) }}</td>
        <td class="num">{{ number_format((float) $entry->amount, 2) }}</td>
        <td class="num">{{ $side(max(0.0, $entry->ledger_effect)) }}</td>
        <td class="num">{{ $side(min(0.0, $entry->ledger_effect)) }}</td>
        <td class="num {{ $balance < 0 ? 'negative' : 'positive' }}">{{ $position($balance) }}</td>
      </tr>
      @empty
      <tr class="empty-row"><td colspan="13">No invoices in this name for these dates.</td></tr>
      @endforelse
    </tbody>
    @if($ledgerEntries->isNotEmpty())
    <tfoot>
      <tr>
        <td colspan="7">Total ({{ $ledgerEntries->count() }} {{ $ledgerEntries->count() === 1 ? 'invoice' : 'invoices' }})</td>
        <td class="num">{{ number_format((float) $ledgerEntries->sum('quantity')) }}</td>
        <td class="num">—</td>
        <td class="num">{{ number_format((float) $ledgerEntries->sum('amount'), 2) }}</td>
        <td class="num">{{ $side((float) $ledgerEntries->sum(fn ($entry) => max(0.0, $entry->ledger_effect))) }}</td>
        <td class="num">{{ $side((float) $ledgerEntries->sum(fn ($entry) => min(0.0, $entry->ledger_effect))) }}</td>
        <td class="num {{ $balance < 0 ? 'negative' : 'positive' }}">{{ $position($balance) }}</td>
      </tr>
    </tfoot>
    @endif
  </table>
</div>
<p class="sl-hint">Only posted invoices with {{ $selectedParty->name }} as Invoice Name or Sold To. When another party owes the amount, Debit and Credit stay empty. Cash and other entries are not included. <x-ledger-link :party="$selectedParty->id" :from="$from" :to="$to">Open the full ledger</x-ledger-link></p>
