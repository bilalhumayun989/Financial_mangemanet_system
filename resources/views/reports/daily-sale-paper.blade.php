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
  .rp-scroll{overflow:auto}
  .rp-table{width:100%;min-width:1050px;border-collapse:collapse;font-size:12.5px}
  .rp-table th{padding:10px 12px;text-align:left;background:var(--surface);color:var(--faint);font-size:10.5px;font-weight:700;text-transform:uppercase;letter-spacing:.5px;border-bottom:2px solid var(--line)}
  .rp-table td{padding:10px 12px;border-bottom:1px solid var(--line-soft);color:var(--text)}
  .rp-table .num{text-align:right;font-variant-numeric:tabular-nums}
  .rp-table tfoot td{font-weight:700;background:var(--mist);border-top:2px solid var(--line)}
  .rp-table .empty-row td{text-align:center;padding:32px;color:var(--faint);font-style:italic}
  @media(max-width:650px){.rp-wrap{padding:18px 14px 36px}.rp-header{flex-direction:column;align-items:flex-start}.rp-params{padding:20px 16px}.rp-p-grid{grid-template-columns:1fr}.rp-p-grid .full{grid-column:auto}.rp-paper-head{flex-direction:column}.rp-paper-head h2{text-align:left}}
  @media print{body{background:#fff}.rp-header,.rp-params,.rp-actions,.app-nav,.page-toolbar{display:none!important}.rp-wrap{padding:5mm}.rp-paper{border:0;box-shadow:none}.rp-scroll{overflow:visible}.rp-table{min-width:0;font-size:9pt}.rp-table th,.rp-table td{padding:4px}}
  </style>
</head>
<body>
@include('components.main-navigation')
<main class="rp-wrap">
  <header class="rp-header">
    <div><h1>{{ $title }}</h1><p>Filter saved {{ $isSalePaper?'sales':'purchases' }} by date, quality, {{ strtolower($partyType) }}, and rate.</p></div>
  </header>
  @if(!$preview)
  <form class="rp-params" method="get">
    <input type="hidden" name="preview" value="1">
    <h2>{{ $isSalePaper?'Daily Sale Paper':'Purchase Paper' }} Parameters</h2>
    <p>Enter values for the parameters</p>
    <div class="rp-p-grid">
      <div class="rp-p-field"><label>Start Date</label><input type="date" name="from" value="{{ $from->toDateString() }}" required autofocus></div>
      <div class="rp-p-field"><label>End Date</label><input type="date" name="to" value="{{ $to->toDateString() }}" required></div>
      <div class="rp-p-field"><label>Yarn Quality / SKU</label><input name="quality" list="qualities" value="{{ $quality }}" placeholder="All qualities (%)"><datalist id="qualities">@foreach($qualities as $q)<option value="{{ $q->name }}" label="{{ $q->sku }}">@endforeach</datalist></div>
      <div class="rp-p-field"><label>{{ $partyType }}</label>
        <select name="buyer_id"><option value="">All {{ strtolower($partyType) }}s</option>@foreach($parties as $buyer)<option value="{{ $buyer->id }}" @selected($buyerId===$buyer->id)>{{ $buyer->name }} · {{ $buyer->account_code ?: $buyer->id }}</option>@endforeach</select>
      </div>
      <div class="rp-p-field"><label>Invoice Name / Number / Sold To</label><input name="invoice" list="invoice-firms" value="{{ $invoice }}" placeholder="All invoices"><datalist id="invoice-firms">@foreach($invoiceFirms as $firm)<option value="{{ $firm }}"></option>@endforeach</datalist></div>
      <div class="rp-p-field"><label>Rate</label><input name="rate" value="{{ $rate }}" placeholder="% for all rates"></div>
    </div>
    <div class="rp-params-submit"><button class="rp-btn primary" type="submit">Preview {{ $isSalePaper?'Daily Sale Paper':'Purchase Paper' }}</button></div>
  </form>
  @else
  <div class="rp-paper">
    <div class="rp-paper-head">
      <div class="meta">Financial Management System</div>
      <h2>{{ strtoupper($isSalePaper?'DAILY SALE PAPER':'PURCHASE DETAIL') }}</h2>
      <div class="meta">Page 1</div>
    </div>
    <div class="rp-date-row"><span>FROM {{ $from->format('d/m/Y') }}</span><span>TO {{ $to->format('d/m/Y') }}</span></div>
    @if($invoice !== '')<p style="margin:0 0 12px;font-size:12.5px;color:var(--text)"><strong>Invoice:</strong> {{ $invoice }} · <a class="r-link" href="{{ route('accounts.report', ['report' => $isSalePaper ? 'daily-sale-paper' : 'purchase-paper', ...request()->except('invoice')]) }}">Show all invoices</a></p>@endif
    <div class="rp-divider"></div>
    <div class="rp-scroll"><table class="rp-table">
      <thead><tr>
        <th>Date</th>@if($isSalePaper)<th>Due Date</th>@endif<th>V #</th><th>{{ $partyType }}</th><th data-screen-only>LGR</th>
        @if($isSalePaper)<th class="num">Rate</th><th class="num">Qty</th><th class="num">Tax</th><th class="num">Amount</th><th>Yarn Quality / SKU</th><th data-screen-only>LGR (Broker)</th><th>Broker</th>
        @else<th>Yarn Quality / SKU</th><th class="num">Qty</th><th class="num">Rate</th><th class="num">Tax</th><th class="num">Amount</th><th data-screen-only>LGR (Broker)</th><th>Broker</th>@endif
        <th>Invoice Name</th><th>Invoice #</th><th>Sold To</th>
      </tr></thead>
      <tbody>
        @forelse($saleRows as $entry)
        <tr>
          <td>{{ $entry->entry_date->format('d/m/Y') }}</td>
          @if($isSalePaper)<td>{{ $entry->due_date?->format('d/m/Y') ?: '—' }}</td>@endif
          <td><x-record-link :page="$entry->page" :id="$entry->id">{{ $entry->voucher_number ?: $entry->delivery_order_number ?: $entry->reference ?: '—' }}</x-record-link></td>
          <td><x-ledger-link :party="$entry->party_id" :from="$from" :to="$to">{{ $entry->party?->name ?: '—' }}</x-ledger-link></td>
          <td><x-ledger-link :party="$entry->party_id" :from="$from" :to="$to">{{ $entry->party?->account_code ?: $entry->party_id ?: '—' }}</x-ledger-link></td>
          @if($isSalePaper)
          <td class="num">{{ number_format((float)$entry->unit_price,2) }}</td>
          <td class="num">{{ number_format((float)$entry->quantity,3) }}</td>
          <td class="num">{{ (float)$entry->sales_tax > 0 ? number_format((float)$entry->sales_tax,2) : '—' }}</td>
          <td class="num">{{ number_format((float)$entry->amount,2) }}</td>
          <td><x-quality-link :quality="$entry->yarn_type">{{ ($entry->yarn_type ?: '—').' · '.($entry->quality_code ?: 'No SKU') }}</x-quality-link></td>
          <td><x-ledger-link :party="$entry->broker_id" :from="$from" :to="$to">{{ $entry->broker?->account_code ?: $entry->broker_id ?: '—' }}</x-ledger-link></td>
          <td><x-ledger-link :party="$entry->broker_id" :from="$from" :to="$to">{{ $entry->broker?->name ?: '—' }}</x-ledger-link></td>
          @else
          <td><x-quality-link :quality="$entry->yarn_type">{{ ($entry->yarn_type ?: '—').' · '.($entry->quality_code ?: 'No SKU') }}</x-quality-link></td>
          <td class="num">{{ number_format((float)$entry->quantity,3) }}</td>
          <td class="num">{{ number_format((float)$entry->unit_price,2) }}</td>
          <td class="num">{{ (float)$entry->sales_tax > 0 ? number_format((float)$entry->sales_tax,2) : '—' }}</td>
          <td class="num">{{ number_format((float)$entry->amount,2) }}</td>
          <td><x-ledger-link :party="$entry->broker_id" :from="$from" :to="$to">{{ $entry->broker?->account_code ?: $entry->broker_id ?: '—' }}</x-ledger-link></td>
          <td><x-ledger-link :party="$entry->broker_id" :from="$from" :to="$to">{{ $entry->broker?->name ?: '—' }}</x-ledger-link></td>
          @endif
          @foreach([[$entry->invoice_name, $entry->invoice_party_id], [$entry->inventory_number, null], [$entry->sold_to, $entry->sold_to_party_id]] as [$invoiceValue, $invoicePartyId])
          <td>@if($invoicePartyId)<x-ledger-link :party="$invoicePartyId" :from="$from" :to="$to">{{ $invoiceValue }}</x-ledger-link>@elseif($invoiceValue)<a class="r-link" title="Show every {{ $isSalePaper ? 'sale' : 'purchase' }} with this invoice detail" href="{{ route('accounts.report', ['report' => $isSalePaper ? 'daily-sale-paper' : 'purchase-paper', 'from' => $from->toDateString(), 'to' => $to->toDateString(), 'invoice' => $invoiceValue, 'preview' => 1]) }}">{{ $invoiceValue }}</a>@else — @endif</td>
          @endforeach
        </tr>
        @empty
        <tr class="empty-row"><td colspan="{{ $isSalePaper ? 15 : 14 }}">No {{ strtolower($isSalePaper?'sales':'purchases') }} match these parameters.</td></tr>
        @endforelse
      </tbody>
      <tfoot><tr><td colspan="{{ $isSalePaper ? 6 : 5 }}">TOTAL</td><td class="num">{{ number_format((float)$saleRows->sum('quantity'),3) }}</td>@unless($isSalePaper)<td></td>@endunless<td class="num">{{ number_format((float)$saleRows->sum('sales_tax'),2) }}</td><td class="num">{{ number_format((float)$saleRows->sum('amount'),2) }}</td><td colspan="{{ $isSalePaper ? 6 : 5 }}"></td></tr></tfoot>
    </table></div>
  </div>
  @endif
</main></body></html>
