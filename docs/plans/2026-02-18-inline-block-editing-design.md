# Inline Block Editing — Design Document

## Summary

Replace the current "click Bearbeiten → edit all 4 blocks → save" workflow with per-block inline editing directly in the stage flyout modal. Users hover over a block to see an edit hint, click to make the text editable in-place via `contenteditable`, and use icon buttons to save or restore.

## Approach

**Hybrid contenteditable** — Normal text display switches to `contenteditable="true"` on click. Alpine.js manages the edit state per block. Livewire handles persistence via `$wire.saveBlock()`.

## Interaction States

Each block has 3 states:

### Normal
Block text displayed as standard `flux:text`. No visual edit indicators.

### Hover
- Background darkens (`bg-zinc-100 dark:bg-zinc-700/50`)
- Text becomes italic
- `·····` dots appear at the bottom as a visual edit hint
- Cursor changes to `cursor-text`
- Smooth transition (`transition-all duration-150`)

### Edit (after click)
- Same visual style as hover (consistent appearance)
- `contenteditable="true"` enabled on the text element
- Text is focused and editable
- Two icon buttons appear to the right of the block:
  - **Save** (Heroicon `check`) — persists via `$wire.saveBlock(blockId, content)`
  - **Restore** (Heroicon `arrow-uturn-left`) — resets to `original_content`, only visible when `is_user_edited === true`
- `Escape` key cancels editing and restores the text to its pre-edit value
- Clicking outside (blur) cancels editing (no auto-save)

## Alpine Architecture

Each block is wrapped in an Alpine `x-data` scope:

```js
x-data="{ editing: false, originalContent: '', currentContent: '' }"
```

- **Hover**: Pure CSS via Tailwind `group/block` + `group-hover/block:` utilities
- **Edit trigger**: `@click` sets `editing = true`, stores current text as `originalContent`, enables `contenteditable`, focuses element
- **Save**: Reads `innerText` from contenteditable, calls `$wire.saveBlock(blockId, content)`, sets `editing = false`
- **Restore**: Calls new `$wire.restoreBlock(blockId)` method
- **Paste sanitizing**: `@paste.prevent` handler inserts plaintext only (`e.clipboardData.getData('text/plain')`)
- **Escape**: `@keydown.escape` restores `innerText` to `originalContent`, sets `editing = false`

## Livewire Changes

### New method
- `restoreBlock(int $blockId): void` — resets a single block to its `original_content`

### Removed
- `$editingExampleIndex` property
- `$editingContents` property
- `startEditingExample()` method
- `cancelEditingExample()` method
- `saveExample()` method

### Kept unchanged
- `saveBlock()` — used for inline save
- `resetExample()` — stays in card footer
- `regenerateExample()` — stays in card footer
- All other methods

## Template Changes

### Block display (lines 203-218 in show.blade.php)
Each block gets a `group/block` wrapper div with Alpine. The block-type badge (A/B/C/D) stays on the left. The text area on the right becomes interactive with the 3 states described above.

### Edit mode section (lines 167-193)
Completely removed — no separate edit mode.

### Card footer (lines 225-241)
"Bearbeiten" button removed. "Regenerieren" and "Reset" buttons remain.

## Testing

- Feature test: `saveBlock()` persists correctly (already exists)
- Feature test: new `restoreBlock()` resets to original
- Feature test: removed methods no longer exist on component
