<div>
    {{-- Header & Back Navigation --}}
    <div class="mb-6 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <a href="{{ route('deliveries.index') }}" wire:navigate class="inline-flex items-center gap-1.5 text-[13px] font-semibold text-hcb-primary hover:underline mb-2">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"/>
                </svg>
                Back to Deliveries Log
            </a>
            <h1 class="text-[22px] font-bold text-hcb-text leading-tight">
                {{ $deliveryId ? 'Edit Delivery Dispatch Record' : 'Record Delivery Dispatch' }}
            </h1>
            <p class="text-[13px] text-hcb-muted mt-0.5">
                Dispatch blocks to construction project destinations. All inventory deductions are query-calculated.
            </p>
        </div>
    </div>

    {{-- Delivery Form --}}
    <form wire:submit.prevent="reviewAndConfirm" class="space-y-6">

        {{-- Section 1: Date & Destination Project --}}
        <x-hcb.card>
            <x-hcb.section-title number="1" title="Delivery Date & Destination Project" />

            <div class="grid grid-cols-1 md:grid-cols-2 gap-5 mb-4">
                {{-- Delivery Date --}}
                <x-hcb.field label="Delivery Date" name="delivery_date" :error="$errors->first('delivery_date')" required hint="Required date picker only. Do not guess dates.">
                    <input type="date"
                           id="delivery_date"
                           wire:model.live="delivery_date"
                           class="hcb-input @error('delivery_date') hcb-input-error @enderror">
                </x-hcb.field>

                {{-- Destination Project --}}
                <div>
                    <label for="project_id" class="block text-[13px] font-semibold text-hcb-text mb-1.5">
                        Destination Project <span class="text-hcb-error ml-0.5">*</span>
                    </label>

                    <div class="space-y-2">
                        <select id="project_id"
                                wire:model.live="project_id"
                                class="hcb-select @error('project_id') hcb-input-error @enderror">
                            <option value="">— Select Destination Project —</option>
                            @foreach($projects as $p)
                                <option value="{{ $p->id }}">{{ $p->name }}</option>
                            @endforeach
                        </select>

                        @error('project_id')
                            <p class="text-[12px] text-hcb-error font-medium flex items-center gap-1">
                                <svg class="w-3.5 h-3.5 shrink-0" fill="currentColor" viewBox="0 0 20 20">
                                    <path fill-rule="evenodd" d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zm-7 4a1 1 0 11-2 0 1 1 0 012 0zm-1-9a1 1 0 00-1 1v4a1 1 0 102 0V6a1 1 0 00-1-1z" clip-rule="evenodd"/>
                                </svg>
                                {{ $message }}
                            </p>
                        @enderror

                        {{-- Quick Add Project toggle --}}
                        <div class="flex items-center justify-between text-[12px]">
                            <span class="text-hcb-muted">Project not listed in database?</span>
                            <button type="button"
                                    wire:click="$toggle('showNewProjectField')"
                                    class="font-semibold text-hcb-primary hover:underline">
                                {{ $showNewProjectField ? 'Hide Quick Add' : '+ Quick Add Project' }}
                            </button>
                        </div>
                    </div>

                    {{-- Quick Add Project Input --}}
                    @if($showNewProjectField)
                        <div class="mt-3 p-3 bg-hcb-bg border border-hcb-border rounded-input flex items-center gap-2">
                            <input type="text"
                                   wire:model="new_project_name"
                                   placeholder="Enter new project name..."
                                   class="hcb-input py-1.5 text-[13px]">
                            <x-hcb.btn-primary type="button" wire:click="createQuickProject" size="sm">
                                Add
                            </x-hcb.btn-primary>
                        </div>
                    @endif
                </div>
            </div>
        </x-hcb.card>

        {{-- Section 2: Quantities by Size with Stock Left Display --}}
        <x-hcb.card>
            <div class="flex items-center justify-between mb-4">
                <x-hcb.section-title number="2" title="Dispatched Quantities by Size" />
                <span class="text-[12px] text-hcb-muted">Digits only</span>
            </div>

            @php
                $stock = $this->availableStock;
            @endphp

            <div class="grid grid-cols-1 sm:grid-cols-3 gap-5 mb-5">
                {{-- Size 10 --}}
                <div class="bg-hcb-bg rounded-card p-4 border border-hcb-border">
                    <div class="flex items-center justify-between mb-0.5">
                        <label for="qty_10" class="block text-[13px] font-bold text-hcb-text">
                            Size 10 Blocks
                        </label>
                        <span class="text-[11px] font-semibold text-hcb-muted italic">TBD spec</span>
                    </div>

                    <input type="text"
                           id="qty_10"
                           inputmode="numeric"
                           wire:model.live="qty_10"
                           class="hcb-qty-input @error('qty_10') hcb-input-error @enderror">

                    @error('qty_10')
                        <p class="mt-1.5 text-[12px] text-hcb-error font-medium">{{ $message }}</p>
                    @enderror

                    {{-- Available Stock Badge --}}
                    <div class="mt-3 pt-2.5 border-t border-hcb-border flex items-center justify-between text-[11px]">
                        <span class="text-hcb-muted">Available Stock:</span>
                        <strong class="tabular-nums font-bold {{ $stock[10] >= (int)$qty_10 ? 'text-emerald-700' : 'text-hcb-error' }}">
                            {{ number_format($stock[10]) }} left
                        </strong>
                    </div>
                </div>

                {{-- Size 15 --}}
                <div class="bg-hcb-bg rounded-card p-4 border border-hcb-border">
                    <div class="flex items-center justify-between mb-0.5">
                        <label for="qty_15" class="block text-[13px] font-bold text-hcb-text">
                            Size 15 Blocks
                        </label>
                        <span class="text-[11px] font-semibold text-hcb-muted italic">TBD spec</span>
                    </div>

                    <input type="text"
                           id="qty_15"
                           inputmode="numeric"
                           wire:model.live="qty_15"
                           class="hcb-qty-input @error('qty_15') hcb-input-error @enderror">

                    @error('qty_15')
                        <p class="mt-1.5 text-[12px] text-hcb-error font-medium">{{ $message }}</p>
                    @enderror

                    {{-- Available Stock Badge --}}
                    <div class="mt-3 pt-2.5 border-t border-hcb-border flex items-center justify-between text-[11px]">
                        <span class="text-hcb-muted">Available Stock:</span>
                        <strong class="tabular-nums font-bold {{ $stock[15] >= (int)$qty_15 ? 'text-emerald-700' : 'text-hcb-error' }}">
                            {{ number_format($stock[15]) }} left
                        </strong>
                    </div>
                </div>

                {{-- Size 20 --}}
                <div class="bg-hcb-bg rounded-card p-4 border border-hcb-border">
                    <div class="flex items-center justify-between mb-0.5">
                        <label for="qty_20" class="block text-[13px] font-bold text-hcb-text">
                            Size 20 Blocks
                        </label>
                        <span class="text-[11px] font-semibold text-hcb-muted italic">TBD spec</span>
                    </div>

                    <input type="text"
                           id="qty_20"
                           inputmode="numeric"
                           wire:model.live="qty_20"
                           class="hcb-qty-input @error('qty_20') hcb-input-error @enderror">

                    @error('qty_20')
                        <p class="mt-1.5 text-[12px] text-hcb-error font-medium">{{ $message }}</p>
                    @enderror

                    {{-- Available Stock Badge --}}
                    <div class="mt-3 pt-2.5 border-t border-hcb-border flex items-center justify-between text-[11px]">
                        <span class="text-hcb-muted">Available Stock:</span>
                        <strong class="tabular-nums font-bold {{ $stock[20] >= (int)$qty_20 ? 'text-emerald-700' : 'text-hcb-error' }}">
                            {{ number_format($stock[20]) }} left
                        </strong>
                    </div>
                </div>
            </div>

            {{-- Live Total Delivered Banner --}}
            <div class="flex items-center justify-between p-4 rounded-input bg-amber-50/70 border border-amber-200">
                <div class="flex items-center gap-2">
                    <span class="w-3 h-3 rounded-full bg-amber-500"></span>
                    <div>
                        <span class="text-[13px] font-bold text-amber-900">Total Blocks in This Delivery</span>
                        <span class="text-[11px] text-hcb-muted block">Calculated live across all 3 sizes</span>
                    </div>
                </div>
                <div class="text-right">
                    <span class="text-[28px] font-black text-amber-700 tabular-nums leading-none">
                        {{ number_format($this->totalDelivered) }}
                    </span>
                    <span class="text-[13px] font-semibold text-amber-800 ml-1">blocks</span>
                </div>
            </div>
        </x-hcb.card>

        {{-- Section 3: Transport & Vehicle Identifiers --}}
        <x-hcb.card>
            <x-hcb.section-title number="3" title="Transport & Tracking Identifiers" />

            <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
                {{-- MTV No. --}}
                <x-hcb.field label="MTV No." name="mtv_no" :error="$errors->first('mtv_no')" hint="Material Transport Voucher code (Recommended, TBD meaning)">
                    <input type="text"
                           id="mtv_no"
                           wire:model.live="mtv_no"
                           placeholder="e.g. MTV-0842"
                           class="hcb-input @error('mtv_no') hcb-input-error @enderror">
                </x-hcb.field>

                {{-- Vehicle Plate No. --}}
                <x-hcb.field label="Vehicle Plate No." name="vehicle_plate" :error="$errors->first('vehicle_plate')" hint="Truck / transport license plate (Recommended)">
                    <input type="text"
                           id="vehicle_plate"
                           wire:model.live="vehicle_plate"
                           placeholder="e.g. 3-84920 AA"
                           class="hcb-input @error('vehicle_plate') hcb-input-error @enderror">
                </x-hcb.field>
            </div>
        </x-hcb.card>

        {{-- Stock Exceeded / Large Quantity Warnings --}}
        @if(count($this->stockWarnings) > 0 || count($this->unusuallyLargeWarnings) > 0)
            <div class="space-y-3">
                {{-- Exceeds Stock Warnings (Red) --}}
                @foreach($this->stockWarnings as $warn)
                    <div class="p-4 rounded-card bg-red-50 border border-red-300 text-red-800 flex items-start gap-3 text-[13px] font-medium">
                        <svg class="w-5 h-5 shrink-0 mt-0.5 text-hcb-error" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/>
                        </svg>
                        <div>
                            <strong>Stock Deficit Warning:</strong> {{ $warn }}
                        </div>
                    </div>
                @endforeach

                {{-- Unusually Large Volume Warnings (Yellow/Amber) --}}
                @foreach($this->unusuallyLargeWarnings as $warn)
                    <div class="p-4 rounded-card bg-hcb-warning border border-amber-300 text-hcb-warning-text flex items-start gap-3 text-[13px] font-medium">
                        <svg class="w-5 h-5 shrink-0 mt-0.5 text-amber-700" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
                        </svg>
                        <div>
                            <strong>High Volume Notice:</strong> {{ $warn }}
                        </div>
                    </div>
                @endforeach
            </div>
        @endif

        {{-- Form Actions Bar --}}
        <div class="flex items-center justify-end gap-3 pt-2">
            <x-hcb.btn-secondary href="{{ route('deliveries.index') }}">
                Cancel
            </x-hcb.btn-secondary>
            <x-hcb.btn-primary type="submit">
                <span>Review & Confirm Dispatch</span>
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
                        Confirm Delivery Dispatch
                    </h3>
                    <button type="button" wire:click="$set('showConfirmationModal', false)" class="text-hcb-muted hover:text-hcb-text text-[18px]">
                        ✕
                    </button>
                </div>

                <div class="space-y-4 text-[13px] text-hcb-text">
                    <div class="bg-hcb-bg p-4 rounded-input border border-hcb-border space-y-2">
                        <div class="flex justify-between py-1 border-b border-hcb-border">
                            <span class="text-hcb-muted">Delivery Date:</span>
                            <strong class="font-bold">{{ $delivery_date ? \Carbon\Carbon::parse($delivery_date)->format('F d, Y') : 'Not set' }}</strong>
                        </div>
                        <div class="flex justify-between py-1 border-b border-hcb-border">
                            <span class="text-hcb-muted">Destination Project:</span>
                            <strong class="font-bold text-hcb-primary">{{ $selectedProject?->name ?? 'Project #' . $project_id }}</strong>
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
                        <div class="flex justify-between py-1.5 font-bold text-[15px] text-amber-700">
                            <span>Total Dispatched:</span>
                            <span class="tabular-nums">{{ number_format($this->totalDelivered) }} blocks</span>
                        </div>
                    </div>

                    <div class="grid grid-cols-2 gap-3 text-[12px]">
                        <div class="p-3 bg-hcb-bg rounded-input border border-hcb-border">
                            <span class="text-hcb-muted block">MTV Voucher No.:</span>
                            <strong class="text-[13px] text-hcb-text">{{ $mtv_no ?: 'None specified' }}</strong>
                        </div>
                        <div class="p-3 bg-hcb-bg rounded-input border border-hcb-border">
                            <span class="text-hcb-muted block">Vehicle Plate:</span>
                            <strong class="text-[13px] text-hcb-text">{{ $vehicle_plate ?: 'None specified' }}</strong>
                        </div>
                    </div>

                    {{-- Warning notices if stock is exceeded --}}
                    @if(count($this->stockWarnings) > 0)
                        <div class="p-3 rounded-input bg-red-50 text-red-800 text-[12px] border border-red-200 space-y-1">
                            @foreach($this->stockWarnings as $warn)
                                <div>⚠️ {{ $warn }}</div>
                            @endforeach
                        </div>
                    @endif
                </div>

                <div class="flex items-center justify-end gap-3 pt-2">
                    <x-hcb.btn-secondary wire:click="$set('showConfirmationModal', false)">
                        Edit Further
                    </x-hcb.btn-secondary>
                    <x-hcb.btn-primary wire:click="save">
                        <span wire:loading.remove wire:target="save">Confirm & Dispatch</span>
                        <span wire:loading wire:target="save">Saving...</span>
                    </x-hcb.btn-primary>
                </div>
            </div>
        </div>
    @endif
</div>
