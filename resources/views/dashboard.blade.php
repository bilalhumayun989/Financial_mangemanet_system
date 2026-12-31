<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width,initial-scale=1">
  <title>Dashboard · Financial Management System</title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Inter:ital,wght@0,400;0,500;0,600;0,700;0,800;0,900;1,400&display=swap" rel="stylesheet">
<style>
/* ================================================================
   DASHBOARD — Financial Management System
   Colors: #000/#0a0f1a text · #fff bg · #8DFFF9 accent cyan
================================================================ */
*{box-sizing:border-box;margin:0;padding:0}
body{font-family:'Inter',system-ui,sans-serif;background:#f0f2f5;color:#0a0f1a;-webkit-font-smoothing:antialiased}
a{text-decoration:none;color:inherit}
button{font:inherit}

/* ── LAYOUT SHELL ── */
.dash{max-width:1540px;margin:0 auto;padding:22px clamp(12px,2.2vw,40px) 48px}

/* ── TOP HEADER BAR ── */
.dash-topbar{
  display:flex;align-items:center;justify-content:space-between;
  gap:16px;margin-bottom:24px;flex-wrap:wrap;
}
.dash-title-group{display:flex;align-items:center;gap:14px}
.dash-logo{
  width:46px;height:46px;border-radius:13px;
  background:#0a0f1a;color:#8DFFF9;
  display:grid;place-items:center;
  font-size:13px;font-weight:900;letter-spacing:-1px;flex-shrink:0;
  box-shadow:0 4px 12px rgba(10,15,26,.25);
}
.dash-title h1{font-size:19px;font-weight:800;letter-spacing:-.4px;line-height:1.2}
.dash-title p{font-size:11.5px;color:#64748b;margin-top:2px}
.dash-controls{display:flex;align-items:center;gap:8px;flex-wrap:wrap}
.dash-date-chip{
  display:flex;align-items:center;gap:6px;
  padding:7px 12px;background:#fff;border:1px solid #e2e8f0;
  border-radius:8px;font-size:12px;color:#64748b;
}
.range-btn{
  height:34px;padding:0 14px;border-radius:8px;
  border:1px solid #e2e8f0;background:#fff;
  color:#374151;font-size:12px;font-weight:600;
  display:inline-flex;align-items:center;transition:all .15s;
}
.range-btn:hover{border-color:#8DFFF9;color:#0a0f1a}
.range-btn.active{background:#0a0f1a;color:#8DFFF9;border-color:#0a0f1a}

/* ── METRIC CARDS ROW ── */
.metrics-row{
  display:grid;
  grid-template-columns:repeat(4,minmax(0,1fr));
  gap:14px;margin-bottom:22px;
}
/* second row of 4 metrics */
.metrics-row-2{
  display:grid;grid-template-columns:repeat(4,minmax(0,1fr));
  gap:14px;margin-bottom:22px;
}

/* ── NEW KPI CARD STYLE (image-matched) ── */
.metric-card{
  background:#fff;border-radius:18px;padding:20px 20px 16px;
  border:1px solid rgba(0,0,0,.06);
  box-shadow:0 2px 8px rgba(0,0,0,.06);
  text-decoration:none;display:flex;flex-direction:column;
  position:relative;overflow:hidden;
  transition:transform .2s,box-shadow .2s;
  min-height:148px;
}
.metric-card:hover{transform:translateY(-4px);box-shadow:0 12px 32px rgba(0,0,0,.12)}

/* gradient accent backgrounds per color */
.metric-card.mc-blue{background:linear-gradient(135deg,#eef4ff 0%,#f8f9ff 60%,#ffffff 100%)}
.metric-card.mc-teal{background:linear-gradient(135deg,#e6fdf9 0%,#f0fffe 60%,#ffffff 100%)}
.metric-card.mc-purple{background:linear-gradient(135deg,#f3eeff 0%,#f9f5ff 60%,#ffffff 100%)}
.metric-card.mc-green{background:linear-gradient(135deg,#e8fdf0 0%,#f4fff8 60%,#ffffff 100%)}
.metric-card.mc-dark{background:linear-gradient(135deg,#eef2f8 0%,#f5f7fc 60%,#ffffff 100%)}
.metric-card.mc-red{background:linear-gradient(135deg,#fff0f0 0%,#fff5f5 60%,#ffffff 100%)}
.metric-card.mc-cyan{background:linear-gradient(135deg,#e6fffe 0%,#f0ffff 60%,#ffffff 100%)}
.metric-card.mc-orange{background:linear-gradient(135deg,#fff4e6 0%,#fff9f2 60%,#ffffff 100%)}

/* icon circle */
.metric-icon{
  width:42px;height:42px;border-radius:12px;
  display:grid;place-items:center;margin-bottom:14px;flex-shrink:0;
}
.metric-icon svg{width:20px;height:20px;fill:none;stroke-width:1.7;stroke-linecap:round;stroke-linejoin:round}

.mc-blue   .metric-icon{background:rgba(99,130,255,.14)} .mc-blue   .metric-icon svg{stroke:#4f6ef7}
.mc-teal   .metric-icon{background:rgba(0,201,192,.14)}  .mc-teal   .metric-icon svg{stroke:#00C9C0}
.mc-purple .metric-icon{background:rgba(140,100,255,.14)}.mc-purple .metric-icon svg{stroke:#8c64ff}
.mc-green  .metric-icon{background:rgba(34,197,94,.14)}  .mc-green  .metric-icon svg{stroke:#16a34a}
.mc-dark   .metric-icon{background:rgba(10,15,26,.10)}   .mc-dark   .metric-icon svg{stroke:#0a0f1a}
.mc-red    .metric-icon{background:rgba(239,68,68,.12)}  .mc-red    .metric-icon svg{stroke:#ef4444}
.mc-cyan   .metric-icon{background:rgba(6,182,212,.14)}  .mc-cyan   .metric-icon svg{stroke:#06b6d4}
.mc-orange .metric-icon{background:rgba(249,115,22,.12)} .mc-orange .metric-icon svg{stroke:#ea580c}

/* text */
.metric-label{font-size:15px;font-weight:700;color:#0a0f1a;margin-bottom:4px;line-height:1.3}
.metric-value{font-size:13px;font-weight:500;color:#64748b;line-height:1.4;flex:1}
.metric-nodata{font-size:13px;color:#94a3b8;font-weight:500}
.metric-unit{font-size:11px;font-weight:600;color:#94a3b8;margin-left:3px}
.metric-amt{font-size:13px;color:#0a0f1a;font-weight:700}
.metric-amt.red-val{color:#dc2626}

/* bottom row: sub-label + arrow */
.metric-footer{
  margin-top:12px;display:flex;align-items:center;
  justify-content:space-between;
}
.metric-footer .sub-label{font-size:11px;color:#94a3b8;font-weight:500}
.metric-arrow{
  width:30px;height:30px;border-radius:50%;
  background:rgba(255,255,255,.8);border:1px solid rgba(0,0,0,.08);
  display:grid;place-items:center;
  box-shadow:0 1px 4px rgba(0,0,0,.06);
  transition:background .15s,box-shadow .15s;
}
.metric-card:hover .metric-arrow{background:#fff;box-shadow:0 3px 10px rgba(0,0,0,.12)}
.metric-arrow svg{width:13px;height:13px;stroke:#374151;fill:none;stroke-width:2.2;stroke-linecap:round;stroke-linejoin:round}

/* ── MAIN BODY: LEFT (charts) + RIGHT (actions + table) ── */
.dash-body{
  display:grid;
  grid-template-columns:1fr 340px;
  gap:18px;align-items:start;margin-bottom:22px;
}

/* ── CHART SECTION (left column) ── */
.charts-col{display:flex;flex-direction:column;gap:14px}
.chart-card{
  background:#fff;border-radius:16px;border:1px solid #e8ecf0;
  box-shadow:0 1px 4px rgba(0,0,0,.05);overflow:hidden;
}
.chart-card-head{
  padding:16px 20px 0;display:flex;justify-content:space-between;align-items:flex-start;
}
.chart-card-head h3{font-size:13.5px;font-weight:700;color:#0a0f1a}
.chart-card-head p{font-size:11.5px;color:#94a3b8;margin-top:2px}
.chart-legend{display:flex;gap:14px}
.chart-legend-item{display:flex;align-items:center;gap:5px;font-size:11px;color:#64748b}
.chart-legend-dot{width:8px;height:8px;border-radius:2px}
.chart-body{padding:12px 18px 16px}
.chart-empty{height:180px;display:grid;place-items:center;color:#94a3b8;font-size:13px;font-style:italic}
.svg-chart{width:100%;display:block}
/* ensure chart divs have width before JS measures */
#chart-sales,#chart-profit,#chart-buyers{width:100%;min-height:180px}
#chart-stock{width:100%}

/* donut chart */
.donut-layout{display:flex;align-items:center;gap:22px;padding:16px 20px 18px}
.donut-ring{width:120px;height:120px;border-radius:50%;position:relative;flex-shrink:0}
.donut-ring::after{content:'';position:absolute;inset:28px;border-radius:50%;background:#fff}
.donut-center{position:absolute;inset:0;display:grid;place-items:center;z-index:1}
.donut-center span{font-size:11px;font-weight:700;color:#0a0f1a;text-align:center;line-height:1.3}
.donut-legend{flex:1;display:flex;flex-direction:column;gap:7px}
.donut-legend-row{display:flex;align-items:center;justify-content:space-between;font-size:12px}
.donut-legend-left{display:flex;align-items:center;gap:7px;color:#374151}
.donut-legend-dot{width:8px;height:8px;border-radius:2px;flex-shrink:0}
.donut-legend-val{font-weight:700;color:#0a0f1a;font-size:12px}

/* 2-column charts grid */
.charts-grid-2{display:grid;grid-template-columns:1fr 1fr;gap:14px}

/* ── RIGHT COLUMN ── */
.right-col{display:flex;flex-direction:column;gap:14px}

/* Quick Actions */
.qa-card{
  background:#EEF2F8;
  border-radius:16px;padding:18px 18px 16px;
  border:1px solid rgba(99,130,255,.18);
  box-shadow:0 4px 20px rgba(99,130,255,.12),0 1px 4px rgba(10,15,26,.06);
}
.qa-head{display:flex;justify-content:space-between;align-items:center;margin-bottom:14px}
.qa-title{font-size:13px;font-weight:700;color:#0a0f1a}
.qa-sub{font-size:11px;color:#6482c0;opacity:.8}
.qa-grid{display:grid;grid-template-columns:1fr 1fr;gap:7px}
.qa-btn{
  display:flex;align-items:center;justify-content:space-between;gap:6px;
  padding:9px 11px;border-radius:9px;
  border:1px solid rgba(255,255,255,.9);
  background:rgba(255,255,255,.7);
  color:#0a0f1a;
  font-size:11.5px;font-weight:600;transition:all .15s;
  box-shadow:0 1px 3px rgba(10,15,26,.07);
}
.qa-btn:hover{
  background:#fff;
  border-color:rgba(141,255,249,.5);
  box-shadow:0 4px 12px rgba(141,255,249,.25),0 1px 3px rgba(10,15,26,.08);
  color:#0a0f1a;
}
.qa-btn kbd{
  font:9.5px inherit;padding:2px 6px;border-radius:4px;
  background:rgba(10,15,26,.07);color:#64748b;
  border:1px solid rgba(10,15,26,.1);white-space:nowrap;
}

/* Recent table card */
.recent-card{background:#fff;border-radius:16px;border:1px solid #e8ecf0;box-shadow:0 1px 4px rgba(0,0,0,.05);overflow:hidden;flex:1}
.recent-head{padding:14px 18px 12px;border-bottom:1px solid #f1f5f9;display:flex;justify-content:space-between;align-items:center}
.recent-head h3{font-size:13px;font-weight:700;color:#0a0f1a}
.recent-badge{font-size:10.5px;font-weight:700;padding:3px 9px;border-radius:20px;background:#f0fdfc;color:#00C9C0;border:1px solid rgba(141,255,249,.4)}
.recent-scroll{overflow:auto;max-height:280px}
.rt{width:100%;border-collapse:collapse;font-size:12px}
.rt th{text-align:left;padding:7px 14px;background:#f8fafc;color:#94a3b8;font-size:9.5px;font-weight:700;text-transform:uppercase;letter-spacing:.5px;border-bottom:1px solid #f1f5f9;white-space:nowrap}
.rt td{padding:9px 14px;border-bottom:1px solid #f8fafc;color:#374151;white-space:nowrap}
.rt tbody tr:last-child td{border-bottom:0}
.rt tbody tr:hover{background:#fafcff}
.rt .empty td{text-align:center;padding:24px;color:#94a3b8;font-style:italic}
.type-pill{display:inline-block;padding:2px 8px;border-radius:20px;font-size:10px;font-weight:700}
.type-sale{background:#f0fdf4;color:#166534}
.type-purchase{background:#fef9f0;color:#92400e}

/* Pending DOs card */
.dos-card{background:#fff;border-radius:16px;border:1px solid #e8ecf0;box-shadow:0 1px 4px rgba(0,0,0,.05);overflow:hidden}
.dos-head{padding:14px 18px 12px;border-bottom:1px solid #f1f5f9;display:flex;justify-content:space-between;align-items:center}
.dos-head h3{font-size:13px;font-weight:700;color:#0a0f1a}
.dos-count{font-size:10.5px;font-weight:700;padding:3px 9px;border-radius:20px;background:#fef2f2;color:#dc2626;border:1px solid #fecaca}
.dos-scroll{overflow:auto;max-height:200px}
.dash-day-book{padding:14px 18px 18px}
.dash-day-book .db-scroll{max-height:420px}
.dash-day-book .db-table thead th{position:sticky;top:0;z-index:1}
.dash-day-book-empty{padding:18px;color:#64748b;font-size:12.5px}

/* ── BOTTOM ROW: payments + notes ── */
.dash-bottom{display:grid;grid-template-columns:1.6fr 1fr 1fr;gap:14px;margin-bottom:22px}

/* Payments due */
.pay-card{background:#fff;border-radius:16px;border:1px solid #e8ecf0;box-shadow:0 1px 4px rgba(0,0,0,.05);overflow:hidden}
.pay-head{padding:14px 18px 12px;border-bottom:1px solid #f1f5f9;display:flex;justify-content:space-between;align-items:center}
.pay-head h3{font-size:13px;font-weight:700;color:#0a0f1a}

/* At a glance card */
.glance-card{
  background:#EEF2F8;
  border-radius:16px;padding:20px 20px 18px;
  border:1px solid rgba(99,130,255,.18);
  box-shadow:0 4px 20px rgba(99,130,255,.12),0 1px 4px rgba(10,15,26,.06);
}
.glance-card h3{font-size:13px;font-weight:700;color:#0a0f1a;margin-bottom:10px}
.glance-card p{font-size:11.5px;color:#64748b;line-height:1.65;margin-bottom:8px}
.glance-card p:last-child{margin-bottom:0}

/* Notes card */
.notes-card{background:#fff;border-radius:16px;border:1px solid #e8ecf0;box-shadow:0 1px 4px rgba(0,0,0,.05);padding:18px 18px 14px}
.notes-card h3{font-size:13px;font-weight:700;color:#0a0f1a;margin-bottom:12px}
.notes-textarea{
  width:100%;border:1px solid #e2e8f0;border-radius:9px;
  padding:11px;min-height:112px;resize:vertical;
  font:13px/1.5 inherit;color:#0a0f1a;
  transition:border-color .15s,box-shadow .15s;
}
.notes-textarea:focus{outline:none;border-color:#00C9C0;box-shadow:0 0 0 3px rgba(141,255,249,.18)}
.notes-status{font-size:10.5px;color:#94a3b8;margin-top:6px}

/* ── FOOTER ── */
.dash-footer{text-align:right;font-size:11px;color:#94a3b8;margin-top:4px}

/* ── RESPONSIVE ── */
@media(max-width:1280px){
  .metrics-row,.metrics-row-2{grid-template-columns:repeat(4,minmax(0,1fr))}
  .dash-body{grid-template-columns:1fr 320px}
}
@media(max-width:1050px){
  .dash-body{grid-template-columns:1fr}
  .right-col{flex-direction:row;flex-wrap:wrap}
  .qa-card{flex:1;min-width:280px}
  .recent-card{flex:1;min-width:300px}
  .charts-grid-2{grid-template-columns:1fr}
  .dash-bottom{grid-template-columns:1fr 1fr}
  .dash-bottom .pay-card{grid-column:span 2}
}
@media(max-width:800px){
  .metrics-row,.metrics-row-2{grid-template-columns:repeat(2,minmax(0,1fr))}
  .right-col{flex-direction:column}
  .dash-bottom{grid-template-columns:1fr}
  .dash-bottom .pay-card{grid-column:auto}
}
@media(max-width:460px){
  .metrics-row,.metrics-row-2{grid-template-columns:1fr 1fr}
  .metric-value{font-size:18px}
  .qa-grid{grid-template-columns:1fr}
}
.sr-only{position:absolute;width:1px;height:1px;padding:0;margin:-1px;overflow:hidden;clip:rect(0,0,0,0);white-space:nowrap;border:0}
.dash-flash{margin:0 0 14px;padding:11px 15px;border:1px solid #86efac;border-radius:9px;background:#f0fdf4;color:#166534;font-size:13px}
.dash-flash.warn{border-color:#fcd34d;background:#fffbeb;color:#92400e}
.dash-flash.error{border-color:#fca5a5;background:#fef2f2;color:#991b1b}
.do-confirm-form{display:inline-flex;gap:5px;align-items:center;margin:0}
.do-confirm-form input{width:96px;height:26px;padding:0 7px;border:1px solid #d1d9e0;border-radius:5px;font-size:11px}
.do-confirm-btn{height:26px;padding:0 10px;border:1px solid #0a0f1a;border-radius:5px;background:#0a0f1a;color:#8DFFF9;font-size:11px;font-weight:700;cursor:pointer;white-space:nowrap}
.do-confirm-btn:hover{background:#1e293b}
.do-row-btn{display:inline-flex;align-items:center;height:26px;padding:0 9px;border:1px solid #d1d9e0;border-radius:5px;background:#fff;color:#0a0f1a;font-size:11px;font-weight:700;cursor:pointer;white-space:nowrap;text-decoration:none;vertical-align:middle}
.do-row-btn:hover{background:#f1f5f9}
.do-row-btn.danger{border-color:#fecaca;color:#dc2626}
.do-row-btn.danger:hover{background:#fef2f2}
</style>
</head>
<body>
@include('components.main-navigation')

<main class="dash">
  @if(session('success'))<div class="dash-flash" role="status">{{ session('success') }}</div>@endif
  @if(session('confirmation_warning'))<div class="dash-flash warn" role="alert">{{ session('confirmation_warning') }}</div>@endif
  @if($errors->any())<div class="dash-flash error" role="alert">@foreach($errors->all() as $error)<div>{{ $error }}</div>@endforeach</div>@endif

  {{-- â•â•â• TOP BAR â•â•â• --}}
  <div class="dash-topbar">
    <div class="dash-title-group">
      <div class="dash-title">
        <h1>Financial Management</h1>
      </div>
    </div>
    <div class="dash-controls">
      <div class="dash-date-chip">
        <svg width="13" height="13" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"><rect x="2" y="4" width="16" height="14" rx="2"/><path d="M6 2v4M14 2v4M2 9h16"/></svg>
        {{ now()->format('D, d M Y') }}
      </div>
      <a class="range-btn {{ $range==='today'?'active':'' }}" href="{{ route('dashboard',['range'=>'today']) }}">Today</a>
      <a class="range-btn {{ $range==='month'?'active':'' }}" href="{{ route('dashboard',['range'=>'month']) }}">Month</a>
      <a class="range-btn {{ $range==='year'?'active':'' }}" href="{{ route('dashboard',['range'=>'year']) }}">Year</a>
    </div>
  </div>

  {{-- Posted D.O.s awaiting confirmation --}}
  @if($draftDos->isNotEmpty())
  <div class="dos-card" id="do-confirmations" style="margin-bottom:22px">
    <div class="dos-head">
      <h3>Posted D.O.s · Awaiting Confirmation</h3>
      <span class="dos-count">{{ $draftDos->count() }} to confirm</span>
    </div>
    <div class="dos-scroll">
      <table class="rt">
        <thead><tr><th>Date</th><th>D.O.</th><th>Due Date</th><th>Buyer</th><th>Amount</th><th>{{ auth()->user()->hasAccess('dashboard', 'edit') ? 'Confirm' : '' }}</th></tr></thead>
        <tbody>
          @foreach($draftDos as $entry)
          <tr>
            <td>{{ $entry->entry_date->format('d M') }}</td>
            <td><a href="{{ route('business.page',['page'=>'sale-voucher','record'=>$entry->id]) }}" title="View this D.O.">{{ $entry->delivery_order_number ?: $entry->reference ?: '—' }}</a></td>
            <td>{{ $entry->due_date?->format('d M Y') ?: '—' }}</td>
            <td style="max-width:260px;overflow:hidden;text-overflow:ellipsis"><x-ledger-link :party="$entry->party_id">{{ $entry->party?->name ?? '—' }}</x-ledger-link></td>
            <td>{{ number_format((float)$entry->amount,2) }}</td>
            <td>
              @if(! auth()->user()->hasAccess('dashboard', 'edit'))
              @elseif(session('confirmation_warning_entry') == $entry->id)
                @if($overridePinConfigured)
                <form method="post" action="{{ route('reports.day-book.confirm',$entry) }}" class="do-confirm-form">
                  @csrf
                  <label class="sr-only" for="override-pin-{{ $entry->id }}">Authorized override PIN</label>
                  <input id="override-pin-{{ $entry->id }}" name="override_pin" type="password" maxlength="255" autocomplete="off" placeholder="Override PIN" required>
                  <button class="do-confirm-btn" type="submit">Override &amp; confirm</button>
                </form>
                @else
                  <span style="font-size:11px;color:#b45309">Over the credit limit: receive a payment or raise the limit in Add Party.</span>
                @endif
              @else
                <form method="post" action="{{ route('reports.day-book.confirm',$entry) }}" class="do-confirm-form">
                  @csrf
                  <button class="do-confirm-btn" type="submit">Confirm</button>
                </form>
              @endif
              @if(auth()->user()->hasAccess('sale-voucher', 'edit'))<a class="do-row-btn" href="{{ route('business.page',['page'=>'sale-voucher','record'=>$entry->id,'edit'=>1]) }}">Edit</a>@endif
              @if(auth()->user()->hasAccess('sale-voucher', 'delete'))
              <form method="post" action="{{ route('business.destroy',['page'=>'sale-voucher','entry'=>$entry]) }}" class="do-confirm-form" onsubmit="return confirm(@js('Delete '.($entry->delivery_order_number ?: $entry->voucher_number ?: $entry->reference ?: 'this D.O.').'?'))">
                @csrf @method('DELETE')
                <input type="hidden" name="return" value="back">
                <button class="do-row-btn danger" type="submit">Delete</button>
              </form>
              @endif
            </td>
          </tr>
          @endforeach
        </tbody>
      </table>
    </div>
  </div>
  @endif

  {{-- Day Book entries waiting to be posted --}}
  @if(auth()->user()->hasAccess('day-book'))
  <div class="dos-card" id="dashboard-day-book" style="margin-bottom:22px">
    <div class="dos-head">
      <h3>Day Book · Waiting to Post</h3>
      <span class="dos-count">{{ $dayBookEntries->count() }} to post</span>
    </div>
    @if($dayBookEntries->isEmpty())
    <p class="dash-day-book-empty">Nothing is waiting in the Day Book.</p>
    @else
    <div class="dash-day-book">
      <x-day-book-entries :entries="$dayBookEntries" posted="no" transaction="*" :transaction-options="$dayBookPages" :from="$dayBookEntries->first()->entry_date" :to="$dayBookEntries->last()->entry_date" />
    </div>
    @endif
  </div>
  @endif

  {{-- â•â•â• MAIN BODY â•â•â• --}}
  {{-- Bags sold above the purchased bags --}}
  @if($oversoldStock->isNotEmpty())
  <div class="dos-card" id="oversold-stock" style="margin-bottom:22px">
    <div class="dos-head">
      <h3>Oversold Stock</h3>
      <span class="dos-count">{{ number_format($oversoldStock->sum('oversold')) }} bags oversold</span>
    </div>
    <div class="dos-scroll">
      <table class="rt">
        <thead><tr><th>Yarn Quality</th><th>Purchased</th><th>Total Sold</th><th>Sold from Stock</th><th>Oversold</th></tr></thead>
        <tbody>
          @foreach($oversoldStock as $row)
          <tr>
            <td><x-quality-link :quality="$row['type']">{{ ($row['code'] ? $row['code'].' · ' : '').$row['type'] }}</x-quality-link></td>
            <td>{{ number_format($row['purchased']) }}</td>
            <td>{{ number_format($row['sold']) }}</td>
            <td>{{ number_format($row['from_stock']) }}</td>
            <td style="font-weight:700;color:#dc2626">{{ number_format($row['oversold']) }}</td>
          </tr>
          @endforeach
        </tbody>
      </table>
    </div>
  </div>
  @endif

  <div class="dash-body">

    {{-- LEFT: Charts --}}
    <div class="charts-col">

      {{-- Sale vs Purchase Bar Chart --}}
      <div class="chart-card">
        <div class="chart-card-head">
          <div>
            <h3>Sale vs Purchase</h3>
            <p>Monthly comparison · {{ now()->year }}</p>
          </div>
          <div class="chart-legend">
            <div class="chart-legend-item">
              <span class="chart-legend-dot" style="background:#0a0f1a"></span>Sales
            </div>
            <div class="chart-legend-item">
              <span class="chart-legend-dot" style="background:#8DFFF9"></span>Purchase
            </div>
          </div>
        </div>
        <div class="chart-body">
          <div id="chart-sales"></div>
        </div>
      </div>

      {{-- 2-col: Profit + Stock Donut --}}
      <div class="charts-grid-2">
        <div class="chart-card">
          <div class="chart-card-head">
            <div><h3>Monthly Profit</h3><p>Sale less purchase</p></div>
          </div>
          <div class="chart-body">
            <div id="chart-profit"></div>
          </div>
        </div>

        <div class="chart-card">
          <div class="chart-card-head">
            <div><h3>Stock by Type</h3><p>Bags in hand</p></div>
          </div>
          <div id="chart-stock"></div>
        </div>
      </div>

      {{-- Top Buyers bar --}}
      <div class="chart-card">
        <div class="chart-card-head">
          <div><h3>Top 5 Buyers</h3><p>By total sale amount</p></div>
        </div>
        <div class="chart-body">
          <div id="chart-buyers"></div>
        </div>
      </div>
    </div>

    {{-- RIGHT: Quick Actions + Recent Table --}}
    <div class="right-col">

      {{-- Quick Actions --}}
      <div class="qa-card">
        <div class="qa-head">
          <span class="qa-title">Quick Actions</span>
          <span class="qa-sub">Alt + key</span>
        </div>
        <div class="qa-grid">
          @foreach([
            ['Add Party','parties','party'],
            ['Purchase Voucher','purchase-voucher','business'],
            ['Sale Voucher / D.O.','sale-voucher','business'],
            ['Cash Payment','cash-payment','business'],
            ['Cash Receipt','cash-receipt','business'],
            ['Day Book','day-book','report'],
            ['Search Entries','searching-program','business'],
          ] as [$label,$slug,$kind])
          @continue(! auth()->user()->hasAccess($slug))
          @php($key = config('business.shortcuts')[$slug])
          <a class="qa-btn" href="{{ $kind==='party'?route('parties.index'):($kind==='report'?route('accounts.report',$slug):route('business.page',$slug)) }}" data-shortcut="{{ $key }}">
            <span>{{ $label }}</span>
            <kbd>Alt+{{ $key }}</kbd>
          </a>
          @endforeach
        </div>
      </div>

      {{-- Recent Transactions --}}
      <div class="recent-card">
        <div class="recent-head">
          <h3>Recent Transactions</h3>
          <span class="recent-badge">{{ count($recent) }} entries</span>
        </div>
        <div class="recent-scroll">
          <table class="rt">
            <thead><tr><th>Date</th><th>Type</th><th>Party</th><th>Amount</th></tr></thead>
            <tbody>
              @forelse($recent as $entry)
              <tr>
                <td>{{ $entry->entry_date->format('d M') }}</td>
                <td><span class="type-pill {{ $entry->page==='sale-voucher'?'type-sale':'type-purchase' }}">{{ $entry->page==='sale-voucher'?'Sale':'Buy' }}</span></td>
                <td style="max-width:90px;overflow:hidden;text-overflow:ellipsis"><x-ledger-link :party="$entry->party_id">{{ $entry->party?->name ?? '—' }}</x-ledger-link></td>
                <td style="font-weight:600"><x-record-link :page="$entry->page" :id="$entry->id">{{ number_format((float)$entry->amount,0) }}</x-record-link></td>
              </tr>
              @empty
              <tr class="empty"><td colspan="4">No transactions yet</td></tr>
              @endforelse
            </tbody>
          </table>
        </div>
      </div>

      {{-- Approved D.O.s awaiting physical completion --}}
      @if($pendingDos->isNotEmpty())
      <div class="dos-card">
        <div class="dos-head">
          <h3>Pending DOs</h3>
          <span class="dos-count">{{ $pendingDos->count() }} pending</span>
        </div>
        <div class="dos-scroll">
          <table class="rt">
            <thead><tr><th>Date</th><th>Buyer</th><th>Bags</th></tr></thead>
            <tbody>
              @foreach($pendingDos as $entry)
              <tr>
                <td>{{ $entry->entry_date->format('d M') }}</td>
                <td style="max-width:100px;overflow:hidden;text-overflow:ellipsis"><x-ledger-link :party="$entry->party_id">{{ $entry->party?->name ?? '—' }}</x-ledger-link></td>
                <td style="font-weight:700;color:#dc2626"><x-record-link :page="$entry->page" :id="$entry->id">{{ number_format((float)$entry->quantity,0) }}</x-record-link></td>
              </tr>
              @endforeach
            </tbody>
          </table>
        </div>
      </div>
      @endif

    </div>
  </div>

  {{-- â•â•â• METRIC CARDS ROW 1 â•â•â• --}}
  <div class="metrics-row" role="region" aria-label="Financial summary">

    {{-- Total Sales --}}
    <a class="metric-card mc-blue" href="{{ route('business.page','sale-voucher') }}">
      <div class="metric-icon">
        <svg viewBox="0 0 20 20"><path d="M3 3h14l-2 9H5L3 3z"/><circle cx="8" cy="17" r="1"/><circle cx="13" cy="17" r="1"/><path d="M1 1h2l.5 2"/></svg>
      </div>
      <div class="metric-label">Total Sales</div>
      <div class="metric-value">
        @if($hasSale)<span class="metric-amt">{{ number_format((float)$sale,2) }} Rs</span>
        @else<span class="metric-nodata">No data</span>@endif
      </div>
      <div class="metric-footer">
        <span class="sub-label">{{ ucfirst($range) }} &middot; period</span>
        <span class="metric-arrow"><svg viewBox="0 0 14 14"><path d="M2 7h10M8 3l4 4-4 4"/></svg></span>
      </div>
    </a>

    {{-- Total Purchase --}}
    <a class="metric-card mc-teal" href="{{ route('business.page','purchase-voucher') }}">
      <div class="metric-icon">
        <svg viewBox="0 0 20 20"><path d="M2 2h2.5l3 10h8l1.5-6H6"/><circle cx="8.5" cy="15.5" r="1.5"/><circle cx="13.5" cy="15.5" r="1.5"/></svg>
      </div>
      <div class="metric-label">Total Purchase</div>
      <div class="metric-value">
        @if($hasPurchase)<span class="metric-amt">{{ number_format((float)$purchase,2) }} Rs</span>
        @else<span class="metric-nodata">No data</span>@endif
      </div>
      <div class="metric-footer">
        <span class="sub-label">{{ ucfirst($range) }} &middot; period</span>
        <span class="metric-arrow"><svg viewBox="0 0 14 14"><path d="M2 7h10M8 3l4 4-4 4"/></svg></span>
      </div>
    </a>

    {{-- Net Profit --}}
    <a class="metric-card {{ ($sale-$purchase) >= 0 ? 'mc-green' : 'mc-red' }}" href="{{ route('accounts.report','income-statement') }}">
      <div class="metric-icon">
        <svg viewBox="0 0 20 20"><path d="M3 15l4-5 4 2 6-7"/><path d="M15 5h3v3"/></svg>
      </div>
      <div class="metric-label">Net Profit / Loss</div>
      <div class="metric-value">
        @if($hasSale||$hasPurchase)
          <span class="metric-amt {{ ($sale-$purchase)<0?'red-val':'' }}">{{ number_format(abs((float)($sale-$purchase)),2) }} Rs</span>
        @else<span class="metric-nodata">No data</span>@endif
      </div>
      <div class="metric-footer">
        <span class="sub-label">{{ ($sale-$purchase)>=0?'Profit':'Loss' }}</span>
        <span class="metric-arrow"><svg viewBox="0 0 14 14"><path d="M2 7h10M8 3l4 4-4 4"/></svg></span>
      </div>
    </a>

    {{-- Stock in Hand --}}
    <a class="metric-card mc-purple" href="{{ route('accounts.report','stock-report') }}">
      <div class="metric-icon">
        <svg viewBox="0 0 20 20"><rect x="3" y="10" width="14" height="7" rx="1"/><path d="M5 10V7a5 5 0 0 1 10 0v3"/><path d="M8 14h4"/></svg>
      </div>
      <div class="metric-label">Stock in Hand</div>
      <div class="metric-value">
        @if($effective->isNotEmpty())<span class="metric-amt">{{ number_format((float)$stock,0) }} bags</span>
        @else<span class="metric-nodata">No data</span>@endif
      </div>
      <div class="metric-footer">
        <span class="sub-label">{{ $oversoldStock->isNotEmpty() ? 'Oversold '.number_format($oversoldStock->sum('oversold')).' bags' : 'Inventory' }}</span>
        <span class="metric-arrow"><svg viewBox="0 0 14 14"><path d="M2 7h10M8 3l4 4-4 4"/></svg></span>
      </div>
    </a>
  </div>

  {{-- â•â•â• METRIC CARDS ROW 2 â•â•â• --}}
  <div class="metrics-row-2">

    {{-- Cash Balance --}}
    <a class="metric-card mc-dark" href="{{ route('business.page','cash-detail') }}">
      <div class="metric-icon">
        <svg viewBox="0 0 20 20"><rect x="1" y="5" width="18" height="12" rx="2"/><path d="M5 9h2M13 9h2M10 9v6M7 12h6"/></svg>
      </div>
      <div class="metric-label">Cash Balance</div>
      <div class="metric-value">
        @if($cashEntries->isNotEmpty())<span class="metric-amt">{{ number_format((float)$cashBalance,2) }} Rs</span>
        @else<span class="metric-nodata">No data</span>@endif
      </div>
      <div class="metric-footer">
        <span class="sub-label">Cash &middot; ledger</span>
        <span class="metric-arrow"><svg viewBox="0 0 14 14"><path d="M2 7h10M8 3l4 4-4 4"/></svg></span>
      </div>
    </a>

    {{-- Receivable --}}
    <a class="metric-card mc-green" href="{{ route('accounts.report','balance-sheet') }}">
      <div class="metric-icon">
        <svg viewBox="0 0 20 20"><path d="M2 10h16M10 2l8 8-8 8"/></svg>
      </div>
      <div class="metric-label">Receivable</div>
      <div class="metric-value">
        @if($hasReceivable)<span class="metric-amt">{{ number_format((float)$receivable,2) }} Rs</span>
        @else<span class="metric-nodata">No data</span>@endif
      </div>
      <div class="metric-footer">
        <span class="sub-label">From buyers</span>
        <span class="metric-arrow"><svg viewBox="0 0 14 14"><path d="M2 7h10M8 3l4 4-4 4"/></svg></span>
      </div>
    </a>

    {{-- Payable --}}
    <a class="metric-card mc-red" href="{{ route('accounts.report','balance-sheet') }}">
      <div class="metric-icon">
        <svg viewBox="0 0 20 20"><path d="M18 10H2M10 18l-8-8 8-8"/></svg>
      </div>
      <div class="metric-label">Payable</div>
      <div class="metric-value">
        @if($hasPayable)<span class="metric-amt">{{ number_format((float)$payable,2) }} Rs</span>
        @else<span class="metric-nodata">No data</span>@endif
      </div>
      <div class="metric-footer">
        <span class="sub-label">To suppliers</span>
        <span class="metric-arrow"><svg viewBox="0 0 14 14"><path d="M2 7h10M8 3l4 4-4 4"/></svg></span>
      </div>
    </a>

    {{-- Pending DOs --}}
    <a class="metric-card {{ $draftDos->isNotEmpty()?'mc-red':'mc-cyan' }}" href="{{ $draftDos->isNotEmpty() ? '#do-confirmations' : route('accounts.report',['report'=>'day-book','transaction'=>'sale-voucher','posted'=>'no']) }}">
      <div class="metric-icon">
        <svg viewBox="0 0 20 20"><path d="M2 4h16v2l-5 4v7l-6-2V10L2 6V4z"/></svg>
      </div>
      <div class="metric-label">D.O. to Confirm</div>
      <div class="metric-value">
        <span class="metric-amt {{ $draftDos->isNotEmpty()?'red-val':'' }}">{{ $draftDos->count() }} orders</span>
      </div>
      <div class="metric-footer">
        <span class="sub-label">{{ $draftDos->isNotEmpty()?'Posted · confirm above':'Nothing to confirm' }}{{ $unpostedDoCount ? ' · '.$unpostedDoCount.' unposted in Day Book' : '' }}</span>
        <span class="metric-arrow"><svg viewBox="0 0 14 14"><path d="M2 7h10M8 3l4 4-4 4"/></svg></span>
      </div>
    </a>
  </div>

  {{-- â•â•â• BOTTOM ROW â•â•â• --}}
  <div class="dash-bottom">

    {{-- Payments Due Table --}}
    <div class="pay-card">
      <div class="pay-head">
        <h3>Payments Due</h3>
        <span class="recent-badge">{{ count($duePayments) }} items</span>
      </div>
      <div style="overflow:auto;max-height:200px">
        <table class="rt">
          <thead><tr><th>Date</th><th>Due Date</th><th>Party</th><th>Type</th><th>Amount (Rs)</th></tr></thead>
          <tbody>
            @forelse($duePayments as $entry)
            <tr>
              <td>{{ $entry->entry_date->format('d M Y') }}</td>
              <td>{{ $entry->due_date?->format('d M Y') ?: '—' }}</td>
              <td><x-ledger-link :party="$entry->party_id">{{ $entry->party?->name ?? '—' }}</x-ledger-link></td>
              <td><span class="type-pill {{ $entry->page==='sale-voucher'?'type-sale':'type-purchase' }}">{{ $entry->page==='sale-voucher'?'Recv':'Payable' }}</span></td>
              <td style="font-weight:700"><x-record-link :page="$entry->page" :id="$entry->id">{{ number_format((float)$entry->amount,2) }}</x-record-link></td>
            </tr>
            @empty
            <tr class="empty"><td colspan="5">No payments due</td></tr>
            @endforelse
          </tbody>
        </table>
      </div>
    </div>

    {{-- At a Glance --}}
    <div class="glance-card">
      <h3>At a Glance</h3>
      <p>Figures reflect the selected range (Today / Month / Year). Graphs show the full calendar year.</p>
      <p>Net profit = Sale vouchers âˆ’ Purchase vouchers. Stock is in bags, not rupees.</p>
      <p>Use Alt + key shortcuts to jump to any screen instantly.</p>
    </div>

    {{-- Notes --}}
    <div class="notes-card">
      <h3>Notes &amp; Reminders</h3>
      <textarea class="notes-textarea" id="dash-notes" placeholder="Add a reminder…" aria-label="Dashboard notes"></textarea>
      <div class="notes-status" id="notes-status">Saves in browser.</div>
    </div>
  </div>

  <div class="dash-footer">Tab / arrow keys to navigate · Enter to open · Esc to go back</div>
</main>

<script>
/* ── DATA ── */
const months   = @json($months);
const sales    = @json($monthlySale);
const purchases= @json($monthlyPurchase);
const profits  = @json($monthlyProfit);
const stockTypes= @json($stockTypes);
const buyers   = {{ Illuminate\Support\Js::from($topBuyers->map(fn($b)=>['name'=>$b->party?->name??'Buyer','total'=>(float)$b->total,'url'=>route('accounts.report',['report'=>'selected-ledger','party_id'=>$b->party_id,'preview'=>1])])->values()) }};

const DARK='#0a0f1a', CYAN='#8DFFF9', TEAL='#00C9C0', SLATE='#334155';
const PAL=[DARK,CYAN,'#1e293b','#6bf5ef','#475569','#a7f3ef'];

/* ── BAR CHART (Sale vs Purchase) ── */
function barChart(el,a,b){
  const hasData=a.some(Number)||b.some(Number);
  if(!hasData){el.innerHTML='<div class="chart-empty">No data yet</div>';return}
  const W=el.clientWidth||el.offsetWidth||600;
  const H=180,L=46,R=12,T=8,B=28,plot=H-T-B;
  const max=Math.max(...a,...b,1);
  const step=(W-L-R)/a.length;
  const bw=Math.min(14,step*.28);
  let s=`<svg width="100%" height="${H}" viewBox="0 0 ${W} ${H}" preserveAspectRatio="none" role="img" aria-label="Monthly bar chart">`;
  for(let j=0;j<4;j++){
    const y=T+plot*j/3;
    s+=`<line x1="${L}" y1="${y}" x2="${W-R}" y2="${y}" stroke="#f1f5f9" stroke-width="1"/>`;
    s+=`<text x="${L-6}" y="${y+4}" text-anchor="end" font-size="9" fill="#94a3b8">${(max*(1-j/3)/1000).toFixed(0)}k</text>`;
  }
  a.forEach((v,i)=>{
    const cx=L+i*step+step/2;
    const ha=Math.max(v/max*plot,0), hb=Math.max((b[i]||0)/max*plot,0);
    s+=`<rect x="${cx-bw-2}" y="${T+plot-ha}" width="${bw}" height="${ha}" rx="3" fill="${DARK}"/>`;
    s+=`<rect x="${cx+2}" y="${T+plot-hb}" width="${bw}" height="${hb}" rx="3" fill="${CYAN}"/>`;
    s+=`<text x="${cx}" y="${H-7}" text-anchor="middle" font-size="9" fill="#94a3b8">${months[i]}</text>`;
  });
  el.innerHTML=s+'</svg>';
}

/* ── LINE CHART (Profit) ── */
function lineChart(el,data){
  if(!data.some(v=>v!==0)){el.innerHTML='<div class="chart-empty">No data</div>';return}
  const W=el.clientWidth||el.offsetWidth||400;
  const H=180,L=42,R=10,T=12,B=28,plot=H-T-B;
  const max=Math.max(...data.map(Math.abs),1);
  const step=(W-L-R)/(data.length-1||1);
  const zero=T+plot/2;
  const pts=data.map((v,i)=>`${L+i*step},${zero-v/max*plot*.46}`).join(' ');
  const fillPts=`${L},${zero} ${pts} ${L+(data.length-1)*step},${zero}`;
  let s=`<svg width="100%" height="${H}" viewBox="0 0 ${W} ${H}" preserveAspectRatio="none" role="img" aria-label="Monthly profit">
    <defs>
      <linearGradient id="lg1" x1="0" y1="0" x2="0" y2="1">
        <stop offset="0%" stop-color="${TEAL}" stop-opacity=".22"/>
        <stop offset="100%" stop-color="${TEAL}" stop-opacity="0"/>
      </linearGradient>
    </defs>
    <polygon points="${fillPts}" fill="url(#lg1)"/>
    <line x1="${L}" y1="${zero}" x2="${W-R}" y2="${zero}" stroke="#e2e8f0" stroke-width="1"/>
    <polyline points="${pts}" fill="none" stroke="${TEAL}" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"/>`;
  data.forEach((v,i)=>{
    const x=L+i*step, y=zero-v/max*plot*.46;
    s+=`<circle cx="${x}" cy="${y}" r="3" fill="${TEAL}"/>`;
    s+=`<text x="${x}" y="${H-7}" text-anchor="middle" font-size="9" fill="#94a3b8">${months[i]}</text>`;
  });
  el.innerHTML=s+'</svg>';
}

/* ── DONUT CHART (Stock) ── */
function donutChart(el,data){
  const entries=Object.entries(data).filter(([,v])=>Number(v)>0);
  if(!entries.length){el.innerHTML='<div class="chart-empty" style="padding:30px 0">No stock data</div>';return}
  const total=entries.reduce((s,[,v])=>s+Number(v),0);
  let angle=0;
  const stops=entries.map(([,v],i)=>{const start=angle;angle+=Number(v)/total*360;return `${PAL[i%PAL.length]} ${start}deg ${angle}deg`}).join(',');
  const rows=entries.slice(0,5).map(([name,v],i)=>`
    <div class="donut-legend-row">
      <div class="donut-legend-left">
        <span class="donut-legend-dot" style="background:${PAL[i%PAL.length]}"></span>
        <span>${name.length>14?name.slice(0,14)+'…':name}</span>
      </div>
      <span class="donut-legend-val">${Number(v).toLocaleString()}</span>
    </div>`).join('');
  el.innerHTML=`<div class="donut-layout">
    <div class="donut-ring" style="background:conic-gradient(${stops})" aria-hidden="true">
      <div class="donut-center"><span>${total.toLocaleString()}<br>bags</span></div>
    </div>
    <div class="donut-legend">${rows}</div>
  </div>`;
}

/* ── BUYERS HORIZONTAL BAR ── */
function buyersChart(el,data){
  if(!data.length||!data.some(x=>x.total)){el.innerHTML='<div class="chart-empty">No data</div>';return}
  const W=el.clientWidth||el.offsetWidth||600;
  const rowH=30,L=140,R=60,T=6;
  const H=T+data.length*rowH+10;
  const max=Math.max(...data.map(x=>x.total),1);
  let s=`<svg width="100%" height="${H}" viewBox="0 0 ${W} ${H}" preserveAspectRatio="none" role="img" aria-label="Top buyers">`;
  data.forEach((x,i)=>{
    const y=T+i*rowH;
    const w=Math.max(4,(W-L-R)*x.total/max);
    const name=x.name.slice(0,20).replace(/[&<>"]/g,c=>({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;'}[c]));
    s+=`<a href="${x.url.replace(/&/g,'&amp;')}" aria-label="Open ledger of ${name}"><text x="${L-10}" y="${y+18}" text-anchor="end" font-size="11.5" fill="#0e7490" text-decoration="underline">${name}</text></a>`;
    s+=`<rect x="${L}" y="${y+2}" width="${w}" height="20" rx="4" fill="${i%2===0?DARK:CYAN}"/>`;
    s+=`<text x="${L+w+8}" y="${y+16}" font-size="10" fill="#64748b">${x.total>=1000?(x.total/1000).toFixed(1)+'k':x.total}</text>`;
  });
  el.innerHTML=s+'</svg>';
}

/* ── RENDER — wait for layout then draw ── */
function renderAll(){
  barChart(document.getElementById('chart-sales'),sales,purchases);
  lineChart(document.getElementById('chart-profit'),profits);
  donutChart(document.getElementById('chart-stock'),stockTypes);
  buyersChart(document.getElementById('chart-buyers'),buyers);
}
/* render after paint so clientWidth is correct */
requestAnimationFrame(()=>requestAnimationFrame(renderAll));
/* re-render on resize */
let _rt;window.addEventListener('resize',()=>{clearTimeout(_rt);_rt=setTimeout(renderAll,120)});

/* ── NOTES ── */
const notesEl=document.getElementById('dash-notes');
const statusEl=document.getElementById('notes-status');
notesEl.value=localStorage.getItem('fm-dash-notes')||'';
let t;
notesEl.addEventListener('input',()=>{
  statusEl.textContent='Saving…';
  clearTimeout(t);
  t=setTimeout(()=>{localStorage.setItem('fm-dash-notes',notesEl.value);statusEl.textContent='Saved âœ“'},300);
});
</script>
</body>
</html>
