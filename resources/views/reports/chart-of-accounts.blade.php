<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width,initial-scale=1">
  <title>Chart of Accounts · Financial Management System</title>
  <style>
    :root{font-family:Inter,Arial,sans-serif;color:#1f2937;background:#f3f6fa}*{box-sizing:border-box}body{margin:0}
    .coa-wrap{max-width:1600px;margin:auto;padding:26px clamp(14px,3vw,44px) 48px}
    .coa-head{display:flex;justify-content:space-between;align-items:center;gap:14px;flex-wrap:wrap;margin-bottom:18px}
    .coa-head h1{margin:0 0 5px;font-size:26px;color:#17324f}.coa-head p{margin:0;color:#64748b;font-size:13px}
    .coa-btn{min-height:38px;padding:8px 14px;border:1px solid #cbd5e1;border-radius:7px;background:#fff;color:#334155;text-decoration:none;font:600 12px inherit;cursor:pointer}
    .coa-btn.primary{background:#17324f;border-color:#17324f;color:#fff}.coa-btn:hover{border-color:#0f766e}
    .coa-alert{padding:11px 14px;border:1px solid #86efac;border-radius:8px;background:#f0fdf4;color:#166534;margin-bottom:14px}
    .coa-error{padding:11px 14px;border:1px solid #fca5a5;border-radius:8px;background:#fef2f2;color:#991b1b;margin-bottom:14px}
    .coa-card{background:#fff;border:1px solid #dce3eb;border-radius:12px;padding:20px;margin-bottom:16px;box-shadow:0 3px 14px #0f172a08}
    .coa-card h2{margin:0 0 14px;font-size:17px;color:#243955}
    .coa-form-grid{display:grid;grid-template-columns:repeat(6,minmax(120px,1fr));gap:12px}
    .coa-field{display:flex;flex-direction:column;gap:5px}.coa-field label{font-size:10px;font-weight:750;color:#64748b;text-transform:uppercase;letter-spacing:.04em}
    .coa-field input,.coa-field select{height:38px;min-width:0;padding:0 9px;border:1px solid #cbd5e1;border-radius:6px;background:#fff;color:#1f2937;font:13px inherit}
    .coa-field input:focus,.coa-field select:focus{outline:2px solid #99f6e4;border-color:#0f766e}
    .coa-inline{display:flex;align-items:center;gap:7px;font-size:12px;color:#475569}
    .coa-submit{display:flex;justify-content:flex-end;margin-top:14px}
    .coa-table-wrap{overflow:auto}.coa-table{width:100%;border-collapse:collapse;min-width:1020px;font-size:12px}
    .coa-table th{text-align:left;padding:10px;background:#f8fafc;color:#64748b;font-size:10px;text-transform:uppercase;letter-spacing:.04em;border-bottom:1px solid #dbe3ec}
    .coa-table td{padding:9px 10px;border-bottom:1px solid #edf1f5;vertical-align:middle}
    .coa-table tr:hover{background:#fbfdff}.coa-table .num{text-align:right;font-variant-numeric:tabular-nums}
    .coa-code{font-family:ui-monospace,Consolas,monospace;font-weight:700;color:#1d4ed8}
    .coa-account-name{font-weight:650;color:#243955}.coa-party{display:block;color:#64748b;font-size:10px;margin-top:2px}
    .coa-badge{display:inline-block;padding:3px 7px;border-radius:999px;background:#ecfeff;color:#155e75;font-size:10px;font-weight:700}
    .coa-badge.inactive{background:#fef2f2;color:#991b1b}.coa-edit{min-width:720px;padding:16px;margin-top:8px;border:1px solid #dbe3ec;border-radius:8px;background:#f8fafc}
    .coa-edit summary{cursor:pointer;color:#0f766e;font-weight:700}.coa-actions{display:flex;justify-content:flex-end;margin-top:10px}
    .coa-filter{display:flex;align-items:end;gap:10px;flex-wrap:wrap}.coa-filter .coa-field{width:150px}
    .coa-help{margin:11px 0 0;color:#64748b;font-size:11px}
    @media(max-width:850px){.coa-form-grid{grid-template-columns:repeat(2,minmax(0,1fr))}}
    @media(max-width:500px){.coa-wrap{padding:16px 10px}.coa-form-grid{grid-template-columns:1fr}.coa-head{align-items:flex-start;flex-direction:column}}
    @media print{body{background:#fff}.app-nav,.page-toolbar,.coa-head,.coa-form-card,.coa-filter-card,.coa-edit,.coa-actions{display:none!important}.coa-wrap{max-width:none;padding:0}.coa-card{border:0;box-shadow:none;padding:0}.coa-table{min-width:0;font-size:9pt}.coa-table th,.coa-table td{padding:5px}}
  </style>
</head>
<body>
@include('components.main-navigation')
<main class="coa-wrap">
  <header class="coa-head">
    <div><h1>Chart of Accounts</h1><p>Four-digit account codes, parent hierarchy, posting roles and account balances. Seeded demo contacts are excluded; their records are preserved.</p></div>
    <button class="coa-btn" type="button" onclick="window.print()">Print</button>
  </header>

  @if(session('success'))<div class="coa-alert" role="status">{{ session('success') }}</div>@endif
  @if($errors->any())<div class="coa-error" role="alert">{{ $errors->first() }}</div>@endif

  <section class="coa-card coa-filter-card">
    <form class="coa-filter" method="get" action="{{ route('accounts.report','chart-of-accounts') }}">
      <div class="coa-field"><label for="start_code">Start code</label><input id="start_code" name="start_code" type="number" min="1000" max="9999" value="{{ $startCode }}" required></div>
      <div class="coa-field"><label for="end_code">End code</label><input id="end_code" name="end_code" type="number" min="1000" max="9999" value="{{ $endCode }}" required></div>
      <button class="coa-btn primary" type="submit" name="preview" value="1">Filter Accounts</button>
      @if($chartPreview)<a class="coa-btn" href="{{ route('accounts.report','chart-of-accounts') }}">Show All</a>@endif
    </form>
  </section>

  <section class="coa-card coa-form-card">
    <h2>Add Account</h2>
    <form method="post" action="{{ route('chart-accounts.store') }}">
      @csrf
      <div class="coa-form-grid">
        <div class="coa-field"><label for="new-code">Four-digit code</label><input id="new-code" name="code" inputmode="numeric" pattern="[1-9][0-9]{3}" maxlength="4" value="{{ old('code') }}" required></div>
        <div class="coa-field"><label for="new-name">Account name</label><input id="new-name" name="name" maxlength="150" value="{{ old('name') }}" required></div>
        <div class="coa-field"><label for="new-category">Category</label><select id="new-category" name="category" required>@foreach($categories as $key=>$label)<option value="{{ $key }}" @selected(old('category')===$key)>{{ $label }}</option>@endforeach</select></div>
        <div class="coa-field"><label for="new-parent">Parent account</label><select id="new-parent" name="parent_id"><option value="">Top-level account</option>@foreach($parents as $parent)<option value="{{ $parent->id }}" @selected(old('parent_id')==$parent->id)>{{ $parent->code }} · {{ $parent->name }}</option>@endforeach</select></div>
        <div class="coa-field"><label for="new-normal-balance">Normal balance</label><select id="new-normal-balance" name="normal_balance"><option value="debit">Debit</option><option value="credit">Credit</option></select></div>
        <div class="coa-field"><label for="new-role">Automatic posting role</label><select id="new-role" name="posting_role"><option value="">No automatic role</option>@foreach($postingRoles as $key=>$label)<option value="{{ $key }}" @selected(old('posting_role')===$key)>{{ $label }}</option>@endforeach</select></div>
        <div class="coa-field"><label for="new-party-type">Party control account</label><select id="new-party-type" name="party_type"><option value="">Not a party control account</option>@foreach($partyTypes as $type=>$category)<option value="{{ $type }}" @selected(old('party_type')===$type)>{{ $type }}</option>@endforeach</select></div>
      </div>
      <label class="coa-inline" style="margin-top:12px"><input type="hidden" name="is_active" value="0"><input type="checkbox" name="is_active" value="1" checked> Active</label>
      <div class="coa-submit"><button class="coa-btn primary" type="submit">Add Account</button></div>
    </form>
    <p class="coa-help">Parent accounts group balances but cannot receive postings. Assign automatic roles only to active leaf accounts. Contact subledgers are allocated beneath Receivables and Payables.</p>
  </section>

  <section class="coa-card">
    <h2>Accounts ({{ $accounts->count() }})</h2>
    <div class="coa-table-wrap">
      <table class="coa-table">
        <thead><tr><th>Code</th><th>Account</th><th>Category</th><th>Parent</th><th>Normal</th><th>Posting role</th><th>Status</th><th class="num">Debit</th><th class="num">Credit</th><th>Edit</th></tr></thead>
        <tbody>
        @forelse($accounts as $account)
          @php($debit = (float) ($account->debit_total ?? 0))
          @php($credit = (float) ($account->credit_total ?? 0))
          <tr>
            <td class="coa-code">{{ $account->code }}</td>
            <td><span class="coa-account-name">{{ $account->name }}</span>@if($account->party)<span class="coa-party">{{ $account->party->type }} subledger</span>@endif @if($account->children_count)<span class="coa-party">Parent account · {{ $account->children_count }} children</span>@endif</td>
            <td>{{ $categories[$account->category] ?? $account->category }}<span class="coa-party">{{ $categoryRanges[$account->category] ?? '' }}</span></td>
            <td>{{ $account->parent ? $account->parent->code.' · '.$account->parent->name : '—' }}</td>
            <td>{{ ucfirst($account->normal_balance) }}</td>
            <td>{{ $postingRoles[$account->posting_role] ?? ($account->party_type ? $account->party_type.' control' : '—') }}</td>
            <td><span class="coa-badge {{ $account->is_active ? '' : 'inactive' }}">{{ $account->is_active ? 'Active' : 'Inactive' }}</span></td>
            <td class="num">{{ number_format($debit, 2) }}</td>
            <td class="num">{{ number_format($credit, 2) }}</td>
            <td>
              <details>
                <summary>Edit</summary>
                <form class="coa-edit" method="post" action="{{ route('chart-accounts.update',$account) }}">
                  @csrf @method('PUT')
                  <div class="coa-form-grid">
                    <div class="coa-field"><label>Four-digit code</label><input name="code" inputmode="numeric" pattern="[1-9][0-9]{3}" maxlength="4" value="{{ $account->code }}" required></div>
                    <div class="coa-field"><label>Account name</label><input name="name" maxlength="150" value="{{ $account->name }}" required @readonly($account->party_id)></div>
                    <div class="coa-field"><label>Category</label><select name="category" required @disabled($account->party_id)>@foreach($categories as $key=>$label)<option value="{{ $key }}" @selected($account->category===$key)>{{ $label }}</option>@endforeach</select></div>
                    <div class="coa-field"><label>Parent account</label><select name="parent_id" @disabled($account->party_id)><option value="">Top-level account</option>@foreach($parents as $parent)<option value="{{ $parent->id }}" @selected($account->parent_id===$parent->id)>{{ $parent->code }} · {{ $parent->name }}</option>@endforeach</select></div>
                    <div class="coa-field"><label>Normal balance</label><select name="normal_balance" @disabled($account->party_id)><option value="debit" @selected($account->normal_balance==='debit')>Debit</option><option value="credit" @selected($account->normal_balance==='credit')>Credit</option></select></div>
                    <div class="coa-field"><label>Automatic posting role</label><select name="posting_role" @disabled($account->party_id || $account->children_count)>@if($account->party_id || $account->children_count)<option value="">—</option>@else<option value="">No automatic role</option>@foreach($postingRoles as $key=>$label)<option value="{{ $key }}" @selected($account->posting_role===$key)>{{ $label }}</option>@endforeach @endif</select></div>
                    <div class="coa-field"><label>Party control account</label><select name="party_type" @disabled($account->party_id || $account->posting_role)><option value="">Not a control account</option>@foreach($partyTypes as $type=>$category)<option value="{{ $type }}" @selected($account->party_type===$type)>{{ $type }}</option>@endforeach</select></div>
                  </div>
                  @if($account->party_id)
                    <input type="hidden" name="category" value="{{ $account->category }}">
                    <input type="hidden" name="parent_id" value="{{ $account->parent_id }}">
                    <input type="hidden" name="normal_balance" value="{{ $account->normal_balance }}">
                  @endif
                  @if($account->party_id || $account->posting_role)
                    <input type="hidden" name="party_type" value="{{ $account->party_type }}">
                  @endif
                  <label class="coa-inline" style="margin-top:12px"><input type="hidden" name="is_active" value="0"><input type="checkbox" name="is_active" value="1" @checked($account->is_active)> Active</label>
                  <div class="coa-actions"><button class="coa-btn primary" type="submit">Save Account</button></div>
                </form>
              </details>
            </td>
          </tr>
        @empty
          <tr><td colspan="10" style="text-align:center;padding:32px;color:#64748b">No accounts exist in this code range.</td></tr>
        @endforelse
        </tbody>
      </table>
    </div>
  </section>
</main>
</body>
</html>
