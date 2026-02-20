# Benchmark Show Page Redesign

**Date:** 2026-02-20
**Scope:** `resources/views/livewire/benchmarks/show.blade.php` + `app/Livewire/Benchmarks/Show.php`

## Problem

The current show page displays benchmark results as individual cards in a 2-3 column grid. Comparing metrics across models requires visually jumping between cards. Generated text blocks make cards tall and variable-height, making side-by-side comparison difficult.

## Design: Metrics Table + Accordion Blocks

### Section 1: Metrics Comparison Table

A horizontal comparison table with models as columns, sorted by best AI quality score (left = best, ties broken by cost).

**Columns:** One per model result, header shows model name + provider + AI quality score.

**Metric rows:**
- Tokens (prompt + completion total)
- Kosten (total cost, formatted as dollar)
- Dauer (duration in seconds)

**Quality check rows:**
- JSON valide (checkmark/x)
- A+B+C+D Struktur (checkmark/x)
- Anrede konsistent (checkmark/x)
- Belief referenziert (checkmark/x)
- Block-Anzahl korrekt (checkmark/x)

**User rating row:**
- "Meine Wertung" — 5-star rating with half steps (0.5 to 5.0), clickable in the table
- Unrated models show "—" with click affordance
- Persisted as `user_rating` decimal(2,1) on `benchmark_results`

**Visual highlights:**
- Best value per metric row gets green background (lowest tokens, lowest cost, fastest duration, highest quality)
- Running models show spinner instead of metrics
- Error models show error badge
- Sticky first column (labels) for horizontal scroll with many models

### Section 2: Generated Blocks (Accordion)

Below the table, one accordion item per model (same sort order as table).

**Accordion header:** Model name, provider, user star rating, AI quality score.

**Accordion body:** A+B+C+D blocks with colored labels:
- A: sky (blue)
- B: teal
- C: orange
- D: violet

**Default state:** All collapsed. Click header to expand.

**Special states:**
- Error models show error message instead of blocks
- Running models show spinner

## Database Change

Add `user_rating` column to `benchmark_results`:
- Type: `decimal(2,1)`, nullable
- Values: 0.5, 1.0, 1.5, 2.0, 2.5, 3.0, 3.5, 4.0, 4.5, 5.0
- Persisted via Livewire action on star click

## Component Changes

`Show.php`:
- Sort results by `quality_score` desc, then `total_cost` asc
- Add `rateResult(int $resultId, float $rating)` action
- Compute best values per metric for highlighting

## No Changes To

- `index.blade.php` (out of scope)
- `create.blade.php` (out of scope)
- Database schema for other tables
