<div>
    {{-- Header --}}
    <x-hcb.page-header title="Project Name Aliases &amp; Normalization" subtitle="Map spelling variants (e.g. MOJ Ph2, MOJ P2, MOJ-3) to one canonical project destination.">
        <x-slot name="actions">
            <x-hcb.btn-secondary wire:click="exportJson">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"/>
                </svg>
                Export Mappings JSON
            </x-hcb.btn-secondary>
        </x-slot>
    </x-hcb.page-header>

    @if(session('message'))
        <div class="mb-5 p-4 rounded-card bg-emerald-50 border border-emerald-300 text-emerald-800 text-[13px] flex items-center justify-between font-medium">
            <span>{{ session('message') }}</span>
            <button type="button" onclick="this.parentElement.remove()" class="text-emerald-700 hover:text-emerald-950 text-base">✕</button>
        </div>
    @endif

    @if(session('error'))
        <div class="mb-5 p-4 rounded-card bg-red-50 border border-red-300 text-red-800 text-[13px] flex items-center justify-between font-medium">
            <span>{{ session('error') }}</span>
            <button type="button" onclick="this.parentElement.remove()" class="text-red-700 hover:text-red-950 text-base">✕</button>
        </div>
    @endif

    {{-- Explanatory Banner --}}
    <div class="mb-6 p-4 rounded-card bg-teal-50/70 border border-teal-200 text-[13px] text-hcb-text space-y-1">
        <div class="font-bold flex items-center gap-2 text-hcb-primary">
            <svg class="w-4 h-4" fill="currentColor" viewBox="0 0 20 20">
                <path fill-rule="evenodd" d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zm-7-4a1 1 0 11-2 0 1 1 0 012 0zM9 9a1 1 0 000 2v3a1 1 0 001 1h1a1 1 0 100-2v-3a1 1 0 00-1-1H9z" clip-rule="evenodd"/>
            </svg>
            Import Normalization Rule:
        </div>
        <p class="leading-relaxed">
            The spreadsheet contained multiple project spelling variations (e.g. <em>MOJ Ph2</em>, <em>MOJ P2</em>, <em>MOJ-3</em>, <em>MOJ PH3</em>, <em>MOWSA</em> / <em>MOWAS</em>).
            To prevent accidental data merging, the system does not combine them automatically. Choose the canonical project below and click <strong>Apply Mapping</strong> to align delivery dispatches.
        </p>
    </div>

    {{-- Mappings Table Card --}}
    <x-hcb.card class="overflow-hidden p-0">
        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse text-[13px]">
                <thead>
                    <tr class="border-b border-hcb-border bg-gray-50/80 text-[11px] font-semibold uppercase tracking-wider text-hcb-muted">
                        <th class="py-3.5 px-5">Raw Name in Spreadsheet</th>
                        <th class="py-3.5 px-4 text-center">Deliveries</th>
                        <th class="py-3.5 px-5">Canonical Project Destination</th>
                        <th class="py-3.5 px-5 text-right">Action</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-hcb-border">
                    @forelse($rows as $row)
                        <tr class="hover:bg-gray-50/50">
                            {{-- Raw Name --}}
                            <td class="py-3.5 px-5 font-bold text-hcb-text">
                                <span class="font-mono text-[13px] bg-gray-100 px-2 py-0.5 rounded text-hcb-text">{{ $row['name'] }}</span>
                            </td>

                            {{-- Count --}}
                            <td class="py-3.5 px-4 text-center tabular-nums text-hcb-muted font-medium">
                                {{ number_format($row['count']) }} rows
                            </td>

                            {{-- Dropdown for Target Canonical Project --}}
                            {{--
                                We key wire:model by md5($rawName) so project names
                                containing spaces, dashes, or dots don't break Livewire's
                                dot-notation path parser.
                            --}}
                            <td class="py-3.5 px-5">
                                <select wire:model.live="mappings.{{ $row['key'] }}"
                                        class="hcb-select py-1.5 text-[13px] max-w-sm">
                                    <option value="">— Select Canonical Project —</option>
                                    @foreach($canonicalProjects as $target)
                                        <option value="{{ $target->id }}">{{ $target->name }}</option>
                                    @endforeach
                                </select>
                            </td>

                            {{-- Action --}}
                            <td class="py-3.5 px-5 text-right whitespace-nowrap">
                                <x-hcb.btn-primary wire:click="saveMapping('{{ $row['key'] }}')" size="sm">
                                    Apply Mapping
                                </x-hcb.btn-primary>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="4" class="py-8 text-center text-hcb-muted">No project names loaded.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </x-hcb.card>
</div>
