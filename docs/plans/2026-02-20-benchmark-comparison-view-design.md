# Benchmark Show Page — Model Comparison View Design

**Date:** 2026-02-20
**Goal:** Redesign the benchmark show page into an interactive model comparison tool with toggle buttons, collapsible metric sections, star ratings, and side-by-side generated examples grouped by Wirklichkeit.

**Tech Stack:** Livewire 4, Flux UI Pro v2, Tailwind CSS v4, Pest 4

---

## Layout Overview

```
┌──────────────────────────────────────────────────────┐
│ Breadcrumbs + Header (unchanged)                     │
├──────────────────────────────────────────────────────┤
│ Model Toggle Buttons (checkbox.group variant=buttons)│
│ [✓ Claude] [✓ DeepSeek] [✓ GPT-5.2] [✓ Mistral]    │
├──────────────────────────────────────────────────────┤
│ ┌────────────────────────────────────────────────┐   │
│ │ overflow-x-auto container                      │   │
│ │                                                │   │
│ │ ▼ Metriken (accordion, default expanded)       │   │
│ │ ┌────────┬────────┬────────┬────────┐          │   │
│ │ │        │Model 1 │Model 2 │Model 3 │          │   │
│ │ │Tokens  │ 10.000 │*7.000* │ 9.500  │          │   │
│ │ │Kosten  │ $0,050 │*$0,002*│ $0,030 │          │   │
│ │ │Dauer   │ 30,0s  │*20,0s* │ 25,0s  │          │   │
│ │ └────────┴────────┴────────┴────────┘          │   │
│ │                                                │   │
│ │ ▶ Qualitätsprüfungen (accordion, collapsed)    │   │
│ │ ┌────────────────┬────┬────┬────┐              │   │
│ │ │JSON valide     │ ✓  │ ✓  │ ✓  │              │   │
│ │ │A+B+C+D Struktur│ ✓  │ ✓  │ ✗  │              │   │
│ │ │...             │    │    │    │              │   │
│ │ └────────────────┴────┴────┴────┘              │   │
│ │                                                │   │
│ │ Meine Wertung (fixed, no accordion)            │   │
│ │ ┌────────┬────────┬────────┬────────┐          │   │
│ │ │Wertung │★★★★☆ 4│★★★★★ 5│★★★☆☆ 3│          │   │
│ │ └────────┴────────┴────────┴────────┘          │   │
│ └────────────────────────────────────────────────┘   │
│                                                      │
│ Generierte Beispiele (side-by-side)                  │
│ ╔════════════════════════════════════════════════╗    │
│ ║ Wirklichkeit 1                                ║    │
│ ╠────────┬──────────┬──────────┬──────────╣      │    │
│ ║ A      │ text...  │ text...  │ text...  ║      │    │
│ ║ B      │ text...  │ text...  │ text...  ║      │    │
│ ║ C      │ text...  │ text...  │ text...  ║      │    │
│ ║ D      │ text...  │ text...  │ text...  ║      │    │
│ ╠════════════════════════════════════════════════╣    │
│ ║ Wirklichkeit 2                                ║    │
│ ║ ...                                           ║    │
│ ╠════════════════════════════════════════════════╣    │
│ ║ Wirklichkeit 3                                ║    │
│ ║ ...                                           ║    │
│ ╚════════════════════════════════════════════════╝    │
└──────────────────────────────────────────────────────┘
```

---

## Section Details

### 1. Header (no change)

Breadcrumbs, scenario name, status badge, industry/product/date.

### 2. Model Toggle Buttons

- Flux `checkbox.group variant="buttons"` for multi-select toggle
- Livewire property `$selectedModels` (array of result IDs, all active on load)
- `toggleModel(int $resultId)` action
- Only selected models appear in comparison columns below

### 3. Comparison Area (horizontally scrollable)

Single `overflow-x-auto` container containing:

**Accordion 1: "Metriken" (default expanded)**
- Table with sticky first column (label)
- Rows: Tokens, Kosten, Dauer
- Best value per row highlighted green (`bg-green-50`)
- Running models: spinner, error/failed models: error badge

**Accordion 2: "Qualitätsprüfungen" (default collapsed)**
- Table with sticky first column
- Rows: JSON valide, A+B+C+D Struktur, Anrede konsistent, Belief referenziert, Block-Anzahl korrekt
- Check/X icons per cell

**Footer: "Meine Wertung" (not collapsible)**
- Whole-star rating (1-5), clickable
- Current rating value displayed next to stars
- Calls `rateResult(resultId, rating)` via Livewire

### 4. Generated Examples (side-by-side, grouped by Wirklichkeit)

- 3 Wirklichkeit groups, each visually separated with a heading
- Per Wirklichkeit: table with ABCD rows, one column per active model
- Block type badges with existing colors (A=sky, B=teal, C=orange, D=violet)
- No model name repetition (already in column header)
- Blocks extracted from `generated_blocks` array: indices 0-3 = W1, 4-7 = W2, 8-11 = W3

---

## Component Changes

### Show.php

- New property: `public array $selectedModels = []`
- Init in `mount()`: populate with all result IDs
- New computed: `selectedResults()` — filters `results()` by `$selectedModels`
- New computed: `groupedBlocks()` — groups generated_blocks by Wirklichkeit number
- `toggleModel(int $resultId)` method — adds/removes from `$selectedModels`
- Simplify `rateResult()` to accept whole numbers 1-5

### show.blade.php

- Model toggle: `flux:checkbox.group variant="buttons"`
- Comparison: `flux:accordion transition` with 2 items
- Metrics table with sticky labels, green highlights
- Quality checks table with check/x icons
- Star rating row (fixed footer)
- Examples section with Wirklichkeit grouping
- Everything inside `overflow-x-auto` container

---

## Data Structure

`generated_blocks` is a flat array of 12 objects (3 Wirklichkeiten x 4 ABCD blocks):

```json
[
  {"block_type": "A", "label": "Startsequenz Wirklichkeit 1", "content": "..."},
  {"block_type": "B", "label": "Wahrnehmungsbrücke Wirklichkeit 1", "content": "..."},
  {"block_type": "C", "label": "Volksglaubenssatz Wirklichkeit 1", "content": "..."},
  {"block_type": "D", "label": "Bestätigungstag Wirklichkeit 1", "content": "..."},
  {"block_type": "A", "label": "Startsequenz Wirklichkeit 2", "content": "..."},
  ...
]
```

Grouping logic: chunk by 4 (each Wirklichkeit = 4 consecutive blocks ABCD).
