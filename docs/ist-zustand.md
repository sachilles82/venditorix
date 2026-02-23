# Venditorix - Ist-Zustand Dokumentation

> **Stand:** 2026-02-23
> **Projekt:** Venditorix - KI-gesteuerte Verkaufsskript-Generierung auf Basis kybernetischer Verkaufstechnik
> **Stack:** Laravel 12, Livewire 4, Tailwind CSS 4, Flux UI Pro 2

---

## Inhaltsverzeichnis

1. [Projektueberblick](#1-projektueberblick)
2. [AI Agents Architektur](#2-ai-agents-architektur)
3. [Livewire Komponenten](#3-livewire-komponenten)
4. [Datenmodell (Eloquent Models)](#4-datenmodell-eloquent-models)
5. [Service-Schicht](#5-service-schicht)
6. [Datenbankstruktur](#6-datenbankstruktur)
7. [Konfiguration](#7-konfiguration)

---

## 1. Projektueberblick

Venditorix ist eine Webanwendung zur KI-gestuetzten Generierung von Verkaufsskripten basierend auf der **kybernetischen Verkaufstechnik (NK POS)**. Das System besteht aus zwei Hauptbereichen:

1. **Script-Generator** - Generiert Verkaufsskripte in 12 Stufen (aktuell implementiert: Stufe 1 "Aufwaermphase und Vertrauensaufbau")
2. **Benchmark-System** - Vergleicht verschiedene KI-Modelle hinsichtlich Qualitaet, Kosten und Geschwindigkeit

### Kernkonzepte

- **Scripts** bestehen aus bis zu 12 **Stages** (Verkaufsstufen)
- Jede Stage enthaelt **Blocks** im A+B+C+D Format (Startsequenz + Wahrnehmungsbruecke + Volksglaubenssatz + Bestaetigungstag)
- **Beliefs** (Kundenbedenken/Glaubenssaetze) werden in drei Scopes verwaltet: General, Industry, Product
- **Branchen, Produkte, Zielgruppen** koennen global (vorseeded) oder benutzerdefiniert sein
- Mehrere **AI-Provider** werden unterstuetzt mit Failover-Chain und konfigurierbarer Prioritaet

---

## 2. AI Agents Architektur

**Verzeichnis:** `app/Ai/Agents/`

### 2.1 Uebersicht

Das System implementiert eine zweistufige Agent-Architektur:
- **Generierung:** ScriptOrchestratorAgent -> StageAgent (abstrakt) -> Stage01WarmUpAgent (konkret)
- **Bewertung:** QualityEvaluatorAgent (unabhaengig)

### 2.2 ScriptOrchestratorAgent

**Datei:** `app/Ai/Agents/ScriptOrchestratorAgent.php`

Zentraler Einstiegspunkt fuer die Textgenerierung. Entscheidet welcher konkrete Agent fuer welche Stage verwendet wird.

| Methode | Beschreibung |
|---------|-------------|
| `resolveAgent(Script, int, int, ExampleSize): StageAgent` | Factory-Methode: gibt konkreten Agent basierend auf Stage-Nummer zurueck (aktuell: nur Stage 1) |
| `generate(Script, int, int, ExampleSize): array` | Orchestriert: Agent instanziieren -> Provider aufloesen -> prompt() aufrufen -> Response strukturieren |

**Abhaengigkeiten:** `AiProviderService`

**Rueckgabe von `generate()`:**
```
{ reasoning, blocks, usage, meta }
```

### 2.3 StageAgent (abstrakt)

**Datei:** `app/Ai/Agents/StageAgent.php`

Abstrakte Basisklasse fuer alle Stage-spezifischen Agents.

**Interfaces:** `Agent`, `Conversational`, `HasStructuredOutput` (Laravel AI)
**Traits:** `Promptable`

| Methode | Beschreibung |
|---------|-------------|
| `abstract stageNumber(): int` | Stage-Nummer |
| `abstract instructions(): string` | System-Instruktionen fuer den Agent |
| `abstract messages(): iterable` | Message-Historie / Few-Shot-Examples |
| `abstract schema(JsonSchema): array` | Strukturiertes Output-Schema |
| `protected scriptContext(): string` | Generiert Kontext-Text aus Script (Branche, Produkt, Zielgruppe, Beliefs nach Scope) |

### 2.4 Stage01WarmUpAgent

**Datei:** `app/Ai/Agents/Stage01WarmUpAgent.php`

Konkrete Implementation fuer Stage 1 - "Aufwaermphase und Vertrauensaufbau". Generiert "unbestreitbare Wirklichkeiten".

**Attribute:** `#[Temperature(0.55)]` `#[Timeout(120)]`

**Properties:**
- `public Script $script`
- `public int $exampleCount = 3`
- `public ExampleSize $exampleSize = ExampleSize::Mittel`

**instructions() beinhaltet:**
- Rollendefinition als Experte fuer kybernetische Verkaufstechnik
- A+B+C+D Formel-Struktur mit strikten Regeln
- Ja-Zwang-Prinzip (jede Wirklichkeit muss nur "Ja" als Antwort zulassen)
- Dramaturgie-Abstufung: Leichtes Ja -> Tieferes Ja -> Verbindendes Ja
- Tonalitaet-Anpassung nach Altersgruppe und Rolle
- 6 Wahrnehmungsbruecken-Techniken
- 41 vordefinierte Startsequenzen
- Negativbeispiele und Laengen-Anweisungen
- Reasoning-Requirement

**messages() liefert:**
- Bis zu 5 zufaellige `StageLibraryExample`-Datensaetze aus DB (gefiltert nach Stage + Gespraechstyp)
- Fallback: 3 hartcodierte Beispiele

**Output-Schema:**
```json
{
  "reasoning": "string",
  "blocks": [{
    "block_type": "A|B|C|D",
    "label": "string",
    "content": "string",
    "belief_reference": "string",
    "sort_order": 0
  }]
}
```

### 2.5 QualityEvaluatorAgent

**Datei:** `app/Ai/Agents/QualityEvaluatorAgent.php`

Bewertet generierte Texte blind (ohne Wissen ueber das generierende Modell).

**Attribute:** `#[Temperature(0.3)]` `#[Timeout(120)]`
**Interfaces:** `Agent`, `Conversational`, `HasStructuredOutput`
**Traits:** `Promptable`

**Properties:**
- `public int $stageNumber`
- `public string $scenarioContext`
- `public array $beliefs`
- `public array $texts`

**6 Bewertungskriterien:**

| Kriterium | Beschreibung | Skala |
|-----------|-------------|-------|
| Ja-Zwang | Kann der Kunde leicht "Nein" sagen? | 1-5 |
| Belief-Stimmigkeit | Passt der Belief zum A+B-Kontext? | 1-5 |
| Natuerlichkeit | Klingt es natuerlich? | 1-5 |
| Zielgruppen-Passung | Passt Tonalitaet zu Alter/Rolle? | 1-5 |
| Dramaturgie | Emotionale Steigerung vorhanden? | 1-5 |
| Formeltreue | Erfuellt jeder Teil A+B+C+D seine Funktion? | 1-5 |

**Output-Schema:**
```json
{
  "reasoning": "string",
  "evaluations": [{
    "text_id": 1,
    "scores": { "ja_zwang": 4, "belief_stimmigkeit": 5, ... },
    "overall": 4.2,
    "summary": "string"
  }],
  "ranking": [2, 1, 3]
}
```

### 2.6 GeminiSchemaMap (Support)

**Datei:** `app/Ai/Support/GeminiSchemaMap.php`

Override von Prisms `SchemaMap` - behebt Bug wo `additionalProperties` und `name` nicht rekursiv aus nested Schemas entfernt werden. Notwendig fuer korrekte strukturierte Outputs bei Gemini-Provider.

### 2.7 Agent-Ablaufdiagramm

```
Externer Code (Livewire/Job)
  |
  v
ScriptOrchestratorAgent.generate(script, stageNumber)
  |
  v
resolveAgent() -> Stage01WarmUpAgent(script, count, size)
  |
  v
Agent.prompt("Generiere...", provider, model)
  |- instructions() -> komplexer System-Prompt
  |- messages() -> Few-Shot aus DB oder Fallback
  |- schema() -> JSON-Output-Format
  |
  v
AI-Provider (Anthropic/DeepSeek/Gemini/OpenAI/Mistral)
  |
  v
Strukturiertes JSON { reasoning, blocks }
  |
  v
Spaeter: QualityEvaluatorAgent bewertet blind
```

---

## 3. Livewire Komponenten

### 3.1 Uebersicht

18 Livewire-Komponenten in 4 Verzeichnissen:

| Bereich | Komponenten | Zweck |
|---------|------------|-------|
| Benchmarks (4) | Charts, Create, Index, Show | KI-Modell-Vergleichssystem |
| Scripts (4) | Create, Edit, Index, Show | Verkaufsskript-Generierung |
| Settings (3+) | AiProviders, Appearance, Theme | Konfiguration |
| Sonstige | SidebarThemePicker, Logout | Infrastruktur |

### 3.2 Benchmarks

#### Benchmarks\Create

**Datei:** `app/Livewire/Benchmarks/Create.php`

Erstellt Benchmark-Runs: Szenario auswaehlen/erstellen, KI-Modelle und Groessen auswaehlen, Benchmark starten.

**Kernfunktionen:**
- Szenario-CRUD (erstellen, bearbeiten, kopieren, loeschen)
- Inline-Erstellung von Industries, Products, TargetAudiences, Beliefs
- Model-Selection im Format `provider:model`
- Groessen-Auswahl: klein/mittel/lang (mehrfach)
- `startBenchmark()` erstellt `BenchmarkRun` + je ein `BenchmarkResult` pro Model/Groessen-Kombination

**Computed Properties:** `scenarios`, `availableProviders`, `industries`, `products`, `targetAudiences`, `generalBeliefs`, `industryBeliefs`, `productBeliefs`

#### Benchmarks\Index

**Datei:** `app/Livewire/Benchmarks/Index.php`

Uebersicht aller Benchmark-Runs mit Pagination, Sortierung, Filterung nach Status und Szenario.

**Features:**
- URL-persistierte Filter (`#[Url]`): Tab, Status, Szenario, PerPage
- Sortierung nach: created_at, scenario, results_count, total_cost, status
- Kosten-Breakdown pro Modell und pro Evaluierung
- `totalCost`, `totalEvaluationCost` Computed Properties

#### Benchmarks\Show

**Datei:** `app/Livewire/Benchmarks/Show.php`

Detailansicht eines Benchmark-Runs mit Ergebnis-Vergleich und Evaluierungen.

**Features:**
- Model-Filterung und Sortierung (quality/cost/speed)
- Groessen-Filter (klein/mittel/lang)
- `evaluateRun()` (#[Async]) - dispatcht `EvaluateBenchmarkRun` Job
- `processResult(int)` (#[Async]) - dispatcht `RunBenchmarkModel` Job
- User-Rating (1-5) pro Result
- Evaluierungs-Tabs nach Provider|Model
- Best-Values-Berechnung (tokens, cost, duration, quality)

#### Benchmarks\Charts

**Datei:** `app/Livewire/Benchmarks/Charts.php`

Datenvisualisierung fuer Benchmark-Ergebnisse.

**Features:**
- Run-Auswahl mit optionalem Szenario-Filter
- `chartData`: Durchschnitts-Metriken pro Model/Provider (Kosten, Dauer, Qualitaet, Tokens)
- `overviewData`: Normalisierte Metriken (0-100%) - Kosten/Dauer invertiert (niedriger = besser)

### 3.3 Scripts

#### Scripts\Create

**Datei:** `app/Livewire/Scripts/Create.php`

Erstellt ein neues Script mit allen Meta-Daten und startet die KI-Generierung.

**Features:**
- Inline-Erstellung von Industries, Products, TargetAudiences, Beliefs
- AI-Provider/Model-Auswahl (defaults aus AiProviderService)
- Speech-Category -> Speech-Type Kaskade
- `generate()` erstellt Script + erste ScriptStage, dispatcht `GenerateScriptStage` Job

#### Scripts\Edit

**Datei:** `app/Livewire/Scripts/Edit.php`

Bearbeitet Script-Meta-Daten mit Change-Detection fuer AI-relevante Aenderungen.

**Features:**
- Speichert Original-Werte beim Mount fuer Vergleich
- `hasAiRelevantChanges()` erkennt ob Industry, Product, TargetAudience, Formality, Mood oder Beliefs geaendert wurden
- Bei AI-relevanten Aenderungen: Modal fuer Regeneration (ja/nein)
- `regenerateAndRedirect()` loescht Bloecke, setzt Stages zurueck, dispatcht neue Jobs

#### Scripts\Index

**Datei:** `app/Livewire/Scripts/Index.php`

Uebersicht aller Scripts des Users mit Kosten-Tracking.

**Computed Properties:**
- `scripts` - Collection mit industry/product/stages Eager Loading
- `totalCost` - Summe aller ScriptStage-Kosten
- `costPerModel` - Array pro Model

#### Scripts\Show

**Datei:** `app/Livewire/Scripts/Show.php`

Detailansicht eines Scripts mit Block-Editing und Regenerierung.

**Features:**
- 12 vordefinierte Stage-Definitionen (Stage-Karten mit Status/Preview/Locked)
- Block-Level-Editing: `saveBlock()`, `restoreBlock()`, `regenerateBlock()`
- Example-Level-Operationen: `resetExample()`, `regenerateExample()`, `handleExampleSort()`
- Stage-Level: `regenerateStage()` loescht alle Bloecke und startet neu
- Bloecke werden in 4er-Gruppen (A,B,C,D = 1 Beispiel) gruppiert
- Drag-and-Drop Sortierung
- GenerationLog-Tracking bei jeder Regenerierung

### 3.4 Settings

#### Settings\AiProviders

**Datei:** `app/Livewire/Settings/AiProviders.php`

Verwaltung der AI-Provider: Aktivierung, Reihenfolge, Default-Modelle, Preise.

**Features:**
- Auto-Erstellung von `AiProviderSetting` fuer neue Provider beim Mount
- Drag-and-Drop Sortierung (Primaer, Fallback, Fallback 2...)
- Default-Model pro Provider setzen
- Preis-Editor (alle Modelle oder einzelnes Modell)
- `refreshPrices()` synchronisiert Preise von OpenRouter API
- Computed: `providers` mit Labels, Models, Preisen, Status; `pricesLastUpdated`

#### Settings\Theme + SidebarThemePicker

Theme-Auswahl mit Accent- und Base-Farbe. Zwei Varianten: Settings-Seite und Sidebar-Picker.

---

## 4. Datenmodell (Eloquent Models)

**Verzeichnis:** `app/Models/` - 16 Models

### 4.1 Beziehungs-Hierarchie

```
USER (zentrale Entitaet)
|
|--- Script ---------> ScriptStage ---------> StageBlock
|    |                      |
|    |--- Industry          |--- GenerationLog
|    |--- Product
|    |--- TargetAudience
|    |--- Belief (N:M via belief_script)
|
|--- Industry ---> Product
|
|--- TargetAudience
|
BELIEF (mehrdeutig einsetzbar)
|--- User (optional)
|--- Industry (optional, scope=Industry)
|--- Product (optional, scope=Product)
|--- Script (N:M)
|--- BenchmarkScenario (N:M)

BENCHMARK-SYSTEM
BenchmarkScenario ---> BenchmarkRun ---> BenchmarkResult ---> BenchmarkEvaluation
|--- Industry
|--- Product
|--- TargetAudience
|--- Belief (N:M)

KONFIGURATION (ohne Beziehungen)
|--- AiModelPrice
|--- AiProviderSetting
|--- StageLibraryExample
```

### 4.2 Model-Details

#### User

| Feld | Typ | Beschreibung |
|------|-----|-------------|
| name | string | Benutzername |
| email | string (unique) | E-Mail |
| password | hashed | Passwort |
| theme_accent | string? | Akzentfarbe |
| theme_base | string? | Basisfarbe |

**Traits:** HasFactory, Notifiable, TwoFactorAuthenticatable
**Beziehungen:** hasMany(Script, Industry, Product, TargetAudience)
**Methoden:** `initials(): string` - Initialen aus Name

#### Script

| Feld | Typ | Cast |
|------|-----|------|
| user_id | FK -> users | - |
| name | string | - |
| speech_type | string | SpeechType enum |
| formality | string | Formality enum |
| customer_mood | string | CustomerMood enum |
| industry_id | FK -> industries? | - |
| product_id | FK -> products? | - |
| target_audience_id | FK -> target_audiences? | - |
| status | string | ScriptStatus enum |
| ai_provider | string | - |
| ai_model | string? | - |

**Beziehungen:** belongsTo(User, Industry, Product, TargetAudience), belongsToMany(Belief), hasMany(ScriptStage)
**Hinweis:** stages() ist automatisch nach stage_number sortiert

#### ScriptStage

| Feld | Typ | Cast |
|------|-----|------|
| script_id | FK -> scripts | - |
| stage_number | tinyint | - |
| name | string | - |
| generated_text | text? | - |
| reasoning | text? | - |
| status | string | StageStatus enum |
| example_count | tinyint | - |
| example_size | string | ExampleSize enum |
| ai_provider | string? | - |
| ai_model | string? | - |
| prompt_tokens | int | integer |
| completion_tokens | int | integer |
| total_cost | decimal? | decimal:6 |

**Beziehungen:** belongsTo(Script), hasMany(StageBlock, GenerationLog)
**Hinweis:** blocks() ist automatisch nach sort_order sortiert

#### StageBlock

| Feld | Typ | Cast |
|------|-----|------|
| script_stage_id | FK -> script_stages | - |
| block_type | string (A/B/C/D) | - |
| label | string | - |
| content | text | - |
| original_content | text? | - |
| sort_order | smallint | - |
| is_user_edited | bool | boolean |
| embedding | vector(1536)? | array |

**Beziehungen:** belongsTo(ScriptStage)

#### Belief

| Feld | Typ | Cast |
|------|-----|------|
| text | string | - |
| scope | string | BeliefScope enum |
| industry_id | FK -> industries? | - |
| product_id | FK -> products? | - |
| user_id | FK -> users? | - |

**Beziehungen:** belongsTo(Industry, Product, User), belongsToMany(Script, BenchmarkScenario)
**Scopes:** `availableFor(User)`, `general()`, `forIndustry(int)`, `forProduct(int)`

#### Industry

| Feld | Typ |
|------|-----|
| name | string |
| user_id | FK -> users? (null = global) |

**Beziehungen:** belongsTo(User), hasMany(Script, Product)
**Scopes:** `availableFor(User)`

#### Product

| Feld | Typ |
|------|-----|
| name | string |
| description | text? |
| industry_id | FK -> industries |
| user_id | FK -> users? (null = global) |

**Beziehungen:** belongsTo(User, Industry), hasMany(Script)
**Scopes:** `availableFor(User)`, `forIndustry(int)`

#### TargetAudience

| Feld | Typ | Cast |
|------|-----|------|
| name | string | - |
| role | string | TargetAudienceRole enum |
| age_group | string | AgeGroup enum |
| description | text? | - |
| user_id | FK -> users? | - |

**Beziehungen:** belongsTo(User), hasMany(Script)
**Scopes:** `availableFor(User)`

#### BenchmarkScenario

| Feld | Typ | Cast |
|------|-----|------|
| name | string | - |
| description | text? | - |
| industry_id | FK -> industries | - |
| product_id | FK -> products? | - |
| target_audience_id | FK -> target_audiences? | - |
| formality | string | Formality enum |
| customer_mood | string | CustomerMood enum |
| speech_type | string | SpeechType enum |
| example_count | smallint | integer |
| example_size | string | ExampleSize enum |
| is_seeded | bool | boolean |

**Beziehungen:** belongsTo(Industry, Product, TargetAudience), belongsToMany(Belief), hasMany(BenchmarkRun)

#### BenchmarkRun

| Feld | Typ | Cast |
|------|-----|------|
| benchmark_scenario_id | FK -> benchmark_scenarios | - |
| status | string | BenchmarkRunStatus enum |
| selected_sizes | json | array |

**Beziehungen:** belongsTo(BenchmarkScenario), hasMany(BenchmarkResult)
**Methoden:** `isFinished(): bool`

#### BenchmarkResult

| Feld | Typ | Cast |
|------|-----|------|
| benchmark_run_id | FK -> benchmark_runs | - |
| ai_provider | string | - |
| ai_model | string | - |
| example_size | string | ExampleSize enum |
| status | string | BenchmarkResultStatus enum |
| started_at | timestamp? | datetime |
| prompt_tokens | int | integer |
| completion_tokens | int | integer |
| total_cost | decimal? | decimal:6 |
| duration_ms | int? | integer |
| raw_output | json? | array |
| generated_blocks | json? | array |
| quality_score | decimal? | decimal:1 |
| quality_details | json? | array |
| user_rating | decimal? | decimal:1 |
| error_message | text? | - |

**Beziehungen:** belongsTo(BenchmarkRun), hasMany(BenchmarkEvaluation)
**Methoden:** `modelLabel(): string`, `providerLabel(): string`

#### BenchmarkEvaluation

| Feld | Typ | Cast |
|------|-----|------|
| benchmark_result_id | FK -> benchmark_results | - |
| scores | json | array |
| summary | text? | - |
| overall | decimal | decimal:1 |
| cost | decimal | decimal:6 |
| provider | string | - |
| model | string | - |
| tokens | int | integer |

**Beziehungen:** belongsTo(BenchmarkResult)
**Methoden:** `modelLabel(): string`
**Unique Constraint:** (benchmark_result_id, provider, model)

#### GenerationLog

| Feld | Typ | Cast |
|------|-----|------|
| script_stage_id | FK -> script_stages | - |
| generation_type | string | GenerationType enum |
| ai_provider | string | - |
| ai_model | string | - |
| prompt_tokens | int | integer |
| completion_tokens | int | integer |
| total_cost | decimal? | decimal:6 |
| duration_ms | int? | integer |

**Beziehungen:** belongsTo(ScriptStage)

#### StageLibraryExample

| Feld | Typ |
|------|-----|
| stage_number | tinyint |
| speech_type | string |
| example_number | smallint |
| block_a, block_b, block_c, block_d | text |
| full_text | text |
| category | string? |
| example_context | text? |

**Beziehungen:** Keine (Referenzdaten)

#### AiModelPrice

| Feld | Typ | Cast |
|------|-----|------|
| provider_slug | string | - |
| model_slug | string | - |
| input_price_per_1m | decimal | decimal:4 |
| output_price_per_1m | decimal | decimal:4 |
| cache_read_price_per_1m | decimal? | decimal:4 |
| cache_write_price_per_1m | decimal? | decimal:4 |

**Unique Constraint:** (provider_slug, model_slug)

#### AiProviderSetting

| Feld | Typ | Cast |
|------|-----|------|
| provider_slug | string (unique) | - |
| is_enabled | bool | boolean |
| default_model | string? | - |
| sort_order | int | integer |

### 4.3 Verwendete Enums

| Enum | Verwendet in |
|------|-------------|
| BeliefScope | Belief |
| BenchmarkResultStatus | BenchmarkResult |
| BenchmarkRunStatus | BenchmarkRun |
| CustomerMood | Script, BenchmarkScenario |
| ExampleSize | BenchmarkResult, BenchmarkScenario, ScriptStage |
| Formality | Script, BenchmarkScenario |
| GenerationType | GenerationLog |
| ScriptStatus | Script |
| SpeechType | Script, BenchmarkScenario |
| StageStatus | ScriptStage |
| TargetAudienceRole | TargetAudience |
| AgeGroup | TargetAudience |

### 4.4 Query Scopes

| Model | Scope | WHERE-Klausel |
|-------|-------|---------------|
| Belief | `availableFor(User)` | user_id IS NULL OR user_id = ? |
| Belief | `general()` | scope = 'General' |
| Belief | `forIndustry(int)` | scope = 'Industry' AND industry_id = ? |
| Belief | `forProduct(int)` | scope = 'Product' AND product_id = ? |
| Industry | `availableFor(User)` | user_id IS NULL OR user_id = ? |
| Product | `availableFor(User)` | user_id IS NULL OR user_id = ? |
| Product | `forIndustry(int)` | industry_id = ? |
| TargetAudience | `availableFor(User)` | user_id IS NULL OR user_id = ? |

---

## 5. Service-Schicht

**Verzeichnis:** `app/Services/`

### 5.1 AiProviderService

**Datei:** `app/Services/AiProviderService.php`

Zentrale Geschaeftslogik fuer AI-Provider-Verwaltung, Modell-Aufloesung und Kostenberechnung.

| Methode | Beschreibung |
|---------|-------------|
| `getConfiguredProviders(): array` | Alle Provider aus config mit has_key Status |
| `getActiveProviders(): Collection` | Nur aktivierte Provider mit API-Key, sortiert nach sort_order |
| `getFailoverChain(string $primary): Collection` | Aktive Provider ausser Primary, sortiert nach Prioritaet |
| `resolveModel(string $provider, ?string $explicit): string` | 3-stufig: Explicit -> DB-Override -> Config-Default |
| `getDefault(): array` | Globales Default-Provider/Model-Paar [provider_slug, model_slug] |
| `getModelsForProvider(string $provider): array` | Alle Modelle eines Providers aus config |
| `calculateCost(string $provider, string $model, int $prompt, int $completion): float` | Kostenberechnung via DB-Preise |
| `hasApiKey(string $provider): bool` | Prueft ob API-Key konfiguriert ist |
| `isActivatable(string $provider): bool` | Wrapper fuer hasApiKey() |
| `fetchPricesFromOpenRouter(): int` | Synchronisiert Preise von OpenRouter API, gibt Anzahl Updates zurueck |

**Provider-Aufloesung (Prioritaet):**
1. Explizit uebergebener Provider/Model
2. `AiProviderSetting.default_model` aus Datenbank
3. `config('ai.providers.{slug}.default_model')` aus Konfiguration

**OpenRouter-Integration:**
- HTTP GET zu `https://openrouter.ai/api/v1/models` (Timeout: 15s)
- Mapping via `openrouter_id` aus config zu lokalen Slugs
- Speichert: input/output/cache_read/cache_write Preise pro 1M Token

### 5.2 BenchmarkQualityChecker

**Datei:** `app/Services/BenchmarkQualityChecker.php`

Regelbasierte Qualitaetspruefung (kein AI-Call) fuer generierte Benchmark-Bloecke.

| Methode | Beschreibung |
|---------|-------------|
| `evaluate(array $blocks, Formality, array $beliefs, int $expected): array` | Fuehrt 5 Checks durch, gibt Score 0-5 zurueck |

**5 Qualitaets-Checks:**

| Check | Beschreibung |
|-------|-------------|
| `has_valid_json` | Alle Bloecke haben `block_type` und `content` |
| `has_abcd_structure` | Bloecke sind in ABCD-Quadruplets angeordnet |
| `formality_consistent` | Sie/Du konsistent (Regex-Pruefung) |
| `belief_referenced` | C-Bloecke referenzieren Beliefs (OR: belief_reference Feld oder Content-Matching mit mind. 3 Wort-Uebereinstimmungen) |
| `block_count_correct` | Anzahl Bloecke = expectedExamples * 4 |

**Rueckgabe:**
```php
['has_valid_json' => bool, 'has_abcd_structure' => bool, 'formality_consistent' => bool, 'belief_referenced' => bool, 'block_count_correct' => bool, 'score' => int]
```

---

## 6. Datenbankstruktur

### 6.1 Tabellenueberblick

| Tabelle | Typ | Beschreibung |
|---------|-----|-------------|
| users | Entitaet | Benutzerkonten mit 2FA und Theme |
| scripts | Entitaet | Verkaufsskripte mit AI-Einstellungen |
| script_stages | Entitaet | Phasen innerhalb eines Scripts |
| stage_blocks | Entitaet | A/B/C/D-Bloecke pro Stage |
| stage_library_examples | Referenz | 34 vorgegebene Beispiele fuer Stage 1 |
| industries | Entitaet | Branchen (global oder benutzerdefiniert) |
| products | Entitaet | Produkte pro Branche |
| target_audiences | Entitaet | Zielgruppen |
| beliefs | Entitaet | Kundenbedenken (3 Scopes) |
| belief_script | Pivot | N:M Beliefs <-> Scripts |
| benchmark_scenarios | Entitaet | Benchmark-Szenarien |
| belief_benchmark_scenario | Pivot | N:M Beliefs <-> Scenarios |
| benchmark_runs | Entitaet | Benchmark-Durchlaeufe |
| benchmark_results | Entitaet | Ergebnisse pro AI-Modell |
| benchmark_evaluations | Entitaet | KI-gesteuerte Evaluierungen |
| generation_logs | Entitaet | Audit-Trail aller KI-Generierungen |
| ai_provider_settings | Config | Provider-Aktivierung und Reihenfolge |
| ai_model_prices | Config | Preise pro Modell (via OpenRouter) |

**Systemtabellen:** cache, cache_locks, jobs, job_batches, failed_jobs, password_reset_tokens, sessions

### 6.2 Foreign Keys und Kaskaden

```
users --(cascadeOnDelete)--> scripts, industries, products, target_audiences, beliefs
scripts --(cascadeOnDelete)--> script_stages
script_stages --(cascadeOnDelete)--> stage_blocks, generation_logs
industries --(cascadeOnDelete)--> products, beliefs, benchmark_scenarios
products --(cascadeOnDelete)--> beliefs
benchmark_scenarios --(cascadeOnDelete)--> benchmark_runs
benchmark_runs --(cascadeOnDelete)--> benchmark_results
benchmark_results --(cascadeOnDelete)--> benchmark_evaluations
scripts --(nullOnDelete)--> industry_id, product_id, target_audience_id
```

### 6.3 Wichtige Indizes

| Tabelle | Index | Typ |
|---------|-------|-----|
| users | email | UNIQUE |
| industries | (name, user_id) | UNIQUE |
| industries | name WHERE user_id IS NULL | PARTIAL UNIQUE |
| products | (name, industry_id, user_id) | UNIQUE |
| products | (name, industry_id) WHERE user_id IS NULL | PARTIAL UNIQUE |
| target_audiences | (name, user_id) | UNIQUE |
| beliefs | (text, scope, industry_id, product_id, user_id) | UNIQUE |
| ai_provider_settings | provider_slug | UNIQUE |
| ai_model_prices | (provider_slug, model_slug) | UNIQUE |
| benchmark_evaluations | (benchmark_result_id, provider, model) | UNIQUE |
| scripts | user_id, status, ai_provider | INDEX |
| stage_library_examples | stage_number, speech_type | INDEX |

### 6.4 Vorgeladene Daten (Seeds)

| Seeder | Daten |
|--------|-------|
| IndustrySeeder | 8 Branchen (Versicherung, Immobilien, Finanzen, Automobil, IT, Gesundheit, Telekommunikation, Energie) |
| ProductSeeder | ~24 Produkte (2-3 pro Branche) |
| TargetAudienceSeeder | 5 Zielgruppen (Geschaeftsfuehrer, Privatperson, Freiberufler, Angestellter, Fuehrungskraft) |
| BeliefSeeder | 7 General + 24 Industry + 15+ Product Beliefs |
| StageLibraryExampleSeeder | 34 Beispiele fuer Stage 1 mit Kontext und Kategorien |
| BenchmarkScenarioSeeder | 5 Szenarien (Versicherung, Immobilien, Automobil, Energie, IT) |
| AiProviderSettingSeeder | Alle konfigurierten Provider (enabled) |
| AiModelPriceSeeder | Preise fuer aktive Modelle |

### 6.5 Designprinzip: Global vs. Benutzerdefiniert

Industries, Products, TargetAudiences und Beliefs koennen **global** (`user_id = NULL`) oder **benutzerdefiniert** (`user_id = USER_ID`) sein. Partielle Indizes sichern Uniqueness auf beiden Ebenen. Der Scope `availableFor(User)` gibt beide zurueck.

---

## 7. Konfiguration

### 7.1 AI-Provider (config/ai.php)

**Globale Defaults:**

| Key | Wert | Beschreibung |
|-----|------|-------------|
| default | deepseek | Primaerer Provider |
| default_model | env('AI_MODEL') | Primaeres Modell |
| default_for_images | gemini | Bild-Generierung |
| default_for_audio | openai | Audio-Generierung |
| default_for_transcription | openai | Transkription |
| default_for_embeddings | openai | Embeddings |
| default_for_reranking | cohere | Reranking |

### 7.2 Konfigurierte Provider

| Provider | Driver | Default-Modell | Aktive Modelle |
|----------|--------|---------------|----------------|
| anthropic | anthropic | claude-sonnet-4-6 | Claude Sonnet 4.6, Claude Sonnet 4.5 |
| deepseek | deepseek | deepseek-chat | DeepSeek Chat |
| gemini | gemini | gemini-2.5-pro | Gemini 2.5 Pro |
| openai | openai | gpt-4.1 | GPT-5.2, GPT-5.1 |
| mistral | mistral | mistral-large-latest | Mistral Large 3 |

**Modell-Konfiguration pro Eintrag:**
- `label`, `openrouter_id`, `context_window`, `max_output`
- `json_support`, `batch_discount`, `cache_discount`
- `status` (current/legacy/preview), `suitability`, `source_url`

### 7.3 Dreistufige Provider-Architektur

```
1. config/ai.php           -> Provider-Definitionen, Modelle, API-Keys
2. ai_provider_settings    -> Aktivierung, Reihenfolge, Default-Overrides (DB)
3. ai_model_prices         -> Kosten pro Modell (DB, via OpenRouter sync)
```

---

## Implementierungsstatus

| Bereich | Status | Details |
|---------|--------|---------|
| Stage 1 (Aufwaermphase) | Implementiert | Vollstaendig mit Agent, Blocks, Regenerierung |
| Stages 2-12 | Nicht implementiert | Stage-Definitionen existieren, keine Agents |
| Script CRUD | Implementiert | Create, Edit, Show, Index |
| Benchmark-System | Implementiert | Szenarien, Runs, Results, Evaluierungen, Charts |
| AI-Provider-Verwaltung | Implementiert | 5 Provider, Failover, OpenRouter-Sync |
| Quality Checks | Implementiert | Regelbasiert (BenchmarkQualityChecker) + KI-basiert (QualityEvaluatorAgent) |
| Embeddings | Vorbereitet | vector(1536) Spalte existiert, noch nicht aktiv genutzt |
| User-Authentifizierung | Implementiert | Fortify mit 2FA, Theme-Praeferenzen |
