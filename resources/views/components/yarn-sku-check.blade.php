{{--
  Tells which yarn SKUs are taken while one is typed: "100" lists every saved SKU that starts with 100,
  and a full SKU says whether it is free. A SKU or name that is already saved cannot be submitted.
--}}
<style>
  .ysc-menu{position:fixed;z-index:1000;max-height:220px;overflow:auto;background:#fff;border:1px solid var(--line-strong);border-radius:8px;box-shadow:0 10px 28px rgba(31,68,121,.16);padding:4px;font:13px Inter,Arial,sans-serif;text-align:left}
  .ysc-title{padding:6px 10px;color:#991b1b;font-size:11.5px;font-weight:650}
  .ysc-row{display:flex;gap:10px;padding:6px 10px;color:var(--text)}
  .ysc-row b{flex:none;min-width:42px;color:var(--strong);font-variant-numeric:tabular-nums}
  .ysc-note{margin:4px 0 0;font-size:11.5px;line-height:1.35;color:#166534}
  .ysc-note.taken{color:#991b1b}
  .ysc-note[hidden],.ysc-menu[hidden]{display:none!important}
</style>
<script>
(()=>{
  const clean=value=>value.replace(/\s+/g,' ').trim();
  const nameKey=value=>clean(value).toLocaleLowerCase();
  const noteFor=input=>{
    const note=document.createElement('p');
    note.className='ysc-note';note.hidden=true;
    note.setAttribute('role','status');
    input.after(note);
    return (text,isTaken)=>{
      note.textContent=text;note.hidden=!text;
      note.classList.toggle('taken',isTaken);
      input.setCustomValidity(isTaken?text:'');
    };
  };

  // qualities: the saved {sku,name} list. ownSku: the SKU of the quality being edited, which is not a duplicate of itself.
  window.yarnQualityCheck=({nameInput,skuInput,qualities,ownSku=''})=>{
    const others=()=>qualities.filter(quality=>quality.sku!==ownSku);
    const showName=noteFor(nameInput),showSku=noteFor(skuInput);
    const menu=document.createElement('div');
    menu.className='ysc-menu';menu.hidden=true;
    (skuInput.closest('dialog')||document.body).append(menu);
    const close=()=>{menu.hidden=true};
    const position=()=>{
      if(menu.hidden)return;
      const box=skuInput.getBoundingClientRect(),width=Math.max(box.width,260);
      menu.style.width=`${width}px`;
      menu.style.left=`${Math.max(8,Math.min(box.left,window.innerWidth-width-8))}px`;
      menu.style.top=`${box.bottom+4}px`;
    };
    const update=()=>{
      const name=nameKey(nameInput.value),sku=clean(skuInput.value);
      const sameName=name&&others().find(quality=>nameKey(quality.name)===name);
      showName(sameName?`Already saved with SKU ${sameName.sku}.`:'',!!sameName);
      const sameSku=others().find(quality=>quality.sku===sku);
      if(sameSku)showSku(`${sku} is already used by ${sameSku.name}. Type another SKU.`,true);
      else showSku(/^\d{4}$/.test(sku)&&sku!==ownSku?`${sku} is free.`:'',false);
    };
    const listTaken=()=>{
      const typed=clean(skuInput.value);
      const taken=typed.length<4?others().filter(quality=>quality.sku.startsWith(typed)).sort((a,b)=>a.sku.localeCompare(b.sku)):[];
      menu.replaceChildren();
      menu.hidden=!taken.length;
      if(menu.hidden)return;
      const title=document.createElement('div');
      title.className='ysc-title';title.textContent='Already used SKUs';
      menu.append(title,...taken.map(quality=>{
        const row=document.createElement('div'),code=document.createElement('b');
        row.className='ysc-row';code.textContent=quality.sku;
        row.append(code,quality.name);
        return row;
      }));
      position();
    };
    nameInput.addEventListener('input',update);
    skuInput.addEventListener('input',()=>{update();listTaken()});
    skuInput.addEventListener('blur',close);
    menu.addEventListener('mousedown',event=>event.preventDefault());
    skuInput.addEventListener('keydown',event=>{
      if(event.key==='Escape'&&!menu.hidden){event.preventDefault();event.stopPropagation();close()}
    });
    nameInput.form?.addEventListener('reset',()=>setTimeout(update));
    window.addEventListener('scroll',event=>{if(event.target!==menu)position()},true);
    window.addEventListener('resize',position);
    update();
    return update;
  };
})();
</script>
