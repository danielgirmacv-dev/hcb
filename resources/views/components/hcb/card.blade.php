{{--
    White card with 12px radius, 18px padding, 1px border.
    Usage: <x-hcb.card class="...">...</x-hcb.card>
--}}
@props(['class' => ''])

<div {{ $attributes->merge(['class' => 'bg-hcb-card border border-hcb-border rounded-card p-[18px] ' . $class]) }}>
    {{ $slot }}
</div>
