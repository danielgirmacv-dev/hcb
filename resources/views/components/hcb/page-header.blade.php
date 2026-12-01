{{--
    Page header component.
    Usage: <x-hcb.page-header title="Dashboard" subtitle="Overview for November 2025">
               <x-slot name="actions">...</x-slot>
           </x-hcb.page-header>
--}}
@props(['title', 'subtitle' => null])

<div class="mb-7 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
    <div>
        <h1 class="text-[22px] font-bold text-hcb-text leading-tight">{{ $title }}</h1>
        @if($subtitle)
            <p class="mt-1 text-sm text-hcb-muted">{{ $subtitle }}</p>
        @endif
    </div>
    @if(isset($actions))
        <div class="flex flex-wrap items-center gap-3 shrink-0">
            {{ $actions }}
        </div>
    @endif
</div>
