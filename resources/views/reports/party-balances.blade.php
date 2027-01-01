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
  .rp-params{background:#fff;border:1px solid var(--line);border-radius:14px;padding:28px 32px;max-width:620px;box-shadow:0 4px 16px rgba(31,68,121,.07)}
  .rp-params h2{font-size:20px;font-weight:800;margin-bottom:5px}
  .rp-params>p{font-size:13px;color:var(--muted);margin-bottom:22px}
  .rp-p-grid{display:grid;grid-template-columns:1fr 1fr;gap:16px 20px}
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
  .rp-table{width:100%;min-width:960px;border-collapse:collapse;font-size:12.5px}
  .rp-table th{text-align:left;padding:10px 12px;background:var(--surface);color:var(--faint);font-size:10.5px;font-weight:700;text-transform:uppercase;letter-spacing:.5px;border-bottom:2px solid var(--line)}
  .rp-table td{padding:10px 12px;border-bottom:1px solid var(--line-soft);color:var(--text)}
  .rp-table .num{text-align:right;font-variant-numeric:tabular-nums}
  .rp-table .group-row td{background:var(--tint);font-weight:700;color:var(--ink);border-left:3px solid var(--accent)}
  .rp-table .total-row td{font-weight:700;background:var(--surface);color:var(--ink)}
  .rp-table .amount{font-weight:700}
  .rp-table tfoot td{font-weight:700;background:var(--mist);border-top:2px solid var(--line)}
  .rp-table .empty-row td{text-align:center;padding:32px;color:var(--faint);font-style:italic}
  .rp-hint{font-size:11.5px;color:var(--faint);margin-top:12px;padding:10px 14px;background:var(--surface);border-radius:7px}
  @media(max-width:650px){.rp-wrap{padding:18px 14px 36px}.rp-header{flex-direction:column;align-items:flex-start}.rp-params{padding:20px 16px}.rp-p-grid{grid-template-columns:1fr}}
  @media print{body{background:#fff}.rp-header,.rp-params,.rp-actions,.rp-hint,.app-nav,.page-toolbar{display:none!important}.rp-wrap{padding:5mm}.rp-paper{border:0;box-shadow:none}.rp-scroll{overflow:visible}.rp-table{min-width:0;font-size:9pt}.rp-table th,.rp-table td{padding:5px}}
  </style>
</head>
<body>
@include('components.main-navigation')
<main class="rp-wrap">
  <header class="rp-header">
    <div><h1>{{ $title }}</h1><p>{{ $isReceivable ? 'Every party that owes us, and the total.' : 'Every party we owe, and the total.' }}</p></div>
  </header>
  <form class="rp-params rp-actions" method="get" style="max-width:none;padding:14px 18px;margin-bottom:16px;align-items:flex-end">
    <div class="rp-p-field"><label for="as-of">As on Date</label><input id="as-of" name="as_of" type="date" value="{{ $asOf->toDateString() }}" required autofocus></div>
    <button class="rp-btn primary" type="submit" style="height:40px">Show Report</button>
  </form>
  <div class="rp-stats">
    <div class="rp-stat"><span>Parties</span><strong>{{ $rows->count() }}</strong></div>
    <div class="rp-stat"><span>{{ $title }}</span><strong>Rs {{ number_format($total,2) }}</strong></div>
  </div>
  <div class="rp-paper">
    <div class="rp-paper-head">
      <h2>{{ strtoupper($title) }}</h2>
      <p>As on {{ $asOf->format('d/m/Y') }}</p>
    </div>
    <div class="rp-divider"></div>
    <div class="rp-scroll"><table class="rp-table">
      <thead><tr><th data-screen-only>A/C Code</th><th>Party</th><th>Type</th><th>Phone</th><th>City</th><th class="num">{{ $isReceivable ? 'Receivable' : 'Payable' }} (Rs)</th></tr></thead>
      <tbody>
        @forelse($rows as $row)
        <tr>
          <td>{{ $row['party']?->account_code ?: '—' }}</td>
          <td><x-ledger-link :party="$row['party']?->id" :from="$ledgerFrom" :to="$asOf">{{ $row['party']?->name ?: 'Unknown party' }}</x-ledger-link></td>
          <td>{{ $row['party']?->type ?: '—' }}</td>
          <td>{{ $row['party']?->phone ?: '—' }}</td>
          <td>{{ $row['party']?->city ?: '—' }}</td>
          <td class="num amount">{{ number_format($row['amount'],2) }}</td>
        </tr>
        @empty
        <tr class="empty-row"><td colspan="6">{{ $isReceivable ? 'No party owes us on this date.' : 'We owe no party on this date.' }}</td></tr>
        @endforelse
      </tbody>
      @if($rows->isNotEmpty())
      <tfoot><tr><td colspan="5">{{ strtoupper($title) }}</td><td class="num">{{ number_format($total,2) }}</td></tr></tfoot>
      @endif
    </table></div>
    <p class="rp-hint">Balances of the party ledgers on this date, from posted entries only: the same as in the Main Ledger and Ledger Summary.</p>
  </div>
</main></body></html>
