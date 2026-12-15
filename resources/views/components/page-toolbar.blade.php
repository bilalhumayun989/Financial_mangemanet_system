@unless(request()->routeIs('dashboard'))
<style>
/* ===== PAGE TOOLBAR ===== */
.page-toolbar{
  background:#fff;
  border-bottom:1px solid #e2e8f0;
  border-top:1px solid #e2e8f0;
  display:flex;align-items:stretch;
  gap:0;position:relative;z-index:50;
  box-shadow:0 1px 4px rgba(0,0,0,.05);
}
.ptb-menu-strip{
  display:flex;align-items:stretch;
  overflow-x:auto;flex-shrink:0;
}
.ptb-menu{position:relative}
.ptb-menu>button{
  height:36px;padding:0 14px;border:0;
  border-right:1px solid #f1f5f9;
  background:transparent;color:#374151;
  font-size:12.5px;font-weight:600;cursor:pointer;
  transition:color .12s,background .12s;white-space:nowrap;
  letter-spacing:.01em;
}
.ptb-menu>button:hover,
.ptb-menu:focus-within>button,
.ptb-menu.open>button{
  background:#EEF2F8;color:#0a0f1a;
}
/* dropdown */
.ptb-pop{
  display:none;position:absolute;left:0;top:36px;
  min-width:180px;padding:5px;
  background:#fff;
  border:1px solid #e2e8f0;
  border-radius:10px;
  box-shadow:0 8px 28px rgba(0,0,0,.10);
  z-index:200;
}
.ptb-menu.open .ptb-pop,
.ptb-menu:focus-within .ptb-pop{display:block}
.ptb-pop button{
  display:block;width:100%;padding:7px 11px;border:0;
  background:transparent;text-align:left;color:#374151;
  font-size:12.5px;font-weight:400;cursor:pointer;
  border-radius:7px;
}
.ptb-pop button:hover,
.ptb-pop button:focus-visible{background:#EEF2F8;color:#0a0f1a;outline:none}
.ptb-pop button:disabled{color:#cbd5e1;cursor:default}

/* icons strip */
.ptb-icons{
  display:flex;align-items:center;gap:1px;
  padding:0 8px;border-left:1px solid #f1f5f9;
}
.ptb-icon{
  width:34px;height:36px;display:grid;place-items:center;
  border:0;background:transparent;color:#64748b;cursor:pointer;
  border-radius:7px;transition:color .12s,background .12s;
}
.ptb-icon:hover,
.ptb-icon:focus-visible{background:#EEF2F8;color:#0a0f1a;outline:none}
.ptb-icon:disabled{opacity:.3;cursor:default}
.ptb-icon svg{
  width:16px;height:16px;fill:none;stroke:currentColor;
  stroke-width:1.6;stroke-linecap:round;stroke-linejoin:round;
}
.ptb-sep{width:1px;height:20px;background:#e2e8f0;margin:0 3px}
</style>
<div class="page-toolbar" role="toolbar" aria-label="Page actions">
  <div class="ptb-menu-strip">
    @foreach(['Action'=>[['Save','save'],['New','new'],['Delete','delete'],['Print','print']],'Edit'=>[['Edit first','edit'],['Delete first','delete-row']],'Query'=>[['Search','search'],['Clear','clear-search']],'Block'=>[['Add line','add-line'],['Remove line','remove-line']],'Record'=>[['First','first'],['Previous','previous'],['Next','next'],['Last','last']],'Field'=>[['Next field','next-field'],['Prev field','previous-field']],'Window'=>[['Dashboard','dashboard'],['Top','top']],'Help'=>[['Keyboard help','help']]] as $menu=>$actions)
    <div class="ptb-menu"><button type="button" aria-haspopup="true" aria-expanded="false">{{ $menu }}</button><div class="ptb-pop" role="menu">@foreach($actions as [$label,$action])<button type="button" role="menuitem" data-tool-action="{{ $action }}">{{ $label }}</button>@endforeach</div></div>
    @endforeach
  </div>
  <div class="ptb-icons" aria-label="Quick actions">
    <button class="ptb-icon" type="button" data-tool-action="save" aria-label="Save" title="Save"><svg viewBox="0 0 20 20"><path d="M3 2.8h11l3 3v11.4H3z"/><path d="M6 2.8v5h8v-5M6 17v-6h8v6"/></svg></button>
    <span class="ptb-sep"></span>
    <button class="ptb-icon" type="button" data-tool-action="new" aria-label="New" title="New"><svg viewBox="0 0 20 20"><path d="M10 3v14M3 10h14"/></svg></button>
    <button class="ptb-icon" type="button" data-tool-action="delete" aria-label="Delete" title="Delete"><svg viewBox="0 0 20 20"><path d="M3 5h14M7 5V3h6v2M5 5l1 12h8l1-12"/></svg></button>
    <span class="ptb-sep"></span>
    <button class="ptb-icon" type="button" data-tool-action="search" aria-label="Search" title="Search"><svg viewBox="0 0 20 20"><circle cx="8.5" cy="8.5" r="5.5"/><path d="m13 13 4 4"/></svg></button>
    <span class="ptb-sep"></span>
    <button class="ptb-icon" type="button" data-tool-action="first" aria-label="First" title="First"><svg viewBox="0 0 20 20"><path d="M4 3v14M16 4l-7 6 7 6"/></svg></button>
    <button class="ptb-icon" type="button" data-tool-action="previous" aria-label="Previous" title="Previous"><svg viewBox="0 0 20 20"><path d="m13 4-7 6 7 6"/></svg></button>
    <button class="ptb-icon" type="button" data-tool-action="next" aria-label="Next" title="Next"><svg viewBox="0 0 20 20"><path d="m7 4 7 6-7 6"/></svg></button>
    <button class="ptb-icon" type="button" data-tool-action="last" aria-label="Last" title="Last"><svg viewBox="0 0 20 20"><path d="M16 3v14M4 4l7 6-7 6"/></svg></button>
    <span class="ptb-sep"></span>
    <button class="ptb-icon" type="button" data-tool-action="print" aria-label="Print" title="Print"><svg viewBox="0 0 20 20"><path d="M5 7V2.8h10V7M5 14H3V8h14v6h-2M5 11h10v6H5z"/></svg></button>
    <button class="ptb-icon" type="button" data-tool-action="help" aria-label="Help" title="Help"><svg viewBox="0 0 20 20"><circle cx="10" cy="10" r="8"/><path d="M7.8 7.5a2.3 2.3 0 1 1 3.8 1.7c-1 .8-1.6 1.1-1.6 2.3M10 14.7h.01"/></svg></button>
  </div>
</div>

<dialog id="page-tool-help" style="max-width:420px;border:1px solid #e2e8f0;padding:28px;border-radius:12px;color:#0a0f1a;box-shadow:0 20px 60px rgba(0,0,0,.18)">
  <h2 style="margin:0 0 12px;font-size:18px;font-weight:800">Keyboard &amp; Toolbar Help</h2>
  <p style="font-size:13px;color:#64748b;margin-bottom:10px">Tab or arrow keys to navigate. Enter to activate. Esc to leave a field or close menus. On entry pages, Enter advances fields and saves from the last field.</p>
  <p style="font-size:13px;color:#64748b">The toolbar provides Save, New, Delete, Search, record navigation, printing, and dashboard access.</p>
  <form method="dialog" style="text-align:right;margin-top:16px"><button style="padding:8px 18px;border:1px solid #e2e8f0;border-radius:7px;background:#0a0f1a;color:#fff;cursor:pointer;font-weight:600">Close</button></form>
</dialog>

<script>
(()=>{
  const toolbar=document.querySelector('.page-toolbar');
  if(!toolbar)return;
  const menus=[...toolbar.querySelectorAll('.ptb-menu')];
  let activeRecord=-1;
  menus.forEach(menu=>{
    const trigger=menu.querySelector(':scope>button');
    trigger.addEventListener('click',()=>{
      const opening=!menu.classList.contains('open');
      menus.forEach(m=>{m.classList.remove('open');m.querySelector(':scope>button').setAttribute('aria-expanded','false')});
      menu.classList.toggle('open',opening);
      trigger.setAttribute('aria-expanded',String(opening));
    });
  });
  const focusFields=()=>[...document.querySelectorAll('main input:not([type=hidden]):not([disabled]),main select:not([disabled]),main textarea:not([disabled]),main button:not([disabled])')].filter(el=>el.offsetParent!==null);
  const records=()=>[...document.querySelectorAll('.edit-entry,.purchase-edit,.cash-edit,.party')];
  function act(action){
    const form=document.querySelector('#entry-form,#cash-form');
    const search=document.querySelector('input[type=search]');
    const add=document.querySelector('#add-cash-line,#add-line,#add-voucher-line');
    const del=document.querySelector('#delete-button,#cash-delete');
    const newButton=document.querySelector('#new-button,#new-voucher-button,#new-purchase,#new-purchase-bottom,#new-contract-bottom,#new-cash-top,#new-cash-bottom');
    const hasRows=records().length>0,hasAnyForm=!!document.querySelector('main form'),hasNew=!!newButton,hasDelete=!!del||!!document.querySelector('.delete-entry,.purchase-delete,.cash-remove,.party'),hasSearch=!!search;
    toolbar.querySelectorAll('[data-tool-action]').forEach(button=>{
      const a=button.dataset.toolAction;
      button.disabled=(a==='save'&&!hasAnyForm)||(a==='new'&&!hasNew&&!hasAnyForm)||((a==='delete'||a==='delete-row')&&!hasDelete)||(a==='edit'&&!hasRows)||(a==='add-line'&&!add)||(a==='remove-line'&&!add)||(a==='clear-search'&&!hasSearch)||(['first','last','previous','next'].includes(a)&&!hasRows)||(a==='next-field'||a==='previous-field')&&!focusFields().length;
    });
  if(action==='save'){if(form)form.requestSubmit();else document.querySelector('main form')?.requestSubmit()}
    if(action==='new'){if(newButton)newButton.click();else document.querySelector('main form[method="get"]')?.reset()}
    if(action==='delete'){if(del&&!del.hidden)del.click();else document.querySelector('.delete-entry,.purchase-delete,.cash-remove')?.click()}
    if(action==='delete-row'){del&&!del.hidden?del.click():document.querySelector('.delete-entry,.purchase-delete,.cash-remove,.party')?.click()}
    if(action==='edit')records()[0]?.click();
    if(action==='print')window.print();
    if(action==='search'){if(search){search.focus();search.scrollIntoView({block:'center',behavior:'smooth'})}else document.querySelector('main input:not([type=hidden]),main select')?.focus()}
    if(action==='clear-search'&&search){search.value='';search.form?.requestSubmit()}
    if(action==='add-line')add?add.click():document.querySelector('main form input:not([type=hidden]),main form select')?.focus();
    if(action==='remove-line')document.activeElement?.closest('tr')?.querySelector('.remove-row')?.click();
    if(['first','last','previous','next'].includes(action)){const rows=records();if(!rows.length)return;const index=action==='first'?0:action==='last'?rows.length-1:Math.max(0,Math.min(rows.length-1,(activeRecord<0?(action==='previous'?rows.length:0):activeRecord)+(action==='next'?1:-1)));activeRecord=index;rows[index]?.click()}
    if(action==='next-field'||action==='previous-field'){const fields=focusFields(),current=fields.indexOf(document.activeElement),delta=action==='next-field'?1:-1;fields[Math.max(0,Math.min(fields.length-1,(current<0?0:current)+delta))]?.focus()}
    if(action==='dashboard')location.href='{{ route('dashboard') }}';
    if(action==='top')window.scrollTo({top:0,behavior:'smooth'});
    if(action==='help')document.getElementById('page-tool-help')?.showModal();
    menus.forEach(m=>{m.classList.remove('open');m.querySelector(':scope>button').setAttribute('aria-expanded','false')});
  }
  document.addEventListener('click',event=>{const row=event.target.closest('.edit-entry,.purchase-edit,.cash-edit');if(row)activeRecord=records().indexOf(row)});
  toolbar.addEventListener('click',event=>{const button=event.target.closest('[data-tool-action]');if(button)act(button.dataset.toolAction)});
  document.addEventListener('keydown',event=>{if(event.key==='Escape')menus.forEach(m=>{m.classList.remove('open');m.querySelector(':scope>button').setAttribute('aria-expanded','false')})});
})();
</script>
@endunless
