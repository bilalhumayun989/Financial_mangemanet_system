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
  .sl-wrap{max-width:1600px;margin:0 auto;padding:26px clamp(14px,2.5vw,52px) 54px}
  .sl-header{display:flex;justify-content:space-between;align-items:center;gap:14px;margin-bottom:22px;flex-wrap:wrap}
  .sl-header h1{font-size:24px;font-weight:800;letter-spacing:-.5px;color:#0a0f1a}
  .sl-header p{font-size:12.5px;color:#64748b;margin-top:3px}
  .sl-actions{display:flex;gap:8px;flex-wrap:wrap}
  .sl-btn{height:38px;padding:0 16px;border:1px solid #d1d9e0;border-radius:7px;background:#fff;color:#0a0f1a;font-size:12.5px;font-weight:600;cursor:pointer;text-decoration:none;display:inline-flex;align-items:center;transition:all .12s;white-space:nowrap}
  .sl-btn:hover{border-color:#8DFFF9;background:#f7fcfc}
  .sl-btn.primary{background:#0a0f1a;color:#8DFFF9;border-color:#0a0f1a}

  .sl-params{background:#fff;border:1px solid #e2e8f0;border-radius:14px;padding:28px 32px;max-width:620px;box-shadow:0 4px 16px rgba(0,0,0,.07)}
  .sl-params h2{font-size:20px;font-weight:800;color:#0a0f1a;margin-bottom:5px}
  .sl-params>p{font-size:13px;color:#64748b;margin-bottom:22px}
  .sl-fields{display:grid;grid-template-columns:1fr 1fr;gap:16px 20px}
  .sl-fields .full{grid-column:1/-1}
  .sl-field{display:flex;flex-direction:column;gap:5px}
  .sl-field label{font-size:11px;font-weight:700;text-transform:uppercase;letter-spacing:.4px;color:#64748b}
  .sl-field input,.sl-field select{height:40px;padding:0 11px;border:1px solid #d1d9e0;border-radius:7px;background:#fff;color:#0a0f1a;font-size:13px;transition:all .15s}
  .sl-field input:focus,.sl-field select:focus{outline:none;border-color:#00C9C0;box-shadow:0 0 0 3px rgba(141,255,249,.18)}
  .sl-submit{margin-top:22px;display:flex;justify-content:flex-end}

  .sl-paper{background:#fff;border:1px solid #e2e8f0;border-radius:14px;padding:26px clamp(14px,2.5vw,32px);box-shadow:0 4px 16px rgba(0,0,0,.07)}
  .sl-paper-head{display:flex;justify-content:space-between;align-items:flex-start;gap:14px;padding-bottom:14px;border-bottom:3px solid;border-image:linear-gradient(90deg,#8DFFF9,#0a0f1a) 1;margin-bottom:16px}
  .sl-paper-head h2{font-size:20px;font-weight:800;color:#0a0f1a;text-align:center;flex:1}
  .sl-paper-head .meta{font-size:11.5px;color:#64748b;text-align:right;white-space:nowrap}
  .sl-party-row{font-size:14px;font-weight:700;color:#0a0f1a;padding:12px 16px;background:#f0fdfc;border:1px solid rgba(141,255,249,.4);border-radius:8px;margin-bottom:14px}
  .sl-party-row span{font-weight:400;color:#64748b;margin-left:8px}
  .sl-scroll{overflow:auto}
  .sl-table{width:100%;min-width:820px;border-collapse:collapse;font-size:12.5px}
  .sl-table th{text-align:left;padding:10px 12px;background:#f8fafc;color:#94a3b8;font-size:10.5px;font-weight:700;text-transform:uppercase;letter-spacing:.5px;border-bottom:2px solid #e2e8f0}
  .sl-table td{padding:10px 12px;border-bottom:1px solid #f1f5f9;color:#374151}
  .sl-table .num{text-align:right;font-variant-numeric:tabular-nums}
  .sl-table .positive{color:#166534}
  .sl-table .negative{color:#dc2626}
  .sl-table .empty-row td{text-align:center;padding:32px;color:#94a3b8;font-style:italic}
  .sl-table tfoot td{font-weight:700;background:#f1f5f9;border-top:2px solid #e2e8f0}
  .sl-hint{font-size:11.5px;color:#94a3b8;margin-top:12px}

  @media(max-width:650px){.sl-wrap{padding:18px 14px 36px}.sl-header{flex-direction:column;align-items:flex-start}.sl-params{padding:20px 16px}.sl-fields{grid-template-columns:1fr}.sl-fields .full{grid-column:auto}.sl-paper-head{flex-direction:column}.sl-paper-head h2{text-align:left}.sl-paper-head .meta{text-align:left}}
  @media print{body{background:#fff}.sl-header,.sl-params,.sl-actions,.app-nav,.page-toolbar{display:none!important}.sl-wrap{padding:5mm}.sl-paper{border:0;box-shadow:none;border-radius:0}.sl-scroll{overflow:visible}.sl-table{min-width:0;font-size:9pt}.sl-table th,.sl-table td{padding:5px}}
  </style>
</head>
<body>
@include('components.main-navigation')

<main class="sl-wrap">
  <header class="sl-header">
    <div>
      <h1>{{ $title }}</h1>
      <p>Business and home expenses, line by line, with a running total.</p>
    </div>
  </header>

  @if(!$ledgerPreview)
  <form class="sl-params" method="get">
    <input type="hidden" name="preview" value="1">
    <h2>Expense Ledger</h2>
    <p>Choose one expense account, or leave All expenses</p>
    <div class="sl-fields">
      <div class="sl-field full">
        <label for="account_id">Expense Account</label>
        <select id="account_id" name="account_id" autofocus>
          <option value="">All expenses</option>
          @foreach($expenseAccounts as $account)
          <option value="{{ $account->id }}" @selected($selectedAccount?->id === $account->id)>{{ $account->code }} · {{ $account->name }}</option>
          @endforeach
        </select>
      </div>
      <div class="sl-field"><label for="from">Start Date</label><input id="from" name="from" type="date" value="{{ $from->toDateString() }}" required></div>
      <div class="sl-field"><label for="to">End Date</label><input id="to" name="to" type="date" value="{{ $to->toDateString() }}" required></div>
    </div>
    <div class="sl-submit"><button class="sl-btn primary" type="submit">Preview Ledger</button></div>
  </form>

  @else
  @php
    $expenseLink = fn (?int $accountId): string => route('accounts.report', array_filter(['report' => 'expense-ledger', 'account_id' => $accountId, 'from' => $from->toDateString(), 'to' => $to->toDateString(), 'preview' => 1]));
    $side = fn (float $amount): string => number_format(abs($amount), 2).' '.($amount < 0 ? 'Cr' : 'Dr');
    $balance = $openingBalance;
  @endphp
  <div class="sl-paper">
    <div class="sl-paper-head">
      <div style="font-size:11.5px;color:#64748b">Statement of Account<br>From {{ $from->format('d/m/Y') }} to {{ $to->format('d/m/Y') }}</div>
      <h2>EXPENSE LEDGER</h2>
      <div class="meta">Printed {{ now()->format('d/m/Y') }}</div>
    </div>

    <div class="sl-party-row">
      {{ $selectedAccount ? 'A/C '.$selectedAccount->code : 'All expenses' }}
      <span>{{ $selectedAccount ? $selectedAccount->name.' · ' : '' }}Opening Balance Rs {{ $side($openingBalance) }}</span>
    </div>
    <div class="sl-scroll">
      <table class="sl-table">
        <thead><tr><th>Date</th><th>Voucher</th><th>Expense Account</th><th>Description</th><th class="num">Debit (Rs)</th><th class="num">Credit (Rs)</th><th class="num">Balance (Rs)</th></tr></thead>
        <tbody>
          <tr>
            <td>{{ $from->format('d/m/Y') }}</td>
            <td>Opening</td>
            <td>—</td>
            <td>Opening balance brought forward</td>
            <td class="num">—</td>
            <td class="num">—</td>
            <td class="num">{{ $side($balance) }}</td>
          </tr>
          @forelse($ledgerEntries as $entry)
          @php($balance = round($balance + $entry->ledger_effect, 2))
          <tr>
            <td>{{ $entry->entry_date->format('d/m/Y') }}</td>
            <td><x-record-link :page="$entry->source_page" :id="$entry->source_entry_id">{{ $entry->voucher_number ?: $entry->reference ?: ($entry->source_entry_id ? 'Open entry' : '—') }}</x-record-link></td>
            <td><a class="r-link" title="Show only this expense" href="{{ $expenseLink($entry->ledger_account_id) }}">{{ $entry->ledger_account_label }}</a></td>
            <td>{{ $entry->line_narration ?: $entry->description }}</td>
            <td class="num">{{ $entry->ledger_effect > 0 ? number_format($entry->ledger_effect, 2) : '—' }}</td>
            <td class="num">{{ $entry->ledger_effect < 0 ? number_format(abs($entry->ledger_effect), 2) : '—' }}</td>
            <td class="num">{{ $side($balance) }}</td>
          </tr>
          @empty
          <tr class="empty-row"><td colspan="7">No expenses in this date range.</td></tr>
          @endforelse
        </tbody>
        <tfoot>
          <tr>
            <td colspan="4">Total / Closing Balance</td>
            <td class="num">{{ number_format($totalDebit, 2) }}</td>
            <td class="num">{{ number_format($totalCredit, 2) }}</td>
            <td class="num">{{ $side($balance) }}</td>
          </tr>
        </tfoot>
      </table>
    </div>

    @if(!$selectedAccount && $accountTotals->isNotEmpty())
    <div style="margin-top:22px">
      <h3 style="margin:0 0 10px;font-size:15px;color:#0a0f1a">Total of each expense</h3>
      <div class="sl-scroll">
        <table class="sl-table">
          <thead><tr><th>Expense Account</th><th class="num">Entries</th><th class="num">Amount (Rs)</th></tr></thead>
          <tbody>
            @foreach($accountTotals as $accountId => $accountTotal)
            <tr>
              <td><a class="r-link" title="Show only this expense" href="{{ $expenseLink($accountId) }}">{{ $accountTotal['label'] }}</a></td>
              <td class="num">{{ $accountTotal['entries'] }}</td>
              <td class="num">{{ $side($accountTotal['amount']) }}</td>
            </tr>
            @endforeach
          </tbody>
          <tfoot><tr><td>Total</td><td class="num">{{ $accountTotals->sum('entries') }}</td><td class="num">{{ $side(round((float) $accountTotals->sum('amount'), 2)) }}</td></tr></tfoot>
        </table>
      </div>
    </div>
    @endif
    <p class="sl-hint">Debit = money spent · Credit = expense reduced or closed at year-end. Click a voucher to open the saved entry, or an expense to see only that one. Shows posted entries only (posted in the Day Book), so it always matches the Trial Balance.</p>
  </div>
  @endif
</main>
</body>
</html>
