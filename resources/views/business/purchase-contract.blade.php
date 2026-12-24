<style>
.pc-workspace{--pc-ink:#14243b;--pc-muted:#73839a;--pc-line:#e5ebf2;--pc-teal:#087f78;color:var(--pc-ink)}
.pc-overview{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:14px;margin:0 0 22px}
.pc-metric{padding:17px 20px;background:#fff;border:1px solid var(--pc-line);border-radius:14px;box-shadow:0 4px 16px #15253b08}
.pc-metric span{display:block;color:var(--pc-muted);font-size:12px;font-weight:650;letter-spacing:.02em}
.pc-metric strong{display:block;margin-top:7px;font-size:22px;letter-spacing:-.03em;color:var(--pc-ink)}
.pc-metric:first-child{border-top:3px solid #0f8b83}.pc-metric:nth-child(2){border-top:3px solid #6478d8}.pc-metric:nth-child(3){border-top:3px solid #d79832}
.pc-entry{overflow:hidden;background:#fff;border:1px solid var(--pc-line);border-radius:16px;box-shadow:0 8px 28px #15253b0a;margin-bottom:22px}
.pc-entry-head{display:flex;align-items:center;justify-content:space-between;gap:16px;padding:21px 25px;background:linear-gradient(110deg,#f4fbfa,#fff 65%);border-bottom:1px solid var(--pc-line)}
.pc-entry-head h2,.pc-list-head h2{margin:0;font-size:16px;font-weight:750;letter-spacing:-.02em}
.pc-entry-head p,.pc-list-head p{margin:5px 0 0;color:var(--pc-muted);font-size:12px}
.pc-entry-body{padding:24px 26px}
.pc-section-label{grid-column:1/-1;margin:2px 0 -3px;padding-bottom:9px;border-bottom:1px solid #edf1f5;color:#607188;font-size:10px;font-weight:800;letter-spacing:.11em;text-transform:uppercase}
.pc-entry .bp-form-grid{grid-template-columns:repeat(4,minmax(0,1fr));gap:17px 20px}
.pc-entry .bp-field label{font-size:10px;color:#617187;letter-spacing:.07em}
.pc-entry .bp-input,.pc-entry .bp-select{height:43px;border:1px solid #dce4ed;border-radius:9px;background:#fff;font-size:13px}
.pc-entry .bp-input:focus,.pc-entry .bp-select:focus{border-color:#15968e;box-shadow:0 0 0 3px #15968e1c}
.pc-autocomplete{position:relative}
.pc-options{position:absolute;z-index:20;top:calc(100% + 4px);left:0;right:0;max-height:220px;overflow-y:auto;padding:5px;border:1px solid #d7e1e9;border-radius:9px;background:#fff;box-shadow:0 10px 28px #15253b24}
.pc-options[hidden]{display:none}
.pc-option{display:block;width:100%;padding:9px 10px;border:0;border-radius:7px;background:#fff;color:#24374d;text-align:left;font-size:12px;cursor:pointer}
.pc-option:hover,.pc-option.active{background:#edf8f6;color:#087f78}
.pc-option strong,.pc-option small{display:block}
.pc-option small{margin-top:3px;color:#718096;font-size:10px}
.pc-option-empty{padding:10px;color:#8a98a9;font-size:11px;text-align:center}
.pc-party-link{display:flex;align-items:center;justify-content:center;height:43px;border:1px dashed #afc9c7;border-radius:9px;color:#087f78;background:#f7fcfb;text-decoration:none;font-size:12px;font-weight:700}
.pc-party-link:hover{background:#eaf8f6;border-color:#087f78}
.pc-amount-wrap{position:relative}.pc-amount-wrap:before{position:absolute;left:12px;top:50%;transform:translateY(-50%);content:'Rs';font-size:12px;color:#728197}.pc-amount-wrap input{padding-left:36px!important;font-weight:700;background:#f7f9fc!important}
.pc-entry .bp-actions{align-items:center;margin-top:22px;padding-top:19px;border-top:1px solid #edf1f5}
.pc-entry .bp-btn{height:41px;border-radius:9px}.pc-entry .bp-btn.primary{background:#087f78;border-color:#087f78;color:#fff}.pc-entry .bp-btn.primary:hover{background:#066d67}
.pc-entry .bp-hint{margin:14px 0 0;padding:0;background:none;font-size:11px}
.pc-list{overflow:hidden;background:#fff;border:1px solid var(--pc-line);border-radius:16px;box-shadow:0 8px 28px #15253b0a}
.pc-list-head{display:flex;align-items:center;justify-content:space-between;gap:18px;padding:19px 24px;border-bottom:1px solid var(--pc-line)}
.pc-search{display:flex;gap:8px}.pc-search input{width:min(310px,32vw);height:41px;padding:0 12px;border:1px solid #dce4ed;border-radius:9px;font-size:13px}.pc-search input:focus{outline:none;border-color:#15968e;box-shadow:0 0 0 3px #15968e1c}.pc-search .bp-btn{height:41px;border-radius:9px}
.pc-table-scroll{overflow:auto}.pc-table{width:100%;min-width:1050px;border-collapse:collapse;font-size:13px;white-space:nowrap}.pc-table th{padding:12px 16px;background:#f7f9fc;color:#8190a5;text-align:left;font-size:10px;font-weight:800;letter-spacing:.08em;text-transform:uppercase;border-bottom:1px solid var(--pc-line)}.pc-table td{padding:14px 16px;border-bottom:1px solid #edf1f5;color:#35445a}.pc-table tbody tr:hover{background:#f8fbff}.pc-table tbody tr:last-child td{border-bottom:0}.pc-table .pc-contract-no{font-weight:750;color:#1b3453}.pc-table .pc-qty,.pc-table .pc-money{text-align:right;font-variant-numeric:tabular-nums}.pc-table .pc-amount{font-weight:700;color:#263950}.pc-table .pc-supplier{font-weight:600}.pc-actions{display:flex;justify-content:flex-end;gap:7px}.pc-actions .bp-rowbtn{padding:6px 10px;border:1px solid #bce7e3;border-radius:7px;background:#f0fbf9;color:#087f78;text-decoration:none}.pc-actions .bp-rowbtn.danger{border-color:#f5cccc;background:#fff8f8;color:#c43d42}.pc-empty{text-align:center;padding:48px 20px;color:#8492a5}.pc-empty strong{display:block;margin-bottom:5px;color:#334155;font-size:14px}.pc-empty span{font-size:12px}
@media(max-width:900px){.pc-entry .bp-form-grid{grid-template-columns:repeat(2,minmax(0,1fr))}.pc-overview{gap:10px}.pc-metric{padding:14px}}
@media(max-width:600px){.pc-overview{grid-template-columns:1fr}.pc-list-head{align-items:flex-start;flex-direction:column}.pc-search{width:100%}.pc-search input{width:auto;flex:1;min-width:0}.pc-entry-body{padding:18px}.pc-entry-head{padding:18px}.pc-entry .bp-form-grid{grid-template-columns:1fr}.pc-entry .bp-form-grid .span2,.pc-entry .bp-form-grid .span3,.pc-entry .bp-form-grid .span4{grid-column:auto}}
/* Refined visual layer */
.pc-workspace{padding:4px 0 26px}
.pc-overview{gap:18px;margin-bottom:25px}
.pc-metric{position:relative;isolation:isolate;min-height:112px;padding:20px 22px 18px 72px;border:1px solid #e5ebf2;border-top:1px solid #e5ebf2;border-radius:17px;box-shadow:0 7px 22px #1a2b430a;transition:transform .18s,box-shadow .18s}
.pc-metric:hover{transform:translateY(-2px);box-shadow:0 12px 26px #1a2b4314}
.pc-metric:before{position:absolute;left:20px;top:22px;display:grid;place-items:center;width:38px;height:38px;border-radius:12px;background:#dff5f2;color:#087f78;font-size:15px;font-weight:850}
.pc-metric:first-child:before{content:'PC';background:#ddf4f1;color:#087f78}
.pc-metric:nth-child(2):before{content:'KG';background:#e9edff;color:#5869c7}
.pc-metric:nth-child(3):before{content:'Rs';background:#fff0d9;color:#a6640a}
.pc-metric span{font-size:11px;font-weight:750;letter-spacing:.08em;text-transform:uppercase}
.pc-metric strong{margin-top:10px;font-size:25px;line-height:1.1}
.pc-entry{border-color:#dce6ed;box-shadow:0 14px 34px #1b30490d}
.pc-entry-head{position:relative;min-height:86px;padding:20px 27px 20px 32px;color:white;background:linear-gradient(112deg,#102b46 0%,#14465a 53%,#087f78 100%);border:0}
.pc-entry-head:before{content:'';position:absolute;left:0;top:0;bottom:0;width:5px;background:#8cf0df}
.pc-entry-head h2{font-size:18px;color:#fff}.pc-entry-head p{color:#c2d6df;font-size:12.5px}
.pc-entry-head .nav-drop-shortcut{padding:7px 11px;border:1px solid #ffffff40;border-radius:8px;background:#ffffff12;color:white;font-size:11px;font-weight:700}
.pc-entry-body{padding:27px 30px 22px}
.pc-section-label{margin-top:4px;padding:0 0 10px 10px;border:0;border-left:3px solid #0f9a8e;color:#2c4759;font-size:10px;letter-spacing:.14em}
.pc-entry .bp-field label{color:#52677b;font-size:10px}
.pc-entry .bp-input,.pc-entry .bp-select{height:46px;border-color:#d9e2eb;border-radius:10px;box-shadow:inset 0 1px 2px #14243b05}
.pc-entry .bp-input::placeholder{color:#a1adba}
.pc-party-link{height:46px;border-style:solid;border-color:#c8e5e1;background:linear-gradient(120deg,#f0fbf8,#fff);transition:.15s}
.pc-entry .bp-actions{margin-top:25px;padding-top:20px}
.pc-entry .bp-btn.primary{min-width:146px;box-shadow:0 5px 12px #087f7830}
.pc-entry .bp-btn:not(.primary):not(.danger){border-color:#d8e0e9;background:#fff}
.pc-entry .bp-hint{color:#8090a0}
.pc-list{border-color:#dfe7ee;box-shadow:0 14px 34px #1b30490b}
.pc-list-head{min-height:86px;padding:19px 25px 19px 28px;background:linear-gradient(105deg,#fff,#f8fbfd)}
.pc-list-head h2{font-size:17px;color:#18314b}
.pc-count{display:inline-flex;align-items:center;margin-left:4px;padding:4px 8px;border-radius:7px;background:#eaf3f5;color:#476779;font-size:10px;font-weight:750;vertical-align:middle}
.pc-list-head p{font-size:12px}
.pc-search input{width:min(340px,32vw);height:43px;border-radius:10px;background:#fff}
.pc-search .bp-btn{height:43px;border-radius:10px;background:#142f49;color:white;border-color:#142f49}
.pc-search .bp-btn:hover{background:#1c4961}
.pc-table{font-size:13px}
.pc-table th{position:sticky;top:0;padding:13px 16px;background:#f2f6f8;color:#6e8194;font-size:10px;letter-spacing:.1em}
.pc-table td{padding:15px 16px;line-height:1.35}
.pc-table tbody tr:nth-child(even){background:#fbfcfd}
.pc-table tbody tr:hover{background:#f0faf8}
.pc-table .pc-contract-no{color:#087f78}
.pc-table .pc-supplier{color:#263c53}
.pc-actions .bp-rowbtn{min-width:48px;text-align:center;transition:.15s}
.pc-actions .bp-rowbtn:hover{background:#dcf5f1}
.pc-actions .bp-rowbtn.danger:hover{background:#ffebeb}
@media(max-width:900px){.pc-entry-body{padding:22px}.pc-overview{gap:10px}.pc-metric{padding-left:62px}.pc-metric:before{left:14px}}
@media(max-width:600px){.pc-overview{gap:9px}.pc-metric{min-height:84px;padding:14px 16px 14px 58px}.pc-metric:before{top:17px;left:12px;width:34px;height:34px}.pc-metric strong{font-size:21px}.pc-entry-head{align-items:flex-start}.pc-entry-body{padding:18px}.pc-list-head{padding:18px}.pc-search{display:grid;grid-template-columns:1fr auto}}
.pc-contract-grid{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:15px;padding:18px;background:#f6f8fb}
.pc-contract-card{position:relative;overflow:hidden;padding:20px 21px 17px;border:1px solid #e3eaf1;border-radius:15px;background:#fff;box-shadow:0 4px 15px #20365108;transition:transform .16s,box-shadow .16s,border-color .16s}
.pc-contract-card:hover{transform:translateY(-2px);border-color:#bbdedb;box-shadow:0 12px 25px #20365112}
.pc-contract-card:before{position:absolute;inset:0 auto 0 0;width:4px;background:linear-gradient(#0b8f84,#8be0d3);content:''}
.pc-card-top{display:flex;align-items:flex-start;justify-content:space-between;gap:12px;padding-left:5px}
.pc-card-id{display:inline-flex;align-items:center;min-height:28px;padding:0 9px;border-radius:7px;background:#e9f7f5;color:#087f78;font-size:11px;font-weight:800;letter-spacing:.02em}
.pc-card-date{padding-top:6px;color:#8391a3;font-size:11px;font-weight:600}
.pc-card-description{min-height:42px;margin:15px 0 14px;padding-left:5px;color:#1b2d43;font-size:15px;font-weight:750;line-height:1.4;letter-spacing:-.015em;white-space:normal}
.pc-card-parties{display:grid;grid-template-columns:minmax(0,1.5fr) minmax(0,1fr);gap:10px;padding:12px 13px;border:1px solid #edf1f5;border-radius:10px;background:#fafbfd}
.pc-party-item{min-width:0}.pc-party-item span{display:block;margin-bottom:5px;color:#8795a7;font-size:9px;font-weight:800;letter-spacing:.09em;text-transform:uppercase}.pc-party-item strong{display:block;overflow:hidden;color:#35465b;font-size:11px;font-weight:700;text-overflow:ellipsis;white-space:nowrap}
.pc-card-metrics{display:grid;grid-template-columns:.8fr .9fr 1.3fr;gap:8px;margin-top:13px;padding-left:5px}
.pc-card-metric span{display:block;margin-bottom:5px;color:#8290a2;font-size:9px;font-weight:750;letter-spacing:.07em;text-transform:uppercase}.pc-card-metric strong{display:block;color:#34445a;font-size:12px;font-variant-numeric:tabular-nums;white-space:nowrap}.pc-card-metric.total strong{color:#142e48;font-size:14px}
.pc-card-bottom{display:flex;align-items:center;justify-content:space-between;gap:10px;margin-top:15px;padding:13px 0 0 5px;border-top:1px solid #edf1f5}.pc-card-bottom small{color:#9aa6b5;font-size:10px}.pc-actions{gap:7px}.pc-actions .bp-rowbtn{min-width:58px;padding:7px 10px;border-radius:8px;font-size:11px;font-weight:750}.pc-actions .bp-rowbtn.danger{color:#bf454a}
.pc-register-empty{grid-column:1/-1;display:grid;justify-items:center;padding:52px 18px;border:1px dashed #d5dfe8;border-radius:13px;background:#fff;text-align:center}.pc-empty-mark{display:grid;place-items:center;width:48px;height:48px;margin-bottom:12px;border-radius:15px;background:#eaf7f5;color:#087f78;font-size:20px;font-weight:800}.pc-register-empty strong{color:#25394f;font-size:15px}.pc-register-empty span{margin-top:5px;color:#8997a8;font-size:12px}
@media(max-width:1050px){.pc-contract-grid{grid-template-columns:1fr}}
@media(max-width:600px){.pc-contract-grid{padding:11px;gap:11px}.pc-contract-card{padding:17px 15px}.pc-card-parties{grid-template-columns:1fr}.pc-card-metric strong{font-size:11px}.pc-card-metric.total strong{font-size:12px}}
</style>

@php
  $contractCount = $entries->count();
  $contractBags = (float) $entries->sum('quantity');
  $contractValue = (float) $entries->sum('amount');
@endphp
<div class="pc-workspace">
  <section class="pc-overview" aria-label="Purchase contract summary">
    <div class="pc-metric"><span>Saved Contracts</span><strong>{{ number_format($contractCount) }}</strong></div>
    <div class="pc-metric"><span>Total Contract Bags</span><strong>{{ rtrim(rtrim(number_format($contractBags,3),'0'),'.') }}</strong></div>
    <div class="pc-metric"><span>Total Contract Value</span><strong>Rs {{ number_format($contractValue,2) }}</strong></div>
  </section>

  <section class="pc-entry" aria-labelledby="pc-entry-title">
    <header class="pc-entry-head"><div><h2 id="pc-entry-title">New purchase agreement</h2><p>Set the supplier, yarn quantity, and agreed rate for this contract.</p></div><span class="nav-drop-shortcut">Alt+{{ $shortcut }}</span></header>
    <div class="pc-entry-body">
      <form id="entry-form" method="post" action="{{ route('business.store',$pageKey) }}">
        @csrf
        <input type="hidden" id="method-field" name="_method" value="POST">
        <input type="hidden" name="entry_type" value="Purchase Contract">
        <div class="bp-form-grid">
          <div class="pc-section-label">Contract details</div>
          <div class="bp-field"><label for="entry_date">Contract Date *</label><input class="bp-input" id="entry_date" name="entry_date" type="date" required value="{{ old('entry_date',now()->toDateString()) }}"></div>
          <div class="bp-field"><label for="reference">Contract Number</label><input class="bp-input" id="reference" name="reference" maxlength="100" required readonly value="{{ old('reference',$suggestedVoucherNumber) }}" placeholder="Generated automatically"></div>
          @php($oldSupplier=$suppliers->firstWhere('id',(int) old('party_id')))
          @php($oldBroker=$brokers->firstWhere('id',(int) old('broker_id')))
          <div class="bp-field pc-autocomplete"><label for="supplier-search">Supplier *</label><input class="bp-input" id="supplier-search" role="combobox" aria-autocomplete="list" aria-controls="supplier-options" aria-expanded="false" required value="{{ $oldSupplier?->account_code ? $oldSupplier->account_code.' · '.$oldSupplier->name : $oldSupplier?->name }}" placeholder="Type supplier name or account code" autocomplete="off"><div class="pc-options" id="supplier-options" role="listbox" hidden></div><input type="hidden" id="party_id" name="party_id" value="{{ old('party_id') }}"></div>
          <div class="bp-field pc-autocomplete"><label for="broker-search">Broker</label><input class="bp-input" id="broker-search" role="combobox" aria-autocomplete="list" aria-controls="broker-options" aria-expanded="false" data-brokerage-shortcut data-brokerage-target="broker_id" value="{{ $oldBroker?->account_code ? $oldBroker->account_code.' · '.$oldBroker->name : $oldBroker?->name }}" placeholder="Broker name, code, or b.Ali" autocomplete="off"><div class="pc-options" id="broker-options" role="listbox" hidden></div><input type="hidden" id="broker_id" name="broker_id" value="{{ old('broker_id') }}"></div>
          <div class="bp-field"><label>Supplier records</label><a class="pc-party-link" href="{{ route('parties.index',['type'=>'Supplier']) }}" target="_blank" rel="noopener">+ Add or view suppliers</a></div>

          <div class="pc-section-label">Yarn and pricing</div>
          <div class="bp-field span2"><label for="description">Contract Description *</label><input class="bp-input" id="description" name="description" maxlength="200" required value="{{ old('description') }}" placeholder="Yarn type, quality, or purchase terms"></div>
          <div class="bp-field"><label for="yarn_type">Yarn Quality</label><input class="bp-input" id="yarn_type" name="yarn_type" maxlength="100" data-yarn-quality-name value="{{ old('yarn_type') }}" placeholder="e.g. 30/1 Cotton"></div>
          <div class="bp-field"><label for="quality_code">Yarn SKU</label><input class="bp-input" id="quality_code" name="quality_code" inputmode="numeric" pattern="[0-9]{4}" maxlength="4" data-yarn-quality-sku value="{{ old('quality_code') }}" placeholder="Auto from quality"></div>
          <div class="bp-field"><label for="quantity">Contract Bags *</label><input class="bp-input" id="quantity" name="quantity" type="number" step="1" min="1" inputmode="numeric" data-whole-number required value="{{ old('quantity') }}" placeholder="Whole bags"></div>
          <div class="bp-field"><label for="unit_price">Rate per Bag (Rs) *</label><input class="bp-input" id="unit_price" name="unit_price" type="number" step="0.01" min="0.01" inputmode="decimal" data-money required value="{{ old('unit_price') }}" placeholder="Enter rate"></div>
          <div class="bp-field"><label for="amount">Contract Amount</label><div class="pc-amount-wrap"><input class="bp-input" id="amount" name="amount" type="number" step="0.01" min="0" readonly value="{{ old('amount') }}" placeholder="Auto-calculated"></div></div>
          <div class="bp-field span2"><label for="notes">Notes / Terms</label><input class="bp-input" id="notes" name="notes" maxlength="2000" value="{{ old('notes') }}" placeholder="Optional delivery or payment terms"></div>
        </div>

        <script>
        (()=>{
          const form=document.getElementById('entry-form');
          const suppliers=@json($suppliers->map(fn($supplier)=>['id'=>$supplier->id,'code'=>$supplier->account_code,'name'=>$supplier->name])->values());
          const brokers=@json($brokers->map(fn($broker)=>['id'=>$broker->id,'code'=>$broker->account_code,'name'=>$broker->name])->values());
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
            const label=normalize(`${party.code||''} ${party.name}`),normalizedQuery=normalize(query);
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
          function setupPartySearch(input,hidden,options,items,type){
            let matches=[],highlight=-1;
            const label=party=>party.code?`${party.code} · ${party.name}`:party.name;
            function close(){options.hidden=true;input.setAttribute('aria-expanded','false');highlight=-1}
            function select(party){
              input.value=label(party);hidden.value=party.id;input.setCustomValidity('');close();
            }
            function render(){
              const query=normalize(input.value);
              matches=items.map(party=>({party,score:score(party,query)})).filter(result=>result.score>0).sort((a,b)=>b.score-a.score||a.party.name.localeCompare(b.party.name)).map(result=>result.party);
              highlight=-1;
              options.innerHTML=matches.length
                ? matches.map((party,index)=>`<button type="button" class="pc-option" role="option" aria-selected="false" data-index="${index}"><strong>${esc(party.name)}</strong><small>${esc(party.code||`Account ${party.id}`)}</small></button>`).join('')
                : `<div class="pc-option-empty">No matching ${type.toLowerCase()} found</div>`;
              options.hidden=false;input.setAttribute('aria-expanded','true');
              options.querySelectorAll('.pc-option').forEach(option=>{
                option.addEventListener('mousedown',event=>event.preventDefault());
                option.addEventListener('click',()=>select(matches[Number(option.dataset.index)]));
              });
            }
            function moveHighlight(index){
              const choices=[...options.querySelectorAll('.pc-option')];
              if(!choices.length)return;
              highlight=(index+choices.length)%choices.length;
              choices.forEach((choice,i)=>{choice.classList.toggle('active',i===highlight);choice.setAttribute('aria-selected',i===highlight?'true':'false')});
              choices[highlight].scrollIntoView({block:'nearest'});
            }
            input.addEventListener('input',()=>{
              hidden.value='';
              input.setCustomValidity(input.value.trim()?`Choose a ${type.toLowerCase()} from the list or clear the field.`:'');
              render();
            });
            input.addEventListener('focus',render);
            input.addEventListener('blur',()=>setTimeout(close,150));
            input.addEventListener('keydown',event=>{
              if(['ArrowDown','ArrowUp','Enter','Escape'].includes(event.key)){event.preventDefault();event.stopPropagation()}
              if(event.key==='Escape'){close();return}
              if(event.key==='ArrowDown'){if(options.hidden)render();moveHighlight(highlight+1);return}
              if(event.key==='ArrowUp'){if(options.hidden)render();moveHighlight(highlight-1);return}
              if(event.key==='Enter'&&!options.hidden&&matches.length)select(matches[highlight>=0?highlight:0]);
            });
            return {
              setSelected(party){
                if(party)select(party);
                else{input.value='';hidden.value='';input.setCustomValidity('');close()}
              },
            };
          }
          const supplierAutocomplete=setupPartySearch(supplierSearch,supplierId,supplierOptions,suppliers,'Supplier');
          const brokerAutocomplete=setupPartySearch(brokerSearch,brokerId,brokerOptions,brokers,'Broker');
          brokerSearch.addBroker=broker=>{brokers.push(broker);brokerAutocomplete.setSelected(broker);form.dataset.dirty='true'};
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
            if(event.key!=='fm-party-updated'||!event.newValue)return;
            let party;
            try{party=JSON.parse(event.newValue)}catch{return}
            const list=party.type==='Supplier'?suppliers:party.type==='Broker'?brokers:null;
            const autocomplete=party.type==='Supplier'?supplierAutocomplete:party.type==='Broker'?brokerAutocomplete:null;
            if(!list||!autocomplete||list.some(item=>String(item.id)===String(party.id)))return;
            list.push(party);autocomplete.setSelected(party);
          });
          form.addEventListener('submit',event=>{
            supplierSearch.setCustomValidity(!supplierId.value?'Choose a supplier from the list.':'');
            brokerSearch.setCustomValidity(brokerSearch.value.trim()&&!brokerId.value?'Choose a broker from the list or clear the field.':'');
            const invalid=[supplierSearch,brokerSearch].find(input=>!input.checkValidity());
            if(invalid){event.preventDefault();invalid.reportValidity()}
          });
        })();
        </script>
        <div class="bp-actions"><button class="bp-btn primary" id="save-button">Save Contract</button><button class="bp-btn" type="button" id="new-button">New Contract</button><button class="bp-btn danger" type="button" id="delete-button" hidden>Delete Contract</button></div>
      </form>
      <x-yarn-quality-lookup :qualities="$yarnQualities" />
      <x-entry-history :entries="$entries" />
      <x-brokerage-shortcut :brokers="$brokers" />
      <form method="post" id="delete-form" hidden>@csrf @method('DELETE')</form>
      <p class="bp-hint">Enter moves to the next field. Enter on the last field saves. Esc leaves the field, then returns to the dashboard.</p>
    </div>
  </section>

  <section class="pc-list" aria-labelledby="pc-list-title">
    <header class="pc-list-head"><div><h2 id="pc-list-title">Purchase contract register <span class="pc-count">{{ $contractCount }} records</span></h2><p>Find an agreement and review its supplier, quantity, and value.</p></div><form class="pc-search" method="get"><input name="search" type="search" placeholder="Search number, supplier, or yarn" value="{{ request('search') }}" aria-label="Search purchase contracts"><button class="bp-btn" type="submit">Search</button></form></header>
    <div class="pc-contract-grid">
      @forelse($entries as $entry)
      @php($supplier = $parties->firstWhere('id',$entry->party_id))
      @php($broker = $parties->firstWhere('id',$entry->broker_id))
      <article class="pc-contract-card">
        <div class="pc-card-top"><span class="pc-card-id">{{ $entry->reference ?: 'Purchase contract' }}</span><time class="pc-card-date" datetime="{{ $entry->entry_date->toDateString() }}">{{ $entry->entry_date->format('d M Y') }}</time></div>
        <h3 class="pc-card-description">{{ $entry->description ?: ($entry->yarn_type ?: 'Purchase agreement') }}</h3>
        @if($entry->yarn_type || $entry->quality_code)<p class="pc-card-description">Yarn Quality / SKU: {{ $entry->yarn_type ?: '—' }} · {{ $entry->quality_code ?: 'No SKU' }}</p>@endif
        <div class="pc-card-parties"><div class="pc-party-item"><span>Supplier</span><strong title="{{ $supplier?->name ?: 'Supplier not set' }}">{{ $supplier?->name ?: 'Supplier not set' }}</strong></div><div class="pc-party-item"><span>Broker</span><strong title="{{ $broker?->name ?: 'Direct purchase' }}">{{ $broker?->name ?: 'Direct purchase' }}</strong></div></div>
        <div class="pc-card-metrics"><div class="pc-card-metric"><span>Contract bags</span><strong>{{ rtrim(rtrim(number_format((float)$entry->quantity,3),'0'),'.') }}</strong></div><div class="pc-card-metric"><span>Rate / bag</span><strong>Rs {{ number_format((float)$entry->unit_price,2) }}</strong></div><div class="pc-card-metric total"><span>Contract value</span><strong>Rs {{ number_format((float)$entry->amount,2) }}</strong></div></div>
        <footer class="pc-card-bottom"><small>Supplier commitment</small><div class="pc-actions"><button type="button" class="bp-rowbtn edit-entry" data-entry='@json($entry)'>Edit</button><button type="button" class="bp-rowbtn danger delete-entry" data-id="{{ $entry->id }}">Delete</button></div></footer>
      </article>
      @empty
      <div class="pc-register-empty"><div class="pc-empty-mark">PC</div><strong>No purchase contracts found</strong><span>Save one above, or change the search to view existing agreements.</span></div>
      @endforelse
    </div>
  </section>
</div>
