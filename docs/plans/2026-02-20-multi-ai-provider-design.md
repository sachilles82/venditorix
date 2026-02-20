# Multi AI Provider & Model Auswahl — Design

**Datum:** 2026-02-20
**Status:** Genehmigt
**Ansatz:** A (Database Settings Tabelle)

---

## 1. Ziel

User kann in den Settings AI-Provider aktivieren/deaktivieren, Standard-Provider + Model setzen, Failover-Reihenfolge per Drag & Drop festlegen, und Token-Preise pro Model bearbeiten. Bei der Script-Erstellung kann der Provider + Model aus den aktiven Providern gewaehlt werden. Nach der Generierung werden Provider, Model, Token-Verbrauch und Kosten auf der Script-Detail-Seite angezeigt. Bei API-Fehlern greift automatischer Failover auf den naechsten Provider.

---

## 2. Unterstuetzte Provider & Models

Definiert in `config/ai.php` unter `providers`. Neue Provider: **Mistral** und **Qwen**.

| Provider | Models |
|----------|--------|
| Anthropic | Claude Sonnet 4.5, Claude Opus 4, Claude Haiku 4.5 |
| OpenAI | GPT-4o, GPT-4o-mini |
| DeepSeek | DeepSeek Chat, DeepSeek Reasoner |
| Gemini | Gemini 2.0 Flash, Gemini 2.5 Pro |
| Mistral | Mistral Large, Mistral Small |
| Qwen | Qwen Max, Qwen Plus |
| Ollama | Lokal konfigurierbar |

Model-IDs und Preise werden in der Config definiert und koennen in den Settings ueberschrieben werden.

---

## 3. Datenmodell

### 3.1 Config-Struktur (`config/ai.php`)

```php
'providers' => [
    'anthropic' => [
        'label' => 'Anthropic',
        'driver' => 'anthropic',
        'models' => [
            'claude-sonnet-4-5-20250929' => [
                'label' => 'Claude Sonnet 4.5',
                'default_input_price_per_1m' => 3.00,
                'default_output_price_per_1m' => 15.00,
            ],
            // ...
        ],
    ],
    // ...
],
```

### 3.2 DB-Tabelle: `ai_provider_settings`

| Column | Type | Beschreibung |
|--------|------|-------------|
| id | bigint PK | |
| provider_slug | string, unique | z.B. `anthropic`, `deepseek` |
| is_enabled | boolean, default false | Aktiviert im UI |
| default_model | string, nullable | Ueberschriebenes Default-Model |
| sort_order | integer, default 0 | Failover-Reihenfolge (1 = hoechste Prioritaet) |
| timestamps | | |

### 3.3 DB-Tabelle: `ai_model_prices`

| Column | Type | Beschreibung |
|--------|------|-------------|
| id | bigint PK | |
| provider_slug | string | z.B. `anthropic` |
| model_slug | string | z.B. `claude-sonnet-4-5-20250929` |
| input_price_per_1m | decimal(10,4) | Preis pro 1M Input Tokens (USD) |
| output_price_per_1m | decimal(10,4) | Preis pro 1M Output Tokens (USD) |
| timestamps | | |
| unique(provider_slug, model_slug) | | |

### 3.4 Erweiterung `scripts`-Tabelle

Neues Feld: `ai_model` (string, nullable).

### 3.5 Erweiterung `script_stages`-Tabelle

| Neue Columns | Type |
|-------------|------|
| ai_provider | string, nullable |
| ai_model | string, nullable |
| prompt_tokens | integer, default 0 |
| completion_tokens | integer, default 0 |
| total_cost | decimal(10,6), nullable |

---

## 4. Settings-UI: `/settings/ai-providers`

Neue Settings-Seite, integriert in die bestehende Settings-Navigation.

### 4.1 Standard Provider & Model

Zwei gruppierte Dropdowns oben auf der Seite:
- Provider-Dropdown (nur aktive Provider)
- Model-Dropdown (reaktiv, zeigt Models des gewaehlten Providers)

### 4.2 Provider-Liste

Pro Provider eine Karte mit:
- Toggle (Switch) zum Aktivieren/Deaktivieren
- Provider ohne API-Key in .env: Toggle disabled, Hinweis "API-Key nicht konfiguriert"
- Drag & Drop Griff fuer Failover-Reihenfolge
- Model-Liste mit aktuellen Preisen
- "Bearbeiten"-Link oeffnet Modal/Flyout mit editierbaren Token-Preisen pro Model

### 4.3 Aktivierung

Ein Provider ist nur aktivierbar wenn:
1. API-Key in .env konfiguriert ist
2. Toggle in Settings auf "aktiv" steht

---

## 5. Script-Erstellung: Provider-Auswahl

### 5.1 Erweiterung der Create-Form

In Abschnitt "Generierungseinstellungen" (Section 6):
- Provider-Dropdown (nur aktive Provider, Default aus Settings)
- Model-Dropdown (reaktiv, Default aus Settings)

### 5.2 Regenerierung (Show-Seite)

Bei `regenerateBlock()`, `regenerateExample()`, `regenerateStage()` wird der auf dem Script gespeicherte Provider + Model verwendet.

---

## 6. Failover-Logik

### 6.1 Ablauf

1. Job startet Generation mit gewaehltem Provider + Model
2. Bei API-Fehler (429, 500, 502, 503, Timeout):
   a. Naechster Provider aus `ai_provider_settings` nach `sort_order`
   b. Verwende dessen `default_model`
   c. Retry mit neuem Provider
3. Bei Authentifizierungs-Fehler (401/403): Provider uebersprungen
4. Alle Fallbacks erschoepft: Error-Status, Fehlermeldung
5. Bei Erfolg: Tatsaechlich genutzter Provider + Model auf Stage gespeichert

### 6.2 Failover-Reihenfolge

User definiert die Reihenfolge per Drag & Drop in den Settings. Position in `sort_order` bestimmt die Prioritaet.

### 6.3 Service: `AiProviderService`

Extrahierte Failover-Logik als Service, genutzt von:
- `GenerateScriptStage` Job (Queue)
- `Show` Livewire Component (synchrone Regenerierung)

---

## 7. Token-Tracking & Kostenanzeige

### 7.1 Datenerfassung

Nach jeder AI-Generation aus `AgentResponse`:
- `$response->usage->promptTokens` -> `prompt_tokens`
- `$response->usage->completionTokens` -> `completion_tokens`
- `$response->meta->provider` -> `ai_provider`
- `$response->meta->model` -> `ai_model`

Kostenberechnung:
```
cost = (prompt_tokens / 1_000_000 * input_price)
     + (completion_tokens / 1_000_000 * output_price)
```

Preise aus `ai_model_prices` (DB-Override) oder Config-Default.

### 7.2 Anzeige auf Script-Detail-Seite

Im Stage-Flyout unter den generierten Bloecken:
- Generiert mit: Model-Label (Provider-Label)
- Tokens: X Input / Y Output
- Kosten: $Z.ZZZZ

Bei Regenerierung werden die Werte aktualisiert.

---

## 8. Agent-Architektur-Anpassung

### 8.1 Problem

`Stage01WarmUpAgent` hat `#[Provider('deepseek')]` hardcoded.

### 8.2 Loesung

- Provider-Attribut entfernen oder auf Fallback setzen
- `AiProviderService` setzt Provider + Model zur Laufzeit
- `ScriptOrchestratorAgent` orchestriert Provider-Auswahl und Failover
- SDK-Mechanik fuer Runtime-Provider-Override wird bei Implementierung geprueft

---

## 9. Betroffene Dateien (Uebersicht)

| Bereich | Dateien |
|---------|---------|
| Config | `config/ai.php` |
| Migrations | 3-4 neue Migrations |
| Models | `AiProviderSetting`, `AiModelPrice`, Script (erweitert), ScriptStage (erweitert) |
| Services | `AiProviderService` (neu) |
| Livewire | `Settings/AiProviders` (neu), `Scripts/Create` (erweitert), `Scripts/Show` (erweitert) |
| Views | `settings/ai-providers.blade.php` (neu), `scripts/create.blade.php` (erweitert), `scripts/show.blade.php` (erweitert) |
| Agent | `StageAgent`, `Stage01WarmUpAgent`, `ScriptOrchestratorAgent` (alle erweitert) |
| Jobs | `GenerateScriptStage` (erweitert) |
| Tests | Feature-Tests fuer Settings, Provider-Auswahl, Failover, Token-Tracking |
