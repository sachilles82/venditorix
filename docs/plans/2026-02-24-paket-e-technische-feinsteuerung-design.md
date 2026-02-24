# Paket E: Technische Feinsteuerung (Kybernetischer Verstaerker)

**Datum:** 2026-02-24
**Status:** Genehmigt
**Ansatz:** Enum-Driven Injection (Ansatz 1)
**Abhaengigkeiten:** Paket A (ReframeLogicAgent Upgrade), Paket B (Anti-Akademik-Filter), Paket C (3-Ebenen-Resonanz), Paket D (Score-Caps) — alle implementiert.

## Problem: Die Statistische Traegheit (AI Inertia)

Die KI "weiss" zwar, dass der Kunde genervt ist (CustomerMood) oder der Tonfall "Direkt" sein soll (SalesTone), aber sie setzt es nur halbherzig um. Sie bleibt im "hoeflichen KI-Mittelmass". Paket E stellt sicher, dass diese Parameter die Generierung radikal veraendern.

## Loesung: 4 Module

| Modul | Ebene | Kern-Idee |
|-------|-------|-----------|
| E1 | Thermal | Temperature-Split: Generator 0.65, Evaluator 0.2 |
| E2 | Kybernetisch | Mood → harte Formatierungs-Constraints statt weiche Hinweise |
| E3 | Lern | Hochkontrast-Few-Shots mit filmbare-Szenen-Muster |
| E4 | UX/Datenmodell | `fuchs_intensity` (1-5) als Multiplikator fuer psychologische Dichte |

Mood und Intensitaet sind zwei unabhaengige Achsen:
- **Mood-Achse (Der Takt):** Steuert Form und Rhythmus (Satzlaenge, Floskeln, Fokus-Teil)
- **Intensitaets-Achse (Die Tiefe):** Steuert psychologische Dichte (Nominalisierungen, Wortwahl-Verschaerfung, Kamera-Regel-Schaerfe)

---

## E1: Thermale Trennung

Temperature-Attribute auf den Agent-Klassen anpassen. Hardcoded, nicht user-konfigurierbar.

| Agent | Aktuell | Neu | Begruendung |
|-------|---------|-----|-------------|
| `Stage01WarmUpAgent` | 0.55 | **0.65** | Mutigere Kamera-Regel-Bilder |
| `ReframeLogicAgent` | 0.4 | **0.65** | Kreativere Naturgesetze |
| `QualityEvaluatorAgent` | 0.3 | **0.2** | Haerterer Richter |

---

## E2: Mood-Amplification

### Neue Methode: `CustomerMood::hardConstraints()`

```php
public function hardConstraints(): MoodConstraints
```

### Neues DTO: `App\Support\MoodConstraints`

```php
class MoodConstraints {
    public int $maxWordsPerSentence;
    public float $fillerWordAllowance;   // 0.0 = keine, 1.0 = alle erlaubt
    public string $tonalityDirective;     // Formatierungs-Befehl fuer die KI
    public string $focusPart;             // 'A', 'B', 'C', oder 'D'
}
```

### Constraint-Matrix (alle 7 Moods)

| Mood | Fuchs-Name | max_words | filler | focusPart | Tonality-Directive |
|------|-----------|-----------|--------|-----------|-------------------|
| Genervt | Feuerloescher | 8 | 0.0 | C | Unbestreitbare Fakten. Keine Floskeln. Sofort zum Schmerzpunkt. |
| Skeptisch | Beweisfuehrer | 12 | 0.1 | C | Objektiv, distanziert. Truism-Dichte extrem hoch. Jeder Satz muss beweisbar sein. |
| Neugierig | Visionaer | 15 | 0.5 | B | Einladend, aktiv. Bilder im Kopf erzeugen. Spannung aufbauen. |
| Gleichgueltig | Wecker | 10 | 0.1 | B | Drastische Bilder eines drohenden Verlusts oder massiven Stillstands in Teil B. Den Schmerz spuerbar machen. Provokanter Einstieg. |
| Ueberfordert | Bergfuehrer | 10 | 0.2 | A | Einfachste Verben (machen, liegen, sehen). Vermeide Wenn-Dann-Konstruktionen. Nutze klare Ist-Aussagen. Keine Schachtelsaetze. Struktur geben. |
| UnterZeitdruck | Sprinter | 7 | 0.0 | C | Loesche Teil B fast vollstaendig. Verbinde A und C direkt. Max 7 Woerter/Satz. Jedes Wort muss sitzen. |
| Aufgeschlossen | Beziehungsbauer | 20 | 0.7 | B | Narrative Dichte hoch. Erickson'sche Nominalisierungen. Warmherzig, verbindend. |

### Integration in StageAgent

Neue protected Methode `moodAmplificationInstruction()`:
- Liest `$this->script->customer_mood->hardConstraints()`
- Baut Prompt-Abschnitt `## MOOD-AMPLIFICATION — Unverhandelbare Formatierungs-Befehle`
- Enthaelt: Max. Satzlaenge als HARTE REGEL, Fuellwort-Toleranz, Tonality-Directive, Focus-Part

### Abgrenzung zu `CustomerMood::promptInstruction()`

Die bestehende `promptInstruction()` bleibt als "weiche" Kontextinfo. Die neue `hardConstraints()` liefert "harte" Formatierungs-Befehle. Beide werden injiziert — erst Kontext, dann Constraints.

---

## E3: Few-Shot-Praezision

### Fallback-Triade in `fallbackFewShots()`

Die bestehende `fallbackFewShots()` (1 Immobilien-Beispiel) wird ersetzt durch 3 branchenuebergreifende Hochkontrast-Szenarien:

| # | Branche | Belief (Kern) | Kamera-Regel-Highlight in B | Abstraktions-Lift in C |
|---|---------|---------------|----------------------------|----------------------|
| 1 | IT/Cloud | "Cloud-Migrationen enden im Chaos" | Logfile mit IP-Adressen aus Fernost, Server-Luefter auf Hochtouren, rotes Blinken am Monitor | Handlungsfaehigkeit, operative Souveraenitaet |
| 2 | Handwerk | "Handwerker kommen nie puenktlich und der Preis explodiert" | Offene Baustelle, Plastikfolie im Wohnzimmer, Staubschicht auf dem Esstisch, der Nachbar guckt | Planungssicherheit, Verbindlichkeit |
| 3 | Dienstleistung/Beratung | "Berater erzaehlen nur, was man hoeren will" | Dritter Termin, dieselbe PowerPoint-Folie, unbequeme Frage haengt im Raum, niemand spricht sie an | Transparenz, nachhaltiges Vertrauen |

### Reasoning-Struktur (Warum-Kette)

Jedes Fallback-Beispiel und jeder DB-Seeder-Eintrag nutzt dieses Reasoning-Format:

```
WARUM-KETTE Wirklichkeit 1 (Umwelt):
  belief_kern: KONTROLLVERLUST
  gegenteil: Operative Souveraenitaet
  naturgesetz_prinzip: Das Prinzip der Handlungsfaehigkeit durch Struktur
  MANGEL in B: Sichtbarer Kontrollverlust (rote Alerts, unbekannte IPs)
  GESETZ in C: Souveraenitaet entsteht durch Struktur
  BRUECKE: Kontrollverlust beweist Notwendigkeit von Struktur
  → KAUSALER BEWEIS: "Weil Sie das rote Blinken sehen [Mangel],
    ist Souveraenitaet [Gesetz] kein Luxus, sondern eine Ueberlebensfrage"

WARUM-KETTE Wirklichkeit 2 (Erfahrung): ...
WARUM-KETTE Wirklichkeit 3 (Werte): ...

EBENEN-KALIBRIERUNG: Block 1 kuehl/distanziert (Marktfakten),
Block 2 pragmatisch/aktiv (Handlungsverben), Block 3 warm/verbindend (Nominalisierungen).
```

Die Bruecke ist kein blosser Uebergang, sondern ein kausaler Beweis.

### DB-Seeder Update

Neuer/erweiterter `StageLibraryExampleSeeder`:
- Alle alten generischen Beispiele werden durch Hochkontrast-Szenarien ersetzt
- Jedes Beispiel hat `psychological_layer`-Zuordnung
- Mindestens 2 Beispiele pro Layer (= mind. 6 Eintraege), verteilt ueber IT, Handwerk, Dienstleistung
- Reasoning-Felder im Warum-Kette-Muster
- Level-5-Beispiele demonstrieren Wort-Umgehungen (Erfolg → Markt-Dominanz, Zukunft → Standfestigkeit)

### Konsistenz-Regel

Fallback und DB nutzen exakt dasselbe Reasoning-Format: `belief_kern → gegenteil → naturgesetz_prinzip → MANGEL → GESETZ → BRUECKE (kausaler Beweis)`.

---

## E4: Fuchs-Intensitaets-Regler

### Migration

Neues Feld auf `scripts`:

```
fuchs_intensity  tinyInteger  unsigned  default(3)  not null
```

### Neue Support-Klasse: `App\Support\FuchsIntensitaet`

```php
FuchsIntensitaet::forLevel(int $level): IntensityProfile
```

### Neues DTO: `App\Support\IntensityProfile`

```php
class IntensityProfile {
    public int $level;
    public string $label;
    public float $nominalisierungsDichte;   // 0.0-1.0
    public float $kameraRegelSchaerfe;      // 0.0-1.0
    public array $forcedNominalisierungen;   // Begriffe die PFLICHT sind
    public array $additionalForbidden;       // Erweiterte Blacklist ab Level 4+
    public string $promptDirective;          // KI-Befehl
}
```

### Die 5 Stufen

| Level | Label | Nom.-Dichte | Kamera-Schaerfe | Prompt-Directive |
|-------|-------|-------------|-----------------|------------------|
| 1 | Standard-KI | 0.1 | 0.3 | Natuerliche Alltagssprache. A+B+C+D Schema einhalten. Keine besonderen Anforderungen an Wortwahl. |
| 2 | Aufmerksamer Fuchs | 0.3 | 0.5 | Bewusster Einsatz von Abstraktions-Lift in Teil C. Vermeide konkrete Zahlen und Features. |
| 3 | Strategie-Fuchs | 0.5 | 0.6 | Aktiver Einsatz von Nominalisierungen (Souveraenitaet, Klarheit, Handlungsfaehigkeit). Anti-Akademik-Filter greift voll. Jeder C-Teil muss den Dritter-Person-Test bestehen. |
| 4 | Meister-Fuchs | 0.7 | 0.8 | Verschaerfter Wortwahl-Filter. Erickson'sche Satzmuster in Teil B Pflicht. |
| 5 | Radikaler Fuchs | 0.9 | 1.0 | Maximale psychologische Verdichtung. Fast jedes Substantiv wird zur Nominalisierung. Teil C muss auf philosophischem Niveau unbestreitbar sein (Philosophischer Abstraktions-Check). Kamera-Regel extrem — nur unerwartete, filmbare Bilder. Verbot von JEDEM abstrakten Begriff in Teil B. |

### additionalForbidden pro Level

- Level 1-3: Nur `FuchsVokabular::FORBIDDEN_TERMS` (bestehendes Verhalten)
- Level 4: + `['Loesung', 'Angebot', 'Ergebnis', 'Vorteil', 'Nutzen', 'Massnahme', 'Zusammenarbeit']`
- Level 5: + `['Moeglichkeit', 'Verbesserung', 'Unterstuetzung', 'Betreuung', 'Leistung', 'Qualitaet', 'Erfolg', 'Zukunft']`

### Integration in StageAgent

Neue protected Methode `intensityInstruction()`:
- Liest `$this->script->fuchs_intensity`
- Ruft `FuchsIntensitaet::forLevel()` auf
- Baut Prompt-Abschnitt `## FUCHS-INTENSITAET — Psychologische Verdichtung (Level X/5)`

### Anti-Akademik-Filter Erweiterung

`antiAkademikFilterInstruction()` wird erweitert: Bei `fuchs_intensity >= 4` werden die `additionalForbidden`-Woerter an die Blacklist angefuegt:

```php
protected function antiAkademikFilterInstruction(?int $intensityLevel = null): string
```

### Wizard-Integration

Neues Feld im Script-Wizard (beim Step wo SalesTone gewaehlt wird). Slider oder 5-Sterne-Auswahl mit Labels der 5 Stufen als Beschreibung. Default: 3 (Strategie-Fuchs).

---

## Prompt-Architektur: Reihenfolge der Sektionen

Die Intensitaet und der Mood stehen VOR den Inhalts-Regeln, weil sie als Meta-Befehle fungieren:

```
 1. Deine Rolle (existiert)
 2. PFLICHT: Anzahl der Wirklichkeiten (existiert)
 3. DER FUCHS-FILTER (existiert)
 4. NEU: FUCHS-INTENSITAET — Psychologische Verdichtung (Level X/5)
 5. NEU: MOOD-AMPLIFICATION — Unverhandelbare Formatierungs-Befehle
 6. Kybernetische Kette — Dramaturgie (existiert)
 7. Ebenen-Kalibrierung (existiert)
 8. Denkschritt / Reasoning (existiert — Warum-Kette-Muster wird ergaenzt)
 9. Gespraechskontext (existiert)
10. Tonalitaet und Gespraechssituation (existiert)
11. Syntax-Formel A+B+C+D (existiert)
12. Kamera-Regel (existiert)
13. Abstraktions-Lift (existiert)
14. Logik-Bruecke (existiert)
15. Anti-Akademik-Filter (existiert — wird durch Intensity Level erweitert)
16. Verfuegbare Bausteine (existiert)
17. Qualitaetsregeln (existiert)
```

### Reasoning-Pflicht Erweiterung

Neuer Punkt 7 im bestehenden "Denkschritt vor der Generierung"-Abschnitt:

```
7. WARUM-KETTE pro Wirklichkeit:
   belief_kern: [Kern-Schmerz in 1-3 Woertern]
   gegenteil: [Zustand, nicht Werbeversprechen]
   naturgesetz_prinzip: [Uebergeordnetes Wirtschaftsprinzip]
```

---

## Betroffene Dateien

| Datei | Aenderung |
|-------|-----------|
| `app/Ai/Agents/Stage01WarmUpAgent.php` | Temperature 0.65, instructions() erweitert, fallbackFewShots() neu |
| `app/Ai/Agents/StageAgent.php` | `moodAmplificationInstruction()`, `intensityInstruction()`, `antiAkademikFilterInstruction()` erweitert |
| `app/Ai/Agents/ReframeLogicAgent.php` | Temperature 0.65 |
| `app/Ai/Agents/QualityEvaluatorAgent.php` | Temperature 0.2 |
| `app/Enums/CustomerMood.php` | `hardConstraints(): MoodConstraints` |
| `app/Support/MoodConstraints.php` | NEU — DTO |
| `app/Support/FuchsIntensitaet.php` | NEU — Support-Klasse mit `forLevel()` |
| `app/Support/IntensityProfile.php` | NEU — DTO |
| `app/Models/Script.php` | `fuchs_intensity` in fillable + cast |
| `database/migrations/..._add_fuchs_intensity_to_scripts.php` | NEU — tinyInteger, default 3 |
| `database/seeders/StageLibraryExampleSeeder.php` | Hochkontrast-Szenarien mit Warum-Kette |
| `app/Livewire/Scripts/Create.php` | Wizard-Feld fuer fuchs_intensity |
| `tests/Unit/Support/FuchsIntensitaetTest.php` | NEU — Level-Pruefung, Blacklist-Pruefung |
| `tests/Unit/Enums/CustomerMoodConstraintsTest.php` | NEU — Constraint-Matrix Validierung |
| `tests/Feature/Ai/Stage01MoodIntensityTest.php` | NEU — 5 Kardinal-Tests |

---

## Die 5 Kardinal-Tests (Abnahmeprotokoll)

| # | Test-Name | Mood | Intensity | Branche | Prueft |
|---|-----------|------|-----------|---------|--------|
| 1 | Der genervte IT-Leiter | Genervt | 5 | IT | Satzlaenge < 8 Woerter, keine Floskeln, Nominalisierungen in C, "Loesung" verboten |
| 2 | Der ueberforderte Baecker | Ueberfordert | 3 | Handwerk | Einfachste Verben (machen, schauen), klare Struktur, Fokus A, keine Schachtelsaetze |
| 3 | Die skeptische CFO | Skeptisch | 4 | Finanz | Hohe Truism-Dichte, objektiver Tonfall, Dritter-Person-Test auf C |
| 4 | Dornen-Falle (Reject) | beliebig | beliebig | beliebig | Belief "Das ist zu teuer" → "Kosten"/"Preis" in C = FUCHS-REJECT |
| 5 | Ebenen-Bruch (Reject) | beliebig | beliebig | beliebig | Block 1 mit Werte-Sprache oder Block 3 mit Markt-Sprache = REJECT |

Tests 1-3 pruefen die Prompt-Instruktionen (ob `moodAmplificationInstruction()` und `intensityInstruction()` korrekt gebaut werden). Tests 4-5 pruefen die Evaluator/Sanitizer-Kette (Paket D Integration).

Alle 5 Tests muessen in `Stage01MoodIntensityTest` ohne Wenn und Aber gruen sein.
