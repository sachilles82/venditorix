# Design: Kontextreiche Few-Shot Examples fuer Stage01WarmUpAgent

**Datum:** 2026-02-19
**Ziel:** Few-Shot Examples mit vollstaendigem Kontext anreichern, damit die KI das Mapping von Kontext zu Output lernt.
**Scope:** StageLibraryExample DB-Erweiterung, Seeder-Update (34 Examples), messages() Aenderung.

---

## Problem

Die `messages()` Methode liefert Few-Shot Examples als:

```
User: "Generiere eine unbestreitbare Wirklichkeit zum Thema: Anbietersuche"
Assistant: {blocks: [{A, B, C, D}]}
```

Die KI sieht nie, wie ein vollstaendiger Kontext (Branche + Produkt + Zielgruppe + Beliefs + Mood + Formality) zu einem spezifischen Output mapped wird. Sie lernt nur "Thema → Output", nicht "Kontext → Output".

Der System-Prompt (`instructions()`) liefert einen reichen Kontext ueber `scriptContext()`, aber die Few-Shot Examples demonstrieren dieses Mapping nicht.

---

## Loesung: `example_context` Feld auf StageLibraryExample

### Aenderung 1: Migration

**Datei:** `database/migrations/..._add_example_context_to_stage_library_examples.php`

```php
$table->text('example_context')->nullable();
```

Nullable, damit bestehende Examples ohne Kontext auf den Fallback zurueckfallen koennen.

### Aenderung 2: Model

**Datei:** `app/Models/StageLibraryExample.php`

`example_context` zu `$fillable` hinzufuegen.

### Aenderung 3: Factory

**Datei:** `database/factories/StageLibraryExampleFactory.php`

Default `example_context` mit einem realistischen Kontext-String.

### Aenderung 4: Seeder

**Datei:** `database/seeders/StageLibraryExampleSeeder.php`

Jedes der 34 Examples bekommt einen individuellen `example_context` im exakten `scriptContext()`-Format:

```
- Branche: {passend zum Example}
- Produkt/Dienstleistung: {passend}
- Produktbeschreibung: {kurz}
- Gespraechstyp: Verkaufsleitfaden POS
- Gespraechskategorie: POS (Persoenliches Gespraech vor Ort, direkter Kontakt)
- Anrede: Sie (formell)
- Emotionaler Zustand: {passend zur Wirklichkeit}
- Zielgruppe: {passend}
- Rolle: Entscheider (trifft die finale Kaufentscheidung und kontrolliert das Budget)
- Altersgruppe: {passend}

Allgemeine Verkaufer-Vorbehalte:
1. {passend zum Example-Output}

Branchenspezifische Kundenbedenken ({Branche}):
1. {passend}

Produktspezifische Kundenbedenken ({Produkt}):
1. {passend}
```

Branchen-Variation fuer die 34 Examples: Versicherung, IT-Dienstleistung, Handwerk, Immobilien, Automotive, Gesundheit, Finanzberatung, Telekommunikation.

### Aenderung 5: `messages()` in Stage01WarmUpAgent

**Datei:** `app/Ai/Agents/Stage01WarmUpAgent.php`

Library Examples User-Message aendern:

```php
// Vorher:
new Message('user', "Generiere eine unbestreitbare Wirklichkeit zum Thema: {$example->category}")

// Nachher:
new Message('user', "Kontext:\n{$example->example_context}\n\nGeneriere unbestreitbare Wirklichkeiten.")
```

Hardcoded Fallback-Examples (wenn Library leer) bekommen ebenfalls Kontext-Strings inline.

### Aenderung 6: Tests

**Bestehende Tests anpassen:**

| Test | Aenderung |
|------|-----------|
| `agent loads few-shot messages from library` | User-Message Assertion auf "Kontext:" statt "zum Thema:" |
| `agent falls back to hardcoded few-shots` | Fallback-Messages muessen Kontext enthalten |
| `agent messages filter library examples by speech type` | User-Message Assertion anpassen |

**Neue Tests:**

- `few-shot messages include example context from library`
- `few-shot fallback messages include inline context`

---

## Token-Budget

| | Vorher | Nachher | Delta |
|---|--------|---------|-------|
| Tokens pro Few-Shot Paar | ~50 | ~250 | +200 |
| 5 Paare gesamt | ~250 | ~1250 | +1000 |

Bei DeepSeek kein Limit-Problem. Der zusaetzliche Kontext verbessert die Output-Qualitaet signifikant.

---

## Was NICHT geaendert wird

- `instructions()` — bleibt wie es ist
- `schema()` — Output-Format bleibt (blocks mit block_type, label, content, sort_order)
- Anzahl der geladenen Library Examples (5) — bleibt
- speech_type Filter — bleibt
- ScriptOrchestratorAgent — keine Aenderung
- Frontend — keine Aenderung

---

## Dateien-Uebersicht

| Datei | Aenderung |
|-------|-----------|
| `database/migrations/..._add_example_context_to_stage_library_examples.php` | NEU |
| `app/Models/StageLibraryExample.php` | EDIT — fillable |
| `database/factories/StageLibraryExampleFactory.php` | EDIT — example_context default |
| `database/seeders/StageLibraryExampleSeeder.php` | EDIT — 34 example_context Strings |
| `app/Ai/Agents/Stage01WarmUpAgent.php` | EDIT — messages() User-Message Format |
| `tests/Feature/Ai/Stage01WarmUpAgentTest.php` | EDIT — Few-Shot Tests anpassen + neue Tests |

---

## Erwarteter Impact

- **Kontext-Mapping:** KI sieht im Few-Shot wie ein vollstaendiger Kontext zu spezifischen Wirklichkeiten fuehrt
- **Format-Erkennung:** Few-Shot Kontext-Format ist identisch mit dem echten scriptContext() — KI erkennt das Schema sofort
- **Branchen-Variation:** 34 verschiedene Szenarien aus 8+ Branchen zeigen der KI die Bandbreite
- **Anti-Halluzination verstaerkt:** KI sieht dass Wirklichkeiten immer aus konkreten Beliefs abgeleitet werden
