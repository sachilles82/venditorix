# Beliefs Chip-Auswahl Implementation Plan

> **For Claude:** REQUIRED SUB-SKILL: Use superpowers:executing-plans to implement this plan task-by-task.

**Goal:** Replace free-text customer concerns with a structured Belief model (general/industry/product scoped) and a Chip/Tag selection UI in the Script Create form.

**Architecture:** New `Belief` model with `BeliefScope` enum, `belief_script` pivot table, `BeliefSeeder` with pre-seeded data. Create form gets dependent chip-groups that reload on industry/product change. `customer_concerns` JSON column removed from scripts.

**Tech Stack:** Laravel 12, Livewire 4, Flux UI Pro, Pest 4, PostgreSQL

---

### Task 1: BeliefScope Enum

**Files:**
- Create: `app/Enums/BeliefScope.php`

**Step 1: Create the enum**

```php
<?php

namespace App\Enums;

enum BeliefScope: string
{
    case General = 'general';
    case Industry = 'industry';
    case Product = 'product';

    public function label(): string
    {
        return match ($this) {
            self::General => 'Allgemein',
            self::Industry => 'Branchenspezifisch',
            self::Product => 'Produktspezifisch',
        };
    }
}
```

**Step 2: Commit**

```bash
git add app/Enums/BeliefScope.php
git commit -m "feat: add BeliefScope enum"
```

---

### Task 2: Belief Model, Migration, Factory

**Files:**
- Create: `database/migrations/XXXX_create_beliefs_table.php` (via artisan)
- Create: `app/Models/Belief.php` (via artisan)
- Create: `database/factories/BeliefFactory.php` (via artisan)

**Step 1: Create model with migration and factory**

Run: `php artisan make:model Belief -mf --no-interaction`

**Step 2: Write the migration**

Edit the generated migration:

```php
public function up(): void
{
    Schema::create('beliefs', function (Blueprint $table) {
        $table->id();
        $table->string('text');
        $table->string('scope'); // general, industry, product
        $table->foreignId('industry_id')->nullable()->constrained()->cascadeOnDelete();
        $table->foreignId('product_id')->nullable()->constrained()->cascadeOnDelete();
        $table->foreignId('user_id')->nullable()->constrained()->cascadeOnDelete();
        $table->timestamps();

        $table->unique(['text', 'scope', 'industry_id', 'product_id', 'user_id'], 'beliefs_unique');
    });
}
```

**Step 3: Write the Belief model**

```php
<?php

namespace App\Models;

use App\Enums\BeliefScope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class Belief extends Model
{
    /** @use HasFactory<\Database\Factories\BeliefFactory> */
    use HasFactory;

    protected $fillable = [
        'text',
        'scope',
        'industry_id',
        'product_id',
        'user_id',
    ];

    protected function casts(): array
    {
        return [
            'scope' => BeliefScope::class,
        ];
    }

    public function industry(): BelongsTo
    {
        return $this->belongsTo(Industry::class);
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function scripts(): BelongsToMany
    {
        return $this->belongsToMany(Script::class);
    }

    public function scopeAvailableFor(Builder $query, User $user): Builder
    {
        return $query->where(function (Builder $q) use ($user) {
            $q->whereNull('user_id')
                ->orWhere('user_id', $user->id);
        });
    }

    public function scopeGeneral(Builder $query): Builder
    {
        return $query->where('scope', BeliefScope::General);
    }

    public function scopeForIndustry(Builder $query, int $industryId): Builder
    {
        return $query->where('scope', BeliefScope::Industry)
            ->where('industry_id', $industryId);
    }

    public function scopeForProduct(Builder $query, int $productId): Builder
    {
        return $query->where('scope', BeliefScope::Product)
            ->where('product_id', $productId);
    }
}
```

**Step 4: Write the factory**

```php
<?php

namespace Database\Factories;

use App\Enums\BeliefScope;
use App\Models\Industry;
use App\Models\Product;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Belief>
 */
class BeliefFactory extends Factory
{
    public function definition(): array
    {
        return [
            'text' => fake()->sentence(),
            'scope' => BeliefScope::General,
            'industry_id' => null,
            'product_id' => null,
            'user_id' => null,
        ];
    }

    public function general(): static
    {
        return $this->state(fn () => [
            'scope' => BeliefScope::General,
            'industry_id' => null,
            'product_id' => null,
        ]);
    }

    public function forIndustry(Industry $industry): static
    {
        return $this->state(fn () => [
            'scope' => BeliefScope::Industry,
            'industry_id' => $industry->id,
            'product_id' => null,
        ]);
    }

    public function forProduct(Product $product): static
    {
        return $this->state(fn () => [
            'scope' => BeliefScope::Product,
            'industry_id' => $product->industry_id,
            'product_id' => $product->id,
        ]);
    }

    public function forUser(User $user): static
    {
        return $this->state(fn () => ['user_id' => $user->id]);
    }
}
```

**Step 5: Run migration**

Run: `php artisan migrate --no-interaction`
Expected: SUCCESS

**Step 6: Commit**

```bash
git add app/Models/Belief.php database/migrations/*_create_beliefs_table.php database/factories/BeliefFactory.php
git commit -m "feat: add Belief model, migration, and factory"
```

---

### Task 3: Belief Model Tests

**Files:**
- Create: `tests/Feature/Models/BeliefTest.php` (via artisan)

**Step 1: Create the test file**

Run: `php artisan make:test --pest Models/BeliefTest --no-interaction`

**Step 2: Write the tests**

```php
<?php

use App\Enums\BeliefScope;
use App\Models\Belief;
use App\Models\Industry;
use App\Models\Product;
use App\Models\User;

test('belief casts scope to enum', function () {
    $belief = Belief::factory()->create();

    expect($belief->scope)->toBeInstanceOf(BeliefScope::class);
});

test('belief belongs to industry', function () {
    $industry = Industry::factory()->create();
    $belief = Belief::factory()->forIndustry($industry)->create();

    expect($belief->industry->id)->toBe($industry->id);
});

test('belief belongs to product', function () {
    $industry = Industry::factory()->create();
    $product = Product::factory()->forIndustry($industry)->create();
    $belief = Belief::factory()->forProduct($product)->create();

    expect($belief->product->id)->toBe($product->id);
});

test('belief belongs to user', function () {
    $user = User::factory()->create();
    $belief = Belief::factory()->forUser($user)->create();

    expect($belief->user->id)->toBe($user->id);
});

test('general scope filters general beliefs', function () {
    Belief::factory()->general()->create(['text' => 'General one']);
    $industry = Industry::factory()->create();
    Belief::factory()->forIndustry($industry)->create(['text' => 'Industry one']);

    $generals = Belief::general()->get();

    expect($generals)->toHaveCount(1)
        ->and($generals->first()->text)->toBe('General one');
});

test('forIndustry scope filters by industry', function () {
    $industry1 = Industry::factory()->create();
    $industry2 = Industry::factory()->create();
    Belief::factory()->forIndustry($industry1)->create(['text' => 'Ind1']);
    Belief::factory()->forIndustry($industry2)->create(['text' => 'Ind2']);

    $beliefs = Belief::forIndustry($industry1->id)->get();

    expect($beliefs)->toHaveCount(1)
        ->and($beliefs->first()->text)->toBe('Ind1');
});

test('forProduct scope filters by product', function () {
    $industry = Industry::factory()->create();
    $product1 = Product::factory()->forIndustry($industry)->create();
    $product2 = Product::factory()->forIndustry($industry)->create();
    Belief::factory()->forProduct($product1)->create(['text' => 'Prod1']);
    Belief::factory()->forProduct($product2)->create(['text' => 'Prod2']);

    $beliefs = Belief::forProduct($product1->id)->get();

    expect($beliefs)->toHaveCount(1)
        ->and($beliefs->first()->text)->toBe('Prod1');
});

test('availableFor scope returns global and user beliefs', function () {
    $user = User::factory()->create();
    $other = User::factory()->create();

    Belief::factory()->create(['text' => 'Global', 'user_id' => null]);
    Belief::factory()->forUser($user)->create(['text' => 'Mine']);
    Belief::factory()->forUser($other)->create(['text' => 'Other']);

    $beliefs = Belief::availableFor($user)->get();

    expect($beliefs)->toHaveCount(2)
        ->and($beliefs->pluck('text')->all())->toContain('Global', 'Mine')
        ->and($beliefs->pluck('text')->all())->not->toContain('Other');
});
```

**Step 3: Run tests**

Run: `php artisan test --compact --filter=BeliefTest`
Expected: All PASS

**Step 4: Commit**

```bash
git add tests/Feature/Models/BeliefTest.php
git commit -m "test: add Belief model tests"
```

---

### Task 4: Pivot Table & Script Model Update

**Files:**
- Create: `database/migrations/XXXX_create_belief_script_table.php` (via artisan)
- Create: `database/migrations/XXXX_drop_customer_concerns_from_scripts_table.php` (via artisan)
- Modify: `app/Models/Script.php:16-34` (add beliefs relation, remove customer_concerns)
- Modify: `database/factories/ScriptFactory.php:25` (remove customer_concerns)

**Step 1: Create the pivot migration**

Run: `php artisan make:migration create_belief_script_table --no-interaction`

Edit:

```php
public function up(): void
{
    Schema::create('belief_script', function (Blueprint $table) {
        $table->foreignId('belief_id')->constrained()->cascadeOnDelete();
        $table->foreignId('script_id')->constrained()->cascadeOnDelete();
        $table->primary(['belief_id', 'script_id']);
    });
}
```

**Step 2: Create the drop customer_concerns migration**

Run: `php artisan make:migration drop_customer_concerns_from_scripts_table --no-interaction`

Edit:

```php
public function up(): void
{
    Schema::table('scripts', function (Blueprint $table) {
        $table->dropColumn('customer_concerns');
    });
}
```

**Step 3: Update Script model**

In `app/Models/Script.php`:

- Remove `'customer_concerns'` from `$fillable` array (line 23)
- Remove `'customer_concerns' => 'array'` from `casts()` method (line 31)
- Add new `beliefs()` relationship:

```php
public function beliefs(): BelongsToMany
{
    return $this->belongsToMany(Belief::class);
}
```

Add the import: `use Illuminate\Database\Eloquent\Relations\BelongsToMany;`

**Step 4: Update ScriptFactory**

In `database/factories/ScriptFactory.php`:

- Remove the `'customer_concerns' => [fake()->sentence(), fake()->sentence()],` line (line 25)

**Step 5: Run migrations**

Run: `php artisan migrate --no-interaction`
Expected: SUCCESS

**Step 6: Commit**

```bash
git add database/migrations/*_create_belief_script_table.php database/migrations/*_drop_customer_concerns_from_scripts_table.php app/Models/Script.php database/factories/ScriptFactory.php
git commit -m "feat: add belief_script pivot, remove customer_concerns from scripts"
```

---

### Task 5: Fix Existing Tests for customer_concerns Removal

**Files:**
- Modify: `tests/Feature/Models/ScriptTest.php` (remove customer_concerns test, lines 19-26)
- Modify: `tests/Feature/Scripts/CreateScriptTest.php` (rewrite for beliefs)
- Modify: `tests/Feature/Ai/ScriptOrchestratorAgentTest.php:32` (remove customer_concerns)
- Modify: `app/Ai/Agents/StageAgent.php:28-43` (use beliefs instead of customer_concerns)

**Step 1: Update StageAgent scriptContext()**

In `app/Ai/Agents/StageAgent.php`, replace `scriptContext()` method (lines 27-44):

```php
protected function scriptContext(): string
{
    $beliefs = $this->script->beliefs->groupBy('scope');

    $generalBeliefs = $beliefs->get('general', collect())
        ->pluck('text')
        ->map(fn (string $t, int $i) => ($i + 1).'. '.$t)
        ->implode("\n");

    $industryBeliefs = $beliefs->get('industry', collect())
        ->pluck('text')
        ->map(fn (string $t, int $i) => ($i + 1).'. '.$t)
        ->implode("\n");

    $productBeliefs = $beliefs->get('product', collect())
        ->pluck('text')
        ->map(fn (string $t, int $i) => ($i + 1).'. '.$t)
        ->implode("\n");

    return implode("\n", array_filter([
        "- Branche: {$this->script->industry->name}",
        "- Produkt/Dienstleistung: {$this->script->product?->name}",
        "- Zielgruppe: {$this->script->target_audience}",
        "- Gesprächstyp: {$this->script->speech_type}",
        '',
        'Allgemeine Verkaufer-Vorbehalte:',
        $generalBeliefs ?: '- keine',
        '',
        "Branchenspezifische Kundenbedenken ({$this->script->industry->name}):",
        $industryBeliefs ?: '- keine',
        '',
        "Produktspezifische Kundenbedenken ({$this->script->product?->name}):",
        $productBeliefs ?: '- keine',
    ]));
}
```

**Step 2: Update ScriptTest**

In `tests/Feature/Models/ScriptTest.php`, replace the `customer_concerns` test (lines 19-26) with a beliefs relationship test:

```php
test('script has many beliefs through pivot', function () {
    $script = Script::factory()->create();
    $beliefs = Belief::factory()->count(2)->create();
    $script->beliefs()->attach($beliefs);

    expect($script->beliefs)->toHaveCount(2);
});
```

Add import: `use App\Models\Belief;`

**Step 3: Update ScriptOrchestratorAgentTest**

In `tests/Feature/Ai/ScriptOrchestratorAgentTest.php`, remove `'customer_concerns' => ['Zu teuer'],` from line 32 (the factory no longer has this field).

**Step 4: Run all tests to see what else breaks**

Run: `php artisan test --compact`
Expected: Some CreateScriptTest failures (will fix in next task)

**Step 5: Commit**

```bash
git add app/Ai/Agents/StageAgent.php tests/Feature/Models/ScriptTest.php tests/Feature/Ai/ScriptOrchestratorAgentTest.php
git commit -m "refactor: update StageAgent and tests for beliefs pivot"
```

---

### Task 6: BeliefSeeder

**Files:**
- Create: `database/seeders/BeliefSeeder.php` (via artisan)
- Modify: `database/seeders/DatabaseSeeder.php:23-27` (add BeliefSeeder)

**Step 1: Create the seeder**

Run: `php artisan make:seeder BeliefSeeder --no-interaction`

**Step 2: Write the seeder**

```php
<?php

namespace Database\Seeders;

use App\Enums\BeliefScope;
use App\Models\Belief;
use App\Models\Industry;
use App\Models\Product;
use Illuminate\Database\Seeder;

class BeliefSeeder extends Seeder
{
    public function run(): void
    {
        $this->seedGeneral();
        $this->seedIndustryBeliefs();
        $this->seedProductBeliefs();
    }

    private function seedGeneral(): void
    {
        $beliefs = [
            'Verkäufer wollen nur mein Bestes — mein Geld',
            'Die übertreiben immer bei ihren Versprechen',
            'Ich werde über den Tisch gezogen',
            'Der will mir nur etwas andrehen',
            'Wenn ich Interesse zeige, werde ich bedrängt',
            'Verkäufer hören nie richtig zu',
            'Am Ende zahlt man immer drauf',
        ];

        foreach ($beliefs as $text) {
            Belief::firstOrCreate([
                'text' => $text,
                'scope' => BeliefScope::General,
                'industry_id' => null,
                'product_id' => null,
                'user_id' => null,
            ]);
        }
    }

    private function seedIndustryBeliefs(): void
    {
        $beliefs = [
            'Versicherung' => [
                'Man zahlt jahrelang ein und im Schadensfall wird nicht gezahlt',
                'Das Kleingedruckte ist immer zu meinem Nachteil',
                'Versicherungsvertreter wechseln ständig, man hat nie einen festen Ansprechpartner',
            ],
            'Immobilien' => [
                'Makler kassieren hohe Provisionen für wenig Arbeit',
                'Die Exposés versprechen mehr als die Realität hergibt',
                'Versteckte Mängel werden bewusst verschwiegen',
            ],
            'Finanzen' => [
                'Bankberater empfehlen nur Produkte, die ihnen selbst Provision bringen',
                'Die versprochenen Renditen werden nie erreicht',
                'Gebühren fressen die Gewinne auf',
            ],
            'Automobil' => [
                'Gebrauchtwagen haben immer versteckte Mängel',
                'Der Listenpreis ist nie der echte Preis — man muss immer verhandeln',
                'Werkstätten finden immer etwas, das repariert werden muss',
            ],
            'IT' => [
                'IT-Projekte werden immer teurer als geplant',
                'Die Software kann am Ende weniger als versprochen',
                'Nach dem Verkauf ist der Support plötzlich schwer erreichbar',
            ],
            'Gesundheit' => [
                'Ärzte und Therapeuten empfehlen teure Behandlungen, die nicht nötig sind',
                'Zusatzleistungen kosten viel und bringen wenig',
                'Die Wartezeiten sind unzumutbar lang',
            ],
            'Telekommunikation' => [
                'Der günstige Tarif gilt nur die ersten Monate',
                'Die versprochene Geschwindigkeit wird nie erreicht',
                'Aus dem Vertrag kommt man kaum wieder raus',
            ],
            'Energie' => [
                'Die versprochenen Einsparungen werden nie erreicht',
                'Ökostrom ist nur ein Marketing-Trick',
                'Nach Vertragsabschluss steigen die Preise sofort',
            ],
        ];

        foreach ($beliefs as $industryName => $texts) {
            $industry = Industry::where('name', $industryName)->whereNull('user_id')->first();
            if (! $industry) {
                continue;
            }

            foreach ($texts as $text) {
                Belief::firstOrCreate([
                    'text' => $text,
                    'scope' => BeliefScope::Industry,
                    'industry_id' => $industry->id,
                    'product_id' => null,
                    'user_id' => null,
                ]);
            }
        }
    }

    private function seedProductBeliefs(): void
    {
        $beliefs = [
            'Versicherung' => [
                'Lebensversicherung' => [
                    'Die Rendite einer Lebensversicherung ist heute schlechter als ein Sparbuch',
                    'Im Todesfall wird nur ein Bruchteil der eingezahlten Summe ausgezahlt',
                ],
                'KFZ-Versicherung' => [
                    'Nach einem Schadensfall wird man hochgestuft und zahlt jahrelang drauf',
                    'Die Versicherung findet immer einen Grund, nicht zu zahlen',
                ],
                'Hausratversicherung' => [
                    'Bei Einbruch streitet die Versicherung über den Wert der gestohlenen Sachen',
                    'Viele Schäden sind durch Ausschlussklauseln nicht abgedeckt',
                ],
            ],
            'Immobilien' => [
                'Eigentumswohnung' => [
                    'Die Nebenkosten explodieren nach dem Kauf',
                    'Die Hausverwaltung kümmert sich nicht um die Instandhaltung',
                ],
                'Einfamilienhaus' => [
                    'Die tatsächlichen Baukosten liegen immer 20-30% über dem Angebot',
                    'Versteckte Sanierungskosten werden beim Kauf verschwiegen',
                ],
            ],
            'Energie' => [
                'Solaranlage' => [
                    'Viele haben erlebt, dass 70% Ersparnis versprochen wurde und am Ende war es die Hälfte',
                    'Die Batteriespeicher halten keine 10 Jahre, obwohl 20 versprochen werden',
                ],
                'Stromtarif' => [
                    'Der günstige Neukundenbonus verfällt und danach zahlt man mehr als vorher',
                ],
            ],
            'Automobil' => [
                'Neuwagen' => [
                    'Der Wertverlust im ersten Jahr ist enorm — bis zu 30%',
                ],
                'Gebrauchtwagen' => [
                    'Der Tacho wurde gedreht, das merkt man erst später',
                    'Unfallwagen werden als unfallfrei verkauft',
                ],
                'Leasing' => [
                    'Am Ende kommen versteckte Rückgabekosten für jeden kleinen Kratzer',
                ],
            ],
        ];

        foreach ($beliefs as $industryName => $products) {
            $industry = Industry::where('name', $industryName)->whereNull('user_id')->first();
            if (! $industry) {
                continue;
            }

            foreach ($products as $productName => $texts) {
                $product = Product::where('name', $productName)
                    ->where('industry_id', $industry->id)
                    ->whereNull('user_id')
                    ->first();

                if (! $product) {
                    continue;
                }

                foreach ($texts as $text) {
                    Belief::firstOrCreate([
                        'text' => $text,
                        'scope' => BeliefScope::Product,
                        'industry_id' => $industry->id,
                        'product_id' => $product->id,
                        'user_id' => null,
                    ]);
                }
            }
        }
    }
}
```

**Step 3: Update DatabaseSeeder**

In `database/seeders/DatabaseSeeder.php`, add `BeliefSeeder::class` after `ProductSeeder::class`:

```php
$this->call([
    IndustrySeeder::class,
    ProductSeeder::class,
    BeliefSeeder::class,
    StageLibraryExampleSeeder::class,
]);
```

**Step 4: Run the seeder**

Run: `php artisan db:seed --class=BeliefSeeder --no-interaction`
Expected: SUCCESS

**Step 5: Commit**

```bash
git add database/seeders/BeliefSeeder.php database/seeders/DatabaseSeeder.php
git commit -m "feat: add BeliefSeeder with general, industry, and product beliefs"
```

---

### Task 7: Update Create Livewire Component

**Files:**
- Modify: `app/Livewire/Scripts/Create.php` (replace customerConcerns with belief selection)

**Step 1: Rewrite Create.php**

Replace the `customerConcerns` property and related methods with belief selection:

- Remove: `$customerConcerns`, `addConcern()`, `removeConcern()`
- Add: `$selectedBeliefIds = []` (array of selected belief IDs)
- Add: `$newBeliefText = ''`, `$newBeliefScope = 'general'` (for modal creation)
- Add computed properties: `generalBeliefs()`, `industryBeliefs()`, `productBeliefs()`
- Update `updatedIndustryId()`: reset industry/product belief selections
- Add `updatedProductId()`: reset product belief selections
- Add `toggleBelief(int $id)`: toggle a belief in/out of selection
- Add `createBelief()`: create a new belief via modal, auto-select it
- Update `generate()`: replace customerConcerns validation with selectedBeliefIds, use pivot sync

Key changes in `generate()`:

```php
$validated = $this->validate([
    'name' => ['required', 'string', 'max:255'],
    'industryId' => ['required', 'integer', 'exists:industries,id'],
    'productId' => ['required', 'integer', 'exists:products,id'],
    'targetAudience' => ['required', 'string', 'max:255'],
    'selectedBeliefIds' => ['required', 'array', 'min:1'],
    'selectedBeliefIds.*' => ['integer', 'exists:beliefs,id'],
    'exampleCount' => ['required', 'integer', 'min:2', 'max:4'],
    'exampleSize' => ['required', 'string', 'in:kurz,mittel,lang'],
]);

$script = Auth::user()->scripts()->create([
    'name' => $validated['name'],
    'industry_id' => $validated['industryId'],
    'product_id' => $validated['productId'],
    'target_audience' => $validated['targetAudience'],
    'status' => ScriptStatus::Generating,
    'ai_provider' => config('ai.default'),
]);

$script->beliefs()->sync($validated['selectedBeliefIds']);
```

**Step 2: Commit**

```bash
git add app/Livewire/Scripts/Create.php
git commit -m "feat: replace customerConcerns with belief selection in Create component"
```

---

### Task 8: Update Create Blade Template

**Files:**
- Modify: `resources/views/livewire/scripts/create.blade.php` (replace Section 3)

**Step 1: Replace Section 3 (Customer Concerns) with Chip/Tag UI**

Replace the entire Section 3 card (lines 94-132) with three chip-group sections. Use `@fluxui-development` skill for component guidance.

The new Section 3 should contain:

1. **General Beliefs group** (always visible):
   - Loop through `$this->generalBeliefs`, render each as a clickable chip
   - Selected chips use accent color, unselected use neutral zinc
   - `wire:click="toggleBelief({{ $belief->id }})"` on each chip
   - `[+ Eigenen hinzufügen]` button → opens `create-belief` modal with scope `general`

2. **Industry Beliefs group** (visible when `$industryId` is set):
   - Loop through `$this->industryBeliefs`, same chip pattern
   - `[+ Eigenen hinzufügen]` button → opens modal with scope `industry`

3. **Product Beliefs group** (visible when `$productId` is set):
   - Loop through `$this->productBeliefs`, same chip pattern
   - `[+ Eigenen hinzufügen]` button → opens modal with scope `product`

4. **Create Belief Modal**:
   - Textarea for `newBeliefText`
   - Hidden `newBeliefScope` (set by the `+` button that opens the modal)
   - Submit calls `createBelief()`

Chip markup pattern:

```blade
<button
    type="button"
    wire:click="toggleBelief({{ $belief->id }})"
    @class([
        'inline-flex items-center rounded-full px-3 py-1.5 text-sm font-medium transition-all duration-150',
        'bg-zinc-900 text-white dark:bg-zinc-100 dark:text-zinc-900' => in_array($belief->id, $selectedBeliefIds),
        'bg-zinc-100 text-zinc-700 hover:bg-zinc-200 dark:bg-zinc-800 dark:text-zinc-300 dark:hover:bg-zinc-700' => ! in_array($belief->id, $selectedBeliefIds),
    ])
>
    {{ $belief->text }}
</button>
```

**Step 2: Add the create-belief modal**

```blade
<flux:modal name="create-belief" class="md:w-96">
    <form wire:submit="createBelief" class="space-y-6">
        <div>
            <flux:heading size="lg">{{ __('Neuen Glaubenssatz erstellen') }}</flux:heading>
            <flux:text class="mt-2">{{ __('Dieser Glaubenssatz wird dauerhaft gespeichert und ist bei zukuenftigen Scripts verfuegbar.') }}</flux:text>
        </div>
        <flux:textarea wire:model="newBeliefText" :label="__('Glaubenssatz')" :placeholder="__('z.B. Viele haben erlebt, dass...')" rows="3" required />
        <div class="flex">
            <flux:spacer />
            <flux:button type="submit" variant="primary">{{ __('Erstellen') }}</flux:button>
        </div>
    </form>
</flux:modal>
```

**Step 3: Commit**

```bash
git add resources/views/livewire/scripts/create.blade.php
git commit -m "feat: add belief chip/tag selection UI to create form"
```

---

### Task 9: Update Create Script Tests

**Files:**
- Modify: `tests/Feature/Scripts/CreateScriptTest.php` (rewrite for beliefs)

**Step 1: Rewrite CreateScriptTest**

Replace all tests that reference `customerConcerns` with belief-based tests:

```php
<?php

use App\Enums\BeliefScope;
use App\Enums\ExampleSize;
use App\Enums\ScriptStatus;
use App\Jobs\GenerateScriptStage;
use App\Models\Belief;
use App\Models\Industry;
use App\Models\Product;
use App\Models\Script;
use App\Models\User;
use Illuminate\Support\Facades\Queue;
use Livewire\Livewire;

beforeEach(function () {
    Queue::fake();
    $this->user = User::factory()->create();
    $this->actingAs($this->user);
    $this->industry = Industry::factory()->create(['name' => 'Versicherung', 'user_id' => null]);
    $this->product = Product::factory()->forIndustry($this->industry)->create(['name' => 'Lebensversicherung', 'user_id' => null]);
    $this->generalBelief = Belief::factory()->general()->create(['text' => 'Verkäufer übertreiben']);
    $this->industryBelief = Belief::factory()->forIndustry($this->industry)->create(['text' => 'Versicherung zahlt nicht']);
    $this->productBelief = Belief::factory()->forProduct($this->product)->create(['text' => 'Rendite schlechter als Sparbuch']);
});

test('wizard page renders', function () {
    $this->get(route('scripts.create'))->assertOk();
});

test('wizard creates script with selected beliefs and dispatches job', function () {
    Livewire::test(\App\Livewire\Scripts\Create::class)
        ->set('name', 'Mein Test-Script')
        ->set('industryId', $this->industry->id)
        ->set('productId', $this->product->id)
        ->set('targetAudience', 'Privatpersonen 30-50')
        ->set('selectedBeliefIds', [$this->generalBelief->id, $this->industryBelief->id])
        ->set('exampleCount', 3)
        ->set('exampleSize', 'mittel')
        ->call('generate')
        ->assertRedirect();

    $script = Script::first();
    expect($script)->not->toBeNull()
        ->and($script->name)->toBe('Mein Test-Script')
        ->and($script->industry_id)->toBe($this->industry->id)
        ->and($script->product_id)->toBe($this->product->id)
        ->and($script->status)->toBe(ScriptStatus::Generating)
        ->and($script->beliefs)->toHaveCount(2)
        ->and($script->stages)->toHaveCount(1)
        ->and($script->stages->first()->example_count)->toBe(3)
        ->and($script->stages->first()->example_size)->toBe(ExampleSize::Mittel);

    Queue::assertPushed(GenerateScriptStage::class);
});

test('wizard validates required fields', function () {
    Livewire::test(\App\Livewire\Scripts\Create::class)
        ->set('name', '')
        ->call('generate')
        ->assertHasErrors(['name', 'industryId', 'productId', 'targetAudience', 'selectedBeliefIds']);
});

test('wizard validates at least one belief must be selected', function () {
    Livewire::test(\App\Livewire\Scripts\Create::class)
        ->set('name', 'Test')
        ->set('industryId', $this->industry->id)
        ->set('productId', $this->product->id)
        ->set('targetAudience', 'Test')
        ->set('selectedBeliefIds', [])
        ->set('exampleCount', 3)
        ->set('exampleSize', 'mittel')
        ->call('generate')
        ->assertHasErrors(['selectedBeliefIds']);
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

test('toggleBelief adds and removes beliefs from selection', function () {
    Livewire::test(\App\Livewire\Scripts\Create::class)
        ->call('toggleBelief', $this->generalBelief->id)
        ->assertSet('selectedBeliefIds', [$this->generalBelief->id])
        ->call('toggleBelief', $this->generalBelief->id)
        ->assertSet('selectedBeliefIds', []);
});

test('industry beliefs load when industry is selected', function () {
    $component = Livewire::test(\App\Livewire\Scripts\Create::class)
        ->set('industryId', $this->industry->id);

    expect($component->viewData('industryBeliefs'))->toHaveCount(1);
});

test('product beliefs load when product is selected', function () {
    $component = Livewire::test(\App\Livewire\Scripts\Create::class)
        ->set('industryId', $this->industry->id)
        ->set('productId', $this->product->id);

    expect($component->viewData('productBeliefs'))->toHaveCount(1);
});

test('changing industry resets industry and product belief selections', function () {
    $otherIndustry = Industry::factory()->create();

    Livewire::test(\App\Livewire\Scripts\Create::class)
        ->set('industryId', $this->industry->id)
        ->call('toggleBelief', $this->industryBelief->id)
        ->call('toggleBelief', $this->productBelief->id)
        ->set('industryId', $otherIndustry->id)
        ->assertSet('selectedBeliefIds', fn ($ids) => ! in_array($this->industryBelief->id, $ids) && ! in_array($this->productBelief->id, $ids));
});

test('createBelief creates a new belief and auto-selects it', function () {
    Livewire::test(\App\Livewire\Scripts\Create::class)
        ->set('industryId', $this->industry->id)
        ->set('newBeliefText', 'Neuer branchenspezifischer Glaubenssatz')
        ->set('newBeliefScope', 'industry')
        ->call('createBelief');

    $newBelief = Belief::where('text', 'Neuer branchenspezifischer Glaubenssatz')->first();
    expect($newBelief)->not->toBeNull()
        ->and($newBelief->scope)->toBe(BeliefScope::Industry)
        ->and($newBelief->industry_id)->toBe($this->industry->id)
        ->and($newBelief->user_id)->toBe($this->user->id);
});
```

**Step 2: Run tests**

Run: `php artisan test --compact --filter=CreateScriptTest`
Expected: All PASS

**Step 3: Commit**

```bash
git add tests/Feature/Scripts/CreateScriptTest.php
git commit -m "test: rewrite CreateScript tests for belief chip selection"
```

---

### Task 10: Update Show Component & Blade for Beliefs Display

**Files:**
- Modify: `app/Livewire/Scripts/Show.php:43` (eager load beliefs)
- Modify: `resources/views/livewire/scripts/show.blade.php` (no customer_concerns reference needed — show just uses header metadata which doesn't display concerns)

**Step 1: Update Show.php mount**

In `app/Livewire/Scripts/Show.php:43`, add `'beliefs'` to the eager load:

```php
$this->script = $script->load(['stages', 'industry', 'product', 'beliefs']);
```

**Step 2: Run show tests**

Run: `php artisan test --compact --filter=ShowScriptTest`
Expected: All PASS

**Step 3: Commit**

```bash
git add app/Livewire/Scripts/Show.php
git commit -m "fix: eager load beliefs in Show component"
```

---

### Task 11: Update GenerateScriptStage Test & Orchestrator Test

**Files:**
- Modify: `tests/Feature/Jobs/GenerateScriptStageTest.php` (ensure scripts have beliefs attached)
- Modify: `tests/Feature/Ai/ScriptOrchestratorAgentTest.php` (use beliefs instead of customer_concerns)

**Step 1: Update GenerateScriptStageTest**

The tests create scripts via factory. Since we removed `customer_concerns` from the factory, the tests should still work. But we should attach beliefs for the script context to be meaningful:

In the first test (`job generates blocks for a script stage`), after creating the script, add:

```php
$belief = Belief::factory()->general()->create(['text' => 'Zu teuer']);
$script->beliefs()->attach($belief);
```

Add import: `use App\Models\Belief;`

**Step 2: Update ScriptOrchestratorAgentTest**

In the third test (`orchestrator generate returns blocks array`), replace `'customer_concerns' => ['Zu teuer'],` with:

```php
$script = Script::factory()->create([
    'industry_id' => $industry->id,
    'product_id' => $product->id,
]);
$belief = Belief::factory()->general()->create(['text' => 'Zu teuer']);
$script->beliefs()->attach($belief);
```

Add import: `use App\Models\Belief;`

**Step 3: Run all tests**

Run: `php artisan test --compact`
Expected: All PASS

**Step 4: Run Pint**

Run: `vendor/bin/pint --dirty --format agent`

**Step 5: Commit**

```bash
git add tests/Feature/Jobs/GenerateScriptStageTest.php tests/Feature/Ai/ScriptOrchestratorAgentTest.php
git commit -m "test: update job and orchestrator tests for beliefs"
```

---

### Task 12: Final Verification

**Step 1: Run full test suite**

Run: `php artisan test --compact`
Expected: All PASS

**Step 2: Run Pint**

Run: `vendor/bin/pint --dirty --format agent`
Expected: No changes or auto-fixed

**Step 3: Manual verification**

Visit the create script page and verify:
- General belief chips are visible
- Selecting an industry shows industry-specific chips
- Selecting a product shows product-specific chips
- Clicking chips toggles selection (accent color when selected)
- `+ Eigenen hinzufügen` opens modal, creates and auto-selects belief
- Submitting the form creates a script with beliefs attached via pivot

Use: `get-absolute-url` tool for the URL.
