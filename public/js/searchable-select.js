/*
 * Searchable dropdowns for the whole app.
 *
 * Every <select> becomes a type-to-search box: typing filters the options in a list below,
 * ↑/↓ moves, Enter or click picks, Enter then moves to the next field. The original <select>
 * stays in the page (visually hidden) and keeps the real value, so page scripts, form
 * submission, validation, Edit/F8 loading and Enter navigation all keep working.
 *
 * Opt out with <select data-native-select>. Selects with `multiple` or a `size` are skipped.
 */
(()=>{
  const SKIP='[data-native-select],[multiple],[size]:not([size="0"]):not([size="1"])';
  const MAX_RESULTS=200;
  const valueProp=Object.getOwnPropertyDescriptor(HTMLSelectElement.prototype,'value');
  const indexProp=Object.getOwnPropertyDescriptor(HTMLSelectElement.prototype,'selectedIndex');
  const normalize=value=>String(value??'').toLowerCase().replace(/[^a-z0-9]+/g,' ').trim();

  const style=document.createElement('style');
  style.textContent=`
    select.ss-source{position:absolute!important;left:0;bottom:0;width:1px!important;height:1px!important;min-width:0!important;opacity:0!important;pointer-events:none!important;padding:0!important;border:0!important}
    input.ss-input{cursor:text;padding-right:28px!important;background-image:url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='10' height='6' viewBox='0 0 10 6'%3E%3Cpath d='M1 1l4 4 4-4' fill='none' stroke='%2364748b' stroke-width='1.6' stroke-linecap='round'/%3E%3C/svg%3E")!important;background-repeat:no-repeat!important;background-position:right 10px center!important}
    input.ss-input:disabled{cursor:default}
    .ss-menu{position:fixed;z-index:2000;max-height:260px;overflow-y:auto;padding:5px;border:1px solid var(--line-strong);border-radius:8px;background:#fff;box-shadow:0 10px 28px rgba(31,68,121,.18);font:12.5px Inter,Arial,sans-serif}
    .ss-menu[hidden]{display:none!important}
    .ss-option{display:block;width:100%;padding:8px 10px;border:0;border-radius:6px;background:#fff;color:var(--ink);text-align:left;font:inherit;cursor:pointer;white-space:normal}
    .ss-option:hover,.ss-option.active{background:var(--tint);color:var(--strong)}
    .ss-option.current{font-weight:700}
    .ss-option.placeholder{color:var(--muted);font-style:italic}
    .ss-empty{padding:10px;color:var(--faint);text-align:center}
    @media print{input.ss-input{background-image:none!important}.ss-menu{display:none!important}}
  `;
  document.head.append(style);

  function score(text,query){
    const normalized=normalize(text);
    if(!query)return 1;
    if(normalized===query)return 100;
    if(normalized.startsWith(query))return 90;
    const words=normalized.split(' ');
    if(words.some(word=>word.startsWith(query)))return 80;
    if(normalized.includes(query))return 70;
    return query.split(' ').every(part=>words.some(word=>word.startsWith(part)))?60:0;
  }

  function enhance(select){
    if(select.dataset.ssReady||select.matches(SKIP))return;
    select.dataset.ssReady='1';

    const input=document.createElement('input');
    input.type='text';
    // Copy only styling classes (…-input / …-select, and "fi" of Users & Roles). Classes that page scripts use to find
    // fields (e.g. "payment-method", "cash-focus") must stay on the real select only.
    const styleClasses=[...select.classList]
      .filter(name=>/(^|-)(input|select)$|^fi$/.test(name))
      .map(name=>name==='bp-select'?'bp-input':name);
    input.className=[...styleClasses,'ss-input'].join(' ');
    input.autocomplete='off';
    input.spellcheck=false;
    input.setAttribute('role','combobox');
    input.setAttribute('aria-autocomplete','list');
    input.setAttribute('aria-expanded','false');
    if(select.id)input.id=`${select.id}-search`;
    const label=select.getAttribute('aria-label')||select.labels?.[0]?.textContent.replace(/\*/g,'').trim()||'';
    if(label)input.setAttribute('aria-label',label);
    for(const attribute of ['style','title'])if(select.hasAttribute(attribute))input.setAttribute(attribute,select.getAttribute(attribute));

    const parent=select.parentElement;
    if(getComputedStyle(parent).position==='static')parent.style.position='relative';
    select.after(input);
    select.classList.add('ss-source');
    select.tabIndex=-1;

    const menu=document.createElement('div');
    menu.className='ss-menu';
    menu.hidden=true;
    menu.setAttribute('role','listbox');
    (select.closest('dialog')||document.body).append(menu);

    let matches=[],highlight=-1,typed=false,syncing=false;
    const placeholderOption=()=>[...select.options].find(option=>option.value==='');
    const currentOption=()=>select.options[indexProp.get.call(select)];
    const textOf=option=>option&&option.value!==''?option.textContent.trim():'';

    function sync(){
      if(syncing)return;
      if(!(typed&&document.activeElement===input))input.value=textOf(currentOption());
      input.placeholder=placeholderOption()?.textContent.trim()||'Type to search';
      input.disabled=select.disabled;
      input.required=select.required;
    }
    Object.defineProperty(select,'value',{configurable:true,get(){return valueProp.get.call(select)},set(value){valueProp.set.call(select,value);sync()}});
    Object.defineProperty(select,'selectedIndex',{configurable:true,get(){return indexProp.get.call(select)},set(value){indexProp.set.call(select,value);sync()}});
    new MutationObserver(sync).observe(select,{childList:true,subtree:true,attributes:true,attributeFilter:['disabled','required','selected']});
    select.addEventListener('change',sync);
    select.form?.addEventListener('reset',()=>setTimeout(sync));
    select.addEventListener('focus',()=>input.focus());

    function position(){
      if(menu.hidden)return;
      const box=input.getBoundingClientRect();
      const width=Math.max(box.width,220);
      menu.style.width=`${width}px`;
      menu.style.left=`${Math.max(8,Math.min(box.left,window.innerWidth-width-8))}px`;
      const below=window.innerHeight-box.bottom;
      if(below<200&&box.top>below){menu.style.top='';menu.style.bottom=`${window.innerHeight-box.top+4}px`}
      else{menu.style.bottom='';menu.style.top=`${box.bottom+4}px`}
    }
    function close(){menu.hidden=true;input.setAttribute('aria-expanded','false');highlight=-1}
    function render(){
      if(input.disabled||input.readOnly)return;
      const query=typed?normalize(input.value):'';
      const options=[...select.options].filter(option=>!option.disabled&&!option.hidden);
      matches=options
        .map((option,index)=>({option,index,score:option.value===''?(query?0:1000):score(option.textContent,query)}))
        .filter(result=>result.score>0)
        .sort((a,b)=>query?(b.score-a.score||a.index-b.index):a.index-b.index)
        .slice(0,MAX_RESULTS)
        .map(result=>result.option);
      const current=currentOption();
      menu.replaceChildren();
      if(!matches.length){
        const empty=document.createElement('div');empty.className='ss-empty';empty.textContent='No match';menu.append(empty);
      }
      matches.forEach((option,i)=>{
        const button=document.createElement('button');
        button.type='button';button.tabIndex=-1;button.className='ss-option';
        if(option.value==='')button.classList.add('placeholder');
        if(option===current)button.classList.add('current');
        button.setAttribute('role','option');
        button.textContent=option.textContent.trim();
        button.addEventListener('mousedown',event=>event.preventDefault());
        button.addEventListener('click',()=>{choose(option);input.focus()});
        menu.append(button);
        if(!typed&&option===current)highlight=i;
      });
      if(typed)highlight=matches.length?0:-1;
      paintHighlight();
      menu.hidden=false;
      input.setAttribute('aria-expanded','true');
      position();
    }
    function paintHighlight(){
      [...menu.querySelectorAll('.ss-option')].forEach((button,i)=>{
        button.classList.toggle('active',i===highlight);
        if(i===highlight)button.scrollIntoView({block:'nearest'});
      });
    }
    function choose(option){
      const changed=option!==currentOption();
      syncing=true;
      indexProp.set.call(select,option.index);
      syncing=false;
      typed=false;
      input.value=textOf(option);
      close();
      if(changed){
        select.dispatchEvent(new Event('input',{bubbles:true}));
        select.dispatchEvent(new Event('change',{bubbles:true}));
      }
    }
    // Returns true when the box holds a valid choice after committing what was typed.
    function commit(){
      if(!typed){input.value=textOf(currentOption());return true}
      const query=normalize(input.value);
      if(!query){const placeholder=placeholderOption();if(placeholder){choose(placeholder);return true}}
      const exact=[...select.options].find(option=>option.value!==''&&normalize(option.textContent)===query);
      if(exact){choose(exact);return true}
      typed=false;input.value=textOf(currentOption());
      return false;
    }

    input.addEventListener('focus',()=>{if(!input.readOnly)render()});
    input.addEventListener('input',()=>{typed=true;render()});
    input.addEventListener('blur',()=>setTimeout(()=>{if(document.activeElement!==input){commit();close()}},120));
    input.addEventListener('keydown',event=>{
      if(input.readOnly||input.disabled)return;
      if(event.key==='ArrowDown'||event.key==='ArrowUp'){
        event.preventDefault();event.stopPropagation();
        if(menu.hidden){render();return}
        const items=menu.querySelectorAll('.ss-option').length;
        if(items){highlight=(highlight+(event.key==='ArrowDown'?1:-1)+items)%items;paintHighlight()}
        return;
      }
      if(event.key==='Enter'){
        event.preventDefault();event.stopPropagation();
        let ok=true;
        if(!menu.hidden&&highlight>=0&&matches[highlight])choose(matches[highlight]);
        else ok=commit();
        close();
        if(!ok){render();return}
        // Hand Enter to the original select so the page's "Enter moves to the next field" runs.
        select.dispatchEvent(new KeyboardEvent('keydown',{key:'Enter',code:'Enter',bubbles:true,cancelable:true}));
        return;
      }
      if(event.key==='Escape'&&!menu.hidden){event.preventDefault();event.stopPropagation();typed=false;input.value=textOf(currentOption());close();return}
      if(event.key==='Tab'){commit();close()}
    });
    window.addEventListener('scroll',position,true);
    window.addEventListener('resize',position);
    sync();
  }

  function enhanceWithin(root){
    if(root instanceof HTMLSelectElement){enhance(root);return}
    root.querySelectorAll?.('select').forEach(enhance);
  }
  function start(){
    enhanceWithin(document);
    new MutationObserver(records=>{
      for(const record of records)record.addedNodes.forEach(node=>{if(node.nodeType===1)enhanceWithin(node)});
    }).observe(document.body,{childList:true,subtree:true});
  }
  if(document.readyState==='loading')document.addEventListener('DOMContentLoaded',start);
  else start();
})();
