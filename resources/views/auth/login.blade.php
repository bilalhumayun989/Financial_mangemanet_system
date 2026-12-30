<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width,initial-scale=1">
  <title>Log in · Financial Management System</title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
  <style>
    *{box-sizing:border-box;margin:0;padding:0}
    body{min-height:100vh;display:grid;place-items:center;padding:24px;background:#f0f2f5;color:#0a0f1a;font-family:Inter,system-ui,Arial,sans-serif;-webkit-font-smoothing:antialiased}
    .lg-card{width:100%;max-width:400px;padding:34px 32px 30px;border:1px solid #e2e8f0;border-radius:16px;background:#fff;box-shadow:0 12px 40px rgba(10,15,26,.08)}
    .lg-brand{display:flex;align-items:center;gap:11px;margin-bottom:26px}
    .lg-logo{display:grid;place-items:center;width:42px;height:42px;border-radius:11px;background:#0a0f1a;color:#8DFFF9;font-size:15px;font-weight:800}
    .lg-brand strong{display:block;font-size:15px;font-weight:700}
    .lg-brand span{color:#64748b;font-size:12px}
    h1{margin-bottom:20px;font-size:22px;font-weight:800;letter-spacing:-.3px}
    label{display:block;margin-bottom:6px;font-size:12.5px;font-weight:600;color:#334155}
    .lg-field{margin-bottom:16px}
    .lg-input{width:100%;height:44px;padding:0 13px;border:1px solid #cbd5e1;border-radius:9px;background:#fff;color:#0a0f1a;font:500 14px Inter,Arial,sans-serif}
    .lg-input:focus{outline:none;border-color:#00C9C0;box-shadow:0 0 0 3px rgba(141,255,249,.35)}
    .lg-password{position:relative}
    .lg-password .lg-input{padding-right:64px}
    .lg-show{position:absolute;top:7px;right:7px;height:30px;padding:0 10px;border:0;border-radius:6px;background:#f1f5f9;color:#334155;font:600 11.5px Inter,Arial,sans-serif;cursor:pointer}
    .lg-remember{display:flex;align-items:center;gap:8px;margin:2px 0 20px;font-weight:500;cursor:pointer}
    .lg-remember input{width:16px;height:16px;accent-color:#0a0f1a}
    .lg-submit{width:100%;height:46px;border:0;border-radius:9px;background:#0a0f1a;color:#8DFFF9;font:700 14px Inter,Arial,sans-serif;cursor:pointer}
    .lg-submit:hover{background:#1e293b}
    .lg-submit:focus-visible,.lg-show:focus-visible{outline:2px solid #00C9C0;outline-offset:2px}
    .lg-error{margin-bottom:18px;padding:11px 13px;border:1px solid #fecaca;border-radius:9px;background:#fef2f2;color:#991b1b;font-size:13px;line-height:1.45}
    .lg-help{margin-top:18px;color:#64748b;font-size:12px;text-align:center}
  </style>
</head>
<body>
<main class="lg-card">
  <div class="lg-brand">
    <div class="lg-logo" aria-hidden="true">FM</div>
    <div><strong>Fin Manager</strong><span>Financial Management System</span></div>
  </div>
  <h1>Log in</h1>
  @if($errors->any())<div class="lg-error" role="alert">{{ $errors->first() }}</div>@endif
  <form method="post" action="{{ route('login.store') }}">
    @csrf
    <div class="lg-field">
      <label for="email">Email</label>
      <input class="lg-input" id="email" name="email" type="email" value="{{ old('email') }}" autocomplete="username" maxlength="255" required @if(! old('email')) autofocus @endif placeholder="your@mail.com">
    </div>
    <div class="lg-field">
      <label for="password">Password</label>
      <div class="lg-password">
        <input class="lg-input" id="password" name="password" type="password" autocomplete="current-password" maxlength="255" required @if(old('email')) autofocus @endif placeholder="Your password">
        <button class="lg-show" type="button" aria-controls="password" aria-pressed="false">Show</button>
      </div>
    </div>
    <label class="lg-remember"><input type="checkbox" name="remember" value="1" @checked(old('remember'))> Keep me logged in on this computer</label>
    <button class="lg-submit" type="submit">Log in</button>
  </form>
  <p class="lg-help">No login or forgot the password? Ask the owner.</p>
</main>
<script>
document.querySelector('.lg-show').addEventListener('click',event=>{
  const field=document.getElementById('password');
  const show=field.type==='password';
  field.type=show?'text':'password';
  event.currentTarget.textContent=show?'Hide':'Show';
  event.currentTarget.setAttribute('aria-pressed',String(show));
  field.focus();
});
</script>
</body>
</html>
