<style>
/* ===== SALE VOUCHER ===== */
.sv-toolbar{display:flex;gap:8px;flex-wrap:wrap;margin-bottom:16px;align-items:center}
.sv-toolbar a,.sv-toolbar button{height:36px;padding:0 14px;border:1px solid #d1d9e0;border-radius:7px;background:#fff;color:#0a0f1a;font-size:12.5px;font-weight:600;cursor:pointer;text-decoration:none;transition:all .12s;display:inline-flex;align-items:center;gap:5px}
.sv-toolbar a:hover,.sv-toolbar button:hover{border-color:#8DFFF9;background:#f7fcfc}

.sv-panel{background:#fff;border:1px solid #e2e8f0;border-radius:14px;overflow:hidden;box-shadow:0 4px 16px rgba(0,0,0,.07);margin-bottom:20px}
.sv-head{padding:20px 26px;background:linear-gradient(135deg,#f8f4ff 0%,#edfffe 100%);border-bottom:1px solid #e2e8f0}
.sv-head-row{display:flex;justify-content:space-between;align-items:center;gap:12px;margin-bottom:18px}
.sv-title{font-size:19px;font-weight:800;letter-spacing:.3px;color:#0a0f1a;display:flex;align-items:center;gap:10px}
.sv-title::before{content:'';display:block;width:4px;height:22px;background:#8DFFF9;border-radius:2px}
.sv-head-actions{display:flex;gap:8px}
.sv-head-actions button{height:36px;padding:0 14px;border:1px solid #d1d9e0;border-radius:7px;background:#fff;color:#0a0f1a;font-size:12px;font-weight:600;cursor:pointer;transition:all .12s}
.sv-head-actions button:hover{background:#0a0f1a;color:#8DFFF9;border-color:#0a0f1a}
.sv-head-grid{display:grid;grid-template-columns:repeat(5,minmax(0,1fr));gap:12px}
.sv-head-grid .span2{grid-column:span 2}
.sv-head-grid .span3{grid-column:span 3}

.sv-field{display:flex;flex-direction:column;gap:4px}
.sv-field label{font-size:10.5px;font-weight:700;text-transform:uppercase;letter-spacing:.4px;color:#64748b}
.sv-field input,.sv-field select{width:100%;height:38px;padding:0 10px;border:1px solid #d1d9e0;border-radius:7px;background:#fff;color:#0a0f1a;font-size:12.5px;transition:all .15s}
.sv-field input:focus,.sv-field select:focus{outline:none;border-color:#00C9C0;box-shadow:0 0 0 3px rgba(141,255,249,.18)}

.sv-body{padding:18px 26px;background:#f8fafc}
/* Line header */
.sv-line-labels{display:grid;grid-template-columns:.65fr 1.4fr 1.1fr .65fr .8fr .9fr;gap:8px;padding:0 4px 8px;font-size:9.5px;font-weight:700;text-transform:uppercase;letter-spacing:.5px;color:#64748b}
.sv-line-fields{display:grid;grid-template-columns:.65fr 1.4fr 1.1fr .65fr .8fr .9fr;gap:8px;align-items:end}
.sv-line-fields .sv-field input{min-width:0}

.sv-summary{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:12px;margin-top:14px;align-items:end}
.sv-lifted-row{display:flex;align-items:center;gap:8px;padding:10px 4px;font-size:12.5px;color:#374151}
.sv-lifted-row input{width:17px;height:17px;accent-color:#00C9C0}
.sv-total-box{padding:12px 16px;background:#0a0f1a;color:#fff;border-radius:9px;border-left:3px solid #8DFFF9}
.sv-total-box .label{font-size:10px;font-weight:600;text-transform:uppercase;letter-spacing:.5px;color:#8DFFF9}
.sv-total-box .amount{font-size:20px;font-weight:800;margin-top:5px}

.sv-actions{display:flex;gap:9px;margin-top:16px;flex-wrap:wrap}
.sv-btn{height:40px;padding:0 18px;border:1px solid #d1d9e0;border-radius:8px;background:#fff;color:#0a0f1a;font-size:13px;font-weight:600;cursor:pointer;transition:all .15s;white-space:nowrap}
.sv-btn:hover{background:#f7f9fc;border-color:#00C9C0}
.sv-btn:focus-visible{outline:2px solid #8DFFF9;outline-offset:2px}
.sv-btn.primary{background:#0a0f1a;color:#8DFFF9;border-color:#0a0f1a}
.sv-btn.primary:hover{background:#1e293b}
.sv-btn.danger{color:#dc2626;border-color:#fca5a5}

/* Ledger section */
.sv-ledger{background:#fff;border:1px solid #e2e8f0;border-radius:14px;overflow:hidden;box-shadow:0 2px 8px rgba(0,0,0,.04)}
.sv-ledger-header{padding:16px 22px;border-bottom:1px solid #f1f5f9;display:flex;align-items:center;justify-content:space-between;gap:12px;flex-wrap:wrap}
.sv-ledger-title{font-size:14px;font-weight:700;color:#0a0f1a}
.sv-search{display:flex;gap:8px}
.sv-search input{height:36px;padding:0 11px;border:1px solid #d1d9e0;border-radius:7px;min-width:240px;font-size:12.5px}
.sv-search input:focus{outline:none;border-color:#00C9C0;box-shadow:0 0 0 3px rgba(141,255,249,.18)}
.sv-table-scroll{overflow:auto}
.sv-table{width:100%;border-collapse:collapse;font-size:12px;white-space:nowrap}
.sv-table th{padding:9px 13px;background:#f8fafc;color:#94a3b8;font-size:10px;font-weight:700;text-transform:uppercase;letter-spacing:.5px;border-bottom:1px solid #f1f5f9;text-align:left}
.sv-table td{padding:10px 13px;border-bottom:1px solid #f8fafc;color:#374151}
.sv-table tbody tr:hover{background:#fafcff}
.sv-table .empty-row td{text-align:center;padding:28px;color:#94a3b8;font-style:italic}
.sv-rowbtn{border:0;background:transparent;color:#00C9C0;font-size:12px;font-weight:600;cursor:pointer;text-decoration:underline;padding:0}
.sv-rowbtn.del{color:#dc2626}

@media(max-width:900px){.sv-head-grid{grid-template-columns:repeat(3,minmax(0,1fr))}.sv-head-grid .span2,.sv-head-grid .span3{grid-column:auto}.sv-line-labels{display:none}.sv-line-fields{grid-template-columns:repeat(3,minmax(0,1fr))}.sv-summary{grid-template-columns:repeat(2,minmax(0,1fr))}}
@media(max-width:560px){.sv-head-grid{grid-template-columns:repeat(2,minmax(0,1fr))}.sv-line-fields{grid-template-columns:repeat(2,minmax(0,1fr))}.sv-summary{grid-template-columns:1fr}.sv-head-row{flex-direction:column;align-items:flex-start}.sv-head{padding:16px}.sv-body{padding:14px 16px}}
</style>

<div class="sv-toolbar">
  <button type="button" onclick="window.print()">🖨 Print</button>
  <a href="{{ route('parties.index') }}">+ Add Account</a>
  <a href="{{ route('business.page','inventory-management') }}">Stock</a>
  <button type="button" onclick="document.getElementById('sv-ledger').scrollIntoView({behavior:'smooth'})">View Ledger</button>
</div>

<div class="sv-panel">
  <form id="entry-form" method="post" action="{{ route('business.store',$pageKey) }}">
    @csrf
    <input type="hidden" id="method-field" name="_method" value="POST">

    <div class="sv-head">
      <div class="sv-head-row">
        <div class="sv-title">SALE VOUCHER (D.O.)</div>
        <div class="sv-head-actions">
          <button type="button" id="new-button">New Voucher</button>
          <button type="button" onclick="document.getElementById('entry-form').requestSubmit()" style="background:#0a0f1a;color:#8DFFF9;border-color:#0a0f1a">Save Voucher</button>
        </div>
      </div>
      <div class="sv-head-grid">
        <div class="sv-field"><label>Voucher #</label><input class="voucher-focus" id="voucher_number" name="voucher_number" maxlength="60" readonly value="{{ old('voucher_number', $suggestedVoucherNumber) }}"></div>
        <div class="sv-field"><label>Date *</label><input class="voucher-focus" id="entry_date" name="entry_date" type="date" required value="{{ old('entry_date',now()->toDateString()) }}"></div>
        <div class="sv-field"><label>Contract # *</label>
          <select class="voucher-focus" id="contract_number" name="contract_number" required>
            <option value="">Select contract</option>
            @foreach($saleContracts as $contract)
            <option value="{{ $contract->contract_number }}" data-buyer="{{ $contract->party_id }}" data-broker="{{ $contract->broker_id }}" data-yarn="{{ $contract->yarn_type }}" data-rate="{{ $contract->unit_price }}" data-remaining="{{ $contract->remaining_quantity }}" @selected(old('contract_number')===$contract->contract_number)>{{ $contract->contract_number }} · {{ $contract->party?->name }} · {{ number_format((float)$contract->remaining_quantity,3) }} bags left</option>
            @endforeach
          </select>
        </div>
        <div class="sv-field"><label>D.O. # *</label><input class="voucher-focus" id="delivery_order_number" name="delivery_order_number" maxlength="60" required value="{{ old('delivery_order_number') }}"></div>
        <div class="sv-field"><label>Buyer *</label>
          <select class="voucher-focus" id="party_id" name="party_id" required>
            <option value="">Select buyer</option>
            @foreach($buyers as $buyer)<option value="{{ $buyer->id }}" @selected(old('party_id')==$buyer->id)>{{ $buyer->name }}</option>@endforeach
          </select>
        </div>
        <div class="sv-field"><label>Broker</label>
          <select class="voucher-focus" id="broker_id" name="broker_id">
            <option value="">Select broker</option>
            @foreach($brokers as $broker)<option value="{{ $broker->id }}" @selected(old('broker_id')==$broker->id)>{{ $broker->name }}</option>@endforeach
          </select>
        </div>
        <div class="sv-field"><label>Due Date</label><input class="voucher-focus" id="due_date" name="due_date" type="date" value="{{ old('due_date') }}"></div>
        <div class="sv-field"><label>Bkg P/B</label><input class="voucher-focus" id="booking_ref" name="booking_ref" maxlength="60" value="{{ old('booking_ref') }}"></div>
        <div class="sv-field span2"><label>Narration / Quality Description *</label><input class="voucher-focus" id="description" name="description" maxlength="200" required value="{{ old('description') }}" placeholder="Yarn / quality description"></div>
        <div class="sv-field"><label>Invoice / Inventory #</label><input class="voucher-focus" id="inventory_number" name="inventory_number" maxlength="60" value="{{ old('inventory_number') }}"></div>
        <div class="sv-field"><label>Voucher Type</label>
          <select class="voucher-focus" id="entry_type" name="entry_type">
            <option value="Outward">Outward / D.O.</option>
            <option value="Debit Slip">Debit Slip</option>
          </select>
        </div>
      </div>
    </div>

    <div class="sv-body">
      <div class="sv-line-labels"><span>Code</span><span>Quality Description</span><span>Narration</span><span>Qty</span><span>X-Price</span><span>X-Amount</span></div>
      <div class="sv-line-fields">
        <div class="sv-field"><label>Code</label><input class="voucher-focus" id="quality_code" name="quality_code" maxlength="40" value="{{ old('quality_code') }}" placeholder="Code"></div>
        <div class="sv-field"><label>Quality Description</label><input class="voucher-focus" id="yarn_type" name="yarn_type" maxlength="100" value="{{ old('yarn_type') }}" placeholder="Yarn type"></div>
        <div class="sv-field"><label>Narration</label><input class="voucher-focus" id="line_narration" name="line_narration" maxlength="200" value="{{ old('line_narration') }}"></div>
        <div class="sv-field"><label>Qty *</label><input class="voucher-focus calc" id="quantity" name="quantity" type="number" step="0.001" min="0" required value="{{ old('quantity') }}"></div>
        <div class="sv-field"><label>X-Price *</label><input class="voucher-focus calc" id="unit_price" name="unit_price" type="number" step="0.01" min="0" required value="{{ old('unit_price') }}"></div>
        <div class="sv-field"><label>X-Amount</label><input id="line_amount" type="number" readonly value="" placeholder="Auto"></div>
      </div>

      <div class="sv-summary">
        <div class="sv-field"><label>Tax %</label><input class="voucher-focus calc" id="tax_percent" name="tax_percent" type="number" step="0.01" min="0" max="100" value="{{ old('tax_percent') }}" placeholder="Optional"></div>
        <div class="sv-field"><label>Rate</label><input class="voucher-focus" id="tax_rate" name="tax_rate" type="number" step="0.01" min="0" value="{{ old('tax_rate') }}"></div>
        <div class="sv-field"><label>Sales Tax</label><input id="sales_tax_display" type="number" readonly value="" placeholder="Auto"></div>
        <div class="sv-field"><label>Incl. Amount</label><input class="voucher-focus" id="amount" name="amount" type="number" readonly value="" placeholder="Auto"></div>
      </div>

      <input type="hidden" id="reference" name="reference" value="">
      <input type="hidden" id="lifted" name="lifted" value="0">
      <input type="hidden" id="notes" name="notes" value="">

      <div style="display:flex;align-items:center;justify-content:space-between;gap:16px;margin-top:14px;flex-wrap:wrap">
        <label class="sv-lifted-row"><input class="voucher-focus" id="lifted-check" type="checkbox" value="1"> D.O. lifted / dispatched</label>
        <div class="sv-total-box"><div class="label">Invoice Total</div><div class="amount" id="total-text">—</div></div>
      </div>

      <div class="sv-actions">
        <button class="sv-btn primary" id="save-button">Save Voucher</button>
        <button class="sv-btn" type="button" id="new-voucher-button">New</button>
        <button class="sv-btn danger" type="button" id="delete-button" hidden>Delete Voucher</button>
      </div>
    </div>
  </form>
  <form method="post" id="delete-form" hidden>@csrf @method('DELETE')</form>
</div>

<!-- Ledger -->
<div class="sv-ledger" id="sv-ledger">
  <div class="sv-ledger-header">
    <div class="sv-ledger-title">Saved Sale Vouchers / D.O.s ({{ $entries->count() }})</div>
    <form class="sv-search" method="get">
      <input name="search" type="search" placeholder="Search voucher, buyer, D.O. or yarn quality" value="{{ request('search') }}">
      <button class="sv-btn">Search</button>
    </form>
  </div>
  <div class="sv-table-scroll">
    <table class="sv-table">
      <thead><tr><th>Voucher #</th><th>Date</th><th>Buyer</th><th>Broker</th><th>DO #</th><th>Yarn / Quality</th><th>Qty</th><th>Amount</th><th>Lifted</th><th>Action</th></tr></thead>
      <tbody>
        @forelse($entries as $entry)
        <tr>
          <td>{{ $entry->voucher_number ?: $entry->reference ?: '—' }}</td>
          <td>{{ $entry->entry_date->format('d/m/Y') }}</td>
          <td>{{ $entry->party?->name ?: '—' }}</td>
          <td>{{ $entry->broker?->name ?: '—' }}</td>
          <td>{{ $entry->delivery_order_number ?: '—' }}</td>
          <td>{{ $entry->yarn_type ?: $entry->description }}</td>
          <td>{{ number_format((float)$entry->quantity,3) }}</td>
          <td>Rs {{ number_format((float)$entry->amount,2) }}</td>
          <td>{{ $entry->lifted?'Yes':'No' }}</td>
          <td style="display:flex;gap:10px">
            <button type="button" class="sv-rowbtn edit-entry" data-entry='@json($entry)'>Edit</button>
            <button type="button" class="sv-rowbtn del delete-entry" data-id="{{ $entry->id }}">Delete</button>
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
const focusFields=[...document.querySelectorAll('.voucher-focus')],calcFields=[...document.querySelectorAll('.calc')];
const amountInput=document.getElementById('amount'),liftedHidden=document.getElementById('lifted'),liftedCheck=document.getElementById('lifted-check');
let selected=null;

function calc(){
  const qtyValue=document.getElementById('quantity').value,
        priceValue=document.getElementById('unit_price').value;
  if(!qtyValue||!priceValue){document.getElementById('line_amount').value='';document.getElementById('sales_tax_display').value='';amountInput.value='';document.getElementById('total-text').textContent='—';return}
  const qty=Number(qtyValue)||0,
        price=Number(priceValue)||0,
        taxPct=Number(document.getElementById('tax_percent').value)||0,
        base=qty*price,tax=Math.round(base*taxPct)/100;
  document.getElementById('line_amount').value=base.toFixed(2);
  document.getElementById('sales_tax_display').value=tax.toFixed(2);
  amountInput.value=(base+tax).toFixed(2);
  document.getElementById('total-text').textContent='Rs '+(base+tax).toFixed(2);
}
calcFields.forEach(f=>f.addEventListener('input',calc));
liftedCheck.addEventListener('change',()=>liftedHidden.value=liftedCheck.checked?'1':'0');

function clearForm(){
  selected=null;form.action='{{ route('business.store',$pageKey) }}';method.value='POST';
  save.textContent='Save Voucher';del.hidden=true;form.reset();
  document.getElementById('entry_date').value='{{ now()->toDateString() }}';
  document.getElementById('tax_percent').value='';liftedHidden.value='0';
  calc();form.dataset.dirty='false';focusFields[0]?.focus();
}
document.getElementById('new-button').addEventListener('click',clearForm);
document.getElementById('new-voucher-button').addEventListener('click',clearForm);

document.querySelectorAll('.edit-entry').forEach(b=>b.addEventListener('click',()=>{
  const entry=JSON.parse(b.dataset.entry);selected=entry;
  form.action=`{{ url('/business/'.$pageKey) }}/${entry.id}`;method.value='PUT';
  save.textContent='Update Voucher';del.hidden=false;
  for(const field of form.querySelectorAll('[name]'))if(entry[field.name]!==undefined&&field.type!=='hidden')field.value=entry[field.name]??'';
  document.getElementById('entry_date').value=entry.entry_date?.slice(0,10)||'';
  document.getElementById('due_date').value=entry.due_date?.slice(0,10)||'';
  liftedCheck.checked=Boolean(entry.lifted);liftedHidden.value=liftedCheck.checked?'1':'0';
  calc();form.dataset.dirty='false';focusFields[0]?.focus();
}));

function removeEntry(id){if(confirm('Delete this sale voucher?')){deleteForm.action=`{{ url('/business/'.$pageKey) }}/${id}`;deleteForm.requestSubmit()}}
document.querySelectorAll('.delete-entry').forEach(b=>b.addEventListener('click',()=>removeEntry(b.dataset.id)));
del.addEventListener('click',()=>selected&&removeEntry(selected.id));

focusFields.forEach((field,i)=>field.addEventListener('keydown',e=>{if(e.key==='Enter'){e.preventDefault();i===focusFields.length-1?form.requestSubmit():focusFields[i+1]?.focus()}}));
document.getElementById('contract_number').addEventListener('change',event=>{
  const option=event.target.selectedOptions[0];if(!option?.value)return;
  for(const [id,value] of [['party_id',option.dataset.buyer],['broker_id',option.dataset.broker],['yarn_type',option.dataset.yarn],['unit_price',option.dataset.rate]]){
    const field=document.getElementById(id);if(field&&value)field.value=value;
  }
});
form.addEventListener('input',()=>form.dataset.dirty='true');
form.addEventListener('change',()=>form.dataset.dirty='true');
document.addEventListener('keydown',e=>{
  if(e.key!=='Escape')return;
  if(document.activeElement.matches('input,select,textarea')){e.preventDefault();document.activeElement.blur();return}
  if(form.dataset.dirty==='true'&&!confirm('Discard unsaved voucher changes?'))return;
  location.href='{{ route('dashboard') }}';
});
focusFields[0]?.focus();calc();
})();
</script>
