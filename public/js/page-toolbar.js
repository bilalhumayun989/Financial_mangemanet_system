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
      return control.value===''?'':control.selectedOptions[0]?.textContent.trim()||'';
    }
    return control.value.trim();
  };

  /** What is on the form now: typed, or the saved record that is open. */
  function formPaper(){
    const form=entryForm();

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

    return recordPaper({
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

  function recordPaper(payload){
    const voucher=payload.header?payload:{header:payload,lines:[],total:payload.amount};
    const entry=voucher.header;
    const page=entry.page||'entry';
    const titles={'cash-payment':'Cash Payment Voucher','cash-receipt':'Cash Receipt Voucher','purchase-voucher':'Purchase Voucher','sale-voucher':'Sale Voucher / D.O.','purchase-contract':'Purchase Contract','sale-contract':'Sale Contract','journal-voucher':'Journal Voucher'};
    const heading=voucher.heading||titles[page]||page.replace(/-/g,' ').replace(/\b\w/g,char=>char.toUpperCase());
    const identifier=page==='sale-voucher'
      ?entry.delivery_order_number||entry.voucher_number||entry.contract_number||entry.reference||''
      :entry.voucher_number||entry.contract_number||entry.reference||entry.delivery_order_number||'';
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
    return {
      title:`${heading} ${identifier}`.trim(),
      padding:'15mm 22.5mm',
      css:`.page{font-size:12pt}h1{padding-bottom:5mm;font-size:20pt;text-align:center}.number{margin-bottom:4mm;padding:3mm 0;border-top:1px solid #555;border-bottom:1px solid #555;font-size:14pt;font-weight:700;text-align:center}.detail{display:flex;justify-content:space-between;gap:8mm;padding:2.5mm 0;border-bottom:1px solid #ddd}.detail span{color:#555}.detail strong{text-align:right;max-width:65%;overflow-wrap:anywhere}.lines{width:100%;border-collapse:collapse;margin:7mm 0 3mm}.lines th,.lines td{padding:2.5mm 1.5mm;border-bottom:1px solid #ccc;vertical-align:top;text-align:left}.lines th{font-size:10pt}.lines .amount{text-align:right;white-space:nowrap}.total{display:flex;justify-content:space-between;margin-top:4mm;padding:4mm 0;border-top:2px solid #222;font-size:15pt;font-weight:700}`,
      flow:`<h1>${escapeHtml(heading)}</h1>${identifier?`<div class="number">${escapeHtml(identifier)}</div>`:''}${detailRows}${lines?printLines.length?lines:`<table class="lines"><thead><tr><th>Method</th><th>Details</th><th class="amount">Amount</th></tr></thead><tbody>${lines}</tbody></table>`:''}<div class="total"><span>Total</span><span>${escapeHtml(formatMoney(total))}</span></div>`,
    };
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

  // Print, Download PDF and Export CSV all use the same data: the page's title, period, totals and tables, never the web page itself.
  const cleanText=value=>String(value??'').replace(/\s+/g,' ').trim();
  const droppedColumn=/^(actions?|select|delete|update|edit|confirm|print)$/i;
  const isMoney=/^-?(?:Rs\s*)?-?[\d,]*\d(?:\.\d+)?(?:\s*(?:Dr|Cr))?$/i;

  /** The text of a cell as it is saved (not in the capitals of the screen style), without buttons, forms and hidden parts. */
  function plainText(node){
    if(node.nodeType===Node.TEXT_NODE)return node.textContent;
    if(node.nodeType!==Node.ELEMENT_NODE)return '';
    if(node.matches('input:not([type=hidden]):not([type=checkbox]):not([type=radio]),textarea'))return ` ${node.value} `;
    if(node.matches('select'))return ` ${node.selectedOptions[0]?.textContent||''} `;
    if(node.matches('button,form,input,script,style,svg,.do-confirm-form')||node.hidden||/^confirm on dashboard$/i.test(node.textContent.trim()))return '';
    if(node.tagName==='BR')return ' ';
    const text=[...node.childNodes].map(plainText).join('');
    return getComputedStyle(node).display==='inline'?text:` ${text} `;
  }
  const textOf=node=>node?cleanText(plainText(node)):'';
  // 4,708.000 bags is written 4,708, and a finished D.O. shows only its last step.
  const tidyValue=value=>/^-?[\d,]+\.000$/.test(value)?value.slice(0,-4):value.replace(/^Confirmed Work complete$/,'Work complete');

  const reportTables=main=>[...main.querySelectorAll('table')].filter(table=>
    !table.closest('form,dialog,details:not([open]),.coa-management,.ye-audit-history,[id$="print-sheet"]')&&table.getClientRects().length>0);

  function readTable(table){
    const headerRow=table.querySelector('thead tr:last-child');
    if(!headerRow)return null;
    const headerCells=[...headerRow.cells];
    const keptIndexes=headerCells.map((cell,index)=>index).filter(index=>!droppedColumn.test(cleanText(headerCells[index].textContent)));
    const headers=keptIndexes.map(index=>{
      const cell=headerCells[index],text=textOf(cell).replace(/^@/,'Rate');
      return {text,numeric:['right','end'].includes(getComputedStyle(cell).textAlign)||cell.classList.contains('num')||/^(amount|bags|saved entries)\b/i.test(text)};
    });
    const rows=[];
    let emptyText='';
    [...table.rows].filter(row=>row.parentElement.tagName!=='THEAD'&&!row.hidden).forEach(row=>{
      const cells=[...row.cells];
      if(row.matches('.empty-row,.empty')||(cells.length===1&&/^no\b/i.test(textOf(cells[0])))){
        emptyText=textOf(cells[0]);
        return;
      }
      if(cells.length===1&&headerCells.length>1){
        const text=textOf(cells[0]);
        if(text)rows.push({kind:'group',cells:[{text,span:headers.length}]});
        return;
      }
      const kept=[];
      let column=0;
      cells.forEach(cell=>{
        const covered=keptIndexes.filter(index=>index>=column&&index<column+cell.colSpan).length;
        column+=cell.colSpan;
        if(covered)kept.push({text:tidyValue(textOf(cell)),span:covered});
      });
      if(!kept.some(({text})=>text))return;
      const isTotal=row.parentElement.tagName==='TFOOT'||cells[0].colSpan>1;
      rows.push({kind:isTotal?'total':/group/.test(row.className)?'group':'normal',cells:kept});
    });
    return {title:sectionTitle(table),headers,rows,emptyText};
  }

  /** The heading written above a table on the page. */
  function sectionTitle(table){
    const main=table.closest('main');
    for(let node=table;node&&node!==main;node=node.parentElement){
      for(let before=node.previousElementSibling;before;before=before.previousElementSibling){
        if(before.tagName==='TABLE'||before.querySelector('table'))break;
        const heading=before.matches('h2,h3')?before:before.querySelector('h2,h3');
        if(heading)return textOf(heading);
      }
    }
    return '';
  }

  function readParties(main){
    const cards=[...main.querySelectorAll('[data-list-row]:not([hidden]) .pt-party[data-party]')];
    if(!cards.length)return null;
    const rows=cards.map(card=>{
      const party=JSON.parse(card.dataset.party);
      return {kind:'normal',cells:[party.account_code,party.name,party.type,party.phone,party.city,party.address,Number(party.opening_balance||0).toLocaleString('en-US',{minimumFractionDigits:2,maximumFractionDigits:2})]
        .map(value=>({text:cleanText(value),span:1}))};
    });
    return {title:'',headers:['A/C Code','Name','Type','Phone','City','Address','Opening Balance (Rs)'].map((text,index)=>({text,numeric:index===6})),rows,emptyText:''};
  }

  /** Saved purchase contracts are shown as cards, not as a table. */
  function readContracts(main){
    const cards=[...main.querySelectorAll('.pc-contract-card[data-list-row]:not([hidden])')];
    if(!cards.length)return null;
    const rows=cards.map(card=>{
      const entry=JSON.parse(card.querySelector('[data-entry]').dataset.entry);
      const [supplier,broker]=[...card.querySelectorAll('.pc-party-item strong')].map(textOf);
      const [bags,rate,value]=[...card.querySelectorAll('.pc-card-metric strong')].map(textOf);
      return {kind:'normal',cells:[formatDate(card.dataset.listDate),textOf(card.querySelector('.pc-card-id')),supplier,broker,entry.yarn_type,entry.quality_code,entry.description,bags,rate,value]
        .map(text=>({text:cleanText(text),span:1}))};
    });
    return {title:'',headers:['Date','Contract No.','Supplier','Broker','Yarn Quality','SKU','Description','Bags','Rate (Rs)','Amount (Rs)'].map((text,index)=>({text,numeric:index>6})),rows,emptyText:''};
  }

  /** The dates and filters the shown figures were made with. */
  function reportPeriod(main){
    const parts=[];
    const add=value=>{const text=cleanText(value);if(text&&!parts.includes(text))parts.push(text)};
    const range=[...main.querySelectorAll('.rp-date-row span')].map(textOf);
    if(range.length===2){
      add(`From ${range[0].replace(/^from\s*/i,'')} to ${range[1].replace(/^to\s*/i,'')}`);
      const query=new URLSearchParams(location.search);
      [['quality','Quality'],['rate','Rate'],['invoice','Invoice']].forEach(([key,label])=>{const value=cleanText(query.get(key));if(value&&value!=='%')add(`${label}: ${value}`)});
    }
    add(textOf(main.querySelector('.rp-paper-head p')));
    const dayBook=textOf(main.querySelector('.db-paper-head .meta')).match(/^(\S+)\s+TO\s+(\S+)/i);
    if(dayBook)add(`From ${dayBook[1]} to ${dayBook[2]}`);
    add(textOf(main.querySelector('.sl-paper-head > div:first-child')).replace(/^statement of account\s*/i,''));
    add(textOf(main.querySelector('.coa-document-meta')).replace(/^.*?(?=code range)/i,''));
    add(textOf(main.querySelector('.ye-period strong')));
    add(textOf(main.querySelector('.ye-period .ye-status')));
    const form=main.querySelector('.fs-filter,.rp-filter');
    if(form){
      const from=formatDate(form.querySelector('[name=from]')?.defaultValue),to=formatDate(form.querySelector('[name=to]')?.defaultValue);
      if(from&&to)add(`From ${from} to ${to}`);
      else if(to)add(`As of ${to}`);
      else if(from)add(`From ${from}`);
    }
    main.querySelectorAll('.fs-note,.rp-hint').forEach(note=>{if(/^(showing|trial balance for)\b/i.test(textOf(note)))add(textOf(note))});
    if(main.matches('.dash'))add([textOf(main.querySelector('.range-btn.active')),textOf(main.querySelector('.dash-date-chip'))].filter(Boolean).join(' · '));
    return parts;
  }

  function reportTotals(main){
    const money=value=>tidyValue(value.replace(/^(-?)([\d,.]+) Rs$/,'Rs $1$2'));
    const totals=[...main.querySelectorAll('.rp-stat,.fs-stat,.ye-result')].map(stat=>[textOf(stat.querySelector('span')),money(textOf(stat.querySelector('strong')))]);
    main.querySelectorAll('.metric-card').forEach(card=>{
      const label=textOf(card.querySelector('.metric-label')),note=textOf(card.querySelector('.sub-label'));
      totals.push([/^(loss|profit)$/i.test(note)?`${label} (${note})`:label,money(textOf(card.querySelector('.metric-amt')))]);
    });
    main.querySelectorAll('.rp-hint').forEach(hint=>{
      const total=textOf(hint).match(/^([^:]+):\s*(Rs [\d,.-]+)$/);
      if(total)totals.push([total[1],total[2]]);
    });
    return totals.filter(([label,value])=>label&&value);
  }

  function reportTitle(main){
    if(main.matches('.dash'))return 'Dashboard Summary';
    if(main.matches('.pt-wrap'))return 'Parties List';
    const pageTitle=textOf(main.querySelector('h1'))||document.title;
    const paperTitle=textOf(main.querySelector('.rp-paper-head h2'));
    // The stock history of one quality is opened from the Stock Report and has its own heading.
    return /^stock history$/i.test(paperTitle)?'Stock History':pageTitle;
  }

  function collectReport(){
    const main=document.querySelector('main')||document.body;
    const sections=[...reportTables(main).map(readTable),main.matches('.pt-wrap')?readParties(main):null,readContracts(main)].filter(Boolean);
    const title=reportTitle(main);
    return {
      title,
      period:reportPeriod(main),
      account:textOf(main.querySelector('.sl-party-row')),
      totals:reportTotals(main),
      sections:sections.map(section=>({...section,title:sections.length>1&&section.title.toLowerCase()!==title.toLowerCase()?section.title:''})),
    };
  }
  const printedOn=()=>formatDate(new Date(Date.now()-new Date().getTimezoneOffset()*60000).toISOString());

  function reportPaper(){
    const report=collectReport();
    const columns=Math.max(1,...report.sections.map(({headers})=>headers.length));
    const landscape=columns>7;
    const size=columns>11?7:columns>7?8:9.5;
    const table=({title,headers,rows,emptyText})=>{
      const body=rows.map(({kind,cells})=>{
        let column=0;
        return `<tr class="${kind}">${cells.map(({text,span})=>{
          const numeric=kind!=='group'&&headers[column]?.numeric&&(span===1);
          column+=span;
          const short=numeric||/^(?:\d{2}\/\d{2}\/\d{4}|\+?[\d ]+)$/.test(text);
          return `<td${span>1?` colspan="${span}"`:''} class="${numeric?'num ':''}${short?'short':''}">${escapeHtml(text)}</td>`;
        }).join('')}</tr>`;
      }).join('')||`<tr><td class="none" colspan="${headers.length}">${escapeHtml(emptyText||'No records for this selection.')}</td></tr>`;
      return `${title?`<h2>${escapeHtml(title)}</h2>`:''}<table><thead><tr>${headers.map(({text,numeric})=>`<th${numeric?' class="num"':''}>${escapeHtml(text)}</th>`).join('')}</tr></thead><tbody>${body}</tbody></table>`;
    };
    return {
      title:report.title,
      landscape,
      padding:'12mm 10mm 15mm',
      css:`.page{font-size:${size}pt;line-height:1.35}
      header{text-align:center;padding-bottom:3mm;margin-bottom:4mm;border-bottom:1.5pt solid #111}h1{margin-bottom:1.5mm;font-size:17pt}.period{font-size:10pt}.printed{margin-top:1mm;font-size:8.5pt;color:#555}
      .account{margin-bottom:4mm;font-size:10.5pt;font-weight:700}
      .totals{display:flex;flex-wrap:wrap;gap:2mm;margin-bottom:4mm}.totals div{flex:1 1 38mm;padding:2mm 3mm;border:.5pt solid #999}.totals span{display:block;font-size:8pt;color:#555}.totals strong{font-size:10.5pt;white-space:nowrap}
      h2{padding:5mm 0 2mm;font-size:12pt}
      table{width:100%;border-collapse:collapse}th,td{padding:${landscape?'1.1mm 1.2mm':'1.5mm 1.8mm'};border:.5pt solid #999;text-align:left;vertical-align:top;overflow-wrap:break-word}th{background:#e8ebef;font-weight:700;vertical-align:bottom}.num{text-align:right}.short{white-space:nowrap}
      .group td{background:#f4f5f7;font-weight:700}.total td{font-weight:700;border-top:1pt solid #111;background:#fafafa}td.none{padding:5mm;text-align:center;color:#555}`,
      flow:`<header><h1>${escapeHtml(report.title)}</h1>${report.period.length?`<div class="period">${escapeHtml(report.period.join(' · '))}</div>`:''}<div class="printed">Printed ${escapeHtml(printedOn())}</div></header>${report.account?`<div class="account">${escapeHtml(report.account)}</div>`:''}${report.totals.length?`<section class="totals">${report.totals.map(([label,value])=>`<div><span>${escapeHtml(label)}</span><strong>${escapeHtml(value)}</strong></div>`).join('')}</section>`:''}${report.sections.map(table).join('')}`,
    };
  }

  // The paper of this page: the page's own sheet (D.O., Godown Inward), its form, or its report.
  const currentPaper=()=>window.entryPage?.paper?.()||(entryForm()?formPaper():reportPaper());

  /** One value for Excel: plain numbers, dates Excel cannot mix up, and no text that Excel could run as a formula. */
  function csvCell(value){
    let text=cleanText(value);
    if(/^[—–-]$/.test(text))text='';
    if(/^\([\d,.]+\)$/.test(text))text=`-${text.slice(1,-1)}`; // (4,860.00) is a minus amount.
    const date=text.replace(/^(\d{4})-(\d{2})-(\d{2})$/,'$3/$2/$1').match(/^(\d{2})\/(\d{2})\/(\d{4})$/);
    if(date)text=`${date[1]}-${['Jan','Feb','Mar','Apr','May','Jun','Jul','Aug','Sep','Oct','Nov','Dec'][date[2]-1]}-${date[3]}`;
    else if(/^(?:0\d+|\+\d[\d ]*|\d{12,})$/.test(text))text=`="${text}"`; // Phone and cheque numbers keep their first 0 or +.
    else if(isMoney.test(text)&&!/(?:Dr|Cr)$/i.test(text))text=text.replace(/Rs|[,\s]/gi,'');
    else if(/^[=+@-]/.test(text))text=`'${text}`;
    return `"${text.replace(/"/g,'""')}"`;
  }

  function hasExportData(){
    const main=document.querySelector('main')||document.body;
    return reportTables(main).some(table=>table.querySelector('thead')&&[...table.querySelectorAll('tbody tr:not(.empty-row):not(.empty)')].some(row=>!row.hidden&&row.cells.length>1))
      ||!!main.querySelector('.rp-stat,[data-list-row]:not([hidden]) .pt-party,.pc-contract-card[data-list-row]:not([hidden])');
  }

  function downloadCsv(){
    const report=collectReport();
    const line=values=>values.map(csvCell).join(',');
    const lines=[line([report.title]),...report.period.map(period=>line([period])),line(['Printed',printedOn()])];
    if(report.account)lines.push(line([report.account]));
    if(report.totals.length)lines.push('',...report.totals.map(line));
    report.sections.filter(({rows})=>rows.length).forEach(({title,headers,rows})=>{
      lines.push('');
      if(title)lines.push(line([title]));
      const expanded=rows.map(({kind,cells})=>cells.flatMap(({text,span})=>[text,...Array(span-1).fill('')]));
      // "38,950.00 Cr" becomes a number and its own Dr/Cr column, so Excel can add it up.
      const sided=headers.map((header,index)=>header.numeric&&expanded.some(cells=>/^[\d,.]+ (?:Dr|Cr)$/i.test(cells[index]||'')));
      lines.push(line(headers.flatMap(({text},index)=>sided[index]?[text,'Dr/Cr']:[text])));
      expanded.forEach(cells=>lines.push(line(headers.flatMap((header,index)=>{
        const value=cells[index]||'';
        if(!sided[index])return [value];
        const side=value.match(/^(.*?)\s*(Dr|Cr)$/i);
        return side?[side[1],side[2]]:[value,''];
      }))));
    });

    window.fmPaper.saveFile(new Blob(['\ufeff'+lines.join('\r\n')+'\r\n'],{type:'text/csv;charset=utf-8'}),report.title,'csv');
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

  // What the user's role allows here. A new entry needs Add; changing a saved one needs Edit.
  const access=window.fmAccess;
  const maySave=()=>editingSaved()?access.edit:access.add;

  // When each action can really do something on this page, at this moment.
  const available={
    new:()=>!!saveForm()&&access.add,
    save:()=>!!saveForm()&&!viewing()&&maySave(),
    clear:()=>saveForm()?.dataset.dirty==='true'&&!viewing()&&!editingSaved(),
    cancel:()=>viewing()||editingSaved(),
    delete:()=>editingSaved()&&access.delete,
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
    print:()=>access.print&&(entryForm()?viewing()||editingSaved()||entryForm().dataset.dirty==='true':hasExportData()||!!document.querySelector('main .rp-paper,main .rp-card table,main .fs-table,main .ye-table,main .db-paper,main .sl-paper,main.dash')),
    pdf:()=>available.print(),
    csv:()=>access.print&&hasExportData(),
    help:()=>true,
  };
  function refresh(){
    applyRights();
    toolbar.querySelectorAll('[data-tool-action]').forEach(button=>{
      const action=button.dataset.toolAction;
      button.disabled=!available[action]?.();
      if(action==='save')button.querySelector('span').textContent=editingSaved()?'Update':'Save';
    });
  }
  // Without Add, the empty entry form is of no use: it only shows while a saved record is open in it.
  let accessNote=null;
  function applyRights(){
    const form=saveForm();
    if(!form||(access.add&&access.edit))return;
    const saveButton=document.querySelector('#save-button,#cash-save');
    if(saveButton)saveButton.style.display=maySave()?'':'none';
    if(newButton())newButton().style.display=access.add?'':'none';
    const hideForm=!access.add&&!viewing()&&!editingSaved();
    document.body.classList.toggle('fm-no-form',hideForm);
    if(!accessNote&&!access.add){
      accessNote=Object.assign(document.createElement('p'),{className:'fm-access-note',textContent:'Your role cannot add new entries here. Open a saved one from the list below.'});
      form.before(accessNote);
    }
    if(accessNote)accessNote.hidden=!hideForm;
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
    print:()=>window.fmPaper.print(currentPaper()),
    pdf:()=>window.fmPaper.download(currentPaper()),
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
      window.fmPaper.print(recordPaper(JSON.parse(serialized)));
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
  // Ctrl+P gives the same clean paper as the Print button.
  document.addEventListener('keydown',event=>{
    if(event.altKey||event.shiftKey||!(event.ctrlKey||event.metaKey)||event.key.toLowerCase()!=='p')return;
    if(!access.print){event.preventDefault();return}
    if(!available.print())return;
    event.preventDefault();
    act('print');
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
      form.addEventListener('submit',event=>{
        if(viewing()||maySave())return;
        event.preventDefault();event.stopImmediatePropagation();
        window.alert(editingSaved()?'Your role cannot edit saved entries here.':'Your role cannot add new entries here.');
      },true);
      form.addEventListener('input',()=>{form.dataset.dirty='true'});
      formState=window.fmFormState(form,document.querySelector('#save-button,#cash-save'),deleteButton());
      // Wait for the page to finish preparing its fields, then remember the starting point.
      setTimeout(()=>{present=viewing()?null:formState.capture()},150);
      ['input','change','click','keyup'].forEach(type=>document.addEventListener(type,queueRecord));
    }
    refresh();
    // At once, so the form is on screen before the viewer scrolls to it.
    document.addEventListener('entry-history',applyRights);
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
