<x-contract-style />

<div class="sc-stock-bar">
  Total contract bags
  <strong>{{ number_format((float) $entries->sum('quantity')) }} bags</strong>
  <span>{{ number_format($entries->count()) }} saved contracts · Total value Rs {{ number_format((float) $entries->sum('amount'),2) }}</span>
</div>

<div class="sc-panel">
  <form id="entry-form" method="post" action="{{ route('business.store',$pageKey) }}">
    @csrf<input type="hidden" id="method-field" name="_method" value="POST">
    <div class="sc-head">
      <div class="sc-head-row">
        <div class="sc-title">PURCHASE CONTRACT</div>
      </div>
      <div class="fm-grid">
        <div class="sc-field"><label for="reference">Contract # *</label><input id="reference" name="reference" maxlength="100" required readonly value="{{ old('reference',$suggestedVoucherNumber) }}"></div>
        <div class="sc-field"><label for="entry_date">Date *</label><input id="entry_date" name="entry_date" type="date" required value="{{ old('entry_date',now()->toDateString()) }}"></div>
        @php($oldSupplier = $suppliers->firstWhere('id',(int) old('party_id')))
        <div class="sc-field sc-party-autocomplete">
          <label for="supplier-search">Supplier *</label>
          <input id="supplier-search" role="combobox" aria-autocomplete="list" aria-controls="supplier-options" aria-expanded="false" required value="{{ $oldSupplier?->account_code ? $oldSupplier->account_code.' · '.$oldSupplier->name : $oldSupplier?->name }}" placeholder="Supplier name" autocomplete="off">
          <div class="sc-party-options" id="supplier-options" role="listbox" hidden></div>
          <input type="hidden" id="party_id" name="party_id" value="{{ old('party_id') }}">
        </div>
        @php($oldBroker = $brokers->firstWhere('id',(int) old('broker_id')))
        <div class="sc-field sc-party-autocomplete">
          <label for="broker-search">Broker</label>
          <input id="broker-search" role="combobox" aria-autocomplete="list" aria-controls="broker-options" aria-expanded="false" data-brokerage-shortcut data-brokerage-target="broker_id" value="{{ $oldBroker?->account_code ? $oldBroker->account_code.' · '.$oldBroker->name : $oldBroker?->name }}" placeholder="Broker name" autocomplete="off">
          <div class="sc-party-options" id="broker-options" role="listbox" hidden></div>
          <input type="hidden" id="broker_id" name="broker_id" value="{{ old('broker_id') }}">
        </div>
      </div>
    </div>

    <div class="sc-body">
      <div class="fm-grid">
        <div class="sc-field w1"><label for="quality_code">Yarn SKU *</label><input id="quality_code" name="quality_code" inputmode="numeric" pattern="[0-9]{4}" maxlength="4" data-yarn-quality-sku required value="{{ old('quality_code') }}" placeholder="SKU number"></div>
        <div class="sc-field"><label for="yarn_type">Yarn Quality *</label><input id="yarn_type" name="yarn_type" maxlength="100" data-yarn-quality-name required value="{{ old('yarn_type') }}" placeholder="Yarn quality name"></div>
        <div class="sc-field w3"><label for="description">Contract Description</label><textarea class="fm-grow" id="description" name="description" maxlength="200" rows="1" placeholder="Optional">{{ old('description') }}</textarea></div>
        <div class="sc-field w1"><label for="quantity">Qty (bags) *</label><input id="quantity" name="quantity" type="number" min="1" step="1" inputmode="numeric" data-whole-number required value="{{ old('quantity') }}" placeholder="Bags"></div>
        <div class="sc-field w1"><label for="unit_price">Rate / Bag *</label><input id="unit_price" name="unit_price" type="number" min="0.01" step="0.01" inputmode="decimal" data-money required value="{{ old('unit_price') }}" placeholder="Rate"></div>
      </div>

      <div class="fm-grid" style="margin-top:16px">
        <div class="sc-field w4"><label for="notes">Notes / Terms</label><textarea class="fm-grow" id="notes" name="notes" maxlength="2000" rows="1" placeholder="Optional delivery or payment terms">{{ old('notes') }}</textarea></div>
        <div class="sc-field"><label for="amount">Contract Amount</label><input id="amount" name="amount" type="number" step="0.01" min="0" readonly value="{{ old('amount') }}" placeholder="Auto"></div>
        <div class="sc-total-box"><div class="label">Total Contract Value</div><div class="amount" id="contract-total-text">—</div></div>
      </div>

      <div class="sc-actions">
        <button class="sc-btn primary" id="save-button">Save Contract</button>
        <button type="button" class="sc-btn" id="new-button">New</button>
        <button type="button" class="sc-btn danger" id="delete-button" hidden>Delete Contract</button>
      </div>
      <p class="fm-note">A purchase contract does not add stock or money owed. Both are added when its Purchase Voucher is saved and posted.</p>
    </div>
  </form>
  <x-yarn-quality-lookup :qualities="$yarnQualities" />
  <x-entry-history :entries="$entries" />
  @if(auth()->user()->hasAccess('parties', 'add'))<x-brokerage-shortcut :brokers="$brokers" />@endif
  @if(auth()->user()->hasAccess('parties', 'add'))<x-party-quick-add :fields="[['input'=>'supplier-search','hidden'=>'party_id','type'=>'Supplier'],['input'=>'broker-search','hidden'=>'broker_id','type'=>'Broker']]" :codes="$newAccountCodes" :parties="$suppliers" />@endif
  <form method="post" id="delete-form" hidden>@csrf @method('DELETE')</form>
</div>

<!-- Ledger -->
<div class="sc-ledger" id="contract-ledger">
  <div class="sc-ledger-header">
    <div style="font-size:14px;font-weight:700;color:var(--ink)">Purchase Contract Ledger · Remaining Quantities</div>
    <x-list-filter list="#contract-ledger" placeholder="Supplier or broker name, contract, yarn" />
  </div>
  <div class="sc-table-scroll">
    <table class="sc-table">
      <thead><tr><th>Contract #</th><th>Date</th><th>Supplier</th><th>Broker</th><th>Yarn Quality</th><th>Contract Bags</th><th>Received</th><th>Remaining</th><th>Rate</th><th>Amount</th><th>Status</th><th>Action</th></tr></thead>
      <tbody>
        @forelse($entries as $entry)
        <tr data-list-row data-list-date="{{ $entry->entry_date->toDateString() }}" data-list-amount="{{ (float) $entry->amount }}" data-list-text="{{ $entry->description }}">
          <td>{{ $entry->reference ?: '—' }}</td>
          <td>{{ $entry->entry_date->format('d/m/Y') }}</td>
          <td>{{ $entry->party?->name ?: '—' }}</td>
          <td>{{ $entry->broker?->name ?: '—' }}</td>
          <td>{{ $entry->yarn_type ?: $entry->description }} · {{ $entry->quality_code ?: 'No SKU' }}</td>
          <td>{{ number_format((float) $entry->quantity) }}</td>
          <td>{{ number_format((float) $entry->received_quantity) }}</td>
          <td><strong>{{ number_format((float) $entry->remaining_quantity) }}</strong></td>
          <td>Rs {{ number_format((float) $entry->unit_price,2) }}</td>
          <td>Rs {{ number_format((float) $entry->amount,2) }}</td>
          <td><span class="sc-status {{ $entry->remaining_quantity>0?'':'closed' }}">{{ $entry->remaining_quantity>0?'Open':'Complete' }}</span></td>
          <td>
            <button type="button" class="sc-rowbtn edit-entry" data-entry='@json($entry)'>Edit</button>
            <button type="button" class="sc-rowbtn del delete-entry" data-id="{{ $entry->id }}">Delete</button>
          </td>
        </tr>
        @empty
        <tr class="empty-row"><td colspan="12">No data yet</td></tr>
        @endforelse
      </tbody>
    </table>
  </div>
</div>

<script>
(()=>{
  const form=document.getElementById('entry-form');
  const suppliers={{ Illuminate\Support\Js::from($suppliers->map(fn($supplier)=>['id'=>$supplier->id,'code'=>$supplier->account_code,'name'=>$supplier->name,'type'=>$supplier->type])->values()) }};
  const brokers={{ Illuminate\Support\Js::from($brokers->map(fn($broker)=>['id'=>$broker->id,'code'=>$broker->account_code,'name'=>$broker->name,'type'=>$broker->type])->values()) }};
  const supplierSearch=document.getElementById('supplier-search'),supplierId=document.getElementById('party_id'),supplierOptions=document.getElementById('supplier-options');
  const brokerSearch=document.getElementById('broker-search'),brokerId=document.getElementById('broker_id'),brokerOptions=document.getElementById('broker-options');
  const esc=value=>String(value??'').replace(/[&<>"']/g,char=>({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[char]));
  const normalize=value=>String(value??'').toLowerCase().replace(/[^a-z0-9]+/g,' ').trim();
  function editDistance(a,b){
    const rows=Array.from({length:a.length+1},(_,i)=>[i]);
    for(let j=0;j<=b.length;j++)rows[0][j]=j;
    for(let i=1;i<=a.length;i++)for(let j=1;j<=b.length;j++)rows[i][j]=Math.min(rows[i-1][j]+1,rows[i][j-1]+1,rows[i-1][j-1]+(a[i-1]===b[j-1]?0:1));
    return rows[a.length][b.length];
  }
  function score(party,query){
    const label=normalize(`${party.code||''} ${party.name} ${party.type||''}`),normalizedQuery=normalize(query);
    if(!normalizedQuery)return 1;
    if(label===normalizedQuery)return 100;
    if(label.startsWith(normalizedQuery))return 90;
    if(label.includes(normalizedQuery))return 80;
    const words=normalizedQuery.split(' ').filter(Boolean),targets=label.split(' ');
    if(words.every(word=>targets.some(target=>target.startsWith(word))))return 70;
    const distances=words.map(word=>word.length<3?0:Math.min(...targets.map(target=>editDistance(word,target.slice(0,Math.max(target.length,word.length))))));
    if(distances.every((distance,index)=>distance===0||distance<=Math.max(1,Math.floor(words[index].length/3))))return 60-distances.reduce((total,distance)=>total+distance,0);
    return 0;
  }
  const rememberParty=party=>[suppliers,brokers].forEach(list=>{if(!list.some(item=>String(item.id)===String(party.id)))list.push(party)});
  // The box offers every party; the type it is usually for (listed first) wins a tie.
  function setupPartySearch(input,hidden,options,items){
    let matches=[],highlight=-1;
    const label=party=>party.code?`${party.code} · ${party.name}`:party.name;
    function close(){options.hidden=true;input.setAttribute('aria-expanded','false');highlight=-1}
    function select(party){
      input.value=label(party);hidden.value=party.id;input.setCustomValidity('');close();
    }
    function render(){
      const query=normalize(input.value);
      matches=items.map((party,index)=>({party,index,score:score(party,query)})).filter(result=>result.score>0).sort((a,b)=>b.score-a.score||a.index-b.index).map(result=>result.party);
      highlight=-1;
      options.innerHTML=matches.length
        ? matches.map((party,index)=>`<button type="button" class="sc-party-option" role="option" aria-selected="false" data-index="${index}"><strong>${esc(party.name)}</strong><small>${esc([party.code||`Account ${party.id}`,party.type].filter(Boolean).join(' · '))}</small></button>`).join('')
        : `<div class="sc-party-empty">No matching party found</div>`;
      options.hidden=false;input.setAttribute('aria-expanded','true');
      options.querySelectorAll('.sc-party-option').forEach(option=>{
        option.addEventListener('mousedown',event=>event.preventDefault());
        option.addEventListener('click',()=>select(matches[Number(option.dataset.index)]));
      });
    }
    function moveHighlight(index){
      const choices=[...options.querySelectorAll('.sc-party-option')];
      if(!choices.length)return;
      highlight=(index+choices.length)%choices.length;
      choices.forEach((choice,i)=>{choice.classList.toggle('active',i===highlight);choice.setAttribute('aria-selected',i===highlight?'true':'false')});
      choices[highlight].scrollIntoView({block:'nearest'});
    }
    input.addEventListener('input',()=>{
      hidden.value='';
      input.setCustomValidity(input.value.trim()?'Choose a party from the list or clear the field.':'');
      render();
    });
    input.addEventListener('focus',render);
    input.addEventListener('blur',()=>setTimeout(close,150));
    input.addEventListener('keydown',event=>{
      if(['ArrowDown','ArrowUp','Enter','Escape'].includes(event.key)){event.preventDefault();event.stopPropagation()}
      if(event.key==='Escape'){close();return}
      if(event.key==='ArrowDown'){if(options.hidden)render();moveHighlight(highlight+1);return}
      if(event.key==='ArrowUp'){if(options.hidden)render();moveHighlight(highlight-1);return}
      // Empty box + Enter: nothing is picked, the page moves on to the next field.
      if(event.key==='Enter'&&highlight<0&&!input.value.trim()){close();return}
      if(event.key==='Enter'&&!options.hidden&&matches.length)select(matches[highlight>=0?highlight:0]);
    });
    return {
      setSelected(party){
        if(party)select(party);
        else{input.value='';hidden.value='';input.setCustomValidity('');close()}
      },
    };
  }
  const supplierAutocomplete=setupPartySearch(supplierSearch,supplierId,supplierOptions,suppliers);
  const brokerAutocomplete=setupPartySearch(brokerSearch,brokerId,brokerOptions,brokers);
  brokerSearch.addBroker=broker=>{rememberParty(broker);brokerAutocomplete.setSelected(broker);form.dataset.dirty='true'};
  supplierSearch.addParty=supplier=>{rememberParty(supplier);supplierAutocomplete.setSelected(supplier);form.dataset.dirty='true'};
  const oldSupplier=suppliers.find(party=>String(party.id)===String(supplierId.value));
  const oldBroker=brokers.find(party=>String(party.id)===String(brokerId.value));
  if(oldSupplier)supplierAutocomplete.setSelected(oldSupplier);
  if(oldBroker)brokerAutocomplete.setSelected(oldBroker);
  window.purchaseContractParties={
    clear(){supplierAutocomplete.setSelected(null);brokerAutocomplete.setSelected(null)},
    load(entry){
      supplierAutocomplete.setSelected(suppliers.find(party=>String(party.id)===String(entry.party_id))||null);
      brokerAutocomplete.setSelected(brokers.find(party=>String(party.id)===String(entry.broker_id))||null);
    },
  };
  window.addEventListener('storage',event=>{
    if(event.key!=='{{ app(App\Demo\DemoSite::class)->browserKey('fm-party-updated') }}'||!event.newValue)return;
    let party;
    try{party=JSON.parse(event.newValue)}catch{return}
    const list=party.type==='Supplier'?suppliers:party.type==='Broker'?brokers:null;
    const autocomplete=party.type==='Supplier'?supplierAutocomplete:party.type==='Broker'?brokerAutocomplete:null;
    if(!list||!autocomplete||list.some(item=>String(item.id)===String(party.id)))return;
    rememberParty(party);autocomplete.setSelected(party);
  });
  form.addEventListener('submit',event=>{
    supplierSearch.setCustomValidity(!supplierId.value?'Choose a supplier from the list.':'');
    brokerSearch.setCustomValidity(brokerSearch.value.trim()&&!brokerId.value?'Choose a broker from the list or clear the field.':'');
    const invalid=[supplierSearch,brokerSearch].find(input=>!input.checkValidity());
    if(invalid){event.preventDefault();invalid.reportValidity()}
  });
})();
</script>
