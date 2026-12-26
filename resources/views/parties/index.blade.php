<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width,initial-scale=1">
  <title>Parties · Financial Management System</title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800;900&display=swap" rel="stylesheet">
  <style>
  body{background:#f7f9fc;min-height:100vh}
  .pt-wrap{width:100%;max-width:none;min-height:calc(100vh - 64px);margin:0;padding:28px clamp(18px,3vw,56px) 40px;display:flex;flex-direction:column}
  .pt-header{display:flex;justify-content:space-between;align-items:center;gap:14px;margin-bottom:24px;flex-wrap:wrap}
  .pt-header h1{font-size:26px;font-weight:800;letter-spacing:-.5px;color:#0a0f1a}
  .pt-header p{font-size:12.5px;color:#64748b;margin-top:3px}
  .pt-contact-toolbar{display:flex;align-items:center;gap:12px;margin:-4px 0 22px;padding:12px 14px;background:#fff;border:1px solid #e2e8f0;border-radius:12px;box-shadow:0 3px 12px rgba(15,23,42,.035)}
  .pt-contact-add{display:inline-flex;align-items:center;justify-content:center;gap:8px;height:42px;padding:0 17px;border:0;border-radius:8px;background:#0a0f1a;color:#8DFFF9;font-size:13px;font-weight:700;cursor:pointer;white-space:nowrap}
  .pt-contact-add:hover{background:#1e293b}
  .pt-type-tabs{display:flex;align-items:center;gap:6px;padding:4px;border-radius:9px;background:#f1f5f9}
  .pt-type-tab{min-height:34px;padding:0 15px;border:0;border-radius:7px;background:transparent;color:#64748b;font-size:12px;font-weight:700;cursor:pointer;transition:.14s}
  .pt-type-tab:hover{color:#0a0f1a;background:#fff}
  .pt-type-tab.active{background:#fff;color:#0a0f1a;box-shadow:0 1px 4px #0f172a16}
  .pt-flash{padding:12px 16px;border-radius:8px;font-size:13px;border:1px solid #86efac;background:#f0fdf4;color:#166534;margin-bottom:16px}
  .pt-error-summary{padding:12px 16px;border-radius:8px;font-size:13px;border:1px solid #fca5a5;background:#fef2f2;color:#991b1b;margin-bottom:16px}
  .pt-error-summary ul{margin:5px 0 0;padding-left:20px}

  .pt-layout{display:grid;grid-template-columns:minmax(0,1.45fr) minmax(340px,.8fr);gap:22px;align-items:stretch;flex:1}
  .pt-layout>section,.pt-layout>aside{min-width:0}
  .pt-layout>section,.pt-layout>aside,.pt-form-card,.pt-list-card{height:100%}

  /* Form panel */
  .pt-form-card{background:#fff;border:1px solid #e2e8f0;border-radius:14px;overflow:hidden;box-shadow:0 4px 16px rgba(0,0,0,.07)}
  .pt-form-stripe{height:3px;background:linear-gradient(90deg,#8DFFF9,#0a0f1a)}
  .pt-form-inner{padding:clamp(22px,2.2vw,38px) clamp(24px,3vw,52px)}
  .pt-form-title{font-size:16px;font-weight:700;color:#0a0f1a;margin-bottom:18px}
  .pt-chips{display:flex;gap:8px;margin-bottom:18px;flex-wrap:wrap}
  .pt-chip input{position:absolute;opacity:0;width:0;height:0}
  .pt-chip span{display:block;padding:7px 18px;border:1.5px solid #d1d9e0;border-radius:20px;font-size:13px;font-weight:500;cursor:pointer;transition:all .12s}
  .pt-chip input:checked+span{background:#0a0f1a;color:#8DFFF9;border-color:#0a0f1a}
  .pt-chip input:focus-visible+span{outline:2px solid #8DFFF9;outline-offset:2px}
  .pt-chip span:hover{border-color:#00C9C0;background:#f0fdfc}

  .pt-form-grid{display:grid;grid-template-columns:1fr 1fr;gap:14px}
  .pt-form-grid .full{grid-column:1/-1}
  .pt-field{display:flex;flex-direction:column;gap:5px}
  .pt-field label{font-size:11px;font-weight:700;text-transform:uppercase;letter-spacing:.4px;color:#64748b}
  .pt-broker-field[hidden]{display:none}
  .pt-checkbox-label{display:flex;align-items:center;gap:9px;min-height:40px;color:#334155;font-size:13px;font-weight:600;cursor:pointer}
  .pt-checkbox-label input{width:16px;height:16px;margin:0;accent-color:#0f766e}
  .pt-broker-field small{color:#64748b;font-size:11.5px;line-height:1.45}
  .pt-input{width:100%;height:40px;padding:0 11px;border:1px solid #d1d9e0;border-radius:7px;background:#fff;color:#0a0f1a;font-size:13px;transition:all .15s}
  .pt-input:focus{outline:none;border-color:#00C9C0;box-shadow:0 0 0 3px rgba(141,255,249,.18)}
  .pt-textarea{width:100%;padding:11px;border:1px solid #d1d9e0;border-radius:7px;background:#fff;color:#0a0f1a;font-size:13px;min-height:88px;resize:vertical;transition:all .15s}
  .pt-textarea:focus{outline:none;border-color:#00C9C0;box-shadow:0 0 0 3px rgba(141,255,249,.18)}
  .pt-err{font-size:12px;color:#dc2626}

  .pt-actions{display:flex;gap:9px;margin-top:20px;flex-wrap:wrap}
  .pt-btn{height:40px;padding:0 18px;border:1px solid #d1d9e0;border-radius:8px;background:#fff;color:#0a0f1a;font-size:13px;font-weight:600;cursor:pointer;transition:all .15s;white-space:nowrap}
  .pt-btn:hover{background:#f7f9fc;border-color:#00C9C0}
  .pt-btn:focus-visible{outline:2px solid #8DFFF9;outline-offset:2px}
  .pt-btn.primary{background:#0a0f1a;color:#8DFFF9;border-color:#0a0f1a}
  .pt-btn.primary:hover{background:#1e293b}
  .pt-btn.danger{color:#dc2626;border-color:#fca5a5}
  .pt-btn.danger:hover{background:#fef2f2}

  /* List panel */
  .pt-list-card{background:#fff;border:1px solid #e2e8f0;border-radius:14px;overflow:hidden;box-shadow:0 4px 16px rgba(0,0,0,.07);display:flex;flex-direction:column}
  .pt-list-header{padding:16px 20px;border-bottom:1px solid #f1f5f9}
  .pt-list-title{font-size:14px;font-weight:700;color:#0a0f1a;margin-bottom:12px;display:flex;align-items:center;justify-content:space-between}
  .pt-list-count{font-size:12px;color:#94a3b8;font-weight:400}
  .pt-search{display:flex;gap:8px}
  .pt-search input{flex:1;min-width:0;height:36px;padding:0 11px;border:1px solid #d1d9e0;border-radius:7px;font-size:12.5px;color:#0a0f1a}
  .pt-search input:focus{outline:none;border-color:#00C9C0;box-shadow:0 0 0 3px rgba(141,255,249,.18)}

  .pt-list-scroll{flex:1;min-height:220px;overflow-y:auto;padding:8px}
  .pt-party{
    width:100%;text-align:left;display:flex;justify-content:space-between;gap:10px;
    padding:12px 14px;border:1.5px solid transparent;border-radius:9px;
    background:#f8fafc;cursor:pointer;color:inherit;margin-bottom:5px;
    transition:all .15s;
  }
  .pt-party-entry{padding:8px;border-radius:10px;background:#f8fafc;margin-bottom:7px}
  .pt-party-entry .pt-party{margin:0;background:transparent}
  .pt-party-links{display:flex;gap:7px;padding:3px 12px 7px}
  .pt-party-links a{display:inline-flex;align-items:center;min-height:28px;padding:0 10px;border:1px solid #dbe3ed;border-radius:6px;background:#fff;color:#334155;text-decoration:none;font-size:11px;font-weight:650}
  .pt-party-links a:hover,.pt-party-links a:focus-visible{border-color:#00a9a2;color:#087e78;outline:none}
  .pt-party:hover,.pt-party:focus-visible{background:#f0fdfc;border-color:#8DFFF9;outline:none}
  .pt-party.selected{background:#f0fdfc;border-color:#00C9C0}
  .pt-party strong{display:block;font-size:13.5px;font-weight:700;color:#0a0f1a}
  .pt-party small{display:block;margin-top:3px;color:#64748b;font-size:12px}
  .pt-badge{align-self:center;border-radius:20px;padding:4px 10px;background:#0a0f1a;color:#8DFFF9;font-size:10.5px;font-weight:700;white-space:nowrap}
  .pt-badges{display:flex;align-items:center;gap:5px;align-self:center;flex-wrap:wrap}
  .pt-badge-broker{background:#e0f2fe;color:#075985}
  .pt-empty{color:#94a3b8;text-align:center;padding:28px 10px;font-size:13.5px;font-style:italic}
  .pt-hint{margin:12px 20px;padding:10px 14px;border-radius:7px;background:#f8fafc;border:1px solid #f1f5f9;font-size:11.5px;color:#94a3b8}
  .pt-hint kbd{font:inherit;color:#374151;padding:2px 6px;border:1px solid #d1d9e0;border-radius:4px;background:#fff}

  @media(max-width:900px){.pt-wrap{min-height:auto}.pt-layout{grid-template-columns:1fr}.pt-layout>section,.pt-layout>aside,.pt-form-card,.pt-list-card{height:auto}.pt-list-scroll{max-height:42vh}}
  @media(max-width:520px){.pt-wrap{padding:18px 14px 36px}.pt-contact-toolbar{align-items:stretch;flex-direction:column}.pt-contact-add{width:100%}.pt-type-tabs{display:grid;grid-template-columns:repeat(3,1fr)}.pt-type-tab{padding:0 8px}.pt-form-inner{padding:18px}.pt-form-grid{grid-template-columns:1fr}.pt-form-grid .full{grid-column:auto}.pt-list-scroll{max-height:300px}}
  </style>
</head>
<body>
@include('components.main-navigation')

<main class="pt-wrap">
  <header class="pt-header">
    <div>
      <h1>Contacts</h1>
      <p>Create and manage buyer, broker, and supplier records.</p>
    </div>
  </header>

  <div class="pt-contact-toolbar" aria-label="Contact actions and categories">
    <div class="pt-type-tabs" role="group" aria-label="Filter contacts by type">
      @foreach(['Buyer','Broker','Supplier'] as $type)
      <button class="pt-type-tab {{ ($typeFilter ?? 'Buyer')===$type?'active':'' }}" type="button" data-party-type="{{ $type }}" aria-pressed="{{ ($typeFilter ?? 'Buyer')===$type?'true':'false' }}">{{ $type }}</button>
      @endforeach
    </div>
  </div>

  @if(session('success'))<div class="pt-flash" role="status">{{ session('success') }}</div>@endif
  @if($errors->any())
  <div class="pt-error-summary" role="alert">
    <strong>Please check these details:</strong>
    <ul>@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
  </div>
  @endif

  <div class="pt-layout">
    <!-- Form -->
    <section aria-labelledby="form-title">
      <div class="pt-form-card">
        <div class="pt-form-stripe"></div>
        <div class="pt-form-inner">
          <div class="pt-form-title" id="form-title">Party Details</div>
          <form id="party-form" method="post" action="{{ route('parties.store') }}">
            @csrf
            <input type="hidden" name="type" id="party-type" value="{{ old('type') }}">
            <input type="hidden" name="_method" id="method-field" value="POST">
            <input type="hidden" name="party_id" id="party-id">
            <div class="pt-form-grid">
              <div class="pt-field full">
                <label for="name">Name <span style="color:#dc2626">*</span></label>
                <input class="pt-input" id="name" name="name" required maxlength="150" value="{{ old('name') }}" autocomplete="name">
                <small id="brokerage-hint" style="font-size:11px;color:#64748b">Tip: type <strong>b.Ali</strong> to open Ali's separate brokerage account (B.Ali) under Brokery Khata.</small>
                @error('name')<span class="pt-err">{{ $message }}</span>@enderror
              </div>
              <div class="pt-field">
                <label for="account_code">A/C Code</label>
                <select class="pt-input" id="account_code" name="account_code" required>
                  <option value="">Select an available code</option>
                  @foreach($availablePartyCodes as $partyType => $codes)
                    @foreach($codes as $code)
                      <option value="{{ $code }}" data-party-type="{{ $partyType }}" @selected(old('account_code') === $code)>{{ $code }}</option>
                    @endforeach
                  @endforeach
                </select>
                @error('account_code')<span class="pt-err">{{ $message }}</span>@enderror
              </div>
              <div class="pt-field">
                <label for="phone">Phone</label>
                <input class="pt-input" id="phone" name="phone" type="tel" maxlength="40" value="{{ old('phone') }}" autocomplete="tel">
              </div>
              <div class="pt-field">
                <label for="city">City</label>
                <input class="pt-input" id="city" name="city" maxlength="100" value="{{ old('city') }}" autocomplete="address-level2">
              </div>
              <div class="pt-field full">
                <label for="address">Address</label>
                <input class="pt-input" id="address" name="address" maxlength="500" value="{{ old('address') }}" autocomplete="street-address">
              </div>
              <div class="pt-field">
                <label for="opening_balance">Opening Balance</label>
                <input class="pt-input" id="opening_balance" name="opening_balance" type="number" step="0.01" value="{{ old('opening_balance') }}" inputmode="decimal" placeholder="Optional">
              </div>
              <div class="pt-field">
                <label for="credit_limit">Credit Limit</label>
                <input class="pt-input" id="credit_limit" name="credit_limit" type="number" step="0.01" min="0" value="{{ old('credit_limit') }}" inputmode="decimal" placeholder="0 = no limit">
              </div>
              <div class="pt-field full pt-broker-field" id="broker-field" hidden>
                <label class="pt-checkbox-label" for="set_as_broker">
                  <input id="set_as_broker" name="set_as_broker" type="checkbox" value="1" @checked(old('set_as_broker'))>
                  <span>Set as Broker</span>
                </label>
                <small>Creates a linked broker commission account while keeping this main party account.</small>
              </div>
              <div class="pt-field full">
                <label for="notes">Notes</label>
                <textarea class="pt-textarea" id="notes" name="notes" maxlength="2000">{{ old('notes') }}</textarea>
              </div>
            </div>
            <div class="pt-actions">
              <button type="submit" class="pt-btn primary" id="save-button">Save Party</button>
              <button type="button" class="pt-btn" id="new-button">New</button>
              <button type="button" class="pt-btn danger" id="delete-button" hidden>Delete</button>
            </div>
          </form>
          <form id="delete-form" method="post" hidden>@csrf @method('DELETE')</form>
        </div>
      </div>
    </section>

    <!-- List -->
    <aside aria-labelledby="list-title">
      <div class="pt-list-card">
        <div class="pt-list-header">
          <div class="pt-list-title">
            Saved Parties
            <span class="pt-list-count">{{ $parties->count() }} total</span>
          </div>
          <form class="pt-search" method="get" action="{{ route('parties.index') }}">
            @if($typeFilter)<input type="hidden" name="type" value="{{ $typeFilter }}">@endif
            <input id="party-search" name="search" type="search" placeholder="Search name, phone, city…" value="{{ request('search') }}" aria-label="Search saved parties">
            <button class="pt-btn">Search</button>
          </form>
        </div>
        <div class="pt-list-scroll" id="party-list" aria-label="Saved parties">
          @forelse($parties as $party)
          <div class="pt-party-entry">
          <button type="button" class="pt-party" data-party='@json($party)' aria-label="Edit {{ $party->name }}, {{ $party->type }}">
            <span>
              <strong>{{ $party->name }}</strong>
              <small>{{ $party->phone ?: 'No phone' }}{{ $party->city ? ' · '.$party->city : '' }}</small>
            </span>
            <span class="pt-badges">
              <span class="pt-badge">{{ $party->type }}</span>
              @if($party->brokerAccount)<span class="pt-badge pt-badge-broker" title="Separate brokerage account">{{ $party->brokerAccount->name }} · {{ $party->brokerAccount->account_code }}</span>@endif
              @if($party->chartAccount && !$party->chartAccount->is_active)<span class="pt-badge pt-badge-broker">Inactive</span>@endif
            </span>
          </button>
          <div class="pt-party-links" aria-label="Reports for {{ $party->name }}">
            <a href="{{ route('accounts.report',['report'=>'selected-ledger','party_id'=>$party->id,'preview'=>1]) }}">Main Ledger</a>
            @if($party->brokerAccount)<a href="{{ route('accounts.report',['report'=>'selected-ledger','party_id'=>$party->brokerAccount->id,'preview'=>1]) }}">Brokerage Ledger</a>@endif
            <a href="{{ route('accounts.report',['report'=>'trial-balance','party_id'=>$party->id]) }}">Trial Balance</a>
          </div>
          </div>
          @empty
          <div class="pt-empty">No saved parties yet.<br>Add your first buyer or broker.</div>
          @endforelse
        </div>
        <div class="pt-hint"><kbd>Enter</kbd> moves through fields · <kbd>Esc</kbd> goes back</div>
      </div>
    </aside>
  </div>
</main>

<script>
const form=document.getElementById('party-form'),methodField=document.getElementById('method-field'),partyId=document.getElementById('party-id'),partyType=document.getElementById('party-type'),accountCode=document.getElementById('account_code'),brokerField=document.getElementById('broker-field'),brokerCheckbox=document.getElementById('set_as_broker'),saveButton=document.getElementById('save-button'),deleteButton=document.getElementById('delete-button'),deleteForm=document.getElementById('delete-form');
const fields=['name','account_code','phone','city','address','opening_balance','credit_limit','notes'].map(id=>document.getElementById(id));
let selectedParty=null,focusedField=null,suppressEscape=false;

function syncPartyType(){const type=accountCode.selectedOptions[0]?.dataset.partyType||'';partyType.value=type;brokerField.hidden=!type||type==='Broker';if(type==='Broker')brokerCheckbox.checked=false}
function clearParty(){selectedParty=null;form.action='{{ route('parties.store') }}';methodField.value='POST';partyId.value='';saveButton.textContent='Save Party';deleteButton.hidden=true;[...accountCode.options].filter(option=>option.dataset.existingCode).forEach(option=>option.remove());accountCode.disabled=false;fields.forEach(f=>f.value='');partyType.value='';brokerField.hidden=true;brokerCheckbox.checked=false;document.querySelectorAll('.pt-party').forEach(b=>b.classList.remove('selected'));fields[0].focus()}
accountCode.addEventListener('change',syncPartyType);
const nameInput=document.getElementById('name'),brokerageHint=document.getElementById('brokerage-hint');
const brokerageHintText=brokerageHint.innerHTML;
function syncBrokerageShortcut(){
  const match=!selectedParty&&/^\s*b\.\s*(\S.*)$/i.exec(nameInput.value);
  accountCode.required=!match;
  accountCode.disabled=Boolean(match)||Boolean(selectedParty);
  if(match){brokerageHint.textContent=`Saving opens the brokerage account B.${match[1].trim()} for party "${match[1].trim()}" — its code is assigned automatically from Brokery Khata (26001-26999).`;brokerageHint.style.color='#0f766e'}
  else{brokerageHint.innerHTML=brokerageHintText;brokerageHint.style.color='#64748b'}
}
nameInput.addEventListener('input',syncBrokerageShortcut);
document.getElementById('new-button').addEventListener('click',()=>setTimeout(syncBrokerageShortcut));
nameInput.addEventListener('keydown',event=>{
  if(event.key!=='Enter'||selectedParty||!/^\s*b\.\s*\S/i.test(nameInput.value))return;
  event.preventDefault();event.stopImmediatePropagation();form.requestSubmit();
});

document.querySelectorAll('.pt-party').forEach(button=>button.addEventListener('click',()=>{
  const p=JSON.parse(button.dataset.party);selectedParty=p;
  document.querySelectorAll('.pt-party').forEach(b=>b.classList.remove('selected'));
  button.classList.add('selected');
  form.action=`{{ url('/parties') }}/${p.id}`;methodField.value='PUT';partyId.value=p.id;
  saveButton.textContent='Update Party';deleteButton.hidden=false;
  addAssignedCode(p);
  for(const f of fields)f.value=['opening_balance','credit_limit'].includes(f.id)&&Number(p[f.id]||0)===0?'':(p[f.id]??'');
  accountCode.value=p.account_code||'';accountCode.disabled=true;partyType.value=p.type;brokerField.hidden=p.type==='Broker';brokerCheckbox.checked=Boolean(p.broker_account);
  fields[0].focus();
}));

function addAssignedCode(p){if(p?.account_code&&!([...accountCode.options].some(option=>option.value===p.account_code))){const option=new Option(`${p.account_code} (assigned)`,p.account_code);option.dataset.partyType=p.type;option.dataset.existingCode='true';accountCode.add(option)}}
window.entryPage={
  getState:()=>selectedParty,
  beforeRestore:addAssignedCode,
  setState:party=>{
    selectedParty=party??null;
    document.querySelectorAll('.pt-party').forEach(b=>b.classList.toggle('selected',!!party&&JSON.parse(b.dataset.party).id===party.id));
    brokerField.hidden=!partyType.value||partyType.value==='Broker';
    if(!party)syncBrokerageShortcut();
  },
};
document.getElementById('new-button').addEventListener('click',clearParty);
document.querySelectorAll('.pt-type-tab').forEach(button=>button.addEventListener('click',()=>{
  const params=new URLSearchParams(window.location.search);
  params.set('type',button.dataset.partyType);
  params.delete('search');
  window.location.assign(`${window.location.pathname}?${params.toString()}`);
}));
deleteButton.addEventListener('click',()=>{if(selectedParty&&confirm(`Delete ${selectedParty.name}?`)){deleteForm.action=`{{ url('/parties') }}/${selectedParty.id}`;deleteForm.requestSubmit()}});

fields.forEach((field,index)=>field.addEventListener('keydown',event=>{if(event.key==='Enter'){event.preventDefault();if(index<fields.length-1)fields[index+1].focus();else form.requestSubmit()}}));
document.addEventListener('focusin',e=>{const el=e.target;if(el.matches('input:not([type=hidden]),textarea,select'))focusedField=el});
document.addEventListener('keydown',e=>{if(e.key!=='Escape')return;if(suppressEscape){suppressEscape=false;return}if(focusedField&&document.activeElement===focusedField){e.preventDefault();focusedField.blur();suppressEscape=true;setTimeout(()=>suppressEscape=false,900);return}e.preventDefault();if(form.dataset.dirty==='true'&&!confirm('Discard unsaved changes?'))return;location.href='{{ route('dashboard') }}'});
form.addEventListener('input',()=>form.dataset.dirty='true');form.addEventListener('change',()=>form.dataset.dirty='true');
document.getElementById('party-search').addEventListener('keydown',e=>{if(e.key==='Escape'){e.preventDefault();e.target.blur();suppressEscape=true;setTimeout(()=>suppressEscape=false,900)}});
if(accountCode.value)syncPartyType();
const selectedId={{ (int) session('selected_party', 0) }};
if(selectedId){const sel=[...document.querySelectorAll('.pt-party')].find(b=>JSON.parse(b.dataset.party).id===selectedId);if(sel){sel.click();try{localStorage.setItem('fm-party-updated',JSON.stringify({...JSON.parse(sel.dataset.party),sentAt:Date.now()}))}catch{}}form.dataset.dirty='false'}else fields[0].focus();
</script>
</body>
</html>
