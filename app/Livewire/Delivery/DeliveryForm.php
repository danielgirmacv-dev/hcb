<?php

namespace App\Livewire\Delivery;

use App\Models\BlockSize;
use App\Models\Delivery;
use App\Models\DeliveryLine;
use App\Models\Project;
use App\Services\BlockInventoryService;
use Carbon\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Livewire\Component;

class DeliveryForm extends Component
{
    public ?int $deliveryId = null;

    public string $delivery_date = '';

    public ?int $project_id = null;

    public string $project_search = '';

    public string $new_project_name = '';

    public bool $showNewProjectField = false;

    public string $mtv_no = '';

    public string $vehicle_plate = '';

    public string $qty_10 = '0';

    public string $qty_15 = '0';

    public string $qty_20 = '0';

    public bool $showConfirmationModal = false;

    protected function rules(): array
    {
        return [
            'delivery_date' => 'required|date_format:Y-m-d',
            'project_id' => 'required|exists:projects,id',
            'qty_10' => 'required|regex:/^\d+$/',
            'qty_15' => 'required|regex:/^\d+$/',
            'qty_20' => 'required|regex:/^\d+$/',
            'mtv_no' => 'nullable|string|max:100',
            'vehicle_plate' => 'nullable|string|max:100',
        ];
    }

    protected $messages = [
        'delivery_date.required' => 'The delivery date is required from the date picker.',
        'delivery_date.date_format' => 'Dates must be selected using the date picker.',
        'project_id.required' => 'Please select a destination project for this delivery.',
        'project_id.exists' => 'The selected project does not exist.',
        'qty_10.regex' => 'Size 10 quantity must contain whole digits only.',
        'qty_15.regex' => 'Size 15 quantity must contain whole digits only.',
        'qty_20.regex' => 'Size 20 quantity must contain whole digits only.',
    ];

    public function mount(?int $id = null): void
    {
        if ($id) {
            $this->deliveryId = $id;
            $delivery = Delivery::with('deliveryLines.blockSize', 'project')->findOrFail($id);
            // Keep undated imports undated instead of silently stamping today's date.
            $this->delivery_date = $delivery->delivery_date ? $delivery->delivery_date->format('Y-m-d') : '';
            $this->project_id = $delivery->project_id;
            $this->mtv_no = (string) $delivery->mtv_no;
            $this->vehicle_plate = (string) $delivery->vehicle_plate;

            $this->qty_10 = (string) $delivery->quantityForSize(10);
            $this->qty_15 = (string) $delivery->quantityForSize(15);
            $this->qty_20 = (string) $delivery->quantityForSize(20);
        } else {
            $this->delivery_date = Carbon::today()->format('Y-m-d');
        }
    }

    public function updated($propertyName): void
    {
        $this->validateOnly($propertyName);
    }

    public function getTotalDeliveredProperty(): int
    {
        $q10 = is_numeric($this->qty_10) ? (int) $this->qty_10 : 0;
        $q15 = is_numeric($this->qty_15) ? (int) $this->qty_15 : 0;
        $q20 = is_numeric($this->qty_20) ? (int) $this->qty_20 : 0;

        return $q10 + $q15 + $q20;
    }

    public function getAvailableStockProperty(): array
    {
        $inventoryService = app(BlockInventoryService::class);
        $balance = $inventoryService->getRemainingBalancePerSize();

        // If editing, add back current delivery lines to available stock
        if ($this->deliveryId) {
            $current = Delivery::with('deliveryLines.blockSize')->find($this->deliveryId);
            if ($current) {
                $balance[10] += $current->quantityForSize(10);
                $balance[15] += $current->quantityForSize(15);
                $balance[20] += $current->quantityForSize(20);
                $balance['total'] += $current->total_delivered;
            }
        }

        return $balance;
    }

    public function getStockWarningsProperty(): array
    {
        $stock = $this->getAvailableStockProperty();
        $warnings = [];

        $q10 = (int) $this->qty_10;
        $q15 = (int) $this->qty_15;
        $q20 = (int) $this->qty_20;

        if ($q10 > $stock[10]) {
            $warnings[] = "Size 10 quantity ({$q10}) exceeds available stock ({$stock[10]} blocks left).";
        }
        if ($q15 > $stock[15]) {
            $warnings[] = "Size 15 quantity ({$q15}) exceeds available stock ({$stock[15]} blocks left).";
        }
        if ($q20 > $stock[20]) {
            $warnings[] = "Size 20 quantity ({$q20}) exceeds available stock ({$stock[20]} blocks left).";
        }

        return $warnings;
    }

    public function getUnusuallyLargeWarningsProperty(): array
    {
        $warnings = [];
        $threshold = 5000;

        if ((int) $this->qty_10 >= $threshold) {
            $warnings[] = "Size 10 quantity ({$this->qty_10}) is unusually large (≥ {$threshold} blocks).";
        }
        if ((int) $this->qty_15 >= $threshold) {
            $warnings[] = "Size 15 quantity ({$this->qty_15}) is unusually large (≥ {$threshold} blocks).";
        }
        if ((int) $this->qty_20 >= $threshold) {
            $warnings[] = "Size 20 quantity ({$this->qty_20}) is unusually large (≥ {$threshold} blocks).";
        }

        return $warnings;
    }

    public function createQuickProject(): void
    {
        $name = trim($this->new_project_name);

        if ($name === '') {
            $this->addError('new_project_name', 'Enter a project name first.');

            return;
        }

        $this->validateOnly('new_project_name', [
            'new_project_name' => 'required|string|max:255',
        ], [
            'new_project_name.required' => 'Enter a project name first.',
            'new_project_name.max' => 'The project name may not be longer than 255 characters.',
        ]);

        $project = Project::firstOrCreate(['name' => $name]);
        $this->project_id = $project->id;
        $this->new_project_name = '';
        $this->showNewProjectField = false;
    }

    public function reviewAndConfirm(): void
    {
        $this->validate();

        if ($this->totalDelivered <= 0) {
            $this->addError('qty_10', 'At least one block size quantity must be greater than zero for delivery dispatch.');

            return;
        }

        $this->showConfirmationModal = true;
    }

    public function save(): void
    {
        $this->validate();

        if ($this->totalDelivered <= 0) {
            $this->addError('qty_10', 'At least one block size quantity must be greater than zero for delivery dispatch.');

            return;
        }

        $sizes = BlockSize::whereIn('size', [10, 15, 20])->get()->keyBy('size');

        DB::transaction(function () use ($sizes) {
            $data = [
                'delivery_date' => $this->delivery_date,
                'project_id' => $this->project_id,
                'mtv_no' => $this->mtv_no ?: null,
                'vehicle_plate' => $this->vehicle_plate ?: null,
                'updated_by' => Auth::id(),
            ];

            if ($this->deliveryId) {
                $delivery = Delivery::findOrFail($this->deliveryId);
                $delivery->update($data);
            } else {
                $data['created_by'] = Auth::id();
                $delivery = Delivery::create($data);
            }

            $lineQuantities = [
                10 => (int) $this->qty_10,
                15 => (int) $this->qty_15,
                20 => (int) $this->qty_20,
            ];

            foreach ($lineQuantities as $size => $qty) {
                DeliveryLine::updateOrCreate(
                    [
                        'delivery_id' => $delivery->id,
                        'block_size_id' => $sizes[$size]->id,
                    ],
                    ['quantity' => $qty]
                );
            }
        });

        session()->flash('message', $this->deliveryId ? 'Delivery dispatch record updated!' : 'Delivery dispatched and recorded successfully!');
        $this->redirect(route('deliveries.index'), navigate: true);
    }

    public function render()
    {
        $projectsQuery = Project::query();
        if ($this->project_search) {
            $projectsQuery->where('name', 'like', '%'.$this->project_search.'%');
        }
        $projects = $projectsQuery->orderBy('name')->get();

        $selectedProject = $this->project_id ? Project::find($this->project_id) : null;

        return view('livewire.delivery.delivery-form', [
            'projects' => $projects,
            'selectedProject' => $selectedProject,
        ])->layout('layouts.app', ['header' => $this->deliveryId ? 'Edit Delivery Dispatch' : 'New Delivery Dispatch']);
    }
}
