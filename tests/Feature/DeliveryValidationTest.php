<?php

use App\Livewire\Delivery\DeliveryForm;
use App\Models\BlockSize;
use App\Models\Delivery;
use App\Models\ProductionEntry;
use App\Models\ProductionLine;
use App\Models\Project;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->sizes = [];
    foreach ([10, 15, 20] as $size) {
        $this->sizes[$size] = BlockSize::firstOrCreate(['size' => $size]);
    }
    $this->user = User::factory()->create();
    $this->project = Project::firstOrCreate(['name' => 'EAG']);
});

it('requires a delivery date from the date picker and a project', function () {
    $this->actingAs($this->user);

    Livewire::test(DeliveryForm::class)
        ->set('delivery_date', '')
        ->set('project_id', null)
        ->set('qty_10', '100')
        ->call('save')
        ->assertHasErrors(['delivery_date', 'project_id']);
});

it('rejects non-digit quantities in delivery fields', function () {
    $this->actingAs($this->user);

    Livewire::test(DeliveryForm::class)
        ->set('delivery_date', '2025-07-01')
        ->set('project_id', $this->project->id)
        ->set('qty_10', '50.5')
        ->set('qty_15', 'abc')
        ->set('qty_20', '10,0')
        ->call('save')
        ->assertHasErrors(['qty_10', 'qty_15', 'qty_20']);
});

it('warns when delivery quantity exceeds available stock', function () {
    $this->actingAs($this->user);

    // Create 500 blocks of size 10
    $prod = ProductionEntry::create([
        'production_date' => '2025-07-01',
        'cement_used' => 20,
        'manpower' => 10,
    ]);
    ProductionLine::create([
        'production_entry_id' => $prod->id,
        'block_size_id' => $this->sizes[10]->id,
        'quantity' => 500,
    ]);

    // Request 600 blocks of size 10
    $component = Livewire::test(DeliveryForm::class)
        ->set('delivery_date', '2025-07-02')
        ->set('project_id', $this->project->id)
        ->set('qty_10', '600')
        ->set('qty_15', '0')
        ->set('qty_20', '0');

    $warnings = $component->get('stockWarnings');
    expect($warnings)->not->toBeEmpty()
        ->and($warnings[0])->toContain('exceeds available stock');
});

it('warns when delivery quantity is unusually large', function () {
    $this->actingAs($this->user);

    $component = Livewire::test(DeliveryForm::class)
        ->set('delivery_date', '2025-07-02')
        ->set('project_id', $this->project->id)
        ->set('qty_10', '0')
        ->set('qty_15', '0')
        ->set('qty_20', '8260');

    $largeWarnings = $component->get('unusuallyLargeWarnings');
    expect($largeWarnings)->not->toBeEmpty()
        ->and($largeWarnings[0])->toContain('unusually large');
});

it('saves delivery and calculates totals dynamically without stored total column', function () {
    $this->actingAs($this->user);

    Livewire::test(DeliveryForm::class)
        ->set('delivery_date', '2025-07-05')
        ->set('project_id', $this->project->id)
        ->set('mtv_no', '009255')
        ->set('vehicle_plate', '3-57628ET')
        ->set('qty_10', '150')
        ->set('qty_15', '250')
        ->set('qty_20', '350')
        ->call('save')
        ->assertHasNoErrors();

    $delivery = Delivery::whereDate('delivery_date', '2025-07-05')->first();
    expect($delivery)->not->toBeNull()
        ->and($delivery->total_delivered)->toBe(750)
        ->and($delivery->quantityForSize(10))->toBe(150)
        ->and($delivery->quantityForSize(15))->toBe(250)
        ->and($delivery->quantityForSize(20))->toBe(350);
});
