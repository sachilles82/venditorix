# Empathy Kernel Benchmark Frontend Integration

**Datum:** 2026-02-26
**Status:** Genehmigt

## Zusammenfassung

Integration des EmpathyKernel-Systems in die Benchmark-Frontend-Komponenten (ScenarioForm, Create, Show), sodass EmpathyMaps als Pflichtfeld in Szenarien eingebunden werden und Empathy-Alignment-Scores in der Ergebnisansicht dargestellt werden.

## Entscheidungen

| Frage | Entscheidung |
|-------|-------------|
| Kernel-Quelle | EmpathyMap-Dropdown (automatischer Kernel-Build) |
| Ohne EmpathyMap? | Pflichtfeld - kein Benchmark ohne Kernel |
| Build-Zeitpunkt | Beim Speichern + Rebuild-Button im Edit-Modus |
| Show-Ansatz | Empathy-Zeile in Tabelle + aufklappbares Detail |

## Scope

- ScenarioForm: EmpathyMap-Dropdown, Kernel-Preview, Rebuild-Button
- Create: Kernel-Info bei Szenario-Auswahl
- Show: Empathy-Alignment als aufklappbare Zeile in Evaluations-Tabelle + Kernel-Info im Header

---

## 1. Datenmodell

### Migration: `add_empathy_map_id_to_benchmark_scenarios`

```
benchmark_scenarios:
  + empathy_map_id  (FK, unsignedBigInteger, nullable)
    → empathy_maps.id (constrained, nullOnDelete)
```

> **Hinweis:** nullable, damit existierende Zeilen nicht brechen. Die Validierung im
> ScenarioForm erzwingt das Feld als Pflichtfeld. `nullOnDelete` statt `cascadeOnDelete`,
> damit Szenarien erhalten bleiben wenn eine EmpathyMap geloescht wird.

`empathy_kernel_fixture` (JSON, nullable) existiert bereits.

### BenchmarkScenario Model

- Neue Relationship: `empathyMap() → BelongsTo(EmpathyMap)`
- `empathy_map_id` in `$fillable`

---

## 2. ScenarioForm Integration

### Neue Properties

```php
public ?int $empathyMapId = null;
```

### Neue Computed Properties

```php
#[Computed]
public function empathyMaps(): EloquentCollection  // alle Maps fuer User
#[Computed]
public function kernelPreview(): ?array             // on-the-fly Kernel-Build fuer Vorschau
```

### Validation

```php
'empathyMapId' => ['required', 'integer', 'exists:empathy_maps,id'],
```

### saveScenario() Erweiterung

Nach Szenario-Speichern:
1. `EmpathyMap::findOrFail($empathyMapId)` laden
2. `EmpathyKernelBuilder::build($map)` ausfuehren
3. `$scenario->update(['empathy_kernel_fixture' => $kernel->toArray()])`

### Neue Action: rebuildKernel()

Nur im Edit-Modus:
1. Lade aktuelle EmpathyMap des Szenarios
2. Baue Kernel neu
3. Speichere als `empathy_kernel_fixture`
4. Invalidiere `kernelPreview` Computed

### loadScenarioIntoForm() Erweiterung

```php
$this->empathyMapId = $scenario->empathy_map_id;
```

### Blade: Neue Sektion nach Target Audience

- `<flux:select>` Dropdown mit EmpathyMaps
- Kernel-Preview-Box (conditional, wenn `empathyMapId` gesetzt):
  - Fears (max 3, als Text)
  - Longings (max 3, als Text)
  - Mirror Tokens (Anzahl)
  - Throughline (narrativer Bogen)
- Rebuild-Button (nur wenn `scenarioMode === 'edit'`)

---

## 3. Create-Seite

### Create.php Erweiterung

```php
#[Computed]
public function selectedScenarioKernel(): ?array
```

Laedt `empathy_kernel_fixture` des gewaehlten Szenarios und gibt eine kompakte Zusammenfassung zurueck.

### Blade: Kernel-Info unter Szenario-Dropdown

Kompakte einzeilige Info: `3 Fears, 3 Longings, 12 Mirror Tokens` + Throughline.
Read-only, nur zur Information.

---

## 4. Show-Seite

### Daten-Persistenz: mirror_tokens_found

In `EvaluateBenchmarkRun`: `mirror_tokens_found` aus der Agent-Response extrahieren und im `scores` Array der `BenchmarkEvaluation` mit-speichern.

### Show.php Erweiterung

```php
#[Computed]
public function scenarioKernel(): ?array
```

### Blade: Evaluations-Tabelle

`empathy_alignment` als Zeile in der bestehenden Kriterien-Tabelle:
- Progress-Bar + Score/5 (wie andere Kriterien)
- Aufklappbar via Alpine.js `x-show`:
  - Mirror Tokens gefunden (als Badges mit Checkmarks)
  - Gefunden X von Y
  - Fears im B-Teil: X/3 verwendet
  - Longings im C-Teil: X/3 verankert

### Blade: Kernel-Info im Header

Kleiner Info-Block im Szenario-Header (gleicher Stil wie Create-Seite).

---

## 5. Tests

### ScenarioForm Feature-Test

- Szenario erstellen mit EmpathyMap → `empathy_kernel_fixture` automatisch befuellt
- Szenario ohne EmpathyMap → Validation-Fehler
- Kernel-Rebuild → Fixture aktualisiert
- Edit/Copy: `empathyMapId` korrekt geladen

### Create Feature-Test

- Szenario mit Kernel auswaehlen → Kernel-Info angezeigt
- Benchmark starten → Run + Results erstellt

### Show Feature-Test

- Evaluation mit `empathy_alignment` → Zeile in Tabelle angezeigt
- Aufklappbare Details → Mirror Tokens sichtbar
- Evaluation ohne `empathy_alignment` → Zeile nicht angezeigt

### EvaluateBenchmarkRun Feature-Test

- `mirror_tokens_found` wird im `scores` Array gespeichert

---

## Abhaengigkeiten

- `EmpathyMap` Model (existiert)
- `EmpathyKernelBuilder` Service (existiert)
- `EmpathyKernel` VO (existiert)
- `QualityEvaluatorAgent` mit `empathy_alignment` Kriterium (existiert)
- `empathy_kernel_fixture` Feld auf `BenchmarkScenario` (existiert)
