<?php

namespace App\Console\Commands;

use App\Models\BlockSize;
use App\Models\Delivery;
use App\Models\DeliveryLine;
use App\Models\ProductionEntry;
use App\Models\ProductionLine;
use App\Models\Project;
use App\Models\ProjectDemand;
use App\Models\ProjectNameMapping;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use ZipArchive;

class ImportExcelReportCommand extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'app:import-excel 
                            {file? : Path to the Excel spreadsheet (defaults to Total_production_report_for_HCB__7.xlsx)}
                            {--dry-run : Simulate the import without saving to database}
                            {--mapping-file= : Path to JSON project mapping file}
                            {--export-projects : Export distinct project names to storage/app/projects_distinct.json}
                            {--force : Clear existing data before importing}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Import raw production and delivery data from Excel spreadsheet into database';

    public function handle(): int
    {
        $filePath = $this->argument('file') ?: base_path('Total_production_report_for_HCB__7.xlsx');

        if (! File::exists($filePath)) {
            $this->error("File not found at: {$filePath}");

            return self::FAILURE;
        }

        $dryRun = (bool) $this->option('dry-run');
        if ($dryRun) {
            $this->warn('Running in DRY-RUN mode. No changes will be written to the database.');
        }

        // Never duplicate data silently: a plain re-run on a populated database
        // would append every delivery again. Require an explicit --force.
        if (! $dryRun && ! $this->option('force') && (ProductionEntry::exists() || Delivery::exists())) {
            $this->error('Database already contains production/delivery data. Re-run with --force to replace it, or --dry-run to preview.');

            return self::FAILURE;
        }

        $this->info("Opening Excel archive: {$filePath}");
        $zip = new ZipArchive;
        if ($zip->open($filePath) !== true) {
            $this->error("Failed to open Excel zip archive: {$filePath}");

            return self::FAILURE;
        }

        // 1. Shared strings
        $stringsXml = $zip->getFromName('xl/sharedStrings.xml');
        $stringsDoc = simplexml_load_string($stringsXml);
        $sharedStrings = [];
        foreach ($stringsDoc->si as $si) {
            $sharedStrings[] = (string) ($si->t ?? $si->r->t ?? '');
        }

        // 2. Load sheets
        $sheet1Xml = $zip->getFromName('xl/worksheets/sheet1.xml');
        $sheet1 = simplexml_load_string($sheet1Xml);

        $sheet3Xml = $zip->getFromName('xl/worksheets/sheet3.xml'); // Project Demands
        $sheet3 = $sheet3Xml ? simplexml_load_string($sheet3Xml) : null;

        $report = [
            'timestamp' => now()->toIso8601String(),
            'file' => $filePath,
            'dry_run' => $dryRun,
            'january_dates_adjusted' => [],
            'cement_cleaned' => [],
            'skipped_rows' => [],
            'undated_deliveries' => [],
            'unusual_deliveries' => [],
            'typed_total_without_breakdown' => [],
            'distinct_projects' => [],
            'production_summary' => [],
            'delivery_summary' => [],
            'demands_summary' => [],
            'acceptance_checks' => [],
        ];

        // 3. Setup block sizes
        $sizesMap = [];
        foreach ([10, 15, 20] as $s) {
            if (! $dryRun) {
                $b = BlockSize::firstOrCreate(['size' => $s]);
                $sizesMap[$s] = $b->id;
            } else {
                $sizesMap[$s] = $s;
            }
        }

        // 4. Load project mappings
        $mappingFile = $this->option('mapping-file');
        $fileMappings = [];
        if ($mappingFile && File::exists($mappingFile)) {
            $fileMappings = json_decode(File::get($mappingFile), true) ?: [];
        }

        $dbMappings = [];
        if (! $dryRun) {
            $dbMappings = ProjectNameMapping::with('project')->get()->pluck('project.name', 'raw_name')->toArray();
        }
        $projectMappings = array_merge($fileMappings, $dbMappings);

        // 5. Scan deliveries to find distinct project names first
        $rawProjects = [];
        foreach ($sheet1->sheetData->row as $row) {
            $r = (int) $row['r'];
            if ($r < 6) {
                continue;
            }
            $cols = $this->extractRowCols($row, $sharedStrings);
            $n = trim($cols['N'] ?? '');
            if ($n !== '' && stripos($n, 'Project') === false && stripos($n, 'Total') === false) {
                $rawProjects[$n] = ($rawProjects[$n] ?? 0) + 1;
            }
        }
        ksort($rawProjects);
        $report['distinct_projects'] = $rawProjects;

        if ($this->option('export-projects')) {
            $exportPath = storage_path('app/projects_distinct.json');
            File::ensureDirectoryExists(dirname($exportPath));
            File::put($exportPath, json_encode($rawProjects, JSON_PRETTY_PRINT));
            $this->info("Exported distinct project names to: {$exportPath}");
            $zip->close();

            return self::SUCCESS;
        }

        // Pre-create projects in DB if not dry run
        $projectsByName = [];
        if (! $dryRun) {
            foreach ($rawProjects as $rawName => $count) {
                $canonicalName = $projectMappings[$rawName] ?? $rawName;
                $project = Project::firstOrCreate(['name' => $canonicalName]);
                $projectsByName[$rawName] = $project;

                if ($canonicalName !== $rawName) {
                    ProjectNameMapping::firstOrCreate([
                        'raw_name' => $rawName,
                        'project_id' => $project->id,
                    ]);
                }
            }
        }

        // 6. Parse Production Rows
        $prodEntries = [];
        $totP10 = 0;
        $totP15 = 0;
        $totP20 = 0;
        $daysWithProd = 0;

        foreach ($sheet1->sheetData->row as $row) {
            $r = (int) $row['r'];
            if ($r < 6) {
                continue;
            }
            $cols = $this->extractRowCols($row, $sharedStrings);
            $a = $cols['A'] ?? '';

            // Skip stray 1 October row inside September block (Row 408)
            if ($r === 408 || ($a === '45931' && $r > 370 && $r < 411)) {
                $report['skipped_rows'][] = [
                    'row' => $r,
                    'section' => 'Production',
                    'reason' => 'Stray 1 October row inside September block',
                    'raw_cols' => $cols,
                ];

                continue;
            }

            if (! empty($a) && is_numeric($a) && (int) $a > 40000) {
                $ymd = $this->excelDateToYmd($a);

                // Fix January 2024 typed dates to 2025
                if (strpos($ymd, '2024-01-') === 0) {
                    $original = $ymd;
                    $ymd = '2025'.substr($ymd, 4);
                    $report['january_dates_adjusted'][] = [
                        'row' => $r,
                        'original_date' => $original,
                        'adjusted_date' => $ymd,
                    ];
                }

                // Handle cement with comma (e.g. 27 Aug 2025 "49,5")
                $cementRaw = $cols['G'] ?? '0';
                if (strpos($cementRaw, ',') !== false) {
                    $cleanedCement = (float) str_replace(',', '.', $cementRaw);
                    $report['cement_cleaned'][] = [
                        'row' => $r,
                        'date' => $ymd,
                        'original' => $cementRaw,
                        'cleaned' => $cleanedCement,
                    ];
                    $cementUsed = $cleanedCement;
                } else {
                    $cementUsed = is_numeric($cementRaw) ? (float) $cementRaw : 0.0;
                }

                $q10 = isset($cols['B']) && is_numeric($cols['B']) ? (int) $cols['B'] : 0;
                $q15 = isset($cols['C']) && is_numeric($cols['C']) ? (int) $cols['C'] : 0;
                $q20 = isset($cols['D']) && is_numeric($cols['D']) ? (int) $cols['D'] : 0;
                $dayTotal = $q10 + $q15 + $q20;

                if ($dayTotal > 0) {
                    $daysWithProd++;
                }

                $totP10 += $q10;
                $totP15 += $q15;
                $totP20 += $q20;

                $manpower = isset($cols['I']) && is_numeric($cols['I']) ? (int) $cols['I'] : 0;
                $mixing = ! empty($cols['J']) ? str_replace(';', ':', trim($cols['J'])) : '1:3:2';
                $classType = ! empty($cols['F']) ? trim($cols['F']) : 'C';
                $cementType = ! empty($cols['H']) ? trim($cols['H']) : 'PPC';
                $remarksRaw = trim($cols['K'] ?? '');

                $reason = $this->mapRemarksReason($remarksRaw);

                $prodEntries[] = [
                    'row' => $r,
                    'production_date' => $ymd,
                    'cement_used' => $cementUsed,
                    'cement_type' => $cementType,
                    'class_type' => $classType,
                    'manpower' => $manpower,
                    'mixing_ratio' => $mixing,
                    'remarks_reason' => $reason,
                    'remarks_note' => $remarksRaw !== '' ? $remarksRaw : null,
                    'quantities' => [
                        10 => $q10,
                        15 => $q15,
                        20 => $q20,
                    ],
                ];
            }
        }

        // 7. Parse Delivery Rows
        $delivEntries = [];
        $totD10 = 0;
        $totD15 = 0;
        $totD20 = 0;

        foreach ($sheet1->sheetData->row as $row) {
            $r = (int) $row['r'];
            if ($r < 6) {
                continue;
            }
            $cols = $this->extractRowCols($row, $sharedStrings);

            $m = trim($cols['M'] ?? '');
            $n = trim($cols['N'] ?? '');
            $o = isset($cols['O']) && is_numeric($cols['O']) ? (int) $cols['O'] : 0;
            $p = isset($cols['P']) && is_numeric($cols['P']) ? (int) $cols['P'] : 0;
            $q = isset($cols['Q']) && is_numeric($cols['Q']) ? (int) $cols['Q'] : 0;
            $rTyped = trim($cols['R'] ?? '');
            $sMtv = trim($cols['S'] ?? '');
            $tPlate = trim($cols['T'] ?? '');

            // Ignore header rows (where O=10, P=15, Q=20 and project is empty)
            if ($n === '' && $sMtv === '' && $tPlate === '' && $o === 10 && $p === 15 && $q === 20) {
                continue;
            }

            // Ignore summary labels / totals
            if (stripos($m, 'Total') !== false || stripos($m, 'Remaining') !== false || stripos($m, 'Grand') !== false || stripos($m, 'Date') !== false || stripos($m, 'Deliverd') !== false) {
                continue;
            }
            if (stripos($n, 'Total') !== false || stripos($n, 'Project') !== false) {
                continue;
            }

            // Subtotal / monthly summary row check (project empty, mtv empty, plate empty, sum >= 5000)
            if ($n === '' && $sMtv === '' && $tPlate === '' && ($o + $p + $q >= 5000)) {
                continue;
            }

            // Rows with typed total but 0 or partial size breakdown (e.g. March ACG rows 135 and 139)
            if ($r === 135 || $r === 139) {
                $report['typed_total_without_breakdown'][] = [
                    'row' => $r,
                    'project' => $n,
                    'typed_total' => $rTyped,
                    'size_10' => $o,
                    'size_15' => $p,
                    'size_20' => $q,
                    'note' => 'Imported raw size columns only; typed total ignored',
                ];
            }

            $sumQty = $o + $p + $q;

            // Skip rows with no quantities and no project/mtv
            if ($sumQty === 0 && empty($n) && empty($sMtv) && empty($tPlate)) {
                continue;
            }
            if ($sumQty === 0 && empty($n)) {
                continue;
            }

            // Date parsing
            $ymd = null;
            if (! empty($m) && is_numeric($m) && (int) $m > 40000) {
                $ymd = $this->excelDateToYmd($m);
            } else {
                $report['undated_deliveries'][] = [
                    'row' => $r,
                    'date_cell_value' => $m,
                    'project' => $n ?: '[Unspecified]',
                    'size_10' => $o,
                    'size_15' => $p,
                    'size_20' => $q,
                    'total_qty' => $sumQty,
                    'mtv' => $sMtv,
                    'plate' => $tPlate,
                ];
            }

            // Flag unusually large deliveries (e.g. 8,260 EAG row 341)
            if ($q >= 5000) {
                $report['unusual_deliveries'][] = [
                    'row' => $r,
                    'date' => $ymd ?: 'NO DATE',
                    'project' => $n,
                    'size_20' => $q,
                    'note' => "Unusually large single delivery of {$q} size-20 blocks to {$n} (imported and flagged)",
                ];
            }

            $totD10 += $o;
            $totD15 += $p;
            $totD20 += $q;

            $delivEntries[] = [
                'row' => $r,
                'delivery_date' => $ymd,
                'raw_project' => $n ?: null,
                'mtv_no' => $sMtv ?: null,
                'vehicle_plate' => $tPlate ?: null,
                'quantities' => [
                    10 => $o,
                    15 => $p,
                    20 => $q,
                ],
            ];
        }

        // 8. Parse Sheet1 "HCB Project Demands"
        $demandsEntries = [];
        if ($sheet3) {
            foreach ($sheet3->sheetData->row as $row) {
                $r = (int) $row['r'];
                $cols = $this->extractRowCols($row, $sharedStrings);
                $prj = trim($cols['A'] ?? '');
                if ($prj === 'EAG') {
                    $d10 = isset($cols['B']) && is_numeric($cols['B']) ? (int) $cols['B'] : 0;
                    $d15 = isset($cols['C']) && is_numeric($cols['C']) ? (int) $cols['C'] : 0;
                    $d20 = isset($cols['D']) && is_numeric($cols['D']) ? (int) $cols['D'] : 0;
                    $demandsEntries[] = [
                        'project' => 'EAG',
                        'quantities' => [
                            10 => $d10,
                            15 => $d15,
                            20 => $d20,
                        ],
                        'period_start' => null,
                        'period_end' => null,
                    ];
                }
            }
        }
        $report['demands_summary'] = $demandsEntries;

        // 9. Database insertion
        if (! $dryRun) {
            DB::transaction(function () use ($prodEntries, $delivEntries, $demandsEntries, $sizesMap, $projectsByName) {
                // Clear existing records if force option set
                if ($this->option('force')) {
                    DB::table('delivery_lines')->delete();
                    DB::table('deliveries')->delete();
                    DB::table('production_lines')->delete();
                    DB::table('production_entries')->delete();
                    DB::table('project_demands')->delete();
                }

                // Insert Production
                foreach ($prodEntries as $pe) {
                    $entry = ProductionEntry::updateOrCreate(
                        ['production_date' => $pe['production_date']],
                        [
                            'cement_used' => $pe['cement_used'],
                            'cement_type' => $pe['cement_type'],
                            'class_type' => $pe['class_type'],
                            'manpower' => $pe['manpower'],
                            'mixing_ratio' => $pe['mixing_ratio'],
                            'remarks_reason' => $pe['remarks_reason'],
                            'remarks_note' => $pe['remarks_note'],
                        ]
                    );

                    foreach ($pe['quantities'] as $size => $qty) {
                        ProductionLine::updateOrCreate(
                            [
                                'production_entry_id' => $entry->id,
                                'block_size_id' => $sizesMap[$size],
                            ],
                            ['quantity' => $qty]
                        );
                    }
                }

                // Insert Deliveries
                foreach ($delivEntries as $de) {
                    $project = null;
                    if ($de['raw_project'] && isset($projectsByName[$de['raw_project']])) {
                        $project = $projectsByName[$de['raw_project']];
                    }

                    $delivery = Delivery::create([
                        'delivery_date' => $de['delivery_date'],
                        'project_id' => $project?->id,
                        'mtv_no' => $de['mtv_no'],
                        'vehicle_plate' => $de['vehicle_plate'],
                    ]);

                    foreach ($de['quantities'] as $size => $qty) {
                        DeliveryLine::create([
                            'delivery_id' => $delivery->id,
                            'block_size_id' => $sizesMap[$size],
                            'quantity' => $qty,
                        ]);
                    }
                }

                // Insert Project Demands
                foreach ($demandsEntries as $d) {
                    $project = Project::firstOrCreate(['name' => $d['project']]);
                    foreach ($d['quantities'] as $size => $qty) {
                        ProjectDemand::updateOrCreate(
                            [
                                'project_id' => $project->id,
                                'block_size_id' => $sizesMap[$size],
                            ],
                            [
                                'quantity' => $qty,
                                'period_start' => $d['period_start'],
                                'period_end' => $d['period_end'],
                            ]
                        );
                    }
                }
            });
        }

        // Summary counts
        $totP = $totP10 + $totP15 + $totP20;
        $totD = $totD10 + $totD15 + $totD20;
        $rem10 = $totP10 - $totD10;
        $rem15 = $totP15 - $totD15;
        $rem20 = $totP20 - $totD20;
        $remTot = $totP - $totD;

        $report['production_summary'] = [
            'calendar_days' => count($prodEntries),
            'days_with_production' => $daysWithProd,
            'size_10' => $totP10,
            'size_15' => $totP15,
            'size_20' => $totP20,
            'total' => $totP,
        ];

        $report['delivery_summary'] = [
            'total_rows_imported' => count($delivEntries),
            'undated_rows_count' => count($report['undated_deliveries']),
            'size_10' => $totD10,
            'size_15' => $totD15,
            'size_20' => $totD20,
            'total' => $totD,
        ];

        $report['acceptance_checks'] = [
            'blocks_made_matches' => ($totP === 205393 && $totP10 === 33350 && $totP15 === 62458 && $totP20 === 109585),
            'blocks_delivered_matches' => ($totD === 177265 && $totD10 === 23407 && $totD15 === 52476 && $totD20 === 101382),
            'remaining_balance_matches' => ($rem10 === 9943 && $rem15 === 9982 && $rem20 === 8203 && $remTot === 28128),
            'production_days_matches' => ($daysWithProd === 175 && count($prodEntries) === 304),
        ];

        // Save report to storage
        $reportJsonPath = storage_path('app/import_report.json');
        $reportTxtPath = storage_path('app/import_report.txt');
        File::ensureDirectoryExists(dirname($reportJsonPath));
        File::put($reportJsonPath, json_encode($report, JSON_PRETTY_PRINT));
        File::put($reportTxtPath, $this->formatTextReport($report));

        // Console Output
        $this->newLine();
        $this->info('=================================================');
        $this->info('           IMPORT VERIFICATION REPORT            ');
        $this->info('=================================================');
        $this->table(
            ['Metric', 'Target / Expected', 'Imported Value', 'Status'],
            [
                ['Blocks Made - Size 10', '33,350', number_format($totP10), $totP10 === 33350 ? '✅ MATCH' : '❌ MISMATCH'],
                ['Blocks Made - Size 15', '62,458', number_format($totP15), $totP15 === 62458 ? '✅ MATCH' : '❌ MISMATCH'],
                ['Blocks Made - Size 20', '109,585', number_format($totP20), $totP20 === 109585 ? '✅ MATCH' : '❌ MISMATCH'],
                ['Total Blocks Made', '205,393', number_format($totP), $totP === 205393 ? '✅ MATCH' : '❌ MISMATCH'],
                ['Delivered - Size 10', '23,407', number_format($totD10), $totD10 === 23407 ? '✅ MATCH' : '❌ MISMATCH'],
                ['Delivered - Size 15', '52,476', number_format($totD15), $totD15 === 52476 ? '✅ MATCH' : '❌ MISMATCH'],
                ['Delivered - Size 20', '101,382', number_format($totD20), $totD20 === 101382 ? '✅ MATCH' : '❌ MISMATCH'],
                ['Total Blocks Delivered', '177,265', number_format($totD), $totD === 177265 ? '✅ MATCH' : '❌ MISMATCH'],
                ['Remaining - Size 10', '9,943', number_format($rem10), $rem10 === 9943 ? '✅ MATCH' : '❌ MISMATCH'],
                ['Remaining - Size 15', '9,982', number_format($rem15), $rem15 === 9982 ? '✅ MATCH' : '❌ MISMATCH'],
                ['Remaining - Size 20', '8,203', number_format($rem20), $rem20 === 8203 ? '✅ MATCH' : '❌ MISMATCH'],
                ['Total Remaining Balance', '28,128', number_format($remTot), $remTot === 28128 ? '✅ MATCH' : '❌ MISMATCH'],
                ['Production Days', '175 / 304 days', "{$daysWithProd} / ".count($prodEntries).' days', ($daysWithProd === 175 && count($prodEntries) === 304) ? '✅ MATCH' : '❌ MISMATCH'],
                ['Undated Deliveries', '~101 rows', count($report['undated_deliveries']).' rows', count($report['undated_deliveries']) === 101 ? '✅ MATCH' : '⚠️ REVIEW'],
                ['January 2024->2025 Fixed', '31 dates', count($report['january_dates_adjusted']).' dates', count($report['january_dates_adjusted']) === 31 ? '✅ MATCH' : '⚠️ CHECK'],
                ['Cement Cleaned ("49,5")', '1 on 27 Aug', count($report['cement_cleaned']).' cleaned', count($report['cement_cleaned']) === 1 ? '✅ MATCH' : '⚠️ CHECK'],
                ['Stray Oct Rows Skipped', '1 row (Row 408)', count($report['skipped_rows']).' skipped', count($report['skipped_rows']) === 1 ? '✅ MATCH' : '⚠️ CHECK'],
                ['Flagged Deliveries', 'EAG 8,260', count($report['unusual_deliveries']).' flagged', count($report['unusual_deliveries']) === 1 ? '✅ MATCH' : '⚠️ CHECK'],
            ]
        );

        $this->info("Full report written to: {$reportTxtPath}");
        $this->info("Structured JSON written to: {$reportJsonPath}");

        return self::SUCCESS;
    }

    private function extractRowCols($row, array $sharedStrings): array
    {
        $cols = [];
        foreach ($row->c as $c) {
            $ref = (string) $c['r'];
            $colLetter = preg_replace('/[0-9]/', '', $ref);
            $t = (string) $c['t'];
            $v = (string) $c->v;
            if ($t === 's' && isset($sharedStrings[(int) $v])) {
                $cols[$colLetter] = trim($sharedStrings[(int) $v]);
            } else {
                $cols[$colLetter] = trim($v);
            }
        }

        return $cols;
    }

    private function excelDateToYmd($serial): ?string
    {
        if (! is_numeric($serial)) {
            return null;
        }
        $serial = (int) $serial;
        $unix = ($serial - 25569) * 86400;

        return gmdate('Y-m-d', $unix);
    }

    private function mapRemarksReason(string $text): ?string
    {
        if ($text === '') {
            return null;
        }
        $lower = strtolower($text);

        if (str_contains($lower, 'sunday')) {
            return 'sunday';
        }
        if (str_contains($lower, 'cement')) {
            return 'cement_shortage';
        }
        if (str_contains($lower, 'aggregate')) {
            return 'aggregate_shortage';
        }
        if (str_contains($lower, 'pumice')) {
            return 'pumice_shortage';
        }
        if (str_contains($lower, 'rain')) {
            return 'rain';
        }
        if (str_contains($lower, 'breakdown') || str_contains($lower, 'generator') || str_contains($lower, 'maintenance')) {
            return 'breakdown';
        }

        return 'other';
    }

    private function formatTextReport(array $report): string
    {
        $out = "=======================================================\n";
        $out .= "       HCB PRODUCTION & DELIVERY IMPORT AUDIT REPORT   \n";
        $out .= "=======================================================\n";
        $out .= "Generated: {$report['timestamp']}\n";
        $out .= "Source: {$report['file']}\n";
        $out .= 'Dry Run: '.($report['dry_run'] ? 'YES' : 'NO')."\n\n";

        $out .= "1. DATA CLEANING & FIXES APPLIED:\n";
        $out .= "-------------------------------------------------------\n";
        $out .= 'a) January 2024 -> 2025 Date Adjustments: ('.count($report['january_dates_adjusted'])." rows)\n";
        foreach ($report['january_dates_adjusted'] as $j) {
            $out .= "   - Row {$j['row']}: {$j['original_date']} => {$j['adjusted_date']}\n";
        }
        $out .= "\nb) Cement Text Cleaned:\n";
        foreach ($report['cement_cleaned'] as $c) {
            $out .= "   - Row {$c['row']} ({$c['date']}): '{$c['original']}' => {$c['cleaned']}\n";
        }
        $out .= "\nc) Skipped Stray Rows:\n";
        foreach ($report['skipped_rows'] as $s) {
            $out .= "   - Row {$s['row']}: {$s['reason']}\n";
        }

        $out .= "\n2. SPECIAL DELIVERY ROWS:\n";
        $out .= "-------------------------------------------------------\n";
        $out .= "a) Flagged Unusual Deliveries:\n";
        foreach ($report['unusual_deliveries'] as $u) {
            $out .= "   - Row {$u['row']}: {$u['project']} - {$u['note']}\n";
        }
        $out .= "\nb) Deliveries With Typed Total But No/Partial Size Breakdown:\n";
        foreach ($report['typed_total_without_breakdown'] as $t) {
            $out .= "   - Row {$t['row']}: Project '{$t['project']}', Typed Total: '{$t['typed_total']}', Imported breakdown: 10:{$t['size_10']}, 15:{$t['size_15']}, 20:{$t['size_20']}\n";
        }
        $out .= "\nc) Undated Delivery Rows For Review (".count($report['undated_deliveries'])." rows):\n";
        foreach ($report['undated_deliveries'] as $ud) {
            $out .= "   - Row {$ud['row']}: Project: '{$ud['project']}', Qty: 10={$ud['size_10']}, 15={$ud['size_15']}, 20={$ud['size_20']} (Total: {$ud['total_qty']}), MTV: '{$ud['mtv']}', Plate: '{$ud['plate']}'\n";
        }

        $out .= "\n3. DISTINCT PROJECT NAMES (".count($report['distinct_projects'])." distinct):\n";
        $out .= "-------------------------------------------------------\n";
        foreach ($report['distinct_projects'] as $p => $count) {
            $out .= "   - '{$p}': {$count} delivery records\n";
        }

        $out .= "\n4. PROJECT DEMANDS IMPORTED:\n";
        $out .= "-------------------------------------------------------\n";
        foreach ($report['demands_summary'] as $d) {
            $out .= "   - Project: {$d['project']}: Size 10 = {$d['quantities'][10]}, Size 15 = {$d['quantities'][15]}, Size 20 = {$d['quantities'][20]}\n";
        }

        $out .= "\n5. SUMMARY TOTALS:\n";
        $out .= "-------------------------------------------------------\n";
        $p = $report['production_summary'];
        $d = $report['delivery_summary'];
        $out .= "Production: Calendar Days: {$p['calendar_days']}, Days with Production: {$p['days_with_production']}\n";
        $out .= "  Size 10 Made: {$p['size_10']}\n";
        $out .= "  Size 15 Made: {$p['size_15']}\n";
        $out .= "  Size 20 Made: {$p['size_20']}\n";
        $out .= "  Total Made:   {$p['total']}\n\n";

        $out .= "Deliveries: Total Rows: {$d['total_rows_imported']} (Undated: {$d['undated_rows_count']})\n";
        $out .= "  Size 10 Delivered: {$d['size_10']}\n";
        $out .= "  Size 15 Delivered: {$d['size_15']}\n";
        $out .= "  Size 20 Delivered: {$d['size_20']}\n";
        $out .= "  Total Delivered:   {$d['total']}\n\n";

        $rem10 = $p['size_10'] - $d['size_10'];
        $rem15 = $p['size_15'] - $d['size_15'];
        $rem20 = $p['size_20'] - $d['size_20'];
        $remTot = $p['total'] - $d['total'];
        $out .= "Remaining Balance (All-Time):\n";
        $out .= "  Size 10 Left: {$rem10}\n";
        $out .= "  Size 15 Left: {$rem15}\n";
        $out .= "  Size 20 Left: {$rem20}\n";
        $out .= "  Total Left:   {$remTot}\n";

        return $out;
    }
}
