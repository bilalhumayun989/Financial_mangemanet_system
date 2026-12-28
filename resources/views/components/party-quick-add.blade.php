@props(['fields', 'codes' => [], 'buyers' => collect(), 'suppliers' => collect(), 'brokers' => collect()])

{{--
  Adds a "+" button to party search boxes. It appears only when the typed text matches no saved
  party of that box's type. The popup creates the party:
    - Buyer / Supplier: the user picks a free A/C code from that type's range.
    - A field with 'types' (Invoice Name, Sold To) also asks whether the party is a Buyer or Supplier.
    - Broker: the code is assigned automatically; "b.ali" opens Ali's brokerage account (B.Ali).
  The page receives the new party through input.addParty({id, code, name, type}) (or input.addBroker).
--}}
<style>
  .pqa-add{position:absolute;z-index:5;width:28px;height:28px;border:1px solid #00a99f;border-radius:6px;background:#effdfb;color:#087e78;font-size:19px;line-height:1;cursor:pointer;display:grid;place-items:center;padding:0}
  .pqa-add:hover{background:#d9fbf5}
  .pqa-add[hidden]{display:none!important}
  .pqa-dialog{width:min(460px,calc(100vw - 32px));max-width:none;padding:0;border:1px solid #d1d9e0;border-radius:12px;background:#fff;color:#0a0f1a;box-shadow:0 20px 60px rgba(15,23,42,.25)}
  .pqa-dialog::backdrop{background:rgba(15,23,42,.48)}
  .pqa-dialog form{padding:22px;display:grid;gap:12px}
  .pqa-dialog h2{margin:0 0 4px;font-size:18px}
  .pqa-dialog label{display:block;margin-bottom:4px;font-size:10.5px;font-weight:700;text-transform:uppercase;letter-spacing:.4px;color:#64748b}
  .pqa-dialog input,.pqa-dialog select{width:100%;height:38px;padding:0 10px;border:1px solid #d1d9e0;border-radius:7px;font-size:13px;background:#fff;color:#0a0f1a}
  .pqa-dialog input:focus,.pqa-dialog select:focus{outline:none;border-color:#00C9C0;box-shadow:0 0 0 3px rgba(141,255,249,.18)}
  .pqa-auto{padding:9px 11px;border:1px dashed #b6e4df;border-radius:7px;background:#f3fcfb;color:#0f5f5a;font-size:12.5px}
  .pqa-help{margin:0;color:#64748b;font-size:11.5px;line-height:1.5}
  .pqa-error{margin:0;padding:9px 11px;border:1px solid #fca5a5;border-radius:7px;background:#fef2f2;color:#991b1b;font-size:12px}
  .pqa-error[hidden],.pqa-row[hidden]{display:none!important}
  .pqa-actions{display:flex;justify-content:flex-end;gap:8px;margin-top:6px}
  .pqa-actions button{height:38px;padding:0 14px;border:1px solid #d1d9e0;border-radius:7px;background:#fff;color:#334155;font-size:12px;font-weight:650;cursor:pointer}
  .pqa-actions .pqa-save{border-color:#0a0f1a;background:#0a0f1a;color:#8DFFF9}
</style>
<dialog class="pqa-dialog" id="pqa-dialog" aria-labelledby="pqa-title">
  <form method="dialog" id="pqa-form">
    <h2 id="pqa-title">Add Party</h2>
    <div><label for="pqa-name">Name *</label><input id="pqa-name" maxlength="150" required autocomplete="off"></div>
    <div class="pqa-row" id="pqa-type-row" hidden><label for="pqa-type">Party Type *</label><select id="pqa-type"></select></div>
    <div class="pqa-row" id="pqa-code-row"><label for="pqa-code">A/C Code *</label><select id="pqa-code"></select></div>
    <div class="pqa-row pqa-auto" id="pqa-auto-row"></div>
    <p class="pqa-help" id="pqa-help"></p>
    <p class="pqa-error" id="pqa-error" role="alert" hidden></p>
    <div class="pqa-actions"><button type="button" id="pqa-cancel">Cancel</button><button type="submit" class="pqa-save" id="pqa-save">Add Party</button></div>
  </form>
</dialog>
<script>
(()=>{
  const fields=@json($fields);
  const codes=@json($codes);
  const known={
    Buyer:@json($buyers->map(fn ($party) => ['code' => $party->account_code, 'name' => $party->name])->values()),
    Supplier:@json($suppliers->map(fn ($party) => ['code' => $party->account_code, 'name' => $party->name])->values()),
    Broker:@json($brokers->map(fn ($party) => ['code' => $party->account_code, 'name' => $party->name])->values()),
  };
  const routes={party:@json(route('parties.quick-store')),brokerage:@json(route('parties.brokerage-account'))};
  const token=@json(csrf_token());
  const dialog=document.getElementById('pqa-dialog'),form=document.getElementById('pqa-form');
  const nameInput=document.getElementById('pqa-name'),codeSelect=document.getElementById('pqa-code');
  const codeRow=document.getElementById('pqa-code-row'),autoRow=document.getElementById('pqa-auto-row');
  const typeRow=document.getElementById('pqa-type-row'),typeSelect=document.getElementById('pqa-type');
  const help=document.getElementById('pqa-help'),error=document.getElementById('pqa-error'),title=document.getElementById('pqa-title'),saveButton=document.getElementById('pqa-save');
  const normalize=value=>String(value??'').toLowerCase().replace(/[^a-z0-9]+/g,' ').trim();
  const brokerageName=value=>{const match=/^\s*b\.\s*(\S.*)$/i.exec(value);return match?match[1].trim():null};
  let active=null;

  function matchesSaved(type,text){
    const query=normalize(text);
    if(!query)return true;
    return (known[type]||[]).some(party=>normalize(party.name).includes(query)||normalize(party.code).startsWith(query)||normalize(`${party.code} ${party.name}`).includes(query));
  }
  function position(button,input){
    const parent=input.offsetParent;
    if(!parent)return;
    button.style.top=`${input.offsetTop+(input.offsetHeight-28)/2}px`;
    button.style.left=`${input.offsetLeft+input.offsetWidth-34}px`;
  }
  function showCodes(type){
    const free=codes[type]||[];
    codeSelect.innerHTML=free.length?free.map(code=>`<option value="${code}">${code}</option>`).join(''):'<option value="">No free codes in this range</option>';
    help.textContent=`Pick the ${type.toLowerCase()}'s ledger code. Only free codes from the ${type} range are listed.`;
  }
  function openDialog(field){
    active=field;
    typeRow.hidden=!field.types;
    if(field.types){
      typeSelect.innerHTML=field.types.map(type=>`<option value="${type}">${type}</option>`).join('');
      typeSelect.value=field.type=field.defaultType;
    }
    const typed=field.input.value.trim();
    const brokerage=field.type==='Broker'?brokerageName(typed):null;
    error.hidden=true;error.textContent='';
    if(brokerage){
      title.textContent='Open Brokerage Account';
      nameInput.value=`B.${brokerage}`;nameInput.readOnly=true;
      codeRow.hidden=true;autoRow.hidden=false;
      autoRow.textContent='A/C code: assigned automatically from Brokery Khata.';
      help.textContent=`This opens the separate brokerage account of the existing party "${brokerage}". ${brokerage} keeps the normal account too.`;
    }else if(field.type==='Broker'){
      title.textContent='Add Broker';
      nameInput.value=typed;nameInput.readOnly=false;
      codeRow.hidden=true;autoRow.hidden=false;
      autoRow.textContent='A/C code: assigned automatically (next free broker code).';
      help.textContent='Tip: to use the brokerage account of an existing buyer or supplier, type b.<name> (for example b.ali) in the Broker box instead.';
    }else{
      title.textContent=field.types?'Add Party':`Add ${field.type}`;
      nameInput.value=typed;nameInput.readOnly=false;
      codeRow.hidden=false;autoRow.hidden=true;
      showCodes(field.type);
    }
    dialog.showModal();
    (nameInput.readOnly?saveButton:(nameInput.value?(codeRow.hidden?saveButton:codeSelect):nameInput)).focus();
  }

  fields.forEach(config=>{
    const input=document.getElementById(config.input);
    if(!input)return;
    const hidden=document.getElementById(config.hidden||input.dataset.brokerageTarget||'party_id');
    if(getComputedStyle(input.parentElement).position==='static')input.parentElement.style.position='relative';
    const button=document.createElement('button');
    button.type='button';button.className='pqa-add';button.textContent='+';button.hidden=true;
    button.title=config.types?'Add this party':config.type==='Broker'?'Add this broker':`Add this ${config.type.toLowerCase()}`;
    button.setAttribute('aria-label',button.title);
    input.parentElement.append(button);
    input.style.paddingRight='40px';
    const field={input,hidden,type:config.type,types:config.types,defaultType:config.type,button};
    const refresh=()=>{
      const typed=input.value.trim();
      const brokerage=config.type==='Broker'?brokerageName(typed):null;
      const show=!input.readOnly&&typed!==''&&!(hidden&&hidden.value)&&(brokerage?!matchesSaved('Broker',`b.${brokerage}`):!(config.types||[config.type]).some(type=>matchesSaved(type,typed)));
      button.hidden=!show;
      if(show)position(button,input);
    };
    input.addEventListener('input',()=>setTimeout(refresh));
    input.addEventListener('focus',()=>setTimeout(refresh));
    window.addEventListener('resize',refresh);
    button.addEventListener('mousedown',event=>event.preventDefault());
    button.addEventListener('click',()=>openDialog(field));
    field.refresh=refresh;
  });

  document.getElementById('pqa-cancel').addEventListener('click',()=>dialog.close());
  typeSelect.addEventListener('change',()=>{if(active){active.type=typeSelect.value;showCodes(active.type)}});
  typeSelect.addEventListener('keydown',event=>{if(event.key==='Enter'){event.preventDefault();codeSelect.focus()}});
  codeSelect.addEventListener('keydown',event=>{if(event.key==='Enter'){event.preventDefault();form.requestSubmit()}});
  dialog.addEventListener('close',()=>active?.input.focus());
  form.addEventListener('submit',async event=>{
    event.preventDefault();
    if(!active)return;
    const field=active;
    const brokerage=field.type==='Broker'?brokerageName(field.input.value):null;
    error.hidden=true;saveButton.disabled=true;
    try{
      const body=new FormData();
      body.append('_token',token);
      if(brokerage){
        body.append('name',`b.${brokerage}`);
      }else{
        body.append('name',nameInput.value.trim());
        body.append('type',field.type);
        if(field.type!=='Broker'){
          if(!codeSelect.value)throw new Error('No free code is available. Extend this range in the Chart of Accounts.');
          body.append('account_code',codeSelect.value);
        }
      }
      const response=await fetch(brokerage?routes.brokerage:routes.party,{method:'POST',headers:{'Accept':'application/json','X-Requested-With':'XMLHttpRequest'},body});
      const result=await response.json().catch(()=>({}));
      if(!response.ok)throw new Error(Object.values(result.errors||{}).flat().join(' ')||result.message||'Unable to add this party.');
      const created=result.party;
      const party={id:created.id,code:created.account_code,name:created.name,type:created.type};
      known[field.type]?.push(party);
      if(field.type!=='Broker'&&codes[field.type])codes[field.type]=codes[field.type].filter(code=>code!==created.account_code);
      (field.input.addParty||field.input.addBroker)?.(party);
      field.button.hidden=true;
      dialog.close();
    }catch(problem){
      error.textContent=problem instanceof Error?problem.message:'Unable to add this party.';
      error.hidden=false;
    }finally{
      saveButton.disabled=false;
    }
  });
})();
</script>
