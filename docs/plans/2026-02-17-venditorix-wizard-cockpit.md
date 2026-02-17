# Venditorix Wizard & Cockpit Implementation Plan

> **For Claude:** REQUIRED SUB-SKILL: Use superpowers:executing-plans to implement this plan task-by-task.

**Goal:** Build a script generation wizard that creates a sales script (Stage 1 only) via AI, a card-based cockpit to view it, and a block builder to edit individual building blocks.

**Architecture:** Monolithic Laravel 12 + Livewire 4 + Flux UI Free. Three new Eloquent models (Script, ScriptStage, StageBlock) with a multi-provider AI service layer. Queued job for async AI generation with Livewire polling for status updates.

**Tech Stack:** Laravel 12, Livewire 4, Flux UI Free, Pest 4, SQLite

**Design Doc:** `docs/plans/2026-02-17-venditorix-wizard-cockpit-design.md`

**Sales Technique Docs:** `docs/venditorix-nk-pos-stufe-01-aufwaermphase.md` (Stage 1 reference for prompts and block structure)

---

## Task 1: Enums for Script and Stage Status

**Files:**
- Create: `app/Enums/ScriptStatus.php`
- Create: `app/Enums/StageStatus.php`
- Test: `tests/Unit/Enums/ScriptStatusTest.php`
- Test: `tests/Unit/Enums/StageStatusTest.php`

**Step 1: Create ScriptStatus enum**

```php
// app/Enums/ScriptStatus.php
<?php

namespace App\Enums;

enum ScriptStatus: string
{
    case Draft = 'draft';
    case Generating = 'generating';
    case Complete = 'complete';
    case Error = 'error';

    public function label(): string
    {
        return match ($this) {
            self::Draft => 'Entwurf',
            self::Generating => 'Wird generiert',
            self::Complete => 'Fertig',
            self::Error => 'Fehler',
        };
    }
}
```

**Step 2: Create StageStatus enum**

```php
// app/Enums/StageStatus.php
<?php

namespace App\Enums;

enum StageStatus: string
{
    case Pending = 'pending';
    case Generating = 'generating';
    case Generated = 'generated';
    case Edited = 'edited';

    public function label(): string
    {
        return match ($this) {
            self::Pending => 'Ausstehend',
            self::Generating => 'Wird generiert',
            self::Generated => 'Generiert',
            self::Edited => 'Bearbeitet',
        };
    }

    public function color(): string
    {
        return match ($this) {
            self::Pending => 'zinc',
            self::Generating => 'amber',
            self::Generated => 'green',
            self::Edited => 'blue',
        };
    }
}
```

**Step 3: Write unit tests**

```php
// tests/Unit/Enums/ScriptStatusTest.php
test('script status has correct values', function () {
    expect(ScriptStatus::cases())->toHaveCount(4);
    expect(ScriptStatus::Draft->value)->toBe('draft');
    expect(ScriptStatus::Generating->label())->toBe('Wird generiert');
});

// tests/Unit/Enums/StageStatusTest.php
test('stage status has correct values', function () {
    expect(StageStatus::cases())->toHaveCount(4);
    expect(StageStatus::Generated->color())->toBe('green');
});
```

**Step 4: Run tests**

Run: `php artisan test --compact --filter=StatusTest`
Expected: PASS

**Step 5: Commit**

```
feat: add ScriptStatus and StageStatus enums
```

---

## Task 2: Script Model, Migration, and Factory

**Files:**
- Create: migration via `php artisan make:model Script -mf`
- Create: `app/Models/Script.php` (generated, then modify)
- Create: `database/factories/ScriptFactory.php` (generated, then modify)
- Modify: `app/Models/User.php` (add `scripts()` relationship)
- Test: `tests/Feature/Models/ScriptTest.php`

**Step 1: Generate model with migration and factory**

Run: `php artisan make:model Script -mf --no-interaction`

**Step 2: Write the migration**

Edit the generated migration file to:

```php
Schema::create('scripts', function (Blueprint $table) {
    $table->id();
    $table->foreignId('user_id')->constrained()->cascadeOnDelete();
    $table->string('name');
    $table->string('speech_type')->default('nk-pos');
    $table->string('industry');
    $table->string('product');
    $table->string('target_audience');
    $table->json('customer_concerns');
    $table->string('status')->default('draft');
    $table->string('ai_provider')->default('claude');
    $table->timestamps();
});
```

**Step 3: Write the Script model**

```php
// app/Models/Script.php
<?php

namespace App\Models;

use App\Enums\ScriptStatus;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Script extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'name',
        'speech_type',
        'industry',
        'product',
        'target_audience',
        'customer_concerns',
        'status',
        'ai_provider',
    ];

    protected function casts(): array
    {
        return [
            'customer_concerns' => 'array',
            'status' => ScriptStatus::class,
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function stages(): HasMany
    {
        return $this->hasMany(ScriptStage::class)->orderBy('stage_number');
    }
}
```

**Step 4: Write the ScriptFactory**

```php
// database/factories/ScriptFactory.php
public function definition(): array
{
    return [
        'user_id' => User::factory(),
        'name' => fake()->sentence(3),
        'speech_type' => 'nk-pos',
        'industry' => fake()->randomElement(['Versicherung', 'Immobilien', 'Automotive', 'IT/Software', 'Handwerk']),
        'product' => fake()->word(),
        'target_audience' => fake()->sentence(2),
        'customer_concerns' => [fake()->sentence(), fake()->sentence()],
        'status' => ScriptStatus::Draft,
        'ai_provider' => 'claude',
    ];
}

public function generating(): static
{
    return $this->state(fn () => ['status' => ScriptStatus::Generating]);
}

public function complete(): static
{
    return $this->state(fn () => ['status' => ScriptStatus::Complete]);
}
```

**Step 5: Add `scripts()` relationship to User model**

In `app/Models/User.php`, add:

```php
public function scripts(): HasMany
{
    return $this->hasMany(Script::class);
}
```

Import: `use Illuminate\Database\Eloquent\Relations\HasMany;`

**Step 6: Write failing tests**

```php
// tests/Feature/Models/ScriptTest.php
<?php

use App\Enums\ScriptStatus;
use App\Models\Script;
use App\Models\User;

test('script belongs to a user', function () {
    $script = Script::factory()->create();

    expect($script->user)->toBeInstanceOf(User::class);
});

test('script casts status to enum', function () {
    $script = Script::factory()->create();

    expect($script->status)->toBeInstanceOf(ScriptStatus::class);
});

test('script casts customer concerns to array', function () {
    $script = Script::factory()->create([
        'customer_concerns' => ['Zu teuer', 'Nur Provision'],
    ]);
    $script->refresh();

    expect($script->customer_concerns)->toBeArray()->toHaveCount(2);
});

test('user has many scripts', function () {
    $user = User::factory()->create();
    Script::factory()->count(3)->create(['user_id' => $user->id]);

    expect($user->scripts)->toHaveCount(3);
});
```

**Step 7: Run migration and tests**

Run: `php artisan migrate`
Run: `php artisan test --compact --filter=ScriptTest`
Expected: PASS

**Step 8: Commit**

```
feat: add Script model with migration, factory, and relationships
```

---

## Task 3: ScriptStage Model, Migration, and Factory

**Files:**
- Create: migration via `php artisan make:model ScriptStage -mf`
- Create: `app/Models/ScriptStage.php`
- Create: `database/factories/ScriptStageFactory.php`
- Modify: `app/Models/Script.php` (stages relationship already added in Task 2)
- Test: `tests/Feature/Models/ScriptStageTest.php`

**Step 1: Generate model**

Run: `php artisan make:model ScriptStage -mf --no-interaction`

**Step 2: Write migration**

```php
Schema::create('script_stages', function (Blueprint $table) {
    $table->id();
    $table->foreignId('script_id')->constrained()->cascadeOnDelete();
    $table->unsignedTinyInteger('stage_number');
    $table->string('name');
    $table->text('generated_text')->nullable();
    $table->string('status')->default('pending');
    $table->timestamps();
});
```

**Step 3: Write the ScriptStage model**

```php
// app/Models/ScriptStage.php
<?php

namespace App\Models;

use App\Enums\StageStatus;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ScriptStage extends Model
{
    use HasFactory;

    protected $fillable = [
        'script_id',
        'stage_number',
        'name',
        'generated_text',
        'status',
    ];

    protected function casts(): array
    {
        return [
            'status' => StageStatus::class,
        ];
    }

    public function script(): BelongsTo
    {
        return $this->belongsTo(Script::class);
    }

    public function blocks(): HasMany
    {
        return $this->hasMany(StageBlock::class)->orderBy('sort_order');
    }
}
```

**Step 4: Write ScriptStageFactory**

```php
// database/factories/ScriptStageFactory.php
public function definition(): array
{
    return [
        'script_id' => Script::factory(),
        'stage_number' => 1,
        'name' => 'Aufwärmphase und Vertrauensaufbau',
        'generated_text' => null,
        'status' => StageStatus::Pending,
    ];
}

public function generated(): static
{
    return $this->state(fn () => [
        'status' => StageStatus::Generated,
        'generated_text' => fake()->paragraph(3),
    ]);
}
```

**Step 5: Write tests**

```php
// tests/Feature/Models/ScriptStageTest.php
<?php

use App\Enums\StageStatus;
use App\Models\Script;
use App\Models\ScriptStage;

test('script stage belongs to a script', function () {
    $stage = ScriptStage::factory()->create();

    expect($stage->script)->toBeInstanceOf(Script::class);
});

test('script stage casts status to enum', function () {
    $stage = ScriptStage::factory()->create();

    expect($stage->status)->toBeInstanceOf(StageStatus::class);
});

test('script has ordered stages', function () {
    $script = Script::factory()->create();
    ScriptStage::factory()->create(['script_id' => $script->id, 'stage_number' => 3]);
    ScriptStage::factory()->create(['script_id' => $script->id, 'stage_number' => 1]);

    expect($script->stages->first()->stage_number)->toBe(1);
});
```

**Step 6: Run migration and tests**

Run: `php artisan migrate`
Run: `php artisan test --compact --filter=ScriptStageTest`
Expected: PASS

**Step 7: Commit**

```
feat: add ScriptStage model with migration, factory, and relationships
```

---

## Task 4: StageBlock Model, Migration, and Factory

**Files:**
- Create: migration via `php artisan make:model StageBlock -mf`
- Create: `app/Models/StageBlock.php`
- Create: `database/factories/StageBlockFactory.php`
- Test: `tests/Feature/Models/StageBlockTest.php`

**Step 1: Generate model**

Run: `php artisan make:model StageBlock -mf --no-interaction`

**Step 2: Write migration**

```php
Schema::create('stage_blocks', function (Blueprint $table) {
    $table->id();
    $table->foreignId('script_stage_id')->constrained()->cascadeOnDelete();
    $table->string('block_type');
    $table->string('label');
    $table->text('content');
    $table->unsignedSmallInteger('sort_order')->default(0);
    $table->boolean('is_user_edited')->default(false);
    $table->timestamps();
});
```

**Step 3: Write the StageBlock model**

```php
// app/Models/StageBlock.php
<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class StageBlock extends Model
{
    use HasFactory;

    protected $fillable = [
        'script_stage_id',
        'block_type',
        'label',
        'content',
        'sort_order',
        'is_user_edited',
    ];

    protected function casts(): array
    {
        return [
            'is_user_edited' => 'boolean',
        ];
    }

    public function stage(): BelongsTo
    {
        return $this->belongsTo(ScriptStage::class, 'script_stage_id');
    }
}
```

**Step 4: Write StageBlockFactory**

```php
// database/factories/StageBlockFactory.php
public function definition(): array
{
    return [
        'script_stage_id' => ScriptStage::factory(),
        'block_type' => 'A',
        'label' => 'Startsequenz',
        'content' => fake()->sentence(),
        'sort_order' => 0,
        'is_user_edited' => false,
    ];
}

public function userEdited(): static
{
    return $this->state(fn () => ['is_user_edited' => true]);
}
```

**Step 5: Write tests**

```php
// tests/Feature/Models/StageBlockTest.php
<?php

use App\Models\ScriptStage;
use App\Models\StageBlock;

test('stage block belongs to a script stage', function () {
    $block = StageBlock::factory()->create();

    expect($block->stage)->toBeInstanceOf(ScriptStage::class);
});

test('stage block casts is_user_edited to boolean', function () {
    $block = StageBlock::factory()->create(['is_user_edited' => true]);

    expect($block->is_user_edited)->toBeTrue();
});

test('script stage has ordered blocks', function () {
    $stage = ScriptStage::factory()->create();
    StageBlock::factory()->create(['script_stage_id' => $stage->id, 'sort_order' => 2, 'block_type' => 'B']);
    StageBlock::factory()->create(['script_stage_id' => $stage->id, 'sort_order' => 0, 'block_type' => 'A']);

    expect($stage->blocks->first()->block_type)->toBe('A');
});
```

**Step 6: Run migration and tests**

Run: `php artisan migrate`
Run: `php artisan test --compact --filter=StageBlockTest`
Expected: PASS

**Step 7: Commit**

```
feat: add StageBlock model with migration, factory, and relationships
```

---

## Task 5: AI Provider Interface and Manager

**Files:**
- Create: `app/Contracts/AiProvider.php`
- Create: `app/Services/Ai/AiProviderManager.php`
- Create: `app/Services/Ai/FakeProvider.php` (for testing)
- Create: `app/Providers/AiServiceProvider.php`
- Modify: `bootstrap/providers.php` (register provider)
- Modify: `.env.example` (add AI config keys)
- Create: `config/ai.php`
- Test: `tests/Unit/Services/Ai/AiProviderManagerTest.php`

**Step 1: Create the AiProvider interface**

```php
// app/Contracts/AiProvider.php
<?php

namespace App\Contracts;

use App\Models\Script;
use App\Models\StageBlock;

interface AiProvider
{
    /**
     * Generate all blocks for a given script stage.
     *
     * @return array<int, array{block_type: string, label: string, content: string, sort_order: int}>
     */
    public function generateStage(Script $script, int $stageNumber): array;

    /**
     * Regenerate a single block's content.
     */
    public function regenerateBlock(StageBlock $block): string;
}
```

**Step 2: Create the config file**

```php
// config/ai.php
<?php

return [
    'default' => env('AI_PROVIDER', 'claude'),

    'providers' => [
        'claude' => [
            'api_key' => env('ANTHROPIC_API_KEY'),
            'model' => env('ANTHROPIC_MODEL', 'claude-sonnet-4-5-20250929'),
        ],
        'openai' => [
            'api_key' => env('OPENAI_API_KEY'),
            'model' => env('OPENAI_MODEL', 'gpt-4o'),
        ],
    ],
];
```

**Step 3: Create the FakeProvider (for testing)**

```php
// app/Services/Ai/FakeProvider.php
<?php

namespace App\Services\Ai;

use App\Contracts\AiProvider;
use App\Models\Script;
use App\Models\StageBlock;

class FakeProvider implements AiProvider
{
    public function generateStage(Script $script, int $stageNumber): array
    {
        return [
            ['block_type' => 'A', 'label' => 'Startsequenz', 'content' => 'Vermutlich', 'sort_order' => 0],
            ['block_type' => 'B', 'label' => 'Wahrnehmung', 'content' => 'haben Sie auch schon die Erfahrung gemacht', 'sort_order' => 1],
            ['block_type' => 'C', 'label' => 'Volksglaubenssatz', 'content' => 'dass '.$script->industry.'-Anbieter oft nur an den Abschluss denken', 'sort_order' => 2],
            ['block_type' => 'D', 'label' => 'Bestätigungstag', 'content' => 'oder?', 'sort_order' => 3],
        ];
    }

    public function regenerateBlock(StageBlock $block): string
    {
        return 'Regenerated: '.$block->content;
    }
}
```

**Step 4: Create the AiProviderManager**

```php
// app/Services/Ai/AiProviderManager.php
<?php

namespace App\Services\Ai;

use App\Contracts\AiProvider;
use InvalidArgumentException;

class AiProviderManager
{
    /** @var array<string, class-string<AiProvider>> */
    protected array $providers = [
        'fake' => FakeProvider::class,
    ];

    public function resolve(?string $provider = null): AiProvider
    {
        $provider ??= config('ai.default');

        if (! isset($this->providers[$provider])) {
            throw new InvalidArgumentException("AI provider [{$provider}] is not supported.");
        }

        return app($this->providers[$provider]);
    }

    public function register(string $name, string $class): void
    {
        $this->providers[$name] = $class;
    }
}
```

**Step 5: Create the AiServiceProvider**

```php
// app/Providers/AiServiceProvider.php
<?php

namespace App\Providers;

use App\Contracts\AiProvider;
use App\Services\Ai\AiProviderManager;
use Illuminate\Support\ServiceProvider;

class AiServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(AiProviderManager::class);

        $this->app->bind(AiProvider::class, function ($app) {
            return $app->make(AiProviderManager::class)->resolve();
        });
    }
}
```

**Step 6: Register the provider in `bootstrap/providers.php`**

Add `App\Providers\AiServiceProvider::class` to the array.

**Step 7: Add env vars to `.env.example`**

```
AI_PROVIDER=fake
ANTHROPIC_API_KEY=
ANTHROPIC_MODEL=claude-sonnet-4-5-20250929
OPENAI_API_KEY=
OPENAI_MODEL=gpt-4o
```

Also add `AI_PROVIDER=fake` to `.env` so tests and local dev use the FakeProvider.

**Step 8: Write tests**

```php
// tests/Unit/Services/Ai/AiProviderManagerTest.php
<?php

use App\Contracts\AiProvider;
use App\Services\Ai\AiProviderManager;
use App\Services\Ai\FakeProvider;

test('manager resolves fake provider', function () {
    $manager = app(AiProviderManager::class);

    $provider = $manager->resolve('fake');

    expect($provider)->toBeInstanceOf(FakeProvider::class);
});

test('manager throws on unknown provider', function () {
    $manager = app(AiProviderManager::class);

    $manager->resolve('nonexistent');
})->throws(InvalidArgumentException::class);

test('ai provider interface resolves from container', function () {
    config(['ai.default' => 'fake']);

    $provider = app(AiProvider::class);

    expect($provider)->toBeInstanceOf(FakeProvider::class);
});
```

**Step 9: Run tests**

Run: `php artisan test --compact --filter=AiProviderManagerTest`
Expected: PASS

**Step 10: Commit**

```
feat: add AI provider interface, manager, and FakeProvider for testing
```

---

## Task 6: GenerateScriptStage Job

**Files:**
- Create: `app/Jobs/GenerateScriptStage.php`
- Test: `tests/Feature/Jobs/GenerateScriptStageTest.php`

**Step 1: Create the job**

Run: `php artisan make:job GenerateScriptStage --no-interaction`

**Step 2: Write the job**

```php
// app/Jobs/GenerateScriptStage.php
<?php

namespace App\Jobs;

use App\Enums\ScriptStatus;
use App\Enums\StageStatus;
use App\Models\ScriptStage;
use App\Services\Ai\AiProviderManager;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Log;

class GenerateScriptStage implements ShouldQueue
{
    use Queueable;

    public function __construct(
        public ScriptStage $stage,
    ) {}

    public function handle(AiProviderManager $manager): void
    {
        $script = $this->stage->script;
        $provider = $manager->resolve($script->ai_provider);

        $this->stage->update(['status' => StageStatus::Generating]);

        try {
            $blocks = $provider->generateStage($script, $this->stage->stage_number);

            foreach ($blocks as $blockData) {
                $this->stage->blocks()->create($blockData);
            }

            $generatedText = $this->stage->blocks()
                ->orderBy('sort_order')
                ->pluck('content')
                ->implode(' ');

            $this->stage->update([
                'status' => StageStatus::Generated,
                'generated_text' => $generatedText,
            ]);

            $script->update(['status' => ScriptStatus::Complete]);
        } catch (\Throwable $e) {
            Log::error('Stage generation failed', [
                'stage_id' => $this->stage->id,
                'error' => $e->getMessage(),
            ]);

            $this->stage->update(['status' => StageStatus::Pending]);
            $script->update(['status' => ScriptStatus::Error]);

            throw $e;
        }
    }
}
```

**Step 3: Write tests**

```php
// tests/Feature/Jobs/GenerateScriptStageTest.php
<?php

use App\Enums\ScriptStatus;
use App\Enums\StageStatus;
use App\Jobs\GenerateScriptStage;
use App\Models\Script;
use App\Models\ScriptStage;

beforeEach(function () {
    config(['ai.default' => 'fake']);
});

test('job generates blocks for a script stage', function () {
    $script = Script::factory()->create(['ai_provider' => 'fake']);
    $stage = ScriptStage::factory()->create(['script_id' => $script->id]);

    GenerateScriptStage::dispatchSync($stage);

    $stage->refresh();
    $script->refresh();

    expect($stage->blocks)->toHaveCount(4);
    expect($stage->status)->toBe(StageStatus::Generated);
    expect($stage->generated_text)->not->toBeNull();
    expect($script->status)->toBe(ScriptStatus::Complete);
});

test('job sets error status on failure', function () {
    $script = Script::factory()->create(['ai_provider' => 'nonexistent']);
    $stage = ScriptStage::factory()->create(['script_id' => $script->id]);

    try {
        GenerateScriptStage::dispatchSync($stage);
    } catch (\Throwable) {
        // Expected
    }

    $script->refresh();
    expect($script->status)->toBe(ScriptStatus::Error);
});
```

**Step 4: Run tests**

Run: `php artisan test --compact --filter=GenerateScriptStageTest`
Expected: PASS

**Step 5: Commit**

```
feat: add GenerateScriptStage queued job with AI provider integration
```

---

## Task 7: Routes and Sidebar Navigation

**Files:**
- Create: `routes/scripts.php`
- Modify: `routes/web.php` (require scripts.php)
- Modify: `resources/views/layouts/app/sidebar.blade.php` (add "Meine Scripts" link)
- Test: `tests/Feature/Scripts/RoutesTest.php`

**Step 1: Create routes file**

```php
// routes/scripts.php
<?php

use App\Livewire\Scripts\Create;
use App\Livewire\Scripts\Index;
use App\Livewire\Scripts\Show;
use App\Livewire\Scripts\StageEditor;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth', 'verified'])->group(function () {
    Route::livewire('scripts', Index::class)->name('scripts.index');
    Route::livewire('scripts/create', Create::class)->name('scripts.create');
    Route::livewire('scripts/{script}', Show::class)->name('scripts.show');
    Route::livewire('scripts/{script}/stages/{stage}', StageEditor::class)->name('scripts.stages.edit');
});
```

**Step 2: Require in web.php**

Add at the end of `routes/web.php`:
```php
require __DIR__.'/scripts.php';
```

**Step 3: Add sidebar navigation**

In `resources/views/layouts/app/sidebar.blade.php`, inside the Platform sidebar group, after the Dashboard item, add:

```blade
<flux:sidebar.item icon="document-text" :href="route('scripts.index')" :current="request()->routeIs('scripts.*')" wire:navigate>
    {{ __('Meine Scripts') }}
</flux:sidebar.item>
```

**Step 4: Create placeholder Livewire components** (so routes work for testing)

We need minimal stubs for all 4 components. Use `php artisan make:livewire` to create them:

Run: `php artisan make:livewire Scripts/Index --no-interaction`
Run: `php artisan make:livewire Scripts/Create --no-interaction`
Run: `php artisan make:livewire Scripts/Show --no-interaction`
Run: `php artisan make:livewire Scripts/StageEditor --no-interaction`

**Step 5: Write route tests**

```php
// tests/Feature/Scripts/RoutesTest.php
<?php

use App\Models\User;

test('guests cannot access script routes', function () {
    $this->get(route('scripts.index'))->assertRedirect(route('login'));
    $this->get(route('scripts.create'))->assertRedirect(route('login'));
});

test('authenticated users can access scripts index', function () {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->get(route('scripts.index'))
        ->assertOk();
});

test('authenticated users can access scripts create', function () {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->get(route('scripts.create'))
        ->assertOk();
});
```

**Step 6: Run tests**

Run: `php artisan test --compact --filter=RoutesTest`
Expected: PASS

**Step 7: Commit**

```
feat: add script routes and sidebar navigation
```

---

## Task 8: Script Create Wizard (Livewire Component)

**Files:**
- Modify: `app/Livewire/Scripts/Create.php`
- Modify: `resources/views/livewire/scripts/create.blade.php`
- Create: `app/Http/Requests/StoreScriptRequest.php` (validation rules reference)
- Test: `tests/Feature/Scripts/CreateScriptTest.php`

**Step 1: Write the failing test**

```php
// tests/Feature/Scripts/CreateScriptTest.php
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

test('wizard creates script and dispatches generation job', function () {
    Livewire::test(\App\Livewire\Scripts\Create::class)
        ->set('name', 'Mein Test-Script')
        ->set('industry', 'Versicherung')
        ->set('product', 'Lebensversicherung')
        ->set('targetAudience', 'Privatpersonen 30-50')
        ->set('customerConcerns', "Zu teuer\nNur Provision")
        ->call('generate')
        ->assertRedirect();

    $script = Script::first();
    expect($script)->not->toBeNull();
    expect($script->name)->toBe('Mein Test-Script');
    expect($script->industry)->toBe('Versicherung');
    expect($script->status)->toBe(ScriptStatus::Generating);
    expect($script->stages)->toHaveCount(1);

    Queue::assertPushed(GenerateScriptStage::class);
});

test('wizard validates required fields', function () {
    Livewire::test(\App\Livewire\Scripts\Create::class)
        ->set('name', '')
        ->set('industry', '')
        ->call('generate')
        ->assertHasErrors(['name', 'industry', 'product', 'targetAudience', 'customerConcerns']);
});
```

**Step 2: Write the Livewire component**

```php
// app/Livewire/Scripts/Create.php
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

    public string $customerConcerns = '';

    public function generate(): void
    {
        $validated = $this->validate([
            'name' => ['required', 'string', 'max:255'],
            'industry' => ['required', 'string', 'max:255'],
            'product' => ['required', 'string', 'max:255'],
            'targetAudience' => ['required', 'string', 'max:255'],
            'customerConcerns' => ['required', 'string'],
        ]);

        $concerns = array_filter(
            array_map('trim', explode("\n", $validated['customerConcerns']))
        );

        $script = Auth::user()->scripts()->create([
            'name' => $validated['name'],
            'industry' => $validated['industry'],
            'product' => $validated['product'],
            'target_audience' => $validated['targetAudience'],
            'customer_concerns' => array_values($concerns),
            'status' => ScriptStatus::Generating,
            'ai_provider' => config('ai.default'),
        ]);

        $stage = $script->stages()->create([
            'stage_number' => 1,
            'name' => 'Aufwärmphase und Vertrauensaufbau',
            'status' => StageStatus::Generating,
        ]);

        GenerateScriptStage::dispatch($stage);

        $this->redirect(route('scripts.show', $script), navigate: true);
    }
}
```

**Step 3: Write the Blade view**

```blade
{{-- resources/views/livewire/scripts/create.blade.php --}}
<x-layouts::app :title="__('Neues Script erstellen')">
    <div class="mx-auto max-w-2xl">
        <flux:heading size="xl">{{ __('Neues Verkaufsscript erstellen') }}</flux:heading>
        <flux:text class="mt-2">{{ __('Geben Sie die Basisdaten ein. Die KI generiert daraus Ihr personalisiertes Verkaufsscript.') }}</flux:text>

        <form wire:submit="generate" class="mt-8 space-y-6">
            <flux:input
                wire:model="name"
                :label="__('Script-Name')"
                :placeholder="__('z.B. Mein Versicherungs-Script')"
                required
            />

            <flux:input
                wire:model="industry"
                :label="__('Branche')"
                :placeholder="__('z.B. Versicherung, Immobilien, Automotive')"
                required
            />

            <flux:input
                wire:model="product"
                :label="__('Produkt / Dienstleistung')"
                :placeholder="__('z.B. Lebensversicherung, Einbauküchen')"
                required
            />

            <flux:input
                wire:model="targetAudience"
                :label="__('Zielgruppe')"
                :placeholder="__('z.B. Privatpersonen 30-50, KMU-Geschäftsführer')"
                required
            />

            <flux:textarea
                wire:model="customerConcerns"
                :label="__('Kundenbedenken / Vorurteile')"
                :placeholder="__('Ein Bedenken pro Zeile, z.B.:\nVerkäufer wollen nur Provision\nZu teuer\nBrauche ich nicht')"
                rows="5"
                required
            />

            <div class="flex items-center gap-4">
                <flux:button variant="primary" type="submit" wire:loading.attr="disabled">
                    <span wire:loading.remove>{{ __('Script generieren') }}</span>
                    <span wire:loading>{{ __('Wird erstellt...') }}</span>
                </flux:button>

                <flux:button :href="route('scripts.index')" variant="ghost" wire:navigate>
                    {{ __('Abbrechen') }}
                </flux:button>
            </div>
        </form>
    </div>
</x-layouts::app>
```

**Step 4: Run tests**

Run: `php artisan test --compact --filter=CreateScriptTest`
Expected: PASS

**Step 5: Commit**

```
feat: add Script Create wizard with validation and job dispatch
```

---

## Task 9: Scripts Index Page

**Files:**
- Modify: `app/Livewire/Scripts/Index.php`
- Modify: `resources/views/livewire/scripts/index.blade.php`
- Test: `tests/Feature/Scripts/IndexScriptTest.php`

**Step 1: Write the failing test**

```php
// tests/Feature/Scripts/IndexScriptTest.php
<?php

use App\Models\Script;
use App\Models\User;

test('index page renders', function () {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->get(route('scripts.index'))
        ->assertOk();
});

test('index shows user scripts', function () {
    $user = User::factory()->create();
    $script = Script::factory()->create(['user_id' => $user->id, 'name' => 'Mein Script']);

    $this->actingAs($user)
        ->get(route('scripts.index'))
        ->assertSee('Mein Script');
});

test('index does not show other users scripts', function () {
    $user = User::factory()->create();
    $other = User::factory()->create();
    Script::factory()->create(['user_id' => $other->id, 'name' => 'Fremdes Script']);

    $this->actingAs($user)
        ->get(route('scripts.index'))
        ->assertDontSee('Fremdes Script');
});
```

**Step 2: Write the Livewire component**

```php
// app/Livewire/Scripts/Index.php
<?php

namespace App\Livewire\Scripts;

use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Computed;
use Livewire\Component;

class Index extends Component
{
    #[Computed]
    public function scripts()
    {
        return Auth::user()->scripts()->latest()->get();
    }
}
```

**Step 3: Write the Blade view**

```blade
{{-- resources/views/livewire/scripts/index.blade.php --}}
<x-layouts::app :title="__('Meine Scripts')">
    <div class="flex items-center justify-between">
        <div>
            <flux:heading size="xl">{{ __('Meine Scripts') }}</flux:heading>
            <flux:text class="mt-1">{{ __('Ihre personalisierten Verkaufsscripte') }}</flux:text>
        </div>

        <flux:button variant="primary" :href="route('scripts.create')" wire:navigate icon="plus">
            {{ __('Neues Script') }}
        </flux:button>
    </div>

    @if($this->scripts->isEmpty())
        <div class="mt-12 flex flex-col items-center justify-center rounded-xl border border-dashed border-zinc-300 p-12 dark:border-zinc-600">
            <flux:icon.document-text class="size-12 text-zinc-400" />
            <flux:heading size="lg" class="mt-4">{{ __('Noch keine Scripts') }}</flux:heading>
            <flux:text class="mt-2">{{ __('Erstellen Sie Ihr erstes Verkaufsscript mit dem Wizard.') }}</flux:text>
            <flux:button variant="primary" :href="route('scripts.create')" wire:navigate class="mt-6" icon="plus">
                {{ __('Erstes Script erstellen') }}
            </flux:button>
        </div>
    @else
        <div class="mt-6 grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
            @foreach($this->scripts as $script)
                <flux:card :href="route('scripts.show', $script)" wire:navigate wire:key="script-{{ $script->id }}" class="cursor-pointer transition hover:shadow-md">
                    <div class="flex items-start justify-between">
                        <flux:heading size="lg">{{ $script->name }}</flux:heading>
                        <flux:badge :color="match($script->status->value) { 'draft' => 'zinc', 'generating' => 'amber', 'complete' => 'green', 'error' => 'red' }" size="sm">
                            {{ $script->status->label() }}
                        </flux:badge>
                    </div>
                    <flux:text class="mt-2">{{ $script->industry }} &middot; {{ $script->product }}</flux:text>
                    <flux:text class="mt-1 text-xs">{{ $script->created_at->diffForHumans() }}</flux:text>
                </flux:card>
            @endforeach
        </div>
    @endif
</x-layouts::app>
```

**Step 4: Run tests**

Run: `php artisan test --compact --filter=IndexScriptTest`
Expected: PASS

**Step 5: Commit**

```
feat: add Scripts index page with user-scoped listing
```

---

## Task 10: Verkaufscockpit (Scripts Show Page)

**Files:**
- Modify: `app/Livewire/Scripts/Show.php`
- Modify: `resources/views/livewire/scripts/show.blade.php`
- Test: `tests/Feature/Scripts/ShowScriptTest.php`

The cockpit shows 12 cards. Stage 1 is active (clickable), stages 2-12 are locked placeholders.

**Step 1: Write the failing test**

```php
// tests/Feature/Scripts/ShowScriptTest.php
<?php

use App\Enums\ScriptStatus;
use App\Enums\StageStatus;
use App\Models\Script;
use App\Models\ScriptStage;
use App\Models\User;

test('cockpit page renders for script owner', function () {
    $user = User::factory()->create();
    $script = Script::factory()->create(['user_id' => $user->id]);

    $this->actingAs($user)
        ->get(route('scripts.show', $script))
        ->assertOk()
        ->assertSee($script->name);
});

test('cockpit shows stage 1 card', function () {
    $user = User::factory()->create();
    $script = Script::factory()->complete()->create(['user_id' => $user->id]);
    ScriptStage::factory()->generated()->create([
        'script_id' => $script->id,
        'stage_number' => 1,
        'name' => 'Aufwärmphase und Vertrauensaufbau',
    ]);

    $this->actingAs($user)
        ->get(route('scripts.show', $script))
        ->assertSee('Aufwärmphase');
});

test('cockpit denies access to other users', function () {
    $user = User::factory()->create();
    $other = User::factory()->create();
    $script = Script::factory()->create(['user_id' => $other->id]);

    $this->actingAs($user)
        ->get(route('scripts.show', $script))
        ->assertForbidden();
});
```

**Step 2: Write the Livewire component**

```php
// app/Livewire/Scripts/Show.php
<?php

namespace App\Livewire\Scripts;

use App\Models\Script;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Computed;
use Livewire\Component;

class Show extends Component
{
    use AuthorizesRequests;

    public Script $script;

    /** Stage metadata for the 12 cards (name + description) */
    protected static array $stageDefinitions = [
        1 => 'Aufwärmphase und Vertrauensaufbau',
        2 => 'Nutzenvermittlung und Erlaubnis einholen',
        3 => 'Einstieg mit 1. Wertefrage',
        4 => 'Vertiefung mittels weiterer Wertefragen',
        5 => 'Abstrakte Informationsbestandteile hinterfragen',
        6 => 'Bedarfsweckung mit offener Checkliste',
        7 => 'Wiederholung und Zusammenfassung',
        8 => 'Dominante Kaufmotive ermitteln',
        9 => 'Kaufbereitschaftstest und Vorabschluss',
        10 => 'Dominante Kaufmotive bedienen',
        11 => 'Kaufbereitschaftstest mit Erledigungsvermerk',
        12 => 'Verkaufsabschluss',
    ];

    public function mount(Script $script): void
    {
        abort_unless($script->user_id === Auth::id(), 403);
        $this->script = $script->load('stages');
    }

    #[Computed]
    public function stageCards(): array
    {
        $existingStages = $this->script->stages->keyBy('stage_number');

        $cards = [];
        foreach (static::$stageDefinitions as $number => $name) {
            $stage = $existingStages->get($number);
            $cards[] = [
                'number' => $number,
                'name' => $name,
                'stage' => $stage,
                'status' => $stage?->status,
                'preview' => $stage?->generated_text ? mb_substr($stage->generated_text, 0, 80).'...' : null,
                'locked' => $stage === null,
            ];
        }

        return $cards;
    }
}
```

Note: We use a simple `abort_unless` check here. A proper Policy can be added later if needed, but for single-user MVP this is sufficient.

**Step 3: Write the Blade view**

```blade
{{-- resources/views/livewire/scripts/show.blade.php --}}
<x-layouts::app :title="$script->name">
    <div wire:poll.5s>
        {{-- Header --}}
        <div class="flex items-start justify-between">
            <div>
                <div class="flex items-center gap-3">
                    <flux:button variant="ghost" :href="route('scripts.index')" wire:navigate icon="arrow-left" size="sm" />
                    <flux:heading size="xl">{{ $script->name }}</flux:heading>
                </div>
                <flux:text class="mt-2">
                    {{ $script->industry }} &middot; {{ $script->product }} &middot; {{ $script->target_audience }}
                </flux:text>
            </div>
            <flux:badge :color="match($script->status->value) { 'draft' => 'zinc', 'generating' => 'amber', 'complete' => 'green', 'error' => 'red' }" size="sm">
                {{ $script->status->label() }}
            </flux:badge>
        </div>

        {{-- Stage Cards Grid --}}
        <div class="mt-8 grid gap-4 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4">
            @foreach($this->stageCards as $card)
                <div
                    @class([
                        'relative rounded-xl border p-5 transition',
                        'border-zinc-200 dark:border-zinc-700' => !$card['locked'],
                        'border-dashed border-zinc-300 dark:border-zinc-600 opacity-50' => $card['locked'],
                        'cursor-pointer hover:shadow-md hover:border-zinc-400 dark:hover:border-zinc-500' => !$card['locked'] && $card['stage'],
                    ])
                    @if(!$card['locked'] && $card['stage'])
                        wire:click="$navigate('{{ route('scripts.stages.edit', [$script, $card['stage']]) }}')"
                    @endif
                >
                    <div class="flex items-start justify-between gap-2">
                        <div class="flex items-center gap-2">
                            <span class="flex size-7 shrink-0 items-center justify-center rounded-full bg-zinc-100 text-xs font-semibold dark:bg-zinc-800">
                                {{ $card['number'] }}
                            </span>
                            <flux:heading size="sm" class="line-clamp-2">{{ $card['name'] }}</flux:heading>
                        </div>

                        @if($card['locked'])
                            <flux:badge color="zinc" size="sm">Locked</flux:badge>
                        @elseif($card['status'])
                            <flux:badge :color="$card['status']->color()" size="sm">
                                {{ $card['status']->label() }}
                            </flux:badge>
                        @endif
                    </div>

                    @if($card['preview'])
                        <flux:text class="mt-3 line-clamp-3 text-xs">{{ $card['preview'] }}</flux:text>
                    @elseif($card['status']?->value === 'generating')
                        <div class="mt-3 flex items-center gap-2">
                            <flux:icon.arrow-path class="size-4 animate-spin text-amber-500" />
                            <flux:text class="text-xs text-amber-600 dark:text-amber-400">{{ __('Wird generiert...') }}</flux:text>
                        </div>
                    @elseif($card['locked'])
                        <flux:text class="mt-3 text-xs italic">{{ __('Wird in einer zukünftigen Version verfügbar sein.') }}</flux:text>
                    @endif
                </div>
            @endforeach
        </div>
    </div>
</x-layouts::app>
```

**Step 4: Run tests**

Run: `php artisan test --compact --filter=ShowScriptTest`
Expected: PASS

**Step 5: Commit**

```
feat: add Verkaufscockpit with 12 stage cards and polling
```

---

## Task 11: Baustein-Builder (Stage Editor)

**Files:**
- Modify: `app/Livewire/Scripts/StageEditor.php`
- Modify: `resources/views/livewire/scripts/stage-editor.blade.php`
- Test: `tests/Feature/Scripts/StageEditorTest.php`

**Step 1: Write the failing tests**

```php
// tests/Feature/Scripts/StageEditorTest.php
<?php

use App\Enums\StageStatus;
use App\Jobs\GenerateScriptStage;
use App\Models\Script;
use App\Models\ScriptStage;
use App\Models\StageBlock;
use App\Models\User;
use Illuminate\Support\Facades\Queue;
use Livewire\Livewire;

beforeEach(function () {
    Queue::fake();
    $this->user = User::factory()->create();
    $this->script = Script::factory()->complete()->create(['user_id' => $this->user->id]);
    $this->stage = ScriptStage::factory()->generated()->create(['script_id' => $this->script->id]);
    StageBlock::factory()->create([
        'script_stage_id' => $this->stage->id,
        'block_type' => 'A',
        'label' => 'Startsequenz',
        'content' => 'Vermutlich',
        'sort_order' => 0,
    ]);
    StageBlock::factory()->create([
        'script_stage_id' => $this->stage->id,
        'block_type' => 'B',
        'label' => 'Wahrnehmung',
        'content' => 'haben Sie erlebt',
        'sort_order' => 1,
    ]);
    $this->actingAs($this->user);
});

test('stage editor page renders', function () {
    $this->get(route('scripts.stages.edit', [$this->script, $this->stage]))
        ->assertOk()
        ->assertSee('Startsequenz');
});

test('user can update a block', function () {
    $block = $this->stage->blocks->first();

    Livewire::test(\App\Livewire\Scripts\StageEditor::class, [
        'script' => $this->script,
        'stage' => $this->stage,
    ])
        ->call('saveBlock', $block->id, 'Wahrscheinlich')
        ->assertHasNoErrors();

    $block->refresh();
    expect($block->content)->toBe('Wahrscheinlich');
    expect($block->is_user_edited)->toBeTrue();
});

test('user can regenerate entire stage', function () {
    Livewire::test(\App\Livewire\Scripts\StageEditor::class, [
        'script' => $this->script,
        'stage' => $this->stage,
    ])
        ->call('regenerateStage');

    Queue::assertPushed(GenerateScriptStage::class);
});

test('stage editor denies access to other users', function () {
    $other = User::factory()->create();

    $this->actingAs($other)
        ->get(route('scripts.stages.edit', [$this->script, $this->stage]))
        ->assertForbidden();
});
```

**Step 2: Write the Livewire component**

```php
// app/Livewire/Scripts/StageEditor.php
<?php

namespace App\Livewire\Scripts;

use App\Enums\StageStatus;
use App\Jobs\GenerateScriptStage;
use App\Models\Script;
use App\Models\ScriptStage;
use App\Models\StageBlock;
use App\Services\Ai\AiProviderManager;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Computed;
use Livewire\Component;

class StageEditor extends Component
{
    public Script $script;

    public ScriptStage $stage;

    public ?int $editingBlockId = null;

    public string $editingContent = '';

    public function mount(Script $script, ScriptStage $stage): void
    {
        abort_unless($script->user_id === Auth::id(), 403);
        abort_unless($stage->script_id === $script->id, 404);

        $this->script = $script;
        $this->stage = $stage;
    }

    #[Computed]
    public function blocks()
    {
        return $this->stage->blocks()->orderBy('sort_order')->get();
    }

    #[Computed]
    public function preview(): string
    {
        return $this->blocks->pluck('content')->implode(' ');
    }

    public function startEditing(int $blockId): void
    {
        $block = StageBlock::findOrFail($blockId);
        $this->editingBlockId = $block->id;
        $this->editingContent = $block->content;
    }

    public function cancelEditing(): void
    {
        $this->editingBlockId = null;
        $this->editingContent = '';
    }

    public function saveBlock(int $blockId, ?string $content = null): void
    {
        $block = StageBlock::findOrFail($blockId);
        abort_unless($block->stage->script_id === $this->script->id, 403);

        $newContent = $content ?? $this->editingContent;

        $block->update([
            'content' => $newContent,
            'is_user_edited' => true,
        ]);

        $this->stage->update([
            'status' => StageStatus::Edited,
            'generated_text' => $this->stage->blocks()->orderBy('sort_order')->pluck('content')->implode(' '),
        ]);

        $this->editingBlockId = null;
        $this->editingContent = '';
        unset($this->blocks, $this->preview);
    }

    public function regenerateBlock(int $blockId): void
    {
        $block = StageBlock::findOrFail($blockId);
        abort_unless($block->stage->script_id === $this->script->id, 403);

        $manager = app(AiProviderManager::class);
        $provider = $manager->resolve($this->script->ai_provider);

        $newContent = $provider->regenerateBlock($block);
        $block->update([
            'content' => $newContent,
            'is_user_edited' => false,
        ]);

        $this->stage->update([
            'generated_text' => $this->stage->blocks()->orderBy('sort_order')->pluck('content')->implode(' '),
        ]);

        unset($this->blocks, $this->preview);
    }

    public function regenerateStage(): void
    {
        $this->stage->blocks()->delete();
        $this->stage->update([
            'status' => StageStatus::Generating,
            'generated_text' => null,
        ]);

        GenerateScriptStage::dispatch($this->stage);
        unset($this->blocks, $this->preview);
    }
}
```

**Step 3: Write the Blade view**

```blade
{{-- resources/views/livewire/scripts/stage-editor.blade.php --}}
<x-layouts::app :title="'Stufe ' . $stage->stage_number . ': ' . $stage->name">
    <div>
        {{-- Header --}}
        <div class="flex items-start justify-between">
            <div>
                <div class="flex items-center gap-3">
                    <flux:button variant="ghost" :href="route('scripts.show', $script)" wire:navigate icon="arrow-left" size="sm" />
                    <flux:heading size="xl">{{ __('Stufe :number', ['number' => $stage->stage_number]) }}: {{ $stage->name }}</flux:heading>
                </div>
                <flux:text class="mt-2">{{ __('Syntax: A + B + C + D') }}</flux:text>
            </div>
            <flux:badge :color="$stage->status->color()" size="sm">
                {{ $stage->status->label() }}
            </flux:badge>
        </div>

        @if($stage->status->value === 'generating')
            <div class="mt-8 flex flex-col items-center justify-center rounded-xl border border-dashed border-amber-300 p-12 dark:border-amber-600">
                <flux:icon.arrow-path class="size-8 animate-spin text-amber-500" />
                <flux:text class="mt-4">{{ __('Die KI generiert die Bausteine... Bitte warten.') }}</flux:text>
            </div>
        @else
            {{-- Blocks --}}
            <div class="mt-8 space-y-6">
                @foreach($this->blocks as $block)
                    <div class="rounded-xl border border-zinc-200 p-5 dark:border-zinc-700" wire:key="block-{{ $block->id }}">
                        <div class="flex items-center justify-between">
                            <div class="flex items-center gap-2">
                                <span class="rounded bg-zinc-100 px-2 py-0.5 text-xs font-bold dark:bg-zinc-800">{{ $block->block_type }}</span>
                                <flux:heading size="sm">{{ $block->label }}</flux:heading>
                                @if($block->is_user_edited)
                                    <flux:badge color="blue" size="sm">{{ __('Bearbeitet') }}</flux:badge>
                                @endif
                            </div>
                        </div>

                        @if($editingBlockId === $block->id)
                            <div class="mt-3">
                                <flux:textarea wire:model="editingContent" rows="3" />
                                <div class="mt-2 flex gap-2">
                                    <flux:button size="sm" variant="primary" wire:click="saveBlock({{ $block->id }})">
                                        {{ __('Speichern') }}
                                    </flux:button>
                                    <flux:button size="sm" variant="ghost" wire:click="cancelEditing">
                                        {{ __('Abbrechen') }}
                                    </flux:button>
                                </div>
                            </div>
                        @else
                            <flux:text class="mt-3">{{ $block->content }}</flux:text>
                            <div class="mt-3 flex gap-2">
                                <flux:button size="sm" variant="subtle" wire:click="startEditing({{ $block->id }})" icon="pencil">
                                    {{ __('Editieren') }}
                                </flux:button>
                                <flux:button size="sm" variant="subtle" wire:click="regenerateBlock({{ $block->id }})" wire:confirm="{{ __('Diesen Baustein wirklich neu generieren?') }}" icon="arrow-path">
                                    {{ __('Neu generieren') }}
                                </flux:button>
                            </div>
                        @endif
                    </div>
                @endforeach
            </div>

            {{-- Preview --}}
            @if($this->blocks->isNotEmpty())
                <div class="mt-8 rounded-xl border border-zinc-200 bg-zinc-50 p-6 dark:border-zinc-700 dark:bg-zinc-900">
                    <flux:heading size="sm">{{ __('Vorschau (zusammengefügt)') }}</flux:heading>
                    <flux:text class="mt-3 italic leading-relaxed">"{{ $this->preview }}"</flux:text>
                </div>
            @endif

            {{-- Full Regenerate --}}
            <div class="mt-6 flex justify-end">
                <flux:button
                    variant="danger"
                    wire:click="regenerateStage"
                    wire:confirm="{{ __('Die komplette Stufe wirklich neu generieren? Alle Bausteine werden ersetzt.') }}"
                    icon="arrow-path"
                >
                    {{ __('Komplette Stufe neu generieren') }}
                </flux:button>
            </div>
        @endif
    </div>
</x-layouts::app>
```

**Step 4: Run tests**

Run: `php artisan test --compact --filter=StageEditorTest`
Expected: PASS

**Step 5: Commit**

```
feat: add Baustein-Builder with block editing and regeneration
```

---

## Task 12: Integration Test and Pint Cleanup

**Files:**
- Create: `tests/Feature/Scripts/FullFlowTest.php`
- All files touched (Pint formatting)

**Step 1: Write the integration test**

```php
// tests/Feature/Scripts/FullFlowTest.php
<?php

use App\Enums\ScriptStatus;
use App\Enums\StageStatus;
use App\Jobs\GenerateScriptStage;
use App\Models\Script;
use App\Models\User;
use Livewire\Livewire;

test('full flow: create script, generate stage, edit block', function () {
    config(['ai.default' => 'fake']);
    $user = User::factory()->create();
    $this->actingAs($user);

    // Step 1: Create script via wizard
    Livewire::test(\App\Livewire\Scripts\Create::class)
        ->set('name', 'Integration Test Script')
        ->set('industry', 'Versicherung')
        ->set('product', 'Lebensversicherung')
        ->set('targetAudience', 'Privatpersonen')
        ->set('customerConcerns', "Zu teuer\nNur Provision")
        ->call('generate')
        ->assertRedirect();

    $script = Script::first();
    expect($script)->not->toBeNull();
    expect($script->status)->toBe(ScriptStatus::Generating);

    // Step 2: Run the generation job synchronously
    $stage = $script->stages->first();
    GenerateScriptStage::dispatchSync($stage);

    $script->refresh();
    $stage->refresh();
    expect($script->status)->toBe(ScriptStatus::Complete);
    expect($stage->status)->toBe(StageStatus::Generated);
    expect($stage->blocks)->toHaveCount(4);

    // Step 3: View cockpit
    $this->get(route('scripts.show', $script))
        ->assertOk()
        ->assertSee('Integration Test Script')
        ->assertSee('Aufwärmphase');

    // Step 4: Edit a block in the builder
    $block = $stage->blocks->first();
    Livewire::test(\App\Livewire\Scripts\StageEditor::class, [
        'script' => $script,
        'stage' => $stage,
    ])
        ->assertSee($block->content)
        ->call('saveBlock', $block->id, 'Mein eigener Text')
        ->assertHasNoErrors();

    $block->refresh();
    expect($block->content)->toBe('Mein eigener Text');
    expect($block->is_user_edited)->toBeTrue();
});
```

**Step 2: Run all tests**

Run: `php artisan test --compact`
Expected: All PASS

**Step 3: Run Pint**

Run: `vendor/bin/pint --dirty --format agent`

**Step 4: Run tests again after Pint**

Run: `php artisan test --compact`
Expected: All PASS

**Step 5: Commit**

```
feat: add integration test for full script creation flow
```

---

## Summary

| Task | What | Files Created/Modified |
|------|------|-----------------------|
| 1 | Enums | 2 enums, 2 tests |
| 2 | Script model | model, migration, factory, test |
| 3 | ScriptStage model | model, migration, factory, test |
| 4 | StageBlock model | model, migration, factory, test |
| 5 | AI Provider layer | interface, manager, FakeProvider, config, service provider |
| 6 | GenerateScriptStage job | job, test |
| 7 | Routes + sidebar | routes file, sidebar view, 4 stubs, test |
| 8 | Wizard (Create) | Livewire component + view, test |
| 9 | Scripts Index | Livewire component + view, test |
| 10 | Cockpit (Show) | Livewire component + view, test |
| 11 | Baustein-Builder | Livewire component + view, test |
| 12 | Integration test + Pint | integration test, formatting |

**Total: 12 tasks, ~12 commits**
