<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width,initial-scale=1">
  <x-favicon />
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800;900&display=swap" rel="stylesheet">
  <title>{{ $statementLabels[$statement] }} · QYH</title>
  <style>
    :root{font-family:Inter,Arial,sans-serif;color:var(--ink);background:var(--surface)}*{box-sizing:border-box}body{margin:0}
    .ye-wrap{max-width:1500px;margin:auto;padding:26px clamp(14px,3vw,48px) 52px}
    .ye-head,.ye-card,.ye-period{background:#fff;border:1px solid var(--line);border-radius:12px;box-shadow:0 3px 12px rgba(31,68,121,.03)}
    .ye-head{display:flex;justify-content:space-between;align-items:center;gap:18px;padding:20px 24px;margin-bottom:16px;flex-wrap:wrap}
    .ye-head h1{margin:0;color:var(--ink);font-size:25px}.ye-head p{margin:6px 0 0;color:var(--muted);font-size:13px}
    .ye-actions,.ye-filter,.ye-period-actions{display:flex;align-items:center;gap:9px;flex-wrap:wrap}
    .ye-statement-nav{display:flex;align-items:center;gap:7px;flex-wrap:wrap;margin:0 0 14px}.ye-statement-link{display:inline-flex;align-items:center;min-height:34px;padding:7px 11px;border:1px solid var(--line-strong);border-radius:7px;background:#fff;color:var(--text);font-size:11px;font-weight:650;text-decoration:none}.ye-statement-link:hover,.ye-statement-link:focus-visible{border-color:var(--strong);background:var(--tint);color:var(--ink);outline:none}.ye-statement-link[aria-current="page"]{background:var(--soft);color:var(--deep);border-color:var(--accent-soft)}
    .ye-btn{display:inline-flex;align-items:center;justify-content:center;min-height:38px;padding:8px 14px;border:1px solid var(--line-strong);border-radius:7px;background:#fff;color:var(--ink);font:600 12px Inter,Arial,sans-serif;text-decoration:none;cursor:pointer}
    .ye-btn.primary{background:var(--strong);border-color:var(--strong);color:#fff}.ye-btn.danger{border-color:#fecaca;background:var(--surface);color:#b91c1c}.ye-btn:disabled{opacity:.5;cursor:not-allowed}
    .ye-card{padding:20px;margin-bottom:16px}.ye-filter{align-items:flex-end}.ye-field{display:flex;flex-direction:column;gap:5px}.ye-field label{font-size:10px;font-weight:750;color:var(--muted);text-transform:uppercase;letter-spacing:.04em}.ye-field input,.ye-field select,.ye-field textarea{min-height:38px;padding:8px 10px;border:1px solid var(--line-strong);border-radius:7px;background:#fff;color:var(--ink);font:13px Inter,Arial,sans-serif}.ye-field textarea{min-height:64px;min-width:min(400px,80vw);resize:vertical}
    .ye-alert{padding:12px 15px;border:1px solid #86efac;border-radius:8px;background:#f0fdf4;color:#166534;margin-bottom:14px;font-size:13px}.ye-errors,.ye-warnings{padding:12px 15px;border:1px solid #fca5a5;border-radius:8px;background:#fef2f2;color:#991b1b;margin-bottom:14px;font-size:13px}.ye-warnings{border-color:#fcd34d;background:#fffbeb;color:#92400e}.ye-errors ul,.ye-warnings ul{margin:6px 0 0;padding-left:20px}
    .ye-status{display:inline-flex;padding:5px 9px;border-radius:99px;background:#ecfdf5;color:#166534;font-size:11px;font-weight:750;text-transform:uppercase}.ye-status.reopened{background:#fff7ed;color:#9a3412}
    .ye-report{scroll-margin-top:70px}.ye-report h2{margin:0 0 5px;color:var(--ink);font-size:18px}.ye-subtitle{margin:0 0 14px;color:var(--muted);font-size:12px}
    .ye-result{display:flex;align-items:center;justify-content:space-between;gap:12px;padding:14px 16px;margin:0 0 14px;border:1px solid;border-radius:9px;font-size:13px;font-weight:750}.ye-result.profit{border-color:#86efac;background:#f0fdf4;color:#166534}.ye-result.loss{border-color:#fca5a5;background:#fef2f2;color:#991b1b}.ye-result strong{font-size:18px;font-variant-numeric:tabular-nums}
    .ye-table-wrap{overflow:auto}.ye-table{width:100%;border-collapse:collapse;font-size:12.5px;white-space:nowrap}.ye-table th{text-align:left;padding:10px;background:var(--surface);color:var(--muted);font-size:10px;text-transform:uppercase;border-bottom:1px solid var(--line)}.ye-table td{padding:10px;border-bottom:1px solid var(--line-soft);color:var(--text)}.ye-table tfoot td{font-weight:750;background:var(--mist)}.ye-table .num{text-align:right;font-variant-numeric:tabular-nums}.ye-empty{text-align:center;color:var(--faint)!important;padding:22px!important}.ye-period{padding:14px 16px;margin:8px 0}.ye-period p{margin:4px 0;color:var(--text);font-size:12px}
    .ye-period-actions{justify-content:space-between;align-items:flex-end}.ye-audit-history>summary{cursor:pointer;color:var(--ink);font-weight:700}
    @media(max-width:560px){.ye-wrap{padding:16px 12px 32px}.ye-head{padding:17px;align-items:flex-start}.ye-head h1{font-size:21px}.ye-card{padding:15px}}
    @media print{body{background:#fff}.app-nav,.ye-actions,.ye-filter,.ye-period,.ye-errors,.ye-warnings,.ye-alert,.ye-audit-history{display:none!important}.ye-wrap{max-width:none;padding:0}.ye-card{box-shadow:none;break-inside:avoid}.ye-card[hidden]{display:none!important}}
  </style>
</head>
<body>
@include('components.main-navigation')
<main class="ye-wrap">
  <header class="ye-head">
    <div><h1>{{ $statementLabels[$statement] }}</h1><p>Statement for {{ $from->format('d M Y') }} – {{ $to->format('d M Y') }}.</p></div>
    <div class="ye-actions">
      <a class="ye-btn" href="{{ route('accounts.report','chart-of-accounts') }}">Configure Chart of Accounts</a>
    </div>
  </header>

  <nav class="ye-statement-nav" aria-label="Year-end statements">
    @foreach($statementLabels as $statementKey => $statementLabel)
      @continue(! auth()->user()->hasAccess('year-end:'.$statementKey))
      <a class="ye-statement-link" href="{{ route('year-end.index',['from'=>$from->toDateString(),'to'=>$to->toDateString(),'statement'=>$statementKey]) }}" @if($statement===$statementKey) aria-current="page" @endif>{{ $statementLabel }}</a>
    @endforeach
  </nav>

  @if(session('success'))<div class="ye-alert" role="status">{{ session('success') }}</div>@endif
  @if($errors->any())<div class="ye-errors" role="alert"><strong>Could not complete the request.</strong><ul>@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>@endif

  <section class="ye-card" aria-label="Period selection and close controls">
    <form class="ye-filter" method="get" action="{{ route('year-end.index') }}">
      <div class="ye-field"><label for="from">Period from</label><input id="from" name="from" type="date" value="{{ $from->toDateString() }}" required></div>
      <div class="ye-field"><label for="to">Period to</label><input id="to" name="to" type="date" value="{{ $to->toDateString() }}" required></div>
      <input type="hidden" name="statement" value="{{ $statement }}">
      <button class="ye-btn primary" type="submit">Show period</button>
    </form>

    <div class="ye-period">
      <div class="ye-period-actions">
        <div>
          <strong>{{ $from->format('d M Y') }} – {{ $to->format('d M Y') }}</strong>
          @if($latestPeriod)<span class="ye-status {{ $latestPeriod->status==='reopened'?'reopened':'' }}">{{ $latestPeriod->status }}</span>@else<span class="ye-status reopened">Preview · not closed</span>@endif
          @if($latestPeriod?->closed_at)<p>Closed {{ $latestPeriod->closed_at->format('d M Y H:i') }} · Journal {{ $latestPeriod->close_journal_entry_id }}</p>@endif
          @if($latestPeriod?->reopened_at)<p>Reopened {{ $latestPeriod->reopened_at->format('d M Y H:i') }} · Reversal journal {{ $latestPeriod->reversal_journal_entry_id }} · Reason: {{ $latestPeriod->reopen_reason }}</p>@endif
        </div>
        @if(! auth()->user()->hasAccess('year-end:profit-loss', 'edit'))
        @elseif($latestPeriod?->status==='closed')
          <form method="post" action="{{ route('year-end.reopen',$latestPeriod) }}" class="ye-filter">
            @csrf
            <input type="hidden" name="statement" value="{{ $statement }}">
            <div class="ye-field"><label for="reopen-reason">Audit reason to reopen</label><textarea id="reopen-reason" name="reason" minlength="5" maxlength="1000" required placeholder="Explain why this closed period must be reopened"></textarea></div>
            <button class="ye-btn danger" type="submit">Post reversal &amp; reopen</button>
          </form>
        @else
          <form method="post" action="{{ route('year-end.close') }}">
            @csrf
            <input type="hidden" name="from" value="{{ $from->toDateString() }}">
            <input type="hidden" name="to" value="{{ $to->toDateString() }}">
            <input type="hidden" name="statement" value="{{ $statement }}">
            <button class="ye-btn primary" type="submit" @disabled($preview['warnings'])>Post closing journal &amp; lock period</button>
          </form>
        @endif
      </div>
    </div>
    @if($preview['warnings'])
      <div class="ye-warnings" role="status"><strong>Setup or posting required before closing:</strong><ul>@foreach($preview['warnings'] as $warning)<li>{{ $warning }}</li>@endforeach</ul></div>
    @endif
  </section>

  @if($statement==='trading')
  <section id="trading-account" class="ye-card ye-report">
    <h2>Trading A/C</h2><p class="ye-subtitle">Sales (revenue accounts) less Cost of Goods Sold for the selected period.</p>
    <div class="ye-table-wrap"><table class="ye-table">
      <thead><tr><th>Code</th><th>Account</th><th>Balance</th><th class="num">Amount (Rs)</th></tr></thead>
      <tbody>
        @foreach($preview['statements']['trading']['revenue'] as $row)<tr><td><x-ledger-link :account="$accountIds[$row['code']] ?? null" :from="$from" :to="$to">{{ $row['code'] }}</x-ledger-link></td><td><x-ledger-link :account="$accountIds[$row['code']] ?? null" :from="$from" :to="$to">{{ $row['name'] }}</x-ledger-link></td><td>{{ $row['normal'] }}</td><td class="num">{{ $row['normal']==='Cr'?'':'(' }}{{ number_format($row['amount'],2) }}{{ $row['normal']==='Cr'?'':')' }}</td></tr>@endforeach
        @foreach($preview['statements']['trading']['cost_of_goods_sold'] as $row)<tr><td><x-ledger-link :account="$accountIds[$row['code']] ?? null" :from="$from" :to="$to">{{ $row['code'] }}</x-ledger-link></td><td><x-ledger-link :account="$accountIds[$row['code']] ?? null" :from="$from" :to="$to">{{ $row['name'] }}</x-ledger-link> · COGS</td><td>{{ $row['normal'] }}</td><td class="num">{{ $row['normal']==='Dr'?'(' : '' }}{{ number_format($row['amount'],2) }}{{ $row['normal']==='Dr'?')' : '' }}</td></tr>@endforeach
        @if(!$preview['statements']['trading']['revenue']&&!$preview['statements']['trading']['cost_of_goods_sold'])<tr><td colspan="4" class="ye-empty">No posted sales or cost balances for this period.</td></tr>@endif
      </tbody>
      <tfoot><tr><td colspan="3">Gross {{ $preview['summary']['gross_profit']<0?'Loss':'Profit' }}</td><td class="num">{{ number_format(abs($preview['summary']['gross_profit']),2) }}</td></tr></tfoot>
    </table></div>
    <h3 style="margin:20px 0 5px;color:var(--ink);font-size:15px">Posted Voucher Details</h3>
    <p class="ye-subtitle">Each debit and credit posted from purchase and sale vouchers. Purchases debit Inventory; COGS is recorded when matching stock is issued.</p>
    <div class="ye-table-wrap"><table class="ye-table">
      <thead><tr><th>Date</th><th>Voucher / D.O.</th><th>Type</th><th>Description</th><th>Account</th><th class="num">Debit (Rs)</th><th class="num">Credit (Rs)</th></tr></thead>
      <tbody>
        @forelse($tradingVoucherLines as $line)
          <tr>
            <td>{{ \Illuminate\Support\Carbon::parse($line->entry_date)->format('d/m/Y') }}</td>
            <td><x-record-link :page="$line->page" :id="$line->entry_id">{{ $line->voucher_number ?: $line->delivery_order_number ?: $line->entry_reference ?: $line->reference ?: '—' }}</x-record-link></td>
            <td>{{ in_array($line->page,['purchase-voucher','bags-purchase'],true)?'Purchase':'Sale' }}</td>
            <td>{{ $line->line_description ?: $line->entry_description ?: $line->journal_description ?: '—' }}</td>
            <td><x-ledger-link :account="$line->account_id" :from="$from" :to="$to">{{ $line->account_code }} · {{ $line->account_name }}</x-ledger-link></td>
            <td class="num">{{ (float) $line->debit > 0 ? number_format((float) $line->debit,2) : '—' }}</td>
            <td class="num">{{ (float) $line->credit > 0 ? number_format((float) $line->credit,2) : '—' }}</td>
          </tr>
        @empty
          <tr><td colspan="7" class="ye-empty">No posted purchase or sale voucher lines for this period.</td></tr>
        @endforelse
      </tbody>
    </table></div>
  </section>
  @endif

  @if($statement==='profit-loss')
  <section id="profit-loss-account" class="ye-card ye-report">
    <h2>P&amp;L A/C</h2><p class="ye-subtitle">Gross result plus other income, less operating expenses and other expenses.</p>
    <div class="ye-result {{ $preview['summary']['net_business_profit']<0?'loss':'profit' }}" role="status">
      <span>NET BUSINESS {{ $preview['summary']['net_business_profit']<0?'LOSS':'PROFIT' }} BEFORE HOME EXPENSES</span>
      <strong>Rs {{ number_format(abs($preview['summary']['net_business_profit']),2) }}</strong>
    </div>
    <div class="ye-table-wrap"><table class="ye-table">
      <thead><tr><th>Code</th><th>Account</th><th>Balance</th><th class="num">Amount (Rs)</th></tr></thead>
      <tbody>
        <tr><td>—</td><td>Gross {{ $preview['summary']['gross_profit']<0?'loss':'profit' }} brought forward</td><td>{{ $preview['summary']['gross_profit']<0?'Dr':'Cr' }}</td><td class="num">{{ number_format(abs($preview['summary']['gross_profit']),2) }}</td></tr>
        @foreach($preview['statements']['profit_loss']['other_income'] as $row)<tr><td><x-ledger-link :account="$accountIds[$row['code']] ?? null" :from="$from" :to="$to">{{ $row['code'] }}</x-ledger-link></td><td><x-ledger-link :account="$accountIds[$row['code']] ?? null" :from="$from" :to="$to">{{ $row['name'] }}</x-ledger-link> · Other Income</td><td>{{ $row['normal'] }}</td><td class="num">{{ $row['normal']==='Cr'?'':'(' }}{{ number_format($row['amount'],2) }}{{ $row['normal']==='Cr'?'':')' }}</td></tr>@endforeach
        @foreach($preview['statements']['profit_loss']['business_expenses'] as $row)<tr><td><x-ledger-link :account="$accountIds[$row['code']] ?? null" :from="$from" :to="$to">{{ $row['code'] }}</x-ledger-link></td><td><x-ledger-link :account="$accountIds[$row['code']] ?? null" :from="$from" :to="$to">{{ $row['name'] }}</x-ledger-link> · Business Expense</td><td>{{ $row['normal'] }}</td><td class="num">{{ $row['normal']==='Dr'?'(' : '' }}{{ number_format($row['amount'],2) }}{{ $row['normal']==='Dr'?')' : '' }}</td></tr>@endforeach
        @foreach($preview['statements']['profit_loss']['other_expenses'] as $row)<tr><td><x-ledger-link :account="$accountIds[$row['code']] ?? null" :from="$from" :to="$to">{{ $row['code'] }}</x-ledger-link></td><td><x-ledger-link :account="$accountIds[$row['code']] ?? null" :from="$from" :to="$to">{{ $row['name'] }}</x-ledger-link> · Other Expense</td><td>{{ $row['normal'] }}</td><td class="num">{{ $row['normal']==='Dr'?'(' : '' }}{{ number_format($row['amount'],2) }}{{ $row['normal']==='Dr'?')' : '' }}</td></tr>@endforeach
      </tbody>
      <tfoot><tr><td colspan="3">NET BUSINESS {{ $preview['summary']['net_business_profit']<0?'LOSS':'PROFIT' }} BEFORE HOME EXPENSES</td><td class="num">Rs {{ number_format(abs($preview['summary']['net_business_profit']),2) }}</td></tr></tfoot>
    </table></div>
  </section>
  @endif

  @if($statement==='business-expenses')
  <section id="business-expenses" class="ye-card ye-report">
    <h2>Business Expenses</h2><p class="ye-subtitle">Operating expense accounts for the selected period.</p>
    <div class="ye-table-wrap"><table class="ye-table">
      <thead><tr><th>Code</th><th>Account</th><th>Balance</th><th class="num">Amount (Rs)</th></tr></thead>
      <tbody>
        @forelse($preview['statements']['profit_loss']['business_expenses'] as $row)
          <tr><td><x-ledger-link :account="$accountIds[$row['code']] ?? null" :from="$from" :to="$to">{{ $row['code'] }}</x-ledger-link></td><td><x-ledger-link :account="$accountIds[$row['code']] ?? null" :from="$from" :to="$to">{{ $row['name'] }}</x-ledger-link></td><td>{{ $row['normal'] }}</td><td class="num">{{ $row['normal']==='Cr'?'(' : '' }}{{ number_format($row['amount'],2) }}{{ $row['normal']==='Cr'?')' : '' }}</td></tr>
        @empty
          <tr><td colspan="4" class="ye-empty">No business expenses were posted in this period.</td></tr>
        @endforelse
      </tbody>
      <tfoot><tr><td colspan="3">Net business expenses</td><td class="num">{{ $preview['summary']['business_expenses']<0?'(' : '' }}{{ number_format(abs($preview['summary']['business_expenses']),2) }}{{ $preview['summary']['business_expenses']<0?')' : '' }}</td></tr></tfoot>
    </table></div>
  </section>
  @endif

  @if($statement==='home-expenses')
  <section id="home-expense-statement" class="ye-card ye-report">
    <h2>Home Expense Statement</h2><p class="ye-subtitle">Home expenses are deducted from the net business result before partner distribution.</p>
    <div class="ye-table-wrap"><table class="ye-table">
      <thead><tr><th>Account</th><th>Account name</th><th>Balance</th><th class="num">Amount (Rs)</th></tr></thead>
      <tbody>
        @foreach($preview['statements']['home_expense']['rows'] as $row)
          <tr><td><x-ledger-link :account="$accountIds[$row['code']] ?? null" :from="$from" :to="$to">{{ $row['code'] }}</x-ledger-link></td><td><x-ledger-link :account="$accountIds[$row['code']] ?? null" :from="$from" :to="$to">{{ $row['name'] }}</x-ledger-link></td><td>{{ $row['normal'] }}</td><td class="num">{{ $row['normal']==='Cr'?'(' : '' }}{{ number_format($row['amount'],2) }}{{ $row['normal']==='Cr'?')' : '' }}</td></tr>
        @endforeach
      </tbody>
      <tfoot><tr><td colspan="3">Home expenses deducted</td><td class="num">{{ number_format($preview['summary']['home_expenses'],2) }}</td></tr></tfoot>
    </table></div>
  </section>
  @endif

  @if($statement==='partners-distribution')
  <section id="partners-distribution" class="ye-card ye-report">
    <h2>Partners Distribution Statement · {{ $preview['summary']['result_label'] }}</h2><p class="ye-subtitle">Partner shares are allocated first; the remaining profit or loss goes to the Company / Owner account. Loss uses the same shares as profit.</p>
    <div class="ye-table-wrap"><table class="ye-table">
      <thead><tr><th>Account code</th><th>Partner account</th><th>Share</th><th>Result</th><th class="num">Amount (Rs)</th></tr></thead>
      <tbody>
        @forelse($preview['summary']['partners'] as $partner)
          <tr><td><x-ledger-link :account="$accountIds[$partner['code']] ?? null" :from="$from" :to="$to">{{ $partner['code'] }}</x-ledger-link></td><td><x-ledger-link :account="$accountIds[$partner['code']] ?? null" :from="$from" :to="$to">{{ $partner['name'] }}</x-ledger-link></td><td>{{ $partner['share_label'] }}</td><td>{{ $partner['result'] }}</td><td class="num">{{ number_format($partner['amount'],2) }}</td></tr>
        @empty
          <tr><td colspan="5" class="ye-empty">Configure partner current-account leaves and profit-sharing percentages in Chart of Accounts.</td></tr>
        @endforelse
        <tr><td><x-ledger-link :account="$accountIds[$preview['summary']['company_owner']['code']] ?? null" :from="$from" :to="$to">{{ $preview['summary']['company_owner']['code'] }}</x-ledger-link></td><td><x-ledger-link :account="$accountIds[$preview['summary']['company_owner']['code']] ?? null" :from="$from" :to="$to">{{ $preview['summary']['company_owner']['name'] }}</x-ledger-link> · Company / Owner</td><td>{{ number_format($preview['summary']['company_owner']['percentage'],2) }}%</td><td>{{ $preview['summary']['company_owner']['result'] }}</td><td class="num">{{ number_format($preview['summary']['company_owner']['amount'],2) }}</td></tr>
      </tbody>
      <tfoot><tr><td colspan="4">Distributable {{ $preview['summary']['result_label'] }}</td><td class="num">{{ number_format(abs($preview['summary']['distributable_result']),2) }}</td></tr></tfoot>
    </table></div>
  </section>
  @endif

  @if($statement==='balance-sheet')
  <section id="balance-sheet" class="ye-card ye-report">
    <h2>Balance Sheet</h2><p class="ye-subtitle">Account balances at {{ $to->format('d M Y') }}, including the projected closing journal.</p>
    <div class="ye-table-wrap"><table class="ye-table">
      <thead><tr><th>Code</th><th>Account</th><th>Category</th><th>Balance</th><th class="num">Amount (Rs)</th></tr></thead>
      <tbody>
        @forelse($preview['statements']['balance_sheet'] as $row)
          <tr><td><x-ledger-link :account="$accountIds[$row['code']] ?? null" :from="$from" :to="$to">{{ $row['code'] }}</x-ledger-link></td><td><x-ledger-link :account="$accountIds[$row['code']] ?? null" :from="$from" :to="$to">{{ $row['name'] }}</x-ledger-link></td><td>{{ \App\Models\ChartAccount::CATEGORIES[$row['category']] ?? $row['category'] }}</td><td>{{ $row['normal'] }}</td><td class="num">{{ number_format($row['amount'],2) }}</td></tr>
        @empty
          <tr><td colspan="5" class="ye-empty">No posted balances exist as of this date.</td></tr>
        @endforelse
      </tbody>
      <tfoot>
        <tr><td colspan="4">Total Assets</td><td class="num">{{ number_format($preview['statements']['balance_sheet_totals']['assets'],2) }}</td></tr>
        <tr><td colspan="4">Total Liabilities</td><td class="num">{{ number_format($preview['statements']['balance_sheet_totals']['liabilities'],2) }}</td></tr>
        <tr><td colspan="4">Total Equity</td><td class="num">{{ number_format($preview['statements']['balance_sheet_totals']['equity'],2) }}</td></tr>
        <tr><td colspan="4">Total Liabilities &amp; Equity</td><td class="num">{{ number_format($preview['statements']['balance_sheet_totals']['liabilities_and_equity'],2) }}</td></tr>
      </tfoot>
    </table></div>
  </section>
  @endif

  <details class="ye-card ye-audit-history">
    <summary>Recent period close audit</summary>
    <p class="ye-subtitle">Close journals and reopen reversal journals are retained for audit history.</p>
    <div class="ye-table-wrap"><table class="ye-table">
      <thead><tr><th>Period</th><th>Status</th><th>Closed</th><th>Close journal</th><th>Reversal journal</th><th>Reopened</th></tr></thead>
      <tbody>
        @forelse($periodHistory as $close)
          <tr><td><a href="{{ route('year-end.index',['from'=>$close->from_date->toDateString(),'to'=>$close->to_date->toDateString()]) }}">{{ $close->from_date->format('d M Y') }} – {{ $close->to_date->format('d M Y') }}</a></td><td>{{ strtoupper($close->status) }}</td><td>{{ $close->closed_at?->format('d M Y H:i') ?? '—' }}</td><td>{{ $close->close_journal_entry_id ?? '—' }}</td><td>{{ $close->reversal_journal_entry_id ?? '—' }}</td><td>{{ $close->reopened_at?->format('d M Y H:i') ?? '—' }}</td></tr>
        @empty
          <tr><td class="ye-empty" colspan="6">No periods have been closed.</td></tr>
        @endforelse
      </tbody>
    </table></div>
  </details>
</main>
</body>
</html>
