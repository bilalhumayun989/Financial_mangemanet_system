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
  .rp-params{background:#fff;border:1px solid var(--line);border-radius:14px;padding:28px 32px;max-width:820px;box-shadow:0 4px 16px rgba(31,68,121,.07)}
  .rp-params h2{font-size:20px;font-weight:800;margin-bottom:5px}
  .rp-params>p{font-size:13px;color:var(--muted);margin-bottom:22px}
  .rp-p-grid{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:16px 20px}
  .rp-p-field{display:flex;flex-direction:column;gap:5px}
  .rp-p-field label{font-size:11px;font-weight:700;text-transform:uppercase;letter-spacing:.4px;color:var(--muted)}
  .rp-p-field input,.rp-p-field select{height:40px;padding:0 11px;border:1px solid var(--line-strong);border-radius:7px;background:#fff;font-size:13px;transition:all .15s}
  .rp-p-field input:focus,.rp-p-field select:focus{outline:none;border-color:var(--accent);box-shadow:0 0 0 3px var(--glow)}
  .rp-params-submit{margin-top:22px;display:flex;justify-content:flex-end}
  .rp-paper{background:#fff;border:1px solid var(--line);border-radius:14px;padding:26px clamp(14px,2.5vw,32px);box-shadow:0 4px 16px rgba(31,68,121,.07)}
  .rp-paper-head{text-align:center;margin-bottom:5px}
  .rp-paper-head h2{font-size:22px;font-weight:800;letter-spacing:-.4px}
  .rp-paper-head p{font-size:12.5px;color:var(--muted);margin-bottom:16px}
  .rp-flash{margin-bottom:14px;padding:11px 14px;border:1px solid #86efac;border-radius:8px;background:#f0fdf4;color:#166534;font-size:13px}
  .rp-flash.error{border-color:#fca5a5;background:#fef2f2;color:#991b1b}
  .rp-search{display:flex;gap:8px;margin-left:auto}
  .rp-search input{width:280px;max-width:100%;height:38px;padding:0 11px;border:1px solid var(--line-strong);border-radius:7px;background:#fff;font-size:13px}
  .rp-search input:focus{outline:none;border-color:var(--accent);box-shadow:0 0 0 3px var(--glow)}
  .rp-lift{height:30px;padding:0 12px;border:0;border-radius:6px;background:var(--strong);color:var(--on-strong);font-size:12px;font-weight:700;cursor:pointer;white-space:nowrap}
  @media(max-width:650px){.rp-search{margin-left:0;width:100%}.rp-search input{flex:1;width:auto;min-width:0}}
  .rp-divider{height:3px;background:linear-gradient(var(--line-strong),var(--line-strong));border-radius:2px;margin-bottom:16px}
  .rp-scroll{overflow:auto}
  .rp-table{width:100%;min-width:760px;border-collapse:collapse;font-size:12.5px}
  .rp-table th{text-align:left;padding:10px 12px;background:var(--surface);color:var(--faint);font-size:10.5px;font-weight:700;text-transform:uppercase;letter-spacing:.5px;border-bottom:2px solid var(--line)}
  .rp-table td{padding:10px 12px;border-bottom:1px solid var(--line-soft);color:var(--text)}
  .rp-table .num{text-align:right;font-variant-numeric:tabular-nums}
  .rp-table .in{color:#166534;font-weight:700}
  .rp-table .out{color:#dc2626;font-weight:700}
  .rp-table tfoot td,.rp-table tfoot th{font-weight:700;background:var(--mist);border-top:2px solid var(--line)}
  .rp-table .empty-row td{text-align:center;padding:32px;color:var(--faint);font-style:italic}
  @media(max-width:650px){.rp-wrap{padding:18px 14px 36px}.rp-header{flex-direction:column;align-items:flex-start}.rp-params{padding:20px 16px}.rp-p-grid{grid-template-columns:1fr}}
  @media print{body{background:#fff}.rp-header,.rp-params,.rp-actions,.app-nav,.page-toolbar{display:none!important}.rp-wrap{padding:5mm}.rp-paper{border:0;box-shadow:none}.rp-scroll{overflow:visible}.rp-table{min-width:0;font-size:9pt}.rp-table th,.rp-table td{padding:5px}}
  </style>
</head>
<body>
@include('components.main-navigation')
<main class="rp-wrap">
  <header class="rp-header">
    <div><h1>{{ $title }}</h1><p>Stock movements and delivery orders calculated from saved entries.</p></div>
  </header>
  @if(session('success'))<div class="rp-flash" role="status">{{ session('success') }}</div>@endif
  @if($errors->any())<div class="rp-flash error" role="alert">{{ $errors->first() }}</div>@endif

  @if($reportKey==='stock-report')
    @php($bags = fn ($value) => rtrim(rtrim(number_format((float) $value, 3), '0'), '.'))
    @php($period = ($stockFrom ? 'From '.$stockFrom->format('d/m/Y').' to ' : 'Up to ').$upTo->format('d/m/Y'))
    @if(!$stockPreview)
    <form class="rp-params" method="get">
      <input type="hidden" name="preview" value="1">
      <h2>Stock Report Parameters</h2><p>Choose the stock report options</p>
      <div class="rp-p-grid">
        <div class="rp-p-field"><label for="stock-from">From Date</label><input id="stock-from" type="date" name="from" value="{{ ($stockFrom ?? now()->startOfYear())->toDateString() }}" autofocus></div>
        <div class="rp-p-field"><label for="stock-to">To Date</label><input id="stock-to" type="date" name="to" value="{{ $upTo->toDateString() }}" required></div>
        <div class="rp-p-field"><label for="stock-quality">Yarn SKU / Quality</label><input id="stock-quality" name="quality" list="stock-qualities" value="{{ $qualitySearch }}" maxlength="100" placeholder="SKU or yarn name"></div>
        <div class="rp-p-field"><label>Lifted</label><select name="lifted"><option value="all" @selected($liftedFilter==='all')>All</option><option value="yes" @selected($liftedFilter==='yes')>Lifted</option><option value="no" @selected($liftedFilter==='no')>Not lifted</option></select></div>
        <div class="rp-p-field"><label>Show Rate</label><select name="show_rate"><option value="no" @selected(!$showRate)>No</option><option value="yes" @selected($showRate)>Yes</option></select></div>
      </div>
      <div class="rp-params-submit"><button class="rp-btn primary" type="submit">Preview Stock Report</button></div>
    </form>
    @else
    <div class="rp-actions" style="margin-bottom:14px" role="group" aria-label="Lifted">
      @foreach(['all' => 'All', 'yes' => 'Lifted', 'no' => 'Not Lifted'] as $liftedKey => $liftedLabel)
      <a class="rp-btn {{ $liftedFilter===$liftedKey ? 'primary' : '' }}" @if($liftedFilter===$liftedKey) aria-current="true" @endif href="{{ route('accounts.report',['report'=>'stock-report',...request()->query(),'lifted'=>$liftedKey,'preview'=>1]) }}">{{ $liftedLabel }}</a>
      @endforeach
      <x-stock-quality-search :search="$qualitySearch" />
    </div>
    @if($liftedFilter === 'no')
    <x-not-lifted-dos title="STOCK NOT LIFTED" :subtitle="($qualitySearch === '' ? 'All qualities' : ($quality ?: $qualitySearch)).' · Up to '.$upTo->format('d/m/Y')" :entries="$pendingDos" :sale-contract-ids="$saleContractIds" :search="$qualitySearch" />
    @elseif($quality !== '')
    @php($showsBalance = $liftedFilter === 'all')
    <div class="rp-paper">
      <div class="rp-paper-head">
        <h2>STOCK HISTORY</h2>
        <p>{{ $quality }} · {{ $period }}@if(!$showsBalance){{ ' · Lifted' }}@endif</p>
      </div>
      <div class="rp-divider"></div>
      <div class="rp-scroll"><table class="rp-table">
        <thead><tr><th>Date</th><th>Voucher / D.O.</th><th>Party</th><th>Type</th><th class="num">Rate</th><th class="num">Bags In</th><th class="num">Bags Out</th><th class="num">Not Lifted</th>@if($showsBalance)<th class="num">Balance</th>@endif</tr></thead>
        <tbody>
          @php($stockBalance = $qualityOpening)
          @if($stockFrom && $showsBalance)<tr><td>{{ $stockFrom->format('d/m/Y') }}</td><td colspan="7"><strong>Opening stock</strong></td><td class="num"><strong>{{ $bags($qualityOpening) }}</strong></td></tr>@endif
          @forelse($qualityRows as $entry)
          @php($isIn = $entry->stock_direction === 'IN')
          @php($isPending = $entry->stock_direction === 'PENDING')
          @php($stockBalance += $isPending ? 0 : ($isIn ? 1 : -1) * (float) $entry->quantity)
          <tr>
            <td>{{ $entry->entry_date->format('d/m/Y') }}</td>
            <td><x-record-link :page="$entry->page" :id="$entry->id">{{ $entry->voucher_number ?: $entry->delivery_order_number ?: $entry->reference ?: 'Open entry' }}</x-record-link></td>
            <td><x-ledger-link :party="$entry->party_id">{{ $entry->party?->name ?: '—' }}</x-ledger-link></td>
            <td>{{ $isIn ? 'Purchase' : 'Sale' }}</td>
            <td class="num">{{ number_format((float)$entry->unit_price,2) }}</td>
            <td class="num">{{ $isIn ? rtrim(rtrim(number_format((float)$entry->quantity,3),'0'),'.') : '—' }}</td>
            <td class="num">{{ $isIn || $isPending ? '—' : $bags($entry->quantity) }}</td>
            <td class="num">{{ $isPending ? $bags($entry->quantity) : '—' }}</td>
            @if($showsBalance)<td class="num">{{ $bags($stockBalance) }}</td>@endif
          </tr>
          @empty
          <tr class="empty-row"><td colspan="9">No bags of this quality match these filters.</td></tr>
          @endforelse
        </tbody>
        @if($qualityRows->isNotEmpty())
        <tfoot><tr><th colspan="5">Total</th><th class="num">{{ $bags($qualityRows->where('stock_direction','IN')->sum('quantity')) }}</th><th class="num">{{ $bags($qualityRows->where('stock_direction','OUT')->sum('quantity')) }}</th><th class="num">{{ $bags($qualityRows->where('stock_direction','PENDING')->sum('quantity')) }}</th>@if($showsBalance)<th class="num">{{ $bags($stockBalance) }}</th>@endif</tr></tfoot>
        @endif
      </table></div>
    </div>
    @else
    <div class="rp-paper">
      <div class="rp-paper-head">
        <h2>STOCK REPORT</h2>
        <p>{{ $period }}@if($liftedFilter!=='all'){{ ' · Lifted' }}@endif</p>
      </div>
      <div class="rp-divider"></div>
      <div class="rp-scroll"><table class="rp-table">
        <thead><tr><th>Yarn SKU</th><th>Yarn Quality</th><th class="num">Opening</th><th class="num">Bags In</th><th class="num">Bags Out</th><th class="num">In Stock</th><th class="num">Not Lifted</th><th class="num">Godown Stock</th>@if($showRate)<th class="num">Avg Rate</th><th class="num">Est. Avg. Value</th>@endif</tr></thead>
        <tbody>
          @forelse($stockSummary as $row)
          <tr><td><x-quality-link :quality="$row['type']" :from="$stockFrom" :to="$upTo">{{ $row['code'] }}</x-quality-link></td><td><x-quality-link :quality="$row['type']" :from="$stockFrom" :to="$upTo">{{ $row['type'] }}</x-quality-link></td><td class="num">{{ $bags($row['opening']) }}</td><td class="num in">{{ $bags($row['bags_in']) }}</td><td class="num out">{{ $bags($row['bags_out']) }}</td><td class="num">{{ number_format($row['in_stock'],3) }}</td><td class="num">@if($row['not_lifted'] > 0)<a class="r-link" href="{{ route('accounts.report',[...request()->query(),'report'=>'stock-report','quality'=>$row['type'],'lifted'=>'no','preview'=>1]) }}" title="Open the D.O.s not lifted yet">{{ number_format($row['not_lifted'],3) }}</a>@else 0.000 @endif</td><td class="num">{{ number_format($row['godown'],3) }}</td>@if($showRate)<td class="num">{{ number_format($row['avg_rate'],2) }}</td><td class="num">{{ number_format($row['estimated_value'],2) }}</td>@endif</tr>
          @empty
          <tr class="empty-row"><td colspan="{{ $showRate?10:8 }}">{{ $qualitySearch === '' ? 'No stock matches these filters.' : 'No yarn quality matches “'.$qualitySearch.'”. Nothing is shown.' }}</td></tr>
          @endforelse
        </tbody>
        @if($stockSummary->isNotEmpty())
        <tfoot><tr><th colspan="2">Total</th><th class="num">{{ $bags($stockSummary->sum('opening')) }}</th><th class="num">{{ $bags($stockSummary->sum('bags_in')) }}</th><th class="num">{{ $bags($stockSummary->sum('bags_out')) }}</th><th class="num">{{ number_format($stockSummary->sum('in_stock'),3) }}</th><th class="num">{{ number_format($stockSummary->sum('not_lifted'),3) }}</th><th class="num">{{ number_format($stockSummary->sum('godown'),3) }}</th>@if($showRate)<th></th><th class="num">{{ number_format($stockSummary->sum('estimated_value'),2) }}</th>@endif</tr></tfoot>
        @endif
      </table></div>
    </div>
    @endif
    @endif
  @else
  <div class="rp-actions" style="margin-bottom:14px"><x-stock-quality-search :search="$qualitySearch" /></div>
  <x-not-lifted-dos :title="strtoupper($title)" :subtitle="($qualitySearch === '' ? 'All qualities' : ($quality ?: $qualitySearch)).' · Up to '.$upTo->format('d/m/Y')" :entries="$pendingDos" :sale-contract-ids="$saleContractIds" :search="$qualitySearch" />
  @endif
  <datalist id="stock-qualities">@foreach($stockQualities as $option)<option value="{{ $option['type'] }}" label="{{ $option['code'] }} · {{ $option['type'] }}"></option>@endforeach</datalist>
</main></body></html>
