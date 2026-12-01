<?php

use App\Livewire\Actions\Logout;
use Livewire\Volt\Component;

new class extends Component
{
    /**
     * Log the current user out of the application.
     */
    public function logout(Logout $logout): void
    {
        $logout();

        $this->redirect('/', navigate: true);
    }
}; ?>

<div>
    {{-- ── 220px Left Sidebar ─────────────────────────────────── --}}
    <aside id="hcb-sidebar"
           class="fixed inset-y-0 left-0 z-30 flex flex-col w-sidebar bg-hcb-sidebar
                  transition-transform duration-200 lg:translate-x-0 -translate-x-full"
           aria-label="Sidebar">

        {{-- Logo --}}
        <div class="flex items-center gap-3 px-5 py-5 border-b border-white/10">
            <span class="flex items-center justify-center w-9 h-9 rounded-lg bg-hcb-primary text-white font-bold text-base select-none shrink-0">
                HCB
            </span>
            <div>
                <span class="text-white font-bold text-[15px] leading-tight block">
                    Plant Tracker
                </span>
                <span class="text-[11px] text-hcb-sidebar-link/70 block leading-none">
                    Production & Dispatch
                </span>
            </div>
        </div>

        {{-- Nav Links --}}
        <nav class="flex-1 overflow-y-auto py-4 px-3 space-y-1">
            @php
                $navItems = [
                    [
                        'route' => 'dashboard',
                        'match' => 'dashboard',
                        'label' => 'Dashboard',
                        'icon' => '<path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.75" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6"/>'
                    ],
                    [
                        'route' => 'production.index',
                        'match' => 'production.*',
                        'label' => 'Production',
                        'icon' => '<path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.75" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2"/>'
                    ],
                    [
                        'route' => 'deliveries.index',
                        'match' => 'deliveries.*',
                        'label' => 'Deliveries',
                        'icon' => '<path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.75" d="M13 16V6a1 1 0 00-1-1H4a1 1 0 00-1 1v10a1 1 0 001 1h1m8-1a1 1 0 01-1 1H9m4-1V8a1 1 0 011-1h2.586a1 1 0 01.707.293l3.414 3.414a1 1 0 01.293.707V16a1 1 0 01-1 1h-1m-6-1a1 1 0 001 1h1M5 17a2 2 0 104 0m-4 0a2 2 0 114 0m6 0a2 2 0 104 0m-4 0a2 2 0 114 0"/>'
                    ],
                    [
                        'route' => 'stock.index',
                        'match' => 'stock.*',
                        'label' => 'Stock',
                        'icon' => '<path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.75" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4"/>'
                    ],
                    [
                        'route' => 'projects.mapping',
                        'match' => 'projects.*',
                        'label' => 'Projects',
                        'icon' => '<path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.75" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4"/>'
                    ],
                    [
                        'route' => 'reports.index',
                        'match' => 'reports.*',
                        'label' => 'Reports',
                        'icon' => '<path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.75" d="M9 17v-2m3 2v-4m3 4v-6m2 10H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>'
                    ],
                    [
                        'route' => 'audit.import',
                        'match' => 'audit.*',
                        'label' => 'Import Audit',
                        'icon' => '<path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.75" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/>'
                    ],
                ];
            @endphp

            @foreach($navItems as $item)
                @php $active = request()->routeIs($item['match']); @endphp
                <a href="{{ route($item['route']) }}"
                   wire:navigate
                   class="flex items-center gap-3 px-3.5 py-2.5 rounded-lg text-[13.5px] font-medium transition-colors
                          {{ $active
                             ? 'bg-hcb-sidebar-active text-white font-semibold'
                             : 'text-hcb-sidebar-link hover:bg-white/10 hover:text-white' }}">
                    <svg class="w-[18px] h-[18px] shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        {!! $item['icon'] !!}
                    </svg>
                    {{ $item['label'] }}
                </a>
            @endforeach
        </nav>

        {{-- User Footer with Profile & Logout --}}
        <div class="shrink-0 border-t border-white/10 px-4 py-4">
            <div class="flex items-center gap-3">
                <a href="{{ route('profile') }}" wire:navigate class="flex items-center gap-2.5 min-w-0 flex-1 group">
                    <span class="flex items-center justify-center w-8 h-8 rounded-full bg-hcb-primary text-white text-xs font-bold uppercase shrink-0">
                        {{ substr(auth()->user()->name ?? 'U', 0, 1) }}
                    </span>
                    <div class="min-w-0 flex-1">
                        <div class="text-[13px] font-semibold text-white truncate group-hover:text-teal-200 transition">
                            {{ auth()->user()->name ?? '' }}
                        </div>
                        <div class="text-[11px] text-hcb-sidebar-link truncate">
                            {{ auth()->user()->email ?? '' }}
                        </div>
                    </div>
                </a>

                {{-- Volt Logout Action --}}
                <button wire:click="logout"
                        type="button"
                        class="p-1.5 text-hcb-sidebar-link hover:text-white hover:bg-white/10 rounded transition-colors"
                        title="Log out">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                              d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1"/>
                    </svg>
                </button>
            </div>
        </div>
    </aside>

    {{-- ── Overlay (Mobile) ───────────────────────── --}}
    <div id="hcb-overlay"
         class="fixed inset-0 z-20 bg-black/50 hidden lg:hidden"
         onclick="closeSidebar()">
    </div>
</div>
