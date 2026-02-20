# AI Provider Settings Redesign

## Ziel

Die AI-Provider-Einstellungsseite komplett überarbeiten:
1. Erweiterte Modell-Metadaten in `config/ai.php`
2. Automatische Aktivierung von Providern mit API-Key
3. Moderne Grid-Card-Darstellung aller Modelle mit Tailwind UI Styling
4. Qwen und Ollama entfernen

## Config-Erweiterung

Jedes Modell in `config/ai.php` bekommt folgende zusätzliche Felder:

```php
'gpt-5.2' => [
    'label' => 'GPT-5.2',
    'default_input_price_per_1m' => 1.75,
    'default_output_price_per_1m' => 14.00,
    'context_window' => '400K',
    'max_output' => '128K',
    'json_support' => 'Ja (nativ)',
    'batch_discount' => '50%',
    'cache_discount' => '90%',
    'status' => 'current',      // current | legacy | preview
    'suitability' => 'high',    // high | medium | low
    'source_url' => 'https://openai.com/api/pricing',
],
```

Blended-Preis wird berechnet: `(3 * input + 1 * output) / 4`

## Provider-Daten

### OpenAI (5 Modelle)
| Modell | Input | Output | Ctx | Max Out | JSON | Batch | Cache | Status | Eignung |
|--------|-------|--------|-----|---------|------|-------|-------|--------|---------|
| GPT-5.2 | $1.75 | $14.00 | 400K | 128K | Ja (nativ) | 50% | 90% | current | high |
| GPT-5.1 | $1.25 | $10.00 | 400K | 128K | Ja (nativ) | 50% | 90% | current | high |
| GPT-5 | $1.25 | $10.00 | 400K | 128K | Ja (nativ) | 50% | 90% | current | high |
| GPT-4.1 | $2.00 | $8.00 | 1M | 128K | Ja (nativ) | 50% | 75% | current | high |
| GPT-4o | $2.50 | $10.00 | 128K | 128K | Ja (nativ) | 50% | 50% | legacy | high |

### Anthropic (7 Modelle)
| Modell | Input | Output | Ctx | Max Out | JSON | Batch | Cache | Status | Eignung |
|--------|-------|--------|-----|---------|------|-------|-------|--------|---------|
| Claude Opus 4.6 | $5.00 | $25.00 | 200K | 128K | Ja (Tool) | 50% | 90% | current | high |
| Claude Sonnet 4.6 | $3.00 | $15.00 | 200K | 64K | Ja (Tool) | 50% | 90% | current | high |
| Claude Opus 4.5 | $5.00 | $25.00 | 200K | 128K | Ja (Tool) | 50% | 90% | current | high |
| Claude Sonnet 4.5 | $3.00 | $15.00 | 200K | 64K | Ja (Tool) | 50% | 90% | current | high |
| Claude Sonnet 4 | $3.00 | $15.00 | 200K | 64K | Ja (Tool) | 50% | 90% | legacy | high |
| Claude 3.5 Sonnet | $3.00 | $15.00 | 200K | 64K | Ja (Tool) | 50% | 90% | legacy | high |
| Claude Haiku 4.5 | $0.80 | $4.00 | 200K | 128K | Ja (Tool) | 50% | 90% | current | high |

### DeepSeek (2 Modelle)
| Modell | Input | Output | Ctx | Max Out | JSON | Batch | Cache | Status | Eignung |
|--------|-------|--------|-----|---------|------|-------|-------|--------|---------|
| DeepSeek Chat | $0.28 | $0.42 | 128K | 8K | Begrenzt | — | 90% | current | high |
| DeepSeek Reasoner | $0.55 | $2.19 | 128K | 8K | Begrenzt | — | 50% | current | high |

### Mistral (2 Modelle)
| Modell | Input | Output | Ctx | Max Out | JSON | Batch | Cache | Status | Eignung |
|--------|-------|--------|-----|---------|------|-------|-------|--------|---------|
| Mistral Large 3 | $0.50 | $1.50 | 256K | 128K | Ja (Schema) | 50% | — | current | high |
| Mistral Medium 3.1 | $0.40 | $2.00 | 128K | 128K | Ja (Schema) | 50% | — | current | high |

### Google Gemini (2 Modelle)
| Modell | Input | Output | Ctx | Max Out | JSON | Batch | Cache | Status | Eignung |
|--------|-------|--------|-----|---------|------|-------|-------|--------|---------|
| Gemini 2.0 Flash | $0.10 | $0.40 | 1M | 8K | Ja (Schema) | 50% | 75% | current | high |
| Gemini 2.5 Pro | $1.25 | $10.00 | 1M | 65K | Ja (Schema) | 50% | 90% | preview | high |

## Settings-Layout Anpassung

`<x-settings.layout>` bekommt ein optionales `wide` Prop:
- Wenn gesetzt: `max-w-full` statt `max-w-lg`
- Nur die AI-Provider-Seite nutzt es

## Auto-Aktivierung

Im `providers()` Computed Property:
- Provider mit API-Key, die noch keinen DB-Eintrag haben, werden automatisch als `is_enabled = true` angelegt
- Provider ohne API-Key bleiben deaktiviert
- User kann manuell deaktivieren per Toggle

## UI-Struktur

### Provider-Sektion
```
┌─ Provider Header ──────────────────────────────────┐
│ [Drag] Provider-Name   [Default-Model ▼] [Toggle]  │
│         Status-Badge                                │
├─────────────────────────────────────────────────────┤
│ ┌─ Card ──┐ ┌─ Card ──┐ ┌─ Card ──┐               │
│ │ Model 1 │ │ Model 2 │ │ Model 3 │               │
│ └─────────┘ └─────────┘ └─────────┘               │
│ ┌─ Card ──┐ ┌─ Card ──┐                           │
│ │ Model 4 │ │ Model 5 │                           │
│ └─────────┘ └─────────┘                           │
└─────────────────────────────────────────────────────┘
```

### Model-Card Aufbau
```
┌──────────────────────────────────┐
│ Modellname              [Status] │
│ `api-model-id`                   │
│──────────────────────────────────│
│ Input    Output    Blended       │
│ $1.75    $14.00    $4.81         │
│──────────────────────────────────│
│ Kontext: 400K    Max Output: 128K│
│──────────────────────────────────│
│ [JSON: Ja] [Batch: 50%] [Cache] │
│──────────────────────────────────│
│ Eignung: Hoch         [Quelle →]│
└──────────────────────────────────┘
```

### Styling
- Grid: `grid-cols-1 lg:grid-cols-2 xl:grid-cols-3 gap-4`
- Cards: `rounded-lg border bg-white dark:bg-zinc-800 p-4`
- Status-Badges: current=green, legacy=amber, preview=blue
- Eignung: high=green, medium=yellow, low=red
- Deaktivierte Provider: Cards mit `opacity-50`
- Preis-Editing Modal bleibt bestehen

## Zu löschende Provider
- `qwen` aus `config/ai.php` entfernen
- `ollama` aus `config/ai.php` entfernen
- Zugehörige `defaults` (default_for_*) prüfen und ggf. anpassen
