# Analyse: Stufe 1 Theorie vs. Implementierung

**Datum:** 25. Februar 2026
**Status:** Analyse abgeschlossen — Entscheidung offen
**Betrifft:** `docs/venditorix-nk-pos-stufe-01-aufwaermphase.md` + Original-Lehre vs. `app/Ai/Agents/`
**Update:** Erweitert um Kapitel 10-12 (Original-Lehre aus dem Venditorix-Trainingsmaterial)

---

## 1. Zusammenfassung

Diese Analyse vergleicht die theoretische Grundlage der Stufe 1 ("Aufwaermphase und Vertrauensaufbau") mit der aktuellen Code-Implementierung in den AI-Agents. Das Ergebnis: Der Code ist der Dokumentation in vielen Bereichen **technisch weit voraus**, hat aber das **psychologische Betriebssystem** — das "Warum" der Technik — nicht in die Prompts uebernommen.

**Kernthese:** Die KI weiss *wie* sie eine Wirklichkeit baut, aber nicht *wozu* sie sie baut. Das koennte der Unterschied sein zwischen "formal korrekt" und "psychologisch wirksam".

---

## 2. Inventar: Was steht in der Dokumentation?

Die Datei `docs/venditorix-nk-pos-stufe-01-aufwaermphase.md` enthaelt folgende Kapitel:

### 2.1 Beschreibung (Kapitel 1)

Die Aufwaermphase hat ein klares Ziel: **Vertrauen aufbauen durch das Sichtbarmachen von Gemeinsamkeiten**. Wirklichkeiten sind "Allgemeinplaetze, denen jeder nur beipflichten kann", verpackt in geschickte Fragen, die auf Aengste, Sehnsuechte und Zweifel abzielen.

Die Taktik: Durch das Ansprechen gemeinsamer Glaubenssaetze zeigt der Verkaeufer, dass sein Werte- und Weltmodell mit dem des Kunden uebereinstimmt. Es entstehen Gemeinsamkeiten. Aehnlichkeiten werden sichtbar. Der Kunde oeffnet sich.

**Zitat aus der Doku:**
> "Baue mit 2 bis 4 unbestreitbaren Wirklichkeiten Vertrauen auf. Binnen weniger Augenblicke stellst du auf diese Weise eine freundschaftliche und angenehme Gespraechsatmosphaere her und erreichst, dass sich dein Gespraechspartner bereits am Beginn deines Verkaufsgespraeches von dir verstanden und ernst genommen fuehlt."

### 2.2 Theoretisches Fundament: Weltmodelle (Kapitel 1b)

Das ist der konzeptionelle Kern, der im Code fehlt:

**Weltmodell-Theorie (1b.1):**
Jeder Mensch hat ein eigenes Weltmodell, bestehend aus:
- Worten und Redewendungen
- Geschichten und Erlebnissen
- Beurteilungen und Auffassungen
- Meinungen und Ueberzeugungen
- Erfahrungen

**Schnittmenge als Vertrauensbasis (1b.2):**
Zwei Weltmodelle (Kunde + Verkaeufer) ueberlappen sich. Die Ueberlappung = Schnittmenge = Gemeinsamkeiten. Je groesser die Schnittmenge, desto mehr Vertrauen.

```
┌──────────────────┐     ┌──────────────────┐
│                  │     │                  │
│   Weltmodell     │     │   Weltmodell     │
│   des Kunden     ├─────┤   des Verkaeufers│
│                  │ GM  │                  │
│                  │     │                  │
└──────────────────┘     └──────────────────┘
                     GM = Gemeinsamkeiten,
                          Schnittmenge,
                          Uebereinstimmungen
```

**Kernprinzip:** Je groesser die Schnittmenge, desto vertrauter erscheint der Verkaeufer — desto weiter oeffnet sich der Kunde.

Die A+B+C+D-Technik zielt darauf ab, diese Schnittmenge gezielt sichtbar zu machen und zu vergroessern.

**Rapport und Spiegelneurone (1b.3):**
- Rapport = vertrauensvolle, von empathischer Aufmerksamkeit getragene Beziehung
- Spiegelneurone ermoeglichen intuitives Nachempfinden von Verhalten, Emotionen und Absichten
- Bei bestehendem Vertrauen: Kunde bewertet den Verkaeufer positiver, oeffnet sich eher, nimmt Gesagtes weniger kritisch auf

### 2.3 Syntax-Formel A+B+C+D (Kapitel 2)

| Teil | Beschreibung | Beispiel |
|------|-------------|---------|
| A | Startsequenz (Vermutungsrahmen) | "Vermutlich", "Moeglicherweise" |
| B | Wahrnehmung / Gefuehl / Taetigkeit | "haben Sie erlebt", "hatten Sie das Gefuehl" |
| C | Volksglaubenssatz / Kundenbedenken | branchenspezifisch |
| D | Bestaetigungstag | "oder?", "nicht wahr?" |

### 2.4 Vollstaendige Bausteinbibliothek (Kapitel 3)

- **Typ A:** 41 Eingangsformulierungen (universell, alle Branchen)
- **Typ B:** 5 Wahrnehmungs-Kategorien (gesehen, erlebt, gehoert, gefuehlt, Gedanken machen)
- **Typ C:** Volksglaubenssaetze — branchenspezifisch, vom User geliefert
- **Typ D:** 4 Bestaetigungsschnipsel (oder?, nicht wahr?, stimmt's?, sehe ich das richtig?)

### 2.5 Ausformulierte Beispiele (Kapitel 4)

34 vollstaendig ausformulierte Beispiele, z.B.:
1. "Vermutlich haben Sie sich an uns gewandt, weil Sie auf der Suche nach einem wirklich guten Angebot sind, oder?"
2. "Unter Umstaenden haben Sie hierzu bereits bei mehreren Anbietern angefragt, oder?"
...bis...
34. "Vielleicht sind Sie bereits gespannt, was wir Ihnen alles zu bieten haben..."

**Stilmerkmale der 34 Beispiele:**
- Natuerlich gesprochenes Deutsch, keine verschachtelten Saetze
- B-Teil nutzt einfache Wahrnehmungsverben ("haben Sie erlebt", "haben Sie gesehen")
- C-Teil ist ein simpler Volksglaubenssatz, KEIN Naturgesetz-Anspruch
- Gesamtton: warmherzig, einladend, partnerschaftlich
- Kein Ebenen-System (Umwelt/Erfahrung/Werte) — alle auf einer Ebene

### 2.6 Workflow (Kapitel 5)

User-Input: Kundenbedenken/Beliefs
KI-Aufgabe: 3 Wirklichkeiten in A+B+C+D generieren
Output: 2-3 unbestreitbare Wirklichkeiten

---

## 3. Inventar: Was steht im Code?

### 3.1 Agent-Architektur

```
ScriptOrchestratorAgent
├── selectBeliefs() — 1 Belief pro Layer (product > industry > general)
├── enrichBeliefsWithReframeLogic() — ReframeLogicAgent pro Belief
├── resolveAgent() → Stage01WarmUpAgent
└── generate() → Structured JSON Output
         │
         ├── Stage01WarmUpAgent (extends StageAgent)
         │     ├── instructions() — Mega-System-Prompt
         │     ├── messages() — Few-Shot-Beispiele
         │     ├── schema() — JSON-Schema fuer Output
         │     └── transformResponse() — Flat-Blocks-Format
         │
         └── QualityEvaluatorAgent (separate Bewertung)
               ├── 9 Bewertungskriterien
               └── 7 FUCHS-REJECT Regeln
```

### 3.2 StageAgent (Abstrakte Basisklasse)

Datei: `app/Ai/Agents/StageAgent.php`

Bietet folgende Prompt-Bausteine:

| Methode | Zweck | Doku-Referenz |
|---------|-------|---------------|
| `scriptContext()` | Branche, Produkt, Zielgruppe, Beliefs mit Dornen | Kapitel 5 Workflow ✅ |
| `cameraRuleInstruction()` | Filmbare Szenen im B-Teil erzwingen | NICHT in Doku 🚀 |
| `abstractionLiftInstruction()` | Dritter-Person-Test fuer C-Teil | NICHT in Doku 🚀 |
| `logicBridgeInstruction()` | Kausale Scharniere (weil/denn/da) B→C | NICHT in Doku 🚀 |
| `antiAkademikFilterInstruction()` | FuchsVokabular-Blacklist | NICHT in Doku 🚀 |
| `moodAmplificationInstruction()` | Harte Formatierungsregeln pro Stimmung | NICHT in Doku 🚀 |
| `intensityInstruction()` | Fuchs-Intensitaet Level 1-5 | NICHT in Doku 🚀 |
| `psychologicalLayerInstruction()` | Ebenen-Kalibrierung (Kuehl→Warm) | NICHT in Doku 🚀 |

**Dornen-Extraktion:** `extractDornen()` nutzt `PsychologicalThornMap::extractCoreKeywords()` um automatisch negative Trigger-Woerter aus Beliefs zu extrahieren. 5 Cluster: GELD, ZEIT, VERTRAUEN, RISIKO, KOMPLEXITAET.

### 3.3 Stage01WarmUpAgent

Datei: `app/Ai/Agents/Stage01WarmUpAgent.php`

**System-Prompt-Aufbau (instructions() Methode):**

Der Prompt ist ~200 Zeilen lang und enthaelt:

1. **Rollendefinition:** "Du bist der Venditorix Strategie-Fuchs"
2. **Anzahl-Pflicht:** Exakt N Wirklichkeiten (= N×4 Bloecke)
3. **Fuchs-Filter:** Dornen-Blacklist, Abstraktions-Lift, Reframe-Kompass
4. **Negativbeispiele:** 3 "SO NICHT" Beispiele
5. **Intensitaets-Instruction:** Level-abhaengige Verdichtung
6. **Mood-Amplification:** Stimmungs-abhaengige Formatierung
7. **Laengen-Vorgaben pro Ebene:** Via SalesTone.rhythmMap()
8. **Kybernetische Kette:** Umwelt→Erfahrung→Werte Dramaturgie
9. **Ebenen-Kalibrierung:** Tonfall-Gefaelle pro Layer
10. **Denkschritt-Pflicht:** 7-Punkte-Reasoning vor Generierung
11. **Gespraechskontext:** Branche, Produkt, Zielgruppe, Beliefs
12. **Formality + Mood + Tone Instructions**
13. **Syntax-Formel A+B+C+D** mit vollstaendiger Tabelle
14. **Kamera-Regel** (eingebettet aus StageAgent)
15. **Abstraktions-Lift** (eingebettet aus StageAgent)
16. **Logik-Bruecke** (eingebettet aus StageAgent)
17. **Anti-Akademik-Filter** (eingebettet aus StageAgent)
18. **Startsequenzen:** Alle 41 (balanced) oder tone-gefilterte Auswahl
19. **B-Teil Zielgruppen-Pflicht:** Mindestens 1 Wirklichkeit mit Bezug
20. **D-Teil Bestaetigungstags:** oder?, nicht wahr?, stimmt's?, sehe ich das richtig?
21. **Kontextuelle Deduktion:** Fallback wenn Beliefs fehlen
22. **Qualitaetsregeln:** Ja-Zwang, natuerliches Deutsch, JSON-Format

**Was NICHT im Prompt steht:**
- Keine Erwaehnung von Weltmodellen oder Schnittmenge
- Keine Erwaehnung von Rapport-Theorie oder Spiegelneuronen
- Keine Erklaerung WARUM die Technik funktioniert
- Kein Hinweis auf "Gedankenlesen" oder "Weltmodell teilen"
- Kein Verweis auf die 34 Originalbeispiele

**Few-Shot-Beispiele (messages() Methode):**

Primaer: `loadLayerAwareExamples()` laedt aus der `StageLibraryExample`-Tabelle
- 1-2 Beispiele pro psychologischer Ebene
- Priorisiert nach speech_type Match
- Fuellt mit ungetaggten Beispielen auf

Fallback: `fallbackFewShots()` — 3 hardcoded Szenarien:
1. IT / Cloud-Infrastruktur (Skeptisch, IT-Leiter)
2. Handwerk / Sanierung (Genervt, Eigenheimbesitzer)
3. Unternehmensberatung (Skeptisch, Geschaeftsfuehrer)

Jedes Szenario hat 3 Wirklichkeiten (Umwelt/Erfahrung/Werte) = 9 Beispiele total.
Zum Vergleich: Die Dokumentation hat 34 Beispiele.

**Schema (schema() Methode):**

Strukturiertes JSON mit:
- `reasoning` (string) — Pflicht-Denkschritt
- `wirklichkeiten[]` — Array mit exakt N Eintraegen
  - `a`, `b`, `c`, `d` — Die vier Teile
  - `belief_reference` — Referenz zum Original-Belief
  - `psychological_layer` — environment/experience/values
  - `is_deduced` — Ob der Belief abgeleitet wurde
  - `dornen_vermieden[]` — Selbstkontrolle der vermiedenen Dornen

### 3.4 ReframeLogicAgent

Datei: `app/Ai/Agents/ReframeLogicAgent.php`

Wird VOR der Wirklichkeiten-Generierung aufgerufen. Generiert pro Belief:
- `belief_kern` — Kern-Schmerz in 1-3 Woertern (EIGENNUTZ, KONTROLLVERLUST, etc.)
- `gegenteil` — Gegenteil als Zustand, nicht als Pitch
- `naturgesetz_prinzip` — Uebergeordnetes Wirtschaftsprinzip
- `suggestion` — Max 30 Woerter als Kompass fuer den C-Teil

3 Few-Shot-Beispiele zeigen die Warum-Kette.

**Nicht in der Doku:** Die Doku erwaehnt kein Reframing. Der C-Teil in der Doku ist ein einfacher "Volksglaubenssatz". Der Code verwandelt ihn in ein "Naturgesetz des Marktes" mit vorgelagerter Reframe-Logik.

### 3.5 QualityEvaluatorAgent

Datei: `app/Ai/Agents/QualityEvaluatorAgent.php`

Blindbewertung mit 9 Kriterien:
1. **ja_zwang** — Kann der Kunde nur "Ja" sagen?
2. **belief_stimmigkeit** — Greift den Kern auf, vermeidet Dornen?
3. **natuerlichkeit** — Fliessendes Deutsch, keine KI-Sprache?
4. **zielgruppen_passung** — Tonalitaet passt zur Altersgruppe/Rolle?
5. **dramaturgie** — Steigerung von Umwelt bis Werte?
6. **formeltreue** — A+B+C+D korrekt mit kausalem Scharnier?
7. **kybernetische_reihenfolge** — Umwelt→Erfahrung→Werte Leiter?
8. **reframe_qualitaet** — Abstraktions-Lift gelungen?
9. **ebenen_kalibrierung** — Tonfall-Gefaelle spuerbar?

7 FUCHS-REJECT Hard-Checks:
1. Dornen-Verletzung
2. Szenario-Verweigerung (keine Kamera-Szene)
3. Angst-Trigger
4. Struktur-Bruch
5. Scharnier-Bruch (fehlendes weil/denn/da)
6. Berater-Sprech
7. Ebenen-Bruch (Temperatur-Gefaelle gebrochen)

**Nicht in der Doku:** Der Evaluator ist eine reine Code-Innovation.

### 3.6 Support-Klassen

| Klasse | Zweck | Doku-Referenz |
|--------|-------|---------------|
| `PsychologicalThornMap` | 5 Cluster negativer Trigger-Woerter | NICHT in Doku |
| `FuchsVokabular` | Berater-Sprech-Blacklist + Alternativen | NICHT in Doku |
| `FuchsIntensitaet` | 5 Stufen psychologischer Verdichtung | NICHT in Doku |
| `EbenenResonanz` | Tonfall-Profile pro Layer (Distanz/Aktiv/Resonanz) | NICHT in Doku |
| `MoodConstraints` | Harte Regeln pro Kundenstimmung | NICHT in Doku |
| `IntensityProfile` | Level-Konfiguration (Nominalisierungen, Schaerfe) | NICHT in Doku |
| `EbenenProfil` | Layer-Konfiguration (Tonfall, Marker) | NICHT in Doku |
| `ThornViolation` | Violation-Reporting fuer Dornen | NICHT in Doku |

### 3.7 Enums die den Prozess steuern

| Enum | Zweck | Einfluss auf Generierung |
|------|-------|--------------------------|
| `ExampleSize` | Kurz/Mittel/Lang | Laengen-Vorgaben fuer A/B/C/D pro Wirklichkeit |
| `CustomerMood` | 7 Stimmungen | maxWordsPerSentence, fillerWordAllowance, focusPart, tonalityDirective |
| `SalesTone` | 4 Tonalitaeten | rhythmMap() bestimmt ExampleSize pro Layer |
| `PsychologicalLayer` | 3 Ebenen | Reihenfolge + Tonfall-Kalibrierung |
| `Formality` | Sie/Du | Anrede-Konsistenz |
| `SpeechType` | 11 Gespraechstypen | Telefon vs. POS Tonalitaet |

---

## 4. Gap-Analyse: Was fehlt im Code?

### Gap 1: Weltmodell-Theorie fehlt im Prompt (SCHWER: 🔴 Hoch)

**Was die Doku sagt:**
Die gesamte Technik basiert auf dem Konzept zweier ueberlappender Weltmodelle. Das Ziel jeder Wirklichkeit ist, die Schnittmenge sichtbar zu machen und zu vergroessern. Der Kunde soll denken: "Dieser Mensch versteht meine Welt."

**Was der Code sagt:**
Nichts. Der System-Prompt beschreibt die A+B+C+D-Formel, die Kamera-Regel, den Abstraktions-Lift — aber nie das uebergeordnete Ziel. Die Rolle ist "Verkaufs-Kybernetik-Experte", nicht "Vertrauensaufbau durch Weltmodell-Spiegelung".

**Konkretes Problem:**
Ohne das Weltmodell-Konzept generiert die KI Wirklichkeiten, die technisch korrekt sind (A+B+C+D stimmt, Dornen vermieden, Ebenen kalibriert), aber moeglicherweise nicht das richtige psychologische Ziel treffen. Eine Wirklichkeit, die den Dritter-Person-Test besteht, ist noch keine, die den Kunden denken laesst: "Der versteht mich."

**Beispiel:**

Technisch korrekt, aber psychologisch leer:
> "Wahrscheinlich kennen Sie das auch, wenn im Autohaus drei Prospekte nebeneinander liegen und die Zahlen in jeder Spalte anders aussehen, weil echte Vergleichbarkeit nur dort entsteht, wo alle Fakten offen auf dem Tisch liegen, oder?"

Psychologisch wirksam (Weltmodell-Spiegel):
> "Wahrscheinlich haben Sie selbst auch schon am Kuechentisch gesessen, abends nach der Arbeit, die drei Angebote nebeneinander gelegt und gedacht: 'Warum macht mir das eigentlich keiner von denen einfach?' — weil echte Klarheit nur dort entsteht, wo jemand die Dinge so ordnet, dass man selbst die Antwort sieht, oder?"

Der Unterschied: Das zweite Beispiel spiegelt das **Erleben** des Kunden (Kuechentisch, abends, nach der Arbeit), nicht nur eine generische Szene. Es macht die Schnittmenge sichtbar.

**Empfehlung:**
Einen "Psychologisches Ziel"-Abschnitt in den System-Prompt einfuegen, der das Weltmodell-Konzept erklaert und als oberste Leitlinie ueber alle Regeln stellt.

### Gap 2: Rapport-/Spiegelneurone-Theorie fehlt (SCHWER: 🟡 Mittel)

**Was die Doku sagt:**
- Rapport = vertrauensvolle Beziehung durch empathische Aufmerksamkeit
- Spiegelneurone = biologische Grundlage fuer Empathie
- Verbale Anpassung (gleiche Woerter, Redewendungen, Geschichten) foerdert Rapport
- Bei Rapport: Kunde bewertet Verkaeufer positiver, oeffnet sich, nimmt weniger kritisch auf

**Was der Code sagt:**
Das Wort "Rapport" taucht einmal im Stage01WarmUpAgent auf (Zeile 83: "massiv Vertrauen (Rapport) aufbauen"), wird aber nicht erklaert. Spiegelneurone werden nicht erwaehnt.

**Konkretes Problem:**
Die KI weiss nicht, dass sie **sprachliche Spiegelung** betreiben soll. Die Doku sagt: Nutze die gleichen Woerter, Redewendungen und Geschichten wie der Kunde. Der Code sagt: Vermeide bestimmte Woerter (Dornen), nutze Nominalisierungen, halte die Kamera-Regel ein.

Das sind gegenlaeufige Anweisungen: Die Doku will sprachliche Naehestellung, der Code will sprachliche Abstraktion.

**Moegliche Loesung:**
Der B-Teil koennte explizit als "Spiegelungs-Zone" definiert werden — hier soll die Sprache des Kunden-Weltmodells gespiegelt werden (konkret, alltagsnah, emotional). Der C-Teil bleibt die "Lift-Zone" (abstrakt, naturgesetzlich). So wuerden beide Prinzipien koexistieren.

### Gap 3: "Gedankenlesen"-Framing fehlt (SCHWER: 🔴 Hoch)

**Was die Doku sagt:**
Die Technik ist explizites "Gedankenlesen": Der Verkaeufer zeigt, dass er die Gedanken, Aengste und Sehnsuechte des Kunden kennt. Dadurch entsteht das Gefuehl: "Der liest meine Gedanken!" → sofortiges Vertrauen.

**Zitat aus der Doku:**
> "Da diese Fragen stets auf die gemeinsame Schnittmenge im Hinblick auf etwa bestehende Aengste, Sehnsuechte und Zweifel abzielen, fuehlt sich der Kunde weniger oder ueberhaupt nicht uebergangen, sondern spuert, dass ihn der Verkaeufer ernst nimmt."

**Was der Code sagt:**
Der Code beschreibt die Wirklichkeiten als "unbestreitbare Wirklichkeiten, die ein unweigerliches Ja erzwingen". Das ist die mechanische Sicht (Ja-Zwang), nicht die psychologische (Weltmodell-Spiegelung).

**Der Unterschied:**
- "Ja-Zwang" optimiert auf: "Der Satz ist so allgemein, dass niemand Nein sagen kann"
- "Gedankenlesen" optimiert auf: "Der Satz trifft den Kunden so praezise, dass er denkt: Woher weiss der das?"

Beides fuehrt zu einem "Ja", aber aus voellig unterschiedlichen Gruenden. Das erste ist ein passive Zustimmung ("Stimmt wohl"), das zweite ist ein aktives Erkennen ("Genau SO ist es bei mir!").

**Empfehlung:**
Im Reasoning-Pflichtschritt einen "Gedankenlesen-Check" einfuegen:
"Wuerde der Kunde bei dieser Wirklichkeit denken: 'Woher weiss der das ueber mich?' — oder wuerde er nur hoeflich nicken?"

### Gap 4: 34 Beispiele nicht als Few-Shots genutzt (SCHWER: 🟡 Mittel)

**Status quo:**
- Doku: 34 ausformulierte Beispiele in natuerlichem Deutsch
- Code: 9 Few-Shot-Beispiele (3 Szenarien × 3 Wirklichkeiten) + StageLibraryExample-Tabelle
- Die 34 Doku-Beispiele sind NICHT in der StageLibraryExample-Tabelle
- Die 34 Beispiele folgen dem alten, einfacheren Stil (ohne Kamera-Regel, ohne Ebenen)

**Problem:**
Die 34 Beispiele zeigen etwas, das die 9 Code-Beispiele nicht zeigen: **Breite und Natuerlichkeit**. Sie variieren stark in Laenge, Tonfall und Einstieg. Die 9 Code-Beispiele folgen dagegen einem recht einheitlichen Muster (alle haben Kamera-Szene + kausales Scharnier + Naturgesetz).

**Frage:**
Sollen die 34 Beispiele in die StageLibraryExample-Tabelle migriert werden? Sie muessten dann auf das neue Format (mit psychological_layer, block_a/b/c/d) angepasst werden. Das waere Arbeit, aber es wuerde die Beispiel-Basis verbreitern.

**Alternative:**
Die 34 Beispiele als "Stil-Referenz" in den System-Prompt einfuegen — nicht als Few-Shots, sondern als: "So klingt natuerliches Deutsch in einem Verkaufsgespraech. Orientiere dich an diesem Tonfall."

### Gap 5: Multi-Stage-Einsetzbarkeit nicht vorgesehen (SCHWER: 🟢 Niedrig)

**Was die Doku sagt:**
> "Allerdings kann man diese Gespraechsmethode zu jeder Zeit des Verkaufsgespraeches einsetzen."

**Was der Code sagt:**
Die Technik ist fest an Stage 1 gebunden. Es gibt keinen Mechanismus, Wirklichkeiten als Vertrauens-Booster in spaeteren Stufen zu generieren.

**Bewertung:**
Das ist eine bewusste Architektur-Entscheidung, kein Versehen. Die anderen 11 Stufen haben eigene Techniken. Koennte spaeter relevant werden, ist aber kein akuter Mangel.

---

## 5. Umgekehrte Gap-Analyse: Was hat der Code, das die Doku nicht hat?

Die Doku beschreibt die Grundlage. Der Code baut darauf auf mit erheblichen Erweiterungen:

### 5.1 Kamera-Regel (Code-Innovation)

**Doku:** B = "Wahrnehmung/Gefuehl/Taetigkeit" — einfache Verben: gesehen, erlebt, gehoert, gefuehlt.
**Code:** B = Filmbare Szene mit mindestens 2 von 3: Ort + Handlung + Gegenstand. Abstrakte Verben (bemerken, spueren, fuehlen) sind VERBOTEN.

**Bewertung:** Massive Aufwertung. Die Doku erlaubt "Haben Sie das Gefuehl, dass..." — der Code erzwingt stattdessen: "Sitzen Sie im Autohaus, drei Angebote auf dem Tisch vor sich..."

### 5.2 Abstraktions-Lift mit Dritter-Person-Test (Code-Innovation)

**Doku:** C = "Volksglaubenssatz, den praktisch jeder unterschreiben kann"
**Code:** C = "Naturgesetz des Marktes" — muss den Dritter-Person-Test bestehen: "Wuerde ein Taxifahrer, eine Lehrerin, ein Rentner diesem Satz zustimmen?"

**Bewertung:** Praezisere Definition. Die Doku ist vage ("Volksglaubenssatz"), der Code gibt eine klare Pruefmethode.

### 5.3 Logik-Bruecke B→C (Code-Innovation)

**Doku:** B und C sind getrennte Teile ohne explizite Verbindung.
**Code:** B und C muessen durch kausale Scharniere (weil/denn/da) verbunden sein. B zeigt den Mangel, C liefert das Gesetz.

**Bewertung:** Fundamentale Verbesserung. Ohne Logik-Bruecke sind B und C lose Saetze. Mit Bruecke entsteht eine "Beweis→Urteil" Kette, die das Gehirn als logische Schlussfolgerung empfaengt.

### 5.4 Psychologische 3-Ebenen-Architektur (Code-Innovation)

**Doku:** Alle Wirklichkeiten sind gleichwertig, keine Ebenen-Unterscheidung.
**Code:** 3 Ebenen mit klarer Hierarchie und Tonfall-Gefaelle:
- Umwelt (Block 1): Kuehl, distanziert, Marktfakten → "Leichtes Ja"
- Erfahrung (Block 2): Pragmatisch, aktiv, Macher → "Tieferes Ja"
- Werte (Block 3): Warm, resonant, Nominalisierungen → "Verbindendes Ja"

**Bewertung:** Dramaturgische Tiefe, die in der Doku fehlt. Die Doku hat nur ein flaches "2-4 Wirklichkeiten". Der Code erzeugt ein Crescendo.

### 5.5 ReframeLogicAgent (Code-Innovation)

**Doku:** C-Teil ist ein Volksglaubenssatz. Kein Reframing erwaehnt.
**Code:** Eigener Agent generiert VOR der Wirklichkeiten-Generierung eine Warum-Kette:
belief_kern → gegenteil → naturgesetz_prinzip → suggestion

**Bewertung:** Erhebliche Aufwertung. Der C-Teil bekommt eine psychologische Tiefe, die die Doku nicht vorsieht.

### 5.6 Dornen-Blacklist mit PsychologicalThornMap (Code-Innovation)

**Doku:** Erwaehnt Beliefs, aber keine explizite Vermeidungsregel.
**Code:** Automatische Extraktion negativer Trigger-Woerter aus 5 Clustern (GELD, ZEIT, VERTRAUEN, RISIKO, KOMPLEXITAET). Diese Woerter sind im B- und C-Teil VERBOTEN.

**Bewertung:** Kritische Sicherheitsmassnahme. Ohne Dornen-Blacklist wuerde die KI "Provision" und "teuer" im C-Teil wiederholen — was den Kunden triggert statt beruhigt.

### 5.7 Mood-Amplification mit harten Constraints (Code-Innovation)

**Doku:** Keine Stimmungs-Anpassung erwaehnt.
**Code:** 7 Stimmungen mit harten Formatierungsregeln:
- Skeptisch → max 12 Woerter/Satz, 10% Filler, Fokus C, BEWEISFUEHRER
- Genervt → max 8 Woerter, 0% Filler, Fokus C, FEUERLOESCHER
- Neugierig → max 15 Woerter, 50% Filler, Fokus B, VISIONAER
- Gleichgueltig → max 10 Woerter, 10% Filler, Fokus B, WECKER
- Ueberfordert → max 10 Woerter, 20% Filler, Fokus A, BERGFUEHRER
- UnterZeitdruck → max 7 Woerter, 0% Filler, Fokus C, SPRINTER
- Aufgeschlossen → max 20 Woerter, 70% Filler, Fokus B, BEZIEHUNGSBAUER

**Bewertung:** Enorme Flexibilitaet. Die Doku hat einen einheitlichen Stil fuer alle Situationen.

### 5.8 QualityEvaluatorAgent (Code-Innovation)

**Doku:** Keine Qualitaetssicherung beschrieben.
**Code:** Blinde Bewertung mit 9 Kriterien + 7 FUCHS-REJECT Regeln + Resonanz-Zertifizierung.

**Bewertung:** Systematische Qualitaetssicherung, die die Doku nicht kennt.

### 5.9 Sales Tone mit RhythmMap (Code-Innovation)

**Doku:** Keine Tonalitaets-Steuerung.
**Code:** 4 Tonalitaeten (Balanced, Analytical, Direct, Empathetic) mit je eigener Auswahl an Startsequenzen und automatischer Laengen-Steuerung pro Ebene.

### 5.10 Anti-Akademik-Filter / FuchsVokabular (Code-Innovation)

**Doku:** Keine Sprachstil-Regeln.
**Code:** 16+ verbotene Berater-Woerter + Fuchs-Alternativen + Stammtisch-Formel + 12-Jaehrigen-Test.

---

## 6. Kernfrage: Theorie-Praxis-Spannung

Die zentrale Spannung laesst sich so zusammenfassen:

```
DOKU:  Psychologisches ZIEL (Weltmodell, Schnittmenge, Rapport)
       → Einfache MITTEL (A+B+C+D, Volksglaubenssaetze)
       → Natuerlicher STIL (34 warmherzige Beispiele)

CODE:  Technisches SYSTEM (Kamera-Regel, Dornen, Ebenen, Intensitaet)
       → Komplexe MITTEL (Reframe, Logik-Bruecke, Mood-Constraints)
       → Kontrollierter STIL (9 strukturierte Few-Shots)

FEHLEND: Die Verbindung von ZIEL zu SYSTEM
         "WARUM machen wir das?" → "WIE machen wir das?"
```

### 6.1 Was das bedeutet

Die KI bekommt:
- ✅ Detaillierte Anweisungen WIE sie Wirklichkeiten bauen soll
- ✅ Strenge Qualitaetskontrollen
- ✅ Negative und positive Beispiele
- ❌ Keine Erklaerung WARUM die Technik funktioniert
- ❌ Keine Beschreibung des psychologischen Ziels
- ❌ Keinen "Gedankenlesen"-Kompass fuer Entscheidungen

### 6.2 Praktische Auswirkung

Wenn die KI zwischen zwei formal korrekten Varianten waehlen muss, hat sie keinen Kompass:

**Variante A** (technisch korrekt, psychologisch leer):
> "Wahrscheinlich kennen Sie das auch, wenn Prospekte mit unterschiedlichen Zahlen auf dem Tisch liegen, weil echte Vergleichbarkeit nur dort entsteht, wo alle Fakten offen liegen, oder?"

**Variante B** (technisch korrekt UND psychologisch wirksam):
> "Wahrscheinlich haben Sie auch schon mal abends am Kuechentisch gesessen, die drei Angebote nebeneinander gelegt, und sich gefragt: Warum macht mir das eigentlich keiner einfach? — weil echte Klarheit nur dort entsteht, wo jemand die Dinge so ordnet, dass man selbst die Antwort sieht, oder?"

Beide bestehen alle Pruefungen. Aber nur B spiegelt das Kunden-Weltmodell. Ohne das Weltmodell-Konzept im Prompt hat die KI keinen Grund, B gegenueber A zu bevorzugen.

---

## 7. Moegliche Massnahmen

### Option A: Psychologisches Fundament in den System-Prompt integrieren

**Aufwand:** Gering (Prompt-Erweiterung ~50-80 Zeilen)
**Wirkung:** Hoch
**Risiko:** Prompt wird laenger → Token-Kosten steigen

Konkret: Einen neuen Abschnitt "## Psychologisches Ziel" am ANFANG des System-Prompts einfuegen, der erklaert:
1. Weltmodell-Konzept (Schnittmenge vergroessern)
2. Gedankenlesen-Effekt (Kunde soll denken: "Woher weiss der das?")
3. Rapport-Ziel (Vertrauen durch sprachliche Spiegelung)

Plus einen "Gedankenlesen-Check" im Reasoning-Pflichtschritt.

### Option B: Doku-Beispiele in StageLibraryExample migrieren

**Aufwand:** Mittel (34 Beispiele auf neues Format anpassen)
**Wirkung:** Mittel
**Risiko:** Stilbruch zwischen alten (einfach) und neuen (komplex) Beispielen

Die 34 Beispiele muessten:
1. In A+B+C+D zerlegt werden
2. Eine psychological_layer-Zuordnung bekommen
3. An die Kamera-Regel angepasst werden (B-Teil muss filmbar sein)

### Option C: Doku-Stil als Ton-Referenz einfuegen

**Aufwand:** Gering
**Wirkung:** Gering bis Mittel
**Risiko:** Minimal

5-10 der besten Doku-Beispiele als "Stil-Referenz" in den Prompt einfuegen:
"So klingt natuerliches Deutsch in einem Verkaufsgespraech. Dieser Tonfall ist dein Massstab."

### Option D: Kombination A + C (Empfehlung)

**Aufwand:** Gering bis Mittel
**Wirkung:** Hoch
**Risiko:** Token-Kosten-Anstieg (geschaetzt +500-800 Tokens im System-Prompt)

1. Psychologisches Fundament als Abschnitt im Prompt (Option A)
2. 5-10 Stil-Beispiele als Natuerlichkeits-Anker (Option C)
3. "Gedankenlesen-Check" im Reasoning-Pflichtschritt

---

## 8. Automobil-Szenario (id=3): Konkrete Auswirkung der Gaps

Um die Gaps greifbar zu machen, hier das Automobil-Szenario als Testfall:

### Szenario-Daten

| Parameter | Wert |
|---|---|
| Name | Automobil — Skeptischer Privatkunde |
| Branche | Automobil |
| Produkt | Neuwagen |
| Zielgruppe | Privatkunde (Sie) |
| Stimmung | Skeptisch → BEWEISFUEHRER |
| Tonalitaet | Balanced (Faehrtenleser) |
| Gespraechsart | VerkaufsleitfadenPos (vor Ort) |
| Beispielanzahl | 3 |

### Beliefs (aus der Datenbank)

| # | Ebene | Belief | Scope |
|---|---|---|---|
| 1 | 🌍 Environment | "Die uebertreiben immer bei ihren Versprechen" | general |
| 2 | 🛠️ Experience | "Autohaendler empfehlen immer das Modell, das ihnen die meiste Marge bringt" | industry (Automobil) |
| 3 | ❤️ Values | "Die Sonderausstattung zahlt man teuer, aber beim Wiederverkauf ist sie fast nichts wert" | product (Neuwagen) |

### RhythmMap (Balanced Tone)

| Belief | Ebene | Effektive Groesse |
|---|---|---|
| #1 | Environment | Mittel (2-3 Saetze) |
| #2 | Experience | Kurz (1 Satz) |
| #3 | Values | Lang (3-5 Saetze) |

### Mood-Constraints (Skeptisch)

- Max 12 Woerter/Satz
- 10% Filler-Toleranz
- Fokus auf C-Teil
- Tonalitaet: DER BEWEISFUEHRER — objektiv, distanziert, hohe Truism-Dichte, nur Naturgesetze

### Was die KI aktuell generieren WUERDE (ohne Weltmodell-Theorie)

Die KI wuerde formal korrekte Wirklichkeiten erzeugen:
- Kamera-Szenen im B-Teil (Autohaus, Prospekte, Bildschirm)
- Naturgesetze im C-Teil (Transparenz, Vergleichbarkeit, Nutzen)
- Kausale Scharniere (weil, denn, da)
- Dornen vermieden (uebertreiben, Versprechen, Marge, teuer, Wiederverkauf)

### Was die KI generieren KOENNTE (mit Weltmodell-Theorie)

Mit dem Wissen, dass sie das Kunden-Weltmodell spiegeln soll:
- B-Teil spiegelt die PERSOENLICHE Erfahrung des Privatkunden (Kuechentisch, Abend, Partner)
- C-Teil ist nicht nur ein Truism, sondern ein "Ich-verstehe-deine-Welt"-Signal
- Der Kunde denkt: "Genau SO war das bei mir!" statt nur "Stimmt wohl"

### Beispiel-Vergleich fuer Belief #2 (Experience/Kurz)

**Aktuell (formal korrekt):**
> "Vermutlich kennen Sie das auch, wenn im Autohaus drei Angebote nebeneinander liegen und jedes Mal ein anderes Modell markiert ist, weil echte Vergleichbarkeit nur dort entsteht, wo alle Optionen gleichberechtigt nebeneinander stehen, oder?"

**Mit Weltmodell-Spiegelung (psychologisch wirksam):**
> "Vermutlich haben Sie selbst schon einmal im Autohaus gestanden, der Verkaeufer zeigt auf das grosse Modell, und Sie denken sich: 'Ob das jetzt wirklich fuer mich das Richtige ist?' — weil klare Entscheidungen nur dort entstehen, wo man die Wahl wirklich selbst trifft, oder?"

Der Unterschied: Das zweite Beispiel versetzt den Kunden in SEINE Szene (er steht, er denkt, er zweifelt). Das erste beschreibt eine generische Szene (Angebote liegen).

---

## 9. Fazit

### Was hervorragend funktioniert

Die Code-Implementierung ist ein **technisch ausgereiftes System** mit:
- Robuster A+B+C+D-Generierung
- Mehrstufiger Qualitaetssicherung
- Flexibler Steuerung durch Enums (Mood, Tone, Size, Layer)
- Dornen-Vermeidung und Anti-Akademik-Filter
- Psychologischer Ebenen-Architektur

### Was fehlt

Das **psychologische Fundament** aus der Dokumentation:
1. 🔴 Weltmodell-Theorie (WARUM die Technik wirkt)
2. 🔴 Gedankenlesen-Framing (WAS die KI beim Kunden ausloesen soll)
3. 🟡 Rapport/Spiegelung als bewusstes Ziel
4. 🟡 Stilbreite aus den 34 Original-Beispielen

### Empfohlene naechste Schritte

1. **Entscheidung:** Soll das psychologische Fundament in den Prompt integriert werden?
2. **Falls ja:** Option D (Psychologisches Fundament + Stil-Referenz) implementieren
3. **Benchmark:** Generierungen mit und ohne Weltmodell-Theorie vergleichen
4. **Iteration:** Evaluator-Kriterien um "Weltmodell-Spiegelung" erweitern

---

## Anhang: Datei-Referenzen

| Datei | Relevanz |
|---|---|
| `docs/venditorix-nk-pos-stufe-01-aufwaermphase.md` | Theoretische Grundlage |
| `app/Ai/Agents/StageAgent.php` | Abstrakte Basis mit Prompt-Bausteinen |
| `app/Ai/Agents/Stage01WarmUpAgent.php` | Haupt-Generator fuer Stufe 1 |
| `app/Ai/Agents/ScriptOrchestratorAgent.php` | Orchestrierung und Belief-Selektion |
| `app/Ai/Agents/ReframeLogicAgent.php` | Reframe-Logik-Generator |
| `app/Ai/Agents/QualityEvaluatorAgent.php` | Qualitaetsbewertung |
| `app/Support/PsychologicalThornMap.php` | Dornen-Extraktion und Validierung |
| `app/Support/FuchsVokabular.php` | Anti-Akademik Blacklist |
| `app/Support/FuchsIntensitaet.php` | 5 Intensitaets-Stufen |
| `app/Support/EbenenResonanz.php` | Tonfall-Profile pro Layer |
| `app/Enums/ExampleSize.php` | Kurz/Mittel/Lang mit Laengen-Vorgaben |
| `app/Enums/CustomerMood.php` | 7 Stimmungen mit Constraints |
| `app/Enums/SalesTone.php` | 4 Tonalitaeten mit RhythmMap |
| `app/Enums/PsychologicalLayer.php` | 3 Ebenen (Environment/Experience/Values) |
| `database/seeders/BenchmarkScenarioSeeder.php` | 5 Standard-Szenarien inkl. Automobil |
| `database/seeders/BeliefSeeder.php` | Beliefs pro Branche/Produkt/Layer |

---

## 10. Die Original-Lehre: Was das Trainingsmaterial offenbart

Die bisherige Analyse (Kapitel 1-9) basierte auf der technischen Doku (`docs/venditorix-nk-pos-stufe-01-aufwaermphase.md`) und dem Code. Dieses Kapitel fuegt eine dritte Quelle hinzu: **das Venditorix-Original-Trainingsmaterial** — der eigentliche Lehrstoff, aus dem die gesamte Methode stammt. Dieses Material offenbart fundamentale Prinzipien, die weder in der technischen Doku noch im Code auftauchen.

### 10.1 "Betriebstemperatur" — Die Grundmetapher

**Original-Lehre:**
> "Die am Verkaufsgespraech teilnehmenden Personen muessen sozusagen erst einmal auf 'Betriebstemperatur' gebracht werden, bevor wir mit dem eigentlichen Verkaufen beginnen koennen."

**Im Code:** Nicht vorhanden. Der Code nennt die Stufe "WarmUp", aber die Metapher — dass Menschen wie Motoren eine Aufwaermphase brauchen, bevor sie funktionieren — fehlt. Die KI weiss nicht, dass sie eine **Temperatur erhoehen** soll, nicht eine Checkliste abhaken.

**Warum das wichtig ist:** Die Betriebstemperatur-Metapher erklaert, warum es MEHRERE Wirklichkeiten braucht (nicht nur eine) und warum sie ESKALIEREN muessen (von kuehl zu warm). Das ist zwar im Code als "kybernetische Kette" implementiert (Umwelt→Erfahrung→Werte), aber der CODE erklaert es technisch (3 Ebenen mit unterschiedlichem Tonfall), waehrend das TRAININGSMATERIAL es emotional erklaert (den Menschen aufwaermen).

### 10.2 "Gedankenlesen" — Die zentrale Technik

**Original-Lehre:**
> "Die Technik, mit der ich bei meinen Gespraechspartner in jeder beliebigen Situation das notwendige Vertrauen aufbaue ist das so genannte 'Gedankenlesen'. Hier handelt es sich um eine Technik, mit der ich ganz bestimmte Fragen, die so genannten 'unbestreitbaren Wirklichkeiten' bilde, die mein Gegenueber mit einem gedachten oder gesprochenen 'Ja' beantworten muss."

> "Bau vor jedem deiner Verkaufsgespraeche so viel Vertrauen wie moeglich auf, damit sich dein Gegenueber ernst genommen und verstanden fuehlt. Am besten kannst du das, indem du sozusagen 'seine Gedanken liest'."

**Im Code:** Das Wort "Gedankenlesen" taucht NIE auf. Der Code spricht von "unbestreitbaren Wirklichkeiten, die ein unweigerliches Ja erzwingen" — eine mechanische Beschreibung. Die Original-Lehre sagt: Es geht nicht um Zwang, es geht um **das Gefuehl, verstanden zu werden**.

**Fundamentaler Unterschied:**

| Aspekt | Code-Framing | Original-Lehre |
|--------|-------------|----------------|
| Ziel | "Ja erzwingen" | "Gedanken lesen" |
| Mechanismus | Truism so allgemein, dass Nein unmoeglich | Erleben so praezise spiegeln, dass Ja automatisch kommt |
| Kundenreaktion | "Stimmt wohl" (passiv) | "Woher weiss der das?!" (aktiv) |
| Optimierung auf | Unwiderspruchsfaehigkeit | Treffgenauigkeit |

Das ist der **gravierendste Gap** in der gesamten Analyse. Der Code optimiert auf das falsche Ziel.

### 10.3 "Kein Produkt verkauft sich von selbst" — Vertrauen als Vorbedingung

**Original-Lehre:**
> "Die Bedeutung von Vertrauen darfst du niemals unterschaetzen. Es ist vollkommen egal, wie schlau du bist, wie gut dein Produkt ist, wie unschlagbar dein Preis, du bist immer, immer, immer darauf angewiesen, dass dir dein Gegenueber ausreichendes Vertrauen entgegenbringt, weil er ohne dieses Vertrauen unter keinerlei Umstaenden bei dir kaufen wird."

**Im Code:** Vertrauen wird als Nebeneffekt behandelt, nicht als das PRIMAERE Ziel. Der Code optimiert auf "Qualitaet der Wirklichkeiten" (formal korrekt, Dornen vermieden, Ebenen kalibriert). Aber die Original-Lehre sagt: Es geht EINZIG um Vertrauen. Alles andere ist Mittel zum Zweck.

**Implikation fuer die Prompt-Gestaltung:** Der allererste Satz im System-Prompt sollte nicht "Du bist ein Experte fuer Verkaufs-Kybernetik" sein, sondern: "Dein einziges Ziel ist es, Vertrauen aufzubauen. Alles andere ist Werkzeug."

### 10.4 "Vermutungsrahmen" — Warum Vermutung, nicht Behauptung

**Original-Lehre:**
> "Wenn du deine Fragen allgemein haeltst, so dass sie keinen Widerspruch erzeugen, sondern mit einem gesprochenen oder gedachten 'Ja' vom Gegenueber beantwortet werden muessen, dann steigerst du die Glaubwuerdigkeit deiner Person und dessen, was du sagst, auf eine 'magische' Weise."

> "Aus diesem Grund halte ich diese Fragen sehr allgemein und stelle sie stets im Raum der Vermutung."

**Im Code:** Die Startsequenzen (Typ A) sind im Prompt als Liste vorhanden ("Vermutlich", "Moeglicherweise", etc.), aber die Original-Lehre erklaert WARUM es Vermutungen sein muessen:
1. Vermutungen erzeugen KEINEN Widerspruch
2. Sie laden zum Mitdenken ein statt zu fordern
3. Sie positionieren den Verkaeufer als "Vermuter", nicht als "Besserwisser"
4. Der Kunde fuehlt sich eingeladen, nicht ueberrumpelt

**Im Code fehlt:** Die Erklaerung, dass der Vermutungsrahmen ein psychologischer Schutzmechanismus ist. Die KI koennte gelegentlich Formulierungen generieren, die zu assertiv sind ("Sie wissen sicherlich..." statt "Vermutlich haben Sie auch..."), weil sie den GRUND fuer den Vermutungsrahmen nicht kennt.

### 10.5 Kumulative Ja-Wirkung — Jedes Ja verstaerkt das naechste

**Original-Lehre:**
> "Unbestreitbare Wirklichkeiten verringern den Widerstand, weil sie ein Gefuehl der Uebereinstimmung und des Verstaendnisses erzeugen. Mit jeder weiteren unbestreitbaren Wirklichkeit und dem so entlockten 'Ja' deines Gespraechspartners wachsen Uebereinstimmung und Verstaendnis fuereinander."

**Im Code:** Jede Wirklichkeit wird als eigenstaendige Einheit generiert. Der Code kennt die 3-Ebenen-Kette (Umwelt→Erfahrung→Werte), aber nicht das Prinzip der **kumulativen Wirkung**: Jedes "Ja" oeffnet die Tuer fuer das naechste "Ja" ein Stueck weiter.

**Was das im Prompt aendern wuerde:** Die KI muesste wissen:
- Wirklichkeit 1 oeffnet die Tuer einen Spalt → deshalb EINFACH und UNVERBINDLICH
- Wirklichkeit 2 drueckt die Tuer weiter auf → deshalb PERSOENLICHER
- Wirklichkeit 3 oeffnet die Tuer ganz → deshalb VERBINDEND und EMOTIONAL

Das ist zwar implizit in der Ebenen-Kalibrierung enthalten (kuehl→warm), aber die BEGRUENDUNG fehlt: Es ist nicht "kuehl, weil Umwelt-Ebene", sondern "kuehl, weil die Tuer erst einen Spalt offen ist und zu viel Naehe sie wieder zuschlagen wuerde".

### 10.6 "Quelle aller Wirklichkeiten" — Empathie statt Belief-Analyse

**Original-Lehre:**
> "Woher soll ich wissen, was mein Kunde fuehlt oder in diesem Augenblick denkt oder welche Erfahrungen er in seinem Leben gemacht hat? Ganz einfach: Grundsaetzlich kannst du aus allen Fakten unbestreitbare Wirklichkeiten in Form von Fragen bilden, die keinen Widerspruch erzeugen."

> "Ich weiss, vermutlich kennst du dich in dieser Branche ueberhaupt nicht aus, doch das macht nichts, weil du naemlich, wenn du genau in dich hinein hoerst und an die Zeit zurueckdenkst, in der du selbst einmal auf der Suche gewesen bist, dann entdeckst du eine ganze Menge Gemeinsamkeiten mit dem Kunden."

**Im Code:** Die KI startet mit abstrakten Beliefs ("Der Listenpreis ist nie der echte Preis"). Das sind STATEMENTS, keine ERLEBNISSE. Die Original-Lehre sagt das Gegenteil: Beginne nicht mit dem Statement, beginne mit dem ERLEBNIS.

**Der fundamentale Methodenunterschied:**

```
CODE-METHODE (Top-Down):
  Abstract Belief → ReframeLogic → Naturgesetz → A+B+C+D

  "Der Listenpreis ist nie der echte Preis"
  → belief_kern: INTRANSPARENZ
  → naturgesetz: "Echte Transparenz entsteht..."
  → Generiere Wirklichkeit

ORIGINAL-METHODE (Bottom-Up):
  Eigene Erfahrung → Gemeinsamkeiten finden → Wirklichkeit bilden

  "Stell dir vor, du stehst im Autohaus, der Verkaeufer
   nennt einen Preis, und du denkst sofort: 'Das ist doch
   nicht der echte Preis, oder?' — genau DAS fuehlt der Kunde"
  → Formuliere diese gemeinsame Erfahrung als Frage
```

Die Code-Methode ist analytisch (Belief → Reframe → Naturgesetz). Die Original-Methode ist empathisch (Erlebnis → Gemeinsamkeit → Frage).

**Gap-Bewertung: 🔴🔴 KRITISCH**
Das ist moeglicherweise der wichtigste Gap ueberhaupt. Die Code-Methode erzeugt "kluge" Wirklichkeiten. Die Original-Methode erzeugt "fuhlbare" Wirklichkeiten.

### 10.7 "10 Gemeinsamkeiten"-Methode — Der fehlende Denkschritt

**Original-Lehre (Partnervermittlung-Uebung):**
Bevor Wirklichkeiten formuliert werden, werden erst **10 Gemeinsamkeiten** gesammelt:
1. Partneragenturen gibt es wie Sand am Meer.
2. Viele machen grossartige Versprechen.
3. Jeder ist auf der Suche nach dem "Wunschpartner".
4. Manche Vermittler arbeiten nicht serioes.
5. In seiner Ungeduld ist man ein leichtes Opfer.
6. Man moechte endlich nicht mehr allein sein.
7. Sieht man andere Liebespaare, wird man traurig.
8. Man hat bereits Partner kennengelernt, die enttaeuschten.
9. Man glaubt nicht mehr daran, jemanden zu finden.
10. Singles tun sich schwer, Freiheiten aufzugeben.

Dann werden DARAUS die Wirklichkeiten geformt. Die Gemeinsamkeiten sind die QUELLE, die Beliefs sind nur ein AUSSCHNITT davon.

**Im Code:** Der Reasoning-Pflichtschritt hat 7 Punkte:
1. Dornen-Blacklist identifizieren
2. Reframe-Logik als Naturgesetz formulieren
3. Kamera-Szene planen
4. Ja-Zwang-Check
5. Bruecken-Logik dokumentieren
6. Ebenen-Kalibrierung pruefen
7. Warum-Kette ausfuellen

**Was fehlt:** Ein Schritt 0: "Liste 5-10 universelle Gemeinsamkeiten auf, die DU mit dem Kunden teilst. Was wuerdest DU fuehlen, wenn du in seiner Situation waerst? Welche Erfahrungen hast DU gemacht, die der Kunde auch gemacht haben koennte?"

Das ist kein kleines Versaeumnis — es ist der STARTPUNKT der Original-Methode, der im Code komplett uebersprungen wird.

### 10.8 Progressive Emotionale Tiefe — Die Partnervermittlung-Eskalation

**Original-Lehre (Partnervermittlung-Beispiele):**
Die Beispiele zeigen eine klare emotionale Eskalation:

| Nr | Wirklichkeit | Emotionale Tiefe |
|----|-------------|-----------------|
| 1 | "haeufig von Anzeigen angesprochen" | Oberflaeche — Alltagsbeobachtung |
| 2 | "viele Anbieter machen grossmundigere Versprechen" | Leicht — Branchenerfahrung |
| 3 | "auf der Suche nach einem Partner, der wirklich passt" | Persoenlich — eigener Wunsch |
| 4 | "denken, dass alle nur auf Ihr Geld aus sind" | Tiefer — Enttaeuschung und Misstrauen |
| 5 | "schon einmal auf ein Angebot eingelassen, leer ausgegangen" | Schmerz — eigene Verletzung |
| 6 | "immer mehr Menschen finden ihren Traumpartner, man fuehlt sich noch einsamer" | Tiefster Schmerz — Vergleich mit anderen |
| 7 | "keinen einzigen Partner finden, der wirklich passt" | Identifikation — "Wir verstehen Ihren Schmerz" |

Das ist NICHT die Code-Eskalation (Umwelt→Erfahrung→Werte), sondern eine **emotionale Tiefen-Eskalation**: Von Beobachtung → Erfahrung → persoenlicher Wunsch → Schmerz → tiefster Schmerz → Identifikation.

**Im Code:** Die 3-Ebenen-Architektur (Umwelt/Erfahrung/Werte) bildet die Eskalation ab, aber auf einer KONZEPTIONELLEN Ebene (Markt→Erlebnis→Werte), nicht auf einer EMOTIONALEN Ebene (Oberflaeche→Schmerz→Identifikation).

**Der Unterschied:**
- Code: "Block 1 ist Umwelt-Ebene, also kuehl formulieren"
- Original: "Frage 1 ist leicht, weil die Tuer noch zu ist. Frage 7 ist intim, weil wir jetzt schon 6× Ja geholt haben"

### 10.9 Authentizitaet — "Bleib der Verkaeufer der du bist"

**Original-Lehre:**
> "Bleib der Verkaeufer der du in Wirklichkeit bist, auch und gerade in Sachen Verkauf spielt Ehrlichkeit und vor allem Authentizitaet eine grosse Rolle."

**Im Code:** Nicht adressiert. Der Code hat einen Anti-Akademik-Filter (kein Berater-Sprech), aber keine Authentizitaets-Anweisung. Der Unterschied:
- Anti-Akademik: "Sag nicht 'optimieren', sag 'verbessern'" → VERMEIDUNG von Falschem
- Authentizitaet: "Klingt die Wirklichkeit so, wie ein ECHTER Mensch wirklich sprechen wuerde?" → PRUEFUNG auf Echtes

**Implikation:** Der Code verhindert schlechte Sprache, fordert aber nicht explizit authentische Sprache. Die KI koennte formal korrektes, Dornen-freies, Kamera-Regel-konformes Deutsch generieren, das trotzdem "nach KI klingt" — weil es niemandes echte Stimme ist.

### 10.10 "Aus allen Fakten" — Die Code-Verengung auf Beliefs

**Original-Lehre:**
> "Grundsaetzlich kannst du aus allen Fakten unbestreitbare Wirklichkeiten in Form von Fragen bilden, die keinen Widerspruch erzeugen und auf die du ein 'Ja' von deinem Gegenueber bekommen wirst."

**Im Code:** Die Generierung ist STRIKT an Beliefs gekoppelt. Der ScriptOrchestratorAgent waehlt genau 1 Belief pro Layer. Jede Wirklichkeit MUSS sich auf einen spezifischen Belief beziehen. Das Schema erzwingt `belief_reference` als Pflichtfeld.

**Die Verengung:**
- Original: "Aus ALLEN Fakten" → unendliche Quelle
- Code: "Aus genau 3 Beliefs" → enge Quelle

**Warum das problematisch sein koennte:**
Wenn die KI NUR auf einen Belief reagieren darf, verliert sie die Freiheit, die BESTE Gemeinsamkeit zu finden. Vielleicht gaebe es fuer den Automobil-Kunden eine viel treffendere Gemeinsamkeit als "Der Listenpreis ist nie der echte Preis" — z.B. "Jeder kennt dieses Gefuehl, wenn man zum ersten Mal einen Neuwagen riecht und sich fragt: Kann ich mir das wirklich leisten?"

Dieses Erlebnis (Neuwagengeruch + Selbstzweifel) ist keine Belief-Antwort, sondern eine UNIVERSELLE Erfahrung. Die Code-Architektur schliesst solche freien Assoziationen aus.

---

## 11. Erweiterte Gap-Tabelle (mit Original-Lehre)

| # | Gap | Quelle | Schwere | Im Code? |
|---|-----|--------|---------|----------|
| 1 | Weltmodell-Theorie (Schnittmenge) | Doku + Original | 🔴 Hoch | Nein |
| 2 | Rapport/Spiegelneurone | Doku | 🟡 Mittel | Nein |
| 3 | "Gedankenlesen"-Framing | Doku + Original | 🔴🔴 Kritisch | Nein |
| 4 | 34 Doku-Beispiele als Few-Shots | Doku | 🟡 Mittel | Nein |
| 5 | Multi-Stage-Einsetzbarkeit | Doku | 🟢 Niedrig | Nein |
| **6** | **"Betriebstemperatur" als Leitmetapher** | **Original** | **🟡 Mittel** | **Nein** |
| **7** | **Empathie als Quelle (nicht Belief-Analyse)** | **Original** | **🔴🔴 Kritisch** | **Nein** |
| **8** | **"10 Gemeinsamkeiten"-Denkschritt** | **Original** | **🔴 Hoch** | **Nein** |
| **9** | **Kumulative Ja-Wirkung** | **Original** | **🟡 Mittel** | **Teilweise (Ebenen)** |
| **10** | **"Vermutungsrahmen" als Schutz (Warum)** | **Original** | **🟡 Mittel** | **Teilweise (Startsequenzen)** |
| **11** | **Authentizitaet als Pruefkriterium** | **Original** | **🟡 Mittel** | **Teilweise (Anti-Akademik)** |
| **12** | **"Aus allen Fakten" — freie Quelle** | **Original** | **🔴 Hoch** | **Gegenteil (nur Beliefs)** |
| **13** | **Progressive emotionale Tiefe** | **Original** | **🟡 Mittel** | **Teilweise (Ebenen)** |
| **14** | **Vertrauen als EINZIGES Ziel** | **Original** | **🔴 Hoch** | **Nein (Nebeneffekt)** |

### Zusammenfassung der kritischen Gaps (🔴🔴 + 🔴)

**Die 6 schwersten Gaps sind:**

1. **Gedankenlesen-Framing** (🔴🔴) — Code optimiert auf "Ja-Zwang" statt "Woher weiss der das?"
2. **Empathie als Quelle** (🔴🔴) — Code denkt analytisch (Belief→Reframe), Original fuehlt empathisch (Erlebnis→Gemeinsamkeit)
3. **Weltmodell-Theorie** (🔴) — Kein "Warum funktioniert das?" im Prompt
4. **"10 Gemeinsamkeiten"-Denkschritt** (🔴) — Der Startpunkt der Original-Methode fehlt komplett
5. **"Aus allen Fakten" — freie Quelle** (🔴) — Code verengt auf Beliefs, Original erlaubt alle Fakten
6. **Vertrauen als EINZIGES Ziel** (🔴) — Code optimiert auf Formeltreue, Original auf Vertrauensaufbau

---

## 12. Aktualisierte Handlungsempfehlungen

### Was sich gegenueber Kapitel 7 aendert

Die Original-Lehre verschiebt die Prioritaeten fundamental. Statt nur "psychologisches Fundament in den Prompt packen" (Option D aus Kapitel 7) braucht es eine tiefere Anpassung.

### Erweiterte Option E: "Gedankenlesen-Modus" (Empfehlung)

**Aufwand:** Mittel
**Wirkung:** Sehr Hoch
**Risiko:** Veraendert die Generierungs-Qualitaet fundamental

**Konkrete Aenderungen am System-Prompt:**

1. **Neuer Praeambel-Abschnitt "## Dein einziges Ziel: Vertrauen"**
   - Betriebstemperatur-Metapher
   - Weltmodell/Schnittmenge-Erklaerung
   - Gedankenlesen als Technik-Framing
   - "Der Kunde soll denken: 'Woher weiss der das?!'"

2. **Neuer Reasoning-Schritt 0: "Gemeinsamkeiten finden"**
   - VOR der Dornen-Analyse, VOR der Reframe-Logik
   - "Versetze dich in den Kunden: Was wuerdest DU fuehlen in seiner Situation?"
   - "Liste 5 universelle Erlebnisse auf, die DU mit dem Kunden teilst"
   - "Waehle das treffendste Erlebnis als Grundlage fuer den B-Teil"

3. **Erweiterter Gedankenlesen-Check im Reasoning:**
   - Aktuell Punkt 4: "Ja-Zwang-Check: Kann der Kunde mit Nein antworten?"
   - Neu Punkt 4: "Gedankenlesen-Check: Wuerde der Kunde denken 'Woher weiss der das?!' — oder nur hoeflich nicken? Wenn nur nicken → umformulieren!"

4. **B-Teil als "Spiegelungs-Zone" re-framen:**
   - Aktuell: "Filmbare Szene mit Ort + Handlung + Gegenstand"
   - Erweitert: "Filmbare Szene, die das PERSOENLICHE Erleben des Kunden spiegelt. Nicht irgendein Autohaus — SEIN Autohaus. Nicht irgendein Abend — SEIN Abend."

5. **Kumulative Wirkung explizit machen:**
   - "Wirklichkeit 1 oeffnet die Tuer einen Spalt → einfach, unverbindlich"
   - "Wirklichkeit 2 drueckt die Tuer weiter auf → persoenlicher"
   - "Wirklichkeit 3 oeffnet sie ganz → verbindend, emotional"

6. **Authentizitaets-Pruefung:**
   - "Klingt diese Wirklichkeit so, wie ein ECHTER Mensch wirklich zu einem anderen Menschen sprechen wuerde? Nicht wie eine KI, nicht wie ein Berater, nicht wie ein Lehrbuch — wie ein Mensch?"

### Option F: "Partnervermittlung-Uebung" als Few-Shot

**Aufwand:** Gering
**Wirkung:** Hoch

Die Partnervermittlung-Uebung aus der Original-Lehre als zusaetzliches Few-Shot-Beispiel einfuegen. Sie zeigt den DENKPROZESS:
1. Hier sind 10 Gemeinsamkeiten
2. Daraus forme ich Wirklichkeiten
3. Jede eskaliert emotional

Das waere das einzige Few-Shot, das den DENKPROZESS zeigt, nicht nur das Ergebnis.

### Option G: QualityEvaluator erweitern

**Aufwand:** Gering
**Wirkung:** Mittel

Neues 10. Bewertungskriterium: **"gedankenlesen_effekt"**
- 1 Punkt: "Der Kunde wuerde hoeflich nicken. Generischer Truism ohne persoenlichen Treffer."
- 5 Punkte: "Der Kunde wuerde denken: 'Woher weiss der das ueber mich?!' Die Wirklichkeit trifft sein persoenliches Erleben so praezise, dass er sich verstanden fuehlt."

### Priorisierte Reihenfolge

1. **Option E** (Gedankenlesen-Modus im Prompt) — hoechste Wirkung
2. **Option G** (Evaluator erweitern) — sichert Qualitaet ab
3. **Option F** (Partnervermittlung als Few-Shot) — zeigt den Denkprozess

---

## 13. Die zentrale Erkenntnis

```
ORIGINAL-LEHRE:  Empathie → Gemeinsamkeiten → "Gedankenlesen" → Vertrauen
                 ↓
                 "Fuehle, was der Kunde fuehlt"
                 "Finde die gemeinsamen Erlebnisse"
                 "Formuliere sie als Vermutung"
                 "Der Kunde denkt: 'Woher weiss der das?!'"

CODE:            Belief → Analyse → Reframe → Naturgesetz → Wirklichkeit
                 ↓
                 "Nimm den Belief"
                 "Extrahiere Dornen"
                 "Generiere Reframe-Logik"
                 "Formuliere Naturgesetz"
                 "Baue A+B+C+D"

LUECKE:          Der Code hat die METHODE, aber nicht die SEELE.
                 Die Methode erzeugt korrekte Wirklichkeiten.
                 Die Seele erzeugt treffende Wirklichkeiten.
```

Der Code ist ein praezises Werkzeug. Aber ein Werkzeug ohne Seele produziert Ergebnisse, die technisch einwandfrei und emotional leer sind. Die Original-Lehre zeigt: Wirklichkeiten muessen nicht nur RICHTIG sein — sie muessen TREFFEN.

---

## 14. Ergaenzende theoretische Erkenntnisse

Die folgenden Erkenntnisse ergaenzen die bisherige Analyse um drei weitere fundamentale Prinzipien, die fuer die Aufwaermphase entscheidend sind. Sie vertiefen das Verstaendnis dafuer, WARUM die Technik so und nicht anders aufgebaut ist.

### 14.1 Das "Sicherheits-Pacing" (Vermeidung von Angriffen)

Hier ist wichtig, dass man den Kunden zu Beginn nicht direkt auf seine individuellen Probleme ansprechen darf, da die Gefahr gross ist, dass er sich angegriffen fuehlt und sich wehrt.

**Muster:** Die KI muss Truisms generieren, die eine "allgemein gueltige Problematik" beschreiben.

**Beispiel:**

Statt "Haben Sie Probleme mit Ihren Kosten?" (Angriff) nutzen wir:

> "In Ihrer Branche ist es ja so, dass man heute genau hinschauen muss, wo Kosten gespart werden koennen, ohne die Qualitaet zu opfern, nicht wahr?" (Allgemeine Realitaet).

### 14.2 Das Beduerfnisse-Pacing

Vertrauen entsteht dadurch, dass der Verkaeufer zeigt, dass er die Grundbeduerfnisse des Kunden versteht. Fuer die Aufwaermphase sollten die Truisms eines dieser 5 Felder triggern:

1. **Profit**
2. **Sicherheit**
3. **Komfort**
4. **Ansehen**
5. **Freude**

**Fuchs-Strategie:** Bevor der Verkaeufer den "Start-Knopf" fuer das Skript drueckt, waehlt er in der Venditorix-UI aus: "Was ist die groesste Sorge des Kunden?". Waehlt er "Sicherheit", generiert der Agent Truisms, die das Beduerfnis nach Risikofreiheit spiegeln.

### 14.3 Die "Aktiv-Unterstuetzende Rolle"

Der Verkaeufer ist nicht ein "Aufschwaetzer", sondern jemand, der dem Kunden hilft, eine Entscheidung zu treffen, weil Menschen vor Entscheidungen zoegern.

**Anmerkung:** Psychologischer Kniff fuer Stufe 1: Wir bauen Vertrauen auf, indem wir uns als "Entscheidungshelfer" positionieren.

**SaaS-Logik:** Das System schlaegt Formulierungen vor, die Empathie fuer den Entscheidungsprozess zeigen:

> "Ich kann mir vorstellen, dass Sie eine so wichtige Investition erst pruefen, wenn Sie sich absolut sicher sind, nicht wahr?"

### 14.4 Zusammenfassung: Realitaets-Synchronisation als Muster

Das Muster fuer die Aufwaermphase ist nicht "nett sein", sondern **"Realitaets-Synchronisation"**:

1. **Pacing einer unbestreitbaren, allgemeinen Realitaet** — damit der Kunde nicht in den Abwehrmodus geht.
2. **Triggern eines der 5 Grundbeduerfnisse** — Sicherheit ist hier der staerkste Vertrauensanker.

---

## Anhang: Datei-Referenzen (erweitert)

| Datei | Relevanz |
|---|---|
| `docs/venditorix-nk-pos-stufe-01-aufwaermphase.md` | Technische Dokumentation der Methode |
| **Original-Lehre (Trainingsmaterial)** | **Theoretisches Fundament — die "Seele" der Methode** |
| `app/Ai/Agents/StageAgent.php` | Abstrakte Basis mit Prompt-Bausteinen |
| `app/Ai/Agents/Stage01WarmUpAgent.php` | Haupt-Generator fuer Stufe 1 |
| `app/Ai/Agents/ScriptOrchestratorAgent.php` | Orchestrierung und Belief-Selektion |
| `app/Ai/Agents/ReframeLogicAgent.php` | Reframe-Logik-Generator |
| `app/Ai/Agents/QualityEvaluatorAgent.php` | Qualitaetsbewertung |
| `app/Support/PsychologicalThornMap.php` | Dornen-Extraktion und Validierung |
| `app/Support/FuchsVokabular.php` | Anti-Akademik Blacklist |
| `app/Support/FuchsIntensitaet.php` | 5 Intensitaets-Stufen |
| `app/Support/EbenenResonanz.php` | Tonfall-Profile pro Layer |
| `app/Enums/ExampleSize.php` | Kurz/Mittel/Lang mit Laengen-Vorgaben |
| `app/Enums/CustomerMood.php` | 7 Stimmungen mit Constraints |
| `app/Enums/SalesTone.php` | 4 Tonalitaeten mit RhythmMap |
| `app/Enums/PsychologicalLayer.php` | 3 Ebenen (Environment/Experience/Values) |
| `database/seeders/BenchmarkScenarioSeeder.php` | 5 Standard-Szenarien inkl. Automobil |
| `database/seeders/BeliefSeeder.php` | Beliefs pro Branche/Produkt/Layer |
