# Benchmark Index Table Redesign

## Summary

Replace the card-based list of benchmark runs on the index page with a professional Flux UI Pro `flux:table` component featuring sortable columns, filters, and configurable pagination (10/20/50).

## Current State

- Card-based list showing last 20 runs via `#[Computed]` property
- No filtering, sorting, or pagination
- Each card shows: status badge, scenario name, model count, relative date

## Design

### Table Columns

| Column | Key | Sortable | Content |
|--------|-----|----------|---------|
| Status | `status` | Yes | Colored `flux:badge` with status label |
| Szenario | `scenario.name` | Yes (join-based) | Scenario name text |
| Modelle | `results_count` | Yes | Count of results |
| Größen | `selected_sizes` | No | Small badges (K/M/L) |
| Datum | `created_at` | Yes (default desc) | Formatted `d.m.Y H:i` |

### Filters (above table, inline row)

| Filter | Component | Binding | Values |
|--------|-----------|---------|--------|
| Search | `flux:input` with search icon | `wire:model.live.debounce.300ms="search"` | Free text, searches scenario name |
| Status | `flux:select` | `wire:model.live="statusFilter"` | All / Pending / Running / Completed / Failed |
| Szenario | `flux:select` | `wire:model.live="scenarioFilter"` | All / list of existing scenarios |
| Pro Seite | `flux:select` | `wire:model.live="perPage"` | 10 / 20 / 50 |

### Pagination

- Built-in via `flux:table :paginate="$this->runs"`
- Uses Livewire `WithPagination` trait
- Resets to page 1 when filters change

### Row Interaction

- Each `flux:table.row` wraps content in navigation to detail page
- Hover effect via Tailwind classes on row
- Click navigates to `route('benchmarks.show', $run)` via `wire:navigate`

### Livewire Component (`Index.php`)

New public properties:
```php
public string $search = '';
public string $statusFilter = '';
public string $scenarioFilter = '';
public int $perPage = 10;
public string $sortBy = 'created_at';
public string $sortDirection = 'desc';
```

Computed property `runs()` replaces `recentRuns()`:
- Returns paginator instead of Collection
- Applies search, status, and scenario filters
- Applies sorting
- Uses `withCount('results')` for model count column
- Eager loads `scenario`

`sort($column)` method toggles sort direction.

All filter properties reset pagination via `$this->resetPage()` (Livewire updatedX hooks).

New computed `scenarios()` for the scenario filter dropdown.

### Empty State

- Preserved: when no runs exist at all, show the current empty state with CTA
- When filters produce no results, show a simpler "no results" message

### Page Header

- Keep existing header (icon, heading, subtext, "Benchmark starten" button)
- Filters sit between header/separator and table
