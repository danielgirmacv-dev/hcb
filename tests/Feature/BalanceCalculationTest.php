<?php

use App\Models\BlockSize;
use App\Models\Delivery;
use App\Models\DeliveryLine;
use App\Models\ProductionEntry;
use App\Models\ProductionLine;
use App\Models\Project;
use App\Services\BlockInventoryService;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->sizes = [];
    foreach ([10, 15, 20] as $s) {
        $this->sizes[$s] = BlockSize::firstOrCreate(['size' => $s]);
    }
    $this->project = Project::firstOrCreate(['name' => 'Test Project']);
    $this->service = new BlockInventoryService;
});

it('calculates remaining balance across every month even when filtered by a specific month', function () {
    // Dec 2024
    $p1 = ProductionEntry::create(['production_date' => '2024-12-15', 'cement_used' => 10, 'manpower' => 5]);
    ProductionLine::create(['production_entry_id' => $p1->id, 'block_size_id' => $this->sizes[10]->id, 'quantity' => 1000]);
    ProductionLine::create(['production_entry_id' => $p1->id, 'block_size_id' => $this->sizes[15]->id, 'quantity' => 1500]);
    ProductionLine::create(['production_entry_id' => $p1->id, 'block_size_id' => $this->sizes[20]->id, 'quantity' => 2000]);

    $d1 = Delivery::create(['delivery_date' => '2024-12-20', 'project_id' => $this->project->id]);
    DeliveryLine::create(['delivery_id' => $d1->id, 'block_size_id' => $this->sizes[10]->id, 'quantity' => 300]);
    DeliveryLine::create(['delivery_id' => $d1->id, 'block_size_id' => $this->sizes[15]->id, 'quantity' => 400]);
    DeliveryLine::create(['delivery_id' => $d1->id, 'block_size_id' => $this->sizes[20]->id, 'quantity' => 500]);

    // Jan 2025
    $p2 = ProductionEntry::create(['production_date' => '2025-01-10', 'cement_used' => 12, 'manpower' => 6]);
    ProductionLine::create(['production_entry_id' => $p2->id, 'block_size_id' => $this->sizes[10]->id, 'quantity' => 800]);
    ProductionLine::create(['production_entry_id' => $p2->id, 'block_size_id' => $this->sizes[15]->id, 'quantity' => 900]);
    ProductionLine::create(['production_entry_id' => $p2->id, 'block_size_id' => $this->sizes[20]->id, 'quantity' => 1000]);

    $d2 = Delivery::create(['delivery_date' => '2025-01-25', 'project_id' => $this->project->id]);
    DeliveryLine::create(['delivery_id' => $d2->id, 'block_size_id' => $this->sizes[10]->id, 'quantity' => 500]);
    DeliveryLine::create(['delivery_id' => $d2->id, 'block_size_id' => $this->sizes[15]->id, 'quantity' => 600]);
    DeliveryLine::create(['delivery_id' => $d2->id, 'block_size_id' => $this->sizes[20]->id, 'quantity' => 700]);

    // Feb 2025
    $p3 = ProductionEntry::create(['production_date' => '2025-02-05', 'cement_used' => 8, 'manpower' => 4]);
    ProductionLine::create(['production_entry_id' => $p3->id, 'block_size_id' => $this->sizes[10]->id, 'quantity' => 600]);
    ProductionLine::create(['production_entry_id' => $p3->id, 'block_size_id' => $this->sizes[15]->id, 'quantity' => 700]);
    ProductionLine::create(['production_entry_id' => $p3->id, 'block_size_id' => $this->sizes[20]->id, 'quantity' => 800]);

    $d3 = Delivery::create(['delivery_date' => '2025-02-28', 'project_id' => $this->project->id]);
    DeliveryLine::create(['delivery_id' => $d3->id, 'block_size_id' => $this->sizes[10]->id, 'quantity' => 200]);
    DeliveryLine::create(['delivery_id' => $d3->id, 'block_size_id' => $this->sizes[15]->id, 'quantity' => 300]);
    DeliveryLine::create(['delivery_id' => $d3->id, 'block_size_id' => $this->sizes[20]->id, 'quantity' => 400]);

    // Expected All-time Totals:
    // Size 10: Made = 1000 + 800 + 600 = 2400. Delivered = 300 + 500 + 200 = 1000. Balance = 1400.
    // Size 15: Made = 1500 + 900 + 700 = 3100. Delivered = 400 + 600 + 300 = 1300. Balance = 1800.
    // Size 20: Made = 2000 + 1000 + 800 = 3800. Delivered = 500 + 700 + 400 = 1600. Balance = 2200.
    // Total Balance = 1400 + 1800 + 2200 = 5400.

    $allTimeBalance = $this->service->getRemainingBalancePerSize();
    expect($allTimeBalance[10])->toBe(1400)
        ->and($allTimeBalance[15])->toBe(1800)
        ->and($allTimeBalance[20])->toBe(2200)
        ->and($allTimeBalance['total'])->toBe(5400);

    // Now test Stock Summary for January 2025 specifically
    $janSummary = $this->service->getStockSummary('2025-01');

    // Period Made for Jan only:
    expect($janSummary['made'][10])->toBe(800)
        ->and($janSummary['made'][15])->toBe(900)
        ->and($janSummary['made'][20])->toBe(1000)
        ->and($janSummary['made']['total'])->toBe(2700);

    // Period Delivered for Jan only:
    expect($janSummary['delivered'][10])->toBe(500)
        ->and($janSummary['delivered'][15])->toBe(600)
        ->and($janSummary['delivered'][20])->toBe(700)
        ->and($janSummary['delivered']['total'])->toBe(1800);

    // CRITICAL: Stock Left (Remaining Balance) MUST still include every month!
    expect($janSummary['balance'][10])->toBe(1400)
        ->and($janSummary['balance'][15])->toBe(1800)
        ->and($janSummary['balance'][20])->toBe(2200)
        ->and($janSummary['balance']['total'])->toBe(5400);
});
