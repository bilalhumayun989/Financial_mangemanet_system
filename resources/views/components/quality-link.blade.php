@props(['quality' => null, 'from' => null, 'to' => null])
{{-- Links a yarn quality or SKU to that quality's stock history (every purchase in and D.O. out). --}}
@if(filled($quality) && auth()->user()->hasAccess('stock-report'))<a class="r-link" title="Open stock history of this quality" href="{{ route('accounts.report', array_filter(['report' => 'stock-report', 'quality' => $quality, 'from' => $from?->toDateString(), 'to' => $to?->toDateString(), 'preview' => 1])) }}">{{ $slot }}</a>@else{{ $slot }}@endif
