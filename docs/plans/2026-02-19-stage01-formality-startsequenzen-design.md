# Design: Startsequenzen-Formality-Adaption

## Problem

Die 41 Startsequenzen (Typ A) im Stage01WarmUpAgent-Prompt enthalten ~14 Sequenzen in expliziter Sie-Form (z.B. "Haben Sie nicht manchmal auch das Gefuehl..."). Wenn der User `Formality::Du` waehlt, sieht die KI gleichzeitig die Anweisung "Verwende Du-Form" UND Sie-Form-Beispiele — ein direkter Widerspruch, der die Ausgabequalitaet verschlechtert.

Dasselbe Problem existiert in:
- Den 3 hardcodierten Fallback Few-Shot Examples
- Den Library-Examples aus der DB (`StageLibraryExample`)

## Loesung

Dynamischer `str_replace` mit einer manuellen Mapping-Tabelle. Bei `Formality::Du` werden alle Sie-Form-Phrasen zur Laufzeit in Du-Form transformiert.

## Mapping-Tabelle (14 Eintraege, laengere Matches zuerst)

| # | Sie-Form (search) | Du-Form (replace) |
|---|---|---|
| 9 | `Haben Sie nicht manchmal auch das Gefuehl` | `Hast du nicht manchmal auch das Gefuehl` |
| 20 | `Haben Sie nicht auch schon oft daran gedacht` | `Hast du nicht auch schon oft daran gedacht` |
| 32 | `haben Sie vermutlich auch` | `hast du vermutlich auch` |
| 33 | `haben Sie auch schon mal` | `hast du auch schon mal` |
| 8 | `Kommt es Ihnen` | `Kommt es dir` |
| 15 | `lieber Herr Kunde, ` | *(entfernen)* |
| 19 | `Sie sind ein Mensch` | `Du bist ein Mensch` |
| 24a | `Sie brauchen` | `Du brauchst` |
| 26 | `Sie fragen sich` | `Du fragst dich` |
| 27 | `Sie denken` | `Du denkst` |
| 28 | `Sie verstehen` | `Du verstehst` |
| 24b | `bevor Sie` | `bevor du` |
| 22,23 | `dass Sie` | `dass du` |
| 17 | `ob Sie` | `ob du` |

## Betroffene Stellen

| Stelle | Beschreibung |
|--------|-------------|
| `instructions()` — Startsequenzen-Block | 14 Sie-Form-Sequenzen -> Du-Form |
| `messages()` — Fallback Few-Shot Examples | Content-Strings der 3 hardcodierten Beispiele |
| `messages()` — Library Few-Shot Examples | `block_a`/`b`/`c`/`d` der DB-Examples |

## Aenderungen

### Stage01WarmUpAgent.php (einzige Datei)

1. Neue Konstante: `private const SIE_ZU_DU_MAPPINGS` mit 14 Eintraegen
2. Neue Methode: `private function adaptFormality(string $text): string`
   - Bei `Formality::Sie`: Text unveraendert zurueckgeben
   - Bei `Formality::Du`: `str_replace` mit Mapping-Tabelle anwenden
3. `instructions()`: Startsequenzen-Block durch `adaptFormality()` transformieren
4. `messages()`: Fallback- und Library-Example-Strings durch `adaptFormality()` transformieren

### Tests

- Neuer Test: Bei `Formality::Du` keine Sie-Form in Startsequenzen
- Neuer Test: Fallback-Examples werden bei Du-Form korrekt adaptiert
- Neuer Test: Library-Examples werden bei Du-Form korrekt adaptiert

## Was sich NICHT aendert

- `StageAgent.php` — unberuehrt
- `Formality.php` — keine Logik-Erweiterung (YAGNI)
- DB-Daten — nur Laufzeit-Transformation, keine DB-Aenderung
- Frontend — kein Impact
