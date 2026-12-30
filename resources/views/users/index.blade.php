<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width,initial-scale=1">
  <title>Users &amp; Roles · Financial Management System</title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
  @include('components.design-system')
  <style>
  *, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }
  body { font-family: 'Inter', system-ui, sans-serif; background: #f0f2f5; color: #0a0f1a; -webkit-font-smoothing: antialiased; }
  a { text-decoration: none; color: inherit; }
  button { font: inherit; cursor: pointer; }

  .page { max-width: 1200px; margin: 0 auto; padding: 28px clamp(14px,2.5vw,36px) 60px; }

  /* ── HEADER ── */
  .pg-h1  { font-size: 20px; font-weight: 800; letter-spacing: -.3px; }
  .pg-sub { font-size: 12.5px; color: #94a3b8; margin-top: 3px; margin-bottom: 20px; }

  /* ── TABS ── */
  .tabs { display: flex; background: #fff; border: 1px solid #e2e8f0; border-radius: 10px; padding: 4px; width: fit-content; margin-bottom: 20px; }
  .tab  { display: inline-flex; align-items: center; gap: 7px; height: 34px; padding: 0 16px; border-radius: 7px; font-size: 13px; font-weight: 600; color: #64748b; transition: all .15s; }
  .tab.on { background: #0a0f1a; color: #8DFFF9; }
  .tab .n  { font-size: 10px; font-weight: 700; padding: 1px 6px; border-radius: 20px; }
  .tab.on .n { background: rgba(141,255,249,.18); color: #8DFFF9; }
  .tab:not(.on) .n { background: #f1f5f9; color: #94a3b8; }

  /* ── ALERTS ── */
  .msg-ok  { margin-bottom: 14px; padding: 10px 16px; border: 1px solid #86efac; border-radius: 9px; background: #f0fdf4; color: #166534; font-size: 13px; font-weight: 500; }
  .msg-err { margin-bottom: 14px; padding: 10px 16px; border: 1px solid #fca5a5; border-radius: 9px; background: #fef2f2; color: #991b1b; font-size: 13px; }

  /* ── CARD ── */
  .card     { background: #fff; border: 1px solid #e2e8f0; border-radius: 14px; overflow: hidden; margin-bottom: 16px; box-shadow: 0 1px 3px rgba(0,0,0,.05); }
  .c-head   { padding: 14px 20px; border-bottom: 1px solid #f1f5f9; }
  .c-head h2 { font-size: 14px; font-weight: 700; }
  .c-head p  { font-size: 12px; color: #94a3b8; margin-top: 2px; }
  .c-body   { padding: 20px; }

  /* ── INPUTS ── */
  .fgrid { display: grid; grid-template-columns: repeat(4,minmax(0,1fr)); gap: 14px; }
  .fl { display: block; font-size: 11.5px; font-weight: 600; color: #374151; margin-bottom: 5px; }
  .fi { width: 100%; height: 38px; padding: 0 11px; border: 1px solid #d1d5db; border-radius: 8px; background: #fff; color: #0a0f1a; font: 500 13px 'Inter',sans-serif; transition: border-color .15s, box-shadow .15s; }
  .fi:focus { outline: none; border-color: #8DFFF9; box-shadow: 0 0 0 3px rgba(141,255,249,.22); }
  select.fi { appearance: none; background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='11' height='11' viewBox='0 0 20 20' fill='none' stroke='%2394a3b8' stroke-width='2.2' stroke-linecap='round'%3E%3Cpath d='M5 8l5 5 5-5'/%3E%3C/svg%3E"); background-repeat: no-repeat; background-position: right 11px center; padding-right: 30px; }

  /* ── BUTTONS ── */
  .btn      { display: inline-flex; align-items: center; gap: 5px; height: 36px; padding: 0 15px; border: 1px solid #d1d5db; border-radius: 8px; background: #fff; color: #374151; font: 600 12.5px 'Inter',sans-serif; transition: all .14s; white-space: nowrap; cursor: pointer; }
  .btn:hover { background: #f8fafc; border-color: #94a3b8; }
  .btn-p    { background: #0a0f1a; border-color: #0a0f1a; color: #8DFFF9; }
  .btn-p:hover { background: #1e293b !important; }
  .btn-d    { border-color: #fecaca; color: #dc2626; }
  .btn-d:hover { background: #fef2f2 !important; }
  .btn-sm   { height: 30px; padding: 0 11px; font-size: 12px; border-radius: 7px; }
  .btn-ghost { border-color: transparent; background: transparent; color: #64748b; }
  .btn-ghost:hover { background: #f1f5f9 !important; color: #0a0f1a; }
  .f-actions { display: flex; align-items: center; gap: 8px; flex-wrap: wrap; margin-top: 16px; padding-top: 16px; border-top: 1px solid #f1f5f9; }
  .chk { display: inline-flex; align-items: center; gap: 7px; font-size: 13px; font-weight: 500; color: #374151; cursor: pointer; }
  .chk input { width: 16px; height: 16px; accent-color: #0a0f1a; cursor: pointer; }

  /* ── USERS TABLE ── */
  .tbl { width: 100%; border-collapse: collapse; font-size: 13px; }
  .tbl thead th { padding: 9px 16px; background: #f8fafc; border-bottom: 1px solid #e2e8f0; color: #64748b; font-size: 11px; font-weight: 700; text-align: left; white-space: nowrap; text-transform: uppercase; letter-spacing: .5px; }
  .tbl tbody td { padding: 11px 16px; border-bottom: 1px solid #f1f5f9; color: #374151; vertical-align: middle; }
  .tbl tbody tr:last-child td { border-bottom: 0; }
  .tbl tbody tr:hover td { background: #fafcff; }
  .pill { display: inline-flex; align-items: center; padding: 3px 9px; border-radius: 20px; font-size: 11px; font-weight: 700; }
  .p-owner  { background: #0a0f1a; color: #8DFFF9; }
  .p-on     { background: #f0fdf4; color: #166534; }
  .p-off    { background: #fef2f2; color: #b91c1c; }
  .p-role   { background: #EEF2F8; color: #334155; }
  .row-acts { display: flex; align-items: center; gap: 6px; }
  .empty-td { padding: 32px; text-align: center; color: #94a3b8; font-size: 13px; }

  /* ══════════════════════════════════════════════════
     PERMISSION GRID
  ══════════════════════════════════════════════════ */

  /* role name + quick fill */
  .role-top { display: flex; align-items: flex-end; gap: 16px; flex-wrap: wrap; margin-bottom: 18px; }
  .role-top .rn { flex: 0 1 240px; }
  .qf       { display: flex; align-items: center; gap: 6px; flex-wrap: wrap; }
  .qf-lbl   { font-size: 10.5px; font-weight: 700; color: #94a3b8; text-transform: uppercase; letter-spacing: .5px; }
  .qf-btn   { height: 28px; padding: 0 12px; border: 1px solid #e2e8f0; border-radius: 20px; background: #fff; color: #374151; font: 600 11.5px 'Inter',sans-serif; cursor: pointer; transition: all .13s; }
  .qf-btn:hover { background: #EEF2F8; border-color: #c7d4e8; }
  .qf-clear { color: #94a3b8; }
  .qf-clear:hover { background: #fef2f2 !important; border-color: #fca5a5 !important; color: #dc2626 !important; }

  /* outer shell: left nav + right panel */
  .perm-shell { display: grid; grid-template-columns: 190px 1fr; border: 1px solid #e2e8f0; border-radius: 12px; overflow: hidden; min-height: 300px; }

  /* ── left group nav ── */
  .grp-nav { background: #f8fafc; border-right: 1px solid #e2e8f0; }
  .grp-item { display: flex; align-items: center; justify-content: space-between; padding: 10px 14px; font-size: 12.5px; font-weight: 600; color: #64748b; border-left: 3px solid transparent; cursor: pointer; user-select: none; transition: all .12s; }
  .grp-item:hover { background: #EEF2F8; color: #0a0f1a; }
  .grp-item.on { background: #EEF2F8; color: #0a0f1a; border-left-color: #0a0f1a; }
  .grp-item .gc { font-size: 10px; font-weight: 700; padding: 1px 6px; border-radius: 20px; background: #e2e8f0; color: #64748b; flex-shrink: 0; }
  .grp-item.on .gc { background: #0a0f1a; color: #8DFFF9; }

  /* ── right panels ── */
  .grp-panels { overflow-y: auto; max-height: 480px; background: #fff; }
  .grp-panel  { display: none; }
  .grp-panel.on { display: block; }

  /* ── permission TABLE ── */
  .ptbl { width: 100%; border-collapse: collapse; table-layout: fixed; }
  .ptbl thead { position: sticky; top: 0; z-index: 3; }
  .ptbl thead th {
    background: #f8fafc;
    border-bottom: 2px solid #e2e8f0;
    padding: 9px 6px;
    text-align: center;
    font-size: 10.5px; font-weight: 700; color: #374151;
    text-transform: uppercase; letter-spacing: .5px;
    white-space: nowrap;
  }
  .ptbl thead th.th-page {
    text-align: left; padding-left: 16px;
    width: 200px; min-width: 160px;
    border-right: 1px solid #e2e8f0;
  }
  .ptbl thead th.th-act { width: 76px; }
  .ptbl thead th.th-all { width: 60px; border-left: 1px solid #e2e8f0; }

  /* thead label: checkbox on top, text below */
  .ptbl thead th label {
    display: inline-flex; flex-direction: column; align-items: center; gap: 4px;
    cursor: pointer; font-size: 10.5px; font-weight: 700; color: #374151;
  }
  .ptbl thead th label input { display: block; width: 15px; height: 15px; accent-color: #0a0f1a; cursor: pointer; }

  /* tbody rows */
  .ptbl tbody td {
    padding: 0 6px; height: 46px;
    text-align: center; vertical-align: middle;
    border-bottom: 1px solid #f1f5f9;
  }
  .ptbl tbody tr:last-child td { border-bottom: 0; }
  .ptbl tbody tr:hover td { background: #f8fbff; }
  .ptbl tbody tr:hover td.td-page { background: #f8fbff; }

  .ptbl td.td-page {
    text-align: left; padding-left: 16px; padding-right: 10px;
    font-size: 13px; font-weight: 500; color: #374151;
    border-right: 1px solid #f1f5f9;
  }
  .ptbl td.td-all { border-left: 1px solid #f1f5f9; }

  /* checkboxes in cells */
  .ptbl tbody td input[type=checkbox] {
    width: 17px; height: 17px; accent-color: #0a0f1a; cursor: pointer; display: block; margin: 0 auto;
  }
  .ptbl tbody td label { display: flex; align-items: center; justify-content: center; width: 100%; height: 100%; cursor: pointer; }

  /* N/A */
  .na { color: #e2e8f0; font-size: 16px; line-height: 1; display: block; text-align: center; }

  /* tip */
  .perm-tip { font-size: 11px; color: #94a3b8; margin-left: auto; padding-left: 12px; }

  @media(max-width:1024px) { .fgrid { grid-template-columns: repeat(2,1fr); } }
  @media(max-width:680px)  { .fgrid { grid-template-columns: 1fr; } .perm-shell { grid-template-columns: 1fr; } .grp-nav { display: flex; flex-wrap: wrap; gap: 4px; padding: 8px; border-right: 0; border-bottom: 1px solid #e2e8f0; } .grp-item { border-left: 0; border-radius: 7px; padding: 6px 10px; } .grp-item.on { border-bottom: 2px solid #0a0f1a; } }
  </style>
</head>
<body>
@include('components.main-navigation')

<main class="page">

  <div class="pg-h1">Users &amp; Roles</div>
  <div class="pg-sub">Manage who can log in and what each role is allowed to do.</div>

  {{-- TABS --}}
  <nav class="tabs" aria-label="Section">
    <a class="tab {{ $tab==='users'?'on':'' }}" href="{{ route('users.index') }}">
      Users <span class="n">{{ $users->count() }}</span>
    </a>
    <a class="tab {{ $tab==='roles'?'on':'' }}" href="{{ route('users.index',['tab'=>'roles']) }}">
      Roles <span class="n">{{ $roles->count() }}</span>
    </a>
  </nav>

  @if(session('success'))
    <div class="msg-ok" role="status">{{ session('success') }}</div>
  @endif
  @if($errors->any())
    <div class="msg-err" role="alert">
      @foreach($errors->all() as $e)<div>{{ $e }}</div>@endforeach
    </div>
  @endif

  {{-- ═══════════════ USERS TAB ═══════════════ --}}
  @if($tab==='users')

  <div class="card">
    <div class="c-head">
      <h2>{{ $editingUser ? 'Edit User' : 'Add User' }}</h2>
      <p>{{ $editingUser ? 'Update details then save.' : 'Create a new login.' }}</p>
    </div>
    <div class="c-body">
      <form method="post" action="{{ $editingUser ? route('users.update',$editingUser) : route('users.store') }}" autocomplete="off">
        @csrf
        @if($editingUser) @method('PUT') @endif
        <div class="fgrid">
          <div>
            <label class="fl" for="u-name">Full Name</label>
            <input class="fi" id="u-name" name="name" maxlength="100"
              value="{{ old('name',$editingUser?->name) }}" placeholder="e.g. Ahmed Khan" required>
          </div>
          <div>
            <label class="fl" for="u-email">Email</label>
            <input class="fi" id="u-email" name="email" type="email" maxlength="255"
              value="{{ old('email',$editingUser?->email) }}" placeholder="user@example.com" autocomplete="off" required>
          </div>
          <div>
            <label class="fl" for="u-pass">{{ $editingUser ? 'New Password (blank = keep)' : 'Password' }}</label>
            <input class="fi" id="u-pass" name="password" type="text" minlength="8" maxlength="72"
              placeholder="Min 8 characters" autocomplete="off" @required(!$editingUser)>
          </div>
          @php($chosenRole = (string) old('role', $editingUser?->is_owner ? 'owner' : $editingUser?->role_id))
          <div>
            <label class="fl" for="u-role">Role</label>
            <select class="fi" id="u-role" name="role" required>
              <option value="">— Select role —</option>
              @foreach($roles as $r)
                <option value="{{ $r->id }}" @selected($chosenRole===(string)$r->id)>{{ $r->name }}</option>
              @endforeach
              <option value="owner" @selected($chosenRole==='owner')>Owner (full access)</option>
            </select>
          </div>
        </div>
        <div class="f-actions">
          @if($editingUser)
            <label class="chk">
              <input type="hidden" name="is_active" value="0">
              <input type="checkbox" name="is_active" value="1" @checked(old('is_active',$editingUser->is_active))>
              Allow login
            </label>
          @endif
          <button class="btn btn-p" type="submit">{{ $editingUser ? 'Update User' : 'Save User' }}</button>
          @if($editingUser)
            <a class="btn btn-ghost" href="{{ route('users.index') }}">Cancel</a>
          @endif
        </div>
      </form>
    </div>
  </div>

  <div class="card">
    <div class="c-head"><h2>All Users</h2></div>
    <div style="overflow-x:auto">
      <table class="tbl" style="min-width:580px">
        <thead>
          <tr>
            <th>Name</th><th>Email</th><th>Role</th><th>Status</th><th>Actions</th>
          </tr>
        </thead>
        <tbody>
          @forelse($users as $u)
          <tr>
            <td style="font-weight:600;color:#0a0f1a">{{ $u->name }}</td>
            <td style="color:#64748b">{{ $u->email }}</td>
            <td>
              @if($u->is_owner)<span class="pill p-owner">Owner</span>
              @else<span class="pill p-role">{{ $u->role?->name ?? '—' }}</span>@endif
            </td>
            <td>
              <span class="pill {{ $u->is_active ? 'p-on' : 'p-off' }}">
                {{ $u->is_active ? 'Active' : 'Inactive' }}
              </span>
            </td>
            <td>
              <div class="row-acts">
                <a class="btn btn-sm" href="{{ route('users.index',['edit'=>$u->id]) }}">Edit</a>
                @unless($u->is(auth()->user()))
                <form method="post" action="{{ route('users.destroy',$u) }}"
                  onsubmit="return confirm(@js('Delete login for '.$u->name.'?'))">
                  @csrf @method('DELETE')
                  <button class="btn btn-sm btn-d" type="submit">Delete</button>
                </form>
                @endunless
              </div>
            </td>
          </tr>
          @empty
          <tr><td colspan="5" class="empty-td">No users yet.</td></tr>
          @endforelse
        </tbody>
      </table>
    </div>
  </div>

  {{-- ═══════════════ ROLES TAB ═══════════════ --}}
  @else
  @php($chosen = old('name') === null ? ($editingRole?->permissions ?? []) : (array) old('permissions', []))

  <div class="card">
    <div class="c-head">
      <h2>{{ $editingRole ? 'Edit Role: '.$editingRole->name : 'Add Role' }}</h2>
      <p>Name the role, pick what it can do in each section, then save.</p>
    </div>
    <div class="c-body">
      <form id="role-form" method="post"
        action="{{ $editingRole ? route('roles.update',$editingRole) : route('roles.store') }}">
        @csrf
        @if($editingRole) @method('PUT') @endif

        {{-- role name + quick fill --}}
        <div class="role-top">
          <div class="rn">
            <label class="fl" for="r-name">Role Name</label>
            <input class="fi" id="r-name" name="name" maxlength="60"
              value="{{ old('name',$editingRole?->name) }}" placeholder="e.g. Accountant" required>
          </div>
          <div class="qf">
            <span class="qf-lbl">Quick fill:</span>
            <button class="qf-btn" type="button" data-fill="all">✓ Tick all</button>
            <button class="qf-btn" type="button" data-fill="see">View only</button>
            <button class="qf-btn" type="button" data-fill="no-delete">All except Delete</button>
            <button class="qf-btn qf-clear" type="button" data-fill="none">✕ Clear all</button>
          </div>
        </div>

        {{-- LEFT NAV + RIGHT PANEL --}}
        <div class="perm-shell">

          {{-- left: group nav --}}
          <div class="grp-nav" id="grp-nav">
            @foreach($groups as $group => $pages)
            @php($gid = 'g-'.Str::slug($group))
            <div class="grp-item {{ $loop->first ? 'on' : '' }}"
                 data-target="{{ $gid }}" role="button" tabindex="0">
              <span>{{ $group }}</span>
              <span class="gc">{{ count($pages) }}</span>
            </div>
            @endforeach
          </div>

          {{-- right: permission panels --}}
          <div class="grp-panels">
            @foreach($groups as $group => $pages)
            @php($gid = 'g-'.Str::slug($group))

            <div class="grp-panel {{ $loop->first ? 'on' : '' }}" id="{{ $gid }}">
              <table class="ptbl">
                <thead>
                  <tr>
                    <th class="th-page">Page</th>
                    @foreach($actions as $action => $label)
                    <th class="th-act">
                      <label title="Toggle {{ $label }} — all pages">
                        <input type="checkbox" data-col="{{ $action }}" data-gid="{{ $gid }}">
                        {{ $label }}
                      </label>
                    </th>
                    @endforeach
                    <th class="th-all">
                      <label title="Toggle all — {{ $group }}">
                        <input type="checkbox" data-grp-all="{{ $gid }}">
                        All
                      </label>
                    </th>
                  </tr>
                </thead>
                <tbody>
                  @foreach($pages as $page => [$pageLabel, , , $pageActions])
                  <tr data-pr data-gid="{{ $gid }}">
                    <td class="td-page">{{ $pageLabel }}</td>
                    @foreach($actions as $action => $label)
                    <td>
                      @if(in_array($action, $pageActions, true))
                        <label title="{{ ($action==='edit' ? ($editLabels[$page] ?? $label) : $label) }}: {{ $pageLabel }}">
                          <input type="checkbox"
                                 name="permissions[{{ $page }}][]"
                                 value="{{ $action }}"
                                 data-action="{{ $action }}"
                                 data-gid="{{ $gid }}"
                                 @checked(in_array($action,(array)($chosen[$page]??[]),true))>
                        </label>
                      @else
                        <span class="na">–</span>
                      @endif
                    </td>
                    @endforeach
                    <td class="td-all">
                      <input type="checkbox" data-row-all data-gid="{{ $gid }}"
                             style="display:block;margin:0 auto;width:17px;height:17px;accent-color:#0a0f1a;cursor:pointer"
                             aria-label="All: {{ $pageLabel }}">
                    </td>
                  </tr>
                  @endforeach
                </tbody>
              </table>
            </div>{{-- grp-panel --}}
            @endforeach
          </div>{{-- grp-panels --}}

        </div>{{-- perm-shell --}}

        <div class="f-actions">
          <button class="btn btn-p" type="submit">
            {{ $editingRole ? 'Update Role' : 'Save Role' }}
          </button>
          @if($editingRole)
            <a class="btn btn-ghost" href="{{ route('users.index',['tab'=>'roles']) }}">Cancel</a>
          @endif
          <span class="perm-tip">Click a section on the left · Use column checkboxes to tick all at once</span>
        </div>
      </form>
    </div>
  </div>

  {{-- roles list --}}
  <div class="card">
    <div class="c-head"><h2>All Roles</h2></div>
    <div style="overflow-x:auto">
      <table class="tbl" style="min-width:460px">
        <thead>
          <tr><th>Role</th><th>Pages allowed</th><th>Users</th><th>Actions</th></tr>
        </thead>
        <tbody>
          <tr>
            <td><span class="pill p-owner">Owner</span></td>
            <td style="color:#64748b">Full access to everything</td>
            <td style="font-weight:600">{{ $users->where('is_owner',true)->count() }}</td>
            <td style="color:#94a3b8;font-size:12px">Built-in</td>
          </tr>
          @forelse($roles as $role)
          <tr>
            <td style="font-weight:600">{{ $role->name }}</td>
            <td style="color:#64748b">{{ count($role->permissions) }} {{ Str::plural('page', count($role->permissions)) }}</td>
            <td style="font-weight:600">{{ $role->users_count }}</td>
            <td>
              <div class="row-acts">
                <a class="btn btn-sm" href="{{ route('users.index',['tab'=>'roles','edit'=>$role->id]) }}">Edit</a>
                <form method="post" action="{{ route('roles.destroy',$role) }}"
                  onsubmit="return confirm(@js('Delete role '.$role->name.'?'))">
                  @csrf @method('DELETE')
                  <button class="btn btn-sm btn-d" type="submit">Delete</button>
                </form>
              </div>
            </td>
          </tr>
          @empty
          <tr><td colspan="4" class="empty-td">No roles yet. Create one above.</td></tr>
          @endforelse
        </tbody>
      </table>
    </div>
  </div>

  <script>
  (() => {
    const form = document.getElementById('role-form');

    /* ── group tab switching ── */
    document.querySelectorAll('.grp-item').forEach(item => {
      const activate = () => {
        document.querySelectorAll('.grp-item').forEach(x => { x.classList.remove('on'); x.setAttribute('aria-pressed','false'); });
        document.querySelectorAll('.grp-panel').forEach(x => x.classList.remove('on'));
        item.classList.add('on');
        item.setAttribute('aria-pressed','true');
        document.getElementById(item.dataset.target)?.classList.add('on');
      };
      item.addEventListener('click', activate);
      item.addEventListener('keydown', e => { if (e.key === 'Enter' || e.key === ' ') { e.preventDefault(); activate(); } });
    });

    /* ── helpers ── */
    const pboxes = scope => [...scope.querySelectorAll('input[name^="permissions"]')];
    const tick   = (list, on) => list.forEach(b => { b.checked = on; });

    const keepSee = row => {
      const all  = pboxes(row);
      const see  = all.find(b => b.value === 'see');
      if (!see) return;
      const rest = all.filter(b => b !== see);
      if (!see.checked) tick(rest, false);
      else if (rest.some(b => b.checked)) see.checked = true;
    };

    const sync = (box, list) => {
      if (!box || !list.length) return;
      const on = list.filter(b => b.checked).length;
      box.checked       = on === list.length;
      box.indeterminate = on > 0 && on < list.length;
    };

    const refreshGid = gid => {
      /* row-all */
      document.querySelectorAll(`.perm-row[data-gid="${gid}"]`).forEach(row => {
        sync(row.querySelector('[data-row-all]'), pboxes(row));
      });
      /* column headers */
      @json(array_keys($actions)).forEach(action => {
        const colBox = form.querySelector(`[data-col="${action}"][data-gid="${gid}"]`);
        const list   = [...form.querySelectorAll(`.perm-row[data-gid="${gid}"] input[value="${action}"]`)];
        sync(colBox, list);
      });
      /* group-all */
      const grpAll  = form.querySelector(`[data-grp-all="${gid}"]`);
      const grpList = pboxes(form).filter(b => b.closest('[data-gid]')?.dataset.gid === gid);
      sync(grpAll, grpList);
    };

    const refreshAll = () =>
      [...document.querySelectorAll('.grp-panel')].forEach(p => refreshGid(p.id));

    /* ── change ── */
    form.addEventListener('change', e => {
      const b   = e.target;
      const gid = b.dataset.gid ?? b.closest('[data-gid]')?.dataset.gid;

      if ('rowAll' in b.dataset) {
        tick(pboxes(b.closest('.perm-row')), b.checked);
        if (b.checked) {
          const see = pboxes(b.closest('.perm-row')).find(x => x.value === 'see');
          if (see) see.checked = true;
        }
      } else if (b.dataset.col) {
        const rows = [...form.querySelectorAll(`.perm-row[data-gid="${gid}"]`)];
        rows.forEach(row => {
          const cell = row.querySelector(`input[value="${b.dataset.col}"]`);
          if (cell) cell.checked = b.checked;
        });
        if (b.dataset.col !== 'see') rows.forEach(row => keepSee(row));
        else rows.forEach(row => { if (!b.checked) tick(pboxes(row).filter(x => x.value !== 'see'), false); });
      } else if ('grpAll' in b.dataset) {
        const list = pboxes(form).filter(x => x.closest('[data-gid]')?.dataset.gid === b.dataset.grpAll);
        tick(list, b.checked);
      } else if (b.name?.startsWith('permissions')) {
        keepSee(b.closest('.perm-row'));
      }

      if (gid) refreshGid(gid);
    });

    /* ── quick fill ── */
    form.addEventListener('click', e => {
      const fill = e.target.closest('[data-fill]')?.dataset.fill;
      if (!fill) return;
      pboxes(form).forEach(b => {
        b.checked =
          fill === 'all' ||
          (fill === 'see'       && b.value === 'see') ||
          (fill === 'no-delete' && b.value !== 'delete');
        if (fill === 'none') b.checked = false;
      });
      refreshAll();
    });

    refreshAll();
  })();
  </script>
  @endif

</main>
</body>
</html>
