(()=>{
  const toolbar=document.querySelector('.page-toolbar');
  if(!toolbar)return;
  const recordPrintSources=new WeakMap();

  const entryForm=()=>document.querySelector('#entry-form,#cash-form');
  const savedList=()=>document.querySelector('#cash-ledger,#purchase-ledger,#sv-ledger,#contract-ledger,.pc-list,.bp-table-card,.pt-list-card,.yq-table-panel');
  const escapeHtml=value=>String(value??'').replace(/[&<>"']/g,char=>({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[char]));
  const formatMoney=value=>{
    const amount=Number(value);
    return `Rs ${Number.isFinite(amount)?amount.toLocaleString('en-IN',{minimumFractionDigits:2,maximumFractionDigits:2}):'0.00'}`;
  };
  const formatDate=value=>{
    const [year,month,day]=String(value??'').slice(0,10).split('-');
    return year&&month&&day?`${day}/${month}/${year}`:'';
  };

  const formControlValue=control=>{
    if(control.type==='checkbox'){
      return control.checked?'Yes':'';
    }
    if(control.type==='radio'){
      return control.checked?control.value:'';
    }
    if(control.type==='date'){
      return formatDate(control.value);
    }
    if(control instanceof HTMLSelectElement){
      return control.selectedOptions[0]?.textContent.trim()||'';
    }
    return control.value.trim();
  };

  function printCurrentEntry(){
    const form=entryForm();
    if(!form){
      window.print();
      return;
    }

    const page=document.querySelector('main')?.dataset.pageKey||'entry';
    const formControls=[...form.querySelectorAll('input,select,textarea')];
    const details=formControls
      .filter(control=>!['hidden','button','submit','reset','image'].includes(control.type)&&!control.closest('table')&&!control.classList.contains('ss-input'))
      .map(control=>{
        const label=control.labels?.[0]||control.closest('.cv-field,.pv-field,.sv-field,.sc-field,.bp-field')?.querySelector('label');
        const name=control.name.replace(/\[\d+\]/g,'').replace(/[_-]+/g,' ').replace(/\b\w/g,char=>char.toUpperCase());
        const value=formControlValue(control);
        return {label:(label?.textContent||control.getAttribute('aria-label')||name).replace(/\s*\*+\s*$/,'').trim(),value};
      })
      .filter(({label,value})=>label&&value&&value!=='—'&&!/^select (method|account|party)$/i.test(value))
      .map(({label,value})=>[label,value]);
    const printLines=[...form.querySelectorAll('table')].flatMap(table=>{
      const headers=[...table.querySelectorAll('thead th')].map(cell=>cell.textContent.trim());
      const keptIndexes=headers.map((header,index)=>({header,index}))
        .filter(({header})=>header&&!/^(actions?|delete|remove)$/i.test(header));
      if(!keptIndexes.length){
        return [];
      }

      const rows=[...table.querySelectorAll('tbody tr')].map(row=>{
        const cells=[...row.cells];
        return keptIndexes.map(({index})=>{
          const cell=cells[index];
          const control=cell?.querySelector('input,select,textarea');
          return control?formControlValue(control):(cell?.textContent.trim()||'');
        });
      }).filter(row=>row.some(value=>value&&!/^select (method|account|party)$/i.test(value)));

      return rows.length?[{headers:keptIndexes.map(({header})=>header),rows}]:[];
    });
    const getValue=name=>formControls.find(control=>control.name===name)?.value||'';
    const amountText=form.querySelector('#cash-total-text,#total-text,.cv-total-box .amount,.sv-total-box .amount,.sc-total-box .amount')?.textContent.trim();
    const amountValue=getValue('amount')||amountText||'';
    const total=Number(String(amountValue).replace(/[^\d.-]/g,''));

    printRecord({
      header:{
        page,
        voucher_number:getValue('voucher_number'),
        delivery_order_number:getValue('delivery_order_number'),
        contract_number:getValue('contract_number'),
        reference:getValue('reference'),
      },
      details,
      printLines,
      total:Number.isFinite(total)?total:0,
    });
  }

  function printRecord(payload){
    const voucher=payload.header?payload:{header:payload,lines:[],total:payload.amount};
    const entry=voucher.header;
    const page=entry.page||'entry';
    const titles={'cash-payment':'Cash Payment Voucher','cash-receipt':'Cash Receipt Voucher','purchase-voucher':'Purchase Voucher','sale-voucher':'Sale Voucher / D.O.','purchase-contract':'Purchase Contract','sale-contract':'Sale Contract','journal-voucher':'Journal Voucher'};
    const heading=voucher.heading||titles[page]||page.replace(/-/g,' ').replace(/\b\w/g,char=>char.toUpperCase());
    const identifier=page==='sale-voucher'
      ?entry.delivery_order_number||entry.voucher_number||entry.contract_number||entry.reference||'—'
      :entry.voucher_number||entry.contract_number||entry.reference||entry.delivery_order_number||'—';
    const details=voucher.details||[
      ['Voucher / Contract No.',identifier],
      ['Date',formatDate(entry.entry_date)],
      ['Party',entry.party?.name],
      ['Broker',entry.broker?.name],
      ['Contract No.',entry.contract_number],
      ['D.O. No.',entry.delivery_order_number],
      ['Invoice No.',entry.inventory_number],
      ['Description',entry.line_narration||entry.description],
      ['Quality',entry.yarn_type],
      ['Quality Code',entry.quality_code],
      ['Quantity',entry.quantity],
      ['Unit Rate',entry.unit_price===null||entry.unit_price===undefined||entry.unit_price===''?'':formatMoney(entry.unit_price)],
      ['Payment Method',entry.payment_method],
      ['Notes',entry.notes],
    ].filter(([,value])=>value!==null&&value!==undefined&&String(value).trim()!=='');

    if(['sale-voucher','delivery-order'].includes(page)){
      if(!voucher.details){
        details.push(['Status',entry.confirmed_at?'Confirmed':'Draft']);
      }
    }

    const detailRows=details.map(([label,value])=>`<div class="detail"><span>${escapeHtml(label)}</span><strong>${escapeHtml(value)}</strong></div>`).join('');
    const voucherLines=Array.isArray(voucher.lines)?voucher.lines:[];
    const printLines=Array.isArray(voucher.printLines)?voucher.printLines:[];
    const lines=printLines.length
      ?printLines.map(({headers,rows})=>`<table class="lines"><thead><tr>${headers.map(header=>`<th>${escapeHtml(header)}</th>`).join('')}</tr></thead><tbody>${rows.map(row=>`<tr>${row.map(value=>`<td>${escapeHtml(value)}</td>`).join('')}</tr>`).join('')}</tbody></table>`).join('')
      :['cash-payment','cash-receipt'].includes(page)?voucherLines.map(line=>`<tr><td>${escapeHtml(line.payment_method||line.entry_type||'Method')}</td><td>${escapeHtml(line.line_narration||line.description||'')}</td><td class="amount">${escapeHtml(formatMoney(line.amount))}</td></tr>`).join(''):'';
    const total=voucher.total??entry.amount;
    const content=`<!doctype html><html lang="en"><head><meta charset="utf-8"><title>${escapeHtml(heading)} ${escapeHtml(identifier)}</title><style>
      @page{size:A4 portrait;margin:15mm}*{box-sizing:border-box}body{margin:0;color:#111;font:12pt Arial,sans-serif}.receipt{max-width:165mm;margin:0 auto;text-align:center}.brand{font-size:12pt;font-weight:700;letter-spacing:.04em}.receipt h1{font-size:20pt;margin:4mm 0}.number{font-size:14pt;font-weight:700;padding:3mm 0;border-top:1px solid #555;border-bottom:1px solid #555}.details{text-align:left;padding:4mm 0}.detail{display:flex;justify-content:space-between;gap:8mm;padding:2.5mm 0;border-bottom:1px solid #ddd}.detail span{color:#555}.detail strong{text-align:right;max-width:65%;overflow-wrap:anywhere}.lines{width:100%;border-collapse:collapse;text-align:left;margin:3mm 0}.lines th,.lines td{padding:2.5mm 1.5mm;border-bottom:1px solid #ccc;vertical-align:top}.lines th{font-size:10pt}.amount{text-align:right;white-space:nowrap}.total{display:flex;justify-content:space-between;padding:4mm 0;border-top:2px solid #222;font-size:15pt;font-weight:700}.currency{margin-top:2mm;font-size:9pt;color:#555}.footer{margin-top:8mm;padding-top:3mm;border-top:1px solid #555;font-size:9pt}
      </style></head><body><main class="receipt"><div class="brand">Financial Management System</div><h1>${escapeHtml(heading)}</h1><div class="number">${escapeHtml(identifier)}</div><section class="details">${detailRows}</section>${lines?printLines.length?lines:`<table class="lines"><thead><tr><th>Method</th><th>Details</th><th class="amount">Amount</th></tr></thead><tbody>${lines}</tbody></table>`:''}<div class="total"><span>Total</span><span>${escapeHtml(formatMoney(total))}</span></div><div class="currency">All amounts in Rs</div><div class="footer">Printed ${escapeHtml(new Date().toLocaleDateString())}</div></main></body></html>`;
    printPage(content);
  }

  // Prints from a hidden frame, so the browser's own print window is the only one that opens.
  function printPage(content){
    document.getElementById('print-frame')?.remove();
    const frame=document.createElement('iframe');
    frame.id='print-frame';
    frame.title='Print';
    frame.tabIndex=-1;
    frame.setAttribute('aria-hidden','true');
    frame.style.cssText='position:fixed;right:0;bottom:0;width:0;height:0;border:0;visibility:hidden';
    frame.srcdoc=content;
    frame.addEventListener('load',()=>{
      frame.contentWindow.focus();
      frame.contentWindow.print();
    },{once:true});
    document.body.append(frame);
  }

  function addRecordPrintButtons(){
    // These two pages print their own D.O. / Godown Inward sheet.
    if(['purchase-voucher','sale-voucher'].includes(document.querySelector('main')?.dataset.pageKey))return;
    document.querySelectorAll('.edit-entry[data-entry],.purchase-edit[data-entry],.cash-edit[data-voucher],.contract-edit[data-entry]').forEach(source=>{
      if(source.parentElement.querySelector('[data-print-record]'))return;
      const button=document.createElement('button');
      button.type='button';
      button.className=source.className.replace(/\b(edit-entry|purchase-edit|cash-edit|contract-edit|del|danger)\b/g,'').trim();
      button.dataset.printRecord='true';
      button.textContent='Print';
      button.setAttribute('aria-label','Print this saved entry');
      recordPrintSources.set(button,source);
      source.insertAdjacentElement('afterend',button);
    });
  }

  function csvCell(value){
    let text=String(value??'').replace(/\s+/g,' ').trim();
    if(/^[\t\r ]*[=+@-]/.test(text)&&!/^-\d+(?:\.\d+)?$/.test(text)){
      text="'"+text;
    }
    return `"${text.replace(/"/g,'""')}"`;
  }

  const exportTables=main=>[...main.querySelectorAll('table')].filter(table=>!table.closest('form')&&table.getClientRects().length>0);
  function hasExportData(){
    const main=document.querySelector('main')||document.body;
    return exportTables(main).some(table=>table.querySelector('thead')&&[...table.querySelectorAll('tbody tr:not(.empty-row)')].some(row=>!row.hidden&&row.cells.length>1))
      ||!!main.querySelector('.account-row,.rp-stat');
  }

  function downloadCsv(){
    const main=document.querySelector('main')||document.body;
    const sections=[];
    const tables=exportTables(main);
    tables.forEach((table,index)=>{
      const headerRow=table.querySelector('thead tr:last-child');
      if(!headerRow)return;
      const headerCells=[...headerRow.cells];
      const keepIndexes=headerCells.map((cell,cellIndex)=>({cell,cellIndex}))
        .filter(({cell})=>!/^(actions?|delete|update)$/i.test(cell.innerText.trim()))
        .map(({cellIndex})=>cellIndex);
      const expandedCells=row=>{
        const values=[];
        [...row.cells].forEach(cell=>{
          const value=cell.cloneNode(true);
          const editable=cell.querySelector('input:not([type=hidden])');
          if(editable&&!cell.innerText.trim())value.textContent=editable.value;
          value.querySelectorAll('button,form,input,select,textarea').forEach(control=>control.remove());
          values.push(value.innerText||value.textContent||'');
          for(let span=1;span<cell.colSpan;span++)values.push('');
        });
        return values;
      };
      const rows=[[`Table ${index+1}`],keepIndexes.map(cellIndex=>csvCell(headerCells[cellIndex].innerText))];
      table.querySelectorAll('tbody tr:not(.empty-row),tfoot tr').forEach(row=>{
        if(row.hidden)return;
        const cells=expandedCells(row);
        if(cells.length)rows.push(keepIndexes.map(cellIndex=>csvCell(cells[cellIndex]||'')));
      });
      if(rows.length>2)sections.push(rows.map(row=>row.join(',')).join('\r\n'));
    });

    const accounts=[...main.querySelectorAll('.account-row')];
    if(!sections.length&&accounts.length){
      const rows=[['Account Group','Account Code','Account Name']];
      let group='';
      accounts.forEach(row=>{
        const nextGroup=row.previousElementSibling?.classList.contains('account-group')?row.previousElementSibling.innerText.trim():group;
        if(nextGroup)group=nextGroup;
        rows.push([group,row.querySelector('.account-code')?.innerText||'',row.querySelector('span:last-child')?.innerText||''].map(csvCell));
      });
      sections.push(rows.map(row=>row.join(',')).join('\r\n'));
    }

    const stats=[...main.querySelectorAll('.rp-stat')];
    if(!sections.length&&stats.length){
      const rows=[['Metric','Value'],...stats.map(stat=>[stat.querySelector('span')?.innerText||'',stat.querySelector('strong')?.innerText||''].map(csvCell))];
      sections.push(rows.map(row=>row.join(',')).join('\r\n'));
    }
    if(!sections.length){
      window.alert('There is no visible report or saved-entry data to export.');
      return;
    }

    const filename=(main.querySelector('h1')?.innerText||document.title||'export').trim().replace(/[^a-z0-9]+/gi,'-').replace(/^-|-$/g,'').toLowerCase()||'export';
    const blob=new Blob(['\ufeff'+sections.join('\r\n\r\n')],{type:'text/csv;charset=utf-8'});
    const link=document.createElement('a');
    const downloadUrl=URL.createObjectURL(blob);
    link.href=downloadUrl;
    link.download=`${filename}.csv`;
    document.body.append(link);
    link.click();
    link.remove();
    window.setTimeout(()=>URL.revokeObjectURL(downloadUrl),1000);
  }

  // The form that Save and New work on: only the page's own entry form, never a Post / Confirm / Delete form in a list.
  const saveForm=()=>document.querySelector('#entry-form,#cash-form,#party-form,.yq-create form');
  // The filter form of a report (always GET, so it can never change saved data).
  const filterForm=()=>[...document.querySelectorAll('main form')].find(form=>form.method==='get'&&form.matches('.rp-params,.rp-filter,.db-params,.sl-params,.fs-filter,.ye-filter')&&form.getClientRects().length>0);
  const newButton=()=>document.querySelector('#new-button,#new-voucher-button,#new-purchase-bottom,#new-contract-bottom,#new-cash-bottom');
  const deleteButton=()=>document.querySelector('#delete-button,#cash-delete');
  const addLineButton=()=>document.querySelector('#add-cash-line');
  const history=()=>window.entryHistory;
  const viewing=()=>!!history()?.isViewing();
  const editingSaved=()=>{const button=deleteButton();return !!button&&!button.hidden&&!viewing()};

  // Parties have no F8 viewer: Previous / Next step through the saved list instead.
  const partyCards=()=>[...document.querySelectorAll('[data-list-row]:not([hidden]) .pt-party')];
  const openCard=()=>partyCards().findIndex(card=>card.classList.contains('selected'));

  // Undo / Redo: a snapshot of the whole form after each change, until it is saved.
  const undoStack=[],redoStack=[];
  let formState=null,present=null,settleTimer=null;
  const signature=snapshot=>JSON.stringify([snapshot.action,snapshot.fields.filter(({element})=>element.tagName!=='BUTTON'&&!element.classList.contains('ss-input')).map(({value,checked})=>[value,checked])]);
  function recordChange(){
    clearTimeout(settleTimer);settleTimer=null;
    if(!formState||viewing())return;
    const snapshot=formState.capture();
    if(present&&signature(snapshot)===signature(present)){present=snapshot;return}
    if(present){undoStack.push(present);if(undoStack.length>100)undoStack.shift();redoStack.length=0}
    present=snapshot;
    refresh();
  }
  function queueRecord(){
    if(!formState)return;
    clearTimeout(settleTimer);
    settleTimer=setTimeout(recordChange,350);
  }
  function step(from,to){
    recordChange();
    if(!from.length)return;
    to.push(present);
    formState.restore(from.pop());
    present=formState.capture();
  }

  // When each action can really do something on this page, at this moment.
  const available={
    new:()=>!!saveForm(),
    save:()=>!!saveForm()&&!viewing(),
    clear:()=>saveForm()?.dataset.dirty==='true'&&!viewing()&&!editingSaved(),
    cancel:()=>viewing()||editingSaved(),
    delete:editingSaved,
    undo:()=>!viewing()&&undoStack.length>0,
    redo:()=>!viewing()&&redoStack.length>0,
    history:()=>history()?history().count>0:partyCards().length>0&&openCard()!==0,
    newer:()=>history()?viewing():openCard()>=0&&openCard()<partyCards().length-1,
    edit:()=>viewing()&&history().canEdit(),
    'add-line':()=>!!addLineButton()&&!viewing(),
    list:()=>!!savedList(),
    run:()=>!!filterForm(),
    'reset-filters':()=>[...new URLSearchParams(location.search).keys()].some(key=>key!=='statement'),
    'go-back':()=>window.history.length>1,
    refresh:()=>true,
    pdf:()=>entryForm()?viewing()||editingSaved()||entryForm().dataset.dirty==='true':hasExportData()||!!document.querySelector('main .rp-paper,main .db-paper,main .sl-paper,main.dash'),
    csv:hasExportData,
    help:()=>true,
  };
  function refresh(){
    toolbar.querySelectorAll('[data-tool-action]').forEach(button=>{
      const action=button.dataset.toolAction;
      button.disabled=!available[action]?.();
      if(action==='save')button.querySelector('span').textContent=editingSaved()?'Update':'Save';
    });
  }
  let refreshQueued=false;
  function queueRefresh(){
    if(refreshQueued)return;
    refreshQueued=true;
    setTimeout(()=>{refreshQueued=false;refresh()});
  }

  const run={
    new:()=>{
      if(history())history().clear();
      else if(newButton())newButton().click();
      else{const form=saveForm();form.querySelectorAll('input:not([type=hidden])').forEach(input=>{input.value=''});form.dataset.dirty='false';form.querySelector('input:not([type=hidden])')?.focus()}
    },
    clear:()=>run.new(),
    cancel:()=>viewing()?history().back():run.new(),
    undo:()=>step(undoStack,redoStack),
    redo:()=>step(redoStack,undoStack),
    save:()=>saveForm().requestSubmit(),
    delete:()=>deleteButton().click(),
    history:()=>history()?history().older():partyCards()[openCard()<0?0:openCard()-1].click(),
    newer:()=>history()?history().newer():partyCards()[openCard()+1].click(),
    edit:()=>history().edit(),
    'add-line':()=>addLineButton().click(),
    list:()=>{
      savedList().scrollIntoView({block:'start',behavior:'smooth'});
      savedList().querySelector('input[type="search"]')?.focus({preventScroll:true});
    },
    run:()=>filterForm().requestSubmit(),
    'reset-filters':()=>{
      const statement=new URLSearchParams(location.search).get('statement');
      location.href=location.pathname+(statement?`?statement=${encodeURIComponent(statement)}`:'');
    },
    'go-back':()=>window.history.back(),
    refresh:()=>location.reload(),
    pdf:()=>{
      if(window.entryPage?.print)window.entryPage.print();
      else if(document.querySelector('main')?.dataset.pageKey==='purchase-voucher')window.print();
      else printCurrentEntry();
    },
    csv:downloadCsv,
    help:()=>document.getElementById('page-tool-help')?.showModal(),
  };
  function act(action){
    // Keep what was typed until now as its own step, so Undo brings it back after New, Clear or Cancel.
    if(!['undo','redo'].includes(action))recordChange();
    if(available[action]?.())run[action]();
    queueRecord();
    queueRefresh();
  }

  document.addEventListener('click',event=>{
    const button=event.target.closest('[data-tool-action]');
    if(button)act(button.dataset.toolAction);
  });
  document.addEventListener('click',event=>{
    const button=event.target.closest('[data-print-record]');
    if(!button)return;
    const source=recordPrintSources.get(button);
    if(!source)return;
    const serialized=source.dataset.voucher||source.dataset.entry;
    try{
      printRecord(JSON.parse(serialized));
    }catch(error){
      window.alert('Unable to read this saved entry for printing. Reload the page and try again.');
    }
  });
  // Keep the cursor in the field while a toolbar button is clicked.
  toolbar.addEventListener('mousedown',event=>{if(event.target.closest('[data-tool-action]'))event.preventDefault()});
  document.addEventListener('keydown',event=>{
    if(!formState||viewing()||event.altKey||!(event.ctrlKey||event.metaKey)||!['z','y'].includes(event.key.toLowerCase()))return;
    if(event.target!==document.body&&!saveForm().contains(event.target))return;
    event.preventDefault();
    act(event.key.toLowerCase()==='y'||event.shiftKey?'redo':'undo');
  });
  document.addEventListener('keydown',event=>{
    const keys=window.fmKeys||{isClear:e=>e.key==='F7',isHistory:e=>e.key==='F8'};
    if(keys.isClear(event)&&saveForm()){
      event.preventDefault();
      act('new');
    }
    if(keys.isHistory(event)&&savedList()){
      event.preventDefault();
      act('list');
    }
  });
  document.addEventListener('DOMContentLoaded',()=>{
    addRecordPrintButtons();
    const form=saveForm();
    if(form){
      form.addEventListener('input',()=>{form.dataset.dirty='true'});
      formState=window.fmFormState(form,document.querySelector('#save-button,#cash-save'),deleteButton());
      // Wait for the page to finish preparing its fields, then remember the starting point.
      setTimeout(()=>{present=viewing()?null:formState.capture()},150);
      ['input','change','click','keyup'].forEach(type=>document.addEventListener(type,queueRecord));
    }
    refresh();
    ['click','input','change','keyup','entry-history'].forEach(type=>document.addEventListener(type,queueRefresh));
    const removeButton=deleteButton();
    if(removeButton)new MutationObserver(queueRefresh).observe(removeButton,{attributes:true,attributeFilter:['hidden']});
    if(saveForm())new MutationObserver(queueRefresh).observe(saveForm(),{attributes:true,attributeFilter:['data-dirty']});
    const hint=document.querySelector('[data-tool-hint]');
    const clearKey=window.fmKeys?.clearLabel||'<kbd>F7</kbd>',historyKey=window.fmKeys?.historyLabel||'<kbd>F8</kbd>';
    if(hint){
      hint.innerHTML=window.entryHistoryEnabled
        ? `${clearKey} Clear form &nbsp;·&nbsp; ${historyKey} Previous saved records (<kbd>↑</kbd> older, <kbd>↓</kbd> newer, <kbd>Esc</kbd> back)`
        : saveForm()
        ? `${clearKey} New entry / clear form &nbsp;·&nbsp; ${historyKey} Go to the saved list`
        : 'Use Print / PDF and Export CSV on top to print or download what you see.';
      hint.hidden=false;
      document.body.append(hint);
    }
  });
})();
