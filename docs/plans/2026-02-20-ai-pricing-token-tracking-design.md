# Phase 1: AI Preise, Modelle & Token-Tracking

## Ziel

1. Korrekte, verifizierte Preise fuer alle AI-Modelle
2. Vollstaendiges Token-Tracking fuer jede Generierung (inkl. Block/Example-Regenerierungen)
3. KI-Info (Provider, Modell, Kosten) auf der Script-Index-Seite

## A. Config-Updates (`config/ai.php`)

### Preis-Korrekturen

| Provider | Modell | Alt (In/Out $/1M) | Neu (In/Out $/1M) |
|---|---|---|---|
| DeepSeek | deepseek-chat | 0.14/0.28 | 0.28/0.42 |
| Mistral | mistral-large-latest | 2.00/6.00 | 0.50/1.50 |
| Anthropic | claude-opus-4 | 15.00/75.00 | 5.00/25.00 |

### Neue Modelle

**OpenAI** (Default aendern zu `gpt-4.1`):
- `gpt-5.2` — Label "GPT-5.2" — $1.75/$14.00
- `gpt-5.1` — Label "GPT-5.1" — $1.25/$10.00
- `gpt-5` — Label "GPT-5" — $1.25/$10.00
- `gpt-4.1` — Label "GPT-4.1" — $2.00/$8.00

**Anthropic** (Default aendern zu `claude-sonnet-4-6`):
- `claude-opus-4-6` — Label "Claude Opus 4.6" — $5.00/$25.00
- `claude-sonnet-4-6` — Label "Claude Sonnet 4.6" — $3.00/$15.00
- `claude-opus-4-5-20251101` — Label "Claude Opus 4.5" — $5.00/$25.00
- `claude-sonnet-4-20250514` — Label "Claude Sonnet 4" — $3.00/$15.00
- `claude-3-5-sonnet-20241022` — Label "Claude 3.5 Sonnet" — $3.00/$15.00

**Mistral**:
- `mistral-medium-3-1-25-08` — Label "Mistral Medium 3.1" — $0.40/$2.00
- `mistral-small-latest` entfernen (durch medium ersetzen)

### Modelle entfernen

- `gpt-4o-mini` — Legacy, durch gpt-4.1 ersetzt
- `mistral-small-latest` — durch Medium 3.1 ersetzt
- `claude-haiku-4-5-20251001` — optional behalten (guenstigstes Anthropic Modell)

## B. Generation-Log Tabelle

### Migration: `create_generation_logs_table`

```
Schema::create('generation_logs', function (Blueprint $table) {
    $table->id();
    $table->foreignId('script_stage_id')->constrained()->cascadeOnDelete();
    $table->string('generation_type');  // initial, stage_regen, example_regen, block_regen
    $table->string('ai_provider');
    $table->string('ai_model');
    $table->unsignedInteger('prompt_tokens')->default(0);
    $table->unsignedInteger('completion_tokens')->default(0);
    $table->decimal('total_cost', 10, 6)->nullable();
    $table->unsignedInteger('duration_ms')->nullable();
    $table->timestamps();
});
```

### Model: `GenerationLog`

- `$fillable`: alle Felder
- Casts: `prompt_tokens` int, `completion_tokens` int, `total_cost` decimal:6, `duration_ms` int
- Relationship: `belongsTo(ScriptStage::class)`
- Enum `GenerationType`: Initial, StageRegen, ExampleRegen, BlockRegen

### ScriptStage Relationship

- `hasMany(GenerationLog::class)`

## C. Code-Aenderungen

### Show.php — `regenerateBlock()`

1. `$start = microtime(true);`
2. Call `$agent->prompt(...)` (bestehender Code)
3. Extract usage: `$response->usage->promptTokens`, `$response->usage->completionTokens`
4. Extract meta: `$response->meta->provider`, `$response->meta->model`
5. Berechne Dauer: `(int) ((microtime(true) - $start) * 1000)`
6. Berechne Kosten via `AiProviderService::calculateCost()`
7. Erstelle `GenerationLog` (type: `block_regen`)
8. Aktualisiere Stage-Totals: `increment('prompt_tokens', ...)`, `increment('completion_tokens', ...)`, update `total_cost`

### Show.php — `regenerateExample()`

Gleiche Logik wie `regenerateBlock()`, aber mit `generation_type: example_regen`.

### GenerateScriptStage Job

Bereits getrackt — zusaetzlich `GenerationLog` erstellen mit `generation_type: initial`.

### Show.php — `regenerateStage()`

Dispatcht den Job neu. Der Job ueberschreibt Stage-Totals (nicht addieren, da alle Bloecke geloescht werden). Alte `GenerationLog`-Eintraege bleiben als Historie.

## D. Script-Index Aenderungen

### Index.php

- Eager-load: `stages` hinzufuegen zur Query
- Aggregierte Werte pro Script berechnen (Summe ueber alle Stages)

### Index Blade

Neue Zeile in der Karten-`<dl>`, nach "Erstellt":

```
Provider-Label · Modell-Label · $0.0012
```

Nur anzeigen wenn `$script->ai_provider` gesetzt ist.

## Nicht im Scope

- Phase 2: AI Benchmark Tool (separates Design)
- Block-Level Regenerierung Token-Anzeige im UI (nur Logging, keine UI)
- Rate-Limits / Budget-Caps
