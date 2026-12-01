<?php

namespace App\Livewire\Reports;

use App\Services\BlockInventoryService;
use Livewire\Component;

class ReportsPage extends Component
{
    public string $activeTab = 'monthly'; // 'monthly', 'projects', 'demand'

    public ?string $projectMonthFilter = null;

    protected $queryString = [
        'activeTab' => ['except' => 'monthly'],
        'projectMonthFilter' => ['except' => null],
    ];

    public function setTab(string $tab): void
    {
        if (! in_array($tab, ['monthly', 'projects', 'demand'], true)) {
            return;
        }

        $this->activeTab = $tab;
    }

    public function render(BlockInventoryService $inventoryService)
    {
        $monthlyBreakdown = $inventoryService->getMonthlyBreakdown();
        $filter = ! empty($this->projectMonthFilter) ? trim($this->projectMonthFilter) : null;
        $projectDeliveries = $inventoryService->getDeliveriesByProject($filter);
        $demandVsDelivered = $inventoryService->getDemandVsDelivered();

        return view('livewire.reports.reports-page', [
            'monthlyBreakdown' => $monthlyBreakdown,
            'projectDeliveries' => $projectDeliveries,
            'demandVsDelivered' => $demandVsDelivered,
            'months' => $monthlyBreakdown,
        ])->layout('layouts.app', ['header' => 'Operational Reports & Analytics']);
    }
}
