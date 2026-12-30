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
    *{box-sizing:border-box;margin:0;padding:0}
    body{font-family:'Inter',system-ui,sans-serif;background:#f0f2f5;color:#0a0f1a;-webkit-font-smoothing:antialiased}
    a{text-decoration:none;color:inherit}
    button{font:inherit;cursor:pointer}

    /* ── PAGE WRAP ── */
    .ur-page{max-width:1400px;margin:0 auto;padding:28px clamp(14px,2.5vw,40px) 60px}

    /* ── PAGE HEADER ── */
    .ur-header{display:flex;align-items:flex-start;justify-content:space-between;gap:16px;margin-bottom:24px;flex-wrap:wrap}
    .ur-header-left h1{font-size:22px;font-weight:800;color:#0a0f1a;letter-spacing:-.3px}
    .ur-header-left p{margin-top:4px;color:#64748b;font-size:13px;max-width:560px;line-height:1.5}

    /* ── TABS ── */
    .ur-tabs{display:flex;gap:0;background:#fff;border:1px solid #e2e8f0;border-radius:10px;padding:4px;width:fit-content;margin-bottom:22px}
    .ur-tab{display:inline-flex;align-items:center;gap:7px;height:36px;padding:0 18px;border-radius:7px;font-size:13px;font-weight:600;color:#64748b;transition:all .15s}
    .ur-tab:hover{color:#0a0f1a}
    .ur-tab.active{background:#0a0f1a;color:#8DFFF9}
    .ur-tab .ur-tab-count{font-size:11px;font-weight:700;padding:1px 6px;border-radius:20px;background:rgba(255,255,255,.15)}
    .ur-tab:not(.active) .ur-tab-count{background:#f1f5f9;color:#94a3b8}

    /* ── ALERTS ── */
    .ur-flash{margin-bottom:16px;padding:11px 16px;border:1px solid #86efac;border-radius:9px;background:#f0fdf4;color:#166534;font-size:13px;font-weight:500}
    .ur-errors{margin-bottom:16px;padding:11px 16px;border:1px solid #fca5a5;border-radius:9px;background:#fef2f2;color:#991b1b;font-size:13px}

    /* ── CARDS ── */
    .ur-card{background:#fff;border:1px solid #e2e8f0;border-radius:14px;overflow:hidden;margin-bottom:18px;box-shadow:0 1px 4px rgba(0,0,0,.05)}
    .ur-card-head{padding:16px 22px;border-bottom:1px solid #f1f5f9;display:flex;align-items:center;justify-content:space-between;gap:12px}
    .ur-card-head h2{font-size:15px;font-weight:700;color:#0a0f1a}
    .ur-card-head p{font-size:12px;color:#94a3b8;margin-top:2px}
    .ur-card-body{padding:22px}

    /* ── FORM GRID ── */
    .ur-grid{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:16px}
    .ur-grid-3{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:16px}
    .ur-field label{display:block;margin-bottom:6px;color:#374151;font-size:12px;font-weight:600;letter-spacing:.01em}
    .ur-input{
      width:100%;height:40px;padding:0 12px;
      border:1px solid #d1d5db;border-radius:8px;
      background:#fff;color:#0a0f1a;
      font:500 13px 'Inter',sans-serif;
      transition:border-color .15s,box-shadow .15s;
    }
    .ur-input:focus{outline:none;border-color:#8DFFF9;box-shadow:0 0 0 3px rgba(141,255,249,.25)}
    select.ur-input{appearance:none;background-image:url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='12' height='12' viewBox='0 0 20 20' fill='none' stroke='%2394a3b8' stroke-width='2' stroke-linecap='round'%3E%3Cpath d='M5 8l5 5 5-5'/%3E%3C/svg%3E");background-repeat:no-repeat;background-position:right 12px center;padding-right:32px}

    /* ── BUTTONS ── */
    .ur-btn{
      display:inline-flex;align-items:center;gap:6px;
      height:38px;padding:0 16px;
      border:1px solid #d1d5db;border-radius:8px;
      background:#fff;color:#374151;
      font:600 13px 'Inter',sans-serif;
      transition:all .15s;white-space:nowrap;
    }
    .ur-btn:hover{background:#f8fafc;border-color:#94a3b8}
    .ur-btn.primary{background:#0a0f1a;border-color:#0a0f1a;color:#8DFFF9}
    .ur-btn.primary:hover{background:#1e293b;border-color:#1e293b}
    .ur-btn.danger{border-color:#fecaca;color:#dc2626;background:#fff}
    .ur-btn.danger:hover{background:#fef2f2}
    .ur-btn.sm{height:32px;padding:0 12px;font-size:12px;border-radius:7px}
    .ur-btn.ghost{border-color:transparent;background:transparent;color:#64748b}
    .ur-btn.ghost:hover{background:#f1f5f9;border-color:#e2e8f0;color:#0a0f1a}

    /* ── ACTIONS ROW ── */
    .ur-actions{display:flex;align-items:center;gap:8px;flex-wrap:wrap;margin-top:18px;padding-top:18px;border-top:1px solid #f1f5f9}
    .ur-check{display:inline-flex;align-items:center;gap:8px;color:#374151;font-size:13px;font-weight:500;cursor:pointer}
    .ur-check input[type=checkbox]{width:16px;height:16px;accent-color:#0a0f1a;cursor:pointer;border-radius:4px}

    /* ── TABLES ── */
    .ur-scroll{overflow-x:auto}
    .ur-table{width:100%;border-collapse:collapse;font-size:13px}
    .ur-table thead th{
      padding:10px 20px;
      background:#f8fafc;
      border-bottom:1px solid #e2e8f0;
      color:#64748b;font-size:11.5px;font-weight:700;
      text-align:left;white-space:nowrap;
      text-transform:uppercase;letter-spacing:.4px;
    }
    .ur-table tbody td{padding:12px 20px;border-bottom:1px solid #f1f5f9;color:#374151;vertical-align:middle}
    .ur-table tbody tr:last-child td{border-bottom:0}
    .ur-table tbody tr:hover td{background:#fafcff}

    /* ── STATUS PILLS ── */
    .ur-pill{display:inline-flex;align-items:center;gap:5px;padding:3px 10px;border-radius:20px;font-size:11.5px;font-weight:700}
    .ur-pill.owner{background:#0a0f1a;color:#8DFFF9}
    .ur-pill.active{background:#f0fdf4;color:#166534}
    .ur-pill.off{background:#fef2f2;color:#b91c1c}
    .ur-pill.role{background:#EEF2F8;color:#334155}

    /* ── ROW ACTIONS ── */
    .ur-row-actions{display:flex;align-items:center;gap:6px}

    /* ── ROLE QUICK FILL STRIP ── */
    .ur-fill-strip{display:flex;align-items:center;gap:8px;flex-wrap:wrap}
    .ur-fill-strip span{font-size:11.5px;font-weight:600;color:#94a3b8;margin-right:4px}

    /* ── PERMISSIONS TABLE ── */
    .ur-access{table-layout:fixed;min-width:860px}
    .ur-access thead th{padding:10px 6px;text-align:center;font-size:11px}
    .ur-access thead th:first-child{text-align:left;padding-left:20px;width:200px}
    .ur-access td{padding:8px 6px;text-align:center;vertical-align:middle;height:44px}
    .ur-access td:first-child{text-align:left;padding-left:20px;font-size:13px;color:#374151}
    .ur-access tbody tr:hover td{background:#fafcff}
    .ur-access .perm-group td{background:#f8fafc;color:#0a0f1a;font-size:12px;font-weight:700;text-transform:uppercase;letter-spacing:.4px;padding-top:8px;padding-bottom:8px}
    .ur-access .perm-group td:first-child{padding-left:20px}
    .ur-access input[type=checkbox]{width:16px;height:16px;accent-color:#0a0f1a;cursor:pointer}
    .ur-access label{display:inline-flex;flex-direction:column;align-items:center;gap:3px;font-size:10px;color:#64748b;font-weight:600;cursor:pointer}
    .ur-access thead label{color:#374151;font-size:11px}
    .ur-none{color:#d1d5db;font-size:14px}

    /* ── ROLE HEADER ROW ── */
    .ur-role-form-top{display:flex;align-items:flex-end;gap:16px;flex-wrap:wrap;margin-bottom:16px}
    .ur-role-form-top .ur-field{flex:0 1 300px}

    /* ── EMPTY STATE ── */
    .ur-empty{padding:40px 20px;text-align:center;color:#94a3b8;font-size:13px}

    @media(max-width:1024px){.ur-grid{grid-template-columns:repeat(2,minmax(0,1fr))}}
    @media(max-width:640px){.ur-grid,.ur-grid-3{grid-template-columns:1fr}.ur-tabs{width:100%}}
  </style>
</head>
<body>
@include('components.main-navigation')

<main class="ur-page">

  {{-- ── HEADER ── --}}
  <div class="ur-header">
    <div class="ur-header-left">
      <h1>Users &amp; Roles</h1>
      <p>Create roles and define what each role can do, then assign users to those roles.</p>
    </div>
  </div>

  {{-- ── TABS ── --}}
  <nav class="ur-tabs" aria-label="Section">
    <a class="ur-tab {{ $tab==='users'?'active':'' }}" href="{{ route('users.index') }}" @if($tab==='users') aria-current="page" @endif>
      Users <span class="ur-tab-count">{{ $users->count() }}</span>
    </a>
    <a class="ur-tab {{ $tab==='roles'?'active':'' }}" href="{{ route('users.index',['tab'=>'roles']) }}" @if($tab==='roles') aria-current="page" @endif>
      Roles <span class="ur-tab-count">{{ $roles->count() }}</span>
    </a>
  </nav>

  {{-- ── ALERTS ── --}}
  @if(session('success'))
    <div class="ur-flash" role="status">{{ session('success') }}</div>
  @endif
  @if($errors->any())
    <div class="ur-errors" role="alert">
      @foreach($errors->all() as $error)<div>{{ $error }}</div>@endforeach
    </div>
  @endif

  {{-- ════════════════════════════════
       USERS TAB
  ════════════════════════════════ --}}
  @if($tab==='users')

  {{-- Add / Edit User Form --}}
  <div class="ur-card">
    <div class="ur-card-head">
      <div>
        <h2>{{ $editingUser ? 'Edit User' : 'Add New User' }}</h2>
        <p>{{ $editingUser ? 'Update the details below and save.' : 'Fill in the details to create a login.' }}</p>
      </div>
    </div>
    <div class="ur-card-body">
      <form method="post" action="{{ $editingUser ? route('users.update',$editingUser) : route('users.store') }}" autocomplete="off">
        @csrf
        @if($editingUser) @method('PUT') @endif
        <div class="ur-grid">
          <div class="ur-field">
            <label for="user-name">Full Name</label>
            <input class="ur-input" id="user-name" name="name" maxlength="100" value="{{ old('name',$editingUser?->name) }}" placeholder="e.g. Ahmed Khan" required>
          </div>
          <div class="ur-field">
            <label for="user-email">Email Address</label>
            <input class="ur-input" id="user-email" name="email" type="email" maxlength="255" value="{{ old('email',$editingUser?->email) }}" placeholder="user@example.com" autocomplete="off" required>
          </div>
          <div class="ur-field">
            <label for="user-password">{{ $editingUser ? 'New Password (leave blank to keep)' : 'Password' }}</label>
            <input class="ur-input" id="user-password" name="password" type="text" minlength="8" maxlength="72" placeholder="Min 8 characters" autocomplete="off" @required(!$editingUser)>
          </div>
          @php($chosenRole=(string) old('role',$editingUser?->is_owner?'owner':$editingUser?->role_id))
          <div class="ur-field">
            <label for="user-role">Role</label>
            <select class="ur-input" id="user-role" name="role" required>
              <option value="">— Select a role —</option>
              @foreach($roles as $role)
                <option value="{{ $role->id }}" @selected($chosenRole===(string)$role->id)>{{ $role->name }}</option>
              @endforeach
              <option value="owner" @selected($chosenRole==='owner')>Owner (full access)</option>
            </select>
          </div>
        </div>
        <div class="ur-actions">
          @if($editingUser)
            <label class="ur-check">
              <input type="hidden" name="is_active" value="0">
              <input type="checkbox" name="is_active" value="1" @checked(old('is_active',$editingUser->is_active))>
              Allow this user to log in
            </label>
          @endif
          <button class="ur-btn primary" type="submit">
            {{ $editingUser ? 'Update User' : 'Save User' }}
          </button>
          @if($editingUser)
            <a class="ur-btn ghost" href="{{ route('users.index') }}">Cancel</a>
          @endif
        </div>
      </form>
    </div>
  </div>

  {{-- Users Table --}}
  <div class="ur-card">
    <div class="ur-card-head">
      <div>
        <h2>All Users</h2>
        <p>{{ $users->count() }} {{ Str::plural('user',$users->count()) }} in the system</p>
      </div>
    </div>
    <div class="ur-scroll">
      <table class="ur-table" style="min-width:700px">
        <thead>
          <tr>
            <th>Name</th>
            <th>Email</th>
            <th>Role</th>
            <th>Login</th>
            <th>Actions</th>
          </tr>
        </thead>
        <tbody>
          @forelse($users as $user)
          <tr>
            <td style="font-weight:600;color:#0a0f1a">{{ $user->name }}</td>
            <td style="color:#64748b">{{ $user->email }}</td>
            <td>
              @if($user->is_owner)
                <span class="ur-pill owner">Owner</span>
              @else
                <span class="ur-pill role">{{ $user->role?->name ?? 'No role' }}</span>
              @endif
            </td>
            <td>
              <span class="ur-pill {{ $user->is_active?'active':'off' }}">
                {{ $user->is_active ? 'Active' : 'Inactive' }}
              </span>
            </td>
            <td>
              <div class="ur-row-actions">
                <a class="ur-btn sm" href="{{ route('users.index',['edit'=>$user->id]) }}">Edit</a>
                @unless($user->is(auth()->user()))
                <form method="post" action="{{ route('users.destroy',$user) }}" onsubmit="return confirm(@js('Delete login for '.$user->name.'?'))">
                  @csrf @method('DELETE')
                  <button class="ur-btn sm danger" type="submit">Delete</button>
                </form>
                @endunless
              </div>
            </td>
          </tr>
          @empty
          <tr><td colspan="5" class="ur-empty">No users yet. Add one above.</td></tr>
          @endforelse
        </tbody>
      </table>
    </div>
  </div>

  {{-- ════════════════════════════════
       ROLES TAB
  ════════════════════════════════ --}}
  @else
  @php($chosen = old('name')===null ? ($editingRole?->permissions ?? []) : (array) old('permissions',[]))

  {{-- Add / Edit Role Form --}}
  <div class="ur-card">
    <div class="ur-card-head">
      <div>
        <h2>{{ $editingRole ? 'Edit Role: '.$editingRole->name : 'Add New Role' }}</h2>
        <p>Name the role, then tick the pages and actions it is allowed to use.</p>
      </div>
    </div>
    <div class="ur-card-body">
      <form id="role-form" method="post" action="{{ $editingRole ? route('roles.update',$editingRole) : route('roles.store') }}">
        @csrf
        @if($editingRole) @method('PUT') @endif

        {{-- Role name + quick-fill --}}
        <div class="ur-role-form-top">
          <div class="ur-field">
            <label for="role-name">Role Name</label>
            <input class="ur-input" id="role-name" name="name" maxlength="60" value="{{ old('name',$editingRole?->name) }}" placeholder="e.g. Accountant" required>
          </div>
          <div class="ur-fill-strip">
            <span>Quick fill:</span>
            <button class="ur-btn sm" type="button" data-fill="all">Tick all</button>
            <button class="ur-btn sm" type="button" data-fill="see">View only</button>
            <button class="ur-btn sm" type="button" data-fill="no-delete">All except Delete</button>
            <button class="ur-btn sm ghost" type="button" data-fill="none">Clear all</button>
          </div>
        </div>

        {{-- Permissions matrix --}}
        <div class="ur-scroll">
          <table class="ur-table ur-access">
            <thead>
              <tr>
                <th>Page</th>
                @foreach($actions as $action => $label)
                <th><label>{{ $label }}<input type="checkbox" data-column="{{ $action }}" aria-label="{{ $label }} on every page"></label></th>
                @endforeach
                <th><label>All<input type="checkbox" data-column-all aria-label="All actions on every page"></label></th>
              </tr>
            </thead>
            @foreach($groups as $group => $pages)
            <tbody>
              <tr class="perm-group">
                <td>{{ $group }}</td>
                @foreach($actions as $action => $label)<td></td>@endforeach
                <td><input type="checkbox" data-group aria-label="All in {{ $group }}"></td>
              </tr>
              @foreach($pages as $page => [$pageLabel,,,  $pageActions])
              <tr data-page>
                <td>{{ $pageLabel }}</td>
                @foreach($actions as $action => $label)
                <td>
                  @if(in_array($action,$pageActions,true))
                    @php($special = $action==='edit' ? ($editLabels[$page]??null) : null)
                    <label>
                      <input type="checkbox" name="permissions[{{ $page }}][]" value="{{ $action }}" aria-label="{{ $special??$label }}: {{ $pageLabel }}" @checked(in_array($action,(array)($chosen[$page]??[]),true))>
                      @if($special)<span style="font-size:9.5px">{{ $special }}</span>@endif
                    </label>
                  @else
                    <span class="ur-none" aria-hidden="true">–</span>
                  @endif
                </td>
                @endforeach
                <td><input type="checkbox" data-row aria-label="All on {{ $pageLabel }}"></td>
              </tr>
              @endforeach
            </tbody>
            @endforeach
          </table>
        </div>

        <div class="ur-actions">
          <button class="ur-btn primary" type="submit">
            {{ $editingRole ? 'Update Role' : 'Save Role' }}
          </button>
          @if($editingRole)
            <a class="ur-btn ghost" href="{{ route('users.index',['tab'=>'roles']) }}">Cancel</a>
          @endif
        </div>
      </form>
    </div>
  </div>

  {{-- Roles Table --}}
  <div class="ur-card">
    <div class="ur-card-head">
      <div>
        <h2>All Roles</h2>
        <p>{{ $roles->count() + 1 }} roles including built-in Owner</p>
      </div>
    </div>
    <div class="ur-scroll">
      <table class="ur-table" style="min-width:600px">
        <thead>
          <tr>
            <th>Role Name</th>
            <th>Permissions</th>
            <th>Users</th>
            <th>Actions</th>
          </tr>
        </thead>
        <tbody>
          {{-- built-in owner --}}
          <tr>
            <td><span class="ur-pill owner">Owner</span></td>
            <td style="color:#64748b">Full access to everything</td>
            <td style="font-weight:600">{{ $users->where('is_owner',true)->count() }}</td>
            <td style="color:#94a3b8;font-size:12px">Built-in</td>
          </tr>
          @forelse($roles as $role)
          <tr>
            <td style="font-weight:600;color:#0a0f1a">{{ $role->name }}</td>
            <td style="color:#64748b">{{ count($role->permissions) }} {{ Str::plural('page',count($role->permissions)) }}</td>
            <td style="font-weight:600">{{ $role->users_count }}</td>
            <td>
              <div class="ur-row-actions">
                <a class="ur-btn sm" href="{{ route('users.index',['tab'=>'roles','edit'=>$role->id]) }}">Edit</a>
                <form method="post" action="{{ route('roles.destroy',$role) }}" onsubmit="return confirm(@js('Delete role '.$role->name.'?'))">
                  @csrf @method('DELETE')
                  <button class="ur-btn sm danger" type="submit">Delete</button>
                </form>
              </div>
            </td>
          </tr>
          @empty
          <tr><td colspan="4" class="ur-empty">No roles yet. Create one above.</td></tr>
          @endforelse
        </tbody>
      </table>
    </div>
  </div>

  <script>
  (()=>{
    const form=document.getElementById('role-form');
    const rows=[...form.querySelectorAll('[data-page]')];
    const boxes=scope=>[...scope.querySelectorAll('input[name^="permissions"]')];
    const tick=(list,on)=>list.forEach(b=>{b.checked=on});
    const keepSee=(row,changed)=>{
      const [see,...others]=boxes(row);
      if(changed===see&&!see.checked)tick(others,false);
      else if(others.some(b=>b.checked))see.checked=true;
    };
    const master=(box,list)=>{
      const on=list.filter(b=>b.checked).length;
      box.checked=list.length>0&&on===list.length;
      box.indeterminate=on>0&&on<list.length;
    };
    function refresh(){
      rows.forEach(row=>master(row.querySelector('[data-row]'),boxes(row)));
      form.querySelectorAll('[data-group]').forEach(box=>master(box,boxes(box.closest('tbody'))));
      form.querySelectorAll('[data-column]').forEach(box=>master(box,boxes(form).filter(b=>b.value===box.dataset.column)));
    }
    form.addEventListener('change',event=>{
      const box=event.target;
      if(box.matches('[data-row]'))tick(boxes(box.closest('tr')),box.checked);
      else if(box.matches('[data-group]'))tick(boxes(box.closest('tbody')),box.checked);
      else if(box.matches('[data-column]')){
        tick(boxes(form).filter(b=>b.value===box.dataset.column),box.checked);
        rows.forEach(row=>keepSee(row,box.dataset.column==='see'?boxes(row)[0]:null));
      } else if(box.name?.startsWith('permissions'))keepSee(box.closest('tr'),box);
      refresh();
    });
    form.addEventListener('click',event=>{
      const fill=event.target.closest('[data-fill]')?.dataset.fill;
      if(!fill)return;
      boxes(form).forEach(b=>{b.checked=fill==='all'||(fill==='see'&&b.value==='see')||(fill==='no-delete'&&b.value!=='delete')});
      if(fill==='none')boxes(form).forEach(b=>{b.checked=false});
      refresh();
    });
    refresh();
  })();
  </script>
  @endif

</main>
</body>
</html>
