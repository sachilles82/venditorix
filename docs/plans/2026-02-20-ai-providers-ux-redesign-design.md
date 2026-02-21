# AI Providers UX Redesign

## Summary

Redesign the AI Providers settings page to replace the dropdown-based model selection with card-based radio selection, add accordion collapsibility, compact model cards with horizontal stats, per-model price editing, segmented visibility toggle, and provider priority labels.

## Provider Header

Each provider row header contains (left to right):

- **Drag handle**: Only visible when provider is enabled (unchanged)
- **Provider name**: `flux:heading size="sm"` + API key warning if missing
- **Priority badge**: `flux:badge` for enabled providers only:
  - 1st enabled = `color="lime"` "Primaer"
  - 2nd enabled = `color="amber"` "Fallback"
  - 3rd+ enabled = `color="zinc"` "Fallback N-1"
- **Summary line** (collapsed state): Selected model label + blended price, e.g. "Claude Sonnet 4.6 - $7.50/1M"
- **Visibility radio**: `flux:radio.group variant="segmented"` with eye/eye-slash icons (replaces switch)

Removed from header: model dropdown, "Preise" button.

## Model Cards (Accordion Content)

Compact cards in grid (`grid-cols-1 lg:grid-cols-2 xl:grid-cols-3`):

- **Row 1**: Model label + status badge (Current/Legacy/Preview) + edit icon (pencil)
- **Row 2**: Model slug as `<code>`
- **Row 3**: Stats horizontal: Input/1M | Output/1M | Blended/1M | Kontext | Max Output
- **Row 4**: Feature badges (JSON, Batch, Cache)
- **Row 5**: Suitability + Source link
- **Row 6**: Selection badge - clickable:
  - Not selected: orange badge "Verfuegbar"
  - Selected: green badge "Aktuelles Model" with checkmark

Click on "Verfuegbar" calls `setDefaultModel(providerSlug, modelSlug)`.

## Price Editing

- Click edit icon (pencil) on a model card opens a small modal for that single model
- Modal shows: Model name + Input/1M field + Output/1M field
- New Livewire property: `?string $editingModel = null`
- New method: `openSinglePriceEditor(string $providerSlug, string $modelSlug)`
- `savePrices()` saves only the single model when `$editingModel` is set

## Accordion Structure

Using `flux:accordion` with `transition` prop. Each provider is a `flux:accordion.item`.
The summary line (selected model + blended price) shows alongside the header even when collapsed.

## Priority Label Calculation

Only enabled providers are numbered. Computed from the sorted `providers()` array:
- Filter by `is_enabled === true`
- 1st = "Primaer", 2nd = "Fallback", nth = "Fallback {n-1}"

## Technical Approach

- **Approach chosen**: Flux Accordion (Ansatz A)
- **Files to modify**: `AiProviders.php`, `ai-providers.blade.php`
- **Flux components used**: `flux:accordion`, `flux:radio.group variant="segmented"`, `flux:badge`, `flux:button variant="ghost" size="xs" icon="pencil-square"`
