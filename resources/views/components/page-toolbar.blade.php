<style>
/* ===== PAGE TOOLBAR ===== */
.page-toolbar{
  background:#fff;
  border-bottom:1px solid #e2e8f0;
  border-top:1px solid #e2e8f0;
  display:flex;align-items:stretch;
  gap:0;position:relative;z-index:50;
  box-shadow:0 1px 4px rgba(0,0,0,.05);
}
.ptb-menu-strip{
  display:flex;align-items:stretch;
  overflow-x:auto;flex-shrink:0;
}
.ptb-menu{position:relative}
.ptb-menu>button{
  height:36px;padding:0 14px;border:0;
  border-right:1px solid #f1f5f9;
  background:transparent;color:#374151;
  font-size:12.5px;font-weight:600;cursor:pointer;
  transition:color .12s,background .12s;white-space:nowrap;
  letter-spacing:.01em;
}
.ptb-menu>button:hover,
.ptb-menu:focus-within>button,
.ptb-menu.open>button{
  background:#EEF2F8;color:#0a0f1a;
}
.ptb-pop{
  display:none;position:absolute;left:0;top:36px;
  min-width:180px;padding:5px;
  background:#fff;
  border:1px solid #e2e8f0;
  border-radius:10px;
  box-shadow:0 8px 28px rgba(0,0,0,.10);
  z-index:200;
}
.ptb-menu.open .ptb-pop,
.ptb-menu:focus-within .ptb-pop{display:block}
.ptb-pop button{
  display:block;width:100%;padding:7px 11px;border:0;
  background:transparent;text-align:left;color:#374151;
  font-size:12.5px;font-weight:400;cursor:pointer;
  border-radius:7px;
}
.ptb-pop button:hover,
.ptb-pop button:focus-visible{background:#EEF2F8;color:#0a0f1a;outline:none}
.ptb-pop button:disabled{color:#cbd5e1;cursor:default}
.ptb-icons{
  display:flex;align-items:center;gap:1px;
  padding:0 8px;border-left:1px solid #f1f5f9;
}
.ptb-icon{
  width:34px;height:36px;display:grid;place-items:center;
  border:0;background:transparent;color:#64748b;cursor:pointer;
  border-radius:7px;transition:color .12s,background .12s;
}
.ptb-icon:hover,
.ptb-icon:focus-visible{background:#EEF2F8;color:#0a0f1a;outline:none}
.ptb-icon:disabled{opacity:.3;cursor:default}
.ptb-icon svg{
  width:16px;height:16px;fill:none;stroke:currentColor;
  stroke-width:1.6;stroke-linecap:round;stroke-linejoin:round;
}
.ptb-sep{width:1px;height:20px;background:#e2e8f0;margin:0 3px}
.ptb-export-actions{display:flex;align-items:center;gap:6px;padding:0 10px;border-left:1px solid #f1f5f9}
.ptb-export-btn{height:32px;padding:0 10px;border:1px solid #d1d9e0;border-radius:7px;background:#fff;color:#374151;font-size:11.5px;font-weight:650;cursor:pointer;white-space:nowrap}
.ptb-export-btn:hover,.ptb-export-btn:focus-visible{border-color:#00C9C0;background:#f0fdfc;color:#0a0f1a;outline:none}
.ptb-shortcut-hint{max-width:1600px;margin:12px auto 16px;padding:9px 14px;color:#64748b;font-size:11.5px;text-align:center}
.ptb-shortcut-hint kbd{padding:2px 6px;border:1px solid #cbd5e1;border-radius:4px;background:#f8fafc;color:#334155;font:600 10.5px ui-monospace,monospace}
@media(max-width:620px){.ptb-export-actions{padding:0 5px}.ptb-export-btn{padding:0 7px;font-size:10px}}
@media print{.app-nav,.page-toolbar,.ptb-shortcut-hint{display:none!important}}
</style>
<div class="page-toolbar" role="toolbar" aria-label="Page actions" data-dashboard-url="{{ route('dashboard') }}">
  @unless(request()->routeIs('dashboard'))
  <div class="ptb-menu-strip">
    @foreach(['Action'=>[['Save','save'],['New','new'],['Delete','delete'],['Print','print'],['Export PDF','pdf'],['Export CSV','csv']],'Edit'=>[['Edit first','edit'],['Delete first','delete-row']],'Query'=>[['Search','search'],['Clear','clear-search'],['Previous entries','history']],'Block'=>[['Add line','add-line'],['Remove line','remove-line']],'Record'=>[['First','first'],['Previous','previous'],['Next','next'],['Last','last']],'Field'=>[['Next field','next-field'],['Prev field','previous-field']],'Window'=>[['Dashboard','dashboard'],['Top','top']],'Help'=>[['Keyboard help','help']]] as $menu=>$actions)
    <div class="ptb-menu"><button type="button" aria-haspopup="true" aria-expanded="false">{{ $menu }}</button><div class="ptb-pop" role="menu">@foreach($actions as [$label,$action])<button type="button" role="menuitem" data-tool-action="{{ $action }}">{{ $label }}</button>@endforeach</div></div>
    @endforeach
  </div>
  <div class="ptb-icons" aria-label="Quick actions">
    <button class="ptb-icon" type="button" data-tool-action="save" aria-label="Save" title="Save"><svg viewBox="0 0 20 20"><path d="M3 2.8h11l3 3v11.4H3z"/><path d="M6 2.8v5h8v-5M6 17v-6h8v6"/></svg></button>
    <span class="ptb-sep"></span>
    <button class="ptb-icon" type="button" data-tool-action="new" aria-label="New" title="New"><svg viewBox="0 0 20 20"><path d="M10 3v14M3 10h14"/></svg></button>
    <button class="ptb-icon" type="button" data-tool-action="delete" aria-label="Delete" title="Delete"><svg viewBox="0 0 20 20"><path d="M3 5h14M7 5V3h6v2M5 5l1 12h8l1-12"/></svg></button>
    <span class="ptb-sep"></span>
    <button class="ptb-icon" type="button" data-tool-action="first" aria-label="First" title="First"><svg viewBox="0 0 20 20"><path d="M4 3v14M16 4l-7 6 7 6"/></svg></button>
    <button class="ptb-icon" type="button" data-tool-action="previous" aria-label="Previous" title="Previous"><svg viewBox="0 0 20 20"><path d="m13 4-7 6 7 6"/></svg></button>
    <button class="ptb-icon" type="button" data-tool-action="next" aria-label="Next" title="Next"><svg viewBox="0 0 20 20"><path d="m7 4 7 6-7 6"/></svg></button>
    <button class="ptb-icon" type="button" data-tool-action="last" aria-label="Last" title="Last"><svg viewBox="0 0 20 20"><path d="M16 3v14M4 4l7 6-7 6"/></svg></button>
    <span class="ptb-sep"></span>
    <button class="ptb-icon" type="button" data-tool-action="print" aria-label="Print" title="Print"><svg viewBox="0 0 20 20"><path d="M5 7V2.8h10V7M5 14H3V8h14v6h-2M5 11h10v6H5z"/></svg></button>
    <button class="ptb-icon" type="button" data-tool-action="help" aria-label="Help" title="Help"><svg viewBox="0 0 20 20"><circle cx="10" cy="10" r="8"/><path d="M7.8 7.5a2.3 2.3 0 1 1 3.8 1.7c-1 .8-1.6 1.1-1.6 2.3M10 14.7h.01"/></svg></button>
  </div>
  @endunless
  <div class="ptb-export-actions" aria-label="Download and print">
    <button class="ptb-export-btn" type="button" data-tool-action="pdf" title="Open the print dialog to print or save as PDF">Export to PDF</button>
    <button class="ptb-export-btn" type="button" data-tool-action="csv" title="Download the visible entries or report data as CSV">Export CSV</button>
  </div>
</div>
<footer class="ptb-shortcut-hint" data-tool-hint hidden></footer>

<dialog id="page-tool-help" style="max-width:420px;border:1px solid #e2e8f0;padding:28px;border-radius:12px;color:#0a0f1a;box-shadow:0 20px 60px rgba(0,0,0,.18)">
  <h2 style="margin:0 0 12px;font-size:18px;font-weight:800">Keyboard &amp; Toolbar Help</h2>
  <p style="font-size:13px;color:#64748b;margin-bottom:10px">Tab or arrow keys to navigate. Enter to activate. Esc to leave a field or close menus. On entry pages, Enter advances fields and saves from the last field.</p>
  <p style="font-size:13px;color:#64748b">F7 (or Alt+Shift+7; on a Mac Option+Shift+7, or fn+F7) clears the form for a new entry. On contract, voucher, cash and journal pages, F8 (or Alt+Shift+8; on a Mac Option+Shift+8, or fn+F8) shows the last saved record (read only): ↑ goes to older records, ↓ to newer ones, Enter edits it, and Esc (or ↓ past the newest) returns to the entry you were typing. On other pages F8 opens the saved-entry list. Export PDF opens the browser print dialog, where you can choose Save as PDF. Export CSV downloads visible report or entry data.</p>
  <form method="dialog" style="text-align:right;margin-top:16px"><button style="padding:8px 18px;border:1px solid #e2e8f0;border-radius:7px;background:#0a0f1a;color:#fff;cursor:pointer;font-weight:600">Close</button></form>
</dialog>
<script src="{{ asset('js/page-toolbar.js') }}?v={{ filemtime(public_path('js/page-toolbar.js')) }}" defer></script>
