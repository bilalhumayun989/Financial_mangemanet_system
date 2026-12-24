<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
  <title>{{ $title }} · Financial Management System</title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800;900&display=swap" rel="stylesheet">
  <style>
  body{background:#f7f9fc;font-family:Inter,system-ui,sans-serif;color:#0a0f1a;margin:0}*{box-sizing:border-box}
  .rp-wrap{max-width:1600px;margin:0 auto;padding:26px clamp(14px,2.5vw,52px) 54px}
  .rp-header{display:flex;justify-content:space-between;align-items:center;gap:14px;margin-bottom:22px;flex-wrap:wrap}
  .rp-header h1{font-size:24px;font-weight:800;letter-spacing:-.5px}
  .rp-header p{font-size:12.5px;color:#64748b;margin-top:3px}
  .rp-actions{display:flex;gap:8px;flex-wrap:wrap}
  .rp-btn{height:38px;padding:0 16px;border:1px solid #d1d9e0;border-radius:7px;background:#fff;color:#0a0f1a;font-size:12.5px;font-weight:600;cursor:pointer;text-decoration:none;display:inline-flex;align-items:center;transition:all .12s;white-space:nowrap}
  .rp-btn:hover{border-color:#8DFFF9;background:#f7fcfc}
  .rp-btn.primary{background:#0a0f1a;color:#8DFFF9;border-color:#0a0f1a}
  .rp-params{background:#fff;border:1px solid #e2e8f0;border-radius:14px;padding:28px 32px;max-width:720px;box-shadow:0 4px 16px rgba(0,0,0,.07)}
  .rp-params h2{font-size:20px;font-weight:800;margin-bottom:5px}
  .rp-params>p{font-size:13px;color:#64748b;margin-bottom:22px}
  .rp-p-grid{display:grid;grid-template-columns:1fr 1fr;gap:16px 20px}
  .rp-p-grid .full{grid-column:1/-1}
  .rp-p-field{display:flex;flex-direction:column;gap:5px}
  .rp-p-field label{font-size:11px;font-weight:700;text-transform:uppercase;letter-spacing:.4px;color:#64748b}
  .rp-p-field input,.rp-p-field select{height:40px;padding:0 11px;border:1px solid #d1d9e0;border-radius:7px;background:#fff;font-size:13px;transition:all .15s}
  .rp-p-field input:focus,.rp-p-field select:focus{outline:none;border-color:#00C9C0;box-shadow:0 0 0 3px rgba(141,255,249,.18)}
  .rp-params-submit{margin-top:22px;display:flex;justify-content:flex-end}
  .rp-stats{display:flex;gap:12px;flex-wrap:wrap;margin-bottom:16px}
  .rp-stat{padding:14px 18px;background:#fff;border:1px solid #e2e8f0;border-radius:10px;border-left:3px solid #8DFFF9;min-width:160px}
  .rp-stat span{display:block;font-size:11px;font-weight:700;text-transform:uppercase;letter-spacing:.4px;color:#64748b}
  .rp-stat strong{display:block;font-size:20px;font-weight:800;margin-top:5px}
  .rp-paper{background:#fff;border:1px solid #e2e8f0;border-radius:14px;padding:26px clamp(14px,2.5vw,32px);box-shadow:0 4px 16px rgba(0,0,0,.07)}
  .rp-paper-head{text-align:center;margin-bottom:5px}
  .rp-paper-head h2{font-size:22px;font-weight:800;letter-spacing:-.4px}
  .rp-paper-head p{font-size:12.5px;color:#64748b;margin-bottom:16px}
  .rp-divider{height:3px;background:linear-gradient(90deg,#8DFFF9,#0a0f1a);border-radius:2px;margin-bottom:16px}
  .rp-scroll{overflow:auto}
  .rp-table{width:100%;min-width:980px;border-collapse:collapse;font-size:12.5px}
  .rp-table th{text-align:left;padding:10px 12px;background:#f8fafc;color:#94a3b8;font-size:10.5px;font-weight:700;text-transform:uppercase;letter-spacing:.5px;border-bottom:2px solid #e2e8f0}
  .rp-table td{padding:10px 12px;border-bottom:1px solid #f1f5f9;color:#374151}
  .rp-table .num{text-align:right;font-variant-numeric:tabular-nums}
  .rp-table .group-row td{background:#f0fdfc;font-weight:700;color:#0a0f1a;border-left:3px solid #8DFFF9}
  .rp-table .amount{font-weight:700;color:#166534}
  .rp-link{color:#0e7490;font-weight:600;text-decoration:underline;text-underline-offset:2px}
  .rp-link:hover{color:#0a0f1a}
  @media print{.rp-link{color:inherit;text-decoration:none}}
  .rp-table tfoot td{font-weight:700;background:#f1f5f9;border-top:2px solid #e2e8f0}
  .rp-table .empty-row td{text-align:center;padding:32px;color:#94a3b8;font-style:italic}
  @media(max-width:650px){.rp-wrap{padding:18px 14px 36px}.rp-header{flex-direction:column;align-items:flex-start}.rp-params{padding:20px 16px}.rp-p-grid{grid-template-columns:1fr}.rp-p-grid .full{grid-column:auto}}
  @media print{body{background:#fff}.rp-header,.rp-params,.rp-actions,.app-nav,.page-toolbar{display:none!important}.rp-wrap{padding:5mm}.rp-paper{border:0;box-shadow:none}.rp-scroll{overflow:visible}.rp-table{min-width:0;font-size:9pt}.rp-table th,.rp-table td{padding:5px}}
  </style>
</head>
<body>
@include('components.main-navigation')
<main class="rp-wrap">
  @php($paidLabels = ['no' => 'Outstanding only', 'yes' => 'Fully paid only', 'all' => 'Paid and outstanding'])
  @php($bags = fn ($value) => rtrim(rtrim(number_format((float) $value, 3), '0'), '.'))
  <header class="rp-header">
    <div><h1>{{ $title }}</h1><p>Brokerage earned on completed D.O.s at each sale contract's brokerage rate, less posted payments to the broker.</p></div>
    <div class="rp-actions">
      <a class="rp-btn" href="{{ route('dashboard') }}">Dashboard</a>
      @if($preview)<button class="rp-btn" type="button" onclick="window.print()">🖨 Print</button>@endif
    </div>
  </header>

  <form class="rp-params" method="get" id="brokerage-filters" style="{{ $preview ? 'max-width:none;margin-bottom:18px;padding:18px 22px' : '' }}">
    <input type="hidden" name="preview" value="1">
    @unless($preview)<h2>Monthly Brokerage</h2><p>Choose a broker to see only that person's brokerage, or leave it on All brokers.</p>@endunless
    <div class="rp-p-grid" style="{{ $preview ? 'grid-template-columns:repeat(auto-fit,minmax(170px,1fr))' : '' }}">
      <div class="rp-p-field"><label for="from">From</label><input id="from" type="date" name="from" value="{{ $from->toDateString() }}" required @unless($preview) autofocus @endunless></div>
      <div class="rp-p-field"><label for="to">To</label><input id="to" type="date" name="to" value="{{ $to->toDateString() }}" required></div>
      <div class="rp-p-field {{ $preview ? '' : 'full' }}">
        <label for="broker-find">Broker</label>
        <input id="broker-find" type="search" placeholder="Type name, code or b.ali" autocomplete="off" aria-controls="broker_id" value="">
        <select id="broker_id" name="broker_id" aria-label="Broker">
          <option value="">All brokers</option>
          @foreach($brokers as $broker)
            <option value="{{ $broker->id }}" data-search="{{ strtolower($broker->name.' '.$broker->account_code) }}" @selected($brokerId===$broker->id)>{{ $broker->name }} · {{ $broker->account_code ?: $broker->id }}</option>
          @endforeach
        </select>
      </div>
      <div class="rp-p-field"><label for="paid">Paid</label><select id="paid" name="paid">@foreach($paidLabels as $value => $label)<option value="{{ $value }}" @selected($paidFilter===$value)>{{ $label }}</option>@endforeach</select></div>
    </div>
    <div class="rp-params-submit" style="{{ $preview ? 'margin-top:14px' : '' }}"><button class="rp-btn primary" type="submit">Show Brokerage</button></div>
  </form>

  @if($preview)
  <div class="rp-stats">
    <div class="rp-stat"><span>Items</span><strong>{{ $brokerageCount }}</strong></div>
    <div class="rp-stat"><span>Brokerage</span><strong>Rs {{ number_format($brokerageTotal,2) }}</strong></div>
    <div class="rp-stat"><span>Paid</span><strong>Rs {{ number_format($paidTotal,2) }}</strong></div>
    <div class="rp-stat"><span>Due</span><strong>Rs {{ number_format($dueTotal,2) }}</strong></div>
  </div>
  <div class="rp-paper">
    <div class="rp-paper-head">
      <h2>BROKERAGE (PARTY WISE / ITEM WISE)</h2>
      <p>{{ $selectedBroker ? $selectedBroker->name.' · '.$selectedBroker->account_code : 'All brokers' }} · From {{ $from->format('d/m/Y') }} to {{ $to->format('d/m/Y') }} · {{ $paidLabels[$paidFilter] }}</p>
    </div>
    <div class="rp-divider"></div>
    <div class="rp-scroll"><table class="rp-table">
      <thead><tr><th>D.O. Date</th><th>Voucher / D.O.</th><th>Buyer</th><th>LGR</th><th>Contract</th><th>Yarn Quality / SKU</th><th class="num">Bags</th><th class="num">@ / Bag</th><th class="num">Brokerage</th><th class="num">Paid</th><th class="num">Due</th></tr></thead>
      <tbody>
        @forelse($brokerageGroups as $rows)
          @php($broker = $rows->first()->broker)
          <tr class="group-row"><td colspan="11">{{ $broker?->account_code ?: $rows->first()->broker_id }} · {{ $broker?->name ?: 'Broker' }} <a href="{{ route('accounts.report',['report'=>'selected-ledger','party_id'=>$rows->first()->broker_id,'from'=>$from->toDateString(),'to'=>$to->toDateString(),'preview'=>1]) }}" style="font-weight:600;font-size:11px;margin-left:8px">Ledger</a></td></tr>
          @foreach($rows as $entry)
          <tr>
            <td>{{ $entry->entry_date->format('d/m/Y') }}</td>
            @php($voucherLabel = $entry->delivery_order_number ?: $entry->voucher_number ?: $entry->reference)
            <td>@if($voucherLabel && $entry->id)<a class="rp-link" href="{{ route('business.page',['page'=>'sale-voucher','record'=>$entry->id]) }}" title="Open this saved sale voucher">{{ $voucherLabel }}</a>@else{{ $voucherLabel ?: '—' }}@endif</td>
            <td>{{ $entry->party?->name ?: '—' }}</td>
            <td>{{ $entry->party?->account_code ?: '—' }}</td>
            <td>@if($entry->contract_id)<a class="rp-link" href="{{ route('business.page',['page'=>'sale-contract','record'=>$entry->contract_id]) }}" title="Open this saved sale contract">{{ $entry->contract_number }}</a>@else{{ $entry->contract_number ?: '—' }}@endif</td>
            <td>{{ $entry->yarn_type ?: $entry->description }} · {{ $entry->quality_code ?: 'No SKU' }}</td>
            <td class="num">{{ $bags($entry->quantity) }}</td>
            <td class="num">{{ number_format((float)$entry->brokerage_rate,2) }}</td>
            <td class="num amount">{{ number_format((float)$entry->brokerage_amount,2) }}</td>
            <td class="num">{{ number_format((float)$entry->brokerage_paid,2) }}</td>
            <td class="num">{{ number_format((float)$entry->brokerage_due,2) }}</td>
          </tr>
          @endforeach
          <tr><td colspan="6" style="font-weight:700">Subtotal · {{ $broker?->name ?: 'Broker' }}</td><td class="num" style="font-weight:700">{{ $bags($rows->sum('quantity')) }}</td><td></td><td class="num" style="font-weight:700">{{ number_format((float)$rows->sum('brokerage_amount'),2) }}</td><td class="num" style="font-weight:700">{{ number_format((float)$rows->sum('brokerage_paid'),2) }}</td><td class="num" style="font-weight:700">{{ number_format((float)$rows->sum('brokerage_due'),2) }}</td></tr>
        @empty
        <tr class="empty-row"><td colspan="11">No brokerage entries match these filters.</td></tr>
        @endforelse
      </tbody>
      @if($brokerageCount)
      <tfoot><tr><td colspan="8">TOTAL</td><td class="num">{{ number_format($brokerageTotal,2) }}</td><td class="num">{{ number_format($paidTotal,2) }}</td><td class="num">{{ number_format($dueTotal,2) }}</td></tr></tfoot>
      @endif
    </table></div>
  </div>
  @endif
  <script>
  (()=>{
    const find=document.getElementById('broker-find'),select=document.getElementById('broker_id');
    const options=[...select.options].slice(1);
    find.addEventListener('input',()=>{
      const query=find.value.trim().toLowerCase();
      let first=null;
      for(const option of options){
        const match=!query||option.dataset.search.includes(query);
        option.hidden=!match;
        if(match&&!first)first=option;
      }
      select.value=query?(first?.value??''):'';
    });
    find.addEventListener('keydown',event=>{if(event.key==='Enter'){event.preventDefault();find.form.requestSubmit()}});
  })();
  </script>
</main></body></html>
