<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width,initial-scale=1">
  <x-favicon />
  <title>Yarn Quality / SKU · QYH</title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
  <style>
    *{box-sizing:border-box}body{margin:0;background:var(--surface);color:var(--text);font-family:Inter,Arial,sans-serif}.yq-wrap{max-width:1240px;margin:0 auto;padding:28px 24px 52px}.yq-head{display:flex;align-items:flex-start;justify-content:space-between;gap:18px;margin-bottom:22px}.yq-head h1{margin:0;font-size:26px;font-weight:750;letter-spacing:-.4px}.yq-head p{margin:7px 0 0;color:var(--muted);font-size:13px;line-height:1.55}.yq-links{display:flex;gap:8px;flex-wrap:wrap}.yq-link,.yq-btn{display:inline-flex;align-items:center;justify-content:center;min-height:38px;padding:8px 13px;border:1px solid var(--line-strong);border-radius:7px;background:#fff;color:var(--ink);text-decoration:none;font:600 12px Inter,Arial,sans-serif;cursor:pointer}.yq-link:hover,.yq-btn:hover{border-color:var(--strong);background:var(--tint)}.yq-btn.primary{background:var(--strong);border-color:var(--strong);color:#fff}.yq-btn.primary:hover{background:var(--strong)}.yq-panel{margin-bottom:18px;border:1px solid var(--line);border-radius:10px;background:#fff;box-shadow:0 2px 8px rgba(31,68,121,.04)}.yq-panel h2{margin:0;font-size:16px}.yq-create{padding:22px 24px}.yq-create-head{margin-bottom:15px}.yq-create-head p{margin:5px 0 0;color:var(--muted);font-size:12px}.yq-form-grid{display:grid;grid-template-columns:1fr 1fr auto;align-items:end;gap:16px}.yq-field label{color:var(--muted);font-size:10px;font-weight:700;letter-spacing:.05em;text-transform:uppercase}.yq-field input{width:100%;height:39px;padding:0 10px;border:1px solid var(--line-strong);border-radius:6px;background:#fff;color:var(--text);font:13px Inter,Arial,sans-serif}.yq-field input:focus{outline:2px solid var(--line-strong);border-color:var(--strong)}.yq-alert{padding:11px 14px;margin:0 0 14px;border:1px solid #86efac;border-radius:7px;background:#f0fdf4;color:#166534;font-size:13px}.yq-errors{padding:11px 14px;margin:0 0 14px;border:1px solid #fca5a5;border-radius:7px;background:#fef2f2;color:#991b1b;font-size:13px}.yq-table-panel{overflow:hidden}.yq-table-head{display:flex;align-items:center;justify-content:space-between;gap:12px;flex-wrap:wrap;padding:16px 24px;border-bottom:1px solid var(--line)}.yq-count{margin-right:auto;color:var(--muted);font-size:12px}.yq-scroll{overflow-x:auto}.yq-table{width:100%;table-layout:fixed;border-collapse:collapse;min-width:680px}.yq-table th:nth-child(2){width:22%}.yq-table th:nth-child(3){width:16%}.yq-table th:nth-child(4){width:190px}.yq-table th:nth-child(3),.yq-table td:nth-child(3){text-align:center}.yq-table th{padding:12px 24px;background:var(--surface);color:var(--muted);text-align:left;font-size:12px}.yq-table td{padding:9px 24px;border-top:1px solid var(--line-soft);vertical-align:middle}.yq-table td>input{width:100%;height:42px;padding:0 12px;border:1px solid var(--line-strong);border-radius:8px;font:14px Inter,Arial,sans-serif}.yq-code{font-weight:700;color:var(--strong)}.yq-uses{text-align:right;color:var(--muted);font-size:12px}.yq-empty{padding:32px;text-align:center;color:var(--muted);font-size:13px}.yq-help{padding:14px 24px;border-top:1px solid var(--line-soft);color:var(--muted);font-size:12px;line-height:1.5}.yq-create .yq-field{position:relative}.yq-create .ysc-note{position:absolute;top:100%;left:0;right:0;margin-top:3px}.yq-create form{padding-bottom:12px}@media(max-width:680px){.yq-create .ysc-note{position:static}.yq-wrap{padding:20px 14px 36px}.yq-head{flex-direction:column}.yq-form-grid{grid-template-columns:1fr}}
  </style>
</head>
<body>
@include('components.main-navigation')
<main class="yq-wrap">
  <header class="yq-head">
    <div><h1>Yarn Quality / SKU</h1><p>Keep one unique SKU for each yarn quality. Saved vouchers and contracts use this same catalog.</p></div>
  </header>

  @if(session('success'))<div class="yq-alert" role="status">{{ session('success') }}</div>@endif
  @if($errors->any())<div class="yq-errors" role="alert">{{ $errors->first() }}</div>@endif

  @if(auth()->user()->hasAccess('yarn-qualities', 'add'))
  <section class="yq-panel yq-create" aria-labelledby="yq-add-title">
    <div class="yq-create-head"><h2 id="yq-add-title">Add Yarn Quality</h2><p>The next free SKU is filled in for you. To use your own, clear it and type: SKUs already used are shown as you type. The same name or SKU cannot be saved twice.</p></div>
    <form method="post" action="{{ route('yarn-qualities.store') }}">
      @csrf
      <div class="yq-form-grid">
        <div class="yq-field"><label for="new-quality-name">Yarn quality name</label><input id="new-quality-name" name="name" maxlength="100" value="{{ old('name') }}" placeholder="Yarn quality name" required></div>
        <div class="yq-field"><label for="new-quality-sku">Unique Yarn SKU</label><input id="new-quality-sku" name="sku" inputmode="numeric" pattern="[0-9]{4}" maxlength="4" value="{{ old('sku', $nextSku) }}" placeholder="SKU number" required></div>
        <button class="yq-btn primary" type="submit">Save Yarn SKU</button>
      </div>
    </form>
  </section>
  @endif

  <section class="yq-panel yq-table-panel" aria-labelledby="yq-list-title">
    <div class="yq-table-head"><h2 id="yq-list-title">Saved Yarn Qualities</h2><span class="yq-count">{{ $qualities->count() }} total</span><x-list-filter list=".yq-table-panel" :dates="false" placeholder="Yarn name or SKU" /></div>
    <div class="yq-scroll"><table class="yq-table">
      <thead><tr><th>Yarn Quality</th><th>Yarn SKU</th><th>Saved Entries</th><th>Update</th></tr></thead>
      <tbody>
        @php($mayEdit = auth()->user()->hasAccess('yarn-qualities', 'edit'))
        @forelse($qualities as $quality)
        @php($formId = 'quality-edit-'.$quality->id)
        <tr data-list-row data-list-text="{{ $quality->name }} {{ $quality->sku }}">
          <td><input form="{{ $formId }}" aria-label="Yarn quality name" name="name" maxlength="100" value="{{ $quality->name }}" required @readonly(! $mayEdit)></td>
          <td><input form="{{ $formId }}" class="yq-code" aria-label="Yarn SKU" name="sku" inputmode="numeric" pattern="[0-9]{4}" maxlength="4" value="{{ $quality->sku }}" required @readonly(! $mayEdit)></td>
          <td class="yq-uses">{{ $quality->business_entries_count }}</td>
          <td><form id="{{ $formId }}" method="post" action="{{ route('yarn-qualities.update',$quality) }}">@csrf @method('PUT')@if($mayEdit)<button class="yq-btn" type="submit">Save changes</button>@endif</form></td>
        </tr>
        @empty
        <tr><td class="yq-empty" colspan="4">No yarn qualities yet. Add the first quality above.</td></tr>
        @endforelse
      </tbody>
    </table></div>
    <div class="yq-help">Changing a quality name or SKU updates all linked business entries in the same transaction, preserving the one-name/one-SKU mapping.</div>
  </section>
</main>
<x-yarn-sku-check />
<script>
(()=>{
  const qualities=@json($qualities->map(fn($quality)=>['sku'=>$quality->sku,'name'=>$quality->name])->values(), JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE);
  const nameInput=document.getElementById('new-quality-name');
  if(nameInput)yarnQualityCheck({nameInput,skuInput:document.getElementById('new-quality-sku'),qualities});
  document.querySelectorAll('.yq-table input.yq-code:not([readonly])').forEach(skuInput=>{
    yarnQualityCheck({nameInput:skuInput.closest('tr').querySelector('[name=name]'),skuInput,qualities,ownSku:skuInput.defaultValue});
  });
})();
</script>
</body>
</html>
