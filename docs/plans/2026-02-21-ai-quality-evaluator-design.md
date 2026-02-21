# AI Quality Evaluator Design

## Problem

Der bestehende `BenchmarkQualityChecker` prueft nur strukturelle Korrektheit (5 binaere Checks: JSON valid, ABCD-Struktur, Formalitaet, Belief-Referenz, Block-Anzahl). Es fehlt eine inhaltliche Bewertung der generierten Verkaufstexte — ob die "Wirklichkeiten" ueberzeugend, natuerlich und verkaufswirksam sind.

## Loesung

Ein dedizierter AI Evaluator Agent (`QualityEvaluatorAgent`) bewertet alle Modell-Outputs eines Benchmark-Runs blind (ohne Modell-Namen) anhand von 6 inhaltlichen Kriterien. Manueller Trigger per Button auf der Show-Page.

## Bewertungskriterien (Stufe 1 — Wirklichkeiten)

6 Kriterien, jeweils 1-5 Punkte:

| Kriterium | Beschreibung | 1 Punkt | 5 Punkte |
|---|---|---|---|
| **Ja-Zwang** | Kann der Kunde nur mit Ja antworten? | Leicht mit Nein zu beantworten | Zwingend nur Ja moeglich |
| **Belief-Stimmigkeit** | Fuegt sich der Belief stimmig und sinngemäss in den Gesamtsatz ein? | Wirkt aufgezwungen oder passt nicht zum A+B Kontext | Nahtlos integriert, ob woertlich oder umformuliert |
| **Natuerlichkeit** | Klingt es wie gesprochenes Deutsch? | Behoerdendeutsch/steif | Fluessig, wie ein guter Verkaeufer spricht |
| **Zielgruppen-Passung** | Passt Tonalitaet zu Altersgruppe/Rolle? | Komplett daneben | Perfekt zugeschnitten |
| **Dramaturgie** | Steigerung von leichtem zu verbindendem Ja? | Keine erkennbare Steigerung | Klare emotionale Eskalation |
| **Formeltreue** | A+B+C+D korrekt und kreativ umgesetzt? | Teile fehlen oder sind generisch | Jeder Teil erfuellt seine Funktion kreativ |

**Gesamtscore** = Durchschnitt der 6 Kriterien (1.0-5.0), dargestellt als Sterne.

Kriterien sind pro Stufe konfigurierbar — das System ist erweiterbar fuer Stufen 2-12.

## Architektur

### Datenfluss

```
Show Page: Button "KI-Bewertung starten" + Evaluator-Modell Dropdown
    |
Livewire Action: evaluateRun(provider, model)
    |
Job: EvaluateBenchmarkRun (dispatched sync via #[Async])
    |
Agent: QualityEvaluatorAgent
    - Input: Szenario-Kontext + alle Outputs BLIND ("Text 1", "Text 2"...)
    - Modell-Namen werden NICHT uebergeben
    - Output: Pro Text 6 Kriterien-Scores + Fazit + Gesamt-Score
    |
Ergebnis gespeichert auf BenchmarkResult
```

### Blind Evaluation

Der Evaluator-Agent bekommt die Outputs anonymisiert als "Text 1", "Text 2", etc. Der Modell-Name wird nie uebergeben. Dies verhindert Bias (z.B. dass ein Claude-Evaluator Claude-Outputs bevorzugt).

### Manueller Trigger

Keine automatische Bewertung nach dem Run. Ein Button auf der Show-Page loest die Bewertung aus. Der User waehlt vorher das Evaluator-Modell per Dropdown.

### Konfigurierbares Evaluator-Modell

Dropdown auf der Show-Page mit allen aktiven Modellen aus `config/ai.php`. Default: `claude-sonnet-4-6`.

Empfohlene Evaluator-Modelle:
- `claude-sonnet-4-6` (Anthropic) — Starkes Sprachverstaendnis fuer Deutsch
- `gemini-2.5-pro` (Google) — Grosses Context-Window, gut fuer viele Outputs

## Datenbank-Aenderungen

Migration: Neue Spalten auf `benchmark_results`:

```
evaluation_scores     JSON nullable    — 6 Kriterien-Scores {ja_zwang: 4, belief_stimmigkeit: 5, ...}
evaluation_summary    TEXT nullable    — Kurzes Fazit des Evaluators
evaluation_overall    DECIMAL(2,1) nullable — Durchschnitt 1.0-5.0
evaluation_cost       DECIMAL(10,6) nullable — API-Kosten der Bewertung
evaluation_provider   VARCHAR nullable — Provider-Slug des Evaluators
evaluation_model      VARCHAR nullable — Model-Slug des Evaluators
evaluation_tokens     INTEGER nullable — Gesamte Tokens der Bewertung
```

## Agent: QualityEvaluatorAgent

Neuer Agent in `app/Ai/Agents/QualityEvaluatorAgent.php`:
- Extends kein StageAgent (eigene Basis-Klasse oder standalone)
- Implements `Agent`, `Conversational`, `HasStructuredOutput`
- Bekommt `stageNumber` und laedt stufenspezifische Bewertungskriterien
- Structured Output Schema definiert die Bewertungsstruktur

### Output Schema

```json
{
  "evaluations": [
    {
      "text_id": 1,
      "scores": {
        "ja_zwang": 4,
        "belief_stimmigkeit": 5,
        "natuerlichkeit": 4,
        "zielgruppen_passung": 3,
        "dramaturgie": 4,
        "formeltreue": 5
      },
      "overall": 4.2,
      "summary": "Starke Wirklichkeit mit gutem Ja-Zwang. Der Belief fuegt sich natuerlich ein..."
    }
  ],
  "ranking": [1, 3, 2],
  "reasoning": "Text 1 zeigt die beste Kombination aus..."
}
```

## UI-Aenderungen

### Show Page

1. **Button-Bereich** (oben, neben Header):
   - Dropdown: Evaluator-Modell waehlen (alle aktiven Modelle)
   - Button: "KI-Bewertung starten"
   - Loading-State waehrend Bewertung

2. **Neue Sektion** "KI-Bewertung" (zwischen Qualitaetspruefungen und Meine Wertung):
   - Pro Modell: Sterne-Anzeige (overall), 6 Einzelkriterien als Balken/Zahlen
   - Fazit-Text pro Modell
   - Bewertungskosten pro Modell + Evaluator-Modell-Name
   - Collapsible wie die anderen Sektionen

3. **Bewertungskosten anzeigen** auf der Show-Page (z.B. neben dem Header oder in der Metriken-Sektion)

### Index Page

- "Gesamtkosten"-Card erweitern:
  - Zweite Zeile: "davon Bewertung: $X.XX"
  - Oder: "Bewertungskosten: $X.XX" als separater Wert

## Job: EvaluateBenchmarkRun

Neuer Job in `app/Jobs/EvaluateBenchmarkRun.php`:
- Parameter: BenchmarkRun, provider, model
- Holt alle completed Results des Runs
- Baut anonymisierten Input (Text 1, Text 2, ...)
- Ruft QualityEvaluatorAgent auf
- Speichert Ergebnisse auf den jeweiligen BenchmarkResults
- Tracked Kosten ueber AiProviderService::calculateCost()
- Verteilt evaluation_cost gleichmaessig auf alle bewerteten Results

## Erweiterbarkeit

- Bewertungskriterien sind pro `stageNumber` definiert (aktuell nur Stufe 1)
- Neue Stufen koennen eigene Kriterien definieren ohne das Grundgeruest zu aendern
- Der Agent laedt die Kriterien dynamisch basierend auf `stageNumber`
