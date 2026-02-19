# Design: Stage01WarmUpAgent — Kombinierte Prompt-Optimierung

**Datum:** 2026-02-19
**Ziel:** Maximale Output-Qualitaet des Stage01WarmUpAgent durch vollstaendigen Kontext, Anti-Halluzinations-Constraints, Tonalitaets-Steuerung (Formality + CustomerMood), persona-aware Dramaturgie und speech_type-gefiltertes Few-Shot.
**Scope:** Nur POS-Speeches. Telefon-Library-Examples werden spaeter erstellt.

---

## Problem-Analyse

Der Agent liefert zu generische, tonalitaetsmaessig schwankende Wirklichkeiten, weil:

1. **6 vorhandene DB-Felder werden verschluckt** — `product.description`, `targetAudience.role`, `targetAudience.age_group`, `targetAudience.description`, `speech_type.label()`, `speech_type.category()` existieren, werden aber nicht an die KI uebergeben.
2. **Kein Anrede-Stil definiert** — die KI schwankt zwischen Du/Sie.
3. **Kein emotionaler Kundenzustand** — die KI weiss nicht, ob der Kunde skeptisch, genervt oder neugierig ist.
4. **Keine Negativ-Constraints** — die KI weiss nicht, was sie NICHT darf. Keine Anti-Halluzinations-Regeln.
5. **Dramaturgie referenziert nicht auf Persona-Daten** — "leichtes Ja -> tieferes Ja" steht da, aber ohne Bezug zu Rolle, Alter, Mood oder Belief-Scope.
6. **Theorie-Block ist zu lang** — die KI braucht das Weltmodell-Konzept, aber kurz und praezise, kein Essay.
7. **Few-Shot-Examples nicht nach speech_type gefiltert** — POS-Scripts bekommen alle Examples, Telefon-Scripts ebenfalls (Bug).

---

## Aenderung 1: `Formality` Enum (NEU)

**Datei:** `app/Enums/Formality.php`

| Case | Value | Label | Prompt-Instruktion |
|------|-------|-------|--------------------|
| `Sie` | `sie` | Sie (formell) | Verwende ausschliesslich die Sie-Form. Sprich den Kunden mit "Sie" und "Ihnen" an. |
| `Du` | `du` | Du (informell) | Verwende ausschliesslich die Du-Form. Sprich den Kunden mit "du" und "dir" an. |

Methoden: `label()`, `promptInstruction()`

---

## Aenderung 2: `CustomerMood` Enum (NEU)

**Datei:** `app/Enums/CustomerMood.php`

| Case | Value | Label | Description | Prompt-Instruktion (Auszug) |
|------|-------|-------|-------------|----------------------------|
| `Skeptisch` | `skeptisch` | Skeptisch | Kunde zweifelt und braucht Beweise | Formuliere vorsichtig, nutze Vermutungsrahmen die Raum lassen. Keine Behauptungen — nur nachfuehlbare Erfahrungen. |
| `Genervt` | `genervt` | Genervt | Kunde ist von Verkaufsversuchen genervt | Sei kurz, respektvoll, zeige Verstaendnis fuer seine Erfahrungen. Keine Floskeln. |
| `Neugierig` | `neugierig` | Neugierig | Kunde ist offen und will mehr erfahren | Offener Ton, Spannung aufbauen, einladende Fragen stellen. |
| `Gleichgueltig` | `gleichgueltig` | Gleichgueltig | Kunde sieht keinen Bedarf | Provokantere Einstiege, Aufmerksamkeit gewinnen, zum Nachdenken anregen. |
| `Ueberfordert` | `ueberfordert` | Ueberfordert | Kunde hat zu viele Angebote/Optionen | Beruhigend, strukturiert, Orientierung und Klarheit geben. |
| `UnterZeitdruck` | `unter-zeitdruck` | Unter Zeitdruck | Kunde hat wenig Zeit | Maximal knapp, sofort auf den Punkt, kein Smalltalk. |
| `Aufgeschlossen` | `aufgeschlossen` | Aufgeschlossen | Kunde ist offen und positiv gestimmt | Warmherzig, partnerschaftlich, gemeinsame Vision aufbauen. |

Methoden: `label()`, `description()`, `promptInstruction()`

Default bei Script-Erstellung: `Skeptisch` (haeufigstes Szenario bei Neukundenakquise).

---

## Aenderung 3: `description()` auf `TargetAudienceRole` Enum

**Datei:** `app/Enums/TargetAudienceRole.php`

| Case | Description |
|------|-------------|
| `Entscheider` | trifft die finale Kaufentscheidung und kontrolliert das Budget |
| `Beeinflusser` | beeinflusst die Kaufentscheidung, hat aber nicht das letzte Wort |
| `Nutzer` | nutzt das Produkt/die Dienstleistung im Alltag, entscheidet aber nicht ueber den Kauf |

---

## Aenderung 4: `categoryLabel()` auf `SpeechType` Enum

**Datei:** `app/Enums/SpeechType.php`

| Category | Label |
|----------|-------|
| `telefon` | Telefon (Ferngespraech, Kunde kann jederzeit auflegen) |
| `pos` | POS (Persoenliches Gespraech vor Ort, direkter Kontakt) |

---

## Aenderung 5: Migrationen + Script Model

### Migration 1: `add_formality_to_scripts_table`
- `formality` string, default `'sie'`

### Migration 2: `add_customer_mood_to_scripts_table`
- `customer_mood` string, default `'skeptisch'`

### Script Model
- `formality` und `customer_mood` zu `$fillable` hinzufuegen
- Casts: `'formality' => Formality::class`, `'customer_mood' => CustomerMood::class`

### ScriptFactory
- `'formality' => Formality::Sie`
- `'customer_mood' => CustomerMood::Skeptisch`

---

## Aenderung 6: `StageAgent::scriptContext()` erweitern

Erweiterung um alle fehlenden Felder. Optionale Felder (description, persona) nur wenn nicht null:

```
- Branche: {industry.name}
- Produkt/Dienstleistung: {product.name}
- Produktbeschreibung: {product.description}           ← NEU (wenn vorhanden)
- Gespraechstyp: {speech_type.label()}                 ← GEAENDERT (war: .value)
- Gespraechskategorie: {speech_type.categoryLabel()}    ← NEU
- Anrede: {formality.label()}                           ← NEU
- Emotionaler Zustand: {customer_mood.label()}          ← NEU
- Zielgruppe: {targetAudience.name}
- Rolle: {role.label()} ({role.description()})          ← NEU
- Altersgruppe: {age_group.label()}                     ← NEU
- Persona-Beschreibung: {targetAudience.description}    ← NEU (wenn vorhanden)

Allgemeine Verkaufer-Vorbehalte:
1. {belief.text}

Branchenspezifische Kundenbedenken ({industry.name}):
1. {belief.text}

Produktspezifische Kundenbedenken ({product.name}):
1. {belief.text}
```

---

## Aenderung 7: Prompt-Rewrite `Stage01WarmUpAgent::instructions()`

### Architektur: Constraints-before-Freedom (8 Bloecke)

#### Block 1 — Rolle + Weltmodell (gekuerzt)
Experte fuer kybernetische Verkaufstechnik, Stufe 1 Aufwaermphase. Das Weltmodell-Konzept (Schnittmenge, Vertrauen/Rapport) wird kurz und praezise erklaert — 3-4 Saetze, damit die KI das Konzept versteht. Keywords bleiben: Weltmodell, Schnittmenge, Vertrauen.

#### Block 2 — VERBOTE (Anti-Halluzinations-Firewall)
- Verwende AUSSCHLIESSLICH die gelieferten Kundenbedenken/Beliefs als Grundlage fuer Teil C
- Erfinde KEINE eigenen Bedenken, Aengste, Branchenfakten oder Produkteigenschaften
- Verwende KEINE konkreten Zahlen, Statistiken oder Fakten die nicht im Kontext stehen
- Jede Wirklichkeit MUSS sich auf mindestens einen der gelieferten Beliefs beziehen
- Anrede-Form NICHT wechseln — strikt {formality} einhalten
- Floskeln sind NICHT pauschal verboten — verwende sie nur wenn sie zum konkreten Kontext und Kundenzustand passen. Vermeide sie wenn sie generisch wirken.
- Bei Unsicherheit allgemeiner formulieren statt etwas Falsches zu behaupten

#### Block 3 — Kontext
Der erweiterte `scriptContext()` String mit allen Feldern.

#### Block 4 — Aufgabe
"Generiere genau {N} unbestreitbare Wirklichkeiten fuer dieses Verkaufsgespraech."

#### Block 5 — Tonalitaet und Gespraechssituation
Drei Steuerungssignale zusammengefuehrt:
1. `formality->promptInstruction()` (Du/Sie)
2. `customerMood->promptInstruction()` (emotionale Ausgangslage)
3. Speech-Category-Tonalitaet (Telefon: kurz/direkt vs. POS: warmherzig/ausfuehrlich)
4. Altersgruppen-Anpassung:
   - 18-39: Moderne, frische Sprache, weniger formell
   - 40-59: Professionell, respektvoll, auf Augenhoehe
   - 60+: Respektvoll, erfahrungsbezogen, wertschaetzend

#### Block 6 — Syntax-Formel A+B+C+D
Bestehende Tabelle + kontextbezogene Regeln:
- Teil C MUSS sich direkt aus einem bereitgestellten Belief ableiten
- Teil A anpassen an Anrede-Stil und Altersgruppe
- Teil B muss zur Rolle der Zielgruppe passen
- Alle verfuegbaren Bausteine (Typ A Startsequenzen, Typ B Wahrnehmungsverben, Typ D Bestaetigungstags) bleiben erhalten

#### Block 7 — Dramaturgie mit Belief-Scope-Mapping
Steigerung referenziert explizit auf Belief-Scopes + Persona:
1. **Leichtes Ja** — ALLGEMEINER Belief, Einstieg passend zu Rolle + Altersgruppe + CustomerMood
2. **Tieferes Ja** — BRANCHENSPEZIFISCHER Belief, Erfahrung passend zur Persona-Beschreibung
3. **Verbindendes Ja** — PRODUKTSPEZIFISCHER Belief, emotionale Bruecke zum Produkt

Bei weniger als 3 Belief-Scopes: frei auf verfuegbare Beliefs verteilen, Steigerungslogik beibehalten.

#### Block 8 — Qualitaetsregeln + Laenge
Bestehende Regeln plus:
- Jede Wirklichkeit einem ANDEREN Belief zuordnen (keine Wiederholungen)
- Sprache passend zur Altersgruppe
- Bei Telefon: kuerzer und direkter als bei POS
- Gesprochenes Deutsch, natuerlich, fliessend
- Ja-Zwang: Jede Frage muss so formuliert sein, dass der Gespraechspartner sie nur mit Ja beantworten kann
- Keine steife Schriftsprache
- Laenge: `{exampleSize->promptInstruction()}`

---

## Aenderung 8: `messages()` speech_type Filter

**Datei:** `app/Ai/Agents/Stage01WarmUpAgent.php`

Die StageLibraryExample-Query filtert nach `speech_type`:
```
->where('speech_type', $this->script->speech_type->value)
```

Da aktuell nur POS-Examples existieren, fallen Nicht-POS-Scripts auf die statischen Fallback-Beispiele zurueck. Telefon-Examples werden spaeter ergaenzt.

---

## Aenderung 9: Frontend — Section 4 erweitern

**Datei:** `resources/views/livewire/scripts/create.blade.php`

Section 4 (Zielgruppe/Persona) erhaelt zwei neue Radio-Groups unter dem Zielgruppe-Select:

1. **Anrede** — `flux:radio.group` mit `variant="segmented"`, 2 Optionen (Sie/Du), Default: Sie
2. **Emotionaler Zustand** — `flux:radio.group` mit `variant="cards"` (wegen Beschreibungen), 7 Optionen, Default: Skeptisch

---

## Aenderung 10: Livewire Create Component

**Datei:** `app/Livewire/Scripts/Create.php`

- Neues Property: `public string $formality = 'sie';`
- Neues Property: `public string $customerMood = 'skeptisch';`
- Validation in `generate()`:
  - `'formality' => ['required', 'string', Rule::enum(Formality::class)]`
  - `'customerMood' => ['required', 'string', Rule::enum(CustomerMood::class)]`
- In `generate()` ans Script Model durchreichen: `'formality'` und `'customer_mood'`

---

## Was NICHT geaendert wird

- `schema()` — Ausgabeformat bleibt (blocks mit block_type, label, content, sort_order)
- `ScriptOrchestratorAgent.php` — keine Aenderung
- `GenerateScriptStage.php` — keine Aenderung
- Keine Telefon-Library-Examples (separates Thema)
- Kein Multi-Pass, kein zweiter Agent

---

## Tests die angepasst/erstellt werden muessen

### Bestehende Tests die brechen

| Test | Grund | Fix |
|------|-------|-----|
| `StageAgentTest:62` | Asserted auf `verkaufsleitfaden-pos` (raw value) | Auf Label `Verkaufsleitfaden POS` aendern |
| `FullFlowTest:34` | Kein `formality`/`customerMood` | Felder hinzufuegen |
| `Stage01WarmUpAgentTest:18` | Theorie-Keywords nach Kuerzung | Keywords pruefen, ggf. anpassen |

### Neue Tests

- `tests/Unit/Enums/FormalityTest.php` — label(), promptInstruction()
- `tests/Unit/Enums/CustomerMoodTest.php` — label(), description(), promptInstruction()
- `tests/Unit/Enums/TargetAudienceRoleTest.php` — description()
- `tests/Unit/Enums/SpeechTypeTest.php` — categoryLabel()
- `tests/Feature/Ai/StageAgentTest.php` — erweiterte Context-Tests (alle neuen Felder)
- `tests/Feature/Ai/Stage01WarmUpAgentTest.php` — Anti-Halluzination, Tonalitaet, Persona-Dramaturgie, Mood, speech_type-Filter
- `tests/Feature/Livewire/Scripts/CreateTest.php` — Formality + CustomerMood Validation + Durchreichung

---

## Erwarteter Impact

- **Anti-Halluzination:** Explizite Verbote VOR dem Kontext verhindern, dass die KI Fakten erfindet. Reichhaltiger Kontext gibt genug Material.
- **Tonalitaet:** Formality + CustomerMood + Altersgruppe + Gespraechskategorie geben der KI 4 Steuerungssignale fuer die Sprache.
- **Abstimmung:** Dramaturgie mappt Belief-Scopes auf emotionale Steigerung — die KI weiss, WELCHER Belief wo hingehoert.
- **Generik eliminiert:** Rolle (Entscheider/Beeinflusser) + Mood (Skeptisch/Genervt/...) erzwingen spezifische Formulierungen.
- **Few-Shot-Qualitaet:** speech_type-Filter stellt sicher, dass nur passende Beispiele verwendet werden.

---

## Dateien-Uebersicht

| Datei | Aenderung |
|-------|-----------|
| `app/Enums/Formality.php` | NEU |
| `app/Enums/CustomerMood.php` | NEU |
| `app/Enums/TargetAudienceRole.php` | EDIT — description() |
| `app/Enums/SpeechType.php` | EDIT — categoryLabel() |
| `database/migrations/..._add_formality_to_scripts.php` | NEU |
| `database/migrations/..._add_customer_mood_to_scripts.php` | NEU |
| `app/Models/Script.php` | EDIT — fillable + casts |
| `database/factories/ScriptFactory.php` | EDIT — defaults |
| `app/Ai/Agents/StageAgent.php` | EDIT — scriptContext() |
| `app/Ai/Agents/Stage01WarmUpAgent.php` | EDIT — instructions() + messages() |
| `app/Livewire/Scripts/Create.php` | EDIT — formality + customerMood |
| `resources/views/livewire/scripts/create.blade.php` | EDIT — 2 neue Radio-Groups |
| `tests/Unit/Enums/FormalityTest.php` | NEU |
| `tests/Unit/Enums/CustomerMoodTest.php` | NEU |
| `tests/Unit/Enums/TargetAudienceRoleTest.php` | NEU |
| `tests/Unit/Enums/SpeechTypeTest.php` | NEU |
| `tests/Feature/Ai/StageAgentTest.php` | EDIT |
| `tests/Feature/Ai/Stage01WarmUpAgentTest.php` | EDIT |
| `tests/Feature/Scripts/FullFlowTest.php` | EDIT |
| `tests/Feature/Livewire/Scripts/CreateTest.php` | NEU oder EDIT |
