<?php

use App\Services\BenchmarkQualityChecker;
use App\Support\PsychologicalThornMap;

it('rejects text with thorn from GELD cluster in C-block', function () {
    $belief = 'Das ist mir viel zu teuer.';
    $blocks = [
        ['block_type' => 'A', 'content' => 'Vermutlich'],
        ['block_type' => 'B', 'content' => 'sitzen Sie im Buero und schauen auf die Rechnung'],
        ['block_type' => 'C', 'content' => 'dass der Preis eines Produktes seine Qualitaet zeigt'],
        ['block_type' => 'D', 'content' => 'oder?'],
    ];

    $violation = PsychologicalThornMap::findViolation($belief, $blocks[2]['content']);

    expect($violation)->not->toBeNull()
        ->and($violation->clusterName)->toBe('GELD')
        ->and($violation->violatingWord)->toBe('Preis');
});

it('accepts text with proper abstraction lift avoiding all cluster terms', function () {
    $belief = 'Das ist mir viel zu teuer.';
    $blocks = [
        ['block_type' => 'A', 'content' => 'Vermutlich'],
        ['block_type' => 'B', 'content' => 'sitzen Sie im Buero und schauen auf die letzte Abrechnung'],
        ['block_type' => 'C', 'content' => 'weil echte Werthaltigkeit dort entsteht, wo Substanz und Nachhaltigkeit regieren'],
        ['block_type' => 'D', 'content' => 'oder?'],
    ];

    $violation = PsychologicalThornMap::findViolation($belief, $blocks[2]['content']);

    expect($violation)->toBeNull();
});

it('cross-matches Provision belief against Courtage in C-block', function () {
    $belief = 'Makler kassieren hohe Provisionen fuer wenig Arbeit.';

    $violation = PsychologicalThornMap::findViolation(
        $belief,
        'dass die Courtage fuer gute Beratung gerechtfertigt ist',
    );

    expect($violation)->not->toBeNull()
        ->and($violation->clusterName)->toBe('VERTRAUEN');
});

it('end-to-end: enforceHardCaps overrides AI score for thorn violation', function () {
    $checker = new BenchmarkQualityChecker;

    $blocks = [
        ['block_type' => 'A', 'content' => 'Vermutlich'],
        ['block_type' => 'B', 'content' => 'sitzen Sie im Buero'],
        ['block_type' => 'C', 'content' => 'dass der Preis die Qualitaet bestimmt'],
        ['block_type' => 'D', 'content' => 'oder?'],
    ];

    $result = $checker->enforceHardCaps(
        $blocks,
        ['Das ist mir viel zu teuer.'],
        [
            'evaluations' => [['overall' => 4.8, 'scores' => [], 'summary' => 'Gut']],
            'recommends_certification' => true,
        ],
    );

    expect($result['hard_cap_applied'])->toBeTrue()
        ->and($result['hard_cap_max_score'])->toBe(1.5)
        ->and($result['evaluation']['evaluations'][0]['overall'])->toBe(1.5)
        ->and($result['evaluation']['recommends_certification'])->toBeFalse()
        ->and($result['hard_cap_reason'])->toContain('Dornen-Verletzung')
        ->and($result['hard_cap_reason'])->toContain('GELD');
});
