# Benchmark Copy Button — Design

## Ziel

Copy-Button im KI-Bewertungsbereich der Benchmark-Show-Seite, der pro benchmarktem Model die vollständigen Ergebnisse als KI-lesbaren Markdown in die Zwischenablage kopiert. Zweck: Text in Claude/ChatGPT einfügen zur Analyse und Optimierung des Workflows.

## Anforderungen

### Kopierter Inhalt (pro Model)
1. **Szenario-Kontext** — alle generierungsrelevanten Parameter: Branche, Produkt, Zielgruppe, Formalität, Kundenstimmung, Verkaufston, Sprechtyp, Beispielgröße, Beispielanzahl, Glaubenssätze (mit psychologischer Ebene)
2. **Generierte Wirklichkeiten** — alle 3 Wirklichkeiten mit je A/B/C/D Blöcken, gruppiert und erkennbar
3. **Generierungsmetriken** — Tokens, Kosten, Dauer, Qualitätsscore, Qualitätsdetails
4. **KI-Bewertung(en)** — Gesamtnote, 6 Einzelkriterien, Fazit; pro Evaluator

### UX-Verhalten
- **Position:** Im KI-Bewertungsbereich, pro Model-Spalte
- **Bewertungsbereich immer sichtbar** — Placeholder wenn keine Bewertung vorhanden
- **Standard-Klick:** Kopiert nur die Bewertung des aktiv ausgewählten Evaluator-Tabs
- **Sekundäre Option:** "Alle Bewertungen kopieren" — alle Evaluator-Bewertungen für dieses eine Model
- **Feedback:** Button-Icon wechselt zu Häkchen (~2 Sekunden)

## Textformat (Markdown)

```markdown
# Benchmark-Ergebnis: [Model-Name]

## Szenario
- **Branche:** ...
- **Produkt:** ...
- **Zielgruppe:** ...
- **Formalität:** Sie/Du
- **Kundenstimmung:** ...
- **Verkaufston:** ...
- **Sprechtyp:** ...
- **Beispielgröße:** ...

### Glaubenssätze
1. [Psychologische Ebene] "Text..."
2. ...

## Generierte Wirklichkeiten

### Wirklichkeit 1
- **A (Startsequenz):** "..."
- **B (Wahrnehmungsbrücke):** "..."
- **C (Volksglaubenssatz):** "..."
- **D (Bestätigungstag):** "..."

### Wirklichkeit 2
[gleiche Struktur]

### Wirklichkeit 3
[gleiche Struktur]

## Generierungsmetriken
- **Tokens:** X (Prompt) + Y (Completion)
- **Kosten:** $0.00XX
- **Dauer:** XXXXms
- **Qualitätsscore:** X.X/5
- **Qualitätsdetails:** JSON-valide ✓/✗, ABCD-Struktur ✓/✗, ...

## KI-Bewertung (Evaluator: [Model-Label])
- **Gesamtnote:** X.X/5
- **Ja-Zwang:** X/5
- **Belief-Stimmigkeit:** X/5
- **Natürlichkeit:** X/5
- **Zielgruppen-Passung:** X/5
- **Dramaturgie:** X/5
- **Formeltreue:** X/5

### Fazit
"..."
```

## Technische Architektur

### Ansatz: Livewire-Action + Alpine Clipboard

1. **Livewire `Show.php`:**
   - Neue public Methode: `copyResultText(int $resultId, bool $allEvaluations = false)`
   - Lädt Result mit Relationen (Szenario inkl. Beliefs, Industry, Product, TargetAudience, Evaluations)
   - Private Helper baut den Markdown-String
   - Dispatcht Browser-Event: `$this->dispatch('copy-to-clipboard', text: $text)`

2. **Blade-Template:**
   - KI-Bewertungsbereich wird immer gerendert (mit Placeholder ohne Bewertung)
   - Copy-Button pro Model-Spalte im Bewertungsbereich
   - Alpine `x-on:copy-to-clipboard.window` Listener → `navigator.clipboard.writeText()`
   - Button-Feedback via Alpine: Icon-Wechsel Kopieren → Häkchen für ~2s

### Keine neuen Dateien nötig
- Änderungen nur in `Show.php` und `show.blade.php`
- Kein neues Model, keine Migration, keine Route

## Entscheidungen

| Frage | Entscheidung | Begründung |
|---|---|---|
| Format | Markdown | KI-optimiert, strukturiert, universell lesbar |
| Text-Building | PHP (serverseitig) | Sauberer Zugriff auf Relationen, testbar |
| Scope "Alle" | Pro Model, nicht alle Models | User will einzelne Models analysieren |
| Placeholder | Bewertungsbereich immer sichtbar | Konsistente UX |
| Service-Klasse | Nein, Helper in Show.php | YAGNI |
