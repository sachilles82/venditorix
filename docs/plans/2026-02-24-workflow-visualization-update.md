# Workflow-Visualisierung Update - Implementation Plan

> **For Claude:** REQUIRED SUB-SKILL: Use superpowers:executing-plans to implement this plan task-by-task.

**Goal:** Update `resources/views/workflow.blade.php` to match current codebase state across all 9 content tabs.

**Architecture:** Tab-by-tab edits using Edit tool (old_string → new_string). Each task is one tab. No structural HTML changes needed for most tabs - just PHP data array updates. Tab 10 (Update-Prompt) is NOT touched.

**Tech Stack:** Blade templates, PHP arrays, Tailwind CSS classes

**Design Doc:** `docs/plans/2026-02-24-workflow-visualization-update-design.md`

---

### Task 1: Tab 1 - Uebersicht aktualisieren

**Files:**
- Modify: `resources/views/workflow.blade.php` (lines ~40-152)

**Step 1: Update Pfad 2 execution model**

Find the Pfad 2 description text and replace:
```
Old: Ausfuehrung via <strong>Concurrency::defer()</strong> (inline, kein Queue). Erzeugt BenchmarkResult Records.
New: Ausfuehrung via <strong>Queue Dispatch</strong> (async, parallel). Erzeugt BenchmarkResult Records.
```

**Step 2: Update component counts**

Replace the `$groups` PHP array (around line 101-108) with updated counts:
```php
$groups = [
    ['Agents (5)', 'purple', ['StageAgent (Abstract)', 'Stage01WarmUpAgent', 'QualityEvaluatorAgent', 'ReframeLogicAgent', 'ScriptOrchestratorAgent']],
    ['Jobs (3)', 'amber', ['GenerateScriptStage', 'RunBenchmarkModel', 'EvaluateBenchmarkRun']],
    ['Services (2)', 'green', ['AiProviderService', 'BenchmarkQualityChecker']],
    ['Models (16)', 'sky', ['Script', 'ScriptStage', 'StageBlock', 'Belief', 'TargetAudience', 'Industry', 'Product', 'User', 'BenchmarkScenario', 'BenchmarkRun', 'BenchmarkResult', 'BenchmarkEvaluation', 'AiProviderSetting', 'AiModelPrice', 'GenerationLog', 'StageLibraryExample']],
    ['Enums (14)', 'orange', ['PsychologicalLayer', 'SalesTone', 'Formality', 'CustomerMood', 'SpeechType', 'ExampleSize', 'AgeGroup', 'BeliefScope', 'TargetAudienceRole', 'ScriptStatus', 'StageStatus', 'BenchmarkRunStatus', 'BenchmarkResultStatus', 'GenerationType']],
    ['Livewire (18)', 'cyan', ['Scripts/Create', 'Scripts/Show', 'Scripts/Index', 'Scripts/Edit', 'Benchmarks/Create', 'Benchmarks/Show', 'Benchmarks/Index', 'Benchmarks/Charts', 'Benchmarks/ScenarioForm', 'Settings/Profile', 'Settings/Password', 'Settings/Appearance', 'Settings/Theme', 'Settings/AiProviders', 'Settings/TwoFactor', 'Settings/TwoFactor/RecoveryCodes', 'Settings/DeleteUserForm', 'Actions/Logout']],
];
```

**Step 3: Add new architecture principles**

In the `$principles` array (around line 134), add two new entries after the existing 6:
```php
['Self-Correction', 'Correction-Loop mit BenchmarkQualityChecker: score < 4.0 triggert Neugenerierung mit Feedback (max 2 Runden).'],
['Response Transformation', 'AI-Schema (wirklichkeiten a/b/c/d) wird via transformResponse() in einheitliches blocks-Format umgewandelt.'],
```

**Step 4: Commit**
```
git add resources/views/workflow.blade.php
git commit -m "docs(workflow): update Tab 1 counts, execution model, architecture principles"
```

---

### Task 2: Tab 2 - Script-Flow aktualisieren

**Files:**
- Modify: `resources/views/workflow.blade.php` (lines ~157-319)

**Step 1: Insert Correction-Loop step between current steps 6 and 7**

In the `$steps` PHP array, add a new step after the current step 6 ("Blocks speichern") and before step 7 ("Qualitaetsbewertung"). Renumber steps 7-8 to 8-9. The new step 7:

```php
[
    'nr' => 7,
    'title' => 'Correction-Loop (Self-Correction)',
    'component' => 'GenerateScriptStage (Korrektur)',
    'file' => 'app/Jobs/GenerateScriptStage.php:57-102',
    'color' => 'amber',
    'details' => [
        'BenchmarkQualityChecker prueft generierte Blocks (score 0-5)',
        'Wenn score < 4.0: Blocks loeschen, correctionFeedback generieren',
        'Agent erneut aufrufen mit Feedback zur Selbstkorrektur',
        'Maximal 2 Korrekturrunden (maxCorrectionAttempts = 2)',
        'CertificationResult Objekt: passed, score, critique, isCertified, vagueTerms',
    ],
],
```

**Step 2: Update step 8 (was 7) - Qualitaetsbewertung**

Update the details to include CertificationResult and fuchs_ritterschlag:
```php
[
    'nr' => 8,
    'title' => 'Qualitaetsbewertung',
    'component' => 'QualityEvaluatorAgent',
    'file' => 'app/Ai/Agents/QualityEvaluatorAgent.php',
    'color' => 'red',
    'details' => [
        'Temperature: 0.3 (deterministische Bewertung)',
        '8 Kriterien: ja_zwang, belief_stimmigkeit, natuerlichkeit, ...',
        'Vague Terms Radar: erkennt abstrakte Nominalisierungen',
        'Resonanz-Zertifizierung wenn avg >= 4.5 (CertificationResult)',
        'detected_vague_terms, is_resonance_certified, fuchs_ritterschlag auf StageBlock speichern',
    ],
],
```

**Step 3: Update step 9 (was 8) - Status aktualisieren**

Add error case:
```php
[
    'nr' => 9,
    'title' => 'Status aktualisieren',
    'component' => 'GenerateScriptStage (Abschluss)',
    'file' => 'app/Jobs/GenerateScriptStage.php',
    'color' => 'amber',
    'details' => [
        'ScriptStage: status = Generated',
        'generated_text, reasoning, ai_provider, ai_model speichern',
        'prompt_tokens, completion_tokens, total_cost speichern',
        'Script: status = Draft oder Complete',
        'Bei Totalausfall: Stage → Pending, Script → Error',
    ],
],
```

**Step 4: Commit**
```
git commit -m "docs(workflow): update Tab 2 with correction-loop, error handling, renumbered steps"
```

---

### Task 3: Tab 3 - Benchmark-Flow aktualisieren

**Files:**
- Modify: `resources/views/workflow.blade.php` (lines ~324-615)

**Step 1: Fix Phase 2 Step 1 (startRun)**

Replace Concurrency::defer references:
```
Old: 'file' => 'app/Livewire/Benchmarks/Show.php:203',
New: 'file' => 'app/Livewire/Benchmarks/Show.php:330',
```

Replace details array:
```php
'details' => [
    'Alle pending BenchmarkResult IDs sammeln',
    'BenchmarkRun status auf Running setzen',
    'RunBenchmarkModel::dispatch() pro Result (Queue, nicht inline!)',
    'Jeder Job laeuft asynchron auf der "benchmark" Queue',
],
```

**Step 2: Fix Phase 3 Step 1 (evaluateRun)**

```
Old: 'file' => 'app/Livewire/Benchmarks/Show.php:182',
New: 'file' => 'app/Livewire/Benchmarks/Show.php:183',
```

Replace details:
```php
'details' => [
    'User waehlt Evaluator Provider + Model in der UI',
    'Nur moeglich wenn Run finished (Completed/Failed)',
    'EvaluateBenchmarkRun::dispatch() (Queue)',
    'isEvaluating Flag fuer UI-Loading-State',
],
```

**Step 3: Fix Phase 2 header text**

```
Old: Parallele AI-Generierung ueber Concurrency::defer().
New: Parallele AI-Generierung ueber Queue Dispatch.
```

**Step 4: Fix comparison table**

In `$comparison` array, replace the first row:
```
Old: ['Ausfuehrung', 'Queue Dispatch (async)', 'Concurrency::defer() (inline)'],
New: ['Ausfuehrung', 'Queue Dispatch (async)', 'Queue Dispatch (async, parallel)'],
```

Add new row after "Mehrere Models":
```php
['Self-Correction', 'Ja - Correction-Loop (max 2 Runden)', 'Nein - einmalige Generierung'],
```

**Step 5: Commit**
```
git commit -m "docs(workflow): fix Tab 3 Concurrency→Queue, update line refs, add self-correction comparison"
```

---

### Task 4: Tab 4 - Agents aktualisieren

**Files:**
- Modify: `resources/views/workflow.blade.php` (lines ~620-775)

**Step 1: Update StageAgent**

In the `$agents` PHP array, update the StageAgent entry:
- Add `transformResponse()` and update `instructions()` description in methods:
```php
'methods' => [
    'stageNumber(): int' => 'Abstract - Gibt die Stage-Nummer zurueck',
    'instructions(): Stringable|string' => 'Abstract - System-Prompt fuer den AI-Agent',
    'messages(): iterable' => 'Abstract - Few-Shot-Beispiele',
    'schema(): array' => 'Abstract - JSON-Schema fuer strukturierte Ausgabe',
    'scriptContext(): string' => 'Formatiert Script-Metadaten + Beliefs nach PsychologicalLayer gruppiert',
    'transformResponse(array): array' => 'Hook: Transformiert AI-Response (Default: Durchreichen)',
],
```

Add to implements:
```php
'implements' => ['Agent', 'Conversational', 'HasStructuredOutput', 'Promptable'],
```

**Step 2: Update Stage01WarmUpAgent**

Update methods:
```php
'methods' => [
    'instructions(): string' => '~160 Zeilen: A+B+C+D Formel, Anti-Halluzinationsregeln, Negativbeispiele, Startsequenzen, Wahrnehmungsbruecken',
    'messages(): iterable' => 'loadLayerAwareExamples() (max 2 pro Layer, max 6) oder fallbackFewShots() (2 Messages)',
    'schema(): array' => 'JSON-Schema mit wirklichkeiten (a/b/c/d Felder) - wird via transformResponse() in blocks umgewandelt',
    'transformResponse(array): array' => 'Wandelt wirklichkeiten-Format (a/b/c/d) in blocks-Format (block_type, label, content, ...)',
    'startSequencesForTone()' => 'Tone-spezifische Startsequenzen (analytical/direct/empathetic: je 7, balanced: alle 41)',
    'allStartSequences()' => '41 universelle Startsequenzen',
    'loadLayerAwareExamples()' => 'Laedt StageLibraryExamples: max 2 pro PsychologicalLayer, priorisiert',
    'fallbackFewShots()' => 'Hardcoded Immobilien-Beispiel (2 Messages) als Fallback',
],
```

Update schema:
```php
'schema' => '{ reasoning: string, wirklichkeiten: [{ a: string, b: string, c: string, d: string, belief_reference: string, psychological_layer: enum[environment|experience|values], is_deduced: bool }] }  →  transformResponse() wandelt in: { reasoning, blocks: [{ block_type, label, content, belief_reference, psychological_layer, is_deduced, sort_order }] }',
```

**Step 3: Update ScriptOrchestratorAgent**

Update methods:
```php
'methods' => [
    'resolveAgent(Script, int, int): StageAgent' => 'Factory: Stage 1 = Stage01WarmUpAgent (erweiterbar)',
    'generate(Script, int, int, ?string): array' => 'Orchestriert: enrichBeliefs, Agent aufloesen, prompt(), transformResponse()',
    'selectBeliefs(Script): array' => 'Waehlt 1 Belief pro PsychologicalLayer. Prioritaet: product > industry > general',
    'enrichBeliefsWithReframeLogic(Script)' => 'Auto-generiert Reframe-Logik fuer Beliefs ohne via ReframeLogicAgent',
],
```

**Step 4: Update QualityEvaluatorAgent**

No change needed to the main entry - REJECT criteria are in Tab 8.

**Step 5: Update ReframeLogicAgent**

Update purpose:
```php
'purpose' => 'Transformiert negative Kundenbedenken in positive Reframe-Logik. "Venditorix Strategie-Fuchs". Goldene Regel: 1) Nie negieren, 2) Abstraktions-Lift, 3) Interessens-Gleichlauf, 4) Naturgesetz.',
```

Update methods:
```php
'methods' => [
    'instructions(): string' => 'Goldene Regel (4 Schritte), Dornen-Vermeidung, max 30 Worte Output',
    'messages(): iterable' => '2 Few-Shot-Beispiele (Provisions-Belief + Software-Chaos-Belief)',
],
```

**Step 6: Add CertificationResult after the agents loop**

After the `@endforeach` of agents, add a new section:
```blade
{{-- CertificationResult Value Object --}}
<div class="rounded-xl border border-zinc-200 bg-white dark:border-zinc-700 dark:bg-zinc-900">
    <div class="flex flex-wrap items-center gap-3 border-b border-zinc-200 p-5 dark:border-zinc-700">
        <flux:heading size="lg">CertificationResult</flux:heading>
        <flux:badge color="zinc" size="sm">Value Object</flux:badge>
    </div>
    <div class="space-y-4 p-5">
        <flux:text>Ergebnis der Resonanz-Zertifizierung durch certifyBlocks(). Kapselt alle Qualitaetsinformationen.</flux:text>
        <div>
            <flux:heading size="sm" class="mb-2">Properties</flux:heading>
            <div class="space-y-1">
                @foreach (['bool $passed' => 'Ob die Qualitaetspruefung bestanden wurde (score >= 4.0)', 'float $score' => 'Durchschnittlicher Overall-Score (1-5)', 'string $critique' => 'Textuelle Kritik/Feedback fuer Correction-Loop', 'bool $isCertified' => 'Resonanz-Zertifizierung (avg >= 4.5, kein Score < 4.0)', 'array $vagueTerms' => 'Erkannte abstrakte Nominalisierungen'] as $prop => $desc)
                    <div class="flex items-start gap-2 rounded px-2 py-1 text-sm odd:bg-zinc-50 dark:odd:bg-zinc-800">
                        <code class="shrink-0 text-xs font-medium text-zinc-600 dark:text-zinc-400">{{ $prop }}</code>
                        <span class="text-zinc-500 dark:text-zinc-400">{{ $desc }}</span>
                    </div>
                @endforeach
            </div>
        </div>
        <div class="mt-2 text-xs text-zinc-400">Datei: app/Ai/Support/CertificationResult.php</div>
    </div>
</div>
```

**Step 7: Commit**
```
git commit -m "docs(workflow): update Tab 4 agents with schema, transformResponse, enrichBeliefs, CertificationResult"
```

---

### Task 5: Tab 5 - Datenmodell aktualisieren

**Files:**
- Modify: `resources/views/workflow.blade.php` (lines ~780-984)

**Step 1: Update StageBlock fields**

Add three new fields to StageBlock's fields array:
```php
'original_content' => 'text (Original vor User-Edit)',
'fuchs_ritterschlag' => 'text (nullable, Zertifizierungs-Kommentar)',
'embedding' => 'JSON array (Vektor-Embedding)',
```

**Step 2: Update Belief model**

Add field and fix relations:
```php
'fields' => [
    'text' => 'string (der Glaubenssatz)',
    'scope' => 'BeliefScope: general|industry|product',
    'psychological_layer' => 'PsychologicalLayer Enum',
    'positive_reframe_logic' => 'text (nullable)',
    'industry_id' => 'FK Industry (nullable)',
    'product_id' => 'FK Product (nullable)',
    'user_id' => 'FK User (nullable)',
],
'relations' => ['belongsToMany: scripts()', 'belongsTo: industry(), product(), user()'],
```

**Step 3: Update BenchmarkResult fields**

Add three new fields:
```php
'started_at' => 'timestamp (nullable)',
'raw_output' => 'JSON (nullable, vollstaendige AI-Response)',
'error_message' => 'text (nullable)',
```

**Step 4: Update ScriptStage fields**

Add `name` field:
```php
'name' => 'string',
```

**Step 5: Add new model cards**

Add these new models to the `$models` array: TargetAudience (eigene Karte), GenerationLog, StageLibraryExample.

TargetAudience:
```php
[
    'name' => 'TargetAudience',
    'file' => 'app/Models/TargetAudience.php',
    'color' => 'blue',
    'fields' => [
        'name' => 'string',
        'role' => 'TargetAudienceRole Enum',
        'age_group' => 'AgeGroup Enum',
        'description' => 'text (nullable)',
        'user_id' => 'FK User (nullable)',
    ],
    'relations' => ['belongsTo: user()', 'hasMany: scripts()'],
],
```

GenerationLog:
```php
[
    'name' => 'GenerationLog',
    'file' => 'app/Models/GenerationLog.php',
    'color' => 'blue',
    'fields' => [
        'script_stage_id' => 'FK ScriptStage',
        'generation_type' => 'GenerationType Enum',
        'ai_provider, ai_model' => 'string',
        'prompt_tokens, completion_tokens' => 'int',
        'total_cost' => 'decimal',
        'duration_ms' => 'int',
    ],
    'relations' => ['belongsTo: scriptStage()'],
],
```

StageLibraryExample:
```php
[
    'name' => 'StageLibraryExample',
    'file' => 'app/Models/StageLibraryExample.php',
    'color' => 'blue',
    'fields' => [
        'stage_number' => 'int',
        'speech_type' => 'string',
        'example_number' => 'int',
        'block_a, block_b, block_c, block_d' => 'text',
        'full_text' => 'text',
        'category' => 'string (nullable)',
        'example_context' => 'text (nullable)',
        'psychological_layer' => 'string (nullable)',
    ],
    'relations' => [],
],
```

**Step 6: Update ER diagram**

Add GenerationLog and StageLibraryExample to the ASCII diagram under Script-Erstellungs-Pfad:
```
StageBlock
    |
    v (few-shot source)
StageLibraryExample

ScriptStage ----< GenerationLog
```

**Step 7: Commit**
```
git commit -m "docs(workflow): update Tab 5 with new fields, models, ER diagram"
```

---

### Task 6: Tab 6 - Enums aktualisieren

**Files:**
- Modify: `resources/views/workflow.blade.php` (lines ~988-1135)

**Step 1: Add 5 new enum cards to the `$enums` array**

After the existing 9 enums, add:

```php
[
    'name' => 'ScriptStatus',
    'file' => 'app/Enums/ScriptStatus.php',
    'color' => 'blue',
    'impact' => 'Steuert den Lebenszyklus eines Scripts von Entwurf bis Fertigstellung',
    'cases' => [
        'Draft ("draft")' => 'Entwurf, noch nicht alle Stages generiert',
        'Generating ("generating")' => 'Generierung laeuft (Queue-Job aktiv)',
        'Complete ("complete")' => 'Alle Stages erfolgreich generiert',
        'Error ("error")' => 'Generierung fehlgeschlagen (nach Failover-Chain)',
    ],
],
[
    'name' => 'StageStatus',
    'file' => 'app/Enums/StageStatus.php',
    'color' => 'blue',
    'impact' => 'Steuert den Lebenszyklus einer einzelnen Script-Stage',
    'cases' => [
        'Pending ("pending")' => 'Erstellt, wartet auf Generierung',
        'Generating ("generating")' => 'AI-Generierung laeuft',
        'Generated ("generated")' => 'Erfolgreich generiert, Blocks vorhanden',
        'Edited ("edited")' => 'Manuell vom User bearbeitet',
    ],
],
[
    'name' => 'BenchmarkRunStatus',
    'file' => 'app/Enums/BenchmarkRunStatus.php',
    'color' => 'emerald',
    'impact' => 'Steuert den Lebenszyklus eines Benchmark-Laufs',
    'cases' => [
        'Pending ("pending")' => 'Erstellt, noch nicht gestartet',
        'Running ("running")' => 'Mindestens ein Result wird generiert',
        'Completed ("completed")' => 'Alle Results fertig (mindestens einer erfolgreich)',
        'Failed ("failed")' => 'Alle Results fehlgeschlagen',
    ],
],
[
    'name' => 'BenchmarkResultStatus',
    'file' => 'app/Enums/BenchmarkResultStatus.php',
    'color' => 'emerald',
    'impact' => 'Steuert den Status eines einzelnen Benchmark-Ergebnisses',
    'cases' => [
        'Pending ("pending")' => 'Erstellt, wartet auf Ausfuehrung',
        'Running ("running")' => 'AI-Generierung laeuft',
        'Completed ("completed")' => 'Erfolgreich generiert mit quality_score',
        'Failed ("failed")' => 'Fehlgeschlagen (Timeout oder Provider-Fehler)',
        'Error ("error")' => 'Schwerwiegender Fehler (Exception)',
    ],
],
[
    'name' => 'GenerationType',
    'file' => 'app/Enums/GenerationType.php',
    'color' => 'amber',
    'impact' => 'Kategorisiert den Typ einer AI-Generierung fuer GenerationLog-Tracking',
    'cases' => [
        'Initial ("initial")' => 'Erste Generierung einer Stage',
        'StageRegen ("stage_regen")' => 'Komplette Stage-Neugenerierung',
        'ExampleRegen ("example_regen")' => 'Einzelnes Beispiel (Wirklichkeit) neu generiert',
        'BlockRegen ("block_regen")' => 'Einzelner Block (A/B/C/D) neu generiert',
    ],
],
```

**Step 2: Commit**
```
git commit -m "docs(workflow): add 5 missing enums to Tab 6"
```

---

### Task 7: Tab 7 - A+B+C+D Formel aktualisieren

**Files:**
- Modify: `resources/views/workflow.blade.php` (lines ~1140-1275)

**Step 1: Update Wahrnehmungsbruecken from 6 to 3**

Replace the entire `$bridges` array with 3 techniques:
```php
$bridges = [
    ['Erfahrungs-Szenario', 'Fragt nach konkreter Vergangenheitserfahrung oder bekannter Situation', '"kennen Sie das, wenn man hin und wieder..."', 'Skeptische oder erfahrene Kunden'],
    ['Wunsch-Szenario', 'Malt ein erstrebenswertes Bild oder Wunschzustand', '"sich wuenschen, dass..."', 'Neugierige oder aufgeschlossene Kunden'],
    ['Alltags-Szenario', 'Baut eine alltaegliche, nachfuehlbare Szene auf', '"im Alltag manchmal das Gefuehl haben,..."', 'Genervte oder ueberforderte Kunden'],
];
```

**Step 2: Update section heading**

```
Old: 6 Wahrnehmungsbruecken-Techniken (Teil B)
New: 3 Wahrnehmungsbruecken-Techniken (Teil B)
```

**Step 3: Update grid columns**

```
Old: class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3"
New: class="grid gap-4 sm:grid-cols-3"
```
(For the bridges grid - 3 cards in one row)

**Step 4: Update D-Bestaetigungstag**

In the `$parts` array, fix the D detail text:
```
Old: '4 Optionen: "oder?", "nicht wahr?", "stimmts?", "sehe ich das richtig?"'
New: '4 Optionen: "oder?", "nicht wahr?", "stimmt\'s?", "sehe ich das richtig?"'
```

**Step 5: Update B part description**

In the `$parts` array, update B's detail text:
```
Old: '6 Techniken: Erfahrungsfrage, Emotionaler Zustand, Szenario-Aufbau, Charakter-Attribution, Bedingungs-Bruecke, Kontext-Bruecke'
New: '3 Techniken: Erfahrungs-Szenario, Wunsch-Szenario, Alltags-Szenario'
```

**Step 6: Commit**
```
git commit -m "docs(workflow): update Tab 7 Wahrnehmungsbruecken 6→3, fix D-Tag apostrophe"
```

---

### Task 8: Tab 8 - Qualitaetspipeline aktualisieren

**Files:**
- Modify: `resources/views/workflow.blade.php` (lines ~1280-1410)

**Step 1: Update REJECT criteria from 3 to 4**

Replace the `$rejects` array:
```php
$rejects = [
    ['Dornen-Verletzung', 'C-Teil plappert negative Reizwoerter aus dem Belief nach statt positiv umzuformulieren'],
    ['Szenario-Verweigerung', 'B-Teil ohne echte Szene - nur ein Fuellwort statt nachfuehlbarer Wahrnehmungsbruecke'],
    ['Angst-Trigger', 'Block provoziert eine "Nein"-Antwort oder laesst Bedenken negativ stehen'],
    ['Struktur-Bruch', 'Blocks in falscher Reihenfolge (z.B. Values vor Environment)'],
];
```

**Step 2: Update REJECT section heading**

```
Old: REJECT-Kriterien (automatisch 1 Punkt)
New: REJECT-Kriterien (maximal 1-2 Punkte)
```

**Step 3: Update REJECT description text**

```
Old: Bei Auftreten einer dieser Bedingungen wird die kybernetische_reihenfolge automatisch auf 1 Punkt gesetzt.
New: Bei Auftreten einer dieser Bedingungen werden maximal 1 bis 2 Punkte im Overall-Score vergeben.
```

**Step 4: Update grid from 3 to 4 columns**

```
Old: class="grid gap-3 sm:grid-cols-3"
New: class="grid gap-3 sm:grid-cols-2 lg:grid-cols-4"
```

**Step 5: Update Vague Terms list**

Replace the terms array:
```php
@foreach (['Qualitaet', 'Service', 'Sicherheit', 'Innovation', 'Nachhaltigkeit', 'zeitnah'] as $term)
```

**Step 6: Commit**
```
git commit -m "docs(workflow): update Tab 8 REJECT criteria 3→4, vague terms list"
```

---

### Task 9: Tab 9 - Code-Trace aktualisieren

**Files:**
- Modify: `resources/views/workflow.blade.php` (lines ~1415-1863)

This is the largest task. Multiple changes needed.

**Step 1: Update sort_order in Block-Diagramm**

In the `$wirklichkeiten` array, update sort values from 0-3 repeating to 0-11 global:

Wirklichkeit 1 blocks: sort 0, 1, 2, 3 (stays same)
Wirklichkeit 2 blocks: sort 0→4, 1→5, 2→6, 3→7
Wirklichkeit 3 blocks: sort 0→8, 1→9, 2→10, 3→11

Update the summary text:
```
Old: sort_order wiederholt sich: 0,1,2,3 | 0,1,2,3 | 0,1,2,3
New: sort_order global aufsteigend: 0,1,2,3 | 4,5,6,7 | 8,9,10,11
```

**Step 2: Update all line references in $trace array**

Update each step's `file` field:

| Step | Old file | New file |
|------|----------|----------|
| 2 | GenerateScriptStage.php:34-46 | GenerateScriptStage.php:34-46 (unchanged) |
| 3 | GenerateScriptStage.php:58-62 | GenerateScriptStage.php:67-72 |
| 4 | ScriptOrchestratorAgent.php:16-24 | ScriptOrchestratorAgent.php:16-24 (unchanged) |
| 5 | ScriptOrchestratorAgent.php:33-34 | ScriptOrchestratorAgent.php:31-32 |
| 6 | Stage01WarmUpAgent.php:27-249 | Stage01WarmUpAgent.php:27-183 |
| 8 | Stage01WarmUpAgent.php:340-456 | Stage01WarmUpAgent.php:273 (messages), :341 (fallback) |
| 9 | ScriptOrchestratorAgent.php:36-40 | ScriptOrchestratorAgent.php:47-51 |
| 11 | ScriptOrchestratorAgent.php:42-46 | ScriptOrchestratorAgent.php:55-60 |
| 12 | GenerateScriptStage.php:70-72 | GenerateScriptStage.php:81-83 |
| 13 | GenerateScriptStage.php:77-80 | GenerateScriptStage.php:104-107 |
| 15 | GenerateScriptStage.php:94-103 | GenerateScriptStage.php:121-130 |
| 16 | GenerateScriptStage.php:75 | GenerateScriptStage.php:85 |
| 17 | GenerateScriptStage.php:116-122 | GenerateScriptStage.php:143-149 |

**Step 3: Update Step 6 instructions() line count**

```
Old: '~250 Zeilen System-Prompt wird gebaut:'
New: '~160 Zeilen System-Prompt wird gebaut:'
```

**Step 4: Update Step 8 messages() description**

```
Old: code involving StageLibraryExample...inRandomOrder()->limit(5)
New: loadLayerAwareExamples() - max 2 pro Layer, max 6 total, priorisiert nach PsychologicalLayer
```

**Step 5: Update Step 10 AI-Response schema**

Replace the code block showing blocks format with wirklichkeiten:
```php
'code' => '// AI-Response (JSON, schema-validiert):' . "\n" . '{' . "\n" . '  "reasoning": "Belief-Zuordnung: .....",' . "\n" . '  "wirklichkeiten": [' . "\n" . '    // Wirklichkeit 1 (environment):' . "\n" . '    {a:"Vermutlich", b:"haben Sie sich...", c:"einem guten Angebot", d:"oder?",' . "\n" . '     belief_reference:"...", psychological_layer:"environment", is_deduced:false},' . "\n" . '    // Wirklichkeit 2 (experience): {...}' . "\n" . '    // Wirklichkeit 3 (values): {...}' . "\n" . '  ]  // = 3 Objekte, NICHT 12 Blocks' . "\n" . '}',
```

Update explain:
```php
'explain' => 'Die AI denkt zuerst (reasoning), ordnet Beliefs den Layern zu, waehlt Startsequenzen und Bestaetigungstags. Dann generiert sie 3 Wirklichkeiten als Objekte mit a/b/c/d String-Feldern. ACHTUNG: Das AI-Schema nutzt "wirklichkeiten" (nicht "blocks"). Die Umwandlung in 12 einzelne Blocks erfolgt im naechsten Schritt via transformResponse().',
```

**Step 6: Insert new Step 11.5 - transformResponse()**

Add a new trace step after current Step 11 for `transformResponse()`:
```php
[
    'nr' => 12,
    'title' => 'transformResponse() - Format-Wandlung',
    'actor' => 'Stage01WarmUpAgent',
    'file' => 'app/Ai/Agents/Stage01WarmUpAgent.php:432',
    'color' => 'purple',
    'code' => '// wirklichkeiten → blocks Transformation:' . "\n" . '$sortOrder = 0;' . "\n" . 'foreach ($response[\'wirklichkeiten\'] as $w) {' . "\n" . '    foreach ([\'a\',\'b\',\'c\',\'d\'] as $key) {' . "\n" . '        $blocks[] = [' . "\n" . '            \'block_type\' => strtoupper($key),' . "\n" . '            \'label\'      => match($key) {...},' . "\n" . '            \'content\'    => $w[$key],' . "\n" . '            \'sort_order\'  => $sortOrder++,  // 0-11 global!' . "\n" . '            \'belief_reference\' => $w[\'belief_reference\'],' . "\n" . '            \'psychological_layer\' => $w[\'psychological_layer\'],' . "\n" . '            \'is_deduced\' => $w[\'is_deduced\'],' . "\n" . '        ];' . "\n" . '    }' . "\n" . '}',
    'explain' => 'KRITISCHER TRANSFORMATIONSSCHRITT: Die AI gibt 3 Wirklichkeiten mit a/b/c/d-Feldern zurueck. transformResponse() wandelt jede in 4 einzelne Block-Records um. sort_order zaehlt global von 0 bis 11 (NICHT pro Wirklichkeit). Labels werden aus dem Key abgeleitet (a→Startsequenz, b→Wahrnehmungsbruecke, c→Volksglaubenssatz, d→Bestaetigungstag).',
    'data_in' => '3 Wirklichkeiten-Objekte mit a/b/c/d Strings',
    'data_out' => '12 flache Block-Arrays mit block_type, label, content, sort_order 0-11',
],
```

Renumber subsequent steps accordingly (old 12→13, 13→14, etc. up to old 17→18).

**Step 7: Add Correction-Loop step**

Insert after the blocks-create step (new step 14) and before generated_text step:
```php
[
    'nr' => 15,
    'title' => 'Correction-Loop (wenn noetig)',
    'actor' => 'GenerateScriptStage',
    'file' => 'app/Jobs/GenerateScriptStage.php:57-102',
    'color' => 'amber',
    'code' => 'if ($qualityScore < 4.0 && $correctionAttempt < $maxCorrectionAttempts) {' . "\n" . '    $this->stage->blocks()->delete();' . "\n" . '    $correctionFeedback = "Score: {$qualityScore}. Kritik: {$critique}";' . "\n" . '    // Naechste Iteration mit Feedback' . "\n" . '}',
    'explain' => 'SELF-CORRECTION: Wenn der BenchmarkQualityChecker-Score unter 4.0 liegt, werden alle Blocks geloescht und der Agent mit correctionFeedback erneut aufgerufen. Maximal 2 Korrekturrunden. Das Feedback enthaelt den Score und die textuelle Kritik.',
    'data_in' => 'qualityScore < 4.0, Correction-Feedback aus CertificationResult',
    'data_out' => 'Blocks geloescht, neuer Agent-Aufruf mit correctionFeedback Parameter',
],
```

Renumber subsequent steps.

**Step 8: Update Benchmark-Abweichung section**

Replace Concurrency reference in the benchmark comparison section:
```
Old: laeuft BenchmarkQualityChecker::evaluate()
Keep this, but fix the intro text about "gleichen Schritte 1-10" to account for new step numbers.
```

**Step 9: Update Kurzerklaerung section**

Update step descriptions to reflect new features (Correction-Loop mention, transformResponse mention).

**Step 10: Commit**
```
git commit -m "docs(workflow): update Tab 9 line refs, schema, sort_order, transformResponse, correction-loop"
```

---

### Task 10: Run Pint + Final Verification

**Files:**
- Verify: `resources/views/workflow.blade.php`

**Step 1: Run Pint**
```bash
/c/Users/kinaf/.config/herd/bin/php.bat vendor/bin/pint --dirty --format agent
```

**Step 2: Verify blade renders without errors**
```bash
/c/Users/kinaf/.config/herd/bin/php.bat artisan view:cache
```

**Step 3: Final commit if Pint made changes**
```
git commit -m "style: apply pint formatting to workflow.blade.php"
```
