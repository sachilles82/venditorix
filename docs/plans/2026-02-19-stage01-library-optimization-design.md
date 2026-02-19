# Design: Stage 01 Library & Optimization

**Datum:** 19. Februar 2026
**Branch:** feature/stage01-library
**Status:** Genehmigt
**Ansatz:** Library-First (Ansatz A)

---

## Ziel

Die Qualitat der Stage-1-Generierung (Aufwarmphase und Vertrauensaufbau) verbessern durch:

1. **Referenz-Library** — Die 34 ausformulierten Beispiele aus dem Stufe-1-Dokument als strukturierte DB-Datensatze
2. **Besserer Create-Flow** — Strukturiertes Bedenken-Input, bessere Fragestellung, Anzahl-Steuerung
3. **Verbesserter AI-Agent** — Prompt-Uberarbeitung mit Theorie, Dramaturgie, Library-Few-Shots

---

## 1. Datenmodell: StageLibraryExample

Neues Model `StageLibraryExample` — globale Referenz-Library (kein User-Content).

### Tabelle `stage_library_examples`

| Spalte | Typ | Beschreibung |
|--------|-----|-------------|
| `id` | bigint | PK |
| `stage_number` | tinyint | Stufen-Nummer (1-12) |
| `speech_type` | string | `nk-pos` (fur spatere Erweiterung) |
| `example_number` | smallint | Laufende Nr. innerhalb der Stufe (1-34) |
| `block_a` | text | Startsequenz (Teil A) |
| `block_b` | text | Wahrnehmung (Teil B) |
| `block_c` | text | Volksglaubenssatz (Teil C) |
| `block_d` | text (nullable) | Bestaetigungstag (Teil D) |
| `full_text` | text | Kompletter ausformulierter Satz |
| `category` | string (nullable) | Thema/Kategorie |
| `timestamps` | | |

### Seeder

Parst die 34 Beispiele aus `docs/venditorix-nk-pos-stufe-01-aufwaermphase.md` und zerlegt sie in A+B+C+D Teile.

---

## 2. ScriptStage-Erweiterung

Neue Spalte auf `script_stages`:

| Spalte | Typ | Default | Beschreibung |
|--------|-----|---------|-------------|
| `example_count` | tinyint | 3 | Anzahl zu generierender Beispiele |

---

## 3. Create-Flow UX

### 3a) Bessere Fragestellung

- Label: **"Was denken Ihre Kunden uber Verkaufer in Ihrer Branche?"**
- Description: "Das sind die unbestreitbaren Wirklichkeiten Ihrer Branche — Vorurteile, Angste und Bedenken, die Ihre Kunden haben, wenn sie einen Verkaufer sehen."

### 3b) Strukturiertes Bedenken-Input (Repeater)

- Jedes Bedenken ist ein eigener Input-Eintrag
- "Hinzufugen" Button fur weitere Bedenken
- Minimum 1, kein hartes Maximum
- Entfernen-Button pro Eintrag (wenn > 1)

### 3c) Anzahl der Beispiele (Select)

- Select: 2, 3 oder 4
- Default: 3
- Label: "Anzahl unbestreitbare Wirklichkeiten"
- Die AI wahlt/kombiniert die passendsten Bedenken fur die gewahlte Anzahl

### 3d) Create.php Anderungen

- `$customerConcerns`: Array von Strings (Repeater statt Textarea)
- Neues Property: `$exampleCount` (int, default 3)
- Stage wird mit `example_count` erstellt

---

## 4. Agent-Prompt Uberarbeitung

### 4a) Neue Prompt-Struktur (instructions())

1. **Rolle + Theoretisches Fundament**
   - Weltmodelle und Schnittmenge
   - Vertrauensaufbau durch Gemeinsamkeiten
   - Spiegelneurone und Rapport
2. **Aufgabe**: Generiere N unbestreitbare Wirklichkeiten
3. **A+B+C+D Syntax-Formel** (bleibt)
4. **Verfugbare Bausteine** (bleiben)
5. **Explizite Bedenken-Liste** (nummeriert aus Script-Context)
   - "Jedes Beispiel muss ein oder mehrere dieser Bedenken adressieren"
6. **Dramaturgie-Anweisung**
   - Beispiel 1: Leichtes Ja — allgemeiner Volksglaubenssatz
   - Beispiel 2: Tieferes Ja — spezifischeres Bedenken
   - Beispiel 3: Verbindendes Ja — emotionale Ebene
7. **Qualitatsregeln**
   - Jedes Beispiel adressiert mindestens ein spezifisches Bedenken
   - Keine Wiederholung von Startsequenzen
   - Naturlicher Gesprachsfluss

### 4b) Few-Shot-Messages aus Library

- Dynamisch aus DB: `StageLibraryExample::where('stage_number', 1)->inRandomOrder()->limit(5)`
- Formatiert als User/Assistant Message-Paare
- Variation bei jedem Call

### 4c) Anzahl als Parameter

- Agent bekommt `$exampleCount` uber Constructor
- Schema validiert die Anzahl der Blocks (exampleCount * 4)

### 4d) ScriptContext erweitern

- Bedenken als nummerierte Liste statt kommasepariert
- `$exampleCount` verfugbar

---

## 5. Orchestrator & Job

### ScriptOrchestratorAgent

```php
public function generate(Script $script, int $stageNumber, int $exampleCount = 3): array
```

### GenerateScriptStage Job

- Liest `$this->stage->example_count` und ubergibt an Orchestrator

---

## 6. Betroffene Komponenten

| Komponente | Anderung |
|------------|----------|
| **NEU: StageLibraryExample** | Model + Migration + Factory + Seeder |
| **ScriptStage** | Migration: `example_count` Spalte |
| **Create.php** | Repeater-Input, Select, bessere Labels |
| **create.blade.php** | Neues UI |
| **Stage01WarmUpAgent** | Prompt-Uberarbeitung |
| **StageAgent** | `scriptContext()` erweitert |
| **ScriptOrchestratorAgent** | `generate()` mit `$exampleCount` |
| **GenerateScriptStage** | Ubergibt `$exampleCount` |
| **Tests** | Updates fur alle geanderten Komponenten |
