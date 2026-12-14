<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
    <title>Ledger Desk · Dashboard</title>
    <style>
        :root{font-family:Inter,ui-sans-serif,system-ui,-apple-system,"Segoe UI",sans-serif;color:#172522;background:#f4f6f4;font-synthesis:none}*{box-sizing:border-box}body{margin:0;min-height:100vh}.shell{max-width:1440px;margin:auto;padding:42px 56px 64px}.top{display:flex;align-items:center;justify-content:space-between;margin-bottom:58px}.brand{display:flex;gap:13px;align-items:center;font-weight:750;font-size:19px;letter-spacing:-.5px}.logo{display:grid;place-items:center;width:40px;height:40px;color:white;background:#156e56;border-radius:12px;font-size:21px}.muted{color:#75817d;font-size:14px}.date{font-size:13px;color:#77827e}.eyebrow{font-size:12px;letter-spacing:1.5px;text-transform:uppercase;font-weight:700;color:#148061}.intro{display:flex;align-items:end;justify-content:space-between;margin-bottom:30px}.intro h1{font-size:40px;letter-spacing:-1.5px;margin:9px 0 8px;font-weight:700}.intro p{margin:0;color:#6c7974;font-size:16px}.tag{padding:10px 13px;background:#e6f0eb;border-radius:9px;color:#267458;font-size:13px;font-weight:600}.section-title{font-size:13px;text-transform:uppercase;letter-spacing:1.1px;color:#77827e;font-weight:700;margin:30px 0 14px}.grid{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:14px}.card{position:relative;display:flex;min-height:125px;flex-direction:column;justify-content:space-between;padding:18px 19px;background:white;border:1px solid #e6eae7;border-radius:13px;text-decoration:none;color:#172522;transition:.15s ease}.card:hover,.card:focus-visible{transform:translateY(-2px);border-color:#6bb39a;box-shadow:0 7px 22px #183d2b12;outline:0}.card-main{display:flex;align-items:flex-start;gap:13px}.icon{display:grid;place-items:center;flex:0 0 39px;width:39px;height:39px;background:#edf5f1;border-radius:11px;font-size:18px;color:#1c795c}.card h2{font-size:15px;margin:2px 0 5px;font-weight:650}.card p{font-size:12px;color:#84908b;margin:0;line-height:1.45}.key{align-self:flex-end;padding:5px 8px;border:1px solid #e4e8e5;border-bottom-width:2px;border-radius:6px;color:#65716c;font-size:11px;font-weight:650;white-space:nowrap}.key kbd{font:inherit}.primary{border-color:#b9dacb;background:#f9fcfa}.primary .icon{background:#dff0e7}.footer{margin-top:36px;padding-top:17px;border-top:1px solid #e2e7e3;display:flex;justify-content:space-between;color:#8a9590;font-size:12px}.footer kbd{padding:3px 6px;border:1px solid #dfe5e1;border-radius:5px;color:#53635c;font:inherit}@media(max-width:950px){.grid{grid-template-columns:repeat(3,1fr)}.shell{padding:32px}}@media(max-width:680px){.grid{grid-template-columns:repeat(2,1fr)}.shell{padding:24px 18px}.intro h1{font-size:32px}.top{margin-bottom:38px}.date{display:none}}@media(max-width:390px){.grid{grid-template-columns:1fr}}
    </style>
</head>
<body>
<main class="shell">
    <header class="top"><div class="brand"><div class="logo" aria-hidden="true">L</div>Ledger Desk</div><div class="date">{{ now()->format('l, F j, Y') }}</div></header>
    <section class="intro"><div><div class="eyebrow">Workspace</div><h1>Good day.</h1><p>Choose a workspace to get started.</p></div><div class="tag">●&nbsp; All changes saved</div></section>
    <div class="section-title">People</div>
    <section class="grid" aria-label="People pages">
        <a class="card primary" href="{{ route('parties.index') }}" data-shortcut="1"><div class="card-main"><div class="icon">＋</div><div><h2>Add Party</h2><p>Buyers and brokers</p></div></div><span class="key"><kbd>Shift</kbd> + <kbd>1</kbd></span></a>
        <a class="card" href="{{ route('pages.show','buyers') }}" data-shortcut="2"><div class="card-main"><div class="icon">♙</div><div><h2>Buyers</h2><p>Buyer directory</p></div></div><span class="key"><kbd>Shift</kbd> + <kbd>2</kbd></span></a>
        <a class="card" href="{{ route('pages.show','brokers') }}" data-shortcut="3"><div class="card-main"><div class="icon">♧</div><div><h2>Brokers</h2><p>Broker directory</p></div></div><span class="key"><kbd>Shift</kbd> + <kbd>3</kbd></span></a>
    </section>
    <div class="section-title">Operations</div>
    <section class="grid" aria-label="Operations pages">
        @php($pages = [
            ['4','Bags Sale','Record outgoing bags','↗','bags-sale'],
            ['5','Bags Purchase','Record incoming bags','↙','bags-purchase'],
            ['6','Purchase Order','Manage purchase orders','▤','purchase-order'],
            ['7','Reports','Business summaries','▥','reports'],
            ['8','Capital Trading','Track capital trading','◈','capital-trading'],
            ['9','Trading','Manage trade activity','⇄','trading'],
            ['Q','Seller Order','Organize seller orders','≡','seller-order'],
            ['W','Sales','Review sales activity','⌁','sales'],
            ['E','Inventory','Track stock on hand','▦','inventory'],
            ['R','Expenses','Record business expenses','−','expenses'],
            ['T','Payments','Track incoming and outgoing payments','↔','payments'],
            ['Y','Customers','Manage customer records','♙','customers'],
            ['U','Suppliers','Manage supplier records','♧','suppliers'],
            ['I','Products','Manage products','▣','products'],
            ['O','Settings','Business preferences','⚙','settings'],
            ['P','Activity','Recent business activity','◷','activity'],
        ])
        @foreach($pages as [$key,$title,$description,$icon,$slug])
            <a class="card" href="{{ route('pages.show',$slug) }}" data-shortcut="{{ $key }}"><div class="card-main"><div class="icon">{{ $icon }}</div><div><h2>{{ $title }}</h2><p>{{ $description }}</p></div></div><span class="key"><kbd>Shift</kbd> + <kbd>{{ $key }}</kbd></span></a>
        @endforeach
    </section>
    <footer class="footer"><span>Navigate with your keyboard</span><span><kbd>Shift</kbd> + <kbd>1–9</kbd> or <kbd>Q–P</kbd> &nbsp;·&nbsp; <kbd>Esc</kbd> Back</span></footer>
</main>
<script>
document.addEventListener('keydown',event=>{if(event.isComposing||event.repeat)return;const target=event.target;const typing=target.matches('input,textarea,select,[contenteditable="true"]');if(typing)return;if(event.key==='Escape'){if(history.length>1)history.back();else location.href='{{ route('dashboard') }}';return}if(!event.shiftKey||event.ctrlKey||event.altKey||event.metaKey)return;const key=event.key.toUpperCase();const card=document.querySelector(`[data-shortcut="${key}"]`);if(card){event.preventDefault();location.href=card.href}});
</script>
</body>
</html>
