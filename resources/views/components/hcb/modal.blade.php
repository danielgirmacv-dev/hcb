{{--
    Confirmation modal shell.
    Props: title, wire:model (passed via $attributes on <div>)
--}}
@props(['title' => 'Confirm Action', 'danger' => false])

<div class="fixed inset-0 z-50 flex items-center justify-center p-4"
     x-data
     x-show="{{ $attributes->get('x-show', 'true') }}"
     x-transition.opacity
     style="display:none">
    <div class="absolute inset-0 bg-black/40 backdrop-blur-sm" {{ $attributes->whereStartsWith('wire:click') }}></div>
    <div class="relative bg-white rounded-card shadow-2xl max-w-md w-full p-6 space-y-4 border border-hcb-border">
        <div class="flex items-center justify-between pb-3 border-b border-hcb-border">
            <h3 class="text-[16px] font-bold {{ $danger ? 'text-red-700' : 'text-hcb-text' }}">{{ $title }}</h3>
            {{ $close ?? '' }}
        </div>
        {{ $slot }}
    </div>
</div>
