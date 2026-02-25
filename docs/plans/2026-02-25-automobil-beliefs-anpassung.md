# Automobil Beliefs Anpassung — Implementation Plan

> **For Claude:** REQUIRED SUB-SKILL: Use superpowers:executing-plans to implement this plan task-by-task.

**Goal:** Replace Gebrauchtwagen-heavy Automobil industry beliefs with branchenübergreifende ones, and expand Neuwagen product beliefs from 1 to 3.

**Architecture:** Pure seeder change — edit two arrays in `BeliefSeeder.php`. Test via Pest feature test that seeds IndustrySeeder + ProductSeeder + BeliefSeeder and asserts correct belief texts and counts.

**Tech Stack:** Laravel 12, Pest 4, PHP 8.4

---

### Task 1: Write failing test for Automobil industry beliefs

**Files:**
- Create: `tests/Feature/Seeders/BeliefSeederTest.php`

**Step 1: Create test file**

Run: `/c/Users/kinaf/.config/herd/bin/php.bat artisan make:test --pest Seeders/BeliefSeederTest --no-interaction`

**Step 2: Write the failing tests**

Replace the contents of `tests/Feature/Seeders/BeliefSeederTest.php` with:

```php
<?php

use App\Enums\BeliefScope;
use App\Enums\PsychologicalLayer;
use App\Models\Belief;
use Database\Seeders\BeliefSeeder;
use Database\Seeders\IndustrySeeder;
use Database\Seeders\ProductSeeder;

beforeEach(function () {
    $this->seed([
        IndustrySeeder::class,
        ProductSeeder::class,
        BeliefSeeder::class,
    ]);
});

test('Automobil has 3 branchenübergreifende industry beliefs', function () {
    $beliefs = Belief::where('scope', BeliefScope::Industry)
        ->whereHas('industry', fn ($q) => $q->where('name', 'Automobil'))
        ->whereNull('user_id')
        ->get();

    expect($beliefs)->toHaveCount(3)
        ->and($beliefs->pluck('text')->toArray())->toEqualCanonicalizing([
            'Der Listenpreis ist nie der echte Preis — man muss immer verhandeln',
            'Autohändler empfehlen immer das Modell, das ihnen die meiste Marge bringt',
            'Nach dem Kauf ist der Service plötzlich nicht mehr so freundlich',
        ])
        ->and($beliefs->pluck('psychological_layer')->unique()->toArray())
        ->toBe([PsychologicalLayer::Experience]);
});

test('Neuwagen has 3 product-level beliefs', function () {
    $beliefs = Belief::where('scope', BeliefScope::Product)
        ->whereHas('product', fn ($q) => $q->where('name', 'Neuwagen'))
        ->whereNull('user_id')
        ->get();

    expect($beliefs)->toHaveCount(3)
        ->and($beliefs->pluck('text')->toArray())->toEqualCanonicalizing([
            'Der Wertverlust im ersten Jahr ist enorm — bis zu 30%',
            'Die Sonderausstattung zahlt man teuer, aber beim Wiederverkauf ist sie fast nichts wert',
            'Lieferzeiten werden optimistisch versprochen und dann mehrfach verschoben',
        ])
        ->and($beliefs->pluck('psychological_layer')->unique()->toArray())
        ->toBe([PsychologicalLayer::Values]);
});

test('BeliefSeeder is idempotent for Automobil beliefs', function () {
    // Already seeded in beforeEach, seed again
    $this->seed(BeliefSeeder::class);

    $industryCount = Belief::where('scope', BeliefScope::Industry)
        ->whereHas('industry', fn ($q) => $q->where('name', 'Automobil'))
        ->whereNull('user_id')
        ->count();

    $neuwagenCount = Belief::where('scope', BeliefScope::Product)
        ->whereHas('product', fn ($q) => $q->where('name', 'Neuwagen'))
        ->whereNull('user_id')
        ->count();

    expect($industryCount)->toBe(3)
        ->and($neuwagenCount)->toBe(3);
});
```

**Step 3: Run tests to verify they fail**

Run: `/c/Users/kinaf/.config/herd/bin/php.bat artisan test --compact --filter=BeliefSeederTest`

Expected: 2 of 3 tests FAIL (industry beliefs has old texts, Neuwagen has only 1 belief). The idempotent test may pass or fail depending on count.

**Step 4: Commit**

```bash
git add tests/Feature/Seeders/BeliefSeederTest.php
git commit -m "test: add failing tests for Automobil belief adjustments"
```

---

### Task 2: Update BeliefSeeder industry beliefs for Automobil

**Files:**
- Modify: `database/seeders/BeliefSeeder.php:64-68`

**Step 1: Replace Automobil industry beliefs**

In `database/seeders/BeliefSeeder.php`, replace lines 64-68:

```php
// OLD:
'Automobil' => [
    'Gebrauchtwagen haben immer versteckte Mängel',
    'Der Listenpreis ist nie der echte Preis — man muss immer verhandeln',
    'Werkstätten finden immer etwas, das repariert werden muss',
],

// NEW:
'Automobil' => [
    'Der Listenpreis ist nie der echte Preis — man muss immer verhandeln',
    'Autohändler empfehlen immer das Modell, das ihnen die meiste Marge bringt',
    'Nach dem Kauf ist der Service plötzlich nicht mehr so freundlich',
],
```

**Step 2: Run industry belief test**

Run: `/c/Users/kinaf/.config/herd/bin/php.bat artisan test --compact --filter="Automobil has 3"`

Expected: PASS

---

### Task 3: Update BeliefSeeder Neuwagen product beliefs

**Files:**
- Modify: `database/seeders/BeliefSeeder.php:153-156`

**Step 1: Expand Neuwagen product beliefs**

In `database/seeders/BeliefSeeder.php`, replace lines 154-156:

```php
// OLD:
'Neuwagen' => [
    'Der Wertverlust im ersten Jahr ist enorm — bis zu 30%',
],

// NEW:
'Neuwagen' => [
    'Der Wertverlust im ersten Jahr ist enorm — bis zu 30%',
    'Die Sonderausstattung zahlt man teuer, aber beim Wiederverkauf ist sie fast nichts wert',
    'Lieferzeiten werden optimistisch versprochen und dann mehrfach verschoben',
],
```

**Step 2: Run all BeliefSeeder tests**

Run: `/c/Users/kinaf/.config/herd/bin/php.bat artisan test --compact --filter=BeliefSeederTest`

Expected: All 3 tests PASS

**Step 3: Run Pint**

Run: `/c/Users/kinaf/.config/herd/bin/php.bat vendor/bin/pint --dirty --format agent`

**Step 4: Commit**

```bash
git add database/seeders/BeliefSeeder.php tests/Feature/Seeders/BeliefSeederTest.php
git commit -m "feat: adjust Automobil beliefs for branchenübergreifende Relevanz

Replace Gebrauchtwagen-specific industry beliefs with general automotive
beliefs. Expand Neuwagen product beliefs from 1 to 3."
```
