(()=>{
  const toolbar=document.querySelector('.page-toolbar');
  if(!toolbar)return;
  const menus=[...toolbar.querySelectorAll('.ptb-menu')];
  const recordPrintSources=new WeakMap();
  let activeRecord=-1;

  menus.forEach(menu=>{
    const trigger=menu.querySelector(':scope>button');
    trigger.addEventListener('click',()=>{
      const opening=!menu.classList.contains('open');
      menus.forEach(item=>{
        item.classList.remove('open');
        item.querySelector(':scope>button').setAttribute('aria-expanded','false');
      });
      menu.classList.toggle('open',opening);
      trigger.setAttribute('aria-expanded',String(opening));
    });
  });

  const focusFields=()=>[...document.querySelectorAll('main input:not([type=hidden]):not([disabled]),main select:not([disabled]),main textarea:not([disabled]),main button:not([disabled])')]
    .filter(element=>element.offsetParent!==null);
  const records=()=>[...document.querySelectorAll('.edit-entry,.purchase-edit,.cash-edit,.contract-edit,.party')];
  const entryForm=()=>document.querySelector('#entry-form,#cash-form');
  const historyList=()=>{
    const savedEntries=document.querySelector('#cash-ledger,#purchase-ledger,#sv-ledger,#contract-ledger,#pc-list,.pc-list,.bp-table-card,main .party-table');
    return savedEntries||document.querySelector('main table')||document.querySelector('main');
  };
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
    const popup=window.open('','_blank','width=440,height=720');
    if(!popup){
      window.alert('Allow pop-ups for this site to print the selected entry.');
      return;
    }

    const content=`<!doctype html><html lang="en"><head><meta charset="utf-8"><title>${escapeHtml(heading)} ${escapeHtml(identifier)}</title><style>
      @page{size:80mm 220mm;margin:4mm}*{box-sizing:border-box}body{width:72mm;margin:0 auto;color:#111;font:11px Arial,sans-serif}.receipt{text-align:center}.brand{font-size:11px;font-weight:700;letter-spacing:.04em}.receipt h1{font-size:15px;margin:7px 0}.number{font-size:12px;font-weight:700;padding:6px 0;border-top:1px dashed #555;border-bottom:1px dashed #555}.details{text-align:left;padding:7px 0}.detail{display:flex;justify-content:space-between;gap:8px;padding:3px 0;border-bottom:1px dotted #ccc}.detail span{color:#555}.detail strong{text-align:right;max-width:60%;overflow-wrap:anywhere}.lines{width:100%;border-collapse:collapse;text-align:left;margin:6px 0}.lines th,.lines td{padding:4px 2px;border-bottom:1px solid #ccc;vertical-align:top}.lines th{font-size:9px}.amount{text-align:right;white-space:nowrap}.total{display:flex;justify-content:space-between;padding:8px 0;border-top:1px solid #222;font-size:13px;font-weight:700}.currency{margin-top:5px;font-size:9px;color:#555}.footer{margin-top:12px;padding-top:7px;border-top:1px dashed #555;font-size:9px}@media print{body{width:72mm}}
      </style></head><body><main class="receipt"><div class="brand">Financial Management System</div><h1>${escapeHtml(heading)}</h1><div class="number">${escapeHtml(identifier)}</div><section class="details">${detailRows}</section>${lines?printLines.length?lines:`<table class="lines"><thead><tr><th>Method</th><th>Details</th><th class="amount">Amount</th></tr></thead><tbody>${lines}</tbody></table>`:''}<div class="total"><span>Total</span><span>${escapeHtml(formatMoney(total))}</span></div><div class="currency">All amounts in Rs</div><div class="footer">Printed ${escapeHtml(new Date().toLocaleDateString())}</div></main></body></html>`;
    popup.document.open();
    popup.document.write(content);
    popup.document.close();
    popup.focus();
    window.setTimeout(()=>popup.print(),250);
  }

  function addRecordPrintButtons(){
    if(document.querySelector('main')?.dataset.pageKey==='purchase-voucher')return;
    document.querySelectorAll('.print-entry[data-entry]').forEach(button=>{
      button.dataset.printRecord='true';
      recordPrintSources.set(button,button);
    });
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

  function downloadCsv(){
    const main=document.querySelector('main')||document.body;
    const sections=[];
    const tables=[...main.querySelectorAll('table')].filter(table=>!table.closest('form')&&table.getClientRects().length>0);
    tables.forEach((table,index)=>{
      const headerRow=table.querySelector('thead tr:last-child');
      if(!headerRow)return;
      const headerCells=[...headerRow.cells];
      const keepIndexes=headerCells.map((cell,cellIndex)=>({cell,cellIndex}))
        .filter(({cell})=>!/^(actions?|delete)$/i.test(cell.innerText.trim()))
        .map(({cellIndex})=>cellIndex);
      const expandedCells=row=>{
        const values=[];
        [...row.cells].forEach(cell=>{
          const value=cell.cloneNode(true);
          value.querySelectorAll('button,form,input,select,textarea').forEach(control=>control.remove());
          values.push(value.innerText||value.textContent||'');
          for(let span=1;span<cell.colSpan;span++)values.push('');
        });
        return values;
      };
      const rows=[[`Table ${index+1}`],keepIndexes.map(cellIndex=>csvCell(headerCells[cellIndex].innerText))];
      table.querySelectorAll('tbody tr:not(.empty-row),tfoot tr').forEach(row=>{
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

  function act(action){
    const form=document.querySelector('#entry-form,#cash-form');
    const search=document.querySelector('input[type=search]');
    const add=document.querySelector('#add-cash-line,#add-line,#add-voucher-line');
    const del=document.querySelector('#delete-button,#cash-delete');
    const newButton=document.querySelector('#new-button,#new-voucher-button,#new-purchase,#new-purchase-bottom,#new-contract,#new-contract-bottom,#new-cash-top,#new-cash-bottom');
    const hasRows=records().length>0;
    const hasAnyForm=!!document.querySelector('main form');
    const hasNew=!!newButton;
    const hasDelete=!!del||!!document.querySelector('.delete-entry,.purchase-delete,.cash-remove,.contract-delete,.party');
    const hasSearch=!!search;

    toolbar.querySelectorAll('[data-tool-action]').forEach(button=>{
      const currentAction=button.dataset.toolAction;
      button.disabled=(currentAction==='save'&&!hasAnyForm)||(currentAction==='new'&&!hasNew&&!hasAnyForm)||((currentAction==='delete'||currentAction==='delete-row')&&!hasDelete)||(currentAction==='edit'&&!hasRows)||(currentAction==='add-line'&&!add)||(currentAction==='remove-line'&&!add)||(currentAction==='clear-search'&&!hasSearch)||(['first','last','previous','next'].includes(currentAction)&&!hasRows)||(['next-field','previous-field'].includes(currentAction)&&!focusFields().length);
    });
    if(action==='save'){if(form)form.requestSubmit();else document.querySelector('main form')?.requestSubmit();}
    if(action==='new'){if(newButton)newButton.click();else document.querySelector('main form[method="get"]')?.reset();}
    if(action==='delete'){if(del&&!del.hidden)del.click();else document.querySelector('.delete-entry,.purchase-delete,.cash-remove')?.click();}
    if(action==='delete-row'){del&&!del.hidden?del.click():document.querySelector('.delete-entry,.purchase-delete,.cash-remove,.party')?.click();}
    if(action==='edit')records()[0]?.click();
    if(action==='print'||action==='pdf'){
      if(document.querySelector('main')?.dataset.pageKey==='purchase-voucher')window.print();
      else printCurrentEntry();
    }
    if(action==='csv')downloadCsv();
    if(action==='search'){
      if(search){search.focus();search.scrollIntoView({block:'center',behavior:'smooth'});}
      else document.querySelector('main input:not([type=hidden]),main select')?.focus();
    }
    if(action==='clear-search'&&search){search.value='';search.form?.requestSubmit();}
    if(action==='add-line'){if(add)add.click();else document.querySelector('main form input:not([type=hidden]),main form select')?.focus();}
    if(action==='remove-line')document.activeElement?.closest('tr')?.querySelector('.remove-row')?.click();
    if(['first','last','previous','next'].includes(action)){
      const rows=records();
      if(rows.length){
        const index=action==='first'?0:action==='last'?rows.length-1:Math.max(0,Math.min(rows.length-1,(activeRecord<0?(action==='previous'?rows.length:0):activeRecord)+(action==='next'?1:-1)));
        activeRecord=index;
        rows[index]?.click();
      }
    }
    if(action==='next-field'||action==='previous-field'){
      const fields=focusFields();
      const current=fields.indexOf(document.activeElement);
      const delta=action==='next-field'?1:-1;
      fields[Math.max(0,Math.min(fields.length-1,(current<0?0:current)+delta))]?.focus();
    }
    if(action==='dashboard')location.href=toolbar.dataset.dashboardUrl;
    if(action==='top')window.scrollTo({top:0,behavior:'smooth'});
    if(action==='help')document.getElementById('page-tool-help')?.showModal();
    if(action==='history'){
      const list=historyList();
      list?.scrollIntoView({block:'start',behavior:'smooth'});
      const listSearch=list?.querySelector('input[type="search"]')||document.querySelector('main input[type="search"]');
      listSearch?.focus({preventScroll:true});
    }
    menus.forEach(menu=>{
      menu.classList.remove('open');
      menu.querySelector(':scope>button').setAttribute('aria-expanded','false');
    });
  }

  document.addEventListener('click',event=>{
    const row=event.target.closest('.edit-entry,.purchase-edit,.cash-edit');
    if(row)activeRecord=records().indexOf(row);
  });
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
  document.addEventListener('keydown',event=>{
    if(event.key==='Escape'){
      menus.forEach(menu=>{
        menu.classList.remove('open');
        menu.querySelector(':scope>button').setAttribute('aria-expanded','false');
      });
    }
    const keys=window.fmKeys||{isClear:e=>e.key==='F7',isHistory:e=>e.key==='F8'};
    if(keys.isClear(event)&&entryForm()){
      event.preventDefault();
      act('new');
    }
    if(keys.isHistory(event)&&entryForm()){
      event.preventDefault();
      act('history');
    }
  });
  document.addEventListener('DOMContentLoaded',()=>{
    addRecordPrintButtons();
    const hint=document.querySelector('[data-tool-hint]');
    const clearKey=window.fmKeys?.clearLabel||'<kbd>F7</kbd>',historyKey=window.fmKeys?.historyLabel||'<kbd>F8</kbd>';
    if(hint){
      hint.innerHTML=window.entryHistoryEnabled
        ? `${clearKey} Clear form &nbsp;·&nbsp; ${historyKey} Previous saved records (<kbd>↑</kbd> older, <kbd>↓</kbd> newer, <kbd>Esc</kbd> back) &nbsp;·&nbsp; Use Export to PDF or Export CSV from the toolbar`
        : entryForm()
        ? `${clearKey} New entry / clear form &nbsp;·&nbsp; ${historyKey} View saved entries &nbsp;·&nbsp; Use Export to PDF or Export CSV from the toolbar`
        : 'Use Export to PDF to print or save as PDF, and Export CSV to download visible report data.';
      hint.hidden=false;
      document.body.append(hint);
    }
  });
})();
