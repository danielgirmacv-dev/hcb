{{--
    Sortable table header cell.
    Props: field (string), current (string), direction (asc|desc), label
    wire:click must be passed by the caller.
--}}
@props(['field', 'current', 'direction' => 'asc', 'label', 'align' => 'left'])

@php
$active = $current === $field;
$alignClass = $align === 'right' ? 'text-right justify-end' : 'text-left justify-start';
@endphp

<th scope="col"
    {{ $attributes->merge(['class' => 'px-4 py-3 text-[11px] font-semibold uppercase tracking-wider text-hcb-muted cursor-pointer select-none hover:text-hcb-text transition']) }}>
    <div class="flex items-center gap-1 {{ $alignClass }}">
        {{ $label }}
        @if($active)
            <svg class="w-3.5 h-3.5 shrink-0" fill="currentColor" viewBox="0 0 20 20">
                @if($direction === 'asc')
                    <path fill-rule="evenodd" d="M14.707 12.707a1 1 0 01-1.414 0L10 9.414l-3.293 3.293a1 1 0 01-1.414-1.414l4-4a1 1 0 011.414 0l4 4a1 1 0 010 1.414z" clip-rule="evenodd"/>
                @else
                    <path fill-rule="evenodd" d="M5.293 7.293a1 1 0 011.414 0L10 10.586l3.293-3.293a1 1 0 111.414 1.414l-4 4a1 1 0 01-1.414 0l-4-4a1 1 0 010-1.414z" clip-rule="evenodd"/>
                @endif
            </svg>
        @else
            <svg class="w-3.5 h-3.5 shrink-0 opacity-30" fill="currentColor" viewBox="0 0 20 20">
                <path fill-rule="evenodd" d="M5.293 7.293a1 1 0 011.414 0L10 10.586l3.293-3.293a1 1 0 111.414 1.414l-4 4a1 1 0 01-1.414 0l-4-4a1 1 0 010-1.414z" clip-rule="evenodd"/>
            </svg>
        @endif
    </div>
</th>
