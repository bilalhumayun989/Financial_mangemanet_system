@props(['entries', 'form' => 'entry-form', 'saveButton' => 'save-button', 'deleteButton' => 'delete-button'])

<style>
  .eh-banner{display:flex;align-items:center;justify-content:space-between;gap:12px;flex-wrap:wrap;margin:0 0 12px;padding:10px 14px;border:1px solid #fcd34d;border-left:4px solid #f59e0b;border-radius:9px;background:#fffbeb;color:#78350f;font-size:12.5px}
  .eh-banner[hidden]{display:none!important}
  .eh-banner strong{color:#451a03}
  .eh-banner kbd,.eh-hint kbd{padding:1px 6px;border:1px solid #d6c08a;border-radius:4px;background:#fff;font:600 10.5px ui-monospace,monospace;color:#451a03}
  .eh-banner .eh-message{flex-basis:100%;color:#b45309;font-weight:600}
  .eh-hint{margin:10px 0 0;color:var(--muted);font-size:11.5px}
  .eh-hint kbd{border-color:var(--line-strong);background:var(--surface);color:var(--text)}
  .eh-btn{display:inline-flex;align-items:center;gap:5px;margin:2px 4px 2px 0;padding:4px 9px;border:1px solid var(--line-strong);border-radius:6px;background:#fff;color:var(--text);font:600 11.5px Inter,Arial,sans-serif;cursor:pointer}
  .eh-btn:hover{border-color:var(--accent);background:var(--tint)}
  .eh-banner .eh-btn{border-color:#e7c873;color:#78350f}
  .eh-mac{display:block;margin-top:5px}
  @media print{.eh-banner,.eh-hint{display:none!important}}
  form.eh-viewing input,form.eh-viewing select,form.eh-viewing textarea{background:#fffdf5!important;color:var(--text)!important}
</style>
<script>
(()=>{
  const records=@json($entries->values());
  const form=document.getElementById(@json($form));
  if(!form)return;
  window.entryHistoryEnabled=true;
  const page=()=>window.entryPage||{};
  const saveButton=document.getElementById(@json($saveButton));
  const deleteButton=document.getElementById(@json($deleteButton));

  const banner=document.createElement('div');
  banner.className='eh-banner';
  banner.hidden=true;
  banner.setAttribute('role','status');
  banner.setAttribute('aria-live','polite');
  form.prepend(banner);

  const hint=document.createElement('p');
  hint.className='eh-hint';
  const keys=window.fmKeys||{isClear:e=>e.key==='F7',isHistory:e=>e.key==='F8',clearLabel:'<kbd>F7</kbd>',historyLabel:'<kbd>F8</kbd>'};
  // Each hint is also a button, so nothing depends on a key the keyboard may not send.
  const actionButton=(action,label)=>`<button type="button" class="eh-btn" data-eh-action="${action}">${label}</button>`;
  hint.innerHTML=actionButton('clear',`Clear form ${keys.clearLabel}`)+actionButton('history',`Previous record ${keys.historyLabel}`)
    +(keys.isMac?'<span class="eh-mac">To use F7 / F8 alone on this Mac: System Settings → Keyboard → Keyboard Shortcuts → Function Keys → turn on “Use F1, F2, etc. keys as standard function keys”.</span>':'');
  form.append(hint);

  let viewing=-1,ownForm=null,loadedForm=null,message='';

  const recordLabel=record=>record.voucher_number||record.contract_number||record.reference||record.delivery_order_number||`#${record.id}`;
  const recordDate=record=>{const [y,m,d]=String(record.entry_date||'').slice(0,10).split('-');return y?`${d}/${m}/${y}`:''};

  const {capture,restore}=window.fmFormState(form,saveButton,deleteButton);
  function lock(){
    for(const element of form.elements){
      if(element.type==='hidden'||element.dataset.ehAction)continue;
      if(element instanceof HTMLInputElement||element instanceof HTMLTextAreaElement)element.readOnly=true;
      else element.disabled=true;
    }
    form.classList.add('eh-viewing');
    if(form.contains(document.activeElement))document.activeElement.blur();
  }
  function renderBanner(){
    document.dispatchEvent(new Event('entry-history'));
    banner.hidden=viewing<0;
    if(viewing<0){form.classList.remove('eh-viewing');return}
    const record=records[viewing];
    const editable=window.fmAccess.edit&&(page().canEdit?page().canEdit(record):true);
    banner.replaceChildren();
    const info=document.createElement('span');
    const title=document.createElement('strong');
    title.textContent=`Previous record ${viewing+1} of ${records.length} · ${recordLabel(record)}`;
    info.append(title,` · ${recordDate(record)}${record.party?.name?` · ${record.party.name}`:''} (read only)`);
    const controls=document.createElement('span');
    controls.innerHTML=actionButton('older','<kbd>↑</kbd> Older')+actionButton('newer','<kbd>↓</kbd> Newer')+(editable?actionButton('edit','<kbd>Enter</kbd> Edit'):'')+actionButton('back','<kbd>Esc</kbd> Back to my entry');
    banner.append(info,controls);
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
    if(!window.fmAccess.edit){message='Your role can see this record but not edit it.';renderBanner();return}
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

  const actions={
    clear:clearAll,
    history:()=>show(viewing<0?0:viewing+1),
    older:()=>show(viewing+1),
    newer:()=>viewing===0?backToOwnForm():show(viewing-1),
    edit:editRecord,
    back:backToOwnForm,
  };
  const positionOf=id=>records.findIndex(record=>String(record.id)===String(id)||(record.lines||[]).some(line=>String(line.id)===String(id)));
  window.entryHistory={
    ...actions,
    open:id=>show(Math.max(0,positionOf(id))),
    count:records.length,
    isViewing:()=>viewing>=0,
    canEdit:()=>viewing>=0&&window.fmAccess.edit&&(page().canEdit?page().canEdit(records[viewing]):true),
  };
  // Keep the cursor in the user's field, so Back returns to exactly where they were typing.
  form.addEventListener('mousedown',event=>{if(event.target.closest?.('[data-eh-action]'))event.preventDefault()});
  form.addEventListener('click',event=>{
    const button=event.target.closest?.('[data-eh-action]');
    if(button)actions[button.dataset.ehAction]();
  });

  window.addEventListener('keydown',event=>{
    if(keys.isClear(event)){
      event.preventDefault();event.stopImmediatePropagation();
      actions.clear();
      return;
    }
    if(keys.isHistory(event)){
      event.preventDefault();event.stopImmediatePropagation();
      actions.history();
      return;
    }
    if(viewing<0)return;
    if(event.ctrlKey||event.altKey||event.metaKey)return;
    const handled={
      ArrowUp:actions.older,
      ArrowDown:actions.newer,
      Escape:actions.back,
      Enter:actions.edit,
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
      const index=positionOf(wantedRecord);
      if(index<0){flash('That saved record was not found on this page.');return}
      show(index);
      if(linkParams.get('edit')==='1')editRecord();
    });
  }

  // Whole-number and money input rules live in the main navigation script, for every page.
})();
</script>
