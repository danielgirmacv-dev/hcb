<div>
    {{-- Page Header --}}
    <x-hcb.page-header title="Dashboard" subtitle="Overview of manufacturing, dispatches, and real-time inventory balances">
        <x-slot name="actions">
            <x-hcb.btn-secondary href="{{ route('deliveries.create') }}">
                <svg class="w-4 h-4 text-hcb-muted" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16V6a1 1 0 00-1-1H4a1 1 0 00-1 1v10a1 1 0 001 1h1m8-1a1 1 0 01-1 1H9m4-1V8a1 1 0 011-1h2.586a1 1 0 01.707.293l3.414 3.414a1 1 0 01.293.707V16a1 1 0 01-1 1h-1m-6-1a1 1 0 001 1h1M5 17a2 2 0 104 0m-4 0a2 2 0 114 0m6 0a2 2 0 104 0m-4 0a2 2 0 114 0"/>
                </svg>
                New Delivery
            </x-hcb.btn-secondary>
            <x-hcb.btn-primary href="{{ route('production.create') }}">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/>
                </svg>
                New Production
            </x-hcb.btn-primary>
        </x-slot>
    </x-hcb.page-header>

    {{-- Period Filter Toolbar --}}
    <div class="mb-6 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 bg-white border border-hcb-border rounded-card px-[18px] py-3">
        <div class="flex items-center gap-2">
            <span class="text-[13px] font-semibold text-hcb-text">Monthly View:</span>
            <span class="text-[13px] font-bold text-hcb-primary">{{ $monthData['label'] ?? $selectedMonth }}</span>
        </div>
        <div class="flex items-center gap-2">
            <label for="monthFilter" class="text-[12px] font-semibold text-hcb-muted uppercase tracking-wider">Change Month:</label>
            <select id="monthFilter" wire:model.live="selectedMonth" class="hcb-select py-1.5 text-[13px] min-h-0 w-auto">
                @foreach($monthlyBreakdown as $m)
                    <option value="{{ $m['month'] }}">{{ $m['label'] }}</option>
                @endforeach
            </select>
        </div>
    </div>

    {{-- KPI Cards Grid --}}
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-5 mb-7">
        {{-- Blocks Made --}}
        <x-hcb.card>
            <div class="flex items-start justify-between gap-2 mb-2">
                <span class="text-[11px] font-semibold uppercase tracking-wider text-hcb-muted">Blocks Made</span>
                <span class="px-2 py-0.5 rounded text-[11px] font-bold bg-teal-50 text-hcb-primary">Period</span>
            </div>
            <div class="text-[30px] font-bold text-hcb-primary leading-none tabular-nums">
                {{ number_format($monthData['made']['total']) }}
            </div>
            <div class="mt-3 pt-3 border-t border-hcb-border flex justify-between text-[11px] text-hcb-muted">
                <span>Sz 10: <strong class="text-hcb-text">{{ number_format($monthData['made'][10]) }}</strong></span>
                <span>Sz 15: <strong class="text-hcb-text">{{ number_format($monthData['made'][15]) }}</strong></span>
                <span>Sz 20: <strong class="text-hcb-text">{{ number_format($monthData['made'][20]) }}</strong></span>
            </div>
        </x-hcb.card>

        {{-- Blocks Delivered --}}
        <x-hcb.card>
            <div class="flex items-start justify-between gap-2 mb-2">
                <span class="text-[11px] font-semibold uppercase tracking-wider text-hcb-muted">Blocks Delivered</span>
                <span class="px-2 py-0.5 rounded text-[11px] font-bold bg-amber-50 text-amber-700">Period</span>
            </div>
            <div class="text-[30px] font-bold text-amber-700 leading-none tabular-nums">
                {{ number_format($monthData['delivered']['total']) }}
            </div>
            <div class="mt-3 pt-3 border-t border-hcb-border flex justify-between text-[11px] text-hcb-muted">
                <span>Sz 10: <strong class="text-hcb-text">{{ number_format($monthData['delivered'][10]) }}</strong></span>
                <span>Sz 15: <strong class="text-hcb-text">{{ number_format($monthData['delivered'][15]) }}</strong></span>
                <span>Sz 20: <strong class="text-hcb-text">{{ number_format($monthData['delivered'][20]) }}</strong></span>
            </div>
        </x-hcb.card>

        {{-- Cement Used --}}
        <x-hcb.card>
            <div class="flex items-start justify-between gap-2 mb-2">
                <span class="text-[11px] font-semibold uppercase tracking-wider text-hcb-muted">Cement Used</span>
                <span class="px-2 py-0.5 rounded text-[11px] font-bold bg-gray-100 text-hcb-muted">Period</span>
            </div>
            <div class="text-[30px] font-bold text-hcb-text leading-none tabular-nums">
                {{ number_format($monthData['cement_used'], 1) }}
            </div>
            <div class="mt-3 pt-3 border-t border-hcb-border text-[11px] text-hcb-muted">
                Units consumed in {{ $monthData['label'] ?? $selectedMonth }} (TBD unit)
            </div>
        </x-hcb.card>

        {{-- Stock Left (All-Time) --}}
        <x-hcb.card>
            <div class="flex items-start justify-between gap-2 mb-2">
                <span class="text-[11px] font-semibold uppercase tracking-wider text-hcb-muted">Stock Remaining</span>
                <span class="px-2 py-0.5 rounded text-[11px] font-bold bg-emerald-50 text-emerald-800">All-Time</span>
            </div>
            <div class="text-[30px] font-bold text-hcb-primary leading-none tabular-nums">
                {{ number_format($allTimeBalance['total']) }}
            </div>
            <div class="mt-3 pt-3 border-t border-hcb-border flex justify-between text-[11px] text-hcb-muted">
                <span>Sz 10: <strong class="text-hcb-text">{{ number_format($allTimeBalance[10]) }}</strong></span>
                <span>Sz 15: <strong class="text-hcb-text">{{ number_format($allTimeBalance[15]) }}</strong></span>
                <span>Sz 20: <strong class="text-hcb-text">{{ number_format($allTimeBalance[20]) }}</strong></span>
            </div>
        </x-hcb.card>
    </div>

    {{-- Monthly Production vs Deliveries Chart --}}
    <x-hcb.card class="mb-7">
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2 mb-4 pb-3 border-b border-hcb-border">
            <div>
                <h2 class="text-[15px] font-bold text-hcb-text">Monthly Production vs Deliveries</h2>
                <p class="text-[12px] text-hcb-muted">Comparison of manufactured volume versus dispatched volume by month</p>
            </div>
            <div class="flex items-center gap-4 text-[12px] font-semibold">
                <span class="inline-flex items-center gap-1.5">
                    <span class="w-3 h-3 rounded-sm bg-hcb-made"></span>
                    <span class="text-hcb-text">Made</span>
                </span>
                <span class="inline-flex items-center gap-1.5">
                    <span class="w-3 h-3 rounded-sm bg-hcb-delivered"></span>
                    <span class="text-hcb-text">Delivered</span>
                </span>
            </div>
        </div>

        <div wire:ignore class="relative h-[280px] w-full">
            <canvas id="monthlyChart"></canvas>
        </div>
    </x-hcb.card>

    {{-- All-Time Balance by Size Table --}}
    <x-hcb.card class="mb-7">
        <div class="flex items-center justify-between pb-3 mb-3 border-b border-hcb-border">
            <div>
                <h2 class="text-[15px] font-bold text-hcb-text">All-Time Inventory Position</h2>
                <p class="text-[12px] text-hcb-muted">Balance equals total made minus total delivered across every calendar month</p>
            </div>
            <a href="{{ route('stock.index') }}" wire:navigate class="text-[12px] font-semibold text-hcb-primary hover:underline">
                View Full Stock Details →
            </a>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse text-[13px]">
                <thead>
                    <tr class="border-b border-hcb-border bg-gray-50/80 text-[11px] font-semibold uppercase tracking-wider text-hcb-muted">
                        <th class="py-2.5 px-3">Block Size</th>
                        <th class="py-2.5 px-3 text-right">Total Made (All-Time)</th>
                        <th class="py-2.5 px-3 text-right">Total Delivered (All-Time)</th>
                        <th class="py-2.5 px-3 text-right">Remaining Balance</th>
                        <th class="py-2.5 px-3 text-center">Status</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-hcb-border">
                    @foreach([10, 15, 20] as $sz)
                        <tr class="hover:bg-gray-50/50">
                            <td class="py-3 px-3 font-semibold text-hcb-text">
                                Size {{ $sz }}
                                <span class="text-[11px] font-normal text-hcb-muted ml-1">(TBD spec)</span>
                            </td>
                            <td class="py-3 px-3 text-right font-medium text-hcb-text tabular-nums">
                                {{ number_format($allTimeMade[$sz]) }}
                            </td>
                            <td class="py-3 px-3 text-right font-medium text-hcb-text tabular-nums">
                                {{ number_format($allTimeDelivered[$sz]) }}
                            </td>
                            <td class="py-3 px-3 text-right font-bold text-hcb-primary tabular-nums text-[14px]">
                                {{ number_format($allTimeBalance[$sz]) }}
                            </td>
                            <td class="py-3 px-3 text-center">
                                @if($allTimeBalance[$sz] > 1000)
                                    <span class="inline-flex items-center px-2 py-0.5 rounded text-[11px] font-semibold bg-emerald-50 text-emerald-800">
                                        ● In Stock
                                    </span>
                                @elseif($allTimeBalance[$sz] > 0)
                                    <span class="inline-flex items-center px-2 py-0.5 rounded text-[11px] font-semibold bg-amber-50 text-amber-800">
                                        ▲ Low Stock
                                    </span>
                                @else
                                    <span class="inline-flex items-center px-2 py-0.5 rounded text-[11px] font-semibold bg-red-50 text-red-800">
                                        ✕ Deficit
                                    </span>
                                @endif
                            </td>
                        </tr>
                    @endforeach
                </tbody>
                <tfoot>
                    <tr class="border-t-2 border-hcb-border font-bold bg-gray-50/50 text-[13px]">
                        <td class="py-3 px-3 text-hcb-text">Total All Sizes</td>
                        <td class="py-3 px-3 text-right text-hcb-text tabular-nums">{{ number_format($allTimeMade['total']) }}</td>
                        <td class="py-3 px-3 text-right text-hcb-text tabular-nums">{{ number_format($allTimeDelivered['total']) }}</td>
                        <td class="py-3 px-3 text-right text-hcb-primary tabular-nums text-[15px]">{{ number_format($allTimeBalance['total']) }}</td>
                        <td class="py-3 px-3 text-center text-[11px] text-hcb-muted font-normal">Calculated via Query</td>
                    </tr>
                </tfoot>
            </table>
        </div>
    </x-hcb.card>

    {{-- Activity Feeds Grid (Latest Production & Deliveries) --}}
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-7">
        {{-- Latest Production Entries --}}
        <x-hcb.card>
            <div class="flex items-center justify-between pb-3 mb-3 border-b border-hcb-border">
                <div>
                    <h3 class="text-[14px] font-bold text-hcb-text">Latest Production Entries</h3>
                    <p class="text-[11px] text-hcb-muted">Most recent daily plant manufacturing records</p>
                </div>
                <a href="{{ route('production.index') }}" wire:navigate class="text-[12px] font-semibold text-hcb-primary hover:underline">
                    View All →
                </a>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full text-left text-[12px]">
                    <thead>
                        <tr class="border-b border-hcb-border text-[10px] font-semibold uppercase text-hcb-muted">
                            <th class="py-2 px-2">Date</th>
                            <th class="py-2 px-2 text-right">Sz 10</th>
                            <th class="py-2 px-2 text-right">Sz 15</th>
                            <th class="py-2 px-2 text-right">Sz 20</th>
                            <th class="py-2 px-2 text-right font-bold text-hcb-text">Day Total</th>
                            <th class="py-2 px-2 text-right">Cement</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-hcb-border">
                        @forelse($latestProduction as $entry)
                            <tr class="hover:bg-gray-50/50">
                                <td class="py-2.5 px-2 font-medium text-hcb-text whitespace-nowrap">
                                    {{ $entry->production_date->format('d M Y') }}
                                </td>
                                <td class="py-2.5 px-2 text-right tabular-nums text-hcb-muted">
                                    {{ number_format($entry->quantityForSize(10)) }}
                                </td>
                                <td class="py-2.5 px-2 text-right tabular-nums text-hcb-muted">
                                    {{ number_format($entry->quantityForSize(15)) }}
                                </td>
                                <td class="py-2.5 px-2 text-right tabular-nums text-hcb-muted">
                                    {{ number_format($entry->quantityForSize(20)) }}
                                </td>
                                <td class="py-2.5 px-2 text-right tabular-nums font-bold text-hcb-primary">
                                    {{ number_format($entry->day_total) }}
                                </td>
                                <td class="py-2.5 px-2 text-right tabular-nums text-hcb-muted">
                                    {{ $entry->cement_used }}
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="py-6 text-center text-hcb-muted text-[12px]">No production records recorded yet.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </x-hcb.card>

        {{-- Latest Deliveries --}}
        <x-hcb.card>
            <div class="flex items-center justify-between pb-3 mb-3 border-b border-hcb-border">
                <div>
                    <h3 class="text-[14px] font-bold text-hcb-text">Latest Delivery Dispatches</h3>
                    <p class="text-[11px] text-hcb-muted">Recent block dispatches to project destinations</p>
                </div>
                <a href="{{ route('deliveries.index') }}" wire:navigate class="text-[12px] font-semibold text-hcb-primary hover:underline">
                    View All →
                </a>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full text-left text-[12px]">
                    <thead>
                        <tr class="border-b border-hcb-border text-[10px] font-semibold uppercase text-hcb-muted">
                            <th class="py-2 px-2">Date</th>
                            <th class="py-2 px-2">Project</th>
                            <th class="py-2 px-2 text-right">Sz 10</th>
                            <th class="py-2 px-2 text-right">Sz 15</th>
                            <th class="py-2 px-2 text-right">Sz 20</th>
                            <th class="py-2 px-2 text-right font-bold text-hcb-text">Delivered</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-hcb-border">
                        @forelse($latestDeliveries as $del)
                            <tr class="hover:bg-gray-50/50">
                                <td class="py-2.5 px-2 font-medium text-hcb-text whitespace-nowrap">
                                    @if($del->delivery_date)
                                        {{ $del->delivery_date->format('d M Y') }}
                                    @else
                                        <span class="text-amber-700 font-semibold text-[11px]">⚠️ No Date</span>
                                    @endif
                                </td>
                                <td class="py-2.5 px-2 font-semibold text-hcb-text truncate max-w-[120px]" title="{{ $del->project?->name }}">
                                    {{ $del->project?->name ?? '—' }}
                                </td>
                                <td class="py-2.5 px-2 text-right tabular-nums text-hcb-muted">
                                    {{ number_format($del->quantityForSize(10)) }}
                                </td>
                                <td class="py-2.5 px-2 text-right tabular-nums text-hcb-muted">
                                    {{ number_format($del->quantityForSize(15)) }}
                                </td>
                                <td class="py-2.5 px-2 text-right tabular-nums text-hcb-muted">
                                    {{ number_format($del->quantityForSize(20)) }}
                                </td>
                                <td class="py-2.5 px-2 text-right tabular-nums font-bold text-amber-700">
                                    {{ number_format($del->total_delivered) }}
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="py-6 text-center text-hcb-muted text-[12px]">No deliveries dispatched yet.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </x-hcb.card>
    </div>
</div>

@push('scripts')
<script>
(function() {
    let monthlyChart = null;

    function renderMonthlyChart() {
        const canvas = document.getElementById('monthlyChart');
        if (!canvas) return;

        if (monthlyChart) {
            monthlyChart.destroy();
            monthlyChart = null;
        }

        const breakdown = @json($monthlyBreakdown);
        const labels = breakdown.map(item => item.label);
        const madeData = breakdown.map(item => item.made.total);
        const deliveredData = breakdown.map(item => item.delivered.total);

        monthlyChart = new Chart(canvas, {
            type: 'bar',
            data: {
                labels: labels,
                datasets: [
                    {
                        label: 'Blocks Made',
                        data: madeData,
                        backgroundColor: '#0F766E',
                        borderRadius: 4,
                        maxBarThickness: 32,
                    },
                    {
                        label: 'Blocks Delivered',
                        data: deliveredData,
                        backgroundColor: '#F59E0B',
                        borderRadius: 4,
                        maxBarThickness: 32,
                    }
                ]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: {
                        display: false
                    },
                    tooltip: {
                        callbacks: {
                            label: function(context) {
                                return context.dataset.label + ': ' + Number(context.raw).toLocaleString() + ' blocks';
                            }
                        }
                    }
                },
                scales: {
                    x: {
                        grid: {
                            display: false
                        },
                        ticks: {
                            font: { family: 'Inter', size: 11 },
                            color: '#4B5A68'
                        }
                    },
                    y: {
                        beginAtZero: true,
                        grid: {
                            color: '#E5E7EB'
                        },
                        ticks: {
                            font: { family: 'Inter', size: 11 },
                            color: '#4B5A68',
                            callback: function(value) {
                                return Number(value).toLocaleString();
                            }
                        }
                    }
                }
            }
        });
    }

    document.addEventListener('DOMContentLoaded', renderMonthlyChart);
    document.addEventListener('livewire:navigated', renderMonthlyChart);
    document.addEventListener('livewire:initialized', renderMonthlyChart);
})();
</script>
@endpush
