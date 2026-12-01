<?php

namespace App\Http\Controllers;

use App\Exports\DemandVsDeliveredExport;
use App\Exports\MonthlySummaryExport;
use App\Exports\ProjectDeliveriesExport;
use App\Exports\StockSummaryExport;
use Illuminate\Http\Request;
use Maatwebsite\Excel\Facades\Excel;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class ExportController extends Controller
{
    public function monthlySummary(): BinaryFileResponse
    {
        return Excel::download(new MonthlySummaryExport, 'monthly_production_delivery_summary.xlsx');
    }

    public function projectDeliveries(Request $request): BinaryFileResponse
    {
        $month = $this->month($request);
        $fileName = $month ? "deliveries_by_project_{$month}.xlsx" : 'deliveries_by_project_all_time.xlsx';

        return Excel::download(new ProjectDeliveriesExport($month), $fileName);
    }

    public function demandVsDelivered(): BinaryFileResponse
    {
        return Excel::download(new DemandVsDeliveredExport, 'demand_vs_delivered_report.xlsx');
    }

    public function stockSummary(Request $request): BinaryFileResponse
    {
        $month = $this->month($request);
        $fileName = $month ? "stock_summary_{$month}.xlsx" : 'stock_summary_all_time.xlsx';

        return Excel::download(new StockSummaryExport($month), $fileName);
    }

    /**
     * Read the optional "month" query string, returning only a valid "Y-m"
     * value (or null for all time) so malformed input can never break an export.
     */
    private function month(Request $request): ?string
    {
        $month = $request->query('month');
        $month = is_string($month) ? trim($month) : null;

        return $month !== null && preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $month) === 1
            ? $month
            : null;
    }
}
