# Stage01 Reasoning-Step Design

## Problem

Der Stage01WarmUpAgent generiert Wirklichkeiten ohne vorherigen Planungsschritt. Der Orchestrator ruft den Agent mit "Generiere die Bausteine fuer Stufe 1 basierend auf dem Kontext im System-Prompt." auf und die KI springt direkt in die JSON-Generierung. Bei 3 Wirklichkeiten mit Dramaturgie-Steigerung (leichtes/tieferes/verbindendes Ja) und Belief-Scope-Mapping muss die KI zuerst planen:

- Welcher Belief gehoert zu welcher Dramaturgie-Stufe?
- Welche Startsequenz passt zum Mood und zur Altersgruppe?
- Wie beeinflusst die Gespraechskategorie (Telefon/POS) die Wortwahl?

## Ansatz: Flaches Reasoning-Feld im JSON-Schema

Ein `reasoning`-String-Feld wird dem bestehenden JSON-Schema vorangestellt. Die KI schreibt ihre Planung als Freitext bevor sie die Blocks generiert. Kein strukturiertes Reasoning-Objekt — bewusst modell-agnostisch gehalten fuer spaetere Multi-Modell-Unterstuetzung (DeepSeek, Claude, GPT-4, Llama, etc.).

### Erwarteter KI-Output

```json
{
  "reasoning": "Belief 'Zu teuer' (general) -> leichtes Ja: allgemeiner Vorbehalt, jeder kann zustimmen. Belief 'Zahlen nie' (industry) -> tieferes Ja: branchenspezifischer Schmerz. Belief 'Lohnt sich nicht' (product) -> verbindendes Ja: emotionale Bruecke. Tonalitaet: Telefon + skeptisch = kurze Saetze, Vermutungsrahmen nutzen.",
  "blocks": [
    {"block_type": "A", "label": "Startsequenz", "content": "Vermutlich", "sort_order": 0},
    {"block_type": "B", "label": "Wahrnehmung", "content": "...", "sort_order": 1},
    {"block_type": "C", "label": "Volksglaubenssatz", "content": "...", "sort_order": 2},
    {"block_type": "D", "label": "Bestaetigungstag", "content": "oder?", "sort_order": 3}
  ]
}
```

## Aenderungen

### 1. Stage01WarmUpAgent::schema() — Reasoning-Feld

Neues `reasoning`-String-Feld vor den `blocks`:

```php
return [
    'reasoning' => $schema->string()->required(),
    'blocks' => $schema->array()->items(/* ... wie bisher ... */)->required(),
];
```

### 2. Stage01WarmUpAgent::instructions() — Reasoning-Anweisung

Neuer Abschnitt im Prompt vor der Aufgabe:

```
## Denkschritt vor der Generierung (PFLICHT)

Bevor du die Wirklichkeiten generierst, schreibe im Feld "reasoning" deinen Plan:

1. Belief-Zuordnung: Ordne jeden verfuegbaren Belief einer Dramaturgie-Stufe zu
   (leichtes Ja / tieferes Ja / verbindendes Ja). Begruende kurz warum.
2. Tonalitaet pruefen: Wie beeinflusst die Kombination aus Gespraechskategorie
   und emotionalem Zustand deine Wortwahl?
3. Startsequenz-Auswahl: Welche Startsequenzen passen zur Stimmung und Altersgruppe?
4. Bestaetigungstag-Variation: Plane verschiedene Tags fuer jede Wirklichkeit.

Generiere die Wirklichkeiten ERST nachdem du den Plan geschrieben hast.
```

Die bestehende Dramaturgie-Sektion wird ergaenzt mit einem Verweis auf das Reasoning.

### 3. ScriptOrchestratorAgent::generate() — Return-Type

Gibt jetzt das volle Response-Array zurueck (reasoning + blocks) statt nur `$response['blocks']`.

### 4. Migration — reasoning-Spalte

Neue `reasoning` text-Spalte auf `script_stages` (nullable):

```php
$table->text('reasoning')->nullable();
```

### 5. GenerateScriptStage Job — Speicherung + Logging

- Reasoning wird per `Log::info()` geloggt
- Reasoning wird auf `ScriptStage` in der DB gespeichert
- Blocks werden wie bisher gespeichert

### 6. ScriptStage Model — fillable

`reasoning` wird zu `$fillable` hinzugefuegt.

## Betroffene Dateien

| Datei | Aenderung |
|---|---|
| `app/Ai/Agents/Stage01WarmUpAgent.php` | `instructions()` + `schema()` erweitern |
| `app/Ai/Agents/ScriptOrchestratorAgent.php` | `generate()` Return-Type aendern |
| `app/Jobs/GenerateScriptStage.php` | Reasoning loggen + speichern |
| `app/Models/ScriptStage.php` | `reasoning` zu `$fillable` |
| Migration | `reasoning` text-Spalte auf `script_stages` |
| Tests | Neue + bestehende anpassen |

## Tests

**Neue Tests:**
- Schema enthaelt `reasoning`-Feld
- Instructions enthalten Reasoning-Anweisung
- Reasoning wird in DB gespeichert
- `generate()` gibt reasoning + blocks zurueck

**Angepasste Tests:**
- Fake-Responses muessen `reasoning`-Feld enthalten
- FullFlowTest an neues Response-Format anpassen

## Nicht im Scope

- Reasoning im Frontend anzeigen
- Reasoning-Validierung (pruefen ob alle Beliefs gemappt wurden)
- Modell-spezifische Schema-Varianten
- Strukturiertes Reasoning-Objekt (Upgrade-Pfad fuer spaeter)
