<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width,initial-scale=1">
  <title>{{ $title }} · Financial Management System</title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800;900&display=swap" rel="stylesheet">
  <style>
  body{background:#f7f9fc}
  /* Generic page styles built on design-system */
  .bp-wrap{max-width:1600px;margin:0 auto;padding:26px clamp(14px,2.5vw,52px) 54px}
  .bp-wrap.full-width{max-width:none;padding-left:clamp(14px,2vw,36px);padding-right:clamp(14px,2vw,36px)}
  .bp-header{display:flex;justify-content:space-between;align-items:center;gap:14px;margin-bottom:22px;flex-wrap:wrap}
  .bp-header-left h1{font-size:24px;font-weight:800;letter-spacing:-.5px;color:#0a0f1a}
  .bp-header-left p{font-size:12.5px;color:#64748b;margin-top:3px}
  .bp-flash{padding:12px 16px;border-radius:8px;font-size:13px;border:1px solid;margin-bottom:16px;background:#f0fdf4;color:#166534;border-color:#86efac}
  .bp-error{padding:12px 16px;border-radius:8px;font-size:13px;border:1px solid;margin-bottom:16px;background:#fef2f2;color:#991b1b;border-color:#fca5a5}
  /* Entry form card */
  .bp-form-card{background:#fff;border:1px solid #e2e8f0;border-radius:14px;padding:22px 26px;margin-bottom:18px;box-shadow:0 2px 8px rgba(0,0,0,.04)}
  .bp-form-card .accent-stripe{height:3px;background:linear-gradient(90deg,#8DFFF9,#0a0f1a);border-radius:2px 2px 0 0;margin:-22px -26px 20px;border-radius:14px 14px 0 0}
  .bp-form-grid{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:14px}
  .bp-form-grid .span2{grid-column:span 2}
  .bp-form-grid .span3{grid-column:span 3}
  .bp-form-grid .span4{grid-column:1/-1}
  .bp-field{display:flex;flex-direction:column;gap:5px}
  .bp-field label{font-size:11px;font-weight:700;text-transform:uppercase;letter-spacing:.4px;color:#64748b}
  .bp-input{width:100%;height:40px;padding:0 11px;border:1px solid #d1d9e0;border-radius:7px;background:#fff;color:#0a0f1a;font-size:13px;transition:all .15s}
  .bp-input:focus{outline:none;border-color:#00C9C0;box-shadow:0 0 0 3px rgba(141,255,249,.18)}
  .bp-select{width:100%;height:40px;padding:0 11px;border:1px solid #d1d9e0;border-radius:7px;background:#fff;color:#0a0f1a;font-size:13px;cursor:pointer;transition:all .15s}
  .bp-select:focus{outline:none;border-color:#00C9C0;box-shadow:0 0 0 3px rgba(141,255,249,.18)}
  .bp-actions{display:flex;gap:9px;margin-top:20px;flex-wrap:wrap}
  .bp-btn{height:40px;padding:0 18px;border:1px solid #d1d9e0;border-radius:8px;background:#fff;color:#0a0f1a;font-size:13px;font-weight:600;cursor:pointer;transition:all .15s;white-space:nowrap}
  .bp-btn:hover{background:#f7f9fc;border-color:#00C9C0}
  .bp-btn:focus-visible{outline:2px solid #8DFFF9;outline-offset:2px}
  .bp-btn.primary{background:#0a0f1a;color:#8DFFF9;border-color:#0a0f1a}
  .bp-btn.primary:hover{background:#1e293b}
  .bp-btn.danger{color:#dc2626;border-color:#fca5a5}
  .bp-btn.danger:hover{background:#fef2f2}
  /* Stats bar */
  .bp-stats{display:flex;gap:12px;margin-bottom:18px;flex-wrap:wrap}
  .bp-stat{padding:10px 16px;background:#fff;border:1px solid #e2e8f0;border-radius:9px;font-size:12px;color:#64748b;border-left:3px solid #8DFFF9}
  .bp-stat strong{color:#0a0f1a;font-size:15px;margin-left:6px}
  /* Entry table */
  .bp-table-card{background:#fff;border:1px solid #e2e8f0;border-radius:14px;overflow:hidden;box-shadow:0 2px 8px rgba(0,0,0,.04)}
  .bp-table-header{padding:16px 22px;border-bottom:1px solid #f1f5f9;display:flex;align-items:center;justify-content:space-between;gap:12px;flex-wrap:wrap}
  .bp-table-title{font-size:14px;font-weight:700;color:#0a0f1a}
  .bp-table-scroll{overflow:auto}
  .bp-table{width:100%;border-collapse:collapse;font-size:12.5px;white-space:nowrap}
  .bp-table th{padding:10px 14px;background:#f8fafc;color:#94a3b8;font-size:10.5px;font-weight:700;text-transform:uppercase;letter-spacing:.5px;border-bottom:1px solid #f1f5f9;text-align:left}
  .bp-table td{padding:10px 14px;border-bottom:1px solid #f8fafc;color:#374151}
  .bp-table tbody tr:hover{background:#fafcff}
  .bp-table .empty-row td{text-align:center;padding:32px;color:#94a3b8;font-style:italic}
  .bp-rowbtn{border:0;background:transparent;color:#00C9C0;font-size:12px;font-weight:600;cursor:pointer;text-decoration:underline;padding:0}
  .bp-rowbtn.danger{color:#dc2626}
  .bp-hint{font-size:11.5px;color:#94a3b8;margin-top:12px;padding:10px 14px;background:#f8fafc;border-radius:7px}
  /* Purchase contract workspace */
  .purchase-contract-page{max-width:none;width:100%;padding-left:clamp(18px,2.2vw,42px);padding-right:clamp(18px,2.2vw,42px)}
  .purchase-contract-page .bp-header{margin-bottom:24px}
  .purchase-contract-page .bp-header-left h1{font-size:clamp(25px,2vw,32px);letter-spacing:-.7px}
  .purchase-contract-page .bp-form-card,.purchase-contract-page .bp-table-card{border-radius:16px;box-shadow:0 8px 28px rgba(15,23,42,.06)}
  .purchase-contract-page .bp-form-card{padding:28px 30px;margin-bottom:24px}
  .purchase-contract-page .bp-form-card .accent-stripe{margin:-28px -30px 24px;height:4px;background:linear-gradient(90deg,#0f766e,#14b8a6 45%,#dbeafe)}
  .purchase-contract-page .bp-form-grid{grid-template-columns:repeat(4,minmax(0,1fr));gap:18px 20px}
  .purchase-contract-page .bp-field label{font-size:11px;color:#475569}
  .purchase-contract-page .bp-input,.purchase-contract-page .bp-select{height:44px;border-color:#d8e1ec;border-radius:9px;font-size:14px}
  .purchase-contract-page .bp-actions{padding-top:18px;border-top:1px solid #eef2f7}
  .purchase-contract-page .bp-table-header{min-height:70px;padding:16px 26px}
  .purchase-contract-page .bp-table-title{font-size:16px}
  .purchase-contract-page .bp-table{font-size:14px}
  .purchase-contract-page .bp-table th{padding:13px 17px;background:#f7f9fc;color:#8a9ab1;font-size:11px}
  .purchase-contract-page .bp-table td{padding:14px 17px;color:#334155;border-bottom-color:#edf1f6}
  .purchase-contract-page .bp-table tbody tr:last-child td{border-bottom:0}
  .purchase-contract-page .bp-table tbody tr:hover{background:#f8fbff}
  .purchase-contract-page .bp-table th:nth-child(1),.purchase-contract-page .bp-table td:nth-child(1){width:125px}
  .purchase-contract-page .bp-table th:nth-child(2),.purchase-contract-page .bp-table td:nth-child(2){min-width:250px}
  .purchase-contract-page .bp-table th:nth-child(4),.purchase-contract-page .bp-table td:nth-child(4){min-width:245px}
  .purchase-contract-page .bp-table th:nth-last-child(1),.purchase-contract-page .bp-table td:nth-last-child(1){text-align:right}
  .purchase-contract-page .bp-rowbtn{text-decoration:none;border:1px solid #b9eeea;background:#f0fdfa;border-radius:7px;padding:7px 11px;font-size:12px}
  .purchase-contract-page .bp-rowbtn:hover{background:#ccfbf1}
  .purchase-contract-page .bp-rowbtn.danger{border-color:#fecaca;background:#fff7f7}
  .purchase-contract-page .bp-rowbtn.danger:hover{background:#fee2e2}
  @media(max-width:900px){.bp-form-grid{grid-template-columns:repeat(2,minmax(0,1fr))}.bp-wrap{padding:18px 14px 36px}}
  @media(max-width:900px){.purchase-contract-page .bp-form-grid{grid-template-columns:repeat(2,minmax(0,1fr))}.purchase-contract-page .bp-form-card{padding:22px 20px}.purchase-contract-page .bp-form-card .accent-stripe{margin:-22px -20px 20px}}
  @media(max-width:520px){.bp-form-grid{grid-template-columns:1fr}.bp-form-grid .span2,.bp-form-grid .span3,.bp-form-grid .span4{grid-column:auto}.bp-header{align-items:flex-start;flex-direction:column}}
  @media print{
    @page{size:A4 portrait;margin:8mm}
    body{background:#fff!important}
    .bp-wrap[data-page-key]{max-width:none!important;width:100%!important;padding:0!important}
    .bp-wrap[data-page-key]>.bp-flash,.bp-wrap[data-page-key]>.bp-error,
    .bp-wrap[data-page-key]>.bp-stats,.bp-wrap[data-page-key]>.bp-form-card,
    .bp-wrap[data-page-key]>.cv-panel,.bp-wrap[data-page-key]>.pv-panel,
    .bp-wrap[data-page-key]>.sv-panel,
    .bp-wrap[data-page-key]>.sc-stock-bar,.bp-wrap[data-page-key]>.sc-panel,.bp-wrap[data-page-key] .pc-overview,
    .bp-wrap[data-page-key] .pc-entry{display:none!important}
    .bp-wrap[data-page-key]>.bp-table-card,.bp-wrap[data-page-key]>.cv-ledger,.bp-wrap[data-page-key]>.pv-ledger,
    .bp-wrap[data-page-key]>.sv-ledger,.bp-wrap[data-page-key]>.sc-ledger,.bp-wrap[data-page-key] .pc-list{
      display:block!important;border:0!important;border-radius:0!important;box-shadow:none!important;overflow:visible!important
    }
    .bp-wrap[data-page-key] .bp-table-header form,.bp-wrap[data-page-key] .cv-ledger-header form,
    .bp-wrap[data-page-key] .pv-ledger-header form,.bp-wrap[data-page-key] .sv-ledger-header form,
    .bp-wrap[data-page-key] .sc-ledger-header form,.bp-wrap[data-page-key] .pc-search,
    .bp-wrap[data-page-key] .pc-card-bottom{display:none!important}
    .bp-wrap[data-page-key] .bp-table-scroll,.bp-wrap[data-page-key] .cv-table-scroll,
    .bp-wrap[data-page-key] .pv-table-scroll,.bp-wrap[data-page-key] .sv-table-scroll,
    .bp-wrap[data-page-key] .sc-table-scroll{overflow:visible!important}
    .bp-wrap[data-page-key] table{width:100%!important;min-width:0!important;white-space:normal!important;font-size:8pt!important}
    .bp-wrap[data-page-key] th,.bp-wrap[data-page-key] td{padding:4px!important}
    .bp-wrap[data-page-key] th:last-child,.bp-wrap[data-page-key] td:last-child{display:none!important}
    .bp-wrap[data-page-key] .pc-contract-grid{display:block!important}
    .bp-wrap[data-page-key] .pc-contract-card{break-inside:avoid;box-shadow:none!important}
    .bp-wrap[data-page-key]>.bp-header{display:flex!important;margin-bottom:8px}
    .bp-wrap[data-page-key]>.bp-header p{display:none!important}
  }
  </style>
</head>
<body>
@include('components.main-navigation')

<main data-page-key="{{ $pageKey }}" @class(['bp-wrap', 'full-width' => in_array($pageKey,['purchase-voucher','purchase-contract','sale-contract','cash-payment','cash-receipt','sale-voucher']), 'purchase-contract-page' => $pageKey==='purchase-contract'])>
  <header class="bp-header">
    <div class="bp-header-left">
      <h1>{{ $title }}</h1>
      <p>{{ $group }}@if($shortcut !== null) · Shortcut: Alt+{{ $shortcut }}@endif</p>
    </div>
  </header>

  @if(session('success'))<div class="bp-flash" role="status">{{ session('success') }}</div>@endif
  @if($errors->any())<div class="bp-error" role="alert">{{ $errors->first() }}</div>@endif

  @php($isExpensePage = in_array($pageKey, ['business-expenses','home-expenses'], true))
  @if($pageKey==='sale-voucher')
    @include('business.sale-voucher')
  @elseif($pageKey==='purchase-voucher')
    @include('business.purchase-voucher')
  @elseif($pageKey==='sale-contract')
    @include('business.sale-contract')
  @elseif($pageKey==='purchase-contract')
    @include('business.purchase-contract')
  @elseif(in_array($pageKey,['cash-payment','cash-receipt'],true))
    @include('business.cash-payment')
  @else
  {{-- Generic entry page --}}
  @if(!$isExpensePage && $pageKey!=='journal-voucher')
    <div class="bp-stats">
      <div class="bp-stat">Inventory balance <strong>{{ number_format((float)$totals['inventory'],3) }} units</strong></div>
      <div class="bp-stat">Capital after Home Expenses <strong>Rs {{ number_format((float)$totals['capital'],2) }}</strong></div>
    </div>
  @endif

  <div class="bp-form-card">
    <div class="accent-stripe"></div>
    <form id="entry-form" method="post" action="{{ route('business.store',$pageKey) }}">
      @csrf
      <input type="hidden" id="method-field" name="_method" value="POST">
      <div class="bp-form-grid">
@if($isExpensePage)
          <div class="bp-field"><label for="entry_date">Date *</label><input class="bp-input" id="entry_date" name="entry_date" type="date" required value="{{ old('entry_date',now()->toDateString()) }}"></div>
          <div class="bp-field span2"><label for="description">Expense Name *</label><input class="bp-input" id="description" name="description" maxlength="200" required value="{{ old('description') }}"></div>
          <div class="bp-field"><label for="amount">Amount *</label><input class="bp-input" id="amount" name="amount" type="number" step="0.01" min="0.01" inputmode="decimal" data-money required value="{{ old('amount') }}"></div>
          <div class="bp-field span4"><label for="notes">Note</label><input class="bp-input" id="notes" name="notes" maxlength="2000" value="{{ old('notes') }}"></div>
        @else
        <div class="bp-field"><label for="entry_date">Date *</label><input class="bp-input" id="entry_date" name="entry_date" type="date" required value="{{ old('entry_date',now()->toDateString()) }}"></div>
        @php($isJournalVoucher = $pageKey==='journal-voucher')
        <div class="bp-field"><label for="reference">{{ $pageKey==='purchase-contract'?'Contract #':'Reference' }}{{ $pageKey==='purchase-contract'?' *':'' }}</label><input class="bp-input" id="reference" name="reference" maxlength="100" @required($pageKey==='purchase-contract') value="{{ old('reference') }}" placeholder="{{ $pageKey==='purchase-contract'?'Purchase contract number':($isJournalVoucher?'Optional document reference':'Links documents') }}"></div>
        @unless($isJournalVoucher)
        <div class="bp-field"><label for="party_id">{{ $pageKey==='purchase-contract'?'Supplier':($pageKey==='delivery-order'?'Buyer':'Party') }}{{ in_array($pageKey,['purchase-contract','delivery-order'],true)?' *':'' }}</label>
          <select class="bp-select" id="party_id" name="party_id" @required(in_array($pageKey,['purchase-contract','delivery-order'],true))>
            <option value="">Choose {{ $pageKey==='purchase-contract'?'supplier':($pageKey==='delivery-order'?'buyer':'party') }}</option>
            @foreach($pageKey==='purchase-contract'?$suppliers:($pageKey==='delivery-order'?$buyers:$parties) as $party)<option value="{{ $party->id }}" @selected(old('party_id')==$party->id)>{{ $party->account_code ? $party->account_code.' · ' : '' }}{{ $party->name }}{{ $pageKey==='purchase-contract'?'': ' ('.$party->type.')' }}</option>@endforeach
          </select>
        </div>
        @if(in_array($pageKey,['purchase-contract','delivery-order'],true))
          <div class="bp-field"><label for="broker_id">Broker</label><select class="bp-select" id="broker_id" name="broker_id"><option value="">Select broker</option>@foreach($brokers as $broker)<option value="{{ $broker->id }}" @selected(old('broker_id')==$broker->id)>{{ $broker->name }}</option>@endforeach</select></div>
          @if(auth()->user()->hasAccess('parties'))<div class="bp-field"><label>Party records</label><a class="bp-btn" href="{{ route('parties.index',['type'=>$pageKey==='purchase-contract'?'Supplier':'Buyer']) }}" target="_blank" rel="noopener">Add / View {{ $pageKey==='purchase-contract'?'Suppliers':'Buyers' }}</a></div>@endif
        @endif
        @if($pageKey==='delivery-order')
          <div class="bp-field"><label for="contract_number">Sale Contract # *</label><select class="bp-select" id="contract_number" name="contract_number" required><option value="">Select contract</option>@foreach($saleContracts as $contract)<option value="{{ $contract->contract_number }}" data-buyer="{{ $contract->party_id }}" data-broker="{{ $contract->broker_id }}" data-yarn="{{ $contract->yarn_type }}" data-rate="{{ $contract->unit_price }}" data-remaining="{{ $contract->remaining_quantity }}" @selected(old('contract_number')===$contract->contract_number)>{{ $contract->contract_number }} · {{ $contract->party?->name }} · {{ number_format((float)$contract->remaining_quantity,3) }} bags remaining</option>@endforeach</select></div>
          <div class="bp-field"><label for="delivery_order_number">D.O. # *</label><input class="bp-input" id="delivery_order_number" name="delivery_order_number" maxlength="60" required value="{{ old('delivery_order_number') }}"></div>
        @endif
        @php($defaultEntryType = old('entry_type', request('entry_type')))
        <div class="bp-field"><label for="entry_type">Entry Type</label>
          <select class="bp-select" id="entry_type" name="entry_type">
            <option value="">Select type</option>
            @foreach(['Inward','Credit Slip','Debit Slip','Outward','Cash In','Cash Out','Deposit','Withdrawal','Asset','Liability','Income','Expense','Home Expense'] as $type)<option value="{{ $type }}" @selected($defaultEntryType === $type)>{{ $type }}</option>@endforeach
          </select>
        </div>
        @endunless
        <div class="bp-field span2"><label for="description">{{ $isJournalVoucher ? 'Narration *' : 'Description *' }}</label><input class="bp-input" id="description" name="description" maxlength="200" required value="{{ old('description') }}"></div>
        @if($pageKey==='journal-voucher')
          @foreach(['debit' => 'Debit Account', 'credit' => 'Credit Account'] as $side => $sideLabel)
            @php($oldAccount = $postingAccounts->firstWhere('id', (int) old($side.'_account_id')))
            <div class="bp-field jv-account-field">
              <label for="{{ $side }}-account-search">{{ $sideLabel }} *</label>
              <input class="bp-input" id="{{ $side }}-account-search" role="combobox" aria-autocomplete="list" aria-controls="{{ $side }}-account-options" aria-expanded="false" autocomplete="off" required data-jv-account="{{ $side }}" placeholder="Type code or account name" value="{{ $oldAccount ? $oldAccount->code.' · '.$oldAccount->name : '' }}">
              <div class="jv-account-options" id="{{ $side }}-account-options" role="listbox" hidden></div>
              <input type="hidden" id="{{ $side }}_account_id" name="{{ $side }}_account_id" value="{{ old($side.'_account_id') }}">
            </div>
          @endforeach
        @endif
        @unless($isJournalVoucher)
        <div class="bp-field"><label for="yarn_type">Yarn Quality</label><input class="bp-input" id="yarn_type" name="yarn_type" maxlength="100" @if($pageKey==='stock-inventory' || in_array($effect,['goods_in','goods_out','bags_in','bags_out'],true)) data-yarn-quality-name @endif value="{{ old('yarn_type') }}" placeholder="e.g. 30s Cotton"></div>
        @if($pageKey==='stock-inventory' || in_array($effect,['goods_in','goods_out','bags_in','bags_out'],true))
          <div class="bp-field"><label for="quality_code">Yarn SKU</label><input class="bp-input" id="quality_code" name="quality_code" inputmode="numeric" pattern="[0-9]{4}" maxlength="4" data-yarn-quality-sku value="{{ old('quality_code') }}" placeholder="Auto from quality"></div>
        @endif
        <div class="bp-field"><label for="quantity">Quantity / Bags{{ in_array($pageKey,['purchase-contract','delivery-order'],true)?' *':'' }}</label><input class="bp-input" id="quantity" name="quantity" type="number" step="1" min="0" inputmode="numeric" data-whole-number @required(in_array($pageKey,['purchase-contract','delivery-order'],true)) value="{{ old('quantity') }}"></div>
        <div class="bp-field"><label for="unit_price">Unit Price{{ in_array($pageKey,['purchase-contract','delivery-order'],true)?' *':'' }}</label><input class="bp-input" id="unit_price" name="unit_price" type="number" step="0.01" min="0" inputmode="decimal" data-money @required(in_array($pageKey,['purchase-contract','delivery-order'],true)) value="{{ old('unit_price') }}"></div>
        @endunless
        <div class="bp-field"><label for="amount">Amount{{ $isJournalVoucher ? ' *' : '' }}</label><input class="bp-input" id="amount" name="amount" type="number" step="0.01" min="{{ $isJournalVoucher ? '0.01' : '0' }}" inputmode="decimal" data-money @required($isJournalVoucher) @readonly(in_array($pageKey,['purchase-contract','delivery-order'],true)) value="{{ old('amount') }}"></div>
        @if($pageKey==='delivery-order')
          <div class="bp-field"><label for="lifted">Delivery Status</label>
            <select class="bp-select" id="lifted" name="lifted">
              <option value="0">Pending / not lifted</option>
              <option value="1">Lifted</option>
            </select>
          </div>
        @else
          <input type="hidden" id="lifted" name="lifted" value="0">
        @endif
        <div class="bp-field span2"><label for="notes">Notes</label><input class="bp-input" id="notes" name="notes" maxlength="2000" value="{{ old('notes') }}"></div>
        @endif
      </div>
      <div class="bp-actions">
        <button class="bp-btn primary" id="save-button">Save</button>
        <button class="bp-btn" type="button" id="new-button">New</button>
        <button class="bp-btn danger" type="button" id="delete-button" hidden>Delete</button>
      </div>
    </form>
    @if($pageKey==='stock-inventory' || in_array($effect,['goods_in','goods_out','bags_in','bags_out'],true))
      <x-yarn-quality-lookup :qualities="$yarnQualities" />
    @endif
    @if($pageKey==='journal-voucher')
      <style>
        .jv-account-field{position:relative}
        .jv-account-options{position:absolute;z-index:20;top:calc(100% + 4px);left:0;right:0;min-width:280px;max-height:260px;overflow-y:auto;padding:5px;border:1px solid #d1d9e0;border-radius:8px;background:#fff;box-shadow:0 10px 28px rgba(15,23,42,.16)}
        .jv-account-options[hidden]{display:none}
        .jv-account-option{display:block;width:100%;padding:8px 10px;border:0;border-radius:6px;background:#fff;color:#0a0f1a;text-align:left;font-size:12.5px;cursor:pointer}
        .jv-account-option:hover,.jv-account-option.active{background:#f0fdfc;color:#087e78}
        .jv-account-option strong{display:block}
        .jv-account-option small{display:block;margin-top:2px;color:#64748b;font-size:11px}
        .jv-account-empty{padding:10px;color:#94a3b8;font-size:12px;text-align:center}
      </style>
      <script>
      (()=>{
        const categoryNames=@json(\App\Models\ChartAccount::CATEGORIES);
        const accounts=@json($postingAccounts->values()).map(account=>({id:account.id,code:account.code,name:account.name,group:categoryNames[account.category]||account.category}));
        const label=account=>`${account.code} · ${account.name}`;
        const normalize=value=>String(value??'').toLowerCase().replace(/[^a-z0-9]+/g,' ').trim();
        const esc=value=>String(value??'').replace(/[&<>"']/g,c=>({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]));
        const score=(account,query)=>{
          if(!query)return 1;
          const code=normalize(account.code),name=normalize(account.name),text=`${code} ${name} ${normalize(account.group)}`;
          if(code===query||name===query)return 100;
          if(code.startsWith(query))return 95;
          if(name.startsWith(query))return 90;
          if(text.includes(query))return 80;
          return query.split(' ').every(word=>text.split(' ').some(part=>part.startsWith(word)))?70:0;
        };
        const boxes={};
        document.querySelectorAll('[data-jv-account]').forEach(input=>{
          const side=input.dataset.jvAccount,hidden=document.getElementById(`${side}_account_id`),options=document.getElementById(`${side}-account-options`);
          let matches=[],highlight=-1;
          const close=()=>{options.hidden=true;input.setAttribute('aria-expanded','false');highlight=-1};
          const set=account=>{input.value=account?label(account):'';hidden.value=account?account.id:'';input.setCustomValidity('');close()};
          const render=()=>{
            if(input.readOnly)return;
            const query=normalize(input.value);
            matches=accounts.map(account=>({account,s:score(account,query)})).filter(r=>r.s>0).sort((a,b)=>b.s-a.s||a.account.code.localeCompare(b.account.code,undefined,{numeric:true})).map(r=>r.account);
            highlight=-1;
            options.innerHTML=matches.length
              ?matches.map((account,i)=>`<button type="button" class="jv-account-option" role="option" data-index="${i}"><strong>${esc(label(account))}</strong><small>${esc(account.group)}</small></button>`).join('')
              :'<div class="jv-account-empty">No matching account</div>';
            options.hidden=false;input.setAttribute('aria-expanded','true');
            options.querySelectorAll('.jv-account-option').forEach(button=>{
              button.addEventListener('mousedown',e=>e.preventDefault());
              button.addEventListener('click',()=>set(matches[Number(button.dataset.index)]));
            });
          };
          const move=delta=>{
            const items=[...options.querySelectorAll('.jv-account-option')];
            if(!items.length)return;
            highlight=(highlight+delta+items.length)%items.length;
            items.forEach((item,i)=>item.classList.toggle('active',i===highlight));
            items[highlight].scrollIntoView({block:'nearest'});
          };
          input.addEventListener('input',()=>{hidden.value='';input.setCustomValidity(input.value.trim()?'Choose an account from the list.':'');render()});
          input.addEventListener('focus',render);
          input.addEventListener('blur',()=>setTimeout(close,150));
          input.addEventListener('keydown',e=>{
            if(input.readOnly)return;
            if(e.key==='ArrowDown'||e.key==='ArrowUp'){e.preventDefault();e.stopImmediatePropagation();if(options.hidden)render();move(e.key==='ArrowDown'?1:-1);return}
            if(e.key==='Escape'&&!options.hidden){e.preventDefault();e.stopImmediatePropagation();close();return}
            if(e.key==='Enter'){
              const choice=highlight>=0?matches[highlight]:(!options.hidden&&input.value.trim()?matches[0]:null);
              if(choice)set(choice);
              if(!hidden.value){e.preventDefault();e.stopImmediatePropagation();render();input.setCustomValidity('Choose an account from the list.')}
            }
          });
          boxes[side]={set,close};
          const initial=accounts.find(account=>String(account.id)===hidden.value);
          if(initial)set(initial);
        });
        window.journalAccounts={
          load:entry=>{for(const side of ['debit','credit'])boxes[side]?.set(accounts.find(a=>String(a.id)===String(entry[`${side}_account_id`]))||null)},
          clear:()=>{for(const side of ['debit','credit'])boxes[side]?.set(null)},
        };
        document.getElementById('entry-form').addEventListener('submit',e=>{
          const missing=['debit','credit'].map(side=>document.getElementById(`${side}-account-search`)).find(input=>!document.getElementById(`${input.dataset.jvAccount}_account_id`).value);
          if(missing){e.preventDefault();missing.setCustomValidity('Choose an account from the list.');missing.reportValidity();return}
          if(document.getElementById('debit_account_id').value===document.getElementById('credit_account_id').value){
            e.preventDefault();const credit=document.getElementById('credit-account-search');credit.setCustomValidity('Debit and Credit must be different accounts.');credit.reportValidity();credit.setCustomValidity('');
          }
        });
      })();
      </script>
    @endif
    <x-entry-history :entries="$entries" />
    @if(in_array($pageKey,['cash-detail','capital-tracking'],true))
      @if(auth()->user()->hasAccess('parties', 'add'))<x-party-quick-add :fields="[['input'=>'party_id','type'=>'Supplier']]" :codes="$newAccountCodes" :parties="$parties" />@endif
    @endif
    <form method="post" id="delete-form" hidden>@csrf @method('DELETE')</form>
    <p class="bp-hint">@if($isExpensePage)Save the {{ $pageKey==='home-expenses'?'household':'business' }} expense name, amount, and optional note here. Then post it in the Day Book.@elseif($pageKey==='journal-voucher')Enter moves to the next field; Enter on Notes saves. The amount is debited to the Debit Account and credited to the Credit Account.@else Enter moves to the next field; Enter on the last field saves. Esc leaves a field. Same reference links an order/contract/voucher movement.@endif</p>
  </div>

  <div class="bp-table-card">
    <div class="bp-table-header">
      <div class="bp-table-title">Saved Entries ({{ $entries->count() }})</div>
      <x-list-filter list=".bp-table-card" :placeholder="$isExpensePage?'Expense name or note':($pageKey==='journal-voucher'?'Account name, reference, narration':'Party name, reference, description')" />
    </div>
    <div class="bp-table-scroll">
      <table class="bp-table">
        <thead>
          <tr>
            <th>Date</th>
            @if($isExpensePage)
              <th>Expense Name</th><th>Amount</th><th>Note</th>
            @elseif($pageKey==='journal-voucher')
              <th>Reference</th><th>Narration</th><th>Debit A/C</th><th>Credit A/C</th><th>Amount</th><th>Actions</th>
            @else
            <th>{{ in_array($pageKey,['purchase-contract','delivery-order'],true)?($pageKey==='delivery-order'?'D.O. #':'Contract #'):'Reference' }}</th>
            @if($pageKey==='delivery-order')<th>Contract #</th>@endif
            @if($pageKey==='cash-detail')<th>Entry Type</th>@endif
            <th>Description</th>
            <th>{{ $pageKey==='purchase-contract'?'Supplier':($pageKey==='delivery-order'?'Buyer':'Party') }}</th>
            @if(in_array($pageKey,['purchase-contract','delivery-order'],true))<th>Broker</th>@endif
            <th>Qty</th><th>Amount</th><th>Actions</th>
            @endif
            @if($isExpensePage)<th>Actions</th>@endif
          </tr>
        </thead>
        <tbody>
          @forelse($entries as $entry)
          <tr data-list-row data-list-text="{{ $entry->party?->name }} {{ $entry->broker?->name }}" data-list-date="{{ $entry->entry_date->toDateString() }}" @if($pageKey!=='searching-program') data-list-amount="{{ (float) $entry->amount }}" @endif>
            <td>{{ $entry->entry_date->format('Y-m-d') }}</td>
            @if($isExpensePage)
              <td>{{ $entry->description }}</td>
              <td>Rs {{ number_format((float)$entry->amount,2) }}</td>
              <td>{{ $entry->notes ?: '—' }}</td>
            @elseif($pageKey==='journal-voucher')
              @php($debitAccount = $postingAccounts->firstWhere('id', $entry->debit_account_id))
              @php($creditAccount = $postingAccounts->firstWhere('id', $entry->credit_account_id))
              <td>{{ $entry->reference ?: '—' }}</td>
              <td>{{ $entry->description }}</td>
              <td>{{ $debitAccount ? $debitAccount->code.' · '.$debitAccount->name : '—' }}</td>
              <td>{{ $creditAccount ? $creditAccount->code.' · '.$creditAccount->name : '—' }}</td>
              <td>Rs {{ number_format((float)$entry->amount,2) }}</td>
            @else
            <td>{{ $entry->reference ?: '—' }}</td>
            @if($pageKey==='delivery-order')<td>{{ $entry->contract_number ?: '—' }}</td>@endif
            @if($pageKey==='cash-detail')<td>{{ $entry->entry_type ?: '—' }}</td>@endif
            <td>{{ $entry->description }}</td>
            <td>{{ optional($parties->firstWhere('id',$entry->party_id))->name ?: '—' }}</td>
            @if(in_array($pageKey,['purchase-contract','delivery-order'],true))<td>{{ optional($parties->firstWhere('id',$entry->broker_id))->name ?: '—' }}</td>@endif
            <td>{{ $entry->quantity ?? '—' }}</td>
            <td>Rs {{ number_format((float)$entry->amount,2) }}</td>
            @endif
            <td style="display:flex;gap:10px">
              <button type="button" class="bp-rowbtn edit-entry" data-entry='@json($entry)'>Edit</button>
              <button type="button" class="bp-rowbtn danger delete-entry" data-id="{{ $entry->id }}">Delete</button>
            </td>
          </tr>
          @empty
          <tr class="empty-row"><td colspan="{{ $isExpensePage?5:($pageKey==='delivery-order'?9:($pageKey==='purchase-contract'?8:($pageKey==='cash-detail'?8:7))) }}">No entries saved yet.</td></tr>
          @endforelse
        </tbody>
      </table>
    </div>
  </div>
  @endif
</main>

@if(!in_array($pageKey,['sale-voucher','purchase-voucher','sale-contract','cash-payment','cash-receipt'],true))
<script>
const form=document.getElementById('entry-form'),method=document.getElementById('method-field'),save=document.getElementById('save-button'),del=document.getElementById('delete-button'),deleteForm=document.getElementById('delete-form');
const fields=['entry_date','reference','{{ $pageKey==='purchase-contract'?'supplier-search':'party_id' }}','{{ $pageKey==='purchase-contract'?'broker-search':'broker_id' }}','contract_number','delivery_order_number','entry_type','description','debit-account-search','credit-account-search','yarn_type','quality_code','quantity','unit_price','amount','lifted','notes'].map(id=>document.getElementById(id)).filter(field=>field&&field.type!=='hidden');
let selected=null,escapeLeft=false;
function fresh(){selected=null;form.action='{{ route('business.store',$pageKey) }}';method.value='POST';save.textContent='{{ $pageKey==='purchase-contract'?'Save Contract':'Save' }}';del.hidden=true;fields.forEach((f,i)=>f.value=i===0?'{{ now()->toDateString() }}':f.id==='reference'&&'{{ $pageKey }}'==='purchase-contract'?@json($suggestedVoucherNumber):f.id==='lifted'?'0':'');for(const id of ['party_id','broker_id']){const hidden=document.getElementById(id);if(hidden?.type==='hidden')hidden.value=''}window.purchaseContractParties?.clear();window.journalAccounts?.clear();updateContractAmount?.();form.dataset.dirty='false';fields[0].focus()}
function loadEntry(e){
  selected=e;form.action=`{{ url('/business/'.$pageKey) }}/${e.id}`;method.value='PUT';save.textContent='{{ $pageKey==='purchase-contract'?'Update Contract':'Update' }}';del.hidden=false;
  for(const f of fields){
    if(['supplier-search','broker-search','debit-account-search','credit-account-search'].includes(f.id))continue;
    const value=e[f.id]??'';
    f.value=f.type==='date'?String(value).slice(0,10):f.dataset.wholeNumber!==undefined&&value!==''?String(Number(value)):value;
  }
  window.purchaseContractParties?.load(e);
  window.journalAccounts?.load(e);
  if('{{ $pageKey }}'==='delivery-order'){const option=contractSelect?.selectedOptions[0];document.getElementById('quantity').max=Number(option?.dataset.remaining||0)+Number(e.quantity||0)}
  updateContractAmount?.();form.dataset.dirty='false';fields[0].focus();
}
document.querySelectorAll('.edit-entry').forEach(b=>b.addEventListener('click',()=>loadEntry(JSON.parse(b.dataset.entry))));
window.entryPage={
  clear:fresh,
  load:loadEntry,
  refresh:()=>updateContractAmount?.(),
  getState:()=>selected,
  setState:value=>{selected=value??null},
  firstField:()=>fields.find(field=>!field.readOnly&&!field.disabled),
};
// ?record=ID (e.g. Edit in the Day Book) opens that saved entry in the form on pages without the F8 viewer.
document.addEventListener('DOMContentLoaded',()=>{
  const wanted=new URLSearchParams(window.location.search).get('record');
  if(!wanted||window.entryHistoryEnabled)return;
  const button=[...document.querySelectorAll('.edit-entry')].find(b=>String(JSON.parse(b.dataset.entry).id)===wanted);
  if(button){loadEntry(JSON.parse(button.dataset.entry));form.scrollIntoView({block:'start'})}
});
document.querySelectorAll('.delete-entry').forEach(b=>b.addEventListener('click',()=>{if(confirm('Delete this entry?')){deleteForm.action=`{{ url('/business/'.$pageKey) }}/${b.dataset.id}`;deleteForm.requestSubmit()}}));
document.getElementById('new-button').addEventListener('click',fresh);
del.addEventListener('click',()=>{if(selected&&confirm('Delete this entry?')){deleteForm.action=`{{ url('/business/'.$pageKey) }}/${selected.id}`;deleteForm.requestSubmit()}});
fields.forEach((f,i)=>f.addEventListener('keydown',e=>{if(e.key==='Enter'&&f.tagName!=='TEXTAREA'){e.preventDefault();i===fields.length-1?form.requestSubmit():fields[i+1].focus()}}));
const contractSelect=document.getElementById('contract_number');
const contractQty=document.getElementById('quantity'),contractRate=document.getElementById('unit_price'),contractAmount=document.getElementById('amount');
// Only contract pages calculate the amount; on other pages it is typed by the user and must be left alone.
const updateContractAmount=()=>{if(!['purchase-contract','delivery-order'].includes('{{ $pageKey }}')||!contractAmount||!contractQty||!contractRate)return;const quantity=contractQty.value.trim(),rate=contractRate.value.trim();if(!quantity||!rate){contractAmount.value='';return}contractAmount.value=((Number(quantity)||0)*(Number(rate)||0)).toFixed(2)};
if(['purchase-contract','delivery-order'].includes('{{ $pageKey }}')){contractQty?.addEventListener('input',updateContractAmount);contractRate?.addEventListener('input',updateContractAmount);updateContractAmount()}
window.addEventListener('storage',event=>{
  if(event.key!=='fm-party-updated'||!event.newValue)return;
  let party;try{party=JSON.parse(event.newValue)}catch{return}
  for(const select of [document.getElementById('party_id'),document.getElementById('broker_id')].filter(element=>element instanceof HTMLSelectElement)){
    const expectedType=select.id==='broker_id'?'Broker':('{{ $pageKey }}'==='purchase-contract'?'Supplier':'Buyer');
    if(party.type!==expectedType||select.querySelector(`option[value="${party.id}"]`))continue;
    select.add(new Option(party.name,party.id));select.value=String(party.id);form.dataset.dirty='true';
  }
});
contractSelect?.addEventListener('change',()=>{
  const option=contractSelect.selectedOptions[0];if(!option?.value)return;
  for(const [id,value] of [['party_id',option.dataset.buyer],['broker_id',option.dataset.broker],['yarn_type',option.dataset.yarn],['unit_price',option.dataset.rate]]){
    const field=document.getElementById(id);if(field&&value)field.value=value;
  }
  const description=document.getElementById('description');if(description&&!description.value&&option.dataset.yarn)description.value=option.dataset.yarn+' delivery';
  const qty=document.getElementById('quantity');if(qty){qty.max=option.dataset.remaining||'';qty.focus()}
  form.dataset.dirty='true';
});
document.addEventListener('input',e=>{if(form.contains(e.target))form.dataset.dirty='true'});
document.addEventListener('keydown',e=>{if(e.key!=='Escape')return;if(document.activeElement.matches('input,select,textarea')){e.preventDefault();document.activeElement.blur();escapeLeft=true;setTimeout(()=>escapeLeft=false,800);return}if(escapeLeft){escapeLeft=false;return}if(form.dataset.dirty==='true'&&!confirm('Discard unsaved changes?'))return;location.href='{{ route('dashboard') }}'});
fields[0].focus();
</script>
@endif
</body>
</html>
