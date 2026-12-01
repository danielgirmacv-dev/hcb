<div>
    {{-- Header & Back Navigation --}}
    <div class="mb-6 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <a href="{{ route('production.index') }}" wire:navigate class="inline-flex items-center gap-1.5 text-[13px] font-semibold text-hcb-primary hover:underline mb-2">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"/>
                </svg>
                Back to Production Log
            </a>
            <h1 class="text-[22px] font-bold text-hcb-text leading-tight">
                {{ $entryId ? 'Edit Daily Production Record' : 'Record Daily Production' }}
            </h1>
            <p class="text-[13px] text-hcb-muted mt-0.5">
                Enter raw manufacturing metrics. All totals are calculated dynamically via queries.
            </p>
        </div>

        {{-- Autosave Indicator --}}
        @if($draftSavedAt)
            <div class="inline-flex items-center gap-2 bg-white border border-hcb-border px-3 py-1.5 rounded-full text-[12px] text-hcb-muted shadow-sm self-start sm:self-auto">
                <span class="w-2 h-2 rounded-full bg-emerald-500 animate-pulse"></span>
                <span>Draft autosaved: <strong>{{ $draftSavedAt }}</strong></span>
            </div>
        @endif
    </div>

    {{-- Restore Draft Notice --}}
    @if($hasDraftToRestore)
        <div class="mb-6 p-4 rounded-card bg-hcb-warning border border-amber-300 text-hcb-warning-text flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
            <div class="flex items-center gap-3">
                <svg class="w-6 h-6 shrink-0 text-amber-700" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/>
                </svg>
                <div>
                    <h4 class="text-[14px] font-bold">Unsaved Draft Available</h4>
                    <p class="text-[12px]">You have an autosaved production entry from {{ $draftSavedAt }}. Would you like to restore it?</p>
                </div>
            </div>
            <div class="flex items-center gap-2 shrink-0">
                <x-hcb.btn-primary wire:click="restoreDraft" size="sm">
                    Restore Draft
                </x-hcb.btn-primary>
                <x-hcb.btn-secondary wire:click="discardDraft" size="sm">
                    Discard
                </x-hcb.btn-secondary>
            </div>
        </div>
    @endif

    {{-- Production Entry Form --}}
    <form wire:submit.prevent="reviewAndConfirm" class="space-y-6">

        {{-- Section 1: Date & Specifications --}}
        <x-hcb.card>
            <x-hcb.section-title number="1" title="Production Date & Specifications" />

            <div class="grid grid-cols-1 md:grid-cols-3 gap-5">
                {{-- Date Picker --}}
                <x-hcb.field label="Production Date" name="production_date" :error="$errors->first('production_date')" required hint="Select date from picker. Duplicate dates are blocked.">
                    <input type="date"
                           id="production_date"
                           wire:model.live="production_date"
                           class="hcb-input @error('production_date') hcb-input-error @enderror">
                </x-hcb.field>

                {{-- Class Type --}}
                <x-hcb.field label="Class Type" name="class_type" :error="$errors->first('class_type')" required hint="Plant classification standard (TBD)">
                    <select id="class_type"
                            wire:model.live="class_type"
                            class="hcb-select @error('class_type') hcb-input-error @enderror">
                        <option value="C">Class C</option>
                        <option value="A">Class A (TBD)</option>
                        <option value="B">Class B (TBD)</option>
                        <option value="Other">Other / TBD</option>
                    </select>
                </x-hcb.field>

                {{-- Cement Type --}}
                <x-hcb.field label="Cement Type" name="cement_type" :error="$errors->first('cement_type')" required hint="Type of cement used (TBD)">
                    <select id="cement_type"
                            wire:model.live="cement_type"
                            class="hcb-select @error('cement_type') hcb-input-error @enderror">
                        <option value="PPC">PPC (Portland Pozzolana)</option>
                        <option value="OPC">OPC (Ordinary Portland)</option>
                        <option value="TBD">Other / TBD</option>
                    </select>
                </x-hcb.field>
            </div>
        </x-hcb.card>

        {{-- Section 2: Quantities by Size with Live Day Total --}}
        <x-hcb.card>
            <div class="flex items-center justify-between mb-4">
                <x-hcb.section-title number="2" title="Manufactured Blocks by Size" />
                <span class="text-[12px] text-hcb-muted">Whole numbers only</span>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-3 gap-5 mb-5">
                {{-- Size 10 --}}
                <div class="bg-hcb-bg rounded-card p-4 border border-hcb-border">
                    <label for="qty_10" class="block text-[13px] font-bold text-hcb-text mb-0.5">
                        Size 10 Blocks
                    </label>
                    <span class="block text-[11px] text-hcb-muted italic mb-3">TBD specification</span>
                    <input type="text"
                           id="qty_10"
                           inputmode="numeric"
                           wire:model.live="qty_10"
                           class="hcb-qty-input @error('qty_10') hcb-input-error @enderror">
                    @error('qty_10')
                        <p class="mt-1.5 text-[12px] text-hcb-error font-medium">{{ $message }}</p>
                    @enderror
                </div>

                {{-- Size 15 --}}
                <div class="bg-hcb-bg rounded-card p-4 border border-hcb-border">
                    <label for="qty_15" class="block text-[13px] font-bold text-hcb-text mb-0.5">
                        Size 15 Blocks
                    </label>
                    <span class="block text-[11px] text-hcb-muted italic mb-3">TBD specification</span>
                    <input type="text"
                           id="qty_15"
                           inputmode="numeric"
                           wire:model.live="qty_15"
                           class="hcb-qty-input @error('qty_15') hcb-input-error @enderror">
                    @error('qty_15')
                        <p class="mt-1.5 text-[12px] text-hcb-error font-medium">{{ $message }}</p>
                    @enderror
                </div>

                {{-- Size 20 --}}
                <div class="bg-hcb-bg rounded-card p-4 border border-hcb-border">
                    <label for="qty_20" class="block text-[13px] font-bold text-hcb-text mb-0.5">
                        Size 20 Blocks
                    </label>
                    <span class="block text-[11px] text-hcb-muted italic mb-3">TBD specification</span>
                    <input type="text"
                           id="qty_20"
                           inputmode="numeric"
                           wire:model.live="qty_20"
                           class="hcb-qty-input @error('qty_20') hcb-input-error @enderror">
                    @error('qty_20')
                        <p class="mt-1.5 text-[12px] text-hcb-error font-medium">{{ $message }}</p>
                    @enderror
                </div>
            </div>

            {{-- Live Day Total Read-Only Banner --}}
            <div class="flex items-center justify-between p-4 rounded-input bg-teal-50/70 border border-teal-200">
                <div class="flex items-center gap-2">
                    <span class="w-3 h-3 rounded-full bg-hcb-primary"></span>
                    <div>
                        <span class="text-[13px] font-bold text-hcb-primary">Live Read-Only Day Total</span>
                        <span class="text-[11px] text-hcb-muted block">Query-summed on record save</span>
                    </div>
                </div>
                <div class="text-right">
                    <span class="text-[28px] font-black text-hcb-primary tabular-nums leading-none">
                        {{ number_format($this->dayTotal) }}
                    </span>
                    <span class="text-[13px] font-semibold text-hcb-primary ml-1">blocks</span>
                </div>
            </div>
        </x-hcb.card>

        {{-- Section 3: Material & Workforce Usage --}}
        <x-hcb.card>
            <x-hcb.section-title number="3" title="Resources & Stoppage Records" />

            <div class="grid grid-cols-1 sm:grid-cols-3 gap-5 mb-5">
                {{-- Cement Used --}}
                <x-hcb.field label="Cement Used" name="cement_used" :error="$errors->first('cement_used')" required hint="Use dot (.) for decimals e.g. 49.5 (TBD unit)">
                    <input type="text"
                           id="cement_used"
                           inputmode="decimal"
                           placeholder="e.g. 49.5"
                           wire:model.live="cement_used"
                           class="hcb-input @error('cement_used') hcb-input-error @enderror">
                </x-hcb.field>

                {{-- Manpower --}}
                <x-hcb.field label="Manpower Count" name="manpower" :error="$errors->first('manpower')" required hint="Workers on shift (whole number)">
                    <input type="text"
                           id="manpower"
                           inputmode="numeric"
                           wire:model.live="manpower"
                           class="hcb-input @error('manpower') hcb-input-error @enderror">
                </x-hcb.field>

                {{-- Mixing Ratio --}}
                <x-hcb.field label="Mixing Ratio" name="mixing_ratio" :error="$errors->first('mixing_ratio')" required hint="Mix proportions (TBD)">
                    <select id="mixing_ratio"
                            wire:model.live="mixing_ratio"
                            class="hcb-select @error('mixing_ratio') hcb-input-error @enderror">
                        <option value="1:3:2">1:3:2</option>
                        <option value="1:2:4">1:2:4</option>
                        <option value="1:4:2">1:4:2</option>
                        <option value="1:3:3">1:3:3</option>
                        <option value="Other">Other / TBD</option>
                    </select>
                </x-hcb.field>
            </div>

            {{-- Yellow Warning Box for Blocks with Zero Cement or Manpower --}}
            @if($this->hasZeroResourceWarning)
                <div class="mb-5 p-4 rounded-card bg-hcb-warning border border-amber-300 text-hcb-warning-text flex items-start gap-3">
                    <svg class="w-5 h-5 shrink-0 mt-0.5 text-amber-700" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/>
                    </svg>
                    <div>
                        <h4 class="text-[13px] font-bold">Resource Warning: Zero Resource Allocated</h4>
                        <p class="text-[12px] mt-0.5">
                            You have entered <strong>{{ number_format($this->dayTotal) }} blocks</strong>, but 
                            @if((float)$cement_used <= 0 && (int)$manpower <= 0)
                                both <strong>Cement is 0</strong> and <strong>Manpower is 0</strong>.
                            @elseif((float)$cement_used <= 0)
                                <strong>Cement is 0</strong>.
                            @else
                                <strong>Manpower is 0</strong>.
                            @endif
                            Please check these numbers before confirming.
                        </p>
                    </div>
                </div>
            @endif

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-5">
                {{-- Remarks Reason --}}
                <x-hcb.field label="Stoppage / Remarks Reason" name="remarks_reason" :error="$errors->first('remarks_reason')" hint="Categorize any work stoppage or plant condition">
                    <select id="remarks_reason"
                            wire:model.live="remarks_reason"
                            class="hcb-select @error('remarks_reason') hcb-input-error @enderror">
                        <option value="">None (Standard Production)</option>
                        <option value="sunday">Sunday / Holiday</option>
                        <option value="cement_shortage">Cement Shortage</option>
                        <option value="aggregate_shortage">Aggregate Shortage</option>
                        <option value="pumice_shortage">Pumice Shortage</option>
                        <option value="rain">Heavy Rain</option>
                        <option value="breakdown">Machine / Generator Breakdown</option>
                        <option value="other">Other Reason</option>
                    </select>
                </x-hcb.field>

                {{-- Remarks Note --}}
                <x-hcb.field label="Optional Note / Details" name="remarks_note" :error="$errors->first('remarks_note')" hint="Additional context on operations">
                    <input type="text"
                           id="remarks_note"
                           wire:model.live="remarks_note"
                           placeholder="e.g. Generator service, pump repair"
                           class="hcb-input @error('remarks_note') hcb-input-error @enderror">
                </x-hcb.field>
            </div>
        </x-hcb.card>

        {{-- Form Actions Bar --}}
        <div class="flex items-center justify-end gap-3 pt-2">
            <x-hcb.btn-secondary href="{{ route('production.index') }}">
                Cancel
            </x-hcb.btn-secondary>
            <x-hcb.btn-primary type="submit">
                <span>Review & Confirm Entry</span>
                <svg class="w-4 h-4 ml-1" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M14 5l7 7m0 0l-7 7m7-7H3"/>
                </svg>
            </x-hcb.btn-primary>
        </div>
    </form>

    {{-- Confirmation Modal --}}
    @if($showConfirmationModal)
        <div class="fixed inset-0 z-50 overflow-y-auto bg-black/50 backdrop-blur-sm flex items-center justify-center p-4">
            <div class="bg-white rounded-card max-w-lg w-full p-6 shadow-2xl border border-hcb-border space-y-5 animate-in fade-in duration-150">
                <div class="flex items-center justify-between pb-3 border-b border-hcb-border">
                    <h3 class="text-[16px] font-bold text-hcb-text flex items-center gap-2">
                        <span class="w-3 h-3 rounded-full bg-hcb-primary"></span>
                        Confirm Production Record
                    </h3>
                    <button type="button" wire:click="$set('showConfirmationModal', false)" class="text-hcb-muted hover:text-hcb-text text-[18px]">
                        ✕
                    </button>
                </div>

                <div class="space-y-4 text-[13px] text-hcb-text">
                    <div class="bg-hcb-bg p-4 rounded-input border border-hcb-border space-y-2">
                        <div class="flex justify-between py-1 border-b border-hcb-border">
                            <span class="text-hcb-muted">Production Date:</span>
                            <strong class="font-bold">{{ \Carbon\Carbon::parse($production_date)->format('F d, Y') }}</strong>
                        </div>
                        <div class="flex justify-between py-1 border-b border-hcb-border">
                            <span class="text-hcb-muted">Size 10 Blocks:</span>
                            <strong class="font-bold tabular-nums">{{ number_format((int)$qty_10) }}</strong>
                        </div>
                        <div class="flex justify-between py-1 border-b border-hcb-border">
                            <span class="text-hcb-muted">Size 15 Blocks:</span>
                            <strong class="font-bold tabular-nums">{{ number_format((int)$qty_15) }}</strong>
                        </div>
                        <div class="flex justify-between py-1 border-b border-hcb-border">
                            <span class="text-hcb-muted">Size 20 Blocks:</span>
                            <strong class="font-bold tabular-nums">{{ number_format((int)$qty_20) }}</strong>
                        </div>
                        <div class="flex justify-between py-1.5 font-bold text-[15px] text-hcb-primary">
                            <span>Calculated Day Total:</span>
                            <span class="tabular-nums">{{ number_format($this->dayTotal) }} blocks</span>
                        </div>
                    </div>

                    <div class="grid grid-cols-2 gap-3 text-[12px]">
                        <div class="p-3 bg-hcb-bg rounded-input border border-hcb-border">
                            <span class="text-hcb-muted block">Cement Used:</span>
                            <strong class="text-[13px] text-hcb-text">{{ $cement_used }} units</strong>
                        </div>
                        <div class="p-3 bg-hcb-bg rounded-input border border-hcb-border">
                            <span class="text-hcb-muted block">Manpower:</span>
                            <strong class="text-[13px] text-hcb-text">{{ $manpower }} staff</strong>
                        </div>
                    </div>

                    @if($this->hasZeroResourceWarning)
                        <div class="p-3 rounded-input bg-hcb-warning text-hcb-warning-text text-[12px] border border-amber-300 font-medium">
                            ⚠️ Note: Blocks are entered while cement or manpower is 0.
                        </div>
                    @endif

                    @if($remarks_reason || $remarks_note)
                        <div class="p-3 bg-hcb-bg rounded-input border border-hcb-border text-[12px]">
                            <span class="text-hcb-muted block">Remarks:</span>
                            <span>{{ ucwords(str_replace('_', ' ', $remarks_reason ?? '')) }}: {{ $remarks_note }}</span>
                        </div>
                    @endif
                </div>

                <div class="flex items-center justify-end gap-3 pt-2">
                    <x-hcb.btn-secondary wire:click="$set('showConfirmationModal', false)">
                        Edit Further
                    </x-hcb.btn-secondary>
                    <x-hcb.btn-primary wire:click="save">
                        <span wire:loading.remove wire:target="save">Confirm & Save Entry</span>
                        <span wire:loading wire:target="save">Saving...</span>
                    </x-hcb.btn-primary>
                </div>
            </div>
        </div>
    @endif
</div>
