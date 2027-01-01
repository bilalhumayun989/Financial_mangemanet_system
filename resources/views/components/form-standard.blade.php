{{--
  One look for every form and list in the app: the same label, box height, spacing, button and page width.
  Included once by the navigation. Page styles keep their own colours; sizes and positions come from here.
  Only for the screen, so prints and PDFs do not change.

  .fm-grid is an 8-part row. A field takes 2 parts (four fields in a row); w1, w3, w4 and w8 take that many.
--}}
<style>
@media screen{
  body main:not(.dash){box-sizing:border-box;width:100%;max-width:1600px;margin:0 auto;padding:26px clamp(14px,2.5vw,40px) 54px}
  body main:not(.dash) :is(.bp-header,.pt-header,.yq-head,.ur-head,.rp-header,.sl-header,.db-header,.coa-head,.fs-head,.ye-head) h1{font-size:24px;line-height:1.25;letter-spacing:-.4px}

  body main [hidden]{display:none!important}

  .fm-grid{display:grid;grid-template-columns:repeat(8,minmax(0,1fr));gap:16px;align-items:start}
  .fm-grid>*{grid-column:span 2;min-width:0}
  .fm-grid>.w1{grid-column:span 1}
  .fm-grid>.w3{grid-column:span 3}
  .fm-grid>.w4{grid-column:span 4}
  .fm-grid>.w8{grid-column:1/-1}

  /* Fields */
  body main :is(.sv-field,.pv-field,.sc-field,.cv-field,.bp-field,.pt-field,.rp-filter-field,.rp-p-field,.sl-field,.db-p-field,.coa-field,.fs-field,.ye-field){display:flex;flex-direction:column;gap:6px}
  body main :is(.sv-field,.pv-field,.sc-field,.cv-field,.bp-field,.pt-field,.yq-field,.ur-field,.rp-filter-field,.rp-p-field,.sl-field,.db-p-field,.coa-field,.fs-field,.ye-field)>label:not(.pt-checkbox-label),
  body main .fm-label-row label{margin:0;color:var(--text);font-size:12.5px;font-weight:600;line-height:18px;letter-spacing:0;text-transform:none}
  body main :is(.yq-field,.ur-field)>label:not(.pt-checkbox-label){display:block;margin-bottom:6px}
  body main .fm-label-row{display:flex;justify-content:space-between;align-items:baseline;gap:8px}
  body main .fm-label-row a{color:var(--strong);font-size:12px;font-weight:600;line-height:18px;white-space:nowrap}
  body main :is(.sv-field,.pv-field,.sc-field,.cv-field,.bp-field,.pt-field,.yq-field,.ur-field,.rp-filter-field,.rp-p-field,.sl-field,.db-p-field,.coa-field,.fs-field,.ye-field) :is(input:not([type=hidden],[type=checkbox],[type=radio]),select:not(.ss-source),textarea){height:42px;padding-left:12px;border:1px solid var(--line-strong);border-radius:8px;box-shadow:none;font-size:14px;line-height:20px}
  body main :is(.sv-field,.pv-field,.sc-field,.cv-field,.bp-field,.pt-field,.yq-field,.ur-field,.rp-filter-field,.rp-p-field,.sl-field,.db-p-field,.coa-field,.fs-field,.ye-field) :is(input,select,textarea):focus{border-color:var(--accent);outline:none;box-shadow:0 0 0 3px var(--glow)}
  body main :is(.sv-field,.pv-field,.sc-field,.cv-field,.bp-field) input[readonly]{background:var(--mist);color:var(--text)}
  body main :is(input,textarea)::placeholder{color:var(--faint);opacity:1}

  /* Notes, narration, remarks: one line high, and they grow while lines are added with Shift+Enter. */
  body main textarea.fm-grow.fm-grow.fm-grow{display:block;width:100%;height:auto;min-height:42px;max-height:180px;padding:10px 12px;resize:vertical;overflow-y:auto;field-sizing:content;background:#fff;color:var(--ink)}

  /* Buttons */
  body main :is(.sv-btn,.pv-btn,.sc-btn,.cv-btn,.bp-btn,.pt-btn,.ur-btn:not(.small)){display:inline-flex;align-items:center;justify-content:center;height:42px;min-width:96px;padding:0 20px;border-radius:8px;font-size:13.5px;font-weight:600}
  body main :is(.sv-actions,.pv-actions,.sc-actions,.cv-actions,.bp-actions,.pt-actions,.ur-actions){gap:10px}
  body main :is(.rp-filter,.rp-params,.sl-params,.db-params,.fs-filter,.ye-filter,.coa-range-form,.yq-create) :is(.rp-btn,.sl-btn,.db-btn,.fs-btn,.ye-btn,.coa-btn,.yq-btn){height:42px;min-height:42px;padding:0 20px;border-radius:8px;font-size:13.5px}
  /* Save buttons on the left, the total on the right, both on one row. */
  body main .fm-foot{display:flex;align-items:center;justify-content:space-between;gap:16px;flex-wrap:wrap;margin-top:20px}
  body main .fm-foot>:is(.sv-actions,.pv-actions,.sc-actions,.cv-actions){margin-top:0}
  body main .fm-foot :is(.sv-total-box,.cv-total-box){min-width:240px}
  body main .fm-note{margin-top:14px;color:var(--muted);font-size:12.5px;line-height:1.5}

  /* The "Clear form / Previous record" row and the yellow banner line up with the fields. */
  body main :is(.sv-panel,.pv-panel,.sc-panel,.cv-panel)>form>.eh-hint{margin:0;padding:12px 26px;border-top:1px solid var(--line);background:#fff}
  body main :is(.sv-panel,.pv-panel,.sc-panel,.cv-panel)>form>.eh-banner{margin:16px 26px}
  body main .bp-form-card>form>.eh-hint{margin-top:16px}
  body main .eh-btn{min-height:32px;padding:0 12px;border-radius:7px;font-size:12px}

  /* Saved lists */
  body main .lf{gap:10px}
  body main .lf label{gap:6px;color:var(--text);font-size:12.5px;font-weight:600;letter-spacing:0;text-transform:none}
  body main .lf :is(input,.lf-clear){height:40px;border-color:var(--line-strong);border-radius:8px;font-size:13.5px}
  body main .lf input{padding-left:12px}
  body main .lf input[type=search]{width:300px}
  body main .pt-list-header .lf input[type=search]{width:100%}
  body main .lf input[type=date]{width:150px}
  body main .lf .lf-clear{padding:0 16px}
  body main :is(.sv-table,.pv-table,.sc-table,.cv-ledger-table,.bp-table) th{padding:11px 12px;color:var(--muted);font-size:11.5px;letter-spacing:.2px}
  body main :is(.sv-table,.pv-table,.sc-table,.cv-ledger-table,.bp-table) td{padding:9px 12px;font-size:13px}
  body main :is(.sv-table,.pv-table,.sc-table,.cv-ledger-table,.bp-table) tr:not(.empty-row)>:last-child:not(:only-child){position:sticky;right:0;background:#fff;box-shadow:-1px 0 0 var(--line)}
  body main :is(.sv-table,.pv-table,.sc-table,.cv-ledger-table,.bp-table) thead tr:not(.empty-row)>:last-child:not(:only-child){background:var(--surface)}
  /* Names, yarn and status may take two lines, so the amount stays in view beside the buttons. */
  body main :is(.sv-table :is(td:nth-child(4),td:nth-child(6),td:nth-child(9)),.pv-table :is(td:nth-child(3),td:nth-child(6)),.sc-table :is(td:nth-child(3),td:nth-child(4),td:nth-child(5)),.cv-ledger-table :is(td:nth-child(3),td:nth-child(4),td:nth-child(5)),.bp-table :is(td:nth-child(2),td:nth-child(3),td:nth-child(4),td:nth-child(5))):not(:last-child){min-width:110px;white-space:normal}
  body main :is(.sv-rowbtn,.pv-rowbtn,.sc-rowbtn,.cv-rowbtn,.bp-rowbtn){display:inline-flex;align-items:center;justify-content:center;height:30px;margin:0 4px 0 0;padding:0 10px;border:1px solid var(--line-strong);border-radius:7px;background:#fff;color:var(--strong);font-size:12px;font-weight:600;text-decoration:none}
  body main :is(.sv-rowbtn,.pv-rowbtn,.sc-rowbtn,.cv-rowbtn,.bp-rowbtn):hover{border-color:var(--accent);background:var(--tint)}
  body main :is(.sv-rowbtn,.pv-rowbtn,.sc-rowbtn,.cv-rowbtn,.bp-rowbtn):is(.del,.danger){border-color:#fecaca;color:#dc2626}
  body main :is(.sv-rowbtn,.pv-rowbtn,.sc-rowbtn,.cv-rowbtn,.bp-rowbtn):is(.del,.danger):hover{background:#fef2f2}
}
@media screen and (max-width:1000px){
  .fm-grid{grid-template-columns:repeat(4,minmax(0,1fr))}
  .fm-grid>.w3{grid-column:span 2}
}
@media screen and (max-width:620px){
  .fm-grid{grid-template-columns:repeat(2,minmax(0,1fr));gap:14px}
  .fm-grid>:not(.w1){grid-column:1/-1}
  body main :is(.sv-panel,.pv-panel,.sc-panel,.cv-panel)>form>.eh-hint{padding:12px 16px}
  body main :is(.sv-panel,.pv-panel,.sc-panel,.cv-panel)>form>.eh-banner{margin:12px 16px}
  body main .fm-foot>*{width:100%}
  body main .lf :is(input[type=search],input[type=date]){width:100%}
}
</style>
