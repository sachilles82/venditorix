# Venditorix — Vollstaendige Workflow-Analyse: Script-Erstellung

> **Datum:** 2026-02-27 | **Methode:** Multi-Agenten-Codeanalyse | **Scope:** Gesamter Workflow von Formulareingabe bis fertiges KI-Script

---

## Inhaltsverzeichnis

1. [Executive Summary](#1-executive-summary)
2. [Gesamtablauf-Diagramm](#2-gesamtablauf-diagramm)
3. [Phase 1: Formular-Eingabe und Datenerfassung](#3-phase-1-formular-eingabe-und-datenerfassung)
4. [Phase 2: Validierung und Datenbank-Operationen](#4-phase-2-validierung-und-datenbank-operationen)
5. [Phase 3: Job-Dispatch und Queue-Verarbeitung](#5-phase-3-job-dispatch-und-queue-verarbeitung)
6. [Phase 4: AI-Agent-Orchestrierung](#6-phase-4-ai-agent-orchestrierung)
7. [Phase 5: Qualitaetssicherung und Korrektur-Schleife](#7-phase-5-qualitaetssicherung-und-korrektur-schleife)
8. [Phase 6: Ergebnis-Speicherung und Anzeige](#8-phase-6-ergebnis-speicherung-und-anzeige)
9. [Abhaengigkeitsmatrix](#9-abhaengigkeitsmatrix)
10. [Datenmodell-Uebersicht](#10-datenmodell-uebersicht)
11. [Fehlerbehandlung und Edge Cases](#11-fehlerbehandlung-und-edge-cases)
12. [Detailanalysen (Verweise)](#12-detailanalysen-verweise)

---

## 1. Executive Summary

Venditorix generiert KI-gestuetzte Verkaufsscripts nach der kybernetischen 12-Stufen-Verkaufstechnik. Der Workflow umfasst 6 Phasen:

1. **Formulareingabe** — Der User konfiguriert in einem Livewire-Formular 14 Parameter (Branche, Produkt, Zielgruppe, Glaubenssaetze, Tonalitaet, KI-Provider, etc.)
2. **Validierung & DB-Ops** — Daten werden validiert, Script + Stage werden in der DB erstellt, Beliefs ueber Pivot-Tabelle verknuepft
3. **Asynchrone Verarbeitung** — Ein Queue-Job (`GenerateScriptStage`) uebernimmt die Generierung im Hintergrund
4. **AI-Orchestrierung** — Der `ScriptOrchestratorAgent` koordiniert eine Pipeline aus ReframeLogicAgent, EmpathyKernelBuilder, BeliefResonanceScorer und Stage01WarmUpAgent
5. **Qualitaetssicherung** — Der QualityEvaluatorAgent bewertet nach 9-10 Kriterien, ein PHP-Sanitizer prueft Hard-Caps. Bei Nicht-Bestehen: bis zu 3 Korrektur-Durchlaeufe
6. **Speicherung & Anzeige** — Ergebnisse werden als ABCD-Bloecke gespeichert, der User sieht sie auf der Show-Seite

**Aktueller Stand:** Nur Stufe 1 ("Aufwaermphase und Vertrauensaufbau") ist implementiert. Die Stufen 2-12 sind geplant aber noch nicht umgesetzt.

**Kernarchitektur:** Laravel 12 + Livewire 4 + Laravel AI SDK (v0) mit Agent-per-Stage-Design. PostgreSQL mit pgvector. 5 AI-Provider (DeepSeek als Default, Anthropic, Gemini, OpenAI, Mistral) mit automatischem Failover.

---

## 2. Gesamtablauf-Diagramm

```mermaid
flowchart TD
    subgraph Phase1["Phase 1: Formular-Eingabe"]
        U[User] -->|"Oeffnet Formular"| LW["Livewire Scripts\Create"]
        LW --> F1["1. Name eingeben"]
        F1 --> F2["2. Gespraechsart waehlen<br/>(speechCategory → speechType)"]
        F2 --> F3["3. Branche waehlen<br/>(industryId)"]
        F3 --> F4["4. Produkt waehlen<br/>(productId, abhaengig von Branche)"]
        F4 --> F5["5. Zielgruppe waehlen<br/>(targetAudienceId)"]
        F5 --> F6["6. Tonalitaet konfigurieren<br/>(formality, customerMood, salesTone, fuchsIntensity)"]
        F6 --> F7["7. Glaubenssaetze waehlen<br/>(selectedBeliefIds, 3 Ebenen)"]
        F7 --> F8["8. KI-Einstellungen<br/>(aiProvider, aiModel, exampleCount)"]
    end

    subgraph Phase2["Phase 2: Validierung & DB"]
        F8 -->|"generate() klick"| VAL["Validierung<br/>(13 Regeln)"]
        VAL --> CS["Script erstellen<br/>(status: Generating)"]
        CS --> BS["Beliefs syncen<br/>(Pivot: belief_script)"]
        BS --> ST["Stage 1 erstellen<br/>(Aufwaermphase, status: Generating)"]
    end

    subgraph Phase3["Phase 3: Queue"]
        ST -->|"dispatch()"| JOB["GenerateScriptStage<br/>(Queue: default)"]
        ST -->|"redirect"| SHOW["Show-Seite<br/>(Spinner)"]
    end

    subgraph Phase4["Phase 4: AI-Orchestrierung"]
        JOB --> PROV["Provider aufloesen<br/>(Primary + Failover-Kette)"]
        PROV --> RFA["ReframeLogicAgent<br/>(pro Belief ohne Reframe)"]
        RFA --> EKB["EmpathyKernelBuilder<br/>(wenn EmpathyMap vorhanden)"]
        EKB --> BRS["BeliefResonanceScorer<br/>(Ranking nach Empathy-Resonanz)"]
        BRS --> S01["Stage01WarmUpAgent<br/>(Hauptgenerierung,<br/>~8.000-15.000 Token Prompt)"]
    end

    subgraph Phase5["Phase 5: Qualitaetssicherung"]
        S01 --> BLK["Bloecke in DB speichern"]
        BLK --> QEA["QualityEvaluatorAgent<br/>(9-10 Kriterien, Skala 1-5)"]
        QEA --> BQC["BenchmarkQualityChecker<br/>(3 Hard-Caps:<br/>Dornen, Berater-Sprech, Ebenen-Bruch)"]
        BQC --> CHK{"Score >= 4.0<br/>ODER max 3 Versuche?"}
        CHK -->|"Nein"| KORR["Korrektur-Feedback<br/>+ Empathy-Repair-Hints"]
        KORR -->|"correctionFeedback"| S01
        CHK -->|"Ja"| SAVE
    end

    subgraph Phase6["Phase 6: Speicherung"]
        SAVE["Stage als Generated speichern<br/>+ GenerationLog + Kosten"]
        SAVE --> STATUS{"Alle Stages fertig?"}
        STATUS -->|"Ja"| COMP["Script: Complete"]
        STATUS -->|"Nein"| DRAFT["Script: Draft"]
    end

    SHOW -.->|"Manueller Refresh"| RESULT["Ergebnis anzeigen<br/>(ABCD-Bloecke)"]

    style Phase1 fill:#e3f2fd
    style Phase2 fill:#f3e5f5
    style Phase3 fill:#fff3e0
    style Phase4 fill:#e8f5e9
    style Phase5 fill:#fce4ec
    style Phase6 fill:#f1f8e9
```

---

## 3. Phase 1: Formular-Eingabe und Datenerfassung

**Datei:** `app/Livewire/Scripts/Create.php` | **View:** `resources/views/livewire/scripts/create.blade.php`

### 3.1 Formularfelder und Eingabe-Reihenfolge

Das Formular besteht aus **8 Sektionen** mit **14 Hauptfeldern** und **4 Modals** fuer Inline-Erstellung:

| # | Sektion | Felder | Abhaengigkeit |
|---|---------|--------|---------------|
| 1 | Script benennen | `name` | Keine |
| 2 | Leitfaden waehlen | `speechCategory` → `speechType` | speechType abhaengig von speechCategory |
| 3 | Branche & Produkt | `industryId` → `productId` | productId abhaengig von industryId |
| 4 | Zielgruppe / Persona | `targetAudienceId`, `formality`, `customerMood` | Keine untereinander |
| 5 | Verkaufs-Tonalitaet | `salesTone` | Keine |
| 6 | Fuchs-Intensitaet | `fuchsIntensity` (1-5) | Keine |
| 7 | Glaubenssaetze | `selectedBeliefIds` (3 Ebenen) | General immer; Industry wenn Branche gewaehlt; Product wenn Produkt gewaehlt |
| 8 | KI-Einstellungen | `aiProvider` → `aiModel`, `exampleCount` | aiModel abhaengig von aiProvider |

### 3.2 Reaktivitaetsketten (Updated-Hooks)

Vier Kaskaden-Effekte steuern die Formular-Logik:

**`updatedIndustryId()` — Branche aendert sich:**
```
industryId aendert sich
  → productId = null (Produkte sind branchenabhaengig)
  → products Computed Property invalidiert
  → selectedBeliefIds: NUR General-Beliefs bleiben
  → industryBeliefs + productBeliefs invalidiert
```

**`updatedProductId()` — Produkt aendert sich:**
```
productId aendert sich
  → alte Produkt-Beliefs aus selectedBeliefIds entfernt
  → productBeliefs invalidiert
```

**`updatedSpeechCategory()` — Gespraechsart aendert sich:**
```
speechCategory aendert sich
  → speechType = null (Leitfaeden sind kategorieabhaengig)
```

**`updatedAiProvider()` — KI-Provider aendert sich:**
```
aiProvider aendert sich
  → aiModel = null (Modelle sind providerabhaengig)
  → availableModels invalidiert
```

### 3.3 Inline-Erstellungsfunktionen

Ueber 4 Modals koennen fehlende Stammdaten direkt im Formular erstellt werden:

| Funktion | Modal | Erstellt | Auto-Select |
|----------|-------|---------|-------------|
| `createIndustry()` | create-industry | `Industry::firstOrCreate()` | industryId gesetzt |
| `createProduct()` | create-product | `Product::firstOrCreate()` | productId gesetzt |
| `createTargetAudience()` | create-target-audience | `TargetAudience::firstOrCreate()` | targetAudienceId gesetzt |
| `createBelief()` | create-belief | `Belief::create()` | Belief automatisch ausgewaehlt |

**Besonderheit `suggestReframeLogic()`:** Ruft den `ReframeLogicAgent` synchron auf, um eine positive Reframe-Logik fuer einen neuen Glaubenssatz vorzuschlagen. Nutzt Few-Shot-Prompting und Erickson'sche Nominalisierungen.

### 3.4 Belief-System (Dreistufig)

Glaubenssaetze sind in 3 psychologische Ebenen unterteilt:

| BeliefScope | PsychologicalLayer | Bedeutung im Yes-Set | Sichtbarkeit |
|-------------|-------------------|---------------------|-------------|
| General | Environment (Umwelt) | Leichtes Ja — Markt-Realitaeten | Immer sichtbar |
| Industry | Experience (Erfahrung) | Tieferes Ja — Branchen-Erlebnisse | Wenn Branche gewaehlt |
| Product | Values (Werte) | Verbindendes Ja — innere Werte | Wenn Produkt gewaehlt |

---

## 4. Phase 2: Validierung und Datenbank-Operationen

### 4.1 Validierungsregeln der `generate()` Methode

13 Validierungsregeln werden geprueft:

| Feld | Regeln | Pflicht |
|------|--------|---------|
| `name` | required, string, max:255 | Ja |
| `speechType` | required, Enum SpeechType (10 Werte) | Ja |
| `formality` | required, Enum Formality (sie/du) | Ja |
| `customerMood` | required, Enum CustomerMood (7 Werte) | Ja |
| `salesTone` | required, Enum SalesTone (4 Werte) | Ja |
| `fuchsIntensity` | required, integer, 1-5 | Ja |
| `industryId` | required, exists:industries | Ja |
| `productId` | required, exists:products | Ja |
| `targetAudienceId` | required, exists:target_audiences | Ja |
| `selectedBeliefIds` | required, array, min:1 | Ja (mind. 1) |
| `selectedBeliefIds.*` | integer, exists:beliefs | — |
| `aiProvider` | nullable, string | Nein |
| `aiModel` | nullable, string | Nein |

### 4.2 Datenbank-Operationen (sequenziell)

```
1. Script erstellen
   └── Auth::user()->scripts()->create({
         name, speech_type, formality, customer_mood, sales_tone,
         fuchs_intensity, industry_id, product_id, target_audience_id,
         status: ScriptStatus::Generating,
         ai_provider, ai_model
       })

2. Beliefs verknuepfen
   └── $script->beliefs()->sync($selectedBeliefIds)
       → Pivot-Tabelle: belief_script

3. Stage 1 erstellen
   └── $script->stages()->create({
         stage_number: 1,
         name: 'Aufwaermphase und Vertrauensaufbau',
         status: StageStatus::Generating,
         example_count: $exampleCount
       })
```

---

## 5. Phase 3: Job-Dispatch und Queue-Verarbeitung

### 5.1 Job-Dispatch

```php
GenerateScriptStage::dispatch($stage);
$this->redirect(route('scripts.show', $script), navigate: true);
```

Der Job wird in die `default`-Queue (database driver) eingereiht. Der User wird sofort zur Show-Seite weitergeleitet und sieht einen Generating-Spinner.

### 5.2 Provider-Failover-Kette

Der Job baut eine Failover-Kette auf:

```
1. Primary: $script->ai_provider ?: config('ai.default')  // z.B. 'deepseek'
2. Failover: AiProviderService::getFailoverChain($primary)
   → Alle aktiven Provider (is_enabled + API-Key vorhanden)
   → Sortiert nach sort_order
   → Primary ausgeschlossen
```

Jeder Provider wird einmal versucht. Bei API-Fehler → naechster Provider.

### 5.3 Dispatch-Punkte

`GenerateScriptStage` wird aus 3 Livewire-Komponenten dispatcht:

| Quelle | Datei | Zeile | Kontext |
|--------|-------|-------|---------|
| Erstgenerierung | `Scripts/Create.php` | 409 | Nach Script-Erstellung |
| Re-Generierung | `Scripts/Edit.php` | 378 | Bei Aenderungen |
| Stufen-Regenerierung | `Scripts/Show.php` | 326 | Nach manueller Bearbeitung |

---

## 6. Phase 4: AI-Agent-Orchestrierung

### 6.1 Orchestrator-Pipeline

Der `ScriptOrchestratorAgent` (kein Agent-Interface, reiner Service) koordiniert 4 Schritte:

```mermaid
sequenceDiagram
    participant Job as GenerateScriptStage
    participant Orch as ScriptOrchestratorAgent
    participant RFA as ReframeLogicAgent<br/>(T=0.3, 30s)
    participant EKB as EmpathyKernelBuilder<br/>(PHP-only)
    participant BRS as BeliefResonanceScorer
    participant S01 as Stage01WarmUpAgent<br/>(T=0.65, 120s)
    participant AI as AI Provider API

    Job->>Orch: generate(script, stageNumber, exampleCount, correctionFeedback?)

    Note over Orch: Schritt 1: Provider/Model aufloesen

    alt Kein correctionFeedback (Erstgenerierung)
        Note over Orch: Schritt 2: Beliefs anreichern
        loop Pro Belief ohne positive_reframe_logic
            Orch->>RFA: prompt(beliefText)
            RFA->>AI: API-Call
            AI-->>RFA: {belief_kern, gegenteil, naturgesetz_prinzip, suggestion}
            RFA-->>Orch: Reframe-Logik
            Note over Orch: Ergebnis in DB gespeichert<br/>(spart kuenftig Tokens)
        end
    end

    Note over Orch: Schritt 3: Empathy-Kernel bauen
    alt script.empathy_map_id vorhanden
        Orch->>EKB: build(empathyMap)
        EKB-->>Orch: EmpathyKernel Value Object
        Orch->>BRS: scoreAndRank(beliefs, kernel)
        BRS-->>Orch: Ranked Beliefs
    end

    Note over Orch: Schritt 4: Hauptgenerierung
    Orch->>S01: new Stage01WarmUpAgent(script, count, kernel)
    Orch->>S01: prompt(instruction + correctionFeedback?)
    S01->>AI: Structured Output API-Call
    AI-->>S01: {reasoning, wirklichkeiten[]}
    S01-->>Orch: transformResponse() → {reasoning, blocks[]}
    Orch-->>Job: {reasoning, blocks, usage, meta, empathy_kernel, empathy_kernel_hash}
```

### 6.2 Agenten im Detail

| Agent | Zweck | Temp | Timeout | Input | Output |
|-------|-------|------|---------|-------|--------|
| **ReframeLogicAgent** | Negativen Belief → positive Reframe-Logik | 0.3 | 30s | Belief-Text | `{belief_kern, gegenteil, naturgesetz_prinzip, suggestion}` |
| **Stage01WarmUpAgent** | "Unbestreitbare Wirklichkeiten" generieren (Yes-Set) | 0.65 | 120s | Script-Kontext, Beliefs, EmpathyKernel | `{reasoning, wirklichkeiten[{a, b, c, d, ...}]}` |
| **QualityEvaluatorAgent** | Blindbewertung nach 9-10 Kriterien | 0.2 | 120s | Stage-Texte, Beliefs, Kontext | `{evaluations[], ranking, recommends_certification}` |
| **EmpathyFusionAgent** | Filmbare Szene-Anker generieren | 0.0 | 60s | EmpathyMap-Kontext | `{scene_anchors, throughline}` |
| **EmpathyMapAnalysisAgent** | Marketing/Vertriebs/Produkt-Empfehlungen | 0.7 | 120s | EmpathyMap-Kontext | `{marketing[], vertrieb[], produkt[]}` |

### 6.3 Prompt-Aufbau des Stage01WarmUpAgent

Der System-Prompt umfasst ~8.000-15.000 Tokens mit 25 modularen Bausteinen:

```
 1. Psychologisches Fundament (Realitaets-Synchronisation)
 2. Rolle ("Venditorix Strategie-Fuchs")
 3. Anzahl-Pflicht (exakt N Wirklichkeiten)
 4. Fuchs-Filter (Dornen-Blacklist, Abstraktions-Lift)
 5. Negativbeispiele (3 Anti-Patterns)
 6. Intensitaets-Steuerung (Level 1-5, Nominalisierungen)
 7. Mood-Amplification (Satzlaenge, Fuellwoerter)
 8. Laengen-Vorgaben (pro Ebene via SalesTone.rhythmMap())
 9. Kybernetische Kette (Umwelt → Erfahrung → Werte)
10. Ebenen-Kalibrierung (3-Ebenen-Resonanz)
11. 8-stufiger Denkschritt-Plan (Chain-of-Thought)
12. Beduerfnis-Kompass (5 Grundbeduerfnisse)
13. Gespraechskontext (Branche, Produkt, Beliefs, Zielgruppe)
14. Tonalitaet (Formality, Mood)
15. Syntax-Formel (A+B+C+D Blockstruktur)
16. Kamera-Regel (filmbare Szenen im B-Teil)
17. Empathy-Instruktionen (nur wenn EmpathyKernel vorhanden)
18. Abstraktions-Lift (Dritter-Person-Test)
19. Logik-Bruecke (kausale Scharniere: weil/denn/da)
20. Anti-Akademik-Filter (Fuchs-Sprache erzwingen)
21. Startsequenzen (tonabhaengige A-Teil-Formulierungen)
22. B-Teil-Pflicht (Zielgruppen-Bezug)
23. D-Teil-Optionen (Bestaetigungstags)
24. Kontextuelle Deduktion (Regel fuer fehlende Beliefs)
25. Qualitaetsregeln (Gedankenlesen-Effekt, natuerliches Deutsch)
```

**Few-Shot-Strategie:**
- Primaer: `StageLibraryExample`-Datensaetze aus der DB (priorisiert nach Layer-Match)
- Fallback: 3 hardcodierte Hochkontrast-Szenarien (IT/Cloud, Handwerk, Beratung)

### 6.4 ABCD-Blockstruktur

Jede "Wirklichkeit" besteht aus 4 Bloecken:

| Block | Label | Zweck | Beispiel |
|-------|-------|-------|---------|
| **A** | Startsequenz | Einleitung, Aufmerksamkeit gewinnen | "Viele Unternehmer erleben..." |
| **B** | Wahrnehmungsbruecke | Filmbare Szene, Gedankenlesen-Effekt | "...wenn sie am Schreibtisch sitzen und merken, dass..." |
| **C** | Volksglaubenssatz | Reframe auf Werte-Ebene via kausalem Scharnier | "...weil nachhaltige Zusammenarbeit bedeutet, dass..." |
| **D** | Bestaetigungstag | Zustimmung einholen | "...kennen Sie das?" / "...oder?" |

---

## 7. Phase 5: Qualitaetssicherung und Korrektur-Schleife

### 7.1 Zweistufige Qualitaetspruefung

**Stufe 1: QualityEvaluatorAgent (AI-basiert)**

9-10 Bewertungskriterien (Skala 1-5):

| Kriterium | 1 Punkt | 5 Punkte |
|-----------|---------|----------|
| `gedankenlesen_effekt` | Zu allgemein | "Woher weiss der das?" |
| `belief_stimmigkeit` | Dornen-Verletzung | Kern aufgegriffen, toxische Woerter vermieden |
| `natuerlichkeit` | KI/Bandwurmsatz/Berater-Sprech | Natuerlich gesprochenes Deutsch |
| `zielgruppen_passung` | Falsche Tonalitaet | Perfekt zugeschnitten |
| `dramaturgie` | Monoton | Spannende Steigerung |
| `formeltreue` | Teile fehlen | A+B+C+D fehlerfrei |
| `kybernetische_reihenfolge` | Keine erkennbare Leiter | Klare 3-Stufen-Leiter |
| `reframe_qualitaet` | Kein Reframe, Angst-Trigger | Perfekter Abstraktions-Lift |
| `ebenen_kalibrierung` | Alle Bloecke identisch | Klares 3-Stufen-Gefaelle |
| `empathy_alignment` | (Optional) Kein Kundenwelt-Bezug | Mirror Tokens verankert |

Zertifizierung nur bei: Durchschnitt >= 4.5, kein Einzelscore < 4.0

**Stufe 2: BenchmarkQualityChecker (PHP-Sanitizer)**

3 Hard-Caps die den AI-Score ueberschreiben:

| Hard-Cap | Score-Deckel | Pruefung |
|----------|-------------|----------|
| Dornen-Cross-Match | max 1.5 | `PsychologicalThornMap`: Belief-Schmerzwoerter in C-Bloecken |
| Berater-Sprech | max 2.0 | `FuchsVokabular::forbiddenTermsPattern()` |
| Ebenen-Bruch | max 1.5 | `EbenenResonanz`: Layer-spezifische verbotene Woerter |

### 7.2 Korrektur-Schleife (Self-Healing)

```mermaid
flowchart TD
    A["Versuch 0: Normale Generierung"] --> B["Bloecke speichern"]
    B --> C["Qualitaetspruefung<br/>(QualityEvaluator + Hard-Caps)"]
    C --> D{"Score >= 4.0?"}
    D -->|"Ja"| E["Ergebnis akzeptiert"]
    D -->|"Nein"| F{"Versuch < 3?"}
    F -->|"Nein"| E
    F -->|"Ja"| G["Korrektur-Feedback aufbauen:<br/>- Kritik des Evaluators<br/>- Hard-Cap-Verletzungen<br/>- Empathy-Repair-Hints"]
    G --> H["Alte Bloecke loeschen"]
    H --> I["Versuch N+1: Generierung<br/>mit correctionFeedback"]
    I --> B
```

Maximal 3 Versuche (0, 1, 2) pro Provider. Nach dem 3. Versuch wird das Ergebnis unabhaengig vom Score akzeptiert.

---

## 8. Phase 6: Ergebnis-Speicherung und Anzeige

### 8.1 Speicherung bei Erfolg

```
1. stage.blocks().create(blocks)
   → StageBlock-Records mit block_type (A/B/C/D), content, sort_order,
     belief_reference, psychological_layer, is_deduced, dornen_vermieden

2. stage.update({
     status: StageStatus::Generated,
     generated_text, reasoning,
     prompt_tokens, completion_tokens, total_cost,
     ai_provider, ai_model,
     empathy_kernel_snapshot, empathy_kernel_hash
   })

3. GenerationLog::create({
     script_stage_id, generation_type, ai_provider, ai_model,
     prompt_tokens, completion_tokens, total_cost, duration_ms
   })

4. Script-Status pruefen:
   Alle Stages Generated/Edited? → ScriptStatus::Complete
   Sonst → ScriptStatus::Draft
```

### 8.2 Echtzeit-Updates

**Wichtig:** Die Script-Generierung nutzt **kein Polling, kein Broadcasting und keine WebSockets**. Der User muss die Show-Seite manuell neu laden, um das Ergebnis zu sehen.

| Feature | Echtzeit-Mechanismus |
|---------|---------------------|
| Script-Generierung | Keiner — manueller Refresh noetig |
| Benchmark-System | `wire:poll.2s` waehrend Run laeuft |

---

## 9. Abhaengigkeitsmatrix

### 9.1 Daten-Erstellungsreihenfolge (FK-Dependency-Chain)

```
User (Pflicht, Auth)
  ├── Industry (global oder user-eigen)
  │     └── Product (branchenabhaengig)
  ├── TargetAudience (global oder user-eigen)
  ├── EmpathyMap (optional, fuer Empathy-Kernel)
  └── Belief (3 Scopes: General, Industry, Product)
        ├── General: keine FK-Abhaengigkeit
        ├── Industry: industry_id erforderlich
        └── Product: industry_id + product_id erforderlich

Script (erfordert: User, Industry, Product, TargetAudience, min. 1 Belief)
  └── ScriptStage (erfordert: Script)
        └── StageBlock (erfordert: ScriptStage)
              └── GenerationLog (erfordert: ScriptStage)
```

### 9.2 Feld-Abhaengigkeiten im Formular

```
speechCategory ──→ speechType
industryId ──────→ productId ──→ productBeliefs ──→ selectedBeliefIds
                └→ industryBeliefs ──────────────→ selectedBeliefIds
aiProvider ──────→ aiModel
```

### 9.3 Agent-Abhaengigkeiten

```
ScriptOrchestratorAgent
  ├── ReframeLogicAgent        (1x pro Belief ohne Reframe-Logik, sequenziell)
  ├── EmpathyKernelBuilder     (1x, reine PHP-Logik, kein AI-Call)
  ├── BeliefResonanceScorer    (1x, reine PHP-Logik)
  └── Stage01WarmUpAgent       (1x, der AI-Hauptcall)
      └── StageAgent (Basisklasse)
          ├── FuchsVokabular   (Verbotslisten)
          ├── FuchsIntensitaet (5-Level-System)
          ├── EbenenResonanz   (3 Ebenen-Profile)
          └── PsychologicalThornMap (5 Schmerz-Cluster)

QualityEvaluatorAgent          (eigenstaendig, wird vom Job aufgerufen)
BenchmarkQualityChecker        (eigenstaendig, PHP-Sanitizer)
```

---

## 10. Datenmodell-Uebersicht

### 10.1 Entity-Relationship-Diagramm

```mermaid
erDiagram
    User ||--o{ Script : besitzt
    User ||--o{ Industry : besitzt
    User ||--o{ Product : besitzt
    User ||--o{ TargetAudience : besitzt
    User ||--o{ EmpathyMap : besitzt
    User ||--o{ Belief : besitzt

    Industry ||--o{ Product : hat
    Industry ||--o{ Belief : "hat (scope=industry)"

    Product ||--o{ Belief : "hat (scope=product)"

    Script }o--|| Industry : referenziert
    Script }o--|| Product : referenziert
    Script }o--|| TargetAudience : referenziert
    Script }o--o| EmpathyMap : "optional referenziert"
    Script }o--o{ Belief : "N:M via belief_script"

    Script ||--o{ ScriptStage : hat
    ScriptStage ||--o{ StageBlock : hat
    ScriptStage ||--o{ GenerationLog : hat

    StageLibraryExample ||--|| StageLibraryExample : "eigenstaendig"
```

### 10.2 Kern-Models

| Model | Tabelle | Kern-Felder | Beziehungen |
|-------|---------|-------------|-------------|
| **Script** | `scripts` | name, speech_type, formality, customer_mood, sales_tone, fuchs_intensity, status, ai_provider, ai_model | BelongsTo: User, Industry, Product, TargetAudience, EmpathyMap; BelongsToMany: Belief; HasMany: ScriptStage |
| **ScriptStage** | `script_stages` | stage_number, name, generated_text, reasoning, status, example_count, tokens, cost, empathy_kernel_snapshot | BelongsTo: Script; HasMany: StageBlock, GenerationLog |
| **StageBlock** | `stage_blocks` | block_type (A/B/C/D), label, content, belief_reference, psychological_layer, is_deduced, sort_order, embedding (vector 1536) | BelongsTo: ScriptStage |
| **Belief** | `beliefs` | text, scope, psychological_layer, positive_reframe_logic | BelongsTo: Industry, Product, User; BelongsToMany: Script |
| **Industry** | `industries` | name | BelongsTo: User; HasMany: Product, Script |
| **Product** | `products` | name, description | BelongsTo: Industry, User; HasMany: Script |
| **TargetAudience** | `target_audiences` | name, role, age_group, description | BelongsTo: User; HasMany: Script |

### 10.3 Status-Zustandsdiagramme

**ScriptStatus:**
```
[Erstellt] → Generating → Complete (alle Stages fertig)
                        → Draft (nicht alle Stages fertig)
                        → Error (alle Provider fehlgeschlagen)
Draft ↔ Generating (bei Re-Generierung)
```

**StageStatus:**
```
[Erstellt] → Generating → Generated → Edited (User bearbeitet)
                        → Pending (Fehler, alle Provider)
Generated/Edited → Generating (Re-Generierung)
```

### 10.4 Kern-Enums

| Enum | Werte | Besonderheit |
|------|-------|-------------|
| `SpeechType` | 10 Werte (7 Telefon + 3 POS) | `forCategory()` filtert nach Kategorie |
| `CustomerMood` | 7 Werte (skeptisch, genervt, neugierig, ...) | `hardConstraints()` mit maxWordsPerSentence, Fuellwort-Toleranz |
| `SalesTone` | 4 Werte (balanced, analytical, direct, empathetic) | `rhythmMap()` fuer Layer-spezifische Laengen |
| `FuchsIntensitaet` | 5 Level (Standard-KI bis Radikaler Fuchs) | Nominalisierungs-Dichte, Kamera-Schaerfe |
| `BeliefScope` | 3 Werte (general, industry, product) | Mapping zu PsychologicalLayer |
| `PsychologicalLayer` | 3 Werte (environment, experience, values) | Kybernetische Tiefe |

---

## 11. Fehlerbehandlung und Edge Cases

### 11.1 Fehlerbehandlungs-Schichten

| Schicht | Mechanismus | Verhalten bei Fehler |
|---------|-------------|---------------------|
| **Provider-Failover** | Alle aktiven Provider durchprobieren | Naechster Provider in Kette |
| **Korrektur-Schleife** | 3 Generierungsversuche mit Feedback | Ergebnis nach 3. Versuch akzeptiert |
| **Evaluator-Fehler** | try/catch um QualityEvaluator | Generierung wird nicht blockiert (Graceful Degradation) |
| **Alle Provider gescheitert** | Stage → Pending, Script → Error | Job landet in `failed_jobs`, Exception wird re-thrown |

### 11.2 Edge Cases

| Edge Case | Verhalten |
|-----------|-----------|
| Kein AI-Provider aktiv | Config-Default wird als Fallback verwendet |
| aiProvider/aiModel null | `AiProviderService.resolveModel()` nutzt Config-Default |
| Keine Beliefs mit Reframe-Logik | `ReframeLogicAgent` wird pro Belief aufgerufen, Ergebnis in DB gespeichert |
| Keine EmpathyMap verknuepft | EmpathyKernel wird nicht gebaut, Empathy-Features uebersprungen |
| Keine StageLibraryExamples in DB | 3 hardcodierte Fallback-Szenarien werden als Few-Shots verwendet |
| User refresht vor Job-Completion | Sieht "Generating"-Spinner, muss erneut refreshen |
| Branchenwechsel mit ausgewaehlten Beliefs | Nur General-Beliefs bleiben, Industry/Product-Beliefs werden entfernt |

### 11.3 Fehlende Features

| Feature | Status |
|---------|--------|
| Echtzeit-Updates (Broadcasting/Polling) fuer Script-Generierung | **Nicht implementiert** |
| Stufen 2-12 der Verkaufstechnik | **Geplant, nicht implementiert** |
| Notification-System | **Nicht vorhanden** |
| Automatische Job-Ketten (Stage 1 → Stage 2 → ...) | **Nicht vorhanden** |

---

## 12. Detailanalysen (Verweise)

Die folgenden Detailanalysen enthalten die vollstaendigen technischen Details:

| Dokument | Fokus | Datei |
|----------|-------|-------|
| 01 — Livewire Create-Komponente | Formularfelder, Computed Properties, Reaktivitaetsketten, Inline-Erstellung, generate()-Methode | [`docs/analyse/01-livewire-create-komponente.md`](analyse/01-livewire-create-komponente.md) |
| 02 — AI-Agenten-Architektur | 7 Agenten, Prompt-Engineering, Orchestrierung, Provider-Konfiguration, Support-Klassen | [`docs/analyse/02-ai-agenten-architektur.md`](analyse/02-ai-agenten-architektur.md) |
| 03 — Backend-Pipeline | Jobs, Services, Status-Management, Echtzeit-Updates, Fehlerbehandlung, Sequenzdiagramme | [`docs/analyse/03-backend-pipeline.md`](analyse/03-backend-pipeline.md) |
| 04 — Datenmodelle und Beziehungen | 17 Models, 17 Enums, ER-Diagramm, Factories, FK-Dependency-Chain | [`docs/analyse/04-datenmodelle-beziehungen.md`](analyse/04-datenmodelle-beziehungen.md) |
