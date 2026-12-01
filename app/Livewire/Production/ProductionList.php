<?php

namespace App\Livewire\Production;

use App\Models\ProductionEntry;
use Illuminate\Database\Eloquent\Builder;
use Livewire\Component;
use Livewire\WithPagination;

class ProductionList extends Component
{
    use WithPagination;

    public string $search = '';

    public ?string $fromDate = null;

    public ?string $toDate = null;

    public string $sortField = 'production_date';

    public string $sortDirection = 'desc';

    public ?int $entryToDelete = null;

    /** Columns a user is allowed to sort by (prevents SQL errors/injection via query string). */
    private const SORTABLE = [
        'production_date',
        'cement_used',
        'cement_type',
        'class_type',
        'manpower',
        'day_total',
    ];

    protected $queryString = [
        'search' => ['except' => ''],
        'fromDate' => ['except' => null],
        'toDate' => ['except' => null],
        'sortField' => ['except' => 'production_date'],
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
            $this->sortField = 'production_date';
        }

        $this->sortDirection = strtolower($this->sortDirection) === 'asc' ? 'asc' : 'desc';
    }

    public function confirmDelete(int $id): void
    {
        $this->entryToDelete = $id;
    }

    public function deleteEntry(): void
    {
        if ($this->entryToDelete) {
            ProductionEntry::findOrFail($this->entryToDelete)->delete();
            $this->entryToDelete = null;
            session()->flash('message', 'Production record deleted successfully.');
        }
    }

    public function render()
    {
        $this->normalizeSort();

        $query = ProductionEntry::query()
            ->with(['productionLines.blockSize', 'creator', 'updater']);

        if ($this->search) {
            $s = '%'.$this->search.'%';
            $query->where(function (Builder $q) use ($s) {
                $q->where('remarks_note', 'like', $s)
                    ->orWhere('remarks_reason', 'like', $s)
                    ->orWhere('class_type', 'like', $s)
                    ->orWhere('cement_type', 'like', $s);
            });
        }

        if ($this->fromDate) {
            $query->where('production_date', '>=', $this->fromDate);
        }

        if ($this->toDate) {
            $query->where('production_date', '<=', $this->toDate);
        }

        if ($this->sortField === 'day_total') {
            $query->withSum('productionLines as total_blocks', 'quantity')
                ->orderBy('total_blocks', $this->sortDirection);
        } else {
            $query->orderBy($this->sortField, $this->sortDirection);
        }

        $entries = $query->paginate(25);

        return view('livewire.production.production-list', [
            'entries' => $entries,
        ])->layout('layouts.app', ['header' => 'Daily Production Log']);
    }
}
