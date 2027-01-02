@include('components.theme')
@include('components.design-system')
<style>
/* ===== TOP NAV ===== */
.app-nav{
  position:sticky;top:0;z-index:100;
  background:#fff;
  border-bottom:1px solid var(--line);
  box-shadow:0 1px 6px rgba(31,68,121,0.07);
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
  border-right:1px solid var(--line);
  color:var(--ink);font-weight:800;font-size:13.5px;
  white-space:nowrap;text-decoration:none;flex-shrink:0;
}
.nav-brand .logo{
  display:block;width:auto;height:25px;
}

/* Menu groups */
.nav-menus{display:flex;align-items:stretch;flex:1;overflow:visible;position:relative;z-index:101}
.nav-menu{position:relative;display:flex;align-items:stretch}
.nav-menu-btn{
  display:flex;align-items:center;gap:4px;
  padding:0 12px;border:0;background:transparent;
  color:var(--text);font-size:12px;font-weight:600;cursor:pointer;
  transition:color .12s;white-space:nowrap;
}
.nav-direct{text-decoration:none}
.nav-direct:hover,.nav-direct:focus-visible{background:var(--mist);color:var(--ink);outline:none}
.nav-menu-btn .chevron{font-size:8px;color:var(--faint);transition:transform .15s}
.nav-menu:hover>.nav-menu-btn,
.nav-menu.open>.nav-menu-btn{background:var(--tint);color:var(--strong)}
.nav-menu:hover>.nav-menu-btn .chevron,
.nav-menu.open>.nav-menu-btn .chevron{transform:rotate(180deg)}

/* Dropdown panel */
.nav-dropdown{
  display:none;position:absolute;
  left:0;top:52px;
  min-width:260px;
  background:#fff;
  border:1px solid var(--line);
  border-radius:12px;
  box-shadow:0 8px 32px rgba(31,68,121,0.11);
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
  color:var(--faint);
  border-bottom:1px solid var(--line-soft);
  margin-bottom:2px;
}

/* Dropdown items */
.nav-drop-item{
  display:flex;align-items:center;justify-content:space-between;gap:10px;
  padding:7px 10px;
  border-radius:7px;
  color:var(--text);font-size:12px;font-weight:400;
  text-decoration:none;transition:background .1s;
  white-space:nowrap;
}
.nav-drop-item:hover,.nav-drop-item:focus-visible{
  background:var(--mist);color:var(--ink);outline:none;
}
.nav-drop-shortcut{
  font-size:10px;color:var(--faint);white-space:nowrap;
  background:var(--mist);border-radius:4px;
  padding:1px 6px;font-weight:500;flex-shrink:0;
}
.nav-drop-divider{border:0;border-top:1px solid var(--line-soft);margin:4px 0}

/* Sub-section label (no fly-out, inline) */
.nav-sub-heading{
  padding:8px 10px 4px;
  font-size:9px;font-weight:800;
  text-transform:uppercase;letter-spacing:.8px;
  color:var(--faint);
  margin-top:2px;
}

/* A menu, heading or line with nothing left under it (the role may not open those pages) is not shown. */
.nav-menu:not(:has(.nav-drop-item)),.nav-sub-heading:not(:has(+ .nav-drop-item)),.nav-drop-divider:last-child{display:none}

/* Nav right */
.nav-right{display:flex;align-items:center;gap:8px;margin-left:auto;padding-left:12px;flex-shrink:0}
.nav-dashboard-link{
  display:flex;align-items:center;gap:5px;
  padding:6px 12px;border:1px solid var(--line);
  border-radius:7px;font-size:12px;font-weight:600;color:var(--text);
  transition:all .12s;
}
.nav-dashboard-link:hover{background:var(--mist);border-color:var(--line-strong);color:var(--ink)}
.nav-user{max-width:160px;overflow:hidden;color:var(--strong);font-size:13.5px;font-weight:800;text-overflow:ellipsis;white-space:nowrap}
.nav-right form{margin:0}
.nav-right button.nav-dashboard-link{background:#fff;font-family:inherit;cursor:pointer;white-space:nowrap}
.nav-right .nav-dashboard-link{white-space:nowrap}
.nav-right button.nav-logout{color:#dc2626}
.nav-right button.nav-logout:hover{border-color:#fca5a5;background:#fef2f2;color:#b91c1c}
.nav-drop-item.active{background:var(--mist);color:var(--ink);font-weight:600}

@media(max-width:1240px){.nav-user{display:none}}
@media(max-width:900px){
  .nav-menu-btn{padding:0 8px;font-size:11.5px}
}
/* Small screens: logo and account buttons on the first row, the menus wrap below them. */
@media(max-width:1000px){
  .app-nav-inner{flex-wrap:wrap;height:auto;padding:0 10px}
  .nav-brand{height:46px;margin-right:auto;border-right:0}
  .nav-right{order:1}
  .nav-menus{order:2;flex:1 0 100%;flex-wrap:wrap;border-top:1px solid var(--line-soft)}
  .nav-menu{position:static}
  .nav-menu-btn{height:38px}
  .nav-dropdown{top:100%;left:0;right:0;min-width:0;max-width:420px;max-height:calc(100vh - 150px)}
}
/* Popups (dialogs) always open in the middle of the screen; the design-system reset removes the browser's own centring. */
dialog:modal{position:fixed;inset:0;margin:auto!important;height:fit-content;max-height:calc(100vh - 32px);overflow:auto}
/* Names, vouchers and accounts in reports that open their ledger or saved entry. */
.r-link{color:var(--strong);font-weight:600;text-decoration:underline;text-decoration-color:var(--accent);text-underline-offset:2px}
.r-link:hover{color:var(--ink);text-decoration-color:currentColor}
.r-link:focus-visible{outline:2px solid var(--accent);outline-offset:2px;border-radius:2px}
@media print{.r-link{color:inherit;font-weight:inherit;text-decoration:none}}
</style>

@php
  $navUser = auth()->user();
  $accessPage = request()->attributes->get('access_page');
  $pageRights = collect(config('access.actions'))->map(fn ($label, $action) => $navUser->is_owner || ($accessPage && $navUser->hasAccess($accessPage, $action)));
  $closedPages = $navUser->is_owner ? collect() : collect(config('access.groups'))->collapse()->keys()->reject(fn ($page) => $navUser->hasAccess($page))->values();
@endphp
{{-- What this user may do on this page. The server checks it again on every request (CheckPageAccess). --}}
<script>window.fmAccess=Object.freeze({{ Js::from([...$pageRights, 'closedPages' => $closedPages]) }});</script>
<style>
@unless($pageRights['delete'])#delete-button,#cash-delete,.delete-entry,.purchase-delete,.contract-delete,.cash-remove{display:none!important}@endunless
@unless($pageRights['print']).print-entry,.purchase-print,[data-print-record]{display:none!important}
@media print{body{display:none!important}}@endunless
.fm-no-form #entry-form,.fm-no-form #cash-form,.fm-no-form #party-form{display:none!important}
.fm-access-note{margin:0;padding:14px 18px;color:var(--text);font-size:13px}
.fm-access-note[hidden]{display:none}
a.fm-closed-link{color:inherit!important;text-decoration:none!important;cursor:default}
</style>
@php($demo = app(App\Demo\DemoSite::class))
@if($demo->isOn())
<style>
.demo-strip{padding:7px 16px;background:var(--soft);color:var(--ink);font-size:12.5px;line-height:1.45;text-align:center}
@media print{.demo-strip{display:none!important}}
</style>
<div class="demo-strip" role="note"><strong>Demo</strong> · Sample data only. What you enter shows only in this browser and is deleted on {{ $demo->endsAt()->format('d/m/Y') }}.</div>
@endif
<nav class="app-nav" aria-label="Main navigation">
  <div class="app-nav-inner">
    <a class="nav-brand" href="{{ route('dashboard') }}" aria-label="Home">
      <img class="logo" src="{{ asset('logo.svg') }}?v={{ filemtime(public_path('logo.svg')) }}" alt="QYH">
    </a>

    @php($reportSlugs = ['income-statement','balance-sheet','asset-management','chart-of-accounts','account-index','trial-balance','ledger-summary','selected-ledger','selected-ledger-cash-flow','expense-ledger','day-book','stock-report','not-lifted-dos-setup','stock-not-lifted','daily-sale-paper','purchase-paper','invoice-report','cash-payment-report','cash-receipt-report','recovery-report','total-receivable','total-payable','monthly-brokerage'])

    <div class="nav-menus" role="menubar">

      {{-- ACCOUNTS --}}
      <div class="nav-menu" role="none">
        <button class="nav-menu-btn" type="button" aria-haspopup="true" aria-expanded="false" role="menuitem">
          ACCOUNTS<span class="chevron" aria-hidden="true">&#9662;</span>
        </button>
        <div class="nav-dropdown" role="menu">
          <div class="nav-drop-heading">Accounts</div>
          @foreach([
            ['Cash Payment','cash-payment'],
            ['Cash Receipt','cash-receipt'],
            ['Journal Voucher','journal-voucher'],
          ] as [$item,$slug])
          <x-nav-item :href="route('business.page',$slug)" :shortcut="$slug">{{ $item }}</x-nav-item>
          @endforeach
          <x-nav-item :href="route('cash-reconciliation.index')" shortcut="cash-reconciliation">Cash Reconciliation</x-nav-item>
          <div class="nav-sub-heading">Year-end Statements</div>
          @foreach([
            ['Trading A/C','trading'],
            ['Profit & Loss A/C','profit-loss'],
            ['Business Expenses','business-expenses'],
            ['Home Expense Statement','home-expenses'],
            ['Partners Distribution','partners-distribution'],
            ['Balance Sheet','balance-sheet'],
          ] as [$item,$statement])
            <x-nav-item :href="route('year-end.index',['statement'=>$statement])" :shortcut="'year-end:'.$statement">{{ $item }}</x-nav-item>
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
            ['Purchase Contract','purchase-contract'],
            ['Purchase Voucher','purchase-voucher'],
          ] as [$item,$slug])
          <x-nav-item :href="route('business.page',$slug)" :shortcut="$slug">{{ $item }}</x-nav-item>
          @endforeach
        </div>
      </div>

      {{-- EXPENSES --}}
      <div class="nav-menu" role="none">
        <button class="nav-menu-btn" type="button" aria-haspopup="true" aria-expanded="false" role="menuitem">
          EXPENSE<span class="chevron" aria-hidden="true">&#9662;</span>
        </button>
        <div class="nav-dropdown" role="menu">
          <div class="nav-drop-heading">Enter Expense</div>
          <x-nav-item :href="route('business.page', 'business-expenses')" shortcut="business-expenses">Business Expense</x-nav-item>
          <x-nav-item :href="route('business.page', 'home-expenses')" shortcut="home-expenses">Home Expenses</x-nav-item>
          <hr class="nav-drop-divider">
          <x-nav-item :href="route('accounts.report', 'expense-ledger')" shortcut="expense-ledger">Expense Ledger</x-nav-item>
        </div>
      </div>

      @if($navUser->hasAccess('parties'))
      <a class="nav-menu-btn nav-direct" role="menuitem" href="{{ route('parties.index') }}" data-shortcut="{{ config('business.shortcuts')['parties'] }}">ADD PARTY <span class="nav-drop-shortcut">Alt+{{ config('business.shortcuts')['parties'] }}</span></a>
      @endif

      {{-- SALE --}}
      <div class="nav-menu" role="none">
        <button class="nav-menu-btn" type="button" aria-haspopup="true" aria-expanded="false" role="menuitem">
          SALE<span class="chevron" aria-hidden="true">&#9662;</span>
        </button>
        <div class="nav-dropdown" role="menu">
          <div class="nav-drop-heading">Sale</div>
          @foreach([
            ['Sale Contract','sale-contract'],
            ['Sale Voucher / D.O.','sale-voucher'],
          ] as [$item,$slug])
          <x-nav-item :href="route('business.page',$slug)" :shortcut="$slug">{{ $item }}</x-nav-item>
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
          <x-nav-item :href="route('accounts.report','stock-report')" shortcut="stock-report">Stock Report</x-nav-item>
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
            ['Income Statement','income-statement'],
            ['Balance Sheet','balance-sheet'],
            ['Asset Management','asset-management'],
            ['Chart of A/C','chart-of-accounts'],
            ['Index','account-index'],
            ['Trial Balance','trial-balance'],
            ['Ledger Summary','ledger-summary'],
            ['Main Ledger','selected-ledger'],
            ['Main Ledger (Cash Flow)','selected-ledger-cash-flow'],
            ['Day Book','day-book'],
          ] as [$item,$slug])
          <x-nav-item :href="route('accounts.report',$slug)" :shortcut="$slug">{{ $item }}</x-nav-item>
          @if($slug==='chart-of-accounts')
          <x-nav-item :href="route('yarn-qualities.index')" shortcut="yarn-qualities">Yarn Quality / SKU</x-nav-item>
          @endif
          @endforeach

          <x-nav-item :href="route('year-end.index')" shortcut="year-end:profit-loss">Year-end Profit &amp; Loss</x-nav-item>
          <hr class="nav-drop-divider">
          <div class="nav-sub-heading">Cash</div>
          <x-nav-item :href="route('accounts.report','cash-payment-report')" shortcut="cash-payment-report">Cash Payment Report</x-nav-item>
          <x-nav-item :href="route('accounts.report','cash-receipt-report')" shortcut="cash-receipt-report">Cash Receipt Report</x-nav-item>

          <div class="nav-sub-heading">Recovery</div>
          <x-nav-item :href="route('accounts.report','recovery-report')" shortcut="recovery-report">Recovery Report</x-nav-item>
          <x-nav-item :href="route('accounts.report','total-receivable')" shortcut="total-receivable">Total Receivable</x-nav-item>
          <x-nav-item :href="route('accounts.report','total-payable')" shortcut="total-payable">Total Payable</x-nav-item>

          <div class="nav-sub-heading">Brokerage</div>
          <x-nav-item :href="route('accounts.report','monthly-brokerage')" shortcut="monthly-brokerage">Monthly Brokerage</x-nav-item>

          <div class="nav-sub-heading">Sales</div>
          <x-nav-item :href="route('accounts.report','daily-sale-paper')" shortcut="daily-sale-paper">Daily Sale Paper</x-nav-item>

          <div class="nav-sub-heading">Purchase</div>
          <x-nav-item :href="route('accounts.report','purchase-paper')" shortcut="purchase-paper">Purchase Paper</x-nav-item>

          <div class="nav-sub-heading">Stock</div>
          <x-nav-item :href="route('accounts.report','stock-report')" shortcut="stock-report">Stock Report</x-nav-item>
          <x-nav-item :href="route('accounts.report','not-lifted-dos-setup')" shortcut="not-lifted-dos-setup">Not Lifted D.O's (Set)</x-nav-item>
          <x-nav-item :href="route('accounts.report','stock-not-lifted')" shortcut="stock-not-lifted">Stock Not Lifted</x-nav-item>

          <div class="nav-sub-heading">Invoices</div>
          <x-nav-item :href="route('accounts.report','invoice-report')" shortcut="invoice-report">Invoice Report</x-nav-item>
        </div>
      </div>

      {{-- Not listed in a menu, but their shortcuts still open them. --}}
      @foreach(['cash-detail'=>'Cash Detail','capital-tracking'=>'Capital Tracking','searching-program'=>'Search Entries'] as $slug => $item)
      @if($navUser->hasAccess($slug))<a hidden href="{{ route('business.page',$slug) }}" data-shortcut="{{ config('business.shortcuts')[$slug] }}">{{ $item }}</a>@endif
      @endforeach
    </div>{{-- end nav-menus --}}

    <div class="nav-right">
      @unless(request()->routeIs('dashboard') || ! $navUser->hasAccess('dashboard'))
        <a class="nav-dashboard-link" href="{{ route('dashboard') }}">
          <svg width="12" height="12" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><rect x="2" y="2" width="7" height="7" rx="1"/><rect x="11" y="2" width="7" height="7" rx="1"/><rect x="2" y="11" width="7" height="7" rx="1"/><rect x="11" y="11" width="7" height="7" rx="1"/></svg>
          Dashboard
        </a>
      @endunless
      @if($navUser->is_owner && ! request()->routeIs('users.index'))
        <a class="nav-dashboard-link" href="{{ route('users.index') }}">Users &amp; Roles</a>
      @endif
      <span class="nav-user" title="{{ $navUser->name }} · {{ $navUser->email }} · {{ $navUser->is_owner ? 'Owner' : $navUser->role?->name }}">{{ $navUser->name }}</span>
      @unless($demo->isOn())<form method="post" action="{{ route('logout') }}">@csrf<button class="nav-dashboard-link nav-logout" type="submit">Log out</button></form>@endunless
    </div>
  </div>
</nav>

@include('components.form-standard')
@include('components.theme-finish')
@include('components.page-toolbar')
<script src="{{ asset('js/page-access.js') }}?v={{ filemtime(public_path('js/page-access.js')) }}" defer></script>
<script src="{{ asset('js/searchable-select.js') }}?v={{ filemtime(public_path('js/searchable-select.js')) }}"></script>

<script>
// F7 / F8 for every page. On a MacBook the top row is media keys (F7 = rewind, F8 = play), so
// macOS keeps those presses unless fn is held. Option+Shift+7 / Option+Shift+8 (Alt+Shift+7/8 on
// Windows) do the same job without fn. e.code is used because Option changes e.key on a Mac.
window.fmKeys=(()=>{
  const isMac=/mac/i.test(navigator.userAgentData?.platform||navigator.platform||navigator.userAgent);
  const combo=(e,digit)=>e.altKey&&e.shiftKey&&!e.ctrlKey&&!e.metaKey&&e.code===`Digit${digit}`;
  return {
    isMac,
    isClear:e=>e.key==='F7'||combo(e,7),
    isHistory:e=>e.key==='F8'||combo(e,8),
    clearLabel:isMac?'<kbd>⌥⇧7</kbd> (or <kbd>fn F7</kbd>)':'<kbd>F7</kbd> (or <kbd>Alt+Shift+7</kbd>)',
    historyLabel:isMac?'<kbd>⌥⇧8</kbd> (or <kbd>fn F8</kbd>)':'<kbd>F8</kbd> (or <kbd>Alt+Shift+8</kbd>)',
  };
})();
// Remembers everything about an entry form and can put it back exactly: used by the F8 viewer and by Undo / Redo.
// Pages describe their extra state (open record, payment lines) with window.entryPage.getState / setState / refresh.
window.fmFormState=(form,saveButton,deleteButton)=>{
  const page=()=>window.entryPage||{};
  return {
    capture:()=>({
      fields:[...form.elements].map(element=>({element,value:element.value,checked:element.checked,readOnly:element.readOnly,disabled:element.disabled})),
      action:form.getAttribute('action'),
      saveText:saveButton?.textContent,
      deleteHidden:deleteButton?.hidden,
      dirty:form.dataset.dirty,
      state:page().getState?.(),
      focused:document.activeElement,
    }),
    restore(snapshot){
      // Page state first: it may add options or lines that the values below need.
      page().beforeRestore?.(snapshot.state);
      for(const {element,value,checked,readOnly,disabled} of snapshot.fields){
        if(element.type==='checkbox'||element.type==='radio')element.checked=checked;
        else if(element.type!=='file')element.value=value;
        if('readOnly' in element)element.readOnly=readOnly;
        element.disabled=disabled;
        element.setCustomValidity?.('');
      }
      form.setAttribute('action',snapshot.action);
      if(saveButton&&snapshot.saveText!==undefined)saveButton.textContent=snapshot.saveText;
      if(deleteButton&&snapshot.deleteHidden!==undefined)deleteButton.hidden=snapshot.deleteHidden;
      form.dataset.dirty=snapshot.dirty??'false';
      page().setState?.(snapshot.state);
      page().refresh?.();
    },
  };
};
// One rule for Enter on every form: go to the next field, and save from the last one.
// Description, narration, notes and remarks follow it too; Shift+Enter starts a new line there.
window.fmEnterMoves=(event,field=event.target)=>{
  if(event.key!=='Enter'||event.isComposing)return;
  const form=field.form;
  if(!form||(field instanceof HTMLTextAreaElement&&event.shiftKey))return;
  event.preventDefault();
  if(!form.classList.contains('eh-viewing'))window.fmFocusNext(field);
};
window.fmFocusNext=field=>{
  const next=[...field.form.elements].find(element=>
    element.matches('input:not([type=hidden],[type=submit],[type=button],.ss-input),select,textarea')
    &&!element.disabled&&!element.readOnly&&element.getClientRects().length
    &&field.compareDocumentPosition(element)&Node.DOCUMENT_POSITION_FOLLOWING);
  next?next.focus():field.form.requestSubmit();
};
document.addEventListener('keydown',event=>{
  if(event.defaultPrevented||!event.target.matches?.('input:not([type=search],[type=submit],[type=button]),select,textarea'))return;
  window.fmEnterMoves(event);
});
// Browsers that cannot size a text box to its content by themselves.
if(!CSS.supports('field-sizing','content')){
  const grow=event=>{const box=event.target;if(box.matches?.('textarea.fm-grow')){box.style.height='auto';box.style.height=`${box.scrollHeight+2}px`}};
  document.addEventListener('input',grow);document.addEventListener('focusin',grow);
}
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
    // Physical letter key: on a Mac, Option+W types "∑", so e.key cannot be used.
    if(/^Key[A-Z]$/.test(e.code||''))return e.code.slice(3);
    const sign={Comma:',',Period:'.',Slash:'/',Semicolon:';',BracketLeft:'[',BracketRight:']',Minus:'-',Equal:'='}[e.code];
    if(sign)return sign;
    return e.key.length===1?e.key.toUpperCase():'';
  };
  document.addEventListener('keydown',e=>{
    if(e.key==='Escape'){menus.forEach(m=>{m.classList.remove('open');m.querySelector('.nav-menu-btn').setAttribute('aria-expanded','false')})}
    if(!e.altKey||e.ctrlKey||e.shiftKey||e.metaKey||e.isComposing||e.repeat)return;
    // Works while the cursor is in a field too. A popup that is open keeps the page.
    if(document.querySelector('dialog[open]'))return;
    const key=shortcutKey(e);
    if(!key)return;
    const link=[...document.querySelectorAll('[data-shortcut]')].find(item=>item.dataset.shortcut.toUpperCase()===key);
    if(!link)return;
    e.preventDefault();
    const dirty=[...document.querySelectorAll('form[data-dirty="true"]')].some(form=>form.isConnected);
    if(dirty&&!window.confirm('Discard unsaved changes and open another page?'))return;
    location.href=link.href;
  });

  // Scrolling the mouse wheel over a focused number field must never change its value.
  document.addEventListener('wheel',e=>{
    const field=e.target;
    if(field instanceof HTMLInputElement&&field.type==='number'&&document.activeElement===field)field.blur();
  },{capture:true,passive:true});

  // Without a limit the browser lets a date have a six-digit year. Every date box takes four
  // digits, and a year outside 2000-2099 (an extra digit typed by mistake) is not saved.
  document.addEventListener('DOMContentLoaded',()=>{
    document.querySelectorAll('input[type="date"]').forEach(field=>{field.min=field.min||'2000-01-01';field.max=field.max||'2099-12-31'});
  });

  // Money fields (data-money): at most two decimals. Bag fields (data-whole-number): whole numbers only.
  // Delegated, so rows added later (voucher lines) follow the same rules.
  document.addEventListener('keydown',e=>{
    const field=e.target;
    if(!(field instanceof HTMLInputElement))return;
    if(field.matches('[data-whole-number]')&&['.',',','e','E','+','-'].includes(e.key))e.preventDefault();
    if(field.matches('[data-money]')&&['e','E','+','-'].includes(e.key))e.preventDefault();
  },true);
  document.addEventListener('input',e=>{
    const field=e.target;
    if(!(field instanceof HTMLInputElement))return;
    if(field.matches('[data-whole-number]')&&field.value!==''&&!/^\d+$/.test(field.value)){
      field.value=String(Math.trunc(Math.abs(Number(field.value)))||'');
    }
    if(field.matches('[data-money]')){
      const match=/^(\d*)[.,](\d{3,})$/.exec(field.value);
      if(match)field.value=`${match[1]}.${match[2].slice(0,2)}`;
    }
  },true);
  document.addEventListener('paste',e=>{
    const field=e.target;
    if(!(field instanceof HTMLInputElement)||!field.matches('[data-whole-number]'))return;
    const text=(e.clipboardData||window.clipboardData).getData('text');
    if(!/^\d+$/.test(text.trim())){e.preventDefault();const digits=text.replace(/\D/g,'');if(digits)document.execCommand('insertText',false,digits)}
  },true);
})();
</script>
