@props(['page' => null, 'id' => null])
{{-- Links its text to the saved entry on its own page. Plain text for old entry types that have no page. --}}
@php($entryPage = ['drawings' => 'home-expenses', 'delivery-order' => 'sale-voucher'][$page] ?? $page)
@if($id && $entryPage && config("business.pages.{$entryPage}") && auth()->user()->hasAccess($entryPage))<a class="r-link" title="Open this saved entry" href="{{ route('business.page', ['page' => $entryPage, 'record' => $id]) }}">{{ $slot }}</a>@else{{ $slot }}@endif
