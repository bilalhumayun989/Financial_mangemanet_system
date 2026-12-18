<style>
/* ===== PURCHASE VOUCHER ===== */
.pv-toolbar{display:flex;gap:8px;flex-wrap:wrap;margin-bottom:16px}
.pv-toolbar a,.pv-toolbar button{height:36px;padding:0 14px;border:1px solid #d1d9e0;border-radius:7px;background:#fff;color:#0a0f1a;font-size:12.5px;font-weight:600;cursor:pointer;text-decoration:none;transition:all .12s;display:inline-flex;align-items:center;gap:5px}
.pv-toolbar a:hover,.pv-toolbar button:hover{border-color:#8DFFF9;background:#f7fcfc}

.pv-panel{background:#fff;border:1px solid #e2e8f0;border-radius:14px;overflow:hidden;box-shadow:0 4px 16px rgba(0,0,0,.07);margin-bottom:20px}
.pv-head{padding:20px 26px;background:linear-gradient(135deg,#f4f8ff 0%,#edfffe 100%);border-bottom:1px solid #e2e8f0}
.pv-head-row{display:flex;justify-content:space-between;align-items:center;gap:12px;margin-bottom:18px}
.pv-title{font-size:19px;font-weight:800;letter-spacing:.3px;color:#0a0f1a;display:flex;align-items:center;gap:10px}
.pv-title::before{content:'';display:block;width:4px;height:22px;background:#8DFFF9;border-radius:2px}
.pv-head-actions{display:flex;gap:8px}
.pv-head-actions button{height:36px;padding:0 14px;border:1px solid #d1d9e0;border-radius:7px;background:#fff;color:#0a0f1a;font-size:12px;font-weight:600;cursor:pointer;transition:all .12s}
.pv-head-actions .primary-btn{background:#0a0f1a;color:#8DFFF9;border-color:#0a0f1a}
.pv-head-actions .primary-btn:hover{background:#1e293b}

.pv-grid{display:grid;grid-template-columns:repeat(6,minmax(0,1fr));gap:11px 13px}
.pv-grid .span2{grid-column:span 2}
.pv-grid .span3{grid-column:span 3}
.pv-grid .span4{grid-column:span 4}
.pv-field{display:flex;flex-direction:column;gap:4px}
.pv-field label{font-size:10.5px;font-weight:700;text-transform:uppercase;letter-spacing:.4px;color:#64748b}
.pv-field input,.pv-field select{width:100%;height:37px;padding:0 10px;border:1px solid #d1d9e0;border-radius:7px;background:#fff;color:#0a0f1a;font-size:12.5px;transition:all .15s}
.pv-field input:focus,.pv-field select:focus{outline:none;border-color:#00C9C0;box-shadow:0 0 0 3px rgba(141,255,249,.18)}

.pv-body{padding:18px 26px;background:#f8fafc}
.pv-line-labels{display:grid;grid-template-columns:.62fr 1.2fr 1fr .65fr .75fr .85fr;gap:8px;padding:0 3px 8px;font-size:9.5px;font-weight:700;text-transform:uppercase;letter-spacing:.5px;color:#64748b}
.pv-line-fields{display:grid;grid-template-columns:.62fr 1.2fr 1fr .65fr .75fr .85fr;gap:8px;align-items:end}
.pv-line-fields .pv-field input{min-width:0}

.pv-summary{display:grid;grid-template-columns:repeat(6,minmax(0,1fr));gap:11px;margin-top:14px;align-items:end}
.pv-check{display:flex;align-items:center;gap:8px;padding:9px 2px;color:#374151;font-size:12.5px}
.pv-check input{width:16px;height:16px;accent-color:#00C9C0}
.pv-total-box{padding:12px 16px;background:#0a0f1a;color:#fff;border-radius:9px;border-left:3px solid #8DFFF9;grid-column:span 2}
.pv-total-box .label{font-size:10px;font-weight:600;text-transform:uppercase;letter-spacing:.5px;color:#8DFFF9}
.pv-total-box .amount{font-size:20px;font-weight:800;margin-top:5px}

.pv-actions{display:flex;gap:9px;margin-top:16px;flex-wrap:wrap}
.pv-btn{height:40px;padding:0 18px;border:1px solid #d1d9e0;border-radius:8px;background:#fff;color:#0a0f1a;font-size:13px;font-weight:600;cursor:pointer;transition:all .15s;white-space:nowrap}
.pv-btn:hover{background:#f7f9fc;border-color:#00C9C0}
.pv-btn:focus-visible{outline:2px solid #8DFFF9;outline-offset:2px}
.pv-btn.primary{background:#0a0f1a;color:#8DFFF9;border-color:#0a0f1a}
.pv-btn.primary:hover{background:#1e293b}
.pv-btn.danger{color:#dc2626;border-color:#fca5a5}

.pv-ledger{background:#fff;border:1px solid #e2e8f0;border-radius:14px;overflow:hidden;box-shadow:0 2px 8px rgba(0,0,0,.04)}
.pv-ledger-header{padding:16px 22px;border-bottom:1px solid #f1f5f9;display:flex;align-items:center;justify-content:space-between;gap:12px;flex-wrap:wrap}
.pv-search{display:flex;gap:8px}
.pv-search input{height:36px;padding:0 11px;border:1px solid #d1d9e0;border-radius:7px;min-width:240px;font-size:12.5px}
.pv-search input:focus{outline:none;border-color:#00C9C0;box-shadow:0 0 0 3px rgba(141,255,249,.18)}
.pv-table-scroll{overflow:auto}
.pv-table{width:100%;border-collapse:collapse;font-size:12px;white-space:nowrap}
.pv-table th{padding:9px 13px;background:#f8fafc;color:#94a3b8;font-size:10px;font-weight:700;text-transform:uppercase;letter-spacing:.5px;border-bottom:1px solid #f1f5f9;text-align:left}
.pv-table td{padding:10px 13px;border-bottom:1px solid #f8fafc;color:#374151}
.pv-table tbody tr:hover{background:#fafcff}
.pv-table .empty-row td{text-align:center;padding:28px;color:#94a3b8;font-style:italic}
.pv-rowbtn{border:0;background:transparent;color:#00C9C0;font-size:12px;font-weight:600;cursor:pointer;text-decoration:underline;padding:0}
.pv-rowbtn.del{color:#dc2626}

@media(max-width:1050px){.pv-grid{grid-template-columns:repeat(3,minmax(0,1fr))}.pv-grid .span4{grid-column:span 3}.pv-summary{grid-template-columns:repeat(3,minmax(0,1fr))}.pv-total-box{grid-column:span 1}}
@media(max-width:700px){.pv-grid{grid-template-columns:repeat(2,minmax(0,1fr))}.pv-line-labels{display:none}.pv-line-fields{grid-template-columns:repeat(3,minmax(0,1fr))}.pv-summary{grid-template-columns:repeat(2,minmax(0,1fr))}.pv-head-row{flex-direction:column;align-items:flex-start}.pv-head{padding:16px}.pv-body{padding:14px 16px}}
@media(max-width:460px){.pv-grid{grid-template-columns:1fr}.pv-grid .span2,.pv-grid .span3,.pv-grid .span4{grid-column:auto}.pv-line-fields{grid-template-columns:repeat(2,minmax(0,1fr))}.pv-summary{grid-template-columns:1fr}}
</style>

<div class="pv-toolbar">
  <button type="button" onclick="window.print()">🖨 Print</button>
  <a href="{{ route('parties.index') }}">+ Add Account</a>
  <a href="{{ route('business.page','inventory-management') }}">Stock</a>
  <button type="button" onclick="document.getElementById('purchase-ledger').scrollIntoView({behavior:'smooth'})">View Ledger</button>
</div>

<div class="pv-panel">
  <form id="entry-form" method="post" action="{{ route('business.store',$pageKey) }}">
    @csrf<input type="hidden" id="method-field" name="_method" value="POST">
    <div class="pv-head">
      <div class="pv-head-row">
        <div class="pv-title">PURCHASE VOUCHER</div>
        <div class="pv-head-actions">
          <button type="button" id="new-purchase">New Voucher</button>
          <button type="button" class="primary-btn" onclick="document.getElementById('entry-form').requestSubmit()">Save Inward</button>
        </div>
      </div>
      <div class="pv-grid">
        <div class="pv-field"><label>Voucher #</label><input class="purchase-focus" id="voucher_number" name="voucher_number" maxlength="60" readonly value="{{ old('voucher_number', $suggestedVoucherNumber) }}"></div>
        <div class="pv-field"><label>Date *</label><input class="purchase-focus" id="entry_date" name="entry_date" type="date" required value="{{ old('entry_date',now()->toDateString()) }}"></div>
        <div class="pv-field"><label>Contract #</label><input class="purchase-focus" id="contract_number" name="contract_number" maxlength="60" value="{{ old('contract_number') }}"></div>
        <div class="pv-field"><label>Due Date</label><input class="purchase-focus" id="due_date" name="due_date" type="date" value="{{ old('due_date') }}"></div>
        <div class="pv-field span2"><label>Supplier *</label>
          <select class="purchase-focus" id="party_id" name="party_id" required>
            <option value="">Select supplier</option>
            @foreach($suppliers as $supplier)<option value="{{ $supplier->id }}">{{ $supplier->name }}</option>@endforeach
          </select>
        </div>
        <div class="pv-field span2"><label>Commission A/C</label><input class="purchase-focus" id="commission_account" name="commission_account" maxlength="100" value="{{ old('commission_account') }}"></div>
        <div class="pv-field span2"><label>Commission P/B</label><input class="purchase-focus" id="commission_pb" name="commission_pb" maxlength="100" value="{{ old('commission_pb') }}"></div>
        <div class="pv-field span3"><label>Invoice Name</label><input class="purchase-focus" id="invoice_name" name="invoice_name" maxlength="150" value="{{ old('invoice_name') }}"></div>
        <div class="pv-field span3"><label>Invoice Sold To</label><input class="purchase-focus" id="sold_to" name="sold_to" maxlength="150" value="{{ old('sold_to') }}"></div>
        <div class="pv-field span3"><label>Invoice #</label><input class="purchase-focus" id="inventory_number" name="inventory_number" maxlength="60" value="{{ old('inventory_number') }}"></div>
        <div class="pv-field span3"><label>Invoice Sell Date</label><input class="purchase-focus" id="invoice_sale_date" name="invoice_sale_date" type="date" value="{{ old('invoice_sale_date') }}"></div>
        <div class="pv-field"><label>Inv. Rate %</label><input class="purchase-focus" id="invoice_rate_percent" name="invoice_rate_percent" type="number" step="0.01" min="0" value="{{ old('invoice_rate_percent') }}"></div>
        <div class="pv-field"><label>IT Amount</label><input class="purchase-focus" id="it_amount" name="it_amount" type="number" step="0.01" min="0" value="{{ old('it_amount') }}"></div>
        <div class="pv-field"><label>IT Received</label><input class="purchase-focus" id="it_received_amount" name="it_received_amount" type="number" step="0.01" min="0" value="{{ old('it_received_amount') }}"></div>
        <div class="pv-field"><label>Invoice Rate</label><input class="purchase-focus" id="invoice_rate" name="invoice_rate" type="number" step="0.01" min="0" value="{{ old('invoice_rate') }}"></div>
        <div class="pv-field"><label>Inv. Rec. Amount</label><input class="purchase-focus" id="invoice_received_amount" name="invoice_received_amount" type="number" step="0.01" min="0" value="{{ old('invoice_received_amount') }}"></div>
        <div class="pv-field"><label>Bilty Rs</label><input class="purchase-focus" id="bilty_amount" name="bilty_amount" type="number" step="0.01" min="0" value="{{ old('bilty_amount') }}"></div>
      </div>
    </div>

    <div class="pv-body">
      <div class="pv-line-labels"><span>Code</span><span>Description / Yarn Quality</span><span>Narration</span><span>Qty</span><span>X-Price</span><span>X-Amount</span></div>
      <div class="pv-line-fields">
        <div class="pv-field"><label>Code</label><input class="purchase-focus" id="quality_code" name="quality_code" maxlength="40" value="{{ old('quality_code') }}"></div>
        <div class="pv-field"><label>Description / Yarn Quality</label><input class="purchase-focus" id="yarn_type" name="yarn_type" maxlength="100" value="{{ old('yarn_type') }}" placeholder="Yarn quality"></div>
        <div class="pv-field"><label>Narration *</label><input class="purchase-focus" id="description" name="description" maxlength="200" required value="{{ old('description') }}"></div>
        <div class="pv-field"><label>Qty *</label><input class="purchase-focus purchase-calc" id="quantity" name="quantity" type="number" step="0.001" min="0" required value="{{ old('quantity') }}"></div>
        <div class="pv-field"><label>X-Price *</label><input class="purchase-focus purchase-calc" id="unit_price" name="unit_price" type="number" step="0.01" min="0" required value="{{ old('unit_price') }}"></div>
        <div class="pv-field"><label>X-Amount</label><input id="purchase-line-amount" readonly value="" placeholder="Auto"></div>
      </div>

      <div class="pv-summary">
        <div class="pv-field"><label>Tax %</label><input class="purchase-focus purchase-calc" id="tax_percent" name="tax_percent" type="number" step="0.01" min="0" max="100" value="{{ old('tax_percent') }}" placeholder="Optional"></div>
        <div class="pv-field"><label>Rate</label><input class="purchase-focus" id="tax_rate" name="tax_rate" type="number" step="0.01" min="0" value="{{ old('tax_rate') }}"></div>
        <div class="pv-field"><label>Sales Tax</label><input id="sales_tax_display" readonly value="" placeholder="Auto"></div>
        <div class="pv-field"><label>Incl. Amount</label><input class="purchase-focus" id="amount" name="amount" readonly value="" placeholder="Auto"></div>
        <label class="pv-check"><input type="hidden" name="freight" value="0"><input class="purchase-focus" id="freight" name="freight" type="checkbox" value="1"> Freight</label>
        <label class="pv-check"><input type="hidden" name="invoice_sold" value="0"><input class="purchase-focus" id="invoice_sold" name="invoice_sold" type="checkbox" value="1"> Invoice Sold</label>
      </div>

      <div class="pv-summary" style="margin-top:12px">
        <div class="pv-field span3"><label>Remarks</label><input class="purchase-focus" id="remarks" name="remarks" maxlength="2000" value="{{ old('remarks') }}"></div>
        <div class="pv-total-box"><div class="label">Invoice Total</div><div class="amount" id="purchase-total-text">—</div></div>
      </div>

      <input type="hidden" id="entry_type" name="entry_type" value="Inward">
      <input type="hidden" id="reference" name="reference" value="">
      <input type="hidden" id="lifted" name="lifted" value="0">
      <input type="hidden" id="notes" name="notes" value="">

      <div class="pv-actions">
        <button class="pv-btn primary" id="save-button">Save Purchase Voucher</button>
        <button type="button" class="pv-btn" id="new-purchase-bottom">New</button>
        <button type="button" class="pv-btn danger" id="delete-button" hidden>Delete Voucher</button>
      </div>
    </div>
  </form>
  <form method="post" id="delete-form" hidden>@csrf @method('DELETE')</form>
</div>

<div class="pv-ledger" id="purchase-ledger">
  <div class="pv-ledger-header">
    <div style="font-size:14px;font-weight:700;color:#0a0f1a">Saved Purchase Vouchers ({{ $entries->count() }})</div>
    <form class="pv-search" method="get">
      <input name="search" type="search" placeholder="Search voucher, supplier, invoice or yarn quality" value="{{ request('search') }}">
      <button class="pv-btn">Search</button>
    </form>
  </div>
  <div class="pv-table-scroll">
    <table class="pv-table">
      <thead><tr><th>Voucher #</th><th>Date</th><th>Supplier</th><th>Contract</th><th>Invoice #</th><th>Yarn Quality</th><th>Qty</th><th>Amount</th><th>Action</th></tr></thead>
      <tbody>
        @forelse($entries as $entry)
        <tr>
          <td>{{ $entry->voucher_number ?: $entry->reference ?: '—' }}</td>
          <td>{{ $entry->entry_date->format('d/m/Y') }}</td>
          <td>{{ $entry->party?->name ?: '—' }}</td>
          <td>{{ $entry->contract_number ?: '—' }}</td>
          <td>{{ $entry->inventory_number ?: '—' }}</td>
          <td>{{ $entry->yarn_type ?: $entry->description }}</td>
          <td>{{ number_format((float)$entry->quantity,3) }}</td>
          <td>Rs {{ number_format((float)$entry->amount,2) }}</td>
          <td style="display:flex;gap:10px">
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
  const focusFields=[...document.querySelectorAll('.purchase-focus')],amount=document.getElementById('amount');
  let selected=null;
  function calc(){const q=document.getElementById('quantity').value,p=document.getElementById('unit_price').value;if(!q||!p){document.getElementById('purchase-line-amount').value='';document.getElementById('sales_tax_display').value='';amount.value='';document.getElementById('purchase-total-text').textContent='—';return}const base=(Number(q)||0)*(Number(p)||0),pct=Number(document.getElementById('tax_percent').value)||0,tax=Math.round(base*pct)/100;document.getElementById('purchase-line-amount').value=base.toFixed(2);document.getElementById('sales_tax_display').value=tax.toFixed(2);amount.value=(base+tax).toFixed(2);document.getElementById('purchase-total-text').textContent='Rs '+amount.value}
  document.querySelectorAll('.purchase-calc').forEach(e=>e.addEventListener('input',calc));
  function clear(){selected=null;form.action='{{ route('business.store',$pageKey) }}';method.value='POST';save.textContent='Save Purchase Voucher';del.hidden=true;form.reset();document.getElementById('entry_date').value='{{ now()->toDateString() }}';document.getElementById('tax_percent').value='';calc();form.dataset.dirty='false';focusFields[0]?.focus()}
  document.getElementById('new-purchase').addEventListener('click',clear);
  document.getElementById('new-purchase-bottom').addEventListener('click',clear);
  function remove(id){if(confirm('Delete this purchase voucher?')){delForm.action=`{{ url('/business/'.$pageKey) }}/${id}`;delForm.requestSubmit()}}
  del.addEventListener('click',()=>selected&&remove(selected.id));
  document.querySelectorAll('.purchase-delete').forEach(b=>b.addEventListener('click',()=>remove(b.dataset.id)));
  document.querySelectorAll('.purchase-edit').forEach(b=>b.addEventListener('click',()=>{const e=JSON.parse(b.dataset.entry);selected=e;form.action=`{{ url('/business/'.$pageKey) }}/${e.id}`;method.value='PUT';save.textContent='Update Purchase Voucher';del.hidden=false;for(const field of form.querySelectorAll('[name]'))if(e[field.name]!==undefined&&field.type!=='hidden')field.type==='checkbox'?field.checked=Boolean(e[field.name]):field.value=e[field.name]??'';document.getElementById('entry_date').value=e.entry_date?.slice(0,10)||'';document.getElementById('due_date').value=e.due_date?.slice(0,10)||'';document.getElementById('invoice_sale_date').value=e.invoice_sale_date?.slice(0,10)||'';calc();form.dataset.dirty='false';focusFields[0]?.focus()}));
  focusFields.forEach((f,i)=>f.addEventListener('keydown',event=>{if(event.key==='Enter'){event.preventDefault();i===focusFields.length-1?form.requestSubmit():focusFields[i+1]?.focus()}}));
  form.addEventListener('input',()=>form.dataset.dirty='true');form.addEventListener('change',()=>form.dataset.dirty='true');
  document.addEventListener('keydown',event=>{if(event.key!=='Escape')return;if(document.activeElement.matches('input,select,textarea')){event.preventDefault();document.activeElement.blur();return}if(form.dataset.dirty==='true'&&!confirm('Discard unsaved purchase voucher changes?'))return;location.href='{{ route('dashboard') }}'});
  calc();focusFields[0]?.focus();
})();
</script>
