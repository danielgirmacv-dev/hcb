<?php

use App\Livewire\Reports\ReportsPage;
use App\Models\BlockSize;
use App\Models\Delivery;
use App\Models\DeliveryLine;
use App\Models\Project;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;

uses(RefreshDatabase::class);

test('reports page can be rendered by authenticated user', function () {
    $user = User::factory()->create();

    $response = $this->actingAs($user)->get(route('reports.index'));

    $response->assertOk();
    $response->assertSee('Operational Reports');
});

test('deliveries by project tab renders correctly without errors', function () {
    $user = User::factory()->create();

    $b10 = BlockSize::create(['size' => 10]);
    $b15 = BlockSize::create(['size' => 15]);
    $b20 = BlockSize::create(['size' => 20]);

    $project = Project::create(['name' => 'EAG Test Project']);

    $delivery = Delivery::create([
        'delivery_date' => '2025-08-15',
        'project_id' => $project->id,
        'created_by' => $user->id,
    ]);

    DeliveryLine::create([
        'delivery_id' => $delivery->id,
        'block_size_id' => $b10->id,
        'quantity' => 100,
    ]);
    DeliveryLine::create([
        'delivery_id' => $delivery->id,
        'block_size_id' => $b20->id,
        'quantity' => 500,
    ]);

    Livewire::actingAs($user)
        ->test(ReportsPage::class)
        ->set('activeTab', 'projects')
        ->assertSee('Deliveries by Destination Project')
        ->assertSee('EAG Test Project')
        ->assertSee('100')
        ->assertSee('500')
        ->assertSee('600');
});

test('deliveries by project tab filters by month correctly', function () {
    $user = User::factory()->create();

    $b10 = BlockSize::create(['size' => 10]);
    $project = Project::create(['name' => 'Project August']);

    $delAug = Delivery::create([
        'delivery_date' => '2025-08-10',
        'project_id' => $project->id,
        'created_by' => $user->id,
    ]);
    DeliveryLine::create([
        'delivery_id' => $delAug->id,
        'block_size_id' => $b10->id,
        'quantity' => 250,
    ]);

    $delSept = Delivery::create([
        'delivery_date' => '2025-09-10',
        'project_id' => $project->id,
        'created_by' => $user->id,
    ]);
    DeliveryLine::create([
        'delivery_id' => $delSept->id,
        'block_size_id' => $b10->id,
        'quantity' => 750,
    ]);

    // August filter: only 250
    Livewire::actingAs($user)
        ->test(ReportsPage::class)
        ->set('activeTab', 'projects')
        ->set('projectMonthFilter', '2025-08')
        ->assertSee('Project August')
        ->assertSee('250');

    // All-time (empty string): 1000
    Livewire::actingAs($user)
        ->test(ReportsPage::class)
        ->set('activeTab', 'projects')
        ->set('projectMonthFilter', '')
        ->assertSee('Project August')
        ->assertSee('1,000');
});

test('project deliveries excel export returns successful download', function () {
    $user = User::factory()->create();

    $response = $this->actingAs($user)->get(route('export.project-deliveries'));
    $response->assertOk();
    $response->assertHeader('content-disposition');
});
