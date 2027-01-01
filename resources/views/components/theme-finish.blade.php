{{-- The same cards, tables, tabs and buttons on every page. Included last by the navigation; only for the screen. --}}
<style>
@media screen{
  html,body{background:var(--mist)}
  *{scrollbar-width:thin;scrollbar-color:var(--line-strong) transparent}
  body,body main,body main :is(h1,h2,h3,table,td,th,button,input,select,textarea){font-family:Inter,system-ui,'Segoe UI',Arial,sans-serif}
  body main{color:var(--ink)}
  ::selection{background:var(--accent-soft);color:var(--ink)}
  body main :is(h1,h2,h3){color:var(--ink)}
  body main :is(input[type=checkbox],input[type=radio]){accent-color:var(--strong)}

  dialog::backdrop{background:rgba(24,43,73,.35)!important}

  /* Cards */
  body main :is(.sv-panel,.pv-panel,.sc-panel,.cv-panel,.sv-ledger,.pv-ledger,.sc-ledger,.cv-ledger,.bp-form-card,.bp-table-card,.pt-form-card,.pt-list-card,.pt-contact-toolbar,.card,.fs-card,.ye-card,.rp-paper,.rp-params,.rp-card,.sl-paper,.sl-params,.db-paper,.db-params,.coa-document,.coa-management,.chart-card,.recent-card,.dos-card,.pay-card,.notes-card,.glance-card,.qa-card){border:1px solid var(--line);border-radius:14px;box-shadow:var(--shadow-card)}

  /* Voucher forms: a quiet heading strip, then the fields on white */
  body main :is(.sv-head,.pv-head,.sc-head,.cv-head){background:#fff;border-bottom-color:var(--line)}
  body main :is(.sv-body,.pv-body,.sc-body,.cv-body){background:var(--surface)}
  body main :is(.sv-title,.pv-title,.sc-title,.cv-title){color:var(--ink);font-size:16px;letter-spacing:.2px}
  body main :is(.sv-title,.pv-title,.sc-title,.cv-title)::before{height:18px;background:var(--accent)}
  body main :is(.sv-field,.pv-field,.sc-field,.cv-field,.bp-field) input[readonly]{background:var(--mist);color:var(--muted)}

  /* Totals: light box, dark figures */
  body main :is(.sv-total-box,.sc-total-box,.cv-total-box,.sc-stock-bar){border:1px solid var(--line-strong);border-left:4px solid var(--accent);background:var(--tint);color:var(--ink)}
  body main :is(.sv-total-box,.sc-total-box,.cv-total-box) :is(.label,.sv-tax-note){color:var(--muted)}
  body main :is(.sv-total-box,.sc-total-box,.cv-total-box) .amount,body main .sc-stock-bar strong{color:var(--deep)}
  body main .sc-stock-bar span{color:var(--muted)}

  /* Tables */
  body main table thead th{background:var(--tint)!important;color:var(--muted);border-bottom-color:var(--line)}
  body main table tbody tr:hover{background:var(--surface)}
  body main :is(.sv-table,.pv-table,.sc-table,.cv-ledger-table,.bp-table) thead tr:not(.empty-row)>:last-child:not(:only-child){background:var(--tint)}

  /* The chosen filter of a report (All / Lifted / Not Lifted) */
  body main a[aria-current="true"]:is(.rp-btn,.sl-btn,.db-btn){background:var(--soft);color:var(--deep);border-color:var(--accent-soft)}

  /* Dashboard side cards */
  body main :is(.qa-card,.glance-card){background:#fff}
  body main .qa-btn{border-color:var(--line-soft);background:var(--tint);box-shadow:none}
  body main .qa-btn:hover{border-color:var(--accent-soft);background:var(--soft);box-shadow:none}
  body main .qa-btn kbd{background:#fff;border-color:var(--line)}

  /* Report heading line */
  body main :is(.rp-divider,.db-paper-divider){height:2px;background:var(--line-strong)}
}
</style>
