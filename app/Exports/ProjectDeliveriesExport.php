<?php

namespace App\Exports;

use App\Services\BlockInventoryService;
use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithHeadings;

class ProjectDeliveriesExport implements FromArray, ShouldAutoSize, WithHeadings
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
            'Project Name (TBD abbreviation)',
            'Delivered Size 10',
            'Delivered Size 15',
            'Delivered Size 20',
            'Total Blocks Delivered',
            'Total Delivery Trips',
        ];
    }

    public function array(): array
    {
        $data = $this->service->getDeliveriesByProject($this->month);
        $rows = [];

        foreach ($data as $item) {
            $rows[] = [
                $item['project_name'],
                $item['size_10'],
                $item['size_15'],
                $item['size_20'],
                $item['total'],
                $item['trips'],
            ];
        }

        return $rows;
    }
}
