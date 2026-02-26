<?php

use App\Ai\Support\EmpathyKernel;
use App\Models\BenchmarkScenario;

test('benchmark scenario with fixture builds kernel from fixture data', function () {
    $fixtureData = [
        'fears' => ['versteckte Klauseln', 'ueberteuerte Praemien'],
        'longings' => ['faire Beratung', 'Transparenz'],
        'doubts' => ['Brauche ich das wirklich?'],
        'mirrorTokens' => ['Provision', 'Kleingedrucktes', 'Praemie'],
        'sceneAnchors' => [
            'environment' => [['ort' => 'Buero', 'handlung' => 'liest Vertrag', 'gegenstand' => 'Police']],
            'experience' => [['ort' => 'Telefon', 'handlung' => 'wartet', 'gegenstand' => 'Hoerer']],
            'values' => [['ort' => 'Kueche', 'handlung' => 'rechnet nach', 'gegenstand' => 'Rechner']],
        ],
        'decisionCriteria' => ['Preis-Leistung'],
        'throughline' => 'Misstrauen → Transparenz → Vertrauen',
        'sourceMeta' => ['empathy_map_id' => 0, 'updated_at' => '2026-02-26', 'kernel_version' => '1.0'],
    ];

    $kernel = EmpathyKernel::fromArray($fixtureData);

    expect($kernel)->toBeInstanceOf(EmpathyKernel::class)
        ->and($kernel->fears)->toBe(['versteckte Klauseln', 'ueberteuerte Praemien'])
        ->and($kernel->longings)->toBe(['faire Beratung', 'Transparenz'])
        ->and($kernel->doubts)->toBe(['Brauche ich das wirklich?'])
        ->and($kernel->mirrorTokens)->toContain('Provision')
        ->and($kernel->hash())->toBeString()->not->toBeEmpty();
});

test('benchmark scenario without fixture has null kernel', function () {
    $scenario = BenchmarkScenario::factory()->create();

    expect($scenario->empathy_kernel_fixture)->toBeNull();

    $kernel = $scenario->empathy_kernel_fixture
        ? EmpathyKernel::fromArray($scenario->empathy_kernel_fixture)
        : null;

    expect($kernel)->toBeNull();
});

test('benchmark scenario with fixture provides deterministic kernel', function () {
    $fixtureData = [
        'fears' => ['Angst A'],
        'longings' => ['Sehnsucht B'],
        'doubts' => ['Zweifel C'],
        'mirrorTokens' => ['Token1', 'Token2'],
        'sceneAnchors' => ['environment' => [], 'experience' => [], 'values' => []],
        'decisionCriteria' => ['Kriterium'],
        'throughline' => 'A → B → C',
        'sourceMeta' => ['empathy_map_id' => 0, 'updated_at' => '2026-02-26', 'kernel_version' => '1.0'],
    ];

    $kernel1 = EmpathyKernel::fromArray($fixtureData);
    $kernel2 = EmpathyKernel::fromArray($fixtureData);

    expect($kernel1->hash())->toBe($kernel2->hash());
});

test('benchmark scenario factory with empathy fixture stores and retrieves kernel data', function () {
    $fixtureData = [
        'fears' => ['versteckte Klauseln'],
        'longings' => ['faire Beratung'],
        'doubts' => ['Brauche ich das wirklich?'],
        'mirrorTokens' => ['Provision'],
        'sceneAnchors' => ['environment' => [], 'experience' => [], 'values' => []],
        'decisionCriteria' => ['Preis-Leistung'],
        'throughline' => 'Misstrauen → Vertrauen',
        'sourceMeta' => ['empathy_map_id' => 0, 'updated_at' => '2026-02-26', 'kernel_version' => '1.0'],
    ];

    $scenario = BenchmarkScenario::factory()
        ->withEmpathyFixture($fixtureData)
        ->create();

    $scenario->refresh();

    expect($scenario->empathy_kernel_fixture)->toBe($fixtureData);

    $kernel = EmpathyKernel::fromArray($scenario->empathy_kernel_fixture);

    expect($kernel)->toBeInstanceOf(EmpathyKernel::class)
        ->and($kernel->fears)->toBe(['versteckte Klauseln'])
        ->and($kernel->mirrorTokens)->toBe(['Provision']);
});
