<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width,initial-scale=1">
  <x-favicon />
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800;900&display=swap" rel="stylesheet">
  <title>Chart of Accounts · QYH</title>
  <style>
    :root{font-family:Inter,Arial,sans-serif;color:var(--ink);background:#fff}*{box-sizing:border-box}body{margin:0;background:#fff}
    .coa-wrap{max-width:1740px;margin:auto;padding:18px clamp(16px,5.3vw,100px) 48px}
    .coa-head{display:flex;justify-content:space-between;align-items:center;gap:16px;flex-wrap:wrap;margin-bottom:22px}
    .coa-head h1{margin:0 0 7px;font-size:29px;line-height:1.15;color:var(--ink);letter-spacing:-.4px}
    .coa-head p{margin:0;color:var(--muted);font-size:13px}
    .coa-head-actions{display:flex;align-items:center;gap:10px;flex-wrap:wrap}
    .coa-btn{min-height:42px;padding:10px 16px;border:1px solid var(--line-strong);border-radius:7px;background:#fff;color:var(--ink);text-decoration:none;font:500 13px Inter,Arial,sans-serif;cursor:pointer;display:inline-flex;align-items:center;justify-content:center;white-space:nowrap}
    .coa-btn:hover{border-color:var(--accent);background:var(--surface)}
    .coa-alert{padding:11px 14px;border:1px solid #86efac;border-radius:6px;background:#f0fdf4;color:#166534;margin-bottom:14px}
    .coa-error{padding:11px 14px;border:1px solid #fca5a5;border-radius:6px;background:#fef2f2;color:#991b1b;margin-bottom:14px}
    .coa-range{position:relative}.coa-range>summary,.coa-management>summary{list-style:none;cursor:pointer}
    .coa-range>summary::-webkit-details-marker,.coa-management>summary::-webkit-details-marker{display:none}
    .coa-range[open] .coa-range-form{position:absolute;right:0;top:50px;z-index:5;width:min(470px,calc(100vw - 32px));padding:16px;background:#fff;border:1px solid var(--line);border-radius:8px;box-shadow:0 12px 30px rgba(31,68,121,.10)}
    .coa-range-form{display:flex;align-items:end;gap:10px;flex-wrap:wrap}
    .coa-document{border:1px solid var(--line);background:#fff;padding:42px clamp(20px,3.2vw,42px);min-height:560px}
    .page-toolbar{max-width:100%;overflow-x:auto}
    .coa-document-head{display:flex;justify-content:space-between;align-items:flex-end;gap:18px;padding-bottom:18px;border-bottom:1px solid var(--line)}
    .coa-document-head h2{margin:0;color:var(--ink);font:800 26px/1.15 Inter,Arial,sans-serif}
    .coa-document-meta{color:var(--muted);text-align:right;font:14px/1.55 Inter,Arial,sans-serif}
    .coa-ledger-table{width:100%;border-collapse:collapse;table-layout:fixed}
    .coa-ledger-table col:first-child{width:112px}.coa-ledger-table col:last-child{width:36%}
    .coa-ledger-table thead th{padding:14px 10px 8px;text-align:left;color:var(--muted);font:600 11px Inter,Arial,sans-serif;border-bottom:1px solid var(--line)}
    .coa-ledger-table td{padding:8px 10px;border-bottom:1px solid var(--line);font:14px/1.45 Inter,Arial,sans-serif;color:var(--ink);overflow-wrap:anywhere}
    .coa-ledger-table td:first-child{font-variant-numeric:tabular-nums;color:var(--ink)}
    .coa-ledger-table td:last-child{color:var(--muted);font-size:13px}
    .coa-ledger-table tbody::before{content:'';display:block;height:18px}
    .coa-ledger-group td{padding:11px 10px;background:var(--mist);border-bottom:1px solid var(--line-strong);color:var(--ink);font-size:16px;font-weight:700}
    .coa-ledger-group td:first-child{border-left:4px solid var(--strong);color:var(--ink)}.coa-ledger-group td:last-child{color:var(--muted);font-weight:400}
    .coa-ledger-table .coa-ledger-group .r-link{color:var(--ink)!important;font-weight:700!important;border-bottom:0!important;text-decoration:none!important}
    .coa-ledger-row td:first-child{padding-left:24px}.coa-ledger-row td:nth-child(2){padding-left:34px}
    .coa-ledger-table .coa-ledger-row .r-link{color:var(--ink)!important;font-weight:500!important;border-bottom:0!important;text-decoration:none!important}
    .coa-ledger-table .r-link:hover{text-decoration:underline!important}
    .coa-unused{margin-left:8px;color:var(--faint);font-size:12px}
    .coa-empty{text-align:center;padding:32px!important;color:var(--muted)!important}
    .coa-management{margin-top:22px;border:1px solid var(--line);border-radius:7px;background:#fff}
    .coa-management>summary{padding:14px 18px;color:var(--ink);font-size:13px;font-weight:650}
    .coa-management[open]>summary{border-bottom:1px solid var(--line);background:var(--surface)}
    .coa-admin-content{padding:18px}.coa-admin-content h2{margin:0 0 14px;font-size:17px;color:var(--ink)}
    .coa-form-grid{display:grid;grid-template-columns:repeat(4,minmax(130px,1fr));gap:12px}
    .coa-field{display:flex;flex-direction:column;gap:5px}.coa-field label{font-size:10px;font-weight:750;color:var(--muted);text-transform:uppercase;letter-spacing:.04em}
    .coa-field input,.coa-field select{height:38px;min-width:0;padding:0 9px;border:1px solid var(--line-strong);border-radius:6px;background:#fff;color:var(--text);font:13px Inter,Arial,sans-serif}
    .coa-field input:focus,.coa-field select:focus{outline:2px solid var(--line-strong);border-color:var(--strong)}
    .coa-inline{display:flex;align-items:center;gap:7px;font-size:12px;color:var(--text);margin-top:12px}
    .coa-submit,.coa-actions{display:flex;justify-content:flex-end;margin-top:14px}
    .coa-admin-table-wrap{overflow:auto;margin-top:22px}.coa-admin-table{width:100%;border-collapse:collapse;min-width:980px;font-size:12px}
    .coa-admin-table th{text-align:left;padding:10px;background:var(--surface);color:var(--muted);font-size:10px;text-transform:uppercase;letter-spacing:.04em;border-bottom:1px solid var(--line)}
    .coa-admin-table td{padding:9px 10px;border-bottom:1px solid var(--line-soft);vertical-align:middle}
    .coa-admin-table tr:hover{background:var(--surface)}.coa-admin-table .num{text-align:right;font-variant-numeric:tabular-nums}
    .coa-code{font-family:ui-monospace,Consolas,monospace;font-weight:700;color:var(--strong)}
    .coa-account-name{font-weight:650;color:var(--ink)}.coa-party{display:block;color:var(--muted);font-size:10px;margin-top:2px}
    .coa-badge{display:inline-block;padding:3px 7px;border-radius:999px;background:var(--tint);color:var(--strong);font-size:10px;font-weight:700}
    .coa-badge.inactive{background:#fef2f2;color:#991b1b}.coa-edit{min-width:720px;padding:16px;margin-top:8px;border:1px solid var(--line);border-radius:8px;background:var(--surface)}
    .coa-edit summary{cursor:pointer;color:var(--strong);font-weight:700}
    .coa-help{margin:11px 0 0;color:var(--muted);font-size:11px}
    @media(max-width:850px){.coa-form-grid{grid-template-columns:repeat(2,minmax(0,1fr))}.coa-document{padding:28px 22px}}
    @media(max-width:520px){.coa-wrap{padding:16px 12px 32px}.coa-head{align-items:flex-start;flex-direction:column}.coa-head-actions{width:100%}.coa-head-actions>.coa-btn,.coa-head-actions>.coa-range{flex:1}.coa-head-actions>.coa-range>.coa-btn{width:100%}.coa-form-grid{grid-template-columns:1fr}.coa-document{padding:22px 14px}.coa-document-head{align-items:flex-start;flex-direction:column}.coa-document-meta{text-align:left}.coa-document-head h2{font-size:27px}.coa-ledger-table col:first-child{width:70px}.coa-ledger-table td{padding:8px 6px}.coa-ledger-row td:first-child{padding-left:12px}.coa-ledger-row td:nth-child(2){padding-left:14px}}
    @media print{body{background:#fff}.app-nav,.page-toolbar,.coa-head,.coa-alert,.coa-error,.coa-range,.coa-management{display:none!important}.coa-wrap{max-width:none;padding:0}.coa-document{border:0;padding:0;min-height:0}.coa-document-head{padding-bottom:12px}.coa-document-head h2{font-size:24pt}.coa-document-meta{font-size:10pt}.coa-ledger-table td{padding:4px 6px;font-size:10pt}.coa-ledger-table tr{break-inside:avoid}.coa-ledger-table tbody::before{height:8px}.coa-ledger-group{break-after:avoid}.coa-ledger-group td{print-color-adjust:exact;-webkit-print-color-adjust:exact}}
  </style>
</head>
<body>
@php($mayAdd = auth()->user()->hasAccess('chart-of-accounts', 'add'))
@php($mayEdit = auth()->user()->hasAccess('chart-of-accounts', 'edit'))
@include('components.main-navigation')
<main class="coa-wrap">
  <header class="coa-head">
    <div><h1>Chart of A/C</h1><p>Every group has its own thousand, low to high. A full group continues in the next free thousand ({{ $nextGroupCode }}).</p></div>
    <div class="coa-head-actions">
      @if($mayAdd || $mayEdit)<a class="coa-btn" href="#coa-management" onclick="document.getElementById('coa-management').open = true">{{ $mayAdd && $mayEdit ? 'Add / Edit Accounts' : ($mayAdd ? 'Add Accounts' : 'Edit Accounts') }}</a>@endif
      <details class="coa-range">
        <summary class="coa-btn">Change range</summary>
        <form class="coa-range-form" method="get" action="{{ route('accounts.report','chart-of-accounts') }}">
          <div class="coa-field"><label for="start_code">Start code</label><input id="start_code" name="start_code" type="number" min="1000" max="{{ $lastCode }}" value="{{ $startCode }}" required></div>
          <div class="coa-field"><label for="end_code">End code</label><input id="end_code" name="end_code" type="number" min="1000" max="{{ $lastCode }}" value="{{ $endCode }}" required></div>
          <button class="coa-btn" type="submit" name="preview" value="1">Preview</button>
        </form>
      </details>
    </div>
  </header>

  @if(session('success'))<div class="coa-alert" role="status">{{ session('success') }}</div>@endif
  @if($errors->any())<div class="coa-error" role="alert">{{ $errors->first() }}</div>@endif

  @php($accountGroups = $accounts->groupBy(fn ($account) => intdiv((int) $account->code, 1000) * 1000))
  <section class="coa-document" aria-label="Chart of accounts report">
    <header class="coa-document-head">
      <h2>Chart Of A/C</h2>
      <div class="coa-document-meta">{{ now()->format('d-M-y') }}<br>Code range: {{ $startCode }}–{{ $endCode }}</div>
    </header>
    <table class="coa-ledger-table">
      <colgroup><col><col><col></colgroup>
      <thead><tr><th>Code</th><th>Account</th><th>What it is for</th></tr></thead>
      @forelse($accountGroups as $block=>$groupAccounts)
        <tbody>
          @if((int) $groupAccounts->first()->code !== $block)
            @php($continuedGroup = $groupAccounts->first()->parent)
            <tr class="coa-ledger-group"><td>{{ $block }}</td><td>{{ $continuedGroup?->name }}</td><td>{{ $continuedGroup && intdiv((int) $continuedGroup->code, 1000) * 1000 !== $block ? 'Continued from '.$continuedGroup->code : $continuedGroup?->description }}</td></tr>
          @endif
          @foreach($groupAccounts as $account)
            <tr class="{{ (int) $account->code === $block ? 'coa-ledger-group' : 'coa-ledger-row' }}">
              <td><x-ledger-link :account="$account->id" >{{ $account->code }}</x-ledger-link></td>
              <td><x-ledger-link :account="$account->id" >{{ $account->name }}</x-ledger-link></td>
              <td>{{ $account->description ?: ($account->party ? $account->party->type.($account->parent?->party_type === \App\Models\ChartAccount::BROKERAGE_LEDGER ? ' brokerage' : '') : ($account->profit_share_percentage !== null ? 'Partner, '.(float) $account->profit_share_percentage.'% share' : '')) }}@if(! $account->parent_id && ! $account->children_count && ! $account->journal_lines_count)<span class="coa-unused">not used yet</span>@endif</td>
            </tr>
          @endforeach
        </tbody>
      @empty
        <tbody><tr><td class="coa-empty" colspan="3">No accounts exist in this code range.</td></tr></tbody>
      @endforelse
    </table>
  </section>

  @if($mayAdd || $mayEdit)
  <details id="coa-management" class="coa-management">
    <summary>Manage Chart Accounts · Add, edit, and configure posting accounts</summary>
    <div class="coa-admin-content">
      @if($mayAdd)
      <h2>Add Account</h2>
      <form method="post" action="{{ route('chart-accounts.store') }}">
      @csrf
      <div class="coa-form-grid">
        <div class="coa-field"><label for="new-code">Account code</label><input id="new-code" name="code" inputmode="numeric" pattern="[1-9][0-9]{3,4}" maxlength="5" value="{{ old('code') }}" placeholder="Automatic: {{ $nextGroupCode }}" data-next-group="{{ $nextGroupCode }}"></div>
        <div class="coa-field"><label for="new-name">Account name</label><input id="new-name" name="name" maxlength="150" value="{{ old('name') }}" required placeholder="Account name"></div>
        <div class="coa-field"><label for="new-description">What it is for (3-4 words)</label><input id="new-description" name="description" maxlength="60" value="{{ old('description') }}" placeholder="Short description"></div>
        <div class="coa-field"><label for="new-category">Category</label><select id="new-category" name="category" required>@foreach($categories as $key=>$label)<option value="{{ $key }}" @selected(old('category')===$key)>{{ $label }}</option>@endforeach</select></div>
        <div class="coa-field"><label for="new-parent">Parent account</label><select id="new-parent" name="parent_id"><option value="">New group (own thousand)</option>@foreach($parents as $parent)<option value="{{ $parent->id }}" data-next="{{ $groupInfo[$parent->id]['next'] }}" data-category="{{ $parent->category }}" data-normal="{{ $parent->normal_balance }}" @selected(old('parent_id')==$parent->id)>{{ $parent->code }} · {{ $parent->name }}</option>@endforeach</select></div>
        <div class="coa-field"><label for="new-normal-balance">Normal balance</label><select id="new-normal-balance" name="normal_balance"><option value="debit">Debit</option><option value="credit">Credit</option></select></div>
        <div class="coa-field"><label for="new-role">Automatic posting role</label><select id="new-role" name="posting_role"><option value="">No automatic role</option>@foreach($postingRoles as $key=>$label)<option value="{{ $key }}" @selected(old('posting_role')===$key)>{{ $label }}</option>@endforeach</select></div>
        <div class="coa-field"><label for="new-party-type">Party control account</label><select id="new-party-type" name="party_type"><option value="">Not a party control account</option>@foreach($partyTypes as $type=>$category)<option value="{{ $type }}" @selected(old('party_type')===$type)>{{ $type }}</option>@endforeach</select></div>
        <div class="coa-field"><label for="new-party-code-start">Party ledger range start</label><input id="new-party-code-start" name="party_code_start" inputmode="numeric" pattern="[1-9][0-9]{3,4}" maxlength="5" value="{{ old('party_code_start') }}" placeholder="Control accounts only"></div>
        <div class="coa-field"><label for="new-party-code-end">Party ledger range end</label><input id="new-party-code-end" name="party_code_end" inputmode="numeric" pattern="[1-9][0-9]{3,4}" maxlength="5" value="{{ old('party_code_end') }}" placeholder="Control accounts only"></div>
        <div class="coa-field"><label for="new-subaccount-code-start">Partner code range start</label><input id="new-subaccount-code-start" name="subaccount_code_start" inputmode="numeric" pattern="[1-9][0-9]{3,4}" maxlength="5" value="{{ old('subaccount_code_start') }}" placeholder="Partner parent only"></div>
        <div class="coa-field"><label for="new-subaccount-code-end">Partner code range end</label><input id="new-subaccount-code-end" name="subaccount_code_end" inputmode="numeric" pattern="[1-9][0-9]{3,4}" maxlength="5" value="{{ old('subaccount_code_end') }}" placeholder="Partner parent only"></div>
        <div class="coa-field"><label for="new-profit-share">Partner profit share (%)</label><input id="new-profit-share" name="profit_share_percentage" type="number" min="0" max="100" step="0.01" value="{{ old('profit_share_percentage') }}" placeholder="Partner leaf only"></div>
        <div class="coa-field"><label for="new-fixed-distribution-amount">Fixed distribution amount (Rs)</label><input id="new-fixed-distribution-amount" name="fixed_distribution_amount" type="number" min="0" step="0.01" value="{{ old('fixed_distribution_amount') }}" placeholder="Partner leaf only"></div>
      </div>
      <label class="coa-inline"><input type="hidden" name="is_active" value="0"><input type="checkbox" name="is_active" value="1" checked> Active</label>
      <div class="coa-submit"><button class="coa-btn primary" type="submit">Add Account</button></div>
      </form>
      <p class="coa-help">Leave the code empty and the next free number of the chosen parent is used. Parent accounts group balances but cannot receive postings. Add each partner or owner as an active leaf account and set either a profit-sharing percentage or a fixed amount. Percentages may total less than 100%; the owner keeps the remainder in Retained Earnings.</p>
      @endif
      <h2 style="margin-top:26px">Accounts ({{ $accounts->count() }})</h2>
      <div class="coa-admin-table-wrap">
      <table class="coa-admin-table">
        <thead><tr><th>Code</th><th>Account</th><th>Category</th><th>Parent</th><th>Normal</th><th>Posting role</th><th>Status</th><th class="num">Debit</th><th class="num">Credit</th><th>Edit</th></tr></thead>
        <tbody>
        @forelse($accounts as $account)
          @php($isPartySubledger = $account->party_id || ($account->is_system && $account->parent?->party_type))
          @php($isPartnerGroup = $account->posting_role === 'partner_current_accounts')
          @php($isPartnerAccount = $account->parent?->posting_role === 'partner_current_accounts')
          @php($debit = (float) ($account->debit_total ?? 0))
          @php($credit = (float) ($account->credit_total ?? 0))
          <tr>
            <td class="coa-code"><x-ledger-link :account="$account->id" >{{ $account->code }}</x-ledger-link>@isset($groupInfo[$account->id])<span class="coa-party">Codes {{ $groupInfo[$account->id]['ranges'] }}</span>@endisset</td>
            <td><span class="coa-account-name"><x-ledger-link :account="$account->id" >{{ $account->name }}</x-ledger-link></span>@if($account->description)<span class="coa-party">{{ $account->description }}</span>@endif @if($account->party)<span class="coa-party">{{ $account->party->type }} subledger</span>@endif @if($account->children_count)<span class="coa-party">Parent account · {{ $account->children_count }} children</span>@endif</td>
            <td>{{ $categories[$account->category] ?? $account->category }}</td>
            <td><x-ledger-link :account="$account->parent_id" >{{ $account->parent ? $account->parent->code.' · '.$account->parent->name : '—' }}</x-ledger-link></td>
            <td>{{ ucfirst($account->normal_balance) }}</td>
            <td>{{ $postingRoles[$account->posting_role] ?? ($account->party_type ? $account->party_type.' control · '.$account->party_code_start.'–'.$account->party_code_end : '—') }}@if($isPartnerAccount)<span class="coa-party">Profit share · {{ number_format((float) $account->profit_share_percentage, 2) }}%</span>@endif @if($isPartnerGroup)<span class="coa-party">Partner code range · {{ $account->subaccount_code_start }}–{{ $account->subaccount_code_end }}</span>@endif</td>
            <td><span class="coa-badge {{ $account->is_active ? '' : 'inactive' }}">{{ $account->is_active ? 'Active' : 'Inactive' }}</span></td>
            <td class="num">{{ number_format($debit, 2) }}</td>
            <td class="num">{{ number_format($credit, 2) }}</td>
            <td>
              @if($mayEdit)
              <details>
                <summary>Edit</summary>
                <form class="coa-edit" method="post" action="{{ route('chart-accounts.update',$account) }}">
                  @csrf @method('PUT')
                  @if($isPartySubledger)
                    <div class="coa-form-grid"><div class="coa-field"><label>What it is for (3-4 words)</label><input name="description" maxlength="60" value="{{ $account->description }}"></div></div>
                    <input type="hidden" name="code" value="{{ $account->code }}">
                    <input type="hidden" name="name" value="{{ $account->name }}">
                  @else
                  <div class="coa-form-grid">
                    <div class="coa-field"><label>Account code</label><input name="code" inputmode="numeric" pattern="[1-9][0-9]{3,4}" maxlength="5" value="{{ $account->code }}" required></div>
                    <div class="coa-field"><label>Account name</label><input name="name" maxlength="150" value="{{ $account->name }}" required></div>
                    <div class="coa-field"><label>What it is for (3-4 words)</label><input name="description" maxlength="60" value="{{ $account->description }}"></div>
                    <div class="coa-field"><label>Category</label><select name="category" required>@foreach($categories as $key=>$label)<option value="{{ $key }}" @selected($account->category===$key)>{{ $label }}</option>@endforeach</select></div>
                    <div class="coa-field"><label>Parent account</label><select name="parent_id"><option value="">Group (own thousand)</option>@if($account->parent && ! $parents->contains('id', $account->parent_id))<option value="{{ $account->parent_id }}" selected>{{ $account->parent->code }} · {{ $account->parent->name }}</option>@endif @foreach($parents as $parent)<option value="{{ $parent->id }}" @selected($account->parent_id===$parent->id)>{{ $parent->code }} · {{ $parent->name }}</option>@endforeach</select></div>
                    <div class="coa-field"><label>Normal balance</label><select name="normal_balance"><option value="debit" @selected($account->normal_balance==='debit')>Debit</option><option value="credit" @selected($account->normal_balance==='credit')>Credit</option></select></div>
                    <div class="coa-field"><label>Automatic posting role</label><select name="posting_role" @disabled($account->children_count)>@if($account->children_count)<option value="">—</option>@else<option value="">No automatic role</option>@foreach($postingRoles as $key=>$label)<option value="{{ $key }}" @selected($account->posting_role===$key)>{{ $label }}</option>@endforeach @endif</select></div>
                    <div class="coa-field"><label>Party control account</label><select name="party_type" @disabled($account->posting_role)><option value="">Not a party control account</option>@foreach($partyTypes as $type=>$category)<option value="{{ $type }}" @selected($account->party_type===$type)>{{ $type }}</option>@endforeach</select></div>
                    <div class="coa-field"><label>Party ledger range start</label><input name="party_code_start" inputmode="numeric" pattern="[1-9][0-9]{3,4}" maxlength="5" value="{{ $account->party_code_start }}" placeholder="Control accounts only"></div>
                    <div class="coa-field"><label>Party ledger range end</label><input name="party_code_end" inputmode="numeric" pattern="[1-9][0-9]{3,4}" maxlength="5" value="{{ $account->party_code_end }}" placeholder="Control accounts only"></div>
                    <div class="coa-field"><label>Partner code range start</label><input name="subaccount_code_start" inputmode="numeric" pattern="[1-9][0-9]{3,4}" maxlength="5" value="{{ $account->subaccount_code_start }}" placeholder="Partner parent only" @disabled(!$isPartnerGroup)></div>
                    <div class="coa-field"><label>Partner code range end</label><input name="subaccount_code_end" inputmode="numeric" pattern="[1-9][0-9]{3,4}" maxlength="5" value="{{ $account->subaccount_code_end }}" placeholder="Partner parent only" @disabled(!$isPartnerGroup)></div>
                    <div class="coa-field"><label>Partner profit share (%)</label><input name="profit_share_percentage" type="number" min="0" max="100" step="0.01" value="{{ $account->profit_share_percentage }}" placeholder="Partner leaf only" @disabled(!$isPartnerAccount)></div>
                    <div class="coa-field"><label>Fixed distribution amount (Rs)</label><input name="fixed_distribution_amount" type="number" min="0" step="0.01" value="{{ $account->fixed_distribution_amount }}" placeholder="Partner leaf only" @disabled(!$isPartnerAccount)></div>
                  </div>
                  @endif
                  @if($isPartySubledger)
                    <input type="hidden" name="category" value="{{ $account->category }}">
                    <input type="hidden" name="parent_id" value="{{ $account->parent_id }}">
                    <input type="hidden" name="normal_balance" value="{{ $account->normal_balance }}">
                  @endif
                  @if($isPartySubledger || $account->posting_role)
                    <input type="hidden" name="party_type" value="{{ $account->party_type }}">
                  @endif
                  @if($isPartnerGroup && $account->children_count)
                    <input type="hidden" name="posting_role" value="partner_current_accounts">
                  @endif
                  <label class="coa-inline" style="margin-top:12px"><input type="hidden" name="is_active" value="0"><input type="checkbox" name="is_active" value="1" @checked($account->is_active)> Active</label>
                  <div class="coa-actions"><button class="coa-btn primary" type="submit">Save Account</button></div>
                </form>
              </details>
              @endif
            </td>
          </tr>
        @empty
          <tr><td colspan="10" style="text-align:center;padding:32px;color:var(--muted)">No accounts exist in this code range.</td></tr>
        @endforelse
        </tbody>
      </table>
      </div>
    </div>
  </details>
  @endif
</main>
<script>
(()=>{
  const parent=document.getElementById('new-parent'),code=document.getElementById('new-code'),category=document.getElementById('new-category'),normal=document.getElementById('new-normal-balance');
  if(!parent)return;
  const showNextCode=()=>{code.placeholder=`Automatic: ${parent.selectedOptions[0]?.dataset.next||code.dataset.nextGroup}`};
  parent.addEventListener('change',()=>{
    const group=parent.selectedOptions[0]?.dataset;
    if(group?.category){category.value=group.category;normal.value=group.normal}
    showNextCode();
  });
  showNextCode();
})();
</script>
</body>
</html>
