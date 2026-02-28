# IST-GAP-Analyse: Systematische Struktur zur Erstellung unbestreitbarer Wirklichkeiten

> **Datum:** 2026-02-27 | **Scope:** Gesamter Venditorix-Workflow | **Ziel:** Reproduzierbare Empathie-basierte Wirklichkeiten-Generierung

---

## 1. Executive Summary

Die aus dem Chat-Verlauf destillierte **reproduzierbare Struktur** zur Erstellung unbestreitbarer Wirklichkeiten besteht aus 3 Schichten:

1. **Empathy Map als Rohmaterial** — Kundenprofil destillieren zu 3 Kern-Glaubenssaetzen
2. **Dramaturgische Staffelung** — Immer: Allgemein-menschlich → Branchenspezifisch → Produktspezifisch
3. **A+B+C+D-Formel** — Pro Wirklichkeit mit spezifischen Regeln fuer jeden Baustein

Das aktuelle Projekt hat bereits starke Grundlagen (3-Ebenen-System, EmpathyKernel, ABCD-Blockstruktur, Qualitaetssicherung), aber es fehlen **7 kritische Bruecken** zwischen der theoretischen Struktur und der aktuellen Implementierung.

---

## 2. Die SOLL-Struktur (aus Chat destilliert)

### 2.1 Das reproduzierbare Rezept

```
SCHRITT 1: Empathy Map → 3 Kern-Glaubenssaetze destillieren
           Nicht 20 Einzelpunkte, sondern genau 3 tragende innere Wirklichkeiten:
           - Glaubenssatz 1: Selbstschutz-Logik (Angst vor Fehlentscheidung)
           - Glaubenssatz 2: Systemmisstrauen (Zweifel an Anbieterinteressen)
           - Glaubenssatz 3: Pruefmassstab (Forderung nach echtem Gegenwert)

SCHRITT 2: Dramaturgische Zuordnung (immer gleiche Rampe)
           1. Allgemein-menschlich  → innerer Schutzinstinkt     → Environment
           2. Branchenspezifisch   → Systemmisstrauen            → Experience
           3. Produktspezifisch    → konkreter Pruefmassstab     → Values

SCHRITT 3: A+B+C+D-Formel pro Wirklichkeit
           A = Vermutungsrahmen (absteigend: Vermutlich → Wahrscheinlich → Vielleicht)
           B = Gedankenlesen-Zone (innere Wahrnehmung spiegeln, filmbare Szene)
           C = Volksglaubenssatz (alltagssprachlich, NICHT akademisch)
           D = Weiches Ja (variierend: nicht wahr? → oder? → stimmt's?)

SCHRITT 4: Qualitaetspruefung
           Optimiert auf "Woher weiss er das ueber mich?" statt "Da kann keiner Nein sagen"
```

### 2.2 Kernprinzipien der Premium-Version

| Prinzip | Beschreibung |
|---------|-------------|
| **Weltmodell-Schnittmenge** | Nicht blosse Allgemeingueltigkeit, sondern: "Welche Sicht auf die Welt teilt dieser Kunde?" |
| **Sicherheits-Pacing** | Erst breit und sicher, dann branchennah, dann kaufnah-konkreter |
| **Progressive Tiefe** | Die 3 Wirklichkeiten als Spannungsbogen, nicht als 3 isolierte Saetze |
| **Gedankenlesen-Effekt** | B-Teil als "Woher kennt er mich?"-Zone, nicht als generischer Satz |
| **Volksnahe Sprache** | C-Teil als alltagssprachlicher Glaubenssatz, nicht als akademischer Reframe |
| **Empathie vor Logik** | Erst Kundenwirklichkeit lesen (Empathy Map), dann formulieren |
| **Absteigende A-Intensitaet** | A wird von Satz zu Satz weicher (Vermutlich → Wahrscheinlich → Vielleicht) |
| **Variierende D-Bestaetigung** | D wechselt (nicht wahr? → oder? → stimmt's?) |

---

## 3. IST-Zustand: Was bereits existiert

### 3.1 Starke Grundlagen (vorhanden und funktional)

| Komponente | IST-Zustand | Bewertung |
|-----------|-------------|-----------|
| **3-Ebenen-System** | BeliefScope (General/Industry/Product) → PsychologicalLayer (Environment/Experience/Values) | Solide Basis, passt zur SOLL-Struktur |
| **ABCD-Blockstruktur** | StageBlock mit block_type A/B/C/D, label, content | Strukturell korrekt |
| **EmpathyMap Model** | 18 Felder: sees, hears, says_does, thinks_feels, pains, gains, barriers, decision_criteria, Slider (trust, price_focus, risk_aversion, advice_need) | Sehr umfangreich |
| **EmpathyKernel** | Value Object mit fears, longings, doubts, mirrorTokens, sceneAnchors, decisionCriteria, throughline | Gute Datenverdichtung |
| **EmpathyKernelBuilder** | Reine PHP-Logik: pains+barriers→fears, gains→longings, barriers→doubts, Stopword-Bereinigung | Funktional |
| **BeliefResonanceScorer** | KeywordResonanceScorer: Phrase-Match + Token-Overlap, gewichtet nach mirrorTokens(3x), fears/longings(2x), doubts(1.5x) | Vorhanden |
| **ReframeLogicAgent** | Belief → positive_reframe_logic via Abstraktions-Lift | Funktional |
| **Stage01WarmUpAgent** | 25 modulare Prompt-Bausteine, ABCD-Schema, Few-Shot-Strategie | Umfangreich |
| **Qualitaetssicherung** | QualityEvaluatorAgent (10 Kriterien) + BenchmarkQualityChecker (3 Hard-Caps) + Korrektur-Schleife (3 Versuche) | Sehr robust |
| **Prompt-Bausteine** | Kamera-Regel, Abstraktions-Lift, Logik-Bruecke, Anti-Akademik-Filter, Mood-Amplification, Intensitaets-Steuerung | Umfangreich |

### 3.2 Teilweise vorhandene Komponenten

| Komponente | IST-Zustand | Luecke |
|-----------|-------------|--------|
| **Kybernetische Kette im Prompt** | Prompt-Baustein 9: "Umwelt → Erfahrung → Werte" als Anweisung | Anweisung existiert, aber die spezifische *dramaturgische* Logik (Selbstschutz → Misstrauen → Pruefmassstab) ist nicht als separates Designprinzip kodiert |
| **Gedankenlesen-Effekt** | QualityEvaluator-Kriterium `gedankenlesen_effekt` (Skala 1-5) | Bewertet, aber nicht als *Primaerziel* im Prompt priorisiert |
| **Empathy-Instruktionen** | Prompt-Baustein 17: "Nur wenn EmpathyKernel vorhanden" | Optional statt zentral |
| **B-Zone / C-Zone Trennung** | `empathyZoneDesignPrinzip()` in StageAgent | Existiert als Prinzip, aber die spezifische Regel "B = innere Wahrnehmung spiegeln, C = volksnaher Glaubenssatz" ist nicht scharf genug kodiert |
| **Startsequenzen** | Prompt-Baustein 21: "tonabhaengige A-Teil-Formulierungen" | Existiert, aber die *absteigende Intensitaet* (Vermutlich → Wahrscheinlich → Vielleicht) ueber die 3 Wirklichkeiten hinweg ist nicht als Regel kodiert |

---

## 4. GAP-Analyse: Die 7 kritischen Luecken

### GAP 1: Fehlende Empathy-Map-zu-Glaubenssatz-Destillation

**IST:** Der User waehlt Beliefs manuell im Formular (selectedBeliefIds). Die EmpathyMap liefert Rohdaten (fears, longings, doubts), aber es gibt **keinen automatischen Prozess**, der aus der EmpathyMap die 3 optimalen Kern-Glaubenssaetze fuer das Yes-Set destilliert.

**SOLL:** Aus der Empathy Map werden automatisch die 3 tiefsten Glaubenssaetze extrahiert:
1. Welcher Selbstschutz-Gedanke dominiert? → General Belief
2. Welches Branchenmisstrauen ist staerksten? → Industry Belief
3. Welcher konkrete Kaufzweifel praegt am meisten? → Product Belief

**LUECKE:** Es fehlt ein **EmpathyBeliefDistiller** (Agent oder Service), der:
- EmpathyMap-Daten (pains, barriers, doubts, fears) analysiert
- Die 3 staerksten inneren Wirklichkeiten des Kunden identifiziert
- Diese als Belief-Vorschlaege fuer die 3 Ebenen (General/Industry/Product) vorschlaegt
- Dem User zur Validierung praesentiert (nicht blind uebernimmt)

**AUSWIRKUNG:** Ohne diesen Schritt haengt die Qualitaet der Wirklichkeiten komplett von der manuellen Belief-Auswahl des Users ab. Die "Empathie-Luecke" aus der frueheren Gap-Analyse bleibt offen.

**AUFWAND:** Mittel-Hoch (neuer Agent + Service + UI-Integration)

---

### GAP 2: Fehlende dramaturgische Staffelungs-Logik als explizites Designprinzip

**IST:** Der Prompt hat Baustein 9 "Kybernetische Kette: Umwelt → Erfahrung → Werte" als Textanweisung. Die `EbenenResonanz`-Klasse definiert Tonfall-Profile pro Ebene. Aber die spezifische *dramaturgische Rampe* — warum die Reihenfolge so sein muss und was jede Ebene psychologisch leisten soll — ist nicht als eigenstaendiges, auswertbares Prinzip kodiert.

**SOLL:** Die Dramaturgie sollte explizit definiert sein als:

```
Wirklichkeit 1 (Environment): Innere Schutzlogik spiegeln
  → Zweck: Maximale Zustimmung, keine Konfrontation
  → Psychologie: Angst vor Fehlentscheidung, Sehnsucht nach Sicherheit
  → A-Intensitaet: HOCH (Vermutlich)
  → D-Typ: "nicht wahr?"

Wirklichkeit 2 (Experience): Branchenmisstrauen bestaetigen
  → Zweck: Schnittmenge vergroessern, Volksglaubenssatz ansprechen
  → Psychologie: Systemmisstrauen, Kontrollbeduerfnis
  → A-Intensitaet: MITTEL (Wahrscheinlich)
  → D-Typ: "oder?"

Wirklichkeit 3 (Values): Konkreten Kaufzweifel zuspitzen
  → Zweck: Kaufnahe Relevanz, wirtschaftlicher Pruefmassstab
  → Psychologie: Gegenwert-Forderung, Alltagsnutzen
  → A-Intensitaet: NIEDRIG (Vielleicht)
  → D-Typ: "stimmt's?"
```

**LUECKE:** Es fehlt:
- Eine **DramaturgieProfile**-Klasse (oder Erweiterung von `EbenenResonanz`), die pro Ebene die psychologische Funktion, A-Intensitaet und D-Typ definiert
- Die Integration dieser Profile in den Prompt-Aufbau des Stage01WarmUpAgent
- Die Validierung dieser Dramaturgie im QualityEvaluator

**AUFWAND:** Mittel (neue Support-Klasse + Prompt-Erweiterung + Evaluator-Anpassung)

---

### GAP 3: A-Teil-Intensitaet nicht ueber die 3 Wirklichkeiten hinweg gesteuert

**IST:** Prompt-Baustein 21 definiert "tonabhaengige A-Teil-Formulierungen" (Startsequenzen). Diese sind aber **pro Wirklichkeit identisch** — es gibt keine Regel, die besagt: "Wirklichkeit 1 beginnt mit 'Vermutlich', Wirklichkeit 2 mit 'Wahrscheinlich', Wirklichkeit 3 mit 'Vielleicht'."

**SOLL:** Die A-Teil-Intensitaet soll *absteigend* ueber die 3 Wirklichkeiten gestaffelt sein:

| Wirklichkeit | Layer | A-Intensitaet | Beispiel-Starter |
|-------------|-------|---------------|-----------------|
| 1 | Environment | Hoch (sicher) | "Vermutlich haben Sie auch schon erlebt..." |
| 2 | Experience | Mittel (fragend) | "Wahrscheinlich haben Sie sich auch schon gefragt..." |
| 3 | Values | Niedrig (vorsichtig) | "Vielleicht haben Sie auch schon daran gedacht..." |

**LUECKE:** Die Startsequenzen im Prompt sind nicht nach Ebene differenziert. Es braucht:
- Ebenenspezifische Startsequenz-Sets im Prompt
- Die explizite Anweisung "A-Teil wird weicher von Wirklichkeit zu Wirklichkeit"
- Idealerweise auch die Kodierung in der `EbenenResonanz`- oder neuen `DramaturgieProfile`-Klasse

**AUFWAND:** Niedrig (Prompt-Anpassung + Support-Klassen-Erweiterung)

---

### GAP 4: D-Teil-Variation nicht ueber die 3 Wirklichkeiten gesteuert

**IST:** Prompt-Baustein 23 definiert D-Teil-Optionen (Bestaetigungstags), aber als einheitliche Liste ohne Zuordnung zu psychologischen Ebenen.

**SOLL:** Die D-Teil-Bestaetigung soll *variieren*:
| Wirklichkeit | D-Typ | Wirkung |
|-------------|-------|---------|
| 1 | "nicht wahr?" | Selbstverstaendliche Zustimmung |
| 2 | "oder?" | Offenere Einladung zum Nachdenken |
| 3 | "stimmt's?" | Direktere, kaufnahe Bestaetigung |

**LUECKE:** Wie bei GAP 3 — die D-Optionen muessen ebenenspezifisch zugeordnet und im Prompt als Regel kodiert werden.

**AUFWAND:** Niedrig (Prompt-Anpassung)

---

### GAP 5: B-Teil-Optimierung auf "Gedankenlesen" statt "Allgemeingueltigkeit"

**IST:** Der B-Teil wird durch die Kamera-Regel (filmbare Szene) und den B-Teil-Pflicht-Baustein (Zielgruppen-Bezug) gesteuert. Das ist gut, aber der Fokus liegt auf *Filmbarkeit*, nicht auf *Gedankenlesen*.

**SOLL:** Der B-Teil soll primaer den "Woher weiss er das ueber mich?"-Effekt erzeugen. Das bedeutet:
- B soll die **innere Wahrnehmung** des Kunden spiegeln, nicht nur eine aeussere Szene beschreiben
- B soll EmpathyMap-Daten (thinks_feels, says_does) direkt als Quelle nutzen
- B soll auf der jeweiligen psychologischen Ebene die passende innere Dynamik ansprechen:
  - Environment-B: "...wenn innerlich kein Zweifel mehr bleibt..."
  - Experience-B: "...ob einem wirklich das empfohlen wird, was langfristig passt..."
  - Values-B: "...sich am Ende nur dann richtig gut anfuehlt, wenn..."

**LUECKE:** Die `empathyZoneDesignPrinzip()`-Methode in StageAgent trennt B-Zone (Gedankenlesen) und C-Zone (Pacing), aber:
- Die EmpathyKernel-Daten (fears, longings, doubts, mirrorTokens) werden nicht gezielt fuer den B-Teil aufbereitet
- Es fehlt eine explizite Anweisung, den B-Teil pro Ebene auf eine andere innere Dynamik zu optimieren
- Die Kamera-Regel erzwingt aeussere Szenen, nicht innere Wahrnehmungen

**AUFWAND:** Mittel (Prompt-Redesign des B-Teil-Blocks + EmpathyKernel-Integration)

---

### GAP 6: C-Teil Anti-Akademik-Pruefung nicht ebenenspezifisch

**IST:** Der Anti-Akademik-Filter (`antiAkademikFilterInstruction()`) und `FuchsVokabular` pruefen auf verbotene Berater-Sprech-Woerter. Das ist gut, aber *global* — nicht differenziert nach psychologischer Ebene.

**SOLL:** Der C-Teil soll pro Ebene einen anderen Sprachcharakter haben:
- Environment-C: Breiter, allgemeiner Volksglaubenssatz ("...man sich sicher sein moechte, keinen Fehlentscheid zu treffen...")
- Experience-C: Branchenspezifischer Volksmund ("...ob einem immer wirklich das empfohlen wird, was passt...")
- Values-C: Konkreter, alltagsnaher Pruefmassstab ("...wenn sie im Alltag wirklich etwas erleichtert...")

Die Sprache wird von Ebene zu Ebene *konkreter und alltagsnaeher*, nicht abstrakter.

**LUECKE:** Die `EbenenResonanz`-Klasse definiert bereits Tonfall-Profile und verbotene Woerter pro Ebene, aber die spezifische Regel "C wird von Ebene zu Ebene konkreter und alltagsnaeher" fehlt als explizite Prompt-Anweisung.

**AUFWAND:** Niedrig (Prompt-Erweiterung + ggf. EbenenResonanz-Erweiterung)

---

### GAP 7: Empathy Map nicht als *Pflicht*-Input fuer optimale Wirklichkeiten

**IST:** Die EmpathyMap ist *optional* (`empathy_map_id` nullable auf Script). Prompt-Baustein 17 (Empathy-Instruktionen) greift "nur wenn EmpathyKernel vorhanden". Das bedeutet: Die gesamte Empathie-basierte Optimierung — Mirror Tokens, Fears/Longings, Szene-Anker, Throughline — wird uebersprungen, wenn keine Map verknuepft ist.

**SOLL:** Fuer die Premium-Qualitaet ("Version 3.0 Elite") ist die Empathy Map **zentral**, nicht optional. Die reproduzierbare Struktur basiert darauf, dass:
- Die 3 Glaubenssaetze aus der Map destilliert werden (GAP 1)
- Die B-Teile die innere Wahrnehmung des Kunden spiegeln (GAP 5)
- Die Dramaturgie auf echten Kundenangaben basiert, nicht auf Annahmen

**LUECKE:** Es braucht:
- Einen Workflow-Pfad "mit EmpathyMap" vs. "ohne EmpathyMap" mit klarer Kommunikation der Qualitaetsunterschiede
- Idealerweise: UI-Hinweis "Fuer optimale Ergebnisse: Empathy Map verknuepfen"
- Einen Quality-Score-Boost fuer Wirklichkeiten mit EmpathyMap-Unterstuetzung
- Mittelfristig: EmpathyMap als Pflichtfeld fuer Premium-Generierung

**AUFWAND:** Niedrig (UI) bis Mittel (Workflow-Differenzierung)

---

## 5. Zusammenfassung: Priorisierte Massnahmen

### 5.1 Uebersicht aller GAPs

| # | GAP | Prioritaet | Aufwand | Abhaengigkeiten |
|---|-----|-----------|---------|----------------|
| 1 | Empathy-Map-zu-Glaubenssatz-Destillation | **KRITISCH** | Hoch | EmpathyMap muss vorhanden sein |
| 2 | Dramaturgische Staffelungs-Logik als Designprinzip | **HOCH** | Mittel | Keine |
| 3 | A-Teil-Intensitaet absteigend ueber 3 Wirklichkeiten | **HOCH** | Niedrig | GAP 2 (DramaturgieProfile) |
| 4 | D-Teil-Variation ueber 3 Wirklichkeiten | **HOCH** | Niedrig | GAP 2 (DramaturgieProfile) |
| 5 | B-Teil-Optimierung auf Gedankenlesen statt Filmbarkeit | **HOCH** | Mittel | GAP 1 (EmpathyKernel-Daten) |
| 6 | C-Teil ebenenspezifische Sprachcharakteristik | **MITTEL** | Niedrig | GAP 2 (DramaturgieProfile) |
| 7 | EmpathyMap als Pflicht-Input fuer Premium-Qualitaet | **MITTEL** | Niedrig-Mittel | GAP 1 |

### 5.2 Empfohlene Implementierungsreihenfolge

```
Phase 1: Fundament (GAP 2 + 3 + 4 + 6)
  └── DramaturgieProfile-Klasse erstellen
  └── Prompt-Bausteine fuer A/D-Staffelung erweitern
  └── C-Teil ebenenspezifische Sprachregeln kodieren
  └── QualityEvaluator um Dramaturgie-Validierung erweitern
  → Ergebnis: Bestehende Beliefs werden dramaturgisch besser verarbeitet

Phase 2: Empathie-Integration (GAP 5 + 7)
  └── B-Teil Prompt-Redesign: Gedankenlesen statt nur Filmbarkeit
  └── EmpathyKernel-Daten gezielt fuer B-Teil aufbereiten
  └── UI-Hinweis und Workflow-Differenzierung fuer EmpathyMap
  → Ergebnis: Wirklichkeiten mit EmpathyMap sind deutlich staerker

Phase 3: Automatische Destillation (GAP 1)
  └── EmpathyBeliefDistiller Agent/Service erstellen
  └── UI-Integration: Belief-Vorschlaege aus EmpathyMap
  └── User-Validierung der vorgeschlagenen Beliefs
  → Ergebnis: Vollstaendig reproduzierbare Struktur von Map bis Wirklichkeit
```

### 5.3 Was bereits JETZT gut funktioniert und beibehalten werden muss

- Das 3-Ebenen-System (Environment/Experience/Values) — passt perfekt zur SOLL-Struktur
- Die ABCD-Blockstruktur — entspricht genau der Formel
- Die Kamera-Regel — ergaenzt den Gedankenlesen-Effekt (nicht ersetzen, sondern erweitern)
- Der Anti-Akademik-Filter — schuetzt vor Berater-Sprech
- Die Korrektur-Schleife — Self-Healing bei schlechter Qualitaet
- Das Reframe-Logic-System — der Abstraktions-Lift fuer den C-Teil
- Der QualityEvaluator mit `gedankenlesen_effekt`-Kriterium — muss nur geschaerft werden

---

## 6. Detaillierte technische Massnahmen pro GAP

### 6.1 GAP 2: DramaturgieProfile (Neue Support-Klasse)

**Datei:** `app/Support/DramaturgieProfile.php`

**Zweck:** Pro psychologischer Ebene die dramaturgische Funktion, A-Intensitaet, B-Fokus, C-Sprachcharakter und D-Typ definieren.

**Konzept:**
```
DramaturgieProfile::forLayer(PsychologicalLayer $layer): self

Felder:
  - layer: PsychologicalLayer
  - position: int (1, 2, 3)
  - psychologischeFunktion: string ("Innere Schutzlogik spiegeln")
  - zweck: string ("Maximale Zustimmung, keine Konfrontation")
  - aIntensitaet: string ("hoch" | "mittel" | "niedrig")
  - aStarter: string[] (ebenenspezifische Startsequenzen)
  - bFokus: string ("Innere Unsicherheit" | "Systemmisstrauen" | "Wirtschaftlicher Pruefmassstab")
  - cSprachcharakter: string ("Breit, allgemein" | "Branchenspezifisch" | "Konkret, alltagsnah")
  - dTyp: string ("nicht wahr?" | "oder?" | "stimmt's?")
  - dAlternativen: string[] (weitere passende D-Optionen)
  - kernGlaubenssatz: string ("Ich will keinen Fehlentscheid treffen")
  - empathyMapFokus: string[] (welche EmpathyMap-Felder primaer genutzt werden)
```

**Integration:** `StageAgent` nutzt `DramaturgieProfile::forLayer()` beim Prompt-Aufbau, um pro Ebene die spezifischen Regeln einzubauen.

---

### 6.2 GAP 3+4: Prompt-Erweiterung fuer A/D-Staffelung

**Datei:** `app/Ai/Agents/Stage01WarmUpAgent.php` (instructions()-Methode)

**Neuer Prompt-Baustein (nach Baustein 15 "Syntax-Formel"):**

```
DRAMATURGIE-STAFFELUNG (PFLICHT):
Die 3 Wirklichkeiten bilden einen Spannungsbogen. Sie sind NICHT 3 isolierte Saetze,
sondern eine Vertrauensrampe:

Wirklichkeit 1 (Umwelt-Ebene):
  - A-STARTER: "Vermutlich" oder aehnlich sichere Formulierung
  - D-ABSCHLUSS: "nicht wahr?" oder aehnlich selbstverstaendlich
  - ZWECK: Breite Zustimmung, innere Schutzlogik spiegeln

Wirklichkeit 2 (Erfahrungs-Ebene):
  - A-STARTER: "Wahrscheinlich" oder aehnlich fragende Formulierung
  - D-ABSCHLUSS: "oder?" oder aehnlich einladend
  - ZWECK: Branchenmisstrauen bestaetigen, Schnittmenge vergroessern

Wirklichkeit 3 (Werte-Ebene):
  - A-STARTER: "Vielleicht" oder aehnlich vorsichtige Formulierung
  - D-ABSCHLUSS: "stimmt's?" oder aehnlich direkt
  - ZWECK: Konkreten Kaufzweifel zuspitzen, Alltagsrelevanz
```

---

### 6.3 GAP 5: B-Teil Gedankenlesen-Optimierung

**Datei:** `app/Ai/Agents/StageAgent.php` (empathyZoneDesignPrinzip())

**Erweiterung:**
```
B-ZONE GEDANKENLESEN-PRINZIP (erweitert):

Der B-Teil soll NICHT nur eine filmbare Szene zeigen, sondern primaer die
INNERE WAHRNEHMUNG des Kunden spiegeln — so dass er denkt: "Woher weiss der das?"

Pro Ebene hat der B-Teil einen anderen inneren Fokus:
  - Umwelt-B: Innere Unsicherheit bei grossen Entscheidungen
    → Nutze: EmpathyKernel.fears, thinks_feels
  - Erfahrungs-B: Erlebtes Misstrauen gegenueber Anbietern
    → Nutze: EmpathyKernel.doubts, hears
  - Werte-B: Konkrete Kosten-Nutzen-Abwaegung im Alltag
    → Nutze: EmpathyKernel.decisionCriteria, says_does

Die Kamera-Regel bleibt bestehen, wird aber dem Gedankenlesen-Effekt untergeordnet:
Filmbar UND innerlich treffend > nur filmbar.
```

---

### 6.4 GAP 1: EmpathyBeliefDistiller (Neuer Agent)

**Datei:** `app/Ai/Agents/EmpathyBeliefDistiller.php`

**Zweck:** Aus einer EmpathyMap die 3 optimalen Kern-Glaubenssaetze fuer das Yes-Set destillieren.

**Input:** EmpathyMap (alle Felder), Industry, Product, TargetAudience
**Output:**
```
{
  reasoning: string,
  beliefs: [
    {
      layer: "environment",
      glaubenssatz: "Bei groesseren Anschaffungen...",
      kernAngst: "Fehlentscheidung",
      empathyQuellen: ["pains[0]", "barriers[1]", "thinks_feels[2]"],
      konfidenz: "beobachtet" | "wahrscheinlich" | "annahme"
    },
    {
      layer: "experience",
      glaubenssatz: "Im Autohaus wird nicht immer...",
      kernAngst: "Manipulation",
      empathyQuellen: ["hears[0]", "doubts[1]"],
      konfidenz: "wahrscheinlich"
    },
    {
      layer: "values",
      glaubenssatz: "Sonderausstattung klingt gut...",
      kernAngst: "Geldverschwendung",
      empathyQuellen: ["decision_criteria[0]", "gains[1]"],
      konfidenz: "beobachtet"
    }
  ]
}
```

**Integration in den Workflow:**
```
EmpathyMap vorhanden?
  → JA: EmpathyBeliefDistiller → Belief-Vorschlaege → User validiert → generate()
  → NEIN: User waehlt Beliefs manuell (wie bisher)
```

**Orchestrator-Anpassung:** Im ScriptOrchestratorAgent vor der Hauptgenerierung:
1. Wenn EmpathyMap vorhanden UND EmpathyBeliefDistiller aktiviert:
   - Destilliere optimale Beliefs
   - Priorisiere diese vor manuell gewaehlten Beliefs
2. Sonst: wie bisher

---

### 6.5 GAP 6: EbenenResonanz-Erweiterung fuer C-Teil-Sprachcharakter

**Datei:** `app/Support/EbenenResonanz.php`

**Neues Feld pro Ebene:**
```
cSprachrichtung: string
  - Environment: "Breit, allgemein — allgemein-menschliche Kaufvorsicht"
  - Experience: "Branchenspezifisch — volksnaher Branchenglaubenssatz"
  - Values: "Konkret, alltagsnah — wirtschaftlicher Pruefmassstab fuer den Alltag"
```

**Prompt-Integration:** Der C-Teil-Block im Prompt erhaelt pro Ebene eine spezifische Sprachanweisung.

---

### 6.6 GAP 7: EmpathyMap-Workflow-Differenzierung

**UI-Aenderungen:**
- Im Create-Formular: Hinweis-Box "Fuer optimale Ergebnisse: Verknuepfe eine Empathy Map"
- Im Create-Formular: Optional ein EmpathyMap-Dropdown (wie industryId/productId)
- In der Show-Seite: Badge "Empathie-optimiert" wenn EmpathyMap verknuepft war

**QualityEvaluator-Anpassung:**
- `empathy_alignment`-Kriterium von optional auf "empfohlen" hochstufen
- Bei fehlender EmpathyMap: Warnung im Evaluationsergebnis statt Ueberspringen

---

## 7. Abhaengigkeitsdiagramm der Massnahmen

```
GAP 2: DramaturgieProfile ──────┐
  ├── GAP 3: A-Staffelung ──────┤
  ├── GAP 4: D-Variation ───────┤── Phase 1 (Fundament)
  └── GAP 6: C-Sprachcharakter ─┘

GAP 5: B-Teil Gedankenlesen ────┐
GAP 7: EmpathyMap Workflow ─────┤── Phase 2 (Empathie-Integration)
                                │
GAP 1: EmpathyBeliefDistiller ──┘── Phase 3 (Automatische Destillation)
         └── abhaengig von GAP 7 (EmpathyMap muss verknuepfbar sein)
```

---

## 8. Erwartete Ergebnis-Verbesserung

| Metrik | Ohne Massnahmen | Nach Phase 1 | Nach Phase 2 | Nach Phase 3 |
|--------|----------------|-------------|-------------|-------------|
| Dramaturgische Kohaerenz | Zufaellig | Systematisch | Systematisch | Systematisch |
| Gedankenlesen-Effekt | Allgemein | Allgemein | Empathie-basiert | Empathie-destilliert |
| A-Teil-Progression | Einheitlich | Absteigend | Absteigend | Absteigend |
| D-Teil-Variation | Zufaellig | Systematisch | Systematisch | Systematisch |
| C-Teil-Alltagsnaehe | Anti-Akademik | Ebenenspezifisch | Ebenenspezifisch | Ebenenspezifisch |
| Empathy-Integration | Optional | Optional | Empfohlen | Automatisch |
| Reproduzierbarkeit | Niedrig | Mittel | Hoch | Sehr Hoch |
| "Woher weiss er das?" | Selten | Oefter | Haeufig | Standard |
