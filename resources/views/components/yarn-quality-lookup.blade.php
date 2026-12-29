@props(['qualities'])

<style>
  .yq-menu{position:fixed;z-index:1000;max-height:280px;overflow:auto;background:#fff;border:1px solid #cbd5e1;border-radius:8px;box-shadow:0 10px 28px rgba(15,23,42,.16);padding:4px;font:13px Inter,Arial,sans-serif}
  .yq-option{display:flex;gap:10px;align-items:baseline;width:100%;padding:8px 10px;border:0;border-radius:6px;background:none;color:#0f172a;text-align:left;cursor:pointer;font:inherit}
  .yq-option:hover,.yq-option.active{background:#ecfeff}
  .yq-sku{flex:none;min-width:92px;font-weight:700;font-variant-numeric:tabular-nums;color:#0e7490}
  .yq-name{color:#334155}
  .yq-option mark{background:#fef08a;color:inherit;border-radius:2px}
  .yq-note{padding:8px 10px;color:#64748b;font-size:12px}
  .yq-note strong{color:#0f172a}
</style>
<script>
(()=>{
  const qualities=@json($qualities->map(fn($quality)=>['sku'=>$quality->sku,'name'=>$quality->name])->values(), JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
  const clean=value=>value.replace(/\s+/g,' ').trim();
  const nameKey=value=>clean(value).toLocaleLowerCase();
  const skuKey=value=>clean(value).toLocaleUpperCase();
  const byName=new Map(qualities.map(quality=>[nameKey(quality.name),quality]));
  const bySku=new Map(qualities.map(quality=>[skuKey(quality.sku),quality]));
  const limit=8;
  // The first free SKU from 1000 up, the same one the server gives a new quality.
  const nextSku=()=>{for(let sku=1000;sku<=9999;sku++)if(!bySku.has(String(sku)))return String(sku);return ''};

  const highlightText=(text,query)=>{
    const fragment=document.createDocumentFragment();
    const index=query?text.toLocaleLowerCase().indexOf(query.toLocaleLowerCase()):-1;
    if(index<0){fragment.append(text);return fragment}
    const mark=document.createElement('mark');
    mark.textContent=text.slice(index,index+query.length);
    fragment.append(text.slice(0,index),mark,text.slice(index+query.length));
    return fragment;
  };

  document.querySelectorAll('[data-yarn-quality-name]').forEach(nameInput=>{
    const skuInput=nameInput.form?.querySelector('[data-yarn-quality-sku]');
    if(!skuInput)return;
    for(const input of [nameInput,skuInput]){input.removeAttribute('list');input.setAttribute('autocomplete','off')}

    const menu=document.createElement('div');
    menu.className='yq-menu';
    menu.hidden=true;
    menu.setAttribute('role','listbox');
    document.body.append(menu);

    let linkedSku='';
    let automaticSku='';
    let activeInput=null;
    let matches=[];
    let highlight=-1;
    let selecting=false;

    const pairedQuality=()=>{
      const quality=bySku.get(skuKey(skuInput.value));
      return quality&&nameKey(quality.name)===nameKey(nameInput.value)?quality:null;
    };
    const notify=input=>{
      selecting=true;
      input.dispatchEvent(new Event('input',{bubbles:true}));
      input.dispatchEvent(new Event('change',{bubbles:true}));
      selecting=false;
    };

    const syncFromName=()=>{
      const quality=byName.get(nameKey(nameInput.value));
      if(quality){
        if(skuInput.value!==quality.sku){skuInput.value=quality.sku;notify(skuInput)}
        linkedSku=quality.sku;
        return;
      }
      if(linkedSku&&skuKey(skuInput.value)===linkedSku){skuInput.value='';notify(skuInput)}
      linkedSku='';
      // Where the SKU is required, a new quality gets its SKU while its name is typed.
      if(!skuInput.required)return;
      const isNew=clean(nameInput.value)!=='';
      if(isNew&&!clean(skuInput.value)){automaticSku=nextSku();skuInput.value=automaticSku;notify(skuInput)}
      else if(!isNew&&automaticSku&&skuInput.value===automaticSku){skuInput.value='';automaticSku='';notify(skuInput)}
    };
    const syncFromSku=()=>{
      const quality=bySku.get(skuKey(skuInput.value));
      if(quality){
        if(nameInput.value!==quality.name){nameInput.value=quality.name;notify(nameInput)}
        linkedSku=quality.sku;
        return;
      }
      const linked=linkedSku?bySku.get(linkedSku):null;
      if(linked&&nameKey(nameInput.value)===nameKey(linked.name)){nameInput.value='';notify(nameInput)}
      linkedSku='';
    };

    const position=()=>{
      if(menu.hidden||!activeInput)return;
      const box=activeInput.getBoundingClientRect();
      const width=Math.max(box.width,300);
      menu.style.left=Math.max(8,Math.min(box.left,window.innerWidth-width-8))+'px';
      menu.style.top=(box.bottom+4)+'px';
      menu.style.width=width+'px';
    };
    const close=()=>{menu.hidden=true;highlight=-1;activeInput=null};
    const select=quality=>{
      nameInput.value=quality.name;
      skuInput.value=quality.sku;
      linkedSku=quality.sku;
      notify(nameInput);
      notify(skuInput);
      close();
    };
    const setHighlight=index=>{
      if(!matches.length)return;
      highlight=(index+matches.length)%matches.length;
      menu.querySelectorAll('.yq-option').forEach((option,i)=>{
        option.classList.toggle('active',i===highlight);
        option.setAttribute('aria-selected',i===highlight?'true':'false');
        if(i===highlight)option.scrollIntoView({block:'nearest'});
      });
    };
    const render=input=>{
      activeInput=input;
      const isSku=input===skuInput;
      const query=clean(input.value);
      const lowered=query.toLocaleLowerCase();
      matches=qualities
        .filter(quality=>!lowered||quality.name.toLocaleLowerCase().includes(lowered)||quality.sku.toLocaleLowerCase().includes(lowered))
        .sort((a,b)=>{
          const field=quality=>(isSku?quality.sku:quality.name).toLocaleLowerCase();
          return Number(!field(a).startsWith(lowered))-Number(!field(b).startsWith(lowered))||field(a).localeCompare(field(b));
        })
        .slice(0,limit);
      highlight=-1;
      menu.replaceChildren();
      matches.forEach(quality=>{
        const option=document.createElement('button');
        option.type='button';
        option.tabIndex=-1;
        option.className='yq-option';
        option.setAttribute('role','option');
        const sku=document.createElement('span');
        sku.className='yq-sku';
        sku.append(highlightText(quality.sku,query));
        const name=document.createElement('span');
        name.className='yq-name';
        name.append(highlightText(quality.name,query));
        option.append(sku,name);
        option.addEventListener('mousedown',event=>{event.preventDefault();select(quality)});
        menu.append(option);
      });
      const exact=isSku?bySku.get(skuKey(query)):byName.get(nameKey(query));
      if(query&&!exact){
        const note=document.createElement('div');
        note.className='yq-note';
        const label=document.createElement('strong');
        label.textContent=query;
        note.append(isSku?'New SKU ':'New quality ',label,isSku
          ?' · enter its quality name; both are saved automatically.'
          :' · '+(clean(skuInput.value)?'saved with SKU '+skuKey(skuInput.value):'a new SKU is created automatically')+' when you save.');
        menu.append(note);
      }
      if(!qualities.length&&!query){
        const note=document.createElement('div');
        note.className='yq-note';
        note.textContent='No saved yarn qualities yet. Type a new one; it is saved with its SKU automatically.';
        menu.append(note);
      }
      menu.hidden=menu.childElementCount===0;
      position();
    };

    for(const input of [nameInput,skuInput]){
      input.addEventListener('focus',()=>{
        linkedSku=pairedQuality()?.sku||'';
        const exact=input===skuInput?bySku.get(skuKey(input.value)):byName.get(nameKey(input.value));
        if(!input.readOnly&&!input.disabled&&!exact)render(input);
      });
      input.addEventListener('input',()=>{
        if(selecting)return;
        input===nameInput?syncFromName():syncFromSku();
        if(!input.readOnly)render(input);
      });
      input.addEventListener('blur',()=>setTimeout(()=>{if(activeInput===input)close()},120));
      input.addEventListener('keydown',event=>{
        if(input.readOnly)return;
        if(event.key==='ArrowDown'||event.key==='ArrowUp'){
          event.preventDefault();
          event.stopImmediatePropagation();
          if(menu.hidden)render(input);
          setHighlight(highlight+(event.key==='ArrowDown'?1:-1));
          return;
        }
        if(event.key==='Enter'&&!menu.hidden&&highlight>=0){
          select(matches[highlight]);
          return;
        }
        if(event.key==='Escape'&&!menu.hidden){
          event.preventDefault();
          event.stopImmediatePropagation();
          close();
          return;
        }
        if(event.key==='Tab')close();
      });
    }
    window.addEventListener('scroll',position,true);
    window.addEventListener('resize',position);
  });
})();
</script>
