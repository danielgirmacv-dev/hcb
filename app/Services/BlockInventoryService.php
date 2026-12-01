<?php

namespace App\Services;

use App\Models\BlockSize;
use App\Models\Delivery;
use App\Models\DeliveryLine;
use App\Models\ProductionEntry;
use App\Models\ProductionLine;
use App\Models\Project;
use App\Models\ProjectDemand;
use Carbon\Carbon;
use Illuminate\Database\Query\Expression;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class BlockInventoryService
{
    /**
     * Get block size map [size => id] and [id => size].
     */
    public function getSizes(): Collection
    {
        return BlockSize::orderBy('size')->get();
    }

    /**
     * Normalise a "Y-m" month filter. Invalid input is treated as "all time"
     * so a malformed query string can never break a page or export.
     */
    private function normalizeMonth(?string $month): ?string
    {
        $month = $month !== null ? trim($month) : null;

        if ($month === null || $month === '') {
            return null;
        }

        return preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $month) === 1 ? $month : null;
    }

    /**
     * Total blocks made per size.
     * If $month is provided (format 'Y-m'), filter by that month; otherwise all time.
     */
    public function getTotalMadePerSize(?string $month = null): array
    {
        $month = $this->normalizeMonth($month);

        $query = ProductionLine::query()
            ->join('block_sizes', 'production_lines.block_size_id', '=', 'block_sizes.id')
            ->join('production_entries', 'production_lines.production_entry_id', '=', 'production_entries.id');

        if ($month) {
            $start = Carbon::parse($month.'-01')->startOfMonth()->startOfDay()->format('Y-m-d H:i:s');
            $end = Carbon::parse($month.'-01')->endOfMonth()->endOfDay()->format('Y-m-d H:i:s');
            $query->whereBetween('production_entries.production_date', [$start, $end]);
        }

        $results = $query
            ->select('block_sizes.size', DB::raw('SUM(production_lines.quantity) as total_qty'))
            ->groupBy('block_sizes.size')
            ->pluck('total_qty', 'size')
            ->toArray();

        return [
            10 => (int) ($results[10] ?? 0),
            15 => (int) ($results[15] ?? 0),
            20 => (int) ($results[20] ?? 0),
            'total' => (int) array_sum($results),
        ];
    }

    /**
     * Total blocks delivered per size.
     * If $month is provided, filter by delivery_date (or all time).
     */
    public function getTotalDeliveredPerSize(?string $month = null): array
    {
        $month = $this->normalizeMonth($month);

        $query = DeliveryLine::query()
            ->join('block_sizes', 'delivery_lines.block_size_id', '=', 'block_sizes.id')
            ->join('deliveries', 'delivery_lines.delivery_id', '=', 'deliveries.id');

        if ($month) {
            $start = Carbon::parse($month.'-01')->startOfMonth()->startOfDay()->format('Y-m-d H:i:s');
            $end = Carbon::parse($month.'-01')->endOfMonth()->endOfDay()->format('Y-m-d H:i:s');
            $query->whereBetween('deliveries.delivery_date', [$start, $end]);
        }

        $results = $query
            ->select('block_sizes.size', DB::raw('SUM(delivery_lines.quantity) as total_qty'))
            ->groupBy('block_sizes.size')
            ->pluck('total_qty', 'size')
            ->toArray();

        return [
            10 => (int) ($results[10] ?? 0),
            15 => (int) ($results[15] ?? 0),
            20 => (int) ($results[20] ?? 0),
            'total' => (int) array_sum($results),
        ];
    }

    /**
     * Remaining balance per size = total made minus total delivered.
     * MUST always include every month (overall total).
     */
    public function getRemainingBalancePerSize(): array
    {
        $made = $this->getTotalMadePerSize(null);
        $delivered = $this->getTotalDeliveredPerSize(null);

        return [
            10 => $made[10] - $delivered[10],
            15 => $made[15] - $delivered[15],
            20 => $made[20] - $delivered[20],
            'total' => $made['total'] - $delivered['total'],
        ];
    }

    /**
     * Stock page summary:
     * Made in month, delivered in month, and remaining balance (all-time).
     */
    public function getStockSummary(?string $month = null): array
    {
        return [
            'month' => $month,
            'made' => $this->getTotalMadePerSize($month),
            'delivered' => $this->getTotalDeliveredPerSize($month),
            'balance' => $this->getRemainingBalancePerSize(),
            'cement_used' => $this->getCementUsed($month),
        ];
    }

    /**
     * Total cement used (in month or all time).
     */
    public function getCementUsed(?string $month = null): float
    {
        $month = $this->normalizeMonth($month);

        $query = ProductionEntry::query();

        if ($month) {
            $start = Carbon::parse($month.'-01')->startOfMonth()->startOfDay()->format('Y-m-d H:i:s');
            $end = Carbon::parse($month.'-01')->endOfMonth()->endOfDay()->format('Y-m-d H:i:s');
            $query->whereBetween('production_date', [$start, $end]);
        }

        return (float) $query->sum('cement_used');
    }

    /**
     * SQL expression to format a datetime column as 'YYYY-MM'.
     * Uses DATE_FORMAT on MySQL/MariaDB, strftime on SQLite (for tests).
     */
    private function yearMonthExpr(string $column): Expression
    {
        $driver = DB::connection()->getDriverName();

        if ($driver === 'sqlite') {
            return DB::raw("strftime('%Y-%m', {$column}) as ym");
        }

        // MySQL / MariaDB
        return DB::raw("DATE_FORMAT({$column}, '%Y-%m') as ym");
    }

    /**
     * Monthly made-vs-delivered breakdown for reports and charts.
     */
    public function getMonthlyBreakdown(): Collection
    {
        // Get all distinct months from production and delivery
        $prodMonths = ProductionEntry::query()
            ->select($this->yearMonthExpr('production_date'))
            ->whereNotNull('production_date')
            ->distinct()
            ->pluck('ym');

        $delivMonths = Delivery::query()
            ->select($this->yearMonthExpr('delivery_date'))
            ->whereNotNull('delivery_date')
            ->distinct()
            ->pluck('ym');

        $allMonths = $prodMonths->merge($delivMonths)
            ->filter()
            ->unique()
            ->sort()
            ->values();

        $runningCumulativeMade = [10 => 0, 15 => 0, 20 => 0, 'total' => 0];
        $runningCumulativeDelivered = [10 => 0, 15 => 0, 20 => 0, 'total' => 0];

        $breakdown = collect();

        foreach ($allMonths as $ym) {
            $made = $this->getTotalMadePerSize($ym);
            $delivered = $this->getTotalDeliveredPerSize($ym);
            $cement = $this->getCementUsed($ym);

            foreach ([10, 15, 20, 'total'] as $key) {
                $runningCumulativeMade[$key] += $made[$key];
                $runningCumulativeDelivered[$key] += $delivered[$key];
            }

            $cumulativeBalance = [
                10 => $runningCumulativeMade[10] - $runningCumulativeDelivered[10],
                15 => $runningCumulativeMade[15] - $runningCumulativeDelivered[15],
                20 => $runningCumulativeMade[20] - $runningCumulativeDelivered[20],
                'total' => $runningCumulativeMade['total'] - $runningCumulativeDelivered['total'],
            ];

            $dateObj = Carbon::parse($ym.'-01');

            $breakdown->push([
                'month' => $ym,
                'label' => $dateObj->format('F Y'),
                'short_label' => $dateObj->format('M Y'),
                'made' => $made,
                'delivered' => $delivered,
                'cement_used' => $cement,
                'cumulative_made' => $runningCumulativeMade,
                'cumulative_delivered' => $runningCumulativeDelivered,
                'balance' => $cumulativeBalance,
            ]);
        }

        return $breakdown;
    }

    /**
     * Deliveries grouped by project.
     */
    public function getDeliveriesByProject(?string $month = null): Collection
    {
        $month = $this->normalizeMonth($month);
        $projects = Project::orderBy('name')->get();

        $query = DeliveryLine::query()
            ->join('block_sizes', 'delivery_lines.block_size_id', '=', 'block_sizes.id')
            ->join('deliveries', 'delivery_lines.delivery_id', '=', 'deliveries.id');

        if ($month) {
            $start = Carbon::parse($month.'-01')->startOfMonth()->startOfDay()->format('Y-m-d H:i:s');
            $end = Carbon::parse($month.'-01')->endOfMonth()->endOfDay()->format('Y-m-d H:i:s');
            $query->whereBetween('deliveries.delivery_date', [$start, $end]);
        }

        $lineData = $query
            ->select(
                'deliveries.project_id',
                'block_sizes.size',
                DB::raw('SUM(delivery_lines.quantity) as total_qty'),
                DB::raw('COUNT(DISTINCT deliveries.id) as trips_count')
            )
            ->groupBy('deliveries.project_id', 'block_sizes.size')
            ->get();

        $tripsQuery = Delivery::query();
        if ($month) {
            $start = Carbon::parse($month.'-01')->startOfMonth()->startOfDay()->format('Y-m-d H:i:s');
            $end = Carbon::parse($month.'-01')->endOfMonth()->endOfDay()->format('Y-m-d H:i:s');
            $tripsQuery->whereBetween('delivery_date', [$start, $end]);
        }
        $tripsPerProject = $tripsQuery
            ->select('project_id', DB::raw('COUNT(*) as total_trips'))
            ->groupBy('project_id')
            ->pluck('total_trips', 'project_id');

        $result = collect();

        foreach ($projects as $project) {
            $pLines = $lineData->where('project_id', $project->id);
            $qty10 = (int) ($pLines->firstWhere('size', 10)?->total_qty ?? 0);
            $qty15 = (int) ($pLines->firstWhere('size', 15)?->total_qty ?? 0);
            $qty20 = (int) ($pLines->firstWhere('size', 20)?->total_qty ?? 0);
            $totalQty = $qty10 + $qty15 + $qty20;
            $trips = (int) ($tripsPerProject[$project->id] ?? 0);

            if ($totalQty > 0 || $trips > 0) {
                $result->push([
                    'project_id' => $project->id,
                    'project_name' => $project->name,
                    'size_10' => $qty10,
                    'size_15' => $qty15,
                    'size_20' => $qty20,
                    'sizes' => [
                        10 => $qty10,
                        15 => $qty15,
                        20 => $qty20,
                        'total' => $totalQty,
                    ],
                    'total' => $totalQty,
                    'trips' => $trips,
                    'deliveries_count' => $trips,
                ]);
            }
        }

        // Also check if any deliveries have null project_id
        $unassignedLines = $lineData->whereNull('project_id');
        $unassignedTrips = (int) ($tripsPerProject[''] ?? $tripsPerProject[null] ?? 0);
        $un10 = (int) ($unassignedLines->firstWhere('size', 10)?->total_qty ?? 0);
        $un15 = (int) ($unassignedLines->firstWhere('size', 15)?->total_qty ?? 0);
        $un20 = (int) ($unassignedLines->firstWhere('size', 20)?->total_qty ?? 0);
        if ($un10 + $un15 + $un20 > 0 || $unassignedTrips > 0) {
            $result->push([
                'project_id' => null,
                'project_name' => 'Unassigned / Needs Review',
                'size_10' => $un10,
                'size_15' => $un15,
                'size_20' => $un20,
                'sizes' => [
                    10 => $un10,
                    15 => $un15,
                    20 => $un20,
                    'total' => $un10 + $un15 + $un20,
                ],
                'total' => $un10 + $un15 + $un20,
                'trips' => $unassignedTrips,
                'deliveries_count' => $unassignedTrips,
            ]);
        }

        return $result->sortByDesc('total')->values();
    }

    /**
     * Demand vs Delivered comparison per project and size.
     */
    public function getDemandVsDelivered(): Collection
    {
        $projects = Project::orderBy('name')->get();
        $demands = ProjectDemand::with('blockSize', 'project')->get();
        $allDelivered = $this->getDeliveriesByProject(null);

        $results = collect();

        foreach ($projects as $project) {
            $pDemands = $demands->where('project_id', $project->id);
            $pDeliv = $allDelivered->firstWhere('project_id', $project->id);

            $d10 = (int) ($pDemands->first(fn ($d) => $d->blockSize?->size === 10)?->quantity ?? 0);
            $d15 = (int) ($pDemands->first(fn ($d) => $d->blockSize?->size === 15)?->quantity ?? 0);
            $d20 = (int) ($pDemands->first(fn ($d) => $d->blockSize?->size === 20)?->quantity ?? 0);
            $dTotal = $d10 + $d15 + $d20;

            $del10 = (int) ($pDeliv['size_10'] ?? 0);
            $del15 = (int) ($pDeliv['size_15'] ?? 0);
            $del20 = (int) ($pDeliv['size_20'] ?? 0);
            $delTotal = (int) ($pDeliv['total'] ?? 0);

            // If project has demands or deliveries
            if ($dTotal > 0 || $delTotal > 0) {
                $rem10 = $d10 - $del10;
                $rem15 = $d15 - $del15;
                $rem20 = $d20 - $del20;
                $remTotal = $dTotal - $delTotal;

                $pct = $dTotal > 0 ? round(($delTotal / $dTotal) * 100, 1) : null;

                $results->push([
                    'project_id' => $project->id,
                    'project_name' => $project->name,
                    'demands' => [
                        10 => $d10,
                        15 => $d15,
                        20 => $d20,
                        'total' => $dTotal,
                    ],
                    'delivered' => [
                        10 => $del10,
                        15 => $del15,
                        20 => $del20,
                        'total' => $delTotal,
                    ],
                    'remaining_demand' => [
                        10 => $rem10,
                        15 => $rem15,
                        20 => $rem20,
                        'total' => $remTotal,
                    ],
                    'percent_fulfilled' => $pct,
                ]);
            }
        }

        return $results->sortByDesc(fn ($r) => $r['demands']['total'] + $r['delivered']['total'])->values();
    }
}
