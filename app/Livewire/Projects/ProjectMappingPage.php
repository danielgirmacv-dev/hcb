<?php

namespace App\Livewire\Projects;

use App\Models\Delivery;
use App\Models\Project;
use App\Models\ProjectNameMapping;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Livewire\Component;

class ProjectMappingPage extends Component
{
    /**
     * Wire-safe flat mappings keyed by md5(rawName) => canonical_project_id.
     * We use md5 to avoid Livewire's dot-notation conflicts with spaces, dashes, dots.
     */
    public array $mappings = [];

    /**
     * List of rows to display: [['key' => md5, 'name' => rawName, 'count' => int], ...]
     */
    public array $rows = [];

    public function mount(): void
    {
        $this->loadRows();
    }

    public function loadRows(): void
    {
        $allProjects = Project::orderBy('name')->get();
        $existingMappings = ProjectNameMapping::pluck('project_id', 'raw_name')->toArray();

        // Raw names from the import file (spelling variants not yet in DB)
        $unmappedFile = storage_path('app/projects_distinct.json');
        $rawNamesFromFile = [];
        if (File::exists($unmappedFile)) {
            $rawNamesFromFile = json_decode(File::get($unmappedFile), true) ?: [];
        }

        // Delivery counts per project name
        $deliveryCounts = Delivery::query()
            ->join('projects', 'deliveries.project_id', '=', 'projects.id')
            ->select('projects.name', DB::raw('count(*) as count'))
            ->groupBy('projects.name')
            ->pluck('count', 'name')
            ->toArray();

        $names = []; // rawName => count

        foreach ($allProjects as $p) {
            $names[$p->name] = $deliveryCounts[$p->name] ?? 0;
            $key = md5($p->name);
            $this->mappings[$key] = (string) ($existingMappings[$p->name] ?? $p->id);
        }

        foreach ($rawNamesFromFile as $rn => $cnt) {
            if (! isset($names[$rn])) {
                $names[$rn] = $cnt;
                $key = md5($rn);
                $this->mappings[$key] = (string) ($existingMappings[$rn] ?? '');
            }
        }

        ksort($names);

        $this->rows = array_map(
            fn ($name, $count) => ['key' => md5($name), 'name' => $name, 'count' => $count],
            array_keys($names),
            array_values($names)
        );
    }

    public function saveMapping(string $key): void
    {
        // Resolve raw name from rows
        $row = collect($this->rows)->firstWhere('key', $key);
        if (! $row) {
            session()->flash('error', 'Could not find row for the given key.');

            return;
        }

        $rawName = $row['name'];
        $targetProjectId = $this->mappings[$key] ?? null;

        if (! $targetProjectId || ! Project::whereKey($targetProjectId)->exists()) {
            session()->flash('error', "Please select a valid canonical project for '{$rawName}'.");

            return;
        }

        $targetProject = Project::findOrFail($targetProjectId);

        // Nothing to do when the raw name is already the canonical project name.
        if ($rawName === $targetProject->name) {
            session()->flash('message', "'{$rawName}' is already the canonical name.");

            return;
        }

        DB::transaction(function () use ($rawName, $targetProjectId) {
            ProjectNameMapping::updateOrCreate(
                ['raw_name' => $rawName],
                ['project_id' => $targetProjectId]
            );

            // Re-assign deliveries from the source project to the canonical one
            $sourceProject = Project::where('name', $rawName)->first();
            if ($sourceProject && $sourceProject->id != $targetProjectId) {
                Delivery::where('project_id', $sourceProject->id)
                    ->update(['project_id' => $targetProjectId]);
            }
        });

        session()->flash('message', "Mapped '{$rawName}' → canonical project #$targetProjectId.");
        $this->loadRows(); // Refresh counts
    }

    public function exportJson(): void
    {
        $export = [];
        foreach ($this->rows as $row) {
            $targetId = $this->mappings[$row['key']] ?? null;
            $target = $targetId ? Project::find($targetId) : null;
            if ($target) {
                $export[$row['name']] = $target->name;
            }
        }

        // Use the same filename documented for --mapping-file in the README.
        $path = storage_path('app/project_mapping.json');
        File::ensureDirectoryExists(dirname($path));
        File::put($path, json_encode($export, JSON_PRETTY_PRINT));

        session()->flash('message', 'Exported mapping rules to '.basename($path).'!');
    }

    public function render()
    {
        $canonicalProjects = Project::orderBy('name')->get();

        return view('livewire.projects.project-mapping-page', [
            'canonicalProjects' => $canonicalProjects,
        ])->layout('layouts.app', ['header' => 'Project Name Mapping']);
    }
}
