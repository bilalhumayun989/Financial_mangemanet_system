@props(['entries'])

<style>
  .eh-banner{display:flex;align-items:center;justify-content:space-between;gap:12px;flex-wrap:wrap;margin:0 0 12px;padding:10px 14px;border:1px solid #fcd34d;border-left:4px solid #f59e0b;border-radius:9px;background:#fffbeb;color:#78350f;font-size:12.5px}
  .eh-banner strong{color:#451a03}
  .eh-banner kbd,.eh-hint kbd{padding:1px 6px;border:1px solid #d6c08a;border-radius:4px;background:#fff;font:600 10.5px ui-monospace,monospace;color:#451a03}
  .eh-banner .eh-message{flex-basis:100%;color:#b45309;font-weight:600}
  .eh-hint{margin:10px 0 0;color:#64748b;font-size:11.5px}
  .eh-hint kbd{border-color:#cbd5e1;background:#f8fafc;color:#334155}
  form.eh-viewing input,form.eh-viewing select,form.eh-viewing textarea{background:#fffdf5!important;color:#475569!important}
</style>
<script>
(()=>{
  const records=@json($entries->values());
  const form=document.getElementById('entry-form');
  if(!form)return;
  window.entryHistoryEnabled=true;
  const page=()=>window.entryPage||{};
  const saveButton=document.getElementById('save-button');
  const deleteButton=document.getElementById('delete-button');

  const banner=document.createElement('div');
  banner.className='eh-banner';
  banner.hidden=true;
  banner.setAttribute('role','status');
  banner.setAttribute('aria-live','polite');
  form.prepend(banner);

  const hint=document.createElement('p');
  hint.className='eh-hint';
  hint.innerHTML='<kbd>F7</kbd> clear the form &nbsp;·&nbsp; <kbd>F8</kbd> previous saved records (<kbd>↑</kbd> older, <kbd>↓</kbd> newer, <kbd>Enter</kbd> edit, <kbd>Esc</kbd> back to your entry)';
  form.append(hint);

  let viewing=-1,ownForm=null,loadedForm=null,message='';

  const recordLabel=record=>record.voucher_number||record.contract_number||record.reference||record.delivery_order_number||`#${record.id}`;
  const recordDate=record=>{const [y,m,d]=String(record.entry_date||'').slice(0,10).split('-');return y?`${d}/${m}/${y}`:''};

  function capture(){
    return {
      fields:[...form.elements].map(element=>({element,value:element.value,checked:element.checked,readOnly:element.readOnly,disabled:element.disabled})),
      action:form.getAttribute('action'),
      saveText:saveButton?.textContent,
      deleteHidden:deleteButton?.hidden,
      dirty:form.dataset.dirty,
      state:page().getState?.(),
      focused:document.activeElement,
    };
  }
  function restore(snapshot){
    for(const field of snapshot.fields){
      const element=field.element;
      if(element.type==='checkbox'||element.type==='radio')element.checked=field.checked;
      else if(element.type!=='file')element.value=field.value;
      if('readOnly' in element)element.readOnly=field.readOnly;
      element.disabled=field.disabled;
      element.setCustomValidity?.('');
    }
    form.setAttribute('action',snapshot.action);
    if(saveButton&&snapshot.saveText!==undefined)saveButton.textContent=snapshot.saveText;
    if(deleteButton&&snapshot.deleteHidden!==undefined)deleteButton.hidden=snapshot.deleteHidden;
    form.dataset.dirty=snapshot.dirty??'false';
    page().setState?.(snapshot.state);
    page().refresh?.();
  }
  function lock(){
    for(const element of form.elements){
      if(element.type==='hidden')continue;
      if(element instanceof HTMLInputElement||element instanceof HTMLTextAreaElement)element.readOnly=true;
      else element.disabled=true;
    }
    form.classList.add('eh-viewing');
    if(form.contains(document.activeElement))document.activeElement.blur();
  }
  function renderBanner(){
    banner.hidden=viewing<0;
    if(viewing<0){form.classList.remove('eh-viewing');return}
    const record=records[viewing];
    const editable=page().canEdit?page().canEdit(record):true;
    banner.replaceChildren();
    const info=document.createElement('span');
    const title=document.createElement('strong');
    title.textContent=`Viewing saved record ${viewing+1} of ${records.length} · ${recordLabel(record)}`;
    info.append(title,` · ${recordDate(record)}${record.party?.name?` · ${record.party.name}`:''} (read only)`);
    const keys=document.createElement('span');
    keys.innerHTML='<kbd>↑</kbd> older &nbsp;<kbd>↓</kbd> newer &nbsp;'+(editable?'<kbd>Enter</kbd> edit this record &nbsp;':'')+'<kbd>Esc</kbd> back to your entry';
    banner.append(info,keys);
    if(message){
      const note=document.createElement('span');
      note.className='eh-message';
      note.textContent=message;
      banner.append(note);
    }
  }
  function show(index){
    if(!records.length){flash('No saved records yet.');return}
    if(index>=records.length){message='This is the oldest saved record.';renderBanner();return}
    if(ownForm===null)ownForm=capture();
    viewing=index;
    message='';
    restore(ownForm);
    page().clear?.({silent:true});
    page().load(records[index]);
    loadedForm=capture();
    lock();
    renderBanner();
    banner.scrollIntoView({block:'nearest',behavior:'smooth'});
  }
  function backToOwnForm(){
    if(ownForm===null)return;
    const snapshot=ownForm;
    viewing=-1;ownForm=null;loadedForm=null;message='';
    restore(snapshot);
    renderBanner();
    const focusTarget=snapshot.focused&&form.contains(snapshot.focused)&&!snapshot.focused.readOnly?snapshot.focused:page().firstField?.();
    focusTarget?.focus();
  }
  function editRecord(){
    const record=records[viewing];
    if(page().canEdit&&!page().canEdit(record)){message='This D.O. is confirmed and locked. It cannot be edited or deleted.';renderBanner();return}
    if(ownForm?.dirty==='true'&&!window.confirm('Discard the entry you were typing and edit this saved record?'))return;
    const snapshot=loadedForm;
    viewing=-1;ownForm=null;loadedForm=null;message='';
    restore(snapshot);
    renderBanner();
    page().firstField?.()?.focus();
  }
  function clearAll(){
    if(ownForm!==null){restore(ownForm);viewing=-1;ownForm=null;loadedForm=null;message='';renderBanner()}
    page().clear?.();
  }
  let flashTimer=null;
  function flash(text){
    banner.hidden=false;
    banner.replaceChildren(Object.assign(document.createElement('strong'),{textContent:text}));
    clearTimeout(flashTimer);
    flashTimer=setTimeout(()=>{if(viewing<0)banner.hidden=true},2500);
  }

  form.addEventListener('submit',event=>{
    if(viewing<0)return;
    event.preventDefault();
    event.stopImmediatePropagation();
    message='Press Enter to edit this record, or Esc to go back before saving.';
    renderBanner();
  },true);

  window.addEventListener('keydown',event=>{
    if(event.key==='F7'){
      event.preventDefault();event.stopImmediatePropagation();
      clearAll();
      return;
    }
    if(event.key==='F8'){
      event.preventDefault();event.stopImmediatePropagation();
      show(viewing<0?0:viewing+1);
      return;
    }
    if(viewing<0)return;
    if(event.ctrlKey||event.altKey||event.metaKey)return;
    const handled={
      ArrowUp:()=>show(viewing+1),
      ArrowDown:()=>viewing===0?backToOwnForm():show(viewing-1),
      Escape:backToOwnForm,
      Enter:editRecord,
    }[event.key];
    if(!handled)return;
    event.preventDefault();event.stopImmediatePropagation();
    handled();
  },true);

  // A link like ?record=123 (e.g. from Monthly Brokerage) opens that saved record read-only.
  // Adding &edit=1 (e.g. Edit in the Day Book) goes straight into edit mode when the record is editable.
  const linkParams=new URLSearchParams(window.location.search);
  const wantedRecord=linkParams.get('record');
  if(wantedRecord){
    document.addEventListener('DOMContentLoaded',()=>{
      const index=records.findIndex(record=>String(record.id)===wantedRecord);
      if(index<0){flash('That saved record was not found on this page.');return}
      show(index);
      if(linkParams.get('edit')==='1')editRecord();
    });
  }

  // Whole-number bag fields: no decimal point, sign or exponent.
  form.querySelectorAll('[data-whole-number]').forEach(input=>{
    input.addEventListener('keydown',event=>{if(['.',',','e','E','+','-'].includes(event.key))event.preventDefault()});
    input.addEventListener('input',()=>{
      if(input.value!==''&&!/^\d+$/.test(input.value)){input.value=String(Math.trunc(Math.abs(Number(input.value)))||'')}
    });
    input.addEventListener('paste',event=>{
      const text=(event.clipboardData||window.clipboardData).getData('text');
      if(!/^\d+$/.test(text.trim())){event.preventDefault();const digits=text.replace(/\D/g,'');if(digits)document.execCommand('insertText',false,digits)}
    });
  });
  // Money fields: at most two decimal places.
  form.querySelectorAll('[data-money]').forEach(input=>{
    input.addEventListener('keydown',event=>{if(['e','E','+','-'].includes(event.key))event.preventDefault()});
    input.addEventListener('input',()=>{
      const match=/^(\d*)[.,](\d{3,})$/.exec(input.value);
      if(match){input.value=`${match[1]}.${match[2].slice(0,2)}`}
    });
  });
})();
</script>
