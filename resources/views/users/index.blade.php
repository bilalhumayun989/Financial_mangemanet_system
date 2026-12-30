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
    .ur-head h1{font-size:24px;font-weight:800;color:#0a0f1a}
    .ur-head p{margin-top:4px;color:#64748b;font-size:13px}
    .ur-tabs{display:flex;gap:8px;margin:20px 0}
    .ur-tab{display:inline-flex;align-items:center;height:42px;padding:0 22px;border:1px solid #cbd5e1;border-radius:8px;background:#fff;color:#334155;font-size:13px;font-weight:600;text-decoration:none}
    .ur-tab.active{border-color:#0a0f1a;background:#0a0f1a;color:#8DFFF9}
    .ur-flash,.ur-errors{margin-bottom:14px;padding:11px 14px;border:1px solid #86efac;border-radius:9px;background:#f0fdf4;color:#166534;font-size:13px}
    .ur-errors{border-color:#fca5a5;background:#fef2f2;color:#991b1b}
    .ur-panel{overflow:hidden;margin-bottom:20px;border:1px solid #e2e8f0;border-radius:12px;background:#fff}
    .ur-panel h2{padding:16px 24px;border-bottom:1px solid #eef2f6;font-size:16px;font-weight:700;color:#0a0f1a}
    .ur-body{padding:22px 24px}
    .ur-grid{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:16px}
    .ur-field label{display:block;margin-bottom:6px;color:#334155;font-size:12px;font-weight:600}
    .ur-input{width:100%;height:40px;padding:0 12px;border:1px solid #cbd5e1;border-radius:8px;background:#fff;color:#0a0f1a;font:500 13px Inter,Arial,sans-serif}
    .ur-input:focus{outline:none;border-color:#00C9C0;box-shadow:0 0 0 3px rgba(141,255,249,.35)}
    .ur-actions{display:flex;align-items:center;gap:9px;flex-wrap:wrap;margin-top:20px}
    .ur-role-top{display:flex;align-items:flex-end;gap:16px;flex-wrap:wrap}
    .ur-role-top .ur-field{flex:0 1 360px}
    .ur-role-top .ur-actions{margin-top:0}
    .ur-row-actions{display:flex;align-items:center;gap:8px}
    .ur-check{display:inline-flex;align-items:center;gap:8px;color:#334155;font-size:13px;font-weight:600;cursor:pointer}
    .ur-wrap input[type=checkbox]{width:17px;height:17px;accent-color:#0a0f1a;cursor:pointer}
    .ur-btn{display:inline-flex;align-items:center;height:36px;padding:0 15px;border:1px solid #cbd5e1;border-radius:8px;background:#fff;color:#0a0f1a;font:600 12.5px Inter,Arial,sans-serif;text-decoration:none;cursor:pointer}
    .ur-btn:hover{background:#f1f5f9}
    .ur-btn.primary{border-color:#0a0f1a;background:#0a0f1a;color:#8DFFF9}
    .ur-btn.danger{border-color:#fecaca;color:#dc2626}
    .ur-btn.small{justify-content:center;height:32px;min-width:64px;padding:0 12px;font-size:12px}
    .ur-scroll{overflow-x:auto}
    .ur-table{width:100%;border-collapse:collapse;font-size:13px}
    .ur-table th{padding:12px 24px;border-bottom:1px solid #e2e8f0;background:#f8fafc;color:#475569;font-size:12px;font-weight:700;text-align:left;white-space:nowrap}
    .ur-table td{padding:11px 24px;border-bottom:1px solid #f1f5f9;color:#0a0f1a}
    .ur-users{table-layout:fixed;min-width:820px}
    .ur-users tbody tr:last-child td{border-bottom:0}
    .ur-pill{display:inline-block;padding:3px 10px;border-radius:20px;background:#f1f5f9;color:#334155;font-size:11.5px;font-weight:700}
    .ur-pill.owner{background:#0a0f1a;color:#8DFFF9}
    .ur-pill.off{background:#fef2f2;color:#b91c1c}
    .ur-access{table-layout:fixed;min-width:900px}
    .ur-access th.tick,.ur-access td.tick{width:11.5%;padding-right:8px;padding-left:8px;text-align:center}
    .ur-access td{height:46px;padding-top:6px;padding-bottom:6px;vertical-align:middle}
    .ur-access tbody tr:hover td{background:#fafcff}
    .ur-access .group td{background:#f1f5f9;color:#0a0f1a;font-size:12.5px;font-weight:700}
    .ur-access .tick input{display:block;margin:0 auto}
    .ur-access .tick label{display:inline-flex;flex-direction:column;align-items:center;gap:3px;padding:2px 6px;color:#64748b;font-size:10.5px;font-weight:600;cursor:pointer}
    .ur-access th.tick label{color:#334155;font-size:11.5px}
    .ur-none{color:#cbd5e1}
    @media(max-width:900px){.ur-grid{grid-template-columns:repeat(2,minmax(0,1fr))}}
    @media(max-width:520px){.ur-grid{grid-template-columns:1fr}}
  </style>
</head>
<body>
@include('components.main-navigation')
<main class="ur-wrap">
  <header class="ur-head">
    <h1>Users &amp; Roles</h1>
    <p>First make a role and tick what it can do. Then give a person an email, a password and that role. Only the owner sees this page.</p>
  </header>
  <nav class="ur-tabs" aria-label="Users and roles">
    <a @class(['ur-tab', 'active' => $tab === 'users']) href="{{ route('users.index') }}" @if($tab === 'users') aria-current="page" @endif>Users ({{ $users->count() }})</a>
    <a @class(['ur-tab', 'active' => $tab === 'roles']) href="{{ route('users.index', ['tab' => 'roles']) }}" @if($tab === 'roles') aria-current="page" @endif>Roles ({{ $roles->count() }})</a>
  </nav>
  @if(session('success'))<div class="ur-flash" role="status">{{ session('success') }}</div>@endif
  @if($errors->any())<div class="ur-errors" role="alert">@foreach($errors->all() as $error)<div>{{ $error }}</div>@endforeach</div>@endif

  @if($tab === 'users')
  <section class="ur-panel" aria-labelledby="ur-user-title">
    <h2 id="ur-user-title">{{ $editingUser ? 'Edit '.$editingUser->name : 'Add User' }}</h2>
    <form class="ur-body" method="post" action="{{ $editingUser ? route('users.update', $editingUser) : route('users.store') }}" autocomplete="off">
      @csrf
      @if($editingUser) @method('PUT') @endif
      <div class="ur-grid">
        <div class="ur-field"><label for="user-name">Name</label><input class="ur-input" id="user-name" name="name" maxlength="100" value="{{ old('name', $editingUser?->name) }}" required></div>
        <div class="ur-field"><label for="user-email">Email (used to log in)</label><input class="ur-input" id="user-email" name="email" type="email" maxlength="255" value="{{ old('email', $editingUser?->email) }}" autocomplete="off" required></div>
        <div class="ur-field"><label for="user-password">{{ $editingUser ? 'New password (empty = keep the old one)' : 'Password (8 or more characters)' }}</label><input class="ur-input" id="user-password" name="password" type="text" minlength="8" maxlength="72" autocomplete="off" @required(! $editingUser)></div>
        @php($chosenRole = (string) old('role', $editingUser?->is_owner ? 'owner' : $editingUser?->role_id))
        <div class="ur-field"><label for="user-role">Role</label>
          <select class="ur-input" id="user-role" name="role" required>
            <option value="">Select role</option>
            @foreach($roles as $role)<option value="{{ $role->id }}" @selected($chosenRole === (string) $role->id)>{{ $role->name }}</option>@endforeach
            <option value="owner" @selected($chosenRole === 'owner')>Owner (full access)</option>
          </select>
        </div>
      </div>
      <div class="ur-actions">
        @if($editingUser)
        <label class="ur-check"><input type="hidden" name="is_active" value="0"><input type="checkbox" name="is_active" value="1" @checked(old('is_active', $editingUser->is_active))> Can log in</label>
        @endif
        <button class="ur-btn primary" type="submit">{{ $editingUser ? 'Update User' : 'Save User' }}</button>
        @if($editingUser)<a class="ur-btn" href="{{ route('users.index') }}">Cancel</a>@endif
      </div>
    </form>
  </section>

  <section class="ur-panel" aria-labelledby="ur-users-title">
    <h2 id="ur-users-title">Saved Users</h2>
    <div class="ur-scroll"><table class="ur-table ur-users">
      <thead><tr><th>Name</th><th>Email</th><th>Role</th><th>Login</th><th>Actions</th></tr></thead>
      <tbody>
        @foreach($users as $user)
        <tr>
          <td>{{ $user->name }}</td>
          <td>{{ $user->email }}</td>
          <td><span @class(['ur-pill', 'owner' => $user->is_owner])>{{ $user->is_owner ? 'Owner' : ($user->role?->name ?? 'No role') }}</span></td>
          <td><span @class(['ur-pill', 'off' => ! $user->is_active])>{{ $user->is_active ? 'On' : 'Off' }}</span></td>
          <td><div class="ur-row-actions">
            <a class="ur-btn small" href="{{ route('users.index', ['edit' => $user->id]) }}">Edit</a>
            @unless($user->is(auth()->user()))
            <form method="post" action="{{ route('users.destroy', $user) }}" onsubmit="return confirm(@js('Delete the login of '.$user->name.'?'))">@csrf @method('DELETE')<button class="ur-btn small danger" type="submit">Delete</button></form>
            @endunless
          </div></td>
        </tr>
        @endforeach
      </tbody>
    </table></div>
  </section>

  @else
  @php($chosen = old('name') === null ? ($editingRole?->permissions ?? []) : (array) old('permissions', []))
  <section class="ur-panel" aria-labelledby="ur-role-title">
    <h2 id="ur-role-title">{{ $editingRole ? 'Edit Role: '.$editingRole->name : 'Add Role' }}</h2>
    <form id="role-form" method="post" action="{{ $editingRole ? route('roles.update', $editingRole) : route('roles.store') }}">
      @csrf
      @if($editingRole) @method('PUT') @endif
      <div class="ur-body ur-role-top">
        <div class="ur-field"><label for="role-name">Role name</label><input class="ur-input" id="role-name" name="name" maxlength="60" value="{{ old('name', $editingRole?->name) }}" placeholder="e.g. Accountant" required></div>
        <div class="ur-actions" aria-label="Quick choices for all pages">
          <button class="ur-btn" type="button" data-fill="all">Tick everything</button>
          <button class="ur-btn" type="button" data-fill="see">See only</button>
          <button class="ur-btn" type="button" data-fill="no-delete">Everything but Delete</button>
          <button class="ur-btn" type="button" data-fill="none">Clear all</button>
        </div>
      </div>
      <div class="ur-scroll"><table class="ur-table ur-access">
        <thead><tr><th>Page</th>@foreach($actions as $action => $label)<th class="tick"><label>{{ $label }}<input type="checkbox" data-column="{{ $action }}" aria-label="{{ $label }} on every page"></label></th>@endforeach<th class="tick">All</th></tr></thead>
        @foreach($groups as $group => $pages)
        <tbody>
          <tr class="group"><td colspan="{{ count($actions) + 1 }}">{{ $group }}</td><td class="tick"><input type="checkbox" data-group aria-label="Everything in {{ $group }}"></td></tr>
          @foreach($pages as $page => [$pageLabel, , , $pageActions])
          <tr data-page>
            <td>{{ $pageLabel }}</td>
            @foreach($actions as $action => $label)
            <td class="tick">
              @if(in_array($action, $pageActions, true))
              @php($special = $action === 'edit' ? ($editLabels[$page] ?? null) : null)
              <label><input type="checkbox" name="permissions[{{ $page }}][]" value="{{ $action }}" aria-label="{{ $special ?? $label }}: {{ $pageLabel }}" @checked(in_array($action, (array) ($chosen[$page] ?? []), true))>{{ $special }}</label>
              @else
              <span class="ur-none" aria-hidden="true">–</span>
              @endif
            </td>
            @endforeach
            <td class="tick"><input type="checkbox" data-row aria-label="Everything on {{ $pageLabel }}"></td>
          </tr>
          @endforeach
        </tbody>
        @endforeach
      </table></div>
      <div class="ur-body ur-actions" style="margin-top:0">
        <button class="ur-btn primary" type="submit">{{ $editingRole ? 'Update Role' : 'Save Role' }}</button>
        @if($editingRole)<a class="ur-btn" href="{{ route('users.index', ['tab' => 'roles']) }}">Cancel</a>@endif
      </div>
    </form>
  </section>

  <section class="ur-panel" aria-labelledby="ur-roles-title">
    <h2 id="ur-roles-title">Saved Roles</h2>
    <div class="ur-scroll"><table class="ur-table ur-users">
      <thead><tr><th>Role</th><th>Pages</th><th>Users</th><th>Actions</th></tr></thead>
      <tbody>
        <tr><td><span class="ur-pill owner">Owner</span></td><td>Everything, and this page</td><td>{{ $users->where('is_owner', true)->count() }}</td><td>Built in</td></tr>
        @foreach($roles as $role)
        <tr>
          <td>{{ $role->name }}</td>
          <td>{{ count($role->permissions) }} {{ str('page')->plural(count($role->permissions)) }}</td>
          <td>{{ $role->users_count }}</td>
          <td><div class="ur-row-actions">
            <a class="ur-btn small" href="{{ route('users.index', ['tab' => 'roles', 'edit' => $role->id]) }}">Edit</a>
            <form method="post" action="{{ route('roles.destroy', $role) }}" onsubmit="return confirm(@js('Delete the role '.$role->name.'?'))">@csrf @method('DELETE')<button class="ur-btn small danger" type="submit">Delete</button></form>
          </div></td>
        </tr>
        @endforeach
      </tbody>
    </table></div>
  </section>
  <script>
  (()=>{
    const form=document.getElementById('role-form');
    const rows=[...form.querySelectorAll('[data-page]')];
    const boxes=scope=>[...scope.querySelectorAll('input[name^="permissions"]')];
    const tick=(list,on)=>list.forEach(box=>{box.checked=on});
    // Whoever may do something on a page can also see it; without See there is nothing else.
    const keepSee=(row,changed)=>{
      const [see,...others]=boxes(row);
      if(changed===see&&!see.checked)tick(others,false);
      else if(others.some(box=>box.checked))see.checked=true;
    };
    const master=(box,list)=>{const on=list.filter(item=>item.checked).length;box.checked=list.length>0&&on===list.length;box.indeterminate=on>0&&on<list.length};
    function refresh(){
      rows.forEach(row=>master(row.querySelector('[data-row]'),boxes(row)));
      form.querySelectorAll('[data-group]').forEach(box=>master(box,boxes(box.closest('tbody'))));
      form.querySelectorAll('[data-column]').forEach(box=>master(box,boxes(form).filter(item=>item.value===box.dataset.column)));
    }
    form.addEventListener('change',event=>{
      const box=event.target;
      if(box.matches('[data-row]'))tick(boxes(box.closest('tr')),box.checked);
      else if(box.matches('[data-group]'))tick(boxes(box.closest('tbody')),box.checked);
      else if(box.matches('[data-column]')){
        tick(boxes(form).filter(item=>item.value===box.dataset.column),box.checked);
        rows.forEach(row=>keepSee(row,box.dataset.column==='see'?boxes(row)[0]:null));
      }
      else if(box.name?.startsWith('permissions'))keepSee(box.closest('tr'),box);
      refresh();
    });
    form.addEventListener('click',event=>{
      const fill=event.target.closest('[data-fill]')?.dataset.fill;
      if(!fill)return;
      boxes(form).forEach(box=>{box.checked=fill==='all'||(fill==='see'&&box.value==='see')||(fill==='no-delete'&&box.value!=='delete')});
      refresh();
    });
    refresh();
  })();
  </script>
  @endif
</main>
</body>
</html>
