<style>
/* ============================================================
   DESIGN SYSTEM — Financial Management System
   Colors: #000 text · #fff bg · #8DFFF9 accent (cyan)
   Style: Glass morphism + clean modern
   ============================================================ */
:root {
  --accent: #8DFFF9;
  --accent-dark: #00C9C0;
  --accent-glow: rgba(141,255,249,0.18);
  --accent-border: rgba(141,255,249,0.35);
  --bg: #ffffff;
  --bg-subtle: #f7f9fc;
  --bg-glass: rgba(255,255,255,0.72);
  --border: #e2e8f0;
  --border-strong: #c8d4e0;
  --text: #0a0f1a;
  --text-muted: #64748b;
  --text-light: #94a3b8;
  --shadow-sm: 0 1px 4px rgba(0,0,0,0.06);
  --shadow: 0 4px 16px rgba(0,0,0,0.08);
  --shadow-lg: 0 8px 32px rgba(0,0,0,0.12);
  --radius: 12px;
  --radius-sm: 8px;
  --radius-xs: 5px;
  --font: 'Inter', system-ui, -apple-system, 'Segoe UI', sans-serif;
}
*{box-sizing:border-box;margin:0;padding:0}
body{font-family:var(--font);color:var(--text);background:var(--bg);font-size:14px;line-height:1.5;-webkit-font-smoothing:antialiased}
a{color:inherit;text-decoration:none}
button,input,select,textarea{font:inherit}
/* ---- GLASS CARD ---- */
.glass-card{
  background:var(--bg-glass);
  backdrop-filter:blur(12px);
  -webkit-backdrop-filter:blur(12px);
  border:1px solid var(--border);
  border-radius:var(--radius);
  box-shadow:var(--shadow);
}
/* ---- ACCENT LINE (top border glow) ---- */
.accent-top{border-top:2px solid var(--accent)!important}
/* ---- BUTTONS ---- */
.ds-btn{
  display:inline-flex;align-items:center;gap:6px;
  height:38px;padding:0 16px;
  border:1px solid var(--border-strong);
  border-radius:var(--radius-xs);
  background:#fff;color:var(--text);
  font-size:12.5px;font-weight:600;cursor:pointer;
  transition:all .15s;white-space:nowrap;
}
.ds-btn:hover{background:var(--bg-subtle);border-color:var(--accent-dark)}
.ds-btn:focus-visible{outline:2px solid var(--accent);outline-offset:2px}
.ds-btn.primary{background:var(--text);color:#fff;border-color:var(--text)}
.ds-btn.primary:hover{background:#1e293b}
.ds-btn.accent{background:var(--accent);color:var(--text);border-color:var(--accent-dark)}
.ds-btn.accent:hover{background:#6bf5ef}
.ds-btn.danger{color:#dc2626;border-color:#fca5a5}
.ds-btn.danger:hover{background:#fef2f2}
.ds-btn.sm{height:32px;padding:0 12px;font-size:11.5px}
/* ---- FORM FIELDS ---- */
.ds-field{display:flex;flex-direction:column;gap:5px}
.ds-field label{font-size:11.5px;font-weight:600;color:var(--text-muted);text-transform:uppercase;letter-spacing:.4px}
.ds-input{
  width:100%;height:40px;padding:0 11px;
  border:1px solid var(--border-strong);
  border-radius:var(--radius-xs);
  background:#fff;color:var(--text);
  font-size:13px;transition:border-color .15s,box-shadow .15s;
}
.ds-input:focus,.ds-input:focus-visible{
  outline:none;border-color:var(--accent-dark);
  box-shadow:0 0 0 3px var(--accent-glow);
}
.ds-select{
  width:100%;height:40px;padding:0 11px;
  border:1px solid var(--border-strong);
  border-radius:var(--radius-xs);
  background:#fff;color:var(--text);
  font-size:13px;cursor:pointer;
  transition:border-color .15s,box-shadow .15s;
}
.ds-select:focus{outline:none;border-color:var(--accent-dark);box-shadow:0 0 0 3px var(--accent-glow)}
.ds-textarea{
  width:100%;padding:10px 11px;
  border:1px solid var(--border-strong);
  border-radius:var(--radius-xs);
  background:#fff;color:var(--text);
  font-size:13px;resize:vertical;min-height:88px;
  transition:border-color .15s,box-shadow .15s;
}
.ds-textarea:focus{outline:none;border-color:var(--accent-dark);box-shadow:0 0 0 3px var(--accent-glow)}
/* ---- TABLES ---- */
.ds-table{width:100%;border-collapse:collapse;font-size:12.5px;white-space:nowrap}
.ds-table th{text-align:left;padding:10px 12px;background:var(--bg-subtle);color:var(--text-muted);font-size:10.5px;font-weight:700;text-transform:uppercase;letter-spacing:.5px;border-bottom:2px solid var(--border)}
.ds-table td{padding:10px 12px;border-bottom:1px solid var(--border);color:var(--text)}
.ds-table tbody tr:hover{background:rgba(141,255,249,.06)}
.ds-table .num{text-align:right;font-variant-numeric:tabular-nums}
.ds-table .empty-row td{text-align:center;padding:32px;color:var(--text-light);font-style:italic}
/* ---- BADGE ---- */
.ds-badge{display:inline-block;padding:3px 10px;border-radius:20px;font-size:11px;font-weight:600;background:var(--bg-subtle);color:var(--text-muted);border:1px solid var(--border)}
.ds-badge.accent{background:rgba(141,255,249,.18);color:#007a75;border-color:var(--accent-border)}
.ds-badge.success{background:#f0fdf4;color:#166534;border-color:#bbf7d0}
.ds-badge.warn{background:#fffbeb;color:#92400e;border-color:#fde68a}
.ds-badge.danger{background:#fef2f2;color:#991b1b;border-color:#fecaca}
/* ---- ALERT ---- */
.ds-alert{padding:11px 15px;border-radius:var(--radius-xs);font-size:13px;border:1px solid}
.ds-alert.success{background:#f0fdf4;color:#166534;border-color:#86efac}
.ds-alert.error{background:#fef2f2;color:#991b1b;border-color:#fca5a5}
/* ---- STAT CARD ---- */
.ds-stat{padding:18px 20px;border-radius:var(--radius);background:#fff;border:1px solid var(--border);box-shadow:var(--shadow-sm);transition:transform .15s,box-shadow .15s}
.ds-stat:hover{transform:translateY(-2px);box-shadow:var(--shadow)}
.ds-stat-label{font-size:11px;font-weight:700;text-transform:uppercase;letter-spacing:.5px;color:var(--text-muted);display:flex;align-items:center;gap:7px}
.ds-stat-label .dot{width:7px;height:7px;border-radius:50%;background:var(--accent-dark)}
.ds-stat-value{font-size:26px;font-weight:800;letter-spacing:-.8px;margin-top:10px;color:var(--text)}
.ds-stat-value .unit{font-size:13px;font-weight:600;color:var(--text-muted);margin-left:4px}
.ds-stat.red .ds-stat-value{color:#dc2626}
/* ---- SECTION TITLE ---- */
.ds-section-title{font-size:14px;font-weight:700;color:var(--text);margin-bottom:14px;display:flex;align-items:center;justify-content:space-between;gap:10px}
.ds-section-title .sub{font-size:12px;font-weight:400;color:var(--text-muted)}
/* ---- SEARCH BAR ---- */
.ds-search{display:flex;gap:8px}
.ds-search input{flex:1;min-width:0}
/* ---- UTILITY ---- */
.ds-divider{border:0;border-top:1px solid var(--border);margin:16px 0}
.ds-nowrap{white-space:nowrap}
.ds-scroll{overflow:auto}
.ds-flex{display:flex;align-items:center;gap:10px}
.ds-grid-2{display:grid;grid-template-columns:1fr 1fr;gap:14px}
.ds-grid-4{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:12px}
/* ---- VOUCHER TOTAL BOX ---- */
.ds-total-box{padding:12px 16px;background:var(--bg-subtle);border:1px solid var(--border);border-radius:var(--radius-xs);border-left:3px solid var(--accent)}
.ds-total-box .label{font-size:11px;font-weight:600;color:var(--text-muted);text-transform:uppercase}
.ds-total-box .amount{font-size:22px;font-weight:800;letter-spacing:-.5px;margin-top:5px}
/* ---- CHIPS (radio-style) ---- */
.ds-chips{display:flex;gap:8px;flex-wrap:wrap}
.ds-chip input{position:absolute;opacity:0;width:0;height:0}
.ds-chip span{display:block;padding:7px 16px;border:1px solid var(--border-strong);border-radius:20px;font-size:13px;font-weight:500;cursor:pointer;transition:all .12s}
.ds-chip input:checked+span{background:var(--text);color:#fff;border-color:var(--text)}
.ds-chip input:focus-visible+span{outline:2px solid var(--accent);outline-offset:2px}
/* ---- PAGE WRAP ---- */
.ds-wrap{max-width:1600px;margin:0 auto;padding:28px clamp(14px,2.5vw,48px) 54px}
.ds-wrap.full-width{max-width:none}
/* ---- HEADER BAR (top of a page) ---- */
.ds-page-header{display:flex;justify-content:space-between;align-items:center;gap:16px;margin-bottom:26px;flex-wrap:wrap}
.ds-page-header h1{font-size:26px;font-weight:800;letter-spacing:-.6px}
.ds-page-header .sub{font-size:13px;color:var(--text-muted);margin-top:3px}
/* ---- VOUCHER HEAD PANEL ---- */
.ds-voucher-panel{border-radius:var(--radius);overflow:hidden;border:1px solid var(--border);box-shadow:var(--shadow);margin-bottom:18px}
.ds-voucher-head{padding:20px 24px;background:linear-gradient(135deg,var(--bg-subtle),#edfffe)}
.ds-voucher-head.sale{background:linear-gradient(135deg,#f8f4ff,#edfffe)}
.ds-voucher-head.purchase{background:linear-gradient(135deg,#f4f8ff,#edfffe)}
.ds-voucher-head.cash{background:linear-gradient(135deg,#f4fff8,#edfffe)}
.ds-voucher-head.contract{background:linear-gradient(135deg,#fffbf4,#edfffe)}
.ds-voucher-head-row{display:flex;justify-content:space-between;align-items:center;gap:12px;margin-bottom:18px}
.ds-voucher-title{font-size:20px;font-weight:800;letter-spacing:.3px;display:flex;align-items:center;gap:10px}
.ds-voucher-title::before{content:'';display:block;width:4px;height:24px;background:var(--accent);border-radius:2px}
.ds-voucher-body{padding:18px 24px;background:var(--bg-subtle)}
/* ---- LINE TABLE ---- */
.ds-line-table-wrap{border:1px solid var(--border);border-radius:var(--radius-xs);overflow:hidden;overflow-x:auto}
.ds-line-table{width:100%;border-collapse:collapse;font-size:12px}
.ds-line-table th{padding:9px 10px;background:#f1f5f9;color:var(--text-muted);font-size:10px;font-weight:700;text-transform:uppercase;letter-spacing:.5px;border-bottom:1px solid var(--border);text-align:left}
.ds-line-table td{padding:5px 6px;border-bottom:1px solid var(--border)}
.ds-line-table tr:last-child td{border-bottom:0}
.ds-line-table input,.ds-line-table select{width:100%;height:32px;padding:0 8px;border:1px solid var(--border);border-radius:4px;font-size:12px;background:#fff}
.ds-line-table input:focus,.ds-line-table select:focus{outline:none;border-color:var(--accent-dark);box-shadow:0 0 0 2px var(--accent-glow)}
/* ---- REPORT / PRINT ---- */
.ds-report-paper{background:#fff;border:1px solid var(--border);border-radius:var(--radius);padding:28px clamp(14px,3vw,36px);box-shadow:var(--shadow)}
.ds-report-heading{text-align:center;font-size:22px;font-weight:800;letter-spacing:-.4px;margin-bottom:5px}
.ds-report-subheading{text-align:center;font-size:13px;color:var(--text-muted);margin-bottom:20px}
/* ---- PARAM FORM ---- */
.ds-params{background:var(--bg-subtle);border:1px solid var(--border);border-radius:var(--radius);padding:28px}
.ds-params h2{font-size:19px;font-weight:700;margin-bottom:5px}
.ds-params p{color:var(--text-muted);font-size:13px;margin-bottom:22px}
/* ---- Scroll fix for small tables ---- */
@media(max-width:1000px){.ds-wrap{padding:20px 16px 36px}}
@media(max-width:650px){.ds-page-header{align-items:flex-start;flex-direction:column}.ds-grid-4{grid-template-columns:repeat(2,minmax(0,1fr))}}
@media(max-width:420px){.ds-grid-4{grid-template-columns:1fr}.ds-grid-2{grid-template-columns:1fr}}
</style>
