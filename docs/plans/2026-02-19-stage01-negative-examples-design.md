# Design: Negativbeispiele fuer Stage01WarmUpAgent

## Problem (Luecke 4)

Der Prompt sagt "Tiefe statt Oberflaechlichkeit" und "Keine steife Schriftsprache" — zeigt aber nie ein konkretes Beispiel fuer was SCHLECHT aussieht. LLMs lernen extrem effektiv aus Negativ-Beispielen.

## Entscheidung

Statischer Textblock in `instructions()`, direkt nach dem VERBOTE-Block (Zeile 146), vor dem Denkschritt. Der Block wird durch `adaptFormality()` transformiert.

### Verworfene Alternativen

- **Negative Few-Shot Messages**: Staerkerer Lerneffekt, aber deutlich mehr Token (~200 pro Paar) und unvorhersehbares Verhalten bei DeepSeek mit Correction-Pattern.
- **Datenbankgestuetzt**: Over-Engineering fuer 5 statische Anti-Patterns die sich praktisch nie aendern.

## Die 5 Anti-Pattern-Kategorien

1. **Zu generisch / kein Belief-Bezug** — Passt auf jede Branche, greift keinen konkreten Belief auf
2. **Halluzinierte Fakten** — Erfindet Statistiken oder Fakten die nicht im Kontext stehen
3. **Steife Schriftsprache** — Klingt wie ein Behoerdenbrief statt gesprochenes Deutsch
4. **Anrede-Wechsel** — Wechselt mitten im Satz zwischen Du und Sie
5. **Kein Ja-Zwang** — Frage kann mit Nein beantwortet werden

## Technische Details

- Neuer HEREDOC-String `$negativbeispiele` in `instructions()`
- Wird durch `$this->adaptFormality()` geschickt (Sie→Du Transformation)
- Ausnahme: Das Anrede-Wechsel-Beispiel bleibt bewusst inkonsistent (zeigt den Fehler)
- Kein neues Modell, keine Migration, keine Schema-Aenderung
- Token-Overhead: ~150 Token pro API-Call

## Tests

- Negativbeispiele sind im Prompt enthalten (alle 5 Fehlerklassen-Labels)
- Negativbeispiele werden bei Du-Form adaptiert
- Negativbeispiele bleiben bei Sie-Form unveraendert
