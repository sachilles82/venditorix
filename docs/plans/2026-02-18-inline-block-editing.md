# Inline Block Editing — Implementation Plan

> **For Claude:** REQUIRED SUB-SKILL: Use superpowers:executing-plans to implement this plan task-by-task.

**Goal:** Replace batch example editing with per-block inline editing via `contenteditable` in the stage flyout modal.

**Architecture:** Alpine.js manages per-block edit state (hover/click/escape). Livewire's existing `saveBlock()` handles persistence. A new `restoreBlock()` method handles single-block restore. The old batch editing code (`editingExampleIndex`, `editingContents`, `startEditingExample`, `cancelEditingExample`, `saveExample`) is removed.

**Tech Stack:** Livewire 4, Alpine.js, Tailwind CSS v4, Flux UI Pro, Pest 4

---

### Task 1: Add `restoreBlock()` method to Livewire component

**Files:**
- Modify: `app/Livewire/Scripts/Show.php:316` (after `saveBlock`)

**Step 1: Write the failing test**

Add to `tests/Feature/Scripts/ShowScriptTest.php`:

```php
use App\Enums\StageStatus;
use App\Livewire\Scripts\Show;
use App\Models\StageBlock;
use Livewire\Livewire;

test('restoreBlock resets a single block to its original content', function () {
    $user = User::factory()->create();
    $script = Script::factory()->complete()->create(['user_id' => $user->id]);
    $stage = ScriptStage::factory()->generated()->create([
        'script_id' => $script->id,
        'stage_number' => 1,
        'name' => 'Aufwärmphase und Vertrauensaufbau',
    ]);
    $block = StageBlock::factory()->userEdited()->create([
        'script_stage_id' => $stage->id,
        'block_type' => 'A',
        'label' => 'Startsequenz',
        'content' => 'Edited content',
        'original_content' => 'Original content',
        'sort_order' => 0,
    ]);

    Livewire::actingAs($user)
        ->test(Show::class, ['script' => $script])
        ->call('restoreBlock', $block->id);

    $block->refresh();
    expect($block->content)->toBe('Original content');
    expect($block->original_content)->toBeNull();
    expect($block->is_user_edited)->toBeFalse();
});

test('restoreBlock does nothing when block has no original content', function () {
    $user = User::factory()->create();
    $script = Script::factory()->complete()->create(['user_id' => $user->id]);
    $stage = ScriptStage::factory()->generated()->create([
        'script_id' => $script->id,
        'stage_number' => 1,
        'name' => 'Aufwärmphase und Vertrauensaufbau',
    ]);
    $block = StageBlock::factory()->create([
        'script_stage_id' => $stage->id,
        'content' => 'Generated content',
        'original_content' => null,
        'sort_order' => 0,
    ]);

    Livewire::actingAs($user)
        ->test(Show::class, ['script' => $script])
        ->call('restoreBlock', $block->id);

    $block->refresh();
    expect($block->content)->toBe('Generated content');
    expect($block->is_user_edited)->toBeFalse();
});

test('restoreBlock denies access to blocks from other scripts', function () {
    $user = User::factory()->create();
    $script = Script::factory()->complete()->create(['user_id' => $user->id]);
    $otherScript = Script::factory()->complete()->create();
    $otherStage = ScriptStage::factory()->generated()->create([
        'script_id' => $otherScript->id,
        'stage_number' => 1,
    ]);
    $block = StageBlock::factory()->userEdited()->create([
        'script_stage_id' => $otherStage->id,
        'sort_order' => 0,
    ]);

    Livewire::actingAs($user)
        ->test(Show::class, ['script' => $script])
        ->call('restoreBlock', $block->id)
        ->assertForbidden();
});
```

**Step 2: Run tests to verify they fail**

Run: `php artisan test --compact --filter=restoreBlock`
Expected: FAIL — method `restoreBlock` does not exist

**Step 3: Implement `restoreBlock()` in Show.php**

Add after `saveBlock()` method (line 316):

```php
public function restoreBlock(int $blockId): void
{
    $block = StageBlock::findOrFail($blockId);
    abort_unless($block->stage->script_id === $this->script->id, 403);

    if (! $block->original_content) {
        return;
    }

    $block->update([
        'content' => $block->original_content,
        'original_content' => null,
        'is_user_edited' => false,
    ]);

    $block->stage->update([
        'generated_text' => $block->stage->blocks()->orderBy('sort_order')->pluck('content')->implode(' '),
    ]);

    unset($this->blocks, $this->preview, $this->stageCards, $this->exampleGroups);
}
```

**Step 4: Run tests to verify they pass**

Run: `php artisan test --compact --filter=restoreBlock`
Expected: PASS (3 tests)

**Step 5: Commit**

```bash
git add app/Livewire/Scripts/Show.php tests/Feature/Scripts/ShowScriptTest.php
git commit -m "feat: add restoreBlock method for single-block restore"
```

---

### Task 2: Remove old batch editing code from Livewire component

**Files:**
- Modify: `app/Livewire/Scripts/Show.php`

**Step 1: Write the failing test**

Add to `tests/Feature/Scripts/ShowScriptTest.php`:

```php
test('old batch editing methods are removed', function () {
    $show = new \ReflectionClass(Show::class);
    expect($show->hasMethod('startEditingExample'))->toBeFalse();
    expect($show->hasMethod('cancelEditingExample'))->toBeFalse();
    expect($show->hasMethod('saveExample'))->toBeFalse();
    expect($show->hasProperty('editingExampleIndex'))->toBeFalse();
    expect($show->hasProperty('editingContents'))->toBeFalse();
});
```

**Step 2: Run test to verify it fails**

Run: `php artisan test --compact --filter="old batch editing"`
Expected: FAIL — methods still exist

**Step 3: Remove the old code from Show.php**

Delete these sections:
- Line 21: `public ?int $editingExampleIndex = null;`
- Lines 23-24: `public array $editingContents = [];`
- Lines 118-119: References to `editingExampleIndex` and `editingContents` in `openStage()`
- Lines 130-131: References in `closeStage()`
- Lines 135-148: `startEditingExample()` method
- Lines 150-154: `cancelEditingExample()` method
- Lines 156-190: `saveExample()` method

In `openStage()`, remove:
```php
$this->editingExampleIndex = null;
$this->editingContents = [];
```

In `closeStage()`, remove:
```php
$this->editingExampleIndex = null;
$this->editingContents = [];
```

**Step 4: Run test to verify it passes**

Run: `php artisan test --compact --filter="old batch editing"`
Expected: PASS

**Step 5: Run all ShowScript tests to verify nothing else broke**

Run: `php artisan test --compact --filter=ShowScriptTest`
Expected: All PASS

**Step 6: Run Pint**

Run: `vendor/bin/pint --dirty --format agent`

**Step 7: Commit**

```bash
git add app/Livewire/Scripts/Show.php tests/Feature/Scripts/ShowScriptTest.php
git commit -m "refactor: remove old batch editing code from Show component"
```

---

### Task 3: Replace Blade template — remove old edit mode, add inline editing

**Files:**
- Modify: `resources/views/livewire/scripts/show.blade.php:146-245` (example groups section)

**Step 1: Replace the Card Body section (lines 165-222)**

The entire `@if($editingExampleIndex === $group['index'])` / `@else` block gets replaced with a single view that has inline editing per block.

Remove lines 166-222 (the `<div class="px-4 py-4" wire:sort:ignore>` content) and replace with:

```blade
<div class="px-4 py-4" wire:sort:ignore>
    {{-- Preview --}}
    <div class="mb-4 rounded-md border-l-2 border-zinc-200 bg-zinc-50 px-3 py-2.5 dark:border-zinc-600 dark:bg-zinc-900/40">
        <flux:text class="text-sm italic leading-relaxed text-zinc-500 dark:text-zinc-400">{{ $group['preview'] }}</flux:text>
    </div>

    {{-- Block Breakdown with Inline Editing --}}
    <div class="space-y-2.5">
        @foreach($group['blocks'] as $block)
            <div
                wire:key="block-{{ $block->id }}"
                x-data="{
                    editing: false,
                    originalContent: '',
                    startEditing() {
                        if (this.editing) return;
                        this.originalContent = this.$refs.content.innerText;
                        this.editing = true;
                        this.$nextTick(() => {
                            this.$refs.content.setAttribute('contenteditable', 'true');
                            this.$refs.content.focus();
                        });
                    },
                    cancelEditing() {
                        this.$refs.content.innerText = this.originalContent;
                        this.$refs.content.removeAttribute('contenteditable');
                        this.editing = false;
                    },
                    save() {
                        const content = this.$refs.content.innerText.trim();
                        this.$refs.content.removeAttribute('contenteditable');
                        this.editing = false;
                        $wire.saveBlock({{ $block->id }}, content);
                    },
                    restore() {
                        this.$refs.content.removeAttribute('contenteditable');
                        this.editing = false;
                        $wire.restoreBlock({{ $block->id }});
                    },
                    handlePaste(e) {
                        e.preventDefault();
                        const text = e.clipboardData.getData('text/plain');
                        document.execCommand('insertText', false, text);
                    }
                }"
                class="group/block flex items-start gap-2.5"
            >
                <span @class([
                    'mt-0.5 flex size-5 shrink-0 items-center justify-center rounded text-[10px] font-semibold',
                    'bg-sky-100 text-sky-700 dark:bg-sky-900/40 dark:text-sky-300' => $block->block_type === 'A',
                    'bg-teal-100 text-teal-700 dark:bg-teal-900/40 dark:text-teal-300' => $block->block_type === 'B',
                    'bg-orange-100 text-orange-700 dark:bg-orange-900/40 dark:text-orange-300' => $block->block_type === 'C',
                    'bg-violet-100 text-violet-700 dark:bg-violet-900/40 dark:text-violet-300' => $block->block_type === 'D',
                ])>{{ $block->block_type }}</span>
                <div class="min-w-0 flex-1">
                    <flux:text class="text-[11px] font-medium uppercase tracking-wide text-zinc-400 dark:text-zinc-500">{{ $block->label }}</flux:text>
                    <div
                        class="relative cursor-text rounded-md px-2 py-1 -mx-2 -my-1 transition-all duration-150"
                        :class="editing
                            ? 'bg-zinc-100 dark:bg-zinc-700/50 italic'
                            : 'group-hover/block:bg-zinc-100 dark:group-hover/block:bg-zinc-700/50 group-hover/block:italic'"
                        @click="startEditing"
                    >
                        <p
                            x-ref="content"
                            class="text-sm leading-relaxed outline-none"
                            @keydown.escape="cancelEditing"
                            @paste="handlePaste"
                        >{{ $block->content }}</p>
                        <div
                            class="mt-1 text-center text-xs tracking-[0.3em] text-zinc-300 dark:text-zinc-600 transition-opacity duration-150"
                            :class="editing ? 'opacity-100' : 'opacity-0 group-hover/block:opacity-100'"
                        >&middot;&middot;&middot;&middot;&middot;</div>
                    </div>
                </div>
                {{-- Save / Restore buttons --}}
                <div
                    class="mt-5 flex shrink-0 items-center gap-1 transition-opacity duration-150"
                    :class="editing ? 'opacity-100' : 'opacity-0 pointer-events-none'"
                >
                    <button
                        type="button"
                        @click="save"
                        class="rounded-md p-1 text-zinc-400 transition-colors hover:bg-emerald-50 hover:text-emerald-600 dark:hover:bg-emerald-900/30 dark:hover:text-emerald-400"
                        title="{{ __('Speichern') }}"
                    >
                        <flux:icon.check class="size-4" />
                    </button>
                    @if($block->is_user_edited)
                        <button
                            type="button"
                            @click="restore"
                            class="rounded-md p-1 text-zinc-400 transition-colors hover:bg-amber-50 hover:text-amber-600 dark:hover:bg-amber-900/30 dark:hover:text-amber-400"
                            title="{{ __('Wiederherstellen') }}"
                        >
                            <flux:icon.arrow-uturn-left class="size-4" />
                        </button>
                    @endif
                </div>
            </div>
        @endforeach
    </div>
</div>
```

**Step 2: Replace the Card Footer section (lines 224-241)**

Remove the "Bearbeiten" button from the footer. Replace with:

```blade
{{-- Card Footer --}}
<div class="flex items-center justify-end bg-zinc-50 px-4 py-2.5 dark:bg-zinc-900/30" wire:sort:ignore>
    <flux:button.group>
        <flux:button size="xs" variant="ghost" wire:click="regenerateExample({{ $group['index'] }})" wire:confirm="{{ __('Dieses Beispiel wirklich neu generieren?') }}" icon="arrow-path">
            {{ __('Regenerieren') }}
        </flux:button>
        @if($group['hasUserEdits'])
            <flux:button size="xs" variant="ghost" wire:click="resetExample({{ $group['index'] }})" wire:confirm="{{ __('Dieses Beispiel auf das Original zuruecksetzen?') }}" icon="arrow-uturn-left">
                {{ __('Reset') }}
            </flux:button>
        @endif
    </flux:button.group>
</div>
```

Note: The old `@if($editingExampleIndex !== $group['index'])` condition is removed — the footer is always visible now.

**Step 3: Verify in browser**

Open: `https://venditorix.test/scripts/{id}` → click a stage → hover over block text → verify hover styles → click → verify contenteditable → type → save → verify persisted.

If frontend changes are not visible, run: `npm run build`

**Step 4: Run all tests**

Run: `php artisan test --compact --filter=ShowScriptTest`
Expected: All PASS

**Step 5: Run Pint**

Run: `vendor/bin/pint --dirty --format agent`

**Step 6: Commit**

```bash
git add resources/views/livewire/scripts/show.blade.php
git commit -m "feat: replace batch edit mode with per-block inline editing"
```

---

### Task 4: Final verification and cleanup

**Files:**
- Review: `app/Livewire/Scripts/Show.php`
- Review: `resources/views/livewire/scripts/show.blade.php`

**Step 1: Run the full test suite**

Run: `php artisan test --compact`
Expected: All PASS

**Step 2: Run Pint on all changed files**

Run: `vendor/bin/pint --dirty --format agent`

**Step 3: Verify in browser**

Test the complete flow:
1. Open a script cockpit page
2. Click a generated stage card
3. Hover over a block → background darkens, text italic, dots appear
4. Click the block → text becomes editable, save/restore buttons appear
5. Edit text → click save → verify content persists
6. Edit again → press Escape → verify content reverts
7. For a user-edited block → click restore icon → verify it resets to original
8. Drag-and-drop examples still works
9. Regenerate example still works
10. Regenerate stage still works

**Step 4: Commit if any cleanup was needed**

```bash
git add -A
git commit -m "chore: cleanup after inline editing implementation"
```
