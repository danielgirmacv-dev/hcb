<div>
    {{-- Header --}}
    <x-hcb.page-header title="Delivery Dispatches Log" subtitle="Track all block dispatches to project destinations. All inventory deductions are query-calculated.">
        <x-slot name="actions">
            <x-hcb.btn-primary href="{{ route('deliveries.create') }}">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/>
                </svg>
                New Delivery Dispatch
            </x-hcb.btn-primary>
        </x-slot>
    </x-hcb.page-header>

    {{-- Flash Message --}}
    @if(session('message'))
        <div class="mb-5 p-4 rounded-card bg-emerald-50 border border-emerald-300 text-emerald-800 text-[13px] flex items-center justify-between font-medium">
            <span>{{ session('message') }}</span>
            <button type="button" onclick="this.parentElement.remove()" class="text-emerald-700 hover:text-emerald-950 text-base">✕</button>
        </div>
    @endif

    {{-- Undated Deliveries Banner --}}
    @if($undatedCount > 0 && !$undatedOnly)
        <div class="mb-5 p-4 rounded-card bg-hcb-warning border border-amber-300 text-hcb-warning-text flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 text-[13px]">
            <div class="flex items-center gap-2.5">
                <svg class="w-5 h-5 shrink-0 text-amber-700" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/>
                </svg>
                <span><strong>{{ $undatedCount }} deliveries</strong> have no date in legacy data and require review.</span>
            </div>
            <button type="button"
                    wire:click="$set('undatedOnly', true)"
                    class="font-bold underline text-amber-900 hover:text-black shrink-0 text-left sm:text-right">
                Show Undated Rows Only →
            </button>
        </div>
    @endif

    {{-- Filters Toolbar --}}
    <x-hcb.card class="mb-6 space-y-3">
        <div class="flex flex-col md:flex-row items-stretch md:items-center gap-3">
            {{-- Search --}}
            <div class="flex-1">
                <input type="text"
                       wire:model.live.debounce.300ms="search"
                       placeholder="Search MTV, vehicle plate, or project name..."
                       class="hcb-input py-2 text-[13px]">
            </div>

            {{-- Project Filter --}}
            <div class="w-full md:w-56">
                <select wire:model.live="selectedProject" class="hcb-select py-2 text-[13px]">
                    <option value="">All Destination Projects</option>
                    @foreach($projects as $p)
                        <option value="{{ $p->id }}">{{ $p->name }}</option>
                    @endforeach
                </select>
            </div>

            {{-- Date Range --}}
            @if(!$undatedOnly)
                <div class="flex items-center gap-2">
                    <input type="date"
                           wire:model.live="fromDate"
                           title="From Date"
                           class="hcb-input py-2 text-[13px] w-auto">
                    <span class="text-[12px] text-hcb-muted">to</span>
                    <input type="date"
                           wire:model.live="toDate"
                           title="To Date"
                           class="hcb-input py-2 text-[13px] w-auto">
                </div>
            @endif
        </div>

        {{-- Secondary Filter Controls --}}
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 pt-2 border-t border-hcb-border text-[12px]">
            <div class="flex items-center gap-3">
                <label class="inline-flex items-center cursor-pointer select-none">
                    <input type="checkbox"
                           wire:model.live="undatedOnly"
                           class="rounded border-hcb-input-border text-hcb-primary focus:ring-hcb-primary/30 w-4 h-4">
                    <span class="ml-2 font-semibold text-hcb-text">Filter: Undated Deliveries Only</span>
                </label>
                @if($undatedOnly)
                    <span class="px-2 py-0.5 rounded-full text-[11px] font-bold bg-amber-100 text-amber-900">
                        {{ $undatedCount }} legacy records
                    </span>
                @endif
            </div>

            @if($search || $fromDate || $toDate || $selectedProject || $undatedOnly)
                <x-hcb.btn-secondary wire:click="$set('search', ''); $set('fromDate', null); $set('toDate', null); $set('selectedProject', null); $set('undatedOnly', false);" size="sm">
                    Reset All Filters
                </x-hcb.btn-secondary>
            @endif
        </div>
    </x-hcb.card>

    {{-- Table Card --}}
    <x-hcb.card class="overflow-hidden p-0">
        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse text-[13px]">
                <thead>
                    <tr class="border-b border-hcb-border bg-gray-50/80 text-[11px] font-semibold uppercase tracking-wider text-hcb-muted">
                        <th class="py-3 px-4 cursor-pointer select-none hover:text-hcb-text" wire:click="sortBy('delivery_date')">
                            <div class="flex items-center gap-1">
                                <span>Delivery Date</span>
                                @if($sortField === 'delivery_date')
                                    <span>{{ $sortDirection === 'asc' ? '↑' : '↓' }}</span>
                                @endif
                            </div>
                        </th>
                        <th class="py-3 px-3">Project Destination</th>
                        <th class="py-3 px-3 text-right">Sz 10</th>
                        <th class="py-3 px-3 text-right">Sz 15</th>
                        <th class="py-3 px-3 text-right">Sz 20</th>
                        <th class="py-3 px-3 text-right cursor-pointer select-none hover:text-hcb-text" wire:click="sortBy('total_delivered')">
                            <div class="flex items-center justify-end gap-1">
                                <span>Total Delivered</span>
                                @if($sortField === 'total_delivered')
                                    <span>{{ $sortDirection === 'asc' ? '↑' : '↓' }}</span>
                                @endif
                            </div>
                        </th>
                        <th class="py-3 px-3">MTV Voucher</th>
                        <th class="py-3 px-3">Vehicle Plate</th>
                        <th class="py-3 px-3">Audit Trail</th>
                        <th class="py-3 px-4 text-right">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-hcb-border">
                    @forelse($deliveries as $del)
                        <tr class="hover:bg-gray-50/60 transition-colors">
                            {{-- Date --}}
                            <td class="py-3.5 px-4 font-semibold text-hcb-text whitespace-nowrap">
                                @if($del->delivery_date)
                                    <div>{{ $del->delivery_date->format('d M Y') }}</div>
                                    <span class="text-[11px] font-normal text-hcb-muted">{{ $del->delivery_date->format('l') }}</span>
                                @else
                                    <span class="inline-flex items-center px-2 py-0.5 rounded text-[11px] font-bold bg-hcb-warning text-hcb-warning-text border border-amber-300">
                                        ⚠️ Undated
                                    </span>
                                @endif
                            </td>

                            {{-- Project --}}
                            <td class="py-3.5 px-3 font-bold text-hcb-text whitespace-nowrap">
                                {{ $del->project?->name ?? 'Unassigned' }}
                            </td>

                            {{-- Sizes --}}
                            <td class="py-3.5 px-3 text-right tabular-nums text-hcb-text">
                                {{ number_format($del->quantityForSize(10)) }}
                            </td>
                            <td class="py-3.5 px-3 text-right tabular-nums text-hcb-text">
                                {{ number_format($del->quantityForSize(15)) }}
                            </td>
                            <td class="py-3.5 px-3 text-right tabular-nums text-hcb-text">
                                {{ number_format($del->quantityForSize(20)) }}
                                @if($del->quantityForSize(20) >= 5000)
                                    <span class="inline-block w-2 h-2 rounded-full bg-amber-500 ml-1" title="Unusually large delivery quantity (≥5,000 blocks)"></span>
                                @endif
                            </td>

                            {{-- Total Delivered --}}
                            <td class="py-3.5 px-3 text-right tabular-nums font-bold text-amber-700 text-[14px]">
                                {{ number_format($del->total_delivered) }}
                            </td>

                            {{-- MTV --}}
                            <td class="py-3.5 px-3 text-[12px] text-hcb-muted whitespace-nowrap">
                                {{ $del->mtv_no ?: '—' }}
                            </td>

                            {{-- Plate --}}
                            <td class="py-3.5 px-3 text-[12px] text-hcb-muted whitespace-nowrap">
                                {{ $del->vehicle_plate ?: '—' }}
                            </td>

                            {{-- Audit Trail (last edited by / when) --}}
                            <td class="py-3.5 px-3 text-[11px] text-hcb-muted whitespace-nowrap">
                                @if($del->updater)
                                    <div>Edited by <strong class="text-hcb-text font-semibold">{{ $del->updater->name }}</strong></div>
                                    <div>{{ $del->updated_at->diffForHumans() }}</div>
                                @elseif($del->creator)
                                    <div>Created by <strong class="text-hcb-text font-semibold">{{ $del->creator->name }}</strong></div>
                                    <div>{{ $del->created_at->diffForHumans() }}</div>
                                @else
                                    <span>System (Imported)</span>
                                @endif
                            </td>

                            {{-- Actions --}}
                            <td class="py-3.5 px-4 text-right whitespace-nowrap text-[12px]">
                                <div class="inline-flex items-center gap-1.5">
                                    <a href="{{ route('deliveries.edit', $del->id) }}"
                                       wire:navigate
                                       class="px-2.5 py-1 font-semibold rounded text-hcb-primary hover:bg-teal-50 border border-teal-200 transition">
                                        Edit
                                    </a>
                                    <button type="button"
                                            wire:click="confirmDelete({{ $del->id }})"
                                            class="px-2.5 py-1 font-semibold rounded text-hcb-error hover:bg-red-50 border border-red-200 transition">
                                        Delete
                                    </button>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="10" class="py-12 text-center">
                                <x-hcb.empty-state message="No delivery dispatch records found matching your filters." cta="+ Record Delivery" ctaRoute="deliveries.create" />
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        {{-- Pagination --}}
        <div class="p-4 border-t border-hcb-border bg-gray-50/50">
            {{ $deliveries->links() }}
        </div>
    </x-hcb.card>

    {{-- Delete Modal --}}
    @if($deliveryToDelete)
        <div class="fixed inset-0 z-50 overflow-y-auto bg-black/50 backdrop-blur-sm flex items-center justify-center p-4">
            <div class="bg-white rounded-card max-w-sm w-full p-6 shadow-2xl border border-hcb-border space-y-4">
                <h3 class="text-[16px] font-bold text-hcb-error flex items-center gap-2">
                    <svg class="w-5 h-5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/>
                    </svg>
                    Delete Delivery Dispatch?
                </h3>
                <p class="text-[13px] text-hcb-muted">
                    Are you sure you want to delete this delivery record? Dispatched blocks will be restored to active inventory balances.
                </p>
                <div class="flex items-center justify-end gap-2 pt-2">
                    <x-hcb.btn-secondary wire:click="$set('deliveryToDelete', null)" size="sm">
                        Cancel
                    </x-hcb.btn-secondary>
                    <button type="button"
                            wire:click="deleteDelivery"
                            class="px-4 py-2 bg-hcb-error text-white font-bold text-[13px] rounded-input hover:bg-red-800 transition">
                        Yes, Delete Record
                    </button>
                </div>
            </div>
        </div>
    @endif
</div>
