<style>
/* ===== CASH PAYMENT / RECEIPT VOUCHER ===== */

.cv-panel{background:#fff;border:1px solid var(--line);border-radius:14px;overflow:hidden;box-shadow:0 4px 16px rgba(31,68,121,.07);margin-bottom:20px}
.cv-head{padding:20px 26px;background:linear-gradient(135deg,#f4fff8 0%,var(--tint) 100%);border-bottom:1px solid var(--line)}
.cv-head-row{display:flex;justify-content:space-between;align-items:center;gap:12px;margin-bottom:18px}
.cv-title{font-size:19px;font-weight:800;letter-spacing:.3px;color:var(--ink);display:flex;align-items:center;gap:10px}
.cv-title::before{content:'';display:block;width:4px;height:22px;background:var(--accent);border-radius:2px}

.cv-field{display:flex;flex-direction:column;gap:4px}
.cv-field label{font-size:10.5px;font-weight:700;text-transform:uppercase;letter-spacing:.4px;color:var(--muted)}
.cv-field input,.cv-field select{width:100%;height:38px;padding:0 10px;border:1px solid var(--line-strong);border-radius:7px;background:#fff;color:var(--ink);font-size:12.5px;transition:all .15s}
.cv-field input:focus,.cv-field select:focus{outline:none;border-color:var(--accent);box-shadow:0 0 0 3px var(--glow)}
.cv-field input[readonly]{background:var(--surface);color:var(--muted)}
.cv-party-autocomplete{position:relative}
.cv-party-input-row{display:flex;align-items:stretch;gap:6px}
.cv-party-input-row input{min-width:0;flex:1}
.cv-party-options{position:absolute;z-index:20;top:calc(100% + 4px);left:0;right:0;max-height:220px;overflow-y:auto;padding:5px;border:1px solid var(--line-strong);border-radius:8px;background:#fff;box-shadow:0 10px 28px rgba(31,68,121,.16)}
.cv-party-options[hidden]{display:none}
.cv-party-option{display:block;width:100%;padding:9px 10px;border:0;border-radius:6px;background:#fff;color:var(--ink);text-align:left;font-size:12.5px;cursor:pointer}
.cv-party-option:hover,.cv-party-option.active{background:var(--tint);color:var(--strong)}
.cv-party-option strong{display:block;font-size:12.5px}
.cv-party-option small{display:block;margin-top:2px;color:var(--muted);font-size:11px}
.cv-party-empty{padding:10px;color:var(--faint);font-size:12px;text-align:center}

.cv-lines{padding:18px 26px;background:var(--surface)}
.cv-lines-title{display:flex;justify-content:space-between;align-items:center;margin-bottom:12px}
.cv-lines-label{font-size:12.5px;font-weight:700;color:var(--ink)}
.cv-add-btn{height:38px;padding:0 14px;border:1px solid var(--line-strong);border-radius:7px;background:#fff;color:var(--ink);font-size:12px;font-weight:600;cursor:pointer;transition:all .12s;display:inline-flex;align-items:center;gap:5px}
.cv-add-btn:hover{border-color:var(--accent);background:var(--surface)}

.cv-table-wrap{border:1px solid var(--line);border-radius:9px;overflow:hidden;overflow-x:auto}
.cv-table{width:100%;min-width:960px;border-collapse:collapse;table-layout:fixed;font-size:12px}
.cv-table th{height:38px;padding:0 14px;background:var(--mist);border-right:1px solid var(--line);color:var(--muted);text-align:left;font-size:12.5px;font-weight:600}
.cv-table td{padding:7px 8px;border-top:1px solid var(--line);border-right:1px solid var(--line-soft)}
.cv-table td:last-child,.cv-table th:last-child{border-right:0}
.cv-table input,.cv-table select{width:100%;height:42px;border:1px solid var(--line-strong);border-radius:8px;padding:0 12px;color:var(--ink);font-size:14px;background:#fff}
.cv-table input:focus,.cv-table select:focus{outline:none;border-color:var(--accent);box-shadow:0 0 0 2px var(--glow)}
.cv-table input[readonly]{background:var(--surface);color:var(--muted)}
.cv-table .del-col{width:52px}
.cv-payment-table{min-width:560px}
.cv-payment-table .method-col{width:28%}.cv-payment-table .cheque-col{width:40%}
.cv-line-detail{display:flex;gap:6px;align-items:center;min-height:42px}
.cv-line-detail>[hidden]{display:none!important}
.cv-bank-box{position:relative;display:flex;flex:1;gap:6px;min-width:0}
.cv-bank-box .ss-input{flex:1;min-width:0}
.cv-bank-add{flex:0 0 42px;height:42px;border:1px solid var(--accent);border-radius:8px;background:var(--tint);color:var(--strong);font-size:19px;line-height:1;cursor:pointer}
.cv-bank-add:hover{background:var(--tint)}
.cv-bank-add:disabled{opacity:.45;cursor:default}
.cv-remove-row{border:0;background:transparent;color:#dc2626;font-size:16px;cursor:pointer;width:100%;height:42px;display:grid;place-items:center;border-radius:5px}
.cv-remove-row:hover{background:#fef2f2}
.cv-accounting{display:flex;gap:10px;flex-wrap:wrap;margin-top:12px}
.cv-accounting-item{flex:1;min-width:210px;padding:10px 12px;border:1px solid var(--line);border-radius:8px;background:var(--surface);color:var(--text);font-size:11.5px}
.cv-accounting-item strong{display:block;margin-top:3px;color:var(--ink);font-size:12.5px}

.cv-total-box{padding:12px 18px;background:var(--strong);color:#fff;border-radius:9px;border-left:3px solid var(--accent)}
.cv-total-box .label{font-size:10px;font-weight:600;text-transform:uppercase;letter-spacing:.5px;color:var(--on-strong)}
.cv-total-box .amount{font-size:20px;font-weight:800;margin-top:4px}

.cv-actions{display:flex;gap:9px;margin-top:16px;flex-wrap:wrap}
.cv-btn{height:40px;padding:0 18px;border:1px solid var(--line-strong);border-radius:8px;background:#fff;color:var(--ink);font-size:13px;font-weight:600;cursor:pointer;transition:all .15s;white-space:nowrap}
.cv-btn:hover{background:var(--surface);border-color:var(--accent)}
.cv-btn:focus-visible{outline:2px solid var(--accent);outline-offset:2px}
.cv-btn.primary{background:var(--strong);color:var(--on-strong);border-color:var(--strong)}
.cv-btn.primary:hover{background:var(--deep)}
.cv-btn.danger{color:#dc2626;border-color:#fca5a5}
.cv-hint{font-size:11.5px;color:var(--faint);margin-top:12px;padding:10px 14px;background:#fff;border-radius:7px;border:1px solid var(--line-soft)}

/* Ledger */
.cv-ledger{background:#fff;border:1px solid var(--line);border-radius:14px;overflow:hidden;box-shadow:0 2px 8px rgba(31,68,121,.04)}
.cv-ledger-header{padding:16px 22px;border-bottom:1px solid var(--line-soft);display:flex;align-items:center;justify-content:space-between;gap:12px;flex-wrap:wrap}
.cv-table-scroll{overflow:auto}
.cv-ledger-table{width:100%;border-collapse:collapse;font-size:12px;white-space:nowrap}
.cv-ledger-table th{padding:9px 13px;background:var(--surface);color:var(--faint);font-size:10px;font-weight:700;text-transform:uppercase;letter-spacing:.5px;border-bottom:1px solid var(--line-soft);text-align:left}
.cv-ledger-table td{padding:10px 13px;border-bottom:1px solid var(--line-soft);color:var(--text)}
.cv-ledger-table tbody tr:hover{background:var(--surface)}
.cv-ledger-table .empty-row td{text-align:center;padding:28px;color:var(--faint);font-style:italic}
.cv-rowbtn{border:0;background:transparent;color:var(--strong);font-size:12px;font-weight:600;cursor:pointer;text-decoration:underline;padding:0}
.cv-rowbtn.del{color:#dc2626}

@media(max-width:620px){.cv-head-row{flex-direction:column;align-items:flex-start}.cv-head{padding:16px}.cv-lines{padding:14px 16px}}
</style>

<div class="cv-panel">
  <form id="cash-form" method="post" action="{{ route('business.store',$pageKey) }}">
    @csrf<input type="hidden" name="_method" id="cash-method" value="POST">
    <div class="cv-head">
      <div class="cv-head-row">
        <div class="cv-title">{{ $pageKey==='cash-receipt'?'CASH RECEIPT VOUCHER':'CASH PAYMENT VOUCHER' }}</div>
      </div>
      <div class="fm-grid">
        <div class="cv-field"><label>Voucher No</label><input id="cash-voucher-number" name="voucher_number" maxlength="60" required readonly value="{{ old('voucher_number', $suggestedVoucherNumber) }}"></div>
        <div class="cv-field"><label>Date *</label><input class="cash-focus" id="cash-date" name="entry_date" type="date" required value="{{ old('entry_date',now()->toDateString()) }}"></div>
        @php($oldParty=$parties->firstWhere('id',(int) old('party_id')))
        <div class="cv-field cv-party-autocomplete w4">
          <label for="cash-party-search">Party *</label>
          <div class="cv-party-input-row">
            <input class="cash-focus" id="cash-party-search" role="combobox" aria-autocomplete="list" aria-controls="cash-party-options" aria-expanded="false" required value="{{ $pageKey==='cash-payment' && $oldParty?->account_code ? $oldParty->account_code.' · '.$oldParty->name : $oldParty?->name }}" placeholder="Party name" autocomplete="off">
          </div>
          <div class="cv-party-options" id="cash-party-options" role="listbox" hidden></div>
          <input type="hidden" id="cash-party-id" name="party_id" value="{{ old('party_id') }}">
        </div>
        <div class="cv-field w8"><label>Remarks</label><textarea class="cash-focus fm-grow" id="cash-remarks" name="notes" maxlength="2000" rows="1" placeholder="Your remarks">{{ old('notes') }}</textarea></div>
      </div>
    </div>

    <div class="cv-lines">
      <div class="cv-lines-title">
        <span class="cv-lines-label">{{ $pageKey==='cash-payment'?'Payment Methods':'Receipt Methods' }}</span>
        <button class="cv-add-btn" type="button" id="add-cash-line">＋ {{ $pageKey==='cash-payment'?'Add Payment Method':'Add Receipt Method' }}</button>
      </div>
      <div class="cv-table-wrap">
        <table class="cv-table cv-payment-table">
          <thead><tr>
            <th class="method-col">{{ $pageKey==='cash-payment'?'Payment Method':'Receipt Method' }}</th>
            <th class="cheque-col">Bank / Cheque No.</th>
            <th class="amount-col">Amount (Rs)</th>
            <th class="del-col"></th>
          </tr></thead>
          <tbody id="cash-lines"></tbody>
        </table>
      </div>
      <div class="cv-accounting">
        <div class="cv-accounting-item">Debit (automatic)<strong id="cash-debit-account">{{ $pageKey==='cash-payment'?'Select party':'Select receipt method' }}</strong></div>
        <div class="cv-accounting-item">Credit (automatic)<strong id="cash-credit-account">{{ $pageKey==='cash-payment'?'Select payment method':'Select party' }}</strong></div>
      </div>
      <div class="fm-foot">
        <div class="cv-actions">
        <button class="cv-btn primary" id="cash-save">Save {{ $pageKey==='cash-receipt'?'Receipt':'Payment' }} Voucher</button>
        <button class="cv-btn" type="button" id="new-cash-bottom">New</button>
        <button class="cv-btn danger" type="button" id="cash-delete" hidden>Delete Voucher</button>
        </div>
        <div class="cv-total-box"><div class="label">Voucher Amount</div><div class="amount" id="cash-total-text">—</div></div>
      </div>
      <div class="cv-hint">Enter moves to the next field; Shift+Enter starts a new line in Remarks; Enter on the last amount saves. Debit and credit accounts are posted automatically.</div>
    </div>
  </form>
  <x-entry-history :entries="$cashVouchers->map(fn ($voucher) => [...$voucher['header']->toArray(), 'lines' => $voucher['lines']->map(fn ($line) => $line->only(['id', 'payment_method', 'bank_account_id', 'cheque_number', 'amount']))->values()])" form="cash-form" save-button="cash-save" delete-button="cash-delete" />
  @if(auth()->user()->hasAccess('parties', 'add'))
  <dialog class="pqa-dialog" id="bank-dialog" aria-labelledby="bank-dialog-title">
    <form method="dialog" id="bank-form">
      <h2 id="bank-dialog-title">Add Bank</h2>
      <div><label for="bank-name">Bank name *</label><input id="bank-name" maxlength="100" required autocomplete="off" placeholder="Bank name"></div>
      <div><label for="bank-code">A/C code</label><input id="bank-code" inputmode="numeric" maxlength="5" pattern="[1-9][0-9]{3,4}" title="4 or 5 digits" autocomplete="off" placeholder="Automatic"></div>
      <p class="pqa-help">The next free code is filled in for you. You can type your own. The bank gets its own ledger under Cash &amp; Bank.</p>
      <p class="pqa-error" id="bank-error" role="alert" hidden></p>
      <div class="pqa-actions"><button type="button" id="bank-cancel">Cancel</button><button type="submit" class="pqa-save" id="bank-save">Add</button></div>
    </form>
  </dialog>
  @endif
  @if(auth()->user()->hasAccess('parties', 'add'))<x-party-quick-add :fields="[['input'=>'cash-party-search','hidden'=>'cash-party-id','type'=>$pageKey==='cash-payment'?'Supplier':'Buyer']]" :codes="$newAccountCodes" :parties="$parties" />@endif
  <form id="cash-delete-form" method="post" hidden>@csrf @method('DELETE')</form>
</div>

<!-- Ledger -->
<div class="cv-ledger" id="cash-ledger">
  <div class="cv-ledger-header">
    <div style="font-size:14px;font-weight:700;color:var(--ink)">Saved {{ $pageKey==='cash-receipt'?'Cash Receipt':'Cash Payment' }} Vouchers ({{ $cashVouchers->count() }})</div>
    <x-list-filter list="#cash-ledger" placeholder="Name, voucher, method, remarks" />
  </div>
  <div class="cv-table-scroll">
    <table class="cv-ledger-table">
      <thead><tr><th>Voucher No</th><th>Date</th><th>Party</th><th>{{ $pageKey==='cash-payment'?'Payment Methods':'Receipt Methods' }}</th><th>Remarks</th><th>Lines</th><th>Total (Rs)</th><th>Actions</th></tr></thead>
      <tbody>
        @forelse($cashVouchers as $voucher)
        <tr data-list-row data-list-date="{{ $voucher['header']->entry_date->toDateString() }}" data-list-amount="{{ $voucher['total'] }}">
          <td>{{ $voucher['header']->voucher_number }}</td>
          <td>{{ $voucher['header']->entry_date->format('d/m/Y') }}</td>
          <td>{{ $voucher['header']->party?->name ?: '—' }}</td>
          <td>{{ $voucher['lines']->map(fn ($line) => $line->paymentMethodText())->filter()->unique()->join(', ') ?: '—' }}</td>
          <td>{{ $voucher['header']->notes ?: '—' }}</td>
          <td>{{ $voucher['lines']->count() }}</td>
          <td>Rs {{ number_format($voucher['total'],2) }}</td>
          <td>
            <button type="button" class="cv-rowbtn cash-edit" data-voucher='@json($voucher)'>Edit</button>
            <button type="button" class="cv-rowbtn del cash-remove" data-id="{{ $voucher['header']->id }}">Delete</button>
          </td>
        </tr>
        @empty
        <tr class="empty-row"><td colspan="8">No data yet</td></tr>
        @endforelse
      </tbody>
    </table>
  </div>
</div>

<script>
(()=>{
  const form=document.getElementById('cash-form'),tbody=document.getElementById('cash-lines'),method=document.getElementById('cash-method'),save=document.getElementById('cash-save'),removeButton=document.getElementById('cash-delete'),deleteForm=document.getElementById('cash-delete-form');
  const cashPaymentMode=@json($pageKey==='cash-payment');
  const parties={{ Illuminate\Support\Js::from($parties->map(fn($p)=>['id'=>$p->id,'code'=>$p->account_code,'name'=>$p->name,'type'=>$p->type])->values()) }};
  const banks={{ Illuminate\Support\Js::from($bankAccounts->map(fn ($bank) => ['id' => $bank->id, 'code' => $bank->code, 'name' => $bank->name])->values()) }};
  // Lines saved before banks were listed belong to the general "Cash at Bank" account.
  const generalBankId=@json($bankAccounts->firstWhere('posting_role', 'cash_at_bank')?->id);
  const chequeAccountName=@json($chequeAccountName);
  const partySearch=document.getElementById('cash-party-search');
  const partyId=document.getElementById('cash-party-id');
  const partyOptions=document.getElementById('cash-party-options');
  const methodWord=cashPaymentMode?'payment':'receipt';
  const bankDialog=document.getElementById('bank-dialog');
  let nextBankCode=@json($nextBankCode);
  let selected=null,lineNumber=0,bankTarget=null;
  let partyMatches=[],partyHighlight=-1;
  const esc=v=>String(v??'').replace(/[&<>"']/g,c=>({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]));

  // A cash receipt shows the party name only; its account code still finds it.
  function partyLabel(p){return cashPaymentMode&&p.code?`${p.code} · ${p.name}`:p.name}
  function findParty(value){const normalized=String(value??'').trim().toLowerCase();return parties.find(p=>partyLabel(p).toLowerCase()===normalized||p.name.toLowerCase()===normalized)}
  function normalize(value){return String(value??'').toLowerCase().replace(/[^a-z0-9]+/g,' ').trim()}
  function editDistance(a,b){
    const rows=Array.from({length:a.length+1},(_,i)=>[i]);
    for(let j=0;j<=b.length;j++)rows[0][j]=j;
    for(let i=1;i<=a.length;i++){for(let j=1;j<=b.length;j++){rows[i][j]=Math.min(rows[i-1][j]+1,rows[i][j-1]+1,rows[i-1][j-1]+(a[i-1]===b[j-1]?0:1))}}
    return rows[a.length][b.length];
  }
  function partyScore(p,query){
    const name=normalize(p.name),code=normalize(p.code),label=`${code} ${name} ${normalize(p.type)}`.trim();
    if(!query)return 1;
    if(label===query||name===query||code===query)return 100;
    if(label.startsWith(query)||name.startsWith(query)||code.startsWith(query))return 90;
    if(label.includes(query)||name.includes(query)||code.includes(query))return 80;
    const queryWords=query.split(' ').filter(Boolean),targetWords=label.split(' ');
    if(queryWords.every(word=>targetWords.some(target=>target.startsWith(word))))return 70;
    if(query.length>=3){
      const distance=Math.min(...targetWords.map(word=>editDistance(query,word.slice(0,Math.max(word.length,query.length)))));
      if(distance<=Math.max(1,Math.floor(query.length/3)))return 60-distance;
    }
    return 0;
  }
  function matchingParties(query){
    const normalized=normalize(query);
    return parties.map((p,index)=>({party:p,index,score:partyScore(p,normalized)})).filter(item=>item.score>0).sort((a,b)=>b.score-a.score||a.index-b.index).map(item=>item.party);
  }
  function closePartyOptions(){partyOptions.hidden=true;partySearch.setAttribute('aria-expanded','false');partyHighlight=-1}
  function chooseParty(p){
    if(!p)return;
    partySearch.value=partyLabel(p);
    partyId.value=p.id;
    partySearch.setCustomValidity('');
    closePartyOptions();
    calc();
  }
  function renderPartyOptions(){
    if(partySearch.readOnly)return;
    partyMatches=matchingParties(partySearch.value);
    partyHighlight=-1;
    partyOptions.innerHTML=partyMatches.length
      ? partyMatches.map((p,i)=>`<button type="button" class="cv-party-option" role="option" data-party-id="${esc(p.id)}" data-index="${i}"><strong>${esc(p.name)}</strong><small>${esc([cashPaymentMode?p.code||p.id:'',p.type].filter(Boolean).join(' · '))}</small></button>`).join('')
      : '<div class="cv-party-empty">No matching party found</div>';
    partyOptions.hidden=false;
    partySearch.setAttribute('aria-expanded','true');
    partyOptions.querySelectorAll('.cv-party-option').forEach(option=>{
      option.addEventListener('mousedown',e=>e.preventDefault());
      option.addEventListener('click',()=>chooseParty(parties.find(p=>String(p.id)===option.dataset.partyId)));
    });
  }
  function highlightParty(index){
    const options=[...partyOptions.querySelectorAll('.cv-party-option')];
    if(!options.length)return;
    partyHighlight=(index+options.length)%options.length;
    options.forEach((option,i)=>option.classList.toggle('active',i===partyHighlight));
    options[partyHighlight].scrollIntoView({block:'nearest'});
  }
  function setParty(p){
    partySearch.value=p?partyLabel(p):'';
    partyId.value=p?p.id:'';
    partySearch.setCustomValidity('');
  }
  function paymentMethodOptions(value=''){return '<option value="">Select method</option>'+['Cash','Cheque','Bank'].map(option=>`<option value="${esc(option)}" ${String(value)===option?'selected':''}>${esc(option)}</option>`).join('')}

  const bankLabel=bank=>bank.name; // No A/C code: the form is also printed.
  function bankOptions(value){return '<option value="">Select bank</option>'+banks.map(bank=>`<option value="${esc(bank.id)}" ${String(value??'')===String(bank.id)?'selected':''}>${esc(bankLabel(bank))}</option>`).join('')}

  function addLine(data={}){
    const i=lineNumber++,row=document.createElement('tr');row.className='cash-line';
    row.innerHTML=`<td><select class="cash-focus payment-method" name="lines[${i}][payment_method]" required aria-label="${cashPaymentMode?'Payment method':'Receipt method'}">${paymentMethodOptions(data.payment_method)}</select></td><td><div class="cv-line-detail"><span class="cv-bank-box" hidden><select class="cash-focus cash-bank" id="cash-bank-${i}" name="lines[${i}][bank_account_id]" required disabled aria-label="Bank">${bankOptions(data.bank_account_id)}</select>${bankDialog?'<button type="button" class="cv-bank-add" title="Add a new bank" aria-label="Add a new bank">+</button>':''}</span><input class="cash-focus cash-cheque" name="lines[${i}][cheque_number]" maxlength="100" value="${esc(data.cheque_number??'')}" placeholder="Cheque number" aria-label="Cheque number" autocomplete="off" hidden disabled></div></td><td><input class="cash-focus cash-credit" name="lines[${i}][amount]" type="number" min="0.01" step="0.01" inputmode="decimal" data-money required value="${esc(data.amount??'')}" aria-label="Amount" placeholder="Amount"></td><td><button type="button" class="cv-remove-row" aria-label="Remove ${methodWord} method">×</button></td>`;
    tbody.append(row);
    // Cheque asks for its number, Bank for the bank. An old Bank line keeps the cheque number it was saved with.
    const methodSelect=row.querySelector('.payment-method'),cheque=row.querySelector('.cash-cheque');
    const bankBox=row.querySelector('.cv-bank-box'),bankSelect=row.querySelector('.cash-bank');
    const keepsCheque=data.payment_method==='Bank'&&!!data.cheque_number;
    const syncDetail=()=>{
      const isBank=methodSelect.value==='Bank',isCheque=methodSelect.value==='Cheque',showCheque=isCheque||(isBank&&keepsCheque);
      bankBox.hidden=!isBank;bankSelect.disabled=!isBank;
      bankSelect.value=bankSelect.value; // Opens its search box now, so Enter can go straight into it.
      cheque.hidden=!showCheque;cheque.disabled=!showCheque;cheque.required=isCheque;
    };
    syncDetail();
    methodSelect.addEventListener('change',()=>{syncDetail();calc()});
    bankSelect.addEventListener('change',calc);
    const addBank=row.querySelector('.cv-bank-add');
    addBank?.addEventListener('mousedown',event=>event.preventDefault());
    addBank?.addEventListener('click',()=>openBankDialog(bankSelect));
    row.querySelector('.cash-credit').addEventListener('input',calc);
    row.querySelector('.cv-remove-row').addEventListener('click',()=>{row.remove();if(!tbody.children.length)addLine();calc()});
    calc();return row;
  }
  function currentLines(){return [...tbody.querySelectorAll('.cash-line')].map(row=>({payment_method:row.querySelector('.payment-method').value,bank_account_id:row.querySelector('.cash-bank').value,cheque_number:row.querySelector('.cash-cheque').disabled?'':row.querySelector('.cash-cheque').value,amount:row.querySelector('.cash-credit').value}))}
  function setLines(lines){tbody.innerHTML='';lineNumber=0;(lines?.length?lines:[{}]).forEach(line=>addLine(line));calc()}

  function calc(){
    const amounts=[...tbody.querySelectorAll('.cash-credit')],hasAmount=amounts.some(inp=>inp.value.trim()!=='');
    if(!hasAmount){document.getElementById('cash-total-text').textContent='—'}
    else{const total=amounts.reduce((s,inp)=>s+(Number(inp.value)||0),0);document.getElementById('cash-total-text').textContent='Rs '+total.toFixed(2)}
    const methods=[...new Set(currentLines().map(line=>({
      Bank:banks.find(bank=>String(bank.id)===line.bank_account_id)?.name||'Bank',
      Cheque:chequeAccountName,
    })[line.payment_method]||line.payment_method).filter(Boolean))];
    const selectedParty=parties.find(p=>String(p.id)===partyId.value);
    const methodText=methods.length?methods.join(' + '):`Select ${methodWord} method`;
    const partyText=selectedParty?selectedParty.name:'Select party';
    document.getElementById('cash-debit-account').textContent=cashPaymentMode?partyText:methodText;
    document.getElementById('cash-credit-account').textContent=cashPaymentMode?methodText:partyText;
  }
  function openBankDialog(select){
    bankTarget=select;
    const typed=document.getElementById(`${select.id}-search`)?.value.trim()||'';
    const nameInput=document.getElementById('bank-name');
    nameInput.value=banks.some(bank=>bankLabel(bank)===typed)?'':typed;
    document.getElementById('bank-code').value=nextBankCode??'';
    document.getElementById('bank-error').hidden=true;
    bankDialog.showModal();
    nameInput.focus();
  }
  if(bankDialog){
    const bankError=document.getElementById('bank-error'),bankSave=document.getElementById('bank-save');
    document.getElementById('bank-cancel').addEventListener('click',()=>bankDialog.close());
    document.getElementById('bank-form').addEventListener('submit',async event=>{
      event.preventDefault();
      if(bankSave.disabled)return;
      bankError.hidden=true;bankSave.disabled=true;
      try{
        const body=new FormData();
        body.append('_token',form.querySelector('[name=_token]').value);
        body.append('name',document.getElementById('bank-name').value);
        // The filled-in code is only a suggestion: the server gives the next free one, also if someone just used it.
        const code=document.getElementById('bank-code').value.trim();
        if(code!==String(nextBankCode??''))body.append('account_code',code);
        const response=await fetch(@json(route('banks.store')),{method:'POST',headers:{'Accept':'application/json','X-Requested-With':'XMLHttpRequest'},body});
        const result=await response.json().catch(()=>({}));
        if(!response.ok)throw new Error(Object.values(result.errors||{}).flat().join(' ')||result.message||'Unable to add this bank.');
        const bank=result.bank;
        nextBankCode=result.next_code;
        banks.push(bank);
        // The new bank can also be the party, e.g. when cash is put into it.
        parties.push({id:`account-${bank.id}`,code:bank.code,name:bank.name,type:bank.type});
        tbody.querySelectorAll('.cash-bank').forEach(select=>select.add(new Option(bankLabel(bank),bank.id)));
        bankTarget.value=String(bank.id);
        bankTarget.dispatchEvent(new Event('change',{bubbles:true}));
        bankDialog.close();
        window.fmFocusNext(bankTarget);
      }catch(problem){
        bankError.textContent=problem instanceof Error?problem.message:'Unable to add this bank.';
        bankError.hidden=false;
      }finally{bankSave.disabled=false}
    });
  }
  function focusables(){return [...form.querySelectorAll('.cash-focus')].filter(e=>!e.disabled&&!e.readOnly)}

  function clearForm(){selected=null;form.action='{{ route('business.store',$pageKey) }}';method.value='POST';save.textContent='Save {{ $pageKey==='cash-receipt'?'Receipt':'Payment' }} Voucher';removeButton.hidden=true;form.reset();document.getElementById('cash-voucher-number').value=@json($suggestedVoucherNumber);document.getElementById('cash-date').value='{{ now()->toDateString() }}';setParty(null);setLines([]);form.dataset.dirty='false';focusables()[0]?.focus()}

  document.getElementById('add-cash-line').addEventListener('click',()=>{const row=addLine();setTimeout(()=>row.querySelector('.payment-method').focus());form.dataset.dirty='true'});
  document.getElementById('new-cash-bottom').addEventListener('click',clearForm);
  partySearch.addEventListener('input',()=>{
    const exact=findParty(partySearch.value);
    partyId.value=exact?exact.id:'';
    partySearch.setCustomValidity(exact?'':'Choose a party from the list');
    renderPartyOptions();
    calc();
  });
  partySearch.addEventListener('focus',renderPartyOptions);
  partySearch.addParty=party=>{parties.push(party);chooseParty(party);form.dataset.dirty='true'};
  partySearch.addEventListener('blur',()=>setTimeout(closePartyOptions,150));
  partySearch.addEventListener('keydown',e=>{
    if(partySearch.readOnly)return;
    if(['ArrowDown','ArrowUp','Enter','Escape'].includes(e.key)){
      e.preventDefault();
      e.stopPropagation();
    }
    if(e.key==='Escape'){closePartyOptions();return}
    if(e.key==='ArrowDown'){if(partyOptions.hidden)renderPartyOptions();highlightParty(partyHighlight+1);return}
    if(e.key==='ArrowUp'){if(partyOptions.hidden)renderPartyOptions();highlightParty(partyHighlight-1);return}
    if(e.key==='Enter'){
      const p=partyHighlight>=0?partyMatches[partyHighlight]:findParty(partySearch.value)||partyMatches[0];
      if(p){chooseParty(p);window.fmFocusNext(partySearch)}
    }
  });
  function deleteVoucher(id){if(confirm('Delete this complete voucher?')){deleteForm.action=`{{ url('/business/'.$pageKey) }}/${id}`;deleteForm.requestSubmit()}}
  document.querySelectorAll('.cash-remove').forEach(b=>b.addEventListener('click',()=>deleteVoucher(b.dataset.id)));
  removeButton.addEventListener('click',()=>selected&&deleteVoucher(selected.id));

  function loadVoucher(header,lines){
    selected=header;
    form.action=`{{ url('/business/'.$pageKey) }}/${header.id}`;method.value='PUT';save.textContent='Update Voucher';removeButton.hidden=false;
    document.getElementById('cash-voucher-number').value=header.voucher_number;document.getElementById('cash-date').value=String(header.entry_date).slice(0,10);document.getElementById('cash-remarks').value=header.notes??'';
    setParty(parties.find(p=>String(p.id)===String(header.party_id))||null);
    setLines(lines.map(line=>({payment_method:line.payment_method||'Cash',bank_account_id:line.bank_account_id||(line.payment_method==='Bank'?generalBankId:''),cheque_number:line.cheque_number,amount:line.amount})));
    form.dataset.dirty='false';focusables()[0]?.focus();
  }
  document.querySelectorAll('.cash-edit').forEach(button=>button.addEventListener('click',()=>{
    const voucher=JSON.parse(button.dataset.voucher);
    loadVoucher(voucher.header,voucher.lines);
  }));
  window.entryPage={
    clear:clearForm,
    load:record=>loadVoucher(record,record.lines||[]),
    refresh:calc,
    getState:()=>({selected,lines:currentLines()}),
    setState:state=>{selected=state?.selected??null;setLines(state?.lines||[])},
    firstField:()=>focusables()[0],
  };

  form.addEventListener('submit',e=>{if(!partyId.value){e.preventDefault();partySearch.setCustomValidity('Choose a party from the list');partySearch.reportValidity()}});
  form.addEventListener('input',()=>form.dataset.dirty='true');form.addEventListener('change',()=>form.dataset.dirty='true');
  document.addEventListener('keydown',e=>{if(e.key!=='Escape')return;if(document.querySelector('dialog[open]'))return;if(form.contains(document.activeElement)&&document.activeElement.matches('input,select,textarea')){e.preventDefault();document.activeElement.blur();return}if(form.dataset.dirty==='true'&&!confirm('Discard unsaved voucher changes?'))return;location.href='{{ route('dashboard') }}'});
  if(partyId.value)setParty(parties.find(p=>String(p.id)===partyId.value)||null);
  addLine();calc();focusables()[0]?.focus();
})();
</script>
