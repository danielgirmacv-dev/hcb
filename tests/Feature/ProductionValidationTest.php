<?php

use App\Livewire\Production\ProductionForm;
use App\Models\BlockSize;
use App\Models\ProductionEntry;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;

uses(RefreshDatabase::class);

beforeEach(function () {
    foreach ([10, 15, 20] as $size) {
        BlockSize::firstOrCreate(['size' => $size]);
    }
    $this->user = User::factory()->create();
});

it('blocks duplicate production dates', function () {
    $this->actingAs($this->user);

    ProductionEntry::create([
        'production_date' => '2025-05-10',
        'cement_used' => 20,
        'manpower' => 10,
    ]);

    Livewire::test(ProductionForm::class)
        ->set('production_date', '2025-05-10')
        ->set('cement_used', '25.5')
        ->set('manpower', '12')
        ->set('qty_10', '100')
        ->set('qty_15', '200')
        ->set('qty_20', '300')
        ->call('save')
        ->assertHasErrors(['production_date']);
});

it('rejects cement values with comma like 49,5 with plain words message', function () {
    $this->actingAs($this->user);

    Livewire::test(ProductionForm::class)
        ->set('production_date', '2025-06-01')
        ->set('cement_used', '49,5')
        ->set('manpower', '10')
        ->set('qty_10', '100')
        ->call('save')
        ->assertHasErrors(['cement_used' => 'Cement used must be entered with a decimal point (e.g. 49.5), not a comma.']);
});

it('accepts decimal cement values with dot', function () {
    $this->actingAs($this->user);

    Livewire::test(ProductionForm::class)
        ->set('production_date', '2025-06-02')
        ->set('cement_used', '49.5')
        ->set('manpower', '10')
        ->set('qty_10', '100')
        ->set('qty_15', '0')
        ->set('qty_20', '0')
        ->call('save')
        ->assertHasNoErrors();

    $entry = ProductionEntry::whereDate('production_date', '2025-06-02')->first();
    expect($entry)->not->toBeNull()
        ->and((float) $entry->cement_used)->toBe(49.5);
});

it('rejects non-digit quantities and manpower', function () {
    $this->actingAs($this->user);

    Livewire::test(ProductionForm::class)
        ->set('production_date', '2025-06-03')
        ->set('manpower', '12.5')
        ->set('qty_10', 'abc')
        ->set('qty_15', '10,5')
        ->call('save')
        ->assertHasErrors(['manpower', 'qty_10', 'qty_15']);
});

it('calculates day total with queries and never stores a total column', function () {
    $this->actingAs($this->user);

    Livewire::test(ProductionForm::class)
        ->set('production_date', '2025-06-04')
        ->set('cement_used', '30')
        ->set('manpower', '15')
        ->set('qty_10', '500')
        ->set('qty_15', '700')
        ->set('qty_20', '800')
        ->call('save')
        ->assertHasNoErrors();

    $entry = ProductionEntry::whereDate('production_date', '2025-06-04')->first();
    expect($entry)->not->toBeNull()
        ->and($entry->day_total)->toBe(2000)
        ->and($entry->quantityForSize(10))->toBe(500)
        ->and($entry->quantityForSize(15))->toBe(700)
        ->and($entry->quantityForSize(20))->toBe(800);
});

it('triggers yellow warning if blocks entered with zero cement or manpower', function () {
    $this->actingAs($this->user);

    $component = Livewire::test(ProductionForm::class)
        ->set('qty_10', '500')
        ->set('cement_used', '0')
        ->set('manpower', '10');

    expect($component->get('hasZeroResourceWarning'))->toBeTrue();

    $component->set('cement_used', '25.0')
        ->set('manpower', '0');

    expect($component->get('hasZeroResourceWarning'))->toBeTrue();

    $component->set('cement_used', '25.0')
        ->set('manpower', '10');

    expect($component->get('hasZeroResourceWarning'))->toBeFalse();
});
