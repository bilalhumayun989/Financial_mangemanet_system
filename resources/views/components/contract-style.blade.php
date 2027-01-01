{{-- One look for the Sale Contract and Purchase Contract pages. --}}
<style>
.sc-stock-bar{display:flex;align-items:center;gap:14px;padding:12px 18px;background:var(--strong);color:#fff;border-radius:9px;margin-bottom:16px;font-size:12.5px;border-left:4px solid var(--accent)}
.sc-stock-bar strong{color:var(--on-strong);font-size:16px;margin-left:6px}
.sc-stock-bar span{margin-left:auto;color:var(--faint);font-size:11.5px}

.sc-panel{background:#fff;border:1px solid var(--line);border-radius:14px;overflow:hidden;box-shadow:0 4px 16px rgba(31,68,121,.07);margin-bottom:20px}
.sc-head{padding:20px 26px;background:linear-gradient(135deg,#fffbf4 0%,var(--tint) 100%);border-bottom:1px solid var(--line)}
.sc-head-row{display:flex;justify-content:space-between;align-items:center;gap:12px;margin-bottom:18px}
.sc-title{font-size:19px;font-weight:800;letter-spacing:.3px;color:var(--ink);display:flex;align-items:center;gap:10px}
.sc-title::before{content:'';display:block;width:4px;height:22px;background:var(--accent);border-radius:2px}

.sc-field{display:flex;flex-direction:column;gap:4px}
.sc-field label{font-size:10.5px;font-weight:700;text-transform:uppercase;letter-spacing:.4px;color:var(--muted)}
.sc-field input,.sc-field select,.sc-field textarea{width:100%;height:37px;padding:0 10px;border:1px solid var(--line-strong);border-radius:7px;background:#fff;color:var(--ink);font-size:12.5px;transition:all .15s}
.sc-field input:focus,.sc-field select:focus,.sc-field textarea:focus{outline:none;border-color:var(--accent);box-shadow:0 0 0 3px var(--glow)}
.sc-field input[readonly]{background:var(--surface);color:var(--muted)}

.sc-body{padding:18px 26px;background:var(--surface)}
.sc-party-autocomplete{position:relative}
.sc-party-options{position:absolute;z-index:20;top:calc(100% + 4px);left:0;right:0;max-height:220px;overflow-y:auto;padding:5px;border:1px solid var(--line-strong);border-radius:8px;background:#fff;box-shadow:0 10px 28px rgba(31,68,121,.16)}
.sc-party-options[hidden]{display:none}
.sc-party-option{display:block;width:100%;padding:9px 10px;border:0;border-radius:6px;background:#fff;color:var(--ink);text-align:left;font-size:12.5px;cursor:pointer}
.sc-party-option:hover,.sc-party-option.active{background:var(--tint);color:var(--strong)}
.sc-party-option strong{display:block;font-size:12.5px}
.sc-party-option small{display:block;margin-top:2px;color:var(--muted);font-size:11px}
.sc-party-empty{padding:10px;color:var(--faint);font-size:12px;text-align:center}

.sc-total-box{padding:12px 16px;background:var(--strong);color:#fff;border-radius:9px;border-left:3px solid var(--accent)}
.sc-total-box .label{font-size:10px;font-weight:600;text-transform:uppercase;letter-spacing:.5px;color:var(--on-strong)}
.sc-total-box .amount{font-size:20px;font-weight:800;margin-top:5px}

.sc-actions{display:flex;gap:9px;margin-top:16px;flex-wrap:wrap}
.sc-btn{height:40px;padding:0 18px;border:1px solid var(--line-strong);border-radius:8px;background:#fff;color:var(--ink);font-size:13px;font-weight:600;cursor:pointer;transition:all .15s;white-space:nowrap}
.sc-btn:hover{background:var(--surface);border-color:var(--accent)}
.sc-btn:focus-visible{outline:2px solid var(--accent);outline-offset:2px}
.sc-btn.primary{background:var(--strong);color:var(--on-strong);border-color:var(--strong)}
.sc-btn.primary:hover{background:var(--deep)}
.sc-btn.danger{color:#dc2626;border-color:#fca5a5}

.sc-ledger{background:#fff;border:1px solid var(--line);border-radius:14px;overflow:hidden;box-shadow:0 2px 8px rgba(31,68,121,.04)}
.sc-ledger-header{padding:16px 22px;border-bottom:1px solid var(--line-soft);display:flex;align-items:center;justify-content:space-between;gap:12px;flex-wrap:wrap}
.sc-table-scroll{overflow:auto}
.sc-table{width:100%;border-collapse:collapse;font-size:12px;white-space:nowrap}
.sc-table th{padding:9px 13px;background:var(--surface);color:var(--faint);font-size:10px;font-weight:700;text-transform:uppercase;letter-spacing:.5px;border-bottom:1px solid var(--line-soft);text-align:left}
.sc-table td{padding:10px 13px;border-bottom:1px solid var(--line-soft);color:var(--text)}
.sc-table tbody tr:hover{background:var(--surface)}
/* A long contract number wraps, so the names get the room and the status stays clear of the buttons. */
.sc-ledger .sc-table tbody tr:not(.empty-row) td:first-child{width:130px;min-width:130px;white-space:normal;overflow-wrap:anywhere}
body main .sc-ledger .sc-table :is(th,td){padding-left:8px;padding-right:8px}
body main .sc-ledger .sc-table :is(th,td):first-child{padding-left:14px}
.sc-ledger .sc-table th{white-space:normal}
body main .sc-ledger .sc-table tbody td:nth-child(3){min-width:140px}
body main .sc-ledger .sc-table tbody td:nth-child(4){min-width:120px}
.sc-table .empty-row td{text-align:center;padding:28px;color:var(--faint);font-style:italic}
.sc-rowbtn{border:0;background:transparent;color:var(--strong);font-size:12px;font-weight:600;cursor:pointer;text-decoration:underline;padding:0}
.sc-rowbtn.del{color:#dc2626}
.sc-status{display:inline-block;padding:3px 10px;border-radius:20px;font-size:10.5px;font-weight:600;background:#f0fdf4;color:#166534;border:1px solid #bbf7d0}
.sc-status.closed{background:var(--surface);color:var(--muted);border-color:var(--line)}

@media(max-width:620px){.sc-head-row{flex-direction:column;align-items:flex-start}.sc-head{padding:16px}.sc-body{padding:14px 16px}}
</style>
