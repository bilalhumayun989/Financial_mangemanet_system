@props(['quality' => null])
{{-- Links a yarn quality or SKU to that quality's stock history (every purchase in and D.O. out). --}}
@if(filled($quality))<a class="r-link" title="Open stock history of this quality" href="{{ route('accounts.report', ['report' => 'stock-report', 'quality' => $quality, 'preview' => 1]) }}">{{ $slot }}</a>@else{{ $slot }}@endif
