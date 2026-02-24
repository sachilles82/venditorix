# Stufe 1 A+B+C+D Kybernetik-Optimierung

**Datum:** 2026-02-24
**Status:** Genehmigt
**Ansatz:** Direct Integration (Ansatz 1)

## Problem

Die KI-Generierung von Verkaufsskripten (Stufe 1: Aufwaermphase) ist zu generisch und neigt dazu, zu frueh zu pitchen. Das System wird in eine psychologisch gefuehrte Verkaufs-Kybernetik nach dem A+B+C+D-Modell transformiert.

## Aenderungen

### 1. Schema-Umbau (Stage01WarmUpAgent)

**Vorher:** Flaches `blocks[]`-Array mit generischem `block_type`/`content`.
**Nachher:** `wirklichkeiten[]`-Array mit expliziten `a`, `b`, `c`, `d` Keys pro Objekt.

Jeder Key bekommt eine `description()` die Gemini als Schema-Guidance nutzt:
- `a`: Startsequenz (weiche Hypothese)
- `b`: Wahrnehmungsbruecke (narrative Szene, spiegelt Belief)
- `c`: Truism/Volksglaubenssatz (PITCH-VERBOT)
- `d`: Bestaetigungstag (kurze Yes-Set Frage)

`transformResponse()` Methode konvertiert zurueck ins flache blocks-Format fuer Downstream-Kompatibilitaet.

### 2. Datenbank-Upgrade

- Migration: `psychological_layer` (nullable string) auf `stage_library_examples`
- Seeder-Update: Gold-Standard Beispiele 35/36/37 bekommen korrekte Layer-Zuordnung
- Seeder ausfuehren: `php artisan db:seed --class=StageLibraryExampleSeeder`

### 3. Psychological Few-Shot Filtering

`Stage01WarmUpAgent::messages()` laedt Beispiele gezielt nach `psychological_layer` statt zufaellig. Pro Layer 1-2 passende Beispiele fuer maximale Fuchs-Resonanz.

### 4. Re-Prompt Loop (GenerateScriptStage)

- `certifyBlocks()` gibt ein `CertificationResult` DTO zurueck
- Bei Score < 4.0: max 2 Korrektur-Versuche
- Korrektur-Prompt injiziert Evaluator-Kritik in die User-Message
- Alte Blocks werden vor Retry geloescht

## Betroffene Dateien

| Datei | Aenderung |
|-------|-----------|
| `app/Ai/Agents/Stage01WarmUpAgent.php` | Schema, messages(), transformResponse() |
| `app/Ai/Agents/ScriptOrchestratorAgent.php` | generate() ruft transformResponse() auf, akzeptiert correctionFeedback |
| `app/Jobs/GenerateScriptStage.php` | Re-Prompt Loop, CertificationResult |
| `app/Ai/Support/CertificationResult.php` | Neues DTO |
| `database/migrations/..._add_psychological_layer.php` | Neue Spalte |
| `database/seeders/StageLibraryExampleSeeder.php` | Layer-Zuordnung |
| `app/Models/StageLibraryExample.php` | fillable + cast |
