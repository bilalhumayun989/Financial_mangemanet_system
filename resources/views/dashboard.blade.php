<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width,initial-scale=1">
  <title>Dashboard · Financial Management System</title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800;900&display=swap" rel="stylesheet">
</head>
<body>
@include('components.main-navigation')

<style>
/* Dashboard-specific styles built on design-system */
body{background:#f7f9fc}
.db-wrap{max-width:1600px;margin:0 auto;padding:30px clamp(14px,2.5vw,52px) 56px}

/* Page header */
.db-header{display:flex;justify-content:space-between;align-items:center;gap:16px;margin-bottom:28px;flex-wrap:wrap}
.db-brand{display:flex;align-items:center;gap:14px}
.db-logo{width:48px;height:48px;background:#0a0f1a;color:#8DFFF9;border-radius:14px;display:grid;place-items:center;font-size:14px;font-weight:900;letter-spacing:-1px;flex-shrink:0}
.db-brand h1{font-size:22px;font-weight:800;letter-spacing:-.5px;margin-bottom:3px;color:#0a0f1a}
.db-brand p{font-size:12px;color:#64748b;margin:0}
.db-filter{display:flex;align-items:center;gap:8px;flex-wrap:wrap}
.db-filter-btn{
  height:36px;padding:0 14px;border-radius:8px;
  border:1px solid #e2e8f0;background:#fff;
  color:#374151;font-size:12.5px;font-weight:600;text-decoration:none;
  display:inline-flex;align-items:center;transition:all .12s;
}
.db-filter-btn:hover{border-color:#8DFFF9;color:#0a0f1a}
.db-filter-btn.active{background:#0a0f1a;color:#8DFFF9;border-color:#0a0f1a}
.db-date{font-size:12px;color:#94a3b8;white-space:nowrap}

/* Stats grid */
.db-stats{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:14px;margin-bottom:22px}
.db-stat{
  padding:20px 22px;border-radius:14px;background:#fff;
  border:1px solid #e2e8f0;box-shadow:0 2px 8px rgba(0,0,0,0.05);
  text-decoration:none;transition:all .2s;display:block;
}
.db-stat:hover{transform:translateY(-3px);box-shadow:0 8px 24px rgba(0,0,0,.1);border-color:#8DFFF9}
.db-stat-label{display:flex;align-items:center;gap:8px;font-size:11px;font-weight:700;text-transform:uppercase;letter-spacing:.5px;color:#64748b;margin-bottom:12px}
.db-stat-dot{width:8px;height:8px;border-radius:50%;background:#8DFFF9}
.db-stat.red .db-stat-dot{background:#ef4444}
.db-stat-value{font-size:24px;font-weight:800;letter-spacing:-.6px;color:#0a0f1a}
.db-stat.red .db-stat-value{color:#dc2626}
.db-stat-unit{font-size:12px;font-weight:600;color:#94a3b8;margin-left:5px}
.db-stat-nodata{font-size:13px;font-weight:500;color:#94a3b8}

/* Quick actions */
.db-quick-card{background:#fff;border:1px solid #e2e8f0;border-radius:14px;padding:20px 22px;margin-bottom:22px;box-shadow:0 2px 8px rgba(0,0,0,.04)}
.db-card-header{display:flex;align-items:center;justify-content:space-between;margin-bottom:16px}
.db-card-title{font-size:14px;font-weight:700;color:#0a0f1a}
.db-card-sub{font-size:12px;color:#94a3b8}
.db-actions{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:10px}
.db-action{
  display:flex;align-items:center;justify-content:space-between;gap:8px;
  padding:12px 14px;border:1px solid #e2e8f0;border-radius:10px;
  background:#fff;text-decoration:none;color:#0a0f1a;
  font-size:12.5px;font-weight:600;transition:all .15s;
}
.db-action:hover{background:#f7f9fc;border-color:#8DFFF9;transform:translateY(-1px)}
.db-action kbd{font:10.5px inherit;padding:3px 7px;border-radius:5px;background:#f1f5f9;color:#64748b;border:1px solid #e2e8f0}

/* Charts grid */
.db-charts{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:14px;margin-bottom:22px}
.db-chart-card{background:#fff;border:1px solid #e2e8f0;border-radius:14px;padding:20px 22px;box-shadow:0 2px 8px rgba(0,0,0,.04)}
.db-chart-title{font-size:14px;font-weight:700;color:#0a0f1a;margin-bottom:4px}
.db-chart-sub{font-size:12px;color:#94a3b8;margin-bottom:16px}
.db-svg-chart{height:200px;width:100%;display:block}
.db-chart-empty{height:200px;display:grid;place-items:center;color:#94a3b8;font-size:13px}
.db-donut-wrap{display:flex;align-items:center;justify-content:center;gap:24px;min-height:200px}
.db-donut{width:140px;height:140px;border-radius:50%;position:relative;flex-shrink:0}
.db-donut::after{content:'';position:absolute;inset:34px;border-radius:50%;background:#fff}
.db-legend{display:flex;flex-direction:column;gap:9px;font-size:12px;color:#374151}
.db-legend-row{display:flex;align-items:center;gap:8px}
.db-legend-dot{width:9px;height:9px;border-radius:3px;flex-shrink:0}

/* Tables row */
.db-tables{display:grid;grid-template-columns:1.3fr 1fr 1fr;gap:14px;margin-bottom:22px}
.db-table-card{background:#fff;border:1px solid #e2e8f0;border-radius:14px;overflow:hidden;box-shadow:0 2px 8px rgba(0,0,0,.04)}
.db-table-header{padding:16px 20px 14px;border-bottom:1px solid #f1f5f9}
.db-table-title{font-size:13.5px;font-weight:700;color:#0a0f1a}
.db-table-scroll{overflow:auto}
.db-mini-table{width:100%;border-collapse:collapse;font-size:12px;white-space:nowrap}
.db-mini-table th{text-align:left;padding:9px 14px;background:#f8fafc;color:#94a3b8;font-size:10px;font-weight:700;text-transform:uppercase;letter-spacing:.5px}
.db-mini-table td{padding:10px 14px;border-top:1px solid #f1f5f9;color:#374151}
.db-mini-table .empty-row td{text-align:center;padding:24px;color:#94a3b8;font-style:italic}

/* Notes */
.db-lower{display:grid;grid-template-columns:2fr 1fr;gap:14px;margin-bottom:22px}
.db-info-card{background:linear-gradient(135deg,#0a0f1a,#1e293b);border-radius:14px;padding:22px 24px;color:#fff;border:1px solid #0a0f1a}
.db-info-card h3{font-size:15px;font-weight:700;margin-bottom:10px;color:#8DFFF9}
.db-info-card p{font-size:12.5px;color:#94a3b8;margin-bottom:8px;line-height:1.6}
.db-info-card p:last-child{margin-bottom:0}
.db-notes-card{background:#fff;border:1px solid #e2e8f0;border-radius:14px;padding:20px 22px;box-shadow:0 2px 8px rgba(0,0,0,.04)}
.db-notes-textarea{width:100%;border:1px solid #e2e8f0;border-radius:8px;padding:12px;min-height:130px;resize:vertical;font-size:13px;color:#0a0f1a;line-height:1.5}
.db-notes-textarea:focus{outline:none;border-color:#00C9C0;box-shadow:0 0 0 3px rgba(141,255,249,.18)}
.db-notes-status{font-size:11px;color:#94a3b8;margin-top:6px}

/* Footer */
.db-footer{text-align:right;font-size:11px;color:#94a3b8;margin-top:8px}

/* Accent stripe on stat cards */
.db-stat{border-top:3px solid transparent}
.db-stat:nth-child(4n+1){border-top-color:#8DFFF9}
.db-stat:nth-child(4n+2){border-top-color:#0a0f1a}
.db-stat:nth-child(4n+3){border-top-color:#8DFFF9}
.db-stat:nth-child(4n+4){border-top-color:#0a0f1a}

@media(max-width:1200px){.db-charts{grid-template-columns:1fr 1fr}.db-tables{grid-template-columns:1fr 1fr}.db-tables .db-table-card:first-child{grid-column:span 2}}
@media(max-width:900px){.db-stats{grid-template-columns:repeat(2,minmax(0,1fr))}.db-actions{grid-template-columns:repeat(2,minmax(0,1fr))}.db-lower{grid-template-columns:1fr}}
@media(max-width:650px){.db-header{flex-direction:column;align-items:flex-start}.db-charts{grid-template-columns:1fr}.db-tables{grid-template-columns:1fr}.db-tables .db-table-card:first-child{grid-column:auto}}
@media(max-width:420px){.db-stats{grid-template-columns:1fr}.db-actions{grid-template-columns:1fr}}
</style>

<main class="db-wrap">
  <!-- Header -->
  <header class="db-header">
    <div class="db-brand">
      <div class="db-logo" aria-hidden="true">FM</div>
      <div>
        <h1>Financial Management System</h1>
        <p>Yarn Finance · Dashboard</p>
      </div>
    </div>
    <div class="db-filter">
      <span class="db-date">📅 {{ now()->format('D, d M Y') }}</span>
      <a class="db-filter-btn {{ $range==='today'?'active':'' }}" href="{{ route('dashboard',['range'=>'today']) }}">Today</a>
      <a class="db-filter-btn {{ $range==='month'?'active':'' }}" href="{{ route('dashboard',['range'=>'month']) }}">Month</a>
      <a class="db-filter-btn {{ $range==='year'?'active':'' }}" href="{{ route('dashboard',['range'=>'year']) }}">Year</a>
    </div>
  </header>

  <!-- Stats -->
  <section class="db-stats" aria-label="Financial summary">
    @php($metrics = [
      ['Total Sales',$sale,'Rs','sale-voucher',false,$hasSale],
      ['Total Purchase',$purchase,'Rs','purchase-voucher',false,$hasPurchase],
      ['Net Profit / Loss',$sale-$purchase,'Rs','income-statement',true,$hasSale||$hasPurchase],
      ['Stock in Hand',$stock,'bags','inventory-management',false,$effective->isNotEmpty()],
      ['Cash Balance',$cashBalance,'Rs','cash-detail',false,$cashEntries->isNotEmpty()],
      ['Receivable',$receivable,'Rs','balance-sheet',false,$hasReceivable],
      ['Payable',$payable,'Rs','balance-sheet',false,$hasPayable],
      ['Pending DOs',$pendingDos->count(),'orders','delivery-order',true,$pendingDos->isNotEmpty()],
    ])
    @foreach($metrics as [$label,$value,$unit,$slug,$red,$hasData])
    <a class="db-stat {{ $red?'red':'' }}" href="{{ route('business.page',$slug) }}">
      <div class="db-stat-label"><span class="db-stat-dot"></span>{{ $label }}</div>
      <div class="db-stat-value">
        @if(!$hasData)
          <span class="db-stat-nodata">No data</span>
        @elseif($unit==='Rs')
          {{ number_format((float)$value,2) }}<span class="db-stat-unit">Rs</span>
        @else
          {{ number_format((float)$value,0) }}<span class="db-stat-unit">{{ $unit }}</span>
        @endif
      </div>
    </a>
    @endforeach
  </section>

  <!-- Quick Actions -->
  <div class="db-quick-card">
    <div class="db-card-header">
      <div class="db-card-title">Quick Actions</div>
      <div class="db-card-sub">Jump to any screen fast</div>
    </div>
    <div class="db-actions">
      @foreach([
        ['Add Party','1','parties'],
        ['Purchase Order','2','purchase-order'],
        ['Purchase Voucher','4','purchase-voucher'],
        ['Sales Order','6','sales-order'],
        ['Sale Voucher','8','sale-voucher'],
        ['Delivery Order','9','delivery-order'],
        ['Cash Detail','R','cash-detail'],
        ['Search','P','searching-program'],
      ] as [$label,$key,$slug])
      <a class="db-action" href="{{ $slug==='parties'?route('parties.index'):route('business.page',$slug) }}">
        <span>{{ $label }}</span>
        <kbd>⇧{{ $key }}</kbd>
      </a>
      @endforeach
    </div>
  </div>

  <!-- Charts -->
  <div class="db-charts">
    <div class="db-chart-card">
      <div class="db-chart-title">Sale vs Purchase</div>
      <div class="db-chart-sub">Monthly · {{ now()->year }}</div>
      <div id="chart-sales" class="db-svg-chart"></div>
    </div>
    <div class="db-chart-card">
      <div class="db-chart-title">Profit by Month</div>
      <div class="db-chart-sub">Sale less purchase · {{ now()->year }}</div>
      <div id="chart-profit" class="db-svg-chart"></div>
    </div>
    <div class="db-chart-card">
      <div class="db-chart-title">Stock by Yarn Type</div>
      <div class="db-chart-sub">Bags currently in hand</div>
      <div id="chart-stock" class="db-donut-wrap"></div>
    </div>
    <div class="db-chart-card">
      <div class="db-chart-title">Top 5 Buyers</div>
      <div class="db-chart-sub">By sale amount</div>
      <div id="chart-buyers" class="db-svg-chart"></div>
    </div>
  </div>

  <!-- Tables -->
  <div class="db-tables">
    <div class="db-table-card">
      <div class="db-table-header"><div class="db-table-title">Recent Sales &amp; Purchases</div></div>
      <div class="db-table-scroll">
        <table class="db-mini-table">
          <thead><tr><th>Date</th><th>Type</th><th>Party</th><th>Ref</th><th>Amount</th></tr></thead>
          <tbody>
            @forelse($recent as $entry)
            <tr>
              <td>{{ $entry->entry_date->format('d M Y') }}</td>
              <td>{{ $entry->page==='sale-voucher'?'Sale':'Purchase' }}</td>
              <td>{{ $entry->party?->name ?? '—' }}</td>
              <td>{{ $entry->reference ?? '—' }}</td>
              <td>Rs {{ number_format((float)$entry->amount,2) }}</td>
            </tr>
            @empty
            <tr class="empty-row"><td colspan="5">No data yet</td></tr>
            @endforelse
          </tbody>
        </table>
      </div>
    </div>
    <div class="db-table-card">
      <div class="db-table-header"><div class="db-table-title">Pending DOs</div></div>
      <div class="db-table-scroll">
        <table class="db-mini-table">
          <thead><tr><th>Date</th><th>Ref</th><th>Buyer</th><th>Bags</th></tr></thead>
          <tbody>
            @forelse($pendingDos as $entry)
            <tr>
              <td>{{ $entry->entry_date->format('d M Y') }}</td>
              <td>{{ $entry->reference ?? '—' }}</td>
              <td>{{ $entry->party?->name ?? '—' }}</td>
              <td>{{ number_format((float)$entry->quantity,0) }}</td>
            </tr>
            @empty
            <tr class="empty-row"><td colspan="4">No pending DOs</td></tr>
            @endforelse
          </tbody>
        </table>
      </div>
    </div>
    <div class="db-table-card">
      <div class="db-table-header"><div class="db-table-title">Payments Due</div></div>
      <div class="db-table-scroll">
        <table class="db-mini-table">
          <thead><tr><th>Date</th><th>Party</th><th>Type</th><th>Amount</th></tr></thead>
          <tbody>
            @forelse($duePayments as $entry)
            <tr>
              <td>{{ $entry->entry_date->format('d M Y') }}</td>
              <td>{{ $entry->party?->name ?? '—' }}</td>
              <td>{{ $entry->page==='sale-voucher'?'Recv':'Payable' }}</td>
              <td>Rs {{ number_format((float)$entry->amount,2) }}</td>
            </tr>
            @empty
            <tr class="empty-row"><td colspan="4">No payments due</td></tr>
            @endforelse
          </tbody>
        </table>
      </div>
    </div>
  </div>

  <!-- Lower: Info + Notes -->
  <div class="db-lower">
    <div class="db-info-card">
      <h3>At a Glance</h3>
      <p>Summary figures reflect the selected date range (Today / Month / Year). Graphs show the full calendar year.</p>
      <p>Net profit/loss is calculated from saved sale vouchers less saved purchase vouchers. Stock counts are in bags, not rupees.</p>
      <p>Use the Quick Actions above or keyboard shortcuts (Shift + key) to jump to any screen instantly.</p>
    </div>
    <div class="db-notes-card">
      <div class="db-card-header" style="margin-bottom:12px">
        <div class="db-card-title">Notes &amp; Reminders</div>
      </div>
      <textarea class="db-notes-textarea" id="dashboard-notes" placeholder="Add a reminder or note…" aria-label="Dashboard notes"></textarea>
      <div class="db-notes-status" id="notes-status">Notes save in this browser.</div>
    </div>
  </div>

  <footer class="db-footer">Tab / arrow keys to navigate · Enter to open · Esc to go back</footer>
</main>

<script>
const months=@json($months),
      sales=@json($monthlySale),
      purchases=@json($monthlyPurchase),
      profits=@json($monthlyProfit),
      stockTypes=@json($stockTypes),
      buyers=@json($topBuyers->map(fn($b)=>['name'=>$b->party?->name??'Buyer','total'=>(float)$b->total])->values());

const C1='#0a0f1a', C2='#8DFFF9', C3='#64748b', C4='#00C9C0';
const colors=[C1,C2,'#1e293b','#6bf5ef','#334155','#a7f3ef'];

function emptyChart(el){el.innerHTML='<div class="db-chart-empty">No data yet</div>'}

function barChart(el,a,b){
  if(!a.some(Number)&&!b.some(Number)){emptyChart(el);return}
  const W=520,H=200,L=38,R=8,T=8,B=28,plot=H-T-B;
  const max=Math.max(...a,...b,1),step=(W-L-R)/a.length,bw=Math.min(12,step*.28);
  let s=`<svg class="db-svg-chart" viewBox="0 0 ${W} ${H}" role="img" aria-label="Monthly sales bar chart">`;
  for(let j=0;j<4;j++){const y=T+plot*j/3;s+=`<line x1="${L}" y1="${y}" x2="${W-R}" y2="${y}" stroke="#f1f5f9" stroke-width="1"/><text x="${L-5}" y="${y+4}" text-anchor="end" font-size="9" fill="#94a3b8">${Math.round(max*(1-j/3)/1000)}k</text>`}
  a.forEach((v,i)=>{const x=L+i*step+step/2;
    [[0,v,C1],[1,b[i],C2]].forEach(([n,val,col])=>{const h=val/max*plot;s+=`<rect x="${x+(n?2:-bw-2)}" y="${T+plot-h}" width="${bw}" height="${h}" rx="2" fill="${col}"/>`});
    s+=`<text x="${x}" y="${H-7}" text-anchor="middle" font-size="9" fill="#94a3b8">${months[i]}</text>`;
  });
  el.innerHTML=s+'</svg>';
}

function lineChart(el,data){
  if(!data.some(Number)){emptyChart(el);return}
  const W=520,H=200,L=38,R=8,T=10,B=28,plot=H-T-B;
  const max=Math.max(...data.map(Math.abs),1),step=(W-L-R)/(data.length-1),zero=T+plot/2;
  const pts=data.map((v,i)=>`${L+i*step},${zero-v/max*plot*.46}`).join(' ');
  let s=`<svg class="db-svg-chart" viewBox="0 0 ${W} ${H}" role="img" aria-label="Monthly profit line chart">
    <line x1="${L}" y1="${zero}" x2="${W-R}" y2="${zero}" stroke="#e2e8f0" stroke-width="1.5"/>
    <polyline points="${pts}" fill="none" stroke="${C4}" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"/>`;
  data.forEach((v,i)=>{const x=L+i*step,y=zero-v/max*plot*.46;s+=`<circle cx="${x}" cy="${y}" r="3.5" fill="${C4}"/><text x="${x}" y="${H-7}" text-anchor="middle" font-size="9" fill="#94a3b8">${months[i]}</text>`});
  el.innerHTML=s+'</svg>';
}

function donutChart(el,data){
  const entries=Object.entries(data).filter(([,v])=>Number(v)>0);
  if(!entries.length){el.innerHTML='<div class="db-chart-empty">No data yet</div>';return}
  const total=entries.reduce((s,[,v])=>s+Number(v),0);
  let angle=0;
  const stops=entries.map(([,v],i)=>{const start=angle;angle+=Number(v)/total*360;return `${colors[i%colors.length]} ${start}deg ${angle}deg`}).join(',');
  el.innerHTML=`<div class="db-donut" style="background:conic-gradient(${stops})" aria-hidden="true"></div><div class="db-legend">${entries.slice(0,5).map(([name,v],i)=>`<div class="db-legend-row"><span class="db-legend-dot" style="background:${colors[i%colors.length]}"></span><span>${name} · <strong>${Number(v).toLocaleString()}</strong></span></div>`).join('')}</div>`;
}

function buyersChart(el,data){
  if(!data.length||!data.some(x=>x.total)){emptyChart(el);return}
  const W=520,H=200,L=120,R=30,row=36,max=Math.max(...data.map(x=>x.total),1);
  let s=`<svg class="db-svg-chart" viewBox="0 0 ${W} ${H}" role="img" aria-label="Top buyers chart">`;
  data.forEach((x,i)=>{const y=14+i*row,w=(W-L-R)*x.total/max;
    s+=`<text x="${L-10}" y="${y+15}" text-anchor="end" font-size="11" fill="#374151">${x.name.slice(0,18)}</text>`;
    s+=`<rect x="${L}" y="${y}" width="${w}" height="22" rx="4" fill="${i%2===0?C1:C2}"/>`;
    s+=`<text x="${Math.min(L+w+6,W-20)}" y="${y+15}" font-size="10" fill="#64748b">${Math.round(x.total/1000)}k</text>`;
  });
  el.innerHTML=s+'</svg>';
}

barChart(document.getElementById('chart-sales'),sales,purchases);
lineChart(document.getElementById('chart-profit'),profits);
donutChart(document.getElementById('chart-stock'),stockTypes);
buyersChart(document.getElementById('chart-buyers'),buyers);

// Notes persistence
const notesEl=document.getElementById('dashboard-notes');
const statusEl=document.getElementById('notes-status');
notesEl.value=localStorage.getItem('fm-dash-notes')||'';
let saveTimer;
notesEl.addEventListener('input',()=>{
  statusEl.textContent='Saving…';
  clearTimeout(saveTimer);
  saveTimer=setTimeout(()=>{localStorage.setItem('fm-dash-notes',notesEl.value);statusEl.textContent='Saved ✓'},300);
});
</script>
</body>
</html>
