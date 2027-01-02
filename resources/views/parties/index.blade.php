<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width,initial-scale=1">
  <x-favicon />
  <title>Parties · QYH</title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800;900&display=swap" rel="stylesheet">
  <style>
  body{background:var(--surface);min-height:100vh}
  .pt-wrap{width:100%;max-width:none;min-height:calc(100vh - 64px);margin:0;padding:28px clamp(18px,3vw,56px) 40px;display:flex;flex-direction:column}
  .pt-header{display:flex;justify-content:space-between;align-items:center;gap:14px;margin-bottom:24px;flex-wrap:wrap}
  .pt-header h1{font-size:26px;font-weight:800;letter-spacing:-.5px;color:var(--ink)}
  .pt-header p{font-size:12.5px;color:var(--muted);margin-top:3px}
  .pt-contact-toolbar{display:flex;align-items:center;gap:12px;margin:-4px 0 22px;padding:12px 14px;background:#fff;border:1px solid var(--line);border-radius:12px;box-shadow:0 3px 12px rgba(31,68,121,.035)}
  .pt-contact-add{display:inline-flex;align-items:center;justify-content:center;gap:8px;height:42px;padding:0 17px;border:0;border-radius:8px;background:var(--strong);color:var(--on-strong);font-size:13px;font-weight:700;cursor:pointer;white-space:nowrap}
  .pt-contact-add:hover{background:var(--deep)}
  .pt-type-tabs{display:flex;align-items:center;gap:6px;padding:4px;border-radius:9px;background:var(--mist)}
  .pt-type-tab{min-height:34px;padding:0 15px;border:0;border-radius:7px;background:transparent;color:var(--muted);font-size:12px;font-weight:700;cursor:pointer;transition:.14s}
  .pt-type-tab:hover{color:var(--ink);background:#fff}
  .pt-type-tab.active{background:#fff;color:var(--ink);box-shadow:0 1px 4px rgba(31,68,121,.09)}
  .pt-flash{padding:12px 16px;border-radius:8px;font-size:13px;border:1px solid #86efac;background:#f0fdf4;color:#166534;margin-bottom:16px}
  .pt-error-summary{padding:12px 16px;border-radius:8px;font-size:13px;border:1px solid #fca5a5;background:#fef2f2;color:#991b1b;margin-bottom:16px}
  .pt-error-summary ul{margin:5px 0 0;padding-left:20px}

  .pt-layout{display:grid;grid-template-columns:minmax(0,1.45fr) minmax(340px,.8fr);gap:22px;align-items:stretch;flex:1}
  .pt-layout>section,.pt-layout>aside{min-width:0}
  .pt-layout>section,.pt-layout>aside,.pt-form-card,.pt-list-card{height:100%}

  /* Form panel */
  .pt-form-card{background:#fff;border:1px solid var(--line);border-radius:14px;overflow:hidden;box-shadow:0 4px 16px rgba(31,68,121,.07)}
  .pt-form-stripe{height:3px;background:linear-gradient(var(--line-strong),var(--line-strong))}
  .pt-form-inner{padding:clamp(22px,2.2vw,38px) clamp(24px,3vw,52px)}
  .pt-form-title{font-size:16px;font-weight:700;color:var(--ink);margin-bottom:18px}
  .pt-chips{display:flex;gap:8px;margin-bottom:18px;flex-wrap:wrap}
  .pt-chip input{position:absolute;opacity:0;width:0;height:0}
  .pt-chip span{display:block;padding:7px 18px;border:1.5px solid var(--line-strong);border-radius:20px;font-size:13px;font-weight:500;cursor:pointer;transition:all .12s}
  .pt-chip input:checked+span{background:var(--soft);color:var(--deep);border-color:var(--accent-soft)}
  .pt-chip input:focus-visible+span{outline:2px solid var(--accent);outline-offset:2px}
  .pt-chip span:hover{border-color:var(--accent);background:var(--tint)}

  .pt-form-grid{display:grid;grid-template-columns:1fr 1fr;gap:16px;align-items:start}
  .pt-form-grid .full{grid-column:1/-1}
  .pt-field{display:flex;flex-direction:column;gap:5px}
  .pt-field label{font-size:11px;font-weight:700;text-transform:uppercase;letter-spacing:.4px;color:var(--muted)}
  .pt-field[hidden]{display:none}
  .pt-checkbox-label{display:flex;align-items:center;gap:9px;min-height:40px;color:var(--text);font-size:13px;font-weight:600;cursor:pointer}
  .pt-checkbox-label input{width:16px;height:16px;margin:0;accent-color:var(--strong)}
  .pt-broker-field small{color:var(--muted);font-size:11.5px;line-height:1.45}
  .pt-input{width:100%;height:40px;padding:0 11px;border:1px solid var(--line-strong);border-radius:7px;background:#fff;color:var(--ink);font-size:13px;transition:all .15s}
  .pt-input:focus{outline:none;border-color:var(--accent);box-shadow:0 0 0 3px var(--glow)}
  .pt-textarea{width:100%;padding:11px;border:1px solid var(--line-strong);border-radius:7px;background:#fff;color:var(--ink);font-size:13px;min-height:88px;resize:vertical;transition:all .15s}
  .pt-textarea:focus{outline:none;border-color:var(--accent);box-shadow:0 0 0 3px var(--glow)}
  .pt-err{font-size:12px;color:#dc2626}

  .pt-actions{display:flex;gap:9px;margin-top:20px;flex-wrap:wrap}
  .pt-btn{height:40px;padding:0 18px;border:1px solid var(--line-strong);border-radius:8px;background:#fff;color:var(--ink);font-size:13px;font-weight:600;cursor:pointer;transition:all .15s;white-space:nowrap}
  .pt-btn:hover{background:var(--surface);border-color:var(--accent)}
  .pt-btn:focus-visible{outline:2px solid var(--accent);outline-offset:2px}
  .pt-btn.primary{background:var(--strong);color:var(--on-strong);border-color:var(--strong)}
  .pt-btn.primary:hover{background:var(--deep)}
  .pt-btn.danger{color:#dc2626;border-color:#fca5a5}
  .pt-btn.danger:hover{background:#fef2f2}

  /* List panel */
  .pt-list-card{background:#fff;border:1px solid var(--line);border-radius:14px;overflow:hidden;box-shadow:0 4px 16px rgba(31,68,121,.07);display:flex;flex-direction:column}
  .pt-list-header{padding:16px 20px;border-bottom:1px solid var(--line-soft)}
  .pt-list-header .lf{margin-top:10px}.pt-list-header .lf-text{flex:1}.pt-list-header .lf input[type=search]{width:100%}
  .pt-list-title{font-size:14px;font-weight:700;color:var(--ink);margin-bottom:12px;display:flex;align-items:center;justify-content:space-between}
  .pt-list-count{font-size:12px;color:var(--faint);font-weight:400}

  .pt-list-scroll{flex:1;min-height:220px;overflow-y:auto;padding:8px}
  .pt-party{
    width:100%;text-align:left;display:flex;justify-content:space-between;gap:10px;
    padding:12px 14px;border:1.5px solid transparent;border-radius:9px;
    background:var(--surface);cursor:pointer;color:inherit;margin-bottom:5px;
    transition:all .15s;
  }
  .pt-party-entry{padding:8px;border-radius:10px;background:var(--surface);margin-bottom:7px}
  .pt-party-entry .pt-party{margin:0;background:transparent}
  .pt-party-links{display:flex;gap:7px;padding:3px 12px 7px}
  .pt-party-links a{display:inline-flex;align-items:center;min-height:28px;padding:0 10px;border:1px solid var(--line);border-radius:6px;background:#fff;color:var(--text);text-decoration:none;font-size:11px;font-weight:650}
  .pt-party-links a:hover,.pt-party-links a:focus-visible{border-color:var(--accent);color:var(--strong);outline:none}
  .pt-party:hover,.pt-party:focus-visible{background:var(--tint);border-color:var(--accent);outline:none}
  .pt-party.selected{background:var(--tint);border-color:var(--accent)}
  .pt-party strong{display:block;font-size:13.5px;font-weight:700;color:var(--ink)}
  .pt-party small{display:block;margin-top:3px;color:var(--muted);font-size:12px}
  .pt-badge{align-self:center;border-radius:20px;padding:4px 10px;background:var(--soft);color:var(--deep);font-size:10.5px;font-weight:700;white-space:nowrap}
  .pt-badges{display:flex;align-items:center;gap:5px;align-self:center;flex-wrap:wrap}
  .pt-badge-broker{background:var(--tint);color:var(--strong)}
  .pt-empty{color:var(--faint);text-align:center;padding:28px 10px;font-size:13.5px;font-style:italic}
  .pt-hint{margin:12px 20px;padding:10px 14px;border-radius:7px;background:var(--surface);border:1px solid var(--line-soft);font-size:11.5px;color:var(--faint)}
  .pt-hint kbd{font:inherit;color:var(--text);padding:2px 6px;border:1px solid var(--line-strong);border-radius:4px;background:#fff}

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

  @if(session('success'))<div class="pt-flash" role="status">{{ session('success') }}@if(session('saved_account')) <x-ledger-link :account="session('saved_account')">Open ledger</x-ledger-link> · <a class="r-link" href="{{ route('accounts.report','chart-of-accounts') }}">Chart of A/C</a>@endif</div>@endif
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
                <input class="pt-input" id="name" name="name" required maxlength="150" value="{{ old('name') }}" autocomplete="name" placeholder="Party name">
                <small id="brokerage-hint" style="font-size:11px;color:var(--muted)">Tip: type <strong>b.Ali</strong> to open the brokerage account B.Ali under Brokery Khata, even if Ali has no other account.</small>
                @error('name')<span class="pt-err">{{ $message }}</span>@enderror
              </div>
              <div class="pt-field">
                <label for="account_header">Under header <span style="color:#dc2626">*</span></label>
                <select class="pt-input" id="account_header" name="account_header" required>
                  <option value="">Type any header or account: code or name</option>
                  @foreach($accountHeaders as $header)
                    <option value="{{ $header->id }}" data-party-type="{{ $header->party_type }}" data-next-code="{{ $header->next_code }}" data-owner="{{ $header->code_owner_id }}" @if($header->posting_role==='partner_current_accounts') data-partner="1" @endif @selected(old('account_header') !== null ? (int) old('account_header') === $header->id : $typeFilter && $header->party_type === $typeFilter)>{{ $header->code }} · {{ $header->name }} · {{ $header->party_type === 'Brokerage' ? 'Brokerage account' : ($header->party_type ?? $header->kindWord()) }}</option>
                  @endforeach
                  @foreach($chartAccounts as $account)
                    <option value="{{ $account->parent_id }}">{{ $account->code }} · {{ $account->name }} — under {{ $account->parent->code }} · {{ $account->parent->name }}</option>
                  @endforeach
                </select>
                @error('account_header')<span class="pt-err">{{ $message }}</span>@enderror
              </div>
              <div class="pt-field">
                <label for="account_code">A/C Code</label>
                <select class="pt-input" id="account_code" name="account_code" required>
                  <option value="">Select an available code</option>
                  @foreach($accountHeaders->whereNull('party_type')->unique('code_owner_id') as $header)
                    @foreach($header->free_codes as $code)
                      <option value="{{ $code }}" data-owner="{{ $header->code_owner_id }}" @selected(old('account_code') === $code)>{{ $code }} · {{ $header->name }}</option>
                    @endforeach
                  @endforeach
                  @foreach($availablePartyCodes as $partyType => $codes)
                    @php($codeHeader = $accountHeaders->firstWhere('party_type', $partyType))
                    @foreach($codes as $code)
                      <option value="{{ $code }}" data-party-type="{{ $partyType }}" data-owner="{{ $codeHeader?->id }}" @selected(old('account_code') === $code)>{{ $code }} · {{ $codeHeader?->name ?? $partyType }}</option>
                    @endforeach
                  @endforeach
                </select>
                @error('account_code')<span class="pt-err">{{ $message }}</span>@enderror
              </div>
              <div class="pt-field" id="share-field" hidden>
                <label for="profit_share_percentage">Profit Share % <span style="color:#dc2626">*</span></label>
                <input class="pt-input" id="profit_share_percentage" name="profit_share_percentage" type="number" step="0.01" min="0" max="100" value="{{ old('profit_share_percentage') }}" inputmode="decimal" disabled placeholder="Share %">
                @error('profit_share_percentage')<span class="pt-err">{{ $message }}</span>@enderror
              </div>
              <div class="pt-field" data-contact-field>
                <label for="phone">Phone</label>
                <input class="pt-input" id="phone" name="phone" type="tel" maxlength="40" value="{{ old('phone') }}" autocomplete="tel" placeholder="Phone number">
              </div>
              <div class="pt-field" data-contact-field>
                <label for="city">City</label>
                <input class="pt-input" id="city" name="city" maxlength="100" value="{{ old('city') }}" autocomplete="address-level2" placeholder="City name">
              </div>
              <div class="pt-field full" data-contact-field>
                <label for="address">Address</label>
                <textarea class="pt-input fm-grow" id="address" name="address" maxlength="500" rows="1" autocomplete="street-address" placeholder="Your address">{{ old('address') }}</textarea>
              </div>
              <div class="pt-field" data-contact-field>
                <label for="opening_balance">Opening Balance</label>
                <input class="pt-input" id="opening_balance" name="opening_balance" type="number" step="0.01" value="{{ old('opening_balance') }}" inputmode="decimal" placeholder="Optional">
              </div>
              <div class="pt-field" data-contact-field>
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
              <div class="pt-field full" data-contact-field>
                <label for="notes">Notes</label>
                <textarea class="pt-textarea fm-grow" id="notes" name="notes" rows="2" maxlength="2000" placeholder="Your note">{{ old('notes') }}</textarea>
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
          <x-list-filter list="#party-list" :dates="false" input-id="party-search" placeholder="Name, phone, city or code" />
        </div>
        <div class="pt-list-scroll" id="party-list" aria-label="Saved parties">
          @forelse($parties as $party)
          <div class="pt-party-entry" data-list-row data-list-text="{{ $party->account_code }}">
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
        <div class="pt-hint"><kbd>Enter</kbd> next field · <kbd>Shift+Enter</kbd> new line · <kbd>Esc</kbd> goes back</div>
      </div>
    </aside>
  </div>
</main>

<script>
const form=document.getElementById('party-form'),methodField=document.getElementById('method-field'),partyId=document.getElementById('party-id'),partyType=document.getElementById('party-type'),accountCode=document.getElementById('account_code'),brokerField=document.getElementById('broker-field'),brokerCheckbox=document.getElementById('set_as_broker'),saveButton=document.getElementById('save-button'),deleteButton=document.getElementById('delete-button'),deleteForm=document.getElementById('delete-form');
const accountHeader=document.getElementById('account_header');
const fields=['name','account_header','account_code','profit_share_percentage','phone','city','address','opening_balance','credit_limit','notes'].map(id=>document.getElementById(id));
let headerBeforeShortcut=null; // The header that was chosen before "b." was typed.
let selectedParty=null,focusedField=null,suppressEscape=false;

const defaultHeader=[...accountHeader.options].find(option=>option.dataset.partyType===@json($typeFilter))?.value||'';
const headerType=()=>accountHeader.selectedOptions[0]?.dataset.partyType||'';
const headerOfType=type=>[...accountHeader.options].find(option=>type&&option.dataset.partyType===type)?.value||'';
// Phone, city, opening balance… belong to parties. Loan, capital, expense and other accounts have only a name and a code.
function syncContactFields(){
  const header=accountHeader.selectedOptions[0],isParty=!header?.value||Boolean(header.dataset.partyType),isPartner=!selectedParty&&Boolean(header?.dataset.partner);
  document.querySelectorAll('[data-contact-field]').forEach(field=>{field.hidden=!isParty});
  document.getElementById('share-field').hidden=!isPartner;
  const share=document.getElementById('profit_share_percentage');share.disabled=!isPartner;share.required=isPartner;
}
function syncPartyType(){const type=headerType();partyType.value=type==='Brokerage'?'Broker':type;brokerField.hidden=!type||partyType.value==='Broker';if(partyType.value==='Broker')brokerCheckbox.checked=false}
// The code list starts with the chosen header's next 3 codes, then the next code of every other header, then the rest.
const nextCodes=new Map();
[...accountCode.options].forEach(option=>{const owner=option.dataset.owner;if(owner&&(!nextCodes.has(owner)||Number(option.value)<Number(nextCodes.get(owner))))nextCodes.set(owner,option.value)});
function sortCodes(owner){
  const chosen=accountCode.value,options=[...accountCode.options].sort((a,b)=>Number(a.value)-Number(b.value));
  const own=options.filter(option=>owner&&option.dataset.owner===owner),first=new Set(own.slice(0,3));
  const rank=option=>!option.value?0:first.has(option)?1:nextCodes.get(option.dataset.owner)===option.value?2:own.includes(option)?3:4;
  const ranks=new Map(options.map(option=>[option,rank(option)]));
  accountCode.append(...options.sort((a,b)=>ranks.get(a)-ranks.get(b)));
  accountCode.value=chosen;
}
// The header decides what kind of party is opened, and gives its next free code.
function syncHeader(){
  if(selectedParty)return;
  accountHeader.value=accountHeader.value; // An account picked from the list becomes the header it is under.
  const type=headerType(),brokerage=type==='Brokerage',owner=accountHeader.selectedOptions[0]?.dataset.owner||'';
  accountCode.querySelector('[data-automatic]')?.remove();
  sortCodes(owner);
  if(brokerage){
    const option=new Option(`${accountHeader.selectedOptions[0].dataset.nextCode} (automatic)`,'automatic');
    option.dataset.automatic='true';option.dataset.partyType=type;accountCode.add(option);accountCode.value='automatic';
  }else if(!owner)accountCode.value='';
  else if(accountCode.selectedOptions[0]?.dataset.owner!==owner)accountCode.value=[...accountCode.options].find(option=>option.dataset.owner===owner)?.value||'';
  accountCode.disabled=brokerage;accountCode.required=!brokerage;
  syncPartyType();syncContactFields();
}
// Picking a code of another header changes the header too.
function syncCode(){const owner=accountCode.selectedOptions[0]?.dataset.owner;if(owner&&accountHeader.selectedOptions[0]?.dataset.owner!==owner)accountHeader.value=owner;syncHeader()}
function showPartyHeader(p){const parent=String(p.chart_account?.parent_id??'');accountHeader.value=[...accountHeader.options].some(option=>option.value===parent)?parent:headerOfType(p.type);accountHeader.disabled=true;syncContactFields()}
function clearParty(){selectedParty=null;form.action='{{ route('parties.store') }}';methodField.value='POST';partyId.value='';saveButton.textContent='Save Party';deleteButton.hidden=true;[...accountCode.options].filter(option=>option.dataset.existingCode).forEach(option=>option.remove());accountHeader.disabled=false;fields.forEach(f=>f.value='');brokerCheckbox.checked=false;accountHeader.value=defaultHeader;headerBeforeShortcut=null;syncHeader();document.querySelectorAll('.pt-party').forEach(b=>b.classList.remove('selected'));fields[0].focus()}
accountCode.addEventListener('change',syncCode);
accountHeader.addEventListener('change',()=>{headerBeforeShortcut=null;syncBrokerageShortcut()});
const nameInput=document.getElementById('name'),brokerageHint=document.getElementById('brokerage-hint');
const brokerageHintText=brokerageHint.innerHTML;
function syncBrokerageShortcut(){
  const match=!selectedParty&&/^\s*b\.\s*(\S.*)$/i.exec(nameInput.value);
  if(match&&headerType()!=='Brokerage'){headerBeforeShortcut=accountHeader.value;accountHeader.value=headerOfType('Brokerage')}
  else if(!match&&headerBeforeShortcut!==null){accountHeader.value=headerBeforeShortcut;headerBeforeShortcut=null}
  syncHeader();
  if(selectedParty)accountCode.disabled=true;
  const brokerageOf=match?match[1].trim():!selectedParty&&headerType()==='Brokerage'?nameInput.value.trim():'';
  if(brokerageOf){brokerageHint.textContent=`Saving opens the brokerage account B.${brokerageOf} — its code is assigned automatically from Brokery Khata.`;brokerageHint.style.color='var(--strong)'}
  else{brokerageHint.innerHTML=brokerageHintText;brokerageHint.style.color='var(--muted)'}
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
  accountCode.value=p.account_code||'';accountCode.disabled=true;showPartyHeader(p);partyType.value=p.type;brokerField.hidden=p.type==='Broker';brokerCheckbox.checked=Boolean(p.broker_account);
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
    accountHeader.disabled=Boolean(party);headerBeforeShortcut=null;
    if(!party)syncBrokerageShortcut();else syncContactFields();
  },
};
document.getElementById('new-button').addEventListener('click',clearParty);
document.querySelectorAll('.pt-type-tab').forEach(button=>button.addEventListener('click',()=>{
  const params=new URLSearchParams(window.location.search);
  params.set('type',button.dataset.partyType);
  window.location.assign(`${window.location.pathname}?${params.toString()}`);
}));
deleteButton.addEventListener('click',()=>{if(selectedParty&&confirm(`Delete ${selectedParty.name}?`)){deleteForm.action=`{{ url('/parties') }}/${selectedParty.id}`;deleteForm.requestSubmit()}});

fields.forEach(field=>field.addEventListener('keydown',event=>window.fmEnterMoves(event,field)));
document.addEventListener('focusin',e=>{const el=e.target;if(el.matches('input:not([type=hidden]),textarea,select'))focusedField=el});
document.addEventListener('keydown',e=>{if(e.key!=='Escape')return;if(suppressEscape){suppressEscape=false;return}if(focusedField&&document.activeElement===focusedField){e.preventDefault();focusedField.blur();suppressEscape=true;setTimeout(()=>suppressEscape=false,900);return}e.preventDefault();if(form.dataset.dirty==='true'&&!confirm('Discard unsaved changes?'))return;location.href='{{ route('dashboard') }}'});
form.addEventListener('input',()=>form.dataset.dirty='true');form.addEventListener('change',()=>form.dataset.dirty='true');
document.getElementById('party-search').addEventListener('keydown',e=>{if(e.key==='Escape'){e.preventDefault();e.target.blur();suppressEscape=true;setTimeout(()=>suppressEscape=false,900)}});
if(accountCode.value)syncCode();else syncBrokerageShortcut();
const selectedId={{ (int) session('selected_party', 0) }};
if(selectedId){const sel=[...document.querySelectorAll('.pt-party')].find(b=>JSON.parse(b.dataset.party).id===selectedId);if(sel){sel.click();try{localStorage.setItem('{{ app(App\Demo\DemoSite::class)->browserKey('fm-party-updated') }}',JSON.stringify({...JSON.parse(sel.dataset.party),sentAt:Date.now()}))}catch{}}form.dataset.dirty='false'}else fields[0].focus();
</script>
</body>
</html>
