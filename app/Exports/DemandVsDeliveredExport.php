<?php

namespace App\Exports;

use App\Services\BlockInventoryService;
use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithHeadings;

class DemandVsDeliveredExport implements FromArray, ShouldAutoSize, WithHeadings
{
    protected BlockInventoryService $service;

    public function __construct()
    {
        $this->service = app(BlockInventoryService::class);
    }

    public function headings(): array
    {
        return [
            'Project Name',
            'Demand Size 10',
            'Demand Size 15',
            'Demand Size 20',
            'Total Demand',
            'Delivered Size 10',
            'Delivered Size 15',
            'Delivered Size 20',
            'Total Delivered',
            'Variance / Remaining Size 10',
            'Variance / Remaining Size 15',
            'Variance / Remaining Size 20',
            'Total Variance / Remaining',
            '% Fulfilled',
        ];
    }

    public function array(): array
    {
        $data = $this->service->getDemandVsDelivered();
        $rows = [];

        foreach ($data as $item) {
            $rows[] = [
                $item['project_name'],
                $item['demands'][10],
                $item['demands'][15],
                $item['demands'][20],
                $item['demands']['total'],
                $item['delivered'][10],
                $item['delivered'][15],
                $item['delivered'][20],
                $item['delivered']['total'],
                $item['remaining_demand'][10],
                $item['remaining_demand'][15],
                $item['remaining_demand'][20],
                $item['remaining_demand']['total'],
                $item['percent_fulfilled'] !== null ? $item['percent_fulfilled'].'%' : 'N/A',
            ];
        }

        return $rows;
    }
}
