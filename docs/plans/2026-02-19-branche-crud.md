# Branche (Industry) CRUD Implementation Plan

> **For Claude:** REQUIRED SUB-SKILL: Use superpowers:executing-plans to implement this plan task-by-task.

**Goal:** Replace the free-text industry field on scripts with a dedicated Industry model, using a Flux listbox select with inline create.

**Architecture:** New `Industry` model with `industries` table (global + user-owned). Scripts get a FK `industry_id` replacing the varchar `industry` column. The Script create form uses Flux `select variant="listbox"` with `select.option.create` for inline industry creation via modal.

**Tech Stack:** Laravel 12, Livewire 4, Flux UI Pro 2, Pest 4, PostgreSQL

---

### Task 1: Create Industry Model, Migration, Factory, Seeder

**Files:**
- Create: `app/Models/Industry.php` (via artisan)
- Create: `database/migrations/XXXX_XX_XX_XXXXXX_create_industries_table.php` (via artisan)
- Create: `database/factories/IndustryFactory.php` (via artisan)
- Create: `database/seeders/IndustrySeeder.php` (via artisan)
- Modify: `database/seeders/DatabaseSeeder.php:23` (add IndustrySeeder call)

**Step 1: Generate model with migration, factory, seeder**

Run: `php artisan make:model Industry --migration --factory --seed --no-interaction`

**Step 2: Write the migration**

Replace the generated migration `up()` with:

```php
public function up(): void
{
    Schema::create('industries', function (Blueprint $table) {
        $table->id();
        $table->string('name');
        $table->foreignId('user_id')->nullable()->constrained()->cascadeOnDelete();
        $table->timestamps();

        $table->unique(['name', 'user_id']);
    });
}
```

**Step 3: Write the Industry model**

Replace `app/Models/Industry.php` with:

```php
<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Industry extends Model
{
    /** @use HasFactory<\Database\Factories\IndustryFactory> */
    use HasFactory;

    protected $fillable = [
        'name',
        'user_id',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function scripts(): HasMany
    {
        return $this->hasMany(Script::class);
    }

    public function scopeAvailableFor(Builder $query, User $user): Builder
    {
        return $query->where(function (Builder $q) use ($user) {
            $q->whereNull('user_id')
              ->orWhere('user_id', $user->id);
        });
    }
}
```

**Step 4: Write the IndustryFactory**

Replace `database/factories/IndustryFactory.php` with:

```php
<?php

namespace Database\Factories;

use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Industry>
 */
class IndustryFactory extends Factory
{
    public function definition(): array
    {
        return [
            'name' => fake()->unique()->randomElement([
                'Versicherung', 'Immobilien', 'Finanzen', 'Automobil',
                'IT', 'Gesundheit', 'Telekommunikation', 'Energie',
                'Handwerk', 'Gastronomie', 'Bildung', 'Logistik',
            ]),
            'user_id' => null,
        ];
    }

    public function forUser(User $user): static
    {
        return $this->state(fn () => ['user_id' => $user->id]);
    }
}
```

**Step 5: Write the IndustrySeeder**

Replace `database/seeders/IndustrySeeder.php` with:

```php
<?php

namespace Database\Seeders;

use App\Models\Industry;
use Illuminate\Database\Seeder;

class IndustrySeeder extends Seeder
{
    public function run(): void
    {
        $industries = [
            'Versicherung',
            'Immobilien',
            'Finanzen',
            'Automobil',
            'IT',
            'Gesundheit',
            'Telekommunikation',
            'Energie',
        ];

        foreach ($industries as $name) {
            Industry::firstOrCreate(
                ['name' => $name, 'user_id' => null],
            );
        }
    }
}
```

**Step 6: Add IndustrySeeder to DatabaseSeeder**

In `database/seeders/DatabaseSeeder.php`, add `IndustrySeeder::class` to the `$this->call()` array — before `StageLibraryExampleSeeder`:

```php
$this->call([
    IndustrySeeder::class,
    StageLibraryExampleSeeder::class,
]);
```

**Step 7: Run the migration**

Run: `php artisan migrate --no-interaction`
Expected: Migration runs successfully, `industries` table created.

**Step 8: Run Pint**

Run: `vendor/bin/pint --dirty --format agent`

**Step 9: Commit**

```bash
git add app/Models/Industry.php database/migrations/*_create_industries_table.php database/factories/IndustryFactory.php database/seeders/IndustrySeeder.php database/seeders/DatabaseSeeder.php
git commit -m "feat: add Industry model with migration, factory, and seeder"
```

---

### Task 2: Write Industry Model Tests

**Files:**
- Create: `tests/Feature/Models/IndustryTest.php`

**Step 1: Write the test file**

Run: `php artisan make:test Models/IndustryTest --pest --no-interaction`

Then replace the file contents with:

```php
<?php

use App\Models\Industry;
use App\Models\User;

test('industry belongs to a user', function () {
    $user = User::factory()->create();
    $industry = Industry::factory()->forUser($user)->create();

    expect($industry->user)->toBeInstanceOf(User::class)
        ->and($industry->user->id)->toBe($user->id);
});

test('global industry has no user', function () {
    $industry = Industry::factory()->create(['user_id' => null]);

    expect($industry->user)->toBeNull();
});

test('availableFor scope returns global and user-owned industries', function () {
    $user = User::factory()->create();
    $otherUser = User::factory()->create();

    $global = Industry::factory()->create(['name' => 'Global Industry', 'user_id' => null]);
    $own = Industry::factory()->forUser($user)->create(['name' => 'My Industry']);
    $other = Industry::factory()->forUser($otherUser)->create(['name' => 'Other Industry']);

    $available = Industry::availableFor($user)->pluck('name')->all();

    expect($available)
        ->toContain('Global Industry')
        ->toContain('My Industry')
        ->not->toContain('Other Industry');
});

test('unique constraint prevents duplicate name per user', function () {
    $user = User::factory()->create();
    Industry::factory()->forUser($user)->create(['name' => 'Versicherung']);

    Industry::factory()->forUser($user)->create(['name' => 'Versicherung']);
})->throws(\Illuminate\Database\UniqueConstraintViolationException::class);

test('same name allowed for different users', function () {
    $user1 = User::factory()->create();
    $user2 = User::factory()->create();

    Industry::factory()->forUser($user1)->create(['name' => 'Versicherung']);
    $industry2 = Industry::factory()->forUser($user2)->create(['name' => 'Versicherung']);

    expect($industry2)->toBeInstanceOf(Industry::class);
});

test('same name allowed for global and user-owned', function () {
    Industry::factory()->create(['name' => 'Versicherung', 'user_id' => null]);
    $userIndustry = Industry::factory()->create([
        'name' => 'Versicherung',
        'user_id' => User::factory()->create()->id,
    ]);

    expect($userIndustry)->toBeInstanceOf(Industry::class);
});

test('user has many industries', function () {
    $user = User::factory()->create();
    Industry::factory()->forUser($user)->create(['name' => 'Versicherung']);
    Industry::factory()->forUser($user)->create(['name' => 'Immobilien']);

    expect($user->industries)->toHaveCount(2);
});
```

**Step 2: Run the tests to verify they pass**

Run: `php artisan test --compact --filter=IndustryTest`
Expected: All 7 tests PASS.

Note: The `user has many industries` test requires the `User::industries()` relation. Add it now.

**Step 3: Add `industries()` relation to User model**

In `app/Models/User.php`, add after the `scripts()` method:

```php
public function industries(): HasMany
{
    return $this->hasMany(Industry::class);
}
```

**Step 4: Run the tests again**

Run: `php artisan test --compact --filter=IndustryTest`
Expected: All 7 tests PASS.

**Step 5: Run Pint**

Run: `vendor/bin/pint --dirty --format agent`

**Step 6: Commit**

```bash
git add tests/Feature/Models/IndustryTest.php app/Models/User.php
git commit -m "test: add Industry model tests and User.industries() relation"
```

---

### Task 3: Migrate scripts.industry to scripts.industry_id

**Files:**
- Create: `database/migrations/XXXX_replace_industry_with_industry_id_on_scripts_table.php`
- Modify: `app/Models/Script.php:16-26` (fillable + new relation)
- Modify: `database/factories/ScriptFactory.php:14-27` (industry -> industry_id)

**Step 1: Create the migration**

Run: `php artisan make:migration replace_industry_with_industry_id_on_scripts_table --no-interaction`

Replace the migration contents with:

```php
<?php

use App\Models\Industry;
use App\Models\Script;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('scripts', function (Blueprint $table) {
            $table->foreignId('industry_id')->nullable()->after('speech_type')->constrained()->nullOnDelete();
        });

        // Migrate existing data: create user-owned industries from free-text values
        Script::whereNotNull('industry')->each(function (Script $script) {
            $industry = Industry::firstOrCreate(
                ['name' => $script->getRawOriginal('industry'), 'user_id' => $script->user_id],
            );
            $script->update(['industry_id' => $industry->id]);
        });

        Schema::table('scripts', function (Blueprint $table) {
            $table->dropColumn('industry');
        });
    }

    public function down(): void
    {
        Schema::table('scripts', function (Blueprint $table) {
            $table->string('industry')->nullable()->after('speech_type');
        });

        Script::with('industry')->whereNotNull('industry_id')->each(function (Script $script) {
            $script->update(['industry' => $script->industry->name]);
        });

        Schema::table('scripts', function (Blueprint $table) {
            $table->dropConstrainedForeignId('industry_id');
        });
    }
};
```

**Step 2: Update Script model**

In `app/Models/Script.php`:
- Replace `'industry'` with `'industry_id'` in the `$fillable` array
- Add a `use` import for `Industry` (not needed, same namespace)
- Add the `industry()` relation:

```php
public function industry(): BelongsTo
{
    return $this->belongsTo(Industry::class);
}
```

Don't forget to add the `BelongsTo` import if not already there (it is).

**Step 3: Update ScriptFactory**

In `database/factories/ScriptFactory.php`, replace the `'industry'` line in `definition()`:

Replace:
```php
'industry' => fake()->randomElement(['Versicherung', 'Immobilien', 'Automotive', 'IT/Software', 'Handwerk']),
```

With:
```php
'industry_id' => Industry::factory(),
```

Add import at top:
```php
use App\Models\Industry;
```

**Step 4: Run the migration**

Run: `php artisan migrate --no-interaction`
Expected: Migration runs successfully.

**Step 5: Run Pint**

Run: `vendor/bin/pint --dirty --format agent`

**Step 6: Commit**

```bash
git add database/migrations/*_replace_industry_with_industry_id_on_scripts_table.php app/Models/Script.php database/factories/ScriptFactory.php
git commit -m "feat: migrate scripts.industry to scripts.industry_id FK"
```

---

### Task 4: Fix Existing Tests for industry_id

All existing tests that set `'industry' => 'Versicherung'` or assert `$script->industry` need updating.

**Files:**
- Modify: `tests/Feature/Scripts/CreateScriptTest.php`
- Modify: `tests/Feature/Scripts/FullFlowTest.php`
- Modify: `tests/Feature/Ai/StageAgentTest.php`
- Modify: `tests/Feature/Ai/Stage01WarmUpAgentTest.php`
- Modify: `app/Ai/Agents/StageAgent.php:38`
- Modify: `resources/views/livewire/scripts/show.blade.php:20`
- Modify: `resources/views/livewire/scripts/index.blade.php:85`

**Step 1: Update StageAgent to use the relation**

In `app/Ai/Agents/StageAgent.php:38`, replace:

```php
"- Branche: {$this->script->industry}",
```

With:

```php
"- Branche: {$this->script->industry->name}",
```

**Step 2: Update the Show blade template**

In `resources/views/livewire/scripts/show.blade.php:20`, replace:

```blade
<flux:text class="text-sm">{{ $script->industry }}</flux:text>
```

With:

```blade
<flux:text class="text-sm">{{ $script->industry->name }}</flux:text>
```

**Step 3: Update the Index blade template**

In `resources/views/livewire/scripts/index.blade.php:85`, replace:

```blade
<flux:text class="text-sm">{{ $script->industry }}</flux:text>
```

With:

```blade
<flux:text class="text-sm">{{ $script->industry->name }}</flux:text>
```

**Step 4: Update StageAgentTest**

In `tests/Feature/Ai/StageAgentTest.php`, both tests create scripts with `'industry' => 'Versicherung'`. Replace those with:

```php
use App\Models\Industry;
```

And in each test, replace `'industry' => 'Versicherung'` with:

```php
'industry_id' => Industry::factory()->create(['name' => 'Versicherung'])->id,
```

**Step 5: Update Stage01WarmUpAgentTest**

In `tests/Feature/Ai/Stage01WarmUpAgentTest.php:86`, replace:

```php
'industry' => 'Versicherung',
```

With:

```php
'industry_id' => Industry::factory()->create(['name' => 'Versicherung'])->id,
```

Add `use App\Models\Industry;` at the top.

**Step 6: Update CreateScriptTest** (will be fully reworked in Task 5, but fix the factory usage for now)

The `CreateScriptTest` directly sets `->set('industry', 'Versicherung')` on the Livewire component. This will be reworked in Task 5 when we update the Create component. For now, leave this test — it will be updated in Task 5.

**Step 7: Update FullFlowTest** (same as CreateScriptTest — will be reworked in Task 5)

Leave for now — will be updated together with the Create component.

**Step 8: Run all non-Create tests to verify**

Run: `php artisan test --compact --filter="IndustryTest|StageAgentTest|Stage01WarmUpAgentTest|ShowScriptTest|IndexScriptTest|ScriptTest|GenerateScriptStageTest"`
Expected: All tests PASS.

**Step 9: Run Pint**

Run: `vendor/bin/pint --dirty --format agent`

**Step 10: Commit**

```bash
git add app/Ai/Agents/StageAgent.php resources/views/livewire/scripts/show.blade.php resources/views/livewire/scripts/index.blade.php tests/Feature/Ai/StageAgentTest.php tests/Feature/Ai/Stage01WarmUpAgentTest.php
git commit -m "fix: update industry references from free-text to relation"
```

---

### Task 5: Update Scripts\Create Component with Flux Listbox Select

**Files:**
- Modify: `app/Livewire/Scripts/Create.php`
- Modify: `resources/views/livewire/scripts/create.blade.php`

**Step 1: Update the Livewire component**

In `app/Livewire/Scripts/Create.php`:

Replace the `$industry` property with:

```php
public ?int $industryId = null;

public string $newIndustryName = '';
```

Add imports at top:

```php
use App\Models\Industry;
use Livewire\Attributes\Computed;
```

Add computed property:

```php
/** @return \Illuminate\Database\Eloquent\Collection<int, Industry> */
#[Computed]
public function industries(): \Illuminate\Database\Eloquent\Collection
{
    return Industry::availableFor(Auth::user())->orderBy('name')->get();
}
```

Add `createIndustry()` method:

```php
public function createIndustry(): void
{
    $validated = $this->validate([
        'newIndustryName' => ['required', 'string', 'max:255'],
    ]);

    $industry = Industry::firstOrCreate([
        'name' => $validated['newIndustryName'],
        'user_id' => Auth::id(),
    ]);

    $this->industryId = $industry->id;
    $this->newIndustryName = '';
    unset($this->industries);

    $this->modal('create-industry')->close();
}
```

Update the `generate()` validation — replace:

```php
'industry' => ['required', 'string', 'max:255'],
```

With:

```php
'industryId' => ['required', 'integer', 'exists:industries,id'],
```

Update the `generate()` create call — replace:

```php
'industry' => $validated['industry'],
```

With:

```php
'industry_id' => $validated['industryId'],
```

**Step 2: Update the Blade template**

In `resources/views/livewire/scripts/create.blade.php`, replace the industry `<flux:input>` block (lines 54-59):

```blade
<flux:input
    wire:model="industry"
    :label="__('Branche')"
    :placeholder="__('z.B. Versicherung')"
    icon="building-office-2"
    required
/>
```

With:

```blade
<flux:select
    wire:model="industryId"
    variant="listbox"
    :label="__('Branche')"
    :placeholder="__('Branche waehlen...')"
    required
>
    @foreach($this->industries as $industry)
        <flux:select.option :value="$industry->id">{{ $industry->name }}</flux:select.option>
    @endforeach
    <flux:select.option.create modal="create-industry">{{ __('Neue Branche erstellen') }}</flux:select.option.create>
</flux:select>
```

Also add the modal at the end of the form (before the closing `</form>` tag), but outside the form — actually after the closing `</form>`:

```blade
<flux:modal name="create-industry" class="md:w-96">
    <form wire:submit="createIndustry" class="space-y-6">
        <div>
            <flux:heading size="lg">{{ __('Neue Branche erstellen') }}</flux:heading>
            <flux:text class="mt-2">{{ __('Name der neuen Branche eingeben.') }}</flux:text>
        </div>
        <flux:input wire:model="newIndustryName" :label="__('Name')" :placeholder="__('z.B. Versicherung')" required />
        <div class="flex">
            <flux:spacer />
            <flux:button type="submit" variant="primary">{{ __('Erstellen') }}</flux:button>
        </div>
    </form>
</flux:modal>
```

**Step 3: Run Pint**

Run: `vendor/bin/pint --dirty --format agent`

**Step 4: Commit**

```bash
git add app/Livewire/Scripts/Create.php resources/views/livewire/scripts/create.blade.php
git commit -m "feat: replace industry free-text with Flux listbox select and inline create"
```

---

### Task 6: Update Create Script Tests and Full Flow Test

**Files:**
- Modify: `tests/Feature/Scripts/CreateScriptTest.php`
- Modify: `tests/Feature/Scripts/FullFlowTest.php`

**Step 1: Update CreateScriptTest**

Replace `tests/Feature/Scripts/CreateScriptTest.php` with updated tests that use `industryId`:

In `beforeEach`, add industry creation:
```php
use App\Models\Industry;
```

Change `beforeEach`:
```php
beforeEach(function () {
    Queue::fake();
    $this->user = User::factory()->create();
    $this->actingAs($this->user);
    $this->industry = Industry::factory()->create(['name' => 'Versicherung', 'user_id' => null]);
});
```

In `'wizard creates script with repeater concerns and dispatches job'`:
- Replace `->set('industry', 'Versicherung')` with `->set('industryId', $this->industry->id)`
- Replace `->and($script->industry)->toBe('Versicherung')` with `->and($script->industry_id)->toBe($this->industry->id)`

In `'wizard validates required fields'`:
- Replace `->set('industry', '')` with (remove that line, industryId defaults to null which is the invalid state)
- Replace `'industry'` in `assertHasErrors` with `'industryId'`

In `'wizard filters empty concern entries'`:
- Replace `->set('industry', 'Test')` with `->set('industryId', $this->industry->id)`

In all other tests that set industry:
- Replace `->set('industry', 'Test')` with `->set('industryId', $this->industry->id)`

**Step 2: Update FullFlowTest**

In `tests/Feature/Scripts/FullFlowTest.php`:

Add at top:
```php
use App\Models\Industry;
```

In `'full flow: create script, generate stage, edit block'`:
- Add before the Livewire test: `$industry = Industry::factory()->create(['name' => 'Versicherung', 'user_id' => null]);`
- Replace `->set('industry', 'Versicherung')` with `->set('industryId', $industry->id)`

**Step 3: Run all tests**

Run: `php artisan test --compact`
Expected: ALL tests PASS.

**Step 4: Run Pint**

Run: `vendor/bin/pint --dirty --format agent`

**Step 5: Commit**

```bash
git add tests/Feature/Scripts/CreateScriptTest.php tests/Feature/Scripts/FullFlowTest.php
git commit -m "test: update script creation tests for industry_id"
```

---

### Task 7: Write Industry Create (Inline) Tests

**Files:**
- Create: `tests/Feature/Scripts/InlineIndustryCreateTest.php`

**Step 1: Write the test file**

Run: `php artisan make:test Scripts/InlineIndustryCreateTest --pest --no-interaction`

Replace with:

```php
<?php

use App\Models\Industry;
use App\Models\User;
use Livewire\Livewire;

beforeEach(function () {
    $this->user = User::factory()->create();
    $this->actingAs($this->user);
});

test('user can create an industry inline', function () {
    Livewire::test(\App\Livewire\Scripts\Create::class)
        ->set('newIndustryName', 'Meine Branche')
        ->call('createIndustry')
        ->assertHasNoErrors();

    expect(Industry::where('name', 'Meine Branche')->where('user_id', $this->user->id)->exists())->toBeTrue();
});

test('inline create sets industryId to new industry', function () {
    Livewire::test(\App\Livewire\Scripts\Create::class)
        ->set('newIndustryName', 'Neue Branche')
        ->call('createIndustry')
        ->assertSet('industryId', Industry::where('name', 'Neue Branche')->first()->id)
        ->assertSet('newIndustryName', '');
});

test('inline create reuses existing user industry', function () {
    $existing = Industry::factory()->forUser($this->user)->create(['name' => 'Versicherung']);

    Livewire::test(\App\Livewire\Scripts\Create::class)
        ->set('newIndustryName', 'Versicherung')
        ->call('createIndustry')
        ->assertSet('industryId', $existing->id);

    expect(Industry::where('name', 'Versicherung')->where('user_id', $this->user->id)->count())->toBe(1);
});

test('industries computed shows global and user-owned industries', function () {
    $global = Industry::factory()->create(['name' => 'Global', 'user_id' => null]);
    $own = Industry::factory()->forUser($this->user)->create(['name' => 'Eigene']);
    $other = Industry::factory()->forUser(User::factory()->create())->create(['name' => 'Andere']);

    $component = Livewire::test(\App\Livewire\Scripts\Create::class);

    $industries = $component->viewData('industries') ?? $component->get('industries');
    $names = collect($industries)->pluck('name')->all();

    expect($names)
        ->toContain('Global')
        ->toContain('Eigene')
        ->not->toContain('Andere');
});

test('inline create validates name is required', function () {
    Livewire::test(\App\Livewire\Scripts\Create::class)
        ->set('newIndustryName', '')
        ->call('createIndustry')
        ->assertHasErrors(['newIndustryName']);
});
```

**Step 2: Run the tests**

Run: `php artisan test --compact --filter=InlineIndustryCreateTest`
Expected: All 5 tests PASS.

**Step 3: Run Pint**

Run: `vendor/bin/pint --dirty --format agent`

**Step 4: Commit**

```bash
git add tests/Feature/Scripts/InlineIndustryCreateTest.php
git commit -m "test: add inline industry create tests"
```

---

### Task 8: Seed Industries and Run Full Test Suite

**Step 1: Run the seeder**

Run: `php artisan db:seed --class=IndustrySeeder --no-interaction`
Expected: 8 global industries created.

**Step 2: Run full test suite**

Run: `php artisan test --compact`
Expected: ALL tests PASS.

**Step 3: Run Pint on everything**

Run: `vendor/bin/pint --dirty --format agent`

**Step 4: Final commit if any formatting changes**

```bash
git add -A
git commit -m "chore: formatting fixes"
```

(Only if Pint made changes.)
