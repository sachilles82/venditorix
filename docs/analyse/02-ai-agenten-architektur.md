# AI-Agenten-Architektur — Vollstaendige Analyse

**Datum:** 2026-02-27
**Scope:** `app/Ai/Agents/`, `app/Ai/Support/`, `app/Services/AiProviderService.php`, `config/ai.php`

---

## Inhaltsverzeichnis

1. [Architektur-Ueberblick](#1-architektur-ueberblick)
2. [Agent-Uebersicht (Detail)](#2-agent-uebersicht-detail)
3. [Orchestrierungslogik](#3-orchestrierungslogik)
4. [Prompt-Engineering-Analyse](#4-prompt-engineering-analyse)
5. [AI-Provider-Konfiguration](#5-ai-provider-konfiguration)
6. [Support-Klassen](#6-support-klassen)
7. [Abhaengigkeitsdiagramm](#7-abhaengigkeitsdiagramm)

---

## 1. Architektur-Ueberblick

### 1.1 Design-Entscheidung

Venditorix nutzt das **Laravel AI SDK** (`laravel/ai v0`) mit einem **Agent-per-Stage-System**. Jede Stufe der kybernetischen 12-Stufen-Verkaufstechnik erhaelt einen eigenen spezialisierten Agent. Die Entscheidung gegen RAG/LlamaIndex wurde bewusst getroffen (siehe `docs/2026-02-18-ai-architektur-entscheidung.md`), da die Daten hochstrukturiert sind und deterministische Eloquent-Filter genuegen.

### 1.2 Verzeichnisstruktur

```
app/Ai/
├── Agents/
│   ├── StageAgent.php              # Abstrakte Basisklasse fuer alle Stufen-Agenten
│   ├── Stage01WarmUpAgent.php      # Stufe 1: Aufwaermphase (einziger implementierter Stufen-Agent)
│   ├── ScriptOrchestratorAgent.php # Koordiniert alle Agenten, steuert Pipeline
│   ├── ReframeLogicAgent.php       # Generiert positive Reframe-Logik fuer Beliefs
│   ├── QualityEvaluatorAgent.php   # Bewertet generierte Texte nach Fuchs-Kriterien
│   ├── EmpathyMapAnalysisAgent.php # Analysiert Empathy Maps → Marketing/Vertriebs/Produkt-Empfehlungen
│   └── EmpathyFusionAgent.php      # Erzeugt filmbare Szene-Anker und Throughline
└── Support/
    ├── EmpathyKernel.php           # Immutable Value Object: Kunden-Psychologie-Daten
    ├── CertificationResult.php     # DTO: Ergebnis der Qualitaetszertifizierung
    └── GeminiSchemaMap.php         # Override: Rekursives Stripping von Gemini-inkompatiblen Feldern
```

### 1.3 Technologie-Basis

Alle Agenten implementieren Interfaces aus dem Laravel AI SDK:

| Interface | Zweck |
|-----------|-------|
| `Laravel\Ai\Contracts\Agent` | Basis-Agent-Contract |
| `Laravel\Ai\Contracts\Conversational` | Few-Shot Messages (Konversationshistorie) |
| `Laravel\Ai\Contracts\HasStructuredOutput` | JSON-Schema fuer typisierte Outputs |
| `Laravel\Ai\Promptable` | Trait: `prompt()` Methode fuer AI-Aufrufe |

Steuerungs-Attribute via PHP 8 Attributes:
- `#[Temperature(float)]` — Kreativitaetsgrad (0.0 = deterministisch, 1.0 = kreativ)
- `#[Timeout(int)]` — Maximale Wartezeit in Sekunden

---

## 2. Agent-Uebersicht (Detail)

### 2.1 StageAgent (Abstrakte Basisklasse)

**Datei:** `app/Ai/Agents/StageAgent.php`

| Eigenschaft | Wert |
|-------------|------|
| **Zweck** | Abstrakte Basisklasse fuer alle stufenspezifischen Agenten |
| **Klasse** | `abstract class StageAgent implements Agent, Conversational, HasStructuredOutput` |
| **Input** | `Script $script` (Eloquent Model mit allen Kontext-Daten) |
| **Output** | `array{reasoning: string, blocks: array}` (via `transformResponse()`) |

**Bereitgestellte Methoden (Prompt-Bausteine):**

| Methode | Zweck | Laenge (ca.) |
|---------|-------|--------------|
| `scriptContext()` | Kontext-Block: Branche, Produkt, Anrede, Zielgruppe, Beliefs pro Ebene | ~500 Woerter |
| `cameraRuleInstruction()` | KAMERA-REGEL: Erzwingt filmbare Szenen im B-Teil | ~250 Woerter |
| `abstractionLiftInstruction()` | ABSTRAKTIONS-LIFT: Dritter-Person-Test fuer C-Teil | ~250 Woerter |
| `logicBridgeInstruction()` | LOGIK-BRUECKE: Mangel-Gesetz-Kette zwischen B und C | ~300 Woerter |
| `antiAkademikFilterInstruction(?int)` | ANTI-AKADEMIK-FILTER: Fuchs-Sprache vs. Berater-Sprech | ~300 Woerter |
| `moodAmplificationInstruction()` | MOOD-AMPLIFICATION: Satzlaenge, Fuellwort-Toleranz, Fokus-Teil | ~150 Woerter |
| `intensityInstruction()` | FUCHS-INTENSITAET: Nominalisierungs-Dichte, Level 1-5 | ~200 Woerter |
| `psychologicalLayerInstruction()` | EBENEN-KALIBRIERUNG: 3-Ebenen-Resonanz | ~400 Woerter |
| `empathyZoneDesignPrinzip()` | B-Zone (Gedankenlesen) vs. C-Zone (Pacing) | ~150 Woerter |
| `empathyKernelContext(EmpathyKernel)` | Kunden-Psychologie-Daten als Prompt-Kontext | ~200 Woerter |

**Belief-Aufbereitung:**

Die Methode `scriptContext()` gruppiert Beliefs nach `PsychologicalLayer` (Environment, Experience, Values) und erzeugt pro Belief:
1. Den negativen Bedenken-Text
2. Eine **DORNEN-BLACKLIST** (extrahiert via `PsychologicalThornMap::extractCoreKeywords()`)
3. Einen **RICHTUNGS-IMPULS** (die gespeicherte `positive_reframe_logic`)

---

### 2.2 Stage01WarmUpAgent (Stufe 1: Aufwaermphase)

**Datei:** `app/Ai/Agents/Stage01WarmUpAgent.php`

| Eigenschaft | Wert |
|-------------|------|
| **Zweck** | Generiert "unbestreitbare Wirklichkeiten" (Yes-Set) fuer die Aufwaermphase |
| **Klasse** | `class Stage01WarmUpAgent extends StageAgent` |
| **Temperature** | `0.65` (kreativ, aber kontrolliert) |
| **Timeout** | `120` Sekunden |
| **Input** | `Script $script`, `int $exampleCount = 3`, `?EmpathyKernel $kernel` |
| **Output (Schema)** | `{reasoning: string, wirklichkeiten: [{a, b, c, d, belief_reference, psychological_layer, is_deduced, dornen_vermieden, empathy_triade?}]}` |

**Prompt-Aufbau (Reihenfolge im instructions()-String):**

1. **Psychologisches Fundament** — Theorie der Realitaets-Synchronisation
2. **Rolle** — "Venditorix Strategie-Fuchs", Weltklasse-Experte fuer Verkaufs-Kybernetik
3. **Anzahl-Pflicht** — Exakt `$exampleCount` Wirklichkeiten (default: 3)
4. **Fuchs-Filter** — Dornen-Blacklist, Abstraktions-Lift, Reframe-Logik als Kompass
5. **Negativbeispiele** — 3 Anti-Patterns mit Erklaerung
6. **Intensitaets-Steuerung** — Level-abhaengige Nominalisierungs-Dichte
7. **Mood-Amplification** — Emotionaler Zustand bestimmt Satzlaenge/Fuellwoerter
8. **Laengen-Vorgaben** — Pro psychologischer Ebene (via `sales_tone->rhythmMap()`)
9. **Kybernetische Kette** — Dramaturgie: Umwelt → Erfahrung → Werte
10. **Ebenen-Kalibrierung** — 3-Ebenen-Resonanz mit Tonfall-Profilen
11. **Denkschritt-Pflicht** — 8-stufiger Reasoning-Plan vor Generierung
12. **Beduerfnis-Kompass** — 5 Grundbeduerfnisse (Profit, Sicherheit, Komfort, Ansehen, Freude)
13. **Gespraechskontext** — Branche, Produkt, Beliefs, Zielgruppe
14. **Tonalitaet** — Formality, Mood, Speech-Kategorie (POS/Telefon)
15. **Syntax-Formel** — A+B+C+D Blockstruktur
16. **Kamera-Regel** — Filmbare Szenen im B-Teil
17. **Empathy-Instruktionen** — (Nur wenn `EmpathyKernel` vorhanden)
18. **Abstraktions-Lift** — Dritter-Person-Test
19. **Logik-Bruecke** — Kausale Scharniere (weil/denn/da)
20. **Anti-Akademik-Filter** — Fuchs-Sprache erzwingen
21. **Startsequenzen** — Verfuegbare A-Teil-Formulierungen (tonabhaengig)
22. **B-Teil-Pflicht** — Zielgruppen-Bezug
23. **D-Teil-Optionen** — Bestaetigungstags
24. **Kontextuelle Deduktion** — Regel fuer fehlende Beliefs
25. **Qualitaetsregeln** — Gedankenlesen-Effekt, natuerliches Deutsch

**Few-Shot-Strategie:**

1. **Primaer:** `StageLibraryExample`-Datensaetze aus der DB, priorisiert nach `psychological_layer`-Match
   - Pro Layer 1-2 Beispiele laden
   - Bei < 3 Beispielen: Auffuellen mit ungetaggten Beispielen
2. **Fallback:** 3 hardcodierte Hochkontrast-Szenarien (IT/Cloud, Handwerk, Beratung)
   - Jedes Szenario demonstriert die vollstaendige Warum-Kette
   - Zeigt alle 3 psychologischen Ebenen (Umwelt, Erfahrung, Werte)

**transformResponse():**

Konvertiert das verschachtelte `wirklichkeiten`-Format in ein flaches `blocks`-Array:
```
wirklichkeiten[0].a → blocks[0] {block_type: "A", label: "Startsequenz", content: "...", sort_order: 0}
wirklichkeiten[0].b → blocks[1] {block_type: "B", label: "Wahrnehmung", content: "...", sort_order: 1}
...
```

---

### 2.3 ReframeLogicAgent (Positive Reframe-Logik)

**Datei:** `app/Ai/Agents/ReframeLogicAgent.php`

| Eigenschaft | Wert |
|-------------|------|
| **Zweck** | Verwandelt einen negativen Belief in eine positive, unbestreitbare Reframe-Logik |
| **Klasse** | `class ReframeLogicAgent implements Agent, Conversational, HasStructuredOutput` |
| **Temperature** | `0.3` (niedrig — deterministische Logik) |
| **Timeout** | `30` Sekunden (kurze Antwort) |
| **Input** | `string $beliefText`, `?CustomerNeed $need` |
| **Output (Schema)** | `{belief_kern: string, gegenteil: string, naturgesetz_prinzip: string, suggestion: string}` |

**Prompt-Kern:**

1. **Goldene Fuchs-Regel** — Abstraktions-Lift in 4 Schritten
2. **Warum-Kette (3 Pflicht-Schritte):**
   - BELIEF benennen → `belief_kern` (z.B. "EIGENNUTZ")
   - GEGENTEIL definieren → `gegenteil` (z.B. "Beidseitiger wirtschaftlicher Nutzen")
   - NATURGESETZ ableiten → `naturgesetz_prinzip` (z.B. "Das Gesetz der fairen Zusammenarbeit")
3. **Dreifach-Zustimmungstest** — Wettbewerber, Kunde, Unbeteiligter muessen zustimmen
4. **Erickson'sche Nominalisierungen** — Abstrakte Werte-Begriffe als "leere Gefaesse"
5. **Beduerfnis-Filter** — (Optional) Filtert durch erkanntes Grundbeduerfnis

**Few-Shots:** 3 Beispiele (Umwelt-Ebene/Geld, Prozess-Ebene/Zeit, Identitaets-Ebene/Faehigkeit)

**Ergebnis:** Ein Kompass-Satz (max. 30 Woerter), der als logisches Fundament fuer den C-Teil im Yes-Set dient. Wird in `Belief.positive_reframe_logic` gespeichert.

---

### 2.4 QualityEvaluatorAgent (Qualitaetsbewertung)

**Datei:** `app/Ai/Agents/QualityEvaluatorAgent.php`

| Eigenschaft | Wert |
|-------------|------|
| **Zweck** | Blindbewertung generierter Verkaufstexte nach 9-10 Kriterien |
| **Klasse** | `class QualityEvaluatorAgent implements Agent, Conversational, HasStructuredOutput` |
| **Temperature** | `0.2` (sehr niedrig — objektive Bewertung) |
| **Timeout** | `120` Sekunden |
| **Input** | `int $stageNumber`, `string $scenarioContext`, `array $beliefs`, `array $texts`, `?EmpathyKernel $kernel` |
| **Output (Schema)** | `{reasoning, evaluations: [{text_id, scores: {...}, overall, summary, reframe_level, dornen_vermieden, triggered_need, empathy_alignment?, mirror_tokens_found?}], ranking, recommends_certification, detected_vague_terms, syntax_valid}` |

**Bewertungskriterien (Skala 1-5):**

| Kriterium | Beschreibung (1 Punkt) | Beschreibung (5 Punkte) |
|-----------|----------------------|------------------------|
| `gedankenlesen_effekt` | Zu allgemein | "Woher weiss der das?" |
| `belief_stimmigkeit` | Dornen-Verletzung | Kern aufgegriffen, toxische Woerter vermieden |
| `natuerlichkeit` | KI/Bandwurmsatz/Berater-Sprech | Natuerlich gesprochenes Deutsch |
| `zielgruppen_passung` | Falsche Tonalitaet | Perfekt zugeschnitten |
| `dramaturgie` | Monoton | Spannende Steigerung |
| `formeltreue` | Teile fehlen, kein Scharnier | A+B+C+D fehlerfrei mit kausalem Scharnier |
| `kybernetische_reihenfolge` | Keine erkennbare Leiter | Klare 3-Stufen-Leiter |
| `reframe_qualitaet` | Kein Reframe, Angst-Trigger | Perfekter Abstraktions-Lift |
| `ebenen_kalibrierung` | Alle Bloecke identisch | Klares 3-Stufen-Gefaelle spuerbar |
| `empathy_alignment` | (Optional, nur mit Kernel) Kein Kundenwelt-Bezug | Mirror Tokens + Longing verankert |

**FUCHS-REJECT-Kriterien (Hard-Caps):**

| # | Reject-Grund | Score-Cap |
|---|-------------|-----------|
| 1 | Dornen-Verletzung | max 1.5 |
| 2 | Szenario-Verweigerung (keine filmbare Szene) | max 1-2 |
| 3 | Angst-Trigger | max 1-2 |
| 4 | Struktur-Bruch | max 1-2 |
| 5 | Scharnier-Bruch (kein weil/denn/da) | max 2 auf formeltreue + dramaturgie |
| 6 | Berater-Sprech | max 2 auf natuerlichkeit, overall max 2.0 |
| 7 | Ebenen-Bruch | overall max 1.5 |
| 8 | Sicherheits-Gradient-Bruch | Punktabzug |
| 9 | Mirror-Token-Verweigerung (nur mit Kernel) | overall max 2.0 |
| 10 | Longing-Vakuum (nur mit Kernel) | overall max 2.0 |

**Zertifizierungs-Logik:**
- `recommends_certification: true` nur wenn: Durchschnitt >= 4.5, `syntax_valid: true`, kein Einzelscore < 4.0

---

### 2.5 EmpathyMapAnalysisAgent (Empathy-Map-Analyse)

**Datei:** `app/Ai/Agents/EmpathyMapAnalysisAgent.php`

| Eigenschaft | Wert |
|-------------|------|
| **Zweck** | Analysiert eine Customer Empathy Map und leitet Handlungsempfehlungen ab |
| **Klasse** | `class EmpathyMapAnalysisAgent implements Agent, Conversational, HasStructuredOutput` |
| **Temperature** | `0.7` (kreativ — Empfehlungen generieren) |
| **Timeout** | `120` Sekunden |
| **Input** | `string $mapContext` (serialisierte Empathy-Map-Daten) |
| **Output (Schema)** | `{marketing: string[], vertrieb: string[], produkt: string[]}` |

**Prompt-Kern:**

- Rolle: Experte fuer Kundenpsychologie, Vertriebsstrategie und Marketing
- 3 Empfehlungsbereiche: Marketing (Botschaften, Kanaele), Vertrieb (Gespraechsfuehrung, Einwandbehandlung), Produkt (Angebotsgestaltung)
- Max. 4 Empfehlungen pro Bereich
- Sprache des Kunden verwenden, kein Marketing-Jargon

**Few-Shots:** Keine (nur eine User-Message mit dem mapContext)

---

### 2.6 EmpathyFusionAgent (Szene-Anker-Generierung)

**Datei:** `app/Ai/Agents/EmpathyFusionAgent.php`

| Eigenschaft | Wert |
|-------------|------|
| **Zweck** | Erzeugt filmbare Szene-Anker und einen dramaturgischen Throughline-Satz |
| **Klasse** | `class EmpathyFusionAgent implements Agent, Conversational, HasStructuredOutput` |
| **Temperature** | `0.0` (deterministisch — konsistente Szenen-Extraktion) |
| **Timeout** | `60` Sekunden |
| **Input** | `string $mapContext` (serialisierte Empathy-Map-Daten) |
| **Output (Schema)** | `{scene_anchors: {environment: Triplet[], experience: Triplet[], values: Triplet[]}, throughline: string}` |

**Triplet-Struktur:**
```
{ort: string, handlung: string, gegenstand: string}
```

**Prompt-Kern:**

- Rolle: Szenen-Architekt fuer Venditorix Verkaufsskripte
- KAMERA-REGEL: Jede Szene muss filmbar sein
- Pro Ebene (environment, experience, values): Genau 2 Szene-Anker
- Throughline-Format: `{Kernangst} → {Systemzweifel} → {Pruefmassstab}`

**Few-Shots:** Keine (nur eine User-Message mit dem mapContext)

---

### 2.7 ScriptOrchestratorAgent (Koordinator)

**Datei:** `app/Ai/Agents/ScriptOrchestratorAgent.php`

| Eigenschaft | Wert |
|-------------|------|
| **Zweck** | Koordiniert die gesamte Generierungs-Pipeline: Reframe → Empathy → Stage-Agent |
| **Klasse** | `class ScriptOrchestratorAgent` (KEIN Agent-Interface — reiner Service) |
| **Input** | `Script $script`, `int $stageNumber`, `int $exampleCount`, `?string $correctionFeedback` |
| **Output** | `{reasoning, blocks, usage, meta, empathy_kernel, empathy_kernel_hash}` |

**Abhaengigkeiten (Constructor Injection):**
- `AiProviderService` — Provider/Model-Aufloesung
- `EmpathyKernelBuilder` — Baut EmpathyKernel aus EmpathyMap
- `BeliefResonanceScorer` — Rankt Beliefs nach Empathy-Resonanz

**Pipeline-Schritte (in `generate()`):**

```
1. Provider/Model aufloesen (script.ai_provider oder config default)
2. Wenn KEIN correctionFeedback:
   a. enrichBeliefsWithReframeLogic() → ReframeLogicAgent pro Belief
   b. Beliefs neu laden
3. buildEmpathyKernel() → EmpathyKernelBuilder.build(empathyMap)
4. Wenn Kernel vorhanden:
   a. selectBeliefs() → 1 Belief pro Layer (Prioritaet: product > industry > general)
   b. rankBeliefs() → BeliefResonanceScorer.scoreAndRank()
5. resolveAgent() → Stage01WarmUpAgent (aktuell nur Stufe 1)
6. agent.prompt() → AI-Aufruf mit Provider/Model
7. agent.transformResponse() → Flaches Blocks-Format
8. Return: reasoning, blocks, usage, meta, empathy_kernel, empathy_kernel_hash
```

**Belief-Selektion (`selectBeliefs()`):**
- Iteriert ueber alle `PsychologicalLayer`-Cases (Environment, Experience, Values)
- Pro Layer: Der Belief mit dem hoechsten Scope-Wert wird gewaehlt
- Scope-Prioritaet: `product` (0) > `industry` (1) > `general` (2)

**Korrektur-Schleife (`buildEmpathyRepairHints()`):**
- Bei `empathyAlignment < 3`: Erzeugt Empathy-Korrekturhinweise
- Beinhaltet Mirror Tokens, Longings, Fears als konkrete Anweisungen

---

## 3. Orchestrierungslogik

### 3.1 Hauptpipeline (generate)

```
┌─────────────────────┐
│  Script + Kontext    │
│  (Branche, Produkt,  │
│   Beliefs, Zielgruppe)│
└──────────┬──────────┘
           │
           ▼
┌─────────────────────┐     ┌─────────────────────┐
│ ScriptOrchestrator   │────▶│ AiProviderService    │
│  .generate()         │     │  .resolveModel()     │
└──────────┬──────────┘     └─────────────────────┘
           │
           ▼ (Schritt 2a: Pro Belief ohne Reframe-Logik)
┌─────────────────────┐
│ ReframeLogicAgent    │  ← Temperature 0.3, Timeout 30s
│  .prompt()           │  ← Output: {belief_kern, gegenteil, naturgesetz_prinzip, suggestion}
│  x N Beliefs         │  ← Ergebnis in DB gespeichert (spart kuenftig Tokens)
└──────────┬──────────┘
           │
           ▼ (Schritt 3: Wenn empathy_map_id vorhanden)
┌─────────────────────┐
│ EmpathyKernelBuilder │  ← Reine PHP-Logik, kein AI-Call
│  .build(empathyMap)  │  ← Output: EmpathyKernel Value Object
└──────────┬──────────┘
           │
           ▼ (Schritt 4: Belief-Ranking via Empathy-Resonanz)
┌─────────────────────┐
│ BeliefResonanceScorer│  ← Interface (austauschbare Implementierung)
│  .scoreAndRank()     │  ← Output: Priorisierte Beliefs
└──────────┬──────────┘
           │
           ▼ (Schritt 5-6: Hauptgenerierung)
┌─────────────────────┐
│ Stage01WarmUpAgent   │  ← Temperature 0.65, Timeout 120s
│  .prompt()           │  ← ~8.000-15.000 Token System-Prompt
│                      │  ← Few-Shot Examples als Messages
│                      │  ← JSON Schema erzwingt Struktur
└──────────┬──────────┘
           │
           ▼ (Schritt 7: Transformation)
┌─────────────────────┐
│ transformResponse()  │  ← wirklichkeiten[] → blocks[]
└──────────┬──────────┘
           │
           ▼
┌─────────────────────┐
│ Return: reasoning,   │
│ blocks, usage, meta, │
│ empathy_kernel,      │
│ empathy_kernel_hash  │
└─────────────────────┘
```

### 3.2 Verarbeitungsreihenfolge

| Schritt | Agent/Service | Typ | Bedingung |
|---------|--------------|-----|-----------|
| 1 | `AiProviderService.resolveModel()` | Synchron | Immer |
| 2a | `ReframeLogicAgent` (pro Belief) | **Sequenziell** | Nur wenn `!correctionFeedback` UND Belief hat keine `positive_reframe_logic` |
| 3 | `EmpathyKernelBuilder.build()` | Synchron (kein AI) | Nur wenn `script.empathy_map_id` gesetzt |
| 4 | `BeliefResonanceScorer.scoreAndRank()` | Synchron | Nur wenn Kernel vorhanden |
| 5 | `Stage01WarmUpAgent.prompt()` | AI-Call | Immer |
| 6 | `transformResponse()` | Synchron | Immer |

**Wichtig:** Die ReframeLogicAgent-Aufrufe in Schritt 2a sind **sequenziell** (einer pro Belief). Bei 3 Beliefs = 3 AI-Aufrufe. Die Ergebnisse werden in der DB gespeichert, sodass sie bei der naechsten Generierung nicht erneut generiert werden muessen.

### 3.3 Korrektur-Schleife

Wenn der Nutzer das Ergebnis korrigieren will:
1. `generate()` wird mit `correctionFeedback` aufgerufen
2. Schritt 2a (Reframe-Enrichment) wird UEBERSPRUNGEN (Feedback-Modus)
3. EmpathyKernel wird trotzdem gebaut (fuer konsistenten Kontext)
4. Der Stage-Agent erhaelt den Feedback-Text als zusaetzliche User-Message

---

## 4. Prompt-Engineering-Analyse

### 4.1 Verwendete Techniken

| Technik | Einsatzort | Beschreibung |
|---------|-----------|--------------|
| **Chain-of-Thought (CoT)** | Stage01WarmUpAgent | 8-stufiger Denkschritt-Plan im `reasoning`-Feld vor der Generierung |
| **Few-Shot Learning** | Stage01WarmUpAgent, ReframeLogicAgent | Konversationshistorie als User/Assistant-Paare |
| **Negative Examples** | Stage01WarmUpAgent | Explizite Anti-Patterns mit Erklaerung |
| **Schema Enforcement** | Alle Agenten | JSON-Schema erzwingt Ausgabe-Struktur |
| **Role Prompting** | Alle Agenten | "Du bist der Venditorix Strategie-Fuchs" |
| **Constraint-Based Prompting** | StageAgent (Basis) | Verbotslisten, Pflicht-Elemente, Selbst-Checks |
| **Self-Verification** | Stage01WarmUpAgent | Kamera-Test, Stammtisch-Formel, 12-Jaehrigen-Test |
| **Layered Instructions** | StageAgent (Basis) | Modulare Prompt-Bausteine als separate Methoden |
| **Blacklist/Allowlist** | FuchsVokabular, PsychologicalThornMap | Verbotene/erlaubte Woerter programmatisch |
| **Erickson'sche Nominalisierungen** | FuchsIntensitaet | Abstrakte Werte-Begriffe als "leere Gefaesse" |
| **Blind Evaluation** | QualityEvaluatorAgent | Evaluator weiss nicht, welches Modell den Text generiert hat |

### 4.2 Kontext-Injection

Die Kontextdaten werden wie folgt in die Prompts eingebaut:

**Statische Kontexte (aus Script-Model):**
```
- Branche: {script.industry.name}
- Produkt/Dienstleistung: {script.product.name}
- Produktbeschreibung: {script.product.description}
- Gespraechstyp: {script.speech_type.label()}
- Gespraechskategorie: {script.speech_type.categoryLabel()}
- Anrede: {script.formality.label()}
- Emotionaler Zustand: {script.customer_mood.label()}
- Zielgruppe: {targetAudience.name}
- Rolle: {targetAudience.role.label()}
- Altersgruppe: {targetAudience.age_group.label()}
- Persona-Beschreibung: {targetAudience.description}
```

**Beliefs (gruppiert nach PsychologicalLayer):**
```
Umwelt-Ebene (Block 1 — Leichtes Ja):
1. Negatives Bedenken: "..."
   DORNEN-BLACKLIST: ["wort1", "wort2"]
   -> RICHTUNGS-IMPULS: "..."

Erfahrungs-Ebene (Block 2 — Tieferes Ja):
...

Werte-Ebene (Block 3 — Verbindendes Ja):
...
```

**Dynamische Parameter (aus Enums/Support-Klassen):**
- `customer_mood.hardConstraints()` → Satzlaenge, Fuellwort-Toleranz, Fokus-Teil, Tonalitaets-Direktive
- `sales_tone.rhythmMap()` → Laengen-Vorgaben pro psychologischer Ebene
- `formality.promptInstruction()` → Du/Sie-Anrede-Anweisungen
- `customer_mood.promptInstruction()` → Emotionale Zustandsbeschreibung
- `FuchsIntensitaet.forLevel()` → Nominalisierungs-Dichte, Kamera-Regel-Schaerfe, Verbotsliste

**EmpathyKernel (optional):**
```
Aengste: {fears}
Sehnsuechte: {longings}
Zweifel: {doubts}
Kundensprache (Mirror Tokens): {tokens}
Entscheidungskriterien: {criteria}
Dramaturgie: {throughline}
Szene-Anker pro Ebene: ...
```

### 4.3 Schema-Definitionen

Alle Agenten verwenden `HasStructuredOutput` mit dem `JsonSchema`-Builder:

**Stage01WarmUpAgent:**
```php
[
    'reasoning' => string (required),
    'wirklichkeiten' => array[
        {
            a: string,           // Startsequenz
            b: string,           // Wahrnehmungsbruecke
            c: string,           // Volksglaubenssatz
            d: string,           // Bestaetigungstag
            belief_reference: string,
            psychological_layer: enum[environment, experience, values],
            is_deduced: boolean,
            dornen_vermieden: string[],
            empathy_triade: {fear_used, longing_used, doubt_used, mirror_token_used}? (nullable)
        }
    ] (min: exampleCount, max: exampleCount)
]
```

**ReframeLogicAgent:**
```php
[
    'belief_kern' => string,
    'gegenteil' => string,
    'naturgesetz_prinzip' => string,
    'suggestion' => string
]
```

**QualityEvaluatorAgent:**
```php
[
    'reasoning' => string,
    'evaluations' => array[{text_id, scores: {9-10 Kriterien}, overall, summary, ...}],
    'ranking' => int[],
    'recommends_certification' => boolean,
    'detected_vague_terms' => string[],
    'syntax_valid' => boolean
]
```

---

## 5. AI-Provider-Konfiguration

### 5.1 Provider-Abstraktion

**Datei:** `config/ai.php`

| Config-Key | Wert | Beschreibung |
|------------|------|--------------|
| `ai.default` | `deepseek` (via `AI_PROVIDER` env) | Standard-Provider |
| `ai.default_model` | `null` (via `AI_MODEL` env) | Globales Default-Modell |
| `ai.default_for_images` | `gemini` | Bildverarbeitung |
| `ai.default_for_audio` | `openai` | Audioverarbeitung |

### 5.2 Unterstuetzte Provider und Modelle

| Provider | Driver | Aktive Modelle | Default-Modell |
|----------|--------|----------------|----------------|
| **Anthropic** | `anthropic` | Claude Sonnet 4.6, Claude Sonnet 4.5 | `claude-sonnet-4-6` |
| **DeepSeek** | `deepseek` | DeepSeek Chat | `deepseek-chat` |
| **Google Gemini** | `gemini` | Gemini 2.5 Pro | `gemini-2.0-flash` |
| **OpenAI** | `openai` | GPT-5.2, GPT-5.1 | `gpt-4.1` |
| **Mistral** | `mistral` | Mistral Large 3 | `mistral-large-latest` |

**Hinweis:** Viele Modelle sind auskommentiert (Claude Opus 4.6, Haiku 4.5, GPT-4o, etc.) — sie stehen fuer Benchmarks bereit, sind aber im Normalbetrieb deaktiviert.

### 5.3 Model-Metadaten pro Modell

Jedes Modell definiert:
- `label` — Anzeigename
- `openrouter_id` — ID fuer OpenRouter-Preisabfrage
- `context_window` — Kontextfenster-Groesse
- `max_output` — Maximale Ausgabe
- `json_support` — JSON-Unterstuetzung (nativ, Schema, Tool, Begrenzt)
- `batch_discount` / `cache_discount` — Rabatt-Informationen
- `status` — current / preview / legacy
- `suitability` — Eignung (high)

### 5.4 AiProviderService

**Datei:** `app/Services/AiProviderService.php`

| Methode | Zweck |
|---------|-------|
| `getConfiguredProviders()` | Alle Provider aus Config mit Verfuegbarkeitsstatus |
| `getActiveProviders()` | Aktivierte Provider mit API-Key (aus DB `AiProviderSetting`) |
| `getFailoverChain(string)` | Failover-Kette: aktive Provider ohne den primaeren |
| `resolveModel(string, ?string)` | Model-Aufloesung: explizit > DB-Override > Config-Default |
| `getDefault()` | Globaler Default Provider + Model |
| `calculateCost(...)` | Kostenberechnung basierend auf `AiModelPrice`-DB-Tabelle |
| `fetchPricesFromOpenRouter()` | Preise von OpenRouter API holen und in DB speichern |

**Model-Aufloesungs-Prioritaet:**
1. Explizit uebergebenes Modell (`script.ai_model`)
2. DB-Override (`AiProviderSetting.default_model`)
3. Config-Default (`config("ai.providers.{slug}.default_model")`)

---

## 6. Support-Klassen

### 6.1 EmpathyKernel (Value Object)

**Datei:** `app/Ai/Support/EmpathyKernel.php`

Immutables (`final readonly class`) Value Object, das die kondensierte Kunden-Psychologie traegt:

| Feld | Typ | Quelle |
|------|-----|--------|
| `fears` | `string[]` (max 3) | EmpathyMap.pains + barriers (priorisiert) |
| `longings` | `string[]` (max 3) | EmpathyMap.gains (priorisiert) |
| `doubts` | `string[]` (max 3) | EmpathyMap.barriers (priorisiert) |
| `mirrorTokens` | `string[]` (8-15) | EmpathyMap.says_does + thinks_feels (Stopwort-bereinigt) |
| `sceneAnchors` | `{env: Triplet[], exp: Triplet[], val: Triplet[]}` | EmpathyMap.sees, says_does, thinks_feels |
| `decisionCriteria` | `string[]` (max 5) | EmpathyMap.decision_criteria |
| `throughline` | `string` | Gebaut als: `fear[0] → doubt[0] → longing[0]` |
| `sourceMeta` | `{empathy_map_id, updated_at, kernel_version}` | Metadaten fuer Traceability |

### 6.2 CertificationResult (DTO)

**Datei:** `app/Ai/Support/CertificationResult.php`

| Feld | Typ | Beschreibung |
|------|-----|--------------|
| `passed` | `bool` | Grundqualitaet bestanden |
| `score` | `float` | Overall-Score |
| `critique` | `string` | Kurzes Fazit |
| `isCertified` | `bool` | Zertifizierung empfohlen |
| `vagueTerms` | `string[]` | Erkannte vage Begriffe |
| `hardCapApplied` | `bool` | Score wurde gedeckelt |
| `hardCapReason` | `?string` | Grund fuer Deckelung |
| `reframeLevel` | `?string` | stagnant / neutral / superior |
| `empathyAlignment` | `?int` | 1-5 Empathy-Score |
| `mirrorTokensFound` | `?string[]` | Gefundene Mirror Tokens |

### 6.3 GeminiSchemaMap (Vendor Override)

**Datei:** `app/Ai/Support/GeminiSchemaMap.php`
**Namespace:** `Prism\Prism\Providers\Gemini\Maps` (ueberschreibt Prism-Klasse via Composer `exclude-from-classmap`)

**Problem:** Prism's originale SchemaMap stripped `additionalProperties` und `name` nur auf Top-Level. Gemini's API unterstuetzt diese Felder aber auf keiner Verschachtelungsebene.

**Loesung:** Rekursive `stripUnsupportedFields()` Methode, die `additionalProperties` und `name` auf allen Ebenen entfernt (properties, items, anyOf).

### 6.4 Weitere Support-Klassen (app/Support/)

| Klasse | Datei | Zweck |
|--------|-------|-------|
| `FuchsVokabular` | `app/Support/FuchsVokabular.php` | 16 verbotene Berater-Sprech-Woerter + 9 Fuchs-Alternativen + Mapping |
| `FuchsIntensitaet` | `app/Support/FuchsIntensitaet.php` | 5-Level-System (Standard-KI bis Radikaler Fuchs) mit Nominalisierungs-Dichte, Kamera-Schaerfe, Verbotslisten |
| `EbenenResonanz` | `app/Support/EbenenResonanz.php` | 3 psychologische Ebenen-Profile (Tonalitaet, Satzlaenge, Marker/Forbidden Words) |
| `PsychologicalThornMap` | `app/Support/PsychologicalThornMap.php` | 5 Schmerz-Cluster (GELD, ZEIT, VERTRAUEN, RISIKO, KOMPLEXITAET) mit Dornen-Erkennung |
| `EmpathyKernelBuilder` | `app/Services/EmpathyKernelBuilder.php` | Baut EmpathyKernel aus EmpathyMap (reine PHP-Logik, kein AI) |

---

## 7. Abhaengigkeitsdiagramm

### 7.1 Agent-Aufruf-Hierarchie

```
ScriptOrchestratorAgent
├── ReframeLogicAgent          (1x pro Belief ohne Reframe-Logik)
├── EmpathyKernelBuilder       (1x, nur PHP, kein AI-Call)
├── BeliefResonanceScorer      (1x, Interface)
└── Stage01WarmUpAgent         (1x, der eigentliche AI-Hauptcall)
    └── StageAgent (Basisklasse)
        ├── FuchsVokabular
        ├── FuchsIntensitaet
        ├── EbenenResonanz
        ├── PsychologicalThornMap
        └── EmpathyKernel (Value Object)

QualityEvaluatorAgent          (Eigenstaendiger Agent, wird NICHT vom Orchestrator aufgerufen)

EmpathyMapAnalysisAgent        (Eigenstaendiger Agent, wird NICHT vom Orchestrator aufgerufen)
EmpathyFusionAgent             (Eigenstaendiger Agent, wird NICHT vom Orchestrator aufgerufen)
```

### 7.2 Datenfluss zwischen Agenten

```
┌──────────────┐
│  EmpathyMap   │
│  (DB Model)   │
└──────┬───────┘
       │
       ▼
┌──────────────────┐     ┌─────────────────────┐
│ EmpathyKernel-   │     │ EmpathyFusionAgent   │
│ Builder          │     │ (LLM-Enrichment)     │
│ (PHP-only)       │────▶│ → scene_anchors      │
└──────┬───────────┘     │ → throughline         │
       │                 └─────────────────────┘
       ▼
┌──────────────┐
│ EmpathyKernel │─ ─ ─ ─ ─ ─ ─ ─ ┐
│ (Value Object)│                  │
└──────┬───────┘                   │
       │                           │
       ▼                           ▼
┌──────────────┐           ┌──────────────────────┐
│ Belief[]      │           │ QualityEvaluator-     │
│ (DB Models)   │           │ Agent                 │
└──────┬───────┘           │ (empathy_alignment,   │
       │                    │  mirror_tokens_found)  │
       ▼                    └──────────────────────┘
┌──────────────────┐
│ ReframeLogicAgent │
│ → suggestion      │
│ → belief_kern     │
│ (gespeichert in   │
│  Belief.positive_ │
│  reframe_logic)   │
└──────┬───────────┘
       │
       ▼
┌──────────────────┐
│ Stage01WarmUp-    │
│ Agent             │
│ → reasoning       │
│ → wirklichkeiten  │
│   (a, b, c, d)    │
└──────────────────┘
```

### 7.3 Provider-Nutzung

| Agent | Provider-Quelle | Typisches Modell |
|-------|----------------|-----------------|
| ReframeLogicAgent | `script.ai_provider` oder `config('ai.default')` | Gleich wie Stage-Agent |
| Stage01WarmUpAgent | `script.ai_provider` oder `config('ai.default')` | Vom Nutzer gewaehlt |
| QualityEvaluatorAgent | Wird extern konfiguriert (Benchmark-System) | Beliebig |
| EmpathyMapAnalysisAgent | Wird extern konfiguriert | Beliebig |
| EmpathyFusionAgent | Wird extern konfiguriert | Beliebig |

### 7.4 Noch nicht implementierte Stufen-Agenten

Laut Architektur-Entscheidung (`docs/2026-02-18-ai-architektur-entscheidung.md`) sind 12 Stufen-Agenten geplant. Aktuell ist nur **Stufe 1 (Stage01WarmUpAgent)** implementiert. Der `ScriptOrchestratorAgent.resolveAgent()` wirft fuer alle anderen Stufen eine `InvalidArgumentException`.

Geplante Agenten (noch nicht implementiert):
- Stage02ValueCommunicationAgent (Nutzenvermittlung)
- Stage03ValueQuestionAgent (Wertefrage)
- Stage04DeepValueQuestionsAgent (Vertiefung Wertefragen)
- Stage05AbstractInfoAgent (Abstrakte Informationsbestandteile)
- Stage06NeedAwakeningAgent (Bedarfsweckung Checkliste)
- Stage07RecapSummaryAgent (Wiederholung Zusammenfassung)
- Stage08DominantMotivesAgent (Dominante Kaufmotive ermitteln)
- Stage09PurchaseReadinessAgent (Kaufbereitschaftstest)
- Stage10ServeMotivesAgent (Dominante Kaufmotive bedienen)
- Stage11ReadinessCheckAgent (Kaufbereitschaftstest Erledigungsvermerk)
- Stage12ClosingAgent (Verkaufsabschluss)
