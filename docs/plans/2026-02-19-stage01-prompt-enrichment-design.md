# Design: Stage 01 Prompt-Anreicherung + Groessen-Option

**Datum:** 19. Februar 2026
**Branch:** feature/stage01-library
**Status:** Genehmigt
**Erweiterung von:** `2026-02-19-stage01-library-optimization-design.md`

---

## Ziel

Die Qualitaet der Stage-1-Generierung verbessern durch:

1. **Prompt-Anreicherung** — Fehlende Elemente aus dem Venditorix Wirklichkeiten-Skill in den AI-Agent uebernehmen
2. **Groessen-Option** — Benutzer kann zwischen kurz/mittel/lang waehlen (Create + Regenerate)

---

## 1. Neues Enum: ExampleSize

```php
enum ExampleSize: string {
    case Kurz = 'kurz';       // 1 Satz, max 2 Zeilen — Telefonakquise
    case Mittel = 'mittel';   // 2-3 Saetze — Standard-Verkaufsgespraeche
    case Lang = 'lang';       // 3-5 Saetze, voller Erzaehlbogen — ausfuehrliche Beratung
}
```

---

## 2. Datenmodell-Erweiterung

### Neue Spalte auf `script_stages`

| Spalte | Typ | Default | Beschreibung |
|--------|-----|---------|-------------|
| `example_size` | string | `mittel` | Groesse der Wirklichkeiten (kurz/mittel/lang) |

Kann in derselben Migration wie `example_count` oder als separate Migration.

---

## 3. Prompt-Anreicherung (Stage01WarmUpAgent)

### 3a) Groessen-Instruktion (dynamisch)

Je nach `$exampleSize`:

- **kurz**: "Jede Wirklichkeit ist ein einziger praegnanter Satz (max 2 Zeilen). Knapp, direkt, auf den Punkt. Gut fuer: Telefonakquise, schnelle Gespraeche, Einstieg."
- **mittel**: "Jede Wirklichkeit besteht aus 2-3 Saetzen. Etwas mehr emotionaler Kontext, aber noch kompakt. Gut fuer: Standard-Verkaufsgespraeche, Ersttermine."
- **lang**: "Jede Wirklichkeit besteht aus 3-5 Saetzen mit vollem Erzaehlbogen. Baue ein Szenario auf, das den Kunden emotional mitnimmt. Gut fuer: ausfuehrliche Beratungsgespraeche, sensible Themen."

### 3b) Qualitaetsregel: Tiefe statt Oberflaechlichkeit

> "Greife den Glaubenssatz nicht woertlich auf. Verwandle ihn in eine emotionale Erfahrung, die der Kunde nachfuehlen kann. Baue ein kleines Szenario auf, das der Kunde sofort wiedererkennt."

### 3c) Ja-Zwang-Pruefung

> "Jede Frage muss so formuliert sein, dass der Gespraechspartner sie nur mit Ja beantworten kann. Wenn auch nur die geringste Moeglichkeit besteht, dass jemand 'Nein' sagen koennte, formuliere um."

### 3d) Gesprochenes Deutsch

> "Natuerlich, fliessend, so wie ein erfahrener empathischer Verkaeufer wirklich spricht. Keine steife Schriftsprache."

---

## 4. Pipeline

### Stage01WarmUpAgent Constructor

```php
public function __construct(
    public Script $script,
    public int $exampleCount = 3,
    public ExampleSize $exampleSize = ExampleSize::Mittel,
) {}
```

### ScriptOrchestratorAgent

```php
public function resolveAgent(Script $script, int $stageNumber, int $exampleCount = 3, ExampleSize $exampleSize = ExampleSize::Mittel): StageAgent
public function generate(Script $script, int $stageNumber, int $exampleCount = 3, ExampleSize $exampleSize = ExampleSize::Mittel): array
```

### GenerateScriptStage Job

Liest `$this->stage->example_size` und uebergibt an Orchestrator.

---

## 5. UI-Aenderungen

### 5a) Create-Flow

Neue Section im Formular:

**Section 5: "Wie ausfuehrlich sollen die Wirklichkeiten sein?"**
- `<flux:select>` mit 3 Optionen:
  - `kurz` — "Praegnanter Einzeiler — Telefonakquise"
  - `mittel (Empfohlen)` — "Kompakter Absatz — Standard-Verkaufsgespraeche"
  - `lang` — "Volle Mini-Geschichte — ausfuehrliche Beratung"
- Default: `mittel`

### 5b) Show-Flyout: Dropdown-Buttons

**Pro Beispiel:**
- "Regenerieren" Button wird zu Dropdown-Button mit 3 Optionen: Kurz / Mittel / Lang
- Jede Option loest `regenerateExample($index, $size)` aus

**Komplett neu generieren:**
- "Komplett neu generieren" Button wird zu Dropdown-Button mit 3 Optionen: Kurz / Mittel / Lang
- Jede Option loest `regenerateStage($size)` aus

Bei Regenerierung wird die neue Groesse auf `script_stages.example_size` gespeichert.

---

## 6. Betroffene Komponenten

| Komponente | Aenderung |
|------------|----------|
| **NEU: ExampleSize** | Enum (app/Enums/ExampleSize.php) |
| **ScriptStage** | Migration: `example_size` Spalte, Cast, $fillable |
| **Stage01WarmUpAgent** | Constructor + `$exampleSize`, 4 neue Prompt-Elemente |
| **StageAgent** | Kein Aenderung (scriptContext bleibt) |
| **ScriptOrchestratorAgent** | `$exampleSize` Parameter |
| **GenerateScriptStage** | `example_size` lesen und uebergeben |
| **Create.php** | Neues Property `$exampleSize`, Validation |
| **create.blade.php** | Section 5: Groessen-Select |
| **Show.php** | `regenerateStage($size)`, `regenerateExample($index, $size)` |
| **show.blade.php** | Dropdown-Buttons bei Regenerieren |
| **Tests** | Updates fuer alle geaenderten Komponenten |
