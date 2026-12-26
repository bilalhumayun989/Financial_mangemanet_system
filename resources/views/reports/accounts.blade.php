<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width,initial-scale=1">
  <title>{{ $title }} · Financial Management System</title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800;900&display=swap" rel="stylesheet">
  <style>
  body{background:#f7f9fc}
  .rp-wrap{max-width:1600px;margin:0 auto;padding:26px clamp(14px,2.5vw,52px) 54px}
  .rp-header{display:flex;justify-content:space-between;align-items:center;gap:14px;margin-bottom:22px;flex-wrap:wrap}
  .rp-header h1{font-size:24px;font-weight:800;letter-spacing:-.5px;color:#0a0f1a}
  .rp-header p{font-size:12.5px;color:#64748b;margin-top:3px}
  .rp-actions{display:flex;gap:8px;flex-wrap:wrap}
  .rp-btn{height:38px;padding:0 16px;border:1px solid #d1d9e0;border-radius:7px;background:#fff;color:#0a0f1a;font-size:12.5px;font-weight:600;cursor:pointer;text-decoration:none;display:inline-flex;align-items:center;transition:all .12s;white-space:nowrap}
  .rp-btn:hover{border-color:#8DFFF9;background:#f7fcfc}

  /* Filter */
  .rp-filter{display:flex;align-items:flex-end;gap:12px;padding:16px 20px;background:#fff;border:1px solid #e2e8f0;border-radius:12px;margin-bottom:18px;flex-wrap:wrap;box-shadow:0 2px 8px rgba(0,0,0,.04)}
  .rp-filter-field{display:flex;flex-direction:column;gap:4px}
  .rp-filter-field label{font-size:11px;font-weight:700;text-transform:uppercase;letter-spacing:.4px;color:#64748b}
  .rp-filter-field input,.rp-filter-field select{height:38px;padding:0 10px;border:1px solid #d1d9e0;border-radius:7px;min-width:160px;font-size:13px;color:#0a0f1a;background:#fff}
  .rp-filter-field input:focus,.rp-filter-field select:focus{outline:none;border-color:#00C9C0;box-shadow:0 0 0 3px rgba(141,255,249,.18)}

  /* Stat cards */
  .rp-stats{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:14px;margin-bottom:18px}
  .rp-stat{padding:18px 20px;background:#fff;border:1px solid #e2e8f0;border-radius:12px;border-left:3px solid #8DFFF9;box-shadow:0 2px 8px rgba(0,0,0,.04)}
  .rp-stat span{display:block;font-size:11px;font-weight:700;text-transform:uppercase;letter-spacing:.4px;color:#64748b}
  .rp-stat strong{display:block;font-size:20px;font-weight:800;letter-spacing:-.4px;color:#0a0f1a;margin-top:7px}

  /* Table card */
  .rp-card{background:#fff;border:1px solid #e2e8f0;border-radius:12px;overflow:hidden;box-shadow:0 2px 8px rgba(0,0,0,.04);margin-bottom:18px}
  .rp-card-inner{padding:20px 22px}
  .rp-card-title{font-size:15px;font-weight:700;color:#0a0f1a;margin-bottom:14px}
  .rp-table-scroll{overflow:auto}
  .rp-table{width:100%;border-collapse:collapse;font-size:12.5px;white-space:nowrap}
  .rp-table th{text-align:left;padding:10px 14px;background:#f8fafc;color:#94a3b8;font-size:10.5px;font-weight:700;text-transform:uppercase;letter-spacing:.5px;border-bottom:1px solid #f1f5f9}
  .rp-table td{padding:10px 14px;border-bottom:1px solid #f8fafc;color:#374151}
  .rp-table tbody tr:hover{background:#fafcff}
  .rp-table .num{text-align:right;font-variant-numeric:tabular-nums}
  .rp-table .positive{color:#166534}
  .rp-table .negative{color:#dc2626}
  .rp-table .empty-row td{text-align:center;padding:32px;color:#94a3b8;font-style:italic}
  .rp-table tfoot td{font-weight:700;background:#f1f5f9;border-top:2px solid #e2e8f0}

  /* Selected ledger */
  .rp-party-title{font-size:15px;font-weight:700;color:#0a0f1a;margin-bottom:14px;padding:12px 16px;background:#f0fdfc;border:1px solid rgba(141,255,249,.4);border-radius:8px}
  .rp-hint{font-size:11.5px;color:#94a3b8;margin-top:12px;padding:10px 14px;background:#f8fafc;border-radius:7px}

  @media(max-width:900px){.rp-stats{grid-template-columns:1fr}.rp-filter{flex-direction:column;align-items:stretch}.rp-filter-field input,.rp-filter-field select{min-width:0}}
  @media(max-width:650px){.rp-wrap{padding:18px 14px 36px}.rp-header{flex-direction:column;align-items:flex-start}}
  @media print{body{background:#fff}.rp-filter,.rp-actions,.app-nav,.page-toolbar{display:none!important}.rp-wrap{padding:5mm}.rp-card{border:0;box-shadow:none}}
  </style>
</head>
<body>
@include('components.main-navigation')

<main class="rp-wrap">
  <header class="rp-header">
    <div>
      <h1>{{ $title }}</h1>
      <p>Accounts reports · Values calculated from saved parties and entries.</p>
    </div>
    <div class="rp-actions">
      <a class="rp-btn" href="{{ route('dashboard') }}">Dashboard</a>
      <a class="rp-btn" href="{{ route('business.page','cash-detail') }}">Cash Detail</a>
      @if(isset($preview)&&$preview || isset($ledgerPreview)&&$ledgerPreview)
        <button class="rp-btn" onclick="window.print()">🖨 Print</button>
      @endif
    </div>
  </header>

  <form class="rp-filter" method="get">
    <div class="rp-filter-field">
      <label>From Date</label>
      <input type="date" name="from" value="{{ $from?->toDateString() }}">
    </div>
    <div class="rp-filter-field">
      <label>To Date</label>
      <input type="date" name="to" value="{{ $to?->toDateString() }}">
    </div>
    @if(in_array($reportKey,['selected-ledger','selected-ledger-cash-flow']))
    <div class="rp-filter-field">
      <label>Party</label>
      <select name="party_id">
        <option value="">Select party</option>
        @foreach($parties as $party)<option value="{{ $party->id }}" @selected($selectedParty?->id===$party->id)>{{ $party->name }} · {{ $party->type }}</option>@endforeach
      </select>
    </div>
    @endif
    <div class="rp-filter-field" style="justify-content:flex-end">
      <label>&nbsp;</label>
      <button class="rp-btn" style="background:#0a0f1a;color:#8DFFF9;border-color:#0a0f1a">Show Report</button>
    </div>
  </form>

  @if(in_array($reportKey,['chart-of-accounts','account-index','trial-balance','ledger-summary']))
  @if($reportKey==='trial-balance' && ($trialBalanceParty ?? null))
  <p class="rp-hint">Trial Balance for {{ $trialBalanceParty->name }} · {{ $trialBalanceParty->type }}</p>
  @endif
  <div class="rp-stats">
    <div class="rp-stat"><span>Accounts</span><strong>{{ $partyRows->count() }}</strong></div>
    <div class="rp-stat"><span>Total Debit Balance</span><strong>Rs {{ number_format($totals['debit'],2) }}</strong></div>
    <div class="rp-stat"><span>Total Credit Balance</span><strong>Rs {{ number_format($totals['credit'],2) }}</strong></div>
  </div>
  <div class="rp-card">
    <div class="rp-table-scroll">
      <table class="rp-table">
        <thead><tr>
          @if($reportKey==='trial-balance')
            <th>Account</th><th>Type</th><th class="num">Debit (Rs)</th><th class="num">Credit (Rs)</th><th class="num">Running Balance (Rs)</th>
          @elseif($reportKey==='ledger-summary')
            <th>Account</th><th>Type</th><th class="num">Sales</th><th class="num">Purchases</th><th class="num">Cash In</th><th class="num">Cash Out</th><th class="num">Balance</th>
          @elseif($reportKey==='account-index')
            <th>Account</th><th>Type</th><th>Phone</th><th>City</th><th class="num">Opening Balance</th><th class="num">Current Balance</th>
          @else
            <th>Code</th><th>Account Name</th><th>Account Group</th><th class="num">Opening Balance</th><th class="num">Sales</th><th class="num">Purchases</th><th class="num">Current Balance</th>
          @endif
        </tr></thead>
        <tbody>
          @php($runningTrialBalance = 0)
          @forelse($partyRows as $row)
          <tr>
            @if($reportKey==='trial-balance')
              @php($runningTrialBalance += $row['debit'] - $row['credit'])
              <td><x-ledger-link :party="$row['party']->id" :from="$from" :to="$to">{{ $row['party']->name }}</x-ledger-link></td><td>{{ $row['party']->type }}</td><td class="num">{{ number_format($row['debit'],2) }}</td><td class="num">{{ number_format($row['credit'],2) }}</td><td class="num {{ $runningTrialBalance<0?'negative':'positive' }}">{{ number_format(abs($runningTrialBalance),2) }} {{ $runningTrialBalance<0?'Cr':'Dr' }}</td>
            @elseif($reportKey==='ledger-summary')
              <td><x-ledger-link :party="$row['party']->id" :from="$from" :to="$to">{{ $row['party']->name }}</x-ledger-link></td><td>{{ $row['party']->type }}</td><td class="num">@if($row['sales'] > 0)<a class="r-link" title="Open these sales" href="{{ route('accounts.report',array_filter(['report'=>'daily-sale-paper','buyer_id'=>$row['party']->id,'from'=>$from?->toDateString(),'to'=>$to?->toDateString(),'preview'=>1])) }}">{{ number_format($row['sales'],2) }}</a>@else{{ number_format($row['sales'],2) }}@endif</td><td class="num">@if($row['purchases'] > 0)<a class="r-link" title="Open these purchases" href="{{ route('accounts.report',array_filter(['report'=>'purchase-paper','buyer_id'=>$row['party']->id,'from'=>$from?->toDateString(),'to'=>$to?->toDateString(),'preview'=>1])) }}">{{ number_format($row['purchases'],2) }}</a>@else{{ number_format($row['purchases'],2) }}@endif</td><td class="num">@if($row['cash_in'] > 0)<a class="r-link" title="Open posted cash entries" href="{{ route('accounts.report',array_filter(['report'=>'selected-ledger-cash-flow','party_id'=>$row['party']->id,'from'=>$from?->toDateString(),'to'=>$to?->toDateString(),'preview'=>1])) }}">{{ number_format($row['cash_in'],2) }}</a>@else{{ number_format($row['cash_in'],2) }}@endif</td><td class="num">@if($row['cash_out'] > 0)<a class="r-link" title="Open posted cash entries" href="{{ route('accounts.report',array_filter(['report'=>'selected-ledger-cash-flow','party_id'=>$row['party']->id,'from'=>$from?->toDateString(),'to'=>$to?->toDateString(),'preview'=>1])) }}">{{ number_format($row['cash_out'],2) }}</a>@else{{ number_format($row['cash_out'],2) }}@endif</td><td class="num {{ $row['balance']<0?'negative':'positive' }}">{{ number_format(abs($row['balance']),2) }} {{ $row['balance']<0?'Cr':'Dr' }}</td>
            @elseif($reportKey==='account-index')
              <td><x-ledger-link :party="$row['party']->id" :from="$from" :to="$to">{{ $row['party']->name }}</x-ledger-link></td><td>{{ $row['party']->type }}</td><td>{{ $row['party']->phone ?: '—' }}</td><td>{{ $row['party']->city ?: '—' }}</td><td class="num">{{ number_format($row['opening'],2) }}</td><td class="num {{ $row['balance']<0?'negative':'positive' }}">{{ number_format(abs($row['balance']),2) }} {{ $row['balance']<0?'Cr':'Dr' }}</td>
            @else
              <td>{{ str_pad((string)$row['party']->id,5,'0',STR_PAD_LEFT) }}</td><td><x-ledger-link :party="$row['party']->id" :from="$from" :to="$to">{{ $row['party']->name }}</x-ledger-link></td><td>{{ $row['party']->type }}</td><td class="num">{{ number_format($row['opening'],2) }}</td><td class="num">{{ number_format($row['sales'],2) }}</td><td class="num">{{ number_format($row['purchases'],2) }}</td><td class="num {{ $row['balance']<0?'negative':'positive' }}">{{ number_format(abs($row['balance']),2) }} {{ $row['balance']<0?'Cr':'Dr' }}</td>
            @endif
          </tr>
          @empty
          <tr class="empty-row"><td colspan="8">No data yet</td></tr>
          @endforelse
        </tbody>
        @if($reportKey==='trial-balance')
        <tfoot><tr><td colspan="2">Total</td><td class="num">{{ number_format($totals['debit'],2) }}</td><td class="num">{{ number_format($totals['credit'],2) }}</td><td class="num">{{ number_format(abs($totals['debit']-$totals['credit']),2) }} {{ $totals['debit']<$totals['credit']?'Cr':'Dr' }}</td></tr></tfoot>
        @endif
      </table>
    </div>
  </div>
  <p class="rp-hint">Sales, purchases and cash columns show activity for the selected dates. Balances come from posted journals up to the end date, the same figures as the Main Ledger and Trial Balance.</p>

  @elseif(in_array($reportKey,['income-statement','balance-sheet','asset-management']))
    @if($reportKey==='income-statement')
    <div class="rp-card">
      <div class="rp-card-inner">
        <div class="rp-card-title">Income Statement</div>
        <table class="rp-table">
          <thead><tr><th>Account</th><th class="num">Amount (Rs)</th></tr></thead>
          <tbody>
            @if($entries->whereIn('page',['sale-voucher','purchase-voucher','expenses'])->isEmpty())
            <tr class="empty-row"><td colspan="2">No data yet</td></tr>
            @else
            <tr><td>Sales</td><td class="num">{{ number_format($totals['sales'],2) }}</td></tr>
            <tr><td>Purchases / Cost</td><td class="num">({{ number_format($totals['purchases'],2) }})</td></tr>
            <tr><td>Expenses</td><td class="num">({{ number_format($totals['expenses'],2) }})</td></tr>
            <tr style="font-weight:700"><td>Net Profit / Loss</td><td class="num {{ $totals['net_income']>=0?'positive':'negative' }}">{{ number_format($totals['net_income'],2) }}</td></tr>
            @endif
          </tbody>
        </table>
      </div>
    </div>
    @elseif($reportKey==='balance-sheet')
    <div class="rp-stats" style="grid-template-columns:repeat(3,minmax(0,1fr))">
      <div class="rp-stat"><span>Cash Balance</span><strong>Rs {{ number_format($totals['cash'],2) }}</strong></div>
      <div class="rp-stat"><span>Receivables (Buyers)</span><strong>Rs {{ number_format($totals['receivables'],2) }}</strong></div>
      <div class="rp-stat"><span>Payables (Suppliers)</span><strong>Rs {{ number_format($totals['payables'],2) }}</strong></div>
      <div class="rp-stat"><span>Capital after Home Expenses</span><strong>Rs {{ number_format($totals['capital'],2) }}</strong></div>
      <div class="rp-stat"><span>Recorded Assets</span><strong>Rs {{ number_format($totals['assets'],2) }}</strong></div>
      <div class="rp-stat"><span>Stock in Hand</span><strong>{{ number_format($totals['stock_quantity'],3) }} bags</strong></div>
    </div>
    <p class="rp-hint">Figures are calculated from saved entries in the selected date range. Stock is shown in bags and is not added to the rupee totals.</p>
    @else
    <div class="rp-card">
      <div class="rp-card-inner">
        <div class="rp-card-title">Recorded Assets</div>
        <div class="rp-table-scroll"><table class="rp-table">
          <thead><tr><th>Date</th><th>Asset</th><th>Description</th><th class="num">Amount (Rs)</th></tr></thead>
          <tbody>
            @forelse($entries->where('page','asset-management') as $entry)
            <tr><td>{{ $entry->entry_date->format('d/m/Y') }}</td><td>{{ $entry->entry_type ?: 'Asset' }}</td><td><x-record-link :page="$entry->page" :id="$entry->id">{{ $entry->description }}</x-record-link></td><td class="num">{{ number_format((float)$entry->amount,2) }}</td></tr>
            @empty
            <tr class="empty-row"><td colspan="4">No data yet</td></tr>
            @endforelse
          </tbody>
        </table></div>
        <p class="rp-hint">Total recorded assets: Rs {{ number_format($totals['assets'],2) }}</p>
      </div>
    </div>
    @endif

  @elseif(in_array($reportKey,['selected-ledger','selected-ledger-cash-flow']))
    @if($selectedParty)
    <div class="rp-party-title">
      A/C {{ $selectedParty->account_code ?: $selectedParty->id }} · {{ $selectedParty->name }} · {{ $selectedParty->type }} · Opening Balance Rs {{ number_format((float)$selectedParty->opening_balance,2) }}
    </div>
    <div class="rp-card">
      <div class="rp-table-scroll"><table class="rp-table">
        <thead><tr><th>Date</th><th>Reference</th><th>Entry</th><th>Description</th><th class="num">Debit</th><th class="num">Credit</th><th class="num">Balance</th></tr></thead>
        <tbody>
          @forelse($ledgerEntries as $entry)
          <tr>
            <td>{{ $entry->entry_date->format('d/m/Y') }}</td>
            <td>{{ $entry->reference ?: $entry->voucher_number ?: '—' }}</td>
            <td>{{ str($entry->page)->replace('-',' ')->title() }}</td>
            <td>{{ $entry->description }}</td>
            <td class="num">{{ $entry->ledger_effect>0?number_format((float)$entry->ledger_effect,2):'—' }}</td>
            <td class="num">{{ $entry->ledger_effect<0?number_format(abs((float)$entry->ledger_effect),2):'—' }}</td>
            <td class="num {{ $entry->running_balance<0?'negative':'positive' }}">{{ number_format(abs((float)$entry->running_balance),2) }} {{ $entry->running_balance<0?'Cr':'Dr' }}</td>
          </tr>
          @empty
          <tr class="empty-row"><td colspan="7">No data yet for this party and date range</td></tr>
          @endforelse
        </tbody>
      </table></div>
    </div>
    @else
    <div class="rp-card"><div class="rp-card-inner" style="text-align:center;color:#94a3b8;font-style:italic;padding:40px">Select a party above to view its ledger.</div></div>
    @endif

  @else
  <div class="rp-card">
    <div class="rp-table-scroll"><table class="rp-table">
      <thead><tr><th>Date</th><th>Page</th><th>Reference</th><th>Party</th><th>Description</th><th>Entry Type</th><th class="num">Quantity</th><th class="num">Amount (Rs)</th></tr></thead>
      <tbody>
        @forelse($entries as $entry)
        <tr>
          <td>{{ $entry->entry_date->format('d/m/Y') }}</td>
          <td>{{ str($entry->page)->replace('-',' ')->title() }}</td>
          <td>{{ $entry->reference ?: $entry->voucher_number ?: '—' }}</td>
          <td><x-ledger-link :party="$entry->party_id" :from="$from" :to="$to">{{ $entry->party?->name ?: '—' }}</x-ledger-link></td>
          <td>{{ $entry->description }}</td>
          <td>{{ $entry->entry_type ?: '—' }}</td>
          <td class="num">{{ $entry->quantity===null?'—':number_format((float)$entry->quantity,3) }}</td>
          <td class="num">{{ number_format((float)$entry->amount,2) }}</td>
        </tr>
        @empty
        <tr class="empty-row"><td colspan="8">No data yet</td></tr>
        @endforelse
      </tbody>
    </table></div>
  </div>
  @endif
</main>
</body>
</html>
