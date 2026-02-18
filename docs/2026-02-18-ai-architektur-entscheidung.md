# Venditorix – AI-Architektur-Entscheidung

**Datum:** 18. Februar 2026
**Status:** ✅ Entschieden
**Entscheidung:** Laravel AI SDK + pgvector (kein RAG / kein LlamaIndex)

---

## 1. Ausgangslage

Venditorix ist eine Sales-Script-Generierungsplattform basierend auf einer kybernetischen 12-Stufen-Verkaufstechnik. Jede Stufe hat:

- Eine Beschreibung und ein theoretisches Fundament
- Eine Syntax-Formel (z.B. A+B+C+D)
- Eine vollständige Bausteinbibliothek pro Typ
- 30+ ausformulierte Few-Shot-Beispiele
- Einen Workflow mit User-Input-Frage und KI-Prompt-Aufgabe

Das System soll für jede Stufe KI-gestützt Verkaufsscripte generieren, basierend auf Branche, Produkt, Zielgruppe und Kundenbedenken des Users.

---

## 2. Evaluierte Optionen

### Option A: RAG mit LlamaIndex (Python)

- Separate Python-Microservice-Infrastruktur nötig
- Dokumente werden in Chunks zerteilt → verliert die Struktur der Syntax-Formeln
- Löst das Problem "zu viel Kontext für das Fenster" — ein Problem, das Venditorix nicht hat
- Overkill für strukturierte, stabile, überschaubare Dokumentation (~6.000–15.000 Tokens gesamt)

**Entscheidung: Abgelehnt.**

### Option B: Laravel AI SDK + pgvector (gewählt)

- Offizielle Laravel-Integration, passt perfekt in den bestehenden Stack (PHP, Laravel 12, Livewire 4)
- Native Agents mit `instructions()`, `messages()`, `schema()`
- Conversation Memory via `RemembersConversations`
- Multi-Provider Failover (Claude → OpenAI → DeepSeek)
- Streaming für Live-Generierung
- Structured Output für A+B+C+D Block-Syntax
- Tools für Erweiterungen (z.B. Branchenrecherche)
- pgvector für optionale semantische Suche — alles in PostgreSQL, alles in Eloquent

**Entscheidung: Gewählt.**

---

## 3. Warum kein RAG nötig ist

### 3.1 RAG vs. Semantische Suche — Begriffstrennung

**Semantische Suche** ist eine Technologie: Texte als Vektoren (Embeddings) in PostgreSQL mit pgvector speichern und ähnliche Texte über Cosinus-Distanz finden. Das ist eine Datenbankabfrage.

**RAG (Retrieval-Augmented Generation)** ist ein Architekturpattern: Relevante Dokumente suchen (via semantischer Suche ODER klassischer Suche) → in den Prompt packen → LLM generiert darauf basierend. RAG = Suche + LLM-Generierung als Pipeline.

**Kernaussage:** Semantische Suche ist in Laravel AI SDK + pgvector nativ möglich, ohne RAG-Framework wie LlamaIndex.

### 3.2 Die drei hypothetischen RAG-Szenarien und warum sie nicht zutreffen

**Szenario 1: Viele Methodiken (10+ Speech-Typen)**

- Hypothese: Bei 10 Methodiken x 12 Stufen x 30 Beispiele = ~50.000 Tokens, die nicht in einen Prompt passen.
- Realität: Die Venditorix-Hierarchie (Branche → Produkt → Privat/B2B → Kategorie [POS/Telefon] → Speech-Typ → 12 Stufen → Bausteine) ist ein deterministischer Filter. Der User wählt seine Kombination, und per Eloquent `where()` werden exakt die ~30 relevanten Beispiele (~2.000 Tokens) geladen. Es werden nie alle Speech-Typen gleichzeitig ans LLM geschickt.
- Ergebnis: **Kein RAG nötig — Eloquent-Filter reicht.**

**Szenario 2: Branchenspezifische Wissensdatenbanken**

- Hypothese: Bei 500+ branchenspezifischen Einwänden müsste man semantisch suchen.
- Realität: Volksglaubenssätze (Typ C) sind pro Branche kategorisiert. Das ist eine relationale Abfrage: `where('industry', 'versicherung')->where('block_type', 'C')`. Die Zuordnung funktioniert über die Hierarchie, nicht über semantische Ähnlichkeit.
- Ergebnis: **Kein RAG nötig — relationale Filterung reicht.**

**Szenario 3: Kundenspezifische Freitext-Dokumente**

- Hypothese: Kunden laden 200-seitige PDFs hoch, die das Kontextfenster sprengen.
- Realität: Venditorix erfasst Daten strukturiert über Formulare (Branche, Produkt, Zielgruppe, customer_concerns). Keine Freitext-PDF-Verarbeitung geplant.
- Ergebnis: **Kein RAG nötig — strukturierte Eingabe reicht.**

### 3.3 Wann RAG doch nötig wäre (aktuell nicht relevant)

RAG wird nur relevant bei:

- Unstrukturierten Daten in grossen Mengen (Freitext-Dokumente, PDFs)
- Semantischer Suche als einzige Möglichkeit ("finde ähnliche Einwände" wenn keine Kategorie existiert)
- Datenmengen über 50k+ Tokens die nicht vorher strukturierbar sind

Venditorix ist das Gegenteil: hochstrukturiert bis auf Baustein-Ebene.

---

## 4. Architektur: Agent-per-Stage-System

### 4.1 Konzept

Statt eines generischen AI-Aufrufs pro Stufe bekommt jede Stufe ihren eigenen Laravel AI Agent:

- **Instructions:** Die Beschreibung + Syntax-Formel der Stufe
- **Messages:** Die Few-Shot-Beispiele als Konversationshistorie
- **Schema:** Strukturierter Output in exakt dem A+B+C+D Format
- **Tools:** Branchenspezifische Recherche, Zugriff auf vorherige Stufen

### 4.2 Verzeichnisstruktur

```
app/Ai/Agents/
├── Stage01WarmUpAgent.php              # Aufwärmphase
├── Stage02ValueCommunicationAgent.php  # Nutzenvermittlung
├── Stage03ValueQuestionAgent.php       # Wertefrage
├── Stage04DeepValueQuestionsAgent.php  # Vertiefung Wertefragen
├── Stage05AbstractInfoAgent.php        # Abstrakte Informationsbestandteile
├── Stage06NeedAwakeningAgent.php       # Bedarfsweckung Checkliste
├── Stage07RecapSummaryAgent.php        # Wiederholung Zusammenfassung
├── Stage08DominantMotivesAgent.php     # Dominante Kaufmotive ermitteln
├── Stage09PurchaseReadinessAgent.php   # Kaufbereitschaftstest
├── Stage10ServeMotivesAgent.php        # Dominante Kaufmotive bedienen
├── Stage11ReadinessCheckAgent.php      # Kaufbereitschaftstest Erledigungsvermerk
├── Stage12ClosingAgent.php             # Verkaufsabschluss
├── ScriptOrchestratorAgent.php         # Koordiniert alle 12 Stufen
└── BranchExpertAgent.php              # Branchenspezifisches Wissen
```

### 4.3 Vorteile des Agent-per-Stage-Systems

1. **Jeder Agent ist ein Experte** — Stufe 9 (Kaufbereitschaftstest) kennt nur ihre Bedingungsfragen, nicht die Abschlusstechniken von Stufe 12
2. **Kontext bleibt fokussiert** — statt 15k Tokens für alle 12 Stufen bekommt jeder Agent nur seine ~1-2k Tokens
3. **Structured Output** erzwingt das A+B+C+D Format — kein Parsen nötig
4. **Conversation Memory** ermöglicht iteratives Verfeinern pro Stufe
5. **Multi-Provider** — Claude für kreative Stufen, DeepSeek für einfachere

### 4.4 Orchestrator-Agent

Der ScriptOrchestratorAgent kennt den Gesamtkontext (Branche, Produkt, Zielgruppe, Kundenbedenken) und delegiert an die spezialisierten Stufen-Agents. Jeder Stufen-Agent hat seine Syntax-Formel und Beispiele eingebettet.

### 4.5 Bonus: AI Sales Coach (Conversational Mode)

Ein optionaler Conversational Agent, der den User interaktiv durch die 12 Stufen führt wie ein Coach:

- "Was denken Ihre Kunden über Verkäufer in Ihrer Branche?" (Stufe 1 Input)
- Generiert die unbestreitbaren Wirklichkeiten
- "Perfekt! Jetzt zu Stufe 2: Wie erklären Sie dem Kunden, warum Sie Fragen stellen?"
- Interaktiver Dialog statt Formular → bessere Ergebnisse

---

## 5. Semantische Suche mit pgvector (optional, kein RAG)

### 5.1 Wann semantische Suche sinnvoll ist

| Situation | Suchtyp | Warum |
|-----------|---------|-------|
| User wählt Kategorie/Branche im Wizard | Eloquent `where()` | Exakte Hierarchie bekannt |
| "Finde ähnliche Bausteine zu meinem Text" | pgvector Embedding | Semantische Ähnlichkeit |
| "Welche Beispiele passen zu meinem Kundeneinwand?" | pgvector Embedding | Freitext → ähnlichste Matches |
| AI generiert Stufe und braucht Few-Shot-Beispiele | Eloquent + optional pgvector | Kategorie filtern, dann Top-5 ähnlichste |

### 5.2 Implementation in Laravel

```php
// Migration
Schema::table('stage_blocks', function (Blueprint $table) {
    $table->vector('embedding', 1536)->nullable();
});

// Embedding generieren (Laravel AI SDK)
$embedding = Ai::embed($block->content);
$block->update(['embedding' => $embedding]);

// Semantische Suche — Eloquent-Style
$similar = StageBlock::query()
    ->selectRaw("*, embedding <=> ? AS distance", [$queryEmbedding])
    ->orderBy('distance')
    ->limit(5)
    ->get();
```

Drei Zeilen Query — kein LlamaIndex, kein Python, alles in Eloquent.

---

## 6. Venditorix Speech-Hierarchie

### 6.1 Hierarchie-Baum

```
Branche (Seeder, Datenbank: z.B. Versicherung, Immobilien, SaaS, Automotive, ...)
  └── Produkt (z.B. BU-Versicherung, Altersvorsorge, PKV, ...)
       └── Privat / B2B (Enum)
            └── Kategorie
                 |
                 ├── POS (Vor Ort beim Kunden / Messe & Veranstaltungen)
                 │    └── Speech-Typ (Seeder)
                 │         ├── Verkaufsleitfaden POS
                 │         ├── Verkaufsleitfaden Kundenbesuch
                 │         └── Verkaufsleitfaden Messe & Veranstaltungen
                 │              └── 12 Stufen
                 │                   └── Textbausteine (A, B, C, D)
                 │
                 └── Telefon
                      └── Speech-Typ (Seeder)
                           ├── Termine mit neuen Kunden abmachen
                           ├── Weiterempfehlungen holen
                           ├── Weiterempfehlungen terminieren
                           ├── Eingehende Anfragen terminieren
                           ├── Angebote verfolgen und zum Abschluss führen
                           ├── Termine für Zusatz- und Querverkäufe abmachen
                           └── Stornos, Kündigungen und Reklamationen heilen
                                └── 12 Stufen
                                     └── Textbausteine (A, B, C, D)
```

### 6.2 Hierarchie-Ebenen im Detail

| Ebene | Quelle | Beispiele |
|-------|--------|-----------|
| **Branche** | Seeder / Datenbank | Versicherung, Immobilien, SaaS, Automotive, Medizintechnik, Handwerk |
| **Produkt** | User-Input pro Branche | BU-Versicherung, PKV, Altersvorsorge, Einbauküche, Software-Lizenz |
| **Privat / B2B** | Enum | Privatkunde, Geschäftskunde |
| **Kategorie** | Enum | POS (Vor Ort), Telefon |
| **Speech-Typ POS** | Seeder | Verkaufsleitfaden POS, Verkaufsleitfaden Kundenbesuch, Verkaufsleitfaden Messe & Veranstaltungen |
| **Speech-Typ Telefon** | Seeder | Termine mit neuen Kunden abmachen, Weiterempfehlungen holen, Weiterempfehlungen terminieren, Eingehende Anfragen terminieren, Angebote verfolgen und zum Abschluss führen, Termine für Zusatz- und Querverkäufe abmachen, Stornos/Kündigungen/Reklamationen heilen |
| **12 Stufen** | Fest definiert | Stufe 1–12 der kybernetischen Verkaufstechnik |
| **Textbausteine** | Seeder + KI-generiert | Typ A (Startsequenz), Typ B (Wahrnehmung), Typ C (Volksglaubenssatz), Typ D (Bestätigungstag) |

### 6.3 Bedeutung für die KI-Generierung

Die Hierarchie ist der deterministische Filter. Der User wählt seine Kombination im Wizard:

1. Branche → Produkt → Privat/B2B → Kategorie → Speech-Typ
2. Per Eloquent `where()` werden exakt die relevanten Bausteine und Few-Shot-Beispiele geladen
3. Der Stufen-Agent bekommt nur den fokussierten Kontext seiner spezifischen Stufe
4. Jeder Speech-Typ hat seine eigenen Textbausteine innerhalb der 12-Stufen-Technik

**Wichtig:** POS-Speeches und Telefon-Speeches teilen die gleiche 12-Stufen-Struktur, aber die Textbausteine unterscheiden sich je nach Kanal und Speech-Typ. Ein "Verkaufsleitfaden Messe" hat andere Formulierungen als "Termine mit neuen Kunden abmachen" am Telefon — obwohl beide die A+B+C+D Syntax nutzen.

---

## 7. Tech-Stack Zusammenfassung

| Komponente | Technologie | Zweck |
|------------|------------|-------|
| Backend | Laravel 12 + PHP 8.4 | Application Framework |
| AI Integration | Laravel AI SDK | Agent-System, Structured Output, Streaming |
| AI Providers | Claude, OpenAI, DeepSeek | Multi-Provider mit Failover |
| Frontend | Livewire 4 + Flux UI Pro | Reaktive UI, Streaming-Anzeige |
| Datenbank | PostgreSQL + pgvector | Relationale Daten + optionale Embeddings |
| Styling | Tailwind CSS v4 | Utility-First CSS |
| Testing | Pest v4 | Feature- und Unit-Tests |
| Suche (primär) | Eloquent `where()` | Deterministische Filterung über Hierarchie |
| Suche (optional) | pgvector Cosinus-Distanz | Semantische Ähnlichkeitssuche für Bausteine |

---

## 8. Implementationsplan

| Phase | Was | Aufwand |
|-------|-----|---------|
| 1 | Laravel AI SDK installieren, `config/ai.php` erweitern | 1-2h |
| 2 | Base Agent + Stage Agent Interface erstellen | 2-3h |
| 3 | Alle 12 Stufen-Agents implementieren (je ~30min) | 6-8h |
| 4 | Orchestrator-Agent für Gesamtscript-Generierung | 3-4h |
| 5 | Bestehenden DeepSeek-Provider auf Laravel AI SDK migrieren | 2-3h |
| 6 | Livewire-UI mit Streaming-Anzeige | 4-6h |
| 7 | pgvector Setup + Embedding-Generierung für Bausteine | 2-3h |
| 8 | Conversational Coach-Modus (optional) | 6-8h |

**Geschätzter Gesamtaufwand:** 2-4 Tage für die Kernfunktionalität.

---

## 9. Bestehende Codebasis (Stand 18.02.2026)

### Was bereits existiert

- 4 Models: User, Script, ScriptStage, StageBlock
- AI Service Layer: `app/Services/Ai/` mit AiProvider Interface, AiProviderManager, DeepSeekProvider, FakeProvider
- Job-basierte Generierung: `GenerateScriptStage` Job
- Livewire Components: Scripts/Index, Scripts/Create, Scripts/Show
- Config: `config/ai.php` mit claude, openai, deepseek Providern
- Enums: ScriptStatus (draft, generating, complete, error), StageStatus (pending, generating, generated, edited)
- Vollständige Dokumentation aller 12 Stufen in `/docs/`
- Umfangreiche Test-Suite mit Pest

### Was migriert werden muss

- `app/Services/Ai/` → `app/Ai/Agents/` (Agent-per-Stage-System)
- `DeepSeekProvider` → Laravel AI SDK Provider-Konfiguration
- `GenerateScriptStage` Job → Orchestrator-Agent-Integration
- Livewire Components → Streaming-Support hinzufügen
