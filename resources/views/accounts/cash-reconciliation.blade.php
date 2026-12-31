<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width,initial-scale=1">
  <title>Cash Reconciliation · Financial Management System</title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
  <style>
    *{box-sizing:border-box}body{margin:0;background:#f5f7fb;color:#16263c;font-family:Inter,Arial,sans-serif}
    .yq-wrap{max-width:1240px;margin:0 auto;padding:28px 24px 52px}
    .yq-head{margin-bottom:22px}.yq-head h1{margin:0;font-size:26px;font-weight:750;letter-spacing:-.4px}.yq-head p{margin:7px 0 0;color:#64748b;font-size:13px;line-height:1.55}
    .yq-panel{margin-bottom:18px;border:1px solid #dce4ed;border-radius:10px;background:#fff;box-shadow:0 2px 8px #17324f0b}
    .yq-panel h2{margin:0;font-size:16px}.yq-create{padding:22px 24px}.yq-create-head{margin-bottom:16px}.yq-create-head p{margin:5px 0 0;color:#64748b;font-size:12.5px;line-height:1.5}
    .yq-field input,.yq-field textarea{width:100%;background:#fff;color:#16263c;font:14px Inter,Arial,sans-serif}
    .yq-btn{display:inline-flex;align-items:center;justify-content:center;border:1px solid #ccd7e4;border-radius:7px;background:#fff;color:#284766;font:600 13px Inter,Arial,sans-serif;cursor:pointer}
    .yq-btn:hover{border-color:#0f766e;background:#f5fffe}.yq-btn.primary{background:#0f766e;border-color:#0f766e;color:#fff}.yq-btn.primary:hover{background:#115e59}
    .yq-alert,.yq-errors,.cr-warning{padding:11px 14px;margin:0 0 14px;border:1px solid #86efac;border-radius:7px;background:#f0fdf4;color:#166534;font-size:13px}
    .yq-errors{border-color:#fca5a5;background:#fef2f2;color:#991b1b}.cr-warning{border-color:#fcd34d;background:#fffbeb;color:#92400e}
    .cr-date{max-width:220px;margin-bottom:18px}
    .cr-sides{display:grid;grid-template-columns:repeat(auto-fit,minmax(min(100%,380px),1fr));gap:16px;margin-bottom:16px}
    .cr-banks-title{margin:4px 0 12px;font-size:14px;font-weight:700}.cr-banks-title span{color:#64748b;font-size:12.5px;font-weight:500}
    .cr-side{padding:18px;border:1px solid #dce4ed;border-radius:10px;background:#fbfcfe}
    .cr-side .rp-stat{margin-bottom:14px}.cr-side .rp-stat span{display:block;color:#64748b;font-size:12.5px;font-weight:600}.cr-side .rp-stat strong{display:block;margin-top:5px;font-size:24px;font-weight:800;font-variant-numeric:tabular-nums}
    .cr-result{display:block;min-height:36px;margin-top:12px;padding:8px 12px;border-radius:7px;background:#f1f5f9;color:#64748b;font-size:13px;font-weight:600}
    .cr-same{color:#166534}.cr-short{color:#b91c1c}.cr-extra{color:#92400e}
    .cr-result.cr-same{background:#f0fdf4}.cr-result.cr-short{background:#fef2f2}.cr-result.cr-extra{background:#fffbeb}
    .cr-foot{margin-top:18px}
    .cr-opening-line{display:flex;align-items:center;gap:8px 22px;flex-wrap:wrap;font-size:13px;color:#475569}.cr-opening-line strong{color:#16263c}
    .cr-opening summary{width:max-content;margin-top:12px;color:#0f766e;font-size:13px;font-weight:600;cursor:pointer}.cr-opening form{margin-top:16px}
    .yq-table-panel{overflow:hidden}.yq-table-head{display:flex;align-items:center;justify-content:space-between;gap:12px;flex-wrap:wrap;padding:16px 24px;border-bottom:1px solid #e7edf3}
    .yq-scroll{overflow-x:auto}.cr-table{width:100%;min-width:980px;border-collapse:collapse;font-size:12.5px}
    .cr-table th{padding:11px 12px;background:#f8fafc;color:#64748b;text-align:left;font-size:11.5px;white-space:nowrap}.cr-table td{padding:11px 12px;border-top:1px solid #edf1f5;vertical-align:top}
    .cr-table .num{text-align:right;white-space:nowrap;font-variant-numeric:tabular-nums}.cr-table .nowrap{white-space:nowrap}.cr-table .opening td{background:#f6fbfb}.cr-table .first td{border-top-color:#b9c7d6}.cr-table .notes{min-width:150px;overflow-wrap:anywhere;white-space:pre-line}
    .cr-empty{padding:30px;text-align:center;color:#64748b}
    @media(max-width:720px){.yq-wrap{padding:20px 14px 36px}}
  </style>
</head>
<body>
@include('components.main-navigation')
@php
  $user = auth()->user();
  $money = fn (float|string $amount): string => number_format((float) $amount, 2);
  $result = fn (float $difference): array => match (true) {
      $difference < 0 => ['cr-short', 'Short Rs '.number_format(-$difference, 2)],
      $difference > 0 => ['cr-extra', 'Extra Rs '.number_format($difference, 2)],
      default => ['cr-same', 'Same'],
  };
  $isOpeningForm = $opening === null || old('_method') === 'PUT';
@endphp
<main class="yq-wrap">
  <header class="yq-head"><h1>Cash Reconciliation</h1><p>Check the cash and cheques in your hand, and your banks, with the books whenever you want.</p></header>

  @if(session('success'))<div class="yq-alert" role="status">{{ session('success') }}</div>@endif
  @if(session('warning'))<div class="cr-warning" role="status">{{ session('warning') }}</div>@endif
  @if($errors->any())<div class="yq-errors" role="alert">{{ $errors->first() }}</div>@endif

  @if($opening === null)
    @if($user->hasAccess('cash-reconciliation', 'add'))
    <section class="yq-panel yq-create" aria-labelledby="cr-opening-title">
      <div class="yq-create-head"><h2 id="cr-opening-title">Opening Balance</h2><p>Only the first time: type the cash, cheques and bank balances you had at the start of this date, before that day's entries. The books then start from these amounts.</p></div>
      <form method="post" action="{{ route('cash-reconciliation.opening.store') }}">
        @csrf
        @include('accounts.partials.cash-opening-fields', ['prefix' => 'opening', 'values' => ['reconciled_on' => old('reconciled_on', now()->toDateString()), 'counted_cash' => old('counted_cash'), 'counted_cheque' => old('counted_cheque'), 'banks' => old('banks', []), 'notes' => old('notes')]])
        <div class="cr-foot"><button class="yq-btn primary" type="submit">Save Opening Balance</button></div>
      </form>
    </section>
    @else
    <div class="cr-warning">The opening balance is not entered yet.</div>
    @endif
  @else
    @if($unpostedCount)
    <div class="cr-warning">{{ $unpostedCount }} cash {{ $unpostedCount === 1 ? 'entry is' : 'entries are' }} not posted yet up to {{ $date->format('d/m/Y') }}, so {{ $unpostedCount === 1 ? 'it is' : 'they are' }} not in these balances.@if($user->hasAccess('day-book')) <a class="r-link" href="{{ route('accounts.report', ['report' => 'day-book', 'from' => $unpostedFrom->toDateString(), 'to' => $date->toDateString(), 'posted' => 'no', 'preview' => 1]) }}">Open Day Book</a>@endif</div>
    @endif

    <section class="yq-panel yq-create" aria-labelledby="cr-count-title">
      <div class="yq-create-head"><h2 id="cr-count-title">Reconcile</h2><p>Type what you counted. A difference is only written in the log; it does not change any account.</p></div>
      <form method="post" action="{{ route('cash-reconciliation.store') }}" id="cr-form">
        @csrf
        <div class="yq-field cr-date"><label for="cr-date">Date</label><input id="cr-date" type="date" name="reconciled_on" required min="{{ $opening->reconciled_on->toDateString() }}" max="{{ now()->toDateString() }}" value="{{ $date->toDateString() }}"></div>
        <div class="cr-sides">
          @foreach(['cash' => ['cash_in_hand', 'Cash in hand', 'Cash you counted'], 'cheque' => ['cheque_on_hand', 'Cheques in hand', 'Cheques you counted (total)']] as $side => [$role, $label, $countLabel])
          <div class="cr-side" data-book="{{ $books[$side] }}">
            <div class="rp-stat"><span>{{ $label }} in the books</span><strong><x-ledger-link :account="$accounts->get($role)?->id" :from="$opening->reconciled_on" :to="$date">Rs {{ $money($books[$side]) }}</x-ledger-link></strong></div>
            <div class="yq-field"><label for="cr-{{ $side }}">{{ $countLabel }} *</label><input id="cr-{{ $side }}" type="number" name="counted_{{ $side }}" min="0" step="0.01" inputmode="decimal" data-money required placeholder="Amount" value="{{ $isOpeningForm ? '' : old('counted_'.$side) }}"></div>
            <span class="cr-result" aria-live="polite">Type the amount to compare</span>
          </div>
          @endforeach
        </div>
        @if($banks->isNotEmpty())
        <h3 class="cr-banks-title">Banks <span>· leave a bank empty if you are not checking it</span></h3>
        <div class="cr-sides">
          @foreach($banks as $bank)
          <div class="cr-side" data-book="{{ $bankBooks[$bank->id] }}">
            <div class="rp-stat"><span>{{ $bank->name }} in the books</span><strong><x-ledger-link :account="$bank->id" :from="$opening->reconciled_on" :to="$date">Rs {{ $money($bankBooks[$bank->id]) }}</x-ledger-link></strong></div>
            <div class="yq-field"><label for="cr-bank-{{ $bank->id }}">Balance the bank shows</label><input id="cr-bank-{{ $bank->id }}" type="number" name="banks[{{ $bank->id }}]" step="0.01" inputmode="decimal" placeholder="Amount" value="{{ $isOpeningForm ? '' : old('banks.'.$bank->id) }}"></div>
            <span class="cr-result" aria-live="polite">Type the amount to compare</span>
          </div>
          @endforeach
        </div>
        @endif
        <div class="yq-field"><label for="cr-notes">Remarks</label><textarea class="fm-grow" id="cr-notes" name="notes" maxlength="2000" rows="1" placeholder="Your remarks">{{ $isOpeningForm ? '' : old('notes') }}</textarea></div>
        <div class="cr-foot"><button class="yq-btn primary" type="submit">Save Reconciliation</button></div>
      </form>
    </section>

    <section class="yq-panel yq-create cr-opening" aria-label="Opening balance">
      <div class="cr-opening-line"><strong>Opening balance</strong><span>{{ $opening->reconciled_on->format('d/m/Y') }}</span><span>Cash Rs {{ $money($opening->counted_cash) }}</span><span>Cheques Rs {{ $money($opening->counted_cheque) }}</span>@foreach($opening->banks ?? [] as $bank)<span>{{ $bank['name'] }} Rs {{ $money($bank['counted']) }}</span>@endforeach</div>
      @if($user->hasAccess('cash-reconciliation', 'edit'))
      <details @if(old('_method') === 'PUT') open @endif>
        <summary>Change opening balance</summary>
        <form method="post" action="{{ route('cash-reconciliation.opening.update') }}">
          @csrf @method('PUT')
          @include('accounts.partials.cash-opening-fields', ['prefix' => 'change', 'values' => old('_method') === 'PUT' ? old() : ['reconciled_on' => $opening->reconciled_on->toDateString(), 'counted_cash' => $opening->counted_cash, 'counted_cheque' => $opening->counted_cheque, 'banks' => $opening->countedBanks(), 'notes' => $opening->notes]])
          <div class="cr-foot"><button class="yq-btn" type="submit">Save Changed Opening Balance</button></div>
        </form>
      </details>
      @endif
    </section>
  @endif

  <section class="yq-panel yq-table-panel" aria-labelledby="cr-log-title">
    <div class="yq-table-head"><h2 id="cr-log-title">Reconciliation Log ({{ $log->count() }})</h2><x-list-filter list=".yq-table-panel" placeholder="Bank, result, user, remarks or amount" /></div>
    <div class="yq-scroll"><table class="cr-table">
      <thead><tr><th>Date</th><th>Saved</th><th>By</th><th>Account</th><th class="num">In books</th><th class="num">Counted</th><th>Result</th><th>Remarks</th></tr></thead>
      <tbody>
        @forelse($log as $row)
        @foreach($row->results() as $line)
        @php([$class, $text] = $row->is_opening ? ['', $row->is($opening) ? 'Opening balance' : 'Old opening balance'] : $result($line['difference']))
        <tr data-list-row data-list-date="{{ $row->reconciled_on->toDateString() }}" @class(['opening' => $row->is_opening, 'first' => $loop->first])>
          <td class="nowrap">{{ $row->reconciled_on->format('d/m/Y') }}</td>
          <td class="nowrap">{{ $row->created_at->format('d/m/Y h:i A') }}</td>
          <td>{{ $row->user?->name ?? '—' }}</td>
          <td>{{ $line['name'] }}</td>
          <td class="num">{{ $money($line['system']) }}</td>
          <td class="num">{{ $money($line['counted']) }}</td>
          <td class="nowrap"><strong class="{{ $class }}">{{ $text }}</strong></td>
          <td class="notes">{{ $row->notes ?: '—' }}</td>
        </tr>
        @endforeach
        @empty
        <tr class="empty-row"><td class="cr-empty" colspan="8">No reconciliation saved yet</td></tr>
        @endforelse
      </tbody>
    </table></div>
  </section>
</main>
<script>
(()=>{
  const form=document.getElementById('cr-form');
  if(!form)return;
  const money=value=>value.toLocaleString('en-US',{minimumFractionDigits:2,maximumFractionDigits:2});
  form.querySelectorAll('.cr-side').forEach(side=>{
    const input=side.querySelector('input'),result=side.querySelector('.cr-result'),book=Number(side.dataset.book);
    const compare=()=>{
      const empty=input.value.trim()==='',difference=Math.round((Number(input.value)-book)*100)/100;
      result.className='cr-result'+(empty?'':difference<0?' cr-short':difference>0?' cr-extra':' cr-same');
      result.textContent=empty?'Type the amount to compare':difference<0?`Short Rs ${money(-difference)}`:difference>0?`Extra Rs ${money(difference)}`:'Same as the books';
    };
    input.addEventListener('input',compare);
    compare();
  });
  // The balances belong to a date, so another date loads its own.
  const date=document.getElementById('cr-date');
  date.addEventListener('change',()=>{
    if(date.value&&date.checkValidity())location.href=`{{ route('cash-reconciliation.index') }}?date=${date.value}`;
  });
})();
</script>
</body>
</html>
