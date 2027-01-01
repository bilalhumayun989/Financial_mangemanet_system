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
  .rp-stats{display:flex;gap:12px;flex-wrap:wrap;margin-bottom:16px}
  .rp-stat{padding:14px 18px;background:#fff;border:1px solid var(--line);border-radius:10px;border-left:3px solid var(--accent);min-width:160px}
  .rp-stat span{display:block;font-size:11px;font-weight:700;text-transform:uppercase;letter-spacing:.4px;color:var(--muted)}
  .rp-stat strong{display:block;font-size:20px;font-weight:800;margin-top:5px}
  .rp-paper{background:#fff;border:1px solid var(--line);border-radius:14px;padding:26px clamp(14px,2.5vw,32px);box-shadow:0 4px 16px rgba(31,68,121,.07)}
  .rp-paper-head{text-align:center;margin-bottom:5px}
  .rp-paper-head h2{font-size:22px;font-weight:800;letter-spacing:-.4px}
  .rp-paper-head p{font-size:12.5px;color:var(--muted);margin-bottom:16px}
  .rp-divider{height:3px;background:linear-gradient(var(--line-strong),var(--line-strong));border-radius:2px;margin-bottom:16px}
  .rp-scroll{overflow:auto}
  .rp-table{width:100%;min-width:980px;border-collapse:collapse;font-size:12.5px}
  .rp-table th{text-align:left;padding:10px 12px;background:var(--surface);color:var(--faint);font-size:10.5px;font-weight:700;text-transform:uppercase;letter-spacing:.5px;border-bottom:2px solid var(--line)}
  .rp-table td{padding:10px 12px;border-bottom:1px solid var(--line-soft);color:var(--text)}
  .rp-table .num{text-align:right;font-variant-numeric:tabular-nums}
  .rp-table .amount{font-weight:700;color:#166534}
  .rp-table tfoot td{font-weight:700;background:var(--mist);border-top:2px solid var(--line)}
  .rp-table .empty-row td{text-align:center;padding:32px;color:var(--faint);font-style:italic}
  @media(max-width:650px){.rp-wrap{padding:18px 14px 36px}.rp-header{flex-direction:column;align-items:flex-start}.rp-params{padding:20px 16px}.rp-p-grid{grid-template-columns:1fr}.rp-p-grid .full{grid-column:auto}}
  @media print{body{background:#fff}.rp-header,.rp-params,.rp-actions,.app-nav,.page-toolbar{display:none!important}.rp-wrap{padding:5mm}.rp-paper{border:0;box-shadow:none}.rp-scroll{overflow:visible}.rp-table{min-width:0;font-size:9pt}.rp-table th,.rp-table td{padding:5px}}
  </style>
</head>
<body>
@include('components.main-navigation')
<main class="rp-wrap">
  @php($postedLabels = ['all' => 'Posted and not posted', 'yes' => 'Posted only', 'no' => 'Not posted yet'])
  @php($partyWord = $isPayment ? 'Paid To' : 'Received From')
  <header class="rp-header">
    <div><h1>{{ $title }}</h1><p>{{ $isPayment ? 'Money paid to suppliers and brokers' : 'Money received from buyers' }}, by date, party and method.</p></div>
  </header>

  <form class="rp-params" method="get" style="{{ $preview ? 'max-width:none;margin-bottom:18px;padding:18px 22px' : '' }}">
    <input type="hidden" name="preview" value="1">
    @unless($preview)<h2>{{ $title }}</h2><p>Choose the dates, and a party or method if you want only those.</p>@endunless
    <div class="rp-p-grid" style="{{ $preview ? 'grid-template-columns:repeat(auto-fit,minmax(170px,1fr))' : '' }}">
      <div class="rp-p-field"><label for="from">From Date</label><input id="from" type="date" name="from" value="{{ $from->toDateString() }}" required @unless($preview) autofocus @endunless></div>
      <div class="rp-p-field"><label for="to">To Date</label><input id="to" type="date" name="to" value="{{ $to->toDateString() }}" required></div>
      <div class="rp-p-field"><label for="party_id">{{ $partyWord }}</label><select id="party_id" name="party_id"><option value="">All parties</option>@foreach($parties as $party)<option value="{{ $party->id }}" @selected($partyId===$party->id)>{{ $party->name }} · {{ $party->account_code ?: $party->id }}</option>@endforeach</select></div>
      <div class="rp-p-field"><label for="method">Method</label><select id="method" name="method"><option value="">All methods</option>@foreach($methods as $option)<option value="{{ $option }}" @selected($method===$option)>{{ $option }}</option>@endforeach</select></div>
      <div class="rp-p-field"><label for="search">Search</label><input id="search" name="search" value="{{ $search }}" placeholder="Voucher, cheque no, remarks"></div>
      <div class="rp-p-field"><label for="posted">Posted</label><select id="posted" name="posted">@foreach($postedLabels as $value => $label)<option value="{{ $value }}" @selected($posted===$value)>{{ $label }}</option>@endforeach</select></div>
    </div>
    <div class="rp-params-submit" style="{{ $preview ? 'margin-top:14px' : '' }}"><button class="rp-btn primary" type="submit">Show Report</button></div>
  </form>

  @if($preview)
  <div class="rp-stats">
    @foreach($methodTotals as $methodName => $methodTotal)
    <div class="rp-stat"><span>{{ $methodName }}</span><strong>Rs {{ number_format($methodTotal,2) }}</strong></div>
    @endforeach
    <div class="rp-stat"><span>Total {{ $isPayment ? 'Paid' : 'Received' }}</span><strong>Rs {{ number_format($total,2) }}</strong></div>
  </div>
  <div class="rp-paper">
    <div class="rp-paper-head">
      <h2>{{ strtoupper($title) }}</h2>
      <p>From {{ $from->format('d/m/Y') }} to {{ $to->format('d/m/Y') }}@if($method) · {{ $method }}@endif · {{ $postedLabels[$posted] }}</p>
    </div>
    <div class="rp-divider"></div>
    <div class="rp-scroll"><table class="rp-table">
      <thead><tr><th>Date</th><th>Voucher #</th><th>{{ $partyWord }}</th><th data-screen-only>LGR</th><th>Method</th><th>Cheque No.</th><th>Remarks</th><th>Status</th><th class="num">Amount</th></tr></thead>
      <tbody>
        @forelse($rows as $row)
        <tr>
          <td>{{ $row->entry_date->format('d/m/Y') }}</td>
          <td><x-record-link :page="$row->page" :id="$row->voucher_number ? $row->id : null">{{ $row->voucher_number ?: $row->reference ?: '—' }}</x-record-link></td>
          <td><x-ledger-link :party="$row->party_id" :from="$from" :to="$to">{{ $row->party?->name ?: '—' }}</x-ledger-link></td>
          <td><x-ledger-link :party="$row->party_id" :from="$from" :to="$to">{{ $row->party?->account_code ?: '—' }}</x-ledger-link></td>
          <td><x-ledger-link :account="$row->bank_account_id ?? $methodAccountIds[$row->payment_method] ?? null" :from="$from" :to="$to">{{ $row->payment_method ? $methodLabel($row) : '—' }}</x-ledger-link></td>
          <td>{{ $row->cheque_number ?: '—' }}</td>
          <td>{{ $row->notes ?: '—' }}</td>
          <td>@if($row->posted) Posted @else<a class="r-link" title="Open the Day Book to post it" href="{{ route('accounts.report', ['report' => 'day-book', 'from' => $row->entry_date->toDateString(), 'to' => $row->entry_date->toDateString(), 'transaction' => $row->page, 'posted' => 'no', 'preview' => 1]) }}">Not posted</a>@endif</td>
          <td class="num amount">{{ number_format((float)$row->amount,2) }}</td>
        </tr>
        @empty
        <tr class="empty-row"><td colspan="9">No {{ $isPayment ? 'payments' : 'receipts' }} match these filters.</td></tr>
        @endforelse
      </tbody>
      @if($rows->isNotEmpty())
      <tfoot><tr><td colspan="8">TOTAL · {{ $rows->count() }} {{ $rows->count()===1 ? 'line' : 'lines' }}</td><td class="num">{{ number_format($total,2) }}</td></tr></tfoot>
      @endif
    </table></div>
  </div>
  @endif
</main></body></html>
