<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width,initial-scale=1">
  <x-favicon />
  <title>Dashboard · QYH</title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Inter:ital,wght@0,400;0,500;0,600;0,700;0,800;0,900;1,400&display=swap" rel="stylesheet">
<style>
/* ================================================================
   DASHBOARD — Financial Management System
   Colors: components/theme.blade.php
================================================================ */
*{box-sizing:border-box;margin:0;padding:0}
body{font-family:'Inter',system-ui,sans-serif;background:var(--mist);color:var(--ink);-webkit-font-smoothing:antialiased}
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
  background:var(--strong);color:var(--on-strong);
  display:grid;place-items:center;
  font-size:13px;font-weight:900;letter-spacing:-1px;flex-shrink:0;
  box-shadow:0 4px 12px rgba(31,68,121,.25);
}
.dash-title h1{font-size:19px;font-weight:800;letter-spacing:-.4px;line-height:1.2}
.dash-title p{font-size:11.5px;color:var(--muted);margin-top:2px}
.dash-controls{display:flex;align-items:center;gap:8px;flex-wrap:wrap}
.dash-date-chip{
  display:flex;align-items:center;gap:6px;
  padding:7px 12px;background:#fff;border:1px solid var(--line);
  border-radius:8px;font-size:12px;color:var(--muted);
}
.range-btn{
  height:34px;padding:0 14px;border-radius:8px;
  border:1px solid var(--line);background:#fff;
  color:var(--text);font-size:12px;font-weight:600;
  display:inline-flex;align-items:center;transition:all .15s;
}
.range-btn:hover{border-color:var(--accent);color:var(--ink)}
.range-btn.active{background:var(--soft);color:var(--deep);border-color:var(--accent-soft)}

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
  border:1px solid rgba(31,68,121,.06);
  box-shadow:0 2px 8px rgba(31,68,121,.06);
  text-decoration:none;display:flex;flex-direction:column;
  position:relative;overflow:hidden;
  transition:transform .2s,box-shadow .2s;
  min-height:148px;
}
.metric-card:hover{transform:translateY(-4px);box-shadow:0 12px 32px rgba(31,68,121,.12)}


/* icon circle */
.metric-icon{
  width:42px;height:42px;border-radius:12px;
  display:grid;place-items:center;margin-bottom:14px;flex-shrink:0;
}
.metric-icon svg{width:20px;height:20px;fill:none;stroke-width:1.7;stroke-linecap:round;stroke-linejoin:round}

.metric-icon{background:var(--tint);border:1px solid var(--line)} .metric-icon svg{stroke:var(--strong)}
.mc-red .metric-icon{background:#fef2f2;border-color:#fecaca} .mc-red .metric-icon svg{stroke:#dc2626}

/* text */
.metric-label{font-size:15px;font-weight:700;color:var(--ink);margin-bottom:4px;line-height:1.3}
.metric-value{font-size:13px;font-weight:500;color:var(--muted);line-height:1.4;flex:1}
.metric-nodata{font-size:13px;color:var(--faint);font-weight:500}
.metric-unit{font-size:11px;font-weight:600;color:var(--faint);margin-left:3px}
.metric-amt{font-size:13px;color:var(--ink);font-weight:700}
.metric-amt.red-val{color:#dc2626}

/* bottom row: sub-label + arrow */
.metric-footer{
  margin-top:12px;display:flex;align-items:center;
  justify-content:space-between;
}
.metric-footer .sub-label{font-size:11px;color:var(--faint);font-weight:500}
.metric-arrow{
  width:30px;height:30px;border-radius:50%;
  background:rgba(255,255,255,.8);border:1px solid rgba(31,68,121,.08);
  display:grid;place-items:center;
  box-shadow:0 1px 4px rgba(31,68,121,.06);
  transition:background .15s,box-shadow .15s;
}
.metric-card:hover .metric-arrow{background:#fff;box-shadow:0 3px 10px rgba(31,68,121,.12)}
.metric-arrow svg{width:13px;height:13px;stroke:var(--text);fill:none;stroke-width:2.2;stroke-linecap:round;stroke-linejoin:round}

/* ── MAIN BODY: LEFT (charts) + RIGHT (actions + table) ── */
.dash-body{
  display:grid;
  grid-template-columns:1fr 340px;
  gap:18px;align-items:start;margin-bottom:22px;
}

/* ── CHART SECTION (left column) ── */
.charts-col{display:flex;flex-direction:column;gap:14px}
.chart-card{
  background:#fff;border-radius:16px;border:1px solid var(--line);
  box-shadow:0 1px 4px rgba(31,68,121,.05);overflow:hidden;
}
.chart-card-head{
  padding:16px 20px 0;display:flex;justify-content:space-between;align-items:flex-start;
}
.chart-card-head h3{font-size:13.5px;font-weight:700;color:var(--ink)}
.chart-card-head p{font-size:11.5px;color:var(--faint);margin-top:2px}
.chart-legend{display:flex;gap:14px}
.chart-legend-item{display:flex;align-items:center;gap:5px;font-size:11px;color:var(--muted)}
.chart-legend-dot{width:10px;height:10px;border-radius:3px}
.chart-body{padding:12px 18px 16px}
.chart-empty{height:180px;display:grid;place-items:center;color:var(--faint);font-size:13px;font-style:italic}
.svg-chart{width:100%;display:block}
/* ensure chart divs have width before JS measures */
#chart-sales,#chart-profit{width:100%;min-height:220px}
#chart-buyers{width:100%}

/* month charts */
.month-chart text{fill:var(--muted);font:500 10px Inter,Arial,sans-serif}
.month-chart .bar-value{fill:var(--ink);font-weight:700}
.month-chart .grid{stroke:var(--line-soft)}
.month-chart .zero{stroke:var(--line-strong)}
.month-chart .hit{fill:transparent}
.month-chart g:hover>.hit{fill:var(--tint)}
.chart-tip{position:fixed;z-index:90;min-width:150px;padding:9px 12px;border:1px solid var(--line);border-radius:9px;background:#fff;box-shadow:var(--shadow-pop);color:var(--muted);font-size:12px;pointer-events:none}
.chart-tip[hidden]{display:none}
.chart-tip b{display:block;margin-bottom:4px;color:var(--ink)}
.chart-tip div{display:flex;align-items:center;gap:7px;line-height:1.7}
.chart-tip strong{margin-left:auto;padding-left:14px;color:var(--ink);font-variant-numeric:tabular-nums}

/* donut chart (buyers) */
.donut-layout{display:flex;align-items:center;gap:22px;padding:16px 20px 18px}
.donut-ring{width:140px;height:140px;position:relative;flex-shrink:0}
.donut-ring svg{display:block;width:100%;height:100%;transform:rotate(-90deg)}
.donut-ring circle{fill:none;stroke-width:22;transition:stroke-width .15s}
.donut-ring circle:hover{stroke-width:26}
.donut-center{position:absolute;inset:0;display:grid;place-items:center;pointer-events:none}
.donut-center span{font-size:11px;font-weight:500;color:var(--muted);text-align:center;line-height:1.35}
.donut-center strong{display:block;color:var(--ink);font-size:17px;font-weight:800}
.donut-legend{flex:1;min-width:0;display:flex;flex-direction:column;gap:7px}
.donut-legend-row{display:flex;align-items:center;justify-content:space-between;gap:10px;font-size:12px}
.donut-legend-left{display:flex;align-items:center;gap:7px;min-width:0;color:var(--text)}
.donut-legend-left a{color:var(--strong);font-weight:600}
.donut-legend-left a:hover{text-decoration:underline}
.donut-legend-left>:last-child{overflow:hidden;text-overflow:ellipsis;white-space:nowrap}
.donut-legend-dot{width:10px;height:10px;border-radius:3px;flex-shrink:0}
.donut-legend-val{font-weight:700;color:var(--ink);font-size:12px;font-variant-numeric:tabular-nums}

/* stock by type */
.stock-chips{display:flex;flex-wrap:wrap;gap:10px;padding:14px 20px 0}
.stock-chip{display:inline-flex;align-items:center;gap:7px;padding:7px 12px;border-radius:8px;background:var(--mist);color:var(--text);font-size:12.5px;font-weight:600;font-variant-numeric:tabular-nums}
.stock-chip.total{background:var(--soft);color:var(--strong)}
.stock-chip.low{background:#fef2f2;color:#b91c1c}
.stock-chip.low::before{content:'';width:8px;height:8px;border-radius:50%;background:var(--chart-loss)}
.stock-tools{display:flex;gap:12px;padding:14px 20px 0}
.stock-search,.stock-sort{position:relative;display:flex;align-items:center}
.stock-search{flex:1;min-width:0}
.stock-search svg,.stock-sort svg{position:absolute;width:16px;height:16px;fill:none;stroke:var(--muted);stroke-width:2;stroke-linecap:round;stroke-linejoin:round;pointer-events:none}
.stock-search svg,.stock-sort svg:first-child{left:12px}
.stock-sort svg:last-child{right:11px;width:14px;height:14px}
.stock-search input,.stock-sort select{width:100%;height:38px;border:1px solid var(--line-strong);border-radius:8px;background:#fff;color:var(--ink);font:500 12.5px Inter,Arial,sans-serif;outline:0}
.stock-search input{padding:0 12px 0 36px}
.stock-search input::placeholder{color:var(--faint)}
.stock-sort select{padding:0 32px 0 36px;appearance:none;cursor:pointer}
.stock-search input:focus,.stock-sort select:focus{border-color:var(--accent);box-shadow:0 0 0 3px var(--glow)}
.stock-box{position:relative;padding:8px 20px 16px}
.stock-list{max-height:330px;margin:0;padding:0 6px 0 0;overflow-y:auto;list-style:none;scrollbar-width:thin;scrollbar-color:var(--line-strong) transparent}
.stock-list:focus-visible{outline:2px solid var(--accent);outline-offset:2px;border-radius:6px}
.stock-row{display:grid;grid-template-columns:minmax(0,230px) minmax(0,1fr) 92px 58px;align-items:center;gap:12px;min-height:42px;padding:0 8px;border-bottom:1px solid var(--line-soft);font-size:12.5px}
.stock-row:hover{background:var(--tint)}
.stock-name{overflow:hidden;color:var(--ink);text-overflow:ellipsis;white-space:nowrap}
.stock-track{display:flex;align-items:center;gap:10px;min-width:0}
.stock-track i{display:block;flex:0 1 auto;min-width:8px;height:12px;border-radius:6px;background:var(--chart-sale)}
.stock-row.top .stock-track i{background:var(--strong)}
.stock-row.low .stock-track i{background:var(--chart-loss)}
.stock-low{flex:none;padding:3px 9px;border-radius:99px;background:#fef2f2;color:#b91c1c;font-size:11px;font-weight:600}
.stock-row strong{color:var(--ink);font-variant-numeric:tabular-nums;text-align:right;white-space:nowrap}
.stock-row small{color:var(--muted);font-size:12px;font-variant-numeric:tabular-nums;text-align:right}
.stock-more{position:absolute;right:30px;bottom:16px;left:20px;padding:20px 0 4px;background:linear-gradient(transparent,#fff 65%);color:var(--muted);font-size:12px;text-align:center;pointer-events:none}
.stock-more[hidden]{display:none}

/* 2-column charts grid */
.charts-grid-2{display:grid;grid-template-columns:1fr 1fr;gap:14px}

/* ── RIGHT COLUMN ── */
.right-col{display:flex;flex-direction:column;gap:14px}

/* Quick Actions */
.qa-card{
  background:var(--mist);
  border-radius:16px;padding:18px 18px 16px;
  border:1px solid rgba(31,68,121,.18);
  box-shadow:0 4px 20px rgba(31,68,121,.12),0 1px 4px rgba(31,68,121,.06);
}
.qa-head{display:flex;justify-content:space-between;align-items:center;margin-bottom:14px}
.qa-title{font-size:13px;font-weight:700;color:var(--ink)}
.qa-sub{font-size:11px;color:var(--strong);opacity:.8}
.qa-grid{display:grid;grid-template-columns:1fr 1fr;gap:7px}
.qa-btn{
  display:flex;align-items:center;justify-content:space-between;gap:6px;
  padding:9px 11px;border-radius:9px;
  border:1px solid rgba(255,255,255,.9);
  background:rgba(255,255,255,.7);
  color:var(--ink);
  font-size:11.5px;font-weight:600;transition:all .15s;
  box-shadow:0 1px 3px rgba(31,68,121,.07);
}
.qa-btn:hover{
  background:#fff;
  border-color:var(--accent-soft);
  box-shadow:0 4px 12px var(--glow),0 1px 3px rgba(31,68,121,.08);
  color:var(--ink);
}
.qa-btn kbd{
  font:9.5px inherit;padding:2px 6px;border-radius:4px;
  background:rgba(31,68,121,.07);color:var(--muted);
  border:1px solid rgba(31,68,121,.1);white-space:nowrap;
}

/* Recent table card */
.recent-card{background:#fff;border-radius:16px;border:1px solid var(--line);box-shadow:0 1px 4px rgba(31,68,121,.05);overflow:hidden;flex:1}
.recent-head{padding:14px 18px 12px;border-bottom:1px solid var(--line-soft);display:flex;justify-content:space-between;align-items:center}
.recent-head h3{font-size:13px;font-weight:700;color:var(--ink)}
.recent-badge{font-size:10.5px;font-weight:700;padding:3px 9px;border-radius:20px;background:var(--tint);color:var(--strong);border:1px solid var(--accent-soft)}
.recent-scroll{overflow:auto;max-height:280px}
.rt{width:100%;border-collapse:collapse;font-size:12px}
.rt th{text-align:left;padding:7px 14px;background:var(--surface);color:var(--faint);font-size:9.5px;font-weight:700;text-transform:uppercase;letter-spacing:.5px;border-bottom:1px solid var(--line-soft);white-space:nowrap}
.rt td{padding:9px 14px;border-bottom:1px solid var(--line-soft);color:var(--text);white-space:nowrap}
.rt tbody tr:last-child td{border-bottom:0}
.rt tbody tr:hover{background:var(--surface)}
.rt .empty td{text-align:center;padding:24px;color:var(--faint);font-style:italic}
.type-pill{display:inline-block;padding:2px 8px;border-radius:20px;font-size:10px;font-weight:700}
.type-sale{background:#f0fdf4;color:#166534}
.type-purchase{background:#fef9f0;color:#92400e}

/* Pending DOs card */
.dos-card{background:#fff;border-radius:16px;border:1px solid var(--line);box-shadow:0 1px 4px rgba(31,68,121,.05);overflow:hidden}
.dos-head{padding:14px 18px 12px;border-bottom:1px solid var(--line-soft);display:flex;justify-content:space-between;align-items:center}
.dos-head h3{font-size:13px;font-weight:700;color:var(--ink)}
.dos-count{font-size:10.5px;font-weight:700;padding:3px 9px;border-radius:20px;background:#fef2f2;color:#dc2626;border:1px solid #fecaca}
.dos-scroll{overflow:auto;max-height:200px}
.dash-day-book{padding:14px 18px 18px}
.dash-day-book .db-scroll{max-height:420px}
.dash-day-book .db-table thead th{position:sticky;top:0;z-index:1}
.dash-day-book-empty{padding:18px;color:var(--muted);font-size:12.5px}

/* ── BOTTOM ROW: payments + notes ── */
.dash-bottom{display:grid;grid-template-columns:1.6fr 1fr 1fr;gap:14px;margin-bottom:22px}

/* Payments due */
.pay-card{background:#fff;border-radius:16px;border:1px solid var(--line);box-shadow:0 1px 4px rgba(31,68,121,.05);overflow:hidden}
.pay-head{padding:14px 18px 12px;border-bottom:1px solid var(--line-soft);display:flex;justify-content:space-between;align-items:center}
.pay-head h3{font-size:13px;font-weight:700;color:var(--ink)}

/* At a glance card */
.glance-card{
  background:var(--mist);
  border-radius:16px;padding:20px 20px 18px;
  border:1px solid rgba(31,68,121,.18);
  box-shadow:0 4px 20px rgba(31,68,121,.12),0 1px 4px rgba(31,68,121,.06);
}
.glance-card h3{font-size:13px;font-weight:700;color:var(--ink);margin-bottom:10px}
.glance-card p{font-size:11.5px;color:var(--muted);line-height:1.65;margin-bottom:8px}
.glance-card p:last-child{margin-bottom:0}

/* Notes card */
.notes-card{background:#fff;border-radius:16px;border:1px solid var(--line);box-shadow:0 1px 4px rgba(31,68,121,.05);padding:18px 18px 14px}
.notes-card h3{font-size:13px;font-weight:700;color:var(--ink);margin-bottom:12px}
.notes-textarea{
  width:100%;border:1px solid var(--line);border-radius:9px;
  padding:11px;min-height:112px;resize:vertical;
  font:13px/1.5 inherit;color:var(--ink);
  transition:border-color .15s,box-shadow .15s;
}
.notes-textarea:focus{outline:none;border-color:var(--accent);box-shadow:0 0 0 3px var(--glow)}
.notes-status{font-size:10.5px;color:var(--faint);margin-top:6px}

/* ── FOOTER ── */
.dash-footer{text-align:right;font-size:11px;color:var(--faint);margin-top:4px}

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
  .donut-layout{flex-direction:column;align-items:stretch}
  .donut-ring{align-self:center}
  .stock-tools{flex-direction:column}
  .stock-row{grid-template-columns:minmax(0,1fr) auto auto;gap:5px 8px;padding:8px 4px}
  .stock-track{grid-row:2;grid-column:1/-1}
}
.sr-only{position:absolute;width:1px;height:1px;padding:0;margin:-1px;overflow:hidden;clip:rect(0,0,0,0);white-space:nowrap;border:0}
.dash-flash{margin:0 0 14px;padding:11px 15px;border:1px solid #86efac;border-radius:9px;background:#f0fdf4;color:#166534;font-size:13px}
.dash-flash.warn{border-color:#fcd34d;background:#fffbeb;color:#92400e}
.dash-flash.error{border-color:#fca5a5;background:#fef2f2;color:#991b1b}
.do-confirm-form{display:inline-flex;gap:5px;align-items:center;margin:0}
.do-confirm-form input{width:96px;height:26px;padding:0 7px;border:1px solid var(--line-strong);border-radius:5px;font-size:11px}
.do-confirm-btn{height:26px;padding:0 10px;border:1px solid var(--strong);border-radius:5px;background:var(--strong);color:var(--on-strong);font-size:11px;font-weight:700;cursor:pointer;white-space:nowrap}
.do-confirm-btn:hover{background:var(--deep)}
.do-row-btn{display:inline-flex;align-items:center;height:26px;padding:0 9px;border:1px solid var(--line-strong);border-radius:5px;background:#fff;color:var(--ink);font-size:11px;font-weight:700;cursor:pointer;white-space:nowrap;text-decoration:none;vertical-align:middle}
.do-row-btn:hover{background:var(--mist)}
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
              <span class="chart-legend-dot" style="background:var(--chart-sale)"></span>Sales
            </div>
            <div class="chart-legend-item">
              <span class="chart-legend-dot" style="background:var(--chart-purchase)"></span>Purchase
            </div>
          </div>
        </div>
        <div class="chart-body">
          <div id="chart-sales"></div>
        </div>
      </div>

      {{-- 2-col: Profit + Top Buyers donut --}}
      <div class="charts-grid-2">
        <div class="chart-card">
          <div class="chart-card-head">
            <div><h3>Monthly Profit</h3><p>Sale less purchase</p></div>
            <div class="chart-legend">
              <div class="chart-legend-item"><span class="chart-legend-dot" style="background:var(--chart-profit)"></span>Profit</div>
              <div class="chart-legend-item"><span class="chart-legend-dot" style="background:var(--chart-loss)"></span>Loss</div>
            </div>
          </div>
          <div class="chart-body">
            <div id="chart-profit"></div>
          </div>
        </div>

        <div class="chart-card">
          <div class="chart-card-head">
            <div><h3>Top 5 Buyers</h3><p>By total sale amount</p></div>
          </div>
          <div id="chart-buyers"></div>
        </div>
      </div>

      {{-- Stock of every yarn: search, sort and a bar each --}}
      @php($lowStockTypes = $stockTypes->filter(fn ($bags) => $bags < 20)->count())
      <div class="chart-card" id="stock-by-type">
        <div class="chart-card-head">
          <div><h3>Stock by Type</h3><p>Bags in hand</p></div>
        </div>
        @if($stockTypes->isEmpty())
        <div class="chart-empty">No stock data</div>
        @else
        <div class="stock-chips">
          <span class="stock-chip total">Total Stock: {{ number_format($stockTypes->sum()) }} bags</span>
          <span class="stock-chip">Yarn Varieties: {{ $stockTypes->count() }}</span>
          <span class="stock-chip {{ $lowStockTypes ? 'low' : '' }}">Low Stock (&lt;20): {{ $lowStockTypes }} {{ $lowStockTypes === 1 ? 'item' : 'items' }}</span>
        </div>
        <div class="stock-tools">
          <label class="stock-search">
            <svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="11" cy="11" r="7"/><path d="m20 20-4-4"/></svg>
            <input id="stock-search" type="search" placeholder="Search yarn code or name…" aria-label="Search yarn code or name" autocomplete="off">
          </label>
          <label class="stock-sort">
            <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M7 4v16m0 0-3-3m3 3 3-3M13 6h8M13 11h6M13 16h4"/></svg>
            <select id="stock-sort" data-native-select aria-label="Sort the stock list">
              <option value="high">Sort: Highest to Lowest</option>
              <option value="low">Sort: Lowest to Highest</option>
              <option value="name">Sort: Yarn code</option>
            </select>
            <svg viewBox="0 0 24 24" aria-hidden="true"><path d="m6 9 6 6 6-6"/></svg>
          </label>
        </div>
        <div class="stock-box">
          <ul class="stock-list" id="stock-list" tabindex="0" aria-label="Bags in hand by yarn"></ul>
          <div class="stock-more" id="stock-more" hidden></div>
        </div>
        @endif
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
      <p>Net profit = Sale vouchers − Purchase vouchers. Stock is in bags, not rupees.</p>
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
const otherBuyers= @json($otherBuyers);

const SALE='var(--chart-sale)', PURCHASE='var(--chart-purchase)', PROFIT='var(--chart-profit)', LOSS='var(--chart-loss)';
const COLORS=[SALE,PURCHASE,'var(--chart-3)','var(--chart-4)','var(--chart-5)'], OTHER='var(--chart-other)';
const esc=text=>String(text).replace(/[&<>"]/g,c=>({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;'}[c]));
const rupees=v=>'Rs '+Number(v).toLocaleString('en-US',{maximumFractionDigits:2});
/* 78,819,125 is written 78.8M on the charts; the full amount shows under the mouse. */
const short=v=>{const n=Math.abs(v);const cut=(x,unit)=>(x<10?x.toFixed(1):x.toFixed(x<100&&unit==='M'?1:0)).replace(/\.0$/,'')+unit;return (v<0?'−':'')+(n>=999500?cut(n/1e6,'M'):n>=1000?cut(n/1e3,'k'):String(Math.round(n)))};
/* A round number for one step of the scale: 1, 2, 2.5 or 5 and zeros. */
const niceStep=rough=>{const power=10**Math.floor(Math.log10(rough));return [1,2,2.5,5,10].find(n=>n*power>=rough*.9999)*power};

/* ── BOX UNDER THE MOUSE ── */
const tip=document.createElement('div');
tip.className='chart-tip';tip.hidden=true;document.body.append(tip);
function tips(el,rowsOf){
  el.onpointermove=event=>{
    const mark=event.target.closest('[data-i]');
    if(!mark){tip.hidden=true;return}
    const {title,rows}=rowsOf(Number(mark.dataset.i));
    tip.innerHTML=`<b>${esc(title)}</b>`+rows.map(([color,label,value])=>`<div><span class="chart-legend-dot" style="background:${color}"></span>${esc(label)}<strong>${esc(value)}</strong></div>`).join('');
    tip.hidden=false;
    const x=event.clientX+14,y=event.clientY+14;
    tip.style.left=Math.max(6,x+tip.offsetWidth>innerWidth-6?event.clientX-tip.offsetWidth-14:x)+'px';
    tip.style.top=(y+tip.offsetHeight>innerHeight-6?event.clientY-tip.offsetHeight-14:y)+'px';
  };
  el.onpointerleave=()=>{tip.hidden=true};
}
/* A bar with round corners on its far end; it stands on (or hangs from) the zero line. */
function bar(x,zero,width,height,color,down=false){
  if(height<=0)return '';
  const h=Math.max(height,2),r=Math.min(4,width/2,h),d=down?1:-1;
  return `<path d="M${x},${zero}V${zero+d*(h-r)}Q${x},${zero+d*h} ${x+r},${zero+d*h}H${x+width-r}Q${x+width},${zero+d*h} ${x+width},${zero+d*(h-r)}V${zero}Z" fill="${color}"/>`;
}

/* ── BAR CHART (Sale vs Purchase) ── */
function barChart(el,a,b){
  if(!a.some(Number)&&!b.some(Number)){el.innerHTML='<div class="chart-empty">No data yet</div>';return}
  const W=el.clientWidth||600,H=220,L=46,R=6,T=18,B=26,plot=H-T-B,zero=T+plot;
  const tick=niceStep(Math.max(...a,...b)/4),top=tick*Math.ceil(Math.max(...a,...b)/tick-1e-9);
  const step=(W-L-R)/a.length,bw=Math.min(18,step*.34),size=v=>v/top*plot;
  let s=`<svg class="month-chart" width="100%" height="${H}" viewBox="0 0 ${W} ${H}" role="img" aria-label="Sales and purchase of each month. ${months.map((m,i)=>a[i]||b[i]?`${m}: sales ${rupees(a[i])}, purchase ${rupees(b[i])}.`:'').join(' ')}">`;
  for(let v=0;v<=top+tick/2;v+=tick){
    const y=zero-size(v);
    s+=`<line class="${v?'grid':'zero'}" x1="${L}" y1="${y}" x2="${W-R}" y2="${y}"/><text x="${L-8}" y="${y+3.5}" text-anchor="end">${short(v)}</text>`;
  }
  months.forEach((month,i)=>{
    const cx=L+i*step+step/2;
    s+=`<g data-i="${i}"><rect class="hit" x="${L+i*step}" y="${T}" width="${step}" height="${plot}"/>${bar(cx-bw-1,zero,bw,size(a[i]),SALE)}${bar(cx+1,zero,bw,size(b[i]),PURCHASE)}<text x="${cx}" y="${H-7}" text-anchor="middle">${month}</text></g>`;
  });
  el.innerHTML=s+'</svg>';
  tips(el,i=>({title:months[i],rows:[[SALE,'Sales',rupees(a[i])],[PURCHASE,'Purchase',rupees(b[i])]]}));
}

/* ── PROFIT CHART: green up is profit, red down is loss ── */
function profitChart(el,data){
  if(!data.some(Number)){el.innerHTML='<div class="chart-empty">No data</div>';return}
  const W=el.clientWidth||400,H=220,L=46,R=6,T=18,B=26,plot=H-T-B;
  const high=Math.max(...data,0),low=Math.min(...data,0),tick=niceStep((high-low)/4);
  const top=tick*Math.ceil(high/tick-1e-9),bottom=tick*Math.floor(low/tick+1e-9);
  /* Room for the amount at the end of a bar. */
  const pad=14,scale=(plot-pad*2)/(top-bottom),zero=T+pad+top*scale;
  const step=(W-L-R)/data.length,bw=Math.min(22,step*.6);
  let s=`<svg class="month-chart" width="100%" height="${H}" viewBox="0 0 ${W} ${H}" role="img" aria-label="Profit or loss of each month. ${months.map((m,i)=>data[i]?`${m}: ${data[i]>0?'profit':'loss'} ${rupees(Math.abs(data[i]))}.`:'').join(' ')}">`;
  for(let v=bottom;v<=top+tick/2;v+=tick){
    const y=zero-v*scale,isZero=Math.abs(v)<tick/2;
    s+=`<line class="${isZero?'zero':'grid'}" x1="${L}" y1="${y}" x2="${W-R}" y2="${y}"/><text x="${L-8}" y="${y+3.5}" text-anchor="end">${short(isZero?0:v)}</text>`;
  }
  const named=data.filter(Number).length<=6||step>=38;
  data.forEach((v,i)=>{
    const cx=L+i*step+step/2,end=zero-v*scale;
    s+=`<g data-i="${i}"><rect class="hit" x="${L+i*step}" y="${T}" width="${step}" height="${plot}"/>${bar(cx-bw/2,zero,bw,Math.abs(v)*scale,v<0?LOSS:PROFIT,v<0)}`;
    if(v&&named)s+=`<text class="bar-value" x="${Math.max(cx,L+18)}" y="${v<0?end+12:end-5}" text-anchor="middle">${short(v)}</text>`;
    s+=`<text x="${cx}" y="${H-7}" text-anchor="middle">${months[i]}</text></g>`;
  });
  el.innerHTML=s+'</svg>';
  tips(el,i=>({title:months[i],rows:[[data[i]<0?LOSS:data[i]>0?PROFIT:OTHER,data[i]<0?'Loss':'Profit',rupees(Math.abs(data[i]))]]}));
}

/* ── DONUT CHART (Buyers): the five biggest buyers, the rest together ── */
function buyersChart(el,data,others){
  const parts=data.filter(x=>x.total>0).map((x,i)=>({...x,color:COLORS[i]}));
  if(!parts.length){el.innerHTML='<div class="chart-empty">No data</div>';return}
  if(others.total>0)parts.push({name:`Other (${others.count})`,total:others.total,color:OTHER});
  const total=parts.reduce((sum,x)=>sum+x.total,0),percent=v=>(v/total*100).toFixed(v/total<.1?1:0)+'%';
  const around=2*Math.PI*56,gap=parts.length>1?2:0;
  let from=0;
  const rings=parts.map((x,i)=>{
    const length=x.total/total*around,ring=`<circle data-i="${i}" cx="70" cy="70" r="56" stroke="${x.color}" stroke-dasharray="${Math.max(length-gap,1)} ${around}" stroke-dashoffset="${-from}"/>`;
    from+=length;
    return ring;
  }).join('');
  el.innerHTML=`<div class="donut-layout">
    <div class="donut-ring"><svg viewBox="0 0 140 140" role="img" aria-label="Sale amount by buyer">${rings}</svg>
      <div class="donut-center"><span><strong>${short(total)}</strong>rupees</span></div>
    </div>
    <div class="donut-legend">${parts.map((x,i)=>`
      <div class="donut-legend-row" data-i="${i}">
        <div class="donut-legend-left"><span class="donut-legend-dot" style="background:${x.color}"></span>${x.url?`<a href="${esc(x.url)}" aria-label="Open ledger of ${esc(x.name)}">${esc(x.name)}</a>`:`<span>${esc(x.name)}</span>`}</div>
        <span class="donut-legend-val">${short(x.total)}</span>
      </div>`).join('')}</div>
  </div>`;
  tips(el,i=>({title:parts[i].name,rows:[[parts[i].color,percent(parts[i].total),rupees(parts[i].total)]]}));
}

/* ── STOCK LIST: every yarn with its bar; red under 20 bags ── */
function stockList(data){
  const list=document.getElementById('stock-list');
  if(!list)return;
  const search=document.getElementById('stock-search'),sort=document.getElementById('stock-sort'),more=document.getElementById('stock-more');
  const yarns=Object.entries(data).map(([name,v])=>({name,bags:Number(v),key:name.toLowerCase().replace(/\s+/g,'')}));
  const total=yarns.reduce((sum,x)=>sum+x.bags,0),max=Math.max(...yarns.map(x=>x.bags));
  const percent=v=>{const p=v/total*100;return p<.01?'<0.01%':p.toFixed(p<.1?2:1)+'%'};
  const orders={high:(a,b)=>b.bags-a.bags,low:(a,b)=>a.bags-b.bags,name:(a,b)=>a.name.localeCompare(b.name,'en',{numeric:true})};
  const showMore=()=>{
    const end=list.getBoundingClientRect().bottom-20;
    const hidden=[...list.querySelectorAll('.stock-row')].filter(row=>row.getBoundingClientRect().bottom>end+20).length;
    const atEnd=list.scrollTop+list.clientHeight>=list.scrollHeight-2;
    more.hidden=atEnd||!hidden;
    more.textContent=`+ ${hidden} more ${hidden===1?'variety':'varieties'}`;
  };
  const draw=()=>{
    const words=search.value.toLowerCase().split(/\s+/).filter(Boolean);
    const found=yarns.filter(x=>words.every(word=>x.key.includes(word))).sort(orders[sort.value]);
    list.innerHTML=found.map(x=>`
      <li class="stock-row${x.bags<20?' low':x.bags===max?' top':''}">
        <span class="stock-name" title="${esc(x.name)}">${esc(x.name)}</span>
        <span class="stock-track"><i style="width:${x.bags/max*100}%"></i>${x.bags<20?'<span class="stock-low">Low Stock</span>':''}</span>
        <strong>${x.bags.toLocaleString('en-US',{maximumFractionDigits:2})} ${x.bags===1?'bag':'bags'}</strong><small>(${percent(x.bags)})</small>
      </li>`).join('')||'<li class="chart-empty">No yarn found</li>';
    list.scrollTop=0;
    showMore();
  };
  search.addEventListener('input',draw);
  sort.addEventListener('change',draw);
  list.addEventListener('scroll',showMore,{passive:true});
  window.addEventListener('resize',showMore);
  draw();
}

/* ── RENDER — wait for layout then draw ── */
function renderAll(){
  barChart(document.getElementById('chart-sales'),sales,purchases);
  profitChart(document.getElementById('chart-profit'),profits);
  buyersChart(document.getElementById('chart-buyers'),buyers,otherBuyers);
}
/* render after paint so clientWidth is correct */
requestAnimationFrame(()=>requestAnimationFrame(renderAll));
stockList(stockTypes);
/* re-render on resize */
let _rt;window.addEventListener('resize',()=>{clearTimeout(_rt);_rt=setTimeout(renderAll,120)});

/* ── NOTES ── */
const notesEl=document.getElementById('dash-notes');
const statusEl=document.getElementById('notes-status');
notesEl.value=localStorage.getItem('{{ app(App\Demo\DemoSite::class)->browserKey('fm-dash-notes') }}')||'';
let t;
notesEl.addEventListener('input',()=>{
  statusEl.textContent='Saving…';
  clearTimeout(t);
  t=setTimeout(()=>{localStorage.setItem('{{ app(App\Demo\DemoSite::class)->browserKey('fm-dash-notes') }}',notesEl.value);statusEl.textContent='Saved ✓'},300);
});
</script>
</body>
</html>
