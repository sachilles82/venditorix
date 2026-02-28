# 03 — Backend-Pipeline: Script-Generierung & Benchmark-System

> Erstellt: 2026-02-27 | Quelle: Statische Codeanalyse

---

## Inhaltsverzeichnis

1. [Job-Pipeline](#1-job-pipeline)
2. [Service-Architektur](#2-service-architektur)
3. [Status-Management](#3-status-management)
4. [Echtzeit-Updates](#4-echtzeit-updates)
5. [Fehlerbehandlung](#5-fehlerbehandlung)
6. [Sequenzdiagramme](#6-sequenzdiagramme)

---

## 1. Job-Pipeline

### 1.1 Uebersicht der Jobs

| Job | Queue | Timeout | Tries | Zweck |
|-----|-------|---------|-------|-------|
| `GenerateScriptStage` | `default` | Standard (90s) | Standard (1) | Generiert eine Script-Stufe mit AI |
| `RunBenchmarkModel` | `benchmark` | 180s | 1 | Fuehrt Benchmark fuer ein Modell durch |
| `EvaluateBenchmarkRun` | `benchmark` | 180s | 1 | Bewertet abgeschlossene Benchmark-Ergebnisse |

### 1.2 GenerateScriptStage — Kernpipeline

**Datei:** `app/Jobs/GenerateScriptStage.php`

Dieser Job ist das Herzstuck der Script-Generierung. Er implementiert ein mehrstufiges Pipeline-Muster:

#### Dispatch-Punkte

Der Job wird aus drei Livewire-Komponenten dispatcht:

- `app/Livewire/Scripts/Create.php:409` — Initiale Generierung nach Script-Erstellung
- `app/Livewire/Scripts/Edit.php:378` — Re-Generierung bei Aenderungen
- `app/Livewire/Scripts/Show.php:326` — Stufen-Regenerierung (z.B. nach manueller Aenderung)

#### Vollstaendiger Ablauf

```
GenerateScriptStage::dispatch($stage)
│
├── 1. Status-Update: stage → StageStatus::Generating
│
├── 2. Provider-Kette aufbauen
│   ├── Primary: $script->ai_provider ?: config('ai.default')
│   └── Failover: AiProviderService::getFailoverChain()
│
├── 3. Fuer jeden Provider-Versuch:
│   │
│   ├── 3a. Korrektur-Schleife (max. 3 Durchlaeufe: 0, 1, 2)
│   │   │
│   │   ├── ScriptOrchestratorAgent::generate()
│   │   │   ├── enrichBeliefsWithReframeLogic() [nur 1. Durchlauf]
│   │   │   │   └── ReframeLogicAgent → Belief → positive_reframe_logic
│   │   │   ├── buildEmpathyKernel() → EmpathyKernelBuilder::build()
│   │   │   ├── rankBeliefs() → KeywordResonanceScorer
│   │   │   ├── resolveAgent() → Stage01WarmUpAgent
│   │   │   └── agent.prompt() → AI-API-Aufruf
│   │   │
│   │   ├── Bloecke speichern: stage.blocks().create()
│   │   │
│   │   ├── certifyBlocks() — Qualitaetspruefung
│   │   │   ├── QualityEvaluatorAgent → AI-basierte Bewertung
│   │   │   └── BenchmarkQualityChecker::enforceHardCaps() — PHP-Sanitizer
│   │   │       ├── Dornen-Cross-Match (PsychologicalThornMap)
│   │   │       ├── Berater-Sprech-Pruefung (FuchsVokabular)
│   │   │       └── Ebenen-Bruch-Pruefung (EbenenResonanz)
│   │   │
│   │   ├── Falls passed (score >= 4.0) oder maxAttempts erreicht → break
│   │   │
│   │   └── Falls nicht bestanden:
│   │       ├── correctionFeedback aufbauen (Kritik + Hard-Cap-Gruende)
│   │       ├── buildEmpathyRepairHints() — Empathy-Korrekturhinweise
│   │       └── blocks loeschen → naechster Korrektur-Durchlauf
│   │
│   ├── 3b. Ergebnis speichern
│   │   ├── stage.update(status=Generated, generated_text, reasoning, usage, cost)
│   │   └── GenerationLog::create(...)
│   │
│   ├── 3c. Script-Status pruefen
│   │   └── Alle Stages Generated/Edited? → ScriptStatus::Complete
│   │   └── Sonst → ScriptStatus::Draft
│   │
│   └── return (Erfolg)
│
└── 4. Alle Provider fehlgeschlagen:
    ├── stage.update(status=Pending)
    ├── script.update(status=Error)
    └── throw $lastException
```

#### Korrektur-Schleife (Self-Healing)

Der Job implementiert eine eingebaute Qualitaetskontrolle mit bis zu **3 Generierungsversuchen** pro Provider:

1. **Versuch 0:** Normale Generierung
2. **Versuch 1:** Korrektur mit Feedback aus QualityEvaluator + Hard-Cap-Gruende
3. **Versuch 2:** Letzter Korrekturversuch, Ergebnis wird akzeptiert

Das Feedback beinhaltet:
- Kritik des QualityEvaluators (Score, Summary)
- Hard-Cap-Verletzungen (Dornen, Berater-Sprech, Ebenen-Bruch)
- Empathy-Reparaturhinweise (Mirror Tokens, Longings, Fears)

#### Keine Job-Ketten

`GenerateScriptStage` dispatcht **keine weiteren Jobs**. Es ist ein einzelner, in sich geschlossener Job. Die gesamte Pipeline (Generierung, Qualitaetspruefung, Korrektur) laeuft innerhalb eines einzigen Job-Durchlaufs ab.

### 1.3 RunBenchmarkModel — Benchmark-Pipeline

**Datei:** `app/Jobs/RunBenchmarkModel.php`

Fuehrt die Generierung fuer ein einzelnes AI-Modell innerhalb eines Benchmark-Szenarios durch:

```
RunBenchmarkModel::dispatch($result, $scenario)
│
├── 1. Status-Updates: result → Running, run → Running
│
├── 2. Temporaeres Script-Objekt aufbauen (buildTemporaryScript)
│   └── Nutzt Szenario-Daten, wird NICHT in DB gespeichert
│
├── 3. ScriptOrchestratorAgent::resolveAgent() → Stage01WarmUpAgent
│
├── 4. agent.prompt() → AI-API-Aufruf
│
├── 5. BenchmarkQualityChecker::evaluate() — Strukturelle Qualitaetspruefung
│   ├── checkValidJson, checkAbcdStructure
│   ├── checkFormality, checkBeliefReference
│   ├── checkBlockCount, checkCausalHinge
│   └── checkForbiddenTerms
│
├── 6. Ergebnis speichern: result.update(status=Completed, blocks, scores, cost)
│
├── 7. checkRunCompletion()
│   └── Keine pending/running Results? → run.status = Completed/Failed
│
└── Bei Fehler: result.update(status=Error, error_message)
```

### 1.4 EvaluateBenchmarkRun — AI-basierte Bewertung

**Datei:** `app/Jobs/EvaluateBenchmarkRun.php`

Bewertet alle abgeschlossenen Ergebnisse eines Benchmark-Runs durch den QualityEvaluatorAgent:

```
EvaluateBenchmarkRun::dispatch($run, $provider, $model)
│
├── 1. Abgeschlossene Results laden
│
├── 2. QualityEvaluatorAgent instanziieren
│   └── Alle completed Results als Texte uebergeben
│
├── 3. agent.prompt() → AI-basierte Bewertung aller Texte
│
├── 4. Pro Result:
│   ├── Evaluation speichern (updateOrCreate)
│   └── BenchmarkQualityChecker::enforceHardCaps()
│       └── Bei Hard-Cap → Overall-Score ueberschreiben
│
└── Bei Fehler: Log::warning (kein Status-Update, stille Fehlerbehandlung)
```

### 1.5 Queue-Konfiguration

**Datei:** `config/queue.php`

| Eigenschaft | Wert |
|-------------|------|
| Default Connection | `database` |
| Jobs-Tabelle | `jobs` |
| Retry After | 180 Sekunden |
| Failed Jobs | `failed_jobs` (database-uuids) |
| Job Batching | `job_batches` Tabelle |

**Queues:**
- `default` — Fuer Script-Generierung (GenerateScriptStage)
- `benchmark` — Separiert fuer Benchmarks (RunBenchmarkModel, EvaluateBenchmarkRun)

---

## 2. Service-Architektur

### 2.1 AiProviderService

**Datei:** `app/Services/AiProviderService.php`

Zentrale Verwaltung aller AI-Provider. Kein Singleton, wird via DI injiziert.

| Methode | Beschreibung |
|---------|--------------|
| `getConfiguredProviders()` | Alle Provider aus `config/ai.php` mit API-Key-Status |
| `getActiveProviders()` | Aktivierte Provider (DB `ai_provider_settings` + API-Key vorhanden), sortiert nach `sort_order` |
| `getFailoverChain($primary)` | Aktive Provider ausser Primary, in sort_order |
| `resolveModel($provider, $explicit)` | Modell-Aufloesung: explizit > DB-Default > Config-Default |
| `getDefault()` | Globaler Standard-Provider + Modell |
| `calculateCost($provider, $model, $prompt, $completion)` | Kostenberechnung aus `ai_model_prices` Tabelle |
| `fetchPricesFromOpenRouter()` | Preise von OpenRouter API holen und in DB speichern |

**Provider-Aufloesung (Failover-Logik):**
```
1. Primary Provider: $script->ai_provider ?: config('ai.default')
2. Failover: AiProviderService::getFailoverChain()
   → Aktive Provider (is_enabled=true + API-Key vorhanden)
   → Sortiert nach sort_order
   → Primary ausgeschlossen
```

### 2.2 BenchmarkQualityChecker

**Datei:** `app/Services/BenchmarkQualityChecker.php`

Deterministischer Qualitaetspruefer. Zwei Betriebsmodi:

#### `evaluate()` — Strukturelle Pruefung (fuer Benchmarks)

7 PHP-basierte Checks, Score = Anzahl bestandener Checks (0-7):

| Check | Beschreibung |
|-------|--------------|
| `has_valid_json` | Bloecke enthalten `block_type` + `content` |
| `has_abcd_structure` | Bloecke in 4er-Gruppen A, B, C, D |
| `formality_consistent` | Du/Sie konsistent |
| `belief_referenced` | C-Bloecke referenzieren Beliefs (>=3 Wort-Ueberlappung) |
| `block_count_correct` | Anzahl = exampleCount * 4 |
| `has_causal_hinge` | 2/3 der B→C-Uebergaenge mit "weil/denn/da" |
| `has_no_berater_sprech` | Keine FuchsVokabular-Forbidden-Terms |

#### `enforceHardCaps()` — Post-AI-Sanitizer (fuer Generierung + Evaluation)

K.O.-Pruefungen die den AI-Score ueberschreiben:

| Hard-Cap | Score-Deckel | Pruefung |
|----------|-------------|----------|
| Dornen-Cross-Match | max 1.5 | PsychologicalThornMap: Belief-Schmerzwoerter in C-Bloecken |
| Berater-Sprech | max 2.0 | FuchsVokabular::forbiddenTermsPattern() |
| Ebenen-Bruch | max 1.5 | EbenenResonanz: Layer-spezifische verbotene Woerter |

### 2.3 EmpathyKernelBuilder

**Datei:** `app/Services/EmpathyKernelBuilder.php`

Baut ein `EmpathyKernel` Value-Object aus einer `EmpathyMap`:

| Feld | Quelle | Limit |
|------|--------|-------|
| `fears` | pains + barriers (prioritaetssortiert) | max 3 |
| `longings` | gains (prioritaetssortiert) | max 3 |
| `doubts` | barriers (prioritaetssortiert) | max 3 |
| `mirrorTokens` | says_does + thinks_feels (Stopwords entfernt) | 8-15 |
| `sceneAnchors` | sees, says_does, thinks_feels → Ort/Handlung/Gegenstand Triplets | - |
| `decisionCriteria` | decision_criteria | max 5 |
| `throughline` | fears[0] → doubts[0] → longings[0] | - |

**`needsLlmEnrichment()`** prueft, ob der Kernel vollstaendig genug ist oder LLM-Anreicherung braucht (Throughline zu kurz, weniger als 2 Items pro Layer, fehlende Triplet-Felder).

### 2.4 EmpathyMapSummaryGenerator

**Datei:** `app/Services/EmpathyMapSummaryGenerator.php`

Generiert menschenlesbare Zusammenfassungen einer EmpathyMap:

- `profile` — Profiltext mit Trust/Price/Risk/Advice-Bewertungen
- `insights` — Top 6 Einsichten (Hauptschmerz, Hauptziel, etc.)
- `approach` — Handlungsempfehlungen basierend auf Slider-Werten
- `donts` — Vermeidungsliste

### 2.5 KeywordResonanceScorer

**Datei:** `app/Services/Scoring/KeywordResonanceScorer.php`

Implementiert `BeliefResonanceScorer` Contract. Bewertet Beliefs nach Resonanz mit dem EmpathyKernel:

**Scoring-Gewichte:**
| Feld | Gewicht |
|------|---------|
| mirrorTokens | 3.0x |
| fears + longings | 2.0x |
| doubts | 1.5x |
| decisionCriteria | 1.0x |

**Scoring-Methode:** Phrase-Match (0.4) + Token-Overlap (0.4) pro Feld, gewichtet und normalisiert auf 0.0-1.0.

### 2.6 Dependency Injection Patterns

```php
// ScriptOrchestratorAgent wird via Constructor-DI injiziert
class ScriptOrchestratorAgent {
    public function __construct(
        private AiProviderService $providerService,
        private EmpathyKernelBuilder $kernelBuilder,
        private BeliefResonanceScorer $resonanceScorer,
    ) {}
}

// GenerateScriptStage nutzt handle()-DI fuer den Orchestrator
class GenerateScriptStage {
    public function handle(ScriptOrchestratorAgent $orchestrator): void
    // AiProviderService wird via app() resolved (kein Handle-DI)
    $providerService = app(AiProviderService::class);
}

// BeliefResonanceScorer ist ein Interface/Contract
// Binding: KeywordResonanceScorer (aktiv) oder NullResonanceScorer (Fallback)
```

---

## 3. Status-Management

### 3.1 ScriptStatus

**Datei:** `app/Enums/ScriptStatus.php`

| Status | Wert | Label | Beschreibung |
|--------|------|-------|--------------|
| Draft | `draft` | Entwurf | Mindestens eine Stage noch nicht fertig |
| Generating | `generating` | Wird generiert | Initial beim Erstellen gesetzt |
| Complete | `complete` | Fertig | Alle Stages sind Generated oder Edited |
| Error | `error` | Fehler | Alle Provider fehlgeschlagen |

#### Zustandsuebergaenge

```mermaid
stateDiagram-v2
    [*] --> Generating : Script erstellt (Create.php)
    Generating --> Draft : Stage generiert, aber nicht alle fertig
    Generating --> Complete : Alle Stages auf Anhieb fertig
    Generating --> Error : Alle Provider fehlgeschlagen
    Draft --> Generating : Stage neu generiert (Edit/Show)
    Draft --> Complete : Letzte Stage fertig generiert
    Complete --> Draft : Stage wird re-generiert
    Error --> Generating : Manueller Retry via UI
```

**Wichtig:** `Generating` wird nur beim *Erstellen* des Scripts in der Livewire-Create-Komponente gesetzt (Z. 395). Der Job selbst setzt den Status direkt auf `Draft` oder `Complete`, niemals zurueck auf `Generating`.

### 3.2 StageStatus

**Datei:** `app/Enums/StageStatus.php`

| Status | Wert | Label | Farbe |
|--------|------|-------|-------|
| Pending | `pending` | Ausstehend | zinc |
| Generating | `generating` | Wird generiert | amber |
| Generated | `generated` | Generiert | green |
| Edited | `edited` | Bearbeitet | blue |

#### Zustandsuebergaenge

```mermaid
stateDiagram-v2
    [*] --> Generating : Stage erstellt und Job dispatcht
    Generating --> Generated : Generierung erfolgreich
    Generating --> Pending : Alle Provider fehlgeschlagen (Fehler)
    Generated --> Generating : Re-Generierung angefordert
    Generated --> Edited : Benutzer bearbeitet den Text
    Edited --> Generating : Re-Generierung angefordert
    Pending --> Generating : Manueller Retry
```

### 3.3 BenchmarkResultStatus

**Datei:** `app/Enums/BenchmarkResultStatus.php`

| Status | Wert | Label | Farbe |
|--------|------|-------|-------|
| Pending | `pending` | Ausstehend | zinc |
| Running | `running` | Laeuft | amber |
| Completed | `completed` | Abgeschlossen | green |
| Failed | `failed` | Fehlgeschlagen | red |
| Error | `error` | Fehler | red |

### 3.4 BenchmarkRunStatus

**Datei:** `app/Enums/BenchmarkRunStatus.php`

| Status | Wert | Label | Farbe |
|--------|------|-------|-------|
| Pending | `pending` | Ausstehend | zinc |
| Running | `running` | Laeuft | amber |
| Completed | `completed` | Abgeschlossen | green |
| Failed | `failed` | Fehlgeschlagen | red |

### 3.5 GenerationType

**Datei:** `app/Enums/GenerationType.php`

| Typ | Wert | Label | Beschreibung |
|-----|------|-------|--------------|
| Initial | `initial` | Erstgenerierung | Erste Generierung einer Stage |
| StageRegen | `stage_regen` | Stufen-Regenerierung | Komplette Stage wird neu generiert |
| ExampleRegen | `example_regen` | Beispiel-Regenerierung | Einzelnes Beispiel wird neu generiert |
| BlockRegen | `block_regen` | Baustein-Regenerierung | Einzelner Block wird neu generiert |

### 3.6 Status-Update-Fluss im GenerateScriptStage-Job

```
Eintritt:
  stage.status → StageStatus::Generating

Erfolg:
  stage.status → StageStatus::Generated
  script.status → ScriptStatus::Complete (wenn alle Stages fertig)
                   ScriptStatus::Draft (wenn noch Stages offen)

Fehler (alle Provider):
  stage.status → StageStatus::Pending
  script.status → ScriptStatus::Error
```

---

## 4. Echtzeit-Updates

### 4.1 Script-Generierung: KEIN Echtzeit-Feedback

Die Script-Generierung nutzt **kein Broadcasting, kein Polling und kein WebSocket**. Der Ablauf:

1. **Livewire Create** setzt `ScriptStatus::Generating` und dispatcht den Job
2. **Redirect** zu `scripts.show` via `$this->redirect(route('scripts.show', $script), navigate: true)`
3. Die **Show-Seite** zeigt den aktuellen Status beim Laden (Generating-State mit Spinner-Animation)
4. **Kein wire:poll** auf der Script-Show-Seite
5. Der Benutzer muss die Seite **manuell neu laden** oder via Navigation zurueckkehren, um den aktualisierten Status zu sehen

**Ergebnis:** Der Benutzer sieht den Generating-Spinner, muss aber selbst refreshen, um das Ergebnis zu sehen. Es gibt keine Push-Benachrichtigung, wenn die Generierung abgeschlossen ist.

### 4.2 Benchmark-System: Livewire Polling

Die Benchmark-Show-Seite nutzt **Livewire Polling** fuer Echtzeit-Updates:

**Datei:** `resources/views/livewire/benchmarks/show.blade.php:26`

```blade
@if($isRunning || $isEvaluating) wire:poll.2s @endif
```

- **Polling-Intervall:** 2 Sekunden
- **Bedingung:** Nur aktiv wenn Run laeuft oder ausgewertet wird
- **Auto-Start:** `x-init="$wire.startRun()"` bei ausstehenden Results

### 4.3 Broadcasting-Konfiguration

Es existiert **keine** `config/broadcasting.php`. Broadcasting/WebSockets sind nicht konfiguriert. Die Anwendung nutzt weder Laravel Echo noch Pusher/Reverb.

### 4.4 Notification-System

Es gibt **kein** Notification-System (`app/Notifications/` existiert nicht). Keine E-Mail-, Datenbank- oder Push-Benachrichtigungen bei abgeschlossener Generierung.

---

## 5. Fehlerbehandlung

### 5.1 GenerateScriptStage — Multi-Layer-Fehlerbehandlung

#### Layer 1: Provider-Failover

```php
foreach ($attempts as $attempt) {
    try {
        // ... Generierung ...
        return; // Erfolg → sofort raus
    } catch (\Throwable $e) {
        Log::warning('AI provider failed, attempting failover', [...]);
        continue; // Naechster Provider
    }
}
// Alle fehlgeschlagen:
$this->stage->update(['status' => StageStatus::Pending]);
$script->update(['status' => ScriptStatus::Error]);
throw $lastException; // Job als fehlgeschlagen markieren
```

**Verhalten:**
- Jeder Provider wird einmal versucht
- Bei Fehler → naechster Provider in der Failover-Kette
- Alle fehlgeschlagen → Stage zurueck auf Pending, Script auf Error
- Exception wird re-thrown → Job landet in `failed_jobs`

#### Layer 2: Korrektur-Schleife (inhaltliche Fehler)

- Maximal 3 Versuche (0, 1, 2) pro Provider
- Bei schlechter Qualitaet (Score < 4.0): Feedback-basierte Korrektur
- Nach 3 Versuchen: Ergebnis wird akzeptiert (auch wenn Score < 4.0)

#### Layer 3: Zertifizierungs-Fehler (Graceful Degradation)

```php
// In certifyBlocks()
catch (\Throwable $e) {
    Log::warning('Certification evaluation failed', [...]);
    // Bei Evaluator-Fehler → durchlassen (kein Block der Generierung)
    return new CertificationResult(passed: true, score: 0, critique: '', isCertified: false);
}
```

**Verhalten:** Wenn der QualityEvaluator selbst fehlschlaegt, wird die Generierung **nicht blockiert** — der Text wird ohne Zertifizierung gespeichert.

### 5.2 RunBenchmarkModel — Isolierte Fehlerbehandlung

```php
catch (\Throwable $e) {
    $this->result->update([
        'status' => BenchmarkResultStatus::Error,
        'error_message' => $e->getMessage(),
    ]);
}
// Immer: checkRunCompletion()
```

**Verhalten:**
- Fehler werden im Result gespeichert (nicht re-thrown)
- Run-Completion wird trotzdem geprueft
- Kein Retry (tries=1)
- Wenn alle Results fehlschlagen → Run-Status = Failed

### 5.3 EvaluateBenchmarkRun — Stille Fehlerbehandlung

```php
catch (\Throwable $e) {
    Log::warning('Benchmark evaluation failed', [...]);
    // Kein Status-Update, kein Re-throw
}
```

**Verhalten:** Fehler werden nur geloggt. Die Evaluation gilt als "nicht vorhanden", nicht als "fehlgeschlagen". Kein Retry.

### 5.4 Retry-Logik

| Job | Queue-Retries | Interne Retries | Provider-Failover |
|-----|--------------|-----------------|-------------------|
| GenerateScriptStage | Standard (1) | 3 Korrekturversuche | Ja (alle aktiven Provider) |
| RunBenchmarkModel | 1 (explizit) | Keine | Nein |
| EvaluateBenchmarkRun | 1 (explizit) | Keine | Nein |

### 5.5 Logging-Strategie

| Level | Verwendung |
|-------|-----------|
| `Log::info` | Stage reasoning, Korrektur-Details |
| `Log::warning` | Provider-Failover, Certification-Fehler, Benchmark-Fehler |
| `Log::error` | Komplettes Scheitern (alle Provider fehlgeschlagen) |

### 5.6 User-Feedback bei Fehlern

- **Script-Generierung:** `ScriptStatus::Error` wird als rotes Badge auf der Show-Seite angezeigt. Kein detailliertes Fehler-Feedback fuer den User.
- **Benchmark:** `BenchmarkResultStatus::Error` mit `error_message` wird in der UI angezeigt.
- **Keine Toast-Notifications** oder Modal-Dialoge bei Fehlern.

---

## 6. Sequenzdiagramme

### 6.1 Hauptpipeline: Script-Generierung (vollstaendig)

```mermaid
sequenceDiagram
    actor User
    participant LW as Livewire Create/Edit/Show
    participant Q as Queue (database)
    participant Job as GenerateScriptStage
    participant Orch as ScriptOrchestratorAgent
    participant Reframe as ReframeLogicAgent
    participant EKB as EmpathyKernelBuilder
    participant KRS as KeywordResonanceScorer
    participant Stage as Stage01WarmUpAgent
    participant AI as AI Provider API
    participant QE as QualityEvaluatorAgent
    participant BQC as BenchmarkQualityChecker
    participant DB as Database

    User->>LW: Script erstellen / Regenerieren
    LW->>DB: Script + Stage erstellen (Generating)
    LW->>Q: GenerateScriptStage::dispatch($stage)
    LW->>User: Redirect zu Show-Seite (Spinner)

    Q->>Job: Job starten

    Job->>DB: stage.status = Generating
    Job->>DB: AiProviderService: Failover-Kette laden

    loop Pro Provider-Versuch
        Job->>Orch: generate(script, stageNumber)

        Note over Orch: Nur beim 1. Durchlauf (keine Korrektur):
        Orch->>DB: Beliefs ohne ReframeLogic laden
        loop Pro Belief ohne Reframe
            Orch->>Reframe: prompt("Generiere Reframe-Logik")
            Reframe->>AI: API-Aufruf
            AI-->>Reframe: {belief_kern, gegenteil, naturgesetz, suggestion}
            Orch->>DB: belief.update(positive_reframe_logic)
        end

        Orch->>EKB: build(empathyMap)
        EKB-->>Orch: EmpathyKernel

        Orch->>KRS: scoreAndRank(beliefs, kernel)
        KRS-->>Orch: Ranked Beliefs

        Orch->>Stage: new Stage01WarmUpAgent(script, count, kernel)
        Orch->>Stage: prompt(text + correctionFeedback)
        Stage->>AI: API-Aufruf (structured output)
        AI-->>Stage: {reasoning, wirklichkeiten[]}
        Stage-->>Orch: transformResponse → {reasoning, blocks[]}
        Orch-->>Job: {reasoning, blocks, usage, meta, kernel}

        Job->>DB: stage.blocks().create(blocks)

        Note over Job: Qualitaetspruefung
        Job->>QE: new QualityEvaluatorAgent(stage, context, beliefs, texts)
        Job->>QE: prompt("Bewerte die Texte")
        QE->>AI: API-Aufruf (structured output)
        AI-->>QE: {evaluations[], ranking, certification}
        QE-->>Job: Evaluationsergebnis

        Job->>BQC: enforceHardCaps(blocks, beliefs, aiEval)
        BQC-->>Job: {hard_cap_applied, hard_cap_reason, evaluation}

        alt Score >= 4.0 ODER maxAttempts erreicht
            Job->>DB: stage.update(Generated, text, cost, usage)
            Job->>DB: GenerationLog.create(...)
            Job->>DB: Alle Stages fertig? → script.status = Complete/Draft
        else Score < 4.0 UND Korrekturen uebrig
            Job->>DB: stage.blocks().delete()
            Note over Job: correctionFeedback + empathyRepairHints aufbauen
        end
    end

    alt Alle Provider fehlgeschlagen
        Job->>DB: stage.status = Pending
        Job->>DB: script.status = Error
        Job->>Q: throw Exception → failed_jobs
    end

    Note over User: Manueller Page-Refresh noetig
    User->>LW: Seite neu laden
    LW->>DB: Script + Stages laden
    LW->>User: Ergebnis anzeigen
```

### 6.2 Benchmark-Pipeline

```mermaid
sequenceDiagram
    actor User
    participant LW as Livewire Benchmarks/Show
    participant Q as Queue (benchmark)
    participant RBM as RunBenchmarkModel
    participant EBR as EvaluateBenchmarkRun
    participant Orch as ScriptOrchestratorAgent
    participant AI as AI Provider API
    participant BQC as BenchmarkQualityChecker
    participant QE as QualityEvaluatorAgent
    participant DB as Database

    User->>LW: Benchmark starten
    LW->>Q: RunBenchmarkModel::dispatch() pro Modell

    Note over LW: wire:poll.2s aktiv

    par Pro Modell (parallel)
        Q->>RBM: Job starten
        RBM->>DB: result=Running, run=Running
        RBM->>Orch: resolveAgent() → Stage01WarmUpAgent
        RBM->>AI: agent.prompt()
        AI-->>RBM: Generierte Bloecke
        RBM->>BQC: evaluate(blocks, formality, beliefs)
        BQC-->>RBM: quality_score + quality_details
        RBM->>DB: result.update(Completed, blocks, scores)
        RBM->>DB: checkRunCompletion()
    end

    LW->>DB: Polling: Status pruefen (alle 2s)
    LW->>User: Fortschritts-Updates anzeigen

    Note over LW: Run abgeschlossen

    LW->>Q: EvaluateBenchmarkRun::dispatch($run, provider, model)
    Q->>EBR: Job starten
    EBR->>DB: Completed Results laden
    EBR->>QE: new QualityEvaluatorAgent(alle Texte)
    EBR->>AI: agent.prompt("Bewerte alle Texte")
    AI-->>EBR: {evaluations[], ranking}

    loop Pro Result
        EBR->>DB: evaluation.updateOrCreate(scores, summary)
        EBR->>BQC: enforceHardCaps(blocks, beliefs, eval)
        alt Hard-Cap angewendet
            EBR->>DB: evaluation.update(overall gedeckelt)
        end
    end

    LW->>User: Finale Ergebnisse anzeigen
```

### 6.3 Korrektur-Schleife Detail

```mermaid
flowchart TD
    A[Start: correctionAttempt = 0] --> B{correctionAttempt <= maxCorrectionAttempts?}
    B -->|Ja| C[Alte Bloecke loeschen wenn Korrektur]
    C --> D[orchestrator.generate mit correctionFeedback]
    D --> E[Bloecke in DB speichern]
    E --> F[certifyBlocks: QualityEvaluator + HardCaps]
    F --> G{Score >= 4.0?}
    G -->|Ja| H[BREAK - Ergebnis akzeptiert]
    G -->|Nein| I{maxAttempts erreicht?}
    I -->|Ja| H
    I -->|Nein| J[correctionFeedback aufbauen]
    J --> K[Kritik + HardCap-Gruende]
    K --> L[empathyRepairHints]
    L --> M[correctionAttempt++]
    M --> B
    B -->|Nein| H
    H --> N[Stage als Generated speichern]
```

---

## Anhang: Konfigurierte AI-Provider

**Datei:** `config/ai.php`

| Provider | Default-Modell | Aktive Modelle | Driver |
|----------|---------------|----------------|--------|
| Anthropic | claude-sonnet-4-6 | claude-sonnet-4-6, claude-sonnet-4-5 | anthropic |
| DeepSeek (Default) | deepseek-chat | deepseek-chat | deepseek |
| Gemini | gemini-2.0-flash | gemini-2.5-pro | gemini |
| OpenAI | gpt-4.1 | gpt-5.2, gpt-5.1 | openai |
| Mistral | mistral-large-latest | mistral-large-latest | mistral |

**Spezial-Defaults:**
- `default_for_images` → gemini
- `default_for_audio` → openai
- `default_for_transcription` → openai
- `default_for_embeddings` → openai
- `default_for_reranking` → cohere

---

## Anhang: Datei-Referenzen

| Datei | Beschreibung |
|-------|--------------|
| `app/Jobs/GenerateScriptStage.php` | Kern-Job der Script-Generierung |
| `app/Jobs/RunBenchmarkModel.php` | Benchmark-Generierungs-Job |
| `app/Jobs/EvaluateBenchmarkRun.php` | Benchmark-Evaluations-Job |
| `app/Services/AiProviderService.php` | Provider-Verwaltung und Kostenberechnung |
| `app/Services/BenchmarkQualityChecker.php` | Deterministischer Qualitaetspruefer |
| `app/Services/EmpathyKernelBuilder.php` | EmpathyKernel-Konstruktion |
| `app/Services/EmpathyMapSummaryGenerator.php` | Menschenlesbare Map-Zusammenfassungen |
| `app/Services/Scoring/KeywordResonanceScorer.php` | Belief-Resonanz-Scoring |
| `app/Ai/Agents/ScriptOrchestratorAgent.php` | Orchestrierung der Generierungs-Pipeline |
| `app/Ai/Agents/Stage01WarmUpAgent.php` | Stufe-1-Generierungs-Agent |
| `app/Ai/Agents/QualityEvaluatorAgent.php` | AI-basierte Qualitaetsbewertung |
| `app/Ai/Agents/ReframeLogicAgent.php` | Belief → Reframe-Logik Transformation |
| `app/Ai/Agents/EmpathyFusionAgent.php` | Szene-Anker-Generierung aus EmpathyMap |
| `app/Ai/Agents/StageAgent.php` | Abstrakte Basis fuer Stage-Agenten |
| `app/Ai/Support/CertificationResult.php` | Value-Object fuer Zertifizierungsergebnis |
| `app/Ai/Support/EmpathyKernel.php` | Value-Object fuer Empathy-Daten |
| `app/Enums/ScriptStatus.php` | Script-Zustaende |
| `app/Enums/StageStatus.php` | Stage-Zustaende |
| `app/Enums/BenchmarkResultStatus.php` | Benchmark-Result-Zustaende |
| `app/Enums/BenchmarkRunStatus.php` | Benchmark-Run-Zustaende |
| `app/Enums/GenerationType.php` | Generierungs-Typen fuer Logging |
| `app/Models/GenerationLog.php` | Kosten- und Token-Tracking |
| `config/ai.php` | AI-Provider-Konfiguration |
| `config/queue.php` | Queue-Konfiguration |
