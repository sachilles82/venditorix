# Venditorix — Vollständige Projektanalyse

**Datum:** 26. Februar 2026
**Branch:** `feature/empathy-map-generator`
**Tech-Stack:** Laravel 12 · Livewire 4 · Flux UI Pro 2 · Tailwind CSS 4 · Pest 4 · PHP 8.4

---

## 1. Projektvision

Venditorix ist eine KI-gestützte SaaS-Plattform zur automatisierten Generierung hocheffektiver Verkaufsskripte. Kernmechanismus ist eine **kybernetische 12-Stufen-Verkaufstechnik** basierend auf der A+B+C+D-Formel und psychologischer Präzision.

**Ziel:** Kein Verkäufer soll je wieder mit "Bauchweh" ins Gespräch gehen — stattdessen erhält er strukturierte, psychologisch kalibrierte Gesprächsleitfäden in wenigen Minuten.

---

## 2. Datenmodell

### 2.1 Entity-Relationship-Übersicht

```
User (1)
├── hasMany → Script (N)
├── hasMany → Industry (N)         [Global + User-owned]
├── hasMany → Product (N)          [Global + User-owned]
├── hasMany → TargetAudience (N)   [Global + User-owned]
├── hasMany → EmpathyMap (N)
└── (implicit) → Belief            [Global + User-owned]

Script (1)
├── belongsTo → User
├── belongsTo → Industry
├── belongsTo → Product
├── belongsTo → TargetAudience
├── belongsToMany → Belief         [Pivot: belief_script]
└── hasMany → ScriptStage (N)

ScriptStage (1)
├── belongsTo → Script
├── hasMany → StageBlock (N)
└── hasMany → GenerationLog (N)

StageBlock (1)
└── belongsTo → ScriptStage

Belief (1)
├── belongsTo → Industry (optional)
├── belongsTo → Product (optional)
├── belongsTo → User (optional)
├── belongsToMany → Script         [Pivot: belief_script]
└── belongsToMany → BenchmarkScenario [Pivot: belief_benchmark_scenario]

BenchmarkScenario (1)
├── belongsTo → Industry
├── belongsTo → Product
├── belongsTo → TargetAudience
├── belongsToMany → Belief
└── hasMany → BenchmarkRun (N)

BenchmarkRun (1)
├── belongsTo → BenchmarkScenario
└── hasMany → BenchmarkResult (N)

BenchmarkResult (1)
├── belongsTo → BenchmarkRun
└── hasMany → BenchmarkEvaluation (N)

EmpathyMap (1)
└── belongsTo → User

StageLibraryExample       [Standalone — Few-Shot-Bibliothek]
AiModelPrice              [Standalone — Preisverwaltung]
AiProviderSetting         [Standalone — Provider-Konfiguration]
```

### 2.2 Modelle im Detail

#### Kern-Domäne (Verkaufsskripte)

| Model | Felder | Casts/Enums | Zweck |
|-------|--------|-------------|-------|
| **Script** | name, speech_type, formality, customer_mood, sales_tone, customer_need, fuchs_intensity, status, ai_provider, ai_model | ScriptStatus, SpeechType, Formality, CustomerMood, SalesTone, CustomerNeed | Zentrales Skript mit Konfiguration |
| **ScriptStage** | stage_number, name, generated_text, reasoning, status, example_count, ai_provider, ai_model, prompt_tokens, completion_tokens, total_cost | StageStatus | Eine der 12 Verkaufsstufen |
| **StageBlock** | block_type (A/B/C/D), label, content, original_content, belief_reference, psychological_layer, is_deduced, is_resonance_certified, detected_vague_terms, fuchs_ritterschlag, sort_order, is_user_edited | boolean, array | Einzelner Textbaustein |
| **Belief** | text, scope, psychological_layer, positive_reframe_logic, industry_id, product_id, user_id | BeliefScope, PsychologicalLayer | Kundenbedenken/-glaubenssatz |

#### Stammdaten

| Model | Felder | Zweck |
|-------|--------|-------|
| **Industry** | name, user_id | Branche (8 vorseeded + benutzerdefiniert) |
| **Product** | name, description, industry_id, user_id | Produkt/Dienstleistung |
| **TargetAudience** | name, role, age_group, description, user_id | Zielgruppen-Persona |
| **StageLibraryExample** | stage_number, speech_type, example_number, block_a/b/c/d, full_text, category, example_context, psychological_layer | Few-Shot-Beispiele für KI |

#### Benchmark-System

| Model | Felder | Zweck |
|-------|--------|-------|
| **BenchmarkScenario** | name, description, formality, customer_mood, sales_tone, customer_need, speech_type, example_count, example_size, is_seeded | Testszenarien für Modellvergleich |
| **BenchmarkRun** | benchmark_scenario_id, status, selected_sizes | Einzelner Benchmark-Lauf |
| **BenchmarkResult** | ai_provider, ai_model, example_size, status, prompt_tokens, completion_tokens, total_cost, duration_ms, raw_output, generated_blocks, quality_score, quality_details, user_rating | Ergebnis eines Modells |
| **BenchmarkEvaluation** | benchmark_result_id, scores, summary, overall, cost, provider, model, tokens | KI-Bewertung eines Ergebnisses |

#### KI-Infrastruktur

| Model | Felder | Zweck |
|-------|--------|-------|
| **AiProviderSetting** | provider_slug, is_enabled, default_model, sort_order | Provider-Konfiguration + Failover-Reihenfolge |
| **AiModelPrice** | provider_slug, model_slug, input_price_per_1m, output_price_per_1m, cache_read/write_price_per_1m | Token-Preise für Kostentracking |
| **GenerationLog** | script_stage_id, generation_type, ai_provider, ai_model, prompt_tokens, completion_tokens, total_cost, duration_ms | Audit-Trail jeder KI-Generierung |

#### Empathy Maps

| Model | Felder | Zweck |
|-------|--------|-------|
| **EmpathyMap** | persona_name, age_range, product, market, buying_stage, data_sources, trust/price_focus/risk_aversion/advice_need (1-5), sees/hears/says_does/thinks_feels/pains/gains/barriers/decision_criteria (JSON-Arrays), generated_summary, ai_analysis, ai_analysis_meta, is_template | Kundenempathie-Analyse |

### 2.3 Enums (17 Stück)

| Enum | Werte | Verwendung |
|------|-------|-----------|
| SpeechType | nk_termin, empfehlung, inbound, angebot, upsell, heilung, verkaufsleitfaden_pos, kundenbesuch, messe | Gesprächsart |
| Formality | du_informal, sie_formal | Anredeform |
| CustomerMood | skeptisch, genervt, neugierig, neutral, begeistert, aengstlich, eilig | Kundenstimmung |
| SalesTone | analytical, direct, empathetic, balanced | Verkaufstonalität |
| CustomerNeed | profit, sicherheit, komfort, ansehen, freude | 5 Grundbedürfnisse |
| PsychologicalLayer | environment, experience, values | 3 psychologische Ebenen |
| BeliefScope | general, industry, product | Belief-Geltungsbereich |
| ScriptStatus | draft, generating, complete, error | Skript-Status |
| StageStatus | pending, generating, generated, error | Stufen-Status |
| BuyingStage | awareness, consideration, decision, loyalty | Kaufphase (Empathy Maps) |
| ExampleSize | kurz, mittel, lang | Benchmark-Größe |
| BenchmarkRunStatus | Pending, Running, Completed, Failed | Benchmark-Laufstatus |
| BenchmarkResultStatus | Pending, Running, Completed, Failed | Ergebnisstatus |
| AgeGroup | 18_25, 25_35, 35_45, 45_55, 55_65, 65_plus | Altersgruppen |
| TargetAudienceRole | geschaeftsfuehrer, privatperson, freiberufler, angestellter, fuehrungskraft | Zielgruppenrolle |
| GenerationType | initial, correction, regeneration | Generierungstyp |
| EvidenceLevel | — | Evidenzlevel |

### 2.4 Dual-Ownership-Pattern

Globale Stammdaten (Industry, Product, TargetAudience, Belief) nutzen ein konsistentes Pattern:

```php
// user_id = null → vordefiniert/global (Seed-Daten)
// user_id = X   → benutzerdefiniert
public function scopeAvailableFor(Builder $query, User $user): Builder
{
    return $query->where(fn ($q) => $q->whereNull('user_id')->orWhere('user_id', $user->id));
}
```

---

## 3. KI-Architektur

### 3.1 Agent-System (Laravel AI SDK)

```
ScriptOrchestratorAgent (Koordinator)
├── resolveAgent(script, stageNumber) → StageAgent
│   └── Stage 1 → Stage01WarmUpAgent    [646 Zeilen — einziger implementierter Agent]
│       Stufen 2-12: throw InvalidArgumentException
│
├── enrichBeliefsWithReframeLogic()
│   └── ReframeLogicAgent               [Belief → positive Reframe-Logik]
│       Temperatur: 0.65, Timeout: 30s
│       3 Few-Shot-Beispiele (Umwelt/Erfahrung/Werte)
│       Warum-Kette: belief_kern → gegenteil → naturgesetz_prinzip → suggestion
│
└── generate() → {reasoning, blocks[], usage, meta}

QualityEvaluatorAgent (Blindbewertung)
├── 9 Bewertungskriterien (1-5 Punkte)
├── 8 REJECT-Regeln
├── Resonanz-Zertifizierung (overall ≥ 4.5)
└── Temperatur: 0.2, Timeout: 120s

EmpathyMapAnalysisAgent (Empathy-Map-Analyse)
├── Erzeugt: marketing[], vertrieb[], produkt[] Empfehlungen
└── Temperatur: 0.7, Timeout: 120s
```

### 3.2 Abstrakte StageAgent-Basisklasse

Die `StageAgent`-Klasse implementiert `Agent`, `Conversational`, `HasStructuredOutput` mit diesen Kernmethoden:

| Methode | Funktion |
|---------|----------|
| `scriptContext()` | Baut Kontext aus Script-Relations (Branche, Produkt, Zielgruppe, Beliefs pro Ebene) |
| `cameraRuleInstruction()` | Erzwingt filmbare Szenen im B-Teil (Ort + Handlung + Gegenstand) |
| `abstractionLiftInstruction()` | Dritter-Person-Test / Taxifahrer-Test für C-Teil |
| `logicBridgeInstruction()` | Kausale Scharniere (weil/denn/da) zwischen B→C |
| `antiAkademikFilterInstruction()` | Verbietet Berater-Sprech, erzwingt Fuchs-Sprache |
| `moodAmplificationInstruction()` | Satzlänge, Füllwort-Toleranz, Fokus-Teil nach Kundenstimmung |
| `intensityInstruction()` | Fuchs-Intensität (1-5), Nominalisierungsdichte, Kamera-Schärfe |
| `psychologicalLayerInstruction()` | Tonfall-Kalibrierung pro Ebene (kühl → pragmatisch → warm) |

### 3.3 Stage01WarmUpAgent — Der implementierte Agent

**Prompt-Architektur (646 Zeilen):**

1. Psychologisches Fundament (Weltmodell, Schnittmengen-Theorie)
2. Rolle: "Venditorix Strategie-Fuchs" — Entscheidungshelfer
3. Exakte Anzahl-Pflicht (N Wirklichkeiten = N×4 Blöcke)
4. Fuchs-Filter (Dornen-Blacklist, Abstraktions-Lift, Reframe-Kompass)
5. Negativbeispiele (3 Anti-Patterns)
6. Intensitäts-Instruktion (Level 1-5)
7. Mood-Amplification (Satzlänge, Füllwörter, Fokus-Teil)
8. Größen-Vorgaben pro Ebene (via SalesTone.rhythmMap)
9. Kybernetische Kette (Umwelt → Erfahrung → Werte)
10. Ebenen-Kalibrierung (Tonfall-Profile)
11. 8-Schritte-Reasoning-Pflicht
12. Bedürfnis-Kompass-Beispiel
13. Gesprächskontext (Script-Daten)
14. Tonalität + Gesprächssituation
15. Syntax-Formel A+B+C+D mit Tabelle
16. Kamera-Regel, Abstraktions-Lift, Logik-Brücke, Anti-Akademik-Filter
17. Bausteine: 41 Startsequenzen, B-Teil-Techniken, 4 Bestätigungstags
18. Kontextuelle Deduktion (fehlende Beliefs)
19. Qualitätsregeln

**Few-Shot-Beispiele:**
- Primär: Layer-aware aus `StageLibraryExample` (1-2 pro Ebene, Speech-Type-gefiltert)
- Fallback: 3 branchenübergreifende Hochkontrast-Szenarien (IT/Cloud, Handwerk, Beratung)

**Structured Output Schema:**
```json
{
  "reasoning": "string (Denkschritt)",
  "wirklichkeiten": [
    {
      "a": "Startsequenz",
      "b": "Wahrnehmungsbrücke",
      "c": "Volksglaubenssatz",
      "d": "Bestätigungstag",
      "belief_reference": "Original-Belief",
      "psychological_layer": "environment|experience|values",
      "is_deduced": "boolean",
      "dornen_vermieden": ["array of avoided thorn words"]
    }
  ]
}
```

### 3.4 Support-Klassen

| Klasse | Zweck |
|--------|-------|
| `FuchsVokabular` | Verbotene Berater-Begriffe + bevorzugte Fuchs-Begriffe |
| `FuchsIntensitaet` | 5 Level mit Nominalisierungsdichte, Kamera-Schärfe, zusätzl. Blacklists |
| `EbenenResonanz` | Tonfall-Profile pro psychologischer Ebene |
| `PsychologicalThornMap` | Extraktion negativer Reizwörter aus Belief-Texten |
| `CertificationResult` | Datenklasse für Resonanz-Zertifizierung |
| `GeminiSchemaMap` | Vendor-Override: Entfernt `additionalProperties` rekursiv für Gemini |

### 3.5 KI-Provider-Konfiguration

5 Provider via Laravel AI SDK (Prism):

| Provider | Rolle | Besonderheiten |
|----------|-------|----------------|
| DeepSeek | Default | Günstigster Provider |
| Anthropic | Failover 1 | Claude-Modelle |
| Google Gemini | Failover 2 | Schema-Fix via GeminiSchemaMap Override |
| OpenAI | Failover 3 | GPT-Modelle |
| Mistral | Failover 4 | EU-basiert |

**Failover-Chain:** Bei API-Fehler wird automatisch der nächste Provider in der `AiProviderSetting.sort_order`-Reihenfolge verwendet.

**Kostentracking:** Jede Generierung wird in `GenerationLog` mit prompt_tokens, completion_tokens und total_cost protokolliert. Preise aus `AiModelPrice` (OpenRouter-Sync alle 24h).

---

## 4. Livewire-Frontend

### 4.1 Komponentenübersicht (24 Dateien)

#### Scripts (4 Komponenten)

| Komponente | Route | Funktion |
|-----------|-------|----------|
| `Scripts\Index` | `/scripts` | Dashboard mit Kostenanalyse, Cost-per-Model-Chart |
| `Scripts\Create` | `/scripts/create` | Wizard: Name → Type → Industry → Audience → Mood → Tone → Intensity → Beliefs → AI-Settings |
| `Scripts\Edit` | `/scripts/{script}/edit` | Change-Detection, Modal bei AI-relevanten Änderungen |
| `Scripts\Show` | `/scripts/{script}` | 12-Stufen-Raster, Flyout-Block-Editor, Inline-Regenerierung, Drag-Reordering |

#### Benchmarks (4 Komponenten)

| Komponente | Route | Funktion |
|-----------|-------|----------|
| `Benchmarks\Index` | `/benchmarks` | Runs-Tabelle mit Filtering/Sorting, Kostenanalyse, Charts-Tab |
| `Benchmarks\Create` | `/benchmarks/create` | Szenario + Modell/Größen-Auswahl |
| `Benchmarks\Show` | `/benchmarks/{run}` | Multi-Modell-Vergleich, Evaluierung, Rating, Copy-Export |
| `Benchmarks\ScenarioForm` | `/benchmarks/scenarios/*` | 7-Step-Wizard für Szenarien (Create/Edit/Copy) |
| `Benchmarks\Charts` | (embedded) | Normalisierte Performance-Charts (Quality%, Cost%, Speed%) |

#### Empathy Maps (4 Komponenten + 1 Trait)

| Komponente | Route | Funktion |
|-----------|-------|----------|
| `EmpathyMaps\Index` | `/empathy-maps` | Maps + Templates Tabs |
| `EmpathyMaps\Create` | `/empathy-maps/create` | 7-Step-Wizard mit Template-Vorauswahl |
| `EmpathyMaps\Edit` | `/empathy-maps/{map}/edit` | Alle Felder editierbar |
| `EmpathyMaps\Show` | `/empathy-maps/{map}` | Deterministische Zusammenfassung + KI-Analyse-Tab |
| `HasWizardSteps` | (Trait) | Wiederverwendbare Wizard-Logik (7 Steps, Array-Management) |

#### Settings (7 Komponenten)

| Komponente | Route | Funktion |
|-----------|-------|----------|
| `Settings\Profile` | `/settings/profile` | Profil + E-Mail-Verifizierung |
| `Settings\Password` | `/settings/password` | Passwort-Änderung |
| `Settings\Theme` | `/settings/theme` | Akzent- + Basisfarbe mit Live-Vorschau |
| `Settings\AiProviders` | `/settings/ai-providers` | Provider-Reihenfolge, Default-Modell, Preise, OpenRouter-Sync |
| `Settings\TwoFactor` | `/settings/two-factor` | 2FA-Setup (QR-Code, Verifizierung) |
| `Settings\RecoveryCodes` | (Tab) | Recovery-Codes anzeigen/regenerieren |
| `Settings\Appearance` | `/settings/appearance` | Platzhalter |

#### Utilities (2)

| Komponente | Funktion |
|-----------|----------|
| `SidebarThemePicker` | Theme-Schnellauswahl in der Sidebar |
| `Actions\Logout` | Invokable Logout-Action |

### 4.2 Kernmuster

**Computed Properties (`#[Computed]`):** Alle Datenabfragen werden als Computed Properties implementiert — automatisches Caching bis Invalidierung via `unset()`.

**URL-State (`#[Url]`):** Filter, Tabs und Paginierung werden in Query-Parametern persistiert (Browser-Back funktioniert).

**Inline-Entity-Erstellung:** Create- und ScenarioForm-Komponenten erlauben das Erstellen neuer Industries, Products, TargetAudiences und Beliefs direkt im Wizard über Modals.

**Event-Kommunikation:**
- `theme-updated` (Accent/Base → Alpine.js → CSS-Variablen + localStorage)
- `profile-updated`, `password-updated` (Toast-Notifications)
- `copy-to-clipboard` (Browser Clipboard API)

**AI-Integration in Komponenten:**
- `Scripts\Create` → `ReframeLogicAgent` für Belief-Suggestions
- `Scripts\Show` → `ScriptOrchestratorAgent` für Block/Example-Regenerierung
- `EmpathyMaps\Show` → `EmpathyMapAnalysisAgent` für Handlungsempfehlungen
- `Benchmarks\Show` → Job-Dispatching für parallele Modell-Runs + Evaluation

---

## 5. Routing-Architektur

### 5.1 Route-Hierarchie

```
routes/web.php                    [Haupt-Router, inkludiert alle Sub-Router]
├── GET /                         → welcome (öffentlich)
├── GET /dashboard                → Dashboard (auth + verified)
├── GET /workflow                 → Workflow (auth + verified)
│
├── routes/scripts.php            [auth + verified]
│   ├── GET /scripts              → Scripts\Index
│   ├── GET /scripts/create       → Scripts\Create
│   ├── GET /scripts/{script}/edit → Scripts\Edit
│   └── GET /scripts/{script}     → Scripts\Show
│
├── routes/benchmarks.php         [auth + verified]
│   ├── GET /benchmarks           → Benchmarks\Index
│   ├── GET /benchmarks/create    → Benchmarks\Create
│   ├── GET /benchmarks/scenarios/{scenario}/edit → ScenarioForm
│   ├── GET /benchmarks/scenarios/{scenario}/copy → ScenarioForm
│   ├── GET /benchmarks/scenarios/create → ScenarioForm
│   └── GET /benchmarks/{benchmarkRun} → Benchmarks\Show
│
├── routes/empathy-maps.php       [auth + verified]
│   ├── GET /empathy-maps         → EmpathyMaps\Index
│   ├── GET /empathy-maps/create  → EmpathyMaps\Create
│   ├── GET /empathy-maps/{empathyMap}/edit → EmpathyMaps\Edit
│   └── GET /empathy-maps/{empathyMap} → EmpathyMaps\Show
│
├── routes/settings.php           [auth, teilweise + verified]
│   ├── GET /settings             → redirect /settings/profile
│   ├── GET /settings/profile     → Profile
│   ├── GET /settings/password    → Password
│   ├── GET /settings/appearance  → Appearance
│   ├── GET /settings/theme       → Theme
│   ├── GET /settings/ai-providers → AiProviders
│   └── GET /settings/two-factor  → TwoFactor (+ password.confirm)
│
└── routes/console.php            [artisan inspire]
```

### 5.2 Middleware

- **auth** — Laravel Fortify (Authentifizierung)
- **verified** — E-Mail-Verifizierung
- **password.confirm** — Passwort-Bestätigung (nur 2FA-Seite)

Konfiguriert in `bootstrap/app.php` (Laravel 12 Style).

---

## 6. Das Venditorix-Konzept

### 6.1 Die 12 Stufen der Neukundengewinnung

```
PHASE 1: VERTRAUEN & BEDARFSERMITTLUNG
├── Stufe  1: Aufwärmphase & Vertrauensaufbau        (A+B+C+D)  ✅ Implementiert
├── Stufe  2: Nutzenvermittlung & Erlaubnis einholen  (A+B+C+D)  ❌
├── Stufe  3: Einstieg 1. Wertefrage                  (A+B+C)    ❌
└── Stufe  4: Vertiefung Wertefragen                  (A+B+C+D)  ❌

PHASE 2: INFORMATION & BEDARFSWECKUNG
├── Stufe  5: Abstrakte Informationsbestandteile      (A+B+C)    ❌
├── Stufe  6: Bedarfsweckung Checkliste               (A+B+C+D)  ❌
└── Stufe  7: Wiederholung & Zusammenfassung          (A+B+C)    ❌

PHASE 3: KAUFBEREITSCHAFT & ABSCHLUSS
├── Stufe  8: Dominante Kaufmotive ermitteln          (A+B)      ❌
├── Stufe  9: Kaufbereitschaftstest & Vorabschluss    (A+B+C+D)  ❌
├── Stufe 10: Dominante Kaufmotive bedienen           (A+B+C+D)  ❌
├── Stufe 11: Kaufbereitschaftstest Erledigungsvermerk (A+B+C)   ❌
└── Stufe 12: Verkaufsabschluss                       (A+B1-B6+C) ❌
```

### 6.2 Die A+B+C+D-Formel

| Teil | Funktion | Beispiel |
|------|----------|---------|
| **A** | Startsequenz (weiche Vermutung) | "Wahrscheinlich..." |
| **B** | Wahrnehmungsbrücke (filmbare Szene — Kamera-Regel) | "...sitzen Sie im Büro, der nächste Termin klopft..." |
| **C** | Volksglaubenssatz (unbestreitbares Naturgesetz) | "...weil echte Planungssicherheit nur dort entsteht, wo..." |
| **D** | Bestätigungstag (Ja-Einholen) | "...oder?" |

### 6.3 Die 3 Psychologischen Ebenen

| Ebene | Tonfall | Perspektive | Ziel |
|-------|---------|-------------|------|
| **Umwelt** | Kühl, distanziert | "man" / "die Branche" | Leichtes Ja (Marktfakten) |
| **Erfahrung** | Pragmatisch, aktiv | "Sie vielleicht" | Tieferes Ja (Wiedererkennung) |
| **Werte** | Warm, verbindend | Direkte "Sie"-Ansprache | Verbindendes Ja (Gedankenlesen-Effekt) |

### 6.4 Kernmechanismus: Gedankenlesen-Effekt

Der Kunde hört die Wirklichkeit und denkt: *"Woher weiß der das über mich?"*
In Wahrheit: Universelle Aussagen, die SO präzise formuliert sind, dass sie sich persönlich anfühlen.

### 6.5 9 Bewertungskriterien (QualityEvaluator)

1. Gedankenlesen-Effekt
2. Belief-Stimmigkeit
3. Natürlichkeit
4. Zielgruppen-Passung
5. Dramaturgie
6. Formeltreue (A+B+C+D)
7. Kybernetische Reihenfolge
8. Reframe-Qualität (Abstraktions-Lift)
9. Ebenen-Kalibrierung

### 6.6 8 REJECT-Regeln

1. Dornen-Verletzung (negative Reizwörter im C-Teil)
2. Szenario-Verweigerung (kein Bild im B-Teil)
3. Angst-Trigger (provoziert "Nein")
4. Struktur-Bruch (falsche Reihenfolge)
5. Scharnier-Bruch (fehlendes "weil/denn/da" B→C)
6. Berater-Sprech (akademische Wörter)
7. Ebenen-Bruch (Temperatur-Gefälle gebrochen)
8. Sicherheits-Gradient-Bruch ("Sie" in Block 1 oder "man" in Block 3)

---

## 7. Seed-Daten

| Daten | Anzahl | Beispiele |
|-------|--------|-----------|
| Branchen | 8 | Versicherung, Immobilien, SaaS, Automotive, Medizintechnik, Handwerk, Telekommunikation, Energie |
| Produkte | ~24 | 2-3 pro Branche (Lebensversicherung, Cloud-Lösung, ERP-System...) |
| Zielgruppen | 5 | Geschäftsführer, Privatperson, Freiberufler, Angestellter, Führungskraft |
| Beliefs | ~50 | 7 General, 24 Industry, 20+ Product |
| Library-Beispiele | 34 | Few-Shot für Stufe 1 |
| Benchmark-Szenarien | 5 | Vorseedede Testszenarien |

---

## 8. Implementierungsstatus

### 8.1 Fertig (✅)

- **Stufe 1 komplett:** Stage01WarmUpAgent (646 Zeilen), ReframeLogicAgent, QualityEvaluatorAgent
- **Script-CRUD:** Index, Create (Wizard), Edit (Change-Detection), Show (Block-Editor)
- **Benchmark-System:** Szenarien-CRUD, Multi-Modell-Runs, Blinde KI-Evaluierung, Charts
- **5 KI-Provider:** DeepSeek, Anthropic, Gemini, OpenAI, Mistral mit Failover
- **Kosten-Tracking:** Token-basiert mit OpenRouter-Preissync
- **Settings:** Profile, Password, Theme, AI-Providers, 2FA
- **70+ Tests** mit Pest
- **Prompt-Engineering:** Kamera-Regel, Abstraktions-Lift, Logik-Brücke, Dornen-Blacklist, Anti-Akademik-Filter, Mood-Amplification, Fuchs-Intensität, Ebenen-Resonanz
- **Datenmodell:** 16 Models, 69 Migrationen, Dual-Ownership-Pattern

### 8.2 In Entwicklung (🔨)

- **Empathy-Map-Generator:** Model, CRUD, 7-Step-Wizard, AI-Analyse, Templates (aktueller Branch)

### 8.3 Nicht implementiert (❌)

- **Stufen 2–12:** Keine Agents, UI-Platzhalter (gesperrt/Preview)
- **pgvector Embeddings:** Spalte existiert, nicht aktiv
- **Semantische Ähnlichkeitssuche**
- **Conversational Sales Coach**
- **Batch-Generierung**

---

## 9. Bekannte Gaps (Gap-Analyse)

### 9.1 Kritische Gaps (Theorie vs. Implementierung)

| # | Gap | Theorie | Code |
|---|-----|---------|------|
| 1 | Weltmodell-Theorie | Schnittmengen-Konzept (Venn-Diagramm) | Kein Schnittmengen-Konzept |
| 2 | Gedankenlesen-Framing | "Kunde fühlt sich verstanden" (Empathie) | Optimiert auf "universelle Zustimmung" (Formel) |
| 3 | Empathie-Schritt | Aktiver Discovery-Prozess | Beliefs kommen aus DB (vordefiniert) |
| 4 | Vertrauen als Oberziel | Singuläres Primärziel | Mix aus 9 Kriterien + 8 Reject-Regeln |

### 9.2 Code-Innovationen ohne Theorie-Basis

14 Innovationen wurden im Code entwickelt, die über die ursprüngliche Theorie hinausgehen:
Kamera-Regel, Logik-Brücke, 3-Ebenen-Architektur, Dornen-Blacklist, Anti-Akademik-Filter, ReframeLogicAgent, QualityEvaluatorAgent, Mood-Amplification, Fuchs-Intensität, SalesTone, EbenenResonanz, Reasoning-Requirement, Korrektur-Schleifen, Provider-Failover.

---

## 10. Architektur-Entscheidungen

| Entscheidung | Begründung |
|-------------|-----------|
| Laravel AI SDK statt RAG/LlamaIndex | Datenmengen (~6k-15k Tokens) passen in jedes Context-Window |
| Agent-per-Stage | Jede der 12 Stufen hat eigene Syntax, Regeln und Bewertungskriterien |
| Deterministische Eloquent-Filter statt Embeddings | Hierarchie: Branche → Produkt → Typ → Speech → Stufe |
| pgvector optional | Für semantische Ähnlichkeitssuche vorbereitet, nicht als RAG |
| Vendor-Override für Gemini | Prism-Bug: `additionalProperties` nicht rekursiv entfernt |
| 5 Provider mit Failover | Resilience + Kostenoptimierung + Modellvergleich via Benchmarks |

---

## 11. Technologie-Stack

```
Backend:      Laravel 12 (PHP 8.4), Laravel AI SDK (Prism)
Frontend:     Livewire 4, Flux UI Pro 2, Tailwind CSS 4
Datenbank:    SQLite (dev) / PostgreSQL + pgvector (prod)
Auth:         Laravel Fortify (2FA, Password-Reset, Email-Verification)
Testing:      Pest 4 (Feature + Unit)
Code Style:   Laravel Pint v1
Hosting:      Laravel Herd (lokal: https://venditorix.test)
Bundler:      Vite (npm run build/dev)
```

---

## 12. Dateien-Navigationsübersicht

```
app/
├── Ai/
│   ├── Agents/
│   │   ├── EmpathyMapAnalysisAgent.php     [70 LOC]
│   │   ├── QualityEvaluatorAgent.php       [284 LOC]
│   │   ├── ReframeLogicAgent.php           [144 LOC]
│   │   ├── ScriptOrchestratorAgent.php     [118 LOC]
│   │   ├── Stage01WarmUpAgent.php          [646 LOC]
│   │   └── StageAgent.php                  [397 LOC — abstrakte Basis]
│   └── Support/
│       ├── CertificationResult.php
│       └── GeminiSchemaMap.php             [Vendor-Override]
├── Enums/                                  [17 Enums]
├── Livewire/
│   ├── Actions/Logout.php
│   ├── Benchmarks/                         [Index, Create, Show, ScenarioForm, Charts]
│   ├── EmpathyMaps/                        [Index, Create, Edit, Show, HasWizardSteps]
│   ├── Scripts/                            [Index, Create, Edit, Show]
│   ├── Settings/                           [Profile, Password, Theme, AiProviders, TwoFactor, ...]
│   └── SidebarThemePicker.php
├── Models/                                 [17 Models]
├── Services/
│   └── AiProviderService.php               [Provider-Resolution + Failover]
└── Support/
    ├── EbenenResonanz.php
    ├── FuchsIntensitaet.php
    ├── FuchsVokabular.php
    └── PsychologicalThornMap.php

database/
├── factories/                              [17 Factories]
├── migrations/                             [69 Migrationen]
└── seeders/

docs/
├── analyse/                                [Gap-Analysen]
├── empathie/                               [Empathie-Dokumente]
├── plans/                                  [~90 Plandokumente]
├── venditorix-nk-pos-stufe-01..12.md       [12 Stufen-Dokumente]
├── venditorix-projektbeschreibung.md       [Architekturbibel]
├── ist-zustand.md                          [Technische Dokumentation]
└── 2026-02-18-ai-architektur-entscheidung.md [Architektur-ADR]

routes/
├── web.php, scripts.php, benchmarks.php
├── empathy-maps.php, settings.php
└── console.php
```

---

## 13. Zusammenfassung

**Reifgrad:** ~40% Code + 100% Dokumentation + ~50% Architektur

**Stärken:**
- Extrem tiefes psychologisches Fundament (alle 12 Stufen vollständig dokumentiert)
- Modulare Agent-per-Stage-Architektur
- Professionelle Code-Qualität (Tests, Factories, Enums, Dual-Ownership)
- Multi-Provider-Resilience mit Failover und Kostentracking
- Umfassendes Benchmark-System (9 Kriterien, blinde Evaluierung)
- Livewire 4 + Flux UI Pro mit Inline-Editing und Theme-System

**Nächste Schritte:**
1. Empathy-Map-Generator vollenden (aktueller Branch)
2. Gaps in Stufe 1 schließen (Weltmodell, Empathie-Framing)
3. Stufen 2–4 implementieren
4. pgvector-Integration aktivieren
