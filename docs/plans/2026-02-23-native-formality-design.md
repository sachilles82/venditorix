# Design: Native KI-Anrede statt str_replace

**Datum:** 2026-02-23
**Branch:** feature/ai-quality-evaluator
**Datei:** `app/Ai/Agents/Stage01WarmUpAgent.php`

## Problem

Die `adaptFormality()`-Methode verwendet 46 statische String-Ersetzungen (`SIE_ZU_DU_MAPPINGS`), um Prompt-Inhalte von Sie-Form in Du-Form umzuwandeln. Dieser Ansatz ist:

- **Wartungsintensiv** — jede neue Formulierung braucht ein neues Mapping
- **Fehleranfaellig** — Teilmuster-Treffer, fehlende Muster, falsche Kasus
- **Unnoetig** — moderne LLMs verstehen deutsche Anredeformen nativ

Die KI-Ausgabe wurde nie durch `adaptFormality()` nachbearbeitet. Die Methode wirkt nur auf Prompt-Inhalte (Startsequenzen, Negativbeispiele, Few-Shot-Beispiele).

## Loesung

### Entfernen

1. `SIE_ZU_DU_MAPPINGS` Konstante (46 Eintraege)
2. `adaptFormality()` Methode
3. Alle `$this->adaptFormality()`-Aufrufe in `instructions()` und `messages()`

### Aendern

**Formality-Enum `promptInstruction()`** verstaerken:

```php
self::Sie => 'Schreibe alle Ausgaben konsequent in der Sie-Form (Sie, Ihnen, Ihr). '
           . 'Achte auf grammatikalische Korrektheit in allen Kasus (Nominativ, Dativ, Akkusativ). '
           . 'Wechsle unter keinen Umstaenden zur Du-Form.',

self::Du  => 'Schreibe alle Ausgaben konsequent in der Du-Form (du, dir, dein). '
           . 'Achte auf grammatikalische Korrektheit in allen Kasus (Nominativ, Dativ, Akkusativ). '
           . 'Wechsle unter keinen Umstaenden zur Sie-Form. '
           . 'Hinweis: Referenzbeispiele im Prompt koennen in Sie-Form vorliegen — generiere trotzdem ausschliesslich in Du-Form.',
```

### Unveraendert

- A+B+C+D-Formel, Dramaturgie, Beliefs, Tonalitaet
- StageAgent-Basisklasse
- Schema, Temperatur, Timeout
- Show-Seite und Block-Verarbeitung
- Startsequenzen und Negativbeispiele bleiben in Sie-Form als Referenzmaterial

## Risiko

Gering. Die KI hat die Anrede schon immer nativ generiert. Wir entfernen nur die Vorab-Anpassung des Prompt-Inputs.

## Test-Strategie

- Bestehende Tests anpassen (Entfernung der `adaptFormality`-Abhaengigkeiten)
- Pruefen, dass der Agent weiterhin korrekt instanziiert und aufgerufen wird
