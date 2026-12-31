@props(['search' => ''])

{{-- Finds a yarn by SKU or name on the stock reports and keeps the dates and the Lifted choice. --}}
<form class="rp-search" method="get" role="search">
  @foreach(request()->except(['quality', 'preview']) as $name => $value)
  @if(is_string($value))<input type="hidden" name="{{ $name }}" value="{{ $value }}">@endif
  @endforeach
  <input type="hidden" name="preview" value="1">
  <input name="quality" list="stock-qualities" value="{{ $search }}" maxlength="100" placeholder="Search SKU or yarn name" aria-label="Search SKU or yarn name">
  <button class="rp-btn primary" type="submit">Search</button>
  @if($search !== '')<a class="rp-btn" href="{{ request()->fullUrlWithoutQuery('quality') }}">All Qualities</a>@endif
</form>
