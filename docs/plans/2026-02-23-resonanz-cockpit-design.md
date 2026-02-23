# Resonanz-Cockpit (Stufe 1) — Design

**Status:** APPROVED
**Datum:** 2026-02-23
**Branch:** feature/kybernetik-update-stufe1

## Ziel

Vollstaendige Implementierung der 3-Ebenen-Logik in Stufe 1 mit rhythmischer Laengensteuerung, visuellem Resonanz-Cockpit im Flyout, intelligentem Begriffs-Radar (Vorbereitung Stufe 5) und automatisierter Resonanz-Zertifizierung.

## 1. Datenbank-Aenderungen

### 1.1 Neue Migration: Resonanz-Felder auf `stage_blocks`

```
stage_blocks:
  + is_resonance_certified  BOOLEAN  DEFAULT false
  + detected_vague_terms     JSON     NULLABLE
  + fuchs_ritterschlag       TEXT     NULLABLE
```

- `is_resonance_certified`: Hybrid — initial vom QualityEvaluatorAgent gesetzt, manuell durch User toggle-bar
- `detected_vague_terms`: KI-erkannte abstrakte Begriffe pro Block (merged mit statischer Basisliste im Frontend)
- `fuchs_ritterschlag`: Begruendung des Evaluators bei Zertifizierung

### 1.2 Migration: `example_size` aus `script_stages` entfernen

```
script_stages:
  - example_size  (DROP COLUMN)
```

`example_count` bleibt bestehen.

## 2. SalesTone-Enum Erweiterungen

### 2.1 `rhythmMap()` — Rhythmische Laengensteuerung

Gibt pro PsychologicalLayer die ExampleSize zurueck:

| SalesTone   | Fuchs-Name    | Environment (Umwelt) | Experience (Erfahrung) | Values (Werte) |
|-------------|---------------|----------------------|------------------------|----------------|
| Direct      | Fuchssprung   | Kurz                 | Kurz                   | Kurz           |
| Balanced    | Faehrtenleser | Mittel               | Kurz                   | Lang           |
| Empathetic  | Goldener Bau  | Lang                 | Mittel                 | Lang           |
| Analytical  | Zahlenleser   | Mittel               | Mittel                 | Lang           |

```php
public function rhythmMap(): array
{
    return match ($this) {
        self::Direct     => [
            PsychologicalLayer::Environment => ExampleSize::Kurz,
            PsychologicalLayer::Experience  => ExampleSize::Kurz,
            PsychologicalLayer::Values      => ExampleSize::Kurz,
        ],
        self::Balanced   => [
            PsychologicalLayer::Environment => ExampleSize::Mittel,
            PsychologicalLayer::Experience  => ExampleSize::Kurz,
            PsychologicalLayer::Values      => ExampleSize::Lang,
        ],
        self::Empathetic => [
            PsychologicalLayer::Environment => ExampleSize::Lang,
            PsychologicalLayer::Experience  => ExampleSize::Mittel,
            PsychologicalLayer::Values      => ExampleSize::Lang,
        ],
        self::Analytical => [
            PsychologicalLayer::Environment => ExampleSize::Mittel,
            PsychologicalLayer::Experience  => ExampleSize::Mittel,
            PsychologicalLayer::Values      => ExampleSize::Lang,
        ],
    };
}
```

### 2.2 `fuchsName()` — UI-Branding

```php
public function fuchsName(): string
{
    return match ($this) {
        self::Direct     => 'Fuchssprung',
        self::Balanced   => 'Faehrtenleser',
        self::Empathetic => 'Goldener Bau',
        self::Analytical => 'Zahlenleser',
    };
}
```

### 2.3 ExampleSize-Enum

Bleibt als interner Datentyp bestehen. `promptInstruction()` wird weiterhin vom Agent genutzt. Keine DB-Spalte mehr.

## 3. Agent-Aenderungen

### 3.1 Stage01WarmUpAgent

- **Constructor**: `$exampleSize` Parameter entfaellt. `$exampleCount` bleibt.
- **instructions()**: Statt einer fixen `$sizeInstruction` werden drei Laengen-Anweisungen generiert (eine pro Layer), abgeleitet aus `$this->script->sales_tone->rhythmMap()`.
- **exampleCount** fest 3 (1 pro Layer) wenn ueber Rhythmus-Mapping generiert.

Prompt-Struktur:

```
Block 1 (Umwelt-Ebene):
  [ExampleSize fuer Environment aus rhythmMap -> promptInstruction()]

Block 2 (Erfahrungs-Ebene):
  [ExampleSize fuer Experience aus rhythmMap -> promptInstruction()]

Block 3 (Werte-Ebene):
  [ExampleSize fuer Values aus rhythmMap -> promptInstruction()]
```

### 3.2 QualityEvaluatorAgent

Schema-Erweiterung:

```php
'recommends_certification' => $schema->boolean()->required(),
'detected_vague_terms' => $schema->array()->items($schema->string())->required(),
'syntax_valid' => $schema->boolean()->required(),
```

KO-Kriterien fuer `recommends_certification = true`:
- `overall_score >= 4.5`
- `syntax_valid == true` (A+B+C+D Formel korrekt)
- Kein Einzelscore unter 4.0

Instructions-Erweiterung:
- Anweisung zur Erkennung abstrakter/vager Begriffe (Nominalisierungen)
- Anweisung zur Pruefung der psychologischen Temperatur-Steigerung (Ebene 1-3)
- Zertifizierungs-Empfehlung basierend auf KO-Kriterien

### 3.3 ScriptOrchestratorAgent

Belief-Selektion (3-Ebenen-Logik):
- Waehlt exakt 1 Belief pro PsychologicalLayer
- Priorisierung: Manuelle User-Zuordnung > Produktspezifisch > Branchenspezifisch > Allgemein
- Relevanz zum Script-Kontext (Industry, Product)
- Output: 3 Beliefs als strukturierter Kontext an Stage01WarmUpAgent

Parameter-Aenderungen:
- `resolveAgent()`: `$exampleSize` Parameter entfaellt, `$exampleCount` bleibt
- `generate()`: `$exampleSize` Parameter entfaellt, `$exampleCount` bleibt

## 4. VagueTerms Helper + Begriffs-Radar

### 4.1 `App\Support\VagueTerms`

```php
class VagueTerms
{
    private const BASE_TERMS = [
        'Qualitaet', 'Service', 'Sicherheit', 'Vertrauen',
        'Zuverlaessigkeit', 'Kompetenz', 'Erfahrung', 'Flexibilitaet',
        'Innovation', 'Nachhaltigkeit', 'Partnerschaft', 'Mehrwert',
        'Zufriedenheit', 'Professionalitaet', 'Transparenz',
        'zeitnah', 'schnell', 'guenstig', 'hochwertig', 'optimal',
    ];

    public static function allForBlock(StageBlock $block): array
    {
        return array_unique(array_merge(
            self::BASE_TERMS,
            $block->detected_vague_terms ?? [],
        ));
    }
}
```

### 4.2 Frontend-Highlighting (Alpine.js)

- VagueTerms-Liste wird als JSON data-Attribut an Alpine-Komponente uebergeben
- Alpine scannt Block-Text und wrapped matching Woerter in `<span class="vague-term">`
- CSS: `underline decoration-wavy decoration-yellow-400`
- Tooltip bei Hover: "Achtung: Abstrakter Begriff. In Stufe 5 (Konkretisierung) hinterfragen!"

## 5. Resonanz-Cockpit UI (show.blade.php Flyout)

### 5.1 Vertikale Layer-Leiter

Farbige `border-left` pro Example-Group basierend auf PsychologicalLayer:

| Layer       | Icon | Border-Klasse            | Glow (wenn zertifiziert)                          |
|-------------|------|--------------------------|----------------------------------------------------|
| Environment | 🌍   | `border-l-4 border-sky-500`    | —                                                  |
| Experience  | 💡   | `border-l-4 border-orange-500` | —                                                  |
| Values      | ❤️   | `border-l-4 border-amber-500`  | `bg-amber-50/50 shadow-md shadow-amber-200/30` (light) / `bg-amber-900/10 shadow-md shadow-amber-500/10` (dark) |

Glow-Effekt nur wenn `is_resonance_certified = true` auf dem Block.

### 5.2 Resonanz-Zertifikat Badge + Toggle

- Goldenes Siegel-Icon oben rechts im Example-Group Header
- Leuchtet gold (amber) wenn `is_resonance_certified = true`, zinc wenn false
- Klickbar: Livewire-Action `toggleCertification(int $exampleIndex)`
- Toggelt `is_resonance_certified` fuer alle 4 Blocks einer Beispiel-Gruppe
- Tooltip bei manuellem Setzen: "Du markierst diese Faehrte als meisterhaft. Waidmannsheil!"

### 5.3 Regenerate-Buttons vereinfacht

- Regenerate-Dropdowns (kurz/mittel/lang) werden durch einzelne Buttons ersetzt
- Laenge wird automatisch ueber SalesTone rhythmMap bestimmt

## 6. GenerateScriptStage Job

### 6.1 Anpassungen

- `example_size` Referenzen entfernen
- `example_count` bleibt

### 6.2 Zertifizierungs-Flow (synchron nach Generierung)

1. Blocks werden generiert und gespeichert (wie bisher)
2. QualityEvaluatorAgent wird fuer die generierten Blocks aufgerufen
3. Ergebnis wird ausgewertet:
   - `recommends_certification` → `is_resonance_certified` auf den Blocks setzen
   - `detected_vague_terms` → auf den jeweiligen Blocks speichern
   - `fuchs_ritterschlag` → Evaluator-Begruendung auf den Blocks speichern

## 7. Entfernung von `example_size`

Betroffene Stellen:
- `ScriptStage` Model: `example_size` aus `$fillable` und `casts()` entfernen
- `ScriptOrchestratorAgent`: `$exampleSize` Parameter aus `resolveAgent()` und `generate()` entfernen
- `Stage01WarmUpAgent`: `$exampleSize` Constructor-Parameter entfernen
- `Scripts\Show`: `example_size` Referenzen in Regenerate-Methoden anpassen
- `GenerateScriptStage` Job: `example_size` Referenzen entfernen
- Migration: Spalte `example_size` aus `script_stages` droppen
- Tests: Alle Tests die `example_size` nutzen anpassen
- Views: Regenerate-Dropdowns vereinfachen

## 8. Testing-Strategie

### Bestehende Tests anpassen:
- `Stage01WarmUpAgentTest`: `$exampleSize` Parameter entfernen, Rhythmus-Mapping testen

### Neue Tests:
- `SalesToneTest`: `rhythmMap()` und `fuchsName()` fuer alle 4 Werte
- `VagueTermsTest`: `allForBlock()` merged Basisliste + KI-detected
- `QualityEvaluatorAgentTest`: Schema enthaelt `recommends_certification`, `detected_vague_terms`, `syntax_valid`
- `GenerateScriptStageTest`: Zertifizierungs-Flow (Blocks bekommen `is_resonance_certified` nach Evaluation)
- `Scripts\ShowTest`: `toggleCertification()` Action funktioniert
