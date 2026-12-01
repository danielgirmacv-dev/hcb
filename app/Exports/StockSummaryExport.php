<?php

namespace App\Exports;

use App\Services\BlockInventoryService;
use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithHeadings;

class StockSummaryExport implements FromArray, WithHeadings, ShouldAutoSize
{
    protected ?string $month;
    protected BlockInventoryService $service;

    public function __construct(?string $month = null)
    {
        $this->month = $month;
        $this->service = app(BlockInventoryService::class);
    }

    public function headings(): array
    {
        return [
            'Block Size',
            'Produced in Period',
            'Delivered in Period',
            'Current Remaining Stock (All-Time Balance)',
        ];
    }

    public function array(): array
    {
        $summary = $this->service->getStockSummary($this->month);
        $made = $summary['made'];
        $deliv = $summary['delivered'];
        $bal = $summary['balance'];

        return [
            [
                'Size 10 (TBD specification)',
                $made[10],
                $deliv[10],
                $bal[10],
            ],
            [
                'Size 15 (TBD specification)',
                $made[15],
                $deliv[15],
                $bal[15],
            ],
            [
                'Size 20 (TBD specification)',
                $made[20],
                $deliv[20],
                $bal[20],
            ],
            [
                'Total Blocks',
                $made['total'],
                $deliv['total'],
                $bal['total'],
            ],
        ];
    }
}
    