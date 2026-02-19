# Target Audience CRUD Implementation Plan

> **For Claude:** REQUIRED SUB-SKILL: Use superpowers:executing-plans to implement this plan task-by-task.

**Goal:** Replace the free-text `target_audience` field on scripts with a dedicated `TargetAudience` model, using a Flux listbox select with inline create modal containing structured persona fields (role, age group, description).

**Architecture:** New `TargetAudience` model with `target_audiences` table (global + user-owned), two new Enums (`TargetAudienceRole`, `AgeGroup`). Scripts get a FK `target_audience_id` replacing the varchar `target_audience` column. The Script create form gets a new Section 3 with Flux `select variant="listbox"` and `select.option.create` for inline creation via modal. User will run `migrate:fresh --seed`.

**Tech Stack:** Laravel 12, Livewire 4, Flux UI Pro 2, Pest 4, PostgreSQL

---

### Task 1: Create Enums

**Files:**
- Create: `app/Enums/TargetAudienceRole.php`
- Create: `app/Enums/AgeGroup.php`

**Step 1: Create TargetAudienceRole enum**

Create `app/Enums/TargetAudienceRole.php`:

```php
<?php

namespace App\Enums;

enum TargetAudienceRole: string
{
    case Entscheider = 'entscheider';
    case Beeinflusser = 'beeinflusser';
    case Nutzer = 'nutzer';

    public function label(): string
    {
        return match ($this) {
            self::Entscheider => 'Entscheider',
            self::Beeinflusser => 'Beeinflusser',
            self::Nutzer => 'Nutzer',
        };
    }
}
```

**Step 2: Create AgeGroup enum**

Create `app/Enums/AgeGroup.php`:

```php
<?php

namespace App\Enums;

enum AgeGroup: string
{
    case From18To29 = '18-29';
    case From30To39 = '30-39';
    case From40To49 = '40-49';
    case From50To59 = '50-59';
    case From60Plus = '60+';

    public function label(): string
    {
        return match ($this) {
            self::From18To29 => '18–29 Jahre',
            self::From30To39 => '30–39 Jahre',
            self::From40To49 => '40–49 Jahre',
            self::From50To59 => '50–59 Jahre',
            self::From60Plus => '60+ Jahre',
        };
    }
}
```

**Step 3: Commit**

```bash
git add app/Enums/TargetAudienceRole.php app/Enums/AgeGroup.php
git commit -m "feat: add TargetAudienceRole and AgeGroup enums"
```

---

### Task 2: Create TargetAudience Migration

**Files:**
- Create: `database/migrations/YYYY_MM_DD_HHMMSS_create_target_audiences_table.php`

**Step 1: Generate migration**

Run: `php artisan make:migration create_target_audiences_table --no-interaction`

**Step 2: Write migration code**

```php
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('target_audiences', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('role');
            $table->string('age_group');
            $table->text('description')->nullable();
            $table->foreignId('user_id')->nullable()->constrained()->cascadeOnDelete();
            $table->timestamps();

            $table->unique(['name', 'user_id']);
        });

        DB::statement("CREATE UNIQUE INDEX target_audiences_name_global_unique ON target_audiences (name) WHERE user_id IS NULL");
    }

    public function down(): void
    {
        DB::statement('DROP INDEX IF EXISTS target_audiences_name_global_unique');
        Schema::dropIfExists('target_audiences');
    }
};
```

**Step 3: Run migration**

Run: `php artisan migrate --no-interaction`
Expected: Migration successful, `target_audiences` table created.

**Step 4: Commit**

```bash
git add database/migrations/*create_target_audiences_table*
git commit -m "feat: add target_audiences table migration"
```

---

### Task 3: Create TargetAudience Model

**Files:**
- Create: `app/Models/TargetAudience.php`

**Step 1: Generate model**

Run: `php artisan make:model TargetAudience --no-interaction`

**Step 2: Write model code**

Replace `app/Models/TargetAudience.php` with:

```php
<?php

namespace App\Models;

use App\Enums\AgeGroup;
use App\Enums\TargetAudienceRole;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class TargetAudience extends Model
{
    /** @use HasFactory<\Database\Factories\TargetAudienceFactory> */
    use HasFactory;

    protected $fillable = [
        'name',
        'role',
        'age_group',
        'description',
        'user_id',
    ];

    protected function casts(): array
    {
        return [
            'role' => TargetAudienceRole::class,
            'age_group' => AgeGroup::class,
        ];
    }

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

**Step 3: Commit**

```bash
git add app/Models/TargetAudience.php
git commit -m "feat: add TargetAudience model with scopes and casts"
```

---

### Task 4: Create TargetAudience Factory

**Files:**
- Create: `database/factories/TargetAudienceFactory.php`

**Step 1: Generate factory**

Run: `php artisan make:factory TargetAudienceFactory --no-interaction`

**Step 2: Write factory code**

```php
<?php

namespace Database\Factories;

use App\Enums\AgeGroup;
use App\Enums\TargetAudienceRole;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\TargetAudience>
 */
class TargetAudienceFactory extends Factory
{
    public function definition(): array
    {
        return [
            'name' => fake()->unique()->jobTitle(),
            'role' => fake()->randomElement(TargetAudienceRole::cases()),
            'age_group' => fake()->randomElement(AgeGroup::cases()),
            'description' => null,
            'user_id' => null,
        ];
    }

    public function forUser(User $user): static
    {
        return $this->state(fn () => ['user_id' => $user->id]);
    }
}
```

**Step 3: Commit**

```bash
git add database/factories/TargetAudienceFactory.php
git commit -m "feat: add TargetAudienceFactory"
```

---

### Task 5: Write TargetAudience Model Tests

**Files:**
- Create: `tests/Feature/Models/TargetAudienceTest.php`

**Step 1: Generate test**

Run: `php artisan make:test Models/TargetAudienceTest --pest --no-interaction`

**Step 2: Write test code**

```php
<?php

use App\Enums\AgeGroup;
use App\Enums\TargetAudienceRole;
use App\Models\TargetAudience;
use App\Models\User;

test('target audience belongs to a user', function () {
    $user = User::factory()->create();
    $ta = TargetAudience::factory()->forUser($user)->create();

    expect($ta->user)->toBeInstanceOf(User::class)
        ->and($ta->user->id)->toBe($user->id);
});

test('global target audience has no user', function () {
    $ta = TargetAudience::factory()->create(['user_id' => null]);

    expect($ta->user)->toBeNull();
});

test('availableFor scope returns global and user-owned target audiences', function () {
    $user = User::factory()->create();
    $otherUser = User::factory()->create();

    $global = TargetAudience::factory()->create(['name' => 'Global TA', 'user_id' => null]);
    $own = TargetAudience::factory()->forUser($user)->create(['name' => 'My TA']);
    $other = TargetAudience::factory()->forUser($otherUser)->create(['name' => 'Other TA']);

    $available = TargetAudience::availableFor($user)->pluck('name')->all();

    expect($available)
        ->toContain('Global TA')
        ->toContain('My TA')
        ->not->toContain('Other TA');
});

test('role is cast to TargetAudienceRole enum', function () {
    $ta = TargetAudience::factory()->create(['role' => TargetAudienceRole::Entscheider]);

    expect($ta->role)->toBe(TargetAudienceRole::Entscheider);
});

test('age_group is cast to AgeGroup enum', function () {
    $ta = TargetAudience::factory()->create(['age_group' => AgeGroup::From30To39]);

    expect($ta->age_group)->toBe(AgeGroup::From30To39);
});

test('unique constraint prevents duplicate name per user', function () {
    $user = User::factory()->create();
    TargetAudience::factory()->forUser($user)->create(['name' => 'Geschaeftsfuehrer']);

    TargetAudience::factory()->forUser($user)->create(['name' => 'Geschaeftsfuehrer']);
})->throws(\Illuminate\Database\UniqueConstraintViolationException::class);

test('same name allowed for different users', function () {
    $user1 = User::factory()->create();
    $user2 = User::factory()->create();

    TargetAudience::factory()->forUser($user1)->create(['name' => 'Geschaeftsfuehrer']);
    $ta2 = TargetAudience::factory()->forUser($user2)->create(['name' => 'Geschaeftsfuehrer']);

    expect($ta2)->toBeInstanceOf(TargetAudience::class);
});

test('same name allowed for global and user-owned', function () {
    TargetAudience::factory()->create(['name' => 'Geschaeftsfuehrer', 'user_id' => null]);
    $userTa = TargetAudience::factory()->create([
        'name' => 'Geschaeftsfuehrer',
        'user_id' => User::factory()->create()->id,
    ]);

    expect($userTa)->toBeInstanceOf(TargetAudience::class);
});
```

**Step 3: Run tests**

Run: `php artisan test --compact --filter=TargetAudienceTest`
Expected: All 8 tests PASS.

**Step 4: Commit**

```bash
git add tests/Feature/Models/TargetAudienceTest.php
git commit -m "test: add TargetAudience model tests"
```

---

### Task 6: Create TargetAudience Seeder

**Files:**
- Create: `database/seeders/TargetAudienceSeeder.php`
- Modify: `database/seeders/DatabaseSeeder.php:23-28` — add TargetAudienceSeeder call

**Step 1: Generate seeder**

Run: `php artisan make:seeder TargetAudienceSeeder --no-interaction`

**Step 2: Write seeder code**

```php
<?php

namespace Database\Seeders;

use App\Enums\AgeGroup;
use App\Enums\TargetAudienceRole;
use App\Models\TargetAudience;
use Illuminate\Database\Seeder;

class TargetAudienceSeeder extends Seeder
{
    public function run(): void
    {
        $audiences = [
            ['name' => 'Geschaeftsfuehrer', 'role' => TargetAudienceRole::Entscheider, 'age_group' => AgeGroup::From40To49],
            ['name' => 'Privatperson', 'role' => TargetAudienceRole::Entscheider, 'age_group' => AgeGroup::From30To39],
            ['name' => 'Freiberufler', 'role' => TargetAudienceRole::Entscheider, 'age_group' => AgeGroup::From30To39],
            ['name' => 'Angestellter', 'role' => TargetAudienceRole::Beeinflusser, 'age_group' => AgeGroup::From30To39],
            ['name' => 'Fuehrungskraft', 'role' => TargetAudienceRole::Entscheider, 'age_group' => AgeGroup::From40To49],
        ];

        foreach ($audiences as $data) {
            TargetAudience::firstOrCreate(
                ['name' => $data['name'], 'user_id' => null],
                ['role' => $data['role'], 'age_group' => $data['age_group']],
            );
        }
    }
}
```

**Step 3: Register in DatabaseSeeder**

In `database/seeders/DatabaseSeeder.php`, add `TargetAudienceSeeder::class` after `ProductSeeder::class`:

```php
$this->call([
    IndustrySeeder::class,
    ProductSeeder::class,
    TargetAudienceSeeder::class,
    BeliefSeeder::class,
    StageLibraryExampleSeeder::class,
]);
```

**Step 4: Run Pint**

Run: `vendor/bin/pint --dirty --format agent`

**Step 5: Commit**

```bash
git add database/seeders/TargetAudienceSeeder.php database/seeders/DatabaseSeeder.php
git commit -m "feat: add TargetAudienceSeeder with 5 global entries"
```

---

### Task 7: Add User → targetAudiences Relationship

**Files:**
- Modify: `app/Models/User.php:68` — add `targetAudiences()` HasMany relationship

**Step 1: Add relationship**

In `app/Models/User.php`, add after the `products()` method (line 68):

```php
public function targetAudiences(): HasMany
{
    return $this->hasMany(TargetAudience::class);
}
```

Add import at top: `use App\Models\TargetAudience;` — not needed since same namespace is already implied via `HasMany`.

**Step 2: Commit**

```bash
git add app/Models/User.php
git commit -m "feat: add targetAudiences relationship to User model"
```

---

### Task 8: Replace target_audience with target_audience_id on Scripts

**Files:**
- Create: `database/migrations/YYYY_MM_DD_HHMMSS_replace_target_audience_with_target_audience_id_on_scripts_table.php`
- Modify: `app/Models/Script.php:23` — replace `'target_audience'` with `'target_audience_id'` in fillable, add `targetAudience()` relationship
- Modify: `database/factories/ScriptFactory.php:24` — replace `'target_audience'` with `'target_audience_id'`

**Step 1: Generate migration**

Run: `php artisan make:migration replace_target_audience_with_target_audience_id_on_scripts_table --no-interaction`

**Step 2: Write migration code**

This is a clean-slate migration (user will run `migrate:fresh --seed`):

```php
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('scripts', function (Blueprint $table) {
            $table->dropColumn('target_audience');
        });

        Schema::table('scripts', function (Blueprint $table) {
            $table->foreignId('target_audience_id')->nullable()->after('product_id')->constrained('target_audiences')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('scripts', function (Blueprint $table) {
            $table->dropConstrainedForeignId('target_audience_id');
        });

        Schema::table('scripts', function (Blueprint $table) {
            $table->string('target_audience')->nullable()->after('product_id');
        });
    }
};
```

**Step 3: Update Script model**

In `app/Models/Script.php`:
- Replace `'target_audience'` with `'target_audience_id'` in the `$fillable` array (line 23)
- Add `targetAudience()` BelongsTo relationship:

```php
public function targetAudience(): BelongsTo
{
    return $this->belongsTo(TargetAudience::class);
}
```

Add `use App\Models\TargetAudience;` — not needed, same namespace.

**Step 4: Update ScriptFactory**

In `database/factories/ScriptFactory.php:24`, replace:

```php
'target_audience' => fake()->sentence(2),
```

With:

```php
'target_audience_id' => TargetAudience::factory(),
```

Add import at top:

```php
use App\Models\TargetAudience;
```

**Step 5: Run Pint**

Run: `vendor/bin/pint --dirty --format agent`

**Step 6: Commit**

```bash
git add database/migrations/*replace_target_audience_with_target_audience_id* app/Models/Script.php database/factories/ScriptFactory.php
git commit -m "feat: replace target_audience string with target_audience_id FK on scripts"
```

---

### Task 9: Update StageAgent

**Files:**
- Modify: `app/Ai/Agents/StageAgent.php:49`

**Step 1: Update scriptContext()**

In `app/Ai/Agents/StageAgent.php:49`, replace:

```php
"- Zielgruppe: {$this->script->target_audience}",
```

With:

```php
"- Zielgruppe: {$this->script->targetAudience?->name}",
```

**Step 2: Commit**

```bash
git add app/Ai/Agents/StageAgent.php
git commit -m "feat: update StageAgent to use targetAudience relationship"
```

---

### Task 10: Update Show and Index Views

**Files:**
- Modify: `resources/views/livewire/scripts/show.blade.php:28`
- Modify: `resources/views/livewire/scripts/index.blade.php:91`

**Step 1: Update show.blade.php**

Replace line 28:

```blade
<flux:text class="text-sm">{{ $script->target_audience }}</flux:text>
```

With:

```blade
<flux:text class="text-sm">{{ $script->targetAudience?->name }}</flux:text>
```

**Step 2: Update index.blade.php**

Replace line 91:

```blade
<flux:text class="line-clamp-1 text-sm">{{ $script->target_audience }}</flux:text>
```

With:

```blade
<flux:text class="line-clamp-1 text-sm">{{ $script->targetAudience?->name }}</flux:text>
```

**Step 3: Commit**

```bash
git add resources/views/livewire/scripts/show.blade.php resources/views/livewire/scripts/index.blade.php
git commit -m "feat: update views to use targetAudience relationship"
```

---

### Task 11: Update Scripts\Create Livewire Component

**Files:**
- Modify: `app/Livewire/Scripts/Create.php`

**Step 1: Replace targetAudience property and add new properties**

Replace line 31:

```php
public string $targetAudience = '';
```

With:

```php
public ?int $targetAudienceId = null;

public string $newTargetAudienceName = '';

public string $newTargetAudienceRole = 'entscheider';

public string $newTargetAudienceAgeGroup = '30-39';

public string $newTargetAudienceDescription = '';
```

**Step 2: Add imports**

Add to the imports at top of the file:

```php
use App\Enums\AgeGroup;
use App\Enums\TargetAudienceRole;
use App\Models\TargetAudience;
```

**Step 3: Add computed property**

Add after the `products()` computed (after line 63):

```php
/** @return Collection<int, TargetAudience> */
#[Computed]
public function targetAudiences(): Collection
{
    return TargetAudience::availableFor(Auth::user())->orderBy('name')->get();
}
```

**Step 4: Add createTargetAudience() method**

Add after the `createProduct()` method (after line 211):

```php
public function createTargetAudience(): void
{
    $validated = $this->validate([
        'newTargetAudienceName' => ['required', 'string', 'max:255'],
        'newTargetAudienceRole' => ['required', 'string', 'in:entscheider,beeinflusser,nutzer'],
        'newTargetAudienceAgeGroup' => ['required', 'string', 'in:18-29,30-39,40-49,50-59,60+'],
        'newTargetAudienceDescription' => ['nullable', 'string', 'max:1000'],
    ]);

    $targetAudience = TargetAudience::firstOrCreate(
        [
            'name' => $validated['newTargetAudienceName'],
            'user_id' => Auth::id(),
        ],
        [
            'role' => $validated['newTargetAudienceRole'],
            'age_group' => $validated['newTargetAudienceAgeGroup'],
            'description' => $validated['newTargetAudienceDescription'] ?: null,
        ],
    );

    $this->targetAudienceId = $targetAudience->id;
    $this->newTargetAudienceName = '';
    $this->newTargetAudienceRole = 'entscheider';
    $this->newTargetAudienceAgeGroup = '30-39';
    $this->newTargetAudienceDescription = '';
    unset($this->targetAudiences);

    $this->modal('create-target-audience')->close();
}
```

**Step 5: Update generate() validation**

Replace line 219:

```php
'targetAudience' => ['required', 'string', 'max:255'],
```

With:

```php
'targetAudienceId' => ['required', 'integer', 'exists:target_audiences,id'],
```

**Step 6: Update generate() script create**

Replace line 230:

```php
'target_audience' => $validated['targetAudience'],
```

With:

```php
'target_audience_id' => $validated['targetAudienceId'],
```

**Step 7: Run Pint**

Run: `vendor/bin/pint --dirty --format agent`

**Step 8: Commit**

```bash
git add app/Livewire/Scripts/Create.php
git commit -m "feat: add target audience select with inline create to script creation"
```

---

### Task 12: Update create.blade.php View

**Files:**
- Modify: `resources/views/livewire/scripts/create.blade.php`

**Step 1: Replace the targetAudience input with a new Section 3**

Remove the `<flux:input wire:model="targetAudience" ...>` block (lines 84-90) from Section 2.

Add a new Section 3 card after Section 2's closing `</flux:card>` (after line 92). Insert before the current Section 3 (Kundenbedenken):

```blade
{{-- Section 3: Target Audience --}}
<flux:card class="space-y-1">
    <div class="flex items-center gap-3">
        <span class="flex size-7 shrink-0 items-center justify-center rounded-lg bg-zinc-900 text-xs font-bold text-white dark:bg-zinc-100 dark:text-zinc-900">3</span>
        <flux:heading size="lg">{{ __('Zielgruppe / Persona') }}</flux:heading>
    </div>
    <flux:text class="mb-4 pl-10">{{ __('Wer genau ist der Gespraechspartner? Je schaerfer das Bild vom Gegenueber, desto besser trifft die Wirklichkeit den Nerv.') }}</flux:text>

    <div class="pl-10">
        <flux:select
            wire:model="targetAudienceId"
            variant="listbox"
            :label="__('Zielgruppe')"
            :placeholder="__('Zielgruppe waehlen...')"
            required
        >
            @foreach($this->targetAudiences as $ta)
                <flux:select.option :value="$ta->id">{{ $ta->name }}</flux:select.option>
            @endforeach
            <flux:select.option.create modal="create-target-audience">{{ __('Neue Zielgruppe erstellen') }}</flux:select.option.create>
        </flux:select>
    </div>
</flux:card>
```

**Step 2: Renumber existing sections**

Update the section numbers in the blade template:
- Current Section 3 (Kundenbedenken) → Section 4
- Current Section 4 (Anzahl Wirklichkeiten) → Section 5
- Current Section 5 (Ausfuehrlichkeit) → Section 6

Change the number badges: `3` → `4`, `4` → `5`, `5` → `6`.

**Step 3: Add the create-target-audience modal**

Add after the `create-product` modal (after line 215), before `</div>`:

```blade
<flux:modal name="create-target-audience" class="md:w-96">
    <form wire:submit="createTargetAudience" class="space-y-6">
        <div>
            <flux:heading size="lg">{{ __('Neue Zielgruppe erstellen') }}</flux:heading>
            <flux:text class="mt-2">{{ __('Beschreiben Sie die Persona Ihres Gespraechspartners.') }}</flux:text>
        </div>
        <flux:input wire:model="newTargetAudienceName" :label="__('Name')" :placeholder="__('z.B. Geschaeftsfuehrer KMU')" required />
        <flux:radio.group wire:model="newTargetAudienceRole" :label="__('Rolle')" variant="segmented">
            @foreach(\App\Enums\TargetAudienceRole::cases() as $role)
                <flux:radio :value="$role->value" :label="$role->label()" />
            @endforeach
        </flux:radio.group>
        <flux:select wire:model="newTargetAudienceAgeGroup" :label="__('Altersgruppe')">
            @foreach(\App\Enums\AgeGroup::cases() as $ageGroup)
                <flux:select.option :value="$ageGroup->value">{{ $ageGroup->label() }}</flux:select.option>
            @endforeach
        </flux:select>
        <flux:textarea wire:model="newTargetAudienceDescription" :label="__('Beschreibung (optional)')" :placeholder="__('z.B. Konservativer Entscheider, skeptisch gegenueber Neuem...')" rows="3" />
        <div class="flex">
            <flux:spacer />
            <flux:button type="submit" variant="primary">{{ __('Erstellen') }}</flux:button>
        </div>
    </form>
</flux:modal>
```

**Step 4: Commit**

```bash
git add resources/views/livewire/scripts/create.blade.php
git commit -m "feat: add target audience section and inline create modal to create view"
```

---

### Task 13: Update Existing Tests

**Files:**
- Modify: `tests/Feature/Scripts/CreateScriptTest.php:30,55,77,90`
- Modify: `tests/Feature/Ai/StageAgentTest.php:14`

**Step 1: Update CreateScriptTest**

In `tests/Feature/Scripts/CreateScriptTest.php`:

Add import at top:

```php
use App\Models\TargetAudience;
```

In `beforeEach` (after line 18), add:

```php
$this->targetAudience = TargetAudience::factory()->create(['name' => 'Privatperson', 'user_id' => null]);
```

In `'wizard creates script with repeater concerns and dispatches job'` (line 30):
- Replace `->set('targetAudience', 'Privatpersonen 30-50')` with `->set('targetAudienceId', $this->targetAudience->id)`
- In the assertion, replace any `target_audience` assertion with `->and($script->target_audience_id)->toBe($this->targetAudience->id)`

In `'wizard validates required fields'` (line 55):
- Replace `'targetAudience'` with `'targetAudienceId'` in `assertHasErrors`

In `'wizard validates customer concerns must have at least one entry'` (line 77):
- Replace `->set('targetAudience', 'Test')` with `->set('targetAudienceId', $this->targetAudience->id)`

In `'wizard filters empty concern entries'` (line 90):
- Replace `->set('targetAudience', 'Test')` with `->set('targetAudienceId', $this->targetAudience->id)`

**Step 2: Update StageAgentTest**

In `tests/Feature/Ai/StageAgentTest.php`:

Add import:

```php
use App\Models\TargetAudience;
```

In the first test (line 14), replace:

```php
'target_audience' => 'Privatpersonen ab 30',
```

With:

```php
'target_audience_id' => TargetAudience::factory()->create(['name' => 'Privatpersonen ab 30'])->id,
```

Update the assertion (line 52) — `'Privatpersonen ab 30'` will still match since that's the name.

**Step 3: Run tests**

Run: `php artisan test --compact --filter="CreateScriptTest|StageAgentTest"`
Expected: All tests PASS.

**Step 4: Run Pint**

Run: `vendor/bin/pint --dirty --format agent`

**Step 5: Commit**

```bash
git add tests/Feature/Scripts/CreateScriptTest.php tests/Feature/Ai/StageAgentTest.php
git commit -m "test: update existing tests for target_audience_id"
```

---

### Task 14: Write Inline TargetAudience Create Tests

**Files:**
- Create: `tests/Feature/Scripts/InlineTargetAudienceCreateTest.php`

**Step 1: Generate test**

Run: `php artisan make:test Scripts/InlineTargetAudienceCreateTest --pest --no-interaction`

**Step 2: Write test code**

```php
<?php

use App\Models\TargetAudience;
use App\Models\User;
use Livewire\Livewire;

beforeEach(function () {
    $this->user = User::factory()->create();
    $this->actingAs($this->user);
});

test('user can create a target audience inline', function () {
    Livewire::test(\App\Livewire\Scripts\Create::class)
        ->set('newTargetAudienceName', 'Meine Zielgruppe')
        ->set('newTargetAudienceRole', 'entscheider')
        ->set('newTargetAudienceAgeGroup', '30-39')
        ->call('createTargetAudience')
        ->assertHasNoErrors();

    expect(TargetAudience::where('name', 'Meine Zielgruppe')->where('user_id', $this->user->id)->exists())->toBeTrue();
});

test('inline create sets targetAudienceId to new target audience', function () {
    Livewire::test(\App\Livewire\Scripts\Create::class)
        ->set('newTargetAudienceName', 'Neue Zielgruppe')
        ->set('newTargetAudienceRole', 'beeinflusser')
        ->set('newTargetAudienceAgeGroup', '40-49')
        ->call('createTargetAudience')
        ->assertSet('targetAudienceId', TargetAudience::where('name', 'Neue Zielgruppe')->first()->id)
        ->assertSet('newTargetAudienceName', '')
        ->assertSet('newTargetAudienceRole', 'entscheider')
        ->assertSet('newTargetAudienceAgeGroup', '30-39')
        ->assertSet('newTargetAudienceDescription', '');
});

test('inline create reuses existing user target audience', function () {
    $existing = TargetAudience::factory()->forUser($this->user)->create(['name' => 'Geschaeftsfuehrer']);

    Livewire::test(\App\Livewire\Scripts\Create::class)
        ->set('newTargetAudienceName', 'Geschaeftsfuehrer')
        ->call('createTargetAudience')
        ->assertSet('targetAudienceId', $existing->id);

    expect(TargetAudience::where('name', 'Geschaeftsfuehrer')->where('user_id', $this->user->id)->count())->toBe(1);
});

test('inline create saves role and age group', function () {
    Livewire::test(\App\Livewire\Scripts\Create::class)
        ->set('newTargetAudienceName', 'Test Persona')
        ->set('newTargetAudienceRole', 'nutzer')
        ->set('newTargetAudienceAgeGroup', '50-59')
        ->set('newTargetAudienceDescription', 'Eine Beschreibung')
        ->call('createTargetAudience')
        ->assertHasNoErrors();

    $ta = TargetAudience::where('name', 'Test Persona')->first();
    expect($ta->role->value)->toBe('nutzer')
        ->and($ta->age_group->value)->toBe('50-59')
        ->and($ta->description)->toBe('Eine Beschreibung');
});

test('targetAudiences computed shows global and user-owned target audiences', function () {
    $global = TargetAudience::factory()->create(['name' => 'Global', 'user_id' => null]);
    $own = TargetAudience::factory()->forUser($this->user)->create(['name' => 'Eigene']);
    $other = TargetAudience::factory()->forUser(User::factory()->create())->create(['name' => 'Andere']);

    $component = Livewire::test(\App\Livewire\Scripts\Create::class);

    $audiences = $component->instance()->targetAudiences;
    $names = collect($audiences)->pluck('name')->all();

    expect($names)
        ->toContain('Global')
        ->toContain('Eigene')
        ->not->toContain('Andere');
});

test('inline create validates name is required', function () {
    Livewire::test(\App\Livewire\Scripts\Create::class)
        ->set('newTargetAudienceName', '')
        ->call('createTargetAudience')
        ->assertHasErrors(['newTargetAudienceName']);
});
```

**Step 3: Run tests**

Run: `php artisan test --compact --filter=InlineTargetAudienceCreateTest`
Expected: All 6 tests PASS.

**Step 4: Commit**

```bash
git add tests/Feature/Scripts/InlineTargetAudienceCreateTest.php
git commit -m "test: add inline target audience create tests"
```

---

### Task 15: Ensure Eager Loading and Run Full Suite

**Files:**
- Check/Modify: Livewire show/index components — add `targetAudience` to eager loads where `industry` and `product` are loaded

**Step 1: Search for eager loads**

Search for `->load(` or `with(` involving `'industry'` in Script-related Livewire components and add `'targetAudience'` alongside `'industry'` and `'product'`.

**Step 2: Run full test suite**

Run: `php artisan test --compact`
Expected: ALL tests PASS.

**Step 3: Run Pint**

Run: `vendor/bin/pint --dirty --format agent`

**Step 4: Final commit**

```bash
git add -A
git commit -m "feat: complete Target Audience CRUD with inline create"
```
