<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ isset($title) ? $title . ' – ' : '' }}HCB Plant Tracker</title>

    {{-- Inter font --}}
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;600;700&display=swap" rel="stylesheet">

    <!-- Chart.js -->
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>

    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @livewireStyles
</head>
<body class="font-sans antialiased bg-hcb-bg text-hcb-text">

<div class="flex min-h-screen">
    {{-- Sidebar via Volt navigation component --}}
    <livewire:layout.navigation />

    {{-- Main Content Area --}}
    <div class="flex-1 flex flex-col lg:pl-sidebar min-w-0">

        {{-- Mobile Top Bar --}}
        <header class="sticky top-0 z-10 flex items-center justify-between bg-white border-b border-hcb-border px-4 py-3 lg:hidden">
            <div class="flex items-center gap-3">
                <button onclick="toggleSidebar()"
                        type="button"
                        class="p-2 rounded-input text-hcb-muted hover:bg-gray-100 hover:text-hcb-text transition">
                    <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16"/>
                    </svg>
                </button>
                <div class="flex items-center gap-2">
                    <span class="flex items-center justify-center w-7 h-7 rounded-lg bg-hcb-primary text-white font-bold text-xs select-none">
                        HCB
                    </span>
                    <span class="font-bold text-[14px] text-hcb-text">Plant Tracker</span>
                </div>
            </div>
        </header>

        {{-- Page Body --}}
        <main class="flex-1 px-4 sm:px-6 lg:px-8 py-7 max-w-[1400px] w-full mx-auto">
            {{ $slot }}
        </main>
    </div>
</div>

<script>
function toggleSidebar() {
    const sb = document.getElementById('hcb-sidebar');
    const ov = document.getElementById('hcb-overlay');
    if (sb) sb.classList.toggle('-translate-x-full');
    if (ov) ov.classList.toggle('hidden');
}
function closeSidebar() {
    const sb = document.getElementById('hcb-sidebar');
    const ov = document.getElementById('hcb-overlay');
    if (sb) sb.classList.add('-translate-x-full');
    if (ov) ov.classList.add('hidden');
}
document.addEventListener('livewire:navigate', closeSidebar);
</script>

@livewireScripts
@stack('scripts')
</body>
</html>
