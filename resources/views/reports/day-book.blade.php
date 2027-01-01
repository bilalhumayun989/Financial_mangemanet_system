<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width,initial-scale=1">
  <x-favicon />
  <title>{{ $title }} · QYH</title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800;900&display=swap" rel="stylesheet">
  <style>
  body{background:var(--surface)}
  .db-wrap{max-width:1600px;margin:0 auto;padding:26px clamp(14px,2.5vw,52px) 54px}
  .db-header{display:flex;justify-content:space-between;align-items:center;gap:14px;margin-bottom:22px;flex-wrap:wrap}
  .db-header h1{font-size:24px;font-weight:800;letter-spacing:-.5px;color:var(--ink)}
  .db-header p{font-size:12.5px;color:var(--muted);margin-top:3px}
  .db-actions{display:flex;gap:8px;flex-wrap:wrap}
  .db-btn{height:38px;padding:0 16px;border:1px solid var(--line-strong);border-radius:7px;background:#fff;color:var(--ink);font-size:12.5px;font-weight:600;cursor:pointer;text-decoration:none;display:inline-flex;align-items:center;transition:all .12s;white-space:nowrap}
  .db-btn:hover{border-color:var(--accent);background:var(--surface)}
  .db-btn.primary{background:var(--strong);color:var(--on-strong);border-color:var(--strong)}
  .db-flash{padding:12px 16px;border-radius:8px;font-size:13px;border:1px solid #86efac;background:#f0fdf4;color:#166534;margin-bottom:16px}

  /* Params form */
  .db-params{background:#fff;border:1px solid var(--line);border-radius:14px;padding:28px 32px;max-width:720px;box-shadow:0 4px 16px rgba(31,68,121,.07)}
  .db-params h2{font-size:20px;font-weight:800;color:var(--ink);margin-bottom:5px}
  .db-params>p{font-size:13px;color:var(--muted);margin-bottom:22px}
  .db-params-top{display:grid;grid-template-columns:1fr 1fr;gap:16px 20px}
  .db-params-top .full{grid-column:1/-1}
  .db-p-field{display:flex;flex-direction:column;gap:5px}
  .db-p-field label{font-size:11px;font-weight:700;text-transform:uppercase;letter-spacing:.4px;color:var(--muted)}
  .db-p-field input,.db-p-field select{height:40px;padding:0 11px;border:1px solid var(--line-strong);border-radius:7px;background:#fff;color:var(--ink);font-size:13px;transition:all .15s}
  .db-p-field input:focus,.db-p-field select:focus{outline:none;border-color:var(--accent);box-shadow:0 0 0 3px var(--glow)}
  .db-params-submit{margin-top:22px;display:flex;justify-content:flex-end}

  /* Paper / preview */
  .db-paper{background:#fff;border:1px solid var(--line);border-radius:14px;padding:26px clamp(14px,2.5vw,32px);box-shadow:0 4px 16px rgba(31,68,121,.07)}
  .db-paper-head{display:grid;grid-template-columns:1fr 2fr 1fr;align-items:start;margin-bottom:18px;gap:10px}
  .db-paper-head h2{text-align:center;font-size:22px;font-weight:800;color:var(--ink);letter-spacing:-.4px}
  .db-paper-head .meta{font-size:11.5px;color:var(--muted);text-align:right}
  .db-paper-head .meta-left{font-size:11.5px;color:var(--muted)}
  .db-paper-divider{height:3px;background:linear-gradient(var(--line-strong),var(--line-strong));border-radius:2px;margin-bottom:16px}

  .db-waiting{margin-bottom:12px;padding:10px 12px;border:1px solid #fcd34d;border-radius:8px;background:#fffbeb;color:#92400e;font-size:12.5px}
  .db-waiting a{font-weight:700;color:#92400e}
  @media print{.db-waiting{display:none!important}}

  @media(max-width:650px){.db-wrap{padding:18px 14px 36px}.db-header{flex-direction:column;align-items:flex-start}.db-params{padding:20px 16px}.db-params-top{grid-template-columns:1fr}.db-params-top .full{grid-column:auto}.db-paper-head{grid-template-columns:1fr;gap:5px}.db-paper-head h2{text-align:left}.db-paper-head .meta{text-align:left}}
  @media print{body{background:#fff}.db-header,.db-params,.db-flash,.app-nav,.page-toolbar{display:none!important}.db-wrap{padding:5mm}.db-paper{border:0;box-shadow:none;border-radius:0}}
  </style>
</head>
<body>
@include('components.main-navigation')

<main class="db-wrap">
  <header class="db-header">
    <div>
      <h1>{{ $title }}</h1>
      <p>Saved transactions for the selected dates and voucher range.</p>
    </div>
  </header>

  @if(session('success'))<div class="db-flash">{{ session('success') }}</div>@endif
  @if(session('confirmation_warning'))<div class="db-flash" style="border-color:#f59e0b;background:#fffbeb;color:#92400e">{{ session('confirmation_warning') }}</div>@endif
  @if($errors->any())<div class="db-flash" style="border-color:#fca5a5;background:#fef2f2;color:#991b1b">@foreach($errors->all() as $error)<div>{{ $error }}</div>@endforeach</div>@endif

  @if(!$preview)
  <form class="db-params" method="get">
    <input type="hidden" name="preview" value="1">
    <h2>Report Parameters</h2>
    <p>Enter values for the Day Book report</p>
    <div class="db-params-top">
      <div class="db-p-field"><label for="from">From Date</label><input id="from" name="from" type="date" value="{{ $from->toDateString() }}" required autofocus></div>
      <div class="db-p-field"><label for="to">To Date</label><input id="to" name="to" type="date" value="{{ $to->toDateString() }}" required></div>
      <div class="db-p-field full"><label for="transaction">Transaction</label>
        <select id="transaction" name="transaction">
          <option value="*">All transactions (%)</option>
          @foreach($transactionOptions as $key=>$label)<option value="{{ $key }}" @selected($transaction===$key)>{{ $label }}</option>@endforeach
        </select>
      </div>
      <div class="db-p-field"><label for="voucher_from">Voucher # From</label><input id="voucher_from" name="voucher_from" type="number" min="0" value="{{ $voucherFrom }}" required></div>
      <div class="db-p-field"><label for="voucher_to">Voucher # To</label><input id="voucher_to" name="voucher_to" type="number" min="0" value="{{ $voucherTo }}" required></div>
      <div class="db-p-field"><label for="posted">Posted</label>
        <select id="posted" name="posted">
          <option value="no" @selected($posted==='no')>N · Not posted</option>
          <option value="yes" @selected($posted==='yes')>Y · Posted</option>
        </select>
      </div>
    </div>
    <div class="db-params-submit">
      <button class="db-btn primary" type="submit">Preview Day Book</button>
    </div>
  </form>

  @else

  <div class="db-paper">
    <div class="db-paper-head">
      <div class="meta-left">LGR</div>
      <h2>DAY BOOK</h2>
      <div class="meta">{{ $from->format('d/m/Y') }} &nbsp; TO &nbsp; {{ $to->format('d/m/Y') }}<br>Printed {{ now()->format('d/m/Y') }}</div>
    </div>
    <div class="db-paper-divider"></div>
    @if($waitingOutside > 0)
    <div class="db-waiting">{{ $waitingOutside }} more {{ str('entry')->plural($waitingOutside) }} {{ $waitingOutside === 1 ? 'is' : 'are' }} waiting outside these filters. <a href="{{ route('accounts.report',['report'=>'day-book','from'=>$firstWaiting->toDateString(),'to'=>$lastWaiting->toDateString(),'transaction'=>$transaction,'posted'=>'no','preview'=>1]) }}">Show all waiting</a></div>
    @endif
    <x-day-book-entries :entries="$dayEntries" :posted="$posted" :transaction="$transaction" :transaction-options="$transactionOptions" :from="$from" :to="$to" />
  </div>
  @endif
</main>
</body>
</html>
