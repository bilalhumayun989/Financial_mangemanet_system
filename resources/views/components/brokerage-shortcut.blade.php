@props(['brokers'])

<style>
  .bk-note{display:block;margin-top:4px;color:#0f766e;font-size:11px;font-weight:600}
  .bk-note[hidden]{display:none!important}
  .bk-note.error{color:#b91c1c}
</style>
<script>
(()=>{
  const endpoint=@json(route('parties.brokerage-account'));
  const token=@json(csrf_token());
  const known=new Set(@json($brokers->pluck('name')->map(fn ($name) => mb_strtolower($name))->values()));
  const shortcutName=value=>{const match=/^\s*b\.\s*(\S.*)$/i.exec(value);return match?match[1].trim():null};

  document.querySelectorAll('[data-brokerage-shortcut]').forEach(input=>{
    const note=document.createElement('small');
    note.className='bk-note';
    note.hidden=true;
    note.setAttribute('aria-live','polite');
    (input.closest('.sc-field,.pv-field,.bp-field')||input.parentElement).append(note);
    let busy=false;

    const show=(text,isError=false)=>{note.textContent=text;note.classList.toggle('error',isError);note.hidden=!text};
    input.addEventListener('input',()=>{
      const name=shortcutName(input.value);
      if(!name||known.has(`b.${name}`.toLowerCase())){show('');return}
      show(`Press Enter to open the brokerage account B.${name} for party "${name}".`);
    });
    input.addEventListener('keydown',async event=>{
      if(event.key!=='Enter'||input.readOnly)return;
      const name=shortcutName(input.value);
      if(!name||known.has(`b.${name}`.toLowerCase()))return;
      event.preventDefault();
      event.stopImmediatePropagation();
      if(busy)return;
      busy=true;
      show(`Opening B.${name}…`);
      try{
        const response=await fetch(endpoint,{
          method:'POST',
          headers:{'Content-Type':'application/json','Accept':'application/json','X-CSRF-TOKEN':token},
          body:JSON.stringify({name:`b.${name}`}),
        });
        const payload=await response.json().catch(()=>({}));
        if(!response.ok){
          show(payload.errors?.name?.[0]||payload.message||'The brokerage account could not be opened.',true);
          return;
        }
        const party=payload.party;
        known.add(String(party.name).toLowerCase());
        input.addBroker?.({id:party.id,code:party.account_code,name:party.name,type:party.type});
        show(`${party.name} (A/C ${party.account_code}) is ready and selected.`);
      }catch{
        show('Network error while opening the brokerage account. Try again.',true);
      }finally{
        busy=false;
      }
    },true);
  });
})();
</script>
