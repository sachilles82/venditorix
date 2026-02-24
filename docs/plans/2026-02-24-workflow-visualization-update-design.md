# Workflow-Visualisierung Update - Design

**Datum:** 2026-02-24
**Scope:** Vollstaendige Restrukturierung (Ansatz C) - Kernkomponenten des Stage01-Flows
**Datei:** `resources/views/workflow.blade.php`

## Kontext

Die Workflow-Visualisierung wurde durch 4 parallele Analyse-Agenten gegen die aktuelle Codebase verglichen. Es wurden Abweichungen in allen 9 inhaltlichen Tabs gefunden. Tab 10 (Update-Prompt) bleibt unveraendert.

## Entscheidungen

- **Nur Kernkomponenten:** Auxiliaere Models (User, Industry, Product, AiProviderSetting, AiModelPrice) und Settings-Livewire-Komponenten werden NICHT als eigene Karten hinzugefuegt. Counts in Tab 1 werden aktualisiert.
- **Bestehende Styling-Konventionen beibehalten:** Dark-Mode-Klassen, Farbschema, Tab-Struktur bleiben erhalten.
- **Neue Kern-Features dokumentieren:** Correction-Loop, transformResponse, enrichBeliefsWithReframeLogic, CertificationResult.

## Aenderungen pro Tab

### Tab 1: Uebersicht

| Aenderung | Alt | Neu |
|-----------|-----|-----|
| Pfad 2 Ausfuehrung | `Concurrency::defer() (inline, kein Queue)` | `Queue Dispatch (async, parallel)` |
| Agents Count | 5 | 5 (unveraendert) |
| Jobs Count | 3 | 3 (unveraendert) |
| Services Count | 2 | 2 (unveraendert) |
| Models Count | 9 | 16 (+Industry, Product, User, AiProviderSetting, AiModelPrice, GenerationLog, StageLibraryExample) |
| Enums Count | 12 | 14 (+BenchmarkResultStatus, GenerationType) |
| Livewire Count | 5 | 18 (+Index-Seiten, Edit, ScenarioForm, Settings, etc.) |
| Architektur-Prinzipien | 6 Prinzipien | +Self-Correction, +Response Transformation |

### Tab 2: Script-Flow

| Step | Aenderung |
|------|-----------|
| NEU Step 6.5 | **Correction-Loop:** BenchmarkQualityChecker score < 4.0 → Blocks loeschen, correctionFeedback generieren, Agent erneut aufrufen (max 2 Runden) |
| Step 7 | +CertificationResult Objekt, +fuchs_ritterschlag Feld auf Blocks |
| Step 8 | +Error-Fall: Stage→Pending, Script→Error bei Totalausfall |

### Tab 3: Benchmark-Flow

| Stelle | Alt | Neu |
|--------|-----|-----|
| Phase 2 Step 1 Ausfuehrung | `Concurrency::defer()` | `RunBenchmarkModel::dispatch() (Queue)` |
| Phase 2 Step 1 Zeilenref | `Show.php:203` | `Show.php:330` |
| Phase 2 Step 1 Detail | "NICHT Queue!" | Entfernen - IST Queue |
| Phase 3 Step 1 Ausfuehrung | `Concurrency::defer()` | `EvaluateBenchmarkRun::dispatch() (Queue)` |
| Phase 3 Step 1 Zeilenref | `Show.php:182` | `Show.php:183` |
| Vergleichstabelle Benchmark-Spalte | `Concurrency::defer() (inline)` | `Queue Dispatch (async, parallel)` |

### Tab 4: Agents

**StageAgent:**
- +`transformResponse(array $response): array` Methode (default: return $response)
- +`Promptable` Trait
- `instructions()` Signatur: `string` → `Stringable|string`

**Stage01WarmUpAgent:**
- Schema komplett neu: `wirklichkeiten` mit `a`, `b`, `c`, `d` String-Feldern (statt `blocks` mit `block_type/label/content/sort_order`)
- +`transformResponse()` - Wandelt wirklichkeiten→blocks Format
- +`loadLayerAwareExamples()` - Max 2 pro Layer, max 6 total
- +`fallbackFewShots()` - 2 Messages (1 User + 1 Assistant), nicht "3 Hardcoded"
- messages() Beschreibung: "StageLibraryExample (max 5)" → "loadLayerAwareExamples() (max 2 pro Layer, max 6)"

**ScriptOrchestratorAgent:**
- +`enrichBeliefsWithReframeLogic()` Methode
- `generate()` Signatur: 3 → 4 Parameter (+`?string $correctionFeedback`)
- +`transformResponse()` Aufruf auf Agent-Response

**QualityEvaluatorAgent:**
- REJECT-Kriterien: 3 → 4 (Dornen-Verletzung, Szenario-Verweigerung, Angst-Trigger, Struktur-Bruch)

**ReframeLogicAgent:**
- Goldene Regel: 3 → 4 Schritte (Nie negieren, Abstraktions-Lift, Interessens-Gleichlauf, Naturgesetz)
- Few-Shot: 1 → 2 Beispiele (+Software-Chaos-Belief)

**NEU: CertificationResult**
- Value Object: `bool $passed`, `float $score`, `string $critique`, `bool $isCertified`, `array $vagueTerms`

### Tab 5: Datenmodell

| Model | Aenderung |
|-------|-----------|
| StageBlock | +`original_content` (text), +`fuchs_ritterschlag` (text nullable), +`embedding` (JSON) |
| Belief | +`user_id` (nullable FK User), +`user()` Relation, ENTFERNE `benchmarkScenarios()` |
| BenchmarkResult | +`started_at` (timestamp), +`raw_output` (JSON), +`error_message` (text) |
| ScriptStage | +`name` (string) |
| TargetAudience | Eigene Model-Karte mit Feldern: name, role, age_group, description, user_id |
| GenerationLog | Neue Karte: script_stage_id, generation_type, ai_provider, ai_model, tokens, cost, duration_ms |
| StageLibraryExample | Neue Karte: stage_number, speech_type, example_number, block_a/b/c/d, full_text, category, example_context, psychological_layer |

### Tab 6: Enums

5 neue Enum-Karten:

| Enum | Cases |
|------|-------|
| ScriptStatus | Draft, Generating, Complete, Error |
| StageStatus | Pending, Generating, Generated, Edited |
| BenchmarkRunStatus | Pending, Running, Completed, Failed |
| BenchmarkResultStatus | Pending, Running, Completed, Failed, Error |
| GenerationType | Initial, StageRegen, ExampleRegen, BlockRegen |

### Tab 7: A+B+C+D Formel

| Aenderung | Alt | Neu |
|-----------|-----|-----|
| Wahrnehmungsbruecken | 6 Techniken (Erfahrungsfrage, Emotionaler Zustand, Szenario-Aufbau, Charakter-Attribution, Bedingungs-Bruecke, Kontext-Bruecke) | 3 Techniken (Erfahrungs-Szenario, Wunsch-Szenario, Alltags-Szenario) |
| D-Bestaetigungstag | "stimmts?" | "stimmt's?" |

### Tab 8: Qualitaetspipeline

| Aenderung | Alt | Neu |
|-----------|-----|-----|
| REJECT-Kriterien Anzahl | 3 | 4 |
| REJECT-Kriterien | Falsche Reihenfolge, Nein-Provokation, Negativer Reframe | Dornen-Verletzung, Szenario-Verweigerung, Angst-Trigger, Struktur-Bruch |
| REJECT-Wirkung | "automatisch 1 Punkt" | "Maximal 1-2 Punkte im Overall-Score" |
| Vague Terms Liste | Qualitaet, Service, Innovation, Loesung, Mehrwert, Kompetenz, Nachhaltigkeit, Effizienz, Optimierung, Exzellenz | Qualitaet, Service, Sicherheit, Innovation, Nachhaltigkeit, zeitnah (+ "und weitere" Badge) |

### Tab 9: Code-Trace

**Zeilenreferenzen aktualisieren:**

| Step | Alt | Neu |
|------|-----|-----|
| 3 (orchestrator->generate) | 58-62 | 67-72 |
| 5 (Provider/Model) | ScriptOrchestratorAgent:33-34 | :31-32 |
| 6 (instructions) | Stage01WarmUpAgent:27-249 | :27-265 |
| 8 (messages) | Stage01WarmUpAgent:340-456 | :268 (messages), :336 (fallback) |
| 9 (AI-Aufruf) | ScriptOrchestratorAgent:36-40 | :47-51 |
| 11 (Response parsen) | ScriptOrchestratorAgent:42-46 | :55-60 |
| 12 (blocks create) | GenerateScriptStage:70-72 | :81-83 |
| 13 (generated_text) | GenerateScriptStage:77-80 | :104-107 |
| 15 (stage update) | GenerateScriptStage:94-103 | :121-130 |
| 16 (certifyBlocks) | GenerateScriptStage:75 | :85 |
| 17 (Script-Status) | GenerateScriptStage:116-122 | :143-149 |

**Inhaltliche Aenderungen:**
- Step 10: AI-Schema von `blocks` → `wirklichkeiten` mit a/b/c/d
- Neuer Step nach 11: `transformResponse()` wandelt wirklichkeiten→blocks
- Neuer Step: Correction-Loop (nach Block-Speicherung, vor Finalisierung)
- sort_order im Block-Diagramm: 0,1,2,3 wiederholt → 0-11 global aufsteigend
- Benchmark-Abweichung: Concurrency→Queue

## Implementierungs-Strategie

Die Datei hat ~2007 Zeilen. Aenderungen werden tab-weise durchgefuehrt mit parallelen Agenten:
- Agent-Team A: Tab 1 + Tab 2 + Tab 3 (Uebersicht + Flows)
- Agent-Team B: Tab 4 (Agents - groesste Aenderungen)
- Agent-Team C: Tab 5 + Tab 6 (Datenmodell + Enums)
- Agent-Team D: Tab 7 + Tab 8 + Tab 9 (Formel + Qualitaet + Trace)
