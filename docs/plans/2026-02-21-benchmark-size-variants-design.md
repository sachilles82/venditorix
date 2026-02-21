# Benchmark Size Variants — Design

## Zusammenfassung

Ermöglicht die Auswahl mehrerer Generierungslängen (Kurz/Mittel/Lang) beim Erstellen eines Benchmarks. Jede Modell×Size-Kombination wird als separater API-Call ausgeführt. In der Show-View kann per Radio-Button zwischen den Sizes gewechselt werden — die gesamte Seite (Metriken, Qualität, Antworten) filtert nach der gewählten Size.

## Ansatz

`example_size` als Feld auf `BenchmarkResult` (Ansatz 1). Jedes Result hat eigene Metriken pro Size. Separate API-Calls pro Size garantieren Qualität.

## Datenmodell

### Migration: `example_size` auf `benchmark_results`

- Neues `string` Feld `example_size` (nullable für Abwärtskompatibilität)
- Werte: `kurz`, `mittel`, `lang` (nutzt bestehendes `ExampleSize` Enum)

### Migration: `selected_sizes` auf `benchmark_runs`

- Neues `json` Feld `selected_sizes`
- Speichert welche Sizes beim Erstellen gewählt wurden (z.B. `["kurz", "lang"]`)

### Result-Erstellung

```
Gewählte Modelle: [claude-sonnet, gpt-4o]
Gewählte Sizes:   [kurz, lang]

→ 4 BenchmarkResults:
  1. claude-sonnet + kurz
  2. claude-sonnet + lang
  3. gpt-4o + kurz
  4. gpt-4o + lang
```

## Create-View UI

### Szenario-Auswahl — `flux:radio.group variant="cards"`

- `flux:radio.group wire:model.live="scenarioId" variant="cards" class="flex-col"`
- Jede `flux:radio` zeigt: Name als `label`, Branche + Produkt als `description`
- Ausklappbare Details via `flux:accordion` (Zielgruppe, Stimmung, Anrede, Redetyp als Badges)

### Size-Auswahl — `flux:checkbox.group variant="cards"`

- Neuer Step 2: "Generierungslänge wählen"
- `flux:checkbox.group wire:model.live="selectedSizes" variant="cards" class="max-sm:flex-col"`
- Drei Checkboxen mit Icons:
  - `icon="bolt"` Kurz — "Prägnanter Einzeiler — Telefonakquise"
  - `icon="document-text"` Mittel — "Kompakter Absatz — Standard-Verkaufsgespräche"
  - `icon="book-open"` Lang — "Volle Mini-Geschichte — ausführliche Beratung"
- Default: `['mittel']`, Validation `min:1`

### Modell-Auswahl — Provider-Cards wie Settings

- Step 3, Provider-Gruppen in `flux:accordion`
- Pro Modell eine klickbare Card: Label, Status-Badge (Current/Legacy/Preview), Blended Price `$X.XX/1M`, Input/Output-Preise
- Selektierte Modelle bekommen grünen Border

### Submit-Button

- "Benchmark starten (6 Kombinationen)" — `count(selectedModels) × count(selectedSizes)`

## Show-View UI

### Size-Filter — `flux:radio.group variant="segmented"`

- Zwischen Model-Toggle-Buttons und Vergleichstabelle
- `flux:radio.group wire:model.live="selectedSize" variant="segmented" size="sm"`
- Zeigt nur die Sizes die im Run gewählt wurden
- Default: erste verfügbare Size

### Filterverhalten

- `selectedSize` filtert die gesamte Seite: Metriken, Qualitätsprüfungen, Wertung, Generierte Antworten
- `bestValues` werden pro Size berechnet
- Model-Toggle-Buttons zeigen nur Models mit Results für die aktuelle Size
- Beim Size-Wechsel werden `selectedModels` auf alle Models der neuen Size zurückgesetzt

### Abwärtskompatibilität

- Alte Runs ohne `selected_sizes`: Size-Radio ausgeblendet, Verhalten wie bisher

## Backend-Logik

### Create-Component

- Neue Property `public array $selectedSizes = ['mittel']`
- Validation: `selectedSizes` → `required|array|min:1`, `selectedSizes.*` → `string|in:kurz,mittel,lang`
- `BenchmarkRun` bekommt `selected_sizes` JSON-Feld
- Verschachtelte Schleife: `foreach selectedModels × selectedSizes` → ein Result pro Kombination mit `example_size`

### RunBenchmarkModel Job

- Liest `$this->result->example_size` (ExampleSize Enum via Cast)
- Übergibt es an `$orchestrator->resolveAgent()` statt `$this->scenario->example_size`

### Show-Component

- Neue Property `public ?string $selectedSize = null`
- `mount()`: Setzt `selectedSize` auf erste Size aus `$benchmarkRun->selected_sizes`
- Computed `results()`: Filtert nach `example_size` wenn `selectedSize` gesetzt
- `selectedModels` wird beim Size-Wechsel zurückgesetzt
- Neue Computed `availableSizes()`: Gibt `$benchmarkRun->selected_sizes` zurück

### BenchmarkResult Model

- Neuer Cast: `example_size` → `ExampleSize` Enum
