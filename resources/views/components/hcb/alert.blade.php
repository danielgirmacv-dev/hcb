{{--
    Warning alert box.
    Usage: <x-hcb.alert type="warning">...</x-hcb.alert>
    Types: warning | error | success | info
--}}
@props(['type' => 'warning'])

@php
$styles = [
    'warning' => 'bg-hcb-warning border-amber-300 text-hcb-warning-text',
    'error'   => 'bg-red-50 border-red-300 text-red-800',
    'success' => 'bg-emerald-50 border-emerald-300 text-emerald-800',
    'info'    => 'bg-blue-50 border-blue-300 text-blue-800',
];
$icons = [
    'warning' => '<path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/>',
    'error'   => '<path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>',
    'success' => '<path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/>',
    'info'    => '<path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>',
];
$style = $styles[$type] ?? $styles['warning'];
$icon  = $icons[$type]  ?? $icons['warning'];
@endphp

<div class="flex items-start gap-3 px-4 py-3 rounded-input border {{ $style }} text-[13px] font-medium">
    <svg class="w-5 h-5 shrink-0 mt-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
        {!! $icon !!}
    </svg>
    <div class="leading-snug">{{ $slot }}</div>
</div>
