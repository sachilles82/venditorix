# Fix Script Generation — Design

**Datum:** 2026-02-17
**Status:** Genehmigt
**Ansatz:** B (Fix + Aufräumen)

## Problem

Die Script-Generierung schlägt fehl, weil der Default AI-Provider `'claude'` in `config/ai.php` keinen implementierten Provider hat. `AiProviderManager` kennt nur `'fake'` und `'deepseek'`. Der `GenerateScriptStage`-Job wirft `InvalidArgumentException: AI provider [claude] is not supported.`

## Lösung

### 1. Default AI-Provider korrigieren

| Datei | Änderung |
|-------|----------|
| `config/ai.php` | Fallback von `'claude'` auf `'deepseek'` |
| `ScriptFactory` | `ai_provider` Default von `'claude'` auf `'deepseek'` |
| `.env.example` | `AI_PROVIDER=deepseek` |
| Neue Migration | Column-Default von `'claude'` auf `'deepseek'` |

Die `claude`- und `openai`-Config-Einträge unter `providers` bleiben bestehen — nur der Fallback-Default ändert sich.

### 2. Script-Status-Logik zukunftssicher machen

In `GenerateScriptStage::handle()` prüfen, ob alle existierenden Stufen generiert sind, bevor `Complete` gesetzt wird:

```php
$allStagesGenerated = $script->stages()
    ->where('status', '!=', StageStatus::Generated->value)
    ->where('status', '!=', StageStatus::Edited->value)
    ->doesntExist();

$script->update([
    'status' => $allStagesGenerated ? ScriptStatus::Complete : ScriptStatus::Draft,
]);
```

### 3. Aufräumen

- `.env.example` auf `AI_PROVIDER=deepseek` aktualisieren
- Gelöschte StageEditor-Dateien sind bereits korrekt entfernt
- Routes bereits aufgeräumt

### 4. Tests

- `FullFlowTest`: Nutzt `config(['ai.default' => 'fake'])` — unverändert
- `StageEditorTest`: Nutzt bereits `Show::class` — unverändert
- Factory-Default-Wechsel behebt Provider-Resolve-Fehler in Tests
