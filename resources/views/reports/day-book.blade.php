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
  .db-wrap{max-width:1600px;margin:0 auto;padding:26px clamp(14px,2.5vw,52px) 54px}
  .db-header{display:flex;justify-content:space-between;align-items:center;gap:14px;margin-bottom:22px;flex-wrap:wrap}
  .db-header h1{font-size:24px;font-weight:800;letter-spacing:-.5px;color:#0a0f1a}
  .db-header p{font-size:12.5px;color:#64748b;margin-top:3px}
  .db-actions{display:flex;gap:8px;flex-wrap:wrap}
  .db-btn{height:38px;padding:0 16px;border:1px solid #d1d9e0;border-radius:7px;background:#fff;color:#0a0f1a;font-size:12.5px;font-weight:600;cursor:pointer;text-decoration:none;display:inline-flex;align-items:center;transition:all .12s;white-space:nowrap}
  .db-btn:hover{border-color:#8DFFF9;background:#f7fcfc}
  .db-btn.primary{background:#0a0f1a;color:#8DFFF9;border-color:#0a0f1a}
  .db-flash{padding:12px 16px;border-radius:8px;font-size:13px;border:1px solid #86efac;background:#f0fdf4;color:#166534;margin-bottom:16px}

  /* Params form */
  .db-params{background:#fff;border:1px solid #e2e8f0;border-radius:14px;padding:28px 32px;max-width:720px;box-shadow:0 4px 16px rgba(0,0,0,.07)}
  .db-params h2{font-size:20px;font-weight:800;color:#0a0f1a;margin-bottom:5px}
  .db-params>p{font-size:13px;color:#64748b;margin-bottom:22px}
  .db-params-top{display:grid;grid-template-columns:1fr 1fr;gap:16px 20px}
  .db-params-top .full{grid-column:1/-1}
  .db-p-field{display:flex;flex-direction:column;gap:5px}
  .db-p-field label{font-size:11px;font-weight:700;text-transform:uppercase;letter-spacing:.4px;color:#64748b}
  .db-p-field input,.db-p-field select{height:40px;padding:0 11px;border:1px solid #d1d9e0;border-radius:7px;background:#fff;color:#0a0f1a;font-size:13px;transition:all .15s}
  .db-p-field input:focus,.db-p-field select:focus{outline:none;border-color:#00C9C0;box-shadow:0 0 0 3px rgba(141,255,249,.18)}
  .db-params-submit{margin-top:22px;display:flex;justify-content:flex-end}

  /* Paper / preview */
  .db-paper{background:#fff;border:1px solid #e2e8f0;border-radius:14px;padding:26px clamp(14px,2.5vw,32px);box-shadow:0 4px 16px rgba(0,0,0,.07)}
  .db-paper-head{display:grid;grid-template-columns:1fr 2fr 1fr;align-items:start;margin-bottom:18px;gap:10px}
  .db-paper-head h2{text-align:center;font-size:22px;font-weight:800;color:#0a0f1a;letter-spacing:-.4px}
  .db-paper-head .meta{font-size:11.5px;color:#64748b;text-align:right}
  .db-paper-head .meta-left{font-size:11.5px;color:#64748b}
  .db-paper-divider{height:3px;background:linear-gradient(90deg,#8DFFF9,#0a0f1a);border-radius:2px;margin-bottom:16px}

  .db-scroll{overflow:auto}
  .db-table{width:100%;min-width:960px;border-collapse:collapse;font-size:12.5px}
  .db-table th{text-align:left;padding:10px 12px;background:#f8fafc;color:#94a3b8;font-size:10.5px;font-weight:700;text-transform:uppercase;letter-spacing:.5px;border-bottom:2px solid #e2e8f0}
  .db-table td{padding:10px 12px;border-bottom:1px solid #f1f5f9;color:#374151}
  .db-table tbody tr:hover{background:#fafcff}
  .db-table .num{text-align:right;font-variant-numeric:tabular-nums}
  .db-table tfoot td{font-weight:700;background:#f1f5f9;border-top:2px solid #e2e8f0}
  .db-table .empty-row td{text-align:center;padding:32px;color:#94a3b8;font-style:italic}

  /* Post status */
  .db-post-status{display:inline-flex;align-items:center;gap:7px}
  .db-posted-y{font-weight:700;color:#166534}
  .db-posted-n{color:#94a3b8}
  .db-post-btn{height:26px;padding:0 10px;border:1px solid #d1d9e0;border-radius:5px;background:#fff;color:#374151;font-size:11px;font-weight:600;cursor:pointer;transition:all .12s}
  .db-post-btn:hover{border-color:#8DFFF9;background:#f7fcfc}
  .db-link{font-size:11px;font-weight:600;color:#0e7490}
  .db-actions{display:inline-flex;align-items:center;gap:6px;white-space:nowrap}
  .db-action{height:26px;padding:0 9px;border:1px solid #bce7e3;border-radius:5px;background:#f0fbf9;color:#087f78;font-size:11px;font-weight:600;cursor:pointer;text-decoration:none;display:inline-flex;align-items:center}
  .db-action:hover{background:#dcf5f1}
  .db-action.danger{border-color:#f5cccc;background:#fff8f8;color:#c43d42}
  .db-action.danger:hover{background:#ffebeb}
  .db-locked{font-size:11px;color:#94a3b8}
  .db-bulk{display:flex;align-items:center;gap:8px;flex-wrap:wrap;margin-bottom:12px;padding:10px 12px;border:1px solid #e2e8f0;border-radius:9px;background:#f8fafc}
  .db-bulk-count{margin-right:auto;padding-left:4px;color:#475569;font-size:12.5px}
  .db-bulk .db-btn{height:34px}
  .db-bulk .db-btn:disabled{opacity:.45;cursor:not-allowed}
  .db-bulk .db-btn.danger{border-color:#f5cccc;color:#c43d42}
  .db-select-col{width:34px;text-align:center!important}
  .db-select-col input{width:16px;height:16px;accent-color:#087f78;cursor:pointer;vertical-align:middle}
  .db-select-col span{position:absolute;width:1px;height:1px;overflow:hidden;clip-path:inset(50%)}
  .db-table tbody tr.is-selected{background:#effdfb}
  .db-waiting{margin-bottom:12px;padding:10px 12px;border:1px solid #fcd34d;border-radius:8px;background:#fffbeb;color:#92400e;font-size:12.5px}
  .db-waiting a{font-weight:700;color:#92400e}
  @media print{.db-actions-col,.db-select-col,.db-bulk,.db-waiting{display:none!important}}

  @media(max-width:650px){.db-wrap{padding:18px 14px 36px}.db-header{flex-direction:column;align-items:flex-start}.db-params{padding:20px 16px}.db-params-top{grid-template-columns:1fr}.db-params-top .full{grid-column:auto}.db-paper-head{grid-template-columns:1fr;gap:5px}.db-paper-head h2{text-align:left}.db-paper-head .meta{text-align:left}}
  @media print{body{background:#fff}.db-header,.db-params,.db-actions,.db-post-btn,.db-flash,.app-nav,.page-toolbar{display:none!important}.db-wrap{padding:5mm}.db-paper{border:0;box-shadow:none;border-radius:0}.db-scroll{overflow:visible}.db-table{min-width:0;font-size:9pt}.db-table th,.db-table td{padding:5px}}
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
    @php($mayPost = auth()->user()->hasAccess('day-book', 'edit'))
    @php($entryKey = fn (string $page): string => ['drawings' => 'home-expenses', 'delivery-order' => 'sale-voucher'][$page] ?? $page)
    @php($mayDelete = fn (string $page): bool => auth()->user()->hasAccess($entryKey($page), 'delete'))
    <style>
      @if(! $mayPost && ! $dayEntries->contains(fn ($entry) => $mayDelete($entry->page))).db-bulk,.db-select-col{display:none}@endif
      @if($dayEntries->every(fn ($entry) => ! $mayDelete($entry->page) && ! auth()->user()->hasAccess($entryKey($entry->page), 'edit'))).db-actions-col{display:none}@endif
    </style>
    @if($dayEntries->isNotEmpty())
    <form class="db-bulk" id="db-bulk" method="post" action="{{ route('reports.day-book.selected') }}">
      @csrf
      <input type="hidden" name="entries" id="db-bulk-entries">
      <button class="db-btn" type="button" id="db-select-all">Select all</button>
      <span class="db-bulk-count" id="db-bulk-count" aria-live="polite"></span>
      @if(! $mayPost)
      @elseif($posted === 'no')
      <button class="db-btn primary" name="action" value="post" data-label="Post selected" disabled>Post selected</button>
      @else
      <button class="db-btn primary" name="action" value="complete" data-label="Mark work complete" disabled>Mark work complete</button>
      <button class="db-btn" name="action" value="unpost" data-label="Unpost selected" disabled>Unpost selected</button>
      @endif
      @if($dayEntries->contains(fn ($entry) => $mayDelete($entry->page)))
      <button class="db-btn danger" name="action" value="delete" data-label="Delete selected" disabled>Delete selected</button>
      @endif
    </form>
    @endif
    <div class="db-scroll">
      <table class="db-table">
        <thead><tr><th class="db-select-col"><span>Select</span><input type="checkbox" id="db-select-head" aria-label="Select all entries"></th><th>Date</th><th>Voucher #</th><th>Transaction</th><th>Party</th><th>Description</th><th class="num">Debit (Rs)</th><th class="num">Credit (Rs)</th><th>Posted</th><th class="db-actions-col">Actions</th></tr></thead>
        <tbody>
          @php($debitTotal=0.0)
          @php($creditTotal=0.0)
          @forelse($dayEntries as $entry)
            @php($isDebit=in_array($entry->page,['cash-payment','purchase-voucher','business-expenses','home-expenses','drawings'],true) || ($entry->page==='cash-detail' && in_array(strtolower((string) $entry->entry_type),['cash out','payment','expense','home expense','asset','withdrawal'],true)))
            @php($isDispatch=in_array($entry->page,['sale-voucher','delivery-order'],true))
            @php($bulkActions=$isDispatch && $entry->confirmed_at ? ($entry->lifted ? [] : ['complete']) : [$entry->posted ? 'unpost' : 'post','delete'])
            @php($bulkActions=array_values(array_filter($bulkActions, fn ($bulkAction) => $bulkAction === 'delete' ? $mayDelete($entry->page) : $mayPost)))
            @php($debitAmount=$isDebit?(float)$entry->amount:0.0)
            @php($creditAmount=$isDebit?0.0:(float)$entry->amount)
            @php($debitTotal+=$debitAmount)
            @php($creditTotal+=$creditAmount)
            <tr>
              <td class="db-select-col">@if($bulkActions)<input type="checkbox" class="db-select" value="{{ $entry->id }}" data-actions="{{ implode(' ',$bulkActions) }}" data-amount="{{ (float) $entry->amount }}" aria-label="Select {{ $entry->voucher_number ?: $entry->delivery_order_number ?: $entry->reference ?: $entry->description }}">@endif</td>
              <td>{{ $entry->entry_date->format('d/m/Y') }}</td>
              <td><x-record-link :page="$entry->page" :id="$entry->id">{{ $entry->voucher_number ?: $entry->delivery_order_number ?: $entry->reference ?: $entry->id }}</x-record-link></td>
              <td>@if($transaction === '*')<a class="r-link" title="Show only this type" href="{{ route('accounts.report',['report'=>'day-book','from'=>$from->toDateString(),'to'=>$to->toDateString(),'transaction'=>$entry->page === 'drawings' ? 'home-expenses' : $entry->page,'posted'=>$posted,'preview'=>1]) }}">{{ $entry->page === 'drawings' ? 'Home Expenses' : ($transactionOptions[$entry->page] ?? str($entry->page)->replace('-',' ')->title()) }}</a>@else{{ $entry->page === 'drawings' ? 'Home Expenses' : ($transactionOptions[$entry->page] ?? str($entry->page)->replace('-',' ')->title()) }}@endif</td>
              <td><x-ledger-link :party="$entry->party_id" >{{ $entry->party?->name ?: '—' }}</x-ledger-link></td>
              <td>{{ $entry->line_narration ?: $entry->description }}@if($entry->due_date) · Due {{ $entry->due_date->format('d/m/Y') }}@endif</td>
              <td class="num">{{ $debitAmount?number_format($debitAmount,2):'—' }}</td>
              <td class="num">{{ $creditAmount?number_format($creditAmount,2):'—' }}</td>
              <td>
                @if(in_array($entry->page,['sale-voucher','delivery-order'],true))
                  @if($entry->confirmed_at)
                    <span class="db-post-status"><span class="db-posted-y">Confirmed</span></span>
                    @if(!$entry->lifted && ! $mayPost)
                    @elseif(!$entry->lifted)
                      <form method="post" action="{{ route('reports.day-book.complete',$entry) }}" style="display:inline">
                        @csrf
                        <button class="db-post-btn" type="submit">Mark work complete</button>
                      </form>
                    @else
                      <span>Work complete</span>
                    @endif
                  @elseif($entry->posted)
                    <span class="db-post-status">
                      <span class="db-posted-y">Y</span>
                      <a class="db-link" href="{{ route('dashboard') }}#do-confirmations">Confirm on Dashboard</a>
                      @if($mayPost)
                      <form method="post" action="{{ route('reports.day-book.toggle-posted',$entry) }}" style="display:inline">
                        @csrf
                        <button class="db-post-btn" type="submit">Unpost</button>
                      </form>
                      @endif
                    </span>
                  @else
                    <span class="db-post-status">
                      <span class="db-posted-n">Draft</span>
                      @if($mayPost)
                      <form method="post" action="{{ route('reports.day-book.toggle-posted',$entry) }}" style="display:inline">
                        @csrf
                        <button class="db-post-btn" type="submit">Post</button>
                      </form>
                      @endif
                    </span>
                  @endif
                @else
                  <span class="db-post-status">
                    <span class="{{ $entry->posted?'db-posted-y':'db-posted-n' }}">{{ $entry->posted?'Y':'N' }}</span>
                    @if($mayPost)
                    <form method="post" action="{{ route('reports.day-book.toggle-posted',$entry) }}" style="display:inline">
                      @csrf
                      <button class="db-post-btn" type="submit">{{ $entry->posted?'Unpost':'Post' }}</button>
                    </form>
                    @endif
                  </span>
                @endif
              </td>
              @php($entryPage = ['drawings' => 'home-expenses', 'delivery-order' => 'sale-voucher'][$entry->page] ?? $entry->page)
              @php($locked = in_array($entry->page, ['sale-voucher','delivery-order'], true) && $entry->confirmed_at)
              <td class="db-actions-col">
                <span class="db-actions">
                  @if($locked)
                    <span class="db-locked" title="Confirmed D.O.s are locked">Locked</span>
                  @else
                    @if(auth()->user()->hasAccess($entryPage, 'edit'))<a class="db-action" href="{{ route('business.page',['page'=>$entryPage,'record'=>$entry->id,'edit'=>1]) }}">Edit</a>@endif
                    @if(auth()->user()->hasAccess($entryPage, 'delete'))
                    <form method="post" action="{{ route('business.destroy',['page'=>$entryPage,'entry'=>$entry]) }}" style="display:inline" onsubmit="return confirm(@js(in_array($entry->page,['cash-payment','cash-receipt'],true) ? 'Delete the whole voucher '.$entry->voucher_number.' (all its lines)?' : 'Delete '.($entry->voucher_number ?: $entry->delivery_order_number ?: $entry->reference ?: 'this entry').'?'))">
                      @csrf @method('DELETE')
                      <input type="hidden" name="return" value="back">
                      <button class="db-action danger" type="submit">Delete</button>
                    </form>
                    @endif
                  @endif
                </span>
              </td>
            </tr>
          @empty
          <tr class="empty-row"><td colspan="10">No transactions match these parameters.</td></tr>
          @endforelse
        </tbody>
        <tfoot>
          <tr><td class="db-select-col"></td><td colspan="5">Grand Total</td><td class="num">{{ number_format($debitTotal,2) }}</td><td class="num">{{ number_format($creditTotal,2) }}</td><td></td><td class="db-actions-col"></td></tr>
        </tfoot>
      </table>
    </div>
  </div>
  @if($dayEntries->isNotEmpty())
  <script>
  (()=>{
    const form=document.getElementById('db-bulk'),boxes=[...document.querySelectorAll('.db-select')];
    const all=document.getElementById('db-select-all'),head=document.getElementById('db-select-head'),count=document.getElementById('db-bulk-count');
    const buttons=[...form.querySelectorAll('button[name=action]')];
    const chosen=action=>boxes.filter(box=>box.checked&&(!action||box.dataset.actions.split(' ').includes(action)));
    function refresh(){
      const selected=chosen(),everything=boxes.length>0&&selected.length===boxes.length;
      boxes.forEach(box=>box.closest('tr').classList.toggle('is-selected',box.checked));
      all.textContent=everything?'Clear selection':'Select all';
      all.disabled=head.disabled=!boxes.length;
      head.checked=everything;head.indeterminate=selected.length>0&&!everything;
      const total=selected.reduce((sum,box)=>sum+Number(box.dataset.amount),0);
      count.textContent=selected.length?`${selected.length} of ${boxes.length} selected · Rs ${total.toLocaleString('en-US',{minimumFractionDigits:2,maximumFractionDigits:2})}`:'Tick entries, or press Select all.';
      buttons.forEach(button=>{
        const number=chosen(button.value).length;
        button.disabled=!number;
        button.textContent=number?`${button.dataset.label} (${number})`:button.dataset.label;
      });
    }
    const setAll=checked=>{boxes.forEach(box=>{box.checked=checked});refresh()};
    all.addEventListener('click',()=>setAll(chosen().length!==boxes.length));
    head.addEventListener('change',()=>setAll(head.checked));
    boxes.forEach(box=>box.addEventListener('change',refresh));
    form.addEventListener('submit',event=>{
      const action=event.submitter?.value,selected=chosen(action);
      const question={
        delete:`Delete ${selected.length} selected entries? Cash vouchers are deleted whole, with all their lines. This cannot be undone.`,
        unpost:`Unpost ${selected.length} selected entries? They leave the ledgers and reports until you post them again.`,
        complete:`Mark ${selected.length} D.O.s as work complete? This cannot be undone.`,
      }[action];
      if(!selected.length||(question&&!confirm(question))){event.preventDefault();return}
      document.getElementById('db-bulk-entries').value=selected.map(box=>box.value).join(',');
      setTimeout(()=>buttons.forEach(button=>{button.disabled=true}));
    });
    window.addEventListener('pageshow',refresh);
    refresh();
  })();
  </script>
  @endif
  @endif
</main>
</body>
</html>
