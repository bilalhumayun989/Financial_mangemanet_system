<style>
/* ===== PAGE TOOLBAR ===== */
.page-toolbar{background:#fff;border-bottom:1px solid var(--line);position:relative;z-index:50}
.ptb-row{position:relative;display:flex;align-items:center;gap:7px;height:42px;padding:0 max(16px,calc((100vw - 1600px)/2));overflow-x:auto;scrollbar-width:none}
.ptb-row::-webkit-scrollbar{display:none}
.ptb-group{display:flex;align-items:center;gap:1px;flex-shrink:0}
.ptb-group+.ptb-group:not(.end){padding-left:8px;border-left:1px solid var(--line)}
.ptb-group.end{margin-left:auto}
.ptb-btn{display:inline-flex;align-items:center;gap:5px;height:28px;padding:0 8px;border:0;border-radius:6px;background:transparent;color:var(--text);font:500 12px Inter,Arial,sans-serif;text-decoration:none;white-space:nowrap;cursor:pointer;flex-shrink:0;transition:background .12s,color .12s}
.ptb-btn:hover{background:var(--mist);color:var(--ink)}
.ptb-btn:focus-visible{outline:2px solid var(--accent);outline-offset:-2px}
.ptb-btn.primary{margin:0 3px;padding:0 11px;background:var(--strong);color:var(--on-strong);font-weight:600}
.ptb-btn.primary:hover{background:var(--deep);color:var(--on-strong)}
.ptb-btn.danger:not(:disabled){color:#b91c1c}
.ptb-btn.danger:not(:disabled):hover{background:#fef2f2}
.ptb-btn:disabled,.ptb-btn.primary:disabled{background:transparent;color:var(--off);cursor:default}
.ptb-btn svg{width:15px;height:15px;flex-shrink:0;fill:none;stroke:currentColor;stroke-width:1.6;stroke-linecap:round;stroke-linejoin:round}
/* Arrows everybody knows: icon only, the name shows on hover and is read by screen readers. */
.ptb-btn.icon{justify-content:center;width:30px;padding:0}
.ptb-btn.icon span{position:absolute;width:1px;height:1px;overflow:hidden;clip-path:inset(50%)}
.ptb-shortcut-hint{max-width:1600px;margin:12px auto 16px;padding:9px 14px;color:var(--muted);font-size:11.5px;text-align:center}
.ptb-shortcut-hint kbd{padding:2px 6px;border:1px solid var(--line-strong);border-radius:4px;background:var(--surface);color:var(--text);font:600 10.5px ui-monospace,monospace}
@media print{.app-nav,.page-toolbar,.ptb-shortcut-hint{display:none!important}}
</style>
@php
  // Each page lists only the actions it needs. page-toolbar.js greys an action out while it cannot
  // work (e.g. Delete until a saved record is open, Undo until something was typed).
  $toolbarPage = request()->routeIs('business.page') ? (string) request()->route('page') : null;
  $toolbarReport = request()->routeIs('accounts.report') ? (string) request()->route('report') : null;
  $dayBookPages = ['cash-payment', 'cash-receipt', 'journal-voucher', 'cash-detail', 'capital-tracking', 'business-expenses', 'home-expenses', 'purchase-voucher', 'sale-voucher'];

  $hasPaymentLines = in_array($toolbarPage, ['cash-payment', 'cash-receipt'], true);
  $toolbarActions = match (true) {
      $toolbarPage !== null => [
          ['new', 'save', 'clear', 'cancel', 'delete'],
          ['undo', 'redo'],
          ['history', 'newer', 'edit'],
          $hasPaymentLines ? ['add-line', 'list'] : ['list'],
      ],
      request()->routeIs('parties.index') => [['new', 'save', 'clear', 'cancel', 'delete'], ['undo', 'redo'], ['history', 'newer'], ['list']],
      request()->routeIs('yarn-qualities.index') => [['new', 'save', 'clear'], ['undo', 'redo'], ['list']],
      request()->routeIs('cash-reconciliation.index') => [['save'], ['list']],
      $toolbarReport !== null, request()->routeIs('year-end.index') => [['go-back', 'refresh'], ['run', 'reset-filters']],
      default => [['refresh']],
  };

  $toolbarLinks = [];
  if (in_array($toolbarPage, $dayBookPages, true) && $navUser->hasAccess('day-book')) {
      $toolbarLinks['Day Book'] = [route('accounts.report', ['report' => 'day-book', 'from' => now()->subYear()->startOfYear()->toDateString(), 'to' => now()->toDateString(), 'transaction' => $toolbarPage, 'posted' => 'no', 'preview' => 1]), 'Post in Day Book: see and post the unposted entries of this page', 'M4 3h10a2 2 0 0 1 2 2v12H6a2 2 0 0 1-2-2zM4 15a2 2 0 0 1 2-2h10M8 7h5'];
  }
  if ($toolbarPage === 'sale-contract' && $navUser->hasAccess('sale-voucher')) {
      $toolbarLinks['Sale Voucher / D.O.'] = [route('business.page', 'sale-voucher'), 'Open Sale Voucher / D.O.', 'M2 5h9v9H2zM11 8h4l3 3v3h-7M5.500 16.500h.010M14.500 16.500h.010'];
  }
  if ($toolbarPage === 'purchase-contract' && $navUser->hasAccess('purchase-voucher')) {
      $toolbarLinks['Purchase Voucher'] = [route('business.page', 'purchase-voucher'), 'Open Purchase Voucher', 'M3 7l7-4 7 4v7l-7 4-7-4zM3 7l7 4 7-4M10 11v7'];
  }
  if ((in_array($toolbarPage, ['sale-voucher', 'purchase-voucher'], true) || request()->routeIs('yarn-qualities.index')) && $navUser->hasAccess('stock-report')) {
      $toolbarLinks['Stock Report'] = [route('accounts.report', ['report' => 'stock-report', 'preview' => 1]), 'Open Stock Report', 'M3 17V9M8 17V3M13 17v-6M18 17H2'];
  }
  if (in_array($toolbarReport, ['day-book', 'selected-ledger', 'selected-ledger-cash-flow', 'expense-ledger', 'daily-sale-paper', 'purchase-paper', 'recovery-report', 'stock-report', 'invoice-report'], true) && request()->boolean('preview')) {
      $toolbarLinks['Change filters'] = [route('accounts.report', ['report' => $toolbarReport, ...request()->except('preview')]), 'Go back to the filters, with your choices kept', 'M3 4h14l-5.500 7v5l-3-1.500V11z'];
  }

  $toolbarButtons = [
      'new' => ['New', 'Start a new entry (F7)', '<path d="M10 3v14M3 10h14"/>'],
      'save' => ['Save', 'Save this form', '<path d="M3 2.8h11l3 3v11.4H3z"/><path d="M6 2.8v5h8v-5M6 17v-6h8v6"/>'],
      'clear' => ['Clear', 'Empty what you typed (Undo brings it back)', '<path d="m8 16-5-5 8-8 6 6-7 7zM6.500 6.500l6 6M8 16h9"/>'],
      'cancel' => ['Cancel', 'Leave the saved record without changing it', '<path d="M5 5l10 10M15 5 5 15"/>'],
      'delete' => ['Delete', 'Delete the saved record that is open', '<path d="M3 5h14M7 5V3h6v2M5 5l1 12h8l1-12"/>'],
      'undo' => ['Undo', 'Undo the last change (Ctrl+Z)', '<path d="M7 4 3 8l4 4M3 8h9a5 5 0 0 1 0 9H8"/>'],
      'redo' => ['Redo', 'Do it again (Ctrl+Y)', '<path d="m13 4 4 4-4 4M17 8H8a5 5 0 0 0 0 9h4"/>'],
      'history' => ['Previous', 'Previous saved record (F8)', '<path d="m13 4-7 6 7 6"/>'],
      'newer' => ['Next', 'Next saved record', '<path d="m7 4 7 6-7 6"/>'],
      'edit' => ['Edit', 'Edit the record you are viewing', '<path d="m4 16 1-4 8.500-8.500 3 3L8 15z"/>'],
      'go-back' => ['Back', 'Go back to the page you came from', '<path d="M8 5 3 10l5 5M3 10h14"/>'],
      'refresh' => ['Refresh', 'Load the latest figures', '<path d="M16.500 8A7 7 0 1 0 17 11M17 3v5h-5"/>'],
      'reset-filters' => ['Reset filters', 'Remove all filters from this report', '<path d="M3 4h14l-5.500 7v5l-3-1.500V11zM14 14l4 4M18 14l-4 4"/>'],
      'add-line' => ['Add line', 'Add another payment line', '<path d="M3 5h14M3 10h7M14 9v7M10.500 12.500h7"/>'],
      'list' => ['Saved list', 'Go to the saved list on this page', '<path d="M3 5h14M3 10h14M3 15h14"/>'],
      'run' => ['Show report', 'Show the report for the chosen filters', '<path d="M6 4l10 6-10 6z"/>'],
      'pdf' => ['Download PDF', 'Save this form or report as a PDF file', '<path d="M5 2.800h7l3 3v11.400H5zM12 2.800v3h3M10 8.500v5.500M7.500 11.500l2.500 2.500 2.500-2.500"/>'],
      'print' => ['Print', 'Print this form or report (Ctrl+P)', '<path d="M5 7V2.800h10V7M5 14H3V8h14v6h-2M5 11h10v6H5z"/>'],
      'csv' => ['Export CSV', 'Download the list or report on this page for Excel', '<path d="M10 3v10M6 9l4 4 4-4M3 17h14"/>'],
      'help' => ['Help', 'Keyboard and button help', '<circle cx="10" cy="10" r="8"/><path d="M7.800 7.500a2.300 2.300 0 1 1 3.800 1.700c-1 .800-1.600 1.100-1.600 2.300M10 14.700h.010"/>'],
  ];
  // Only what this user's role allows on this page.
  $mayWrite = $pageRights['add'] || $pageRights['edit'];
  $toolbarRights = [
      'new' => $pageRights['add'], 'save' => $mayWrite, 'clear' => $mayWrite, 'undo' => $mayWrite, 'redo' => $mayWrite, 'add-line' => $mayWrite,
      'edit' => $pageRights['edit'], 'delete' => $pageRights['delete'],
      'print' => $pageRights['print'], 'pdf' => $pageRights['print'], 'csv' => $pageRights['print'],
  ];
  $toolbarStartDisabled = ['clear', 'cancel', 'delete', 'undo', 'redo', 'newer', 'edit'];
@endphp
<div class="page-toolbar" role="toolbar" aria-label="Page actions">
  <div class="ptb-row">
    @foreach([...$toolbarActions, 'links', ['print', 'pdf', 'csv', 'help']] as $toolbarGroup)
      @if($toolbarGroup === 'links')
        @if($toolbarLinks)
        <div class="ptb-group">
          @foreach($toolbarLinks as $toolbarLabel => [$toolbarUrl, $toolbarTitle, $toolbarIcon])<a class="ptb-btn" href="{{ $toolbarUrl }}" title="{{ $toolbarTitle }}"><svg viewBox="0 0 20 20" aria-hidden="true"><path d="{{ $toolbarIcon }}"/></svg><span>{{ $toolbarLabel }}</span></a>@endforeach
        </div>
        @endif
      @else
      <div @class(['ptb-group', 'end' => $loop->last])>
        @foreach($toolbarGroup as $toolbarAction)
        @continue(! ($toolbarRights[$toolbarAction] ?? true))
        <button type="button" @class(['ptb-btn', 'primary' => in_array($toolbarAction, ['save', 'run'], true), 'danger' => $toolbarAction === 'delete', 'icon' => in_array($toolbarAction, ['undo', 'redo', 'history', 'newer', 'help'], true)]) data-tool-action="{{ $toolbarAction }}" title="{{ $toolbarButtons[$toolbarAction][1] }}" @disabled(in_array($toolbarAction, $toolbarStartDisabled, true))><svg viewBox="0 0 20 20" aria-hidden="true">{!! $toolbarButtons[$toolbarAction][2] !!}</svg><span>{{ $toolbarButtons[$toolbarAction][0] }}</span></button>
        @endforeach
      </div>
      @endif
    @endforeach
  </div>
</div>
<footer class="ptb-shortcut-hint" data-tool-hint hidden></footer>

<dialog id="page-tool-help" style="max-width:420px;border:1px solid var(--line);padding:28px;border-radius:12px;color:var(--ink);box-shadow:0 20px 60px rgba(31,68,121,.18)">
  <h2 style="margin:0 0 12px;font-size:18px;font-weight:800">Keyboard &amp; Button Help</h2>
  <p style="font-size:13px;color:var(--muted);margin-bottom:10px"><strong>Buttons on top:</strong> a grey button has nothing to do right now. <strong>New</strong> starts a fresh entry. <strong>Clear</strong> empties what you typed. <strong>Cancel</strong> leaves a saved record without changing it. <strong>Undo</strong> (Ctrl+Z) and <strong>Redo</strong> (Ctrl+Y) work on the form until you save.</p>
  <p style="font-size:13px;color:var(--muted);margin-bottom:10px"><strong>Enter</strong> goes to the next field, also from notes, narration and remarks, and saves from the last one. <strong>Shift+Enter</strong> starts a new line there. <strong>Esc</strong> leaves a field or closes a menu.</p>
  <p style="font-size:13px;color:var(--muted)"><strong>F7</strong> (or Alt+Shift+7; on a Mac Option+Shift+7, or fn+F7) clears the form. <strong>F8</strong> (or Alt+Shift+8; on a Mac Option+Shift+8, or fn+F8) shows the last saved record on every entry page: ↑ older, ↓ newer, Enter edits, Esc returns to your entry. On Parties and Yarn SKU, F8 goes to the saved list.</p>
  <form method="dialog" style="text-align:right;margin-top:16px"><button style="padding:8px 18px;border:1px solid var(--line);border-radius:7px;background:var(--strong);color:#fff;cursor:pointer;font-weight:600">Close</button></form>
</dialog>
<script src="{{ asset('js/print-paper.js') }}?v={{ filemtime(public_path('js/print-paper.js')) }}" defer></script>
<script src="{{ asset('js/page-toolbar.js') }}?v={{ filemtime(public_path('js/page-toolbar.js')) }}" defer></script>
