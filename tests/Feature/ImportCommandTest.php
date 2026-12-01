<?php

use App\Models\Delivery;
use App\Models\ProductionEntry;
use App\Models\Project;
use App\Models\ProjectDemand;
use App\Services\BlockInventoryService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\File;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->filePath = base_path('Total_production_report_for_HCB__7.xlsx');
});

it('verifies dry-run does not write to the database', function () {
    Artisan::call('app:import-excel', [
        'file' => $this->filePath,
        '--dry-run' => true,
    ]);

    expect(ProductionEntry::count())->toBe(0)
        ->and(Delivery::count())->toBe(0);
});

it('imports raw spreadsheet data and satisfies all acceptance checks', function () {
    $exitCode = Artisan::call('app:import-excel', [
        'file' => $this->filePath,
        '--force' => true,
    ]);

    expect($exitCode)->toBe(0);

    $service = new BlockInventoryService;

    // 1. Total blocks made
    $made = $service->getTotalMadePerSize();
    expect($made[10])->toBe(33350)
        ->and($made[15])->toBe(62458)
        ->and($made[20])->toBe(109585)
        ->and($made['total'])->toBe(205393);

    // 2. Total blocks delivered
    $delivered = $service->getTotalDeliveredPerSize();
    expect($delivered[10])->toBe(23407)
        ->and($delivered[15])->toBe(52476)
        ->and($delivered[20])->toBe(101382)
        ->and($delivered['total'])->toBe(177265);

    // 3. Remaining balance per size
    $remaining = $service->getRemainingBalancePerSize();
    expect($remaining[10])->toBe(9943)
        ->and($remaining[15])->toBe(9982)
        ->and($remaining[20])->toBe(8203)
        ->and($remaining['total'])->toBe(28128);

    // 4. Production days: 175 days had production > 0 out of 304 calendar days
    $calendarDays = ProductionEntry::count();
    $daysWithProduction = ProductionEntry::whereHas('productionLines', function ($q) {
        $q->where('quantity', '>', 0);
    })->count();

    expect($calendarDays)->toBe(304)
        ->and($daysWithProduction)->toBe(175);

    // 5. January production dates adjusted to 2025 (no dates in 2024-01)
    $jan2024Count = ProductionEntry::whereDate('production_date', '>=', '2024-01-01')
        ->whereDate('production_date', '<=', '2024-01-31')
        ->count();
    $jan2025Count = ProductionEntry::whereDate('production_date', '>=', '2025-01-01')
        ->whereDate('production_date', '<=', '2025-01-31')
        ->count();

    expect($jan2024Count)->toBe(0)
        ->and($jan2025Count)->toBe(31);

    // 6. Cement on 27 Aug 2025 cleaned from "49,5" to 49.5
    $aug27 = ProductionEntry::whereDate('production_date', '2025-08-27')->first();
    expect($aug27)->not->toBeNull()
        ->and((float) $aug27->cement_used)->toBe(49.5);

    // 7. Stray 1 October row inside September block skipped (no entry on 2025-10-01)
    $oct1 = ProductionEntry::whereDate('production_date', '2025-10-01')->first();
    expect($oct1)->toBeNull();

    // 8. EAG Demand imported from Sheet1 (size 10 = 6,487, size 15 = 0, size 20 = 229,235)
    $eagProject = Project::where('name', 'EAG')->first();
    expect($eagProject)->not->toBeNull();

    $demands = ProjectDemand::where('project_id', $eagProject->id)->with('blockSize')->get();
    $d10 = $demands->first(fn ($d) => $d->blockSize->size === 10);
    $d15 = $demands->first(fn ($d) => $d->blockSize->size === 15);
    $d20 = $demands->first(fn ($d) => $d->blockSize->size === 20);

    expect($d10?->quantity)->toBe(6487)
        ->and($d15?->quantity)->toBe(0)
        ->and($d20?->quantity)->toBe(229235)
        ->and($d10?->period_start)->toBeNull()
        ->and($d10?->period_end)->toBeNull();

    // 9. Check import report file generated
    $reportJson = storage_path('app/import_report.json');
    expect(File::exists($reportJson))->toBeTrue();

    $report = json_decode(File::get($reportJson), true);
    expect(count($report['undated_deliveries']))->toBe(101)
        ->and(count($report['january_dates_adjusted']))->toBe(31)
        ->and(count($report['cement_cleaned']))->toBe(1)
        ->and(count($report['unusual_deliveries']))->toBe(1)
        ->and($report['unusual_deliveries'][0]['size_20'])->toBe(8260);
});
