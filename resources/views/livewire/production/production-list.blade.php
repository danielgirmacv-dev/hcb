<div>
    {{-- Header --}}
    <x-hcb.page-header title="Daily Production Log" subtitle="Raw daily manufacturing records. Totals are calculated on the fly.">
        <x-slot name="actions">
            <x-hcb.btn-primary href="{{ route('production.create') }}">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/>
                </svg>
                Record Daily Production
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

    {{-- Filters Toolbar --}}
    <x-hcb.card class="mb-6">
        <div class="flex flex-col sm:flex-row items-stretch sm:items-center gap-3">
            {{-- Search --}}
            <div class="flex-1">
                <input type="text"
                       wire:model.live.debounce.300ms="search"
                       placeholder="Search remarks, stoppage reasons, cement type..."
                       class="hcb-input py-2 text-[13px]">
            </div>

            {{-- Date Range --}}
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

            @if($search || $fromDate || $toDate)
                <x-hcb.btn-secondary wire:click="$set('search', ''); $set('fromDate', null); $set('toDate', null);" size="sm">
                    Reset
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
                        <th class="py-3 px-4 cursor-pointer select-none hover:text-hcb-text" wire:click="sortBy('production_date')">
                            <div class="flex items-center gap-1">
                                <span>Date</span>
                                @if($sortField === 'production_date')
                                    <span>{{ $sortDirection === 'asc' ? '↑' : '↓' }}</span>
                                @endif
                            </div>
                        </th>
                        <th class="py-3 px-3 text-right">Sz 10</th>
                        <th class="py-3 px-3 text-right">Sz 15</th>
                        <th class="py-3 px-3 text-right">Sz 20</th>
                        <th class="py-3 px-3 text-right cursor-pointer select-none hover:text-hcb-text" wire:click="sortBy('day_total')">
                            <div class="flex items-center justify-end gap-1">
                                <span>Day Total</span>
                                @if($sortField === 'day_total')
                                    <span>{{ $sortDirection === 'asc' ? '↑' : '↓' }}</span>
                                @endif
                            </div>
                        </th>
                        <th class="py-3 px-3 text-right cursor-pointer select-none hover:text-hcb-text" wire:click="sortBy('cement_used')">
                            <div class="flex items-center justify-end gap-1">
                                <span>Cement</span>
                                @if($sortField === 'cement_used')
                                    <span>{{ $sortDirection === 'asc' ? '↑' : '↓' }}</span>
                                @endif
                            </div>
                        </th>
                        <th class="py-3 px-3 text-right cursor-pointer select-none hover:text-hcb-text" wire:click="sortBy('manpower')">
                            <div class="flex items-center justify-end gap-1">
                                <span>Manpower</span>
                                @if($sortField === 'manpower')
                                    <span>{{ $sortDirection === 'asc' ? '↑' : '↓' }}</span>
                                @endif
                            </div>
                        </th>
                        <th class="py-3 px-3">Remarks & Reasons</th>
                        <th class="py-3 px-3">Audit Trail</th>
                        <th class="py-3 px-4 text-right">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-hcb-border">
                    @forelse($entries as $entry)
                        <tr class="hover:bg-gray-50/60 transition-colors">
                            {{-- Date --}}
                            <td class="py-3.5 px-4 font-semibold text-hcb-text whitespace-nowrap">
                                <div>{{ $entry->production_date->format('d M Y') }}</div>
                                <span class="text-[11px] font-normal text-hcb-muted">{{ $entry->production_date->format('l') }}</span>
                            </td>

                            {{-- Sizes --}}
                            <td class="py-3.5 px-3 text-right tabular-nums text-hcb-text">
                                {{ number_format($entry->quantityForSize(10)) }}
                            </td>
                            <td class="py-3.5 px-3 text-right tabular-nums text-hcb-text">
                                {{ number_format($entry->quantityForSize(15)) }}
                            </td>
                            <td class="py-3.5 px-3 text-right tabular-nums text-hcb-text">
                                {{ number_format($entry->quantityForSize(20)) }}
                            </td>

                            {{-- Day Total --}}
                            <td class="py-3.5 px-3 text-right tabular-nums font-bold text-hcb-primary text-[14px]">
                                @if($entry->day_total > 0)
                                    {{ number_format($entry->day_total) }}
                                @else
                                    <span class="text-[11px] font-semibold text-amber-700 bg-amber-50 px-2 py-0.5 rounded">0 (Idle)</span>
                                @endif
                            </td>

                            {{-- Cement --}}
                            <td class="py-3.5 px-3 text-right tabular-nums text-hcb-text whitespace-nowrap">
                                <div>{{ $entry->cement_used }}</div>
                                <span class="text-[10px] text-hcb-muted block">{{ $entry->cement_type }}</span>
                            </td>

                            {{-- Manpower --}}
                            <td class="py-3.5 px-3 text-right tabular-nums text-hcb-text">
                                {{ $entry->manpower }}
                            </td>

                            {{-- Remarks --}}
                            <td class="py-3.5 px-3 text-[12px] max-w-xs">
                                @if($entry->remarks_reason)
                                    <span class="inline-flex items-center px-2 py-0.5 rounded text-[11px] font-semibold bg-gray-100 text-hcb-text mr-1">
                                        {{ ucwords(str_replace('_', ' ', $entry->remarks_reason)) }}
                                    </span>
                                @endif
                                @if($entry->remarks_note)
                                    <span class="text-hcb-muted block truncate" title="{{ $entry->remarks_note }}">{{ $entry->remarks_note }}</span>
                                @endif
                            </td>

                            {{-- Audit Trail (last edited by / when) --}}
                            <td class="py-3.5 px-3 text-[11px] text-hcb-muted whitespace-nowrap">
                                @if($entry->updater)
                                    <div>Edited by <strong class="text-hcb-text font-semibold">{{ $entry->updater->name }}</strong></div>
                                    <div>{{ $entry->updated_at->diffForHumans() }}</div>
                                @elseif($entry->creator)
                                    <div>Created by <strong class="text-hcb-text font-semibold">{{ $entry->creator->name }}</strong></div>
                                    <div>{{ $entry->created_at->diffForHumans() }}</div>
                                @else
                                    <span>System (Imported)</span>
                                @endif
                            </td>

                            {{-- Actions --}}
                            <td class="py-3.5 px-4 text-right whitespace-nowrap text-[12px]">
                                <div class="inline-flex items-center gap-1.5">
                                    <a href="{{ route('production.edit', $entry->id) }}"
                                       wire:navigate
                                       class="px-2.5 py-1 font-semibold rounded text-hcb-primary hover:bg-teal-50 border border-teal-200 transition">
                                        Edit
                                    </a>
                                    <button type="button"
                                            wire:click="confirmDelete({{ $entry->id }})"
                                            class="px-2.5 py-1 font-semibold rounded text-hcb-error hover:bg-red-50 border border-red-200 transition">
                                        Delete
                                    </button>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="10" class="py-12 text-center">
                                <x-hcb.empty-state message="No daily production records found matching your filters." cta="+ Add Daily Record" ctaRoute="production.create" />
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        {{-- Pagination --}}
        <div class="p-4 border-t border-hcb-border bg-gray-50/50">
            {{ $entries->links() }}
        </div>
    </x-hcb.card>

    {{-- Delete Modal --}}
    @if($entryToDelete)
        <div class="fixed inset-0 z-50 overflow-y-auto bg-black/50 backdrop-blur-sm flex items-center justify-center p-4">
            <div class="bg-white rounded-card max-w-sm w-full p-6 shadow-2xl border border-hcb-border space-y-4">
                <h3 class="text-[16px] font-bold text-hcb-error flex items-center gap-2">
                    <svg class="w-5 h-5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/>
                    </svg>
                    Delete Production Record?
                </h3>
                <p class="text-[13px] text-hcb-muted">
                    Are you sure you want to delete this manufacturing record? Associated line quantities will also be removed. This cannot be undone.
                </p>
                <div class="flex items-center justify-end gap-2 pt-2">
                    <x-hcb.btn-secondary wire:click="$set('entryToDelete', null)" size="sm">
                        Cancel
                    </x-hcb.btn-secondary>
                    <button type="button"
                            wire:click="deleteEntry"
                            class="px-4 py-2 bg-hcb-error text-white font-bold text-[13px] rounded-input hover:bg-red-800 transition">
                        Yes, Delete Record
                    </button>
                </div>
            </div>
        </div>
    @endif
</div>
