<?php

use App\Models\EmpathyMap;
use App\Services\EmpathyKernelBuilder;

beforeEach(function () {
    $this->builder = new EmpathyKernelBuilder;
});

test('extracts fears from pains and barriers', function () {
    $map = EmpathyMap::factory()->make([
        'user_id' => 1,
        'pains' => [
            ['text' => 'Angst vor Fehlentscheidung', 'evidence' => 'beobachtet', 'priority' => 1],
            ['text' => 'Zeitverlust', 'evidence' => 'annahme', 'priority' => 2],
            ['text' => 'Kontrollverlust', 'evidence' => 'annahme', 'priority' => 3],
            ['text' => 'Extra pain', 'evidence' => 'annahme', 'priority' => 4],
        ],
        'barriers' => [
            ['text' => 'Zu teuer', 'evidence' => 'annahme', 'priority' => 1],
        ],
    ]);

    $kernel = $this->builder->build($map);

    expect($kernel->fears)->toHaveCount(3);
    expect($kernel->fears[0])->toBe('Angst vor Fehlentscheidung');
});

test('extracts longings from gains', function () {
    $map = EmpathyMap::factory()->make([
        'user_id' => 1,
        'gains' => [
            ['text' => 'Sicherheit', 'evidence' => 'beobachtet', 'priority' => 1],
            ['text' => 'Transparenz', 'evidence' => 'annahme', 'priority' => 2],
        ],
    ]);

    $kernel = $this->builder->build($map);

    expect($kernel->longings)->toBe(['Sicherheit', 'Transparenz']);
});

test('extracts doubts from barriers', function () {
    $map = EmpathyMap::factory()->make([
        'user_id' => 1,
        'barriers' => [
            ['text' => 'Ist das wirklich noetig?', 'evidence' => 'annahme', 'priority' => 1],
            ['text' => 'Kann ich dem Anbieter vertrauen?', 'evidence' => 'annahme', 'priority' => 2],
        ],
    ]);

    $kernel = $this->builder->build($map);

    expect($kernel->doubts)->toHaveCount(2);
    expect($kernel->doubts[0])->toBe('Ist das wirklich noetig?');
});

test('extracts mirror tokens from says_does and thinks_feels', function () {
    $map = EmpathyMap::factory()->make([
        'user_id' => 1,
        'says_does' => [
            ['text' => 'vergleicht lange online', 'evidence' => 'beobachtet'],
            ['text' => 'fragt Nachbarn', 'evidence' => 'annahme'],
        ],
        'thinks_feels' => [
            ['text' => 'ich will keinen Fehler machen', 'evidence' => 'wahrscheinlich'],
            ['text' => 'hoffentlich laesst man mich nicht haengen', 'evidence' => 'annahme'],
        ],
    ]);

    $kernel = $this->builder->build($map);

    expect($kernel->mirrorTokens)->not->toBeEmpty();
    expect(count($kernel->mirrorTokens))->toBeGreaterThanOrEqual(4);
});

test('extracts decision criteria', function () {
    $map = EmpathyMap::factory()->make([
        'user_id' => 1,
        'decision_criteria' => [
            ['text' => 'Preis-Leistung', 'evidence' => 'beobachtet'],
            ['text' => 'Referenzen', 'evidence' => 'annahme'],
        ],
    ]);

    $kernel = $this->builder->build($map);

    expect($kernel->decisionCriteria)->toBe(['Preis-Leistung', 'Referenzen']);
});

test('same map produces same hash (determinism)', function () {
    $map = EmpathyMap::factory()->make(['user_id' => 1]);

    $kernel1 = $this->builder->build($map);
    $kernel2 = $this->builder->build($map);

    expect($kernel1->hash())->toBe($kernel2->hash());
});

test('source meta contains empathy map id and version', function () {
    $map = EmpathyMap::factory()->make(['user_id' => 1, 'id' => 42]);

    $kernel = $this->builder->build($map);

    expect($kernel->sourceMeta)->toHaveKey('empathy_map_id');
    expect($kernel->sourceMeta)->toHaveKey('kernel_version');
});

test('builds throughline from fears longings and doubts', function () {
    $map = EmpathyMap::factory()->make([
        'user_id' => 1,
        'pains' => [['text' => 'Kontrollverlust', 'evidence' => 'beobachtet', 'priority' => 1]],
        'gains' => [['text' => 'Planungssicherheit', 'evidence' => 'beobachtet', 'priority' => 1]],
        'barriers' => [['text' => 'Kann ich dem vertrauen?', 'evidence' => 'annahme', 'priority' => 1]],
    ]);

    $kernel = $this->builder->build($map);

    expect($kernel->throughline)->toBeString()->not->toBeEmpty();
});

test('needsLlmEnrichment returns true when scene anchors are incomplete', function () {
    $map = EmpathyMap::factory()->make([
        'user_id' => 1,
        'sees' => [],
        'says_does' => [],
    ]);

    $kernel = $this->builder->build($map);

    expect($this->builder->needsLlmEnrichment($kernel))->toBeTrue();
});

test('handles empty map fields gracefully', function () {
    $map = EmpathyMap::factory()->make([
        'user_id' => 1,
        'sees' => [],
        'hears' => [],
        'says_does' => [],
        'thinks_feels' => [],
        'pains' => [],
        'gains' => [],
        'barriers' => [],
        'decision_criteria' => [],
    ]);

    $kernel = $this->builder->build($map);

    expect($kernel->fears)->toBeArray();
    expect($kernel->longings)->toBeArray();
    expect($kernel->mirrorTokens)->toBeArray();
    expect($kernel->throughline)->toBeString();
});
