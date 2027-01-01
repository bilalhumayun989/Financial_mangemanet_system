<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width,initial-scale=1">
  <x-favicon />
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800;900&display=swap" rel="stylesheet">
  <title>{{ $title }} · QYH</title>
  <style>
    :root{font-family:Inter,Arial,sans-serif;color:var(--text);background:var(--surface)}*{box-sizing:border-box}body{margin:0}
    .fs-wrap{max-width:1450px;margin:auto;padding:26px clamp(14px,3vw,44px) 48px}
    .fs-head{display:flex;justify-content:space-between;align-items:center;gap:14px;flex-wrap:wrap;margin-bottom:18px}
    .fs-head h1{margin:0 0 5px;font-size:26px;color:var(--ink)}.fs-head p{margin:0;color:var(--muted);font-size:13px}
    .fs-btn{min-height:38px;padding:8px 14px;border:1px solid var(--line-strong);border-radius:7px;background:#fff;color:var(--text);text-decoration:none;font:600 12px Inter,Arial,sans-serif;cursor:pointer}
    .fs-btn.primary{background:var(--strong);border-color:var(--strong);color:#fff}
    .fs-card{background:#fff;border:1px solid var(--line);border-radius:12px;padding:20px;margin-bottom:16px;box-shadow:0 3px 14px rgba(31,68,121,.03)}
    .fs-filter{display:flex;align-items:end;gap:12px;flex-wrap:wrap}.fs-field{display:flex;flex-direction:column;gap:5px}
    .fs-field label{font-size:10px;font-weight:750;color:var(--muted);text-transform:uppercase;letter-spacing:.04em}
    .fs-field input{height:38px;min-width:170px;padding:0 9px;border:1px solid var(--line-strong);border-radius:6px;background:#fff;color:var(--text);font:13px Inter,Arial,sans-serif}
    .fs-summary{display:flex;gap:12px;flex-wrap:wrap;margin-bottom:15px}
    .fs-stat{flex:1 1 190px;background:var(--surface);border:1px solid var(--line);border-radius:8px;padding:12px}
    .fs-stat span{display:block;color:var(--muted);font-size:10px;font-weight:750;text-transform:uppercase}
    .fs-stat strong{display:block;margin-top:5px;color:var(--ink);font-size:18px;font-variant-numeric:tabular-nums}
    .fs-table-wrap{overflow:auto}.fs-table{width:100%;min-width:720px;border-collapse:collapse;font-size:12px}
    .fs-table th{text-align:left;padding:10px;background:var(--surface);color:var(--muted);font-size:10px;text-transform:uppercase;letter-spacing:.04em;border-bottom:1px solid var(--line)}
    .fs-table td{padding:9px 10px;border-bottom:1px solid var(--line-soft)}.fs-table .num{text-align:right;font-variant-numeric:tabular-nums}
    .fs-code{font-family:ui-monospace,Consolas,monospace;font-weight:700;color:var(--strong)}.fs-account{font-weight:650;color:var(--ink)}
    .fs-field select{height:38px}.fs-field.wide{flex:0 1 420px}.fs-field.wide input{width:100%}
    .fs-table .group td{background:var(--mist);border-top:2px solid var(--line-strong);border-bottom-color:var(--line-strong);padding-top:15px;padding-bottom:15px;color:var(--ink);font-size:14px;font-weight:600}.fs-table .group .fs-code,.fs-table .group .fs-account{font-size:19px;font-weight:600;color:var(--ink)}.fs-table .group .r-link{color:var(--ink);text-decoration:none;border-bottom:0}.fs-table .group .r-link:hover{text-decoration:underline}
    .fs-note{margin:12px 0 0;color:var(--muted);font-size:11px}.fs-empty{text-align:center;padding:30px;color:var(--muted)}
    .positive{color:#166534}.negative{color:#b91c1c}
    @media(max-width:600px){.fs-wrap{padding:16px 10px}.fs-head{align-items:flex-start;flex-direction:column}}
    @media print{body{background:#fff}.app-nav,.page-toolbar,.fs-head,.fs-filter-card{display:none!important}.fs-wrap{max-width:none;padding:0}.fs-card{border:0;box-shadow:none;padding:0}.fs-table{min-width:0;font-size:9pt}.fs-table th,.fs-table td{padding:5px}}
  </style>
</head>
<body>
@include('components.main-navigation')
<main class="fs-wrap">
  <header class="fs-head">
    <div><h1>{{ $title }}</h1><p>Balances are calculated from balanced journal entries and active account mappings.</p></div>
  </header>

  <section class="fs-card fs-filter-card">
    <form class="fs-filter" method="get">
      @unless($reportKey==='asset-management')<div class="fs-field"><label for="from">From date</label><input id="from" name="from" type="date" value="{{ $from?->toDateString() }}"></div>@endunless
      <div class="fs-field"><label for="to">To date / as of</label><input id="to" name="to" type="date" value="{{ $to->toDateString() }}"></div>
      @if($reportKey==='trial-balance')
      <div class="fs-field wide"><label for="party_id">Account or header</label>
        <select id="party_id" name="party_id" onchange="this.form.requestSubmit()">
          <option value="">All accounts — type a code or name</option>
          @foreach($accountOptions as $account)
          <option value="{{ $account->party_id ?: 'account-'.$account->id }}" @selected($trialBalanceParty ? $trialBalanceParty->id===$account->party_id : $selectedAccount?->id===$account->id)>{{ $account->code }} · {{ $account->party?->name ?? $account->name }} · {{ $account->parent ? 'under '.$account->parent->name : 'Header' }}</option>
          @endforeach
        </select>
      </div>
      @endif
      <button class="fs-btn primary" type="submit">Run Report</button>
      @if($trialBalanceParty || $selectedAccount)<a class="fs-btn" href="{{ route('accounts.report',array_filter(['report'=>'selected-ledger','party_id'=>$trialBalanceParty?->id,'account_id'=>$selectedAccount?->id,'from'=>$from?->toDateString(),'to'=>$to->toDateString(),'preview'=>1])) }}">See all entries</a>
      <a class="fs-btn" href="{{ route('accounts.report',['report'=>'trial-balance','from'=>$from?->toDateString(),'to'=>$to->toDateString()]) }}">Show all accounts</a>@endif
    </form>
  </section>

  <section class="fs-card">
    @if($reportKey==='trial-balance')
      @if($trialBalanceParty ?? null)
        <p class="fs-note" style="margin:0 0 12px">Showing {{ $trialBalanceParty->name }} only — main A/C {{ $trialBalanceParty->account_code }}@if($trialBalanceParty->brokerAccount) and brokerage A/C {{ $trialBalanceParty->brokerAccount->account_code }} ({{ $trialBalanceParty->brokerAccount->name }})@endif.</p>
      @elseif($selectedAccount)
        <p class="fs-note" style="margin:0 0 12px">Showing {{ $selectedAccount->code }} · {{ $selectedAccount->party?->name ?? $selectedAccount->name }} only{{ $selectedAccount->children_count ? ' — this header and every account under it' : '' }}.</p>
      @endif
      <div class="fs-summary">
        <div class="fs-stat"><span>Debit</span><strong>Rs {{ number_format($totals['debit'],2) }}</strong></div>
        <div class="fs-stat"><span>Credit</span><strong>Rs {{ number_format($totals['credit'],2) }}</strong></div>
        @if($trialBalanceParty || $selectedAccount)
        <div class="fs-stat"><span>Net balance</span><strong>Rs {{ number_format(abs($totals['difference']),2) }} {{ $totals['difference']<0?'Cr':'Dr' }}</strong></div>
        @else
        <div class="fs-stat"><span>Difference</span><strong class="{{ $totals['difference']===0.0?'positive':'negative' }}">Rs {{ number_format(abs($totals['difference']),2) }}</strong></div>
        @endif
      </div>
      <div class="fs-table-wrap"><table class="fs-table">
        <thead><tr><th>Code</th><th>Account</th><th>Category</th><th class="num">Debit (Rs)</th><th class="num">Credit (Rs)</th></tr></thead>
        <tbody>
        @forelse($rows as $row)
          @php($showsAmounts = ! $row->is_header || (float) $row->report_net !== 0.0)
          <tr @class(['group' => $row->is_header])>
            <td class="fs-code"><x-ledger-link :account="$row->id ?? null" :from="$from" :to="$to">{{ $row->code }}</x-ledger-link></td>
            <td class="fs-account" style="padding-left:{{ 10 + $row->depth * 18 }}px"><x-ledger-link :account="$row->id ?? null" :from="$from" :to="$to">{{ isset($row->party) && $row->party ? $row->party->name : $row->name }}</x-ledger-link></td>
            <td>{{ $categoryNames[$row->category] ?? $row->category }}</td>
            <td class="num">{{ $showsAmounts ? number_format($row->balance_debit,2) : '' }}</td>
            <td class="num">{{ $showsAmounts ? number_format($row->balance_credit,2) : '' }}</td>
          </tr>
        @empty
          <tr><td class="fs-empty" colspan="5">No journal accounts are available.</td></tr>
        @endforelse
        </tbody>
        <tfoot><tr><td colspan="3"><strong>Totals</strong></td><td class="num"><strong>{{ number_format($totals['debit'],2) }}</strong></td><td class="num"><strong>{{ number_format($totals['credit'],2) }}</strong></td></tr></tfoot>
      </table></div>
    @elseif($reportKey==='income-statement')
      <div class="fs-summary">
        <div class="fs-stat"><span>Total Income</span><strong>Rs {{ number_format($totals['income'],2) }}</strong></div>
        <div class="fs-stat"><span>Total Expenses</span><strong>Rs {{ number_format($totals['expenses'],2) }}</strong></div>
        <div class="fs-stat"><span>Net Profit / Loss</span><strong class="{{ $totals['net_income']>=0?'positive':'negative' }}">Rs {{ number_format($totals['net_income'],2) }}</strong></div>
      </div>
      <div class="fs-table-wrap"><table class="fs-table">
        <thead><tr><th>Code</th><th>Account</th><th>Category</th><th class="num">Amount (Rs)</th></tr></thead>
        <tbody>
        @forelse($rows as $row)
          <tr><td class="fs-code"><x-ledger-link :account="$row->id ?? null" :from="$from" :to="$to">{{ $row->code }}</x-ledger-link></td><td class="fs-account"><x-ledger-link :account="$row->id ?? null" :from="$from" :to="$to">{{ $row->name }}</x-ledger-link></td><td>{{ $categoryNames[$row->category] ?? $row->category }}</td><td class="num">{{ number_format($row->statement_amount,2) }}</td></tr>
        @empty
          <tr><td class="fs-empty" colspan="4">No income or expense journals exist for this period.</td></tr>
        @endforelse
        </tbody>
      </table></div>
    @elseif($reportKey==='asset-management')
      <div class="fs-summary">
        @foreach($totals as $label => $amount)
        <div class="fs-stat"><span>{{ $label }}</span><strong @class(['negative' => $amount < 0])>Rs {{ number_format($amount,2) }}</strong></div>
        @endforeach
      </div>
      <div class="fs-table-wrap"><table class="fs-table">
        <thead><tr><th>Code</th><th>Asset</th><th>Under</th><th class="num">Balance (Rs)</th></tr></thead>
        <tbody>
        @forelse($rows as $row)
          <tr><td class="fs-code"><x-ledger-link :account="$row->id" :to="$to">{{ $row->code }}</x-ledger-link></td><td class="fs-account"><x-ledger-link :account="$row->id" :to="$to">{{ $row->party?->name ?? $row->name }}</x-ledger-link></td><td>{{ $row->parent?->name ?? '—' }}</td><td class="num">{{ number_format($row->statement_amount,2) }}</td></tr>
        @empty
          <tr><td class="fs-empty" colspan="4">No asset accounts are available.</td></tr>
        @endforelse
        </tbody>
        <tfoot><tr><td colspan="3"><strong>Total assets</strong></td><td class="num"><strong>{{ number_format($totals['Total assets'],2) }}</strong></td></tr></tfoot>
      </table></div>
    @else
      <div class="fs-summary">
        <div class="fs-stat"><span>Assets</span><strong>Rs {{ number_format($totals['assets'],2) }}</strong></div>
        <div class="fs-stat"><span>Liabilities</span><strong>Rs {{ number_format($totals['liabilities'],2) }}</strong></div>
        <div class="fs-stat"><span>Equity including accumulated earnings</span><strong>Rs {{ number_format($totals['equity'],2) }}</strong></div>
        <div class="fs-stat"><span>Balance difference</span><strong class="{{ $totals['difference']===0.0?'positive':'negative' }}">Rs {{ number_format(abs($totals['difference']),2) }}</strong></div>
      </div>
      <div class="fs-table-wrap"><table class="fs-table">
        <thead><tr><th>Code</th><th>Account</th><th>Category</th><th class="num">Balance (Rs)</th></tr></thead>
        <tbody>
        @forelse($rows as $row)
          <tr><td class="fs-code"><x-ledger-link :account="$row->id ?? null" :from="$from" :to="$to">{{ $row->code }}</x-ledger-link></td><td class="fs-account"><x-ledger-link :account="$row->id ?? null" :from="$from" :to="$to">{{ isset($row->party) && $row->party ? $row->party->name : $row->name }}</x-ledger-link></td><td>{{ $categoryNames[$row->category] ?? $row->category }}</td><td class="num">{{ number_format($row->statement_amount,2) }}</td></tr>
        @empty
          <tr><td class="fs-empty" colspan="4">No balance sheet accounts are available.</td></tr>
        @endforelse
        </tbody>
      </table></div>
    @endif
    <p class="fs-note">Only posted journal entries are included. Historical entries with ambiguous or missing account mappings must be reviewed before backfilling.</p>
  </section>
</main>
</body>
</html>
