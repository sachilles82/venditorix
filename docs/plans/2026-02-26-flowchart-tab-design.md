# Flowchart-Tab Design

## Ziel

Neuer Tab "Flowchart" in `workflow.blade.php` mit zwei separaten vertikalen Flowcharts, die den gesamten Generierungsprozess in einfacher, menschlicher Sprache visualisieren. Kein Code - nur Schritte, Inputs, Entscheidungen und Ergebnisse.

## Technik

Pure HTML/CSS/Tailwind. Kein JavaScript noetig. Karten, Pfeile via CSS-Borders/Pseudo-Elemente, Rauten via rotierte Divs. Dark-Mode unterstuetzt.

## Tab-Position

Nach "Uebersicht", vor "Script-Flow". ID: `flowchart`, Label: `Flowchart`, Icon: `arrows-right-left`.

## Visuelle Elemente

| Element | Darstellung | Farbe |
|---------|-------------|-------|
| Startkarte | Abgerundete Pille | Blau (blue-500) |
| Prozesskarte | Abgerundetes Rechteck, Schatten | Weiss/Zinc-900 |
| Grosse Prozesskarte | Wie oben, mit Sub-Liste | Amber/Purple je nach Kontext |
| Entscheidung (Raute) | 45-Grad rotiertes Quadrat | Gelb (yellow-400) |
| Endkarte | Abgerundete Pille | Gruen (emerald-500) |
| Verbindungspfeile | Vertikale Linie + Pfeilspitze | Zinc-300/Zinc-600 |
| Rueckwaerts-Pfeil (Korrektur) | Gestrichelte Linie + Label | Orange-400 |
| Ja/Nein Labels | Badge an Pfeil | Gruen/Rot |

## Flowchart 1: Script-Erstellung

### Schritte

1. **START: User gibt Daten ein** (blau)
   - "Der Nutzer fuellt ein Formular aus: Branche, Produkt, Zielgruppe, Stimmungslage, Ansprache-Stil und 3 Glaubenssaetze (typische Kundenbedenken)."
   - Inputs: Branche, Produkt, Zielgruppe, Stimmung, Ton, Glaubenssaetze

2. **Script & Stage werden erstellt**
   - "Das System legt ein neues Script an und erstellt eine 'Stage' (Stufe 1: Aufwaermphase). Status: Wartend."

3. **Job wird in die Warteschlange gestellt**
   - "Die Generierung wird als Hintergrund-Auftrag gestartet. Der Nutzer muss nicht warten - die Seite aktualisiert sich automatisch."

4. **Orchestrator bereitet Kontext vor** (amber, gross)
   - "Der Orchestrator (Dirigent) bereitet alles vor, was der KI-Agent braucht:"
   - Sub-Schritte:
     - "Glaubenssaetze werden umgedeutet (Reframe): Aus jedem negativen Bedenken wird eine positive Perspektive abgeleitet"
     - "Falls vorhanden: Empathie-Karte wird geladen (Aengste, Sehnsuechte, Zweifel des Kunden)"
     - "Glaubenssaetze werden nach emotionaler Resonanz sortiert"
     - "Pro psychologischer Ebene (Umgebung, Erfahrung, Werte) wird genau ein Glaubenssatz ausgewaehlt"

5. **KI-Agent generiert Wirklichkeiten** (lila, gross)
   - "Der Stage01-Agent erhaelt seine Anweisungen und generiert 3 'unbestreitbare Wirklichkeiten'. Jede besteht aus 4 Teilen:"
   - Sub-Schritte:
     - "A (Startsequenz): Weicher Einstieg ('Vermutlich kennen Sie das...')"
     - "B (Wahrnehmungsbruecke): Konkrete, filmbare Szene aus dem Kundenalltag"
     - "C (Volksglaubenssatz): Universelle Wahrheit / Naturgesetz als positive Umdeutung"
     - "D (Bestaetigungstag): Abschluss-Frage ('...oder?', '...nicht wahr?')"

6. **Qualitaetspruefer bewertet** (gruen)
   - "Ein zweiter KI-Agent prueft die generierten Texte auf 9 Kriterien: Gedankenlesen-Effekt, Natuerlichkeit, Zielgruppen-Passung, Dramaturgie, Formel-Treue u.v.m. Ergebnis: Score von 1-5."

7. **Hard-Cap Pruefung** (rot-umrandet)
   - "Automatische Disqualifikation bei groben Fehlern: Berater-Sprache ('optimieren', 'Expertise'), falsche Reihenfolge der Bloecke, fehlende Szene im B-Teil, oder negative Worte im C-Teil."

8. **ENTSCHEIDUNG: Bestanden?** (Raute)
   - "Score >= 4.0 UND keine Hard-Cap Verletzung?"
   - Ja -> Schritt 10
   - Nein -> Schritt 9

9. **Korrektur-Anweisung wird erstellt** (orange)
   - "Das System baut eine detaillierte Korrektur-Anweisung: Was war schlecht? Welche Hard-Caps wurden verletzt? Falls Empathie-Score zu niedrig: Konkrete Reparatur-Hinweise."
   - Hinweis: "Maximal 2 Korrekturversuche. Danach wird das beste Ergebnis verwendet."
   - Pfeil zurueck zu Schritt 5

10. **Ergebnis wird gespeichert** (gruen)
    - "Die 12 Textbausteine (3 Wirklichkeiten x 4 Teile) werden in der Datenbank gespeichert. Kosten und Token-Verbrauch werden protokolliert."

11. **ENDE: Script ist fertig** (gruen)
    - "Der Nutzer sieht die fertigen Wirklichkeiten. Falls alle Stufen fertig: Script-Status = Komplett."

## Flowchart 2: Benchmark (A/B-Testing)

### Schritte

1. **START: User erstellt Benchmark** (blau)
   - "Der Nutzer waehlt ein Testszenario und mehrere KI-Modelle aus (z.B. GPT-4, Claude, Gemini), um zu vergleichen welches die besten Wirklichkeiten generiert."

2. **Pro Modell: Auftrag gestartet**
   - "Fuer jedes ausgewaehlte Modell wird parallel ein eigener Generierungs-Auftrag erstellt. Alle laufen gleichzeitig."

3. **Temporaeres Script aus Szenario**
   - "Aus dem Testszenario (Branche, Produkt, Glaubenssaetze) wird ein temporaeres Script zusammengebaut - nur fuer diesen Test."

4. **KI-Agent generiert** (lila)
   - "Jedes Modell generiert seine Version der Wirklichkeiten. Kein Korrektur-Durchlauf - jedes Modell bekommt nur einen Versuch."

5. **Schnell-Bewertung** (gruen)
   - "Die generierten Texte werden automatisch auf Qualitaet geprueft: Struktur, Tonalitaet, Dornen-Woerter. Ergebnis: Qualitaets-Score pro Modell."

6. **ENTSCHEIDUNG: Alle Modelle fertig?** (Raute)
   - Nein -> Warten
   - Ja -> Schritt 7

7. **Experten-Bewertung (Batch)** (amber, gross)
   - "Wenn alle Modelle fertig sind, werden ALLE Ergebnisse gemeinsam einem Bewertungs-KI vorgelegt. So kann die KI direkt vergleichen. Bewertung auf 9 Kriterien + Ranking."

8. **ENDE: Ergebnisse mit Vergleich** (gruen)
   - "Der Nutzer sieht eine Vergleichstabelle: Welches Modell hat den besten Score? Wo liegen Staerken und Schwaechen? Kosten pro Modell?"

## Layout

- Zwei Flowcharts nebeneinander auf Desktop (lg:grid-cols-2), untereinander auf Mobile
- Jeder Flowchart hat eine eigene Ueberschrift mit Badge (blau fuer Script, emerald fuer Benchmark)
- Trennlinie (border-r) zwischen den beiden auf Desktop
