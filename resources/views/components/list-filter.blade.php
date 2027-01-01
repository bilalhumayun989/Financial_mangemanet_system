@props(['list', 'placeholder' => 'Search name, voucher, yarn or amount', 'dates' => true, 'inputId' => 'list-search'])
{{--
  Live search for a saved list. Rows carry data-list-date (Y-m-d), and optionally data-list-amount and
  data-list-text (extra words to find, e.g. an account code). Nothing is reloaded, so a half-typed entry stays.
--}}
<style>
  .lf{display:flex;align-items:flex-end;gap:8px;flex-wrap:wrap}
  .lf label{display:flex;flex-direction:column;gap:4px;color:var(--muted);font:700 10px Inter,Arial,sans-serif;letter-spacing:.05em;text-transform:uppercase}
  .lf input{height:34px;padding:0 10px;border:1px solid var(--line-strong);border-radius:7px;background:#fff;color:var(--ink);font:400 12.5px Inter,Arial,sans-serif}
  .lf input[type=search]{width:260px;max-width:100%}
  .lf input[type=date]{width:138px}
  .lf input:focus{outline:none;border-color:var(--accent);box-shadow:0 0 0 3px var(--glow)}
  .lf-clear{height:34px;padding:0 12px;border:1px solid var(--line-strong);border-radius:7px;background:#fff;color:var(--text);font:600 12px Inter,Arial,sans-serif;cursor:pointer}
  .lf-clear:hover:not(:disabled){border-color:var(--accent);background:var(--tint)}
  .lf-clear:disabled{color:var(--off);cursor:default}
  .lf-result{flex:none;width:0;min-width:100%;margin:0;color:var(--text);font:500 12px Inter,Arial,sans-serif}
  .lf-result.none{color:#b45309;font-weight:600}
  .lf [hidden],[data-list-row][hidden]{display:none!important}
  @media(max-width:620px){.lf,.lf label.lf-text,.lf input[type=search]{width:100%}.lf label:not(.lf-text){flex:1}.lf input[type=date]{width:100%}}
</style>
<div class="lf" role="search" data-list-filter="{{ $list }}">
  <label class="lf-text">Search<input id="{{ $inputId }}" type="search" autocomplete="off" placeholder="{{ $placeholder }}" value="{{ request('search') }}"></label>
  @if($dates)
  <label>From date<input type="date" data-lf="from"></label>
  <label>To date<input type="date" data-lf="to"></label>
  @endif
  <button type="button" class="lf-clear" disabled>Clear</button>
  <p class="lf-result" aria-live="polite" hidden></p>
</div>
<script>
document.addEventListener('DOMContentLoaded',()=>{
  const box=document.querySelector(@json('[data-list-filter="'.$list.'"]'));
  const search=box.querySelector('input[type=search]'),from=box.querySelector('[data-lf=from]'),to=box.querySelector('[data-lf=to]');
  const clear=box.querySelector('.lf-clear'),result=box.querySelector('.lf-result');
  const clean=value=>String(value).toLowerCase().replace(/,/g,'').replace(/\s+/g,' ').trim();
  const rows=[...document.querySelectorAll(@json($list.' [data-list-row]'))].map(row=>{
    const copy=row.cloneNode(true);
    copy.querySelectorAll('button:not(.pt-party)').forEach(element=>element.remove());
    // Each cell is separated, so words of two columns never join into one.
    const text=[...copy.querySelectorAll('*')].filter(element=>!element.children.length||element.matches('td')).map(element=>element.textContent).join(' ');
    return {row,text:clean(`${text} ${row.dataset.listText||''}`),date:row.dataset.listDate||'',amount:Number(row.dataset.listAmount||0)};
  });
  const hasAmounts=rows.some(({row})=>row.dataset.listAmount!==undefined);
  function apply(){
    const words=clean(search.value).split(' ').filter(Boolean),start=from?.value||'',end=to?.value||'';
    const active=words.length>0||!!start||!!end;
    let shown=0,total=0;
    for(const item of rows){
      const match=words.every(word=>item.text.includes(word))&&(!start||item.date>=start)&&(!end||item.date<=end);
      item.row.hidden=!match;
      if(match){shown++;total+=item.amount}
    }
    clear.disabled=!active;
    result.hidden=!active;
    result.classList.toggle('none',!shown);
    result.textContent=start&&end&&start>end?'From date is after To date. Please correct the dates.'
      :!shown?'Nothing found. Try another name or other dates.'
      :`Showing ${shown} of ${rows.length}`+(hasAmounts?` · Total Rs ${total.toLocaleString('en-US',{minimumFractionDigits:2,maximumFractionDigits:2})}`:'');
  }
  box.addEventListener('input',apply);
  box.addEventListener('change',apply);
  box.addEventListener('keydown',event=>{if(event.key==='Enter'&&event.target.matches('input'))event.preventDefault()});
  clear.addEventListener('click',()=>{search.value='';if(from)from.value='';if(to)to.value='';apply();search.focus({preventScroll:true})});
  apply();
});
</script>
