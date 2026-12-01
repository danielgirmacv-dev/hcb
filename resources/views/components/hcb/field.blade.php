{{--
    Form input field wrapper with label and error.
    Props: label, name, error (string), required (bool), hint (string)
--}}
@props(['label', 'name', 'error' => null, 'required' => false, 'hint' => null])

<div>
    <label for="{{ $name }}"
           class="block text-[13px] font-semibold text-hcb-text mb-1.5">
        {{ $label }}
        @if($required)
            <span class="text-hcb-error ml-0.5">*</span>
        @endif
    </label>

    {{ $slot }}

    @if($hint && !$error)
        <p class="mt-1 text-[11px] text-hcb-muted">{{ $hint }}</p>
    @endif

    @if($error)
        <p class="mt-1.5 text-[12px] text-hcb-error flex items-center gap-1 font-medium">
            <svg class="w-3.5 h-3.5 shrink-0" fill="currentColor" viewBox="0 0 20 20">
                <path fill-rule="evenodd" d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zm-7 4a1 1 0 11-2 0 1 1 0 012 0zm-1-9a1 1 0 00-1 1v4a1 1 0 102 0V6a1 1 0 00-1-1z" clip-rule="evenodd"/>
            </svg>
            {{ $error }}
        </p>
    @endif
</div>
