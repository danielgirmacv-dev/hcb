<?php

namespace App\Exports;

use App\Services\BlockInventoryService;
use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithHeadings;

class MonthlySummaryExport implements FromArray, ShouldAutoSize, WithHeadings
{
    protected BlockInventoryService $service;

    public function __construct()
    {
        $this->service = app(BlockInventoryService::class);
    }

    public function headings(): array
    {
        return [
            'Month',
            'Made Size 10',
            'Made Size 15',
            'Made Size 20',
            'Total Made',
            'Delivered Size 10',
            'Delivered Size 15',
            'Delivered Size 20',
            'Total Delivered',
            'Cement Used (TBD unit)',
            'Cumulative Balance Size 10',
            'Cumulative Balance Size 15',
            'Cumulative Balance Size 20',
            'Total Cumulative Balance',
        ];
    }

    public function array(): array
    {
        $data = $this->service->getMonthlyBreakdown();
        $rows = [];

        foreach ($data as $item) {
            $rows[] = [
                $item['label'],
                $item['made'][10],
                $item['made'][15],
                $item['made'][20],
                $item['made']['total'],
                $item['delivered'][10],
                $item['delivered'][15],
                $item['delivered'][20],
                $item['delivered']['total'],
                $item['cement_used'],
                $item['balance'][10],
                $item['balance'][15],
                $item['balance'][20],
                $item['balance']['total'],
            ];
        }

        return $rows;
    }
}
