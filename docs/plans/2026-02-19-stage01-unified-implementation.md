# Stage 01 Library, Prompt Enrichment & Size Option — Unified Implementation Plan

> **For Claude:** REQUIRED SUB-SKILL: Use superpowers:executing-plans to implement this plan task-by-task.

**Goal:** Improve Stage 1 generation quality by adding a reference library of 34 examples, enriching the AI agent prompt with theoretical foundation/dramaturgy/quality rules from the Wirklichkeiten skill, and adding a size option (kurz/mittel/lang) for controlling output length.

**Architecture:** Library-First approach — a new `StageLibraryExample` model stores 34 pre-parsed examples as structured DB records. The Create flow gets a repeater input for customer concerns, a select for example count, and a select for example size. The `Stage01WarmUpAgent` prompt is rebuilt with theoretical foundation, progressive dramaturgy, size-dependent length instructions, and dynamic few-shot examples from the library. Regeneration in the Show flyout uses dropdown buttons for size selection.

**Tech Stack:** Laravel 12, Livewire 4, Flux UI Pro, Pest 4, DeepSeek AI via Laravel AI

**Supersedes:** `2026-02-19-stage01-library-optimization.md` (original plan — this is the unified version)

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
- Modify: `database/seeders/DatabaseSeeder.php:14` (add call to seeder)
- Create: `tests/Feature/Seeders/StageLibraryExampleSeederTest.php`
- Reference: `docs/venditorix-nk-pos-stufe-01-aufwaermphase.md` (section 4, lines 184-217, contains the 34 examples)

**Step 1: Create the seeder**

Run:
```bash
php artisan make:seeder StageLibraryExampleSeeder --no-interaction
```

**Step 2: Write the seeder**

The seeder must parse each of the 34 examples from the doc into A+B+C+D blocks. Read `docs/venditorix-nk-pos-stufe-01-aufwaermphase.md` lines 184-217.

**IMPORTANT for the implementer:** You MUST parse ALL 34 examples from the doc. Each example follows the A+B+C+D pattern. The parsing logic is:
1. Identify the confirmation tag (block_d) — it's always the last word(s): `oder?`, `nicht wahr?`, `stimmt's?`, `sehe ich das richtig?`, `ist doch so, oder?`
2. Identify the opening phrase (block_a) — it matches one of the 41 type-A building blocks from section 3 of the doc
3. The perception phrase (block_b) follows block_a and leads into block_c
4. The folk belief (block_c) is the core statement between block_b and block_d
5. Assign a category (e.g., "Anbietersuche", "Vertrauen", "Preisbedenken", "Qualitaet", "Erfahrung")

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
            // Parse ALL 34 examples from docs/venditorix-nk-pos-stufe-01-aufwaermphase.md lines 184-217
            // Each entry: block_a, block_b, block_c, block_d, full_text, category
            // Preserve exact German text with umlauts
            // Example 1:
            [
                'block_a' => 'Vermutlich',
                'block_b' => 'haben Sie sich an uns gewandt, weil Sie auf der Suche nach',
                'block_c' => 'einem wirklich guten Angebot sind',
                'block_d' => 'oder?',
                'full_text' => 'Vermutlich haben Sie sich an uns gewandt, weil Sie auf der Suche nach einem wirklich guten Angebot sind, oder?',
                'category' => 'Anbietersuche',
            ],
            // ... CONTINUE FOR ALL 34 EXAMPLES
            // Parse from the doc. Each sentence ends with one of:
            //   "oder?", "nicht wahr?", "stimmt's?", "sehe ich das richtig?", "ist doch so, oder?"
        ];
    }
}
```

**Step 3: Register seeder in DatabaseSeeder**

Add to `database/seeders/DatabaseSeeder.php` `run()` method:

```php
$this->call(StageLibraryExampleSeeder::class);
```

**Step 4: Run the seeder**

Run: `php artisan db:seed --class=StageLibraryExampleSeeder`
Expected: 34 rows inserted into `stage_library_examples`.

**Step 5: Write seeder tests**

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

**Step 6: Run seeder tests**

Run: `php artisan test --compact --filter=StageLibraryExampleSeederTest`
Expected: PASS (3 tests)

**Step 7: Commit**

```bash
git add database/seeders/StageLibraryExampleSeeder.php database/seeders/DatabaseSeeder.php tests/Feature/Seeders/StageLibraryExampleSeederTest.php
git commit -m "feat: seed 34 Stage 1 library examples from Aufwaermphase doc"
```

---

### Task 4: ExampleSize Enum + ScriptStage Migration (example_count + example_size)

**Files:**
- Create: `app/Enums/ExampleSize.php`
- Create: `database/migrations/XXXX_add_example_count_and_size_to_script_stages_table.php`
- Modify: `app/Models/ScriptStage.php:16-22` (add to $fillable and casts)
- Modify: `database/factories/ScriptStageFactory.php:14-23` (add to definition)
- Modify: `tests/Feature/Models/ScriptStageTest.php` (add new tests)

**Step 1: Create ExampleSize Enum**

Create `app/Enums/ExampleSize.php`. Check sibling enums for style convention:

```php
<?php

namespace App\Enums;

enum ExampleSize: string
{
    case Kurz = 'kurz';
    case Mittel = 'mittel';
    case Lang = 'lang';

    public function label(): string
    {
        return match ($this) {
            self::Kurz => 'Kurz',
            self::Mittel => 'Mittel',
            self::Lang => 'Lang',
        };
    }

    public function description(): string
    {
        return match ($this) {
            self::Kurz => 'Prägnanter Einzeiler — Telefonakquise',
            self::Mittel => 'Kompakter Absatz — Standard-Verkaufsgespräche',
            self::Lang => 'Volle Mini-Geschichte — ausführliche Beratung',
        };
    }

    public function promptInstruction(): string
    {
        return match ($this) {
            self::Kurz => 'Jede Wirklichkeit ist ein einziger praegnanter Satz (max 2 Zeilen). Knapp, direkt, auf den Punkt. Gut fuer: Telefonakquise, schnelle Gespraeche, Einstieg.',
            self::Mittel => 'Jede Wirklichkeit besteht aus 2-3 Saetzen. Etwas mehr emotionaler Kontext, aber noch kompakt. Gut fuer: Standard-Verkaufsgespraeche, Ersttermine.',
            self::Lang => 'Jede Wirklichkeit besteht aus 3-5 Saetzen mit vollem Erzaehlbogen. Baue ein Szenario auf, das den Kunden emotional mitnimmt. Gut fuer: ausfuehrliche Beratungsgespraeche, sensible Themen.',
        };
    }
}
```

**Step 2: Write the failing tests**

Add to `tests/Feature/Models/ScriptStageTest.php`:

```php
use App\Enums\ExampleSize;

test('script stage has default example count of 3', function () {
    $stage = ScriptStage::factory()->create();

    expect($stage->example_count)->toBe(3);
});

test('script stage has default example size of mittel', function () {
    $stage = ScriptStage::factory()->create();

    expect($stage->example_size)->toBe(ExampleSize::Mittel);
});

test('script stage casts example_size to enum', function () {
    $stage = ScriptStage::factory()->create(['example_size' => 'lang']);

    expect($stage->example_size)->toBe(ExampleSize::Lang);
});
```

**Step 3: Run test to verify they fail**

Run: `php artisan test --compact --filter=ScriptStageTest`
Expected: FAIL (new columns don't exist yet)

**Step 4: Create migration**

Run:
```bash
php artisan make:migration add_example_count_and_size_to_script_stages_table --table=script_stages --no-interaction
```

Write the migration:

```php
public function up(): void
{
    Schema::table('script_stages', function (Blueprint $table) {
        $table->unsignedTinyInteger('example_count')->default(3)->after('status');
        $table->string('example_size')->default('mittel')->after('example_count');
    });
}

public function down(): void
{
    Schema::table('script_stages', function (Blueprint $table) {
        $table->dropColumn(['example_count', 'example_size']);
    });
}
```

**Step 5: Run the migration**

Run: `php artisan migrate`

**Step 6: Update ScriptStage model**

In `app/Models/ScriptStage.php`, add `'example_count'` and `'example_size'` to `$fillable`, and add `ExampleSize` cast:

```php
protected $fillable = [
    'script_id',
    'stage_number',
    'name',
    'generated_text',
    'status',
    'example_count',
    'example_size',
];

protected function casts(): array
{
    return [
        'status' => StageStatus::class,
        'example_size' => ExampleSize::class,
    ];
}
```

Add `use App\Enums\ExampleSize;` to imports.

**Step 7: Update factory**

In `database/factories/ScriptStageFactory.php`, add to `definition()`:

```php
'example_count' => 3,
'example_size' => ExampleSize::Mittel,
```

Add `use App\Enums\ExampleSize;` to imports.

**Step 8: Run tests to verify they pass**

Run: `php artisan test --compact --filter=ScriptStageTest`
Expected: PASS (all tests including 3 new ones)

**Step 9: Run Pint**

Run: `vendor/bin/pint --dirty --format agent`

**Step 10: Commit**

```bash
git add app/Enums/ExampleSize.php database/migrations/*_add_example_count_and_size_to_script_stages_table.php app/Models/ScriptStage.php database/factories/ScriptStageFactory.php tests/Feature/Models/ScriptStageTest.php
git commit -m "feat: add ExampleSize enum, example_count and example_size to ScriptStage"
```

---

### Task 5: Refactor Create.php — Repeater Input + Example Count + Example Size

**Files:**
- Modify: `app/Livewire/Scripts/Create.php`
- Modify: `resources/views/livewire/scripts/create.blade.php`
- Modify: `tests/Feature/Scripts/CreateScriptTest.php`

**Step 1: Rewrite the tests**

Replace `tests/Feature/Scripts/CreateScriptTest.php` with:

```php
<?php

use App\Enums\ExampleSize;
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
        ->set('exampleSize', 'mittel')
        ->call('generate')
        ->assertRedirect();

    $script = Script::first();
    expect($script)->not->toBeNull()
        ->and($script->name)->toBe('Mein Test-Script')
        ->and($script->industry)->toBe('Versicherung')
        ->and($script->status)->toBe(ScriptStatus::Generating)
        ->and($script->customer_concerns)->toBe(['Zu teuer', 'Nur Provision', 'Brauche ich nicht'])
        ->and($script->stages)->toHaveCount(1)
        ->and($script->stages->first()->example_count)->toBe(3)
        ->and($script->stages->first()->example_size)->toBe(ExampleSize::Mittel);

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

test('wizard validates example size', function () {
    Livewire::test(\App\Livewire\Scripts\Create::class)
        ->set('exampleSize', 'riesig')
        ->call('generate')
        ->assertHasErrors(['exampleSize']);
});

test('wizard validates customer concerns must have at least one entry', function () {
    Livewire::test(\App\Livewire\Scripts\Create::class)
        ->set('name', 'Test')
        ->set('industry', 'Test')
        ->set('product', 'Test')
        ->set('targetAudience', 'Test')
        ->set('customerConcerns', [])
        ->set('exampleCount', 3)
        ->set('exampleSize', 'mittel')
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
        ->set('exampleSize', 'kurz')
        ->call('generate')
        ->assertRedirect();

    $script = Script::first();
    expect($script->customer_concerns)->toBe(['Zu teuer', 'Nur Provision'])
        ->and($script->stages->first()->example_size)->toBe(ExampleSize::Kurz);
});
```

**Step 2: Run tests to verify they fail**

Run: `php artisan test --compact --filter=CreateScriptTest`
Expected: FAIL

**Step 3: Rewrite Create.php**

Replace `app/Livewire/Scripts/Create.php`:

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

    public string $exampleSize = 'mittel';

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
            'exampleSize' => ['required', 'string', 'in:kurz,mittel,lang'],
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
            'example_size' => $validated['exampleSize'],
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

Replace `resources/views/livewire/scripts/create.blade.php`. Key changes vs current:
- Section 3: New label "Was denken Ihre Kunden ueber Verkaeufer in Ihrer Branche?" with repeater inputs
- Section 4: Example count select (2/3/4)
- Section 5 (NEW): Example size select (kurz/mittel/lang)

Use the `fluxui-development` skill for Flux UI component syntax. The blade file should use:
- `<flux:input>` for repeater items with `wire:model="customerConcerns.{{ $index }}"`
- `<flux:button>` for add/remove concern buttons
- `<flux:select>` for exampleCount and exampleSize
- `<flux:select.option>` for each option
- Keep existing sections 1, 2 and action buttons unchanged
- Section 5 label: "Wie ausfuehrlich sollen die Wirklichkeiten sein?"
- Section 5 options: kurz ("Praegnanter Einzeiler — Telefonakquise"), mittel ("Kompakter Absatz — Standard-Verkaufsgespraeche" + Empfohlen), lang ("Volle Mini-Geschichte — ausfuehrliche Beratung")

**Step 5: Run tests**

Run: `php artisan test --compact --filter=CreateScriptTest`
Expected: PASS (all tests)

**Step 6: Run Pint**

Run: `vendor/bin/pint --dirty --format agent`

**Step 7: Commit**

```bash
git add app/Livewire/Scripts/Create.php resources/views/livewire/scripts/create.blade.php tests/Feature/Scripts/CreateScriptTest.php
git commit -m "feat: refactor Create flow with repeater input, example count, and size option"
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

**Step 4: Update existing test**

In the existing `test('stage agent formats script context correctly')` at `tests/Feature/Ai/StageAgentTest.php:46-50`, change expectation from `->toContain('Zu teuer, Nur Provision')` to:

```php
->toContain('1. Zu teuer')
->toContain('2. Nur Provision');
```

**Step 5: Run all StageAgent tests**

Run: `php artisan test --compact --filter=StageAgentTest`
Expected: PASS (all tests)

**Step 6: Commit**

```bash
git add app/Ai/Agents/StageAgent.php tests/Feature/Ai/StageAgentTest.php
git commit -m "feat: format customer concerns as numbered list in scriptContext"
```

---

### Task 7: Overhaul Stage01WarmUpAgent Prompt

**Files:**
- Modify: `app/Ai/Agents/Stage01WarmUpAgent.php`
- Modify: `tests/Feature/Ai/Stage01WarmUpAgentTest.php`

This is the core change. The agent prompt gets completely rebuilt with theory, dramaturgy, size instructions, quality rules, and library-based few-shots.

**Step 1: Rewrite the tests**

Replace `tests/Feature/Ai/Stage01WarmUpAgentTest.php`:

```php
<?php

use App\Ai\Agents\Stage01WarmUpAgent;
use App\Enums\ExampleSize;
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

test('agent instructions contain size-specific instructions for kurz', function () {
    $script = Script::factory()->create();
    $agent = new Stage01WarmUpAgent($script, exampleSize: ExampleSize::Kurz);

    $instructions = (string) $agent->instructions();

    expect($instructions)->toContain(ExampleSize::Kurz->promptInstruction());
});

test('agent instructions contain size-specific instructions for lang', function () {
    $script = Script::factory()->create();
    $agent = new Stage01WarmUpAgent($script, exampleSize: ExampleSize::Lang);

    $instructions = (string) $agent->instructions();

    expect($instructions)->toContain(ExampleSize::Lang->promptInstruction());
});

test('agent instructions contain quality rule about emotional depth', function () {
    $script = Script::factory()->create();
    $agent = new Stage01WarmUpAgent($script);

    $instructions = (string) $agent->instructions();

    expect($instructions)->toContain('emotionale Erfahrung');
});

test('agent instructions contain ja-zwang rule', function () {
    $script = Script::factory()->create();
    $agent = new Stage01WarmUpAgent($script);

    $instructions = (string) $agent->instructions();

    expect($instructions)->toContain('nur mit Ja beantworten');
});

test('agent instructions contain spoken German rule', function () {
    $script = Script::factory()->create();
    $agent = new Stage01WarmUpAgent($script);

    $instructions = (string) $agent->instructions();

    expect($instructions)->toContain('Schriftsprache');
});

test('agent loads few-shot messages from library when available', function () {
    $this->seed(StageLibraryExampleSeeder::class);
    $script = Script::factory()->create();
    $agent = new Stage01WarmUpAgent($script);

    $messages = $agent->messages();

    expect(count($messages))->toBeGreaterThanOrEqual(2);

    $firstMessage = is_array($messages) ? $messages[0] : iterator_to_array($messages)[0];
    expect($firstMessage->role->value)->toBe('user');
});

test('agent falls back to hardcoded few-shots when library empty', function () {
    $script = Script::factory()->create();
    $agent = new Stage01WarmUpAgent($script);

    $messages = $agent->messages();
    $count = is_array($messages) ? count($messages) : count(iterator_to_array($messages));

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
Expected: FAIL (new tests for foundation, dramaturgy, size, library, quality rules)

**Step 3: Rewrite Stage01WarmUpAgent**

Completely rewrite `app/Ai/Agents/Stage01WarmUpAgent.php`:

Key changes vs current version:
1. Constructor accepts `$exampleCount` (int, default 3) and `$exampleSize` (ExampleSize, default Mittel)
2. `instructions()` rebuilt with:
   - Theoretical foundation (Weltmodelle, Schnittmenge, Rapport)
   - N-count instruction using `$exampleCount`
   - Size instruction using `$exampleSize->promptInstruction()`
   - Dramaturgy section (Leichtes Ja -> Tieferes Ja -> Verbindendes Ja)
   - Existing A+B+C+D formula and building blocks (kept)
   - Quality rules expanded with 3 new rules from Skill:
     - Tiefe statt Oberflaechlichkeit: "Greife den Glaubenssatz nicht woertlich auf. Verwandle ihn in eine emotionale Erfahrung, die der Kunde nachfuehlen kann."
     - Ja-Zwang: "Jede Frage muss so formuliert sein, dass der Gespraechspartner sie nur mit Ja beantworten kann."
     - Gesprochenes Deutsch: "Natuerlich, fliessend, so wie ein erfahrener empathischer Verkaeufer wirklich spricht. Keine steife Schriftsprache."
3. `messages()` loads from `StageLibraryExample` first (5 random), falls back to 3 hardcoded pairs
4. `schema()` unchanged

The `instructions()` string should include `{$this->exampleSize->promptInstruction()}` in a "## Laenge" section after the Dramaturgie section.

Import `App\Enums\ExampleSize` and `App\Models\StageLibraryExample`.

**Step 4: Run tests**

Run: `php artisan test --compact --filter=Stage01WarmUpAgentTest`
Expected: PASS (all tests)

**Step 5: Run Pint**

Run: `vendor/bin/pint --dirty --format agent`

**Step 6: Commit**

```bash
git add app/Ai/Agents/Stage01WarmUpAgent.php tests/Feature/Ai/Stage01WarmUpAgentTest.php
git commit -m "feat: overhaul Stage01WarmUpAgent with theory, dramaturgy, size option, and library few-shots"
```

---

### Task 8: Update Orchestrator and Job

**Files:**
- Modify: `app/Ai/Agents/ScriptOrchestratorAgent.php`
- Modify: `app/Jobs/GenerateScriptStage.php:28`
- Modify: `tests/Feature/Jobs/GenerateScriptStageTest.php`

**Step 1: Write the failing test**

Add to `tests/Feature/Jobs/GenerateScriptStageTest.php`:

```php
use App\Enums\ExampleSize;

test('job passes example count and size to orchestrator', function () {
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
        'example_size' => ExampleSize::Lang,
    ]);

    GenerateScriptStage::dispatchSync($stage);

    $stage->refresh();
    expect($stage->status)->toBe(StageStatus::Generated);
});
```

**Step 2: Run test**

Run: `php artisan test --compact --filter=GenerateScriptStageTest`
Expected: May pass/fail depending on current plumbing

**Step 3: Update ScriptOrchestratorAgent**

Replace `app/Ai/Agents/ScriptOrchestratorAgent.php`:

```php
<?php

namespace App\Ai\Agents;

use App\Enums\ExampleSize;
use App\Models\Script;
use InvalidArgumentException;

class ScriptOrchestratorAgent
{
    public function resolveAgent(Script $script, int $stageNumber, int $exampleCount = 3, ExampleSize $exampleSize = ExampleSize::Mittel): StageAgent
    {
        return match ($stageNumber) {
            1 => new Stage01WarmUpAgent($script, $exampleCount, $exampleSize),
            default => throw new InvalidArgumentException(
                "Stage {$stageNumber} agent not implemented yet."
            ),
        };
    }

    /**
     * @return array<int, array{block_type: string, label: string, content: string, sort_order: int}>
     */
    public function generate(Script $script, int $stageNumber, int $exampleCount = 3, ExampleSize $exampleSize = ExampleSize::Mittel): array
    {
        $agent = $this->resolveAgent($script, $stageNumber, $exampleCount, $exampleSize);

        $response = $agent->prompt(
            "Generiere die Bausteine fuer Stufe {$stageNumber} basierend auf dem Kontext im System-Prompt."
        );

        return $response['blocks'];
    }
}
```

**Step 4: Update GenerateScriptStage job**

In `app/Jobs/GenerateScriptStage.php:28`, replace:
```php
$blocks = $orchestrator->generate($script, $this->stage->stage_number);
```
With:
```php
$blocks = $orchestrator->generate(
    $script,
    $this->stage->stage_number,
    $this->stage->example_count ?? 3,
    $this->stage->example_size ?? \App\Enums\ExampleSize::Mittel,
);
```

Add `use App\Enums\ExampleSize;` to imports.

**Step 5: Run tests**

Run: `php artisan test --compact --filter=GenerateScriptStageTest`
Expected: PASS (all tests)

**Step 6: Run Pint**

Run: `vendor/bin/pint --dirty --format agent`

**Step 7: Commit**

```bash
git add app/Ai/Agents/ScriptOrchestratorAgent.php app/Jobs/GenerateScriptStage.php tests/Feature/Jobs/GenerateScriptStageTest.php
git commit -m "feat: pass exampleCount and exampleSize through orchestrator and job pipeline"
```

---

### Task 9: Update Show.php — Dropdown Regenerate Buttons with Size Option

**Files:**
- Modify: `app/Livewire/Scripts/Show.php:151-182,282-295` (regenerateExample, regenerateStage)
- Modify: `resources/views/livewire/scripts/show.blade.php:303-314,336-347` (footer buttons)
- Modify: `tests/Feature/Scripts/StageEditorTest.php` (update regenerate tests)

**Step 1: Write new tests**

Add to `tests/Feature/Scripts/StageEditorTest.php`:

```php
use App\Enums\ExampleSize;

test('regenerate stage with size option updates stage and dispatches job', function () {
    Livewire::test(Show::class, ['script' => $this->script])
        ->call('openStage', $this->stage->id)
        ->call('regenerateStage', 'lang');

    Queue::assertPushed(GenerateScriptStage::class);

    $this->stage->refresh();
    expect($this->stage->example_size)->toBe(ExampleSize::Lang);
});

test('regenerate example with size option updates stage size', function () {
    Stage01WarmUpAgent::fake([
        ['blocks' => [
            ['block_type' => 'A', 'label' => 'Startsequenz', 'content' => 'Neuer A-Text'],
            ['block_type' => 'B', 'label' => 'Wahrnehmung', 'content' => 'Neuer B-Text'],
        ]],
    ]);

    Livewire::test(Show::class, ['script' => $this->script])
        ->call('openStage', $this->stage->id)
        ->call('regenerateExample', 0, 'kurz')
        ->assertHasNoErrors();

    $this->stage->refresh();
    expect($this->stage->example_size)->toBe(ExampleSize::Kurz);
});
```

**Step 2: Run tests to verify they fail**

Run: `php artisan test --compact --filter=StageEditorTest`
Expected: FAIL (methods don't accept size parameter yet)

**Step 3: Update Show.php**

In `app/Livewire/Scripts/Show.php`:

Update `regenerateExample()` signature to accept `string $size = 'mittel'`:

```php
public function regenerateExample(int $exampleIndex, string $size = 'mittel'): void
{
    $exampleSize = ExampleSize::from($size);

    $group = collect($this->exampleGroups)->firstWhere('index', $exampleIndex);
    if (! $group) {
        return;
    }

    $firstBlock = $group['blocks']->first();
    abort_unless($firstBlock->stage->script_id === $this->script->id, 403);

    // Update stage size
    $firstBlock->stage->update(['example_size' => $exampleSize]);

    $orchestrator = app(ScriptOrchestratorAgent::class);
    $agent = $orchestrator->resolveAgent(
        $this->script,
        $firstBlock->stage->stage_number,
        $firstBlock->stage->example_count ?? 3,
        $exampleSize,
    );

    $currentText = $group['blocks']->map(fn (StageBlock $b) => "{$b->block_type} ({$b->label}): \"{$b->content}\"")->implode(', ');

    $response = $agent->prompt(
        "Schreibe die folgenden Bausteine eines Beispiels neu. Aktuelle Bausteine: {$currentText}. Generiere neue, verbesserte Versionen."
    );

    $blocks = $response['blocks'];
    foreach ($group['blocks'] as $block) {
        $matchingBlock = collect($blocks)->firstWhere('block_type', $block->block_type);
        $block->update([
            'content' => $matchingBlock ? $matchingBlock['content'] : $block->content,
            'is_user_edited' => false,
            'original_content' => null,
        ]);
    }

    $this->syncGeneratedText($firstBlock->stage);
    $this->clearComputedCaches();
}
```

Update `regenerateStage()` to accept `string $size = 'mittel'`:

```php
public function regenerateStage(string $size = 'mittel'): void
{
    $exampleSize = ExampleSize::from($size);

    $stage = $this->selectedStage;
    abort_unless($stage && $stage->script_id === $this->script->id, 403);

    $stage->blocks()->delete();
    $stage->update([
        'status' => StageStatus::Generating,
        'generated_text' => null,
        'example_size' => $exampleSize,
    ]);

    GenerateScriptStage::dispatch($stage);
    $this->clearComputedCaches();
}
```

Also update `regenerateBlock()` to pass size through:

```php
public function regenerateBlock(int $blockId): void
{
    $block = $this->findAuthorizedBlock($blockId);

    $orchestrator = app(ScriptOrchestratorAgent::class);
    $agent = $orchestrator->resolveAgent(
        $this->script,
        $block->stage->stage_number,
        $block->stage->example_count ?? 3,
        $block->stage->example_size ?? ExampleSize::Mittel,
    );

    // ... rest unchanged
}
```

Add `use App\Enums\ExampleSize;` to imports.

**Step 4: Update show.blade.php — Dropdown Buttons**

In `resources/views/livewire/scripts/show.blade.php`:

Replace the per-example "Regenerieren" button (line ~305) with a dropdown button. Use `fluxui-development` skill for correct Flux UI dropdown syntax. The button should have 3 options:
- "Kurz" → `wire:click="regenerateExample({{ $group['index'] }}, 'kurz')"`
- "Mittel" → `wire:click="regenerateExample({{ $group['index'] }}, 'mittel')"`
- "Lang" → `wire:click="regenerateExample({{ $group['index'] }}, 'lang')"`

Each with `wire:confirm` for safety.

Replace the "Komplett neu generieren" button (line ~338) with a dropdown button:
- "Kurz" → `wire:click="regenerateStage('kurz')"`
- "Mittel" → `wire:click="regenerateStage('mittel')"`
- "Lang" → `wire:click="regenerateStage('lang')"`

Each with `wire:confirm` for safety.

Use `<flux:dropdown>` with `<flux:button>` as trigger and `<flux:menu>` with `<flux:menu.item>` for options — check `fluxui-development` skill for exact syntax.

**Step 5: Run tests**

Run: `php artisan test --compact --filter=StageEditorTest`
Expected: PASS (all tests including new ones)

**Step 6: Also run Show tests**

Run: `php artisan test --compact --filter=ShowScriptTest`
Expected: PASS

**Step 7: Run Pint**

Run: `vendor/bin/pint --dirty --format agent`

**Step 8: Commit**

```bash
git add app/Livewire/Scripts/Show.php resources/views/livewire/scripts/show.blade.php tests/Feature/Scripts/StageEditorTest.php
git commit -m "feat: add dropdown regenerate buttons with size option in Show flyout"
```

---

### Task 10: Run Full Test Suite & Final Verification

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

### Task 11: Final Commit & Summary

**Step 1: Check git status**

Run: `git status`
Expected: Clean working tree (all changes committed)

**Step 2: Review all commits on branch**

Run: `git log --oneline main..HEAD`
Expected: All task commits visible

**Step 3: Run tests one final time**

Run: `php artisan test --compact`
Expected: ALL PASS
