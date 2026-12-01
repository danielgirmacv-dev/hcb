<div>
    {{-- Header --}}
    <x-hcb.page-header title="Stock & Inventory Balance" subtitle="Real-time stock position per block size. Balance is always calculated all-time (every month included).">
        <x-slot name="actions">
            <a href="{{ route('export.stock', ['month' => $selectedMonth]) }}"
               target="_blank"
               class="inline-flex items-center gap-2 px-4 py-2.5 font-semibold rounded-input text-white bg-hcb-primary hover:bg-hcb-primary-dark transition text-[13px]">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 10v6m0 0l-3-3m3 3l3-3m2 8H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
                </svg>
                Export Stock Report
            </a>
        </x-slot>
    </x-hcb.page-header>

    {{-- Explanatory Banner & Filter --}}
    <div class="mb-6 p-4 rounded-card bg-teal-50/70 border border-teal-200 flex flex-col md:flex-row md:items-center md:justify-between gap-4 text-[13px]">
        <div class="flex items-center gap-2.5">
            <svg class="w-5 h-5 shrink-0 text-hcb-primary" fill="currentColor" viewBox="0 0 20 20">
                <path fill-rule="evenodd" d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zm-7-4a1 1 0 11-2 0 1 1 0 012 0zM9 9a1 1 0 000 2v3a1 1 0 001 1h1a1 1 0 100-2v-3a1 1 0 00-1-1H9z" clip-rule="evenodd" />
            </svg>
            <span class="text-hcb-text">
                <strong>Calculation Rule:</strong> The <em>Remaining Balance</em> per size equals <strong>total made minus total delivered</strong> and always includes every calendar month. The period filter filters activity (made & delivered) for that specific window.
            </span>
        </div>

        <div class="flex items-center gap-2 shrink-0">
            <label for="stockMonth" class="text-[12px] font-semibold text-hcb-muted uppercase tracking-wider">Filter Period:</label>
            <select id="stockMonth" wire:model.live="selectedMonth" class="hcb-select py-1.5 text-[13px] min-h-0 w-auto">
                <option value="">All Time (Full History)</option>
                @foreach($months as $m)
                    <option value="{{ $m['month'] }}">{{ $m['label'] }}</option>
                @endforeach
            </select>
        </div>
    </div>

    @php
        $made = $summary['made'];
        $deliv = $summary['delivered'];
        $bal = $summary['balance'];
    @endphp

    {{-- Cards Grid by Size --}}
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-5 mb-7">
        {{-- Size 10 --}}
        <x-hcb.card>
            <div class="flex items-center justify-between mb-2">
                <div>
                    <h3 class="font-bold text-[15px] text-hcb-text">Size 10 Blocks</h3>
                    <p class="text-[11px] text-hcb-muted italic">TBD specification</p>
                </div>
                <span class="px-2 py-0.5 rounded text-[11px] font-bold bg-teal-50 text-hcb-primary">10</span>
            </div>
            <div class="space-y-2 text-[12px] pt-2 border-t border-hcb-border">
                <div class="flex justify-between text-hcb-muted">
                    <span>Made in Period:</span>
                    <strong class="text-hcb-text tabular-nums">{{ number_format($made[10]) }}</strong>
                </div>
                <div class="flex justify-between text-hcb-muted">
                    <span>Delivered in Period:</span>
                    <strong class="text-hcb-text tabular-nums">{{ number_format($deliv[10]) }}</strong>
                </div>
                <div class="flex justify-between pt-1 border-t border-hcb-border font-bold text-hcb-primary text-[14px]">
                    <span>Current Stock Left:</span>
                    <span class="tabular-nums">{{ number_format($bal[10]) }}</span>
                </div>
            </div>
        </x-hcb.card>

        {{-- Size 15 --}}
        <x-hcb.card>
            <div class="flex items-center justify-between mb-2">
                <div>
                    <h3 class="font-bold text-[15px] text-hcb-text">Size 15 Blocks</h3>
                    <p class="text-[11px] text-hcb-muted italic">TBD specification</p>
                </div>
                <span class="px-2 py-0.5 rounded text-[11px] font-bold bg-teal-50 text-hcb-primary">15</span>
            </div>
            <div class="space-y-2 text-[12px] pt-2 border-t border-hcb-border">
                <div class="flex justify-between text-hcb-muted">
                    <span>Made in Period:</span>
                    <strong class="text-hcb-text tabular-nums">{{ number_format($made[15]) }}</strong>
                </div>
                <div class="flex justify-between text-hcb-muted">
                    <span>Delivered in Period:</span>
                    <strong class="text-hcb-text tabular-nums">{{ number_format($deliv[15]) }}</strong>
                </div>
                <div class="flex justify-between pt-1 border-t border-hcb-border font-bold text-hcb-primary text-[14px]">
                    <span>Current Stock Left:</span>
                    <span class="tabular-nums">{{ number_format($bal[15]) }}</span>
                </div>
            </div>
        </x-hcb.card>

        {{-- Size 20 --}}
        <x-hcb.card>
            <div class="flex items-center justify-between mb-2">
                <div>
                    <h3 class="font-bold text-[15px] text-hcb-text">Size 20 Blocks</h3>
                    <p class="text-[11px] text-hcb-muted italic">TBD specification</p>
                </div>
                <span class="px-2 py-0.5 rounded text-[11px] font-bold bg-teal-50 text-hcb-primary">20</span>
            </div>
            <div class="space-y-2 text-[12px] pt-2 border-t border-hcb-border">
                <div class="flex justify-between text-hcb-muted">
                    <span>Made in Period:</span>
                    <strong class="text-hcb-text tabular-nums">{{ number_format($made[20]) }}</strong>
                </div>
                <div class="flex justify-between text-hcb-muted">
                    <span>Delivered in Period:</span>
                    <strong class="text-hcb-text tabular-nums">{{ number_format($deliv[20]) }}</strong>
                </div>
                <div class="flex justify-between pt-1 border-t border-hcb-border font-bold text-hcb-primary text-[14px]">
                    <span>Current Stock Left:</span>
                    <span class="tabular-nums">{{ number_format($bal[20]) }}</span>
                </div>
            </div>
        </x-hcb.card>

        {{-- Total Overall --}}
        <x-hcb.card class="bg-hcb-sidebar text-white border-hcb-sidebar">
            <div class="flex items-center justify-between mb-2">
                <div>
                    <h3 class="font-bold text-[15px] text-white">Total All Sizes</h3>
                    <p class="text-[11px] text-hcb-sidebar-link">Plant-wide aggregate</p>
                </div>
                <span class="px-2 py-0.5 rounded text-[11px] font-bold bg-hcb-primary text-white">All</span>
            </div>
            <div class="space-y-2 text-[12px] pt-2 border-t border-white/10">
                <div class="flex justify-between text-hcb-sidebar-link">
                    <span>Made in Period:</span>
                    <strong class="text-white tabular-nums">{{ number_format($made['total']) }}</strong>
                </div>
                <div class="flex justify-between text-hcb-sidebar-link">
                    <span>Delivered in Period:</span>
                    <strong class="text-white tabular-nums">{{ number_format($deliv['total']) }}</strong>
                </div>
                <div class="flex justify-between pt-1 border-t border-white/10 font-bold text-emerald-300 text-[14px]">
                    <span>Total Stock Left:</span>
                    <span class="tabular-nums text-white">{{ number_format($bal['total']) }}</span>
                </div>
            </div>
        </x-hcb.card>
    </div>

    {{-- Stock Position Detailed Table --}}
    <x-hcb.card class="overflow-hidden p-0">
        <div class="px-5 py-4 border-b border-hcb-border">
            <h3 class="font-bold text-[15px] text-hcb-text">Detailed Stock Position Table</h3>
            <p class="text-[12px] text-hcb-muted">Breakdown with period activity and all-time remaining balance.</p>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse text-[13px]">
                <thead>
                    <tr class="border-b border-hcb-border bg-gray-50/80 text-[11px] font-semibold uppercase tracking-wider text-hcb-muted">
                        <th class="py-3 px-4">Block Size</th>
                        <th class="py-3 px-4 text-right">Made ({{ $selectedMonth ?: 'All Time' }})</th>
                        <th class="py-3 px-4 text-right">Delivered ({{ $selectedMonth ?: 'All Time' }})</th>
                        <th class="py-3 px-4 text-right font-bold text-hcb-primary">Current Stock Left (All Months)</th>
                        <th class="py-3 px-4 text-center">Stock Health</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-hcb-border">
                    @foreach([10, 15, 20] as $size)
                        <tr class="hover:bg-gray-50/50">
                            <td class="py-3.5 px-4 font-bold text-hcb-text">
                                Size {{ $size }}
                                <span class="text-[11px] font-normal text-hcb-muted ml-1">TBD specification</span>
                            </td>
                            <td class="py-3.5 px-4 text-right tabular-nums text-hcb-text font-medium">
                                {{ number_format($made[$size]) }}
                            </td>
                            <td class="py-3.5 px-4 text-right tabular-nums text-hcb-text font-medium">
                                {{ number_format($deliv[$size]) }}
                            </td>
                            <td class="py-3.5 px-4 text-right tabular-nums font-bold text-hcb-primary text-[15px]">
                                {{ number_format($bal[$size]) }}
                            </td>
                            <td class="py-3.5 px-4 text-center">
                                @if($bal[$size] > 1000)
                                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[11px] font-semibold bg-emerald-50 text-emerald-800">
                                        ● Healthy ({{ number_format($bal[$size]) }})
                                    </span>
                                @elseif($bal[$size] > 0)
                                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[11px] font-semibold bg-amber-50 text-amber-800">
                                        ▲ Low ({{ number_format($bal[$size]) }})
                                    </span>
                                @else
                                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[11px] font-semibold bg-red-50 text-red-800">
                                        ✕ Deficit ({{ number_format($bal[$size]) }})
                                    </span>
                                @endif
                            </td>
                        </tr>
                    @endforeach
                </tbody>
                <tfoot>
                    <tr class="border-t-2 border-hcb-border font-bold bg-gray-50/50 text-[13px]">
                        <td class="py-3.5 px-4 text-hcb-text uppercase text-[12px]">Total Blocks</td>
                        <td class="py-3.5 px-4 text-right text-hcb-text tabular-nums">{{ number_format($made['total']) }}</td>
                        <td class="py-3.5 px-4 text-right text-hcb-text tabular-nums">{{ number_format($deliv['total']) }}</td>
                        <td class="py-3.5 px-4 text-right text-hcb-primary tabular-nums text-[16px]">{{ number_format($bal['total']) }}</td>
                        <td class="py-3.5 px-4 text-center text-[11px] text-hcb-muted font-normal">Calculated via Query</td>
                    </tr>
                </tfoot>
            </table>
        </div>
    </x-hcb.card>
</div>
