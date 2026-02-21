# Scenario Filter Fix & Cost Charts Design

## Date: 2026-02-21

## Summary

Fix the scenarioFilter bug, make the filter affect both tabs (runs + charts), and add cost visualizations to the scripts index page.

## Changes

### 1. Bug Fix: scenarioFilter Union-Type (`Index.php`)

- Change `public int|string $scenarioFilter = '';` to `public string $scenarioFilter = '';`
- Union types with `#[Url]` cause PropertyNotFoundException during Livewire snapshot hydration in browser

### 2. Benchmarks Index: Scenario Filter for Both Tabs

- Move the scenario filter dropdown from inside the "Läufe" tab to above both tabs (between tab navigation and content)
- The filter stays on `Index.php` as `$scenarioFilter` with `#[Url]`
- Pass filter value to Charts component: `<livewire:benchmarks.charts :scenarioFilter="$scenarioFilter" />`
- Charts component receives `$scenarioFilter` property and filters its queries accordingly (filter by scenario's runs)
- Both the runs table and charts respond to the same scenario filter

### 3. Scripts Index: Cost Visualizations

- Add a 2-column grid above the script cards (only shown when scripts exist)
- Left (1/3): `flux:card` with total cost sum across all scripts
- Right (2/3): `flux:card` with bar chart showing cost per AI model
- New computed property `costPerModel()` on Scripts\Index component
- New computed property `totalCost()` on Scripts\Index component
- Data source: Script stages `total_cost` grouped by `ai_provider` + `ai_model`
