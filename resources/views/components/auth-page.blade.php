{{-- The frame of the pages before the login: Log in, Forgot password and New password. --}}
@props(['title'])
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width,initial-scale=1">
  {{-- The address of the reset page holds a secret link, so it is not passed on to other websites. --}}
  <meta name="referrer" content="same-origin">
  <x-favicon />
  <x-theme />
  <title>{{ $title }} · QYH</title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
  <style>
    *{box-sizing:border-box;margin:0;padding:0}
    body{min-height:100vh;display:grid;place-items:center;padding:24px;background:var(--mist);color:var(--ink);font-family:Inter,system-ui,Arial,sans-serif;-webkit-font-smoothing:antialiased}
    .lg-card{width:100%;max-width:400px;padding:34px 32px 30px;border:1px solid var(--line);border-radius:16px;background:#fff;box-shadow:0 12px 40px rgba(31,68,121,.08)}
    .lg-brand{margin-bottom:26px}
    .lg-logo{display:block;width:auto;height:54px;margin-bottom:12px}
    .lg-brand span{color:var(--muted);font-size:12px}
    h1{margin-bottom:20px;font-size:22px;font-weight:800;letter-spacing:-.3px}
    label{display:block;margin-bottom:6px;font-size:12.5px;font-weight:600;color:var(--text)}
    .lg-field{margin-bottom:16px}
    .lg-input{width:100%;height:44px;padding:0 13px;border:1px solid var(--line-strong);border-radius:9px;background:#fff;color:var(--ink);font:500 14px Inter,Arial,sans-serif}
    .lg-input:focus{outline:none;border-color:var(--accent);box-shadow:0 0 0 3px var(--glow)}
    .lg-password{position:relative}
    .lg-password .lg-input{padding-right:64px}
    .lg-show{position:absolute;top:7px;right:7px;height:30px;padding:0 10px;border:0;border-radius:6px;background:var(--mist);color:var(--text);font:600 11.5px Inter,Arial,sans-serif;cursor:pointer}
    .lg-submit{width:100%;height:46px;border:0;border-radius:9px;background:var(--strong);color:var(--on-strong);font:700 14px Inter,Arial,sans-serif;cursor:pointer}
    .lg-submit:disabled{opacity:.6;cursor:default}
    .lg-submit:hover{background:var(--deep)}
    .lg-submit:focus-visible,.lg-show:focus-visible{outline:2px solid var(--accent);outline-offset:2px}
    .lg-error{margin-bottom:18px;padding:11px 13px;border:1px solid #fecaca;border-radius:9px;background:#fef2f2;color:#991b1b;font-size:13px;line-height:1.45}
    .lg-ok{margin-bottom:18px;padding:11px 13px;border:1px solid #86efac;border-radius:9px;background:#f0fdf4;color:#166534;font-size:13px;line-height:1.5;overflow-wrap:anywhere}
    .lg-intro{margin:-10px 0 18px;color:var(--muted);font-size:13px;line-height:1.5;overflow-wrap:anywhere}
    .lg-input[readonly]{background:var(--mist);color:var(--muted)}
    .lg-row{display:flex;justify-content:space-between;align-items:baseline}
    .lg-link{color:var(--strong);font-size:12.5px;font-weight:600;text-decoration:none}
    .lg-link:hover{text-decoration:underline}
    .lg-link:focus-visible{outline:2px solid var(--accent);outline-offset:2px;border-radius:3px}
    a.lg-submit{display:grid;place-items:center;text-decoration:none}
    .lg-back{margin-top:18px;text-align:center}
    .lg-help{margin-top:18px;color:var(--muted);font-size:12px;text-align:center}
  </style>
</head>
<body>
<main class="lg-card">
  <div class="lg-brand">
    <img class="lg-logo" src="{{ asset('logo.svg') }}?v={{ filemtime(public_path('logo.svg')) }}" alt="QYH">
    <span>Financial Management System</span>
  </div>
  <h1>{{ $title }}</h1>
  {{ $slot }}
</main>
<script>
document.querySelectorAll('.lg-show').forEach(button=>button.addEventListener('click',()=>{
  const field=document.getElementById(button.getAttribute('aria-controls'));
  const show=field.type==='password';
  field.type=show?'text':'password';
  button.textContent=show?'Hide':'Show';
  button.setAttribute('aria-pressed',String(show));
  field.focus();
}));
// One press sends one request.
document.querySelectorAll('form').forEach(form=>form.addEventListener('submit',()=>{form.querySelector('[type=submit]').disabled=true}));
window.addEventListener('pageshow',()=>document.querySelectorAll('[type=submit]').forEach(button=>{button.disabled=false}));
</script>
</body>
</html>
