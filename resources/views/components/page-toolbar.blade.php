<style>
/* ===== PAGE TOOLBAR ===== */
.page-toolbar{background:#fff;border-bottom:1px solid #e2e8f0;border-top:1px solid #e2e8f0;position:relative;z-index:50;box-shadow:0 1px 4px rgba(0,0,0,.05)}
.ptb-row{display:flex;align-items:center;gap:6px;min-height:44px;padding:5px max(16px,calc((100vw - 1600px)/2));overflow-x:auto}
.ptb-btn{display:inline-flex;align-items:center;gap:6px;height:32px;padding:0 11px;border:1px solid #d1d9e0;border-radius:7px;background:#fff;color:#374151;font:600 12px Inter,Arial,sans-serif;text-decoration:none;white-space:nowrap;cursor:pointer;flex-shrink:0}
.ptb-btn:hover,.ptb-btn:focus-visible{border-color:#00C9C0;background:#f0fdfc;color:#0a0f1a;outline:none}
.ptb-btn.primary{background:#0a0f1a;border-color:#0a0f1a;color:#8DFFF9}
.ptb-btn.primary:hover,.ptb-btn.primary:focus-visible{background:#1e293b}
.ptb-btn.danger{border-color:#fecaca;color:#b91c1c}
.ptb-btn.danger:hover,.ptb-btn.danger:focus-visible{border-color:#dc2626;background:#fef2f2}
.ptb-btn svg{width:14px;height:14px;fill:none;stroke:currentColor;stroke-width:1.7;stroke-linecap:round;stroke-linejoin:round}
.ptb-group{display:flex;align-items:center;gap:6px;flex-shrink:0}
.ptb-group:not([hidden])~.ptb-group{padding-left:8px;border-left:1px solid #e2e8f0}
.ptb-group.end{margin-left:auto}
.ptb-btn[hidden],.ptb-group[hidden]{display:none!important}
.ptb-shortcut-hint{max-width:1600px;margin:12px auto 16px;padding:9px 14px;color:#64748b;font-size:11.5px;text-align:center}
.ptb-shortcut-hint kbd{padding:2px 6px;border:1px solid #cbd5e1;border-radius:4px;background:#f8fafc;color:#334155;font:600 10.5px ui-monospace,monospace}
@media print{.app-nav,.page-toolbar,.ptb-shortcut-hint{display:none!important}}
</style>
@php
  // Each page lists only the actions it needs. page-toolbar.js then hides an action while it cannot
  // work (e.g. Delete until a saved record is open, Print until there is something to print).
  $toolbarPage = request()->routeIs('business.page') ? (string) request()->route('page') : null;
  $toolbarReport = request()->routeIs('accounts.report') ? (string) request()->route('report') : null;
  $dayBookPages = ['cash-payment', 'cash-receipt', 'journal-voucher', 'cash-detail', 'capital-tracking', 'home-expenses', 'purchase-voucher', 'sale-voucher'];

  $toolbarActions = match (true) {
      $toolbarPage !== null => [
          ['new', 'save', 'delete'],
          ['history', 'newer', 'edit', 'back', ...(in_array($toolbarPage, ['cash-payment', 'cash-receipt'], true) ? ['add-line'] : []), 'list'],
      ],
      request()->routeIs('parties.index') => [['new', 'save', 'delete'], ['list']],
      request()->routeIs('yarn-qualities.index') => [['new', 'save'], ['list']],
      $toolbarReport !== null, request()->routeIs('year-end.index') => [['run']],
      default => [],
  };

  $toolbarLinks = [];
  if (in_array($toolbarPage, $dayBookPages, true)) {
      $toolbarLinks['Post in Day Book'] = route('accounts.report', ['report' => 'day-book', 'from' => now()->subYear()->startOfYear()->toDateString(), 'to' => now()->toDateString(), 'transaction' => $toolbarPage, 'posted' => 'no', 'preview' => 1]);
  }
  if ($toolbarPage === 'sale-contract') {
      $toolbarLinks['Sale Voucher / D.O.'] = route('business.page', 'sale-voucher');
  }
  if ($toolbarPage === 'purchase-contract') {
      $toolbarLinks['Purchase Voucher'] = route('business.page', 'purchase-voucher');
  }
  if (in_array($toolbarPage, ['sale-voucher', 'purchase-voucher'], true) || request()->routeIs('yarn-qualities.index')) {
      $toolbarLinks['Stock Report'] = route('accounts.report', ['report' => 'stock-report', 'preview' => 1]);
  }
  if (in_array($toolbarReport, ['day-book', 'selected-ledger', 'selected-ledger-cash-flow', 'daily-sale-paper', 'purchase-paper', 'recovery-report', 'stock-report'], true) && request()->boolean('preview')) {
      $toolbarLinks['Change filters'] = route('accounts.report', ['report' => $toolbarReport, ...request()->except($toolbarReport === 'stock-report' ? ['preview', 'quality'] : ['preview'])]);
  }

  $toolbarButtons = [
      'new' => ['New', 'Clear the form for a new entry (F7)', '<path d="M10 3v14M3 10h14"/>'],
      'save' => ['Save', 'Save this form', '<path d="M3 2.8h11l3 3v11.4H3z"/><path d="M6 2.8v5h8v-5M6 17v-6h8v6"/>'],
      'delete' => ['Delete', 'Delete the saved record that is open', '<path d="M3 5h14M7 5V3h6v2M5 5l1 12h8l1-12"/>'],
      'history' => ['Previous record', 'Show the last saved record, then older ones (F8)', '<path d="m13 4-7 6 7 6"/>'],
      'newer' => ['Newer', 'Show the next newer record', '<path d="m7 4 7 6-7 6"/>'],
      'edit' => ['Edit', 'Edit the record you are viewing', '<path d="m4 16 1-4 8.500-8.500 3 3L8 15z"/>'],
      'back' => ['Back to my entry', 'Return to the entry you were typing', '<path d="M8 5 3 10l5 5M3 10h14"/>'],
      'add-line' => ['Add line', 'Add another payment line', '<path d="M3 5h14M3 10h7M14 9v7M10.500 12.500h7"/>'],
      'list' => ['Saved list', 'Go to the saved list on this page', '<path d="M3 5h14M3 10h14M3 15h14"/>'],
      'run' => ['Show report', 'Show the report for the chosen filters', '<path d="M6 4l10 6-10 6z"/>'],
      'pdf' => ['Print / PDF', 'Print, or choose Save as PDF in the print window', '<path d="M5 7V2.800h10V7M5 14H3V8h14v6h-2M5 11h10v6H5z"/>'],
      'csv' => ['Export CSV', 'Download the list or report on this page for Excel', '<path d="M10 3v10M6 9l4 4 4-4M3 17h14"/>'],
      'help' => ['Help', 'Keyboard and button help', '<circle cx="10" cy="10" r="8"/><path d="M7.800 7.500a2.300 2.300 0 1 1 3.800 1.700c-1 .800-1.600 1.100-1.600 2.300M10 14.700h.010"/>'],
  ];
  $toolbarStartHidden = ['delete', 'newer', 'edit', 'back'];
@endphp
<div class="page-toolbar" role="toolbar" aria-label="Page actions">
  <div class="ptb-row">
    @foreach([...$toolbarActions, 'links', ['pdf', 'csv', 'help']] as $toolbarGroup)
      @if($toolbarGroup === 'links')
        @if($toolbarLinks)
        <div class="ptb-group">
          @foreach($toolbarLinks as $toolbarLabel => $toolbarUrl)<a class="ptb-btn" href="{{ $toolbarUrl }}">{{ $toolbarLabel }}</a>@endforeach
        </div>
        @endif
      @else
      <div @class(['ptb-group', 'end' => $loop->last])>
        @foreach($toolbarGroup as $toolbarAction)
        <button type="button" @class(['ptb-btn', 'primary' => in_array($toolbarAction, ['save', 'run'], true), 'danger' => $toolbarAction === 'delete']) data-tool-action="{{ $toolbarAction }}" title="{{ $toolbarButtons[$toolbarAction][1] }}" @if(in_array($toolbarAction, $toolbarStartHidden, true)) hidden @endif><svg viewBox="0 0 20 20" aria-hidden="true">{!! $toolbarButtons[$toolbarAction][2] !!}</svg><span>{{ $toolbarButtons[$toolbarAction][0] }}</span></button>
        @endforeach
      </div>
      @endif
    @endforeach
  </div>
</div>
<footer class="ptb-shortcut-hint" data-tool-hint hidden></footer>

<dialog id="page-tool-help" style="max-width:420px;border:1px solid #e2e8f0;padding:28px;border-radius:12px;color:#0a0f1a;box-shadow:0 20px 60px rgba(0,0,0,.18)">
  <h2 style="margin:0 0 12px;font-size:18px;font-weight:800">Keyboard &amp; Button Help</h2>
  <p style="font-size:13px;color:#64748b;margin-bottom:10px"><strong>Buttons on top:</strong> each page shows only what it needs. Delete appears when a saved record is open. Print / PDF and Export CSV appear when there is something to print or download.</p>
  <p style="font-size:13px;color:#64748b;margin-bottom:10px"><strong>Enter</strong> goes to the next field and saves from the last one. <strong>Esc</strong> leaves a field or closes a menu.</p>
  <p style="font-size:13px;color:#64748b"><strong>F7</strong> (or Alt+Shift+7; on a Mac Option+Shift+7, or fn+F7) clears the form. <strong>F8</strong> (or Alt+Shift+8; on a Mac Option+Shift+8, or fn+F8) shows the last saved record on contract, voucher, cash and journal pages: ↑ older, ↓ newer, Enter edits, Esc returns to your entry. On other entry pages F8 goes to the saved list.</p>
  <form method="dialog" style="text-align:right;margin-top:16px"><button style="padding:8px 18px;border:1px solid #e2e8f0;border-radius:7px;background:#0a0f1a;color:#fff;cursor:pointer;font-weight:600">Close</button></form>
</dialog>
<script src="{{ asset('js/page-toolbar.js') }}?v={{ filemtime(public_path('js/page-toolbar.js')) }}" defer></script>
