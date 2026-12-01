<?php

use App\Livewire\Audit\ImportAuditPage;
use App\Livewire\Dashboard;
use App\Livewire\Delivery\DeliveryForm;
use App\Livewire\Delivery\DeliveryList;
use App\Livewire\Production\ProductionList;
use App\Livewire\Projects\ProjectMappingPage;
use App\Livewire\Stock\StockPage;
use App\Models\BlockSize;
use App\Models\Delivery;
use App\Models\DeliveryLine;
use App\Models\ProductionEntry;
use App\Models\ProductionLine;
use App\Models\Project;
use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->user = User::factory()->create();
});

it('treats an invalid month filter as all time instead of crashing', function () {
    $this->actingAs($this->user);

    $this->get('/reports?projectMonthFilter=not-a-month')->assertOk();
    $this->get('/export/stock-summary?month=not-a-month')->assertOk();
    $this->get('/export/project-deliveries?month=not-a-month')->assertOk();

    Livewire::test(StockPage::class)
        ->set('selectedMonth', 'not-a-month')
        ->assertOk();
});

it('does not silently stamp today on an undated delivery when editing', function () {
    $this->actingAs($this->user);

    $project = Project::create(['name' => 'Undated Project']);
    $size = BlockSize::create(['size' => 10]);

    $delivery = Delivery::create([
        'delivery_date' => null,
        'project_id' => $project->id,
        'created_by' => $this->user->id,
    ]);

    DeliveryLine::create([
        'delivery_id' => $delivery->id,
        'block_size_id' => $size->id,
        'quantity' => 10,
    ]);

    $component = Livewire::test(DeliveryForm::class, ['id' => $delivery->id])
        ->assertSet('delivery_date', '');

    // Saving without picking a date must fail instead of quietly using today.
    $component->call('save')->assertHasErrors(['delivery_date']);

    expect($delivery->fresh()->delivery_date)->toBeNull();
});

it('blocks saving a delivery whose total quantity is zero through save()', function () {
    $this->actingAs($this->user);

    $project = Project::create(['name' => 'Zero Project']);

    Livewire::test(DeliveryForm::class)
        ->set('delivery_date', '2025-07-02')
        ->set('project_id', $project->id)
        ->set('qty_10', '0')
        ->set('qty_15', '0')
        ->set('qty_20', '0')
        ->call('save')
        ->assertHasErrors(['qty_10']);

    expect(Delivery::count())->toBe(0);
});

it('shows no false mismatch on the import audit report', function () {
    $this->actingAs($this->user);

    $report = [
        'production_summary' => [
            'calendar_days' => 304,
            'days_with_production' => 175,
            'size_10' => 33350,
            'size_15' => 62458,
            'size_20' => 109585,
            'total' => 205393,
        ],
        'delivery_summary' => [
            'total_rows_imported' => 257,
            'undated_rows_count' => 101,
            'size_10' => 23407,
            'size_15' => 52476,
            'size_20' => 101382,
            'total' => 177265,
        ],
        'january_dates_adjusted' => array_fill(0, 31, []),
        'cement_cleaned' => [[]],
        'skipped_rows' => [[]],
        'undated_deliveries' => array_fill(0, 101, [
            'row' => 1,
            'project' => 'EPU',
            'size_10' => 0,
            'size_15' => 0,
            'size_20' => 800,
        ]),
    ];

    Livewire::test(ImportAuditPage::class)
        ->set('reportData', $report)
        ->assertSee('✓ Match')
        ->assertDontSee('Mismatch');
});

it('refuses to re-import into a populated database without --force', function () {
    ProductionEntry::create([
        'production_date' => '2025-01-01',
        'cement_used' => 1,
        'manpower' => 1,
    ]);

    $exitCode = Artisan::call('app:import-excel');

    expect($exitCode)->toBe(Command::FAILURE)
        ->and(ProductionEntry::count())->toBe(1);
});

it('resolves a line quantity by block size, not by block size id', function () {    // Deliberately make the id collide with a real block size value.
    DB::table('block_sizes')->insert([
        ['id' => 10, 'size' => 20, 'created_at' => now(), 'updated_at' => now()],
        ['id' => 3, 'size' => 10, 'created_at' => now(), 'updated_at' => now()],
    ]);

    $entry = ProductionEntry::create([
        'production_date' => '2025-02-01',
        'cement_used' => 1,
        'manpower' => 1,
    ]);

    // Only a size-20 line exists, and its block_size_id happens to be 10.
    ProductionLine::create([
        'production_entry_id' => $entry->id,
        'block_size_id' => 10,
        'quantity' => 7,
    ]);

    expect($entry->fresh()->quantityForSize(10))->toBe(0)
        ->and($entry->fresh()->quantityForSize(20))->toBe(7);
});

it('renders the dashboard and project mapping pages without data', function () {
    $this->actingAs($this->user);

    $this->get(route('dashboard'))->assertOk();
    $this->get(route('projects.mapping'))->assertOk();
});

it('does not create a redundant mapping for an already canonical project name', function () {
    $this->actingAs($this->user);

    $project = Project::create(['name' => 'EAG']);
    $key = md5('EAG');

    Livewire::test(ProjectMappingPage::class)
        ->set('mappings', [$key => (string) $project->id])
        ->call('saveMapping', $key);

    $this->assertDatabaseCount('project_name_mappings', 0);
});

it('ignores unsupported sort fields on the production and delivery lists', function () {
    $this->actingAs($this->user);

    Livewire::test(ProductionList::class)
        ->call('sortBy', 'not_a_column')
        ->assertSet('sortField', 'production_date');

    Livewire::test(DeliveryList::class)
        ->call('sortBy', 'not_a_column')
        ->assertSet('sortField', 'delivery_date');
});

it('ignores an invalid selected month on the dashboard', function () {
    $this->actingAs($this->user);

    Livewire::test(Dashboard::class)
        ->set('selectedMonth', 'not-a-month')
        ->assertOk();
});

it('requires confirmation before a re-import can replace existing data', function () {
    $this->actingAs($this->user);

    Livewire::test(ImportAuditPage::class)
        ->call('reRunImport');

    $this->assertDatabaseCount('production_entries', 0);
    $this->assertDatabaseCount('deliveries', 0);
});
