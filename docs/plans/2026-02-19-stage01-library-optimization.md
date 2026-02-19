# Stage 01 Library & Optimization Implementation Plan

> **For Claude:** REQUIRED SUB-SKILL: Use superpowers:executing-plans to implement this plan task-by-task.

**Goal:** Improve Stage 1 generation quality by adding a reference library of 34 examples, restructuring the Create flow with better UX, and overhauling the AI agent prompt.

**Architecture:** Library-First approach — a new `StageLibraryExample` model stores 34 pre-parsed examples as structured DB records. The Create flow gets a repeater input for customer concerns and a select for example count. The `Stage01WarmUpAgent` prompt is rebuilt with theoretical foundation, progressive dramaturgy, and dynamic few-shot examples from the library.

**Tech Stack:** Laravel 12, Livewire 4, Flux UI Pro, Pest 4, DeepSeek AI via Laravel AI

---

### Task 1: StageLibraryExample Migration

**Files:**
- Create: `database/migrations/XXXX_create_stage_library_examples_table.php`

**Step 1: Create migration via artisan**

Run:
```bash
php artisan make:migration create_stage_library_examples_table --no-interaction
```

**Step 2: Write the migration**

Open the created migration file and replace its `up()` method with:

```php
public function up(): void
{
    Schema::create('stage_library_examples', function (Blueprint $table) {
        $table->id();
        $table->unsignedTinyInteger('stage_number')->index();
        $table->string('speech_type')->default('nk-pos');
        $table->unsignedSmallInteger('example_number');
        $table->text('block_a');
        $table->text('block_b');
        $table->text('block_c');
        $table->text('block_d')->nullable();
        $table->text('full_text');
        $table->string('category')->nullable();
        $table->timestamps();
    });
}

public function down(): void
{
    Schema::dropIfExists('stage_library_examples');
}
```

**Step 3: Run the migration**

Run: `php artisan migrate`
Expected: Table `stage_library_examples` created successfully.

**Step 4: Commit**

```bash
git add database/migrations/*_create_stage_library_examples_table.php
git commit -m "feat: add stage_library_examples migration"
```

---

### Task 2: StageLibraryExample Model + Factory

**Files:**
- Create: `app/Models/StageLibraryExample.php`
- Create: `database/factories/StageLibraryExampleFactory.php`
- Create: `tests/Feature/Models/StageLibraryExampleTest.php`

**Step 1: Create the model with factory**

Run:
```bash
php artisan make:model StageLibraryExample --factory --no-interaction
```

**Step 2: Write the failing test**

Create `tests/Feature/Models/StageLibraryExampleTest.php`:

```php
<?php

use App\Models\StageLibraryExample;

test('library example has required attributes', function () {
    $example = StageLibraryExample::factory()->create([
        'stage_number' => 1,
        'speech_type' => 'nk-pos',
        'example_number' => 1,
        'block_a' => 'Vermutlich',
        'block_b' => 'haben Sie sich an uns gewandt, weil Sie auf der Suche nach',
        'block_c' => 'einem wirklich guten Angebot sind',
        'block_d' => 'oder?',
        'full_text' => 'Vermutlich haben Sie sich an uns gewandt, weil Sie auf der Suche nach einem wirklich guten Angebot sind, oder?',
        'category' => 'Anbietersuche',
    ]);

    expect($example->stage_number)->toBe(1)
        ->and($example->speech_type)->toBe('nk-pos')
        ->and($example->block_a)->toBe('Vermutlich')
        ->and($example->block_d)->toBe('oder?')
        ->and($example->full_text)->toContain('Vermutlich');
});

test('library example allows nullable block_d', function () {
    $example = StageLibraryExample::factory()->create([
        'block_d' => null,
    ]);

    expect($example->block_d)->toBeNull();
});

test('library examples can be filtered by stage number', function () {
    StageLibraryExample::factory()->count(3)->create(['stage_number' => 1]);
    StageLibraryExample::factory()->count(2)->create(['stage_number' => 2]);

    expect(StageLibraryExample::where('stage_number', 1)->count())->toBe(3)
        ->and(StageLibraryExample::where('stage_number', 2)->count())->toBe(2);
});
```

**Step 3: Run test to verify it fails**

Run: `php artisan test --compact --filter=StageLibraryExampleTest`
Expected: FAIL (model not configured yet)

**Step 4: Write the model**

Edit `app/Models/StageLibraryExample.php`:

```php
<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class StageLibraryExample extends Model
{
    /** @use HasFactory<\Database\Factories\StageLibraryExampleFactory> */
    use HasFactory;

    protected $fillable = [
        'stage_number',
        'speech_type',
        'example_number',
        'block_a',
        'block_b',
        'block_c',
        'block_d',
        'full_text',
        'category',
    ];
}
```

**Step 5: Write the factory**

Edit `database/factories/StageLibraryExampleFactory.php`:

```php
<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\StageLibraryExample>
 */
class StageLibraryExampleFactory extends Factory
{
    public function definition(): array
    {
        return [
            'stage_number' => 1,
            'speech_type' => 'nk-pos',
            'example_number' => fake()->unique()->numberBetween(1, 100),
            'block_a' => fake()->randomElement(['Vermutlich', 'Moeglicherweise', 'Vielleicht']),
            'block_b' => fake()->sentence(),
            'block_c' => fake()->sentence(),
            'block_d' => fake()->randomElement(['oder?', 'nicht wahr?', "stimmt's?"]),
            'full_text' => fake()->paragraph(),
            'category' => null,
        ];
    }
}
```

**Step 6: Run test to verify it passes**

Run: `php artisan test --compact --filter=StageLibraryExampleTest`
Expected: PASS (3 tests)

**Step 7: Commit**

```bash
git add app/Models/StageLibraryExample.php database/factories/StageLibraryExampleFactory.php tests/Feature/Models/StageLibraryExampleTest.php
git commit -m "feat: add StageLibraryExample model, factory, and tests"
```

---

### Task 3: Seed the 34 Stage 1 Examples

**Files:**
- Create: `database/seeders/StageLibraryExampleSeeder.php`
- Modify: `database/seeders/DatabaseSeeder.php`
- Reference: `docs/venditorix-nk-pos-stufe-01-aufwaermphase.md` (section 4, lines 180-217, contains the 34 examples)

**Step 1: Create the seeder**

Run:
```bash
php artisan make:seeder StageLibraryExampleSeeder --no-interaction
```

**Step 2: Write the seeder**

The seeder must parse each of the 34 examples from the doc into A+B+C+D blocks. The full examples are in `docs/venditorix-nk-pos-stufe-01-aufwaermphase.md` lines 184-217.

Each example follows the A+B+C+D pattern. Parse each one by identifying:
- **block_a**: The opening phrase (Startsequenz) — matches one of the 41 type-A building blocks
- **block_b**: The perception/feeling verb phrase
- **block_c**: The folk belief / customer concern
- **block_d**: The confirmation tag at the end (`oder?`, `nicht wahr?`, `stimmt's?`, `sehe ich das richtig?`)
- **full_text**: The complete sentence as-is from the doc

Write `database/seeders/StageLibraryExampleSeeder.php`:

```php
<?php

namespace Database\Seeders;

use App\Models\StageLibraryExample;
use Illuminate\Database\Seeder;

class StageLibraryExampleSeeder extends Seeder
{
    public function run(): void
    {
        StageLibraryExample::query()->where('stage_number', 1)->delete();

        foreach ($this->stage1Examples() as $index => $example) {
            StageLibraryExample::create([
                'stage_number' => 1,
                'speech_type' => 'nk-pos',
                'example_number' => $index + 1,
                ...$example,
            ]);
        }
    }

    /** @return array<int, array{block_a: string, block_b: string, block_c: string, block_d: string|null, full_text: string, category: string|null}> */
    private function stage1Examples(): array
    {
        return [
            // Manually parse all 34 examples from the doc.
            // Each entry: block_a, block_b, block_c, block_d, full_text, category
            // Example 1:
            [
                'block_a' => 'Vermutlich',
                'block_b' => 'haben Sie sich an uns gewandt, weil Sie auf der Suche nach',
                'block_c' => 'einem wirklich guten Angebot sind',
                'block_d' => 'oder?',
                'full_text' => 'Vermutlich haben Sie sich an uns gewandt, weil Sie auf der Suche nach einem wirklich guten Angebot sind, oder?',
                'category' => 'Anbietersuche',
            ],
            // ... continue for all 34 examples
            // Parse from docs/venditorix-nk-pos-stufe-01-aufwaermphase.md lines 184-217
            // IMPORTANT: Preserve exact German text. Each sentence ends with one of:
            //   "oder?", "nicht wahr?", "stimmt's?", "sehe ich das richtig?"
        ];
    }
}
```

**IMPORTANT for the implementer:** You MUST parse all 34 examples from the doc. Read `docs/venditorix-nk-pos-stufe-01-aufwaermphase.md` section 4 (lines 184-217). Each numbered item is one example. The parsing logic is:
1. Identify the confirmation tag (block_d) — it's always the last word(s): `oder?`, `nicht wahr?`, `stimmt's?`, `sehe ich das richtig?`, `ist doch so, oder?`
2. Identify the opening phrase (block_a) — it matches one of the 41 type-A building blocks from section 3
3. The perception phrase (block_b) follows block_a and leads into block_c
4. The folk belief (block_c) is the core statement between block_b and block_d
5. Assign a category (e.g., "Anbietersuche", "Vertrauen", "Preisbedenken", "Qualitaet", "Erfahrung")

**Step 3: Register seeder in DatabaseSeeder**

Add to `database/seeders/DatabaseSeeder.php`:

```php
public function run(): void
{
    // existing code...

    $this->call(StageLibraryExampleSeeder::class);
}
```

**Step 4: Run the seeder**

Run: `php artisan db:seed --class=StageLibraryExampleSeeder`
Expected: 34 rows inserted into `stage_library_examples`.

**Step 5: Write a test to verify the seeder**

Create `tests/Feature/Seeders/StageLibraryExampleSeederTest.php`:

```php
<?php

use App\Models\StageLibraryExample;
use Database\Seeders\StageLibraryExampleSeeder;

test('seeder creates 34 stage 1 library examples', function () {
    $this->seed(StageLibraryExampleSeeder::class);

    expect(StageLibraryExample::where('stage_number', 1)->count())->toBe(34);
});

test('seeder examples have all required fields populated', function () {
    $this->seed(StageLibraryExampleSeeder::class);

    StageLibraryExample::where('stage_number', 1)->each(function ($example) {
        expect($example->block_a)->not->toBeEmpty()
            ->and($example->block_b)->not->toBeEmpty()
            ->and($example->block_c)->not->toBeEmpty()
            ->and($example->block_d)->not->toBeEmpty()
            ->and($example->full_text)->not->toBeEmpty()
            ->and($example->example_number)->toBeGreaterThan(0);
    });
});

test('seeder is idempotent', function () {
    $this->seed(StageLibraryExampleSeeder::class);
    $this->seed(StageLibraryExampleSeeder::class);

    expect(StageLibraryExample::where('stage_number', 1)->count())->toBe(34);
});
```

**Step 6: Run seeder test**

Run: `php artisan test --compact --filter=StageLibraryExampleSeederTest`
Expected: PASS (3 tests)

**Step 7: Commit**

```bash
git add database/seeders/StageLibraryExampleSeeder.php database/seeders/DatabaseSeeder.php tests/Feature/Seeders/StageLibraryExampleSeederTest.php
git commit -m "feat: seed 34 Stage 1 library examples from Aufwaermphase doc"
```

---

### Task 4: Add `example_count` to ScriptStage

**Files:**
- Create: `database/migrations/XXXX_add_example_count_to_script_stages_table.php`
- Modify: `app/Models/ScriptStage.php:16` (add to $fillable)
- Modify: `database/factories/ScriptStageFactory.php:16` (add to definition)
- Create: test in `tests/Feature/Models/ScriptStageTest.php`

**Step 1: Write the failing test**

Add to `tests/Feature/Models/ScriptStageTest.php`:

```php
test('script stage has default example count of 3', function () {
    $stage = ScriptStage::factory()->create();

    expect($stage->example_count)->toBe(3);
});
```

**Step 2: Run test to verify it fails**

Run: `php artisan test --compact --filter="script stage has default example count"`
Expected: FAIL

**Step 3: Create migration**

Run:
```bash
php artisan make:migration add_example_count_to_script_stages_table --table=script_stages --no-interaction
```

Write the migration:

```php
public function up(): void
{
    Schema::table('script_stages', function (Blueprint $table) {
        $table->unsignedTinyInteger('example_count')->default(3)->after('status');
    });
}

public function down(): void
{
    Schema::table('script_stages', function (Blueprint $table) {
        $table->dropColumn('example_count');
    });
}
```

**Step 4: Run the migration**

Run: `php artisan migrate`

**Step 5: Update model and factory**

In `app/Models/ScriptStage.php`, add `'example_count'` to the `$fillable` array.

In `database/factories/ScriptStageFactory.php`, add `'example_count' => 3` to the `definition()` array.

**Step 6: Run test to verify it passes**

Run: `php artisan test --compact --filter="script stage has default example count"`
Expected: PASS

**Step 7: Commit**

```bash
git add database/migrations/*_add_example_count_to_script_stages_table.php app/Models/ScriptStage.php database/factories/ScriptStageFactory.php tests/Feature/Models/ScriptStageTest.php
git commit -m "feat: add example_count column to script_stages"
```

---

### Task 5: Refactor Create.php — Repeater Input + Example Count

**Files:**
- Modify: `app/Livewire/Scripts/Create.php`
- Modify: `resources/views/livewire/scripts/create.blade.php`
- Modify: `tests/Feature/Scripts/CreateScriptTest.php`

**Step 1: Update the failing test**

Rewrite `tests/Feature/Scripts/CreateScriptTest.php` to use the new input format:

```php
<?php

use App\Enums\ScriptStatus;
use App\Jobs\GenerateScriptStage;
use App\Models\Script;
use App\Models\User;
use Illuminate\Support\Facades\Queue;
use Livewire\Livewire;

beforeEach(function () {
    Queue::fake();
    $this->user = User::factory()->create();
    $this->actingAs($this->user);
});

test('wizard page renders', function () {
    $this->get(route('scripts.create'))->assertOk();
});

test('wizard creates script with repeater concerns and dispatches job', function () {
    Livewire::test(\App\Livewire\Scripts\Create::class)
        ->set('name', 'Mein Test-Script')
        ->set('industry', 'Versicherung')
        ->set('product', 'Lebensversicherung')
        ->set('targetAudience', 'Privatpersonen 30-50')
        ->set('customerConcerns', ['Zu teuer', 'Nur Provision', 'Brauche ich nicht'])
        ->set('exampleCount', 3)
        ->call('generate')
        ->assertRedirect();

    $script = Script::first();
    expect($script)->not->toBeNull()
        ->and($script->name)->toBe('Mein Test-Script')
        ->and($script->industry)->toBe('Versicherung')
        ->and($script->status)->toBe(ScriptStatus::Generating)
        ->and($script->customer_concerns)->toBe(['Zu teuer', 'Nur Provision', 'Brauche ich nicht'])
        ->and($script->stages)->toHaveCount(1)
        ->and($script->stages->first()->example_count)->toBe(3);

    Queue::assertPushed(GenerateScriptStage::class);
});

test('wizard validates required fields', function () {
    Livewire::test(\App\Livewire\Scripts\Create::class)
        ->set('name', '')
        ->set('industry', '')
        ->call('generate')
        ->assertHasErrors(['name', 'industry', 'product', 'targetAudience', 'customerConcerns']);
});

test('wizard validates example count range', function () {
    Livewire::test(\App\Livewire\Scripts\Create::class)
        ->set('exampleCount', 5)
        ->call('generate')
        ->assertHasErrors(['exampleCount']);
});

test('wizard validates customer concerns must have at least one entry', function () {
    Livewire::test(\App\Livewire\Scripts\Create::class)
        ->set('name', 'Test')
        ->set('industry', 'Test')
        ->set('product', 'Test')
        ->set('targetAudience', 'Test')
        ->set('customerConcerns', [])
        ->set('exampleCount', 3)
        ->call('generate')
        ->assertHasErrors(['customerConcerns']);
});

test('wizard filters empty concern entries', function () {
    Livewire::test(\App\Livewire\Scripts\Create::class)
        ->set('name', 'Test')
        ->set('industry', 'Test')
        ->set('product', 'Test')
        ->set('targetAudience', 'Test')
        ->set('customerConcerns', ['Zu teuer', '', 'Nur Provision', '  '])
        ->set('exampleCount', 2)
        ->call('generate')
        ->assertRedirect();

    $script = Script::first();
    expect($script->customer_concerns)->toBe(['Zu teuer', 'Nur Provision']);
});
```

**Step 2: Run tests to verify they fail**

Run: `php artisan test --compact --filter=CreateScriptTest`
Expected: FAIL (old test format no longer matches)

**Step 3: Rewrite Create.php**

Replace `app/Livewire/Scripts/Create.php` with:

```php
<?php

namespace App\Livewire\Scripts;

use App\Enums\ScriptStatus;
use App\Enums\StageStatus;
use App\Jobs\GenerateScriptStage;
use Illuminate\Support\Facades\Auth;
use Livewire\Component;

class Create extends Component
{
    public string $name = '';

    public string $industry = '';

    public string $product = '';

    public string $targetAudience = '';

    /** @var array<int, string> */
    public array $customerConcerns = [''];

    public int $exampleCount = 3;

    public function addConcern(): void
    {
        $this->customerConcerns[] = '';
    }

    public function removeConcern(int $index): void
    {
        unset($this->customerConcerns[$index]);
        $this->customerConcerns = array_values($this->customerConcerns);

        if (count($this->customerConcerns) === 0) {
            $this->customerConcerns = [''];
        }
    }

    public function generate(): void
    {
        $validated = $this->validate([
            'name' => ['required', 'string', 'max:255'],
            'industry' => ['required', 'string', 'max:255'],
            'product' => ['required', 'string', 'max:255'],
            'targetAudience' => ['required', 'string', 'max:255'],
            'customerConcerns' => ['required', 'array', 'min:1'],
            'customerConcerns.*' => ['nullable', 'string', 'max:500'],
            'exampleCount' => ['required', 'integer', 'min:2', 'max:4'],
        ]);

        $concerns = array_values(array_filter(
            array_map('trim', $validated['customerConcerns']),
            fn (string $c) => $c !== ''
        ));

        if (empty($concerns)) {
            $this->addError('customerConcerns', __('Bitte geben Sie mindestens ein Bedenken ein.'));

            return;
        }

        $script = Auth::user()->scripts()->create([
            'name' => $validated['name'],
            'industry' => $validated['industry'],
            'product' => $validated['product'],
            'target_audience' => $validated['targetAudience'],
            'customer_concerns' => $concerns,
            'status' => ScriptStatus::Generating,
            'ai_provider' => config('ai.default'),
        ]);

        $stage = $script->stages()->create([
            'stage_number' => 1,
            'name' => 'Aufwärmphase und Vertrauensaufbau',
            'status' => StageStatus::Generating,
            'example_count' => $validated['exampleCount'],
        ]);

        GenerateScriptStage::dispatch($stage);

        $this->redirect(route('scripts.show', $script), navigate: true);
    }

    public function render()
    {
        return view('livewire.scripts.create');
    }
}
```

**Step 4: Rewrite create.blade.php**

Replace `resources/views/livewire/scripts/create.blade.php`. Key changes:
- Section 3 label: `"Was denken Ihre Kunden ueber Verkaeufer in Ihrer Branche?"`
- Section 3 description: `"Das sind die unbestreitbaren Wirklichkeiten Ihrer Branche — Vorurteile, Aengste und Bedenken, die Ihre Kunden haben, wenn sie einen Verkaeufer sehen."`
- Repeater inputs for `customerConcerns` with add/remove buttons
- New Section 4: `exampleCount` select (2/3/4)

```blade
<div class="mx-auto max-w-2xl">
    {{-- Breadcrumbs --}}
    <flux:breadcrumbs class="mb-6">
        <flux:breadcrumbs.item :href="route('scripts.index')" wire:navigate icon="home" />
        <flux:breadcrumbs.item :href="route('scripts.index')" wire:navigate>{{ __('Meine Scripts') }}</flux:breadcrumbs.item>
        <flux:breadcrumbs.item>{{ __('Neues Script') }}</flux:breadcrumbs.item>
    </flux:breadcrumbs>

    {{-- Page Header --}}
    <div class="flex items-start gap-4">
        <div class="flex size-12 shrink-0 items-center justify-center rounded-xl bg-zinc-900 dark:bg-zinc-100">
            <flux:icon.document-plus class="size-6 text-white dark:text-zinc-900" />
        </div>
        <div class="min-w-0 flex-1">
            <flux:heading size="xl">{{ __('Neues Verkaufsscript erstellen') }}</flux:heading>
            <flux:text class="mt-1">{{ __('Geben Sie die Basisdaten ein. Die KI generiert daraus Ihr personalisiertes Verkaufsscript.') }}</flux:text>
        </div>
    </div>

    <flux:separator class="my-6" />

    {{-- Form --}}
    <form wire:submit="generate" class="space-y-6">

        {{-- Section 1: Script Name --}}
        <flux:card class="space-y-1">
            <div class="flex items-center gap-3">
                <span class="flex size-7 shrink-0 items-center justify-center rounded-lg bg-zinc-900 text-xs font-bold text-white dark:bg-zinc-100 dark:text-zinc-900">1</span>
                <flux:heading size="lg">{{ __('Script benennen') }}</flux:heading>
            </div>
            <flux:text class="mb-4 pl-10">{{ __('Waehlen Sie einen aussagekraeftigen Namen fuer Ihr Script.') }}</flux:text>

            <div class="pl-10">
                <flux:input
                    wire:model="name"
                    :label="__('Script-Name')"
                    :placeholder="__('z.B. Mein Versicherungs-Script')"
                    icon="document-text"
                    required
                />
            </div>
        </flux:card>

        {{-- Section 2: Industry & Product --}}
        <flux:card class="space-y-1">
            <div class="flex items-center gap-3">
                <span class="flex size-7 shrink-0 items-center justify-center rounded-lg bg-zinc-900 text-xs font-bold text-white dark:bg-zinc-100 dark:text-zinc-900">2</span>
                <flux:heading size="lg">{{ __('Branche & Produkt') }}</flux:heading>
            </div>
            <flux:text class="mb-4 pl-10">{{ __('Definieren Sie den Kontext fuer Ihr Verkaufsgespraech.') }}</flux:text>

            <div class="space-y-4 pl-10">
                <div class="grid gap-4 sm:grid-cols-2">
                    <flux:input
                        wire:model="industry"
                        :label="__('Branche')"
                        :placeholder="__('z.B. Versicherung')"
                        icon="building-office-2"
                        required
                    />

                    <flux:input
                        wire:model="product"
                        :label="__('Produkt / Dienstleistung')"
                        :placeholder="__('z.B. Lebensversicherung')"
                        icon="cube"
                        required
                    />
                </div>

                <flux:input
                    wire:model="targetAudience"
                    :label="__('Zielgruppe')"
                    :placeholder="__('z.B. Privatpersonen 30-50, KMU-Geschaeftsfuehrer')"
                    icon="users"
                    required
                />
            </div>
        </flux:card>

        {{-- Section 3: Customer Concerns (Repeater) --}}
        <flux:card class="space-y-1">
            <div class="flex items-center gap-3">
                <span class="flex size-7 shrink-0 items-center justify-center rounded-lg bg-zinc-900 text-xs font-bold text-white dark:bg-zinc-100 dark:text-zinc-900">3</span>
                <flux:heading size="lg">{{ __('Was denken Ihre Kunden ueber Verkaeufer in Ihrer Branche?') }}</flux:heading>
            </div>
            <flux:text class="mb-4 pl-10">{{ __('Das sind die unbestreitbaren Wirklichkeiten Ihrer Branche — Vorurteile, Aengste und Bedenken, die Ihre Kunden haben, wenn sie einen Verkaeufer sehen.') }}</flux:text>

            <div class="space-y-3 pl-10">
                @foreach($customerConcerns as $index => $concern)
                    <div wire:key="concern-{{ $index }}" class="flex items-center gap-2">
                        <flux:input
                            wire:model="customerConcerns.{{ $index }}"
                            :placeholder="__('z.B. Verkaeufer wollen nur ihre Provision')"
                            class="flex-1"
                        />
                        @if(count($customerConcerns) > 1)
                            <flux:button
                                type="button"
                                variant="ghost"
                                size="sm"
                                icon="x-mark"
                                wire:click="removeConcern({{ $index }})"
                            />
                        @endif
                    </div>
                @endforeach

                @error('customerConcerns')
                    <flux:text class="text-sm text-red-600 dark:text-red-400">{{ $message }}</flux:text>
                @enderror

                <flux:button
                    type="button"
                    variant="ghost"
                    size="sm"
                    icon="plus"
                    wire:click="addConcern"
                >
                    {{ __('Weiteres Bedenken hinzufuegen') }}
                </flux:button>
            </div>
        </flux:card>

        {{-- Section 4: Example Count --}}
        <flux:card class="space-y-1">
            <div class="flex items-center gap-3">
                <span class="flex size-7 shrink-0 items-center justify-center rounded-lg bg-zinc-900 text-xs font-bold text-white dark:bg-zinc-100 dark:text-zinc-900">4</span>
                <flux:heading size="lg">{{ __('Anzahl unbestreitbare Wirklichkeiten') }}</flux:heading>
            </div>
            <flux:text class="mb-4 pl-10">{{ __('Wie viele Aufwaerm-Saetze soll die KI generieren? Empfohlen: 2-4 Stueck.') }}</flux:text>

            <div class="pl-10">
                <flux:select wire:model="exampleCount" :label="__('Anzahl')">
                    <flux:select.option value="2">2</flux:select.option>
                    <flux:select.option value="3">3 ({{ __('Empfohlen') }})</flux:select.option>
                    <flux:select.option value="4">4</flux:select.option>
                </flux:select>
            </div>
        </flux:card>

        {{-- AI Callout --}}
        <flux:callout icon="sparkles" class="!border-amber-200 !bg-amber-50/50 dark:!border-amber-800/50 dark:!bg-amber-950/20">
            <flux:callout.heading>{{ __('KI-gestuetzte Generierung') }}</flux:callout.heading>
            <flux:callout.text>{{ __('Basierend auf Ihren Angaben wird die KI einen vollstaendigen Gespraechsleitfaden fuer die Aufwaermphase erstellen. Sie koennen die einzelnen Bausteine danach individuell anpassen.') }}</flux:callout.text>
        </flux:callout>

        {{-- Actions --}}
        <div class="flex items-center justify-between pt-2">
            <flux:button :href="route('scripts.index')" variant="ghost" wire:navigate icon="arrow-left">
                {{ __('Abbrechen') }}
            </flux:button>

            <flux:button variant="primary" type="submit" icon="sparkles">
                <span wire:loading.remove wire:target="generate">{{ __('Script generieren') }}</span>
                <span wire:loading wire:target="generate">{{ __('Wird erstellt...') }}</span>
            </flux:button>
        </div>

    </form>
</div>
```

**Step 5: Run tests**

Run: `php artisan test --compact --filter=CreateScriptTest`
Expected: PASS (all tests)

**Step 6: Run Pint**

Run: `vendor/bin/pint --dirty --format agent`

**Step 7: Commit**

```bash
git add app/Livewire/Scripts/Create.php resources/views/livewire/scripts/create.blade.php tests/Feature/Scripts/CreateScriptTest.php
git commit -m "feat: refactor Create flow with repeater input and example count"
```

---

### Task 6: Update StageAgent scriptContext()

**Files:**
- Modify: `app/Ai/Agents/StageAgent.php:27-40`
- Modify: `tests/Feature/Ai/StageAgentTest.php`

**Step 1: Write the failing test**

Add to `tests/Feature/Ai/StageAgentTest.php`:

```php
test('stage agent formats customer concerns as numbered list', function () {
    $script = Script::factory()->create([
        'customer_concerns' => ['Zu teuer', 'Nur Provision', 'Brauche ich nicht'],
    ]);

    $agent = new class($script) extends StageAgent
    {
        public function stageNumber(): int { return 99; }
        public function instructions(): string { return 'Test'; }
        public function messages(): iterable { return []; }
        public function schema(\Illuminate\Contracts\JsonSchema\JsonSchema $schema): array { return []; }
        public function getScriptContext(): string { return $this->scriptContext(); }
    };

    $context = $agent->getScriptContext();

    expect($context)
        ->toContain('1. Zu teuer')
        ->toContain('2. Nur Provision')
        ->toContain('3. Brauche ich nicht');
});
```

**Step 2: Run test to verify it fails**

Run: `php artisan test --compact --filter="stage agent formats customer concerns as numbered"`
Expected: FAIL (currently comma-separated)

**Step 3: Update scriptContext()**

In `app/Ai/Agents/StageAgent.php`, replace the `scriptContext()` method:

```php
protected function scriptContext(): string
{
    $concerns = is_array($this->script->customer_concerns)
        ? $this->script->customer_concerns
        : [];

    $numberedConcerns = collect($concerns)
        ->map(fn (string $c, int $i) => ($i + 1).'. '.$c)
        ->implode("\n");

    return implode("\n", [
        "- Branche: {$this->script->industry}",
        "- Produkt/Dienstleistung: {$this->script->product}",
        "- Zielgruppe: {$this->script->target_audience}",
        "- Gesprächstyp: {$this->script->speech_type}",
        '',
        'Kundenbedenken (unbestreitbare Wirklichkeiten der Branche):',
        $numberedConcerns ?: '- keine',
    ]);
}
```

**Step 4: Run test to verify it passes**

Run: `php artisan test --compact --filter=StageAgentTest`
Expected: PASS (but existing test about comma-separated concerns will fail — update it)

**Step 5: Update existing test**

In the existing `test('stage agent formats script context correctly')`, change the expectation from `->toContain('Zu teuer, Nur Provision')` to:

```php
->toContain('1. Zu teuer')
->toContain('2. Nur Provision');
```

**Step 6: Run all StageAgent tests**

Run: `php artisan test --compact --filter=StageAgentTest`
Expected: PASS (all tests)

**Step 7: Commit**

```bash
git add app/Ai/Agents/StageAgent.php tests/Feature/Ai/StageAgentTest.php
git commit -m "feat: format customer concerns as numbered list in scriptContext"
```

---

### Task 7: Overhaul Stage01WarmUpAgent Prompt

**Files:**
- Modify: `app/Ai/Agents/Stage01WarmUpAgent.php`
- Modify: `tests/Feature/Ai/Stage01WarmUpAgentTest.php`

This is the core change. The agent prompt gets completely rebuilt.

**Step 1: Update the failing tests**

Rewrite `tests/Feature/Ai/Stage01WarmUpAgentTest.php`:

```php
<?php

use App\Ai\Agents\Stage01WarmUpAgent;
use App\Models\Script;
use App\Models\StageLibraryExample;
use Database\Seeders\StageLibraryExampleSeeder;

test('agent returns stage number 1', function () {
    $script = Script::factory()->create();
    $agent = new Stage01WarmUpAgent($script);

    expect($agent->stageNumber())->toBe(1);
});

test('agent instructions contain theoretical foundation', function () {
    $script = Script::factory()->create();
    $agent = new Stage01WarmUpAgent($script);

    $instructions = (string) $agent->instructions();

    expect($instructions)
        ->toContain('Weltmodell')
        ->toContain('Schnittmenge')
        ->toContain('Vertrauen');
});

test('agent instructions contain syntax formula A+B+C+D', function () {
    $script = Script::factory()->create();
    $agent = new Stage01WarmUpAgent($script);

    $instructions = (string) $agent->instructions();

    expect($instructions)
        ->toContain('A+B+C+D')
        ->toContain('Startsequenz')
        ->toContain('Wahrnehmung')
        ->toContain('Volksglaubenssatz')
        ->toContain('Bestaetigungstag');
});

test('agent instructions contain type A start sequences', function () {
    $script = Script::factory()->create();
    $agent = new Stage01WarmUpAgent($script);

    $instructions = (string) $agent->instructions();

    expect($instructions)
        ->toContain('Vermutlich')
        ->toContain('Unter Umstaenden')
        ->toContain('Moeglicherweise')
        ->toContain('Vielleicht')
        ->toContain('Wahrscheinlich')
        ->toContain('Eventuell')
        ->toContain('Gegebenenfalls');
});

test('agent instructions contain type B perception verbs', function () {
    $script = Script::factory()->create();
    $agent = new Stage01WarmUpAgent($script);

    $instructions = (string) $agent->instructions();

    expect($instructions)
        ->toContain('gesehen')
        ->toContain('erlebt')
        ->toContain('gehoert')
        ->toContain('gefuehlt')
        ->toContain('Gedanken');
});

test('agent instructions contain type D confirmation tags', function () {
    $script = Script::factory()->create();
    $agent = new Stage01WarmUpAgent($script);

    $instructions = (string) $agent->instructions();

    expect($instructions)
        ->toContain('oder?')
        ->toContain('nicht wahr?')
        ->toContain("stimmt's?")
        ->toContain('sehe ich das richtig?');
});

test('agent instructions contain numbered customer concerns', function () {
    $script = Script::factory()->create([
        'industry' => 'Versicherung',
        'product' => 'Lebensversicherung',
        'customer_concerns' => ['Zu teuer', 'Nur Provision'],
    ]);
    $agent = new Stage01WarmUpAgent($script);

    $instructions = (string) $agent->instructions();

    expect($instructions)
        ->toContain('Versicherung')
        ->toContain('Lebensversicherung')
        ->toContain('1. Zu teuer')
        ->toContain('2. Nur Provision');
});

test('agent instructions contain dramaturgy progression', function () {
    $script = Script::factory()->create();
    $agent = new Stage01WarmUpAgent($script);

    $instructions = (string) $agent->instructions();

    expect($instructions)
        ->toContain('Leichtes Ja')
        ->toContain('Tieferes Ja')
        ->toContain('Verbindendes Ja');
});

test('agent instructions contain example count', function () {
    $script = Script::factory()->create();
    $agent = new Stage01WarmUpAgent($script, exampleCount: 4);

    $instructions = (string) $agent->instructions();

    expect($instructions)->toContain('4');
});

test('agent loads few-shot messages from library when available', function () {
    $this->seed(StageLibraryExampleSeeder::class);
    $script = Script::factory()->create();
    $agent = new Stage01WarmUpAgent($script);

    $messages = $agent->messages();

    // Should have library-based few-shot pairs
    expect(count($messages))->toBeGreaterThanOrEqual(2);

    // First message should be a user message
    $firstMessage = is_array($messages) ? $messages[0] : iterator_to_array($messages)[0];
    expect($firstMessage->role->value)->toBe('user');
});

test('agent falls back to hardcoded few-shots when library empty', function () {
    // No seeding — library is empty
    $script = Script::factory()->create();
    $agent = new Stage01WarmUpAgent($script);

    $messages = $agent->messages();
    $count = is_array($messages) ? count($messages) : count(iterator_to_array($messages));

    // Should still have fallback few-shot messages
    expect($count)->toBeGreaterThanOrEqual(2);
});

test('agent returns structured output with correct schema', function () {
    $script = Script::factory()->create();

    Stage01WarmUpAgent::fake();

    $response = (new Stage01WarmUpAgent($script))->prompt(
        'Generiere unbestreitbare Wirklichkeiten.'
    );

    expect($response['blocks'])->toBeArray();

    Stage01WarmUpAgent::assertPrompted('Generiere unbestreitbare Wirklichkeiten.');
});
```

**Step 2: Run tests to verify some fail**

Run: `php artisan test --compact --filter=Stage01WarmUpAgentTest`
Expected: FAIL (new tests for foundation, dramaturgy, library, exampleCount)

**Step 3: Rewrite Stage01WarmUpAgent**

Completely rewrite `app/Ai/Agents/Stage01WarmUpAgent.php`:

Key changes:
1. Constructor accepts optional `$exampleCount` parameter (default 3)
2. `instructions()` rebuilt with:
   - Theoretical foundation (Weltmodelle, Schnittmenge, Rapport)
   - N-count instruction using `$exampleCount`
   - Dramaturgy section (Leichtes Ja → Tieferes Ja → Verbindendes Ja)
   - Existing A+B+C+D formula and building blocks (kept)
   - Quality rules expanded
3. `messages()` loads from `StageLibraryExample` first, falls back to hardcoded
4. `schema()` unchanged

```php
<?php

namespace App\Ai\Agents;

use App\Models\StageLibraryExample;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Ai\Attributes\Provider;
use Laravel\Ai\Attributes\Temperature;
use Laravel\Ai\Attributes\Timeout;
use Laravel\Ai\Messages\Message;

#[Provider('deepseek')]
#[Temperature(0.7)]
#[Timeout(120)]
class Stage01WarmUpAgent extends StageAgent
{
    public function __construct(
        public \App\Models\Script $script,
        public int $exampleCount = 3,
    ) {}

    public function stageNumber(): int
    {
        return 1;
    }

    public function instructions(): string
    {
        $context = $this->scriptContext();

        return <<<INSTRUCTIONS
        Du bist ein Experte fuer kybernetische Verkaufstechnik — Stufe 1: Aufwaermphase und Vertrauensaufbau.

        ## Theoretisches Fundament

        Jeder Mensch verfuegt ueber ein eigenes Weltmodell — bestehend aus Worten, Geschichten, Ueberzeugungen und Erfahrungen. Wenn zwei Menschen aufeinandertreffen, entsteht eine Schnittmenge der Gemeinsamkeiten. Je groesser diese Schnittmenge, desto vertrauter erscheint die andere Person.

        "Unbestreitbare Wirklichkeiten" sind Allgemeinplaetze, verpackt in geschickte Fragen, die auf Aengste, verborgene Sehnsuechte und Zweifel abzielen. Sie koennen letztlich nur mit "Ja" beantwortet werden. Durch das Ansprechen solcher Glaubenssaetze macht der Verkaeufer deutlich, dass Teile seines eigenen Weltmodells mit dem des Kunden uebereinstimmen. Es entstehen Gemeinsamkeiten und Vertrauen.

        Vertrauen (Rapport) entsteht durch wechselseitige empathische Aufmerksamkeit. Auf verbaler Ebene aeussert sich dies durch gleiche Worte, Redewendungen, uebereinstimmende Ueberzeugungen und gleiche Erfahrungen. Genau darauf kann der Verkaeufer gezielt Einfluss nehmen.

        ## Deine Aufgabe

        Generiere exakt {$this->exampleCount} "unbestreitbare Wirklichkeiten" fuer ein Verkaufsgespraech.

        ## Dramaturgie: Progressiver Vertrauensaufbau

        Die Beispiele muessen aufeinander aufbauen — jedes weitere vergroessert die Schnittmenge der Weltmodelle:

        - Beispiel 1: **Leichtes Ja** — Allgemeiner Volksglaubenssatz, dem praktisch jeder zustimmt. Sanfter Einstieg.
        - Beispiel 2: **Tieferes Ja** — Spezifischeres Bedenken der Branche/Zielgruppe. Zeigt: "Ich verstehe dich."
        - Beispiel 3: **Verbindendes Ja** — Emotionale Ebene: Sehnsuechte, Wuensche, innere Motivation. Der Kunde fuehlt sich wirklich verstanden.
        - Beispiel 4 (falls angefordert): **Uebergang** — Bruecke zur Loesung: Andeutung, dass es einen besseren Weg gibt.

        Generiere nur so viele Stufen wie angefordert ({$this->exampleCount}).

        ## Syntax-Formel: A + B + C + D

        Jede unbestreitbare Wirklichkeit folgt exakt dieser Formel:

        | Teil | Beschreibung | Funktion |
        |------|-------------|----------|
        | A | Startsequenz (Vermutungsrahmen) | Drueckt eine Vermutung aus, oeffnet die Frage |
        | B | Wahrnehmung / Gefuehl / Taetigkeit | Ein Verb des Wahrnehmens oder Erlebens |
        | C | Volksglaubenssatz / Kundenbedenken | Branchenspezifisch — was die Masse glaubt |
        | D | Bestaetigungstag | Holt die Bestaetigung ein |

        ## Verfuegbare Bausteine

        ### Typ A: Startsequenzen (waehle passende aus)
        1. Vermutlich
        2. Unter Umstaenden
        3. Moeglicherweise
        4. Vielleicht
        5. Wahrscheinlich
        6. Eventuell
        7. Gegebenenfalls
        8. Kommt es Ihnen nicht manchmal auch so vor, dass ...
        9. Haben Sie nicht manchmal auch das Gefuehl, dass ...
        10. Ich waere jetzt ueberhaupt nicht ueberrascht, wenn ...
        11. Was macht man nicht alles, um ...
        12. Manchmal kommt es einem so vor, als ob ...
        13. Gluecklicherweise hat man die Moeglichkeit, ...
        14. Es ist immer besser, wenn man sich ...
        15. Man kann, lieber Herr Kunde, wenn man den richtigen ...
        16. Es ist gut zu wissen, dass man ...
        17. Ich frage mich, ob Sie ...
        18. Es gibt Menschen, die ...
        19. Sie sind ein Mensch, der sich ...
        20. Haben Sie nicht auch schon oft daran gedacht, dass ...
        21. Man merkt, dass etwas wirklich gut ist, wenn man ...
        22. Kann es sein, dass Sie ...
        23. Ich habe das Gefuehl, dass Sie ...
        24. Sie brauchen mehr/etwas/zusaetzlich XY und Z, bevor Sie ...
        25. Es ist bemerkenswert, wie ...
        26. Sie fragen sich jetzt, wie ...
        27. Sie denken, dass ...
        28. Sie verstehen, was es bedeutet, wenn man ...
        29. Gelegentlich ist man/sind wir Menschen/ist man selbst ...
        30. Es gibt Augenblicke, da denkt man ...
        31. Jeder denkt doch frueher oder spaeter mal darueber nach, dass ...
        32. Als Unternehmer haben Sie vermutlich auch ...
        33. Sehr wahrscheinlich haben Sie auch schon mal ...
        34. Heutzutage muss man immer mehr ...
        35. Heutigentags wird es ja immer schwieriger, die ...
        36. Es hat sich in der Vergangenheit haeufig gezeigt, dass ...
        37. Immer mehr Menschen achten darauf, dass ...
        38. Der Trend zeigt immer deutlicher, dass ...
        39. Kosten senken wird von Jahr zu Jahr wichtiger, ...
        40. Man kann, wenn man will, ...
        41. Man hat ja schon lange erkannt, dass ...

        ### Typ B: Wahrnehmungsverben (baue eines ein)
        - gesehen
        - erlebt
        - gehoert
        - gefuehlt
        - Gedanken machen

        ### Typ C: Volksglaubenssaetze
        Dieser Teil ist branchenspezifisch. Leite ihn aus den Kundenbedenken im Kontext ab:
        {$context}

        WICHTIG: Jedes Beispiel MUSS eines oder mehrere der oben genannten Kundenbedenken direkt adressieren. Der Volksglaubenssatz (C) muss die spezifischen Aengste/Bedenken der Kunden dieser Branche aufgreifen.

        ### Typ D: Bestaetigungstags (waehle eines)
        - oder?
        - nicht wahr?
        - stimmt's?
        - sehe ich das richtig?

        ## Qualitaetsregeln
        - Generiere exakt {$this->exampleCount} unbestreitbare Wirklichkeiten
        - Jede muss exakt der A+B+C+D Formel folgen
        - Variiere die Startsequenzen (A) — keine Wiederholungen
        - Variiere die Bestaetigungstags (D) — nicht immer dasselbe
        - Jedes Beispiel adressiert mindestens ein spezifisches Kundenbedenken
        - Die Beispiele bauen dramaturgisch aufeinander auf (leicht → tief → verbindend)
        - Der Text soll natuerlich, ueberzeugend und professionell klingen
        - Antworte ausschliesslich im strukturierten JSON-Format
        - Jedes Beispiel besteht aus exakt 4 Blocks (A, B, C, D) mit sort_order 0-3 pro Beispiel
        - sort_order: Beispiel 1 = 0-3, Beispiel 2 = 4-7, Beispiel 3 = 8-11, usw.
        INSTRUCTIONS;
    }

    public function messages(): iterable
    {
        $libraryExamples = StageLibraryExample::query()
            ->where('stage_number', 1)
            ->inRandomOrder()
            ->limit(5)
            ->get();

        if ($libraryExamples->isNotEmpty()) {
            return $this->buildLibraryMessages($libraryExamples);
        }

        return $this->fallbackMessages();
    }

    public function schema(JsonSchema $schema): array
    {
        return [
            'blocks' => $schema->array()->items(
                $schema->object([
                    'block_type' => $schema->string()->enum(['A', 'B', 'C', 'D'])->required(),
                    'label' => $schema->string()->required(),
                    'content' => $schema->string()->required(),
                    'sort_order' => $schema->integer()->min(0)->required(),
                ])
            )->required(),
        ];
    }

    /** @param \Illuminate\Support\Collection<int, StageLibraryExample> $examples */
    private function buildLibraryMessages(\Illuminate\Support\Collection $examples): array
    {
        $messages = [];

        foreach ($examples as $example) {
            $messages[] = new Message('user', "Generiere eine unbestreitbare Wirklichkeit fuer einen Verkaeufer in der Branche. Kundenbedenken: {$example->block_c}");
            $messages[] = new Message('assistant', json_encode(['blocks' => [
                ['block_type' => 'A', 'label' => 'Startsequenz', 'content' => $example->block_a, 'sort_order' => 0],
                ['block_type' => 'B', 'label' => 'Wahrnehmung', 'content' => $example->block_b, 'sort_order' => 1],
                ['block_type' => 'C', 'label' => 'Volksglaubenssatz', 'content' => $example->block_c, 'sort_order' => 2],
                ['block_type' => 'D', 'label' => 'Bestaetigungstag', 'content' => $example->block_d, 'sort_order' => 3],
            ]]));
        }

        return $messages;
    }

    private function fallbackMessages(): array
    {
        return [
            new Message('user', 'Generiere unbestreitbare Wirklichkeiten fuer einen Anbieter, der Produkte an Kunden verkauft. Die Kunden haben Bedenken: zu viele schlechte Angebote am Markt.'),
            new Message('assistant', json_encode(['blocks' => [
                ['block_type' => 'A', 'label' => 'Startsequenz', 'content' => 'Vermutlich', 'sort_order' => 0],
                ['block_type' => 'B', 'label' => 'Wahrnehmung', 'content' => 'haben Sie sich an uns gewandt, weil Sie auf der Suche nach', 'sort_order' => 1],
                ['block_type' => 'C', 'label' => 'Volksglaubenssatz', 'content' => 'einem wirklich guten Angebot sind', 'sort_order' => 2],
                ['block_type' => 'D', 'label' => 'Bestaetigungstag', 'content' => 'oder?', 'sort_order' => 3],
            ]])),
            new Message('user', 'Generiere unbestreitbare Wirklichkeiten fuer einen Dienstleister. Die Kunden haben Bedenken: Anbieter hoeren nicht zu.'),
            new Message('assistant', json_encode(['blocks' => [
                ['block_type' => 'A', 'label' => 'Startsequenz', 'content' => 'Eventuell', 'sort_order' => 0],
                ['block_type' => 'B', 'label' => 'Wahrnehmung', 'content' => 'sind Sie ja schon einmal auf den einen oder anderen Anbieter gestossen, der viel zu schnell ein Angebot unterbreitet, ohne sich vorher genau im Klaren zu sein,', 'sort_order' => 1],
                ['block_type' => 'C', 'label' => 'Volksglaubenssatz', 'content' => 'was Ihnen wirklich wichtig ist', 'sort_order' => 2],
                ['block_type' => 'D', 'label' => 'Bestaetigungstag', 'content' => 'sehe ich das richtig?', 'sort_order' => 3],
            ]])),
            new Message('user', 'Generiere unbestreitbare Wirklichkeiten fuer einen Berater. Die Kunden haben Bedenken: unsicher ob der richtige Partner.'),
            new Message('assistant', json_encode(['blocks' => [
                ['block_type' => 'A', 'label' => 'Startsequenz', 'content' => 'Ich waere jetzt ueberhaupt nicht ueberrascht, wenn', 'sort_order' => 0],
                ['block_type' => 'B', 'label' => 'Wahrnehmung', 'content' => 'Sie gerade aus diesen Gruenden besonders sicher sein moechten,', 'sort_order' => 1],
                ['block_type' => 'C', 'label' => 'Volksglaubenssatz', 'content' => 'den richtigen Anbieter gefunden zu haben', 'sort_order' => 2],
                ['block_type' => 'D', 'label' => 'Bestaetigungstag', 'content' => 'nicht wahr?', 'sort_order' => 3],
            ]])),
        ];
    }
}
```

**Step 4: Run tests**

Run: `php artisan test --compact --filter=Stage01WarmUpAgentTest`
Expected: PASS (all tests)

**Step 5: Run Pint**

Run: `vendor/bin/pint --dirty --format agent`

**Step 6: Commit**

```bash
git add app/Ai/Agents/Stage01WarmUpAgent.php tests/Feature/Ai/Stage01WarmUpAgentTest.php
git commit -m "feat: overhaul Stage01WarmUpAgent with theory, dramaturgy, and library few-shots"
```

---

### Task 8: Update Orchestrator and Job

**Files:**
- Modify: `app/Ai/Agents/ScriptOrchestratorAgent.php`
- Modify: `app/Jobs/GenerateScriptStage.php`
- Modify: `tests/Feature/Jobs/GenerateScriptStageTest.php`

**Step 1: Write the failing test**

Add to `tests/Feature/Jobs/GenerateScriptStageTest.php`:

```php
test('job passes example count to orchestrator', function () {
    Stage01WarmUpAgent::fake([
        ['blocks' => [
            ['block_type' => 'A', 'label' => 'Startsequenz', 'content' => 'Vermutlich', 'sort_order' => 0],
            ['block_type' => 'B', 'label' => 'Wahrnehmung', 'content' => 'haben Sie erlebt', 'sort_order' => 1],
            ['block_type' => 'C', 'label' => 'Volksglaubenssatz', 'content' => 'dass Anbieter nur Provision wollen', 'sort_order' => 2],
            ['block_type' => 'D', 'label' => 'Bestaetigungstag', 'content' => 'oder?', 'sort_order' => 3],
        ]],
    ]);

    $script = Script::factory()->create();
    $stage = ScriptStage::factory()->create([
        'script_id' => $script->id,
        'stage_number' => 1,
        'example_count' => 4,
    ]);

    GenerateScriptStage::dispatchSync($stage);

    $stage->refresh();
    expect($stage->status)->toBe(StageStatus::Generated);
});
```

**Step 2: Run test to verify it fails**

Run: `php artisan test --compact --filter=GenerateScriptStageTest`
Expected: May pass with current code — the test verifies the plumbing works. Check output.

**Step 3: Update ScriptOrchestratorAgent**

In `app/Ai/Agents/ScriptOrchestratorAgent.php`:

```php
<?php

namespace App\Ai\Agents;

use App\Models\Script;
use InvalidArgumentException;

class ScriptOrchestratorAgent
{
    public function resolveAgent(Script $script, int $stageNumber, int $exampleCount = 3): StageAgent
    {
        return match ($stageNumber) {
            1 => new Stage01WarmUpAgent($script, $exampleCount),
            default => throw new InvalidArgumentException(
                "Stage {$stageNumber} agent not implemented yet."
            ),
        };
    }

    /**
     * @return array<int, array{block_type: string, label: string, content: string, sort_order: int}>
     */
    public function generate(Script $script, int $stageNumber, int $exampleCount = 3): array
    {
        $agent = $this->resolveAgent($script, $stageNumber, $exampleCount);

        $response = $agent->prompt(
            "Generiere die Bausteine fuer Stufe {$stageNumber} basierend auf dem Kontext im System-Prompt."
        );

        return $response['blocks'];
    }
}
```

**Step 4: Update GenerateScriptStage job**

In `app/Jobs/GenerateScriptStage.php`, change the `handle()` method to pass `example_count`:

Replace line:
```php
$blocks = $orchestrator->generate($script, $this->stage->stage_number);
```
With:
```php
$blocks = $orchestrator->generate($script, $this->stage->stage_number, $this->stage->example_count ?? 3);
```

**Step 5: Run tests**

Run: `php artisan test --compact --filter=GenerateScriptStageTest`
Expected: PASS (all tests)

**Step 6: Update Show.php regenerateExample and regenerateBlock**

In `app/Livewire/Scripts/Show.php`, the `regenerateExample()` and `regenerateBlock()` methods call `resolveAgent()` — update them to also pass `example_count`:

In `regenerateExample()` (line 162):
```php
$agent = $orchestrator->resolveAgent($this->script, $firstBlock->stage->stage_number, $firstBlock->stage->example_count ?? 3);
```

In `regenerateBlock()` (line 264):
```php
$agent = $orchestrator->resolveAgent($this->script, $block->stage->stage_number, $block->stage->example_count ?? 3);
```

**Step 7: Run full test suite for affected files**

Run: `php artisan test --compact --filter="GenerateScriptStageTest|StageEditorTest"`
Expected: PASS

**Step 8: Run Pint**

Run: `vendor/bin/pint --dirty --format agent`

**Step 9: Commit**

```bash
git add app/Ai/Agents/ScriptOrchestratorAgent.php app/Jobs/GenerateScriptStage.php app/Livewire/Scripts/Show.php tests/Feature/Jobs/GenerateScriptStageTest.php
git commit -m "feat: pass exampleCount through orchestrator and job pipeline"
```

---

### Task 9: Run Full Test Suite & Final Verification

**Files:** None (verification only)

**Step 1: Run Pint on all changed files**

Run: `vendor/bin/pint --dirty --format agent`

**Step 2: Run the full test suite**

Run: `php artisan test --compact`
Expected: ALL PASS

**Step 3: Verify seeder works end-to-end**

Run: `php artisan db:seed --class=StageLibraryExampleSeeder`
Expected: 34 rows inserted

**Step 4: Fix any failures**

If any tests fail, fix them before proceeding.

**Step 5: Commit any fixes**

```bash
git add -A
git commit -m "fix: address test failures from full suite run"
```

---

### Task 10: Final Commit & Summary

**Step 1: Check git status**

Run: `git status`
Expected: Clean working tree (all changes committed)

**Step 2: Review all commits on branch**

Run: `git log --oneline main..HEAD`
Expected: All task commits visible

**Step 3: Run tests one final time**

Run: `php artisan test --compact`
Expected: ALL PASS
