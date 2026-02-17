# Venditorix - Wizard & Verkaufscockpit Design

**Datum:** 17. Februar 2026
**Status:** Genehmigt
**Meilenstein:** 1 (Vertikaler Slice: Stufe 1)

---

## 1. Ziel

Venditorix ist eine KI-gestutzte App zur Generierung personalisierter Verkaufsskripte basierend auf einer 12-stufigen Verkaufstechnik (Neukundengewinnung POS). Der erste Meilenstein umfasst:

- **Wizard:** User gibt Branche, Produkt, Zielgruppe und Kundenbedenken ein, die KI generiert Stufe 1 komplett
- **Verkaufscockpit:** Karten-Dashboard mit 12 Stufen (Stufe 1 aktiv, 2-12 als Platzhalter)
- **Baustein-Builder:** Stufe 1 in ihre Syntax-Bausteine (A+B+C+D) zerlegt, einzeln editierbar und regenerierbar

---

## 2. Architektur

**Ansatz:** Monolithisch mit Laravel 12, Livewire 4 und Flux UI Free. KI-Integration uber austauschbaren Multi-Provider-Service.

**Stack:**
- Backend: Laravel 12, SQLite
- Frontend: Livewire 4 + Flux UI Free
- KI: Multi-Provider (Claude API, OpenAI API), konfigurierbar
- Tests: Pest 4

---

## 3. Datenmodell

### Script (belongs to User)

| Feld | Typ | Beschreibung |
|------|-----|-------------|
| id | bigint | PK |
| user_id | foreignId | Besitzer |
| name | string | Skriptname |
| speech_type | string | Typ (vorerst nur "nk-pos") |
| industry | string | Branche |
| product | string | Produkt/Dienstleistung |
| target_audience | string | Zielgruppe |
| customer_concerns | text (JSON) | Kundenbedenken als Array |
| status | string | draft / generating / complete / error |
| ai_provider | string | claude / openai |
| timestamps | | |

### ScriptStage (belongs to Script)

| Feld | Typ | Beschreibung |
|------|-----|-------------|
| id | bigint | PK |
| script_id | foreignId | Zugehoriges Script |
| stage_number | integer | 1-12 |
| name | string | Stufenname |
| generated_text | text | Kompletter generierter Text |
| status | string | pending / generating / generated / edited |
| timestamps | | |

### StageBlock (belongs to ScriptStage)

| Feld | Typ | Beschreibung |
|------|-----|-------------|
| id | bigint | PK |
| script_stage_id | foreignId | Zugehorige Stufe |
| block_type | string | A, B, C, D (spater auch B1-B6 etc.) |
| label | string | Beschreibung (z.B. "Startsequenz") |
| content | text | Editierbarer Text |
| sort_order | integer | Reihenfolge |
| is_user_edited | boolean | false = KI-generiert, true = manuell editiert |
| timestamps | | |

---

## 4. Wizard-Flow

**Route:** `/scripts/create`

**Formular-Felder:**
1. Script-Name (string)
2. Branche (string, mit Autocomplete-Vorschlagen)
3. Produkt/Dienstleistung (string)
4. Zielgruppe (string)
5. Kundenbedenken/Vorurteile (textarea, mehrzeilig)

**Submit-Ablauf:**
1. User fullt Formular aus und klickt "Script generieren"
2. Script wird mit Status `generating` gespeichert
3. ScriptStage fur Stufe 1 wird mit Status `generating` angelegt
4. Queued Job `GenerateScriptStage` wird dispatcht
5. Job nutzt AI-Provider, baut Prompt aus Docs (Syntax + Bausteinbibliothek + Beispiele + User-Kontext)
6. Generierte Bausteine werden als StageBlock-Records gespeichert
7. Redirect zum Cockpit mit Livewire-Polling fur Status-Updates

---

## 5. Verkaufscockpit (Karten-Dashboard)

**Route:** `/scripts/{script}`

**Layout:** 12 Karten in einem responsiven Grid (3-4 Spalten).

**Karten-Features:**
- Status-Badge: Pending (grau), Generating (pulsierend), Generated (grun), Edited (blau), Locked (gesperrt)
- Vorschau: Erste ~50 Zeichen des generierten Textes
- Klick: Offnet Baustein-Builder
- Vorerst nur Stufe 1 aktiv, Stufen 2-12 als "Locked"

**Header:** Script-Name, Branche, Produkt, Fortschrittsanzeige

---

## 6. Baustein-Builder (Stufen-Detail)

**Route:** `/scripts/{script}/stages/{stage}`

**Features:**
- Jeder Baustein (A, B, C, D) als eigene editierbare Sektion
- Pro Baustein: Label, Content-Textfeld, "Editieren"-Button, "Neu generieren"-Button
- "Komplette Stufe neu generieren" Button
- Live-Vorschau: Alle Bausteine zusammengefugt als fliessender Text
- is_user_edited Tracking bei manuellen Anderungen

**Stufe 1 Bausteine:**
- A: Startsequenz (Vermutungsrahmen)
- B: Wahrnehmung / Gefuhl / Tatigkeit
- C: Volksglaubenssatz / Kundenbedenken (branchenspezifisch)
- D: Bestatigungs-Tag

---

## 7. KI-Integration (Multi-Provider)

```
App\Contracts\AiProvider (Interface)
  - generateStage(Script, int $stageNumber): array
  - regenerateBlock(StageBlock): string

App\Services\Ai\ClaudeProvider implements AiProvider
App\Services\Ai\OpenAiProvider implements AiProvider

App\Services\AiProviderManager
  - resolve(string $provider): AiProvider
```

**Prompt-Aufbau:**
1. System-Prompt: Rolle + Regeln aus Stufen-Beschreibung
2. Syntax-Formel und Baustein-Beschreibungen
3. Bausteinbibliothek als Referenz
4. Few-Shot-Beispiele aus den Docs
5. User-Kontext: Branche, Produkt, Zielgruppe, Kundenbedenken

**Output:** Strukturiertes JSON mit Baustein-Objekten.

**Konfiguration:** API-Keys in `.env`, Provider-Auswahl vorerst per `.env`.

---

## 8. Routen & Navigation

| Route | Komponente | Beschreibung |
|-------|-----------|-------------|
| `/scripts` | `Scripts\Index` | Script-Ubersicht |
| `/scripts/create` | `Scripts\Create` | Wizard |
| `/scripts/{script}` | `Scripts\Show` | Verkaufscockpit |
| `/scripts/{script}/stages/{stage}` | `Scripts\StageEditor` | Baustein-Builder |

**Sidebar:** Neuer Link "Meine Scripts" -> `/scripts`

---

## 9. Bewusst ausgeklammert (nicht in Meilenstein 1)

- Stufen 2-12 Generierung (nur Platzhalter-Karten)
- Team-Funktionalitat / Multi-User-Sharing
- KI-Chat-Interface
- Andere Speech-Typen (nur NK-POS)
- Settings-Seite fur KI-Provider-Auswahl
- Drag & Drop fur Bausteine

---

## 10. Entscheidungen

| Entscheidung | Wahl | Begrundung |
|-------------|------|-----------|
| Architektur | Monolithisch (Livewire) | Passt zum bestehenden Stack, einfach, schnell |
| KI-Provider | Multi-Provider Interface | Flexibilitat, kein Vendor Lock-in |
| Erster Scope | Nur Stufe 1 | Vertikaler Slice, schnelles Feedback |
| User-Modell | Single-User | Einfachheit, Multi-User spater |
| Wizard-Typ | Einmal-Setup | User gibt alles auf einmal ein, KI generiert komplett |
| Cockpit-Layout | Karten-Dashboard | Ubersichtlich, Status auf einen Blick |
| Bearbeitung | Baustein-Builder | Passt zur A+B+C+D Syntax-Struktur der Docs |
