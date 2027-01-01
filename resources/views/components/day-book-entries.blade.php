@props(['entries', 'posted', 'transaction', 'transactionOptions', 'from', 'to'])

{{-- The Day Book table with its Post, Edit, Delete and Select all buttons. Used by the Day Book and the Dashboard. --}}
@php($dayEntries = $entries)
<style>
  .db-btn{height:38px;padding:0 16px;border:1px solid var(--line-strong);border-radius:7px;background:#fff;color:var(--ink);font-size:12.5px;font-weight:600;cursor:pointer;text-decoration:none;display:inline-flex;align-items:center;transition:all .12s;white-space:nowrap}
  .db-btn:hover{border-color:var(--accent);background:var(--surface)}
  .db-btn.primary{background:var(--strong);color:var(--on-strong);border-color:var(--strong)}
  .db-scroll{overflow:auto}
  .db-table{width:100%;min-width:960px;border-collapse:collapse;font-size:12.5px}
  .db-table th{text-align:left;padding:10px 12px;background:var(--surface);color:var(--faint);font-size:10.5px;font-weight:700;text-transform:uppercase;letter-spacing:.5px;border-bottom:2px solid var(--line)}
  .db-table td{padding:10px 12px;border-bottom:1px solid var(--line-soft);color:var(--text)}
  .db-table tbody tr:hover{background:var(--surface)}
  .db-table .num{text-align:right;font-variant-numeric:tabular-nums}
  .db-table tfoot td{font-weight:700;background:var(--mist);border-top:2px solid var(--line)}
  .db-table .empty-row td{text-align:center;padding:32px;color:var(--faint);font-style:italic}

  /* Post status */
  .db-post-status{display:inline-flex;align-items:center;gap:7px}
  .db-posted-y{font-weight:700;color:#166534}
  .db-posted-n{color:var(--faint)}
  .db-post-btn{height:26px;padding:0 10px;border:1px solid var(--line-strong);border-radius:5px;background:#fff;color:var(--text);font-size:11px;font-weight:600;cursor:pointer;transition:all .12s}
  .db-post-btn:hover{border-color:var(--accent);background:var(--surface)}
  .db-link{font-size:11px;font-weight:600;color:var(--strong)}
  .db-actions{display:inline-flex;align-items:center;gap:6px;white-space:nowrap}
  .db-action{height:26px;padding:0 9px;border:1px solid var(--line-strong);border-radius:5px;background:var(--tint);color:var(--strong);font-size:11px;font-weight:600;cursor:pointer;text-decoration:none;display:inline-flex;align-items:center}
  .db-action:hover{background:var(--tint)}
  .db-action.danger{border-color:#f5cccc;background:var(--surface);color:#c43d42}
  .db-action.danger:hover{background:#ffebeb}
  .db-locked{font-size:11px;color:var(--faint)}
  .db-bulk{display:flex;align-items:center;gap:8px;flex-wrap:wrap;margin-bottom:12px;padding:10px 12px;border:1px solid var(--line);border-radius:9px;background:var(--surface)}
  .db-bulk-count{margin-right:auto;padding-left:4px;color:var(--text);font-size:12.5px}
  .db-bulk .db-btn{height:34px}
  .db-bulk .db-btn:disabled{opacity:.45;cursor:not-allowed}
  .db-bulk .db-btn.danger{border-color:#f5cccc;color:#c43d42}
  .db-select-col{width:34px;text-align:center!important}
  .db-select-col input{width:16px;height:16px;accent-color:var(--strong);cursor:pointer;vertical-align:middle}
  .db-select-col span{position:absolute;width:1px;height:1px;overflow:hidden;clip-path:inset(50%)}
  .db-table tbody tr.is-selected{background:var(--tint)}
  @media print{.db-actions-col,.db-select-col,.db-bulk,.db-actions,.db-post-btn{display:none!important}.db-scroll{overflow:visible}.db-table{min-width:0;font-size:9pt}.db-table th,.db-table td{padding:5px}}
</style>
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
