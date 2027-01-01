@props(['qualities'])

{{--
  Suggests saved yarn qualities and keeps name and SKU together. A name or SKU that is not saved yet
  shows a "+" in its box; it opens a popup in the middle of the page that saves the new quality.
--}}
@php($mayAddQuality = auth()->user()->hasAccess('yarn-qualities', 'add'))

<style>
  .yq-menu{position:fixed;z-index:1000;max-height:280px;overflow:auto;background:#fff;border:1px solid var(--line-strong);border-radius:8px;box-shadow:0 10px 28px rgba(31,68,121,.16);padding:4px;font:13px Inter,Arial,sans-serif}
  .yq-option{display:flex;gap:10px;align-items:baseline;width:100%;padding:8px 10px;border:0;border-radius:6px;background:none;color:var(--ink);text-align:left;cursor:pointer;font:inherit}
  .yq-option:hover,.yq-option.active{background:var(--tint)}
  .yq-sku{flex:none;min-width:92px;font-weight:700;font-variant-numeric:tabular-nums;color:var(--strong)}
  .yq-name{color:var(--text)}
  .yq-option mark{background:#fef08a;color:inherit;border-radius:2px}
  .yq-note{padding:8px 10px;color:var(--muted);font-size:12px}
  .yq-note strong{color:var(--ink)}
  .yqa-add{position:absolute;z-index:5;width:28px;height:28px;border:1px solid var(--accent);border-radius:6px;background:var(--tint);color:var(--strong);font-size:19px;line-height:1;cursor:pointer;display:grid;place-items:center;padding:0}
  .yqa-add:hover{background:var(--tint)}
  .yqa-add[hidden]{display:none!important}
  .yqa-dialog{width:min(460px,calc(100vw - 32px));max-width:none;margin:auto;padding:0;border:1px solid var(--line-strong);border-radius:12px;background:#fff;color:var(--ink);box-shadow:0 20px 60px rgba(31,68,121,.25)}
  .yqa-dialog::backdrop{background:rgba(31,68,121,.48)}
  .yqa-dialog form{padding:22px;display:grid;gap:12px}
  .yqa-dialog h2{margin:0 0 4px;font-size:18px}
  .yqa-dialog label{display:block;margin-bottom:4px;font-size:10.5px;font-weight:700;text-transform:uppercase;letter-spacing:.4px;color:var(--muted)}
  .yqa-dialog input{width:100%;height:38px;padding:0 10px;border:1px solid var(--line-strong);border-radius:7px;font-size:13px;background:#fff;color:var(--ink)}
  .yqa-dialog input:focus{outline:none;border-color:var(--accent);box-shadow:0 0 0 3px var(--glow)}
  .yqa-help{margin:0;color:var(--muted);font-size:11.5px;line-height:1.5}
  .yqa-error{margin:0;padding:9px 11px;border:1px solid #fca5a5;border-radius:7px;background:#fef2f2;color:#991b1b;font-size:12px}
  .yqa-error[hidden]{display:none!important}
  .yqa-actions{display:flex;justify-content:flex-end;gap:8px;margin-top:6px}
  .yqa-actions button{height:38px;padding:0 14px;border:1px solid var(--line-strong);border-radius:7px;background:#fff;color:var(--text);font-size:12px;font-weight:650;cursor:pointer}
  .yqa-actions .yqa-save{border-color:var(--strong);background:var(--strong);color:var(--on-strong)}
</style>
@if($mayAddQuality)
<dialog class="yqa-dialog" id="yqa-dialog" aria-labelledby="yqa-title">
  <form method="dialog" id="yqa-form">
    <h2 id="yqa-title">Add Yarn Quality</h2>
    <div><label for="yqa-name">Yarn Quality *</label><input id="yqa-name" maxlength="100" required autocomplete="off" placeholder="Yarn quality name"></div>
    <div><label for="yqa-sku">Yarn SKU *</label><input id="yqa-sku" inputmode="numeric" pattern="[0-9]{4}" maxlength="4" title="Four digits" required autocomplete="off" placeholder="SKU number"></div>
    <p class="yqa-help">The next free SKU is filled in for you. To use your own, clear it and type: SKUs already used are shown as you type.</p>
    <p class="yqa-error" id="yqa-error" role="alert" hidden></p>
    <div class="yqa-actions"><button type="button" id="yqa-cancel">Cancel</button><button type="submit" class="yqa-save" id="yqa-save">Add</button></div>
  </form>
</dialog>
<x-yarn-sku-check />
@endif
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

  // The + popup. It hands the saved quality back to the page that asked for it.
  const dialog=document.getElementById('yqa-dialog');
  let addedTo=null;
  if(dialog){
    const form=document.getElementById('yqa-form'),nameBox=document.getElementById('yqa-name'),skuBox=document.getElementById('yqa-sku');
    const error=document.getElementById('yqa-error'),saveButton=document.getElementById('yqa-save');
    const checkQuality=yarnQualityCheck({nameInput:nameBox,skuInput:skuBox,qualities});
    dialog.openFor=(field,name,sku)=>{
      addedTo=field;
      nameBox.value=name;
      skuBox.value=/^\d{4}$/.test(sku)&&!bySku.has(sku)?sku:nextSku();
      error.hidden=true;
      checkQuality();
      dialog.showModal();
      (nameBox.value?skuBox:nameBox).focus();
      if(nameBox.value)skuBox.select();
    };
    document.getElementById('yqa-cancel').addEventListener('click',()=>dialog.close());
    dialog.addEventListener('close',()=>addedTo?.input.focus());
    form.addEventListener('submit',async event=>{
      event.preventDefault();
      error.hidden=true;saveButton.disabled=true;
      try{
        const body=new FormData();
        body.append('_token',@json(csrf_token()));
        body.append('name',clean(nameBox.value));
        body.append('sku',skuKey(skuBox.value));
        const response=await fetch(@json(route('yarn-qualities.store')),{method:'POST',headers:{'Accept':'application/json','X-Requested-With':'XMLHttpRequest'},body});
        const result=await response.json().catch(()=>({}));
        if(!response.ok)throw new Error(Object.values(result.errors||{}).flat().join(' ')||result.message||'Unable to add this yarn quality.');
        const quality=result.quality;
        qualities.push(quality);
        byName.set(nameKey(quality.name),quality);
        bySku.set(skuKey(quality.sku),quality);
        addedTo.select(quality);
        dialog.close();
      }catch(problem){
        error.textContent=problem instanceof Error?problem.message:'Unable to add this yarn quality.';
        error.hidden=false;
      }finally{
        saveButton.disabled=false;
      }
    });
  }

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
          :' · '+(clean(skuInput.value)?'saved with SKU '+skuKey(skuInput.value):'a new SKU is created automatically')+' when you save.'+(dialog?' Press + to add it now.':''));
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

    if(dialog){
      const buttons=[nameInput,skuInput].map(input=>{
        if(getComputedStyle(input.parentElement).position==='static')input.parentElement.style.position='relative';
        const button=document.createElement('button');
        button.type='button';button.className='yqa-add';button.textContent='+';button.hidden=true;
        button.title='Add this yarn quality';
        button.setAttribute('aria-label',button.title);
        input.parentElement.append(button);
        input.style.paddingRight='40px';
        button.addEventListener('mousedown',event=>event.preventDefault());
        button.addEventListener('click',()=>{
          close();
          const isKnownSku=bySku.has(skuKey(skuInput.value));
          dialog.openFor({input,select},clean(nameInput.value),isKnownSku?'':skuKey(skuInput.value));
        });
        return {input,button};
      });
      const refresh=()=>buttons.forEach(({input,button})=>{
        const typed=clean(input.value);
        const isSaved=input===skuInput?bySku.has(skuKey(typed))||!/^\d{4}$/.test(typed):byName.has(nameKey(typed));
        button.hidden=!typed||isSaved||input.readOnly||input.disabled;
        if(button.hidden)return;
        button.style.top=`${input.offsetTop+(input.offsetHeight-28)/2}px`;
        button.style.left=`${input.offsetLeft+input.offsetWidth-34}px`;
      });
      // Choosing a contract, loading a saved record or clearing the form fills the boxes without an input event.
      const refreshSoon=()=>setTimeout(refresh);
      document.addEventListener('input',refreshSoon);
      document.addEventListener('click',refreshSoon);
      document.addEventListener('keydown',refreshSoon,true);
      window.addEventListener('resize',refresh);
      dialog.addEventListener('close',refreshSoon);
      refreshSoon();
    }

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
