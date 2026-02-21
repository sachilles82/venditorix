# Benchmark Table Optimization Design

## Date: 2026-02-21

## Summary

Optimize the benchmark runs table: reorder columns, add sortable total cost column.

## Changes

### 1. Column Reorder (Blade View)

Current: Status | Szenario | Modelle | Größen | Datum
New:     Szenario | Modelle | Größen | Kosten | Status | Datum

- Szenario: `variant="strong"`, sortierbar
- Modelle: `results_count`, sortierbar
- Größen: Badges (S/M/L), nicht sortierbar
- **Kosten** (neu): `$X.XX` Format, sortierbar, `whitespace-nowrap`
- Status: Badge mit Farbe, sortierbar
- Datum: `d.m.Y H:i`, sortierbar
- Empty-State `colspan` wird auf 6 erhöht

### 2. Query (Livewire Component)

- `withSum('results', 'total_cost')` hinzufügen → erzeugt `results_sum_total_cost`
- Sortierung für `results_sum_total_cost` ermöglichen
- Anzeige: `$` + `number_format($run->results_sum_total_cost, 2)`, Fallback `$0.00`

### 3. No Model/Migration Changes

Cost aggregation via `withSum` — no schema changes needed.

## Approach

Using Eloquent `withSum` (Ansatz A) for cost aggregation: single subselect in query, no N+1 problem, sortable. Preferred over model accessor (N+1) or denormalized column (extra migration + sync logic).
