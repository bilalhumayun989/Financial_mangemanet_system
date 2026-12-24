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
.cv-party-autocomplete{position:relative}
.cv-party-input-row{display:flex;align-items:stretch;gap:6px}
.cv-party-input-row input{min-width:0;flex:1}
.cv-add-party-button{width:38px;height:38px;flex:0 0 38px;border:1px solid #00a99f;border-radius:7px;background:#effdfb;color:#087e78;font-size:23px;line-height:1;cursor:pointer}
.cv-add-party-button:hover{background:#d9fbf5}
.cv-add-party-button[hidden]{display:none}
.cv-party-options{position:absolute;z-index:20;top:calc(100% + 4px);left:0;right:0;max-height:220px;overflow-y:auto;padding:5px;border:1px solid #d1d9e0;border-radius:8px;background:#fff;box-shadow:0 10px 28px rgba(15,23,42,.16)}
.cv-party-options[hidden]{display:none}
.cv-party-option{display:block;width:100%;padding:9px 10px;border:0;border-radius:6px;background:#fff;color:#0a0f1a;text-align:left;font-size:12.5px;cursor:pointer}
.cv-party-option:hover,.cv-party-option.active{background:#f0fdfc;color:#087e78}
.cv-party-option strong{display:block;font-size:12.5px}
.cv-party-option small{display:block;margin-top:2px;color:#64748b;font-size:11px}
.cv-party-empty{padding:10px;color:#94a3b8;font-size:12px;text-align:center}
.cv-party-dialog{width:min(480px,calc(100vw - 32px));max-width:none;padding:0;border:1px solid #d1d9e0;border-radius:12px;background:#fff;color:#0a0f1a;box-shadow:0 20px 60px rgba(15,23,42,.25)}
.cv-party-dialog[open]{position:fixed;inset:auto;top:50%;left:50%;margin:0;transform:translate(-50%,-50%);max-height:calc(100vh - 32px);overflow:auto}
.cv-party-dialog::backdrop{background:rgba(15,23,42,.48)}
.cv-party-dialog form{padding:22px}
.cv-party-dialog-header{display:flex;align-items:center;justify-content:space-between;gap:12px;margin-bottom:18px}
.cv-party-dialog-header h2{margin:0;font-size:18px;color:#0a0f1a}
.cv-party-dialog-close{width:32px;height:32px;border:0;border-radius:6px;background:#f1f5f9;color:#475569;font-size:20px;cursor:pointer}
.cv-party-dialog-fields{display:grid;gap:12px}
.cv-party-dialog-help{margin:10px 0 0;color:#64748b;font-size:11.5px;line-height:1.5}
.cv-party-dialog-error{margin:12px 0 0;padding:9px 11px;border:1px solid #fca5a5;border-radius:7px;background:#fef2f2;color:#991b1b;font-size:12px}
.cv-party-dialog-error[hidden]{display:none}
.cv-party-dialog-actions{display:flex;justify-content:flex-end;gap:8px;margin-top:18px}
.cv-party-dialog-actions button{height:38px;padding:0 14px;border:1px solid #d1d9e0;border-radius:7px;background:#fff;color:#334155;font-size:12px;font-weight:650;cursor:pointer}
.cv-party-dialog-actions .cv-party-save{border-color:#0a0f1a;background:#0a0f1a;color:#8DFFF9}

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
  <button type="button" data-tool-action="print">🖨 Print</button>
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
        @if(in_array($pageKey,['cash-payment','cash-receipt'],true))
        @php($oldParty=$parties->firstWhere('id',(int) old('party_id')))
        <div class="cv-field cv-party-autocomplete">
          <label for="cash-party-search">Party *</label>
          <div class="cv-party-input-row">
            <input class="cash-focus" id="cash-party-search" role="combobox" aria-autocomplete="list" aria-controls="cash-party-options" aria-expanded="false" required value="{{ $oldParty?->account_code ? $oldParty->account_code.' · '.$oldParty->name : $oldParty?->name }}" placeholder="Type party name or account code" autocomplete="off">
            @if($pageKey==='cash-payment')
              <button type="button" class="cv-add-party-button" id="cash-add-party" aria-label="Add a new party" title="Add a new party" hidden>+</button>
            @endif
          </div>
          <div class="cv-party-options" id="cash-party-options" role="listbox" hidden></div>
          <input type="hidden" id="cash-party-id" name="party_id" value="{{ old('party_id') }}">
        </div>
        @else
        <div class="cv-field"><label>ID</label><input class="cash-focus" id="cash-id" name="reference" maxlength="100" value="{{ old('reference') }}"></div>
        @endif
        <div class="cv-field span2"><label>Remarks</label><input class="cash-focus" id="cash-remarks" name="notes" maxlength="2000" value="{{ old('notes') }}"></div>
      </div>
    </div>

    <div class="cv-lines">
      <div class="cv-lines-title">
        <span class="cv-lines-label">{{ $pageKey==='cash-payment'?'Payment Methods':'Receipt Methods' }}</span>
        <button class="cv-add-btn" type="button" id="add-cash-line">＋ {{ $pageKey==='cash-payment'?'Add Payment Method':'Add Receipt Method' }}</button>
      </div>
      <div class="cv-table-wrap">
        <table class="cv-table {{ in_array($pageKey,['cash-payment','cash-receipt'],true)?'cv-payment-table':'' }}">
          <thead><tr>
            @if(in_array($pageKey,['cash-payment','cash-receipt'],true))
            <th class="method-col">{{ $pageKey==='cash-payment'?'Payment Method':'Receipt Method' }}</th>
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
      @if(in_array($pageKey,['cash-payment','cash-receipt'],true))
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
      <div class="cv-hint">Enter moves to the next field; Enter on the last field saves. Debit and credit accounts are created automatically.</div>
    </div>
  </form>
  <form id="cash-delete-form" method="post" hidden>@csrf @method('DELETE')</form>
</div>

@if($pageKey==='cash-payment')
<dialog class="cv-party-dialog" id="cash-party-dialog" aria-labelledby="cash-party-dialog-title">
  <form id="cash-party-create-form">
    @csrf
    <div class="cv-party-dialog-header">
      <h2 id="cash-party-dialog-title">Add a Party</h2>
      <button class="cv-party-dialog-close" type="button" id="cash-party-close" aria-label="Close dialog">×</button>
    </div>
    <div class="cv-party-dialog-fields">
      <div class="cv-field">
        <label for="cash-new-party-name">Party name *</label>
        <input id="cash-new-party-name" name="name" maxlength="150" required autocomplete="organization">
      </div>
      <div class="cv-field">
        <label for="cash-new-party-account-code">A/C Code *</label>
        <input id="cash-new-party-account-code" name="account_code" type="text" list="cash-new-party-account-codes" maxlength="4" pattern="[1-9][0-9]{3}" inputmode="numeric" autocomplete="off" placeholder="Type or choose a code" required>
        <datalist id="cash-new-party-account-codes">
          @foreach($availablePartyCodes as $partyType => $codes)
            @foreach($codes as $code)
              <option value="{{ $code }}" data-party-type="{{ $partyType }}"></option>
            @endforeach
          @endforeach
        </datalist>
      </div>
      <input type="hidden" name="type" id="cash-new-party-type">
    </div>
    <p class="cv-party-dialog-error" id="cash-party-create-error" role="alert" hidden></p>
    <div class="cv-party-dialog-actions">
      <button type="button" id="cash-party-cancel">Cancel</button>
      <button class="cv-party-save" type="submit" id="cash-party-save">Add Party</button>
    </div>
  </form>
</dialog>
@endif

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
      <thead><tr><th>Voucher No</th><th>Date</th><th>{{ in_array($pageKey,['cash-payment','cash-receipt'],true)?'Party':'ID' }}</th><th>{{ $pageKey==='cash-payment'?'Payment Methods':($pageKey==='cash-receipt'?'Receipt Methods':'Remarks') }}</th>@if(in_array($pageKey,['cash-payment','cash-receipt'],true))<th>Remarks</th>@endif<th>Lines</th><th>Total (Rs)</th><th>Actions</th></tr></thead>
      <tbody>
        @forelse($cashVouchers as $voucher)
        <tr>
          <td>{{ $voucher['header']->voucher_number }}</td>
          <td>{{ $voucher['header']->entry_date->format('d/m/Y') }}</td>
          @if(in_array($pageKey,['cash-payment','cash-receipt'],true))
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

<script>
(()=>{
  const form=document.getElementById('cash-form'),tbody=document.getElementById('cash-lines'),method=document.getElementById('cash-method'),save=document.getElementById('cash-save'),removeButton=document.getElementById('cash-delete'),deleteForm=document.getElementById('cash-delete-form');
  const cashPaymentMode=@json($pageKey==='cash-payment');
  const cashVoucherMode=@json($pageKey==='cash-payment'||$pageKey==='cash-receipt');
  const parties=@json($parties->map(fn($p)=>['id'=>$p->id,'code'=>$p->account_code,'name'=>$p->name])->values());
  const brokers=@json($brokers->map(fn($b)=>['id'=>$b->id,'name'=>$b->name])->values());
  const partySearch=cashVoucherMode?document.getElementById('cash-party-search'):null;
  const partyId=cashVoucherMode?document.getElementById('cash-party-id'):null;
  const partyOptions=cashVoucherMode?document.getElementById('cash-party-options'):null;
  const addPartyButton=cashPaymentMode?document.getElementById('cash-add-party'):null;
  const partyDialog=cashPaymentMode?document.getElementById('cash-party-dialog'):null;
  const partyCreateForm=cashPaymentMode?document.getElementById('cash-party-create-form'):null;
  let selected=null,lineNumber=0;
  let partyMatches=[],partyHighlight=-1;
  const esc=v=>String(v??'').replace(/[&<>"']/g,c=>({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]));

  function partyLabel(p){return p.code?`${p.code} · ${p.name}`:p.name}
  function findParty(value){const normalized=String(value??'').trim().toLowerCase();return parties.find(p=>partyLabel(p).toLowerCase()===normalized||p.name.toLowerCase()===normalized)}
  function normalize(value){return String(value??'').toLowerCase().replace(/[^a-z0-9]+/g,' ').trim()}
  function editDistance(a,b){
    const rows=Array.from({length:a.length+1},(_,i)=>[i]);
    for(let j=0;j<=b.length;j++)rows[0][j]=j;
    for(let i=1;i<=a.length;i++){for(let j=1;j<=b.length;j++){rows[i][j]=Math.min(rows[i-1][j]+1,rows[i][j-1]+1,rows[i-1][j-1]+(a[i-1]===b[j-1]?0:1))}}
    return rows[a.length][b.length];
  }
  function partyScore(p,query){
    const name=normalize(p.name),code=normalize(p.code),label=`${code} ${name}`.trim();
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
    return parties.map(p=>({party:p,score:partyScore(p,normalized)})).filter(item=>item.score>0).sort((a,b)=>b.score-a.score||a.party.name.localeCompare(b.party.name)).map(item=>item.party);
  }
  function closePartyOptions(){partyOptions.hidden=true;partySearch.setAttribute('aria-expanded','false');partyHighlight=-1}
  function chooseParty(p){
    if(!p)return;
    partySearch.value=partyLabel(p);
    partyId.value=p.id;
    partySearch.setCustomValidity('');
    if(addPartyButton)addPartyButton.hidden=true;
    closePartyOptions();
    calc();
  }
  function renderPartyOptions(){
    partyMatches=matchingParties(partySearch.value);
    partyHighlight=-1;
    if(addPartyButton)addPartyButton.hidden=!partySearch.value.trim()||partyMatches.length>0;
    partyOptions.innerHTML=partyMatches.length
      ? partyMatches.map((p,i)=>`<button type="button" class="cv-party-option" role="option" data-party-id="${esc(p.id)}" data-index="${i}"><strong>${esc(p.name)}</strong><small>${esc(p.code||p.id)}</small></button>`).join('')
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
    row.innerHTML=cashVoucherMode
      ? `<td><select class="cash-focus payment-method" name="lines[${i}][payment_method]" required aria-label="${cashPaymentMode?'Payment method':'Receipt method'}">${paymentMethodOptions(data.payment_method)}</select></td><td><input class="cash-focus cash-credit" name="lines[${i}][amount]" type="number" min="0.01" step="0.01" required value="${esc(data.amount??'')}" aria-label="Amount"></td><td><button type="button" class="cv-remove-row" aria-label="Remove ${cashPaymentMode?'payment':'receipt'} method">×</button></td>`
      : `<td><input class="cash-focus account-code" readonly value="${esc(data.account_code??'')}" aria-label="Account code"></td><td><select class="cash-focus account-select" name="lines[${i}][party_id]" required aria-label="Account description">${accountOptions(data.party_id)}</select></td><td><input class="cash-focus" name="lines[${i}][booking_ref]" maxlength="60" value="${esc(data.booking_ref??'')}" aria-label="P number"></td><td><input class="cash-focus" name="lines[${i}][contract_number]" maxlength="60" value="${esc(data.contract_number??'')}" aria-label="Contract number"></td><td><input class="cash-focus" name="lines[${i}][inventory_number]" maxlength="60" value="${esc(data.inventory_number??'')}" aria-label="Invoice number"></td><td><input class="cash-focus" name="lines[${i}][line_narration]" maxlength="200" value="${esc(data.line_narration??'')}" aria-label="Line remarks"></td><td><select class="cash-focus" name="lines[${i}][broker_id]" aria-label="Broker">${brokerOptions(data.broker_id)}</select></td><td><input class="cash-focus cash-credit" name="lines[${i}][amount]" type="number" min="0.01" step="0.01" required value="${esc(data.amount??'')}" aria-label="Amount"></td><td><button type="button" class="cv-remove-row" aria-label="Remove line">×</button></td>`;
    tbody.append(row);
    if(cashVoucherMode){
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
    if(!hasAmount){document.getElementById('cash-total-text').textContent='—'}
    else{const total=amounts.reduce((s,inp)=>s+(Number(inp.value)||0),0);document.getElementById('cash-total-text').textContent='Rs '+total.toFixed(2)}
    if(!cashVoucherMode)return;
    const methods=[...tbody.querySelectorAll('.payment-method')].map(select=>select.value).filter(Boolean);
    const selectedParty=parties.find(p=>String(p.id)===partyId.value);
    document.getElementById('cash-debit-account').textContent=methods.length?methods.join(' + '):(cashPaymentMode?'Select payment method':'Select receipt method');
    document.getElementById('cash-credit-account').textContent=selectedParty?selectedParty.name:'Select party';
  }
  function focusables(){return [...form.querySelectorAll('.cash-focus')].filter(e=>!e.disabled&&!e.readOnly)}

  function clearForm(){selected=null;form.action='{{ route('business.store',$pageKey) }}';method.value='POST';save.textContent='Save {{ $pageKey==='cash-receipt'?'Receipt':'Payment' }} Voucher';removeButton.hidden=true;lineNumber=0;tbody.innerHTML='';form.reset();document.getElementById('cash-date').value='{{ now()->toDateString() }}';if(cashVoucherMode)setParty(null);addLine();calc();form.dataset.dirty='false';focusables()[0]?.focus()}

  document.getElementById('add-cash-line').addEventListener('click',()=>{const row=addLine();row.querySelector(cashVoucherMode?'.payment-method':'.account-select').focus();form.dataset.dirty='true'});
  document.getElementById('new-cash-top').addEventListener('click',clearForm);
  document.getElementById('new-cash-bottom').addEventListener('click',clearForm);
  if(cashVoucherMode){
    partySearch.addEventListener('input',()=>{
      const exact=findParty(partySearch.value);
      partyId.value=exact?exact.id:'';
      partySearch.setCustomValidity(exact?'':'Choose a party from the list');
      renderPartyOptions();
      calc();
    });
    partySearch.addEventListener('focus',renderPartyOptions);
    partySearch.addEventListener('blur',()=>setTimeout(closePartyOptions,150));
    partySearch.addEventListener('keydown',e=>{
      if(['ArrowDown','ArrowUp','Enter','Escape'].includes(e.key)){
        e.preventDefault();
        e.stopPropagation();
      }
      if(e.key==='Escape'){closePartyOptions();return}
      if(e.key==='ArrowDown'){if(partyOptions.hidden)renderPartyOptions();highlightParty(partyHighlight+1);return}
      if(e.key==='ArrowUp'){if(partyOptions.hidden)renderPartyOptions();highlightParty(partyHighlight-1);return}
      if(e.key==='Enter'){
        const p=partyHighlight>=0?partyMatches[partyHighlight]:findParty(partySearch.value)||partyMatches[0];
        if(p)chooseParty(p);
      }
    });
  if(cashPaymentMode){
    const partyNameInput=document.getElementById('cash-new-party-name');
    const partyCodeInput=document.getElementById('cash-new-party-account-code');
    const partyTypeInput=document.getElementById('cash-new-party-type');
    const partyCodeTypes=Object.fromEntries([...document.getElementById('cash-new-party-account-codes').options].map(option=>[option.value,option.dataset.partyType]));
    const partyCreateError=document.getElementById('cash-party-create-error');
    const partyCreateButton=document.getElementById('cash-party-save');
    const openPartyDialog=()=>{
      closePartyOptions();
      partyCreateForm.reset();
      partyCreateError.hidden=true;
      partyCreateError.textContent='';
      partyNameInput.value=partySearch.value.trim();
      partyDialog.showModal();
      if(partyNameInput.value)partyCodeInput.focus();else partyNameInput.focus();
    };
    const updatePartyType=()=>{partyTypeInput.value=partyCodeTypes[partyCodeInput.value]||''};
    partyCodeInput.addEventListener('input',updatePartyType);
    partyCodeInput.addEventListener('change',updatePartyType);
    addPartyButton.addEventListener('click',openPartyDialog);
    document.getElementById('cash-party-close').addEventListener('click',()=>partyDialog.close());
    document.getElementById('cash-party-cancel').addEventListener('click',()=>partyDialog.close());
    partyDialog.addEventListener('close',()=>partySearch.focus());
    partyCreateForm.addEventListener('submit',async event=>{
      event.preventDefault();
      partyCreateError.hidden=true;
      partyCreateError.textContent='';
      partyCreateButton.disabled=true;
      try{
        const response=await fetch(@json(route('parties.quick-store')),{
          method:'POST',
          headers:{'Accept':'application/json','X-Requested-With':'XMLHttpRequest'},
          body:new FormData(partyCreateForm)
        });
        let result;
        try{result=await response.json()}catch{throw new Error('The server returned an invalid response. Please try again.')}
        if(!response.ok){
          const messages=Object.values(result.errors||{}).flat();
          throw new Error(messages.join(' ')||result.message||'Unable to add this party.');
        }
        const created=result.party;
        if(!created||!created.id||!created.account_code){
          throw new Error('The party was saved, but its account details were not returned. Reload this page before continuing.');
        }
        const party={id:created.id,code:created.account_code,name:created.name,type:created.type};
        parties.push(party);
        if(party.type==='Broker'&&!brokers.some(broker=>String(broker.id)===String(party.id))){
          brokers.push({id:party.id,name:party.name});
        }
        chooseParty(party);
        form.dataset.dirty='true';
        partyDialog.close();
      }catch(error){
        partyCreateError.textContent=error instanceof Error?error.message:'Unable to add this party. Please try again.';
        partyCreateError.hidden=false;
      }finally{
        partyCreateButton.disabled=false;
      }
    });
  }
  }

  function deleteVoucher(id){if(confirm('Delete this complete voucher?')){deleteForm.action=`{{ url('/business/'.$pageKey) }}/${id}`;deleteForm.requestSubmit()}}
  document.querySelectorAll('.cash-remove').forEach(b=>b.addEventListener('click',()=>deleteVoucher(b.dataset.id)));
  removeButton.addEventListener('click',()=>selected&&deleteVoucher(selected.id));

  document.querySelectorAll('.cash-edit').forEach(button=>button.addEventListener('click',()=>{
    const voucher=JSON.parse(button.dataset.voucher),header=voucher.header;selected=header;
    form.action=`{{ url('/business/'.$pageKey) }}/${header.id}`;method.value='PUT';save.textContent='Update Voucher';removeButton.hidden=false;
    document.getElementById('cash-voucher-number').value=header.voucher_number;document.getElementById('cash-date').value=header.entry_date.slice(0,10);document.getElementById('cash-remarks').value=header.notes??'';
    if(cashVoucherMode)setParty(parties.find(p=>String(p.id)===String(header.party_id)));
    else document.getElementById('cash-id').value=header.reference??'';
    tbody.innerHTML='';lineNumber=0;voucher.lines.forEach(line=>addLine(cashVoucherMode
      ? {payment_method:line.payment_method||'Cash',amount:line.amount}
      : {party_id:line.party_id,account_code:line.party?.account_code??line.party_id,booking_ref:line.booking_ref,contract_number:line.contract_number,inventory_number:line.inventory_number,line_narration:line.line_narration,broker_id:line.broker_id,amount:line.amount}));
    form.dataset.dirty='false';focusables()[0]?.focus();
  }));

  form.addEventListener('submit',e=>{if(cashVoucherMode&&!partyId.value){e.preventDefault();partySearch.setCustomValidity('Choose a party from the list');partySearch.reportValidity()}});
  form.addEventListener('keydown',e=>{if(e.key!=='Enter'||e.target.tagName==='BUTTON')return;e.preventDefault();const list=focusables(),i=list.indexOf(e.target);i>=0&&i<list.length-1?list[i+1].focus():form.requestSubmit()});
  form.addEventListener('input',()=>form.dataset.dirty='true');form.addEventListener('change',()=>form.dataset.dirty='true');
  document.addEventListener('keydown',e=>{if(e.key!=='Escape')return;if(partyDialog?.open)return;if(form.contains(document.activeElement)&&document.activeElement.matches('input,select,textarea')){e.preventDefault();document.activeElement.blur();return}if(form.dataset.dirty==='true'&&!confirm('Discard unsaved voucher changes?'))return;location.href='{{ route('dashboard') }}'});
  if(cashVoucherMode&&partyId.value)setParty(parties.find(p=>String(p.id)===partyId.value));
  addLine();calc();focusables()[0]?.focus();
  // ?record=ID (e.g. Edit in the Day Book) opens the voucher that contains that line.
  const wantedRecord=new URLSearchParams(window.location.search).get('record');
  if(wantedRecord){
    const button=[...document.querySelectorAll('.cash-edit')].find(b=>JSON.parse(b.dataset.voucher).lines.some(line=>String(line.id)===wantedRecord));
    if(button){button.click();form.scrollIntoView({block:'start'})}
  }
})();
</script>
