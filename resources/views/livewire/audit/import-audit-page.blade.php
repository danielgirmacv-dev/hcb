<div>
    {{-- Header --}}
    <x-hcb.page-header title="Excel Import Audit & Review" subtitle="Complete verification report for Total_production_report_for_HCB__7.xlsx import">
        <x-slot name="actions">
            <div class="flex items-center gap-3">
                <label class="inline-flex items-center text-[12px] text-hcb-muted cursor-pointer select-none">
                    <input type="checkbox" wire:model.live="isDryRun" class="rounded border-hcb-input-border text-hcb-primary focus:ring-hcb-primary/30 w-4 h-4">
                    <span class="ml-1.5 font-semibold text-hcb-text">Dry Run Only</span>
                </label>
                @unless($isDryRun)
                    <label class="inline-flex items-center text-[12px] text-hcb-muted cursor-pointer select-none">
                        <input type="checkbox" wire:model.live="confirmReplace" class="rounded border-hcb-input-border text-hcb-error focus:ring-hcb-error/30 w-4 h-4">
                        <span class="ml-1.5 font-semibold text-hcb-text">Replace existing data</span>
                    </label>
                @endunless
                <x-hcb.btn-primary wire:click="reRunImport" size="sm">
                    <span wire:loading.remove wire:target="reRunImport">Re-run Import</span>
                    <span wire:loading wire:target="reRunImport">Importing...</span>
                </x-hcb.btn-primary>
            </div>
        </x-slot>
    </x-hcb.page-header>

    @if(session('error'))
        <div class="mb-5 p-4 rounded-card bg-red-50 border border-red-300 text-red-800 text-[13px] flex items-center justify-between font-medium">
            <span>{{ session('error') }}</span>
            <button type="button" onclick="this.parentElement.remove()" class="text-red-700 hover:text-red-950 text-base">✕</button>
        </div>
    @endif

    @if(session('message'))
        <div class="mb-5 p-4 rounded-card bg-emerald-50 border border-emerald-300 text-emerald-800 text-[13px] flex items-center justify-between font-medium">
            <span>{{ session('message') }}</span>
            <button type="button" onclick="this.parentElement.remove()" class="text-emerald-700 hover:text-emerald-950 text-base">✕</button>
        </div>
    @endif

    @if($reportData)
        {{-- Acceptance Checks Summary Table --}}
        <x-hcb.card class="overflow-hidden p-0 mb-6">
            <div class="px-5 py-4 border-b border-hcb-border">
                <h3 class="font-bold text-[15px] text-hcb-text">Acceptance Checks Verification</h3>
                <p class="text-[12px] text-hcb-muted">Every production and delivery metric compared to your verified benchmark totals.</p>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse text-[13px]">
                    <thead>
                        <tr class="border-b border-hcb-border bg-gray-50/80 text-[11px] font-semibold uppercase tracking-wider text-hcb-muted">
                            <th class="py-3 px-5">Acceptance Metric</th>
                            <th class="py-3 px-5 text-right">Expected Benchmark</th>
                            <th class="py-3 px-5 text-right">Raw Imported Result</th>
                            <th class="py-3 px-5 text-center">Status</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-hcb-border">
                        @php
                            $p = $reportData['production_summary'] ?? [];
                            $d = $reportData['delivery_summary'] ?? [];
                            $rem10 = ($p['size_10'] ?? 0) - ($d['size_10'] ?? 0);
                            $rem15 = ($p['size_15'] ?? 0) - ($d['size_15'] ?? 0);
                            $rem20 = ($p['size_20'] ?? 0) - ($d['size_20'] ?? 0);
                            $remTot = ($p['total'] ?? 0) - ($d['total'] ?? 0);

                            $checks = [
                                ['label' => 'Total blocks made (all sizes)', 'exp' => 205393, 'act' => $p['total'] ?? 0],
                                ['label' => '— Made Size 10', 'exp' => 33350, 'act' => $p['size_10'] ?? 0],
                                ['label' => '— Made Size 15', 'exp' => 62458, 'act' => $p['size_15'] ?? 0],
                                ['label' => '— Made Size 20', 'exp' => 109585, 'act' => $p['size_20'] ?? 0],
                                ['label' => 'Total blocks delivered (all sizes)', 'exp' => 177265, 'act' => $d['total'] ?? 0],
                                ['label' => '— Delivered Size 10', 'exp' => 23407, 'act' => $d['size_10'] ?? 0],
                                ['label' => '— Delivered Size 15', 'exp' => 52476, 'act' => $d['size_15'] ?? 0],
                                ['label' => '— Delivered Size 20', 'exp' => 101382, 'act' => $d['size_20'] ?? 0],
                                ['label' => 'Remaining balance: Size 10', 'exp' => 9943, 'act' => $rem10],
                                ['label' => 'Remaining balance: Size 15', 'exp' => 9982, 'act' => $rem15],
                                ['label' => 'Remaining balance: Size 20', 'exp' => 8203, 'act' => $rem20],
                                ['label' => 'Remaining balance: Total all sizes', 'exp' => 28128, 'act' => $remTot],
                                ['label' => 'Days with active production', 'exp' => 175, 'act' => $p['days_with_production'] ?? 0],
                                ['label' => 'Calendar days recorded in sheet', 'exp' => 304, 'act' => $p['calendar_days'] ?? 0],
                                ['label' => 'January 2024 -> 2025 date corrections', 'exp' => 31, 'act' => count($reportData['january_dates_adjusted'] ?? [])],
                                ['label' => 'Cement comma-decimals cleaned (49,5 -> 49.5)', 'exp' => 1, 'act' => count($reportData['cement_cleaned'] ?? [])],
                                ['label' => 'Stray 1-Oct row skipped inside Sept block', 'exp' => 1, 'act' => count($reportData['skipped_rows'] ?? [])],
                                ['label' => 'Undated delivery rows captured with NULL date', 'exp' => 101, 'act' => count($reportData['undated_deliveries'] ?? [])],
                            ];
                        @endphp

                        @foreach($checks as $chk)
                            @php
                                $match = ($chk['act'] == $chk['exp']);
                            @endphp
                            <tr class="hover:bg-gray-50/50">
                                <td class="py-3 px-5 font-medium text-hcb-text">
                                    {{ $chk['label'] }}
                                </td>
                                <td class="py-3 px-5 text-right tabular-nums text-hcb-muted font-mono text-[12px]">
                                    {{ number_format($chk['exp']) }}
                                </td>
                                <td class="py-3 px-5 text-right tabular-nums font-bold font-mono text-[12px] {{ $match ? 'text-hcb-primary' : 'text-hcb-error' }}">
                                    {{ number_format($chk['act']) }}
                                </td>
                                <td class="py-3 px-5 text-center">
                                    @if($match)
                                        <span class="inline-flex items-center px-2 py-0.5 rounded text-[11px] font-bold bg-emerald-50 text-emerald-800">
                                            ✓ Match
                                        </span>
                                    @else
                                        <span class="inline-flex items-center px-2 py-0.5 rounded text-[11px] font-bold bg-red-50 text-red-800">
                                            ✕ Mismatch
                                        </span>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </x-hcb.card>

        {{-- Cleaning Logs Details --}}
        <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
            {{-- Undated deliveries --}}
            <x-hcb.card>
                <div class="flex items-center justify-between pb-3 mb-3 border-b border-hcb-border">
                    <h4 class="font-bold text-[14px] text-hcb-text">Undated Delivery Rows</h4>
                    <span class="px-2 py-0.5 rounded-full text-[11px] font-bold bg-amber-50 text-amber-800">
                        {{ count($reportData['undated_deliveries'] ?? []) }} rows
                    </span>
                </div>
                <p class="text-[12px] text-hcb-muted mb-3">
                    As requested, delivery dates were NOT guessed. They were imported with <code>delivery_date = NULL</code> for manual review.
                </p>
                <div class="max-h-56 overflow-y-auto space-y-1 text-[11px] font-mono bg-hcb-bg p-3 rounded-input border border-hcb-border">
                    @foreach(array_slice($reportData['undated_deliveries'] ?? [], 0, 20) as $undated)
                        <div class="text-hcb-muted">
                            Row {{ $undated['row'] }}: {{ $undated['project'] }}
                            (10: {{ $undated['size_10'] ?? $undated['10'] ?? 0 }},
                             15: {{ $undated['size_15'] ?? $undated['15'] ?? 0 }},
                             20: {{ $undated['size_20'] ?? $undated['20'] ?? 0 }})
                        </div>
                    @endforeach
                    @if(count($reportData['undated_deliveries'] ?? []) > 20)
                        <div class="text-hcb-primary font-bold pt-1">
                            ... and {{ count($reportData['undated_deliveries']) - 20 }} more undated rows
                        </div>
                    @endif
                </div>
            </x-hcb.card>

            {{-- Unusual Dispatches & Cleanups --}}
            <x-hcb.card>
                <div class="flex items-center justify-between pb-3 mb-3 border-b border-hcb-border">
                    <h4 class="font-bold text-[14px] text-hcb-text">Special Fixes & Flagged Dispatches</h4>
                    <span class="px-2 py-0.5 rounded-full text-[11px] font-bold bg-teal-50 text-hcb-primary">Audited</span>
                </div>
                <div class="space-y-3 text-[12px]">
                    <div class="p-3 bg-hcb-bg rounded-input border border-hcb-border">
                        <strong class="text-hcb-text block mb-1">EAG Unusual Volume Flag:</strong>
                        <span class="text-hcb-muted">Row 341 contains 8,260 size-20 blocks to EAG in August. Imported successfully with volume flag.</span>
                    </div>

                    <div class="p-3 bg-hcb-bg rounded-input border border-hcb-border">
                        <strong class="text-hcb-text block mb-1">Cement Text Comma Correction:</strong>
                        <span class="text-hcb-muted">27 Aug 2025 raw cell contained text "49,5" — cleaned and converted to 49.5 numeric.</span>
                    </div>

                    <div class="p-3 bg-hcb-bg rounded-input border border-hcb-border">
                        <strong class="text-hcb-text block mb-1">Stray Row Skipped:</strong>
                        <span class="text-hcb-muted">Row 408 (1 Oct row formatted inside September block) was cleanly skipped to prevent duplicate date collision.</span>
                    </div>
                </div>
            </x-hcb.card>
        </div>
    @else
        <x-hcb.card>
            <x-hcb.empty-state message="No import audit report found on disk." cta="Run Excel Import" ctaRoute="audit.import" />
        </x-hcb.card>
    @endif
</div>
