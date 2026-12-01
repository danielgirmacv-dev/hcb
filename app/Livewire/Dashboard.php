<?php

namespace App\Livewire;

use App\Models\Delivery;
use App\Models\ProductionEntry;
use App\Services\BlockInventoryService;
use Carbon\Carbon;
use Livewire\Component;

class Dashboard extends Component
{
    public string $selectedMonth = '';

    public function mount(BlockInventoryService $inventoryService): void
    {
        // Default to latest month with data or current month
        $breakdown = $inventoryService->getMonthlyBreakdown();
        $this->selectedMonth = $breakdown->last()['month'] ?? now()->format('Y-m');
    }

    public function render(BlockInventoryService $inventoryService)
    {
        $monthlyBreakdown = $inventoryService->getMonthlyBreakdown();

        // Guard against a tampered/invalid selectedMonth so Carbon::parse never throws.
        if (preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $this->selectedMonth) !== 1) {
            $this->selectedMonth = $monthlyBreakdown->last()['month'] ?? now()->format('Y-m');
        }

        $monthData = $monthlyBreakdown->firstWhere('month', $this->selectedMonth) ?? [
            'month' => $this->selectedMonth,
            'label' => Carbon::parse($this->selectedMonth.'-01')->format('F Y'),
            'made' => $inventoryService->getTotalMadePerSize($this->selectedMonth),
            'delivered' => $inventoryService->getTotalDeliveredPerSize($this->selectedMonth),
            'cement_used' => $inventoryService->getCementUsed($this->selectedMonth),
        ];

        $allTimeBalance = $inventoryService->getRemainingBalancePerSize();
        $allTimeMade = $inventoryService->getTotalMadePerSize(null);
        $allTimeDelivered = $inventoryService->getTotalDeliveredPerSize(null);

        $latestProduction = ProductionEntry::with(['productionLines.blockSize', 'creator'])
            ->orderByDesc('production_date')
            ->limit(7)
            ->get();

        $latestDeliveries = Delivery::with(['deliveryLines.blockSize', 'project', 'creator'])
            ->orderByRaw('CASE WHEN delivery_date IS NULL THEN 1 ELSE 0 END')
            ->orderByDesc('delivery_date')
            ->orderByDesc('id')
            ->limit(7)
            ->get();

        return view('livewire.dashboard', [
            'monthlyBreakdown' => $monthlyBreakdown,
            'monthData' => $monthData,
            'allTimeBalance' => $allTimeBalance,
            'allTimeMade' => $allTimeMade,
            'allTimeDelivered' => $allTimeDelivered,
            'latestProduction' => $latestProduction,
            'latestDeliveries' => $latestDeliveries,
        ])->layout('layouts.app', ['header' => 'Dashboard']);
    }
}
