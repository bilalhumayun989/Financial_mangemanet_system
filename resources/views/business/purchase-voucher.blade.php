<style>
/* ===== PURCHASE VOUCHER ===== */

.pv-panel{background:#fff;border:1px solid #e2e8f0;border-radius:14px;overflow:hidden;box-shadow:0 4px 16px rgba(0,0,0,.07);margin-bottom:20px}
.pv-head{padding:20px 26px;background:linear-gradient(135deg,#f4f8ff 0%,#edfffe 100%);border-bottom:1px solid #e2e8f0}
.pv-head-row{display:flex;justify-content:space-between;align-items:center;gap:12px;margin-bottom:18px}
.pv-title{font-size:19px;font-weight:800;letter-spacing:.3px;color:#0a0f1a;display:flex;align-items:center;gap:10px}
.pv-title::before{content:'';display:block;width:4px;height:22px;background:#8DFFF9;border-radius:2px}
.pv-subtitle{margin:6px 0 0 14px;color:#64748b;font-size:12px}

.pv-grid{display:grid;grid-template-columns:repeat(6,minmax(0,1fr));gap:11px 13px}
.pv-grid .span2{grid-column:span 2}
.pv-grid .span3{grid-column:span 3}
.pv-grid .span4{grid-column:span 4}
.pv-field{display:flex;flex-direction:column;gap:4px}
.pv-field[hidden]{display:none!important}
.pv-field label{font-size:10.5px;font-weight:700;text-transform:uppercase;letter-spacing:.4px;color:#64748b}
.pv-help{min-height:2.4em;color:#8492a5;font-size:10px;line-height:1.3}
.pv-field input,.pv-field select{width:100%;height:37px;padding:0 10px;border:1px solid #d1d9e0;border-radius:7px;background:#fff;color:#0a0f1a;font-size:12.5px;transition:all .15s}
.pv-field input:focus,.pv-field select:focus{outline:none;border-color:#00C9C0;box-shadow:0 0 0 3px rgba(141,255,249,.18)}
.pv-contract-bags{margin-top:12px;padding:9px 13px;border:1px solid #b6e4df;border-radius:8px;background:#f3fcfb;color:#0f5f5a;font-size:12.5px;line-height:1.6}
.pv-contract-bags.over{border-color:#fca5a5;background:#fef2f2;color:#991b1b}
.pv-contract-bags[hidden]{display:none}
.pv-autocomplete{position:relative}
.pv-options{position:absolute;z-index:20;top:calc(100% + 4px);left:0;right:0;max-height:220px;overflow-y:auto;padding:5px;border:1px solid #d1d9e0;border-radius:8px;background:#fff;box-shadow:0 10px 28px rgba(15,23,42,.16)}
.pv-options[hidden]{display:none}
.pv-option{display:block;width:100%;padding:9px 10px;border:0;border-radius:6px;background:#fff;color:#0a0f1a;text-align:left;font-size:12.5px;cursor:pointer}
.pv-option:hover,.pv-option.active{background:#f0fdfc;color:#087e78}
.pv-option strong,.pv-option small{display:block}
.pv-option small{margin-top:2px;color:#64748b;font-size:11px}
.pv-empty{padding:10px;color:#94a3b8;font-size:12px;text-align:center}

.pv-body{padding:18px 26px;background:#f8fafc}
.pv-line-fields{display:grid;grid-template-columns:.62fr 1.4fr .75fr .85fr .6fr .95fr;gap:8px;align-items:end}
.pv-line-fields .pv-field input{min-width:0}

.pv-actions{display:flex;gap:9px;margin-top:16px;flex-wrap:wrap}
.pv-btn{height:40px;padding:0 18px;border:1px solid #d1d9e0;border-radius:8px;background:#fff;color:#0a0f1a;font-size:13px;font-weight:600;cursor:pointer;transition:all .15s;white-space:nowrap}
.pv-btn:hover{background:#f7f9fc;border-color:#00C9C0}
.pv-btn:focus-visible{outline:2px solid #8DFFF9;outline-offset:2px}
.pv-btn.primary{background:#0a0f1a;color:#8DFFF9;border-color:#0a0f1a}
.pv-btn.primary:hover{background:#1e293b}
.pv-btn.danger{color:#dc2626;border-color:#fca5a5}

.pv-ledger{background:#fff;border:1px solid #e2e8f0;border-radius:14px;overflow:hidden;box-shadow:0 2px 8px rgba(0,0,0,.04)}
.pv-ledger-header{padding:16px 22px;border-bottom:1px solid #f1f5f9;display:flex;align-items:center;justify-content:space-between;gap:12px;flex-wrap:wrap}
.pv-table-scroll{overflow:auto}
.pv-table{width:100%;border-collapse:collapse;font-size:12px;white-space:nowrap}
.pv-table th{padding:9px 13px;background:#f8fafc;color:#94a3b8;font-size:10px;font-weight:700;text-transform:uppercase;letter-spacing:.5px;border-bottom:1px solid #f1f5f9;text-align:left}
.pv-table td{padding:10px 13px;border-bottom:1px solid #f8fafc;color:#374151}
.pv-table tbody tr:hover{background:#fafcff}
.pv-table .empty-row td{text-align:center;padding:28px;color:#94a3b8;font-style:italic}
.pv-rowbtn{border:0;background:transparent;color:#00C9C0;font-size:12px;font-weight:600;cursor:pointer;text-decoration:underline;padding:0}
.pv-rowbtn.del{color:#dc2626}
.pv-print-sheet{display:none}
@media print{
  @page{size:A4 portrait;margin:12mm}
  body *{visibility:hidden!important}
  #purchase-print-sheet,#purchase-print-sheet *{visibility:visible!important}
  #purchase-print-sheet{display:block!important;position:absolute!important;top:0;left:0;width:100%;padding:0;margin:0;background:#fff;color:#333;font-family:Arial,sans-serif}
  .pv-print-header{position:relative;height:55px;color:#454545}
  .pv-print-brand{position:absolute;top:0;left:0;display:flex;flex-direction:column;font-size:10pt;line-height:1.35}
  .pv-print-brand strong{font-size:11pt;font-weight:500}
  .pv-print-header h1{position:absolute;top:4px;left:50%;transform:translateX(-50%);margin:0;font-size:20pt;font-weight:400;letter-spacing:1px;white-space:nowrap}
  .pv-print-grid{display:grid;grid-template-columns:repeat(6,minmax(0,1fr));column-gap:14px;row-gap:19px;margin-top:54px;font-size:11pt;color:#454545}
  .pv-print-item{display:flex;align-items:baseline;gap:10px;min-width:0;min-height:25px}
  .pv-print-item b{flex:none;font-size:10.5pt;font-weight:500;letter-spacing:.25px;white-space:nowrap}
  .pv-print-item span{flex:1;min-width:25px;min-height:24px;padding:0 3px 2px;border-bottom:1px solid #d1d5db;overflow-wrap:anywhere}
  .pv-print-pv{grid-area:1/1/2/3}.pv-print-contract{grid-area:1/3/2/5}.pv-print-date{grid-area:1/5/2/7}
  .pv-print-party{grid-area:2/1/3/7}.pv-print-invoice-name{grid-area:3/1/4/5}.pv-print-invoice-number{grid-area:3/5/4/7}
  .pv-print-quality{grid-area:4/1/5/7}.pv-print-bags{grid-area:5/1/6/3}.pv-print-rate{grid-area:5/3/6/5}
  .pv-print-amount{grid-area:6/1/7/4}.pv-print-freight{grid-area:6/4/7/7}
  .pv-print-freight-paid{grid-area:7/1/8/4}.pv-print-bilty{grid-area:7/4/8/7}.pv-print-details{grid-area:8/1/9/5}
}

@media(max-width:1050px){.pv-grid{grid-template-columns:repeat(3,minmax(0,1fr))}.pv-grid .span4{grid-column:span 3}}
@media(max-width:700px){.pv-grid{grid-template-columns:repeat(2,minmax(0,1fr))}.pv-grid .span4{grid-column:1/-1}.pv-line-fields{grid-template-columns:repeat(3,minmax(0,1fr))}.pv-head-row{flex-direction:column;align-items:flex-start}.pv-head{padding:16px}.pv-body{padding:14px 16px}}
@media(max-width:460px){.pv-grid{grid-template-columns:1fr}.pv-grid .span2,.pv-grid .span3,.pv-grid .span4{grid-column:auto}.pv-line-fields{grid-template-columns:repeat(2,minmax(0,1fr))}}
</style>

<div class="pv-panel">
  <form id="entry-form" method="post" action="{{ route('business.store',$pageKey) }}" novalidate>
    @csrf<input type="hidden" id="method-field" name="_method" value="POST">
    <div class="pv-head">
      <div class="pv-head-row">
        <div><div class="pv-title">PURCHASE VOUCHER</div><p class="pv-subtitle">Record the supplier invoice and quantity received. Choose a contract to load its saved terms.</p></div>
      </div>
      @php($oldPurchaseContract=$purchaseContracts->firstWhere('reference',old('contract_number')))
      @php($oldSupplier=$suppliers->firstWhere('id',(int) old('party_id')))
      <div class="pv-grid">
        <div class="pv-field"><label>Voucher #</label><input id="voucher_number" name="voucher_number" maxlength="60" readonly value="{{ old('voucher_number', $suggestedVoucherNumber) }}"><small class="pv-help">Generated automatically for tracking.</small></div>
        <div class="pv-field"><label>Invoice Date *</label><input class="purchase-focus" id="entry_date" name="entry_date" type="date" required value="{{ old('entry_date',now()->toDateString()) }}"><small class="pv-help">Date shown on the supplier's invoice.</small></div>
        <div class="pv-field pv-autocomplete"><label for="contract-search">Purchase Contract (optional)</label><input class="purchase-focus" id="contract-search" role="combobox" aria-autocomplete="list" aria-controls="contract-options" aria-expanded="false" value="{{ $oldPurchaseContract ? $oldPurchaseContract->reference.' · '.$oldPurchaseContract->party?->name : '' }}" placeholder="Optional · type contract # or supplier, or leave blank" autocomplete="off"><div class="pv-options" id="contract-options" role="listbox" hidden></div><input type="hidden" id="contract_number" name="contract_number" value="{{ old('contract_number') }}"><small class="pv-help">Optional; selecting one fills the supplier and agreed terms.</small></div>
        <div class="pv-field pv-contract-only" @unless($oldPurchaseContract) hidden @endunless><label>Contract Date</label><input id="contract-date" readonly placeholder="From contract"><small class="pv-help">Original agreement date.</small></div>
        <div class="pv-field pv-contract-only" @unless($oldPurchaseContract) hidden @endunless><label>Contract Qty</label><input id="contract-quantity" readonly placeholder="From contract"><small class="pv-help">Total quantity agreed in the contract.</small></div>
        <div class="pv-field pv-contract-only" @unless($oldPurchaseContract) hidden @endunless><label>Contract Amount</label><input id="contract-amount" readonly placeholder="From contract"><small class="pv-help">Total contract value, not this receipt.</small></div>
        <div class="pv-field span2 pv-autocomplete"><label for="supplier-search">Supplier (optional)</label>
          <input class="purchase-focus" id="supplier-search" role="combobox" aria-autocomplete="list" aria-controls="supplier-options" aria-expanded="false" value="{{ $oldSupplier?->account_code ? $oldSupplier->account_code.' · '.$oldSupplier->name : $oldSupplier?->name }}" placeholder="Choose a supplier or leave blank" autocomplete="off">
          <div class="pv-options" id="supplier-options" role="listbox" hidden></div>
          <input type="hidden" id="party_id" name="party_id" value="{{ old('party_id') }}">
          <small class="pv-help">Choose a supplier, or leave blank to post to Unassigned Purchase Payable.</small>
        </div>
        @php($oldBroker=$brokers->firstWhere('id',(int) old('broker_id')))
        <div class="pv-field pv-autocomplete"><label for="broker-search">Broker (optional)</label>
          <input class="purchase-focus" id="broker-search" role="combobox" aria-autocomplete="list" aria-controls="broker-options" aria-expanded="false" data-brokerage-shortcut data-brokerage-target="broker_id" value="{{ $oldBroker?->account_code ? $oldBroker->account_code.' · '.$oldBroker->name : $oldBroker?->name }}" placeholder="Broker name, code, or b.Ali" autocomplete="off">
          <div class="pv-options" id="broker-options" role="listbox" hidden></div>
          <input type="hidden" id="broker_id" name="broker_id" value="{{ old('broker_id') }}">
          <small class="pv-help">Leave blank if none; a contract fills its own.</small>
        </div>
        <div class="pv-field span2"><label>Invoice Number</label><input class="purchase-focus" id="inventory_number" name="inventory_number" maxlength="60" value="{{ old('inventory_number') }}"><small class="pv-help">Supplier's invoice reference number.</small></div>
        <div class="pv-field span2 pv-autocomplete"><label for="invoice_name">Invoice Name (party)</label><input class="purchase-focus" id="invoice_name" name="invoice_name" role="combobox" aria-autocomplete="list" aria-controls="invoice-name-options" aria-expanded="false" value="{{ old('invoice_name') }}" placeholder="Party name or A/C code" autocomplete="off"><div class="pv-options" id="invoice-name-options" role="listbox" hidden></div><input type="hidden" id="invoice_party_id" name="invoice_party_id" value="{{ old('invoice_party_id') }}"><small class="pv-help">Party whose name is on the supplier invoice. New name? Press +.</small></div>
        <div class="pv-field span2 pv-autocomplete"><label for="sold_to">Invoice Sold To (party)</label><input class="purchase-focus" id="sold_to" name="sold_to" role="combobox" aria-autocomplete="list" aria-controls="sold-to-options" aria-expanded="false" value="{{ old('sold_to') }}" placeholder="Party name or A/C code" autocomplete="off"><div class="pv-options" id="sold-to-options" role="listbox" hidden></div><input type="hidden" id="sold_to_party_id" name="sold_to_party_id" value="{{ old('sold_to_party_id') }}"><small class="pv-help">Party the invoice is sold to. New name? Press +.</small></div>
      </div>
    </div>

    <div class="pv-body">
      <div class="pv-line-fields">
        <div class="pv-field"><label>Yarn SKU</label><input class="purchase-focus" id="quality_code" name="quality_code" inputmode="numeric" pattern="[0-9]{4}" maxlength="4" data-yarn-quality-sku value="{{ old('quality_code') }}"><small class="pv-help">Unique four-digit stock keeping unit for this quality.</small></div>
        <div class="pv-field"><label>Yarn Quality</label><input class="purchase-focus" id="yarn_type" name="yarn_type" maxlength="100" data-yarn-quality-name value="{{ old('yarn_type') }}" placeholder="Yarn quality"><small class="pv-help">Choose a saved quality or enter a new one.</small></div>
        <input type="hidden" id="description" name="description" value="{{ old('description') }}">
        <div class="pv-field"><label>Received Quantity *</label><input class="purchase-focus purchase-calc" id="quantity" name="quantity" type="number" step="1" min="1" inputmode="numeric" data-whole-number required value="{{ old('quantity') }}"><small class="pv-help">Whole bags received on this invoice.</small></div>
        <div class="pv-field"><label>Rate per Unit *</label><input class="purchase-focus purchase-calc" id="unit_price" name="unit_price" type="number" step="0.01" min="0" inputmode="decimal" data-money required value="{{ old('unit_price') }}"><small class="pv-help">Agreed rate loaded from the contract.</small></div>
        <div class="pv-field"><label for="tax_percent">Tax %</label><input class="purchase-focus purchase-calc" id="tax_percent" name="tax_percent" type="number" step="0.01" min="0" max="100" inputmode="decimal" data-money value="{{ old('tax_percent') }}" placeholder="Optional"><small class="pv-help">Leave blank for no tax.</small></div>
        <div class="pv-field"><label>Amount</label><input id="amount" name="amount" readonly value="" placeholder="Auto"><small class="pv-help" id="amount-help">Calculated from received quantity and rate, plus tax if any.</small></div>
      </div>
      <div class="pv-contract-bags" id="contract-bags" role="status" hidden></div>

      <input type="hidden" id="entry_type" name="entry_type" value="Inward">
      <input type="hidden" id="reference" name="reference" value="">
      <input type="hidden" id="lifted" name="lifted" value="0">
      <div class="pv-grid" style="margin-top:16px"><div class="pv-field span4"><label>Contract Notes / Terms</label><input class="purchase-focus" id="notes" name="notes" maxlength="2000" value="{{ old('notes') }}"><small class="pv-help">Terms loaded from the contract, or an optional note.</small></div></div>

      <div class="pv-actions">
        <button class="pv-btn primary" id="save-button">Save Purchase Voucher</button>
        <button type="button" class="pv-btn" id="new-purchase-bottom">New</button>
        <button type="button" class="pv-btn danger" id="delete-button" hidden>Delete Voucher</button>
      </div>
    </div>
  </form>
  <x-yarn-quality-lookup :qualities="$yarnQualities" />
  <x-entry-history :entries="$entries" />
  @if(auth()->user()->hasAccess('parties', 'add'))<x-brokerage-shortcut :brokers="$brokers" />@endif
  @if(auth()->user()->hasAccess('parties', 'add'))<x-party-quick-add :fields="[['input'=>'supplier-search','hidden'=>'party_id','type'=>'Supplier'],['input'=>'broker-search','hidden'=>'broker_id','type'=>'Broker'],['input'=>'invoice_name','hidden'=>'invoice_party_id','type'=>'Supplier'],['input'=>'sold_to','hidden'=>'sold_to_party_id','type'=>'Buyer']]" :codes="$newAccountCodes" :parties="$invoiceParties" />@endif
  <form method="post" id="delete-form" hidden>@csrf @method('DELETE')</form>
</div>

<section class="pv-print-sheet" id="purchase-print-sheet" aria-label="Purchase voucher printout">
  <header class="pv-print-header">
    <div class="pv-print-brand"><strong>SMI SOFTWARES</strong><span>0321,0300-9664258</span></div>
    <h1>GODOWN INWARD</h1>
  </header>
  <div class="pv-print-grid">
    <div class="pv-print-item pv-print-pv"><b>P.V. #</b><span data-print="voucher_number"></span></div>
    <div class="pv-print-item pv-print-contract"><b>CONT</b><span data-print="contract_number"></span></div>
    <div class="pv-print-item pv-print-date"><b>DATE</b><span data-print="entry_date"></span></div>
    <div class="pv-print-item pv-print-party"><b>PARTY</b><span data-print="party_name"></span></div>
    <div class="pv-print-item pv-print-invoice-name"><b>INVOICE NAME</b><span data-print="invoice_name"></span></div>
    <div class="pv-print-item pv-print-invoice-number"><b>INV #</b><span data-print="inventory_number"></span></div>
    <div class="pv-print-item pv-print-quality"><b>QUALITY</b><span data-print="quality"></span></div>
    <div class="pv-print-item pv-print-bags"><b>BAGS</b><span data-print="quantity"></span></div>
    <div class="pv-print-item pv-print-rate"><b>RATE</b><span data-print="unit_price"></span></div>
    <div class="pv-print-item pv-print-amount"><b>AMOUNT</b><span data-print="amount"></span></div>
    <div class="pv-print-item pv-print-freight"><b>FREIGHT RS</b><span data-print="bilty_amount"></span></div>
    <div class="pv-print-item pv-print-freight-paid"><b>FREIGHT PAID</b><span data-print="freight"></span></div>
    <div class="pv-print-item pv-print-bilty"><b>BILTY #</b><span data-print="booking_ref"></span></div>
    <div class="pv-print-item pv-print-details"><b>DETAILS</b><span data-print="details"></span></div>
  </div>
</section>

<div class="pv-ledger" id="purchase-ledger">
  <div class="pv-ledger-header">
    <div style="font-size:14px;font-weight:700;color:#0a0f1a">Saved Purchase Vouchers ({{ $entries->count() }})</div>
    <x-list-filter list="#purchase-ledger" placeholder="Supplier name, voucher, invoice, yarn" />
  </div>
  <div class="pv-table-scroll">
    <table class="pv-table">
      <thead><tr><th>Voucher #</th><th>Invoice Date</th><th>Supplier</th><th>Contract</th><th>Invoice Number</th><th>Yarn Quality</th><th>Received Qty</th><th>Amount</th><th>Action</th></tr></thead>
      <tbody>
        @forelse($entries as $entry)
        <tr data-list-row data-list-text="{{ $entry->party?->name }} {{ $entry->broker?->name }} {{ $entry->invoice_name }} {{ $entry->sold_to }}" data-list-date="{{ $entry->entry_date->toDateString() }}" data-list-amount="{{ (float) $entry->amount }}">
          <td>{{ $entry->voucher_number ?: $entry->reference ?: '—' }}</td>
          <td>{{ $entry->entry_date->format('d/m/Y') }}</td>
          <td>{{ $entry->party?->name ?: '—' }}</td>
          <td>{{ $entry->contract_number ?: '—' }}</td>
          <td>{{ $entry->inventory_number ?: '—' }}</td>
          <td>{{ $entry->yarn_type ?: $entry->description }} · {{ $entry->quality_code ?: 'No SKU' }}</td>
          <td>{{ rtrim(rtrim(number_format((float)$entry->quantity,3),'0'),'.') }}</td>
          <td>Rs {{ number_format((float)$entry->amount,2) }}</td>
          <td style="display:flex;gap:10px">
            <button type="button" class="pv-rowbtn purchase-print" data-entry='@json($entry)'>Print</button>
            <button type="button" class="pv-rowbtn purchase-edit" data-entry='@json($entry)'>Edit</button>
            <button type="button" class="pv-rowbtn del purchase-delete" data-id="{{ $entry->id }}">Delete</button>
          </td>
        </tr>
        @empty
        <tr class="empty-row"><td colspan="9">No data yet</td></tr>
        @endforelse
      </tbody>
    </table>
  </div>
</div>

<script>
(()=>{
  const form=document.getElementById('entry-form'),method=document.getElementById('method-field'),save=document.getElementById('save-button'),del=document.getElementById('delete-button'),delForm=document.getElementById('delete-form');
  form.noValidate=true;
  const focusFields=[...document.querySelectorAll('.purchase-focus')],amount=document.getElementById('amount');
  const purchaseContracts=@json($purchaseContractOptions);
  const suppliers={{ Illuminate\Support\Js::from($suppliers->map(fn($supplier)=>['id'=>$supplier->id,'code'=>$supplier->account_code,'name'=>$supplier->name,'type'=>$supplier->type])->values()) }};
  const brokers={{ Illuminate\Support\Js::from($brokers->map(fn($broker)=>['id'=>$broker->id,'code'=>$broker->account_code,'name'=>$broker->name,'type'=>$broker->type])->values()) }};
  const invoiceParties=@json($invoiceParties);
  const contractSearch=document.getElementById('contract-search'),contractId=document.getElementById('contract_number'),contractOptions=document.getElementById('contract-options');
  const supplierSearch=document.getElementById('supplier-search'),supplierId=document.getElementById('party_id'),supplierOptions=document.getElementById('supplier-options');
  const brokerSearch=document.getElementById('broker-search'),brokerId=document.getElementById('broker_id'),brokerOptions=document.getElementById('broker-options');
  let selected=null,contractAutocomplete,supplierAutocomplete,brokerAutocomplete;
  function formPrintData(){
    const value=id=>document.getElementById(id)?.value??'';
    return{
      voucher_number:value('voucher_number'),contract_number:contractId.value,entry_date:value('entry_date'),
      party_name:suppliers.find(party=>String(party.id)===String(supplierId.value))?.name||'',invoice_name:invoiceFields[0].name(),inventory_number:value('inventory_number'),
      quality:[value('quality_code'),value('yarn_type')].filter(Boolean).join(' '),quantity:value('quantity'),
      unit_price:value('unit_price'),amount:amount.value,bilty_amount:value('bilty_amount'),
      freight:value('freight')==='1'?'Yes':'0',booking_ref:value('booking_ref'),details:value('remarks')||value('description'),
    };
  }
  function entryPrintData(entry){
    return{
      voucher_number:entry.voucher_number||entry.reference,contract_number:entry.contract_number,entry_date:entry.entry_date,
      party_name:entry.party?.name||'',invoice_name:entry.invoice_name,inventory_number:entry.inventory_number,
      quality:[entry.quality_code,entry.yarn_type].filter(Boolean).join(' '),quantity:entry.quantity,
      unit_price:entry.unit_price,amount:entry.amount,bilty_amount:entry.bilty_amount,
      freight:entry.freight?'Yes':'0',booking_ref:entry.booking_ref,details:entry.remarks||entry.description,
    };
  }
  function renderPrint(data){
    const rawDate=String(data.entry_date||'').slice(0,10),date=rawDate?new Date(`${rawDate}T00:00:00`):null;
    const dateText=date&&!Number.isNaN(date.valueOf())?`${String(date.getMonth()+1).padStart(2,'0')}/${String(date.getDate()).padStart(2,'0')}/${String(date.getFullYear()).slice(-2)}`:'';
    const number=value=>value!==null&&value!==undefined&&value!==''?new Intl.NumberFormat('en-US',{maximumFractionDigits:2}).format(Number(value)||0):'';
    const values={...data,entry_date:dateText,quantity:number(data.quantity),unit_price:number(data.unit_price),amount:number(data.amount),bilty_amount:number(data.bilty_amount)};
    document.querySelectorAll('#purchase-print-sheet [data-print]').forEach(node=>{node.textContent=values[node.dataset.print]??''});
  }
  function purchasePaper(data){
    renderPrint(data);
    return window.fmPaper.fromSheet(document.getElementById('purchase-print-sheet'),`Godown Inward ${data.voucher_number||''}`.trim());
  }
  document.querySelectorAll('.purchase-print').forEach(button=>button.addEventListener('click',()=>window.fmPaper.print(purchasePaper(entryPrintData(JSON.parse(button.dataset.entry))))));
  form.addEventListener('submit',()=>{
    const typedContract=contractSearch.value.trim();
    const selectedContract=purchaseContracts.find(contract=>typedContract===contract.number||typedContract.startsWith(`${contract.number} · `));
    contractId.value=selectedContract?.number||'';
    contractSearch.setCustomValidity('');
  });
  const esc=value=>String(value??'').replace(/[&<>"']/g,char=>({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[char]));
  const normalize=value=>String(value??'').toLowerCase().replace(/[^a-z0-9]+/g,' ').trim();
  function editDistance(a,b){
    const rows=Array.from({length:a.length+1},(_,i)=>[i]);
    for(let j=0;j<=b.length;j++)rows[0][j]=j;
    for(let i=1;i<=a.length;i++)for(let j=1;j<=b.length;j++)rows[i][j]=Math.min(rows[i-1][j]+1,rows[i][j-1]+1,rows[i-1][j-1]+(a[i-1]===b[j-1]?0:1));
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
    const distances=words.map(word=>word.length<3?0:Math.min(...targets.map(target=>editDistance(word,target.slice(0,Math.max(target.length,word.length))))));
    if(distances.every((distance,index)=>distance===0||distance<=Math.max(1,Math.floor(words[index].length/3))))return 60-distances.reduce((total,distance)=>total+distance,0);
    return 0;
  }
  const NONE={none:true};
  function setupAutocomplete({input,optionsElement,items,getLabel,getSearchText,getDetail,onSelect,onClear,entity,firstType=null,noneLabel=null,noneDetail=''}){
    // `chosen` is true only while a real item is selected, so typing clears the dependent
    // fields only when it replaces an actual choice, never while the user is just searching.
    let matches=[],highlight=-1,chosen=false;
    function close(){optionsElement.hidden=true;input.setAttribute('aria-expanded','false');highlight=-1}
    function select(item){
      if(!item)return;
      if(item===NONE){input.value='';input.setCustomValidity('');if(chosen){chosen=false;onClear()}close();return}
      input.value=getLabel(item);
      input.setCustomValidity('');
      chosen=true;
      onSelect(item);
      close();
    }
    function render(){
      if(input.readOnly)return;
      const query=normalize(input.value);
      matches=items.map(item=>({item,score:matchScore(getSearchText(item),query)})).filter(result=>result.score>0).sort((a,b)=>b.score-a.score||(firstType?(b.item.type===firstType)-(a.item.type===firstType):0)||getLabel(a.item).localeCompare(getLabel(b.item))).map(result=>result.item);
      highlight=-1;
      optionsElement.innerHTML=matches.length
        ? matches.map((item,index)=>`<button type="button" class="pv-option" role="option" aria-selected="false" data-index="${index}"><strong>${esc(getLabel(item))}</strong><small>${esc(getDetail(item))}</small></button>`).join('')
        : `<div class="pv-empty">No matching ${entity.toLowerCase()} found</div>`;
      if(noneLabel){
        matches=[NONE,...matches];
        optionsElement.innerHTML=`<button type="button" class="pv-option" role="option" aria-selected="false" data-index="0"><strong>${esc(noneLabel)}</strong><small>${esc(noneDetail)}</small></button>`
          +optionsElement.innerHTML.replace(/data-index="(\d+)"/g,(_,i)=>`data-index="${Number(i)+1}"`);
      }
      optionsElement.hidden=false;
      input.setAttribute('aria-expanded','true');
      optionsElement.querySelectorAll('.pv-option').forEach(option=>{
        option.addEventListener('mousedown',event=>event.preventDefault());
        option.addEventListener('click',()=>select(matches[Number(option.dataset.index)]));
      });
    }
    function highlightOption(index){
      const options=[...optionsElement.querySelectorAll('.pv-option')];
      if(!options.length)return;
      highlight=(index+options.length)%options.length;
      options.forEach((option,i)=>{option.classList.toggle('active',i===highlight);option.setAttribute('aria-selected',i===highlight?'true':'false')});
      options[highlight].scrollIntoView({block:'nearest'});
    }
    input.addEventListener('input',()=>{
      if(chosen){chosen=false;onClear()}
      input.setCustomValidity(input.value.trim()?`Choose a ${entity.toLowerCase()} from the list or clear the field.`:'');
      render();
    });
    input.addEventListener('focus',render);
    input.addEventListener('blur',()=>setTimeout(close,150));
    input.addEventListener('keydown',event=>{
      if(['ArrowDown','ArrowUp','Enter','Escape'].includes(event.key)){event.preventDefault();event.stopPropagation()}
      if(event.key==='Escape'){close();return}
      if(event.key==='ArrowDown'){if(optionsElement.hidden)render();highlightOption(highlight+1);return}
      if(event.key==='ArrowUp'){if(optionsElement.hidden)render();highlightOption(highlight-1);return}
      if(event.key==='Enter'){
        // Empty box + Enter: nothing is picked, the page moves on to the next field.
        if(highlight<0&&!input.value.trim()){close();return}
        const item=highlight>=0?matches[highlight]:matches.find(match=>match!==NONE);
        if(!optionsElement.hidden&&item)select(item);
      }
    });
    return {
      // After the form is put back (F8 / Undo): is an item selected right now?
      markChosen(value){chosen=Boolean(value)},
      setSelected(item,readOnly=false,emptyValue=''){
        input.value=item?getLabel(item):emptyValue;
        input.readOnly=readOnly;
        input.setCustomValidity('');
        chosen=Boolean(item);
        if(item)onSelect(item);else onClear();
        close();
      },
    };
  }
  const partyLabel=party=>party.code?`${party.code} · ${party.name}`:party.name;
  contractAutocomplete=setupAutocomplete({
    input:contractSearch,optionsElement:contractOptions,items:purchaseContracts,
    getLabel:contract=>`${contract.number} · ${contract.party_name||'No supplier'}`,
    getSearchText:contract=>`${contract.number} ${contract.party_name||''} ${contract.broker_name||''} ${contract.yarn_type||''} ${contract.description||''}`,
    getDetail:contract=>`${contract.yarn_type||contract.description||'Purchase contract'} · ${contract.date||''}`,
    onSelect:contract=>loadContract(contract),
    onClear:()=>loadContract(null),
    entity:'Purchase contract',
    noneLabel:'No contract',
    noneDetail:'Enter supplier, quality and rate yourself',
  });
  // Every party box finds any party by code, name or type.
  const partyText=party=>`${party.code||''} ${party.name} ${party.type||''}`;
  const rememberParty=party=>[suppliers,brokers,invoiceParties].forEach(list=>{if(!list.some(item=>String(item.id)===String(party.id)))list.push(party)});
  supplierAutocomplete=setupAutocomplete({
    input:supplierSearch,optionsElement:supplierOptions,items:suppliers,
    getLabel:partyLabel,getSearchText:partyText,getDetail:party=>party.type,firstType:'Supplier',
    onSelect:supplier=>{supplierId.value=supplier.id},
    onClear:()=>{supplierId.value=''},
    entity:'Party',
  });
  brokerAutocomplete=setupAutocomplete({
    input:brokerSearch,optionsElement:brokerOptions,items:brokers,
    getLabel:partyLabel,getSearchText:partyText,getDetail:party=>party.type,firstType:'Broker',
    onSelect:broker=>{brokerId.value=broker.id},
    onClear:()=>{brokerId.value=''},
    entity:'Party',
  });
  brokerSearch.addBroker=brokerSearch.addParty=broker=>{rememberParty(broker);brokerAutocomplete.setSelected(broker);form.dataset.dirty='true'};
  const invoiceFields=[['invoice_name','invoice_party_id','invoice-name-options'],['sold_to','sold_to_party_id','sold-to-options']].map(([inputId,hiddenId,optionsId])=>{
    const input=document.getElementById(inputId),hidden=document.getElementById(hiddenId);
    const autocomplete=setupAutocomplete({
      input,optionsElement:document.getElementById(optionsId),items:invoiceParties,
      getLabel:partyLabel,getSearchText:partyText,getDetail:party=>party.type,
      onSelect:party=>{hidden.value=party.id},
      onClear:()=>{hidden.value=''},
      entity:'Party',
    });
    const field={
      input,hidden,autocomplete,
      name:()=>invoiceParties.find(party=>String(party.id)===String(hidden.value))?.name||input.value,
      // An old voucher can hold a name that is not a saved party; it stays as text until a party is chosen.
      load(id,name){autocomplete.setSelected(invoiceParties.find(party=>String(party.id)===String(id))||null);if(!hidden.value)input.value=name||''},
      check(){input.setCustomValidity(input.value.trim()&&!hidden.value&&input.value!==(selected?.[inputId]??null)?'Choose a party from the list, press + to add it, or clear the field.':'')},
    };
    input.addParty=party=>{rememberParty(party);autocomplete.setSelected(party);form.dataset.dirty='true'};
    return field;
  });
  supplierSearch.addParty=supplier=>{rememberParty(supplier);supplierAutocomplete.setSelected(supplier);form.dataset.dirty='true'};
  const amountHelp=document.getElementById('amount-help'),amountHelpText=amountHelp.textContent;
  // Bags of the chosen contract already received, without the voucher that is open now.
  function contractBags(contract){
    const own=selected&&selected.contract_number===contract.number?Number(selected.quantity)||0:0;
    const total=Number(contract.quantity)||0,done=Math.max(0,contract.done-own);
    return {total,done,left:total-done};
  }
  function showContractBags(){
    const note=document.getElementById('contract-bags'),contract=purchaseContracts.find(item=>item.number===contractId.value);
    note.hidden=!contract;
    if(!contract)return;
    const {total,done,left}=contractBags(contract),typed=Number(document.getElementById('quantity').value)||0,after=left-typed;
    note.classList.toggle('over',after<0);
    note.innerHTML=`Contract <b>${total}</b> bags · Received <b>${done}</b> · Left to receive <b>${Math.max(0,left)}</b>`
      +(left<0?`<br>Already received ${-left} bags more than the contract`:typed?`<br>${after<0?`This voucher is ${-after} bags more than what is left`:`After this voucher (${typed}): <b>${after}</b> left`}`:left===0?'<br>All bags of this contract are received':'');
  }
  function calc(){showContractBags();amountHelp.textContent=amountHelpText;const q=document.getElementById('quantity').value,p=document.getElementById('unit_price').value;if(!q||!p){amount.value='';return}const base=Math.round((Number(q)||0)*(Number(p)||0)*100)/100,tax=Math.round(base*(Number(document.getElementById('tax_percent').value)||0))/100;amount.value=(base+tax).toFixed(2);if(tax>0)amountHelp.textContent=`Rs ${base.toFixed(2)} + tax Rs ${tax.toFixed(2)}`}
  function syncContractFields(show=Boolean(document.getElementById('contract-date').value||document.getElementById('contract-quantity').value)){
    document.querySelectorAll('.pv-contract-only').forEach(field=>{field.hidden=!show});
  }
  function loadContract(contract){
    // Contract Date / Qty / Amount only mean something when a contract is chosen.
    syncContractFields(Boolean(contract));
    const quantity=document.getElementById('quantity');
    if(!contract){
      contractId.value='';
      for(const id of ['contract-date','contract-quantity','contract-amount','party_id','broker_id','description','yarn_type','quality_code','quantity','unit_price','notes'])document.getElementById(id).value='';
      supplierAutocomplete.setSelected(null);
      brokerAutocomplete.setSelected(null);
      for(const id of ['description','yarn_type','quality_code','unit_price','notes'])document.getElementById(id).readOnly=false;
      calc();
      return;
    }
    contractId.value=contract.number;
    document.getElementById('contract-date').value=contract.date||'';
    document.getElementById('contract-quantity').value=String(Number(contract.quantity));
    document.getElementById('contract-amount').value=Number(contract.amount).toFixed(2);
    const supplier=suppliers.find(party=>String(party.id)===String(contract.party_id));
    supplierAutocomplete.setSelected(supplier||null,true,'No supplier in contract');
    const contractBroker=contract.broker_id?brokers.find(party=>String(party.id)===String(contract.broker_id))||{id:contract.broker_id,name:contract.broker_name}:null;
    brokerAutocomplete.setSelected(contractBroker,true,'No broker in contract');
    document.getElementById('description').value=contract.description||contract.yarn_type||'Purchase voucher';
    document.getElementById('yarn_type').value=contract.yarn_type||'';
    document.getElementById('quality_code').value=contract.quality_code||'';
    const {left}=contractBags(contract);
    quantity.value=left>0?left:'';
    document.getElementById('unit_price').value=contract.unit_price;
    document.getElementById('notes').value=contract.notes||'';
    for(const id of ['description','yarn_type','quality_code','unit_price','notes'])document.getElementById(id).readOnly=true;
    calc();
  }
  document.querySelectorAll('.purchase-calc').forEach(e=>e.addEventListener('input',calc));
  function clear(){selected=null;form.action='{{ route('business.store',$pageKey) }}';method.value='POST';save.textContent='Save Purchase Voucher';del.hidden=true;form.reset();contractAutocomplete.setSelected(null);invoiceFields.forEach(field=>field.load(null,''));document.getElementById('entry_date').value='{{ now()->toDateString() }}';calc();form.dataset.dirty='false';focusFields[0]?.focus()}
  document.getElementById('new-purchase-bottom').addEventListener('click',clear);
  function remove(id){if(confirm('Delete this purchase voucher?')){delForm.action=`{{ url('/business/'.$pageKey) }}/${id}`;delForm.requestSubmit()}}
  del.addEventListener('click',()=>selected&&remove(selected.id));
  document.querySelectorAll('.purchase-delete').forEach(b=>b.addEventListener('click',()=>remove(b.dataset.id)));
  const wholeBags=value=>value===null||value===undefined||value===''?'':String(Number(value));
  function loadEntry(e){
    selected=e;form.action=`{{ url('/business/'.$pageKey) }}/${e.id}`;method.value='PUT';save.textContent='Update Purchase Voucher';del.hidden=false;
    contractAutocomplete.setSelected(null);
    for(const field of form.querySelectorAll('[name]'))if(e[field.name]!==undefined&&field.type!=='hidden')field.type==='checkbox'?field.checked=Boolean(e[field.name]):field.value=e[field.name]??'';
    document.getElementById('entry_date').value=e.entry_date?.slice(0,10)||'';
    document.getElementById('description').value=e.description??'';
    const contract=purchaseContracts.find(item=>item.number===e.contract_number);
    if(contract){
      contractAutocomplete.setSelected(contract);
    }else{
      supplierAutocomplete.setSelected(suppliers.find(party=>String(party.id)===String(e.party_id))||null);
      brokerAutocomplete.setSelected(brokers.find(party=>String(party.id)===String(e.broker_id))||null);
    }
    invoiceFields[0].load(e.invoice_party_id,e.invoice_name);invoiceFields[1].load(e.sold_to_party_id,e.sold_to);
    document.getElementById('tax_percent').value=Number(e.tax_percent)||'';
    document.getElementById('quantity').value=wholeBags(e.quantity);
    calc();form.dataset.dirty='false';focusFields[0]?.focus();
  }
  document.querySelectorAll('.purchase-edit').forEach(b=>b.addEventListener('click',()=>loadEntry(JSON.parse(b.dataset.entry))));
  window.entryPage={
    paper:()=>purchasePaper(selected?entryPrintData(selected):formPrintData()),
    clear,
    load:loadEntry,
    refresh:()=>{contractAutocomplete.markChosen(contractId.value);supplierAutocomplete.markChosen(supplierId.value);brokerAutocomplete.markChosen(brokerId.value);invoiceFields.forEach(field=>field.autocomplete.markChosen(field.hidden.value));calc();syncContractFields()},
    getState:()=>selected,
    setState:value=>{selected=value??null},
    firstField:()=>focusFields.find(field=>!field.readOnly),
  };
  focusFields.forEach((f,i)=>f.addEventListener('keydown',event=>{if(event.key==='Enter'){event.preventDefault();i===focusFields.length-1?form.requestSubmit():focusFields[i+1]?.focus()}}));
  form.addEventListener('input',()=>form.dataset.dirty='true');form.addEventListener('change',()=>form.dataset.dirty='true');
  form.addEventListener('submit',event=>{
    contractSearch.setCustomValidity(contractSearch.value.trim()&&!contractId.value?'Choose a purchase contract from the list.':'');
    supplierSearch.setCustomValidity(supplierSearch.value.trim()&&!supplierId.value?'Choose a supplier from the list or clear the field.':'');
    brokerSearch.setCustomValidity(!contractId.value&&brokerSearch.value.trim()&&!brokerId.value?'Choose a broker from the list or clear the field.':'');
    invoiceFields.forEach(field=>field.check());
    const invalid=[contractSearch,supplierSearch,brokerSearch,...invoiceFields.map(field=>field.input)].find(input=>!input.checkValidity());
    if(invalid){event.preventDefault();invalid.reportValidity()}
  });
  document.addEventListener('keydown',event=>{if(event.key!=='Escape')return;if(document.activeElement.matches('input,select,textarea')){event.preventDefault();document.activeElement.blur();return}if(form.dataset.dirty==='true'&&!confirm('Discard unsaved purchase voucher changes?'))return;location.href='{{ route('dashboard') }}'});
  const initialContract=purchaseContracts.find(contract=>contract.number===contractId.value);
  if(initialContract){
    const receivedQuantity=document.getElementById('quantity').value;
    contractAutocomplete.setSelected(initialContract);
    if(receivedQuantity)document.getElementById('quantity').value=receivedQuantity;
  }else{
    supplierAutocomplete.setSelected(suppliers.find(party=>String(party.id)===String(supplierId.value))||null);
    brokerAutocomplete.setSelected(brokers.find(party=>String(party.id)===String(brokerId.value))||null);
  }
  invoiceFields.forEach(field=>field.load(field.hidden.value,field.input.value));
  calc();focusFields[0]?.focus();
})();
</script>
