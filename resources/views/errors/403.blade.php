<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width,initial-scale=1">
  <x-favicon />
  <x-theme />
  <title>Not allowed · QYH</title>
  <style>
    *{box-sizing:border-box;margin:0;padding:0}
    body{min-height:100vh;display:grid;place-items:center;padding:24px;background:var(--mist);color:var(--ink);font-family:Inter,system-ui,Arial,sans-serif}
    main{width:100%;max-width:460px;padding:34px 32px;border:1px solid var(--line);border-radius:16px;background:#fff;text-align:center;box-shadow:0 12px 40px rgba(31,68,121,.08)}
    h1{margin-bottom:10px;font-size:21px;font-weight:800}
    p{margin-bottom:22px;color:var(--text);font-size:14px;line-height:1.55}
    .actions{display:flex;justify-content:center;gap:9px;flex-wrap:wrap}
    a,button{display:inline-flex;align-items:center;height:40px;padding:0 18px;border:1px solid var(--line-strong);border-radius:9px;background:#fff;color:var(--ink);font:600 13px Inter,Arial,sans-serif;text-decoration:none;cursor:pointer}
    a.primary{border-color:var(--strong);background:var(--strong);color:var(--on-strong)}
  </style>
</head>
<body>
<main>
  <h1>You cannot do this</h1>
  <p>{{ $exception->getMessage() ?: 'Your role does not allow this. Ask the owner if you need it.' }}</p>
  <div class="actions">
    @if(auth()->user()?->homeUrl())<a class="primary" href="{{ auth()->user()->homeUrl() }}">Go to my first page</a>@endif
    @auth
    <form method="post" action="{{ route('logout') }}">@csrf<button type="submit">Log out</button></form>
    @endauth
  </div>
</main>
</body>
</html>
