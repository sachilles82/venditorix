# Deep Gap-Analyse: Stufe 1 Theorie vs. Code-Implementierung

**Datum:** 25. Februar 2026
**Status:** Analyse abgeschlossen
**Methode:** 5 parallele Spezialisten-Agenten (StageAgent, Stage01WarmUpAgent, Orchestrator+Reframe, QualityEvaluator, Support-Klassen+Enums)

---

## 1. Executive Summary

Die Code-Implementierung der Stufe 1 ("Aufwaermphase und Vertrauensaufbau") ist ein **technisch ausgereiftes System**, das die Original-Theorie in vielen Bereichen uebertrifft -- ihr aber in fundamentalen psychologischen Prinzipien widerspricht oder sie ignoriert.

**Kernbefund in einem Satz:** Der Code weiss WIE man eine Wirklichkeit baut, aber nicht WARUM sie wirkt.

### Zahlen auf einen Blick

| Metrik | Wert |
|--------|------|
| Analysierte Code-Dateien | 20+ (5 Agents, 4 Support-Klassen, 6 Enums, 4 DTOs) |
| Theorie-Prinzipien geprueft | 20 (16 Kern + 4 aus Kap. 14) |
| Davon vollstaendig implementiert | 4 (20%) |
| Davon teilweise implementiert | 8 (40%) |
| Davon fehlend | 8 (40%) |
| Code-Innovationen ohne Theorie-Basis | 12+ |
| Kritische Gaps (Rot) | 6 |
| Mittlere Gaps (Gelb) | 7 + 3 aus Kap. 14 |
| Niedrige Gaps (Gruen) | 3 |

---

## 2. Die 16 Theorie-Prinzipien: Vollstaendige Checkliste

| Nr | Prinzip | Status | Abdeckung | Wo im Code | Kommentar |
|----|---------|--------|-----------|------------|-----------|
| 1 | **Weltmodell-Theorie** (Schnittmenge vergroessern) | FEHLEND | 0% | Nirgendwo | Kein Abschnitt erwaehnt Weltmodelle, Schnittmengen oder Ueberlappung |
| 2 | **A+B+C+D Syntax-Formel** | IMPLEMENTIERT | 95% | Stage01 Z.156-165, Schema | Vollstaendig mit Tabelle, Schema erzwingt 4 Teile |
| 3 | **Rapport/Spiegelneurone** (verbale Spiegelung) | TEILWEISE | 40% | Stage01 Z.83 ("Rapport") | Wort "Rapport" 1x erwaehnt, Spiegelneurone NIE. Anti-Akademik adressiert indirekt |
| 4 | **Gedankenlesen-Technik** ("Woher weiss der das?!") | WIDERSPRUCH | 30% | Stage01 Z.83 vs Z.113 | Z.83 sagt "Ja ERZWINGEN" -- Theorie sagt NICHT erzwingen sondern faszinieren |
| 5 | **Betriebstemperatur** (aufwaermen vor verkaufen) | FEHLEND | 0% | Nur Klassenname "WarmUp" | Metapher fehlt komplett im Prompt |
| 6 | **Kumulative Ja-Wirkung** (jedes Ja oeffnet weiter) | TEILWEISE | 60% | scriptContext Labels, JA-ZWANG-CHECK | Labels "Leichtes/Tieferes/Verbindendes Ja", aber psychologische Erklaerung fehlt |
| 7 | **Vermutungsrahmen als Schutz** | TEILWEISE | 50% | Stage01 Z.162, A-Teil | A-Teil = Vermutung, aber WARUM es Schutz ist wird nicht erklaert |
| 8 | **Empathie als Quelle** (Bottom-Up, "hoere in dich hinein") | FEHLEND | 0% | Nirgendwo | Komplett fehlend. Code ist Top-Down (Belief -> Reframe -> Output) |
| 9 | **"Aus allen Fakten"** (nicht nur Beliefs) | TEILWEISE | 40% | Kontextuelle Deduktion Z.195 | Fallback wenn Beliefs fehlen, aber NICHT als Normalprinzip |
| 10 | **Sicherheits-Pacing** (allgemein bleiben) | IMPLEMENTIERT | 80% | Abstraktions-Lift, Dritter-Person-Test, ThornMap | Gut umgesetzt durch ThornMap + Lift. Nur B-Teil nicht explizit geschuetzt |
| 11 | **5 Grundbeduerfnisse** (Profit/Sicherheit/Komfort/Ansehen/Freude) | FEHLEND | 0% | Nirgendwo explizit | Implizit in ThornMap-Clustern und Mood-Archetypen versteckt, aber nie benannt |
| 12 | **Aktiv-unterstuetzende Rolle** (Entscheidungshelfer) | FEHLEND | 0% | Stage01 Z.82 | Rolle = "Experte fuer Verkaufs-Kybernetik", nicht "Entscheidungshelfer" |
| 13 | **41 Typ-A Startsequenzen** | IMPLEMENTIERT | 100% | Stage01 Z.248-293 | Alle 41 vorhanden, ton-abhaengig gefiltert |
| 14 | **5 Typ-B Wahrnehmungskategorien** | MODIFIZIERT | 60% | Stage01 Z.180-188, Kamera-Regel | Nur 3 Techniken statt 5 Kategorien. "gefuehlt" und "Gedanken machen" sind VERBOTEN |
| 15 | **4 Typ-D Bestaetigungsschnipsel** | IMPLEMENTIERT | 100% | Stage01 Z.189-193 | Alle 4: oder?, nicht wahr?, stimmt's?, sehe ich das richtig? |
| 16 | **34 Beispiele als Stil-Referenz** | TEILWEISE | 30% | 9 Fallback + DB-Beispiele | 9 hardcodiert statt 34. Stil unterscheidet sich (technischer, strukturierter) |

---

## 3. Die 6 kritischsten Gaps

### Gap 1: "Ja erzwingen" vs. "Gedankenlesen" (KRITISCH)

**Der fundamentalste Widerspruch im gesamten System.**

Die Rollendefinition des Stage01WarmUpAgent (Zeile 82-83) lautet:

```
Deine Aufgabe: Verwandle negative Kundenbedenken (Beliefs) in "unbestreitbare Wirklichkeiten",
die ein unweigerliches "Ja" beim Kunden erzwingen und so massiv Vertrauen (Rapport) aufbauen.
```

Die Original-Lehre sagt das Gegenteil:

> "Bau vor jedem deiner Verkaufsgespraeche so viel Vertrauen wie moeglich auf, damit sich dein
> Gegenueber ernst genommen und verstanden fuehlt. Am besten kannst du das, indem du sozusagen
> 'seine Gedanken liest'."

| Aspekt | Code-Framing | Original-Lehre |
|--------|-------------|----------------|
| Ziel | "Ja ERZWINGEN" | "Gedanken LESEN" |
| Mechanismus | Truism so allgemein, dass Nein unmoeglich | Erleben so praezise spiegeln, dass Ja automatisch kommt |
| Kundenreaktion | "Stimmt wohl" (passiv) | "Woher weiss der das?!" (aktiv) |
| Optimierung auf | Unwiderspruchsfaehigkeit | Treffgenauigkeit |

**Auswirkung:** Der gesamte Generierungsprozess optimiert auf das falsche Ziel. Alle nachgelagerten Systeme (QualityEvaluator, Reasoning-Schritte, Schema) erben diesen Widerspruch.

**Betroffene Stellen:**
- Stage01WarmUpAgent Zeile 82-83 (Rollendefinition)
- Stage01WarmUpAgent Zeile 127 (Reasoning-Schritt 4: "JA-ZWANG-CHECK")
- QualityEvaluator Kriterium `ja_zwang` (prueft Unwiderspruchsfaehigkeit, nicht Treffgenauigkeit)

---

### Gap 2: Top-Down statt Bottom-Up (KRITISCH)

**Die Denkrichtung ist invertiert.**

```
ORIGINAL-METHODE (Bottom-Up):
  Eigene Erfahrung -> Gemeinsamkeiten finden -> Wirklichkeit bilden

  "Stell dir vor, du stehst im Autohaus, der Verkaeufer
   nennt einen Preis, und du denkst sofort: 'Das ist doch
   nicht der echte Preis, oder?' -- genau DAS fuehlt der Kunde"
  -> Formuliere diese gemeinsame Erfahrung als Frage

CODE-METHODE (Top-Down):
  Abstract Belief -> ReframeLogic -> Naturgesetz -> A+B+C+D

  "Der Listenpreis ist nie der echte Preis"
  -> belief_kern: INTRANSPARENZ
  -> naturgesetz: "Echte Transparenz entsteht..."
  -> Generiere Wirklichkeit
```

**Datenfluss im Code (ScriptOrchestratorAgent):**

```
Script.beliefs (DB) -> selectBeliefs() [1 pro Layer, product > industry > general]
   -> ReframeLogicAgent [belief_kern -> gegenteil -> naturgesetz_prinzip -> suggestion]
      -> Stage01WarmUpAgent [A+B+C+D mit "ZWINGENDER REFRAME-LOGIK"]
```

**Fehlender Schritt:** Die Original-Lehre fordert einen "10-Gemeinsamkeiten"-Schritt VOR der Formulierung. Dieser Empathie-Schritt fehlt komplett. `Grep`-Suche nach "Gemeinsamkeit" in `/app` liefert 0 Treffer.

**Betroffene Stellen:**
- ScriptOrchestratorAgent::selectBeliefs() (starre 1:1-Kopplung Belief -> Layer)
- ReframeLogicAgent (analytischer Prozess statt empathischer)
- Stage01WarmUpAgent Reasoning-Schritte (kein Empathie-Schritt, kein Gemeinsamkeiten-Schritt)

---

### Gap 3: "ZWINGENDE REFRAME-LOGIK" vs. "Volksglaubenssatz" (KRITISCH)

**Der C-Teil wird fundamental anders behandelt als die Theorie vorsieht.**

Die Theorie definiert den C-Teil als:
> "Volksglaubenssatz, den praktisch jeder unterschreiben kann"

Der Code macht daraus ein "Naturgesetz des Marktes":

StageAgent::formatLayerBeliefs() (Zeile 380-381):
```php
$line .= "\n   -> ZWINGENDE REFRAME-LOGIK (Nur dies fuer Teil C nutzen): \"{$belief->positive_reframe_logic}\"";
```

Stage01WarmUpAgent::instructions() (Zeile 93-94):
```
3. NUTZE DIE REFRAME-LOGIK ALS KOMPASS, NICHT ALS VORLAGE:
   [...] Verwandle sie in ein allgemeingueltiges "Naturgesetz des Marktes"
```

**Interner Widerspruch:** "KOMPASS, NICHT ALS VORLAGE" (Z.93) widerspricht direkt "ZWINGENDE REFRAME-LOGIK (Nur dies fuer Teil C nutzen)" (StageAgent Z.381). Zwei gegenlaeufige Anweisungen.

**ReframeLogicAgent Few-Shot-Beispiele klingen akademisch:**
```
"jede dauerhafte Geschaeftsbeziehung basiert auf dem Prinzip des gemeinsamen Mehrwerts"
"operative Souveraenitaet bedeutet, dass eine Veraenderung die Handlungsfaehigkeit nicht einschraenken darf"
```

Das ist das Gegenteil eines "Volksglaubenssatzes". Ein Volksglaubenssatz klingt wie: "Am Ende laeuft es besser, wenn beide was davon haben."

**Betroffene Stellen:**
- StageAgent::formatLayerBeliefs() Zeile 380-381
- ReframeLogicAgent System-Prompt (Zeile 35-67)
- ReframeLogicAgent Few-Shots (Zeile 84-115)
- Stage01WarmUpAgent Zeile 93-94

---

### Gap 4: Weltmodell-Theorie fehlt komplett (HOCH)

**Das psychologische Fundament der gesamten Methode ist nicht im Prompt.**

Die Theorie beschreibt das Kernprinzip so:

```
┌──────────────────┐     ┌──────────────────┐
│   Weltmodell     │     │   Weltmodell     │
│   des Kunden     ├─────┤   des Verkaeufers│
│                  │ GM  │                  │
└──────────────────┘     └──────────────────┘
                     GM = Gemeinsamkeiten,
                          Schnittmenge
```

> "Je groesser die Schnittmenge an Gemeinsamkeiten und Uebereinstimmungen zwischen den beiden
> Weltmodellen ist, desto vertrauter erscheint der Verkaeufer dem Kunden -- und desto weiter
> oeffnet sich der Kunde."

Im gesamten System-Prompt (200+ Zeilen) tauchen die Woerter "Weltmodell", "Schnittmenge" oder "Gemeinsamkeiten" NICHT auf. Die KI weiss nicht, WARUM die Technik funktioniert. Sie folgt der A+B+C+D-Formel mechanisch.

**Praktische Auswirkung:** Wenn die KI zwischen zwei formal korrekten Varianten waehlen muss, hat sie keinen Kompass:

Variante A (technisch korrekt, psychologisch leer):
> "Wahrscheinlich kennen Sie das auch, wenn Prospekte mit unterschiedlichen Zahlen auf dem Tisch liegen, weil echte Vergleichbarkeit nur dort entsteht, wo alle Fakten offen liegen, oder?"

Variante B (technisch korrekt UND psychologisch wirksam):
> "Wahrscheinlich haben Sie auch schon mal abends am Kuechentisch gesessen, die drei Angebote nebeneinander gelegt, und sich gefragt: Warum macht mir das eigentlich keiner einfach? -- weil echte Klarheit nur dort entsteht, wo jemand die Dinge so ordnet, dass man selbst die Antwort sieht, oder?"

Beide bestehen alle Code-Pruefungen. Nur B spiegelt das Kunden-Weltmodell.

---

### Gap 5: "Aus allen Fakten" vs. starre Belief-Kopplung (HOCH)

**Die Theorie gibt maximale Freiheit. Der Code gibt minimale.**

Original-Lehre:
> "Grundsaetzlich kannst du aus ALLEN Fakten unbestreitbare Wirklichkeiten bilden."

Code (ScriptOrchestratorAgent::selectBeliefs()):
```php
foreach (PsychologicalLayer::cases() as $layer) {
    $layerBeliefs = $beliefs->where('psychological_layer', $layer);
    $best = $layerBeliefs->sortBy(fn ($belief) => match ($belief->scope->value) {
        'product' => 0, 'industry' => 1, 'general' => 2,
    })->first();
    // Exakt 1 Belief pro Layer, product > industry > general
}
```

StageAgent::formatLayerBeliefs() erzwingt die Kopplung maximal:
```
-> ZWINGENDE REFRAME-LOGIK (Nur dies fuer Teil C nutzen): "..."
```

**Verengung:** 3 Beliefs aus der DB sind die EINZIGE Quelle. Die Theorie erlaubt ALLE Fakten -- inklusive freier Assoziationen, die nicht in den Beliefs stehen.

**Beispiel:** Fuer den Automobil-Kunden gaebe es vielleicht eine treffendere Gemeinsamkeit als "Der Listenpreis ist nie der echte Preis" -- z.B. "Jeder kennt dieses Gefuehl, wenn man zum ersten Mal einen Neuwagen riecht und sich fragt: Kann ich mir das wirklich leisten?" Dieses Erlebnis (Neuwagengeruch + Selbstzweifel) ist keine Belief-Antwort, sondern eine universelle Erfahrung. Die Code-Architektur schliesst solche freien Assoziationen aus.

---

### Gap 6: Vertrauen als EINZIGES Ziel fehlt (HOCH)

**Die Theorie ist unmissverstaendlich:**

> "Es ist vollkommen egal, wie schlau du bist, wie gut dein Produkt ist, wie unschlagbar
> dein Preis, du bist immer, immer, immer darauf angewiesen, dass dir dein Gegenueber
> ausreichendes Vertrauen entgegenbringt."

**Im Code:** Vertrauen wird als Nebeneffekt des "Ja-Erzwingens" behandelt. Der erste Satz im System-Prompt lautet: "Du bist ein Weltklasse-Experte fuer Verkaufs-Kybernetik" -- nicht: "Dein einziges Ziel ist Vertrauen."

Die Theorie sagt: ALLES ist Werkzeug fuer Vertrauen. Der Code behandelt Vertrauen als eines von vielen Qualitaetskriterien (neben Formeltreue, Ebenen-Kalibrierung, Reframe-Qualitaet, etc.).

---

## 4. Die 7 mittleren Gaps

### Gap 7: Betriebstemperatur-Metapher fehlt (MITTEL)

Die Theorie erklaert mit der Motor-Metapher, WARUM es mehrere Wirklichkeiten braucht und WARUM sie eskalieren muessen. Der Code nennt die Stufe "WarmUp", aber die Metapher selbst fehlt. Die KI weiss nicht, dass sie eine Temperatur ERHOEHEN soll, nicht eine Checkliste abhaken.

### Gap 8: Kumulative Ja-Wirkung nicht psychologisch erklaert (MITTEL)

Die Labels "Leichtes Ja / Tieferes Ja / Verbindendes Ja" in scriptContext() implementieren das Prinzip. Aber die BEGRUENDUNG fehlt: "Wirklichkeit 1 oeffnet die Tuer einen Spalt -> deshalb EINFACH. Zu viel Naehe wuerde die Tuer wieder zuschlagen."

### Gap 9: Vermutungsrahmen nur als Startsequenz, nicht als Schutz (MITTEL)

41 Startsequenzen sind vorhanden. Aber die psychologische Funktion -- Vermutungen schuetzen den Kunden vor Gesichtsverlust, sie laden ein statt zu fordern -- wird nicht erklaert. Die KI koennte assertive Formulierungen generieren ("Sie wissen sicherlich...").

### Gap 10: Rapport/Spiegelneurone nur als Stichwort (MITTEL)

Das Wort "Rapport" taucht 1x auf (Stage01 Z.83). Spiegelneurone werden NIE erwaehnt. Die Theorie fordert aktive sprachliche Spiegelung -- gleiche Woerter, Redewendungen, Geschichten wie der Kunde. Der Code hat einen Anti-Akademik-Filter (KEINE Berater-Sprache), aber keinen Mechanismus fuer aktives Spiegeln der Kundensprache.

### Gap 11: Progressive emotionale Tiefe vereinfacht (MITTEL)

Die Theorie beschreibt 5 Stufen: Beobachtung -> Erfahrung -> persoenlicher Wunsch -> Schmerz -> Identifikation. Der Code komprimiert auf 3 Layer: Environment -> Experience -> Values. Die Stufen "persoenlicher Wunsch", "Schmerz" und "Identifikation" werden in "Values" zusammengefasst.

### Gap 12: Authentizitaets-Pruefung fehlt als eigenstaendiges Konzept (MITTEL)

Die Theorie sagt: "Bleib der Verkaeufer der du in Wirklichkeit bist." Der Code hat Anti-Akademik (Vermeidung von Falschem), aber keine Authentizitaets-PRUEFUNG (Forderung nach Echtem). Ein Text kann formal korrekt, Dornen-frei und Kamera-Regel-konform sein und trotzdem "nach KI klingen".

### Gap 13: Nur 9 statt 34 Stil-Referenzen (MITTEL)

3 Fallback-Szenarien x 3 Wirklichkeiten = 9 Beispiele. Die Theorie hat 34 Beispiele, die Breite und Natuerlichkeit zeigen. Zusaetzlich: DB-Beispiele haben schwaches Reasoning ("Belief X als Grundlage. Startsequenz variiert.") vs. Fallback-Beispiele mit vollstaendiger WARUM-KETTE. Das trainiert der KI oberflaechlicheres Reasoning an, wenn DB-Beispiele geladen werden.

---

## 5. Code-Innovationen (nicht in der Theorie)

Der Code geht in vielen Bereichen WEIT ueber die Theorie hinaus:

| Nr | Innovation | Beschreibung | Bewertung |
|----|-----------|-------------|-----------|
| 1 | **Kamera-Regel** | Filmbare Szenen (Ort+Handlung+Gegenstand) statt abstrakter Verben im B-Teil | Exzellent -- macht den B-Teil konkret und erlebbar |
| 2 | **Logik-Bruecke** | Kausale Scharniere (weil/denn/da) zwischen B und C. Mangel-Gesetz-Formel | Exzellent -- verwandelt lose Saetze in Beweis-Urteil-Kette |
| 3 | **3-Ebenen-Architektur** | Umwelt/Erfahrung/Werte mit tonaler Differenzierung (kuehl->pragmatisch->warm) | Sehr gut -- erzeugt dramaturgisches Crescendo |
| 4 | **Dornen-Blacklist** | PsychologicalThornMap: 5 Cluster (GELD/ZEIT/VERTRAUEN/RISIKO/KOMPLEXITAET), auto-extrahiert | Exzellent -- verhindert, dass die KI den Schmerzpunkt wiederholt |
| 5 | **Anti-Akademik-Filter** | 16 verbotene Berater-Woerter + Fuchs-Alternativen + Stammtisch-Test + 12-Jaehrigen-Test | Sehr gut -- operationalisiert "natuerliches Deutsch" |
| 6 | **ReframeLogicAgent** | Eigener Agent: belief_kern -> gegenteil -> naturgesetz_prinzip -> suggestion | Gut, aber C-Teil wird zu akademisch (s. Gap 3) |
| 7 | **QualityEvaluatorAgent** | Blindbewertung, 9 Kriterien, 7 FUCHS-REJECT Regeln, Resonanz-Zertifizierung | Sehr gut -- systematische Qualitaetssicherung |
| 8 | **Mood-Amplification** | 7 Stimmungen x harte Constraints (Satzlaenge, Fuellwoerter, Fokus-Teil, Archetyp) | Gut -- aber 420 moegliche Kombinationen sind komplex |
| 9 | **FuchsIntensitaet** | 5 Stufen psychologischer Verdichtung (Nominalisierungsdichte, Kamera-Schaerfe) | Overengineering -- Theorie kennt nur 1 Level |
| 10 | **SalesTone mit RhythmMap** | 4 Tonalitaeten x 3 Ebenen -> automatische Laengensteuerung | Gut -- aber 12 Kombinationen ohne Theorie-Basis |
| 11 | **EbenenResonanz** | Tonfall-Profile mit Marker-Woertern und verbotenen Woertern pro Ebene | Sehr gut gegen KI-Homogenisierung |
| 12 | **Reasoning-Pflicht** | 7-Punkte Chain-of-Thought vor Generierung mit WARUM-KETTE | Sehr gut -- erzwingt strukturiertes Denken |

---

## 6. QualityEvaluator: Fehlende Pruefkriterien

Der QualityEvaluatorAgent hat 9 Kriterien und 7 REJECT-Regeln. Es fehlen:

### 6.1 Nicht gepruefte Theorie-Prinzipien

| Theorie-Prinzip | Evaluator-Abdeckung | Was fehlt |
|----------------|---------------------|-----------|
| Gedankenlesen-Effekt | **NICHT ABGEDECKT** | Kein Kriterium misst die Tiefe des emotionalen Treffers |
| Vermutungsrahmen | 30% (nur via formeltreue) | Assertive A-Teile werden nicht abgestraft |
| Grundbeduerfnis-Trigger | **NICHT ABGEDECKT** | Kein Feld dokumentiert, welches Beduerfnis angesprochen wird |
| Sicherheits-Pacing | 40% (via REJECT #3) | "Allgemein gehalten" vs. "persoenlich konfrontierend" nicht unterschieden |
| Vertrauen als Ziel | 40% (via reframe_qualitaet) | Vertrauen wird nicht als primaeres Ziel geprueft |

### 6.2 Fehlende Schema-Felder

- **`fuchs_rejects: array`** -- Die 7 REJECT-Regeln werden geprueft, aber nirgends strukturiert erfasst. Ergebnis verschwindet im Freitext-Summary.
- **`per_wirklichkeit_scores`** -- Alle 3 Wirklichkeiten werden als Einheit bewertet. Schwaechen einzelner Wirklichkeiten werden im Durchschnitt verwaschen.
- **`gedankenlesen_score`** -- Kein Feld fuer den wichtigsten Theorie-Effekt.
- **`triggered_needs`** -- Kein Feld fuer Grundbeduerfnis-Zuordnung.

### 6.3 Fehlende Few-Shot-Beispiele

Der QualityEvaluator hat **KEINE** Few-Shot-Beispiele fuer die Bewertung. Die `messages()`-Methode liefert nur eine einzige User-Message:
```php
return [new Message('user', 'Bewerte die Texte anhand der strengen Fuchs-Kriterien.')];
```

Zum Vergleich: Der Stage01WarmUpAgent hat 3 ausfuehrliche Fallback-Szenarien. Die fehlenden Evaluator-Beispiele machen die Bewertung inkonsistent.

---

## 7. Datenfluss: Code vs. Theorie

### Code-Datenfluss (IST)

```
Script (DB) mit vorab gespeicherten Beliefs
  |
  v
ScriptOrchestratorAgent::generate()
  |
  +-- selectBeliefs(): 1 Belief pro PsychologicalLayer
  |     Priorisierung: product > industry > general
  |     STARRE 1:1-KOPPLUNG
  |
  +-- enrichBeliefsWithReframeLogic()
  |     Fuer jeden Belief OHNE positive_reframe_logic:
  |       ReframeLogicAgent::prompt()
  |         belief_kern -> gegenteil -> naturgesetz_prinzip -> suggestion
  |         NUR suggestion wird gespeichert
  |
  +-- Stage01WarmUpAgent::prompt()
        scriptContext(): Formatiert Beliefs + Reframe als Prompt-Kontext
          "ZWINGENDE REFRAME-LOGIK (Nur dies fuer Teil C nutzen)"
        instructions(): 200+ Zeilen System-Prompt
        messages(): Few-Shot-Beispiele
        schema(): JSON-Schema mit A/B/C/D + Reasoning
        |
        v
      3 Wirklichkeiten (je A+B+C+D)
        |
        v
      QualityEvaluatorAgent (optionale Blindbewertung)
```

### Theorie-Datenfluss (SOLL)

```
User gibt Kontext ein (Branche, Produkt, Zielgruppe)
  |
  v
"Welche Bedenken haben Ihre Kunden?" (User-Input)
  |
  v
"10 Gemeinsamkeiten"-Methode (EMPATHIE-SCHRITT)   <-- FEHLT IM CODE
  "Hoere in dich hinein, denke an deine Suche zurueck"
  10 universelle Gemeinsamkeiten sammeln
  Die Gemeinsamkeiten sind die QUELLE
  |
  v
"Aus ALLEN Fakten Wirklichkeiten bilden"           <-- EINGEENGT IM CODE
  Frei aus allen gesammelten Fakten
  Nicht an einzelne Beliefs gebunden
  |
  v
2-3 Wirklichkeiten in A+B+C+D formulieren          <-- IMMER 3 IM CODE
  C-Teil: "Volksglaubenssatz"                       <-- "NATURGESETZ" IM CODE
  Progressive emotionale Tiefe
  EINZIGES Ziel: Vertrauen aufbauen
```

---

## 8. Support-Klassen & Enums: Theorie-Mapping

### Klassen die Theorie implementieren (korrekt)

| Klasse | Theorie-Prinzip | Bemerkung |
|--------|----------------|-----------|
| PsychologicalThornMap | Sicherheits-Pacing | 5 Cluster operationalisieren "allgemein bleiben" als Wort-Blacklist |
| FuchsVokabular | Natuerliches Deutsch / Authentizitaet | 16 verbotene Berater-Woerter + Alternativen |
| ExampleSize | A+B+C+D Laengensteuerung | Teil D bleibt immer kurz (theorie-konform) |

### Klassen die Theorie reinterpretieren

| Klasse | Was die Theorie sagt | Was der Code macht |
|--------|---------------------|-------------------|
| PsychologicalLayer | "2-3 gleichwertige Wirklichkeiten" | 3 hierarchische Ebenen mit Pflicht-Progression |
| EbenenResonanz | "Progressive Tiefe" (implizit) | Tonfall-Profile mit Marker/Forbidden-Woertern pro Ebene |

### Klassen ohne Theorie-Basis (reine Innovation)

| Klasse | Funktion | Overengineering? |
|--------|----------|-----------------|
| FuchsIntensitaet | 5 Stufen psychologischer Verdichtung | JA -- 5 Stufen auf 3 reduzierbar |
| CustomerMood (7) | Harte Format-Constraints pro Stimmung | TEILWEISE -- sinnvoll, aber 420 Kombinationen |
| SalesTone (4) | 4 Tonalitaeten mit RhythmMap | TEILWEISE -- rhythmMap erzeugt kuenstliche Komplexitaet |
| MoodConstraints | DTO mit fillerWordAllowance Float | FRAGLICH -- ob KI Float-Wert sinnvoll interpretiert |
| IntensityProfile | DTO fuer Intensitaetssteuerung | JA -- an FuchsIntensitaet gekoppelt |
| EbenenProfil | DTO fuer Ebenen-Konfiguration | OK -- DTOs sind strukturell sinnvoll |

### Fehlende Theorie-Elemente in Support-Klassen

| Theorie-Element | Status im Code |
|----------------|---------------|
| 5 Grundbeduerfnisse (Profit/Sicherheit/Komfort/Ansehen/Freude) | NICHT als Enum oder Klasse. Implizit in ThornMap-Clustern und Mood-Archetypen |
| 5 Typ-B Wahrnehmungskategorien (gesehen/erlebt/gehoert/gefuehlt/Gedanken) | NICHT als Enum. Durch Kamera-Regel auf 3 Techniken reduziert |
| 4 Bestaetigungstags | Im Prompt erwaehnt, aber nicht als Enum erzwungen |
| 2-3 Wirklichkeiten-Flexibilitaet | Code erzwingt IMMER 3 (eine pro Layer) |

---

## 9. Interne Widersprueche im Code

### Widerspruch 1: "KOMPASS" vs. "ZWINGEND"

Stage01WarmUpAgent Zeile 93-94:
```
NUTZE DIE REFRAME-LOGIK ALS KOMPASS, NICHT ALS VORLAGE
```

StageAgent::formatLayerBeliefs() Zeile 380-381:
```
ZWINGENDE REFRAME-LOGIK (Nur dies fuer Teil C nutzen)
```

Das Wort "ZWINGEND" + "Nur dies" steht in direktem Widerspruch zu "KOMPASS, NICHT ALS VORLAGE".

### Widerspruch 2: ReframeLogicAgent vs. Anti-Akademik-Filter

ReframeLogicAgent erzeugt akademische Naturgesetze:
```
"operative Souveraenitaet bedeutet, dass eine Veraenderung die Handlungsfaehigkeit
nicht einschraenken darf"
```

FuchsVokabular verbietet genau solche Sprache (und Woerter wie "Mehrwert", "Expertise", "innovativ"). Der ReframeLogicAgent produziert Sprache, die der Anti-Akademik-Filter im naechsten Schritt bekaempft.

### Widerspruch 3: Kamera-Regel vs. Theorie-B-Kategorien

Theorie: 5 B-Kategorien inkl. "gefuehlt" und "Gedanken machen"
Code: Kamera-Regel VERBIETET "gefuehlt", "Gedanken", "bemerken", "spueren"

Der Code verschaerft bewusst -- aber erklaert nicht, dass er von der Theorie abweicht.

---

## 10. Reasoning-Schritte: Code vs. Theorie

### Im Code (7 Schritte):

1. Dornen-Blacklist identifizieren
2. Hoehere Wahrheit als Naturgesetz formulieren
3. Konkretes Szenario (Kamera-Regel)
4. JA-ZWANG-CHECK
5. BRUECKEN-LOGIK
6. EBENEN-KALIBRIERUNG & GEFAELLE-CHECK
7. WARUM-KETTE (belief_kern, gegenteil, naturgesetz_prinzip)

### Von der Theorie gefordert, aber FEHLEND:

0. **GEMEINSAMKEITEN FINDEN** (VOR allem anderen): "Versetze dich in den Kunden. Was wuerdest DU fuehlen? Liste 5 Erlebnisse auf, die DU mit dem Kunden teilst."
4b. **GEDANKENLESEN-CHECK** (nach JA-ZWANG): "Wuerde der Kunde denken 'Woher weiss der das?!' oder nur hoeflich nicken?"
8. **GRUNDBEDUERFNIS-ZUORDNUNG**: "Welches der 5 Grundbeduerfnisse wird hier bedient?"
9. **BETRIEBSTEMPERATUR-CHECK**: "Waermt diese Wirklichkeit auf oder versucht sie zu verkaufen?"
10. **AUTHENTIZITAETS-CHECK**: "Klingt das wie ein ECHTER Mensch oder wie eine KI?"

---

## 11. Kombinatorische Komplexitaet

Der Code hat ein Matrix-System aufgebaut, das die Theorie nicht vorsieht:

```
5 Intensitaetsstufen x 7 Stimmungen x 4 Tonalitaeten x 3 Groessen x 3 Ebenen
= 1.260 theoretische Kombinationen
```

Davon sind viele Kombinationen unklar oder widerspruchlich:
- Was passiert bei "Empathetic Tone + Genervter Kunde"?
- Was hat Vorrang: Mood-Constraint (max 8 Woerter) oder EbenenResonanz (Values: max 25 Woerter)?
- Wie interagieren fillerWordAllowance und FuchsIntensitaet?

Die Theorie kennt EIN Verfahren mit EINER Methode. Die Komplexitaet des Codes ist eine Produktisierungs-Entscheidung, keine Theorie-Anforderung.

---

## 12. Fehlende Kapitel-14-Prinzipien: Realitaets-Synchronisation

Die bisherige Analyse (aus der Vorgaenger-Datei `2026-02-25-stufe1-theorie-vs-implementierung.md`, Kapitel 14) enthaelt drei weitere Prinzipien und ein Meta-Pattern, die in der Deep-Analyse gesondert geprueft werden muessen.

### 12.1 Das "Sicherheits-Pacing" (14.1) -- Detailpruefung

**Theorie (14.1):**
> "Man darf den Kunden zu Beginn nicht direkt auf seine individuellen Probleme ansprechen, da die
> Gefahr gross ist, dass er sich angegriffen fuehlt und sich wehrt."

**Konkretes Beispiel aus der Theorie:**
- FALSCH: "Haben Sie Probleme mit Ihren Kosten?" (direkter Angriff)
- RICHTIG: "In Ihrer Branche ist es ja so, dass man heute genau hinschauen muss, wo Kosten gespart werden koennen, ohne die Qualitaet zu opfern, nicht wahr?" (allgemeine Realitaet)

**Im Code:** Das Sicherheits-Pacing ist durch PsychologicalThornMap (Wort-Blacklists) und Abstraktions-Lift (Dritter-Person-Test) implementiert. ABER: Es gibt keinen expliziten Prompt-Abschnitt, der das MUSTER "allgemeine Realitaet statt individueller Angriff" beschreibt. Die Dornen-Blacklist verhindert die WOERTER, nicht das MUSTER. Eine Wirklichkeit koennte dornen-frei sein und trotzdem zu direkt auf individuelle Probleme abzielen.

**Status:** Teilweise abgedeckt (Mechanik ja, Muster-Erklaerung nein).

### 12.2 Das "Beduerfnisse-Pacing" (14.2) -- Kritische Luecke

**Theorie (14.2):**
> "Vertrauen entsteht dadurch, dass der Verkaeufer zeigt, dass er die Grundbeduerfnisse des
> Kunden versteht. Fuer die Aufwaermphase sollten die Truisms eines dieser 5 Felder triggern:
> 1. Profit  2. Sicherheit  3. Komfort  4. Ansehen  5. Freude"

**Die "Fuchs-Strategie" -- ein konkreter UI/Architektur-Vorschlag:**
> "Bevor der Verkaeufer den 'Start-Knopf' fuer das Skript drueckt, waehlt er in der Venditorix-UI
> aus: 'Was ist die groesste Sorge des Kunden?'. Waehlt er 'Sicherheit', generiert der Agent
> Truisms, die das Beduerfnis nach Risikofreiheit spiegeln."

**Im Code:** Die 5 Grundbeduerfnisse existieren NIRGENDS explizit:
- Kein Enum `Grundbeduerfnis`
- Kein UI-Feld "groesste Sorge des Kunden"
- Kein Schema-Feld `triggered_need`
- Kein Reasoning-Schritt "Welches Grundbeduerfnis wird bedient?"

Die Theorie schlaegt vor, dass der USER vor der Generierung das primaere Beduerfnis waehlt -- das waere ein neues Feld auf dem Script-Model (z.B. `primary_need`), das an den Agent weitergereicht wird. Dieser Architektur-Vorschlag ist im Code nicht umgesetzt.

**Implizite Abbildung:** Die PsychologicalThornMap-Cluster (GELD, ZEIT, VERTRAUEN, RISIKO, KOMPLEXITAET) aehneln den 5 Grundbeduerfnissen, aber die Zuordnung ist verschoben:
- GELD ~ Profit (teilweise)
- RISIKO ~ Sicherheit (teilweise)
- KOMPLEXITAET ~ Komfort (teilweise)
- VERTRAUEN ~ kein direktes Pendant
- ZEIT ~ kein direktes Pendant
- **Ansehen** ~ KEIN Cluster
- **Freude** ~ KEIN Cluster

**Status:** Nicht implementiert. Weder als explizites Konzept noch als UI-Element.

### 12.3 Die "Aktiv-Unterstuetzende Rolle" (14.3) -- Fehlende Positionierung

**Theorie (14.3):**
> "Der Verkaeufer ist nicht ein 'Aufschwaetzer', sondern jemand, der dem Kunden hilft, eine
> Entscheidung zu treffen, weil Menschen vor Entscheidungen zoegern."

**SaaS-Logik-Beispiel aus der Theorie:**
> "Ich kann mir vorstellen, dass Sie eine so wichtige Investition erst pruefen, wenn Sie sich
> absolut sicher sind, nicht wahr?"

**Im Code:** Die Rollendefinition (Stage01WarmUpAgent Z.82) lautet:
```
Du bist der "Venditorix Strategie-Fuchs", ein Weltklasse-Experte fuer Verkaufs-Kybernetik.
```

Das positioniert die KI als **Technik-Experten**, nicht als **Entscheidungshelfer**. Die Theorie sagt: "Wir bauen Vertrauen auf, indem wir uns als Entscheidungshelfer positionieren." Das ist eine fundamental andere Haltung.

Das Beispiel aus 14.3 zeigt auch ein Muster, das im Code-Output selten vorkommt: Die Wirklichkeit drueckt **Empathie fuer den Entscheidungsprozess** aus ("so wichtige Investition erst pruefen"), nicht nur eine allgemeine Marktbeobachtung.

**Status:** Nicht implementiert. Die Rollendefinition widerspricht dem Prinzip.

### 12.4 "Realitaets-Synchronisation" (14.4) -- Fehlendes Meta-Pattern

**Theorie (14.4):**
> "Das Muster fuer die Aufwaermphase ist nicht 'nett sein', sondern 'Realitaets-Synchronisation':
> 1. Pacing einer unbestreitbaren, allgemeinen Realitaet -- damit der Kunde nicht in den Abwehrmodus geht.
> 2. Triggern eines der 5 Grundbeduerfnisse -- Sicherheit ist hier der staerkste Vertrauensanker."

Das ist das **Meta-Pattern**, das die gesamte Stufe 1 zusammenfasst. Es reframt die Aufwaermphase von "Vertrauen aufbauen" (vage) zu "Realitaets-Synchronisation" (praezise, zweiteilig).

**Im Code:** Der System-Prompt beschreibt die Aufgabe als "Beliefs in Wirklichkeiten verwandeln". Das Meta-Pattern "Realitaets-Synchronisation" taucht nirgends auf. Die zweiteilige Struktur (allgemeine Realitaet + Grundbeduerfnis) ist nicht als Leitprinzip formuliert.

**Was das im Prompt aendern wuerde:** Statt:
```
Verwandle negative Kundenbedenken (Beliefs) in "unbestreitbare Wirklichkeiten",
die ein unweigerliches "Ja" beim Kunden erzwingen
```

Koennte dort stehen:
```
Synchronisiere die Realitaet des Kunden mit deiner eigenen, indem du:
1. Eine allgemein gueltige, unbestreitbare Realitaet seiner Branche aussprichst
2. Dabei eines seiner Grundbeduerfnisse (Sicherheit, Profit, Komfort, Ansehen, Freude) triggerst
Ergebnis: Der Kunde fuehlt sich verstanden und oeffnet sich.
```

**Status:** Nicht implementiert. Das Meta-Pattern fehlt komplett.

### 12.5 Aktualisierte Theorie-Checkliste (erweitert um Kap. 14)

| Nr | Prinzip | Status | Quelle |
|----|---------|--------|--------|
| 1-16 | (siehe Kapitel 2 dieser Analyse) | -- | Kap. 1-13 der Vorgaenger-Analyse |
| **17** | **Sicherheits-Pacing als Muster** (nicht nur Wort-Vermeidung) | TEILWEISE | Kap. 14.1 |
| **18** | **Beduerfnisse-Pacing** (UI-Auswahl + Agent-Steuerung) | FEHLEND | Kap. 14.2 |
| **19** | **Aktiv-Unterstuetzende Rolle** (Entscheidungshelfer-Positionierung) | FEHLEND | Kap. 14.3 |
| **20** | **Realitaets-Synchronisation** (Meta-Pattern der Stufe 1) | FEHLEND | Kap. 14.4 |

---

## 13. Zusammenfassung: Die zentrale Erkenntnis

```
ORIGINAL-LEHRE:  Empathie -> Gemeinsamkeiten -> "Gedankenlesen" -> Vertrauen
                 |
                 "Fuehle, was der Kunde fuehlt"
                 "Finde die gemeinsamen Erlebnisse"
                 "Formuliere sie als Vermutung"
                 "Der Kunde denkt: 'Woher weiss der das?!'"

CODE:            Belief -> Analyse -> Reframe -> Naturgesetz -> Wirklichkeit
                 |
                 "Nimm den Belief"
                 "Extrahiere Dornen"
                 "Generiere Reframe-Logik"
                 "Formuliere Naturgesetz"
                 "Baue A+B+C+D"

LUECKE:          Der Code hat die METHODE, aber nicht die SEELE.
                 Die Methode erzeugt korrekte Wirklichkeiten.
                 Die Seele erzeugt treffende Wirklichkeiten.
```

---

## 13. Priorisierte Handlungsempfehlungen

### Prioritaet 1: Prompt-Korrekturen (hoechste Wirkung, geringer Aufwand)

**1a. Rollendefinition aendern** (Stage01WarmUpAgent Z.82-83)
- VON: "Ja beim Kunden ERZWINGEN"
- ZU: "Vertrauen aufbauen, indem du die Gedanken des Kunden liest"

**1b. Psychologisches Ziel als Praeambel** (neuer Abschnitt am Prompt-Anfang)
- Weltmodell-Konzept (Schnittmenge vergroessern)
- Betriebstemperatur-Metapher
- "Dein EINZIGES Ziel ist Vertrauen"

**1c. "ZWINGEND" durch "RICHTUNGS-IMPULS" ersetzen** (StageAgent Z.381)
- Loest den internen Widerspruch mit "KOMPASS, NICHT VORLAGE"

**1d. Gedankenlesen-Check als Reasoning-Schritt** (nach JA-ZWANG-CHECK)
- "Wuerde der Kunde 'Woher weiss der das?!' denken -- oder nur hoeflich nicken?"

### Prioritaet 2: Architektur-Erweiterungen (hohe Wirkung, mittlerer Aufwand)

**2a. Gemeinsamkeiten-Schritt vor Generierung** (neuer Agent oder Reasoning-Erweiterung)
- "Liste 5 universelle Erlebnisse auf, die DU mit dem Kunden teilst"
- Empathie als QUELLE, nicht Belief als einzige Quelle

**2b. ReframeLogicAgent: Volksglaubenssatz statt Naturgesetz**
- Few-Shots ueberarbeiten: weg von "operativer Souveraenitaet" hin zu "am Ende laeuft es besser, wenn beide was davon haben"
- System-Prompt: "Volksglaubenssatz" statt "Naturgesetz des Marktes"

**2c. QualityEvaluator: Gedankenlesen-Kriterium ergaenzen**
- Neues 10. Kriterium: `gedankenlesen_effekt` (1-5)
- Few-Shot-Beispiele fuer den Evaluator
- Strukturiertes `fuchs_rejects` Array im Schema

### Prioritaet 3: Theorie-Alignment (mittlere Wirkung, geringer Aufwand)

**3a. 5 Grundbeduerfnisse als Enum + UI-Feld + Schema-Dimension** (aus Kap. 14.2)
- Neues Enum `Grundbeduerfnis` (Profit, Sicherheit, Komfort, Ansehen, Freude)
- Neues Feld `primary_need` auf Script-Model (User waehlt VOR Generierung)
- Schema-Feld `triggered_need` pro Wirklichkeit
- Reasoning-Schritt: "Welches Grundbeduerfnis wird hier bedient?"
- Agent-Steuerung: Wenn User "Sicherheit" waehlt, generiert Agent Truisms mit Risikofreiheits-Fokus

**3b. "Realitaets-Synchronisation" als Meta-Pattern in den Prompt** (aus Kap. 14.4)
- Ersetze "Beliefs in Wirklichkeiten verwandeln" durch das zweiteilige Muster:
  1. Pacing einer allgemeinen Realitaet (Abwehrmodus vermeiden)
  2. Triggern eines Grundbeduerfnisses (Vertrauensanker setzen)

**3c. Wirklichkeiten-Anzahl flexibilisieren**
- 2-3 statt immer genau 3
- Theorie-konform

**3d. Doku-Beispiele als Stil-Referenz**
- 5-10 der besten 34 Doku-Beispiele als "Stil-Anker" in den Prompt

**3e. Sicherheits-Pacing als Muster-Instruktion** (aus Kap. 14.1)
- Nicht nur Dornen-Woerter vermeiden, sondern das MUSTER erklaeren:
  "FALSCH: 'Haben Sie Probleme mit Ihren Kosten?' (Angriff)"
  "RICHTIG: 'In Ihrer Branche muss man heute genau hinschauen...' (allgemeine Realitaet)"

---

## Anhang: Datei-Referenzen

| Datei | Analysiert von | Relevanz |
|---|---|---|
| `docs/venditorix-nk-pos-stufe-01-aufwaermphase.md` | Alle Agenten | Theoretische Grundlage |
| `app/Ai/Agents/StageAgent.php` | Agent 1 | Abstrakte Basis, alle Prompt-Bausteine |
| `app/Ai/Agents/Stage01WarmUpAgent.php` | Agent 2 | Haupt-Generator Stufe 1, System-Prompt |
| `app/Ai/Agents/ScriptOrchestratorAgent.php` | Agent 3 | Orchestrierung, Belief-Selektion |
| `app/Ai/Agents/ReframeLogicAgent.php` | Agent 3 | Reframe-Logik, Naturgesetz-Generierung |
| `app/Ai/Agents/QualityEvaluatorAgent.php` | Agent 4 | 9 Kriterien, 7 REJECT-Regeln |
| `app/Support/PsychologicalThornMap.php` | Agent 1+5 | 5 Dornen-Cluster |
| `app/Support/FuchsVokabular.php` | Agent 5 | 16 verbotene Berater-Woerter |
| `app/Support/FuchsIntensitaet.php` | Agent 5 | 5 Intensitaetsstufen |
| `app/Support/EbenenResonanz.php` | Agent 1+5 | Tonfall-Profile pro Layer |
| `app/Enums/ExampleSize.php` | Agent 5 | Kurz/Mittel/Lang Constraints |
| `app/Enums/CustomerMood.php` | Agent 5 | 7 Stimmungen + MoodConstraints |
| `app/Enums/SalesTone.php` | Agent 5 | 4 Tonalitaeten + RhythmMap |
| `app/Enums/PsychologicalLayer.php` | Agent 5 | 3 Ebenen |
| `app/Enums/Formality.php` | Agent 5 | Sie/Du |
| `app/Enums/SpeechType.php` | Agent 5 | 10 Gespraechstypen |
