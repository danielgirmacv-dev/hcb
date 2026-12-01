<?php

namespace App\Livewire\Delivery;

use App\Models\Delivery;
use App\Models\Project;
use Illuminate\Database\Eloquent\Builder;
use Livewire\Component;
use Livewire\WithPagination;

class DeliveryList extends Component
{
    use WithPagination;

    public string $search = '';

    public ?string $fromDate = null;

    public ?string $toDate = null;

    public ?int $selectedProject = null;

    public bool $undatedOnly = false;

    public string $sortField = 'delivery_date';

    public string $sortDirection = 'desc';

    public ?int $deliveryToDelete = null;

    /** Columns a user is allowed to sort by (prevents SQL errors/injection via query string). */
    private const SORTABLE = [
        'delivery_date',
        'total_delivered',
        'project_id',
        'mtv_no',
        'vehicle_plate',
        'created_at',
    ];

    protected $queryString = [
        'search' => ['except' => ''],
        'fromDate' => ['except' => null],
        'toDate' => ['except' => null],
        'selectedProject' => ['except' => null],
        'undatedOnly' => ['except' => false],
        'sortField' => ['except' => 'delivery_date'],
        'sortDirection' => ['except' => 'desc'],
    ];

    public function updatingSearch(): void
    {
        $this->resetPage();
    }

    public function updatingFromDate(): void
    {
        $this->resetPage();
    }

    public function updatingToDate(): void
    {
        $this->resetPage();
    }

    public function updatingSelectedProject(): void
    {
        $this->resetPage();
    }

    public function updatingUndatedOnly(): void
    {
        $this->resetPage();
    }

    public function sortBy(string $field): void
    {
        if (! in_array($field, self::SORTABLE, true)) {
            return;
        }

        if ($this->sortField === $field) {
            $this->sortDirection = $this->sortDirection === 'asc' ? 'desc' : 'asc';
        } else {
            $this->sortField = $field;
            $this->sortDirection = 'asc';
        }
    }

    /**
     * Keep sort state valid even when it arrives from the query string.
     */
    private function normalizeSort(): void
    {
        if (! in_array($this->sortField, self::SORTABLE, true)) {
            $this->sortField = 'delivery_date';
        }

        $this->sortDirection = strtolower($this->sortDirection) === 'asc' ? 'asc' : 'desc';
    }

    public function confirmDelete(int $id): void
    {
        $this->deliveryToDelete = $id;
    }

    public function deleteDelivery(): void
    {
        if ($this->deliveryToDelete) {
            Delivery::findOrFail($this->deliveryToDelete)->delete();
            $this->deliveryToDelete = null;
            session()->flash('message', 'Delivery record deleted successfully.');
        }
    }

    public function render()
    {
        $this->normalizeSort();

        $query = Delivery::query()
            ->with(['deliveryLines.blockSize', 'project', 'creator', 'updater']);

        if ($this->search) {
            $s = '%'.$this->search.'%';
            $query->where(function (Builder $q) use ($s) {
                $q->where('mtv_no', 'like', $s)
                    ->orWhere('vehicle_plate', 'like', $s)
                    ->orWhereHas('project', fn ($pq) => $pq->where('name', 'like', $s));
            });
        }

        if ($this->selectedProject) {
            $query->where('project_id', $this->selectedProject);
        }

        if ($this->undatedOnly) {
            $query->whereNull('delivery_date');
        } else {
            if ($this->fromDate) {
                $query->where('delivery_date', '>=', $this->fromDate);
            }
            if ($this->toDate) {
                $query->where('delivery_date', '<=', $this->toDate);
            }
        }

        if ($this->sortField === 'delivery_date') {
            $query->orderByRaw('CASE WHEN delivery_date IS NULL THEN 1 ELSE 0 END')
                ->orderBy('delivery_date', $this->sortDirection)
                ->orderBy('id', $this->sortDirection);
        } elseif ($this->sortField === 'total_delivered') {
            $query->withSum('deliveryLines as total_blocks', 'quantity')
                ->orderBy('total_blocks', $this->sortDirection);
        } else {
            $query->orderBy($this->sortField, $this->sortDirection);
        }

        $deliveries = $query->paginate(25);
        $projects = Project::orderBy('name')->get();
        $undatedCount = Delivery::whereNull('delivery_date')->count();

        return view('livewire.delivery.delivery-list', [
            'deliveries' => $deliveries,
            'projects' => $projects,
            'undatedCount' => $undatedCount,
        ])->layout('layouts.app', ['header' => 'Deliveries Log']);
    }
}
