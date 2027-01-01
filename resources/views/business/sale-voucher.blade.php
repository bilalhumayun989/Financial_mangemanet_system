<style>
/* ===== SALE VOUCHER ===== */

.sv-panel{background:#fff;border:1px solid var(--line);border-radius:14px;overflow:hidden;box-shadow:0 4px 16px rgba(31,68,121,.07);margin-bottom:20px}
.sv-head{padding:20px 26px;background:linear-gradient(135deg,var(--surface) 0%,var(--tint) 100%);border-bottom:1px solid var(--line)}
.sv-head-row{display:flex;justify-content:space-between;align-items:center;gap:12px;margin-bottom:18px}
.sv-title{font-size:19px;font-weight:800;letter-spacing:.3px;color:var(--ink);display:flex;align-items:center;gap:10px}
.sv-title::before{content:'';display:block;width:4px;height:22px;background:var(--accent);border-radius:2px}

.sv-field{display:flex;flex-direction:column;gap:4px}
.sv-field label{font-size:10.5px;font-weight:700;text-transform:uppercase;letter-spacing:.4px;color:var(--muted)}
.sv-field input,.sv-field select{width:100%;height:38px;padding:0 10px;border:1px solid var(--line-strong);border-radius:7px;background:#fff;color:var(--ink);font-size:12.5px;transition:all .15s}
.sv-field input:focus,.sv-field select:focus{outline:none;border-color:var(--accent);box-shadow:0 0 0 3px var(--glow)}
.sv-field input[readonly]{background:var(--surface);color:var(--muted)}
.sv-autocomplete{position:relative}
.sv-options{position:absolute;z-index:20;top:calc(100% + 4px);left:0;right:0;max-height:220px;overflow-y:auto;padding:5px;border:1px solid var(--line-strong);border-radius:8px;background:#fff;box-shadow:0 10px 28px rgba(31,68,121,.16)}
.sv-options[hidden]{display:none}
.sv-option{display:block;width:100%;padding:9px 10px;border:0;border-radius:6px;background:#fff;color:var(--ink);text-align:left;font-size:12.5px;cursor:pointer}
.sv-option:hover,.sv-option.active{background:var(--tint);color:var(--strong)}
.sv-option strong{display:block;font-size:12.5px}
.sv-option small{display:block;margin-top:2px;color:var(--muted);font-size:11px}
.sv-empty{padding:10px;color:var(--faint);font-size:12px;text-align:center}

.sv-body{padding:18px 26px;background:var(--surface)}
/* Line header */

.sv-lifted-row{display:flex;align-items:center;gap:8px;padding:10px 4px;font-size:12.5px;color:var(--text)}
.sv-lifted-row input{width:17px;height:17px;accent-color:var(--accent)}
.sv-total-box{padding:12px 16px;background:var(--strong);color:#fff;border-radius:9px;border-left:3px solid var(--accent)}
.sv-total-box .label{font-size:10px;font-weight:600;text-transform:uppercase;letter-spacing:.5px;color:var(--on-strong)}
.sv-total-box .amount{font-size:20px;font-weight:800;margin-top:5px}
.sv-contract-bags{margin-top:12px;padding:9px 13px;border:1px solid var(--line-strong);border-radius:8px;background:var(--tint);color:var(--strong);font-size:12.5px;line-height:1.6}
.sv-contract-bags.over{border-color:#fca5a5;background:#fef2f2;color:#991b1b}
.sv-contract-bags[hidden]{display:none}
.sv-tax-note{margin-top:4px;color:var(--line-strong);font-size:11.5px}

.sv-actions{display:flex;gap:9px;margin-top:16px;flex-wrap:wrap}
.sv-btn{height:40px;padding:0 18px;border:1px solid var(--line-strong);border-radius:8px;background:#fff;color:var(--ink);font-size:13px;font-weight:600;cursor:pointer;transition:all .15s;white-space:nowrap}
.sv-btn:hover{background:var(--surface);border-color:var(--accent)}
.sv-btn:focus-visible{outline:2px solid var(--accent);outline-offset:2px}
.sv-btn.primary{background:var(--strong);color:var(--on-strong);border-color:var(--strong)}
.sv-btn.primary:hover{background:var(--deep)}
.sv-btn.danger{color:#dc2626;border-color:#fca5a5}

/* Ledger section */
.sv-ledger{background:#fff;border:1px solid var(--line);border-radius:14px;overflow:hidden;box-shadow:0 2px 8px rgba(31,68,121,.04)}
.sv-ledger-header{padding:16px 22px;border-bottom:1px solid var(--line-soft);display:flex;align-items:center;justify-content:space-between;gap:12px;flex-wrap:wrap}
.sv-ledger-title{font-size:14px;font-weight:700;color:var(--ink)}
.sv-table-scroll{overflow:auto}
.sv-table{width:100%;border-collapse:collapse;font-size:12px;white-space:nowrap}
.sv-table th{padding:9px 13px;background:var(--surface);color:var(--faint);font-size:10px;font-weight:700;text-transform:uppercase;letter-spacing:.5px;border-bottom:1px solid var(--line-soft);text-align:left}
.sv-table td{padding:10px 13px;border-bottom:1px solid var(--line-soft);color:var(--text)}
.sv-table tbody tr:hover{background:var(--surface)}
.sv-table .empty-row td{text-align:center;padding:28px;color:var(--faint);font-style:italic}
.sv-rowbtn{border:0;background:transparent;color:var(--strong);font-size:12px;font-weight:600;cursor:pointer;text-decoration:underline;padding:0}
.sv-rowbtn.del{color:#dc2626}
.sv-print-sheet{display:none}
@media print{
  @page{size:A4 portrait;margin:12mm}
  body *{visibility:hidden!important}
  .bp-wrap[data-page-key] #sv-ledger{display:none!important}
  #sale-print-sheet,#sale-print-sheet *{visibility:visible!important}
  #sale-print-sheet{display:block!important;position:absolute!important;top:0;left:0;width:100%;padding:0;margin:0;background:#fff;color:#454545;font-family:Arial,sans-serif}
  .sv-print-copy{min-height:125mm;page-break-inside:avoid;position:relative}
  .sv-print-copy+.sv-print-copy{break-before:page}
  .sv-print-heading{text-align:center;font-size:19pt;font-weight:400;margin:2mm 0 7mm}
  .sv-print-heading small{font-size:11pt}
  .sv-print-grid{display:grid;grid-template-columns:repeat(6,minmax(0,1fr));gap:5mm 5mm;font-size:11pt}
  .sv-print-item{display:flex;align-items:baseline;gap:9px;min-width:0;min-height:8mm}
  .sv-print-item b{flex:none;font-size:10pt;font-weight:500;white-space:nowrap}
  .sv-print-item span{white-space:pre-line;flex:1;min-width:15mm;min-height:7mm;padding:0 3px 2px;border-bottom:1px solid #d1d5db;overflow-wrap:anywhere}
  .sv-print-item span span{padding:0;border:0}
  .sv-print-do{grid-column:1/3}.sv-print-date{grid-column:4/7}.sv-print-party,.sv-print-address,.sv-print-quality,.sv-print-remarks{grid-column:1/7}
  .sv-print-quantity{grid-column:1/4}.sv-print-half{grid-column:4/7}.sv-print-by{grid-column:1/4}
  .sv-print-words{grid-column:1/7;margin-top:-4mm;padding-left:38mm;font-size:10pt;letter-spacing:.35px}
  .sv-print-rate{grid-column:1/3}.sv-print-amount{grid-column:3/6}
  .sv-print-signatures{margin-top:14mm;display:flex;justify-content:space-around;font-size:10pt}
}

@media(max-width:620px){.sv-head-row{flex-direction:column;align-items:flex-start}.sv-head{padding:16px}.sv-body{padding:14px 16px}}
</style>

<div class="sv-panel">
  <form id="entry-form" method="post" action="{{ route('business.store',$pageKey) }}">
    @csrf
    <input type="hidden" id="method-field" name="_method" value="POST">

    <div class="sv-head">
      <div class="sv-head-row">
        <div class="sv-title">SALE VOUCHER (D.O.)</div>
      </div>
      <div class="fm-grid">
        <div class="sv-field"><label>Voucher #</label><input class="voucher-focus" id="voucher_number" name="voucher_number" maxlength="60" readonly value="{{ old('voucher_number', $suggestedVoucherNumber) }}"></div>
        <div class="sv-field"><label>D.O. # *</label><input class="voucher-focus" id="delivery_order_number" name="delivery_order_number" maxlength="60" required readonly value="{{ old('delivery_order_number', $suggestedDeliveryOrderNumber) }}"></div>
        <div class="sv-field"><label>Date *</label><input class="voucher-focus" id="entry_date" name="entry_date" type="date" required value="{{ old('entry_date',now()->toDateString()) }}"></div>
        @php($oldContract=$saleContracts->firstWhere('contract_number',old('contract_number')))
        @php($oldParty=$buyers->firstWhere('id',(int) old('party_id')))
        <div class="sv-field sv-autocomplete"><label for="buyer-search">Buyer / Party *</label><input class="voucher-focus" id="buyer-search" role="combobox" aria-autocomplete="list" aria-controls="buyer-options" aria-expanded="false" required value="{{ $oldParty?->account_code ? $oldParty->account_code.' · '.$oldParty->name : $oldParty?->name }}" placeholder="Buyer name" autocomplete="off"><div class="sv-options" id="buyer-options" role="listbox" hidden></div><input type="hidden" id="party_id" name="party_id" value="{{ old('party_id') }}"></div>
        <div class="sv-field sv-autocomplete"><label for="contract-search">Contract # (optional)</label><input class="voucher-focus" id="contract-search" role="combobox" aria-autocomplete="list" aria-controls="contract-options" aria-expanded="false" required value="{{ $oldContract ? $oldContract->contract_number.' · '.$oldContract->party?->name : '' }}" placeholder="Contract number" autocomplete="off"><div class="sv-options" id="contract-options" role="listbox" hidden></div><input type="hidden" id="contract_number" name="contract_number" value="{{ old('contract_number') }}"></div>
        @php($oldBroker=$brokers->firstWhere('id',(int) old('broker_id')))
        <div class="sv-field sv-autocomplete"><label for="broker-search">Broker (optional)</label><input class="voucher-focus" id="broker-search" role="combobox" aria-autocomplete="list" aria-controls="broker-options" aria-expanded="false" data-brokerage-shortcut data-brokerage-target="broker_id" value="{{ $oldBroker?->account_code ? $oldBroker->account_code.' · '.$oldBroker->name : $oldBroker?->name }}" placeholder="Broker name" autocomplete="off"><div class="sv-options" id="broker-options" role="listbox" hidden></div><input type="hidden" id="broker_id" name="broker_id" value="{{ old('broker_id') }}"></div>
        <div class="sv-field"><label for="brokerage">Brokerage (Rs / bag)</label><input class="voucher-focus" id="brokerage" name="brokerage" type="number" min="0" step="0.01" inputmode="decimal" data-money value="{{ old('brokerage') }}" placeholder="Optional"></div>
        <div class="sv-field sv-autocomplete"><label for="invoice_name">Invoice Name (party)</label><input class="voucher-focus" id="invoice_name" name="invoice_name" role="combobox" aria-autocomplete="list" aria-controls="invoice-name-options" aria-expanded="false" value="{{ old('invoice_name') }}" placeholder="Party name" autocomplete="off"><div class="sv-options" id="invoice-name-options" role="listbox" hidden></div><input type="hidden" id="invoice_party_id" name="invoice_party_id" value="{{ old('invoice_party_id') }}"></div>
        <div class="sv-field"><label for="inventory_number">Invoice Number</label><input class="voucher-focus" id="inventory_number" name="inventory_number" maxlength="60" value="{{ old('inventory_number') }}" placeholder="Invoice number"></div>
        <div class="sv-field sv-autocomplete"><label for="sold_to">Invoice Sold To (party)</label><input class="voucher-focus" id="sold_to" name="sold_to" role="combobox" aria-autocomplete="list" aria-controls="sold-to-options" aria-expanded="false" value="{{ old('sold_to') }}" placeholder="Party name" autocomplete="off"><div class="sv-options" id="sold-to-options" role="listbox" hidden></div><input type="hidden" id="sold_to_party_id" name="sold_to_party_id" value="{{ old('sold_to_party_id') }}"><small style="font-size:11px;color:var(--faint)">This party supplies: its khata is credited and the buyer's debited.</small></div>
        <div class="sv-field"><label for="due_date">Due Date (optional)</label><input class="voucher-focus" id="due_date" name="due_date" type="date" value="{{ old('due_date') }}"></div>
        <div class="sv-field"><label for="remarks">Remarks</label><textarea class="voucher-focus fm-grow" id="remarks" name="remarks" maxlength="2000" rows="1" placeholder="Printed on the D.O. below the address">{{ old('remarks') }}</textarea></div>
      </div>
      <div class="sv-contract-bags" id="credit-limit" role="status" hidden></div>
    </div>

    <div class="sv-body">
      <div class="fm-grid">
        <div class="sv-field w1"><label>Yarn SKU</label><input class="voucher-focus" id="quality_code" name="quality_code" inputmode="numeric" pattern="[0-9]{4}" maxlength="4" data-yarn-quality-sku value="{{ old('quality_code') }}" placeholder="SKU number"></div>
        <div class="sv-field"><label>Yarn Quality</label><input class="voucher-focus" id="yarn_type" name="yarn_type" maxlength="100" data-yarn-quality-name value="{{ old('yarn_type') }}" placeholder="Yarn quality name"></div>
        <div class="sv-field w1"><label>Qty (bags) *</label><input class="voucher-focus" id="quantity" name="quantity" type="number" step="1" min="1" inputmode="numeric" data-whole-number required value="{{ old('quantity') }}" placeholder="Bags"></div>
        <div class="sv-field w1"><label>Rate *</label><input class="voucher-focus calc" id="unit_price" name="unit_price" type="number" step="0.01" min="0" inputmode="decimal" data-money required value="{{ old('unit_price') }}" placeholder="Rate"></div>
        <div class="sv-field w1"><label for="tax_percent">Tax %</label><input class="voucher-focus calc" id="tax_percent" name="tax_percent" type="number" step="0.01" min="0" max="100" inputmode="decimal" data-money value="{{ old('tax_percent') }}" placeholder="Optional"></div>
        <div class="sv-field"><label>Amount</label><input id="amount" name="amount" type="number" readonly value=" placeholder="Auto"></div>
      </div>
      <div class="sv-contract-bags" id="contract-bags" role="status" hidden></div>

      <input type="hidden" id="description" name="description" value="{{ old('description') }}">
      <input type="hidden" id="entry_type" name="entry_type" value="Outward">
      <input type="hidden" id="reference" name="reference" value="">
      <input type="hidden" id="notes" name="notes" value="">

      <div class="fm-foot">
        <div class="sv-actions">
        <button class="sv-btn primary" id="save-button">Save Voucher</button>
        <button class="sv-btn" type="button" id="new-voucher-button">New</button>
        <button class="sv-btn danger" type="button" id="delete-button" hidden>Delete Voucher</button>
        </div>
        <div class="sv-total-box"><div class="label">Voucher Amount</div><div class="amount" id="total-text">—</div><div class="sv-tax-note" id="tax-text" hidden></div></div>
      </div>
      <p class="fm-note">Saved D.O.s go to the Day Book · post them there · confirm on the Dashboard · mark work complete after dispatch.</p>
    </div>
  </form>
  <x-yarn-quality-lookup :qualities="$yarnQualities" />
  <x-entry-history :entries="$entries" />
  @if(auth()->user()->hasAccess('parties', 'add'))<x-brokerage-shortcut :brokers="$brokers" />@endif
  @if(auth()->user()->hasAccess('parties', 'add'))<x-party-quick-add :fields="[['input'=>'buyer-search','hidden'=>'party_id','type'=>'Buyer'],['input'=>'broker-search','hidden'=>'broker_id','type'=>'Broker'],['input'=>'invoice_name','hidden'=>'invoice_party_id','type'=>'Buyer'],['input'=>'sold_to','hidden'=>'sold_to_party_id','type'=>'Buyer']]" :codes="$newAccountCodes" :parties="$invoiceParties" />@endif
  <form method="post" id="delete-form" hidden>@csrf @method('DELETE')</form>
</div>

<section class="sv-print-sheet" id="sale-print-sheet" aria-label="Sale voucher Party and Office copies">
  <article class="sv-print-copy party">
    <h1 class="sv-print-heading">D.O <small>(Party Copy)</small></h1>
    <div class="sv-print-grid">
      <div class="sv-print-item sv-print-do"><b>D.O#</b><span data-sale-print="delivery_order_number"></span></div>
      <div class="sv-print-item sv-print-date"><b>DATE</b><span data-sale-print="entry_date"></span></div>
      <div class="sv-print-item sv-print-party"><b>PARTY</b><span data-sale-print="party_name"></span></div>
      <div class="sv-print-item sv-print-address"><b>ADDRESS</b><span data-sale-print="address"></span></div>
      <div class="sv-print-item sv-print-remarks"><b>REMARKS</b><span data-sale-print="remarks"></span></div>
      <div class="sv-print-item sv-print-quality"><b>QUALITY</b><span data-sale-print="quality"></span></div>
      <div class="sv-print-item sv-print-quantity"><b>QUANTITY</b><span>** <span data-sale-print="quantity"></span> **</span></div>
      <div class="sv-print-item sv-print-half"><b>HALF</b><span>** <span data-sale-print="half_quantity"></span> **</span></div>
      <div class="sv-print-words" data-sale-print="quantity_words"></div>
      <div class="sv-print-item sv-print-by"><b>BY HAND</b><span data-sale-print="by_hand"></span></div>
    </div>
    <div class="sv-print-signatures"><span>BUYER SIGN __________________</span><span>SELLER SIGN __________________</span></div>
  </article>
  <article class="sv-print-copy office">
    <h1 class="sv-print-heading">D.O <small>(Office Copy)</small></h1>
    <div class="sv-print-grid">
      <div class="sv-print-item sv-print-do"><b>D.O#</b><span data-sale-print="delivery_order_number"></span></div>
      <div class="sv-print-item sv-print-date"><b>DATE</b><span data-sale-print="entry_date"></span></div>
      <div class="sv-print-item sv-print-party"><b>PARTY</b><span data-sale-print="party_name"></span></div>
      <div class="sv-print-item sv-print-address"><b>ADDRESS</b><span data-sale-print="address"></span></div>
      <div class="sv-print-item sv-print-remarks"><b>REMARKS</b><span data-sale-print="remarks"></span></div>
      <div class="sv-print-item sv-print-quality"><b>QUALITY</b><span data-sale-print="quality"></span></div>
      <div class="sv-print-item sv-print-quantity"><b>QUANTITY</b><span>** <span data-sale-print="quantity"></span> **</span></div>
      <div class="sv-print-item sv-print-half"><b>HALF</b><span>** <span data-sale-print="half_quantity"></span> **</span></div>
      <div class="sv-print-words" data-sale-print="quantity_words"></div>
      <div class="sv-print-item sv-print-rate"><b>RATE</b><span data-sale-print="unit_price"></span></div>
      <div class="sv-print-item sv-print-amount"><b>AMOUNT</b><span data-sale-print="amount"></span></div>
      <div class="sv-print-item sv-print-by"><b>BY HAND</b><span data-sale-print="by_hand"></span></div>
    </div>
    <div class="sv-print-signatures"><span>BUYER SIGN __________________</span><span>SELLER SIGN __________________</span></div>
  </article>
</section>

<!-- Ledger -->
<div class="sv-ledger" id="sv-ledger">
  <div class="sv-ledger-header">
    <div class="sv-ledger-title">Saved Sale Vouchers / D.O.s ({{ $entries->count() }})</div>
    <x-list-filter list="#sv-ledger" placeholder="Buyer name, voucher, D.O., yarn" />
  </div>
  <div class="sv-table-scroll">
    <table class="sv-table">
      <thead><tr><th>Voucher #</th><th>Date</th><th>Due Date</th><th>Buyer</th><th>DO #</th><th>Yarn / Quality</th><th>Qty</th><th>Amount</th><th>Status</th><th>Action</th></tr></thead>
      <tbody>
        @forelse($entries as $entry)
        <tr data-list-row data-list-text="{{ $entry->invoice_name }} {{ $entry->inventory_number }} {{ $entry->sold_to }} {{ $entry->broker?->name }}" data-list-date="{{ $entry->entry_date->toDateString() }}" data-list-amount="{{ (float) $entry->amount }}">
          <td>{{ $entry->voucher_number ?: $entry->reference ?: '—' }}</td>
          <td>{{ $entry->entry_date->format('d/m/Y') }}</td>
          <td>{{ $entry->due_date?->format('d/m/Y') ?: '—' }}</td>
          <td>{{ $entry->party?->name ?: '—' }}</td>
          <td>{{ $entry->delivery_order_number ?: '—' }}</td>
          <td>{{ $entry->yarn_type ?: $entry->description }} · {{ $entry->quality_code ?: 'No SKU' }}</td>
          <td>{{ rtrim(rtrim(number_format((float)$entry->quantity,3),'0'),'.') }}</td>
          <td>Rs {{ number_format((float)$entry->amount,2) }}</td>
          <td>{{ $entry->confirmed_at ? ($entry->lifted ? 'Work complete' : 'Confirmed') : ($entry->posted ? 'Posted · confirm on Dashboard' : 'Draft · post in Day Book') }}</td>
          <td>
            <button type="button" class="sv-rowbtn print-entry" data-entry='@json($entry)'>Print</button>
            @if(!$entry->confirmed_at)
            <button type="button" class="sv-rowbtn edit-entry" data-entry='@json($entry)'>Edit</button>
            <button type="button" class="sv-rowbtn del delete-entry" data-id="{{ $entry->id }}">Delete</button>
            @else
            <span>Locked</span>
            @endif
          </td>
        </tr>
        @empty
        <tr class="empty-row"><td colspan="10">No data yet</td></tr>
        @endforelse
      </tbody>
    </table>
  </div>
</div>

<script>
(()=>{
const form=document.getElementById('entry-form'),method=document.getElementById('method-field'),save=document.getElementById('save-button'),del=document.getElementById('delete-button'),deleteForm=document.getElementById('delete-form');
const focusFields=[...document.querySelectorAll('.voucher-focus')].filter(field=>!field.readOnly);
const amountInput=document.getElementById('amount');
const contracts=@json($saleContractOptions);
const buyers={{ Illuminate\Support\Js::from($buyers->map(fn($b)=>['id'=>$b->id,'code'=>$b->account_code,'name'=>$b->name,'type'=>$b->type,'address'=>$b->address])->values()) }};
const brokers={{ Illuminate\Support\Js::from($brokers->map(fn($b)=>['id'=>$b->id,'code'=>$b->account_code,'name'=>$b->name,'type'=>$b->type])->values()) }};
const invoiceParties=@json($invoiceParties);
const contractSearch=document.getElementById('contract-search'),contractId=document.getElementById('contract_number'),contractOptions=document.getElementById('contract-options');
contractSearch.required=false;
const buyerSearch=document.getElementById('buyer-search'),partyId=document.getElementById('party_id'),buyerOptions=document.getElementById('buyer-options');
const brokerSearch=document.getElementById('broker-search'),brokerId=document.getElementById('broker_id'),brokerOptions=document.getElementById('broker-options'),brokerage=document.getElementById('brokerage'),taxPercent=document.getElementById('tax_percent');
let selected=null,buyerAutocomplete,brokerAutocomplete;
const esc=value=>String(value??'').replace(/[&<>"']/g,char=>({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[char]));

function normalize(value){return String(value??'').toLowerCase().replace(/[^a-z0-9]+/g,' ').trim()}
function editDistance(a,b){
  const rows=Array.from({length:a.length+1},(_,i)=>[i]);
  for(let j=0;j<=b.length;j++)rows[0][j]=j;
  for(let i=1;i<=a.length;i++){for(let j=1;j<=b.length;j++){rows[i][j]=Math.min(rows[i-1][j]+1,rows[i][j-1]+1,rows[i-1][j-1]+(a[i-1]===b[j-1]?0:1))}}
  return rows[a.length][b.length];
}
function matchScore(text,query){
  const normalizedText=normalize(text),normalizedQuery=normalize(query);
  if(!normalizedQuery)return 1;
  if(normalizedText===normalizedQuery)return 100;
  if(normalizedText.startsWith(normalizedQuery))return 90;
  if(normalizedText.includes(normalizedQuery))return 80;
  const words=normalizedQuery.split(' ').filter(Boolean),targets=normalizedText.split(' ');
  if(words.every(word=>targets.some(target=>target.startsWith(word))))return 70;
  if(normalizedQuery.length>=3){
    const distance=Math.min(...targets.map(target=>editDistance(normalizedQuery,target.slice(0,Math.max(target.length,normalizedQuery.length)))));
    if(distance<=Math.max(1,Math.floor(normalizedQuery.length/3)))return 60-distance;
  }
  return 0;
}
const NONE={none:true};
function setupAutocomplete({input,optionsElement,items,getLabel,getSearchText,onSelect,onClear,getDetail=item=>getSearchText(item).replace(getLabel(item),'').trim(),firstType=null,noneLabel=null,noneDetail=''}){
  // `chosen` is true only while a real item is selected, so typing clears the dependent
  // fields only when it replaces an actual choice, never while the user is just searching.
  let matches=[],highlight=-1,chosen=false;
  function close(){optionsElement.hidden=true;input.setAttribute('aria-expanded','false');highlight=-1}
  function render(){
    if(input.readOnly)return;
    const query=normalize(input.value);
    matches=items.map(item=>({item,score:matchScore(getSearchText(item),query)})).filter(result=>result.score>0).sort((a,b)=>b.score-a.score||(firstType?(b.item.type===firstType)-(a.item.type===firstType):0)||getLabel(a.item).localeCompare(getLabel(b.item))).map(result=>result.item);
    highlight=-1;
    optionsElement.innerHTML=matches.length
      ? matches.map((item,index)=>`<button type="button" class="sv-option" role="option" data-index="${index}"><strong>${esc(getLabel(item))}</strong><small>${esc(getDetail(item))}</small></button>`).join('')
      : '<div class="sv-empty">No matching result found</div>';
    if(noneLabel){
      matches=[NONE,...matches];
      optionsElement.innerHTML=`<button type="button" class="sv-option" role="option" data-index="0"><strong>${esc(noneLabel)}</strong><small>${esc(noneDetail)}</small></button>`
        +optionsElement.innerHTML.replace(/data-index="(\d+)"/g,(_,i)=>`data-index="${Number(i)+1}"`);
    }
    optionsElement.hidden=false;
    input.setAttribute('aria-expanded','true');
    optionsElement.querySelectorAll('.sv-option').forEach(option=>{
      option.addEventListener('mousedown',event=>event.preventDefault());
      option.addEventListener('click',()=>select(matches[Number(option.dataset.index)]));
    });
  }
  function select(item){
    if(!item)return;
    if(item===NONE){input.value='';input.setCustomValidity('');if(chosen){chosen=false;onClear()}close();return}
    input.value=getLabel(item);
    input.setCustomValidity('');
    chosen=true;
    onSelect(item);
    close();
  }
  function highlightOption(index){
    const options=[...optionsElement.querySelectorAll('.sv-option')];
    if(!options.length)return;
    highlight=(index+options.length)%options.length;
    options.forEach((option,i)=>option.classList.toggle('active',i===highlight));
    options[highlight].scrollIntoView({block:'nearest'});
  }
  input.addEventListener('input',()=>{if(chosen){chosen=false;onClear()}render()});
  input.addEventListener('focus',render);
  input.addEventListener('blur',()=>setTimeout(close,150));
  input.addEventListener('keydown',event=>{
    if(input.readOnly)return;
    if(['ArrowDown','ArrowUp','Enter','Escape'].includes(event.key)){event.preventDefault();event.stopPropagation()}
    if(event.key==='Escape'){close();return}
    if(event.key==='ArrowDown'){if(optionsElement.hidden)render();highlightOption(highlight+1);return}
    if(event.key==='ArrowUp'){if(optionsElement.hidden)render();highlightOption(highlight-1);return}
    if(event.key==='Enter'){
      // Empty box + Enter: nothing is picked, the page moves on to the next field.
      if(highlight<0&&!input.value.trim()){close();return}
      const item=highlight>=0?matches[highlight]:matches.find(match=>match!==NONE);
      if(item)select(item);
    }
  });
  return {
    // After the form is put back (F8 / Undo): is an item selected right now?
    markChosen(value){chosen=Boolean(value)},
    setSelected(item){
      if(!item){input.value='';chosen=false;onClear();input.setCustomValidity('');close();return}
      input.value=getLabel(item);
      input.setCustomValidity('');
      chosen=true;
      onSelect(item);
    }
  };
}

// How many bags of the chosen contract are already used, without the voucher that is open now.
function contractBags(contract){
  const own=selected&&selected.contract_number===contract.number?Number(selected.quantity)||0:0;
  const total=Number(contract.quantity)||0;
  const done=Math.max(0,contract.done-(selected?.confirmed_at?own:0)),waiting=Math.max(0,contract.waiting-(selected?.confirmed_at?0:own));
  return {total,done,waiting,left:total-done-waiting};
}
function showContractBags(){
  const note=document.getElementById('contract-bags'),contract=contracts.find(item=>item.number===contractId.value);
  note.hidden=!contract;
  if(!contract)return;
  const {total,done,waiting,left}=contractBags(contract),typed=Number(document.getElementById('quantity').value)||0,after=left-typed;
  note.classList.toggle('over',after<0);
  note.innerHTML=`Contract <b>${total}</b> bags · Sent <b>${done}</b>${waiting?` · Saved, not confirmed <b>${waiting}</b>`:''} · Left to send <b>${Math.max(0,left)}</b>`
    +(typed?`<br>${after<0?`This D.O. is ${-after} bags more than what is left`:`After this D.O. (${typed}): <b>${after}</b> left`}`:left<=0?'<br>No bags left on this contract':'');
}
// A buyer with a credit limit: what it owes now and what it would owe with this voucher.
const creditPositions={{ Illuminate\Support\Js::from($creditPositions) }};
function showCreditLimit(){
  const note=document.getElementById('credit-limit'),credit=creditPositions[partyId.value];
  note.hidden=!credit||Boolean(selected?.confirmed_at);
  if(note.hidden)return;
  const rs=value=>`Rs ${Number(value).toLocaleString('en-US',{minimumFractionDigits:2,maximumFractionDigits:2})}`;
  const after=credit.balance+(Number(amountInput.value)||0),left=credit.limit-after;
  note.classList.toggle('over',left<-0.004);
  note.innerHTML=`Credit limit <b>${rs(credit.limit)}</b> · Balance now <b>${rs(credit.balance)}</b> · With this voucher <b>${rs(after)}</b> · `
    +(left<-0.004?`Over the limit by <b>${rs(-left)}</b>`:`Left <b>${rs(left)}</b>`);
}
function contractLabel(contract){return `${contract.number} · ${contract.party_name||'No buyer'}`}
function buyerLabel(buyer){return buyer.code?`${buyer.code} · ${buyer.name}`:buyer.name}
const contractLockedFields=()=>[buyerSearch,brokerSearch,brokerage,document.getElementById('quality_code'),document.getElementById('yarn_type')];
function setContractLock(locked){contractLockedFields().forEach(field=>{field.readOnly=locked})}
function clearContract(){
  setContractLock(false);
  contractId.value='';
  brokerage.value='';
  taxPercent.value='';
  document.getElementById('quantity').value='';
  document.getElementById('quality_code').value='';
  document.getElementById('yarn_type').value='';
  document.getElementById('unit_price').value='';
  document.getElementById('description').value='';
  if(buyerAutocomplete)buyerAutocomplete.setSelected(null);
  if(brokerAutocomplete)brokerAutocomplete.setSelected(null);
  calc();
}
function selectContract(contract){
  contractId.value=contract.number;
  // The contract decides the broker and brokerage rate; the voucher only shows them.
  if(brokerAutocomplete)brokerAutocomplete.setSelected(null);
  brokerSearch.value=contract.broker_name||'No broker in contract';
  brokerage.value=contract.brokerage||'';
  taxPercent.value=contract.tax_percent||'';
  const {left}=contractBags(contract);
  document.getElementById('quantity').value=left>0?left:'';
  document.getElementById('quality_code').value=contract.quality_code||'';
  document.getElementById('yarn_type').value=contract.yarn_type||'';
  document.getElementById('unit_price').value=contract.unit_price;
  document.getElementById('description').value=contract.description||contract.yarn_type||'Sale voucher';
  const buyer=buyers.find(item=>String(item.id)===String(contract.party_id));
  setContractLock(false);
  if(buyerAutocomplete)buyerAutocomplete.setSelected(buyer);
  setContractLock(true);
  calc();
}
const contractAutocomplete=setupAutocomplete({
  input:contractSearch,
  optionsElement:contractOptions,
  items:contracts,
  getLabel:contractLabel,
  getSearchText:contract=>`${contract.number} ${contract.party_name||''} ${contract.yarn_type||''}`,
  onSelect:selectContract,
  onClear:clearContract,
  noneLabel:'No contract',
  noneDetail:'Enter buyer, quality and rate yourself',
});
// Every party box finds any party by code, name or type.
const partyText=party=>`${party.code||''} ${party.name} ${party.type||''}`;
const rememberParty=party=>[buyers,brokers,invoiceParties].forEach(list=>{if(!list.some(item=>String(item.id)===String(party.id)))list.push(party)});
buyerAutocomplete=setupAutocomplete({
  input:buyerSearch,
  optionsElement:buyerOptions,
  items:buyers,
  getLabel:buyerLabel,
  getSearchText:partyText,getDetail:party=>party.type,firstType:'Buyer',
  onSelect:buyer=>{partyId.value=buyer.id;showCreditLimit()},
  onClear:()=>{partyId.value='';showCreditLimit()}
});

brokerAutocomplete=setupAutocomplete({
  input:brokerSearch,
  optionsElement:brokerOptions,
  items:brokers,
  getLabel:buyerLabel,
  getSearchText:partyText,getDetail:party=>party.type,firstType:'Broker',
  onSelect:broker=>{brokerId.value=broker.id;brokerSearch.setCustomValidity('')},
  onClear:()=>{brokerId.value=''}
});
brokerSearch.addBroker=brokerSearch.addParty=broker=>{rememberParty(broker);brokerAutocomplete.setSelected(broker);form.dataset.dirty='true'};
brokerSearch.addEventListener('input',()=>brokerSearch.setCustomValidity(''));

const invoiceFields=[['invoice_name','invoice_party_id','invoice-name-options'],['sold_to','sold_to_party_id','sold-to-options']].map(([inputId,hiddenId,optionsId])=>{
  const input=document.getElementById(inputId),hidden=document.getElementById(hiddenId);
  const autocomplete=setupAutocomplete({
    input,optionsElement:document.getElementById(optionsId),items:invoiceParties,
    getLabel:buyerLabel,getSearchText:partyText,getDetail:party=>party.type,
    onSelect:party=>{hidden.value=party.id},
    onClear:()=>{hidden.value=''},
  });
  input.addEventListener('input',()=>input.setCustomValidity(''));
  input.addParty=party=>{rememberParty(party);autocomplete.setSelected(party);form.dataset.dirty='true'};
  return {
    input,hidden,autocomplete,
    // An old voucher can hold a name that is not a saved party; it stays as text until a party is chosen.
    load(id,name){autocomplete.setSelected(invoiceParties.find(party=>String(party.id)===String(id))||null);if(!hidden.value)input.value=name||''},
    valid:()=>!input.value.trim()||Boolean(hidden.value)||input.value===(selected?.[inputId]??null),
  };
});

buyerSearch.addParty=buyer=>{rememberParty(buyer);buyerAutocomplete.setSelected(buyer);form.dataset.dirty='true'};

function calc(){
  showContractBags();
  const qtyValue=document.getElementById('quantity').value,
        priceValue=document.getElementById('unit_price').value;
  const taxText=document.getElementById('tax-text');
  taxText.hidden=true;
  if(!qtyValue||!priceValue){amountInput.value='';document.getElementById('total-text').textContent='—';showCreditLimit();return}
  const qty=Number(qtyValue)||0,
        price=Number(priceValue)||0,
        base=Math.round(qty*price*100)/100,
        tax=Math.round(base*(Number(taxPercent.value)||0))/100,
        total=base+tax;
  amountInput.value=total.toFixed(2);
  showCreditLimit();
  document.getElementById('total-text').textContent='Rs '+total.toFixed(2);
  if(tax>0){taxText.textContent=`Rs ${base.toFixed(2)} + tax Rs ${tax.toFixed(2)}`;taxText.hidden=false}
}
taxPercent.addEventListener('input',calc);
document.getElementById('unit_price').addEventListener('input',calc);
document.getElementById('quantity').addEventListener('input',calc);
function clearForm(){
  selected=null;form.action='{{ route('business.store',$pageKey) }}';method.value='POST';
  save.textContent='Save Voucher';del.hidden=true;form.reset();
  document.getElementById('entry_date').value='{{ now()->toDateString() }}';
  contractAutocomplete.setSelected(null);buyerAutocomplete.setSelected(null);brokerAutocomplete.setSelected(null);invoiceFields.forEach(field=>field.load(null,''));
  document.getElementById('voucher_number').value='{{ $suggestedVoucherNumber }}';
  document.getElementById('delivery_order_number').value='{{ $suggestedDeliveryOrderNumber }}';
  calc();form.dataset.dirty='false';focusFields[0]?.focus();
}
document.getElementById('new-voucher-button').addEventListener('click',clearForm);

function salePrintData(entry){
  const buyer=buyers.find(item=>String(item.id)===String(entry.party_id));
  const quantity=Number(entry.quantity)||0,rate=Number(entry.unit_price)||0;
  return{
    delivery_order_number:entry.delivery_order_number||entry.reference||'',
    entry_date:entry.entry_date||'',party_name:entry.party?.name||buyer?.name||'',
    address:entry.party?.address||buyer?.address||'',quality:[entry.quality_code,entry.yarn_type].filter(Boolean).join(' '),
    quantity,half_quantity:quantity/2,unit_price:rate,amount:Number(entry.amount)||quantity*rate,tax_percent:Number(entry.tax_percent)||0,
    by_hand:entry.payment_method==='Cash'?'Cash':'',remarks:entry.remarks||entry.notes||'',
  };
}
function renderSalePrint(entry){
  const data=salePrintData(entry);
  const inWords=value=>{
    let number=Math.floor(Number(value)||0);
    if(number===0)return 'ZERO BAGS. ONLY';
    const ones=['','ONE','TWO','THREE','FOUR','FIVE','SIX','SEVEN','EIGHT','NINE','TEN','ELEVEN','TWELVE','THIRTEEN','FOURTEEN','FIFTEEN','SIXTEEN','SEVENTEEN','EIGHTEEN','NINETEEN'];
    const tens=['','','TWENTY','THIRTY','FORTY','FIFTY','SIXTY','SEVENTY','EIGHTY','NINETY'];
    const underThousand=chunk=>{
      const parts=[];
      if(chunk>=100){parts.push(`${ones[Math.floor(chunk/100)]} HUNDRED`);chunk%=100}
      if(chunk>=20){parts.push(`${tens[Math.floor(chunk/10)]}${chunk%10?` ${ones[chunk%10]}`:''}`)}
      else if(chunk>0){parts.push(ones[chunk])}
      return parts.join(' ');
    };
    const parts=[];
    for(const [size,label] of [[1000000,'MILLION'],[1000,'THOUSAND'],[1,'']]){
      const chunk=Math.floor(number/size);
      if(chunk){parts.push(`${underThousand(chunk)}${label?` ${label}`:''}`);number%=size}
    }
    return `${parts.join(' ')} BAGS. ONLY`;
  };
  const date=value=>{const raw=String(value||'').slice(0,10);if(!raw)return '';const parsed=new Date(`${raw}T00:00:00`);return Number.isNaN(parsed.valueOf())?'':`${String(parsed.getDate()).padStart(2,'0')}/${String(parsed.getMonth()+1).padStart(2,'0')}/${String(parsed.getFullYear()).slice(-2)}`};
  const number=value=>value!==null&&value!==undefined&&value!==''?new Intl.NumberFormat('en-US',{maximumFractionDigits:2}).format(Number(value)||0):'';
  const values={...data,entry_date:date(data.entry_date),quantity:number(data.quantity),quantity_words:inWords(data.quantity),half_quantity:number(data.half_quantity),unit_price:number(data.unit_price),amount:number(data.amount)+(data.tax_percent>0?` (with ${number(data.tax_percent)}% tax)`:'')};
  document.querySelectorAll('#sale-print-sheet [data-sale-print]').forEach(node=>{node.textContent=values[node.dataset.salePrint]??''});
}
document.querySelectorAll('.print-entry').forEach(button=>button.addEventListener('click',()=>{
  renderSalePrint(JSON.parse(button.dataset.entry));
  window.fmPaper.print(salePaper());
}));
const salePaper=()=>window.fmPaper.fromSheet(document.getElementById('sale-print-sheet'),`D.O. ${document.querySelector('#sale-print-sheet [data-sale-print=delivery_order_number]').textContent}`);
function formSalePaper(){
  const contractNumber=contractId.value;
  const buyer=buyers.find(item=>String(item.id)===String(partyId.value));
  const quantity=Number(document.getElementById('quantity').value)||0,rate=Number(document.getElementById('unit_price').value)||0;
  renderSalePrint({
    delivery_order_number:document.getElementById('delivery_order_number').value,entry_date:document.getElementById('entry_date').value,
    party_id:partyId.value,party:buyer?{name:buyer.name}:null,
    quality_code:document.getElementById('quality_code').value,yarn_type:document.getElementById('yarn_type').value,
    quantity,unit_price:rate,amount:amountInput.value,tax_percent:taxPercent.value,payment_method:'',remarks:document.getElementById('remarks').value,
    contract_number:contractNumber,
  });
  return salePaper();
}

const wholeBags=value=>value===null||value===undefined||value===''?'':String(Number(value));
function loadEntry(entry){
  selected=entry;
  form.action=`{{ url('/business/'.$pageKey) }}/${entry.id}`;method.value='PUT';
  save.textContent='Update Voucher';del.hidden=false;
  const contract=contracts.find(item=>item.number===entry.contract_number);
  contractAutocomplete.setSelected(contract);
  document.getElementById('voucher_number').value=entry.voucher_number||'';
  invoiceFields[0].load(entry.invoice_party_id,entry.invoice_name);invoiceFields[1].load(entry.sold_to_party_id,entry.sold_to);
  document.getElementById('inventory_number').value=entry.inventory_number||'';
  document.getElementById('quality_code').value=entry.quality_code||'';
  document.getElementById('yarn_type').value=entry.yarn_type||'';
  document.getElementById('quantity').value=wholeBags(entry.quantity);
  if(!contract){
    const buyer=buyers.find(item=>String(item.id)===String(entry.party_id));
    buyerAutocomplete.setSelected(buyer||null);
    brokerAutocomplete.setSelected(brokers.find(item=>String(item.id)===String(entry.broker_id))||null);
    brokerage.value=Number(entry.brokerage)||'';
  }
  taxPercent.value=Number(entry.tax_percent)||'';
  document.getElementById('remarks').value=entry.remarks||entry.notes||'';
  document.getElementById('description').value=entry.description||'';
  document.getElementById('entry_date').value=entry.entry_date?.slice(0,10)||'';
  document.getElementById('due_date').value=entry.due_date?.slice(0,10)||'';
  document.getElementById('delivery_order_number').value=entry.delivery_order_number||entry.reference||'';
  document.getElementById('unit_price').value=entry.unit_price||'';
  calc();form.dataset.dirty='false';focusFields[0]?.focus();
}
document.querySelectorAll('.edit-entry').forEach(b=>b.addEventListener('click',()=>loadEntry(JSON.parse(b.dataset.entry))));
window.entryPage={
  paper:formSalePaper,
  clear:clearForm,
  load:loadEntry,
  refresh:()=>{contractAutocomplete.markChosen(contractId.value);buyerAutocomplete.markChosen(partyId.value);brokerAutocomplete.markChosen(brokerId.value);invoiceFields.forEach(field=>field.autocomplete.markChosen(field.hidden.value));calc()},
  canEdit:entry=>!entry.confirmed_at,
  getState:()=>selected,
  setState:value=>{selected=value??null},
  firstField:()=>focusFields.find(field=>!field.readOnly),
};

function removeEntry(id){if(confirm('Delete this sale voucher?')){deleteForm.action=`{{ url('/business/'.$pageKey) }}/${id}`;deleteForm.requestSubmit()}}
document.querySelectorAll('.delete-entry').forEach(b=>b.addEventListener('click',()=>removeEntry(b.dataset.id)));
del.addEventListener('click',()=>selected&&removeEntry(selected.id));

focusFields.forEach(field=>field.addEventListener('keydown',event=>window.fmEnterMoves(event,field)));
form.addEventListener('submit',event=>{
  if(!partyId.value){event.preventDefault();buyerSearch.setCustomValidity('Choose a buyer from the list');buyerSearch.reportValidity();return}
  const invalidInvoiceField=invoiceFields.find(field=>!field.valid());
  if(invalidInvoiceField){event.preventDefault();invalidInvoiceField.input.setCustomValidity('Choose a party from the list, press + to add it, or clear this box');invalidInvoiceField.input.reportValidity();return}
  if(!contractId.value&&!brokerId.value&&(brokerSearch.value.trim()||Number(brokerage.value)>0)){event.preventDefault();brokerSearch.setCustomValidity(brokerSearch.value.trim()?'Choose a broker from the list, or clear this box':'Choose the broker who earns this brokerage, or clear the rate');brokerSearch.reportValidity()}
});
form.addEventListener('input',()=>form.dataset.dirty='true');
form.addEventListener('change',()=>form.dataset.dirty='true');
document.addEventListener('keydown',e=>{
  if(e.key!=='Escape')return;
  if(document.activeElement.matches('input,select,textarea')){e.preventDefault();document.activeElement.blur();return}
  if(form.dataset.dirty==='true'&&!confirm('Discard unsaved voucher changes?'))return;
  location.href='{{ route('dashboard') }}';
});
const initialContract=contracts.find(item=>item.number===@json(old('contract_number')));
const initialBroker=brokers.find(item=>String(item.id)===@json((string) old('broker_id')));
const initialBuyer=buyers.find(item=>String(item.id)===@json((string) old('party_id')));
if(initialContract){
  const typedQuantity=document.getElementById('quantity').value,typedRate=document.getElementById('unit_price').value,typedTax=taxPercent.value;
  contractAutocomplete.setSelected(initialContract);
  if(typedQuantity)document.getElementById('quantity').value=typedQuantity;
  if(typedRate)document.getElementById('unit_price').value=typedRate;
  taxPercent.value=typedTax;
}else{
  if(initialBuyer)buyerAutocomplete.setSelected(initialBuyer);
  if(initialBroker)brokerAutocomplete.setSelected(initialBroker);
}
invoiceFields.forEach(field=>field.load(field.hidden.value,field.input.value));
focusFields[0]?.focus();calc();
})();
</script>
