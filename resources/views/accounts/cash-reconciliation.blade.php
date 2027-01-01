<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width,initial-scale=1">
  <x-favicon />
  <title>Cash Reconciliation · QYH</title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
  <style>
    *{box-sizing:border-box}body{margin:0;background:var(--surface);color:var(--text);font-family:Inter,Arial,sans-serif}
    .yq-wrap{max-width:1240px;margin:0 auto;padding:28px 24px 52px}
    .yq-head{margin-bottom:22px}.yq-head h1{margin:0;font-size:26px;font-weight:750;letter-spacing:-.4px}.yq-head p{margin:7px 0 0;color:var(--muted);font-size:13px;line-height:1.55}
    .yq-panel{margin-bottom:18px;border:1px solid var(--line);border-radius:10px;background:#fff;box-shadow:0 2px 8px rgba(31,68,121,.04)}
    .yq-panel h2{margin:0;font-size:16px}.yq-create{padding:22px 24px}.yq-create-head{margin-bottom:16px}.yq-create-head p{margin:5px 0 0;color:var(--muted);font-size:12.5px;line-height:1.5}
    .yq-field input,.yq-field textarea{width:100%;background:#fff;color:var(--text);font:14px Inter,Arial,sans-serif}
    .yq-btn{display:inline-flex;align-items:center;justify-content:center;border:1px solid var(--line-strong);border-radius:7px;background:#fff;color:var(--ink);font:600 13px Inter,Arial,sans-serif;cursor:pointer}
    .yq-btn:hover{border-color:var(--strong);background:var(--tint)}.yq-btn.primary{background:var(--strong);border-color:var(--strong);color:#fff}.yq-btn.primary:hover{background:var(--strong)}
    .yq-alert,.yq-errors,.cr-warning{padding:11px 14px;margin:0 0 14px;border:1px solid #86efac;border-radius:7px;background:#f0fdf4;color:#166534;font-size:13px}
    .yq-errors{border-color:#fca5a5;background:#fef2f2;color:#991b1b}.cr-warning{border-color:#fcd34d;background:#fffbeb;color:#92400e}
    .cr-date{max-width:220px;margin-bottom:18px}
    .cr-sides{display:grid;grid-template-columns:repeat(auto-fit,minmax(min(100%,380px),1fr));gap:16px;margin-bottom:16px}
    .cr-side.cr-total{display:grid;grid-template-columns:repeat(3,1fr);gap:12px 16px;align-items:center;margin-bottom:16px;background:var(--mist);border-color:var(--line-strong)}.cr-side.cr-total :is(.rp-stat,.cr-result){margin:0}.cr-sum span{display:block;color:var(--muted);font-size:12.5px;font-weight:600}.cr-sum b{display:block;margin-top:5px;font-size:24px;font-weight:800;font-variant-numeric:tabular-nums}
    .cr-mode{display:flex;gap:10px;flex-wrap:wrap;margin:0 0 18px;padding:0;border:0}.cr-mode label{display:flex;align-items:center;gap:8px;padding:10px 16px;border:1px solid var(--line-strong);border-radius:8px;background:#fff;font-size:13.5px;font-weight:600;cursor:pointer}.cr-mode label:has(:checked){border-color:var(--strong);background:var(--tint);color:var(--strong)}.cr-mode input{accent-color:var(--strong)}
    .cr-table .total td{font-weight:700;background:var(--surface)}
    .cr-side{padding:18px;border:1px solid var(--line);border-radius:10px;background:var(--surface)}
    .cr-side .rp-stat{margin-bottom:14px}.cr-side .rp-stat span{display:block;color:var(--muted);font-size:12.5px;font-weight:600}.cr-side .rp-stat strong{display:block;margin-top:5px;font-size:24px;font-weight:800;font-variant-numeric:tabular-nums}
    .cr-result{display:block;min-height:36px;margin-top:12px;padding:8px 12px;border-radius:7px;background:var(--mist);color:var(--muted);font-size:13px;font-weight:600}
    .cr-same{color:#166534}.cr-short{color:#b91c1c}.cr-extra{color:#92400e}
    .cr-result.cr-same{background:#f0fdf4}.cr-result.cr-short{background:#fef2f2}.cr-result.cr-extra{background:#fffbeb}
    .cr-foot{margin-top:18px}
    .cr-opening-line{display:flex;align-items:center;gap:8px 22px;flex-wrap:wrap;font-size:13px;color:var(--text)}.cr-opening-line strong{color:var(--text)}
    .cr-opening summary{width:max-content;margin-top:12px;color:var(--strong);font-size:13px;font-weight:600;cursor:pointer}.cr-opening form{margin-top:16px}
    .yq-table-panel{overflow:hidden}.yq-table-head{display:flex;align-items:center;justify-content:space-between;gap:12px;flex-wrap:wrap;padding:16px 24px;border-bottom:1px solid var(--line)}
    .yq-scroll{overflow-x:auto}.cr-table{width:100%;min-width:980px;border-collapse:collapse;font-size:12.5px}
    .cr-table th{padding:11px 12px;background:var(--surface);color:var(--muted);text-align:left;font-size:11.5px;white-space:nowrap}.cr-table td{padding:11px 12px;border-top:1px solid var(--line-soft);vertical-align:top}
    .cr-table .num{text-align:right;white-space:nowrap;font-variant-numeric:tabular-nums}.cr-table .nowrap{white-space:nowrap}.cr-table .opening td{background:var(--surface)}.cr-table .first td{border-top-color:var(--line-strong)}.cr-table .notes{min-width:150px;overflow-wrap:anywhere;white-space:pre-line}
    .cr-empty{padding:30px;text-align:center;color:var(--muted)}
    @media(max-width:720px){.cr-side.cr-total{grid-template-columns:1fr}.yq-wrap{padding:20px 14px 36px}}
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
  // The last way of counting is offered again.
  $byTotal = old('counted_total') !== null || (old('counted_cash') === null && $log->firstWhere('is_opening', false)?->counted_total !== null);
  $isOpeningForm = $opening === null || old('_method') === 'PUT';
@endphp
<main class="yq-wrap">
  <header class="yq-head"><h1>Cash Reconciliation</h1><p>Count the cash and cheques in your hand and check them with the books, whenever you want.</p></header>

  @if(session('success'))<div class="yq-alert" role="status">{{ session('success') }}</div>@endif
  @if(session('warning'))<div class="cr-warning" role="status">{{ session('warning') }}</div>@endif
  @if($errors->any())<div class="yq-errors" role="alert">{{ $errors->first() }}</div>@endif

  @if($opening === null)
    @if($user->hasAccess('cash-reconciliation', 'add'))
    <section class="yq-panel yq-create" aria-labelledby="cr-opening-title">
      <div class="yq-create-head"><h2 id="cr-opening-title">Opening Balance</h2><p>Only the first time: type the cash and cheques you had at the start of this date, before that day's entries. The books then start from these amounts.</p></div>
      <form method="post" action="{{ route('cash-reconciliation.opening.store') }}">
        @csrf
        @include('accounts.partials.cash-opening-fields', ['prefix' => 'opening', 'values' => ['reconciled_on' => old('reconciled_on', now()->toDateString()), 'counted_cash' => old('counted_cash'), 'counted_cheque' => old('counted_cheque'), 'notes' => old('notes')]])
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
        <fieldset class="cr-mode" aria-label="How do you want to enter it?">
          <label><input type="radio" name="count_by" value="separate" @checked(! $byTotal)>Cash and cheques separately</label>
          <label><input type="radio" name="count_by" value="total" @checked($byTotal)>Total only</label>
        </fieldset>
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
        <div class="cr-side cr-total" data-book="{{ round($books['cash'] + $books['cheque'], 2) }}">
          <div class="rp-stat"><span>Total in the books (cash + cheques)</span><strong>Rs {{ $money($books['cash'] + $books['cheque']) }}</strong></div>
          <div class="cr-sum"><span>Total you counted</span><b data-total>—</b></div>
          <div class="yq-field" data-total-field hidden><label for="cr-total">Total you counted *</label><input id="cr-total" type="number" name="counted_total" min="0" step="0.01" inputmode="decimal" data-money required disabled placeholder="Amount" value="{{ old('counted_total') }}"></div>
          <span class="cr-result" aria-live="polite">Type both amounts to compare</span>
        </div>
        <div class="yq-field"><label for="cr-notes">Remarks</label><textarea class="fm-grow" id="cr-notes" name="notes" maxlength="2000" rows="1" placeholder="Your remarks">{{ $isOpeningForm ? '' : old('notes') }}</textarea></div>
        <div class="cr-foot"><button class="yq-btn primary" type="submit">Save Reconciliation</button></div>
      </form>
    </section>

    <section class="yq-panel yq-create cr-opening" aria-label="Opening balance">
      <div class="cr-opening-line"><strong>Opening balance</strong><span>{{ $opening->reconciled_on->format('d/m/Y') }}</span><span>Cash Rs {{ $money($opening->counted_cash) }}</span><span>Cheques Rs {{ $money($opening->counted_cheque) }}</span><span>Total Rs {{ $money((float) $opening->counted_cash + (float) $opening->counted_cheque) }}</span></div>
      @if($user->hasAccess('cash-reconciliation', 'edit'))
      <details @if(old('_method') === 'PUT') open @endif>
        <summary>Change opening balance</summary>
        <form method="post" action="{{ route('cash-reconciliation.opening.update') }}">
          @csrf @method('PUT')
          @include('accounts.partials.cash-opening-fields', ['prefix' => 'change', 'values' => old('_method') === 'PUT' ? old() : ['reconciled_on' => $opening->reconciled_on->toDateString(), 'counted_cash' => $opening->counted_cash, 'counted_cheque' => $opening->counted_cheque, 'notes' => $opening->notes]])
          <div class="cr-foot"><button class="yq-btn" type="submit">Save Changed Opening Balance</button></div>
        </form>
      </details>
      @endif
    </section>
  @endif

  <section class="yq-panel yq-table-panel" aria-labelledby="cr-log-title">
    <div class="yq-table-head"><h2 id="cr-log-title">Reconciliation Log ({{ $log->count() }})</h2><x-list-filter list=".yq-table-panel" placeholder="Result, user, remarks or amount" /></div>
    <div class="yq-scroll"><table class="cr-table">
      <thead><tr><th>Date</th><th>Saved</th><th>By</th><th>Account</th><th class="num">In books</th><th class="num">Counted</th><th>Result</th><th>Remarks</th></tr></thead>
      <tbody>
        @forelse($log as $row)
        @foreach($row->results() as $line)
        @php([$class, $text] = $row->is_opening ? ['', $row->is($opening) ? 'Opening balance' : 'Old opening balance'] : $result($line['difference']))
        <tr data-list-row data-list-date="{{ $row->reconciled_on->toDateString() }}" @class(['opening' => $row->is_opening, 'first' => $loop->first, 'total' => $loop->last])>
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
  const money=value=>value.toLocaleString('en-US',{minimumFractionDigits:2,maximumFractionDigits:2});
  // Opening balance: cash and cheques added together while you type.
  document.querySelectorAll('[data-opening-total]').forEach(total=>{
    const inputs=[...total.closest('form').querySelectorAll('[name^=counted_]')];
    const add=()=>{total.textContent=`Rs ${money(inputs.reduce((sum,input)=>sum+Number(input.value),0))}`};
    inputs.forEach(input=>input.addEventListener('input',add));
    add();
  });
  const form=document.getElementById('cr-form');
  if(!form)return;
  const separate=[...form.querySelectorAll('[name=counted_cash],[name=counted_cheque]')],totalInput=form.elements.counted_total;
  const byTotal=()=>form.elements.count_by.value==='total';
  const compare=()=>{
    const inputs=byTotal()?[totalInput]:separate;
    form.querySelectorAll('.cr-side').forEach(side=>{
      const isTotal=side.classList.contains('cr-total'),own=isTotal?inputs:[side.querySelector('input')];
      if(!isTotal&&byTotal())return;
      const result=side.querySelector('.cr-result'),empty=own.some(input=>input.value.trim()==='');
      const counted=own.reduce((sum,input)=>sum+Number(input.value),0),difference=Math.round((counted-Number(side.dataset.book))*100)/100;
      if(isTotal)side.querySelector('[data-total]').textContent=own.every(input=>input.value.trim()==='')?'—':`Rs ${money(counted)}`;
      result.className='cr-result'+(empty?'':difference<0?' cr-short':difference>0?' cr-extra':' cr-same');
      result.textContent=empty?(isTotal&&!byTotal()?'Type both amounts to compare':'Type the amount to compare'):difference<0?`Short Rs ${money(-difference)}`:difference>0?`Extra Rs ${money(difference)}`:'Same as the books';
    });
  };
  // Total only: one box for everything. The boxes that are not used are switched off, so they are not sent.
  const setMode=()=>{
    const total=byTotal();
    separate.forEach(input=>{
      input.disabled=total;
      input.closest('.yq-field').hidden=total;
      input.closest('.cr-side').querySelector('.cr-result').hidden=total;
    });
    totalInput.disabled=!total;
    form.querySelector('[data-total-field]').hidden=!total;
    form.querySelector('.cr-sum').hidden=total;
    compare();
  };
  form.querySelectorAll('[name=count_by]').forEach(radio=>radio.addEventListener('change',()=>{setMode();(byTotal()?totalInput:separate[0]).focus()}));
  [...separate,totalInput].forEach(input=>input.addEventListener('input',compare));
  setMode();
  // The balances belong to a date, so another date loads its own.
  const date=document.getElementById('cr-date');
  date.addEventListener('change',()=>{
    if(date.value&&date.checkValidity())location.href=`{{ route('cash-reconciliation.index') }}?date=${date.value}`;
  });
})();
</script>
</body>
</html>
