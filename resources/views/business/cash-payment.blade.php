<style>
/* ===== CASH PAYMENT / RECEIPT VOUCHER ===== */
.cv-toolbar{display:flex;gap:8px;flex-wrap:wrap;margin-bottom:16px}
.cv-toolbar a,.cv-toolbar button{height:36px;padding:0 14px;border:1px solid #d1d9e0;border-radius:7px;background:#fff;color:#0a0f1a;font-size:12.5px;font-weight:600;cursor:pointer;text-decoration:none;transition:all .12s;display:inline-flex;align-items:center;gap:5px}
.cv-toolbar a:hover,.cv-toolbar button:hover{border-color:#8DFFF9;background:#f7fcfc}

.cv-panel{background:#fff;border:1px solid #e2e8f0;border-radius:14px;overflow:hidden;box-shadow:0 4px 16px rgba(0,0,0,.07);margin-bottom:20px}
.cv-head{padding:20px 26px;background:linear-gradient(135deg,#f4fff8 0%,#edfffe 100%);border-bottom:1px solid #e2e8f0}
.cv-head-row{display:flex;justify-content:space-between;align-items:center;gap:12px;margin-bottom:18px}
.cv-title{font-size:19px;font-weight:800;letter-spacing:.3px;color:#0a0f1a;display:flex;align-items:center;gap:10px}
.cv-title::before{content:'';display:block;width:4px;height:22px;background:#8DFFF9;border-radius:2px}
.cv-head-actions{display:flex;gap:8px}
.cv-head-actions button{height:36px;padding:0 14px;border:1px solid #d1d9e0;border-radius:7px;background:#fff;color:#0a0f1a;font-size:12px;font-weight:600;cursor:pointer;transition:all .12s}
.cv-head-actions .cv-primary{background:#0a0f1a;color:#8DFFF9;border-color:#0a0f1a}
.cv-head-grid{display:grid;grid-template-columns:repeat(5,minmax(0,1fr));gap:11px 13px}
.cv-head-grid .span2{grid-column:span 2}

.cv-field{display:flex;flex-direction:column;gap:4px}
.cv-field label{font-size:10.5px;font-weight:700;text-transform:uppercase;letter-spacing:.4px;color:#64748b}
.cv-field input,.cv-field select{width:100%;height:38px;padding:0 10px;border:1px solid #d1d9e0;border-radius:7px;background:#fff;color:#0a0f1a;font-size:12.5px;transition:all .15s}
.cv-field input:focus,.cv-field select:focus{outline:none;border-color:#00C9C0;box-shadow:0 0 0 3px rgba(141,255,249,.18)}
.cv-field input[readonly]{background:#f8fafc;color:#64748b}

.cv-lines{padding:18px 26px;background:#f8fafc}
.cv-lines-title{display:flex;justify-content:space-between;align-items:center;margin-bottom:12px}
.cv-lines-label{font-size:12.5px;font-weight:700;color:#0a0f1a}
.cv-add-btn{height:34px;padding:0 14px;border:1px solid #d1d9e0;border-radius:7px;background:#fff;color:#0a0f1a;font-size:12px;font-weight:600;cursor:pointer;transition:all .12s;display:inline-flex;align-items:center;gap:5px}
.cv-add-btn:hover{border-color:#8DFFF9;background:#f7fcfc}

.cv-table-wrap{border:1px solid #e2e8f0;border-radius:9px;overflow:hidden;overflow-x:auto}
.cv-table{width:100%;min-width:960px;border-collapse:collapse;table-layout:fixed;font-size:12px}
.cv-table th{height:34px;padding:0 10px;background:#f1f5f9;border-right:1px solid #e2e8f0;color:#64748b;text-align:left;font-size:10px;font-weight:700;text-transform:uppercase;letter-spacing:.4px}
.cv-table td{height:40px;padding:3px 4px;border-top:1px solid #e2e8f0;border-right:1px solid #f1f5f9}
.cv-table td:last-child,.cv-table th:last-child{border-right:0}
.cv-table input,.cv-table select{width:100%;height:32px;border:1px solid #d1d9e0;border-radius:5px;padding:0 8px;color:#0a0f1a;font-size:12px;background:#fff}
.cv-table input:focus,.cv-table select:focus{outline:none;border-color:#00C9C0;box-shadow:0 0 0 2px rgba(141,255,249,.18)}
.cv-table input[readonly]{background:#f8fafc;color:#64748b}
.cv-table .code-col{width:90px}.cv-table .account-col{width:185px}.cv-table .pno-col{width:85px}.cv-table .cnt-col{width:85px}.cv-table .inv-col{width:80px}.cv-table .rem-col{width:180px}.cv-table .brk-col{width:140px}.cv-table .amt-col{width:125px}.cv-table .del-col{width:36px}
.cv-payment-table{min-width:560px}
.cv-payment-table .method-col{width:45%}.cv-payment-table .amount-col{width:35%}
.cv-remove-row{border:0;background:transparent;color:#dc2626;font-size:16px;cursor:pointer;width:100%;height:32px;display:grid;place-items:center;border-radius:5px}
.cv-remove-row:hover{background:#fef2f2}
.cv-accounting{display:flex;gap:10px;flex-wrap:wrap;margin-top:12px}
.cv-accounting-item{flex:1;min-width:210px;padding:10px 12px;border:1px solid #dbeafe;border-radius:8px;background:#eff6ff;color:#475569;font-size:11.5px}
.cv-accounting-item strong{display:block;margin-top:3px;color:#0a0f1a;font-size:12.5px}

.cv-totalbar{display:flex;justify-content:flex-end;align-items:center;gap:14px;margin-top:14px;flex-wrap:wrap}
.cv-total-box{padding:12px 18px;background:#0a0f1a;color:#fff;border-radius:9px;border-left:3px solid #8DFFF9}
.cv-total-box .label{font-size:10px;font-weight:600;text-transform:uppercase;letter-spacing:.5px;color:#8DFFF9}
.cv-total-box .amount{font-size:20px;font-weight:800;margin-top:4px}

.cv-actions{display:flex;gap:9px;margin-top:16px;flex-wrap:wrap}
.cv-btn{height:40px;padding:0 18px;border:1px solid #d1d9e0;border-radius:8px;background:#fff;color:#0a0f1a;font-size:13px;font-weight:600;cursor:pointer;transition:all .15s;white-space:nowrap}
.cv-btn:hover{background:#f7f9fc;border-color:#00C9C0}
.cv-btn:focus-visible{outline:2px solid #8DFFF9;outline-offset:2px}
.cv-btn.primary{background:#0a0f1a;color:#8DFFF9;border-color:#0a0f1a}
.cv-btn.primary:hover{background:#1e293b}
.cv-btn.danger{color:#dc2626;border-color:#fca5a5}
.cv-hint{font-size:11.5px;color:#94a3b8;margin-top:12px;padding:10px 14px;background:#fff;border-radius:7px;border:1px solid #f1f5f9}

/* Ledger */
.cv-ledger{background:#fff;border:1px solid #e2e8f0;border-radius:14px;overflow:hidden;box-shadow:0 2px 8px rgba(0,0,0,.04)}
.cv-ledger-header{padding:16px 22px;border-bottom:1px solid #f1f5f9;display:flex;align-items:center;justify-content:space-between;gap:12px;flex-wrap:wrap}
.cv-search{display:flex;gap:8px}
.cv-search input{height:36px;padding:0 11px;border:1px solid #d1d9e0;border-radius:7px;min-width:240px;font-size:12.5px}
.cv-search input:focus{outline:none;border-color:#00C9C0;box-shadow:0 0 0 3px rgba(141,255,249,.18)}
.cv-table-scroll{overflow:auto}
.cv-ledger-table{width:100%;border-collapse:collapse;font-size:12px;white-space:nowrap}
.cv-ledger-table th{padding:9px 13px;background:#f8fafc;color:#94a3b8;font-size:10px;font-weight:700;text-transform:uppercase;letter-spacing:.5px;border-bottom:1px solid #f1f5f9;text-align:left}
.cv-ledger-table td{padding:10px 13px;border-bottom:1px solid #f8fafc;color:#374151}
.cv-ledger-table tbody tr:hover{background:#fafcff}
.cv-ledger-table .empty-row td{text-align:center;padding:28px;color:#94a3b8;font-style:italic}
.cv-rowbtn{border:0;background:transparent;color:#00C9C0;font-size:12px;font-weight:600;cursor:pointer;text-decoration:underline;padding:0}
.cv-rowbtn.del{color:#dc2626}

@media(max-width:900px){.cv-head-grid{grid-template-columns:repeat(3,minmax(0,1fr))}.cv-head-row{flex-direction:column;align-items:flex-start}.cv-head{padding:16px}.cv-lines{padding:14px 16px}}
@media(max-width:520px){.cv-head-grid{grid-template-columns:repeat(2,minmax(0,1fr))}.cv-head-grid .span2{grid-column:auto}}
</style>

<div class="cv-toolbar">
  <button type="button" onclick="window.print()">🖨 Print</button>
  <a href="{{ route('parties.index') }}">+ Add Account</a>
  <button type="button" onclick="document.getElementById('cash-ledger').scrollIntoView({behavior:'smooth'})">View Ledger</button>
</div>

<div class="cv-panel">
  <form id="cash-form" method="post" action="{{ route('business.store',$pageKey) }}">
    @csrf<input type="hidden" name="_method" id="cash-method" value="POST">
    <div class="cv-head">
      <div class="cv-head-row">
        <div class="cv-title">{{ $pageKey==='cash-receipt'?'CASH RECEIPT VOUCHER':'CASH PAYMENT VOUCHER' }}</div>
        <div class="cv-head-actions">
          <button type="button" id="new-cash-top">New Voucher</button>
          <button type="button" class="cv-primary" onclick="document.getElementById('cash-form').requestSubmit()">Save {{ $pageKey==='cash-receipt'?'Receipt':'Payment' }}</button>
        </div>
      </div>
      <div class="cv-head-grid">
        <div class="cv-field"><label>Voucher No *</label><input class="cash-focus" id="cash-voucher-number" name="voucher_number" maxlength="60" required readonly value="{{ old('voucher_number', $suggestedVoucherNumber) }}" autofocus></div>
        <div class="cv-field"><label>Date *</label><input class="cash-focus" id="cash-date" name="entry_date" type="date" required value="{{ old('entry_date',now()->toDateString()) }}"></div>
        @if($pageKey==='cash-payment')
        @php($oldParty=$parties->firstWhere('id',(int) old('party_id')))
        <div class="cv-field"><label>Party *</label><input class="cash-focus" id="cash-party-search" list="cash-party-list" required value="{{ $oldParty?->account_code ? $oldParty->account_code.' · '.$oldParty->name : $oldParty?->name }}" placeholder="Search existing party" autocomplete="off"><input type="hidden" id="cash-party-id" name="party_id" value="{{ old('party_id') }}"></div>
        @else
        <div class="cv-field"><label>ID</label><input class="cash-focus" id="cash-id" name="reference" maxlength="100" value="{{ old('reference') }}"></div>
        @endif
        <div class="cv-field"><label>Voucher Total (Rs)</label><input id="cash-total-display" readonly value="" placeholder="Auto"></div>
        <div class="cv-field span2"><label>Remarks</label><input class="cash-focus" id="cash-remarks" name="notes" maxlength="2000" value="{{ old('notes') }}"></div>
      </div>
    </div>

    <div class="cv-lines">
      <div class="cv-lines-title">
        <span class="cv-lines-label">{{ $pageKey==='cash-payment'?'Payment Methods':'Account Credit Lines' }}</span>
        <button class="cv-add-btn" type="button" id="add-cash-line">＋ {{ $pageKey==='cash-payment'?'Add Payment Method':'Add Line' }}</button>
      </div>
      <div class="cv-table-wrap">
        <table class="cv-table {{ $pageKey==='cash-payment'?'cv-payment-table':'' }}">
          <thead><tr>
            @if($pageKey==='cash-payment')
            <th class="method-col">Payment Method</th>
            <th class="amount-col">Amount (Rs)</th>
            <th class="del-col"></th>
            @else
            <th class="code-col">A/C Code</th>
            <th class="account-col">A/C Description</th>
            <th class="pno-col">P. No</th>
            <th class="cnt-col">CNT #</th>
            <th class="inv-col">Inv #</th>
            <th class="rem-col">Remarks</th>
            <th class="brk-col">Broker</th>
            <th class="amt-col">Credit (Rs)</th>
            <th class="del-col"></th>
            @endif
          </tr></thead>
          <tbody id="cash-lines"></tbody>
        </table>
      </div>
      @if($pageKey==='cash-payment')
      <div class="cv-accounting">
        <div class="cv-accounting-item">Debit (automatic)<strong id="cash-debit-account">Select payment method</strong></div>
        <div class="cv-accounting-item">Credit (automatic)<strong id="cash-credit-account">Select party</strong></div>
      </div>
      @endif
      <div class="cv-totalbar">
        <span style="font-size:12.5px;color:#64748b">Credit Total</span>
        <div class="cv-total-box"><div class="label">Voucher Amount</div><div class="amount" id="cash-total-text">—</div></div>
      </div>
      <div class="cv-actions">
        <button class="cv-btn primary" id="cash-save">Save {{ $pageKey==='cash-receipt'?'Receipt':'Payment' }} Voucher</button>
        <button class="cv-btn" type="button" id="new-cash-bottom">New</button>
        <button class="cv-btn danger" type="button" id="cash-delete" hidden>Delete Voucher</button>
      </div>
      <div class="cv-hint">{{ $pageKey==='cash-payment'?'Enter moves to the next field; Enter on the last field saves. Debit and credit accounts are created automatically.':'Enter moves to the next field; Enter on the last field saves. Each line is saved against its selected account.' }}</div>
    </div>
  </form>
  <form id="cash-delete-form" method="post" hidden>@csrf @method('DELETE')</form>
</div>

<!-- Ledger -->
<div class="cv-ledger" id="cash-ledger">
  <div class="cv-ledger-header">
    <div style="font-size:14px;font-weight:700;color:#0a0f1a">Saved {{ $pageKey==='cash-receipt'?'Cash Receipt':'Cash Payment' }} Vouchers ({{ $cashVouchers->count() }})</div>
    <form class="cv-search" method="get">
      <input name="search" type="search" placeholder="Search voucher, account or remarks" value="{{ request('search') }}">
      <button class="cv-btn">Search</button>
    </form>
  </div>
  <div class="cv-table-scroll">
    <table class="cv-ledger-table">
      <thead><tr><th>Voucher No</th><th>Date</th><th>{{ $pageKey==='cash-payment'?'Party':'ID' }}</th><th>{{ $pageKey==='cash-payment'?'Payment Methods':'Remarks' }}</th>@if($pageKey==='cash-payment')<th>Remarks</th>@endif<th>Lines</th><th>Total (Rs)</th><th>Actions</th></tr></thead>
      <tbody>
        @forelse($cashVouchers as $voucher)
        <tr>
          <td>{{ $voucher['header']->voucher_number }}</td>
          <td>{{ $voucher['header']->entry_date->format('d/m/Y') }}</td>
          @if($pageKey==='cash-payment')
          <td>{{ $voucher['header']->party?->name ?: '—' }}</td>
          <td>{{ $voucher['lines']->pluck('payment_method')->filter()->unique()->join(', ') ?: '—' }}</td>
          <td>{{ $voucher['header']->notes ?: '—' }}</td>
          @else
          <td>{{ $voucher['header']->reference ?: '—' }}</td>
          <td>{{ $voucher['header']->notes ?: '—' }}</td>
          @endif
          <td>{{ $voucher['lines']->count() }}</td>
          <td>Rs {{ number_format($voucher['total'],2) }}</td>
          <td style="display:flex;gap:10px">
            <button type="button" class="cv-rowbtn cash-edit" data-voucher='@json($voucher)'>Edit</button>
            <button type="button" class="cv-rowbtn del cash-remove" data-id="{{ $voucher['header']->id }}">Delete</button>
          </td>
        </tr>
        @empty
        <tr class="empty-row"><td colspan="{{ $pageKey==='cash-payment'?8:7 }}">No data yet</td></tr>
        @endforelse
      </tbody>
    </table>
  </div>
</div>

<datalist id="cash-account-list">@foreach($parties as $party)<option value="{{ $party->account_code ?: $party->id }} · {{ $party->name }}"></option>@endforeach</datalist>
@if($pageKey==='cash-payment')<datalist id="cash-party-list">@foreach($parties as $party)<option value="{{ $party->account_code ? $party->account_code.' · '.$party->name : $party->name }}"></option>@endforeach</datalist>@endif

<script>
(()=>{
  const form=document.getElementById('cash-form'),tbody=document.getElementById('cash-lines'),method=document.getElementById('cash-method'),save=document.getElementById('cash-save'),removeButton=document.getElementById('cash-delete'),deleteForm=document.getElementById('cash-delete-form');
  const cashPaymentMode=@json($pageKey==='cash-payment');
  const parties=@json($parties->map(fn($p)=>['id'=>$p->id,'code'=>$p->account_code,'name'=>$p->name])->values());
  const brokers=@json($brokers->map(fn($b)=>['id'=>$b->id,'name'=>$b->name])->values());
  const partySearch=cashPaymentMode?document.getElementById('cash-party-search'):null;
  const partyId=cashPaymentMode?document.getElementById('cash-party-id'):null;
  let selected=null,lineNumber=0;
  const esc=v=>String(v??'').replace(/[&<>"']/g,c=>({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]));

  function partyLabel(p){return p.code?`${p.code} · ${p.name}`:p.name}
  function findParty(value){const normalized=String(value??'').trim().toLowerCase();return parties.find(p=>partyLabel(p).toLowerCase()===normalized||p.name.toLowerCase()===normalized)}
  function setParty(p){
    if(!partySearch)return;
    partySearch.value=p?partyLabel(p):'';
    partyId.value=p?p.id:'';
    partySearch.setCustomValidity(p?'':'Choose a party from the list');
  }
  function accountOptions(value=''){return '<option value="">Select account</option>'+parties.map(p=>`<option value="${esc(p.id)}" ${String(value)===String(p.id)?'selected':''}>${esc(p.code||p.id)} · ${esc(p.name)}</option>`).join('')}
  function brokerOptions(value=''){return '<option value="">—</option>'+brokers.map(b=>`<option value="${esc(b.id)}" ${String(value)===String(b.id)?'selected':''}>${esc(b.name)}</option>`).join('')}
  function paymentMethodOptions(value=''){return '<option value="">Select method</option>'+['Bank','Cash','Cheque on Hand'].map(method=>`<option value="${esc(method)}" ${String(value)===method?'selected':''}>${esc(method)}</option>`).join('')}

  function addLine(data={}){
    const i=lineNumber++,row=document.createElement('tr');row.className='cash-line';
    row.innerHTML=cashPaymentMode
      ? `<td><select class="cash-focus payment-method" name="lines[${i}][payment_method]" required aria-label="Payment method">${paymentMethodOptions(data.payment_method)}</select></td><td><input class="cash-focus cash-credit" name="lines[${i}][amount]" type="number" min="0.01" step="0.01" required value="${esc(data.amount??'')}" aria-label="Amount"></td><td><button type="button" class="cv-remove-row" aria-label="Remove payment method">×</button></td>`
      : `<td><input class="cash-focus account-code" readonly value="${esc(data.account_code??'')}" aria-label="Account code"></td><td><select class="cash-focus account-select" name="lines[${i}][party_id]" required aria-label="Account description">${accountOptions(data.party_id)}</select></td><td><input class="cash-focus" name="lines[${i}][booking_ref]" maxlength="60" value="${esc(data.booking_ref??'')}" aria-label="P number"></td><td><input class="cash-focus" name="lines[${i}][contract_number]" maxlength="60" value="${esc(data.contract_number??'')}" aria-label="Contract number"></td><td><input class="cash-focus" name="lines[${i}][inventory_number]" maxlength="60" value="${esc(data.inventory_number??'')}" aria-label="Invoice number"></td><td><input class="cash-focus" name="lines[${i}][line_narration]" maxlength="200" value="${esc(data.line_narration??'')}" aria-label="Line remarks"></td><td><select class="cash-focus" name="lines[${i}][broker_id]" aria-label="Broker">${brokerOptions(data.broker_id)}</select></td><td><input class="cash-focus cash-credit" name="lines[${i}][amount]" type="number" min="0.01" step="0.01" required value="${esc(data.amount??'')}" aria-label="Amount"></td><td><button type="button" class="cv-remove-row" aria-label="Remove line">×</button></td>`;
    tbody.append(row);
    if(cashPaymentMode){
      row.querySelector('.payment-method').addEventListener('change',calc);
    }else{
      const account=row.querySelector('.account-select'),code=row.querySelector('.account-code');
      account.addEventListener('change',()=>{const p=parties.find(x=>String(x.id)===account.value);code.value=p?p.code:'';calc()});
    }
    row.querySelector('.cash-credit').addEventListener('input',calc);
    row.querySelector('.cv-remove-row').addEventListener('click',()=>{row.remove();if(!tbody.children.length)addLine();calc()});
    calc();return row;
  }

  function calc(){
    const amounts=[...tbody.querySelectorAll('.cash-credit')],hasAmount=amounts.some(inp=>inp.value.trim()!=='');
    if(!hasAmount){document.getElementById('cash-total-display').value='';document.getElementById('cash-total-text').textContent='—'}
    else{const total=amounts.reduce((s,inp)=>s+(Number(inp.value)||0),0);document.getElementById('cash-total-display').value=total.toFixed(2);document.getElementById('cash-total-text').textContent='Rs '+total.toFixed(2)}
    if(!cashPaymentMode)return;
    const methods=[...tbody.querySelectorAll('.payment-method')].map(select=>select.value).filter(Boolean);
    const selectedParty=parties.find(p=>String(p.id)===partyId.value);
    document.getElementById('cash-debit-account').textContent=methods.length?methods.join(' + '):'Select payment method';
    document.getElementById('cash-credit-account').textContent=selectedParty?selectedParty.name:'Select party';
  }
  function focusables(){return [...form.querySelectorAll('.cash-focus')].filter(e=>!e.disabled&&!e.readOnly)}

  function clearForm(){selected=null;form.action='{{ route('business.store',$pageKey) }}';method.value='POST';save.textContent='Save {{ $pageKey==='cash-receipt'?'Receipt':'Payment' }} Voucher';removeButton.hidden=true;lineNumber=0;tbody.innerHTML='';form.reset();document.getElementById('cash-date').value='{{ now()->toDateString() }}';if(cashPaymentMode)setParty(null);addLine();calc();form.dataset.dirty='false';focusables()[0]?.focus()}

  document.getElementById('add-cash-line').addEventListener('click',()=>{const row=addLine();row.querySelector(cashPaymentMode?'.payment-method':'.account-select').focus();form.dataset.dirty='true'});
  document.getElementById('new-cash-top').addEventListener('click',clearForm);
  document.getElementById('new-cash-bottom').addEventListener('click',clearForm);
  if(cashPaymentMode){
    partySearch.addEventListener('input',()=>{const p=findParty(partySearch.value);setParty(p);calc()});
    partySearch.addEventListener('change',()=>{const p=findParty(partySearch.value);setParty(p);calc()});
  }

  function deleteVoucher(id){if(confirm('Delete this complete voucher?')){deleteForm.action=`{{ url('/business/'.$pageKey) }}/${id}`;deleteForm.requestSubmit()}}
  document.querySelectorAll('.cash-remove').forEach(b=>b.addEventListener('click',()=>deleteVoucher(b.dataset.id)));
  removeButton.addEventListener('click',()=>selected&&deleteVoucher(selected.id));

  document.querySelectorAll('.cash-edit').forEach(button=>button.addEventListener('click',()=>{
    const voucher=JSON.parse(button.dataset.voucher),header=voucher.header;selected=header;
    form.action=`{{ url('/business/'.$pageKey) }}/${header.id}`;method.value='PUT';save.textContent='Update Voucher';removeButton.hidden=false;
    document.getElementById('cash-voucher-number').value=header.voucher_number;document.getElementById('cash-date').value=header.entry_date.slice(0,10);document.getElementById('cash-remarks').value=header.notes??'';
    if(cashPaymentMode)setParty(parties.find(p=>String(p.id)===String(header.party_id)));
    else document.getElementById('cash-id').value=header.reference??'';
    tbody.innerHTML='';lineNumber=0;voucher.lines.forEach(line=>addLine(cashPaymentMode
      ? {payment_method:line.payment_method||'Cash',amount:line.amount}
      : {party_id:line.party_id,account_code:line.party?.account_code??line.party_id,booking_ref:line.booking_ref,contract_number:line.contract_number,inventory_number:line.inventory_number,line_narration:line.line_narration,broker_id:line.broker_id,amount:line.amount}));
    form.dataset.dirty='false';focusables()[0]?.focus();
  }));

  form.addEventListener('submit',e=>{if(cashPaymentMode&&!partyId.value){e.preventDefault();partySearch.setCustomValidity('Choose a party from the list');partySearch.reportValidity()}});
  form.addEventListener('keydown',e=>{if(e.key!=='Enter'||e.target.tagName==='BUTTON')return;e.preventDefault();const list=focusables(),i=list.indexOf(e.target);i>=0&&i<list.length-1?list[i+1].focus():form.requestSubmit()});
  form.addEventListener('input',()=>form.dataset.dirty='true');form.addEventListener('change',()=>form.dataset.dirty='true');
  document.addEventListener('keydown',e=>{if(e.key!=='Escape')return;if(form.contains(document.activeElement)&&document.activeElement.matches('input,select,textarea')){e.preventDefault();document.activeElement.blur();return}if(form.dataset.dirty==='true'&&!confirm('Discard unsaved voucher changes?'))return;location.href='{{ route('dashboard') }}'});
  if(cashPaymentMode&&partyId.value)setParty(parties.find(p=>String(p.id)===partyId.value));
  addLine();calc();focusables()[0]?.focus();
})();
</script>
