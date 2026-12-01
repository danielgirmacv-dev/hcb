<?php

namespace App\Livewire\Production;

use App\Models\BlockSize;
use App\Models\ProductionDraft;
use App\Models\ProductionEntry;
use App\Models\ProductionLine;
use Carbon\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Livewire\Component;

class ProductionForm extends Component
{
    public ?int $entryId = null;

    public string $production_date = '';

    public string $cement_used = '0';

    public string $cement_type = 'PPC';

    public string $class_type = 'C';

    public string $manpower = '0';

    public string $mixing_ratio = '1:3:2';

    public ?string $remarks_reason = null;

    public ?string $remarks_note = '';

    public string $qty_10 = '0';

    public string $qty_15 = '0';

    public string $qty_20 = '0';

    public bool $showConfirmationModal = false;

    public bool $hasDraftToRestore = false;

    public ?string $draftSavedAt = null;

    protected function rules(): array
    {
        return [
            'production_date' => [
                'required',
                'date_format:Y-m-d',
                function ($attribute, $value, $fail) {
                    $query = ProductionEntry::whereDate('production_date', $value);
                    if ($this->entryId) {
                        $query->where('id', '!=', $this->entryId);
                    }
                    if ($query->exists()) {
                        $fail('A production entry already exists for this date. Duplicate dates are strictly blocked.');
                    }
                },
            ],
            'cement_used' => [
                'required',
                function ($attribute, $value, $fail) {
                    if (str_contains($value, ',')) {
                        $fail('Cement used must be entered with a decimal point (e.g. 49.5), not a comma.');

                        return;
                    }
                    if (! is_numeric($value) || (float) $value < 0) {
                        $fail('Cement used must be a positive number or zero.');
                    }
                },
            ],
            'manpower' => [
                'required',
                'regex:/^\d+$/',
            ],
            'qty_10' => [
                'required',
                'regex:/^\d+$/',
            ],
            'qty_15' => [
                'required',
                'regex:/^\d+$/',
            ],
            'qty_20' => [
                'required',
                'regex:/^\d+$/',
            ],
            'mixing_ratio' => 'required|string',
            'cement_type' => 'required|string',
            'class_type' => 'required|string',
            'remarks_reason' => 'nullable|in:sunday,cement_shortage,aggregate_shortage,pumice_shortage,rain,breakdown,other',
            'remarks_note' => 'nullable|string|max:1000',
        ];
    }

    protected $messages = [
        'production_date.required' => 'The production date is required from the date picker.',
        'production_date.date_format' => 'Dates must be selected using the date picker.',
        'manpower.regex' => 'Manpower must be entered using digits only (no text or decimals).',
        'qty_10.regex' => 'Size 10 quantity accepts digits only.',
        'qty_15.regex' => 'Size 15 quantity accepts digits only.',
        'qty_20.regex' => 'Size 20 quantity accepts digits only.',
    ];

    public function mount(?int $id = null): void
    {
        if ($id) {
            $this->entryId = $id;
            $entry = ProductionEntry::with('productionLines.blockSize')->findOrFail($id);
            $this->production_date = $entry->production_date->format('Y-m-d');
            $this->cement_used = (string) $entry->cement_used;
            $this->cement_type = $entry->cement_type;
            $this->class_type = $entry->class_type;
            $this->manpower = (string) $entry->manpower;
            $this->mixing_ratio = $entry->mixing_ratio;
            $this->remarks_reason = $entry->remarks_reason;
            $this->remarks_note = $entry->remarks_note;

            $this->qty_10 = (string) $entry->quantityForSize(10);
            $this->qty_15 = (string) $entry->quantityForSize(15);
            $this->qty_20 = (string) $entry->quantityForSize(20);
        } else {
            $this->production_date = Carbon::today()->format('Y-m-d');
            $this->checkForDraft();
        }
    }

    public function updated($propertyName): void
    {
        $this->validateOnly($propertyName);
        $this->autosaveDraft();
    }

    public function getDayTotalProperty(): int
    {
        $q10 = is_numeric($this->qty_10) ? (int) $this->qty_10 : 0;
        $q15 = is_numeric($this->qty_15) ? (int) $this->qty_15 : 0;
        $q20 = is_numeric($this->qty_20) ? (int) $this->qty_20 : 0;

        return $q10 + $q15 + $q20;
    }

    public function getHasZeroResourceWarningProperty(): bool
    {
        $hasBlocks = $this->dayTotal > 0;
        $cementZero = ! is_numeric($this->cement_used) || (float) $this->cement_used <= 0;
        $manpowerZero = ! is_numeric($this->manpower) || (int) $this->manpower <= 0;

        return $hasBlocks && ($cementZero || $manpowerZero);
    }

    public function autosaveDraft(): void
    {
        if ($this->entryId) {
            return;
        } // Don't autosave when editing existing record

        $payload = [
            'production_date' => $this->production_date,
            'cement_used' => $this->cement_used,
            'cement_type' => $this->cement_type,
            'class_type' => $this->class_type,
            'manpower' => $this->manpower,
            'mixing_ratio' => $this->mixing_ratio,
            'remarks_reason' => $this->remarks_reason,
            'remarks_note' => $this->remarks_note,
            'qty_10' => $this->qty_10,
            'qty_15' => $this->qty_15,
            'qty_20' => $this->qty_20,
        ];

        ProductionDraft::updateOrCreate(
            ['user_id' => Auth::id(), 'form_type' => 'production'],
            ['payload' => $payload, 'updated_at' => now()]
        );

        $this->draftSavedAt = now()->format('H:i:s');
    }

    public function checkForDraft(): void
    {
        $draft = ProductionDraft::where('user_id', Auth::id())
            ->where('form_type', 'production')
            ->first();

        if ($draft && ! empty($draft->payload)) {
            $this->hasDraftToRestore = true;
            $this->draftSavedAt = $draft->updated_at->diffForHumans();
        }
    }

    public function restoreDraft(): void
    {
        $draft = ProductionDraft::where('user_id', Auth::id())
            ->where('form_type', 'production')
            ->first();

        if ($draft) {
            $p = $draft->payload;
            $this->production_date = $p['production_date'] ?? $this->production_date;
            $this->cement_used = (string) ($p['cement_used'] ?? '0');
            $this->cement_type = $p['cement_type'] ?? 'PPC';
            $this->class_type = $p['class_type'] ?? 'C';
            $this->manpower = (string) ($p['manpower'] ?? '0');
            $this->mixing_ratio = $p['mixing_ratio'] ?? '1:3:2';
            $this->remarks_reason = $p['remarks_reason'] ?? null;
            $this->remarks_note = $p['remarks_note'] ?? '';
            $this->qty_10 = (string) ($p['qty_10'] ?? '0');
            $this->qty_15 = (string) ($p['qty_15'] ?? '0');
            $this->qty_20 = (string) ($p['qty_20'] ?? '0');
            $this->hasDraftToRestore = false;
        }
    }

    public function discardDraft(): void
    {
        ProductionDraft::where('user_id', Auth::id())
            ->where('form_type', 'production')
            ->delete();

        $this->hasDraftToRestore = false;
    }

    public function reviewAndConfirm(): void
    {
        $this->validate();
        $this->showConfirmationModal = true;
    }

    public function save(): void
    {
        $this->validate();

        $sizes = BlockSize::whereIn('size', [10, 15, 20])->get()->keyBy('size');

        DB::transaction(function () use ($sizes) {
            $data = [
                'production_date' => $this->production_date,
                'cement_used' => (float) $this->cement_used,
                'cement_type' => $this->cement_type,
                'class_type' => $this->class_type,
                'manpower' => (int) $this->manpower,
                'mixing_ratio' => $this->mixing_ratio,
                'remarks_reason' => $this->remarks_reason ?: null,
                'remarks_note' => $this->remarks_note ?: null,
                'updated_by' => Auth::id(),
            ];

            if ($this->entryId) {
                $entry = ProductionEntry::findOrFail($this->entryId);
                $entry->update($data);
            } else {
                $data['created_by'] = Auth::id();
                $entry = ProductionEntry::create($data);
            }

            // Save production lines
            $lineQuantities = [
                10 => (int) $this->qty_10,
                15 => (int) $this->qty_15,
                20 => (int) $this->qty_20,
            ];

            foreach ($lineQuantities as $size => $qty) {
                ProductionLine::updateOrCreate(
                    [
                        'production_entry_id' => $entry->id,
                        'block_size_id' => $sizes[$size]->id,
                    ],
                    ['quantity' => $qty]
                );
            }

            // Delete saved draft
            ProductionDraft::where('user_id', Auth::id())
                ->where('form_type', 'production')
                ->delete();
        });

        session()->flash('message', $this->entryId ? 'Production record successfully updated!' : 'Daily production record successfully saved!');
        $this->redirect(route('production.index'), navigate: true);
    }

    public function render()
    {
        return view('livewire.production.production-form')
            ->layout('layouts.app', ['header' => $this->entryId ? 'Edit Production Entry' : 'New Production Entry']);
    }
}
