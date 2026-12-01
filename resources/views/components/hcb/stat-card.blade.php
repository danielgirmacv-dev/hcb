{{--
    Stat card for KPI numbers.
    Props: label, value, sub (optional), color (teal|amber|red|gray), trend (optional string)
--}}
@props(['label', 'value', 'sub' => null, 'color' => 'teal', 'icon' => null])

@php
$colors = [
    'teal'  => ['bg' => 'bg-teal-50',   'dot' => 'bg-hcb-primary',  'val' => 'text-hcb-primary'],
    'amber' => ['bg' => 'bg-amber-50',  'dot' => 'bg-amber-500',    'val' => 'text-amber-700'],
    'red'   => ['bg' => 'bg-red-50',    'dot' => 'bg-red-500',      'val' => 'text-red-700'],
    'gray'  => ['bg' => 'bg-gray-50',   'dot' => 'bg-gray-400',     'val' => 'text-hcb-text'],
    'green' => ['bg' => 'bg-emerald-50','dot' => 'bg-emerald-600',  'val' => 'text-emerald-700'],
];
$c = $colors[$color] ?? $colors['teal'];
@endphp

<x-hcb.card>
    <div class="flex items-start justify-between gap-2 mb-3">
        <span class="text-[12px] font-semibold uppercase tracking-widest text-hcb-muted leading-none">{{ $label }}</span>
        @if($icon)
            <span class="shrink-0 w-7 h-7 rounded-lg {{ $c['bg'] }} flex items-center justify-center">
                <span class="w-4 h-4 {{ $c['dot'] }} rounded-sm opacity-80">{!! $icon !!}</span>
            </span>
        @endif
    </div>
    <div class="text-[32px] font-bold leading-none {{ $c['val'] }} tabular-nums">{{ $value }}</div>
    @if($sub)
        <div class="mt-2 text-[12px] text-hcb-muted leading-snug">{{ $sub }}</div>
    @endif
</x-hcb.card>
