# Empathy Map Generator Implementation Plan

> **For Claude:** REQUIRED SUB-SKILL: Use superpowers:executing-plans to implement this plan task-by-task.

**Goal:** Build a professional Empathy Map Generator as a Livewire component with 7-step wizard, classic empathy map visualization, CRUD workflow, templates, and hybrid AI analysis.

**Architecture:** Livewire CRUD components (Index/Create/Edit/Show) following the Scripts pattern. A `EmpathyMapSummaryGenerator` service handles deterministic summaries. The Create/Edit wizard uses a `$step` property (1-7) with per-step validation. The Show page renders a classic cross-layout empathy map via CSS. AI analysis is triggered on-demand via Prism/Gemini.

**Tech Stack:** Laravel 12, Livewire 4, Flux UI Pro, Tailwind CSS v4, Pest 4, Prism (AI)

**Design Doc:** `docs/plans/2026-02-26-empathy-map-generator-design.md`

**Codebase Conventions (MUST follow):**
- Models: `protected function casts()` method (not property), `$fillable` array, return type hints on relationships
- Enums: `enum Name: string`, TitleCase cases, lowercase values, `label()` method
- Migrations: `return new class extends Migration`, `$table->id()`, `foreignId()->constrained()->cascadeOnDelete()`
- Routes: `Route::livewire(path, Component::class)->name('name')` in separate route file, require in `web.php`
- Views: `flux:*` components, `wire:model`, `{{ __('text') }}`, dark-mode Tailwind classes
- Tests: Pest, `beforeEach()`, `Livewire::test()`, `.set()`, `.call()`, `expect()`
- Services: `app(ServiceName::class)`, PHPDoc, return type hints
- PHP: `php.bat` instead of `php` on this Windows/Herd system
- Pint: `php.bat vendor/bin/pint --dirty --format agent` before commits

---

## Task 1: Enums

**Files:**
- Create: `app/Enums/BuyingStage.php`
- Create: `app/Enums/EvidenceLevel.php`

**Step 1: Create BuyingStage enum**

```php
<?php

namespace App\Enums;

enum BuyingStage: string
{
    case Erstinformation = 'erstinformation';
    case Vergleich = 'vergleich';
    case Evaluation = 'evaluation';
    case Entscheidung = 'entscheidung';
    case Bestandskunde = 'bestandskunde';

    public function label(): string
    {
        return match ($this) {
            self::Erstinformation => 'Erstinformation',
            self::Vergleich => 'Vergleichsphase',
            self::Evaluation => 'Konkrete Evaluation',
            self::Entscheidung => 'Kurz vor Entscheidung',
            self::Bestandskunde => 'Bestandskunde / Erneuerung',
        };
    }
}
```

**Step 2: Create EvidenceLevel enum**

```php
<?php

namespace App\Enums;

enum EvidenceLevel: string
{
    case Beobachtet = 'beobachtet';
    case Wahrscheinlich = 'wahrscheinlich';
    case Annahme = 'annahme';

    public function label(): string
    {
        return match ($this) {
            self::Beobachtet => 'Beobachtet',
            self::Wahrscheinlich => 'Wahrscheinlich',
            self::Annahme => 'Annahme',
        };
    }

    public function color(): string
    {
        return match ($this) {
            self::Beobachtet => 'green',
            self::Wahrscheinlich => 'yellow',
            self::Annahme => 'orange',
        };
    }

    public function tailwindClasses(): string
    {
        return match ($this) {
            self::Beobachtet => 'bg-green-500/15 text-green-700 dark:text-green-400 border-green-500/25',
            self::Wahrscheinlich => 'bg-yellow-500/15 text-yellow-700 dark:text-yellow-400 border-yellow-500/25',
            self::Annahme => 'bg-orange-500/15 text-orange-700 dark:text-orange-400 border-orange-500/25',
        };
    }
}
```

**Step 3: Run Pint and commit**

```bash
php.bat vendor/bin/pint --dirty --format agent
git add app/Enums/BuyingStage.php app/Enums/EvidenceLevel.php
git commit -m "feat(empathy): add BuyingStage and EvidenceLevel enums"
```

---

## Task 2: Migration

**Files:**
- Create: `database/migrations/xxxx_create_empathy_maps_table.php`

**Step 1: Create migration**

Run: `php.bat artisan make:migration create_empathy_maps_table --no-interaction`

**Step 2: Write migration content**

```php
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('empathy_maps', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained()->cascadeOnDelete();
            $table->string('name');
            $table->string('persona_name');
            $table->string('age_range')->nullable();
            $table->string('product')->nullable();
            $table->string('market')->nullable();
            $table->string('buying_stage')->default('erstinformation');
            $table->text('data_sources')->nullable();
            $table->unsignedTinyInteger('trust')->default(3);
            $table->unsignedTinyInteger('price_focus')->default(3);
            $table->unsignedTinyInteger('risk_aversion')->default(3);
            $table->unsignedTinyInteger('advice_need')->default(3);
            $table->json('sees')->nullable();
            $table->json('hears')->nullable();
            $table->json('says_does')->nullable();
            $table->json('thinks_feels')->nullable();
            $table->json('pains')->nullable();
            $table->json('gains')->nullable();
            $table->json('barriers')->nullable();
            $table->json('decision_criteria')->nullable();
            $table->text('custom_notes')->nullable();
            $table->text('generated_summary')->nullable();
            $table->json('ai_analysis')->nullable();
            $table->boolean('is_template')->default(false);
            $table->string('template_key')->nullable()->unique();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('empathy_maps');
    }
};
```

**Step 3: Run migration**

Run: `php.bat artisan migrate`
Expected: Migration runs successfully.

**Step 4: Commit**

```bash
git add database/migrations/*_create_empathy_maps_table.php
git commit -m "feat(empathy): add empathy_maps migration"
```

---

## Task 3: Model + Factory

**Files:**
- Create: `app/Models/EmpathyMap.php`
- Create: `database/factories/EmpathyMapFactory.php`

**Step 1: Create model**

Run: `php.bat artisan make:model EmpathyMap --factory --no-interaction`

**Step 2: Write EmpathyMap model**

```php
<?php

namespace App\Models;

use App\Enums\BuyingStage;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class EmpathyMap extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'name',
        'persona_name',
        'age_range',
        'product',
        'market',
        'buying_stage',
        'data_sources',
        'trust',
        'price_focus',
        'risk_aversion',
        'advice_need',
        'sees',
        'hears',
        'says_does',
        'thinks_feels',
        'pains',
        'gains',
        'barriers',
        'decision_criteria',
        'custom_notes',
        'generated_summary',
        'ai_analysis',
        'is_template',
        'template_key',
    ];

    protected function casts(): array
    {
        return [
            'buying_stage' => BuyingStage::class,
            'sees' => 'array',
            'hears' => 'array',
            'says_does' => 'array',
            'thinks_feels' => 'array',
            'pains' => 'array',
            'gains' => 'array',
            'barriers' => 'array',
            'decision_criteria' => 'array',
            'ai_analysis' => 'array',
            'is_template' => 'boolean',
            'trust' => 'integer',
            'price_focus' => 'integer',
            'risk_aversion' => 'integer',
            'advice_need' => 'integer',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Scope: only maps belonging to the given user (not templates).
     */
    public function scopeForUser($query, int $userId)
    {
        return $query->where('user_id', $userId)->where('is_template', false);
    }

    /**
     * Scope: templates visible to a user (predefined + own).
     */
    public function scopeTemplatesFor($query, int $userId)
    {
        return $query->where('is_template', true)
            ->where(function ($q) use ($userId) {
                $q->whereNull('user_id')
                    ->orWhere('user_id', $userId);
            });
    }

    /**
     * Scope: predefined templates (no user).
     */
    public function scopePredefined($query)
    {
        return $query->where('is_template', true)->whereNull('user_id');
    }

    /**
     * Extract text values from a JSON field array of {text, evidence} objects.
     *
     * @return array<int, string>
     */
    public function textsFrom(string $field): array
    {
        return collect($this->$field ?? [])
            ->pluck('text')
            ->filter()
            ->values()
            ->all();
    }

    /**
     * Get the top N items from a prioritized field (pains/gains).
     *
     * @return array<int, array{text: string, evidence: string}>
     */
    public function topItems(string $field, int $count = 3): array
    {
        return array_slice($this->$field ?? [], 0, $count);
    }

    /**
     * Get the score label for a slider value.
     */
    public static function scoreLabel(int $value): string
    {
        return match (true) {
            $value <= 1 => 'sehr niedrig',
            $value <= 2 => 'niedrig',
            $value <= 3 => 'mittel',
            $value <= 4 => 'hoch',
            default => 'sehr hoch',
        };
    }
}
```

**Step 3: Write EmpathyMapFactory**

```php
<?php

namespace Database\Factories;

use App\Enums\BuyingStage;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\EmpathyMap>
 */
class EmpathyMapFactory extends Factory
{
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'name' => fake()->sentence(3),
            'persona_name' => fake()->name(),
            'age_range' => '30-50',
            'product' => fake()->word(),
            'market' => 'B2C',
            'buying_stage' => BuyingStage::Vergleich,
            'data_sources' => null,
            'trust' => 3,
            'price_focus' => 3,
            'risk_aversion' => 3,
            'advice_need' => 3,
            'sees' => [['text' => 'viele ähnliche Angebote', 'evidence' => 'annahme']],
            'hears' => [['text' => 'Freunde warnen vor Fehlkäufen', 'evidence' => 'annahme']],
            'says_does' => [['text' => 'vergleicht lange', 'evidence' => 'annahme']],
            'thinks_feels' => [['text' => 'ich will keinen Fehler machen', 'evidence' => 'annahme']],
            'pains' => [['text' => 'Angst vor Fehlentscheidung', 'evidence' => 'annahme', 'priority' => 1]],
            'gains' => [['text' => 'Sicherheit und Transparenz', 'evidence' => 'annahme', 'priority' => 1]],
            'barriers' => [],
            'decision_criteria' => [],
            'custom_notes' => null,
            'generated_summary' => null,
            'ai_analysis' => null,
            'is_template' => false,
            'template_key' => null,
        ];
    }

    public function template(): static
    {
        return $this->state(fn () => [
            'is_template' => true,
            'user_id' => null,
        ]);
    }

    public function userTemplate(): static
    {
        return $this->state(fn () => [
            'is_template' => true,
        ]);
    }

    public function forUser(User $user): static
    {
        return $this->state(fn () => ['user_id' => $user->id]);
    }

    public function skeptisch(): static
    {
        return $this->state(fn () => [
            'persona_name' => 'Skeptischer Privatkunde',
            'trust' => 2,
            'price_focus' => 4,
            'risk_aversion' => 5,
            'advice_need' => 4,
            'buying_stage' => BuyingStage::Vergleich,
        ]);
    }
}
```

**Step 4: Add relationship on User model**

In `app/Models/User.php`, add the relationship method:

```php
public function empathyMaps(): HasMany
{
    return $this->hasMany(EmpathyMap::class);
}
```

Make sure `use Illuminate\Database\Eloquent\Relations\HasMany;` is imported.

**Step 5: Run Pint and commit**

```bash
php.bat vendor/bin/pint --dirty --format agent
git add app/Models/EmpathyMap.php app/Models/User.php database/factories/EmpathyMapFactory.php
git commit -m "feat(empathy): add EmpathyMap model and factory"
```

---

## Task 4: Routes + Sidebar Navigation

**Files:**
- Create: `routes/empathy-maps.php`
- Modify: `routes/web.php`
- Modify: `resources/views/layouts/app/sidebar.blade.php`

**Step 1: Create route file**

```php
<?php

use App\Livewire\EmpathyMaps\Create;
use App\Livewire\EmpathyMaps\Edit;
use App\Livewire\EmpathyMaps\Index;
use App\Livewire\EmpathyMaps\Show;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth', 'verified'])->group(function () {
    Route::livewire('empathy-maps', Index::class)->name('empathy-maps.index');
    Route::livewire('empathy-maps/create', Create::class)->name('empathy-maps.create');
    Route::livewire('empathy-maps/{empathyMap}/edit', Edit::class)->name('empathy-maps.edit');
    Route::livewire('empathy-maps/{empathyMap}', Show::class)->name('empathy-maps.show');
});
```

**Step 2: Register route in web.php**

Add at the bottom of `routes/web.php`, after the other `require` lines:

```php
require __DIR__.'/empathy-maps.php';
```

**Step 3: Add sidebar navigation item**

In `resources/views/layouts/app/sidebar.blade.php`, add the new item after the Benchmarks item (before Workflow if it exists, or before the `<flux:spacer />`):

```blade
<flux:sidebar.item icon="heart" :href="route('empathy-maps.index')" :current="request()->routeIs('empathy-maps.*')" wire:navigate>
    {{ __('Empathy Maps') }}
</flux:sidebar.item>
```

Also add the same to the mobile header navigation if present (check `resources/views/layouts/app/header.blade.php`):

```blade
<flux:navbar.item icon="heart" :href="route('empathy-maps.index')" :current="request()->routeIs('empathy-maps.*')" wire:navigate>
    {{ __('Empathy Maps') }}
</flux:navbar.item>
```

**Step 4: Commit**

```bash
php.bat vendor/bin/pint --dirty --format agent
git add routes/empathy-maps.php routes/web.php resources/views/layouts/app/sidebar.blade.php
git commit -m "feat(empathy): add routes and sidebar navigation"
```

---

## Task 5: EmpathyMapSummaryGenerator Service

**Files:**
- Create: `app/Services/EmpathyMapSummaryGenerator.php`
- Create: `tests/Unit/EmpathyMapSummaryGeneratorTest.php`

**Step 1: Write the unit test**

Run: `php.bat artisan make:test EmpathyMapSummaryGeneratorTest --unit --pest --no-interaction`

```php
<?php

use App\Enums\BuyingStage;
use App\Models\EmpathyMap;
use App\Services\EmpathyMapSummaryGenerator;

beforeEach(function () {
    $this->generator = new EmpathyMapSummaryGenerator;
});

test('generates profile text from slider values and inputs', function () {
    $map = EmpathyMap::factory()->make([
        'persona_name' => 'Martin',
        'product' => 'Neuwagen',
        'market' => 'Automobil',
        'buying_stage' => BuyingStage::Vergleich,
        'trust' => 2,
        'price_focus' => 4,
        'risk_aversion' => 5,
        'advice_need' => 4,
    ]);

    $result = $this->generator->generate($map);

    expect($result)
        ->toHaveKey('profile')
        ->toHaveKey('insights')
        ->toHaveKey('approach')
        ->toHaveKey('donts');

    expect($result['profile'])
        ->toContain('Martin')
        ->toContain('Vergleichsphase')
        ->toContain('Automobil');
});

test('generates approach recommendations based on low trust', function () {
    $map = EmpathyMap::factory()->make(['trust' => 1]);

    $result = $this->generator->generate($map);

    expect($result['approach'])->toContain('Vertrauen zuerst aufbauen: transparent, ruhig, faktenbasiert kommunizieren');
    expect($result['donts'])->toContain('Kein Druck, keine übertriebenen Versprechen, keine Manipulation');
});

test('generates approach recommendations based on high price focus', function () {
    $map = EmpathyMap::factory()->make(['price_focus' => 5]);

    $result = $this->generator->generate($map);

    expect($result['approach'])->toContain('Nicht nur Preis verteidigen, sondern Gesamtnutzen und Folgekosten klar erklären');
});

test('generates approach recommendations based on high risk aversion', function () {
    $map = EmpathyMap::factory()->make(['risk_aversion' => 5]);

    $result = $this->generator->generate($map);

    expect($result['approach'])->toContain('Risiko reduzieren: Referenzen, Vergleiche, Garantien und nachvollziehbare Sicherheit geben');
});

test('generates key insights from map data', function () {
    $map = EmpathyMap::factory()->make([
        'pains' => [
            ['text' => 'Angst vor Fehlentscheidung', 'evidence' => 'beobachtet', 'priority' => 1],
            ['text' => 'Zeitverlust', 'evidence' => 'annahme', 'priority' => 2],
        ],
        'gains' => [
            ['text' => 'Sicherheit und Transparenz', 'evidence' => 'beobachtet', 'priority' => 1],
        ],
        'thinks_feels' => [
            ['text' => 'ich will keinen Fehler machen', 'evidence' => 'wahrscheinlich'],
        ],
        'says_does' => [
            ['text' => 'vergleicht lange', 'evidence' => 'beobachtet'],
        ],
        'hears' => [
            ['text' => 'Freunde warnen vor Fehlkäufen', 'evidence' => 'beobachtet'],
        ],
        'sees' => [
            ['text' => 'viele ähnliche Angebote', 'evidence' => 'beobachtet'],
        ],
    ]);

    $result = $this->generator->generate($map);

    expect($result['insights'])->toContain('Hauptschmerz: Angst vor Fehlentscheidung');
    expect($result['insights'])->toContain('Hauptziel: Sicherheit und Transparenz');
});

test('handles empty map fields gracefully', function () {
    $map = EmpathyMap::factory()->make([
        'sees' => [],
        'hears' => [],
        'says_does' => [],
        'thinks_feels' => [],
        'pains' => [],
        'gains' => [],
        'barriers' => [],
        'decision_criteria' => [],
    ]);

    $result = $this->generator->generate($map);

    expect($result['profile'])->toBeString();
    expect($result['insights'])->toBeArray();
});
```

**Step 2: Run test to verify it fails**

Run: `php.bat artisan test --compact --filter=EmpathyMapSummaryGeneratorTest`
Expected: FAIL (class not found)

**Step 3: Write the service**

```php
<?php

namespace App\Services;

use App\Models\EmpathyMap;

class EmpathyMapSummaryGenerator
{
    /**
     * Generate deterministic summary from empathy map data.
     *
     * @return array{profile: string, insights: array<int, string>, approach: array<int, string>, donts: array<int, string>}
     */
    public function generate(EmpathyMap $map): array
    {
        return [
            'profile' => $this->buildProfileText($map),
            'insights' => $this->buildInsights($map),
            'approach' => $this->buildApproach($map),
            'donts' => $this->buildDonts($map),
        ];
    }

    /**
     * Build a natural-language profile summary.
     */
    private function buildProfileText(EmpathyMap $map): string
    {
        $trustText = match (true) {
            $map->trust <= 2 => 'ist anfangs misstrauisch und braucht belegbare Glaubwürdigkeit',
            $map->trust >= 4 => 'ist grundsätzlich offen und lässt sich schneller auf neue Anbieter ein',
            default => 'ist vorsichtig offen, wenn die Kommunikation konsistent und nachvollziehbar wirkt',
        };

        $priceText = match (true) {
            $map->price_focus >= 4 => 'bewertet Angebote stark nach Preis-Leistungs-Verhältnis und Gesamtkosten',
            $map->price_focus <= 2 => 'stellt Wert, Qualität und langfristigen Nutzen über den reinen Preis',
            default => 'prüft Preis und Wert relativ ausgewogen',
        };

        $riskText = match (true) {
            $map->risk_aversion >= 4 => 'möchte Risiken minimieren und Fehlentscheidungen möglichst ausschließen',
            $map->risk_aversion <= 2 => 'ist eher experimentierfreudig und toleriert Unsicherheit eher',
            default => 'balanciert Chancen und Risiken pragmatisch',
        };

        $adviceText = match (true) {
            $map->advice_need >= 4 => 'braucht Orientierung, Vergleichbarkeit und einen beratenden Kaufprozess',
            $map->advice_need <= 2 => 'möchte schnell zum Punkt kommen und keine überflüssige Beratung',
            default => 'schätzt Beratung, solange sie effizient und relevant bleibt',
        };

        $persona = $map->persona_name ?: 'Dieser Kundentyp';
        $stage = $map->buying_stage?->label() ?? 'nicht definiert';
        $market = $map->market ?: 'nicht definiert';
        $product = $map->product ?: 'nicht definiert';

        $behaviors = $this->extractTexts($map->says_does);
        $thoughts = $this->extractTexts($map->thinks_feels);

        $behaviorList = $this->formatNaturalList(array_slice($behaviors, 0, 3));
        $thoughtList = $this->formatNaturalList(array_slice($thoughts, 0, 3));

        $behaviorSentence = $behaviorList
            ? "Typisch ist ein Verhalten, bei dem {$behaviorList}."
            : '';

        $thoughtSentence = $thoughtList
            ? "Im Kern dreht sich die Entscheidung oft um {$thoughtList}."
            : '';

        return implode(' ', array_filter([
            "{$persona} befindet sich in der Phase „{$stage}" im Markt „{$market}" rund um das Angebot „{$product}".",
            "Er/Sie {$trustText}, {$priceText}, {$riskText} und {$adviceText}.",
            $behaviorSentence,
            $thoughtSentence,
        ]));
    }

    /**
     * Build key insights from top items.
     *
     * @return array<int, string>
     */
    private function buildInsights(EmpathyMap $map): array
    {
        $insights = [];

        $pains = $this->extractTexts($map->pains);
        $gains = $this->extractTexts($map->gains);
        $thoughts = $this->extractTexts($map->thinks_feels);
        $behaviors = $this->extractTexts($map->says_does);
        $hears = $this->extractTexts($map->hears);
        $sees = $this->extractTexts($map->sees);

        if (! empty($pains[0])) {
            $insights[] = "Hauptschmerz: {$pains[0]}";
        }
        if (! empty($gains[0])) {
            $insights[] = "Hauptziel: {$gains[0]}";
        }
        if (! empty($thoughts[0])) {
            $insights[] = "Innerer Treiber: {$thoughts[0]}";
        }
        if (! empty($behaviors[0])) {
            $insights[] = "Sichtbares Verhalten: {$behaviors[0]}";
        }
        if (! empty($hears[0])) {
            $insights[] = "Wichtiger externer Einfluss: {$hears[0]}";
        }
        if (! empty($sees[0])) {
            $insights[] = "Marktsignal: {$sees[0]}";
        }

        return array_slice($insights, 0, 6);
    }

    /**
     * Build approach recommendations based on slider values and selections.
     *
     * @return array<int, string>
     */
    private function buildApproach(EmpathyMap $map): array
    {
        $approach = [];

        if ($map->trust <= 2) {
            $approach[] = 'Vertrauen zuerst aufbauen: transparent, ruhig, faktenbasiert kommunizieren';
        }
        if ($map->price_focus >= 4) {
            $approach[] = 'Nicht nur Preis verteidigen, sondern Gesamtnutzen und Folgekosten klar erklären';
        }
        if ($map->risk_aversion >= 4) {
            $approach[] = 'Risiko reduzieren: Referenzen, Vergleiche, Garantien und nachvollziehbare Sicherheit geben';
        }
        if ($map->advice_need >= 4) {
            $approach[] = 'Schritt-für-Schritt führen statt mit zu vielen Optionen zu überfordern';
        }
        if ($map->advice_need <= 2) {
            $approach[] = 'Kurz, klar und entscheidungsorientiert argumentieren';
        }
        if ($map->trust >= 4 && $map->risk_aversion <= 2) {
            $approach[] = 'Innovation und Differenzierung mutiger herausstellen';
        }

        $hears = $this->extractTexts($map->hears);
        $saysDoes = $this->extractTexts($map->says_does);

        if (in_array('Online-Bewertungen beeinflussen stark', $hears)) {
            $approach[] = 'Social Proof sichtbar machen: Bewertungen, Cases, Erfahrungen';
        }
        if (in_array('verhandelt stark über Preis', $saysDoes)) {
            $approach[] = 'Klare Preislogik und Abgrenzung zu Billiglösungen vorbereiten';
        }
        if (in_array('fragt nach Referenzen', $saysDoes)) {
            $approach[] = 'Belege und Referenzen frühzeitig einbauen';
        }
        if ($map->custom_notes) {
            $approach[] = 'Spezifischen Kontext aus den Notizen aktiv in Ansprache und Einwandbehandlung nutzen';
        }

        return $approach;
    }

    /**
     * Build list of things to avoid.
     *
     * @return array<int, string>
     */
    private function buildDonts(EmpathyMap $map): array
    {
        $donts = [];

        if ($map->trust <= 2) {
            $donts[] = 'Kein Druck, keine übertriebenen Versprechen, keine Manipulation';
        }
        if ($map->price_focus >= 4) {
            $donts[] = 'Nicht nur Premium behaupten – den Wert konkret machen';
        }
        if ($map->risk_aversion >= 4) {
            $donts[] = 'Unklare Aussagen und vage Nutzenversprechen vermeiden';
        }
        if ($map->advice_need >= 4) {
            $donts[] = 'Zu viele Optionen gleichzeitig vermeiden';
        }

        return $donts;
    }

    /**
     * Extract text values from a JSON field array.
     *
     * @param  array<int, array{text: string}>|null  $items
     * @return array<int, string>
     */
    private function extractTexts(?array $items): array
    {
        return collect($items ?? [])
            ->pluck('text')
            ->filter()
            ->values()
            ->all();
    }

    /**
     * Format an array as a natural German list with "und".
     */
    private function formatNaturalList(array $items): string
    {
        if (empty($items)) {
            return '';
        }
        if (count($items) === 1) {
            return $items[0];
        }
        if (count($items) === 2) {
            return "{$items[0]} und {$items[1]}";
        }

        $last = array_pop($items);

        return implode(', ', $items)." und {$last}";
    }
}
```

**Step 4: Run tests to verify they pass**

Run: `php.bat artisan test --compact --filter=EmpathyMapSummaryGeneratorTest`
Expected: All tests PASS.

**Step 5: Run Pint and commit**

```bash
php.bat vendor/bin/pint --dirty --format agent
git add app/Services/EmpathyMapSummaryGenerator.php tests/Unit/EmpathyMapSummaryGeneratorTest.php
git commit -m "feat(empathy): add EmpathyMapSummaryGenerator service with tests"
```

---

## Task 6: Index Component + View

**Files:**
- Create: `app/Livewire/EmpathyMaps/Index.php`
- Create: `resources/views/livewire/empathy-maps/index.blade.php`

**Step 1: Create Index component**

Run: `php.bat artisan make:livewire EmpathyMaps/Index --no-interaction`

**Step 2: Write Index component**

```php
<?php

namespace App\Livewire\EmpathyMaps;

use App\Models\EmpathyMap;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;
use Livewire\Attributes\Computed;
use Livewire\Component;

class Index extends Component
{
    public string $tab = 'maps';

    #[Computed]
    public function maps(): Collection
    {
        return EmpathyMap::query()
            ->forUser(Auth::id())
            ->latest()
            ->get();
    }

    #[Computed]
    public function templates(): Collection
    {
        return EmpathyMap::query()
            ->templatesFor(Auth::id())
            ->latest()
            ->get();
    }

    public function delete(int $id): void
    {
        $map = EmpathyMap::findOrFail($id);

        if ($map->user_id !== Auth::id()) {
            return;
        }

        $map->delete();

        unset($this->maps, $this->templates);
    }

    public function render(): View
    {
        return view('livewire.empathy-maps.index');
    }
}
```

**Step 3: Write Index view**

Create `resources/views/livewire/empathy-maps/index.blade.php` with:
- Page header with icon (heart), heading "Empathy Maps", badge with count, "Neue Map" button linking to `route('empathy-maps.create')`
- Two tabs via `<flux:tabs>`: "Meine Maps" and "Templates"
- Maps tab: Grid of cards, each showing name, persona_name, buying_stage label, updated_at, action buttons (Anzeigen, Bearbeiten, Löschen)
- Templates tab: Cards showing template maps, "Neue Map erstellen" button per template (links to create with query param `?template={id}`), edit/delete only for own templates
- Empty state with dashed border when no maps exist

Follow the exact pattern from `resources/views/livewire/scripts/index.blade.php` for structure, use `flux:tabs`, `flux:tab`, `flux:tab.group` components. Use `wire:navigate` on all links. Use `wire:click="delete({{ $map->id }})"` with `wire:confirm` for delete.

**Step 4: Run Pint and commit**

```bash
php.bat vendor/bin/pint --dirty --format agent
git add app/Livewire/EmpathyMaps/Index.php resources/views/livewire/empathy-maps/index.blade.php
git commit -m "feat(empathy): add Index component with maps and templates tabs"
```

---

## Task 7: Create Wizard — Component + Steps 1-2

**Files:**
- Create: `app/Livewire/EmpathyMaps/Create.php`
- Create: `resources/views/livewire/empathy-maps/create.blade.php`

**Step 1: Write Create component**

The Create component manages the wizard state. Key structure:

```php
<?php

namespace App\Livewire\EmpathyMaps;

use App\Enums\BuyingStage;
use App\Models\EmpathyMap;
use App\Services\EmpathyMapSummaryGenerator;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Livewire\Attributes\Computed;
use Livewire\Component;

class Create extends Component
{
    // Step tracker
    public int $step = 1;

    // Step 1: Profile
    public ?int $templateId = null;
    public string $name = '';
    public string $persona_name = '';
    public string $age_range = '';
    public string $product = '';
    public string $market = '';
    public string $buying_stage = 'erstinformation';
    public string $data_sources = '';

    // Step 2: Sliders
    public int $trust = 3;
    public int $price_focus = 3;
    public int $risk_aversion = 3;
    public int $advice_need = 3;

    // Steps 3-4: Map fields — each is an array of {text, evidence}
    public array $sees = [];
    public array $hears = [];
    public array $says_does = [];
    public array $thinks_feels = [];

    // Step 5: Pain/Gain — array of {text, evidence, priority}
    public array $pains = [];
    public array $gains = [];

    // Step 6: Barriers + criteria
    public array $barriers = [];
    public array $decision_criteria = [];

    // Step 7
    public string $custom_notes = '';
    public bool $save_as_template = false;

    // Temporary input fields for adding custom items
    public string $customSees = '';
    public string $customHears = '';
    public string $customSaysDoes = '';
    public string $customThinksFeels = '';
    public string $customPains = '';
    public string $customGains = '';
    public string $customBarriers = '';
    public string $customCriterion = '';

    public function mount(): void
    {
        $templateId = request()->query('template');
        if ($templateId) {
            $this->loadTemplate((int) $templateId);
        }
    }

    #[Computed]
    public function availableTemplates(): Collection
    {
        return EmpathyMap::query()
            ->templatesFor(Auth::id())
            ->get();
    }

    public function loadTemplate(int $id): void
    {
        $template = EmpathyMap::query()
            ->where('is_template', true)
            ->where(function ($q) {
                $q->whereNull('user_id')
                    ->orWhere('user_id', Auth::id());
            })
            ->find($id);

        if (! $template) {
            return;
        }

        $this->templateId = $id;
        $this->persona_name = $template->persona_name;
        $this->age_range = $template->age_range ?? '';
        $this->product = $template->product ?? '';
        $this->market = $template->market ?? '';
        $this->buying_stage = $template->buying_stage?->value ?? 'erstinformation';
        $this->data_sources = $template->data_sources ?? '';
        $this->trust = $template->trust;
        $this->price_focus = $template->price_focus;
        $this->risk_aversion = $template->risk_aversion;
        $this->advice_need = $template->advice_need;
        $this->sees = $template->sees ?? [];
        $this->hears = $template->hears ?? [];
        $this->says_does = $template->says_does ?? [];
        $this->thinks_feels = $template->thinks_feels ?? [];
        $this->pains = $template->pains ?? [];
        $this->gains = $template->gains ?? [];
        $this->barriers = $template->barriers ?? [];
        $this->decision_criteria = $template->decision_criteria ?? [];
        $this->custom_notes = $template->custom_notes ?? '';
    }

    public function nextStep(): void
    {
        $this->validateStep();
        $this->step = min($this->step + 1, 7);
    }

    public function previousStep(): void
    {
        $this->step = max($this->step - 1, 1);
    }

    public function goToStep(int $step): void
    {
        if ($step < $this->step) {
            $this->step = $step;
        }
    }

    private function validateStep(): void
    {
        if ($this->step === 1) {
            $this->validate([
                'name' => ['required', 'string', 'max:255'],
                'persona_name' => ['required', 'string', 'max:255'],
                'buying_stage' => ['required', 'string', Rule::enum(BuyingStage::class)],
            ]);
        }
    }

    // --- Chip toggle methods ---

    public function toggleItem(string $field, string $text, string $evidence = 'annahme'): void
    {
        $items = &$this->$field;
        $index = collect($items)->search(fn ($item) => $item['text'] === $text);

        if ($index !== false) {
            array_splice($items, $index, 1);
        } else {
            $entry = ['text' => $text, 'evidence' => $evidence];
            if (in_array($field, ['pains', 'gains'])) {
                $entry['priority'] = count($items) + 1;
            }
            $items[] = $entry;
        }
    }

    public function updateEvidence(string $field, int $index, string $evidence): void
    {
        if (isset($this->{$field}[$index])) {
            $this->{$field}[$index]['evidence'] = $evidence;
        }
    }

    public function addCustomItem(string $field): void
    {
        $inputProp = 'custom'.ucfirst($field === 'says_does' ? 'SaysDoes' : ($field === 'thinks_feels' ? 'ThinksFeels' : ucfirst($field)));

        // Map field names to custom input property names
        $propMap = [
            'sees' => 'customSees',
            'hears' => 'customHears',
            'says_does' => 'customSaysDoes',
            'thinks_feels' => 'customThinksFeels',
            'pains' => 'customPains',
            'gains' => 'customGains',
            'barriers' => 'customBarriers',
            'decision_criteria' => 'customCriterion',
        ];

        $prop = $propMap[$field] ?? null;
        if (! $prop || empty(trim($this->$prop))) {
            return;
        }

        $text = trim($this->$prop);
        $entry = ['text' => $text, 'evidence' => 'annahme'];

        if (in_array($field, ['pains', 'gains'])) {
            $entry['priority'] = count($this->$field) + 1;
        }
        if ($field === 'decision_criteria') {
            $entry = ['text' => $text, 'weight' => 3];
        }

        $this->{$field}[] = $entry;
        $this->$prop = '';
    }

    public function removeItem(string $field, int $index): void
    {
        array_splice($this->{$field}, $index, 1);
        $this->{$field} = array_values($this->{$field});

        // Re-index priorities for pains/gains
        if (in_array($field, ['pains', 'gains'])) {
            foreach ($this->{$field} as $i => &$item) {
                $item['priority'] = $i + 1;
            }
        }
    }

    public function moveItem(string $field, int $index, string $direction): void
    {
        $items = $this->$field;
        $targetIndex = $direction === 'up' ? $index - 1 : $index + 1;

        if ($targetIndex < 0 || $targetIndex >= count($items)) {
            return;
        }

        [$items[$index], $items[$targetIndex]] = [$items[$targetIndex], $items[$index]];

        // Re-index priorities
        if (in_array($field, ['pains', 'gains'])) {
            foreach ($items as $i => &$item) {
                $item['priority'] = $i + 1;
            }
        }

        $this->$field = $items;
    }

    public function updateWeight(int $index, int $weight): void
    {
        if (isset($this->decision_criteria[$index])) {
            $this->decision_criteria[$index]['weight'] = $weight;
        }
    }

    // --- Save ---

    public function save(): void
    {
        $this->validateStep();

        $generator = app(EmpathyMapSummaryGenerator::class);

        $map = Auth::user()->empathyMaps()->create([
            'name' => $this->name,
            'persona_name' => $this->persona_name,
            'age_range' => $this->age_range ?: null,
            'product' => $this->product ?: null,
            'market' => $this->market ?: null,
            'buying_stage' => $this->buying_stage,
            'data_sources' => $this->data_sources ?: null,
            'trust' => $this->trust,
            'price_focus' => $this->price_focus,
            'risk_aversion' => $this->risk_aversion,
            'advice_need' => $this->advice_need,
            'sees' => $this->sees,
            'hears' => $this->hears,
            'says_does' => $this->says_does,
            'thinks_feels' => $this->thinks_feels,
            'pains' => $this->pains,
            'gains' => $this->gains,
            'barriers' => $this->barriers,
            'decision_criteria' => $this->decision_criteria,
            'custom_notes' => $this->custom_notes ?: null,
            'is_template' => false,
        ]);

        $summary = $generator->generate($map);
        $map->update([
            'generated_summary' => json_encode($summary, JSON_UNESCAPED_UNICODE),
        ]);

        if ($this->save_as_template) {
            $templateData = $map->toArray();
            unset($templateData['id'], $templateData['created_at'], $templateData['updated_at'], $templateData['generated_summary'], $templateData['ai_analysis']);
            $templateData['is_template'] = true;
            $templateData['name'] = $this->name.' (Template)';
            EmpathyMap::create($templateData);
        }

        $this->redirect(route('empathy-maps.show', $map), navigate: true);
    }

    public function render(): View
    {
        return view('livewire.empathy-maps.create');
    }
}
```

**Step 2: Write Create view**

Create `resources/views/livewire/empathy-maps/create.blade.php`. Structure:

1. **Progress bar** at top showing steps 1-7 with current step highlighted
2. **Step content** wrapped in conditional `@if($step === N)` blocks
3. **Navigation buttons** at bottom (Zurück / Weiter / Speichern on step 7)

The view should use these Flux components:
- `flux:input` for text fields
- `flux:select` for buying_stage and template selection
- `flux:textarea` for custom_notes
- Range inputs (standard HTML `<input type="range">`) for sliders since Flux doesn't have a range component
- Custom chip buttons (like `x-belief-chips` pattern) for map field selections
- `flux:badge` for evidence level indicators
- `flux:button` for navigation

For the chip selection (Steps 3-6), define the predefined options arrays in the view using `@php` blocks — take the exact option strings from `docs/empathie/Empathy Generator.html` (lines 593-683). Each chip is a button that calls `wire:click="toggleItem('sees', 'option text')"`. Selected chips get active styling.

For each selected item, show a small evidence dropdown (beobachtet/wahrscheinlich/annahme) with `wire:change="updateEvidence('field', index, $event.target.value)"`.

For Step 5 (Pain/Gain), add move up/down buttons calling `wire:click="moveItem('pains', index, 'up')"`. Mark top 3 visually.

For Step 6 (Decision Criteria), each criterion gets a range slider for weight (1-5).

For Step 7 (Review), display a read-only summary of all entered data, a `flux:checkbox` for "Als Template speichern", and a "Speichern" button calling `wire:click="save"`.

**Step 3: Verify page renders**

Navigate to `/empathy-maps/create` in browser. The wizard should display Step 1.

**Step 4: Run Pint and commit**

```bash
php.bat vendor/bin/pint --dirty --format agent
git add app/Livewire/EmpathyMaps/Create.php resources/views/livewire/empathy-maps/create.blade.php
git commit -m "feat(empathy): add Create wizard component with all 7 steps"
```

---

## Task 8: Edit Component

**Files:**
- Create: `app/Livewire/EmpathyMaps/Edit.php`
- Create: `resources/views/livewire/empathy-maps/edit.blade.php`

**Step 1: Write Edit component**

The Edit component extends the same logic as Create, but loads an existing map in `mount()`:

```php
<?php

namespace App\Livewire\EmpathyMaps;

use App\Enums\BuyingStage;
use App\Models\EmpathyMap;
use App\Services\EmpathyMapSummaryGenerator;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Livewire\Component;

class Edit extends Component
{
    public EmpathyMap $empathyMap;

    // All the same properties as Create...
    public int $step = 1;
    public string $name = '';
    public string $persona_name = '';
    public string $age_range = '';
    public string $product = '';
    public string $market = '';
    public string $buying_stage = 'erstinformation';
    public string $data_sources = '';
    public int $trust = 3;
    public int $price_focus = 3;
    public int $risk_aversion = 3;
    public int $advice_need = 3;
    public array $sees = [];
    public array $hears = [];
    public array $says_does = [];
    public array $thinks_feels = [];
    public array $pains = [];
    public array $gains = [];
    public array $barriers = [];
    public array $decision_criteria = [];
    public string $custom_notes = '';
    public bool $save_as_template = false;

    // Custom input properties (same as Create)
    public string $customSees = '';
    public string $customHears = '';
    public string $customSaysDoes = '';
    public string $customThinksFeels = '';
    public string $customPains = '';
    public string $customGains = '';
    public string $customBarriers = '';
    public string $customCriterion = '';

    public function mount(EmpathyMap $empathyMap): void
    {
        if ($empathyMap->user_id !== Auth::id()) {
            abort(403);
        }

        $this->empathyMap = $empathyMap;
        $this->name = $empathyMap->name;
        $this->persona_name = $empathyMap->persona_name;
        $this->age_range = $empathyMap->age_range ?? '';
        $this->product = $empathyMap->product ?? '';
        $this->market = $empathyMap->market ?? '';
        $this->buying_stage = $empathyMap->buying_stage?->value ?? 'erstinformation';
        $this->data_sources = $empathyMap->data_sources ?? '';
        $this->trust = $empathyMap->trust;
        $this->price_focus = $empathyMap->price_focus;
        $this->risk_aversion = $empathyMap->risk_aversion;
        $this->advice_need = $empathyMap->advice_need;
        $this->sees = $empathyMap->sees ?? [];
        $this->hears = $empathyMap->hears ?? [];
        $this->says_does = $empathyMap->says_does ?? [];
        $this->thinks_feels = $empathyMap->thinks_feels ?? [];
        $this->pains = $empathyMap->pains ?? [];
        $this->gains = $empathyMap->gains ?? [];
        $this->barriers = $empathyMap->barriers ?? [];
        $this->decision_criteria = $empathyMap->decision_criteria ?? [];
        $this->custom_notes = $empathyMap->custom_notes ?? '';
    }

    // All the same methods as Create: nextStep, previousStep, goToStep,
    // validateStep, toggleItem, updateEvidence, addCustomItem, removeItem,
    // moveItem, updateWeight

    // Use a trait or copy the methods from Create. Consider extracting
    // shared wizard logic into a trait: App\Livewire\EmpathyMaps\Concerns\HasWizardSteps

    public function save(): void
    {
        $this->validateStep();

        $generator = app(EmpathyMapSummaryGenerator::class);

        $this->empathyMap->update([
            'name' => $this->name,
            'persona_name' => $this->persona_name,
            'age_range' => $this->age_range ?: null,
            'product' => $this->product ?: null,
            'market' => $this->market ?: null,
            'buying_stage' => $this->buying_stage,
            'data_sources' => $this->data_sources ?: null,
            'trust' => $this->trust,
            'price_focus' => $this->price_focus,
            'risk_aversion' => $this->risk_aversion,
            'advice_need' => $this->advice_need,
            'sees' => $this->sees,
            'hears' => $this->hears,
            'says_does' => $this->says_does,
            'thinks_feels' => $this->thinks_feels,
            'pains' => $this->pains,
            'gains' => $this->gains,
            'barriers' => $this->barriers,
            'decision_criteria' => $this->decision_criteria,
            'custom_notes' => $this->custom_notes ?: null,
        ]);

        $summary = $generator->generate($this->empathyMap->fresh());
        $this->empathyMap->update([
            'generated_summary' => json_encode($summary, JSON_UNESCAPED_UNICODE),
        ]);

        $this->redirect(route('empathy-maps.show', $this->empathyMap), navigate: true);
    }

    public function render(): View
    {
        return view('livewire.empathy-maps.edit');
    }
}
```

**Implementation note:** To avoid duplicating all the wizard methods between Create and Edit, extract the shared logic into a trait `app/Livewire/EmpathyMaps/Concerns/HasWizardSteps.php` containing: `nextStep`, `previousStep`, `goToStep`, `validateStep`, `toggleItem`, `updateEvidence`, `addCustomItem`, `removeItem`, `moveItem`, `updateWeight`, and all the `$custom*` properties. Both Create and Edit `use HasWizardSteps`.

**Step 2: Write Edit view**

The edit view (`resources/views/livewire/empathy-maps/edit.blade.php`) is identical to `create.blade.php` except:
- Page title: "Empathy Map bearbeiten" instead of "Neue Empathy Map"
- The form action points to the existing map

The simplest approach: make the create view accept a `$mode` variable and reuse it. Or just duplicate the view file with the different title. Choose the approach that matches the project convention (Scripts has separate create.blade.php and edit.blade.php).

**Step 3: Run Pint and commit**

```bash
php.bat vendor/bin/pint --dirty --format agent
git add app/Livewire/EmpathyMaps/Edit.php app/Livewire/EmpathyMaps/Concerns/HasWizardSteps.php resources/views/livewire/empathy-maps/edit.blade.php
git commit -m "feat(empathy): add Edit component with shared wizard trait"
```

---

## Task 9: Show Component + Classic Empathy Map Visualization

**Files:**
- Create: `app/Livewire/EmpathyMaps/Show.php`
- Create: `resources/views/livewire/empathy-maps/show.blade.php`

**Step 1: Write Show component**

```php
<?php

namespace App\Livewire\EmpathyMaps;

use App\Models\EmpathyMap;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;
use Livewire\Component;
use Symfony\Component\HttpFoundation\StreamedResponse;

class Show extends Component
{
    public EmpathyMap $empathyMap;

    public function mount(EmpathyMap $empathyMap): void
    {
        if ($empathyMap->user_id !== Auth::id()) {
            abort(403);
        }

        $this->empathyMap = $empathyMap;
    }

    public function getSummaryProperty(): ?array
    {
        if (! $this->empathyMap->generated_summary) {
            return null;
        }

        return json_decode($this->empathyMap->generated_summary, true);
    }

    public function exportJson(): StreamedResponse
    {
        $data = [
            'created_at' => $this->empathyMap->created_at->toIso8601String(),
            'input' => $this->empathyMap->only([
                'name', 'persona_name', 'age_range', 'product', 'market',
                'buying_stage', 'data_sources', 'trust', 'price_focus',
                'risk_aversion', 'advice_need', 'sees', 'hears', 'says_does',
                'thinks_feels', 'pains', 'gains', 'barriers', 'decision_criteria',
                'custom_notes',
            ]),
            'generated' => $this->summary,
            'ai_analysis' => $this->empathyMap->ai_analysis,
        ];

        $filename = str($this->empathyMap->persona_name)
            ->slug()
            ->append('-empathy-map.json')
            ->toString();

        return response()->streamDownload(function () use ($data) {
            echo json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
        }, $filename, ['Content-Type' => 'application/json']);
    }

    public function render(): View
    {
        return view('livewire.empathy-maps.show');
    }
}
```

**Step 2: Write Show view with classic empathy map visualization**

Create `resources/views/livewire/empathy-maps/show.blade.php`. This is the most complex view. Structure:

**A) Profi-Header** — Card with persona info, product, market, buying stage, data sources, date.

**B) Stat cards** — 4-column grid showing trust, price_focus, risk_aversion, advice_need with `EmpathyMap::scoreLabel()`.

**C) Classic Empathy Map cross-layout** — This is the signature visualization.

CSS approach for the cross-layout:
```html
<div class="relative mx-auto aspect-square max-w-3xl">
    {{-- Outer border --}}
    <div class="absolute inset-0 rounded-2xl border border-zinc-700 overflow-hidden">

        {{-- Diagonal lines via SVG --}}
        <svg class="absolute inset-0 w-full h-full" preserveAspectRatio="none">
            <line x1="0" y1="0" x2="100%" y2="100%" stroke="currentColor" class="text-zinc-700" stroke-width="1"/>
            <line x1="100%" y1="0" x2="0" y2="100%" stroke="currentColor" class="text-zinc-700" stroke-width="1"/>
        </svg>

        {{-- Center persona avatar --}}
        <div class="absolute left-1/2 top-1/2 -translate-x-1/2 -translate-y-1/2 z-10">
            <div class="flex size-20 items-center justify-center rounded-full bg-zinc-800 border-2 border-zinc-600">
                <span class="text-2xl font-bold text-zinc-300">
                    {{ strtoupper(substr($empathyMap->persona_name, 0, 2)) }}
                </span>
            </div>
        </div>

        {{-- Top: Denkt & Fühlt --}}
        <div class="absolute top-0 left-1/2 -translate-x-1/2 w-3/5 pt-4 pb-16 text-center">
            <flux:badge color="red" size="sm" class="mb-3">Denkt & Fühlt</flux:badge>
            <div class="space-y-1.5 text-sm text-zinc-300">
                @foreach($empathyMap->thinks_feels ?? [] as $item)
                    <p class="border-l-2 {{ evidence_border_class($item['evidence']) }} pl-2 text-left mx-auto max-w-xs">
                        {{ $item['text'] }}
                    </p>
                @endforeach
            </div>
        </div>

        {{-- Left: Hört --}}
        <div class="absolute left-0 top-1/2 -translate-y-1/2 w-2/5 pl-4 pr-16 text-left">
            <flux:badge color="green" size="sm" class="mb-3">Hört</flux:badge>
            <!-- items -->
        </div>

        {{-- Right: Sieht --}}
        <div class="absolute right-0 top-1/2 -translate-y-1/2 w-2/5 pr-4 pl-16 text-right">
            <flux:badge color="blue" size="sm" class="mb-3">Sieht</flux:badge>
            <!-- items -->
        </div>

        {{-- Bottom: Sagt & Tut --}}
        <div class="absolute bottom-0 left-1/2 -translate-x-1/2 w-3/5 pb-4 pt-16 text-center">
            <flux:badge color="blue" size="sm" class="mb-3">Sagt & Tut</flux:badge>
            <!-- items -->
        </div>
    </div>
</div>
```

**D) Pain/Gain** — Two cards below the map, side by side. Pain (red accent) and Gain (green accent). Top 3 items get a numbered badge.

**E) Barriers & Criteria** — Two-column layout. Barriers as list with evidence badges. Criteria as bars with weight visualization.

**F) Summary section** — The generated summary text, key insights as list items, approach recommendations, and donts.

**G) AI Analysis section** — "AI-Analyse generieren" button (placeholder, implemented in Task 12). If `ai_analysis` exists, show 3 cards: Marketing, Vertrieb, Produkt.

**H) Action bar** — Buttons: Bearbeiten (link to edit), JSON exportieren (`wire:click="exportJson"`), Zurück (link to index).

**Step 3: Run Pint and commit**

```bash
php.bat vendor/bin/pint --dirty --format agent
git add app/Livewire/EmpathyMaps/Show.php resources/views/livewire/empathy-maps/show.blade.php
git commit -m "feat(empathy): add Show component with classic empathy map visualization"
```

---

## Task 10: Seeder

**Files:**
- Create: `database/seeders/EmpathyMapSeeder.php`
- Modify: `database/seeders/DatabaseSeeder.php`

**Step 1: Create seeder**

Run: `php.bat artisan make:seeder EmpathyMapSeeder --no-interaction`

**Step 2: Write seeder**

Port the 6 template definitions from `docs/empathie/Empathy Generator.html` (lines 686-806) into the seeder. Each template creates an `EmpathyMap` with `user_id = null`, `is_template = true`, `template_key = 'key'`.

```php
<?php

namespace Database\Seeders;

use App\Models\EmpathyMap;
use Illuminate\Database\Seeder;

class EmpathyMapSeeder extends Seeder
{
    public function run(): void
    {
        $templates = $this->templates();

        foreach ($templates as $template) {
            EmpathyMap::updateOrCreate(
                ['template_key' => $template['template_key']],
                $template,
            );
        }
    }

    /** @return array<int, array<string, mixed>> */
    private function templates(): array
    {
        return [
            [
                'template_key' => 'skeptisch-privat',
                'name' => 'Skeptischer Privatkunde',
                'persona_name' => 'Skeptischer Privatkunde',
                'age_range' => '35–55, verantwortungsbewusst',
                'product' => 'Neuwagen / größere Anschaffung',
                'market' => 'B2C / Automobil',
                'buying_stage' => 'vergleich',
                'trust' => 2,
                'price_focus' => 4,
                'risk_aversion' => 5,
                'advice_need' => 4,
                'sees' => [
                    ['text' => 'viele ähnliche Angebote', 'evidence' => 'annahme'],
                    ['text' => 'aggressive Werbeversprechen', 'evidence' => 'annahme'],
                    ['text' => 'starken Wettbewerbsvergleich', 'evidence' => 'annahme'],
                    ['text' => 'Bewertungen und Sterne', 'evidence' => 'annahme'],
                ],
                'hears' => [
                    ['text' => 'Freunde warnen vor Fehlkäufen', 'evidence' => 'annahme'],
                    ['text' => 'Verkäufer übertreiben oft', 'evidence' => 'annahme'],
                    ['text' => 'man sollte hart verhandeln', 'evidence' => 'annahme'],
                    ['text' => 'Online-Bewertungen beeinflussen stark', 'evidence' => 'annahme'],
                ],
                'says_does' => [
                    ['text' => 'vergleicht lange', 'evidence' => 'annahme'],
                    ['text' => 'stellt viele Detailfragen', 'evidence' => 'annahme'],
                    ['text' => 'will Bedenkzeit', 'evidence' => 'annahme'],
                    ['text' => 'vermeidet zu schnelle Zusagen', 'evidence' => 'annahme'],
                ],
                'thinks_feels' => [
                    ['text' => 'ich will keinen Fehler machen', 'evidence' => 'annahme'],
                    ['text' => 'ich will nicht über den Tisch gezogen werden', 'evidence' => 'annahme'],
                    ['text' => 'ich brauche Sicherheit', 'evidence' => 'annahme'],
                    ['text' => 'ich will später nichts bereuen', 'evidence' => 'annahme'],
                ],
                'pains' => [
                    ['text' => 'Angst vor Fehlentscheidung', 'evidence' => 'annahme', 'priority' => 1],
                    ['text' => 'Misstrauen gegenüber Verkäufern', 'evidence' => 'annahme', 'priority' => 2],
                    ['text' => 'zu wenig Transparenz', 'evidence' => 'annahme', 'priority' => 3],
                    ['text' => 'unsichere Folgekosten', 'evidence' => 'annahme', 'priority' => 4],
                ],
                'gains' => [
                    ['text' => 'Sicherheit und Transparenz', 'evidence' => 'annahme', 'priority' => 1],
                    ['text' => 'klare und faire Entscheidung', 'evidence' => 'annahme', 'priority' => 2],
                    ['text' => 'gutes Gefühl nach dem Kauf', 'evidence' => 'annahme', 'priority' => 3],
                    ['text' => 'langfristiger Nutzen', 'evidence' => 'annahme', 'priority' => 4],
                ],
                'barriers' => [],
                'decision_criteria' => [],
                'custom_notes' => 'Reagiert schlecht auf Druck. Vertrauen entsteht durch Ehrlichkeit, Vergleichbarkeit und nachvollziehbare Argumente.',
                'is_template' => true,
                'user_id' => null,
            ],
            // ... 5 more templates following the same structure
            // Copy data from docs/empathie/Empathy Generator.html lines 707-806
            // Keys: preisfokus-privat, qualitaet-privat, b2b-einkauf,
            //        geschaeftsfuehrer-kmu, early-adopter
        ];
    }
}
```

**Important:** Port all 6 templates completely from the HTML file. Each template has unique slider values, selected chips, and custom_notes.

**Step 3: Register seeder in DatabaseSeeder**

Add `EmpathyMapSeeder::class` to the `$this->call([...])` array in `database/seeders/DatabaseSeeder.php`.

**Step 4: Run seeder**

Run: `php.bat artisan db:seed --class=EmpathyMapSeeder`
Expected: 6 templates created.

**Step 5: Run Pint and commit**

```bash
php.bat vendor/bin/pint --dirty --format agent
git add database/seeders/EmpathyMapSeeder.php database/seeders/DatabaseSeeder.php
git commit -m "feat(empathy): add seeder with 6 predefined empathy map templates"
```

---

## Task 11: Feature Tests

**Files:**
- Create: `tests/Feature/EmpathyMaps/IndexTest.php`
- Create: `tests/Feature/EmpathyMaps/CreateTest.php`
- Create: `tests/Feature/EmpathyMaps/EditTest.php`
- Create: `tests/Feature/EmpathyMaps/ShowTest.php`
- Create: `tests/Feature/EmpathyMaps/DeleteTest.php`
- Create: `tests/Feature/EmpathyMaps/TemplateTest.php`

**Step 1: Create test files**

Run:
```bash
php.bat artisan make:test EmpathyMaps/IndexTest --pest --no-interaction
php.bat artisan make:test EmpathyMaps/CreateTest --pest --no-interaction
php.bat artisan make:test EmpathyMaps/ShowTest --pest --no-interaction
php.bat artisan make:test EmpathyMaps/DeleteTest --pest --no-interaction
php.bat artisan make:test EmpathyMaps/TemplateTest --pest --no-interaction
```

**Step 2: Write IndexTest**

```php
<?php

use App\Models\EmpathyMap;
use App\Models\User;

beforeEach(function () {
    $this->user = User::factory()->create();
    $this->actingAs($this->user);
});

test('index page renders', function () {
    $this->get(route('empathy-maps.index'))->assertOk();
});

test('index shows only own maps', function () {
    $ownMap = EmpathyMap::factory()->forUser($this->user)->create(['name' => 'Meine Map']);
    $otherMap = EmpathyMap::factory()->create(['name' => 'Andere Map']);

    $this->get(route('empathy-maps.index'))
        ->assertSee('Meine Map')
        ->assertDontSee('Andere Map');
});

test('index requires authentication', function () {
    auth()->logout();
    $this->get(route('empathy-maps.index'))->assertRedirect(route('login'));
});
```

**Step 3: Write CreateTest**

```php
<?php

use App\Models\EmpathyMap;
use App\Models\User;
use Livewire\Livewire;

beforeEach(function () {
    $this->user = User::factory()->create();
    $this->actingAs($this->user);
});

test('create page renders', function () {
    $this->get(route('empathy-maps.create'))->assertOk();
});

test('wizard validates step 1 required fields', function () {
    Livewire::test(\App\Livewire\EmpathyMaps\Create::class)
        ->set('name', '')
        ->set('persona_name', '')
        ->call('nextStep')
        ->assertHasErrors(['name', 'persona_name']);
});

test('wizard advances to next step on valid input', function () {
    Livewire::test(\App\Livewire\EmpathyMaps\Create::class)
        ->set('name', 'Test Map')
        ->set('persona_name', 'Test Persona')
        ->call('nextStep')
        ->assertSet('step', 2);
});

test('wizard saves empathy map', function () {
    Livewire::test(\App\Livewire\EmpathyMaps\Create::class)
        ->set('name', 'Meine Test Map')
        ->set('persona_name', 'Martin')
        ->set('buying_stage', 'vergleich')
        ->set('trust', 2)
        ->set('price_focus', 4)
        ->set('sees', [['text' => 'viele Angebote', 'evidence' => 'beobachtet']])
        ->set('pains', [['text' => 'Angst', 'evidence' => 'annahme', 'priority' => 1]])
        ->call('save')
        ->assertRedirect();

    $map = EmpathyMap::where('name', 'Meine Test Map')->first();
    expect($map)->not->toBeNull()
        ->and($map->persona_name)->toBe('Martin')
        ->and($map->trust)->toBe(2)
        ->and($map->generated_summary)->not->toBeNull();
});

test('toggle item adds and removes from field', function () {
    Livewire::test(\App\Livewire\EmpathyMaps\Create::class)
        ->call('toggleItem', 'sees', 'viele ähnliche Angebote')
        ->assertCount('sees', 1)
        ->call('toggleItem', 'sees', 'viele ähnliche Angebote')
        ->assertCount('sees', 0);
});

test('loads template data on mount with query param', function () {
    $template = EmpathyMap::factory()->template()->create([
        'persona_name' => 'Template Persona',
        'trust' => 1,
    ]);

    Livewire::withQueryParams(['template' => $template->id])
        ->test(\App\Livewire\EmpathyMaps\Create::class)
        ->assertSet('persona_name', 'Template Persona')
        ->assertSet('trust', 1);
});
```

**Step 4: Write ShowTest**

```php
<?php

use App\Models\EmpathyMap;
use App\Models\User;

beforeEach(function () {
    $this->user = User::factory()->create();
    $this->actingAs($this->user);
});

test('show page renders for own map', function () {
    $map = EmpathyMap::factory()->forUser($this->user)->create();
    $this->get(route('empathy-maps.show', $map))->assertOk();
});

test('show page returns 403 for other users map', function () {
    $map = EmpathyMap::factory()->create();
    $this->get(route('empathy-maps.show', $map))->assertForbidden();
});

test('show page displays persona name', function () {
    $map = EmpathyMap::factory()->forUser($this->user)->create([
        'persona_name' => 'Martin der Skeptiker',
    ]);

    $this->get(route('empathy-maps.show', $map))
        ->assertSee('Martin der Skeptiker');
});
```

**Step 5: Write DeleteTest**

```php
<?php

use App\Models\EmpathyMap;
use App\Models\User;
use Livewire\Livewire;

beforeEach(function () {
    $this->user = User::factory()->create();
    $this->actingAs($this->user);
});

test('user can delete own map', function () {
    $map = EmpathyMap::factory()->forUser($this->user)->create();

    Livewire::test(\App\Livewire\EmpathyMaps\Index::class)
        ->call('delete', $map->id);

    expect(EmpathyMap::find($map->id))->toBeNull();
});

test('user cannot delete other users map', function () {
    $map = EmpathyMap::factory()->create();

    Livewire::test(\App\Livewire\EmpathyMaps\Index::class)
        ->call('delete', $map->id);

    expect(EmpathyMap::find($map->id))->not->toBeNull();
});
```

**Step 6: Write TemplateTest**

```php
<?php

use App\Models\EmpathyMap;
use App\Models\User;
use Livewire\Livewire;

beforeEach(function () {
    $this->user = User::factory()->create();
    $this->actingAs($this->user);
});

test('save as template creates a template copy', function () {
    Livewire::test(\App\Livewire\EmpathyMaps\Create::class)
        ->set('name', 'Original Map')
        ->set('persona_name', 'Test Persona')
        ->set('save_as_template', true)
        ->call('save')
        ->assertRedirect();

    expect(EmpathyMap::where('is_template', true)->where('user_id', $this->user->id)->count())->toBe(1);
    expect(EmpathyMap::where('is_template', false)->where('user_id', $this->user->id)->count())->toBe(1);
});

test('predefined templates are visible to all users', function () {
    $template = EmpathyMap::factory()->template()->create([
        'template_key' => 'test-template',
    ]);

    Livewire::test(\App\Livewire\EmpathyMaps\Index::class)
        ->set('tab', 'templates')
        ->assertSee($template->name);
});

test('user cannot delete predefined template', function () {
    $template = EmpathyMap::factory()->template()->create([
        'template_key' => 'predefined',
    ]);

    Livewire::test(\App\Livewire\EmpathyMaps\Index::class)
        ->call('delete', $template->id);

    expect(EmpathyMap::find($template->id))->not->toBeNull();
});
```

**Step 7: Run all tests**

Run: `php.bat artisan test --compact --filter=EmpathyMaps`
Expected: All tests PASS.

**Step 8: Run Pint and commit**

```bash
php.bat vendor/bin/pint --dirty --format agent
git add tests/Feature/EmpathyMaps/ tests/Unit/EmpathyMapSummaryGeneratorTest.php
git commit -m "test(empathy): add feature and unit tests for empathy map generator"
```

---

## Task 12: AI Analysis Integration

**Files:**
- Modify: `app/Livewire/EmpathyMaps/Show.php`
- Modify: `resources/views/livewire/empathy-maps/show.blade.php`

**Step 1: Add AI analysis method to Show component**

Check how Scripts handle AI generation — look at `app/Jobs/GenerateScriptStage.php` or similar for the Prism integration pattern. Then add to Show.php:

```php
public bool $generating = false;

public function generateAiAnalysis(): void
{
    $this->generating = true;

    try {
        $summary = json_decode($this->empathyMap->generated_summary, true);

        $prompt = $this->buildAnalysisPrompt($this->empathyMap, $summary);

        // Use existing Prism integration pattern from the project
        $response = Prism::text()
            ->using(/* provider, model from AiProviderService */)
            ->withSystemPrompt('Du bist ein Experte für Kundenpsychologie, Marketing und Vertrieb.')
            ->withPrompt($prompt)
            ->asJson()
            ->generate();

        $analysis = json_decode($response->text, true);

        $this->empathyMap->update(['ai_analysis' => $analysis]);
        $this->empathyMap->refresh();
    } finally {
        $this->generating = false;
    }
}

private function buildAnalysisPrompt(EmpathyMap $map, ?array $summary): string
{
    // Build a structured prompt with all map data asking for
    // marketing, vertrieb, produkt recommendations
    // Return JSON format: {"marketing": [...], "vertrieb": [...], "produkt": [...]}
}
```

**Step 2: Add AI section to Show view**

Add below the summary section:
- A divider
- "AI-Analyse" heading
- If no `ai_analysis`: Button "AI-Analyse generieren" with `wire:click="generateAiAnalysis"` and loading state
- If `ai_analysis` exists: 3 cards (Marketing / Vertrieb / Produkt) showing the recommendations
- "Erneut generieren" button to regenerate

**Step 3: Run Pint and commit**

```bash
php.bat vendor/bin/pint --dirty --format agent
git add app/Livewire/EmpathyMaps/Show.php resources/views/livewire/empathy-maps/show.blade.php
git commit -m "feat(empathy): add AI analysis generation on Show page"
```

---

## Task 13: Final Polish

**Step 1: Run all empathy map tests**

Run: `php.bat artisan test --compact --filter=EmpathyMap`
Expected: All tests PASS.

**Step 2: Run full test suite**

Run: `php.bat artisan test --compact`
Expected: No regressions.

**Step 3: Run Pint on all changed files**

Run: `php.bat vendor/bin/pint --dirty --format agent`

**Step 4: Manual verification checklist**

- [ ] Sidebar shows "Empathy Maps" link
- [ ] Index page loads, shows tabs (Meine Maps / Templates)
- [ ] Create wizard: all 7 steps navigate correctly
- [ ] Chips can be selected/deselected, evidence can be changed
- [ ] Pain/Gain items can be reordered
- [ ] Saving creates a map and redirects to Show
- [ ] Show page displays the classic empathy map visualization
- [ ] JSON export downloads correctly
- [ ] Edit loads existing data and saves changes
- [ ] Delete removes maps
- [ ] Templates appear and can create new maps
- [ ] "Als Template speichern" creates a user template
- [ ] Predefined templates cannot be deleted

**Step 5: Final commit**

```bash
git add -A
git commit -m "feat(empathy): complete empathy map generator with wizard, visualization, and AI"
```
