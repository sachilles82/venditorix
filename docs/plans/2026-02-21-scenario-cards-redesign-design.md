# Scenario Cards Redesign

## Date: 2026-02-21

## Summary

Remove scenario cards from the benchmark index page and redesign the scenario selection on the create page using Flux radio cards with custom content.

## Changes

### 1. Index Page (`index.blade.php` + `Index.php`)

- Remove the entire "Szenarien" section: heading, badge count, empty state, scenario card grid, and the separator below it.
- Remove `scenarios()` computed property and `deleteScenario()` method from `Index.php`.
- The index page retains only: Page Header + "Letzte Benchmark-Läufe" section.

### 2. Create Page (`create.blade.php`)

Replace the current `flux:radio.group` for scenarios (with accordion details) with a simpler radio card layout:

- `variant="cards"` + `:indicator="false"` for clickable cards without radio dots.
- No accordion — badges (Industry, Product, Formality, Customer Mood) are directly visible.
- No "Seeded" badge.
- Green "Ausgewählt" badge appears when a scenario is selected (`@if($scenarioId == $scenario->id)`).
- Layout: heading + badge row per card, with the green badge right-aligned.

### 3. PHP Changes

- `Index.php`: Remove `scenarios()` computed property and `deleteScenario()` method.
- `Create.php`: No changes needed — `scenarioId` and `scenarios()` already exist and work with `wire:model.live`.

## Approach

Chosen: Flux `radio.group variant="cards"` with custom slot content (Ansatz B).

Trade-off vs. Ansatz A (label/description props): Slightly more markup but preserves visual badge chips for metadata, which is more scannable than plain text descriptions.
