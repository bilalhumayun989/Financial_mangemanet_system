<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width,initial-scale=1">
  <title>{{ str($page)->replace('-',' ')->title() }} · Financial Management System</title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800;900&display=swap" rel="stylesheet">
  <style>
  body{background:#f7f9fc;font-family:Inter,system-ui,sans-serif;color:#0a0f1a;margin:0}*{box-sizing:border-box}
  .ph-wrap{max-width:900px;margin:0 auto;padding:40px clamp(14px,2.5vw,52px) 54px}
  .ph-card{background:#fff;border:1px solid #e2e8f0;border-radius:14px;padding:36px 40px;box-shadow:0 4px 16px rgba(0,0,0,.07)}
  .ph-stripe{height:3px;background:linear-gradient(90deg,#8DFFF9,#0a0f1a);border-radius:14px 14px 0 0;margin:-36px -40px 28px}
  .ph-eyebrow{font-size:11px;font-weight:700;text-transform:uppercase;letter-spacing:.7px;color:#8DFFF9;margin-bottom:10px}
  .ph-card h1{font-size:30px;font-weight:800;letter-spacing:-.6px;margin-bottom:10px}
  .ph-card p{font-size:14px;color:#64748b;line-height:1.6}
  .ph-back{display:inline-flex;align-items:center;gap:7px;margin-top:22px;height:40px;padding:0 18px;background:#0a0f1a;color:#8DFFF9;border-radius:8px;font-size:13px;font-weight:600;text-decoration:none;transition:background .12s}
  .ph-back:hover{background:#1e293b}
  .ph-back:focus-visible{outline:2px solid #8DFFF9;outline-offset:2px}
  </style>
</head>
<body>
@include('components.main-navigation')
<main class="ph-wrap">
  <div class="ph-card">
    <div class="ph-stripe"></div>
    <div class="ph-eyebrow">Operations</div>
    <h1>{{ str($page)->replace('-',' ')->title() }}</h1>
    <p>This page is ready for your workflow. Use the navigation above to access all modules.</p>
    <a class="ph-back" href="{{ route('dashboard') }}">← Back to Dashboard</a>
  </div>
</main>
<script>document.addEventListener('keydown',e=>{if(e.key==='Escape')location.href='{{ route('dashboard') }}'});</script>
</body>
</html>
