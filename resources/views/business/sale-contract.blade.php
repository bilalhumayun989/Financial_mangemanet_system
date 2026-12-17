<style>
/* ===== SALE CONTRACT ===== */
.sc-toolbar{display:flex;gap:8px;flex-wrap:wrap;margin-bottom:16px}
.sc-toolbar a,.sc-toolbar button{height:36px;padding:0 14px;border:1px solid #d1d9e0;border-radius:7px;background:#fff;color:#0a0f1a;font-size:12.5px;font-weight:600;cursor:pointer;text-decoration:none;transition:all .12s;display:inline-flex;align-items:center;gap:5px}
.sc-toolbar a:hover,.sc-toolbar button:hover{border-color:#8DFFF9;background:#f7fcfc}
.sc-stock-bar{display:flex;align-items:center;gap:14px;padding:12px 18px;background:#0a0f1a;color:#fff;border-radius:9px;margin-bottom:16px;font-size:12.5px;border-left:4px solid #8DFFF9}
.sc-stock-bar strong{color:#8DFFF9;font-size:16px;margin-left:6px}
.sc-stock-bar span{margin-left:auto;color:#94a3b8;font-size:11.5px}

.sc-panel{background:#fff;border:1px solid #e2e8f0;border-radius:14px;overflow:hidden;box-shadow:0 4px 16px rgba(0,0,0,.07);margin-bottom:20px}
.sc-head{padding:20px 26px;background:linear-gradient(135deg,#fffbf4 0%,#edfffe 100%);border-bottom:1px solid #e2e8f0}
.sc-head-row{display:flex;justify-content:space-between;align-items:center;gap:12px;margin-bottom:18px}
.sc-title{font-size:19px;font-weight:800;letter-spacing:.3px;color:#0a0f1a;display:flex;align-items:center;gap:10px}
.sc-title::before{content:'';display:block;width:4px;height:22px;background:#8DFFF9;border-radius:2px}
.sc-head-actions{display:flex;gap:8px}
.sc-head-actions button{height:36px;padding:0 14px;border:1px solid #d1d9e0;border-radius:7px;background:#fff;color:#0a0f1a;font-size:12px;font-weight:600;cursor:pointer;transition:all .12s}
.sc-head-actions .sc-primary{background:#0a0f1a;color:#8DFFF9;border-color:#0a0f1a}

.sc-grid{display:grid;grid-template-columns:repeat(6,minmax(0,1fr));gap:11px 13px}
.sc-grid .span2{grid-column:span 2}
.sc-grid .span3{grid-column:span 3}
.sc-grid .span4{grid-column:span 4}
.sc-field{display:flex;flex-direction:column;gap:4px}
.sc-field label{font-size:10.5px;font-weight:700;text-transform:uppercase;letter-spacing:.4px;color:#64748b}
.sc-field input,.sc-field select,.sc-field textarea{width:100%;height:37px;padding:0 10px;border:1px solid #d1d9e0;border-radius:7px;background:#fff;color:#0a0f1a;font-size:12.5px;transition:all .15s}
.sc-field textarea{height:auto;min-height:88px;padding:9px 10px;resize:vertical}
.sc-field input:focus,.sc-field select:focus,.sc-field textarea:focus{outline:none;border-color:#00C9C0;box-shadow:0 0 0 3px rgba(141,255,249,.18)}
.sc-field input[readonly]{background:#f8fafc;color:#64748b}

.sc-body{padding:18px 26px;background:#f8fafc}
.sc-line-labels{display:grid;grid-template-columns:.65fr 1.25fr 1.15fr .7fr .75fr .85fr;gap:8px;padding:0 3px 8px;font-size:9.5px;font-weight:700;text-transform:uppercase;letter-spacing:.5px;color:#64748b}
.sc-line-fields{display:grid;grid-template-columns:.65fr 1.25fr 1.15fr .7fr .75fr .85fr;gap:8px;align-items:end}
.sc-line-fields .sc-field input{min-width:0}

.sc-bottom-grid{display:grid;grid-template-columns:1.5fr 1fr;gap:16px;margin-top:16px}
.sc-rate-grid{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:11px;align-content:start}
.sc-total-box{padding:12px 16px;background:#0a0f1a;color:#fff;border-radius:9px;border-left:3px solid #8DFFF9;grid-column:span 3}
.sc-total-box .label{font-size:10px;font-weight:600;text-transform:uppercase;letter-spacing:.5px;color:#8DFFF9}
.sc-total-box .amount{font-size:20px;font-weight:800;margin-top:5px}

.sc-actions{display:flex;gap:9px;margin-top:16px;flex-wrap:wrap}
.sc-btn{height:40px;padding:0 18px;border:1px solid #d1d9e0;border-radius:8px;background:#fff;color:#0a0f1a;font-size:13px;font-weight:600;cursor:pointer;transition:all .15s;white-space:nowrap}
.sc-btn:hover{background:#f7f9fc;border-color:#00C9C0}
.sc-btn:focus-visible{outline:2px solid #8DFFF9;outline-offset:2px}
.sc-btn.primary{background:#0a0f1a;color:#8DFFF9;border-color:#0a0f1a}
.sc-btn.primary:hover{background:#1e293b}
.sc-btn.danger{color:#dc2626;border-color:#fca5a5}

.sc-ledger{background:#fff;border:1px solid #e2e8f0;border-radius:14px;overflow:hidden;box-shadow:0 2px 8px rgba(0,0,0,.04)}
.sc-ledger-header{padding:16px 22px;border-bottom:1px solid #f1f5f9;display:flex;align-items:center;justify-content:space-between;gap:12px;flex-wrap:wrap}
.sc-search{display:flex;gap:8px}
.sc-search input{height:36px;padding:0 11px;border:1px solid #d1d9e0;border-radius:7px;min-width:240px;font-size:12.5px}
.sc-search input:focus{outline:none;border-color:#00C9C0;box-shadow:0 0 0 3px rgba(141,255,249,.18)}
.sc-table-scroll{overflow:auto}
.sc-table{width:100%;border-collapse:collapse;font-size:12px;white-space:nowrap}
.sc-table th{padding:9px 13px;background:#f8fafc;color:#94a3b8;font-size:10px;font-weight:700;text-transform:uppercase;letter-spacing:.5px;border-bottom:1px solid #f1f5f9;text-align:left}
.sc-table td{padding:10px 13px;border-bottom:1px solid #f8fafc;color:#374151}
.sc-table tbody tr:hover{background:#fafcff}
.sc-table .empty-row td{text-align:center;padding:28px;color:#94a3b8;font-style:italic}
.sc-rowbtn{border:0;background:transparent;color:#00C9C0;font-size:12px;font-weight:600;cursor:pointer;text-decoration:underline;padding:0}
.sc-rowbtn.del{color:#dc2626}
.sc-status{display:inline-block;padding:3px 10px;border-radius:20px;font-size:10.5px;font-weight:600;background:#f0fdf4;color:#166534;border:1px solid #bbf7d0}
.sc-status.closed{background:#f8fafc;color:#64748b;border-color:#e2e8f0}

@media(max-width:1050px){.sc-grid{grid-template-columns:repeat(3,minmax(0,1fr))}.sc-grid .span4{grid-column:span 3}}
@media(max-width:700px){.sc-grid{grid-template-columns:repeat(2,minmax(0,1fr))}.sc-line-labels{display:none}.sc-line-fields{grid-template-columns:repeat(3,minmax(0,1fr))}.sc-bottom-grid{grid-template-columns:1fr}.sc-head-row{flex-direction:column;align-items:flex-start}.sc-head{padding:16px}.sc-body{padding:14px 16px}}
@media(max-width:460px){.sc-grid{grid-template-columns:1fr}.sc-grid .span2,.sc-grid .span3,.sc-grid .span4{grid-column:auto}.sc-line-fields{grid-template-columns:repeat(2,minmax(0,1fr))}.sc-rate-grid{grid-template-columns:1fr}.sc-rate-grid .sc-total-box{grid-column:auto}}
</style>

<div class="sc-toolbar">
  <button type="button" onclick="window.print()">🖨 Print / Preview</button>
  <a href="{{ route('parties.index') }}">+ Add New Buyer</a>
  <a href="{{ route('business.page','sale-voucher') }}">Issue Sale Voucher / D.O.</a>
  <button type="button" onclick="document.getElementById('contract-ledger').scrollIntoView({behavior:'smooth'})">Contract Ledger</button>
</div>

<div class="sc-stock-bar">
  Physical stock available
  <strong>{{ number_format((float)$totals['inventory'],3) }} bags</strong>
  <span>Contracts reserve quantity. A D.O. deducts dispatched bags.</span>
</div>

<div class="sc-panel">
  <form id="entry-form" method="post" action="{{ route('business.store',$pageKey) }}">
    @csrf<input type="hidden" id="method-field" name="_method" value="POST">
    <div class="sc-head">
      <div class="sc-head-row">
        <div class="sc-title">SALE CONTRACT</div>
        <div class="sc-head-actions">
          <button type="button" id="new-contract">New Contract</button>
          <button type="button" class="sc-primary" onclick="document.getElementById('entry-form').requestSubmit()">Save Contract</button>
        </div>
      </div>
      <div class="sc-grid">
        <div class="sc-field"><label>Contract # *</label><input class="contract-focus" id="contract_number" name="contract_number" maxlength="60" required value="{{ old('contract_number') }}"></div>
        <div class="sc-field"><label>Date *</label><input class="contract-focus" id="entry_date" name="entry_date" type="date" required value="{{ old('entry_date',now()->toDateString()) }}"></div>
        <div class="sc-field"><label>Contract ID</label><input class="contract-focus" id="reference" name="reference" maxlength="100" value="{{ old('reference') }}"></div>
        <div class="sc-field"><label>Due Date</label><input class="contract-focus" id="due_date" name="due_date" type="date" value="{{ old('due_date') }}"></div>
        <div class="sc-field span3"><label>Buyer *</label>
          <select class="contract-focus" id="party_id" name="party_id" required>
            <option value="">Select buyer</option>
            @foreach($buyers as $buyer)<option value="{{ $buyer->id }}" @selected(old('party_id')==$buyer->id)>{{ $buyer->name }}</option>@endforeach
          </select>
          <a href="{{ route('parties.index',['type'=>'Buyer']) }}" target="_blank" rel="noopener" style="font-size:11px;color:#2563eb">Add or view buyers</a>
        </div>
        <div class="sc-field"><label for="broker_id">Broker</label><select class="contract-focus" id="broker_id" name="broker_id"><option value="">Select broker</option>@foreach($brokers as $broker)<option value="{{ $broker->id }}" @selected(old('broker_id')==$broker->id)>{{ $broker->name }}</option>@endforeach</select></div>
        <div class="sc-field"><label>Commission A/C</label><input class="contract-focus" id="commission_account" name="commission_account" maxlength="100" value="{{ old('commission_account') }}"></div>
        <div class="sc-field"><label>Brokerage</label><input class="contract-focus" id="brokerage" name="brokerage" type="number" min="0" step="0.01" value="{{ old('brokerage') }}"></div>
        <div class="sc-field span3"><label>Delivery Schedule</label><input class="contract-focus" id="delivery_schedule" name="delivery_schedule" maxlength="5000" value="{{ old('delivery_schedule') }}" placeholder="Delivery dates / quantities"></div>
        <div class="sc-field"><label>Invoice Name</label><input class="contract-focus" id="invoice_name" name="invoice_name" maxlength="150" value="{{ old('invoice_name') }}"></div>
        <div class="sc-field"><label>Description Address</label><input class="contract-focus" id="sold_to" name="sold_to" maxlength="150" value="{{ old('sold_to') }}"></div>
        <div class="sc-field span2"><label>Invoice Party</label><input class="contract-focus" maxlength="150" value="{{ old('invoice_name') }}" aria-label="Invoice party name"></div>
        <div class="sc-field span2"><label>Other Terms</label><input class="contract-focus" id="remarks" name="remarks" maxlength="2000" value="{{ old('remarks') }}"></div>
        <div class="sc-field"><label>Payment Terms</label><input class="contract-focus" id="payment_terms" name="payment_terms" maxlength="100" value="{{ old('payment_terms') }}"></div>
      </div>
    </div>

    <div class="sc-body">
      <div class="sc-line-labels"><span>Code</span><span>Description</span><span>Qty Narration</span><span>Qty</span><span>Ex-Rate</span><span>Tax %</span></div>
      <div class="sc-line-fields">
        <div class="sc-field"><label>Code</label><input class="contract-focus" id="quality_code" name="quality_code" maxlength="40" value="{{ old('quality_code') }}"></div>
        <div class="sc-field"><label>Description / Yarn Quality</label><input class="contract-focus" id="yarn_type" name="yarn_type" maxlength="100" value="{{ old('yarn_type') }}" placeholder="Yarn type / count"></div>
        <div class="sc-field"><label>Qty Narration *</label><input class="contract-focus" id="description" name="description" maxlength="200" required value="{{ old('description') }}" placeholder="Contracted yarn details"></div>
        <div class="sc-field"><label>Qty (bags) *</label><input class="contract-focus contract-calc" id="quantity" name="quantity" type="number" min="0.001" step="0.001" required value="{{ old('quantity') }}"></div>
        <div class="sc-field"><label>Ex-Rate *</label><input class="contract-focus contract-calc" id="unit_price" name="unit_price" type="number" min="0" step="0.01" required value="{{ old('unit_price') }}"></div>
        <div class="sc-field"><label>Tax %</label><input class="contract-focus contract-calc" id="tax_percent" name="tax_percent" type="number" min="0" max="100" step="0.01" value="{{ old('tax_percent') }}" placeholder="Optional"></div>
      </div>

      <div class="sc-bottom-grid">
        <div class="sc-field"><label>Other Terms</label><textarea class="contract-focus" id="remarks_box" maxlength="2000" aria-label="Additional contract terms">{{ old('remarks') }}</textarea></div>
        <div class="sc-rate-grid">
          <div class="sc-field"><label>Tax Rate</label><input class="contract-focus" id="tax_rate" name="tax_rate" type="number" min="0" step="0.01" value="{{ old('tax_rate') }}"></div>
          <div class="sc-field"><label>Contract Amount</label><input class="contract-focus" id="amount" name="amount" type="number" readonly value="" placeholder="Auto"></div>
          <div class="sc-total-box"><div class="label">Total Contract Value</div><div class="amount" id="contract-total-text">—</div></div>
        </div>
      </div>

      <input type="hidden" id="entry_type_hidden" name="entry_type" value="Contract">
      <input type="hidden" id="notes" name="notes" value="">

      <div class="sc-actions">
        <button class="sc-btn primary" id="save-button">Save Contract</button>
        <button type="button" class="sc-btn" id="new-contract-bottom">New</button>
        <button type="button" class="sc-btn danger" id="delete-button" hidden>Delete Contract</button>
      </div>
      <p style="font-size:11.5px;color:#94a3b8;margin-top:12px">A sale contract reserves the agreed quantity but does not reduce physical stock. Stock is reduced only when a linked Sale Voucher / D.O. is saved.</p>
    </div>
  </form>
  <form method="post" id="delete-form" hidden>@csrf @method('DELETE')</form>
</div>

<!-- Ledger -->
<div class="sc-ledger" id="contract-ledger">
  <div class="sc-ledger-header">
    <div style="font-size:14px;font-weight:700;color:#0a0f1a">Sale Contract Ledger · Remaining Quantities</div>
    <form class="sc-search" method="get">
      <input name="search" type="search" placeholder="Search contract, buyer, or yarn quality" value="{{ request('search') }}">
      <button class="sc-btn">Search</button>
    </form>
  </div>
  <div class="sc-table-scroll">
    <table class="sc-table">
      <thead><tr><th>Contract #</th><th>Date</th><th>Buyer</th><th>Broker</th><th>Yarn Quality</th><th>Contract Bags</th><th>Issued D.O.</th><th>Remaining</th><th>Amount</th><th>Status</th><th>Action</th></tr></thead>
      <tbody>
        @forelse($entries as $entry)
        <tr>
          <td>{{ $entry->contract_number ?: '—' }}</td>
          <td>{{ $entry->entry_date->format('d/m/Y') }}</td>
          <td>{{ $entry->party?->name ?: '—' }}</td>
          <td>{{ $entry->broker?->name ?: '—' }}</td>
          <td>{{ $entry->yarn_type ?: $entry->description }}</td>
          <td>{{ number_format((float)$entry->quantity,3) }}</td>
          <td>{{ number_format((float)$entry->issued_quantity,3) }}</td>
          <td><strong>{{ number_format((float)$entry->remaining_quantity,3) }}</strong></td>
          <td>Rs {{ number_format((float)$entry->amount,2) }}</td>
          <td><span class="sc-status {{ $entry->remaining_quantity>0?'':'closed' }}">{{ $entry->remaining_quantity>0?'Open':'Complete' }}</span></td>
          <td style="display:flex;gap:10px">
            <button type="button" class="sc-rowbtn contract-edit" data-entry='@json($entry)'>Edit</button>
            <button type="button" class="sc-rowbtn del contract-delete" data-id="{{ $entry->id }}">Delete</button>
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
  const focusFields=[...document.querySelectorAll('.contract-focus')],calcFields=[...document.querySelectorAll('.contract-calc')];
  let selected=null;
  function calc(){const q=document.getElementById('quantity').value,p=document.getElementById('unit_price').value;if(!q||!p){document.getElementById('amount').value='';document.getElementById('contract-total-text').textContent='—';return}const t=Number(document.getElementById('tax_percent').value)||0,total=(Number(q)||0)*(Number(p)||0)*(1+t/100);document.getElementById('amount').value=total.toFixed(2);document.getElementById('contract-total-text').textContent='Rs '+total.toFixed(2)}
  calcFields.forEach(f=>f.addEventListener('input',calc));
  function clear(){selected=null;form.action='{{ route('business.store',$pageKey) }}';method.value='POST';save.textContent='Save Contract';del.hidden=true;form.reset();document.getElementById('entry_date').value='{{ now()->toDateString() }}';document.getElementById('tax_percent').value='';calc();form.dataset.dirty='false';focusFields[0]?.focus()}
  window.addEventListener('storage',event=>{
    if(event.key!=='fm-party-updated'||!event.newValue)return;
    let party;try{party=JSON.parse(event.newValue)}catch{return}
    const select=document.getElementById(party.type==='Broker'?'broker_id':'party_id');
    if(!select||!['Buyer','Broker'].includes(party.type)||select.querySelector(`option[value="${party.id}"]`))return;
    select.add(new Option(party.name,party.id));select.value=String(party.id);form.dataset.dirty='true';
  });
  document.getElementById('new-contract').addEventListener('click',clear);
  document.getElementById('new-contract-bottom').addEventListener('click',clear);
  function remove(id){if(confirm('Delete this sale contract? Contracts with issued D.O.s cannot be deleted.')){deleteForm.action=`{{ url('/business/'.$pageKey) }}/${id}`;deleteForm.requestSubmit()}}
  del.addEventListener('click',()=>selected&&remove(selected.id));
  document.querySelectorAll('.contract-delete').forEach(b=>b.addEventListener('click',()=>remove(b.dataset.id)));
  document.querySelectorAll('.contract-edit').forEach(b=>b.addEventListener('click',()=>{const e=JSON.parse(b.dataset.entry);selected=e;form.action=`{{ url('/business/'.$pageKey) }}/${e.id}`;method.value='PUT';save.textContent='Update Contract';del.hidden=false;for(const field of form.querySelectorAll('[name]'))if(e[field.name]!==undefined&&field.type!=='hidden')field.value=e[field.name]??'';document.getElementById('entry_date').value=e.entry_date?.slice(0,10)||'';document.getElementById('due_date').value=e.due_date?.slice(0,10)||'';document.getElementById('remarks_box').value=e.remarks??'';calc();form.dataset.dirty='false';focusFields[0]?.focus()}));
  focusFields.forEach((f,i)=>f.addEventListener('keydown',event=>{if(event.key==='Enter'&&f.tagName!=='TEXTAREA'){event.preventDefault();i===focusFields.length-1?form.requestSubmit():focusFields[i+1]?.focus()}}));
  document.getElementById('remarks_box').addEventListener('input',e=>document.getElementById('remarks').value=e.target.value);
  form.addEventListener('input',()=>form.dataset.dirty='true');form.addEventListener('change',()=>form.dataset.dirty='true');
  document.addEventListener('keydown',event=>{if(event.key!=='Escape')return;if(document.activeElement.matches('input,select,textarea')){event.preventDefault();document.activeElement.blur();return}if(form.dataset.dirty==='true'&&!confirm('Discard unsaved contract changes?'))return;location.href='{{ route('dashboard') }}'});
  calc();focusFields[0]?.focus();
})();
</script>
