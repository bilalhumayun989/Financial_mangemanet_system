@props(['fields', 'codes' => [], 'parties' => collect()])

{{--
  Adds a "+" button to party search boxes. It appears while the typed text is not the exact name or
  code of a saved party or account. The popup creates it:
    - The A/C code list holds free codes of every kind (Supplier, Broker, Buyer, then every other chart
      group: loan, capital, expense…), the box's own type first. The chosen code decides the kind.
    - "b.ali" in a Broker box opens the brokerage account B.Ali with an automatic code. A party Ali is not required.
  The page receives the new party through input.addParty({id, code, name, type}) (or input.addBroker).
  A plain <select> works too: name it as "input" and leave "hidden" out.
--}}
<style>
  .pqa-add{position:absolute;z-index:5;width:28px;height:28px;border:1px solid var(--accent);border-radius:6px;background:var(--tint);color:var(--strong);font-size:19px;line-height:1;cursor:pointer;display:grid;place-items:center;padding:0}
  .pqa-add:hover{background:var(--tint)}
  .pqa-add[hidden]{display:none!important}
  .pqa-dialog{width:min(460px,calc(100vw - 32px));max-width:none;padding:0;border:1px solid var(--line-strong);border-radius:12px;background:#fff;color:var(--ink);box-shadow:0 20px 60px rgba(31,68,121,.25)}
  .pqa-dialog::backdrop{background:rgba(31,68,121,.48)}
  .pqa-dialog form{padding:22px;display:grid;gap:12px}
  .pqa-dialog h2{margin:0 0 4px;font-size:18px}
  .pqa-dialog label{display:block;margin-bottom:4px;font-size:10.5px;font-weight:700;text-transform:uppercase;letter-spacing:.4px;color:var(--muted)}
  .pqa-dialog input,.pqa-dialog select{width:100%;height:38px;padding:0 10px;border:1px solid var(--line-strong);border-radius:7px;font-size:13px;background:#fff;color:var(--ink)}
  .pqa-dialog input:focus,.pqa-dialog select:focus{outline:none;border-color:var(--accent);box-shadow:0 0 0 3px var(--glow)}
  .pqa-auto{padding:9px 11px;border:1px dashed var(--line-strong);border-radius:7px;background:var(--tint);color:var(--strong);font-size:12.5px}
  .pqa-help{margin:0;color:var(--muted);font-size:11.5px;line-height:1.5}
  .pqa-error{margin:0;padding:9px 11px;border:1px solid #fca5a5;border-radius:7px;background:#fef2f2;color:#991b1b;font-size:12px}
  .pqa-error[hidden],.pqa-row[hidden]{display:none!important}
  .pqa-actions{display:flex;justify-content:flex-end;gap:8px;margin-top:6px}
  .pqa-actions button{height:38px;padding:0 14px;border:1px solid var(--line-strong);border-radius:7px;background:#fff;color:var(--text);font-size:12px;font-weight:650;cursor:pointer}
  .pqa-actions .pqa-save{border-color:var(--strong);background:var(--strong);color:var(--on-strong)}
</style>
<dialog class="pqa-dialog" id="pqa-dialog" aria-labelledby="pqa-title">
  <form method="dialog" id="pqa-form">
    <h2 id="pqa-title">Add Party</h2>
    <div><label for="pqa-name">Name *</label><input id="pqa-name" maxlength="150" required autocomplete="off" placeholder="Party name"></div>
    <div class="pqa-row" id="pqa-code-row"><label for="pqa-code">A/C Code *</label><select id="pqa-code"></select></div>
    <div class="pqa-row pqa-auto" id="pqa-auto-row"></div>
    <p class="pqa-help" id="pqa-help"></p>
    <p class="pqa-error" id="pqa-error" role="alert" hidden></p>
    <div class="pqa-actions"><button type="button" id="pqa-cancel">Cancel</button><button type="submit" class="pqa-save" id="pqa-save">Add</button></div>
  </form>
</dialog>
<script>
(()=>{
  const fields=@json($fields);
  const codes=@json($codes);
  const known={{ Illuminate\Support\Js::from($parties->map(fn ($party) => ['code' => data_get($party, 'account_code', data_get($party, 'code')), 'name' => data_get($party, 'name')])->values()) }};
  const routes={party:@json(route('parties.quick-store')),brokerage:@json(route('parties.brokerage-account'))};
  const token=@json(csrf_token());
  const dialog=document.getElementById('pqa-dialog'),form=document.getElementById('pqa-form');
  const nameInput=document.getElementById('pqa-name'),codeSelect=document.getElementById('pqa-code');
  const codeRow=document.getElementById('pqa-code-row'),autoRow=document.getElementById('pqa-auto-row');
  const help=document.getElementById('pqa-help'),error=document.getElementById('pqa-error'),title=document.getElementById('pqa-title'),saveButton=document.getElementById('pqa-save');
  const normalize=value=>String(value??'').toLowerCase().replace(/[^a-z0-9]+/g,' ').trim();
  const brokerageName=value=>{const match=/^\s*b\.\s*(\S.*)$/i.exec(value);return match?match[1].trim():null};
  let active=null;

  // "mill" can be added although "Pak Fiber Mills" exists; only the same name or a typed code is already saved.
  function isSaved(text){
    const query=normalize(text);
    if(!query)return true;
    if(/^\d+$/.test(query))return known.some(party=>String(party.code??'').startsWith(query));
    return known.some(party=>normalize(party.name)===query||normalize(`${party.code} ${party.name}`)===query);
  }
  function position(button,input){
    const parent=input.offsetParent;
    if(!parent)return;
    button.style.top=`${input.offsetTop+(input.offsetHeight-28)/2}px`;
    button.style.left=`${input.offsetLeft+input.offsetWidth-34}px`;
  }
  function showCodes(type){
    const types=[type,...Object.keys(codes).filter(other=>other!==type)].filter(name=>codes[name]);
    // The next few free codes of every kind first, then all the others.
    const list=[[0,3],[3,undefined]].flatMap(([from,to])=>types.flatMap(name=>(codes[name]||[]).slice(from,to).map(code=>`<option value="${code}">${code} · ${name}</option>`)));
    codeSelect.innerHTML=list.join('')||'<option value="">No free codes</option>';
    help.textContent='Type a code or a kind to search: supplier, broker, buyer, loan, capital, expense, asset… The code you pick decides what kind of account it is.';
  }
  function openDialog(field){
    active=field;
    const typed=field.input.value.trim();
    const brokerage=field.type==='Broker'?brokerageName(typed):null;
    error.hidden=true;error.textContent='';
    if(brokerage){
      title.textContent='Open Brokerage Account';
      nameInput.value=`B.${brokerage}`;nameInput.readOnly=true;
      codeRow.hidden=true;autoRow.hidden=false;
      autoRow.textContent='A/C code: assigned automatically from Brokery Khata.';
      help.textContent=`This opens a brokerage account for "${brokerage}". It works with or without a normal account of that name; if there is one, it stays as it is.`;
    }else{
      title.textContent='Add Party / Account';
      nameInput.value=typed;nameInput.readOnly=false;
      codeRow.hidden=false;autoRow.hidden=true;
      showCodes(field.type);
    }
    dialog.showModal();
    (nameInput.readOnly?saveButton:(nameInput.value?(codeRow.hidden?saveButton:codeSelect):nameInput)).focus();
  }

  // The searchable box that js/searchable-select.js puts over a <select>.
  function searchBoxOf(select){
    const input=document.getElementById(`${select.id}-search`);
    if(!input)return null;
    input.addParty=party=>{
      select.add(new Option(`${party.code} · ${party.name} (${party.type})`,party.id));
      select.value=String(party.id);
      select.dispatchEvent(new Event('input',{bubbles:true}));
      select.dispatchEvent(new Event('change',{bubbles:true}));
    };
    return input;
  }
  const refreshAll=()=>added.forEach(field=>field.refresh());
  const added=[];

  function setup(config){
    const element=document.getElementById(config.input);
    const select=element instanceof HTMLSelectElement?element:null;
    const input=select?searchBoxOf(select):element;
    if(!input)return;
    const hidden=select?null:document.getElementById(config.hidden||input.dataset.brokerageTarget||'party_id');
    const isChosen=()=>select?input.value.trim()===(select.value?select.selectedOptions[0].textContent.trim():''):Boolean(hidden&&hidden.value);
    if(getComputedStyle(input.parentElement).position==='static')input.parentElement.style.position='relative';
    const button=document.createElement('button');
    button.type='button';button.className='pqa-add';button.textContent='+';button.hidden=true;
    button.title='Add this party or account';
    button.setAttribute('aria-label',button.title);
    input.parentElement.append(button);
    input.style.paddingRight='40px';
    const field={input,hidden,type:config.type,button};
    const refresh=()=>{
      const typed=input.value.trim();
      const brokerage=config.type==='Broker'?brokerageName(typed):null;
      const show=!input.readOnly&&typed!==''&&!isChosen()&&!isSaved(brokerage?`b.${brokerage}`:typed);
      button.hidden=!show;
      if(show)position(button,input);
    };
    input.addEventListener('input',()=>setTimeout(refresh));
    input.addEventListener('focus',()=>setTimeout(refresh));
    input.addEventListener('blur',()=>setTimeout(refresh,200));
    button.addEventListener('mousedown',event=>event.preventDefault());
    button.addEventListener('click',()=>openDialog(field));
    field.refresh=refresh;
    added.push(field);
  }
  if(document.readyState==='loading')document.addEventListener('DOMContentLoaded',()=>fields.forEach(setup));
  else fields.forEach(setup);
  // Picking from a list or loading a saved record fills the box without an input event.
  window.addEventListener('resize',refreshAll);
  document.addEventListener('click',()=>setTimeout(refreshAll));
  document.addEventListener('keydown',()=>setTimeout(refreshAll),true);

  document.getElementById('pqa-cancel').addEventListener('click',()=>dialog.close());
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
        if(!codeSelect.value)throw new Error('No free code is available. Extend a range in the Chart of Accounts.');
        body.append('account_code',codeSelect.value);
      }
      const response=await fetch(brokerage?routes.brokerage:routes.party,{method:'POST',headers:{'Accept':'application/json','X-Requested-With':'XMLHttpRequest'},body});
      const result=await response.json().catch(()=>({}));
      if(!response.ok)throw new Error(Object.values(result.errors||{}).flat().join(' ')||result.message||'Unable to add this party.');
      const created=result.party;
      const party={id:created.id,code:created.account_code,name:created.name,type:created.type};
      known.push(party);
      if(codes[party.type])codes[party.type]=codes[party.type].filter(code=>code!==party.code);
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
