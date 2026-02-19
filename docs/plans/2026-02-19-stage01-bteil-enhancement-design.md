# Design: Stage01WarmUpAgent — B-Teil Technik-Katalog

**Datum:** 2026-02-19
**Ziel:** Den unter-spezifizierten B-Teil (Wahrnehmung) im Stage01WarmUpAgent-Prompt durch einen strukturierten Technik-Katalog ersetzen, der die volle kreative Bandbreite des B-Teils abbildet.

---

## Problem-Analyse

Der B-Teil ist der kreative Kern jeder unbestreitbaren Wirklichkeit — er baut die emotionale Szene zwischen Startsequenz (A) und Volksglaubenssatz (C) auf. Der aktuelle Prompt gibt aber nur 5 Wahrnehmungsverben (gesehen, erlebt, gehoert, gefuehlt, Gedanken machen) ohne Anleitung WIE der B-Teil A mit C verbinden soll.

Analyse der 33 Library-Examples zeigt 6 distinkte Techniken, die der B-Teil verwendet — die 5 Verben decken davon maximal eine ab.

---

## Loesung: Technik-Katalog

Ersetze den bisherigen 5-Zeilen-Block durch einen strukturierten Katalog.

### Vorher (5 Zeilen)

```
### Typ B: Wahrnehmungsverben (baue eines ein)
- gesehen
- erlebt
- gehoert
- gefuehlt
- Gedanken machen
```

### Nachher (~25 Zeilen)

```
### Typ B: Wahrnehmungsbruecke (der kreative Kern)

Der B-Teil verbindet die Startsequenz (A) mit dem Volksglaubenssatz (C).
Er ist NICHT nur ein einzelnes Verb — er baut eine emotionale Szene auf,
die den Kunden in eine nachfuehlbare Erfahrung hineinzieht.

Waehle eine der folgenden Techniken passend zum Kontext:

1. **Erfahrungsfrage** — Fragt nach einer konkreten Vergangenheitserfahrung des Kunden.
   Beispiel: "haben Sie hierzu bereits ... [C]"
   Passt besonders bei: skeptischen oder erfahrenen Kunden

2. **Emotionaler Zustand** — Spiegelt ein aktuelles Gefuehl oder einen Wunsch des Kunden.
   Beispiel: "sind Sie schon neugierig, ... [C]"
   Passt besonders bei: neugierigen oder aufgeschlossenen Kunden

3. **Szenario-Aufbau** — Baut eine nachfuehlbare Szene auf, in der sich der Kunde wiedererkennt.
   Beispiel: "man hin und wieder von Verkaeufern angesprochen wird, ... [C]"
   Passt besonders bei: genervten oder ueberforderten Kunden

4. **Charakter-Attribution** — Schreibt dem Kunden eine positive Eigenschaft zu.
   Beispiel: "sich gerne ueberzeugen laesst, wenn ... [C]"
   Passt besonders bei: Entscheidern und selbstbewussten Zielgruppen

5. **Bedingungs-Bruecke** — Stellt eine Wenn-Bedingung auf die zum Glaubenssatz fuehrt.
   Beispiel: "man den richtigen Partner hat, ... [C]"
   Passt besonders bei: Partnerschaften, langfristigen Entscheidungen

6. **Kontext-Bruecke** — Verbindet direkt mit einem Wert oder einer Motivation des Kunden.
   Beispiel: "fuer sein hart verdientes Geld auch wirklich ... [C]"
   Passt besonders bei: preisbewussten oder qualitaetsorientierten Kunden

Kombiniere die Technik mit einem Wahrnehmungsverb (gesehen, erlebt, gehoert, gefuehlt,
Gedanken gemacht) wo es natuerlich passt — aber erzwinge es nicht.
Variiere die Techniken ueber die Wirklichkeiten hinweg.
```

---

## Aenderungsumfang

### Dateien

| Datei | Aenderung |
|-------|-----------|
| `app/Ai/Agents/Stage01WarmUpAgent.php` | EDIT — `### Typ B` Block ersetzen |
| `tests/Feature/Ai/Stage01WarmUpAgentTest.php` | EDIT — B-Teil Test anpassen + neuer Technik-Test |

### Was sich NICHT aendert

- `schema()` — Ausgabeformat bleibt (blocks mit block_type, label, content, sort_order)
- `messages()` / Few-Shot — bleibt unveraendert
- `scriptContext()` — bleibt unveraendert
- Alle anderen Prompt-Bloecke (Rolle, Verbote, Tonalitaet, Dramaturgie, Qualitaetsregeln)
- Frontend — keine Aenderung
- Migrationen — keine
- Kein neues Enum, kein neues Model

### Tests

| Test | Aktuell | Aenderung |
|------|---------|----------|
| `agent instructions contain type B perception verbs` | Prueft auf "gesehen", "erlebt" etc. | Prueft auf "Wahrnehmungsbruecke", die 6 Technik-Namen, und "Wahrnehmungsverb" |

Neuer Test:
- `agent instructions contain B-Teil technique catalog` — Prueft dass alle 6 Techniken (Erfahrungsfrage, Emotionaler Zustand, Szenario-Aufbau, Charakter-Attribution, Bedingungs-Bruecke, Kontext-Bruecke) im Prompt enthalten sind

---

## Erwarteter Impact

- **Varianz:** Die KI kennt alle 6 Techniken und kann gezielt die passende waehlen
- **Kontextsensitivitaet:** "Passt besonders bei"-Hinweise verbinden B-Teil-Wahl mit Mood/Rolle
- **Kreativitaet bewahrt:** "Erzwinge es nicht" und "Variiere" verhindern mechanisches Abarbeiten
- **Qualitaet:** Der B-Teil war der schwachste Punkt im Prompt — jetzt ist er der am besten dokumentierte
