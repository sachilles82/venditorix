# Venditorix — Projektbeschreibung

> AI-gestützte Generierung kybernetischer Verkaufsskripte nach der 12-Stufen-Verkaufstechnik.

---

## Was ist Venditorix?

Venditorix ist eine Laravel-Webanwendung, die **psychologisch strukturierte Verkaufsleitfäden** mithilfe von KI generiert. Die Plattform setzt eine proprietäre **kybernetische 12-Stufen-Verkaufstechnik** für die Neukundengewinnung (NK POS — Point of Sale) in Software um.

Das Kernprodukt sind sogenannte **"Wirklichkeiten"** — sorgfältig konstruierte Sätze, die ein Verkäufer im Gespräch ausspricht. Jede Wirklichkeit spiegelt die Überzeugungen des Kunden so wider, dass dieser nur mit "Ja" antworten kann (Yes-Set-Technik). Das Ergebnis: Vertrauensaufbau durch Gedankenlesen-Effekt ("Woher weiß er das über mich?").

### Tech-Stack

| Komponente | Version |
|---|---|
| Laravel | 12 |
| Livewire | 4 |
| Flux UI Pro | 2 |
| Tailwind CSS | 4 |
| Pest | 4 |
| PHP | 8.4 |
| AI-Framework | Laravel AI SDK (via Prism) |

---

## Wie funktioniert es?

### Die A+B+C+D Formel

Jede generierte "Wirklichkeit" folgt einer strikten Vier-Block-Syntax:

| Block | Name | Funktion | Beispiel |
|---|---|---|---|
| **A** | Startsequenz | Weicher Vermutungsrahmen | "Wahrscheinlich...", "Vermutlich..." |
| **B** | Wahrnehmungsbrücke | Filmbare Szene, die einen Kundenglauben spiegelt (Kamera-Regel) | Konkreter Ort, Handlung, Objekt — keine abstrakten Verben |
| **C** | Volksglaubenssatz | Universelles Naturgesetz als Reframe auf höherer Abstraktionsebene | Muss den "Taxifahrer-Test" bestehen — kein Produktpitch |
| **D** | Bestätigungstag | Zustimmungsfrage | "oder?", "nicht wahr?", "stimmt's?" |

### Die 3 psychologischen Ebenen

Die Wirklichkeiten sind über drei Ebenen strukturiert, die eine aufsteigende emotionale Treppe bilden:

1. **Umwelt** (Leichtes Ja) — Externe Marktfakten, Branchenwissen
2. **Erfahrung** (Tieferes Ja) — Persönliche Wiedererkennung, Prozesserfahrung
3. **Werte** (Verbindendes Ja) — Emotionale Brücke, innere Überzeugungen

Diese Progression erzeugt einen **Sicherheits-Gradienten**: Block 1 spricht über "man"/die Branche (unpersönlich), Block 2 mischt, Block 3 spricht den Kunden direkt mit "Sie" an.

### Die 12 Stufen der Verkaufstechnik

Die gesamte Methodik umfasst 12 aufeinander aufbauende Gesprächsphasen:

| Stufe | Name | Ziel |
|---|---|---|
| 1 | Aufwärmphase & Vertrauensaufbau | 2–4 "unbestreitbare Wirklichkeiten" → Ja-Kette |
| 2 | Nutzenvermittlung & Erlaubnis | Erklären warum Fragen gestellt werden, Permission einholen |
| 3 | Einstieg mit 1. Wertefrage | Kaufverbindliche Eröffnungsfrage der Bedarfsanalyse |
| 4 | Vertiefung mittels Wertefragen | Alle Kaufmotive durch Nachfragen excavieren |
| 5 | Abstrakte Informationsbestandteile | Vage Aussagen konkretisieren ("Was genau meinen Sie...?") |
| 6 | Bedarfsweckung mit Checkliste | USPs als Fragen präsentieren, Bedarf wecken |
| 7 | Wiederholung & Zusammenfassung | Alle Punkte wortwörtlich wiederholen, je ein "Ja" |
| 8 | Dominante Kaufmotive ermitteln | Die 2–3 kaufentscheidenden Motive identifizieren |
| 9 | Kaufbereitschaftstest & Vorabschluss | Hypothetische Bedingung + verbindliche Abschlussfrage |
| 10 | Dominante Kaufmotive bedienen | Nutzenstory pro DKM: Feature → Nutzen → emotionaler Endnutzen |
| 11 | Kaufbereitschaftstest mit Erledigungsvermerk | Sicherheitsfrage + physischer Häkchen-Commitment |
| 12 | Verkaufsabschluss | 6 kombinierbare Abschlusstechniken |

---

## Architektur

### AI-Agent-System

Die Architekturentscheidung (2026-02-18) war: **Ein Agent pro Stufe** statt RAG/LlamaIndex, weil:
- Der Gesamtkontext der Methodik nur ~6.000–15.000 Token umfasst und in jedes Context-Window passt
- Die Sprechhierarchie (Branche → Produkt → Kanal → Stufe) ein deterministischer Filter ist — Eloquent-`where()`-Clauses selektieren die richtigen Few-Shot-Beispiele
- Keine Freitext-PDF-Uploads geplant sind — aller Input ist strukturiert

```
User löst Generierung aus (Script + StageNumber)
         │
         ▼
ScriptOrchestratorAgent::generate()
  │
  ├── 1. Provider + Model auflösen (Script → AiProviderService)
  │
  ├── 2. enrichBeliefsWithReframeLogic()  [nur bei Erstgenerierung]
  │       │
  │       └── ReframeLogicAgent  [T=0.65, 30s Timeout]
  │           Wandelt negative Kundenbedenken in Reframe-Logik:
  │           belief_kern → gegenteil → naturgesetz_prinzip → suggestion
  │           → Ergebnis wird in Belief.positive_reframe_logic persistiert
  │
  ├── 3. Stage01WarmUpAgent::prompt()  [T=0.65, 120s Timeout]
  │       │
  │       ├── instructions(): ~3.500-Wort System-Prompt mit:
  │       │   Psychologisches Fundament, Kamera-Regel, Logik-Brücke,
  │       │   Dornen-Blacklist, Anti-Akademik-Filter, Fuchs-Intensität,
  │       │   Mood-Amplification, Ebenen-Resonanz, 8-Schritt Reasoning
  │       │
  │       ├── messages(): Few-Shot-Beispiele aus StageLibraryExample (DB)
  │       │
  │       └── schema(): Strukturierte JSON-Ausgabe mit a/b/c/d pro Wirklichkeit
  │
  ├── 4. transformResponse() → flache StageBlock-Records
  │
  ▼
{ reasoning, blocks[], usage, meta }
         │
         ▼ (optional, für Benchmark-Vergleiche)
QualityEvaluatorAgent  [T=0.2, blind]
    9 Bewertungskriterien (1–5 Skala)
    8 FUCHS-REJECT Hard-Caps
    → CertificationResult
```

### Die 5 AI-Agents

| Agent | Zweck | Temperatur |
|---|---|---|
| `ScriptOrchestratorAgent` | Zentrale Koordination, Factory, Belief-Enrichment | — |
| `StageAgent` (abstrakt) | Basis-Klasse mit geteilten Prompt-Bausteinen | — |
| `Stage01WarmUpAgent` | Generiert Stufe-1-Wirklichkeiten (A+B+C+D) | 0.65 |
| `ReframeLogicAgent` | Wandelt Kundenbedenken in positive Reframe-Logik | 0.65 |
| `QualityEvaluatorAgent` | Blinde Qualitätsbewertung, 9 Kriterien, 8 Reject-Regeln | 0.20 |

### Prompt-Engineering als Code

Alle Qualitätsregeln sind PHP-Methoden, die deutsche Prompt-Fragmente bauen und kompositorisch zusammensetzen:

| Methode | Funktion |
|---|---|
| `cameraRuleInstruction()` | B-Teil muss filmbare Szene sein — verbotene abstrakte Verben |
| `abstractionLiftInstruction()` | C-Teil muss universelles Gesetz sein — "Taxifahrer-Test" |
| `logicBridgeInstruction()` | B→C kausal verbunden mit "weil", "denn", "da" |
| `antiAkademikFilterInstruction()` | 16 verbotene Berater-Buzzwords (FuchsVokabular) |
| `moodAmplificationInstruction()` | Harte Constraints pro CustomerMood (max. Wörter, Tonalität) |
| `intensityInstruction()` | 5-stufige Fuchs-Intensität (Standard-KI → Radikaler Fuchs) |
| `psychologicalLayerInstruction()` | 3-Ebenen-Kalibrierung via EbenenResonanz |

### AI-Provider

| Provider | Standard-Modell | Status |
|---|---|---|
| DeepSeek | `deepseek-chat` | Globaler Default |
| Anthropic | `claude-sonnet-4-6` | Aktiv |
| Google Gemini | `gemini-2.5-pro` | Aktiv (mit SchemaMap-Override) |
| OpenAI | `gpt-5.2` | Aktiv |
| Mistral | `mistral-large-latest` | Aktiv |

Pro Script können Provider und Modell individuell gewählt werden. Ein 3-Stufen-Auflösungsmechanismus greift: explizit am Script → DB-Override → Config-Default. Preise werden via OpenRouter-API synchronisiert.

---

## Datenmodell

### Kern-Entitäten

```
User
 ├── HasMany → Industry          (user_id nullable = System-Daten)
 │               └── HasMany → Product
 ├── HasMany → TargetAudience
 ├── HasMany → Belief            (3 Scopes: General / Industry / Product)
 └── HasMany → Script
                 ├── BelongsTo → Industry, Product, TargetAudience
                 ├── BelongsToMany → Belief
                 └── HasMany → ScriptStage (geordnet nach stage_number)
                                  ├── HasMany → StageBlock (A/B/C/D Blöcke)
                                  └── HasMany → GenerationLog (Audit-Trail)
```

### Script-Konfiguration

Ein Script wird über folgende Parameter konfiguriert:

| Parameter | Typ | Werte |
|---|---|---|
| `speech_type` | Enum (10) | Telefon: NK-Termin, Empfehlung, Inbound, Angebot, Upsell, Heilung; POS: Verkauf, Kundenbesuch, Messe |
| `formality` | Enum | Sie / Du |
| `customer_mood` | Enum (7) | Skeptisch, Genervt, Neugierig, Gleichgültig, Überfordert, Unter Zeitdruck, Aufgeschlossen |
| `sales_tone` | Enum (4) | Balanced, Analytical, Direct, Empathetic |
| `customer_need` | Enum (5) | Profit, Sicherheit, Komfort, Ansehen, Freude |
| `fuchs_intensity` | Integer (1–5) | Standard-KI → Radikaler Fuchs |
| `ai_provider` / `ai_model` | String | Frei wählbar pro Script |

### Belief-System

Beliefs (Kundenbedenken/Einwände) sind das zentrale Eingabematerial für die KI:

- **General** — Universelle Verkäufer-Skepsis (z.B. "Verkäufer wollen nur mein Geld")
- **Industry** — Branchenspezifisch (z.B. "Versicherungen zahlen im Schadensfall eh nicht")
- **Product** — Produktspezifisch (z.B. "Cloud-Lösungen sind unsicher")

Jeder Belief hat eine `psychological_layer` (Umwelt/Erfahrung/Werte) und eine optionale `positive_reframe_logic` (KI-generierte Reframe-Strategie, einmal berechnet und persistiert).

### Global vs. User-Owned

Industries, Products, TargetAudiences und Beliefs nutzen ein Dual-Ownership-Pattern: `user_id = NULL` = System-Daten (für alle sichtbar), `user_id = X` = benutzereigene Daten. Der Scope `availableFor(User)` zeigt beides.

### Seed-Daten

| Entität | Anzahl | Beispiele |
|---|---|---|
| Industries | 8 | Versicherung, Immobilien, Finanzen, Automobil, IT, Gesundheit, Telekommunikation, Energie |
| Products | 24 (3/Branche) | Lebensversicherung, KFZ-Versicherung, Eigentumswohnung, Cloud-Lösung... |
| TargetAudiences | 5 | Geschäftsführer, Privatperson, Freiberufler, Angestellter, Führungskraft |
| Beliefs | ~50 | 7 General + 24 Industry + ~20 Product |
| StageLibraryExamples | 6 | 2 pro psychologische Ebene (IT, Handwerk, Dienstleistung) |
| BenchmarkScenarios | 5 | Versicherung/Skeptisch, Immobilien/Gleichgültig, Automobil/Skeptisch... |

---

## Benchmark-System

Ein vollständiges Vergleichssystem für AI-Modellqualität:

```
BenchmarkScenario (Szenario-Konfiguration, analog zu Script)
 └── BenchmarkRun (ein Lauf mit ausgewählten Modellen + Größen)
      └── BenchmarkResult (ein Modell-Ergebnis: Blocks, Tokens, Kosten)
           └── BenchmarkEvaluation (KI-Bewertung durch QualityEvaluatorAgent)
```

### Funktionen

- **Multi-Modell-Vergleich** — Mehrere Provider/Modelle generieren parallel für dasselbe Szenario
- **Blinde KI-Bewertung** — QualityEvaluatorAgent bewertet ohne zu wissen, welches Modell welchen Text erzeugt hat
- **9 Bewertungskriterien** — Gedankenlesen-Effekt, Belief-Stimmigkeit, Natürlichkeit, Zielgruppen-Passung, Dramaturgie, Formeltreue, Kybernetische Reihenfolge, Reframe-Qualität, Ebenen-Kalibrierung
- **8 FUCHS-REJECT Hard-Caps** — Dornen-Verletzung, Szenario-Verweigerung, Angst-Trigger, Struktur-Bruch, Scharnier-Bruch, Berater-Sprech, Ebenen-Bruch, Sicherheits-Gradient-Bruch
- **User-Ratings** — Manuelle 1–5 Sternebewertung pro Modell
- **Charts** — Kosten, Geschwindigkeit, Qualität normalisiert auf 0–100%, Token-Verbrauch
- **Copy-to-Clipboard** — Export als Markdown mit allen Metriken

---

## UI / Benutzeroberfläche

Die App ist vollständig in Livewire 4 + Flux UI Pro gebaut, mit 18+ Livewire-Komponenten.

### Scripts-Bereich

| Seite | Funktion |
|---|---|
| **Index** | Dashboard mit Script-Karten, Status-Badges, Gesamtkosten, Kosten-pro-Modell-Chart |
| **Create** | 8-Sektionen-Wizard: Name, Leitfadentyp, Branche & Produkt, Zielgruppe & Stimmung, Tonalität, Fuchs-Intensität, Glaubenssätze (Chips), KI-Einstellungen |
| **Edit** | Gleicher Wizard, erkennt KI-relevante Änderungen und bietet Regenerierung an |
| **Show** | 12-Stufen-Raster mit Flyout-Panel: Inline-Editing der A/B/C/D-Blöcke, Vague-Term-Highlighting, Block-/Beispiel-/Stufen-Regenerierung, Zertifizierung, Drag-Reordering |

### Benchmarks-Bereich

| Seite | Funktion |
|---|---|
| **Index** | Zwei Tabs: Läufe-Tabelle (filterbar, sortierbar) + Charts-Dashboard |
| **Create** | 3-Schritt-Wizard: Szenario wählen, Größen wählen, Modelle wählen |
| **ScenarioForm** | Create/Edit/Copy für Benchmark-Szenarien |
| **Show** | Vergleichstabelle: Metriken, KI-Bewertung, User-Rating, generierte Texte nebeneinander |

### Settings-Bereich

| Seite | Funktion |
|---|---|
| **Profile** | Name, E-Mail |
| **Password** | Passwort ändern |
| **Appearance** | Light/Dark/System |
| **Theme** | Accent- und Base-Farbe mit Live-Preview |
| **AiProviders** | Sortierbare Provider-Liste, Modell-Default, Token-Preise bearbeiten, OpenRouter-Sync |
| **TwoFactor** | 2FA-Setup mit QR-Code und Recovery-Codes |

### Besondere UI-Features

- **Inline-Entity-Erstellung** — In jedem Formular können Branchen, Produkte, Zielgruppen und Beliefs direkt per Modal erstellt werden
- **Inline-Editing** — ContentEditable mit Alpine.js, Escape zum Abbrechen, Auto-Save
- **Vague-Term-Highlighting** — Abstrakte Begriffe werden mit gelber Wellenlinie markiert (für Stufe 5 Konkretisierung)
- **KI-Reframe-Vorschlag** — "Fuchs-Vorschlag"-Button ruft ReframeLogicAgent für sofortige Reframe-Logik

---

## Stand der Dinge (Februar 2026)

### Implementiert

- **Stufe 1** — Vollständig implementiert mit dediziertem AI-Agent, tiefem Prompt-Engineering, Block-Editing, Regenerierung auf Block-/Beispiel-/Stufen-Ebene
- **Benchmark-System** — Komplett mit 5 Providern, blindem KI-Evaluator, Charts, User-Ratings
- **Script-CRUD** — Erstellen, Bearbeiten, Anzeigen, Regenerieren
- **Datenmodell** — 16 Eloquent-Models, 69 Migrations, Seeds für alle Kernentitäten
- **Provider-Management** — 5 Provider, Failover-Ketten, OpenRouter-Preissync, Kosten-Tracking
- **Settings** — Theme, Provider-Konfiguration, 2FA

### Nicht implementiert

- **Stufen 2–12** — UI-Platzhalter existieren (gesperrt/Preview), aber keine Agents
- **pgvector-Embeddings** — Spalte existiert auf stage_blocks (vector 1536), aber noch nicht aktiv
- **Konversations-Coach-Modus** — Nicht vorhanden

### Bekannte Gaps (Gap-Analyse 2026-02-26)

4 kritische Lücken zwischen Theorie und Implementierung in Stufe 1:

1. **Weltmodell-Theorie fehlt** — Venn-Diagramm / Schnittmenge-Konzept nicht im Prompt
2. **Gedankenlesen-Framing invertiert** — Code optimiert auf "universelle Zustimmung" statt "persönliche Wiedererkennung"
3. **Empathie-Schritt fehlt** — Beliefs kommen aus DB, kein Entdeckungsprozess
4. **Vertrauen nicht als singuläres Oberziel definiert**

14 Code-Innovationen ohne Theorie-Basis (alle positiv): Kamera-Regel, Logik-Brücke, 3-Ebenen-Architektur, Dornen-Blacklist, Anti-Akademik-Filter, ReframeLogicAgent, QualityEvaluatorAgent, Mood-Amplification, Fuchs-Intensität, SalesTone, EbenenResonanz, Reasoning-Pflicht, Korrektur-Schleifen, Provider-Failover.

### Nächste Schritte

1. Kritische Gaps in Stufe 1 schließen (Weltmodell-Theorie, Gedankenlesen-Framing)
2. Stufen 2–12 mit eigenen Agents implementieren
3. Optional: pgvector-basierte semantische Ähnlichkeitssuche aktivieren

---

## Verzeichnisstruktur (Kern)

```
app/
├── Ai/
│   ├── Agents/
│   │   ├── ScriptOrchestratorAgent.php   # Zentrale Koordination
│   │   ├── StageAgent.php                # Abstrakte Basis-Klasse
│   │   ├── Stage01WarmUpAgent.php        # Stufe-1-Generator
│   │   ├── ReframeLogicAgent.php         # Belief-Reframing
│   │   └── QualityEvaluatorAgent.php     # Blinder Qualitäts-Evaluator
│   └── Support/
│       ├── CertificationResult.php       # Value Object
│       └── GeminiSchemaMap.php           # Vendor-Override (Prism-Bug)
├── Enums/                                # 12+ Enums (PsychologicalLayer, CustomerMood, etc.)
├── Livewire/
│   ├── Scripts/                          # Index, Create, Edit, Show
│   ├── Benchmarks/                       # Index, Create, Show, Charts, ScenarioForm
│   └── Settings/                         # Profile, Password, Theme, AiProviders, TwoFactor
├── Models/                               # 16 Eloquent-Models
├── Services/
│   └── AiProviderService.php             # Provider-Auflösung, Failover, Kosten
└── Support/
    ├── EbenenResonanz.php                 # 3-Ebenen-Tonalitätsprofile
    ├── FuchsIntensitaet.php              # 5-stufige Intensitätsprofile
    ├── FuchsVokabular.php                # Verbotene/bevorzugte Begriffe
    └── PsychologicalThornMap.php         # 5 Dornen-Cluster (GELD, ZEIT, VERTRAUEN, RISIKO, KOMPLEXITAET)

docs/
├── venditorix-nk-pos-stufe-01..12.md     # Methodik-Dokumentation aller 12 Stufen
├── venditorix-technik-*.md               # Technik-Übersicht
├── ist-zustand.md                        # Aktueller Projektstatus
├── analyse/                              # Gap-Analysen
└── plans/                                # ~90 Implementierungspläne

database/
├── migrations/                           # 69 Migrations
├── seeders/                              # 8 Seeders (Industries, Products, Beliefs, etc.)
└── factories/                            # Model Factories
```
