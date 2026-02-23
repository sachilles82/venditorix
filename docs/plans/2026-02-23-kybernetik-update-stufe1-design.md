# Venditorix Kybernetik-Update (Stufe 1) — Design

**Date:** 2026-02-23
**Status:** Approved

## Problem

Stage 1 (Aufwaermphase) generiert Wirklichkeiten ohne strukturierte Dramaturgie. Die Belief-Auswahl ist flach (keine psychologische Schichtung), es gibt kein positives Reframing negativer Glaubenssaetze, und die Tonalitaet des Verkaufsgespraechs ist nicht steuerbar.

## Zielsetzung

Transformation der Zufalls-Generierung in eine kybernetische Kette mit aufsteigender Dramaturgie (Umwelt -> Erfahrung -> Werte) und technischer Absicherung der Wahrheits-Transformation (positives Reframing von Provisions-Glaubenssaetzen).

## Ansatz

**Strikte Layer-Erzwingung (Ansatz A)**: `psychological_layer` ist NOT NULL, Agent erzwingt die 3-Block-Leiter, Graceful Fallback bei fehlenden Layern via kontextuelle Deduktion.

---

## Abschnitt 1: Datenbank & Models

### 1.1 Neues Enum: `PsychologicalLayer`

```php
// app/Enums/PsychologicalLayer.php
enum PsychologicalLayer: string
{
    case Environment = 'environment';  // Umwelt-Ebene
    case Experience = 'experience';    // Erfahrungs-Ebene
    case Values = 'values';            // Werte-Ebene
}
```

### 1.2 Neues Enum: `SalesTone`

```php
// app/Enums/SalesTone.php
enum SalesTone: string
{
    case Analytical = 'analytical';   // Eulen-Fuchs
    case Direct = 'direct';           // Jagd-Fuchs
    case Empathetic = 'empathetic';   // Schmuser-Fuchs
    case Balanced = 'balanced';       // Ausgewogen (Default)
}
```

### 1.3 Migration: `beliefs` Tabelle erweitern

- `psychological_layer` — string, NOT NULL, nach `scope`
- `positive_reframe_logic` — text, nullable, nach `psychological_layer`
- Data-Update in der Migration:
  - `scope = general` -> `psychological_layer = environment`
  - `scope = industry` -> `psychological_layer = experience`
  - `scope = product` -> `psychological_layer = values`

### 1.4 Migration: `scripts` Tabelle erweitern

- `sales_tone` — string, nullable, Default `balanced`, nach `customer_mood`

### 1.5 Migration: `benchmark_scenarios` Tabelle erweitern

- `sales_tone` — string, nullable, Default `balanced`

### 1.6 Model-Updates

- **Belief**: `psychological_layer` und `positive_reframe_logic` in `$fillable`, Cast `psychological_layer` auf `PsychologicalLayer`
- **Script**: `sales_tone` in `$fillable`, Cast auf `SalesTone`
- **BenchmarkScenario**: `sales_tone` in `$fillable`, Cast auf `SalesTone`

---

## Abschnitt 2: Livewire-Wizard & Tonalitaet

### 2.1 Scripts\Create — Tonalitaets-Regler

- Neue Property: `public string $salesTone = 'balanced'`
- Validation in `generate()`: `'salesTone' => ['required', 'string', Rule::enum(SalesTone::class)]`
- Wird beim Script-Erstellen gespeichert: `'sales_tone' => $validated['salesTone']`

### 2.2 UI: Radio-Button-Gruppe

Neue Sektion zwischen Zielgruppe und Glaubenssaetze:

- Ausgewogen (balanced) — Standard, vielseitig einsetzbar
- Analytisch (analytical) — Eulen-Fuchs: faktenbasiert, sachlich, logisch argumentierend
- Direkt (direct) — Jagd-Fuchs: zielorientiert, klar, handlungsorientiert
- Empathisch (empathetic) — Schmuser-Fuchs: einfuehlsam, verbindend, beziehungsorientiert

Szenario-Default mit Override: `BenchmarkScenario` speichert den Default-Tone, Script-Generierung kann ihn ueberschreiben.

### 2.3 Magic-Belief-Formular (Hybrid-Reframe)

In `Scripts\Create` und `Benchmarks\ScenarioForm`:

- Neue Property: `$newBeliefReframeLogic`
- Neue Action: `suggestReframeLogic()` — ruft `ReframeLogicAgent` auf, befuellt `$newBeliefReframeLogic`
- `createBelief()` speichert `positive_reframe_logic` mit

**UI im Belief-Modal:**

1. `newBeliefText`-Feld bekommt ein Magic-Icon als Trigger fuer `suggestReframeLogic()`
2. Darunter: `positive_reframe_logic` Textarea (befuellt durch Agent oder manuell)
3. `wire:loading` am Magic-Icon -> visueller Spinner waehrend der Generierung
4. Regenerate-Button neben der Textarea — triggert `suggestReframeLogic()` erneut
5. User kann den Vorschlag jederzeit editieren bevor er speichert

---

## Abschnitt 3: AI-Agent Core-Logic

### 3.1 Belief-Gruppierung nach Layer

`StageAgent::scriptContext()` wird erweitert. Beliefs werden nach `psychological_layer` gruppiert:

```
Umwelt-Ebene (Block 1):
1. [belief text] | Reframe: [positive_reframe_logic]

Erfahrungs-Ebene (Block 2):
1. [belief text] | Reframe: [positive_reframe_logic]

Werte-Ebene (Block 3):
1. [belief text] | Reframe: [positive_reframe_logic]
```

### 3.2 Prompt-Umstrukturierung: Kybernetische Kette

Neue Prompt-Sektion ersetzt die bestehende "Dramaturgie der Reihenfolge":

```
## Kybernetische Kette (ERZWINGUNG)

Die 3 Wirklichkeiten MUESSEN in dieser Reihenfolge generiert werden:

Block 1 (Umwelt): Waehle einen Belief aus der Umwelt-Ebene.
  Fokus: Markt-Realitaeten, aeussere Umstaende.
  -> Leichtes Ja. Der Kunde stimmt muehelos zu.

Block 2 (Erfahrung): Waehle einen Belief aus der Erfahrungs-Ebene.
  Fokus: Branchen-Erlebnisse, persoenliche Erfahrungen.
  -> Tieferes Ja. Der Kunde erkennt sich wieder.

Block 3 (Werte): Waehle einen Belief aus der Werte-Ebene.
  Fokus: Sicherheit, Interessens-Gleichlauf, innere Werte.
  -> Verbindendes Ja. Emotionale Bruecke.
```

### 3.3 Wahrheits-Transformator & ReframeLogicAgent

**ReframeLogicAgent** (`app/Ai/Agents/ReframeLogicAgent.php`):

Dedizierter Hintergrund-Agent fuer den Hybrid-Reframe-Vorschlag.

System-Instruktion:

> "Du bist der Venditorix Strategie-Fuchs, ein Experte fuer Verkaufs-Kybernetik. Deine Aufgabe: Verwandle einen negativen Kundenglaubenssatz (Belief) in eine positive Reframe-Logik.
>
> Die Goldene Regel:
> 1. Verneine den Bedenken niemals (kein 'Stimmt nicht').
> 2. Bestaetige die wirtschaftliche Realitaet dahinter (Validierung).
> 3. Kopple diese Realitaet untrennbar an den langfristigen Erfolg und die Sicherheit des Kunden (Interessens-Gleichlauf).
>
> VERBOTE:
> - NIEMALS leere Behauptungen wie 'Wir sind anders als die anderen'
> - NIEMALS Superlative ohne Beweis ('der beste Anbieter')
> - Verwende NIEMALS Saetze die nur behaupten — IMMER logisch beweisen
> - IMMER einen logischen Beweis des Interessens-Gleichlaufs liefern
>
> Output-Format: Ein praegnanter Satz (max. 30 Woerter), der als logisches Fundament fuer ein Yes-Set dient."

**Best-Practice Referenz-Beispiele (Few-Shot):**

- Input: "Verkaeufer wollen nur mein Bestes - mein Geld (Provision)."
  Output: "Ein professioneller Berater kann wirtschaftlich nur dann dauerhaft erfolgreich sein, wenn seine Kunden durch seine Loesung so massiv profitieren, dass sie ihn begeistert weiterempfehlen — mein Verdienst ist also die direkte Folge Ihres langfristigen Nutzens."
- Input: "Berater versprechen viel und halten wenig"
  Output: "Ein Berater, der von Empfehlungen lebt, kann es sich nicht leisten, Erwartungen zu enttaeuschen — sein Ruf ist sein Kapital."

**Im Stage01WarmUpAgent:**

Die Reframe-Logik wird pro Belief in den Prompt injiziert:

```
Werte-Ebene (Block 3):
  Belief: "Verkaeufer wollen nur mein Bestes - mein Geld (Provision)."
  Reframe-Logik: "Ein professioneller Berater kann nur dann dauerhaft
  erfolgreich sein, wenn seine Kunden so massiv profitieren, dass sie
  ihn begeistert weiterempfehlen."
  -> Nutze diese Logik als Fundament fuer Teil C. Wiederhole den Belief
    NICHT negativ. Baue stattdessen den Interessens-Gleichlauf ein.
```

### 3.4 Tonalitaets-Filter fuer Startsequenzen

Die hardcodierte Liste von 41 Startsequenzen wird in Gruppen aufgeteilt:

| Tone | Bevorzugte Startsequenzen (Beispiele) |
|------|--------------------------------------|
| analytical | "Es hat sich gezeigt...", "Der Trend zeigt...", "Man hat erkannt..." |
| direct | "Vermutlich...", "Wahrscheinlich...", "Sie brauchen..." |
| empathetic | "Haben Sie nicht manchmal das Gefuehl...", "Ich habe das Gefuehl...", "Kann es sein..." |
| balanced | Alle Startsequenzen verfuegbar |

Der Prompt filtert die Liste basierend auf `$this->script->sales_tone`.

### 3.5 Kontextuelle Deduktion (Graceful Fallback)

Wenn ein Layer keine Beliefs hat:

```
FALLBACK: Wenn fuer eine Ebene kein Belief vorhanden ist,
leite einen passenden Gedanken aus dem Kontext ab:
- Fehlende Umwelt-Ebene -> nutze allgemeine Markt-Beobachtung
- Fehlende Erfahrungs-Ebene -> nutze branchennahe Erfahrung
- Fehlende Werte-Ebene -> nutze universellen Wert (Sicherheit, Vertrauen)
Kennzeichne im reasoning: "Kontextuelle Deduktion fuer [Layer]"
Setze is_deduced: true fuer den entsprechenden Block.
```

### 3.6 Schema-Erweiterung

Pro Block im JSON-Output:
- `psychological_layer` — string enum (environment/experience/values)
- `is_deduced` — boolean, `true` wenn kontextuell deduziert

### 3.7 Praezise Laengen-Steuerung

Die `exampleSize` beeinflusst die gesamte Satzstruktur, nicht nur die Laenge. Die Instruktion wird VOR den Baustein-Sektionen platziert:

| Size | A (Start) | B (Wahrnehmung) | C (Volksglaubenssatz) | D (Tag) |
|------|-----------|------------------|-----------------------|---------|
| kurz | 1-2 Woerter | 1 kurzer Halbsatz | Kompakter Kern (max. 10 Woerter) | 1 Wort |
| mittel | 2-4 Woerter | 1-2 Saetze, emotionale Szene | Ausformuliert (15-25 Woerter) | Max 4 Woerter |
| lang | 3-6 Woerter | Mehrsaetzige narrative Szene | Vollstaendiges Reframing-Szenario (30+ Woerter) | Max 4 Woerter |

WICHTIG: Block D (Bestaetigungstag) bleibt IMMER kurz und knackig (max 4 Woerter), auch bei "lang". Ein Yes-Set lebt von Resonanz, nicht von Monologen. Die narrative Tiefe fliesst in B (Szene aufbauen) und C (Transformations-Logik), aber der Abschluss muss ein praeziser Klick-Moment sein, der den Ball sofort zurueck zum Kunden spielt.

Fuer Reframing: kurz -> knapper Interessens-Gleichlauf. lang -> vollstaendige Ehrlichkeits-Argumentation mit Beweis in C, aber D bleibt ein praeziser Klick-Moment.

---

## Abschnitt 4: Qualitaetssicherung (QualityEvaluatorAgent)

### 4.1 Neues Bewertungskriterium: `kybernetische_reihenfolge`

```
kybernetische_reihenfolge:
  label: "Kybernetische Reihenfolge"
  1 Punkt: "Die Bloecke folgen keiner erkennbaren Umwelt->Erfahrung->Werte Leiter"
  5 Punkte: "Klare 3-Stufen-Leiter: Umwelt-Realitaet -> Branchen-Erfahrung -> Werte-Gleichlauf"
```

### 4.2 Neues Bewertungskriterium: `reframe_qualitaet`

```
reframe_qualitaet:
  label: "Reframe-Qualitaet"
  1 Punkt: "Der negative Belief wird wiederholt oder der Provisions-Gedanke bleibt negativ stehen"
  5 Punkte: "Radikale Ehrlichkeit mit logischem Beweis des Interessens-Gleichlaufs"
```

### 4.3 REJECT-Kriterien

```
## REJECT-Kriterien (automatisch 1 Punkt bei kybernetische_reihenfolge)
- Bloecke stehen in falscher Reihenfolge (z.B. Werte vor Umwelt)
- Ein Block provoziert ein "Nein" beim Kunden
- Der Provisions-Gedanke bleibt negativ stehen (kein Reframing erkennbar)
```

### 4.4 Schema-Update

`scores`-Objekt wird erweitert:
- `kybernetische_reihenfolge: integer (1-5)`
- `reframe_qualitaet: integer (1-5)`

Overall-Score wird ueber 8 statt 6 Kriterien gemittelt.

### 4.5 Kontextuelle Erweiterung

Der Evaluator bekommt die `psychological_layer`-Info pro Belief mitgeliefert, damit er die Reihenfolge der Bloecke gegen die erwartete Leiter pruefen kann.

---

## Abschnitt 5: UI/UX Visualisierung

### 5.1 Script Create Form — Neue Sektion: Tonalitaet

Neue Sektion zwischen Zielgruppe und Glaubenssaetze. Radio-Group (variant="cards"):

- Ausgewogen (Default) — Vielseitig einsetzbar
- Analytisch — Eulen-Fuchs: faktenbasiert, sachlich, logisch argumentierend
- Direkt — Jagd-Fuchs: zielorientiert, klar, handlungsorientiert
- Empathisch — Schmuser-Fuchs: einfuehlsam, verbindend, beziehungsorientiert

### 5.2 Belief-Modal — Magic-Reframe

Belief-Erstellungs-Modal erweitert um:
- Magic-Icon am `newBeliefText`-Feld als Trigger
- `positive_reframe_logic` Textarea darunter
- wire:loading Spinner am Magic-Icon
- Regenerate-Button neben der Textarea

### 5.3 Belief-Chips — Layer-Icons

Kleine Layer-Icons pro Belief-Chip:
- Umwelt-Icon vor Environment-Beliefs
- Erfahrungs-Icon vor Experience-Beliefs
- Werte-Icon vor Values-Beliefs

### 5.4 Script Show — Stage Flyout: Layer-Badges

Jede Beispiel-Card im Flyout bekommt einen Layer-Badge im Header:
- Umwelt-Badge fuer Block 1
- Erfahrungs-Badge fuer Block 2
- Werte-Badge fuer Block 3

### 5.5 KI-Deduktion Label

Wenn `is_deduced = true` fuer einen Block: dezentes Badge "KI-deduziert" in zinc-Farbe.

### 5.6 Tonalitaet in Script-Header

Gewaehlte Tonalitaet als Badge im Header der Script-Show-Seite.

---

## Testing

### Neue Tests

- **Unit: `PsychologicalLayerTest`** — Enum-Werte und Labels
- **Unit: `SalesToneTest`** — Enum-Werte und Labels
- **Feature: `ReframeLogicAgentTest`** — Agent-Prompt-Konstruktion, Few-Shot-Beispiele
- **Feature: `Stage01WarmUpAgentTest`** — Kybernetische Kette im Prompt, Layer-Gruppierung, Tonalitaets-Filter, Laengen-Steuerung, Schema mit `is_deduced` und `psychological_layer`
- **Feature: `QualityEvaluatorAgentTest`** — Neue Kriterien im Schema, 8-Kriterien-Durchschnitt
- **Feature: `Scripts\CreateTest`** — `salesTone` Validation und Speicherung, `suggestReframeLogic()` Action, Belief mit `positive_reframe_logic` erstellen
- **Feature: `Benchmarks\ScenarioFormTest`** — `salesTone` im Szenario, `suggestReframeLogic()` Action

### Aktualisierte Tests

- Bestehende `Stage01WarmUpAgentTest` — Prompt-Aenderungen, neues Schema
- Bestehende `QualityEvaluatorAgentTest` — Neue Score-Felder
- Bestehende `Scripts\CreateTest` — Neue Property, Validation
- Bestehende `Benchmarks\ScenarioFormTest` — Neues Feld

### Migration Tests

- Data-Update: Alle bestehenden Beliefs haben korrektes `psychological_layer` basierend auf `scope`
