{{--
    Section divider with optional title inside a form card.
    Usage: <x-hcb.section-title number="1" title="Date & Class" />
--}}
@props(['number' => null, 'title'])

<div class="flex items-center gap-2.5 mb-5">
    @if($number)
        <span class="flex items-center justify-center w-6 h-6 rounded-full bg-hcb-primary/10 text-hcb-primary text-[12px] font-bold shrink-0">
            {{ $number }}
        </span>
    @endif
    <h3 class="text-[14px] font-semibold text-hcb-text">{{ $title }}</h3>
</div>
