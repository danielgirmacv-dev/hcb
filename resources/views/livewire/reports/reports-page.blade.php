<div>
    {{-- Header --}}
    <x-hcb.page-header title="Operational Reports" subtitle="Query-computed summaries directly from raw production and delivery logs.">
        <x-slot name="actions">
            @if($activeTab === 'monthly')
                <a href="{{ route('export.monthly') }}" target="_blank"
                   class="inline-flex items-center gap-2 px-4 py-2.5 font-semibold rounded-input text-white bg-hcb-primary hover:bg-hcb-primary-dark transition text-[13px]">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 10v6m0 0l-3-3m3 3l3-3m2 8H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
                    </svg>
                    Export Monthly Summary
                </a>
            @elseif($activeTab === 'projects')
                <a href="{{ route('export.project-deliveries', ['month' => $projectMonthFilter]) }}" target="_blank"
                   class="inline-flex items-center gap-2 px-4 py-2.5 font-semibold rounded-input text-white bg-hcb-primary hover:bg-hcb-primary-dark transition text-[13px]">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 10v6m0 0l-3-3m3 3l3-3m2 8H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
                    </svg>
                    Export Project Deliveries
                </a>
            @else
                <a href="{{ route('export.demand') }}" target="_blank"
                   class="inline-flex items-center gap-2 px-4 py-2.5 font-semibold rounded-input text-white bg-hcb-primary hover:bg-hcb-primary-dark transition text-[13px]">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 10v6m0 0l-3-3m3 3l3-3m2 8H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
                    </svg>
                    Export Demand vs Delivered
                </a>
            @endif
        </x-slot>
    </x-hcb.page-header>

    {{-- Tabs Navigation --}}
    <div class="mb-6 border-b border-hcb-border">
        <nav class="-mb-px flex space-x-6 text-[14px]">
            <button type="button"
                    wire:click="setTab('monthly')"
                    class="py-3 px-1 border-b-2 font-bold transition-colors flex items-center gap-2 {{ $activeTab === 'monthly' ? 'border-hcb-primary text-hcb-primary' : 'border-transparent text-hcb-muted hover:text-hcb-text hover:border-hcb-secondary-border' }}">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/>
                </svg>
                Monthly Summary
            </button>

            <button type="button"
                    wire:click="setTab('projects')"
                    class="py-3 px-1 border-b-2 font-bold transition-colors flex items-center gap-2 {{ $activeTab === 'projects' ? 'border-hcb-primary text-hcb-primary' : 'border-transparent text-hcb-muted hover:text-hcb-text hover:border-hcb-secondary-border' }}">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4"/>
                </svg>
                Deliveries by Project
            </button>

            <button type="button"
                    wire:click="setTab('demand')"
                    class="py-3 px-1 border-b-2 font-bold transition-colors flex items-center gap-2 {{ $activeTab === 'demand' ? 'border-hcb-primary text-hcb-primary' : 'border-transparent text-hcb-muted hover:text-hcb-text hover:border-hcb-secondary-border' }}">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/>
                </svg>
                Demand vs Delivered
            </button>
        </nav>
    </div>

    {{-- TAB 1: Monthly Summary --}}
    @if($activeTab === 'monthly')
        <x-hcb.card class="overflow-hidden p-0">
            <div class="px-5 py-4 border-b border-hcb-border flex items-center justify-between">
                <div>
                    <h3 class="font-bold text-[15px] text-hcb-text">Monthly Timeline of Operations</h3>
                    <p class="text-[12px] text-hcb-muted">Manufacturing volumes, deliveries, and running cumulative balance across all recorded months</p>
                </div>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse text-[12px]">
                    <thead>
                        <tr class="border-b border-hcb-border bg-gray-50/80 text-[10px] font-semibold uppercase tracking-wider text-hcb-muted">
                            <th class="py-3 px-3">Month</th>
                            <th colspan="4" class="py-2 px-2 text-center bg-teal-50/50 text-hcb-primary font-bold border-l border-r border-hcb-border">
                                Blocks Made
                            </th>
                            <th colspan="4" class="py-2 px-2 text-center bg-amber-50/50 text-amber-800 font-bold border-r border-hcb-border">
                                Blocks Delivered
                            </th>
                            <th class="py-3 px-3 text-right">Cement</th>
                            <th colspan="4" class="py-2 px-2 text-center bg-gray-100/70 text-hcb-text font-bold border-l border-hcb-border">
                                Cumulative Balance
                            </th>
                        </tr>
                        <tr class="border-b border-hcb-border bg-gray-50 text-[10px] font-semibold text-hcb-muted text-right">
                            <th class="py-2 px-3 text-left"></th>
                            {{-- Made --}}
                            <th class="py-2 px-2 border-l border-hcb-border">10</th>
                            <th class="py-2 px-2">15</th>
                            <th class="py-2 px-2">20</th>
                            <th class="py-2 px-2 font-bold text-hcb-primary border-r border-hcb-border">Total</th>
                            {{-- Delivered --}}
                            <th class="py-2 px-2">10</th>
                            <th class="py-2 px-2">15</th>
                            <th class="py-2 px-2">20</th>
                            <th class="py-2 px-2 font-bold text-amber-700 border-r border-hcb-border">Total</th>
                            {{-- Cement --}}
                            <th class="py-2 px-3">Units</th>
                            {{-- Balance --}}
                            <th class="py-2 px-2 border-l border-hcb-border">10</th>
                            <th class="py-2 px-2">15</th>
                            <th class="py-2 px-2">20</th>
                            <th class="py-2 px-2 font-bold text-hcb-primary">Total</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-hcb-border">
                        @foreach($monthlyBreakdown as $row)
                            <tr class="hover:bg-gray-50/50">
                                <td class="py-3 px-3 font-bold text-hcb-text whitespace-nowrap">
                                    {{ $row['label'] }}
                                </td>

                                {{-- Made --}}
                                <td class="py-3 px-2 text-right tabular-nums text-hcb-muted border-l border-hcb-border">
                                    {{ number_format($row['made'][10]) }}
                                </td>
                                <td class="py-3 px-2 text-right tabular-nums text-hcb-muted">
                                    {{ number_format($row['made'][15]) }}
                                </td>
                                <td class="py-3 px-2 text-right tabular-nums text-hcb-muted">
                                    {{ number_format($row['made'][20]) }}
                                </td>
                                <td class="py-3 px-2 text-right tabular-nums font-bold text-hcb-primary border-r border-hcb-border">
                                    {{ number_format($row['made']['total']) }}
                                </td>

                                {{-- Delivered --}}
                                <td class="py-3 px-2 text-right tabular-nums text-hcb-muted">
                                    {{ number_format($row['delivered'][10]) }}
                                </td>
                                <td class="py-3 px-2 text-right tabular-nums text-hcb-muted">
                                    {{ number_format($row['delivered'][15]) }}
                                </td>
                                <td class="py-3 px-2 text-right tabular-nums text-hcb-muted">
                                    {{ number_format($row['delivered'][20]) }}
                                </td>
                                <td class="py-3 px-2 text-right tabular-nums font-bold text-amber-700 border-r border-hcb-border">
                                    {{ number_format($row['delivered']['total']) }}
                                </td>

                                {{-- Cement --}}
                                <td class="py-3 px-3 text-right tabular-nums text-hcb-text">
                                    {{ number_format($row['cement_used'], 1) }}
                                </td>

                                {{-- Cumulative Balance --}}
                                <td class="py-3 px-2 text-right tabular-nums text-hcb-muted border-l border-hcb-border">
                                    {{ number_format($row['balance'][10] ?? 0) }}
                                </td>
                                <td class="py-3 px-2 text-right tabular-nums text-hcb-muted">
                                    {{ number_format($row['balance'][15] ?? 0) }}
                                </td>
                                <td class="py-3 px-2 text-right tabular-nums text-hcb-muted">
                                    {{ number_format($row['balance'][20] ?? 0) }}
                                </td>
                                <td class="py-3 px-2 text-right tabular-nums font-bold text-hcb-primary text-[13px]">
                                    {{ number_format($row['balance']['total'] ?? 0) }}
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </x-hcb.card>
    @endif

    {{-- TAB 2: Deliveries by Project --}}
    @if($activeTab === 'projects')
        <div class="space-y-4">
            <x-hcb.card>
                <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 text-[13px]">
                    <div>
                        <h3 class="font-bold text-[15px] text-hcb-text">Deliveries by Destination Project</h3>
                        <p class="text-[12px] text-hcb-muted">Total quantities dispatched to each project site across sizes 10, 15, and 20</p>
                    </div>

                    <div class="flex items-center gap-2 shrink-0">
                        <label for="projectMonth" class="text-[12px] font-semibold text-hcb-muted uppercase">Month:</label>
                        <select id="projectMonth" wire:model.live="projectMonthFilter" class="hcb-select py-1.5 text-[13px] min-h-0 w-auto">
                            <option value="">All Time</option>
                            @foreach($months as $m)
                                <option value="{{ $m['month'] }}">{{ $m['label'] }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>
            </x-hcb.card>

            <x-hcb.card class="overflow-hidden p-0">
                <div class="overflow-x-auto">
                    <table class="w-full text-left border-collapse text-[13px]">
                        <thead>
                            <tr class="border-b border-hcb-border bg-gray-50/80 text-[11px] font-semibold uppercase tracking-wider text-hcb-muted">
                                <th class="py-3 px-4">Project Name</th>
                                <th class="py-3 px-4 text-right">Dispatches Count</th>
                                <th class="py-3 px-4 text-right">Size 10</th>
                                <th class="py-3 px-4 text-right">Size 15</th>
                                <th class="py-3 px-4 text-right">Size 20</th>
                                <th class="py-3 px-4 text-right font-bold text-amber-700">Total Delivered</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-hcb-border">
                            @php
                                $totalCount = 0; $total10 = 0; $total15 = 0; $total20 = 0; $totalAll = 0;
                            @endphp
                            @forelse($projectDeliveries as $p)
                                @php
                                    $trips = $p['trips'] ?? $p['deliveries_count'] ?? 0;
                                    $s10 = $p['size_10'] ?? ($p['sizes'][10] ?? 0);
                                    $s15 = $p['size_15'] ?? ($p['sizes'][15] ?? 0);
                                    $s20 = $p['size_20'] ?? ($p['sizes'][20] ?? 0);
                                    $tot = $p['total'] ?? ($s10 + $s15 + $s20);

                                    $totalCount += $trips;
                                    $total10 += $s10;
                                    $total15 += $s15;
                                    $total20 += $s20;
                                    $totalAll += $tot;
                                @endphp
                                <tr class="hover:bg-gray-50/50">
                                    <td class="py-3.5 px-4 font-bold text-hcb-text">
                                        {{ $p['project_name'] }}
                                    </td>
                                    <td class="py-3.5 px-4 text-right tabular-nums text-hcb-muted">
                                        {{ number_format($trips) }}
                                    </td>
                                    <td class="py-3.5 px-4 text-right tabular-nums text-hcb-text">
                                        {{ number_format($s10) }}
                                    </td>
                                    <td class="py-3.5 px-4 text-right tabular-nums text-hcb-text">
                                        {{ number_format($s15) }}
                                    </td>
                                    <td class="py-3.5 px-4 text-right tabular-nums text-hcb-text">
                                        {{ number_format($s20) }}
                                    </td>
                                    <td class="py-3.5 px-4 text-right tabular-nums font-bold text-amber-700 text-[14px]">
                                        {{ number_format($tot) }}
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="6" class="py-8 text-center text-hcb-muted">
                                        No deliveries found for the selected period.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                        @if(count($projectDeliveries) > 0)
                            <tfoot>
                                <tr class="border-t-2 border-hcb-border font-bold bg-gray-50 text-[13px]">
                                    <td class="py-3.5 px-4 text-hcb-text uppercase text-[12px]">All Projects Total</td>
                                    <td class="py-3.5 px-4 text-right tabular-nums text-hcb-text">{{ number_format($totalCount) }}</td>
                                    <td class="py-3.5 px-4 text-right tabular-nums text-hcb-text">{{ number_format($total10) }}</td>
                                    <td class="py-3.5 px-4 text-right tabular-nums text-hcb-text">{{ number_format($total15) }}</td>
                                    <td class="py-3.5 px-4 text-right tabular-nums text-hcb-text">{{ number_format($total20) }}</td>
                                    <td class="py-3.5 px-4 text-right tabular-nums text-amber-700 text-[15px]">{{ number_format($totalAll) }}</td>
                                </tr>
                            </tfoot>
                        @endif
                    </table>
                </div>
            </x-hcb.card>
        </div>
    @endif

    {{-- TAB 3: Demand vs Delivered --}}
    @if($activeTab === 'demand')
        <x-hcb.card class="overflow-hidden p-0">
            <div class="px-5 py-4 border-b border-hcb-border">
                <h3 class="font-bold text-[15px] text-hcb-text">Project Demand vs Delivered Volumes</h3>
                <p class="text-[12px] text-hcb-muted">Comparison of contracted block requirements against actual dispatches (EAG imported from Sheet1)</p>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse text-[12px]">
                    <thead>
                        <tr class="border-b border-hcb-border bg-gray-50/80 text-[10px] font-semibold uppercase tracking-wider text-hcb-muted">
                            <th class="py-3 px-3">Project</th>
                            <th class="py-3 px-2 text-center">Size</th>
                            <th class="py-3 px-3 text-right">Target Demand</th>
                            <th class="py-3 px-3 text-right">Total Delivered</th>
                            <th class="py-3 px-3 text-right font-bold text-hcb-primary">Remaining Required</th>
                            <th class="py-3 px-4 text-center">Fulfillment Status</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-hcb-border">
                        @forelse($demandVsDelivered as $item)
                            @foreach([10, 15, 20] as $sz)
                                @php
                                    $demand = $item['demands'][$sz] ?? 0;
                                    $deliv = $item['delivered'][$sz] ?? 0;
                                    $rem = max(0, $demand - $deliv);
                                    $pct = $demand > 0 ? min(100, round(($deliv / $demand) * 100, 1)) : ($deliv > 0 ? 100 : 0);
                                @endphp
                                @if($demand > 0 || $deliv > 0)
                                    <tr class="hover:bg-gray-50/50">
                                        <td class="py-3 px-3 font-bold text-hcb-text">
                                            {{ $item['project_name'] }}
                                        </td>
                                        <td class="py-3 px-2 text-center font-semibold text-hcb-text">
                                            Size {{ $sz }}
                                        </td>
                                        <td class="py-3 px-3 text-right tabular-nums text-hcb-text">
                                            {{ number_format($demand) }}
                                        </td>
                                        <td class="py-3 px-3 text-right tabular-nums text-hcb-text">
                                            {{ number_format($deliv) }}
                                        </td>
                                        <td class="py-3 px-3 text-right tabular-nums font-bold text-hcb-primary text-[13px]">
                                            {{ number_format($rem) }}
                                        </td>
                                        <td class="py-3 px-4 text-center">
                                            <div class="flex items-center justify-center gap-2">
                                                <div class="w-20 bg-gray-200 rounded-full h-2 overflow-hidden">
                                                    <div class="bg-hcb-primary h-2 rounded-full" style="width: {{ $pct }}%"></div>
                                                </div>
                                                <span class="text-[11px] font-bold tabular-nums text-hcb-muted">{{ $pct }}%</span>
                                            </div>
                                        </td>
                                    </tr>
                                @endif
                            @endforeach
                        @empty
                            <tr>
                                <td colspan="6" class="py-8 text-center text-hcb-muted">
                                    No project demands recorded in the database.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </x-hcb.card>
    @endif
</div>
