// Fits the page to what this user's role allows. The server checks every request again (CheckPageAccess).
// Links to pages this user's role may not open become plain text; buttons to them are removed.
(()=>{
  // Without Edit, the Edit button of a saved row only opens the record to look at it.
  const editButtons='.edit-entry[data-entry],.purchase-edit[data-entry],.contract-edit[data-entry],.cash-edit[data-voucher]';
  if(!window.fmAccess.edit){
    document.addEventListener('DOMContentLoaded',()=>document.querySelectorAll(editButtons).forEach(button=>{button.textContent='View'}));
    document.addEventListener('click',event=>{
      const button=event.target.closest(editButtons);
      if(!button)return;
      event.preventDefault();event.stopImmediatePropagation();
      const record=JSON.parse(button.dataset.voucher||button.dataset.entry);
      window.entryHistory?.open(record.header?.id??record.id);
    },true);
  }

  const closed=new Set(window.fmAccess.closedPages);
  if(!closed.size)return;

  /** The page name a link opens, the same names as in config/access.php. */
  function pageOf(link){
    const url=new URL(link.href,location.href);
    if(url.origin!==location.origin)return null;
    const home=new URL(document.querySelector('.nav-brand').href);
    if(url.pathname===home.pathname)return 'dashboard';
    const path=url.pathname;
    const entry=/\/business\/([a-z0-9-]+)$/.exec(path);
    if(entry)return {'delivery-order':'sale-voucher',drawings:'home-expenses'}[entry[1]]||entry[1];
    const report=/\/reports\/accounts\/([a-z0-9-]+)$/.exec(path);
    if(report)return report[1];
    if(path.endsWith('/parties'))return 'parties';
    if(path.endsWith('/accounts/cash-reconciliation'))return 'cash-reconciliation';
    if(path.endsWith('/accounts/yarn-skus'))return 'yarn-qualities';
    if(path.endsWith('/reports/year-end-profit-distribution'))return `year-end:${url.searchParams.get('statement')||'profit-loss'}`;
    return null;
  }

  document.addEventListener('DOMContentLoaded',()=>{
    document.querySelectorAll('main a[href]').forEach(link=>{
      if(link.getAttribute('href').startsWith('#')||!closed.has(pageOf(link)))return;
      if(/(^|[-_ ])(btn|button|action|link)/i.test(link.className)&&!link.classList.contains('r-link')){link.remove();return}
      link.removeAttribute('href');
      link.removeAttribute('title');
      link.classList.add('fm-closed-link');
    });
  });
})();
