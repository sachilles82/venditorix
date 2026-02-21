# Benchmark Charts Design

**Date:** 2026-02-21
**Feature:** Grouped bar charts on benchmark index page for model comparison

## Goal

Add interactive charts to the benchmark index page showing key performance metrics across AI models. Default view aggregates all completed runs; a dropdown allows selecting a specific run.

## Architecture

**New Livewire component:** `App\Livewire\Benchmarks\Charts`
**View:** `resources/views/livewire/benchmarks/charts.blade.php`
**Embedding:** `<livewire:benchmarks.charts />` in index view, between header and scenarios section.

## Component State

- `selectedRunId` (nullable int) — `null` = all runs aggregated (default), value = specific run
- Computed `chartData` — prepared data arrays for all 5 charts
- Computed `availableRuns` — list of completed BenchmarkRuns for dropdown

## Data Aggregation

**All Runs (default):**
- Group by `ai_provider:ai_model`
- Per model: `AVG(total_cost)`, `AVG(duration_ms)`, `AVG(quality_score)`, `AVG(prompt_tokens)`, `AVG(completion_tokens)`
- Only `Completed` results included

**Specific Run:**
- Direct values from BenchmarkResults of selected run
- Grouped by model

**Data format for Flux Charts:**
```php
[
    ['model' => 'Claude Sonnet 4.6', 'cost' => 0.0045, 'duration' => 2340, ...],
    ['model' => 'GPT-5.1', 'cost' => 0.0062, 'duration' => 1890, ...],
]
```

## Charts (5 total)

### 1. Overview Chart (Grouped Bar, full width)
- Kosten, Dauer, Qualität normalized to 0-100% for cross-dimension comparison
- X-axis: models, Legend: Kosten / Dauer / Qualität
- Normalization: each metric scaled relative to max value in dataset

### 2. Kosten Chart (Bar)
- `total_cost` in EUR per model
- Y-axis with `€` prefix
- Tooltip with exact value

### 3. Geschwindigkeit Chart (Bar)
- `duration_ms` per model
- Y-axis in ms
- Lower bar = better

### 4. Qualität Chart (Bar)
- `quality_score` (0-5) per model
- Y-axis 0-5, tick-end="5"
- Higher bar = better

### 5. Token-Nutzung (Stacked Bar)
- `prompt_tokens` + `completion_tokens` stacked per model
- Legend: Prompt / Completion

## Layout

- Overview chart: full width at top
- Charts 2-5: 2-column grid (`sm:grid-cols-2`)
- Responsive: single column on mobile
- Run filter dropdown: top-right of charts section

## UI Elements

- **Section header:** "Modell-Vergleich" with subtext
- **Run filter:** Flux select/dropdown — "Alle Läufe" (default) + completed runs with scenario name and date
- **Empty state:** Info message when no completed results exist
- **Colors per provider:** Anthropic=violet, OpenAI=green, Google=blue, DeepSeek=amber, Mistral=rose

## Technology

- Flux UI Pro `flux:chart.*` components (SVG-based, zero dependencies)
- Chart types: `flux:chart.bar`, `flux:chart.group`, `flux:chart.stack`
- Formatting: `Intl.NumberFormat` for currency/numbers
- Dark mode supported via Tailwind `dark:` prefix

## Testing

Feature tests for the Charts component:
- Renders correctly with completed benchmark data
- Renders empty state when no data exists
- Run filter changes displayed data
- Aggregation calculates correct averages
- Normalization for overview chart produces values 0-100
