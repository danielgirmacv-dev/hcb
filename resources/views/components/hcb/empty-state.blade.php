{{--
    Empty state for tables / lists.
    Props: message (string), cta (string, optional), ctaRoute (string, optional)
--}}
@props(['message' => 'No records found.', 'cta' => null, 'ctaRoute' => null])

<div class="flex flex-col items-center justify-center py-16 text-center px-4">
    <svg class="w-14 h-14 text-hcb-border mb-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1"
              d="M9 17v-2m3 2v-4m3 4v-6m2 10H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
    </svg>
    <p class="text-[15px] font-semibold text-hcb-text mb-1">{{ $message }}</p>
    @if($cta && $ctaRoute)
        <div class="mt-4">
            <x-hcb.btn-primary :href="route($ctaRoute)">{{ $cta }}</x-hcb.btn-primary>
        </div>
    @endif
    {{ $slot }}
</div>
