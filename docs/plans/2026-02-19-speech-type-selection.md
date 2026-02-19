# Speech Type & Leitfaden Selection Implementation Plan

> **For Claude:** REQUIRED SUB-SKILL: Use superpowers:executing-plans to implement this plan task-by-task.

**Goal:** Add speech type (Telefon/POS) and guide subtype selection to the Script creation form.

**Architecture:** A single `SpeechType` PHP string-backed enum with 10 cases. Each case has `category()` (returns `'telefon'`/`'pos'`) and `label()` methods. The category is derived, not stored. The UI uses a segmented radio group for category toggle, and cards for guide subtype selection.

**Tech Stack:** Laravel 12, Livewire 4, Flux UI Pro v2, Pest 4

---

### Task 1: Create SpeechType Enum

**Files:**
- Create: `app/Enums/SpeechType.php`

**Step 1: Create the enum file**

Use `php artisan make:enum SpeechType` or create manually. Follow existing enum conventions from `app/Enums/BeliefScope.php` and `app/Enums/ScriptStatus.php`.

```php
<?php

namespace App\Enums;

enum SpeechType: string
{
    // Telefon
    case TermineNeukunden = 'termine-neukunden';
    case WeiterempfehlungenHolen = 'weiterempfehlungen-holen';
    case WeiterempfehlungenTerminieren = 'weiterempfehlungen-terminieren';
    case AnfragenTerminieren = 'anfragen-terminieren';
    case AngeboteVerfolgen = 'angebote-verfolgen';
    case ZusatzQuerverkauf = 'zusatz-querverkauf';
    case StornosHeilen = 'stornos-heilen';

    // POS
    case VerkaufsleitfadenPos = 'verkaufsleitfaden-pos';
    case VerkaufsleitfadenKundenbesuch = 'verkaufsleitfaden-kundenbesuch';
    case VerkaufsleitfadenMesse = 'verkaufsleitfaden-messe';

    public function category(): string
    {
        return match ($this) {
            self::TermineNeukunden,
            self::WeiterempfehlungenHolen,
            self::WeiterempfehlungenTerminieren,
            self::AnfragenTerminieren,
            self::AngeboteVerfolgen,
            self::ZusatzQuerverkauf,
            self::StornosHeilen => 'telefon',

            self::VerkaufsleitfadenPos,
            self::VerkaufsleitfadenKundenbesuch,
            self::VerkaufsleitfadenMesse => 'pos',
        };
    }

    public function label(): string
    {
        return match ($this) {
            self::TermineNeukunden => 'Termine mit neuen Kunden abmachen',
            self::WeiterempfehlungenHolen => 'Weiterempfehlungen holen',
            self::WeiterempfehlungenTerminieren => 'Weiterempfehlungen terminieren',
            self::AnfragenTerminieren => 'Eingehende Anfragen terminieren',
            self::AngeboteVerfolgen => 'Angebote verfolgen und zum Abschluss fuehren',
            self::ZusatzQuerverkauf => 'Termine fuer Zusatz- und Querverkaeufe abmachen',
            self::StornosHeilen => 'Stornos, Kuendigungen und Reklamationen heilen',
            self::VerkaufsleitfadenPos => 'Verkaufsleitfaden POS',
            self::VerkaufsleitfadenKundenbesuch => 'Verkaufsleitfaden Kundenbesuch',
            self::VerkaufsleitfadenMesse => 'Verkaufsleitfaden Messe & Veranstaltungen',
        };
    }

    /** @return array<int, self> */
    public static function forCategory(string $category): array
    {
        return array_values(array_filter(
            self::cases(),
            fn (self $case) => $case->category() === $category,
        ));
    }
}
```

**Step 2: Commit**

```bash
git add app/Enums/SpeechType.php
git commit -m "feat: add SpeechType enum with category and label methods"
```

---

### Task 2: Write Failing Tests for Speech Type Selection

**Files:**
- Modify: `tests/Feature/Scripts/CreateScriptTest.php`

**Step 1: Write the failing tests**

Add these tests to `tests/Feature/Scripts/CreateScriptTest.php`:

```php
test('wizard validates speech type is required', function () {
    Livewire::test(\App\Livewire\Scripts\Create::class)
        ->set('speechType', '')
        ->call('generate')
        ->assertHasErrors(['speechType']);
});

test('wizard validates speech type must be valid enum value', function () {
    Livewire::test(\App\Livewire\Scripts\Create::class)
        ->set('speechType', 'invalid-type')
        ->call('generate')
        ->assertHasErrors(['speechType']);
});

test('wizard creates script with selected speech type', function () {
    Livewire::test(\App\Livewire\Scripts\Create::class)
        ->set('name', 'Mein Test-Script')
        ->set('speechCategory', 'telefon')
        ->set('speechType', 'termine-neukunden')
        ->set('industryId', $this->industry->id)
        ->set('productId', $this->product->id)
        ->set('targetAudienceId', $this->targetAudience->id)
        ->set('selectedBeliefIds', [$this->generalBelief->id])
        ->set('exampleCount', 3)
        ->set('exampleSize', 'mittel')
        ->call('generate')
        ->assertRedirect();

    $script = Script::first();
    expect($script->speech_type)->toBe(\App\Enums\SpeechType::TermineNeukunden);
});

test('switching speech category resets speech type selection', function () {
    Livewire::test(\App\Livewire\Scripts\Create::class)
        ->set('speechCategory', 'telefon')
        ->set('speechType', 'termine-neukunden')
        ->set('speechCategory', 'pos')
        ->assertSet('speechType', null);
});
```

**Step 2: Run tests to verify they fail**

Run: `php artisan test --compact --filter=CreateScriptTest`
Expected: FAIL (speechType property doesn't exist yet, validation not added)

**Step 3: Commit failing tests**

```bash
git add tests/Feature/Scripts/CreateScriptTest.php
git commit -m "test: add failing tests for speech type selection"
```

---

### Task 3: Migration to Update speech_type Values

**Files:**
- Create: `database/migrations/YYYY_MM_DD_HHMMSS_update_speech_type_values.php`

**Step 1: Create migration**

Run: `php artisan make:migration update_speech_type_values --no-interaction`

```php
public function up(): void
{
    DB::table('scripts')
        ->where('speech_type', 'nk-pos')
        ->update(['speech_type' => 'verkaufsleitfaden-pos']);

    DB::table('stage_library_examples')
        ->where('speech_type', 'nk-pos')
        ->update(['speech_type' => 'verkaufsleitfaden-pos']);

    Schema::table('scripts', function (Blueprint $table) {
        $table->string('speech_type')->default('verkaufsleitfaden-pos')->change();
    });

    Schema::table('stage_library_examples', function (Blueprint $table) {
        $table->string('speech_type')->default('verkaufsleitfaden-pos')->change();
    });
}

public function down(): void
{
    DB::table('scripts')
        ->where('speech_type', 'verkaufsleitfaden-pos')
        ->update(['speech_type' => 'nk-pos']);

    DB::table('stage_library_examples')
        ->where('speech_type', 'verkaufsleitfaden-pos')
        ->update(['speech_type' => 'nk-pos']);

    Schema::table('scripts', function (Blueprint $table) {
        $table->string('speech_type')->default('nk-pos')->change();
    });

    Schema::table('stage_library_examples', function (Blueprint $table) {
        $table->string('speech_type')->default('nk-pos')->change();
    });
}
```

**Step 2: Run migration**

Run: `php artisan migrate`

**Step 3: Update Script model cast**

In `app/Models/Script.php`, add `SpeechType` cast in the `casts()` method:

```php
use App\Enums\SpeechType;

protected function casts(): array
{
    return [
        'status' => ScriptStatus::class,
        'speech_type' => SpeechType::class,
    ];
}
```

**Step 4: Update ScriptFactory**

In `database/factories/ScriptFactory.php`, change `'speech_type' => 'nk-pos'` to:

```php
'speech_type' => SpeechType::VerkaufsleitfadenPos,
```

Add `use App\Enums\SpeechType;` import.

**Step 5: Update StageLibraryExampleSeeder**

In `database/seeders/StageLibraryExampleSeeder.php`, change `'speech_type' => 'nk-pos'` to:

```php
'speech_type' => SpeechType::VerkaufsleitfadenPos->value,
```

Add `use App\Enums\SpeechType;` import.

**Step 6: Commit**

```bash
git add database/migrations/*update_speech_type_values* app/Models/Script.php database/factories/ScriptFactory.php database/seeders/StageLibraryExampleSeeder.php
git commit -m "feat: migrate speech_type from nk-pos to SpeechType enum"
```

---

### Task 4: Add Speech Type to Livewire Create Component

**Files:**
- Modify: `app/Livewire/Scripts/Create.php`

**Step 1: Add properties**

Add these properties after the existing `$name` property:

```php
public string $speechCategory = 'telefon';

public ?string $speechType = null;
```

**Step 2: Add updatedSpeechCategory lifecycle hook**

Add after the existing `updatedProductId()` method:

```php
public function updatedSpeechCategory(): void
{
    $this->speechType = null;
}
```

**Step 3: Update validation in generate()**

Add to the validation array in `generate()`:

```php
'speechType' => ['required', 'string', Rule::enum(SpeechType::class)],
```

Add `use Illuminate\Validation\Rule;` and `use App\Enums\SpeechType;` imports.

**Step 4: Add speech_type to script creation**

In `generate()`, add `speech_type` to the `create()` call:

```php
$script = Auth::user()->scripts()->create([
    'name' => $validated['name'],
    'speech_type' => $validated['speechType'],
    'industry_id' => $validated['industryId'],
    'product_id' => $validated['productId'],
    'target_audience_id' => $validated['targetAudienceId'],
    'status' => ScriptStatus::Generating,
    'ai_provider' => config('ai.default'),
]);
```

**Step 5: Update existing test to include speechType**

In `tests/Feature/Scripts/CreateScriptTest.php`, update the test `wizard creates script with selected beliefs and dispatches job` to include:

```php
->set('speechType', 'verkaufsleitfaden-pos')
```

And add assertion:

```php
->and($script->speech_type)->toBe(\App\Enums\SpeechType::VerkaufsleitfadenPos)
```

**Step 6: Run tests**

Run: `php artisan test --compact --filter=CreateScriptTest`
Expected: All tests pass

**Step 7: Commit**

```bash
git add app/Livewire/Scripts/Create.php tests/Feature/Scripts/CreateScriptTest.php
git commit -m "feat: add speech type selection to Create component with validation"
```

---

### Task 5: Add Speech Type UI to Blade Template

**Files:**
- Modify: `resources/views/livewire/scripts/create.blade.php`

**Step 1: Add new Section 2 after Section 1 (Script Name)**

Insert after the closing `</flux:card>` of Section 1 (line 42), before the current Section 2 (Branche & Produkt). Use Flux UI Pro's `variant="segmented"` for the Telefon/POS toggle and `variant="cards"` for the guide subtypes.

```blade
{{-- Section 2: Leitfaden --}}
<flux:card class="space-y-1">
    <div class="flex items-center gap-3">
        <span class="flex size-7 shrink-0 items-center justify-center rounded-lg bg-zinc-900 text-xs font-bold text-white dark:bg-zinc-100 dark:text-zinc-900">2</span>
        <flux:heading size="lg">{{ __('Leitfaden waehlen') }}</flux:heading>
    </div>
    <flux:text class="mb-4 pl-10">{{ __('Waehlen Sie die Art des Verkaufsgespraeches und den passenden Leitfaden.') }}</flux:text>

    <div class="space-y-4 pl-10">
        <flux:radio.group wire:model.live="speechCategory" :label="__('Gespraechsart')" variant="segmented">
            <flux:radio value="telefon" label="Telefon" icon="phone" />
            <flux:radio value="pos" label="POS" icon="building-storefront" />
        </flux:radio.group>

        <flux:radio.group wire:model="speechType" :label="__('Leitfaden')" variant="cards" class="max-sm:flex-col">
            @foreach(\App\Enums\SpeechType::forCategory($speechCategory) as $type)
                <flux:radio :value="$type->value" :label="$type->label()" />
            @endforeach
        </flux:radio.group>

        <flux:error name="speechType" />
    </div>
</flux:card>
```

**Step 2: Renumber existing sections**

Update the section number badges:
- Current Section 2 (Branche & Produkt) -> `3`
- Current Section 3 (Zielgruppe) -> `4`
- Current Section 4 (Glaubenssaetze) -> `5`
- Current Section 5 (Anzahl Wirklichkeiten) -> `6`
- Current Section 6 (Ausfuehrlichkeit) -> `7`

**Step 3: Run Pint**

Run: `vendor/bin/pint --dirty --format agent`

**Step 4: Verify page renders**

Run: `php artisan test --compact --filter="wizard page renders"`
Expected: PASS

**Step 5: Commit**

```bash
git add resources/views/livewire/scripts/create.blade.php
git commit -m "feat: add speech type selection UI with segmented radio and cards"
```

---

### Task 6: Run Full Test Suite and Fix

**Step 1: Run all CreateScript tests**

Run: `php artisan test --compact --filter=CreateScriptTest`
Expected: All tests pass

**Step 2: Run full test suite**

Run: `php artisan test --compact`
Expected: All tests pass. Fix any failures.

**Step 3: Run Pint on all changed files**

Run: `vendor/bin/pint --dirty --format agent`

**Step 4: Final commit if any fixes needed**

```bash
git add -A
git commit -m "fix: resolve test failures from speech type integration"
```
