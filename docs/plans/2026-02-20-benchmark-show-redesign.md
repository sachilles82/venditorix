# Benchmark Show Page Redesign — Implementation Plan

> **For Claude:** REQUIRED SUB-SKILL: Use superpowers:executing-plans to implement this plan task-by-task.

**Goal:** Replace the card grid on the benchmark show page with a metrics comparison table and accordion-style generated blocks for easier side-by-side model comparison.

**Architecture:** Add a `user_rating` column to `benchmark_results`. Update `Show.php` to sort results by quality, compute best-per-metric highlights, and expose a `rateResult` action. Replace the entire `show.blade.php` template with two sections: a horizontal comparison table (sticky label column, green-highlighted best values, inline star rating) and collapsible accordion items for generated A+B+C+D blocks.

**Tech Stack:** Livewire 4, Flux UI Pro, Tailwind CSS v4, Alpine.js (for accordion/star rating interactivity), Pest 4

---

### Task 1: Migration — Add `user_rating` column

**Files:**
- Create: `database/migrations/YYYY_MM_DD_HHMMSS_add_user_rating_to_benchmark_results_table.php`
- Modify: `app/Models/BenchmarkResult.php:15-43` (add to `$fillable` and `casts()`)
- Modify: `database/factories/BenchmarkResultFactory.php:22-46` (add `user_rating` to `completed()` state)

**Step 1: Create migration**

Run:
```bash
php artisan make:migration add_user_rating_to_benchmark_results_table --no-interaction
```

Then edit the generated file:

```php
public function up(): void
{
    Schema::table('benchmark_results', function (Blueprint $table) {
        $table->decimal('user_rating', 2, 1)->nullable()->after('quality_details');
    });
}

public function down(): void
{
    Schema::table('benchmark_results', function (Blueprint $table) {
        $table->dropColumn('user_rating');
    });
}
```

**Step 2: Run the migration**

Run: `php artisan migrate`
Expected: Migration succeeds

**Step 3: Update BenchmarkResult model**

In `app/Models/BenchmarkResult.php`:
- Add `'user_rating'` to `$fillable` array
- Add `'user_rating' => 'decimal:1'` to `casts()` return

**Step 4: Update factory**

In `database/factories/BenchmarkResultFactory.php`, add to the `completed()` state:
```php
'user_rating' => fake()->randomElement([null, 1.0, 1.5, 2.0, 2.5, 3.0, 3.5, 4.0, 4.5, 5.0]),
```

**Step 5: Run existing tests to verify no regression**

Run: `php artisan test --compact`
Expected: All pass

**Step 6: Commit**

```bash
git add database/migrations/*_add_user_rating_to_benchmark_results_table.php app/Models/BenchmarkResult.php database/factories/BenchmarkResultFactory.php
git commit -m "feat: add user_rating column to benchmark_results"
```

---

### Task 2: Show component — sorted results, best-value computation, and rateResult action

**Files:**
- Modify: `app/Livewire/Benchmarks/Show.php`
- Test: `tests/Feature/Livewire/Benchmarks/ShowTest.php`

**Step 1: Write failing tests for new behavior**

Append to `tests/Feature/Livewire/Benchmarks/ShowTest.php`:

```php
it('sorts results by quality_score desc then total_cost asc', function () {
    $run = BenchmarkRun::factory()->completed()->create(['user_id' => $this->user->id]);

    $lowQuality = BenchmarkResult::factory()->completed()->create([
        'benchmark_run_id' => $run->id,
        'quality_score' => 3.0,
        'total_cost' => 0.001,
    ]);
    $highQualityCheap = BenchmarkResult::factory()->completed()->create([
        'benchmark_run_id' => $run->id,
        'quality_score' => 5.0,
        'total_cost' => 0.002,
    ]);
    $highQualityExpensive = BenchmarkResult::factory()->completed()->create([
        'benchmark_run_id' => $run->id,
        'quality_score' => 5.0,
        'total_cost' => 0.050,
    ]);

    $component = Livewire::test(Show::class, ['benchmarkRun' => $run]);
    $results = $component->viewData('results') ?? invade($component->instance())->results();

    // Best quality first; among equal quality, cheapest first
    expect($results->pluck('id')->all())->toBe([
        $highQualityCheap->id,
        $highQualityExpensive->id,
        $lowQuality->id,
    ]);
});

it('computes best values per metric for highlighting', function () {
    $run = BenchmarkRun::factory()->completed()->create(['user_id' => $this->user->id]);

    BenchmarkResult::factory()->completed()->create([
        'benchmark_run_id' => $run->id,
        'prompt_tokens' => 1000,
        'completion_tokens' => 500,
        'total_cost' => 0.010,
        'duration_ms' => 20000,
        'quality_score' => 4.0,
    ]);
    BenchmarkResult::factory()->completed()->create([
        'benchmark_run_id' => $run->id,
        'prompt_tokens' => 2000,
        'completion_tokens' => 1000,
        'total_cost' => 0.002,
        'duration_ms' => 10000,
        'quality_score' => 5.0,
    ]);

    $component = Livewire::test(Show::class, ['benchmarkRun' => $run]);
    $bestValues = invade($component->instance())->bestValues();

    expect($bestValues['tokens'])->toBe(1500)
        ->and($bestValues['cost'])->toBe('0.002000')
        ->and($bestValues['duration'])->toBe(10000)
        ->and($bestValues['quality'])->toBe('5.0');
});

it('allows user to rate a result', function () {
    $run = BenchmarkRun::factory()->completed()->create(['user_id' => $this->user->id]);
    $result = BenchmarkResult::factory()->completed()->create(['benchmark_run_id' => $run->id]);

    Livewire::test(Show::class, ['benchmarkRun' => $run])
        ->call('rateResult', $result->id, 4.5);

    expect($result->fresh()->user_rating)->toBe('4.5');
});

it('rejects invalid rating values', function () {
    $run = BenchmarkRun::factory()->completed()->create(['user_id' => $this->user->id]);
    $result = BenchmarkResult::factory()->completed()->create(['benchmark_run_id' => $run->id]);

    Livewire::test(Show::class, ['benchmarkRun' => $run])
        ->call('rateResult', $result->id, 6.0);

    expect($result->fresh()->user_rating)->toBeNull();
});

it('prevents rating results from other users runs', function () {
    $otherRun = BenchmarkRun::factory()->completed()->create();
    $otherResult = BenchmarkResult::factory()->completed()->create(['benchmark_run_id' => $otherRun->id]);

    $myRun = BenchmarkRun::factory()->completed()->create(['user_id' => $this->user->id]);

    Livewire::test(Show::class, ['benchmarkRun' => $myRun])
        ->call('rateResult', $otherResult->id, 4.0);

    expect($otherResult->fresh()->user_rating)->toBeNull();
});
```

**Step 2: Run tests to verify they fail**

Run: `php artisan test --compact --filter="ShowTest"`
Expected: New tests fail (sort order wrong, `bestValues` method missing, `rateResult` missing)

**Step 3: Implement Show component changes**

Replace `app/Livewire/Benchmarks/Show.php` with:

```php
<?php

namespace App\Livewire\Benchmarks;

use App\Enums\BenchmarkResultStatus;
use App\Models\BenchmarkResult;
use App\Models\BenchmarkRun;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;
use Livewire\Attributes\Computed;
use Livewire\Component;

class Show extends Component
{
    public BenchmarkRun $benchmarkRun;

    public function mount(BenchmarkRun $benchmarkRun): void
    {
        abort_unless($benchmarkRun->user_id === Auth::id(), 403);
        $this->benchmarkRun = $benchmarkRun->load(['scenario.industry', 'scenario.product', 'results']);
    }

    #[Computed]
    public function results(): Collection
    {
        return $this->benchmarkRun->results()
            ->orderByDesc('quality_score')
            ->orderBy('total_cost')
            ->get();
    }

    /**
     * Compute the best (most desirable) value per metric across all completed results.
     *
     * @return array{tokens: int|null, cost: string|null, duration: int|null, quality: string|null}
     */
    #[Computed]
    public function bestValues(): array
    {
        $completed = $this->results->filter(
            fn (BenchmarkResult $r) => $r->status === BenchmarkResultStatus::Completed
        );

        return [
            'tokens' => $completed->min(fn (BenchmarkResult $r) => $r->prompt_tokens + $r->completion_tokens),
            'cost' => $completed->min('total_cost'),
            'duration' => $completed->min('duration_ms'),
            'quality' => $completed->max('quality_score'),
        ];
    }

    public function rateResult(int $resultId, float $rating): void
    {
        $result = BenchmarkResult::find($resultId);

        if (! $result || $result->benchmark_run_id !== $this->benchmarkRun->id) {
            return;
        }

        $validRatings = [0.5, 1.0, 1.5, 2.0, 2.5, 3.0, 3.5, 4.0, 4.5, 5.0];
        if (! in_array($rating, $validRatings, true)) {
            return;
        }

        $result->update(['user_rating' => $rating]);
        unset($this->results);
    }

    public function render(): View
    {
        return view('livewire.benchmarks.show');
    }
}
```

**Step 4: Run tests to verify they pass**

Run: `php artisan test --compact --filter="ShowTest"`
Expected: All pass

**Step 5: Commit**

```bash
git add app/Livewire/Benchmarks/Show.php tests/Feature/Livewire/Benchmarks/ShowTest.php
git commit -m "feat: add sorted results, best-value highlights, and user rating to Show"
```

---

### Task 3: Blade template — Metrics comparison table

**Files:**
- Modify: `resources/views/livewire/benchmarks/show.blade.php` (full rewrite)

**Prerequisite docs:** Before writing the template, check:
- `@tailwindcss-development` skill for Tailwind v4 patterns
- `@fluxui-development` skill for available Flux components (especially `<flux:accordion>`)
- `@livewire-development` skill for Alpine.js interactivity patterns

**Step 1: Replace `show.blade.php` with the metrics table section**

Replace the entire `show.blade.php` with the new two-section layout. The table section includes:
- Header row with model name, provider, AI quality badge
- Metric rows (Tokens, Kosten, Dauer) with green highlight on best value
- Quality check rows (checkmark/x)
- "Meine Wertung" row with interactive star rating (Alpine.js component)
- Sticky first column for horizontal scroll
- Running/error states handled inline

The star rating uses an Alpine component with 10 clickable half-star segments. Each star is split into left-half (x.0) and right-half (x.5). On click, calls `$wire.rateResult(resultId, rating)`.

Running models show a spinner cell spanning all metric rows. Error models show an error badge.

**Step 2: Add the accordion section for generated blocks**

Below the table, add accordion items (one per model, same sort order). Use Alpine.js `x-data="{ open: false }"` for toggle state. Each accordion header shows model name, provider, star rating, and quality score. Body shows A+B+C+D blocks with the existing color scheme.

**Step 3: Verify visually**

Open the benchmark show page in browser. Verify:
- Table renders with correct data
- Best values are highlighted green
- Star rating is clickable and persists
- Accordion opens/closes
- Running/error states render correctly

Run: `php artisan test --compact --filter="ShowTest"`
Expected: All existing + new tests pass

**Step 4: Run Pint**

Run: `vendor/bin/pint --dirty --format agent`

**Step 5: Commit**

```bash
git add resources/views/livewire/benchmarks/show.blade.php
git commit -m "feat: redesign benchmark show page with comparison table and accordion"
```

---

### Task 4: Template test coverage — verify table and accordion render correctly

**Files:**
- Modify: `tests/Feature/Livewire/Benchmarks/ShowTest.php`

**Step 1: Write tests for the new template structure**

```php
it('renders metrics comparison table with all completed results', function () {
    $run = BenchmarkRun::factory()->completed()->create(['user_id' => $this->user->id]);

    BenchmarkResult::factory()->completed()->create([
        'benchmark_run_id' => $run->id,
        'ai_provider' => 'anthropic',
        'ai_model' => 'claude-sonnet-4-5-20250929',
        'prompt_tokens' => 8000,
        'completion_tokens' => 2000,
        'total_cost' => 0.05,
        'duration_ms' => 30000,
        'quality_score' => 4.0,
    ]);
    BenchmarkResult::factory()->completed()->create([
        'benchmark_run_id' => $run->id,
        'ai_provider' => 'deepseek',
        'ai_model' => 'deepseek-chat',
        'prompt_tokens' => 6000,
        'completion_tokens' => 1000,
        'total_cost' => 0.002,
        'duration_ms' => 20000,
        'quality_score' => 5.0,
    ]);

    Livewire::test(Show::class, ['benchmarkRun' => $run])
        ->assertSee('Tokens')
        ->assertSee('Kosten')
        ->assertSee('Dauer')
        ->assertSee('Meine Wertung');
});

it('displays star rating for rated results', function () {
    $run = BenchmarkRun::factory()->completed()->create(['user_id' => $this->user->id]);
    BenchmarkResult::factory()->completed()->create([
        'benchmark_run_id' => $run->id,
        'user_rating' => 4.0,
    ]);

    Livewire::test(Show::class, ['benchmarkRun' => $run])
        ->assertSee('4.0');
});

it('renders accordion with generated blocks', function () {
    $run = BenchmarkRun::factory()->completed()->create(['user_id' => $this->user->id]);
    BenchmarkResult::factory()->completed()->create([
        'benchmark_run_id' => $run->id,
        'generated_blocks' => [
            ['block_type' => 'A', 'label' => 'Startsequenz', 'content' => 'Unique block A content here'],
            ['block_type' => 'B', 'label' => 'Brücke', 'content' => 'Unique block B content here'],
        ],
    ]);

    Livewire::test(Show::class, ['benchmarkRun' => $run])
        ->assertSee('Unique block A content here')
        ->assertSee('Unique block B content here');
});
```

**Step 2: Run all tests**

Run: `php artisan test --compact --filter="ShowTest"`
Expected: All pass

**Step 3: Commit**

```bash
git add tests/Feature/Livewire/Benchmarks/ShowTest.php
git commit -m "test: add coverage for metrics table and accordion on show page"
```

---

### Task 5: Final verification and cleanup

**Step 1: Run full test suite**

Run: `php artisan test --compact`
Expected: All pass

**Step 2: Run Pint on all changed files**

Run: `vendor/bin/pint --dirty --format agent`

**Step 3: Commit any formatting fixes**

```bash
git add -A && git commit -m "style: pint formatting"
```
(Only if there are changes)
