# Pacing-Leading Prompt-Verschärfung — Design

**Datum:** 2026-02-24
**Scope:** `app/Ai/Agents/StageAgent.php`, `app/Ai/Agents/Stage01WarmUpAgent.php`, `app/Ai/Agents/QualityEvaluatorAgent.php`, `app/Services/BenchmarkQualityChecker.php`
**Ziel:** Die AI-Agents von "Text-Generatoren" zu "psychologischen Architekten" umschulen, indem das Zusammenspiel von Pacing (B-Teil) und Leading (C-Teil) perfektioniert wird.

## Problem

Die aktuelle `instructions()` in `Stage01WarmUpAgent` hat folgende Schlupflöcher:

1. **B-Teil zu weich:** Die Anweisung für narrative Szenen ist vorhanden, aber Modelle (besonders Gemini) fallen in abstrakte Phrasen zurück ("Sie bemerken den Stress", "kennen Sie das Gefühl"). Keine explizite Verbotsliste für abstrakte Verben.
2. **C-Teil ungeschützt:** Der Abstraktions-Lift ist als Konzept beschrieben, aber es fehlt ein konkreter Prüfmechanismus (Dritter-Person-Test). Modelle produzieren verkleidete Pitches statt Naturgesetze.
3. **B und C entkoppelt:** Kein Mechanismus erzwingt, dass B die Beweislast für C liefert. B und C können als isolierte Sätze enden.

## Lösung: Drei neue Methoden auf StageAgent

### Ansatz: Methoden auf der Basis-Klasse extrahieren (Ansatz 2)

Die Regeln werden als geschützte Methoden auf `StageAgent` definiert, damit künftige Stufen-Agents sie wiederverwenden können. `Stage01WarmUpAgent::instructions()` integriert sie.

### Methode 1: `cameraRuleInstruction()` — Kamera-Regel für Teil B

**Platzierung:** `StageAgent.php` als `protected function`

**Kernregeln:**
- Filmkamera-Metapher: B darf NUR beschreiben, was eine Kamera sehen/hören könnte
- Abstraktions-Blacklist: Verbotene Wörter ("Gefühl", "bemerken", "spüren", "Stress", "Probleme", etc.)
- Pflicht-Elemente: Mindestens 2 von 3 sensorischen Ankern (Ort, Handlung, Gegenstand)
- Symptom-Pflicht: Die Szene muss das sichtbare Symptom des Beliefs zeigen (nicht den Belief benennen, sondern seine filmbare Auswirkung)
- Selbst-Check: "Könnte ein Kameramann diese Szene filmen?"
- Kontrastbeispiele SCHLECHT vs. GUT mit Kamera-Begründung

### Methode 2: `abstractionLiftInstruction()` — Dritter-Person-Test für Teil C

**Platzierung:** `StageAgent.php` als `protected function`

**Kernregeln:**
- Dritter-Person-Test: "Würde ein völlig unbeteiligter Dritter (Taxifahrer, Lehrerin, Rentner) sofort zustimmen?"
- Verbotene Muster: Pitch-Sprache, Dornen-Wörter, Vergleiche, Superlative, bedingte Formulierungen
- Abstraktions-Mapping: Geld→Werthaltigkeit/Fairness, Zeit→Klarheit/Planungssicherheit, Vertrauen→Transparenz/Partnerschaft, Qualität→Nachhaltiger Nutzen/Messbarkeit
- Philosophie-vs-Werbebroschüre-Check als Meta-Kognition
- Kontrastbeispiele mit Begründung

### Methode 3: `logicBridgeInstruction()` — Mangel-Gesetz-Formel (B→C)

**Platzierung:** `StageAgent.php` als `protected function`

**Kernregeln:**
- Mangel-Gesetz-Formel: B zeigt den MANGEL → C liefert das GESETZ
- Brücken-Test: "Beweist die Szene in B, dass das Gesetz in C wahr sein MUSS?"
- Kausale Scharniere: Übergang B→C MUSS ein kausales Wort enthalten ("weil", "denn", "da"). Diese Konjunktionen lösen im Gehirn des Kunden den "Beweis-Modus" aus.
- Mangel-Gesetz-Paare als Beispiele
- Anti-Pattern: Entkoppelte B-C-Paare mit Erklärung
- Reasoning-Pflicht: Im `reasoning`-Feld muss für jede Wirklichkeit dokumentiert werden: "MANGEL in B: [...]. GESETZ in C: [...]. BRÜCKE: [Mangel] beweist [Gesetz]."

## Integration in Stage01WarmUpAgent

### Änderungen in `instructions()`:

1. **Syntax-Formel-Tabelle** (Zeile ~142-151): B- und C-Beschreibungen werden auf Verweise zu den neuen Regel-Sektionen gekürzt.
2. **Typ B Sektion** (Zeile ~158-165): Die vage "Szenario-Erzwingung" wird durch `$this->cameraRuleInstruction()` ersetzt.
3. **Neuer Block nach Typ B:** `$this->abstractionLiftInstruction()` und `$this->logicBridgeInstruction()` werden eingefügt.
4. **Reasoning-Schritt** (Zeile ~116-120): Wird um die Brücken-Dokumentation erweitert.

### Bestehende Regeln, die ERHALTEN bleiben:
- Fuchs-Filter (Dornen-Blacklist, Abstraktions-Lift Kurzform, Reframe-Logik-Kompass)
- Negativbeispiele
- Kybernetische Kette
- Startsequenzen, Bestätigungstags
- Kontextuelle Deduktion
- Qualitätsregeln

### Bestehende Regeln, die VERSCHÄRFT werden:
- B-Teil-Beschreibung in der Syntax-Tabelle → Verweis auf Kamera-Regel
- C-Teil-Beschreibung in der Syntax-Tabelle → Verweis auf Abstraktions-Lift
- Denkschritt-Pflicht → Brücken-Logik-Dokumentation ergänzt

## Evaluator-Verschärfung: QualityEvaluatorAgent + BenchmarkQualityChecker

Die neuen Regeln müssen nicht nur beim Generieren gelten — der Evaluator muss sie gnadenlos durchsetzen. Ohne Evaluator-Upgrade entsteht ein blinder Fleck: Der Generator hält sich (vielleicht) an die neuen Regeln, aber der Prüfer erkennt Verstöße nicht.

### Änderung 1: QualityEvaluatorAgent — Neues FUCHS-REJECT-Kriterium #5

**Datei:** `app/Ai/Agents/QualityEvaluatorAgent.php`

Die bestehenden 4 FUCHS-REJECT-Kriterien (Zeile 67-72) werden um ein fünftes ergänzt:

```
5. **Scharnier-Bruch:** Der Übergang von B nach C enthält KEIN kausales Scharnier
   ("weil", "denn", "da"). Ohne diese Konjunktion ist die Wirklichkeit entkoppelt —
   B und C sind zwei lose Sätze statt einer kybernetischen Einheit.
   → Maximal 2 Punkte auf "formeltreue" UND "dramaturgie".
```

### Änderung 2: QualityEvaluatorAgent — Verschärfung bestehender Kriterien

Die `criteriaForStage()`-Methode wird an drei Stellen geschärft:

**`formeltreue` (Zeile 176-179):**
- description_1 ergänzen: "...oder der B→C-Übergang hat kein kausales Scharnier (weil/denn/da)."
- description_5 ergänzen: "...B führt über ein kausales Scharnier nahtlos in C."

**`natuerlichkeit` (Zeile 162-164):**
- description_1 ergänzen: "...oder B nutzt abstrakte Verben (bemerken, spüren, fühlen) statt filmbare Szenen."
- description_5 ergänzen: "...B erzeugt ein konkretes Bild (Ort, Handlung, Gegenstand)."

**`reframe_qualitaet` (Zeile 186-189):**
- description_1 ergänzen: "...oder C klingt wie ein Verkaufs-Pitch statt wie ein Naturgesetz."
- description_5 ergänzen: "...C besteht den Dritter-Person-Test — ein Taxifahrer würde nicken."

### Änderung 3: QualityEvaluatorAgent — Scharnier-Prüfung in Bewertungsanweisungen

In den Bewertungsanweisungen (Zeile 95-101) wird ein neuer Prüfschritt eingefügt:

```
2b. Pruefe bei JEDER Wirklichkeit: Enthaelt der Uebergang B→C ein kausales Scharnier
    ("weil", "denn", "da", "...denn...")? Fehlt es → FUCHS-REJECT #5!
```

### Änderung 4: BenchmarkQualityChecker — Neuer programmatischer Check

**Datei:** `app/Services/BenchmarkQualityChecker.php`

Neue private Methode `checkCausalHinge()`:
- Prüft, ob der C-Block-Content oder der B-Block-Content eines ABCD-Paares ein kausales Scharnier-Wort enthält ("weil", "denn", "da" als Konjunktion)
- Regex: `/\b(weil|denn|da)\b/ui` auf den kombinierten B+C Text jeder Wirklichkeit
- Gibt `true` zurück, wenn mindestens 2 von 3 Wirklichkeiten ein Scharnier haben (Toleranz für Ausnahmen)

Integration in `evaluate()`:
- Neues Feld im Return-Array: `'has_causal_hinge' => bool`
- Zählt als zusätzlicher Check für den `score`

### Zusammenspiel der Prüfebenen

| Prüfebene | Was wird geprüft | Wo |
|-----------|------------------|----|
| Programmatisch (sofort) | Kausale Scharniere vorhanden? | `BenchmarkQualityChecker` |
| KI-Evaluator (async) | B-Teil filmbar? C-Teil = Naturgesetz? B→C logisch verknüpft? | `QualityEvaluatorAgent` |

Die programmatische Prüfung ist ein schneller Vorfilter. Die KI-Bewertung geht tiefer und beurteilt die semantische Qualität.

## Dateien betroffen

| Datei | Änderung |
|-------|----------|
| `app/Ai/Agents/StageAgent.php` | 3 neue protected Methoden hinzufügen |
| `app/Ai/Agents/Stage01WarmUpAgent.php` | `instructions()` integriert die 3 Methoden |
| `app/Ai/Agents/QualityEvaluatorAgent.php` | FUCHS-REJECT #5, verschärfte Kriterien, Scharnier-Prüfschritt |
| `app/Services/BenchmarkQualityChecker.php` | Neue `checkCausalHinge()` Methode + `has_causal_hinge` im Score |
| Tests | Bestehende Tests anpassen, neue Tests für alle Änderungen |

## Risiken

- **Prompt-Länge:** Die drei Methoden fügen ~800-1000 Tokens hinzu. Bei Gemini-Modellen mit kleinerem Kontextfenster beobachten.
- **Überspezifikation:** Zu viele Regeln können die KI "einfrieren". Die Kamera-Regel und der Dritter-Person-Test sind jedoch als Selbst-Checks formuliert, nicht als starre Templates.
- **Benchmark-Regression:** Nach der Änderung sollte ein Benchmark-Run durchgeführt werden, um die Qualitätsverbesserung zu messen.
