/**
 * Clean A4 paper for the Print and Download PDF buttons. Both use exactly the same pages.
 *
 * A paper is {title, css, landscape, padding, corner, flow} or {title, css, padding, pages}:
 *  - flow:  HTML that is split over as many A4 pages as needed; table headings repeat on every page.
 *  - pages: a list of HTML strings, one for each A4 page.
 *  - corner: lines above the printed date in the top right corner of every page, such as the dates of a report.
 */
(()=>{
  const escapeHtml=value=>String(value??'').replace(/[&<>"']/g,char=>({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[char]));

  // Demo parties carry a code inside their name ("Mills (Seed) - DEMO-B-007"); paper shows the name only.
  const demoCode=/\s*\(Seed\)\s*-\s*DEMO-[A-Z]-\d+/g;

  // .page is centred, so it stays in the middle when the print window uses wider paper or a smaller scale.
  // The page margin is 0 (the white space is inside .page), so the browser has no room for its own date, title and address lines.
  function openPaper(paper){
    const withoutDemoCodes=html=>html.replace(demoCode,'');
    document.getElementById('print-frame')?.remove();
    const [width,height]=paper.landscape?[297,210]:[210,297];
    const frame=document.createElement('iframe');
    frame.id='print-frame';
    frame.title='Print';
    frame.tabIndex=-1;
    frame.setAttribute('aria-hidden','true');
    frame.style.cssText='position:fixed;right:0;bottom:0;width:0;height:0;border:0;visibility:hidden';
    frame.srcdoc=`<!doctype html><html lang="en"><head><meta charset="utf-8"><title>${escapeHtml(paper.title)}</title><style>
      @page{size:A4 ${paper.landscape?'landscape':'portrait'};margin:0}
      *{box-sizing:border-box;margin:0;padding:0}html,body{background:#fff;-webkit-print-color-adjust:exact;print-color-adjust:exact}
      .page{position:relative;width:${width}mm;margin:0 auto;height:${height-.3}mm;padding:${paper.padding};overflow:hidden;break-after:page;color:#111;font-family:Arial,Helvetica,sans-serif}.page:last-child{break-after:auto}
      .page-number{position:absolute;right:10mm;bottom:6mm;font:8pt Arial,Helvetica,sans-serif;color:#555}
      .paper-credit{position:absolute;left:${paper.pages?'12mm':'10mm'};top:${paper.pages?'12mm':'7mm'};font:5.5pt/1.35 Arial,Helvetica,sans-serif;color:#bbb}
      .paper-corner{position:absolute;right:${paper.pages?'12mm':'10mm'};top:${paper.pages?'12mm':'7mm'};font:10pt/1.485 Arial,Helvetica,sans-serif;text-align:right;color:#111}
      ${paper.css}
      </style></head><body>${(paper.pages||[paper.flow]).map(html=>`<section class="page">${withoutDemoCodes(html)}</section>`).join('')}</body></html>`;
    return new Promise(resolve=>{
      frame.addEventListener('load',()=>{
        if(paper.flow!==undefined)splitPages(frame.contentDocument);
        addCredit(frame.contentDocument);
        addCorner(frame.contentDocument,[...(paper.corner||[]),`Printed on ${today()}`]);
        resolve(frame);
      },{once:true});
      document.body.append(frame);
    });
  }

  /** Who made the software, in the top left corner of every page. Godown Inward has it in its own header. */
  function addCredit(doc){
    doc.querySelectorAll('.page').forEach(page=>{
      if(page.querySelector('.pv-print-brand'))return;
      const credit=doc.createElement('div');
      credit.className='paper-credit';
      ['Software by BroshTech','+92 300 3662818'].forEach(text=>{const line=doc.createElement('div');line.textContent=text;credit.append(line)});
      page.append(credit);
    });
  }

  /** Today as 01/01/2027, from the clock of this computer. */
  function today(){
    const now=new Date();
    return [now.getDate(),now.getMonth()+1].map(part=>String(part).padStart(2,'0')).concat(now.getFullYear()).join('/');
  }

  /** The dates of a report, and below them the printed date, in the top right corner of every page. */
  function addCorner(doc,lines){
    doc.querySelectorAll('.page').forEach(page=>{
      const corner=doc.createElement('div');
      corner.className='paper-corner';
      lines.forEach(text=>{const line=doc.createElement('div');line.textContent=text;corner.append(line)});
      page.append(corner);
    });
  }

  /** Moves whatever does not fit on the first page to new pages. Tables are cut between rows. */
  function splitPages(doc){
    const first=doc.querySelector('.page');
    const style=doc.defaultView.getComputedStyle(first);
    const contentTop=first.getBoundingClientRect().top+parseFloat(style.paddingTop);
    const room=first.clientHeight-parseFloat(style.paddingTop)-parseFloat(style.paddingBottom);
    const topOf=element=>element.getBoundingClientRect().top;
    const items=[...first.children].flatMap(block=>{
      if(block.tagName!=='TABLE')return [{element:block,top:topOf(block),keep:/^H[1-3]$/.test(block.tagName)}];
      const headCells=[...block.tHead.rows[0].cells];
      const table={block,widths:headCells.map(cell=>cell.getBoundingClientRect().width),headHeight:block.tHead.getBoundingClientRect().height};
      const rows=[...block.tBodies].flatMap(body=>[...body.rows]);
      return rows.map((row,index)=>({element:row,table,top:index?topOf(row):topOf(block),first:index===0,keep:row.classList.contains('group')}));
    });
    if(!items.length)return;
    const end=Math.max(...[...first.children].map(block=>block.getBoundingClientRect().bottom));
    if(end-contentTop<=room)return;
    items.forEach((item,index)=>{item.height=(items[index+1]?.top??end)-item.top});

    first.replaceChildren();
    let page=first,used=0,openTable=null,openBody=null;
    items.forEach((item,index)=>{
      // A heading or group line never stays alone at the bottom of a page.
      let needed=item.height;
      for(let next=index;items[next].keep&&items[next+1]&&next<index+4;next++)needed+=items[next+1].height;
      if(used&&used+needed>room){
        page=doc.createElement('section');
        page.className='page';
        doc.body.append(page);
        used=0;openTable=null;
      }
      if(!item.table){
        page.append(item.element);
        openTable=null;
      }else{
        if(openTable!==item.table){
          const table=item.table.block.cloneNode(false);
          const columns=doc.createElement('colgroup');
          item.table.widths.forEach(width=>{const column=doc.createElement('col');column.style.width=`${width}px`;columns.append(column)});
          table.style.tableLayout='fixed';
          openBody=doc.createElement('tbody');
          table.append(columns,item.table.block.tHead.cloneNode(true),openBody);
          page.append(table);
          openTable=item.table;
          if(!item.first)used+=item.table.headHeight;
        }
        openBody.append(item.element);
      }
      used+=item.height;
    });
    const pages=[...doc.querySelectorAll('.page')];
    pages.forEach((sheet,index)=>{
      const number=doc.createElement('div');
      number.className='page-number';
      number.textContent=`Page ${index+1} of ${pages.length}`;
      sheet.append(number);
    });
  }

  // ---- PDF file: every page is drawn from the same A4 pages, with real (selectable) text. Arial and the PDF's own Helvetica have the same letter widths.
  const winAnsi={'€':128,'‚':130,'„':132,'…':133,'‘':145,'’':146,'“':147,'”':148,'•':149,'–':150,'—':151,'™':153};
  const byteOf=char=>winAnsi[char]??(char.charCodeAt(0)<127||(char.charCodeAt(0)>160&&char.charCodeAt(0)<256)?char.charCodeAt(0):null);
  const num=value=>String(Math.round(value*100)/100);
  const colorOf=value=>{
    const parts=String(value).match(/[\d.]+/g)?.map(Number)||[];
    return parts.length<3||parts[3]===0?null:parts.slice(0,3).map(part=>num(part/255)).join(' ');
  };

  /** The text of a node, line by line, as the browser laid it out. */
  function textLines(node,doc){
    const range=doc.createRange(),lines=[];
    const add=(from,to)=>{
      range.setStart(node,from);range.setEnd(node,to);
      const rects=[...range.getClientRects()].filter(rect=>rect.width>0);
      if(!rects.length)return;
      if(rects.length>1&&to-from>1){for(let at=from;at<to;at++)add(at,at+1);return}
      const rect=rects[0],line=lines[lines.length-1],text=node.data.slice(from,to);
      if(line&&Math.abs(line.top-rect.top)<1){
        line.text+=(from>line.to?' ':'')+text;
        line.left=Math.min(line.left,rect.left);line.right=Math.max(line.right,rect.right);line.to=to;
      }else lines.push({text,left:rect.left,right:rect.right,top:rect.top,height:rect.height,to});
    };
    for(const word of node.data.matchAll(/\S+/g))add(word.index,word.index+word[0].length);
    return lines;
  }

  /** Letters the PDF font does not have (e.g. Urdu) are drawn by the browser and placed as a small picture. */
  function textPicture(line,style,background){
    const scale=4,canvas=document.createElement('canvas');
    canvas.width=Math.max(1,Math.ceil((line.right-line.left+2)*scale));
    canvas.height=Math.max(1,Math.ceil(line.height*scale));
    const context=canvas.getContext('2d');
    context.fillStyle=background;context.fillRect(0,0,canvas.width,canvas.height);
    context.scale(scale,scale);
    context.fillStyle=style.color;
    context.font=`${style.fontWeight} ${style.fontSize} ${style.fontFamily}`;
    context.textBaseline='middle';
    context.fillText(line.text,0,line.height/2);
    return {width:canvas.width,height:canvas.height,data:atob(canvas.toDataURL('image/jpeg',.92).split(',')[1])};
  }

  function drawPage(page,pageHeight,images){
    const doc=page.ownerDocument,view=doc.defaultView,origin=page.getBoundingClientRect(),pt=.75,out=[];
    const box=(left,top,width,height,color)=>out.push(`${color} rg ${num((left-origin.left)*pt)} ${num(pageHeight-(top-origin.top+height)*pt)} ${num(width*pt)} ${num(height*pt)} re f`);
    const elements=[...page.querySelectorAll('*')];
    elements.forEach(element=>{
      const color=colorOf(view.getComputedStyle(element).backgroundColor);
      if(color){const rect=element.getBoundingClientRect();box(rect.left,rect.top,rect.width,rect.height,color)}
    });
    elements.forEach(element=>{
      const style=view.getComputedStyle(element),rect=element.getBoundingClientRect();
      // In a table two cells share one line, which lies on the edge between them.
      const shared=/^T[DH]$/.test(element.tagName)&&style.borderCollapse==='collapse';
      ['Top','Right','Bottom','Left'].forEach(side=>{
        const width=parseFloat(style[`border${side}Width`]),color=colorOf(style[`border${side}Color`]);
        if(!width||!color||style[`border${side}Style`]==='none')return;
        const shift=shared?width/2:0,extra=shared?width/2:0;
        if(side==='Top')box(rect.left-extra,rect.top-shift,rect.width+extra*2,width,color);
        if(side==='Bottom')box(rect.left-extra,rect.bottom-width+shift,rect.width+extra*2,width,color);
        if(side==='Left')box(rect.left-shift,rect.top,width,rect.height,color);
        if(side==='Right')box(rect.right-width+shift,rect.top,width,rect.height,color);
      });
    });
    const walker=doc.createTreeWalker(page,NodeFilter.SHOW_TEXT);
    while(walker.nextNode()){
      const node=walker.currentNode;
      if(!node.data.trim())continue;
      const style=view.getComputedStyle(node.parentElement),size=parseFloat(style.fontSize);
      if(style.visibility==='hidden'||style.display==='none')continue;
      textLines(node,doc).forEach(line=>{
        if(style.textTransform==='uppercase')line.text=line.text.toUpperCase();
        const left=(line.left-origin.left)*pt,bytes=[...line.text].map(byteOf);
        if(bytes.includes(null)){
          let parent=node.parentElement;
          while(parent&&!colorOf(view.getComputedStyle(parent).backgroundColor))parent=parent.parentElement;
          const picture=textPicture(line,style,parent?view.getComputedStyle(parent).backgroundColor:'#fff');
          images.push(picture);
          out.push(`q ${num(picture.width/4*pt)} 0 0 ${num(line.height*pt)} ${num(left)} ${num(pageHeight-(line.top-origin.top+line.height)*pt)} cm /I${images.length} Do Q`);
          return;
        }
        const text=bytes.map(byte=>String.fromCharCode(byte)).join('').replace(/[\\()]/g,'\\$&');
        const baseline=line.top-origin.top+line.height*.81;
        out.push(`BT ${colorOf(style.color)||'0 0 0'} rg /${Number(style.fontWeight)>=600?'F2':'F1'} ${num(size*pt)} Tf ${num((parseFloat(style.letterSpacing)||0)*pt)} Tc ${num(left)} ${num(pageHeight-baseline*pt)} Td (${text}) Tj ET`);
      });
    }
    return out.join('\n');
  }

  function buildPdf(doc,landscape){
    const [width,height]=landscape?[841.89,595.28]:[595.28,841.89];
    const images=[],contents=[...doc.querySelectorAll('.page')].map(page=>drawPage(page,height,images));
    const objects=['<< /Type /Catalog /Pages 2 0 R >>','',
      '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica /Encoding /WinAnsiEncoding >>',
      '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica-Bold /Encoding /WinAnsiEncoding >>'];
    const add=object=>objects.push(object);
    const pictures=images.map(({width:across,height:down,data},index)=>`/I${index+1} ${add(`<< /Type /XObject /Subtype /Image /Width ${across} /Height ${down} /ColorSpace /DeviceRGB /BitsPerComponent 8 /Filter /DCTDecode /Length ${data.length} >>\nstream\n${data}\nendstream`)} 0 R`).join(' ');
    const pages=contents.map(content=>{
      const stream=add(`<< /Length ${content.length} >>\nstream\n${content}\nendstream`);
      return add(`<< /Type /Page /Parent 2 0 R /MediaBox [0 0 ${width} ${height}] /Resources << /Font << /F1 3 0 R /F2 4 0 R >> /XObject << ${pictures} >> >> /Contents ${stream} 0 R >>`);
    });
    objects[1]=`<< /Type /Pages /Count ${pages.length} /Kids [${pages.map(page=>`${page} 0 R`).join(' ')}] >>`;
    let file='%PDF-1.4\n';
    const offsets=objects.map((object,index)=>{const offset=file.length;file+=`${index+1} 0 obj\n${object}\nendobj\n`;return offset});
    const start=file.length;
    file+=`xref\n0 ${objects.length+1}\n0000000000 65535 f \n${offsets.map(offset=>`${String(offset).padStart(10,'0')} 00000 n \n`).join('')}trailer\n<< /Size ${objects.length+1} /Root 1 0 R >>\nstartxref\n${start}\n%%EOF`;
    return new Blob([Uint8Array.from(file,char=>char.charCodeAt(0))],{type:'application/pdf'});
  }

  function saveFile(blob,title,extension){
    const link=document.createElement('a'),url=URL.createObjectURL(blob);
    link.href=url;
    link.download=`${title.replace(/[^a-z0-9]+/gi,'-').replace(/^-|-$/g,'').toLowerCase()||'export'}.${extension}`;
    document.body.append(link);
    link.click();
    link.remove();
    window.setTimeout(()=>URL.revokeObjectURL(url),1000);
  }

  /** The hidden D.O. / Godown Inward sheet of a voucher page, one A4 page for each copy, with its own print styles. */
  function sheetPaper(sheet,title){
    const css=[...document.styleSheets].flatMap(styles=>{try{return [...styles.cssRules]}catch(error){return []}})
      .filter(rule=>rule instanceof CSSMediaRule&&rule.conditionText==='print').flatMap(rule=>[...rule.cssRules])
      .filter(rule=>/^\.(?:sv|pv)-print-/.test(rule.selectorText||'')).map(rule=>rule.cssText).join('\n');
    const copies=[...sheet.querySelectorAll('.sv-print-copy')];
    return {title,css:`.page{color:#454545}${css}`,padding:'12mm',pages:copies.length?copies.map(copy=>copy.outerHTML):[sheet.innerHTML]};
  }

  window.fmPaper={
    print:paper=>openPaper(paper).then(frame=>{
      // Chrome names a saved PDF after the web page, so the page carries the paper's title while the print window is open.
      const pageTitle=document.title;
      document.title=paper.title;
      window.setTimeout(()=>{ // Chrome needs a moment to notice a new title.
        frame.contentWindow.focus();
        frame.contentWindow.print();
        window.setTimeout(()=>{document.title=pageTitle},1000);
      },150);
    }),
    download:paper=>openPaper(paper).then(frame=>{
      saveFile(buildPdf(frame.contentDocument,paper.landscape),paper.title,'pdf');
      frame.remove();
    }),
    fromSheet:sheetPaper,
    saveFile,
  };
})();
