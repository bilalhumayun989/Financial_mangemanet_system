@include('components.design-system')
<style>
/* ===== TOP NAV ===== */
.app-nav{
  position:sticky;top:0;z-index:100;
  background:rgba(255,255,255,0.95);
  backdrop-filter:blur(16px);
  -webkit-backdrop-filter:blur(16px);
  border-bottom:1px solid #e2e8f0;
  box-shadow:0 1px 8px rgba(0,0,0,0.06);
}
.app-nav-inner{
  display:flex;align-items:stretch;
  padding:0 max(16px,calc((100vw - 1600px)/2));
  height:52px;
  gap:0;
}
/* Brand */
.nav-brand{
  display:flex;align-items:center;gap:10px;
  padding:0 20px 0 0;
  margin-right:4px;
  border-right:1px solid #e2e8f0;
  color:#0a0f1a;font-weight:800;font-size:14px;
  white-space:nowrap;text-decoration:none;
  flex-shrink:0;
}
.nav-brand .logo{
  width:30px;height:30px;
  background:#0a0f1a;color:#8DFFF9;
  border-radius:7px;
  display:grid;place-items:center;
  font-size:12px;font-weight:900;letter-spacing:-.5px;
}
/* Menu groups */
.nav-menus{display:flex;align-items:stretch;flex:1;overflow:visible;position:relative;z-index:101}
.nav-menu{position:relative;display:flex;align-items:stretch}
.nav-menu-btn{
  display:flex;align-items:center;gap:5px;
  padding:0 13px;border:0;background:transparent;
  color:#374151;font-size:12.5px;font-weight:600;cursor:pointer;
  border-radius:0;transition:color .12s;
  white-space:nowrap;
}
.nav-menu-btn .chevron{font-size:9px;color:#94a3b8;transition:transform .15s}
.nav-menu:hover>.nav-menu-btn,
.nav-menu:focus-within>.nav-menu-btn,
.nav-menu.open>.nav-menu-btn{color:#0a0f1a}
.nav-menu:hover>.nav-menu-btn .chevron,
.nav-menu.open>.nav-menu-btn .chevron{transform:rotate(180deg)}
/* Dropdown */
.nav-dropdown{
  display:none;position:absolute;
  left:0;top:52px;
  min-width:270px;
  background:#fff;
  border:1px solid #e2e8f0;
  border-radius:0 12px 12px 12px;
  box-shadow:0 12px 40px rgba(0,0,0,0.12);
  padding:6px 0;z-index:102;
  animation:dropIn .15s ease;
}
@keyframes dropIn{from{opacity:0;transform:translateY(-6px)}to{opacity:1;transform:translateY(0)}}
.nav-menu:hover>.nav-dropdown,
.nav-menu:focus-within>.nav-dropdown,
.nav-menu.open>.nav-dropdown{display:block}
.nav-drop-heading{
  padding:8px 15px 5px;
  font-size:9.5px;font-weight:800;
  text-transform:uppercase;letter-spacing:.7px;
  color:#8DFFF9;background:#0a0f1a;
  border-bottom:1px solid #1e293b;
}
.nav-drop-item{
  display:flex;align-items:center;justify-content:space-between;gap:20px;
  padding:9px 15px;
  color:#374151;font-size:12.5px;text-decoration:none;
  transition:background .1s;
}
.nav-drop-item:hover,.nav-drop-item:focus-visible{
  background:rgba(141,255,249,.1);color:#0a0f1a;outline:none;
}
.nav-drop-shortcut{font-size:10px;color:#94a3b8;white-space:nowrap}
.nav-drop-divider{border:0;border-top:1px solid #f1f5f9;margin:4px 0}
/* Submenu */
.nav-submenu{position:relative}
.nav-submenu-btn{
  display:flex;justify-content:space-between;align-items:center;
  width:100%;padding:9px 15px;border:0;background:none;text-align:left;
  color:#374151;font-size:12.5px;cursor:pointer;
}
.nav-submenu:hover>.nav-submenu-btn,
.nav-submenu:focus-within>.nav-submenu-btn,
.nav-submenu.open>.nav-submenu-btn{background:rgba(141,255,249,.1);color:#0a0f1a}
.nav-submenu-btn .arrow{font-size:11px;color:#94a3b8}
.nav-submenu-panel{
  display:none;position:absolute;
  left:100%;top:-1px;
  min-width:260px;
  background:#fff;border:1px solid #e2e8f0;
  border-radius:12px;
  box-shadow:0 12px 40px rgba(0,0,0,0.12);
  padding:6px 0;z-index:103;
}
.nav-submenu:hover>.nav-submenu-panel,
.nav-submenu:focus-within>.nav-submenu-panel,
.nav-submenu.open>.nav-submenu-panel{display:block}
/* Nav right */
.nav-right{display:flex;align-items:center;gap:8px;margin-left:auto;padding-left:12px;flex-shrink:0}
.nav-dashboard-link{
  display:flex;align-items:center;gap:6px;
  padding:7px 12px;border:1px solid #e2e8f0;
  border-radius:7px;font-size:12px;font-weight:600;color:#374151;
  transition:all .12s;
}
.nav-dashboard-link:hover{background:#f7f9fc;border-color:#8DFFF9;color:#0a0f1a}
/* Active link highlight */
.nav-drop-item.active{background:rgba(141,255,249,.12);color:#0a0f1a;font-weight:700}

@media(max-width:900px){
  .nav-brand span{display:none}
  .nav-menu-btn{padding:0 9px;font-size:12px}
}
@media(max-width:620px){
  .app-nav-inner{padding:0 10px}
  .nav-brand{padding-right:12px}
  .nav-dropdown{position:fixed;top:52px;left:8px;right:8px;min-width:0}
  .nav-submenu-panel{position:static;border:0;box-shadow:none;padding-left:16px}
}
</style>
<nav class="app-nav" aria-label="Main navigation">
  <div class="app-nav-inner">
    <a class="nav-brand" href="{{ route('dashboard') }}" aria-label="Financial Management System Home">
      <div class="logo" aria-hidden="true">FM</div>
      <span>Fin Manager</span>
    </a>
    @php($menuGroups = [
      ['ACCOUNTS',[['Add Party / Buyer','1','parties'],['Cash Detail','R','cash-detail'],['Capital Tracking','T','capital-tracking'],['Drawings','Y','drawings'],['Cash Payment','','cash-payment'],['Cash Receipt','','cash-receipt'],['Journal Voucher','','journal-voucher']]],
      ['PURCHASE',[['Purchase Order','2','purchase-order'],['Purchase Contract','3','purchase-contract'],['Purchase Voucher','4','purchase-voucher'],['Bags Purchase','5','bags-purchase']]],
      ['SALE',[['Sales Order','6','sales-order'],['Sale Contract','7','sale-contract'],['Sale Voucher / D.O.','8','sale-voucher'],['DO (Delivery Order)','9','delivery-order'],['Bags Sale','Q','bags-sale']]],
      ['STOCK',[['Inventory Management','W','inventory-management'],['Invoice Parties','E','invoice-parties']]],
      ['REPORTS',[['Income Statement','U','income-statement'],['Balance Sheet','I','balance-sheet'],['Asset Management','O','asset-management'],['Chart of A/C','','chart-of-accounts'],['Index','','account-index'],['Trial Balance','','trial-balance'],['Ledger Summary','','ledger-summary'],['Selected Ledger','','selected-ledger'],['Selected Ledger (Cash Flow)','','selected-ledger-cash-flow'],['Day Book','','day-book']]],
      ['SEARCH',[['Search Entries','P','searching-program']]],
    ])
    @php($reportSlugs = ['income-statement','balance-sheet','asset-management','chart-of-accounts','account-index','trial-balance','ledger-summary','selected-ledger','selected-ledger-cash-flow','day-book','stock-report','not-lifted-dos-setup','stock-not-lifted','daily-sale-paper','purchase-paper','recovery-report','monthly-brokerage'])
    <div class="nav-menus" role="menubar">
      @foreach($menuGroups as [$label,$items])
      <div class="nav-menu" role="none">
        <button class="nav-menu-btn" type="button" aria-haspopup="true" aria-expanded="false" role="menuitem">
          {{ $label }}<span class="chevron" aria-hidden="true">▾</span>
        </button>
        <div class="nav-dropdown" role="menu">
          <div class="nav-drop-heading">{{ $label }}</div>
          @foreach($items as [$item,$key,$slug])
            <a class="nav-drop-item" role="menuitem"
               href="{{ $slug==='parties'?route('parties.index'):(in_array($slug,$reportSlugs,true)?route('accounts.report',$slug):route('business.page',$slug)) }}"
               @if($key) data-shortcut="{{ $key }}" @endif>
              <span>{{ $item }}</span>
              @if($key)<span class="nav-drop-shortcut">Shift+{{ $key }}</span>@endif
            </a>
          @endforeach
          @if($label==='REPORTS')
            <hr class="nav-drop-divider">
            @foreach([
              ['RECOVERY REPORTS',[['Recovery Report','recovery-report']]],
              ['BROKERAGE REPORTS',[['Monthly Brokerage','monthly-brokerage']]],
              ['SALES REPORTS',[['Daily Sale Paper','daily-sale-paper']]],
              ['PURCHASE REPORTS',[['Purchase Paper','purchase-paper']]],
              ['STOCK REPORTS',[['Stock Report','stock-report'],['Not Lifted D.O\'s (Set)','not-lifted-dos-setup'],['Stock Not Lifted','stock-not-lifted']]],
            ] as [$subLabel,$subItems])
              <div class="nav-submenu">
                <button type="button" class="nav-submenu-btn" aria-haspopup="true" aria-expanded="false">
                  {{ $subLabel }}<span class="arrow">›</span>
                </button>
                <div class="nav-submenu-panel" role="menu">
                  @foreach($subItems as [$subItem,$subSlug])
                    <a class="nav-drop-item" role="menuitem" href="{{ route('accounts.report',$subSlug) }}">{{ $subItem }}</a>
                  @endforeach
                </div>
              </div>
            @endforeach
          @endif
        </div>
      </div>
      @endforeach
    </div>
    <div class="nav-right">
      @unless(request()->routeIs('dashboard'))
        <a class="nav-dashboard-link" href="{{ route('dashboard') }}">
          <svg width="13" height="13" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><rect x="2" y="2" width="7" height="7" rx="1"/><rect x="11" y="2" width="7" height="7" rx="1"/><rect x="2" y="11" width="7" height="7" rx="1"/><rect x="11" y="11" width="7" height="7" rx="1"/></svg>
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
  document.querySelectorAll('.nav-submenu').forEach(sub=>{
    const trigger=sub.querySelector('.nav-submenu-btn'),links=[...sub.querySelectorAll('.nav-drop-item')];
    trigger.addEventListener('click',()=>{const o=!sub.classList.contains('open');sub.classList.toggle('open',o);trigger.setAttribute('aria-expanded',String(o))});
    trigger.addEventListener('keydown',e=>{if(e.key==='ArrowRight'||e.key==='ArrowDown'){e.preventDefault();sub.classList.add('open');trigger.setAttribute('aria-expanded','true');links[0]?.focus()}});
    links.forEach((link,i)=>link.addEventListener('keydown',e=>{
      if(e.key==='ArrowDown'||e.key==='ArrowUp'){e.preventDefault();links[(i+(e.key==='ArrowDown'?1:-1)+links.length)%links.length]?.focus()}
      if(e.key==='ArrowLeft'||e.key==='Escape'){e.preventDefault();sub.classList.remove('open');trigger.setAttribute('aria-expanded','false');trigger.focus()}
    }));
  });
  document.addEventListener('click',e=>{if(!e.target.closest('.nav-menu')&&!e.target.closest('.nav-submenu')){menus.forEach(m=>{m.classList.remove('open');m.querySelector('.nav-menu-btn').setAttribute('aria-expanded','false')})}});
  document.addEventListener('keydown',e=>{
    if(e.key==='Escape'){menus.forEach(m=>{m.classList.remove('open');m.querySelector('.nav-menu-btn').setAttribute('aria-expanded','false')})}
    if(!e.shiftKey||e.ctrlKey||e.altKey||e.metaKey||e.isComposing||e.repeat)return;
    if(e.target.matches('input,textarea,select,[contenteditable]'))return;
    const link=document.querySelector(`[data-shortcut="${e.key.toUpperCase()}"]`);
    if(link){e.preventDefault();location.href=link.href}
  });
})();
</script>
