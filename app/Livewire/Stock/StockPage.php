<?php

namespace App\Livewire\Stock;

use App\Services\BlockInventoryService;
use Livewire\Component;

class StockPage extends Component
{
    public ?string $selectedMonth = null;

    public function render(BlockInventoryService $inventoryService)
    {
        $breakdown = $inventoryService->getMonthlyBreakdown();
        $summary = $inventoryService->getStockSummary($this->selectedMonth);

        return view('livewire.stock.stock-page', [
            'summary' => $summary,
            'months' => $breakdown,
        ])->layout('layouts.app', ['header' => 'Stock & Inventory Balance']);
    }
}
