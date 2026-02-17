# Fix Script Generation Implementation Plan

> **For Claude:** REQUIRED SUB-SKILL: Use superpowers:executing-plans to implement this plan task-by-task.

**Goal:** Fix script generation by changing the default AI provider from non-existent `'claude'` to `'deepseek'`, and make the script status logic future-proof.

**Architecture:** Four config/data changes (config default, migration column default, factory default, .env.example) plus one logic fix in the GenerateScriptStage job. TDD approach — write failing test first, then fix.

**Tech Stack:** Laravel 12, Pest 4, Livewire 4, SQLite

---

### Task 1: Write failing test for provider resolution

**Files:**
- Modify: `tests/Feature/Scripts/FullFlowTest.php`

**Step 1: Add a test that proves the default provider fails**

Add this test at the end of `tests/Feature/Scripts/FullFlowTest.php`:

```php
test('script generation uses deepseek as default provider', function () {
    // Don't override config — use the application default
    $user = User::factory()->create();
    $this->actingAs($user);

    $script = Script::factory()->create([
        'user_id' => $user->id,
        'ai_provider' => config('ai.default'),
    ]);

    $stage = ScriptStage::factory()->create(['script_id' => $script->id]);

    $manager = app(\App\Services\Ai\AiProviderManager::class);

    // This should NOT throw — the default provider must be resolvable
    $provider = $manager->resolve($script->ai_provider);
    expect($provider)->toBeInstanceOf(\App\Contracts\AiProvider::class);
});
```

Add the missing imports at the top if needed: `use App\Models\ScriptStage;`

**Step 2: Run test to verify it fails**

Run: `php artisan test --compact --filter="script generation uses deepseek"`
Expected: FAIL with `InvalidArgumentException: AI provider [claude] is not supported`

---

### Task 2: Fix default AI provider in config and factory

**Files:**
- Modify: `config/ai.php:4`
- Modify: `database/factories/ScriptFactory.php:25`

**Step 1: Change config default**

In `config/ai.php` line 4, change:
```php
'default' => env('AI_PROVIDER', 'claude'),
```
to:
```php
'default' => env('AI_PROVIDER', 'deepseek'),
```

**Step 2: Change factory default**

In `database/factories/ScriptFactory.php` line 25, change:
```php
'ai_provider' => 'claude',
```
to:
```php
'ai_provider' => 'deepseek',
```

**Step 3: Run the new test to verify it passes**

Run: `php artisan test --compact --filter="script generation uses deepseek"`
Expected: PASS

**Step 4: Run all existing tests to check for regressions**

Run: `php artisan test --compact`
Expected: All tests pass

**Step 5: Commit**

```bash
git add config/ai.php database/factories/ScriptFactory.php tests/Feature/Scripts/FullFlowTest.php
git commit -m "fix: change default AI provider from 'claude' to 'deepseek'

The 'claude' provider was configured as default but had no implementing class,
causing GenerateScriptStage to throw InvalidArgumentException."
```

---

### Task 3: Add migration to change column default

**Files:**
- Create: `database/migrations/XXXX_change_scripts_ai_provider_default.php` (via artisan)

**Step 1: Create migration**

Run: `php artisan make:migration change_scripts_ai_provider_default --no-interaction`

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
        Schema::table('scripts', function (Blueprint $table) {
            $table->string('ai_provider')->default('deepseek')->change();
        });
    }

    public function down(): void
    {
        Schema::table('scripts', function (Blueprint $table) {
            $table->string('ai_provider')->default('claude')->change();
        });
    }
};
```

**Step 3: Run migration**

Run: `php artisan migrate --no-interaction`
Expected: Migration runs successfully

**Step 4: Run all tests**

Run: `php artisan test --compact`
Expected: All tests pass

**Step 5: Commit**

```bash
git add database/migrations/*change_scripts_ai_provider_default*
git commit -m "fix: change scripts.ai_provider column default to 'deepseek'"
```

---

### Task 4: Write failing test for script status logic

**Files:**
- Modify: `tests/Feature/Scripts/FullFlowTest.php`

**Step 1: Add test for status logic with multiple stages**

Add this test at the end of `tests/Feature/Scripts/FullFlowTest.php`:

```php
test('script stays draft when not all stages are generated', function () {
    config(['ai.default' => 'fake']);
    $user = User::factory()->create();
    $this->actingAs($user);

    $script = Script::factory()->generating()->create([
        'user_id' => $user->id,
        'ai_provider' => 'fake',
    ]);

    $stage1 = ScriptStage::factory()->create([
        'script_id' => $script->id,
        'stage_number' => 1,
        'status' => StageStatus::Pending,
    ]);
    $stage2 = ScriptStage::factory()->create([
        'script_id' => $script->id,
        'stage_number' => 2,
        'status' => StageStatus::Pending,
    ]);

    // Generate only stage 1
    $job = new GenerateScriptStage($stage1);
    $job->handle(app(\App\Services\Ai\AiProviderManager::class));

    $script->refresh();
    // Script should NOT be Complete because stage 2 is still pending
    expect($script->status)->toBe(ScriptStatus::Draft);

    // Now generate stage 2
    $job2 = new GenerateScriptStage($stage2);
    $job2->handle(app(\App\Services\Ai\AiProviderManager::class));

    $script->refresh();
    // NOW it should be complete — all stages are generated
    expect($script->status)->toBe(ScriptStatus::Complete);
});
```

Add missing import if needed: `use App\Enums\StageStatus;`

**Step 2: Run test to verify it fails**

Run: `php artisan test --compact --filter="script stays draft"`
Expected: FAIL — first assertion fails because status is `Complete` after stage 1

---

### Task 5: Fix script status logic in GenerateScriptStage

**Files:**
- Modify: `app/Jobs/GenerateScriptStage.php:45`

**Step 1: Replace blind Complete with conditional logic**

In `app/Jobs/GenerateScriptStage.php`, replace line 45:
```php
            $script->update(['status' => ScriptStatus::Complete]);
```
with:
```php
            $allStagesReady = $script->stages()
                ->whereNotIn('status', [StageStatus::Generated->value, StageStatus::Edited->value])
                ->doesntExist();

            $script->update([
                'status' => $allStagesReady ? ScriptStatus::Complete : ScriptStatus::Draft,
            ]);
```

**Step 2: Run the new test**

Run: `php artisan test --compact --filter="script stays draft"`
Expected: PASS

**Step 3: Run all tests**

Run: `php artisan test --compact`
Expected: All tests pass (FullFlowTest still expects `Complete` because it only has 1 stage, which is the only one generated — so it should be `Complete`)

**Step 4: Commit**

```bash
git add app/Jobs/GenerateScriptStage.php tests/Feature/Scripts/FullFlowTest.php
git commit -m "fix: script status only 'complete' when all stages are generated

Previously the job blindly set Complete after any single stage. Now it checks
whether all existing stages are in Generated or Edited status first."
```

---

### Task 6: Update .env.example and run Pint

**Files:**
- Modify: `.env.example:65`

**Step 1: Update .env.example**

In `.env.example` line 65, change:
```
AI_PROVIDER=fake
```
to:
```
AI_PROVIDER=deepseek
```

**Step 2: Run Pint**

Run: `vendor/bin/pint --dirty --format agent`
Expected: No issues or auto-fixed

**Step 3: Run all tests one final time**

Run: `php artisan test --compact`
Expected: All tests pass

**Step 4: Commit**

```bash
git add .env.example
git commit -m "chore: update .env.example default AI provider to deepseek"
```
