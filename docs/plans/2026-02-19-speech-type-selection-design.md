# Speech Type & Leitfaden Selection Design

## Problem

The Script creation form currently hardcodes `speech_type` as `'nk-pos'`. Users need to choose between **Telefon** and **POS** categories, each with specific guide subtypes (Leitfaden), before generating a script.

## Decision: Single SpeechType Enum

A single `SpeechType` PHP string-backed enum with 10 cases. Each case has a `category()` method returning `'telefon'` or `'pos'`, and a `label()` method for display text. The category is derived, not stored separately.

### Telefon (7 subtypes)

| Enum Case | DB Value | Label |
|---|---|---|
| TermineNeukunden | `termine-neukunden` | Termine mit neuen Kunden abmachen |
| WeiterempfehlungenHolen | `weiterempfehlungen-holen` | Weiterempfehlungen holen |
| WeiterempfehlungenTerminieren | `weiterempfehlungen-terminieren` | Weiterempfehlungen terminieren |
| AnfragenTerminieren | `anfragen-terminieren` | Eingehende Anfragen terminieren |
| AngeboteVerfolgen | `angebote-verfolgen` | Angebote verfolgen und zum Abschluss fuehren |
| ZusatzQuerverkauf | `zusatz-querverkauf` | Termine fuer Zusatz- und Querverkaeufe abmachen |
| StornosHeilen | `stornos-heilen` | Stornos, Kuendigungen und Reklamationen heilen |

### POS (3 subtypes)

| Enum Case | DB Value | Label |
|---|---|---|
| VerkaufsleitfadenPos | `verkaufsleitfaden-pos` | Verkaufsleitfaden POS |
| VerkaufsleitfadenKundenbesuch | `verkaufsleitfaden-kundenbesuch` | Verkaufsleitfaden Kundenbesuch |
| VerkaufsleitfadenMesse | `verkaufsleitfaden-messe` | Verkaufsleitfaden Messe & Veranstaltungen |

## Database Changes

- Migration: update default from `'nk-pos'` to `'verkaufsleitfaden-pos'`
- Migration: update existing `scripts.speech_type = 'nk-pos'` rows to `'verkaufsleitfaden-pos'`
- Migration: update existing `stage_library_examples.speech_type = 'nk-pos'` rows to `'verkaufsleitfaden-pos'`
- Model: cast `speech_type` to `SpeechType::class`
- Factory: default to `SpeechType::VerkaufsleitfadenPos`

## UI Design

### New Section 2 in Create Form (after Script Name, before Branche & Produkt)

1. **Segmented Radio Group** (`flux:radio.group variant="segmented"`) for Telefon/POS category selection
2. **Card Grid** below showing guide subtypes for the selected category
   - Each card displays the guide label
   - Selected card gets visual highlight (border/background)
   - Switching category resets guide selection

### Livewire Properties

- `public string $speechCategory = 'telefon'` — UI-only, drives which cards are shown
- `public ?string $speechType = null` — the selected guide subtype, stored to DB

### Section Renumbering

| Old | New | Title |
|-----|-----|-------|
| 1 | 1 | Script benennen |
| — | **2** | **Leitfaden waehlen** (NEW) |
| 2 | 3 | Branche & Produkt |
| 3 | 4 | Glaubenssaetze |
| 4 | 5 | Anzahl Wirklichkeiten |
| 5 | 6 | Ausfuehrlichkeit |

## Validation

- `speechType` is required, validated with `Rule::enum(SpeechType::class)`
- `speechCategory` is UI state only, not persisted

## Impact on Existing Code

- `StageAgent::scriptContext()` already outputs `speech_type` — will now show the enum label instead of raw `'nk-pos'`
- `StageLibraryExampleSeeder` needs to use new enum value
- `ScriptFactory` needs updated default
- `CreateScriptTest` needs updated to include `speechType` selection
