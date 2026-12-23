@props(['qualities'])

<datalist id="yarn-quality-names">
  @foreach($qualities as $quality)
    <option value="{{ $quality->name }}" label="{{ $quality->sku }}"></option>
  @endforeach
</datalist>
<datalist id="yarn-quality-skus">
  @foreach($qualities as $quality)
    <option value="{{ $quality->sku }}" label="{{ $quality->name }}"></option>
  @endforeach
</datalist>
<script>
(()=>{
  const qualities=@json($qualities->map(fn($quality)=>['sku'=>$quality->sku,'name'=>$quality->name])->values());
  const byName=new Map(qualities.map(quality=>[quality.name.trim().toLocaleLowerCase(),quality]));
  const bySku=new Map(qualities.map(quality=>[quality.sku.trim().toLocaleUpperCase(),quality]));
  document.querySelectorAll('[data-yarn-quality-name]').forEach(nameInput=>{
    nameInput.setAttribute('list','yarn-quality-names');
    const form=nameInput.form;
    const skuInput=form?.querySelector('[data-yarn-quality-sku]');
    if(!skuInput)return;
    skuInput.setAttribute('list','yarn-quality-skus');
    let linkedSku=byName.get(nameInput.value.trim().toLocaleLowerCase())?.sku||'';
    const syncFromName=()=>{
      const quality=byName.get(nameInput.value.trim().toLocaleLowerCase());
      if(quality){skuInput.value=quality.sku;linkedSku=quality.sku;return}
      if(linkedSku&&skuInput.value.trim().toLocaleUpperCase()===linkedSku){skuInput.value=''}
      linkedSku='';
    };
    const syncFromSku=()=>{
      const quality=bySku.get(skuInput.value.trim().toLocaleUpperCase());
      if(quality){nameInput.value=quality.name;linkedSku=quality.sku}
    };
    nameInput.addEventListener('input',syncFromName);
    nameInput.addEventListener('change',syncFromName);
    skuInput.addEventListener('input',syncFromSku);
    skuInput.addEventListener('change',syncFromSku);
    syncFromName();
  });
})();
</script>
