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
.nav-direct{text-decoration:none}
.nav-direct:hover,.nav-direct:focus-visible{background:#f1f5f9;color:#0a0f1a;outline:none}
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
/* Popups (dialogs) always open in the middle of the screen; the design-system reset removes the browser's own centring. */
dialog:modal{position:fixed;inset:0;margin:auto!important;height:fit-content;max-height:calc(100vh - 32px);overflow:auto}
/* Names, vouchers and accounts in reports that open their ledger or saved entry. */
.r-link{color:#0e7490;font-weight:600;text-decoration:underline;text-decoration-color:#9bd3dd;text-underline-offset:2px}
.r-link:hover{color:#0a0f1a;text-decoration-color:currentColor}
.r-link:focus-visible{outline:2px solid #00C9C0;outline-offset:2px;border-radius:2px}
@media print{.r-link{color:inherit;font-weight:inherit;text-decoration:none}}
</style>

<nav class="app-nav" aria-label="Main navigation">
  <div class="app-nav-inner">
    <a class="nav-brand" href="{{ route('dashboard') }}" aria-label="Home">
      <div class="logo" aria-hidden="true">FM</div>
      <span>Fin Manager</span>
    </a>

    @php($reportSlugs = ['income-statement','balance-sheet','asset-management','chart-of-accounts','account-index','trial-balance','ledger-summary','selected-ledger','selected-ledger-cash-flow','expense-ledger','day-book','stock-report','not-lifted-dos-setup','stock-not-lifted','daily-sale-paper','purchase-paper','cash-payment-report','cash-receipt-report','recovery-report','monthly-brokerage'])

    <div class="nav-menus" role="menubar">

      {{-- ACCOUNTS --}}
      <div class="nav-menu" role="none">
        <button class="nav-menu-btn" type="button" aria-haspopup="true" aria-expanded="false" role="menuitem">
          ACCOUNTS<span class="chevron" aria-hidden="true">&#9662;</span>
        </button>
        <div class="nav-dropdown" role="menu">
          <div class="nav-drop-heading">Accounts</div>
          @foreach([
            ['Cash Payment','5','cash-payment'],
            ['Cash Receipt','6','cash-receipt'],
            ['Journal Voucher','7','journal-voucher'],
          ] as [$item,$key,$slug])
          <a class="nav-drop-item" role="menuitem"
             href="{{ route('business.page',$slug) }}"
             @if($key) data-shortcut="{{ $key }}" @endif>
            <span>{{ $item }}</span>
            @if($key)<span class="nav-drop-shortcut">Alt+{{ $key }}</span>@endif
          </a>
          @endforeach
          <div class="nav-sub-heading">Year-end Statements</div>
          @foreach([
            ['Trading A/C','trading'],
            ['Profit & Loss A/C','profit-loss'],
            ['Business Expenses','business-expenses'],
            ['Home Expense Statement','home-expenses'],
            ['Partners Distribution','partners-distribution'],
            ['Balance Sheet','balance-sheet'],
          ] as [$item,$statement])
            <a class="nav-drop-item" role="menuitem" href="{{ route('year-end.index',['statement'=>$statement]) }}"><span>{{ $item }}</span></a>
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

      {{-- EXPENSES --}}
      <div class="nav-menu" role="none">
        <button class="nav-menu-btn" type="button" aria-haspopup="true" aria-expanded="false" role="menuitem">
          EXPENSE<span class="chevron" aria-hidden="true">&#9662;</span>
        </button>
        <div class="nav-dropdown" role="menu">
          <div class="nav-drop-heading">Enter Expense</div>
          <a class="nav-drop-item" role="menuitem" href="{{ route('business.page', ['page' => 'cash-detail', 'entry_type' => 'Expense']) }}"><span>Business Expense</span></a>
          <a class="nav-drop-item" role="menuitem" href="{{ route('business.page', 'home-expenses') }}" data-shortcut="4"><span>Home Expenses</span><span class="nav-drop-shortcut">Alt+4</span></a>
          <hr class="nav-drop-divider">
          <a class="nav-drop-item" role="menuitem" href="{{ route('accounts.report', 'expense-ledger') }}"><span>Expense Ledger</span></a>
        </div>
      </div>

      <a class="nav-menu-btn nav-direct" role="menuitem" href="{{ route('parties.index') }}" data-shortcut="1">ADD PARTY <span class="nav-drop-shortcut">Alt+1</span></a>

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
          <a class="nav-drop-item" role="menuitem" href="{{ route('accounts.report','stock-report') }}" data-shortcut="Z">
            <span>Stock Report</span><span class="nav-drop-shortcut">Alt+Z</span>
          </a>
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
            ['Main Ledger','D','selected-ledger'],
            ['Main Ledger (Cash Flow)','F','selected-ledger-cash-flow'],
            ['Day Book','G','day-book'],
          ] as [$item,$key,$slug])
          <a class="nav-drop-item" role="menuitem"
             href="{{ route('accounts.report',$slug) }}"
             @if($key) data-shortcut="{{ $key }}" @endif>
            <span>{{ $item }}</span>
            @if($key)<span class="nav-drop-shortcut">Alt+{{ $key }}</span>@endif
          </a>
          @if($slug==='chart-of-accounts')
          <a class="nav-drop-item" role="menuitem" href="{{ route('yarn-qualities.index') }}"><span>Yarn Quality / SKU</span></a>
          @endif
          @endforeach

          <a class="nav-drop-item" role="menuitem" href="{{ route('year-end.index') }}"><span>Year-end Profit &amp; Loss</span></a>
          <hr class="nav-drop-divider">
          <div class="nav-sub-heading">Cash</div>
          <a class="nav-drop-item" role="menuitem" href="{{ route('accounts.report','cash-payment-report') }}"><span>Cash Payment Report</span></a>
          <a class="nav-drop-item" role="menuitem" href="{{ route('accounts.report','cash-receipt-report') }}"><span>Cash Receipt Report</span></a>

          <div class="nav-sub-heading">Recovery</div>
          <a class="nav-drop-item" role="menuitem" href="{{ route('accounts.report','recovery-report') }}" data-shortcut="H"><span>Recovery Report</span><span class="nav-drop-shortcut">Alt+H</span></a>

          <div class="nav-sub-heading">Brokerage</div>
          <a class="nav-drop-item" role="menuitem" href="{{ route('accounts.report','monthly-brokerage') }}" data-shortcut="J"><span>Monthly Brokerage</span><span class="nav-drop-shortcut">Alt+J</span></a>

          <div class="nav-sub-heading">Sales</div>
          <a class="nav-drop-item" role="menuitem" href="{{ route('accounts.report','daily-sale-paper') }}" data-shortcut="K"><span>Daily Sale Paper</span><span class="nav-drop-shortcut">Alt+K</span></a>

          <div class="nav-sub-heading">Purchase</div>
          <a class="nav-drop-item" role="menuitem" href="{{ route('accounts.report','purchase-paper') }}" data-shortcut="L"><span>Purchase Paper</span><span class="nav-drop-shortcut">Alt+L</span></a>

          <div class="nav-sub-heading">Stock</div>
          <a class="nav-drop-item" role="menuitem" href="{{ route('accounts.report','stock-report') }}"><span>Stock Report</span></a>
          <a class="nav-drop-item" role="menuitem" href="{{ route('accounts.report','not-lifted-dos-setup') }}" data-shortcut="X"><span>Not Lifted D.O's (Set)</span><span class="nav-drop-shortcut">Alt+X</span></a>
          <a class="nav-drop-item" role="menuitem" href="{{ route('accounts.report','stock-not-lifted') }}" data-shortcut="C"><span>Stock Not Lifted</span><span class="nav-drop-shortcut">Alt+C</span></a>
        </div>
      </div>

      {{-- Not listed in a menu, but Alt+2 and Alt+3 still open them. --}}
      <a hidden href="{{ route('business.page','cash-detail') }}" data-shortcut="2">Cash Detail</a>
      <a hidden href="{{ route('business.page','capital-tracking') }}" data-shortcut="3">Capital Tracking</a>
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

  // Scrolling the mouse wheel over a focused number field must never change its value.
  document.addEventListener('wheel',e=>{
    const field=e.target;
    if(field instanceof HTMLInputElement&&field.type==='number'&&document.activeElement===field)field.blur();
  },{capture:true,passive:true});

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
