@include('components.design-system')
<style>
/* ===== TOP NAV ===== */
.app-nav{
  position:sticky;top:0;z-index:100;
  background:#fff;
  border-bottom:1px solid #e2e8f0;
  box-shadow:0 1px 6px rgba(0,0,0,0.07);
}
.app-nav-inner{
  display:flex;align-items:stretch;
  padding:0 max(16px,calc((100vw - 1600px)/2));
  height:52px;gap:0;
}

/* Brand */
.nav-brand{
  display:flex;align-items:center;gap:9px;
  padding:0 18px 0 0;margin-right:4px;
  border-right:1px solid #e2e8f0;
  color:#0a0f1a;font-weight:800;font-size:13.5px;
  white-space:nowrap;text-decoration:none;flex-shrink:0;
}
.nav-brand .logo{
  width:28px;height:28px;background:#0a0f1a;color:#8DFFF9;
  border-radius:7px;display:grid;place-items:center;
  font-size:11px;font-weight:900;letter-spacing:-.5px;
}

/* Menu groups */
.nav-menus{display:flex;align-items:stretch;flex:1;overflow:visible;position:relative;z-index:101}
.nav-menu{position:relative;display:flex;align-items:stretch}
.nav-menu-btn{
  display:flex;align-items:center;gap:4px;
  padding:0 12px;border:0;background:transparent;
  color:#374151;font-size:12px;font-weight:600;cursor:pointer;
  transition:color .12s;white-space:nowrap;
}
.nav-menu-btn .chevron{font-size:8px;color:#94a3b8;transition:transform .15s}
.nav-menu:hover>.nav-menu-btn,
.nav-menu.open>.nav-menu-btn{color:#0a0f1a}
.nav-menu:hover>.nav-menu-btn .chevron,
.nav-menu.open>.nav-menu-btn .chevron{transform:rotate(180deg)}

/* Dropdown panel */
.nav-dropdown{
  display:none;position:absolute;
  left:0;top:52px;
  min-width:260px;
  background:#fff;
  border:1px solid #e2e8f0;
  border-radius:12px;
  box-shadow:0 8px 32px rgba(0,0,0,0.11);
  padding:6px;z-index:102;
  animation:dropIn .14s ease;
  max-height:calc(100vh - 60px);
  overflow-y:auto;overflow-x:hidden;
}
@keyframes dropIn{from{opacity:0;transform:translateY(-5px)}to{opacity:1;transform:translateY(0)}}
.nav-menu:hover>.nav-dropdown,
.nav-menu.open>.nav-dropdown{display:block}

/* Section heading inside dropdown */
.nav-drop-heading{
  padding:6px 10px 4px;
  font-size:9px;font-weight:800;
  text-transform:uppercase;letter-spacing:.8px;
  color:#b0bac9;
  border-bottom:1px solid #f1f5f9;
  margin-bottom:2px;
}

/* Dropdown items */
.nav-drop-item{
  display:flex;align-items:center;justify-content:space-between;gap:10px;
  padding:7px 10px;
  border-radius:7px;
  color:#374151;font-size:12px;font-weight:400;
  text-decoration:none;transition:background .1s;
  white-space:nowrap;
}
.nav-drop-item:hover,.nav-drop-item:focus-visible{
  background:#EEF2F8;color:#0a0f1a;outline:none;
}
.nav-drop-shortcut{
  font-size:10px;color:#94a3b8;white-space:nowrap;
  background:#f1f5f9;border-radius:4px;
  padding:1px 6px;font-weight:500;flex-shrink:0;
}
.nav-drop-divider{border:0;border-top:1px solid #f1f5f9;margin:4px 0}

/* Sub-section label (no fly-out, inline) */
.nav-sub-heading{
  padding:8px 10px 4px;
  font-size:9px;font-weight:800;
  text-transform:uppercase;letter-spacing:.8px;
  color:#b0bac9;
  margin-top:2px;
}

/* Nav right */
.nav-right{display:flex;align-items:center;gap:8px;margin-left:auto;padding-left:12px;flex-shrink:0}
.nav-dashboard-link{
  display:flex;align-items:center;gap:5px;
  padding:6px 12px;border:1px solid #e2e8f0;
  border-radius:7px;font-size:12px;font-weight:600;color:#374151;
  transition:all .12s;
}
.nav-dashboard-link:hover{background:#EEF2F8;border-color:#c7d4e8;color:#0a0f1a}
.nav-drop-item.active{background:#EEF2F8;color:#0a0f1a;font-weight:600}

@media(max-width:900px){
  .nav-brand span{display:none}
  .nav-menu-btn{padding:0 8px;font-size:11.5px}
}
@media(max-width:620px){
  .app-nav-inner{padding:0 10px}
  .nav-dropdown{position:fixed;top:52px;left:8px;right:8px;min-width:0}
}
</style>

<nav class="app-nav" aria-label="Main navigation">
  <div class="app-nav-inner">
    <a class="nav-brand" href="{{ route('dashboard') }}" aria-label="Home">
      <div class="logo" aria-hidden="true">FM</div>
      <span>Fin Manager</span>
    </a>

    @php($reportSlugs = ['income-statement','balance-sheet','asset-management','chart-of-accounts','account-index','trial-balance','ledger-summary','selected-ledger','selected-ledger-cash-flow','day-book','stock-report','not-lifted-dos-setup','stock-not-lifted','daily-sale-paper','purchase-paper','recovery-report','monthly-brokerage'])

    <div class="nav-menus" role="menubar">

      {{-- ACCOUNTS --}}
      <div class="nav-menu" role="none">
        <button class="nav-menu-btn" type="button" aria-haspopup="true" aria-expanded="false" role="menuitem">
          ACCOUNTS<span class="chevron" aria-hidden="true">&#9662;</span>
        </button>
        <div class="nav-dropdown" role="menu">
          <div class="nav-drop-heading">Accounts</div>
          @foreach([
            ['Add Party / Buyer','1','parties'],
            ['Cash Detail','2','cash-detail'],
            ['Capital Tracking','3','capital-tracking'],
            ['Drawings','4','drawings'],
            ['Cash Payment','5','cash-payment'],
            ['Cash Receipt','6','cash-receipt'],
            ['Journal Voucher','7','journal-voucher'],
          ] as [$item,$key,$slug])
          <a class="nav-drop-item" role="menuitem"
             href="{{ $slug==='parties'?route('parties.index'):route('business.page',$slug) }}"
             @if($key) data-shortcut="{{ $key }}" @endif>
            <span>{{ $item }}</span>
            @if($key)<span class="nav-drop-shortcut">Alt+{{ $key }}</span>@endif
          </a>
          @endforeach
        </div>
      </div>

      {{-- PURCHASE --}}
      <div class="nav-menu" role="none">
        <button class="nav-menu-btn" type="button" aria-haspopup="true" aria-expanded="false" role="menuitem">
          PURCHASE<span class="chevron" aria-hidden="true">&#9662;</span>
        </button>
        <div class="nav-dropdown" role="menu">
          <div class="nav-drop-heading">Purchase</div>
          @foreach([
            ['Purchase Contract','8','purchase-contract'],
            ['Purchase Voucher','9','purchase-voucher'],
          ] as [$item,$key,$slug])
          <a class="nav-drop-item" role="menuitem"
             href="{{ route('business.page',$slug) }}"
             @if($key) data-shortcut="{{ $key }}" @endif>
            <span>{{ $item }}</span>
            @if($key)<span class="nav-drop-shortcut">Alt+{{ $key }}</span>@endif
          </a>
          @endforeach
        </div>
      </div>

      {{-- CONTACT --}}
      <div class="nav-menu" role="none">
        <button class="nav-menu-btn" type="button" aria-haspopup="true" aria-expanded="false" role="menuitem">
          CONTACT<span class="chevron" aria-hidden="true">&#9662;</span>
        </button>
        <div class="nav-dropdown" role="menu">
          <div class="nav-drop-heading">Contact</div>
          <a class="nav-drop-item" role="menuitem" href="{{ route('parties.index',['type'=>'Buyer']) }}" data-shortcut="B"><span>Buyers</span><span class="nav-drop-shortcut">Alt+B</span></a>
          <a class="nav-drop-item" role="menuitem" href="{{ route('parties.index',['type'=>'Supplier']) }}" data-shortcut="M"><span>Suppliers</span><span class="nav-drop-shortcut">Alt+M</span></a>
          <a class="nav-drop-item" role="menuitem" href="{{ route('parties.index',['type'=>'Broker']) }}" data-shortcut="N"><span>Brokers</span><span class="nav-drop-shortcut">Alt+N</span></a>
        </div>
      </div>

      {{-- SALE --}}
      <div class="nav-menu" role="none">
        <button class="nav-menu-btn" type="button" aria-haspopup="true" aria-expanded="false" role="menuitem">
          SALE<span class="chevron" aria-hidden="true">&#9662;</span>
        </button>
        <div class="nav-dropdown" role="menu">
          <div class="nav-drop-heading">Sale</div>
          @foreach([
            ['Sale Contract','Q','sale-contract'],
            ['Sale Voucher / D.O.','W','sale-voucher'],
            ['DO (Delivery Order)','E','delivery-order'],
          ] as [$item,$key,$slug])
          <a class="nav-drop-item" role="menuitem"
             href="{{ route('business.page',$slug) }}"
             @if($key) data-shortcut="{{ $key }}" @endif>
            <span>{{ $item }}</span>
            @if($key)<span class="nav-drop-shortcut">Alt+{{ $key }}</span>@endif
          </a>
          @endforeach
        </div>
      </div>

      {{-- STOCK --}}
      <div class="nav-menu" role="none">
        <button class="nav-menu-btn" type="button" aria-haspopup="true" aria-expanded="false" role="menuitem">
          STOCK<span class="chevron" aria-hidden="true">&#9662;</span>
        </button>
        <div class="nav-dropdown" role="menu">
          <div class="nav-drop-heading">Stock</div>
          @foreach([
            ['Inventory Management','R','inventory-management'],
            ['Invoice Parties','T','invoice-parties'],
          ] as [$item,$key,$slug])
          <a class="nav-drop-item" role="menuitem"
             href="{{ route('business.page',$slug) }}"
             @if($key) data-shortcut="{{ $key }}" @endif>
            <span>{{ $item }}</span>
            @if($key)<span class="nav-drop-shortcut">Alt+{{ $key }}</span>@endif
          </a>
          @endforeach
        </div>
      </div>

      {{-- REPORTS — all items flat, no fly-out --}}
      <div class="nav-menu" role="none">
        <button class="nav-menu-btn" type="button" aria-haspopup="true" aria-expanded="false" role="menuitem">
          REPORTS<span class="chevron" aria-hidden="true">&#9662;</span>
        </button>
        <div class="nav-dropdown" role="menu" style="min-width:280px">
          <div class="nav-drop-heading">Main Reports</div>
          @foreach([
            ['Income Statement','Y','income-statement'],
            ['Balance Sheet','U','balance-sheet'],
            ['Asset Management','I','asset-management'],
            ['Chart of A/C','O','chart-of-accounts'],
            ['Index','P','account-index'],
            ['Trial Balance','A','trial-balance'],
            ['Ledger Summary','S','ledger-summary'],
            ['Selected Ledger','D','selected-ledger'],
            ['Selected Ledger (Cash Flow)','F','selected-ledger-cash-flow'],
            ['Day Book','G','day-book'],
          ] as [$item,$key,$slug])
          <a class="nav-drop-item" role="menuitem"
             href="{{ route('accounts.report',$slug) }}"
             @if($key) data-shortcut="{{ $key }}" @endif>
            <span>{{ $item }}</span>
            @if($key)<span class="nav-drop-shortcut">Alt+{{ $key }}</span>@endif
          </a>
          @endforeach

          <hr class="nav-drop-divider">
          <div class="nav-sub-heading">Recovery</div>
          <a class="nav-drop-item" role="menuitem" href="{{ route('accounts.report','recovery-report') }}" data-shortcut="H"><span>Recovery Report</span><span class="nav-drop-shortcut">Alt+H</span></a>

          <div class="nav-sub-heading">Brokerage</div>
          <a class="nav-drop-item" role="menuitem" href="{{ route('accounts.report','monthly-brokerage') }}" data-shortcut="J"><span>Monthly Brokerage</span><span class="nav-drop-shortcut">Alt+J</span></a>

          <div class="nav-sub-heading">Sales</div>
          <a class="nav-drop-item" role="menuitem" href="{{ route('accounts.report','daily-sale-paper') }}" data-shortcut="K"><span>Daily Sale Paper</span><span class="nav-drop-shortcut">Alt+K</span></a>

          <div class="nav-sub-heading">Purchase</div>
          <a class="nav-drop-item" role="menuitem" href="{{ route('accounts.report','purchase-paper') }}" data-shortcut="L"><span>Purchase Paper</span><span class="nav-drop-shortcut">Alt+L</span></a>

          <div class="nav-sub-heading">Stock</div>
          <a class="nav-drop-item" role="menuitem" href="{{ route('accounts.report','stock-report') }}" data-shortcut="Z"><span>Stock Report</span><span class="nav-drop-shortcut">Alt+Z</span></a>
          <a class="nav-drop-item" role="menuitem" href="{{ route('accounts.report','not-lifted-dos-setup') }}" data-shortcut="X"><span>Not Lifted D.O's (Set)</span><span class="nav-drop-shortcut">Alt+X</span></a>
          <a class="nav-drop-item" role="menuitem" href="{{ route('accounts.report','stock-not-lifted') }}" data-shortcut="C"><span>Stock Not Lifted</span><span class="nav-drop-shortcut">Alt+C</span></a>
        </div>
      </div>

      {{-- SEARCH --}}
      <div class="nav-menu" role="none">
        <button class="nav-menu-btn" type="button" aria-haspopup="true" aria-expanded="false" role="menuitem">
          SEARCH<span class="chevron" aria-hidden="true">&#9662;</span>
        </button>
        <div class="nav-dropdown" role="menu">
          <div class="nav-drop-heading">Search</div>
          <a class="nav-drop-item" role="menuitem"
             href="{{ route('business.page','searching-program') }}"
             data-shortcut="V">
            <span>Search Entries</span>
            <span class="nav-drop-shortcut">Alt+V</span>
          </a>
        </div>
      </div>

    </div>{{-- end nav-menus --}}

    <div class="nav-right">
      @unless(request()->routeIs('dashboard'))
        <a class="nav-dashboard-link" href="{{ route('dashboard') }}">
          <svg width="12" height="12" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><rect x="2" y="2" width="7" height="7" rx="1"/><rect x="11" y="2" width="7" height="7" rx="1"/><rect x="2" y="11" width="7" height="7" rx="1"/><rect x="11" y="11" width="7" height="7" rx="1"/></svg>
          Dashboard
        </a>
      @endunless
    </div>
  </div>
</nav>

@include('components.page-toolbar')

<script>
(()=>{
  const menus=[...document.querySelectorAll('.nav-menu')];
  menus.forEach((menu,idx)=>{
    const btn=menu.querySelector('.nav-menu-btn');
    const items=[...menu.querySelectorAll('.nav-drop-item')];
    btn.addEventListener('click',()=>{
      const opening=!menu.classList.contains('open');
      menus.forEach(m=>{m.classList.remove('open');m.querySelector('.nav-menu-btn').setAttribute('aria-expanded','false')});
      if(opening){menu.classList.add('open');btn.setAttribute('aria-expanded','true')}
    });
    btn.addEventListener('keydown',e=>{
      if(e.key==='ArrowDown'){e.preventDefault();menu.classList.add('open');btn.setAttribute('aria-expanded','true');items[0]?.focus()}
      if(e.key==='ArrowRight'||e.key==='ArrowLeft'){e.preventDefault();menus[(idx+(e.key==='ArrowRight'?1:-1)+menus.length)%menus.length].querySelector('.nav-menu-btn').focus()}
    });
    items.forEach((item,i)=>item.addEventListener('keydown',e=>{
      if(e.key==='ArrowDown'||e.key==='ArrowUp'){e.preventDefault();items[(i+(e.key==='ArrowDown'?1:-1)+items.length)%items.length]?.focus()}
      if(e.key==='Escape'){e.preventDefault();menu.classList.remove('open');btn.setAttribute('aria-expanded','false');btn.focus()}
    }));
  });
  document.addEventListener('click',e=>{
    if(!e.target.closest('.nav-menu')){
      menus.forEach(m=>{m.classList.remove('open');m.querySelector('.nav-menu-btn').setAttribute('aria-expanded','false')})
    }
  });
  document.addEventListener('keydown',e=>{
    if(e.key!=='Escape')return;
    const openMenu=menus.find(menu=>menu.classList.contains('open'));
    if(openMenu){
      e.preventDefault();e.stopImmediatePropagation();
      menus.forEach(menu=>{menu.classList.remove('open');menu.querySelector('.nav-menu-btn').setAttribute('aria-expanded','false')});
      return;
    }
    const active=document.activeElement;
    if(active?.matches('input,textarea,select,[contenteditable="true"]')){
      e.preventDefault();e.stopImmediatePropagation();active.blur();return;
    }
    e.preventDefault();e.stopImmediatePropagation();
    const dirty=[...document.querySelectorAll('form[data-dirty="true"]')].some(form=>form.isConnected);
    if(dirty&&!window.confirm('Discard unsaved changes and return to the dashboard?'))return;
    window.location.href='{{ route('dashboard') }}';
  },true);
  const shortcutKey=e=>{
    if(e.code?.startsWith('Digit'))return e.code.slice(5);
    if(e.code?.startsWith('Numpad'))return e.code.slice(6);
    return e.key.length===1?e.key.toUpperCase():'';
  };
  document.addEventListener('keydown',e=>{
    if(e.key==='Escape'){menus.forEach(m=>{m.classList.remove('open');m.querySelector('.nav-menu-btn').setAttribute('aria-expanded','false')})}
    if(!e.altKey||e.ctrlKey||e.shiftKey||e.metaKey||e.isComposing||e.repeat)return;
    const focused=e.target.closest('input,textarea,select,[contenteditable="true"]');
    if(focused){
      const hasDraft=focused.closest('form[data-dirty="true"]')||document.querySelector('main form[data-dirty="true"]');
      const isEdited=focused.dataset.shortcutEdited==='true';
      const hasTypedValue=isEdited|| (focused.matches('[contenteditable="true"]')
        ? focused.textContent.trim().length>0
        : (focused.type==='date'&&focused.value===focused.defaultValue?false:focused.value.trim().length>0));
      if(hasDraft||hasTypedValue)return;
    }
    const key=shortcutKey(e);
    if(!key)return;
    if(focused&&!e.code?.startsWith('Digit')&&!e.code?.startsWith('Numpad')){
      focused.dataset.shortcutEdited='true';
      return;
    }
    const link=[...document.querySelectorAll('[data-shortcut]')].find(item=>item.dataset.shortcut.toUpperCase()===key);
    if(link){e.preventDefault();location.href=link.href}
  });
})();
</script>
