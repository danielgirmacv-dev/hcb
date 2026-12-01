# HCB Block-Making — Production & Delivery Tracking System

A Laravel 13 web application that replaces the Excel-based `Total_production_report_for_HCB__7.xlsx` spreadsheet.
All totals are **computed from raw entries via SQL queries**. No total is ever stored.

---

## Stack

| Layer | Package |
|---|---|
| Framework | Laravel 13.42.0 (PHP 8.3+) |
| Auth / Starter | Laravel Breeze (Livewire + Volt stack) |
| UI | Livewire 3.8, Tailwind CSS (dark mode) |
| Database | SQLite (dev) — swap to MySQL/PostgreSQL for production |
| Excel import | Native PHP `ZipArchive` + `SimpleXML` |
| Excel export | `maatwebsite/excel ^4.0` |
| Tests | Pest 3 (55 tests, 214 assertions) |

---

## Setup

### 1. Prerequisites

```bash
php -v        # 8.3+
composer -V
node -v       # 18+ for Vite
```

### 2. Install

```bash
git clone <repo> HCB
cd HCB
composer install
npm install
cp .env.example .env
php artisan key:generate
```

### 3. Database

**SQLite (default, zero config):**
```bash
touch database/database.sqlite
php artisan migrate
php artisan db:seed
```

**MySQL / PostgreSQL:**
Edit `.env` to set `DB_CONNECTION`, `DB_HOST`, `DB_DATABASE`, `DB_USERNAME`, `DB_PASSWORD`,
then run the same `migrate` and `db:seed` commands.

### 4. Build Assets

```bash
npm run build
```

For development with hot reload:
```bash
npm run dev
```

### 5. Run

```bash
php artisan serve
# → http://127.0.0.1:8000
```

**Default accounts (seeded):**
| Email | Password | Role |
|---|---|---|
| admin@example.com | password | Admin |
| test@example.com | password | User |

---

## Import Historical Data (one-time)

The import command reads the original Excel file, applies all data-cleaning fixes, and
writes raw entries to the database.

### Dry run first (no database writes):
```bash
php artisan app:import-excel --dry-run
```
Review `storage/app/import_report.txt` and `import_report.json`.

### Export distinct project names for review:
```bash
php artisan app:import-excel --export-projects
# Writes: storage/app/projects_distinct.json
```
This lists all 24 raw project names from the spreadsheet so you can build a
mapping file (optional).

### (Optional) Project name mapping:
Create `storage/app/project_mapping.json`:
```json
{
    "MOJ P2":  "MOJ Phase 2",
    "MOJ Ph2": "MOJ Phase 2",
    "MOWSA":   "MOWAS"
}
```
Then import with mapping:
```bash
php artisan app:import-excel --mapping-file=storage/app/project_mapping.json --force
```

### Full import (clears existing data):
```bash
php artisan app:import-excel --force
```

---

## Acceptance Benchmarks

After import the following totals must match exactly:

| Metric | Expected |
|---|---|
| Total blocks **made** | 205,393 |
| — Size 10 | 33,350 |
| — Size 15 | 62,458 |
| — Size 20 | 109,585 |
| Total blocks **delivered** | 177,265 |
| — Size 10 | 23,407 |
| — Size 15 | 52,476 |
| — Size 20 | 101,382 |
| Remaining **balance** | 28,128 |
| — Size 10 | 9,943 |
| — Size 15 | 9,982 |
| — Size 20 | 8,203 |
| Production days | 175 / 304 calendar days |
| January dates adjusted | 31 (typed as 2024, corrected to 2025) |
| Cement comma-cleaned | 1 (Aug 27 2025: "49,5" → 49.5) |
| Stray Oct-1 row skipped | 1 |
| Undated delivery rows | 101 (imported with NULL date, flagged ⚠️) |
| EAG 8,260-block delivery | Flagged but imported |

---

## Data Cleaning Applied During Import

| Issue | Action |
|---|---|
| January production dates typed as 2024 | Corrected to 2025 |
| Cement on 27 Aug 2025 is `"49,5"` | Treated as `49.5`, logged |
| Stray 1-Oct-2025 row inside September block | Skipped |
| ~101 delivery rows with no date | Imported with `delivery_date = NULL` |
| Project name spelling variants (MOJ Ph2, MOJ P2, etc.) | Kept as-is; use Project Mapping page or `--mapping-file` to merge |
| ACG rows with typed total but no size breakdown | Imported using raw size columns |
| EAG delivery of 8,260 size-20 blocks | Imported, flagged as unusual |

---

## Tests

```bash
php artisan test
```

Expected output: **55 tests, 214 assertions, all pass**.

Test files:
- `tests/Feature/ProductionValidationTest.php` — duplicate dates, number formats, warnings
- `tests/Feature/DeliveryValidationTest.php` — project selection, stock checks
- `tests/Feature/BalanceCalculationTest.php` — all-time balance across every month
- `tests/Feature/ImportCommandTest.php` — dry-run, acceptance benchmarks, fixes verified
- `tests/Feature/BugRegressionTest.php` — invalid filters, undated deliveries, import guard, audit report

---

## Application Screens

| URL | Screen |
|---|---|
| `/dashboard` | Monthly KPI cards, made-vs-delivered chart, latest entries |
| `/production` | Searchable, sortable daily production log (25/page) |
| `/production/create` | Daily production form with autosave drafts |
| `/production/{id}/edit` | Edit a production record |
| `/deliveries` | Delivery dispatch log with undated-row filter |
| `/deliveries/create` | Delivery form with stock warning |
| `/deliveries/{id}/edit` | Edit a delivery record |
| `/stock` | Stock position (made / delivered / balance) with month filter |
| `/reports` | Monthly summary, deliveries by project, demand vs delivered |
| `/projects/mapping` | Map raw project name variants to canonical names |
| `/audit/import` | Displays the import audit report and acceptance metrics |

**Export endpoints** (authenticated, return `.xlsx`):
- `/export/monthly-summary`
- `/export/project-deliveries`
- `/export/demand-vs-delivered`
- `/export/stock-summary`

---

## Key Design Rules

1. **Never store totals.** Every sum (day total, monthly total, balance) is computed by a SQL query at read time.
2. **Remaining balance is always all-time.** It is never filtered by month. `balance = total_made − total_delivered` from the beginning of time.
3. **Duplicate dates are impossible.** The `production_entries.production_date` column has a unique index enforced at the database and application layer.
4. **Quantities are whole numbers.** Cement is a decimal. Commas are rejected with a plain-English error.
5. **Audit trail on every record.** `created_by` and `updated_by` are recorded for all production entries and deliveries.
6. **Undated deliveries.** The 101 rows imported without a date show an ⚠️ badge and can be edited to assign a date.

---

## TBD Labels

The following domain-specific terms appear as "TBD" in the UI pending confirmation:

| Term | Location | Meaning |
|---|---|---|
| Block size unit | All block size labels | Are 10, 15, 20 centimetres? Inches? Other? |
| Cement unit | Cement input hint | Bags? Tonnes? m³? |
| "Class C" | Class type dropdown | What does Class C mean for this plant? |
| "PPC" | Cement type | Portland Pozzolana Cement (assumed, not confirmed) |
| "MTV" | Delivery form | Vehicle type code — meaning not confirmed |
| Mixing ratios (1:3:2 etc.) | Mixing ratio dropdown | Cement:Sand:Aggregate or another order? |
| Project abbreviations | Project list | EAG, EPSE, GIE, ACG, etc. — full names unknown |
