<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
  <x-favicon />
  <title>{{ $title }} · QYH</title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800;900&display=swap" rel="stylesheet">
  <style>
  body{background:var(--surface);font-family:Inter,system-ui,sans-serif;color:var(--ink);margin:0}*{box-sizing:border-box}
  .rp-wrap{max-width:1600px;margin:0 auto;padding:26px clamp(14px,2.5vw,52px) 54px}
  .rp-header{display:flex;justify-content:space-between;align-items:center;gap:14px;margin-bottom:22px;flex-wrap:wrap}
  .rp-header h1{font-size:24px;font-weight:800;letter-spacing:-.5px}
  .rp-header p{font-size:12.5px;color:var(--muted);margin-top:3px}
  .rp-actions{display:flex;gap:8px;flex-wrap:wrap}
  .rp-btn{height:38px;padding:0 16px;border:1px solid var(--line-strong);border-radius:7px;background:#fff;color:var(--ink);font-size:12.5px;font-weight:600;cursor:pointer;text-decoration:none;display:inline-flex;align-items:center;transition:all .12s;white-space:nowrap}
  .rp-btn:hover{border-color:var(--accent);background:var(--surface)}
  .rp-btn.primary{background:var(--strong);color:var(--on-strong);border-color:var(--strong)}
  .rp-params{background:#fff;border:1px solid var(--line);border-radius:14px;padding:28px 32px;max-width:720px;box-shadow:0 4px 16px rgba(31,68,121,.07)}
  .rp-params h2{font-size:20px;font-weight:800;margin-bottom:5px}
  .rp-params>p{font-size:13px;color:var(--muted);margin-bottom:22px}
  .rp-p-grid{display:grid;grid-template-columns:1fr 1fr;gap:16px 20px}
  .rp-p-grid .full{grid-column:1/-1}
  .rp-p-field{display:flex;flex-direction:column;gap:5px}
  .rp-p-field label{font-size:11px;font-weight:700;text-transform:uppercase;letter-spacing:.4px;color:var(--muted)}
  .rp-p-field input,.rp-p-field select{height:40px;padding:0 11px;border:1px solid var(--line-strong);border-radius:7px;background:#fff;font-size:13px;transition:all .15s}
  .rp-p-field input:focus,.rp-p-field select:focus{outline:none;border-color:var(--accent);box-shadow:0 0 0 3px var(--glow)}
  .rp-params-submit{margin-top:22px;display:flex;justify-content:flex-end}
  .rp-paper{background:#fff;border:1px solid var(--line);border-radius:14px;padding:26px clamp(14px,2.5vw,32px);box-shadow:0 4px 16px rgba(31,68,121,.07)}
  .rp-paper-head{display:flex;justify-content:space-between;align-items:flex-start;gap:12px;margin-bottom:5px}
  .rp-paper-head h2{font-size:20px;font-weight:800;flex:1;text-align:center}
  .rp-paper-head .meta{font-size:11.5px;color:var(--muted);white-space:nowrap}
  .rp-date-row{display:flex;justify-content:space-between;font-size:12px;color:var(--muted);margin-bottom:16px}
  .rp-divider{height:3px;background:linear-gradient(var(--line-strong),var(--line-strong));border-radius:2px;margin-bottom:16px}
  .rp-paper-head p{font-size:12.5px;color:var(--muted)}
  .rp-stats{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:12px;margin-bottom:16px}
  .rp-stat{background:#fff;border:1px solid var(--line);border-radius:10px;padding:14px 16px}
  .rp-stat span{display:block;font-size:11px;font-weight:700;text-transform:uppercase;letter-spacing:.4px;color:var(--muted);margin-bottom:4px}
  .rp-stat strong{font-size:17px}
  .rp-scroll{overflow:auto}
  .rp-table{width:100%;min-width:1050px;border-collapse:collapse;font-size:12.5px}
  .rp-table th{padding:10px 12px;text-align:left;background:var(--surface);color:var(--faint);font-size:10.5px;font-weight:700;text-transform:uppercase;letter-spacing:.5px;border-bottom:2px solid var(--line)}
  .rp-table td{padding:10px 12px;border-bottom:1px solid var(--line-soft);color:var(--text)}
  .rp-table .num{text-align:right;font-variant-numeric:tabular-nums}
  .rp-table tfoot td{font-weight:700;background:var(--mist);border-top:2px solid var(--line)}
  .rp-table .empty-row td{text-align:center;padding:32px;color:var(--faint);font-style:italic}
  @media(max-width:650px){.rp-stats{grid-template-columns:1fr}.rp-wrap{padding:18px 14px 36px}.rp-header{flex-direction:column;align-items:flex-start}.rp-params{padding:20px 16px}.rp-p-grid{grid-template-columns:1fr}.rp-p-grid .full{grid-column:auto}.rp-paper-head{flex-direction:column}.rp-paper-head h2{text-align:left}}
  @media print{body{background:#fff}.rp-header,.rp-params,.rp-actions,.app-nav,.page-toolbar{display:none!important}.rp-wrap{padding:5mm}.rp-paper{border:0;box-shadow:none}.rp-scroll{overflow:visible}.rp-table{min-width:0;font-size:9pt}.rp-table th,.rp-table td{padding:4px}}
  </style>
</head>
<body>
@include('components.main-navigation')
<main class="rp-wrap">
  <header class="rp-header">
    <div><h1>{{ $title }}</h1><p>Purchases and sales with an Invoice Name, Invoice Number or Invoice Sold To.</p></div>
  </header>
  @if(!$preview)
  <form class="rp-params" method="get">
    <input type="hidden" name="preview" value="1">
    <h2>Invoice Report Parameters</h2>
    <p>Enter values for the parameters</p>
    <div class="rp-p-grid">
      <div class="rp-p-field"><label for="invoice-from">Start Date</label><input id="invoice-from" type="date" name="from" value="{{ $from->toDateString() }}" required autofocus></div>
      <div class="rp-p-field"><label for="invoice-to">End Date</label><input id="invoice-to" type="date" name="to" value="{{ $to->toDateString() }}" required></div>
      <div class="rp-p-field"><label for="invoice-party">Party (supplier, buyer, broker or invoice)</label><select id="invoice-party" name="party_id"><option value="">All parties</option>@foreach($parties as $option)<option value="{{ $option->id }}" @selected($party?->id === $option->id)>{{ $option->name }}</option>@endforeach</select></div>
      <div class="rp-p-field"><label for="invoice-type">Type</label><select id="invoice-type" name="type">@foreach(['all' => 'All', 'sale' => 'Sale Voucher / D.O.', 'purchase' => 'Purchase Voucher'] as $key => $label)<option value="{{ $key }}" @selected($type === $key)>{{ $label }}</option>@endforeach</select></div>
    </div>
    <div class="rp-params-submit"><button class="rp-btn primary" type="submit">Preview Invoice Report</button></div>
  </form>
  @else
  <div class="rp-actions" style="margin-bottom:14px" role="group" aria-label="Type">
    @foreach(['all' => 'All', 'sale' => 'Sale Voucher / D.O.', 'purchase' => 'Purchase Voucher'] as $key => $label)
    <a class="rp-btn {{ $type === $key ? 'primary' : '' }}" @if($type === $key) aria-current="true" @endif href="{{ route('accounts.report', ['report' => 'invoice-report', ...request()->query(), 'type' => $key, 'preview' => 1]) }}">{{ $label }}</a>
    @endforeach
  </div>
  @if($party)
  @php($partyNet = round($partyDebit - $partyCredit, 2))
  <div class="rp-stats">
    <div class="rp-stat"><span>Debit (bought)</span><strong>Rs {{ number_format($partyDebit, 2) }}</strong></div>
    <div class="rp-stat"><span>Credit (supplied)</span><strong>Rs {{ number_format($partyCredit, 2) }}</strong></div>
    <div class="rp-stat"><span>Net of these invoices</span><strong>Rs {{ number_format(abs($partyNet), 2) }}{{ $partyNet == 0 ? '' : ($partyNet > 0 ? ' Dr' : ' Cr') }}</strong></div>
  </div>
  @endif
  <div class="rp-paper">
    <div class="rp-paper-head" style="display:block;text-align:center">
      <h2>INVOICE REPORT</h2>
      <p>From {{ $from->format('d/m/Y') }} to {{ $to->format('d/m/Y') }}{{ $party ? ' · '.$party->name : '' }}{{ ['purchase' => ' · Purchases', 'sale' => ' · Sales'][$type] ?? '' }}</p>
    </div>
    <div class="rp-divider"></div>
    <div class="rp-scroll"><table class="rp-table">
      <thead><tr><th>Date</th><th>Voucher</th><th>Type</th><th>Supplier (Credit)</th><th>Buyer (Debit)</th><th>Broker</th><th>Invoice #</th><th>Invoice Name</th><th>Invoice Sold To</th><th>Yarn Quality / SKU</th><th class="num">Bags</th><th class="num">Rate</th><th class="num">Tax</th><th class="num">Amount (Rs)</th><th>Status</th></tr></thead>
      <tbody>
        @forelse($rows as $entry)
        @php($isPurchase = $entry->page === 'purchase-voucher')
        <tr>
          <td>{{ $entry->entry_date->format('d/m/Y') }}</td>
          <td><x-record-link :page="$entry->page" :id="$entry->id">{{ $entry->voucher_number ?: $entry->delivery_order_number ?: $entry->reference ?: '—' }}</x-record-link></td>
          <td>{{ $isPurchase ? 'Purchase' : 'Sale' }}</td>
          <td><x-ledger-link :party="$entry->creditParty?->id" :from="$from" :to="$to">{{ $entry->creditParty?->name ?? ($isPurchase ? '—' : 'Our stock') }}</x-ledger-link></td>
          <td><x-ledger-link :party="$entry->debitParty?->id" :from="$from" :to="$to">{{ $entry->debitParty?->name ?? ($isPurchase ? 'Our stock' : '—') }}</x-ledger-link></td>
          <td><x-ledger-link :party="$entry->broker_id" :from="$from" :to="$to">{{ $entry->broker?->name ?? '—' }}</x-ledger-link></td>
          <td>{{ $entry->inventory_number ?: '—' }}</td>
          <td><x-ledger-link :party="$entry->invoice_party_id" :from="$from" :to="$to">{{ $entry->invoice_name ?: '—' }}</x-ledger-link></td>
          <td><x-ledger-link :party="$entry->sold_to_party_id" :from="$from" :to="$to">{{ $entry->sold_to ?: '—' }}</x-ledger-link></td>
          <td><x-quality-link :quality="$entry->yarn_type">{{ ($entry->yarn_type ?: '—').' · '.($entry->quality_code ?: 'No SKU') }}</x-quality-link></td>
          <td class="num">{{ number_format((float) $entry->quantity) }}</td>
          <td class="num">{{ number_format((float) $entry->unit_price, 2) }}</td>
          <td class="num">{{ (float) $entry->sales_tax > 0 ? number_format((float) $entry->sales_tax, 2) : '—' }}</td>
          <td class="num">{{ number_format((float) $entry->amount, 2) }}</td>
          <td>{{ $entry->is_booked ? 'In khata' : ($entry->posted ? 'Not confirmed' : 'Not posted') }}</td>
        </tr>
        @empty
        <tr class="empty-row"><td colspan="15">No invoices match these parameters.</td></tr>
        @endforelse
      </tbody>
      @if($rows->isNotEmpty())
      <tfoot>
        @foreach(['Total Purchases' => $rows->where('page', 'purchase-voucher'), 'Total Sales' => $rows->where('page', 'sale-voucher')] as $label => $invoices)
        @if($invoices->isNotEmpty())
        <tr><td colspan="10">{{ $label }} ({{ $invoices->count() }})</td><td class="num">{{ number_format((float) $invoices->sum('quantity')) }}</td><td></td><td class="num">{{ number_format((float) $invoices->sum('sales_tax'), 2) }}</td><td class="num">{{ number_format((float) $invoices->sum('amount'), 2) }}</td><td></td></tr>
        @endif
        @endforeach
      </tfoot>
      @endif
    </table></div>
  </div>
  @endif
</main></body></html>
