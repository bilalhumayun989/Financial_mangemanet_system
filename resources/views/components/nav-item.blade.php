@props(['href', 'shortcut' => null])
{{-- One line of a top menu. The shortcut is a name from config/business.php → shortcuts. --}}
@php($shortcutKey = $shortcut ? (config('business.shortcuts')[$shortcut] ?? null) : null)
@if(! $shortcut || auth()->user()->hasAccess($shortcut))<a class="nav-drop-item" role="menuitem" href="{{ $href }}" @if($shortcutKey !== null) data-shortcut="{{ $shortcutKey }}" @endif><span>{{ $slot }}</span>@if($shortcutKey !== null)<span class="nav-drop-shortcut">Alt+{{ $shortcutKey }}</span>@endif</a>@endif
