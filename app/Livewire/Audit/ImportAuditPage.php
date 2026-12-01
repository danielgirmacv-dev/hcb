<?php

namespace App\Livewire\Audit;

use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\File;
use Livewire\Component;

class ImportAuditPage extends Component
{
    public ?array $reportData = null;

    public bool $isDryRun = false;

    public bool $confirmReplace = false;

    public function mount(): void
    {
        $this->loadReport();
    }

    public function loadReport(): void
    {
        $path = storage_path('app/import_report.json');
        if (File::exists($path)) {
            $this->reportData = json_decode(File::get($path), true);
        }
    }

    public function reRunImport(): void
    {
        // A real re-run wipes all existing production/delivery data, so require
        // an explicit confirmation. Dry runs are always safe.
        if (! $this->isDryRun && ! $this->confirmReplace) {
            session()->flash('error', 'Re-running replaces all existing production and delivery data. Tick "Replace existing data" to confirm.');

            return;
        }

        $params = [
            '--force' => true,
        ];
        if ($this->isDryRun) {
            $params['--dry-run'] = true;
        }

        $exitCode = Artisan::call('app:import-excel', $params);
        $this->loadReport();

        if ($exitCode !== 0) {
            session()->flash('error', 'The import failed. Check the import command output and try again.');

            return;
        }

        session()->flash('message', $this->isDryRun ? 'Dry-run import completed successfully!' : 'Spreadsheet data re-imported successfully!');
    }

    public function render()
    {
        return view('livewire.audit.import-audit-page')
            ->layout('layouts.app', ['header' => 'Excel Import Audit Report']);
    }
}
