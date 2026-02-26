# Empathy Map Show Page — Tabs + AI-Metadaten

## Ziel

Die Show-Page der Empathy Map bekommt zwei Tabs, um deterministischen Output und KI-Output klar zu trennen. Der KI-Tab zeigt zusätzlich Metadaten (Model, Tokens, Kosten).

## Tab-Struktur

```
[Shared: Header, Stats, Cross-Layout, Pain/Gain, Barriers, Decision Criteria, Notes]

<flux:tabs>
  "Deterministische Analyse"  |  "KI-Analyse"
</flux:tabs>

Tab 1: Profile, Insights, Approach, Donts (bisherige "Generierte Analyse")
Tab 2: Marketing/Vertrieb/Produkt Cards + Metadaten-Zeile + Generate-Button
```

## Datenbank

Neue Migration: `ai_analysis_meta` (JSON, nullable) auf `empathy_maps`.

```json
{
  "provider": "deepseek",
  "model": "deepseek-chat",
  "prompt_tokens": 1200,
  "completion_tokens": 450,
  "cost": 0.0034,
  "generated_at": "2026-02-26T14:30:00Z"
}
```

## Backend (Show.php)

- Neues Property: `public string $tab = 'deterministic';`
- `generateAiAnalysis()` erweitern: Prism-Response-Metadaten auslesen, mit Provider/Model und berechneten Kosten in `ai_analysis_meta` speichern

## Frontend (show.blade.php)

- `<flux:tabs wire:model="tab">` mit zwei Tabs
- Content mit `x-show="$wire.tab === '...'"` (bestehendes Projekt-Muster)
- Tab 1: bisherige "Generierte Analyse"-Sektion
- Tab 2: bisherige "AI-Analyse"-Sektion + dezente Metadaten-Zeile
- Metadaten-Format: `deepseek/deepseek-chat · 1.200 + 450 Tokens · €0,0034 · 26.02.2026 14:30`

## Export

`exportJson()` um `ai_analysis_meta` ergänzen.

## Tests

- Bestehende Tests anpassen (Tab-Property, Meta-Feld)
- Test: Metadaten werden korrekt gespeichert nach AI-Generierung
