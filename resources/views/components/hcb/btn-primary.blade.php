{{--
    Primary (teal) button.
    Usage: <x-hcb.btn-primary href="...">Label</x-hcb.btn-primary>
           <x-hcb.btn-primary wire:click="save">Save</x-hcb.btn-primary>
--}}
@props(['href' => null, 'type' => 'button', 'size' => 'md'])

@php
$sizeClass = match($size) {
    'sm'  => 'px-3 py-2 text-[13px]',
    'lg'  => 'px-6 py-3 text-[15px]',
    default => 'px-4 py-2.5 text-[14px]',
};
$base = 'inline-flex items-center gap-2 font-semibold rounded-input text-white bg-hcb-primary hover:bg-hcb-primary-dark active:scale-95 transition focus:outline-none focus:ring-2 focus:ring-hcb-primary focus:ring-offset-1 disabled:opacity-50 disabled:pointer-events-none ' . $sizeClass;
@endphp

@if($href)
    <a href="{{ $href }}" {{ $attributes->merge(['class' => $base]) }} wire:navigate>{{ $slot }}</a>
@else
    <button type="{{ $type }}" {{ $attributes->merge(['class' => $base]) }}>{{ $slot }}</button>
@endif
