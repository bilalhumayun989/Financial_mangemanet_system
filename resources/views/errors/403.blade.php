<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width,initial-scale=1">
  <title>Not allowed · Financial Management System</title>
  <style>
    *{box-sizing:border-box;margin:0;padding:0}
    body{min-height:100vh;display:grid;place-items:center;padding:24px;background:#f0f2f5;color:#0a0f1a;font-family:Inter,system-ui,Arial,sans-serif}
    main{width:100%;max-width:460px;padding:34px 32px;border:1px solid #e2e8f0;border-radius:16px;background:#fff;text-align:center;box-shadow:0 12px 40px rgba(10,15,26,.08)}
    h1{margin-bottom:10px;font-size:21px;font-weight:800}
    p{margin-bottom:22px;color:#475569;font-size:14px;line-height:1.55}
    .actions{display:flex;justify-content:center;gap:9px;flex-wrap:wrap}
    a,button{display:inline-flex;align-items:center;height:40px;padding:0 18px;border:1px solid #cbd5e1;border-radius:9px;background:#fff;color:#0a0f1a;font:600 13px Inter,Arial,sans-serif;text-decoration:none;cursor:pointer}
    a.primary{border-color:#0a0f1a;background:#0a0f1a;color:#8DFFF9}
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
