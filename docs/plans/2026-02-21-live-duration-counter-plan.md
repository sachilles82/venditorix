# Live Duration Counter Implementation Plan

> **For Claude:** REQUIRED SUB-SKILL: Use superpowers:executing-plans to implement this plan task-by-task.

**Goal:** Replace the skeleton in the benchmark duration row with a live counter that accurately tracks API call elapsed time using a server-stored `started_at` timestamp.

**Architecture:** Add `started_at` column to `benchmark_results`, set it in `RunBenchmarkModel` right before the API call, and use Alpine.js on the frontend to render a real-time counter derived from this timestamp. No skeletons in the duration row.

**Tech Stack:** Laravel 12, Livewire 4, Alpine.js, Pest 4

---

### Task 1: Migration — Add `started_at` to `benchmark_results`

**Files:**
- Create: `database/migrations/2026_02_21_XXXXXX_add_started_at_to_benchmark_results_table.php`

**Step 1: Create migration**

Run:
```bash
/c/Users/kinaf/.config/herd/bin/php.bat artisan make:migration add_started_at_to_benchmark_results_table --table=benchmark_results --no-interaction
```

**Step 2: Write migration content**

```php
public function up(): void
{
    Schema::table('benchmark_results', function (Blueprint $table) {
        $table->timestamp('started_at')->nullable()->after('status');
    });
}

public function down(): void
{
    Schema::table('benchmark_results', function (Blueprint $table) {
        $table->dropColumn('started_at');
    });
}
```

**Step 3: Run migration**

Run:
```bash
/c/Users/kinaf/.config/herd/bin/php.bat artisan migrate --no-interaction
```
Expected: "DONE" with the new migration applied.

**Step 4: Commit**

```bash
git add database/migrations/*add_started_at*
git commit -m "feat: add started_at column to benchmark_results"
```

---

### Task 2: Model — Update `BenchmarkResult`

**Files:**
- Modify: `app/Models/BenchmarkResult.php`

**Step 1: Write the failing test**

File: `tests/Feature/Jobs/RunBenchmarkModelTest.php`

Add to the existing `'generates benchmark result and scores quality'` test, after `$this->result->refresh();`:

```php
->and($this->result->started_at)->not->toBeNull()
```

**Step 2: Run test to verify it fails**

Run:
```bash
/c/Users/kinaf/.config/herd/bin/php.bat artisan test --compact --filter="generates benchmark result and scores quality"
```
Expected: FAIL — `started_at` is null because the job doesn't set it yet and the model doesn't have it in fillable/casts.

**Step 3: Update the model**

In `app/Models/BenchmarkResult.php`:

Add `'started_at'` to the `$fillable` array (after `'status'`).

Add `'started_at' => 'datetime'` to the `casts()` method return array.

**Step 4: Update the factory**

In `database/factories/BenchmarkResultFactory.php`, add to the `completed()` state:

```php
'started_at' => fake()->dateTimeBetween('-1 hour', '-1 minute'),
```

**Step 5: Commit**

```bash
git add app/Models/BenchmarkResult.php database/factories/BenchmarkResultFactory.php
git commit -m "feat: add started_at to BenchmarkResult model and factory"
```

---

### Task 3: Job — Set `started_at` before API call

**Files:**
- Modify: `app/Jobs/RunBenchmarkModel.php:42-43`
- Test: `tests/Feature/Jobs/RunBenchmarkModelTest.php`

**Step 1: Update the job**

In `app/Jobs/RunBenchmarkModel.php`, in the `handle()` method, insert `started_at` update right before the existing `$start = microtime(true);` line (line 43):

```php
$this->result->update(['started_at' => now()]);
```

This goes AFTER `resolveAgent()` (line 36-41) and BEFORE `$start = microtime(true)` (line 43). The `started_at` timestamp marks the exact moment the API call is about to fire.

**Step 2: Run the test**

Run:
```bash
/c/Users/kinaf/.config/herd/bin/php.bat artisan test --compact --filter="generates benchmark result and scores quality"
```
Expected: PASS — `started_at` is now set.

**Step 3: Run error test too**

Run:
```bash
/c/Users/kinaf/.config/herd/bin/php.bat artisan test --compact --filter="marks result as error"
```
Expected: PASS — error path doesn't touch `started_at`, which is fine (it stays null for errored results that fail before the API call).

**Step 4: Commit**

```bash
git add app/Jobs/RunBenchmarkModel.php
git commit -m "feat: set started_at timestamp before API call in benchmark job"
```

---

### Task 4: Blade — Replace duration skeleton with live counter

**Files:**
- Modify: `resources/views/livewire/benchmarks/show.blade.php:142-238` (the Dauer `<tr>`)

**Step 1: Write a test for the pending state**

File: `tests/Feature/Livewire/Benchmarks/ShowTest.php`

Add this test:

```php
it('shows 0,0s for pending results instead of skeleton', function () {
    $run = BenchmarkRun::factory()->create([
        'status' => BenchmarkRunStatus::Running,
    ]);
    BenchmarkResult::factory()->create([
        'benchmark_run_id' => $run->id,
        'status' => BenchmarkResultStatus::Pending,
    ]);

    Livewire::test(Show::class, ['benchmarkRun' => $run])
        ->assertSee('0,0s')
        ->assertDontSeeHtml('flux:skeleton');
});
```

**Step 2: Run test to verify it fails**

Run:
```bash
/c/Users/kinaf/.config/herd/bin/php.bat artisan test --compact --filter="shows 0,0s for pending results"
```
Expected: FAIL — currently the Dauer row shows a skeleton via `status-cell` partial.

**Step 3: Replace the Dauer row in the Blade template**

Replace the entire Dauer `<tr>` block (lines 164-238 in `show.blade.php`) — the `<tr x-show="metriken" ...>` containing `{{ __('Dauer') }}` — with:

```blade
{{-- Dauer row --}}
<tr x-show="metriken" x-collapse class="border-t border-zinc-100 dark:border-zinc-700/50">
    <td class="sticky left-0 z-10 bg-white px-4 py-2.5 text-left font-medium text-zinc-500 dark:bg-zinc-800 dark:text-zinc-400">
        {{ __('Dauer') }}
    </td>
    @foreach($this->selectedResults as $result)
        @if($result->status === \App\Enums\BenchmarkResultStatus::Completed)
            @php
                $isFastest = $result->duration_ms === $this->bestValues['duration'];
                $durationMultiplier = ($this->bestValues['duration'] && $this->bestValues['duration'] > 0) ? $result->duration_ms / $this->bestValues['duration'] : null;
            @endphp
            <td wire:key="duration-{{ $result->id }}" @class([
                'min-w-[180px] px-4 py-2.5 text-center text-zinc-900 dark:text-zinc-100',
                '!text-green-600 dark:!text-green-400' => $isFastest,
            ])>
                <span class="font-semibold">{{ number_format($result->duration_ms / 1000, 1, ',', '.') }}s</span>
                @if($durationMultiplier !== null)
                    <div class="mt-0.5">
                        @if($isFastest)
                            <span class="text-[10px] font-medium text-green-600 dark:text-green-400">{{ __('schnellste') }}</span>
                        @else
                            <span class="text-[10px] font-medium text-zinc-400 dark:text-zinc-500">{{ number_format($durationMultiplier, 1, ',', '.') }}x</span>
                        @endif
                    </div>
                @endif
            </td>
        @elseif($result->status === \App\Enums\BenchmarkResultStatus::Failed || $result->status === \App\Enums\BenchmarkResultStatus::Error)
            <td wire:key="duration-{{ $result->id }}" class="min-w-[180px] px-4 py-2.5 text-center">
                <span class="text-zinc-400 dark:text-zinc-500">&mdash;</span>
            </td>
        @elseif($result->started_at)
            {{-- Running with started_at: live counter from actual start time --}}
            <td wire:key="duration-{{ $result->id }}" class="min-w-[180px] px-4 py-2.5 text-center"
                x-data="{ start: {{ $result->started_at->getTimestampMs() }}, elapsed: 0, interval: null }"
                x-init="elapsed = (Date.now() - start) / 1000; interval = setInterval(() => elapsed = (Date.now() - start) / 1000, 100)"
                x-on:remove.window="clearInterval(interval)"
            >
                <span class="tabular-nums font-semibold text-amber-600 dark:text-amber-400" x-text="elapsed.toFixed(1).replace('.', ',') + 's'">0,0s</span>
            </td>
        @else
            {{-- Pending, no started_at yet: static 0,0s --}}
            <td wire:key="duration-{{ $result->id }}" class="min-w-[180px] px-4 py-2.5 text-center">
                <span class="tabular-nums font-semibold text-zinc-400 dark:text-zinc-500">0,0s</span>
            </td>
        @endif
    @endforeach
</tr>
```

Key changes:
- **Completed**: unchanged (final `duration_ms` with fastest highlight)
- **Failed/Error**: shows `—` dash
- **Running (has `started_at`)**: Alpine counter initialized from `$result->started_at->getTimestampMs()`, calculates real elapsed
- **Pending (no `started_at`)**: static gray `0,0s` — no skeleton

Note: `getTimestampMs()` is a Carbon method that returns Unix timestamp in milliseconds. If it's unavailable in the project's Carbon version, use `$result->started_at->valueOf()` or `(int) ($result->started_at->timestamp * 1000)` instead.

**Step 4: Run the test**

Run:
```bash
/c/Users/kinaf/.config/herd/bin/php.bat artisan test --compact --filter="shows 0,0s for pending results"
```
Expected: PASS

**Step 5: Run all Show tests**

Run:
```bash
/c/Users/kinaf/.config/herd/bin/php.bat artisan test --compact --filter="ShowTest"
```
Expected: All passing.

**Step 6: Commit**

```bash
git add resources/views/livewire/benchmarks/show.blade.php tests/Feature/Livewire/Benchmarks/ShowTest.php
git commit -m "feat: replace duration skeleton with live counter from started_at"
```

---

### Task 5: Test — Verify running counter uses started_at

**Files:**
- Modify: `tests/Feature/Livewire/Benchmarks/ShowTest.php`

**Step 1: Write test for running state with started_at**

```php
it('renders live counter for running results with started_at', function () {
    $run = BenchmarkRun::factory()->create([
        'status' => BenchmarkRunStatus::Running,
    ]);
    BenchmarkResult::factory()->create([
        'benchmark_run_id' => $run->id,
        'status' => BenchmarkResultStatus::Running,
        'started_at' => now()->subSeconds(5),
    ]);

    Livewire::test(Show::class, ['benchmarkRun' => $run])
        ->assertSeeHtml('x-data=')
        ->assertSee('Läuft');
});
```

**Step 2: Run test**

Run:
```bash
/c/Users/kinaf/.config/herd/bin/php.bat artisan test --compact --filter="renders live counter for running results"
```
Expected: PASS

**Step 3: Commit**

```bash
git add tests/Feature/Livewire/Benchmarks/ShowTest.php
git commit -m "test: add live counter rendering test for running results"
```

---

### Task 6: Lint and final verification

**Step 1: Run Pint**

```bash
/c/Users/kinaf/.config/herd/bin/php.bat vendor/bin/pint --dirty --format agent
```

Fix any formatting issues if reported.

**Step 2: Run full benchmark test suite**

```bash
/c/Users/kinaf/.config/herd/bin/php.bat artisan test --compact --filter="Benchmarks"
```
Expected: All pass.

**Step 3: Run job tests**

```bash
/c/Users/kinaf/.config/herd/bin/php.bat artisan test --compact --filter="RunBenchmarkModel"
```
Expected: All pass.

**Step 4: Commit any lint fixes**

```bash
git add -A
git commit -m "style: apply Pint formatting"
```
