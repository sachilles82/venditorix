# Phase 2: AI Benchmark Tool — Design

## Ziel

Ein Benchmark-Tool das verschiedene KI-Modelle anhand vordefinierter Verkaufsscript-Szenarien vergleicht. Misst Output-Qualitaet, Token-Verbrauch, Kosten und Geschwindigkeit. Ergebnisse werden persistent gespeichert.

## Voraussetzung

Phase 1 (AI Pricing & Token Tracking) muss implementiert sein — insbesondere `GenerationLog` und aktualisierte Modell-Preise.

## Architektur

Queued Jobs pro Modell. Jedes ausgewaehlte Modell bekommt einen eigenen Queue-Job. Livewire pollt auf Fortschritt (`wire:poll.2s`). Fehler pro Modell sind isoliert.

## Datenmodell

### `benchmark_scenarios`

Vordefinierte Testkontexte (geseedet + CRUD-UI):

```
id, name, description, industry_id, product_id, target_audience_id,
formality (enum), customer_mood (enum), speech_type (enum),
is_seeded (bool), created_at, updated_at
```

- Foreign Keys: `industry_id`, `product_id`, `target_audience_id`
- Pivot: `belief_benchmark_scenario` (benchmark_scenario_id, belief_id)
- `is_seeded` markiert Seeder-Eintraege

### `benchmark_runs`

Ein Benchmark-Lauf (User waehlt Szenario + Modelle):

```
id, user_id, benchmark_scenario_id,
status (pending/running/completed/failed),
created_at, updated_at
```

### `benchmark_results`

Pro Modell ein Ergebnis innerhalb eines Runs:

```
id, benchmark_run_id, ai_provider, ai_model,
status (pending/running/completed/failed/error),
prompt_tokens, completion_tokens, total_cost,
duration_ms, raw_output (json), generated_blocks (json),
quality_score (decimal 3,1), quality_details (json),
error_message (text nullable),
created_at, updated_at
```

`quality_details` JSON:
```json
{
    "has_valid_json": true,
    "has_abcd_structure": true,
    "formality_consistent": true,
    "belief_referenced": true,
    "block_count_correct": true,
    "score": 5
}
```

`generated_blocks` JSON:
```json
[
    {"block_type": "A", "label": "Startsequenz", "content": "..."},
    {"block_type": "B", "label": "Wahrnehmungsbruecke", "content": "..."},
    {"block_type": "C", "label": "Volksglaubenssatz", "content": "..."},
    {"block_type": "D", "label": "Bestaetigungstag", "content": "..."}
]
```

## Routen

- `GET /benchmarks` — Index (Szenarien-CRUD + Run-Historie)
- `GET /benchmarks/create` — Run konfigurieren & starten
- `GET /benchmarks/{benchmarkRun}` — Ergebnis-Ansicht

Sidebar: Neuer Eintrag "Benchmarks" unter "Meine Scripts".

## Livewire Components

### `Benchmarks\Index`

- Szenarien-Liste mit CRUD (erstellen, bearbeiten, loeschen)
- Run-Historie (letzte 20 Runs) mit Status-Badge
- Button "Neuen Benchmark starten" → Create-Seite

### `Benchmarks\Create`

- Szenario-Dropdown (alle verfuegbaren Szenarien)
- Modell-Multi-Select (Checkboxen, gruppiert nach Provider)
- Nur aktive Provider mit API-Key anzeigen
- "Benchmark starten" → BenchmarkRun erstellen, BenchmarkResults (pending) fuer jedes Modell, Jobs dispatchen, redirect zur Show-Seite

### `Benchmarks\Show`

- Karten nebeneinander, eine pro Modell
- Jede Karte zeigt:
  - Provider/Modell-Label + Status-Badge
  - Generierter Text (A+B+C+D Bloecke farbig markiert)
  - Metriken-Zeile: Input/Output Tokens, Kosten, Dauer
  - Qualitaets-Score (5 Kriterien mit Haken/Kreuz Icons)
- `wire:poll.2s` solange nicht alle Results completed/failed/error
- Polling stoppt automatisch

## Queue-Job: `RunBenchmarkModel`

```
RunBenchmarkModel(BenchmarkResult $result, BenchmarkScenario $scenario)
```

1. Setzt `result.status = running`
2. Baut temporaeres Script-Objekt aus Szenario (in-memory, nicht in DB)
3. Nutzt `ScriptOrchestratorAgent::resolveAgent()` + `$agent->prompt()`
4. Misst Dauer via `microtime(true)`
5. Extrahiert Usage (promptTokens, completionTokens) und Meta (provider, model)
6. Berechnet Kosten via `AiProviderService::calculateCost()`
7. Fuehrt `BenchmarkQualityChecker` aus
8. Speichert alles in `benchmark_results`, setzt `status = completed`
9. Prueft ob alle Results des Runs fertig → setzt `benchmark_runs.status = completed`

Bei Fehler: `status = error`, `error_message` speichern, Run nicht blockieren.

## Qualitaetspruefung: `BenchmarkQualityChecker`

Regelbasierter PHP-Service. 5 Kriterien, je 1 Punkt:

1. **JSON-Validitaet** — Response wurde als Structured Output geparst (kein Exception)
2. **A+B+C+D Struktur** — Output enthaelt Bloecke mit Typen A, B, C, D (in dieser Reihenfolge pro Beispiel)
3. **Anrede-Konsistenz** — Wenn Szenario `Sie`: kein `du/dein/dir/dich` (case-insensitive). Wenn `Du`: kein `Sie/Ihnen/Ihr` im Anrede-Kontext
4. **Belief-Referenz** — C-Block (Volksglaubenssatz) enthaelt Woerter aus mindestens einem zugewiesenen Belief (3+ Wort-Overlap nach Stoppwort-Filterung)
5. **Block-Anzahl** — Anzahl Beispiele stimmt mit Vorgabe ueberein (default 3 = 12 Bloecke)

Score: 0-5, gespeichert als `quality_score` und `quality_details` (JSON mit boolean pro Kriterium).

## Seeder: `BenchmarkScenarioSeeder`

5-10 Szenarien mit realistischen Kombinationen:

1. Versicherung + BU-Versicherung + Skeptischer Kunde 50-59 + Sie
2. Finanzberatung + Altersvorsorge + Interessierter Kunde 30-39 + Sie
3. Immobilien + Eigentumswohnung + Neutraler Kunde 40-49 + Sie
4. Automobil + Neuwagen + Ablehnender Kunde 25-29 + Du
5. IT-Dienstleistung + Cloud-Migration + Skeptischer Kunde 40-49 + Sie

Jedes mit 2-3 passenden Beliefs aus den bestehenden Daten.

## Nicht im Scope

- KI-basierte Qualitaetsbewertung (nur regelbasiert)
- Export-Funktionen (CSV, PDF)
- Aggregierte Statistiken ueber mehrere Runs
- Budget-Caps fuer Benchmark-Kosten
