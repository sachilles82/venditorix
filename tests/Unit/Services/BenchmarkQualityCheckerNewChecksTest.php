<?php

use App\Services\BenchmarkQualityChecker;

uses(Tests\TestCase::class);

// ==============================
// checkSingleHingeInC
// ==============================

it('passes single_hinge_in_c when C has exactly one hinge', function () {
    $checker = new BenchmarkQualityChecker;

    $blocks = [
        ['block_type' => 'A', 'content' => 'Vermutlich', 'example_index' => 0, 'psychological_layer' => 'environment'],
        ['block_type' => 'B', 'content' => 'sitzen Sie im Buero', 'example_index' => 0, 'psychological_layer' => 'environment'],
        ['block_type' => 'C', 'content' => 'weil echte Klarheit nur dort entsteht, wo man hinschaut', 'example_index' => 0, 'psychological_layer' => 'environment'],
        ['block_type' => 'D', 'content' => 'oder?', 'example_index' => 0, 'psychological_layer' => 'environment'],
    ];

    $result = $checker->checkSingleHingeInC($blocks);

    expect($result['passed'])->toBeTrue()
        ->and($result['violations'])->toBeEmpty();
});

it('fails single_hinge_in_c when C has zero hinges', function () {
    $checker = new BenchmarkQualityChecker;

    $blocks = [
        ['block_type' => 'A', 'content' => 'Vermutlich', 'example_index' => 0, 'psychological_layer' => 'environment'],
        ['block_type' => 'B', 'content' => 'sitzen Sie im Buero', 'example_index' => 0, 'psychological_layer' => 'environment'],
        ['block_type' => 'C', 'content' => 'echte Klarheit entsteht nur dort, wo man hinschaut', 'example_index' => 0, 'psychological_layer' => 'environment'],
        ['block_type' => 'D', 'content' => 'oder?', 'example_index' => 0, 'psychological_layer' => 'environment'],
    ];

    $result = $checker->checkSingleHingeInC($blocks);

    expect($result['passed'])->toBeFalse()
        ->and($result['violations'])->toHaveCount(1)
        ->and($result['violations'][0])->toContain('keines')
        ->and($result['repairs'][0])->toBeArray()
        ->and($result['repairs'][0]['check'])->toBe('single_hinge_in_c');
});

it('fails single_hinge_in_c when C has two hinges', function () {
    $checker = new BenchmarkQualityChecker;

    $blocks = [
        ['block_type' => 'A', 'content' => 'Vermutlich', 'example_index' => 0, 'psychological_layer' => 'environment'],
        ['block_type' => 'B', 'content' => 'sitzen Sie im Buero', 'example_index' => 0, 'psychological_layer' => 'environment'],
        ['block_type' => 'C', 'content' => 'weil echte Klarheit entsteht, denn man muss hinschauen', 'example_index' => 0, 'psychological_layer' => 'environment'],
        ['block_type' => 'D', 'content' => 'oder?', 'example_index' => 0, 'psychological_layer' => 'environment'],
    ];

    $result = $checker->checkSingleHingeInC($blocks);

    expect($result['passed'])->toBeFalse()
        ->and($result['violations'])->toHaveCount(1)
        ->and($result['violations'][0])->toContain('2 Stueck');
});

// ==============================
// checkHingeInB
// ==============================

it('passes hinge_in_b when B has no hinge words', function () {
    $checker = new BenchmarkQualityChecker;

    $blocks = [
        ['block_type' => 'A', 'content' => 'Vermutlich', 'example_index' => 0, 'psychological_layer' => 'environment'],
        ['block_type' => 'B', 'content' => 'sitzen Sie im Buero und schauen auf die Zahlen', 'example_index' => 0, 'psychological_layer' => 'environment'],
        ['block_type' => 'C', 'content' => 'weil echte Klarheit zaehlt', 'example_index' => 0, 'psychological_layer' => 'environment'],
        ['block_type' => 'D', 'content' => 'oder?', 'example_index' => 0, 'psychological_layer' => 'environment'],
    ];

    $result = $checker->checkHingeInB($blocks);

    expect($result['passed'])->toBeTrue()
        ->and($result['violations'])->toBeEmpty();
});

it('fails hinge_in_b when B contains weil', function () {
    $checker = new BenchmarkQualityChecker;

    $blocks = [
        ['block_type' => 'A', 'content' => 'Vermutlich', 'example_index' => 0, 'psychological_layer' => 'environment'],
        ['block_type' => 'B', 'content' => 'sitzen Sie im Buero, weil die Zahlen nicht stimmen', 'example_index' => 0, 'psychological_layer' => 'environment'],
        ['block_type' => 'C', 'content' => 'weil echte Klarheit zaehlt', 'example_index' => 0, 'psychological_layer' => 'environment'],
        ['block_type' => 'D', 'content' => 'oder?', 'example_index' => 0, 'psychological_layer' => 'environment'],
    ];

    $result = $checker->checkHingeInB($blocks);

    expect($result['passed'])->toBeFalse()
        ->and($result['violations'])->toHaveCount(1)
        ->and($result['violations'][0])->toContain('weil')
        ->and($result['repairs'][0]['check'])->toBe('hinge_in_b')
        ->and($result['repairs'][0]['preserve'])->toContain('mirror_token_b');
});

it('fails hinge_in_b when B contains da', function () {
    $checker = new BenchmarkQualityChecker;

    $blocks = [
        ['block_type' => 'B', 'content' => 'schauen Sie auf den Bildschirm, da die Meldung blinkt', 'example_index' => 0, 'psychological_layer' => 'environment'],
    ];

    $result = $checker->checkHingeInB($blocks);

    expect($result['passed'])->toBeFalse()
        ->and($result['violations'])->toHaveCount(1);
});

// ==============================
// checkCStartsWithHinge
// ==============================

it('passes c_starts_with_hinge when C starts with weil', function () {
    $checker = new BenchmarkQualityChecker;

    $blocks = [
        ['block_type' => 'C', 'content' => 'weil echte Klarheit zaehlt', 'example_index' => 0, 'psychological_layer' => 'environment'],
    ];

    $result = $checker->checkCStartsWithHinge($blocks);

    expect($result['passed'])->toBeTrue();
});

it('passes c_starts_with_hinge when C starts with denn', function () {
    $checker = new BenchmarkQualityChecker;

    $blocks = [
        ['block_type' => 'C', 'content' => 'denn echte Partnerschaft braucht Vertrauen', 'example_index' => 0, 'psychological_layer' => 'experience'],
    ];

    $result = $checker->checkCStartsWithHinge($blocks);

    expect($result['passed'])->toBeTrue();
});

it('fails c_starts_with_hinge when C starts without hinge', function () {
    $checker = new BenchmarkQualityChecker;

    $blocks = [
        ['block_type' => 'C', 'content' => 'echte Klarheit entsteht nur dort', 'example_index' => 0, 'psychological_layer' => 'environment'],
    ];

    $result = $checker->checkCStartsWithHinge($blocks);

    expect($result['passed'])->toBeFalse()
        ->and($result['repairs'][0]['check'])->toBe('c_starts_with_hinge');
});

// ==============================
// checkBStarterOverlap
// ==============================

it('passes b_starter_overlap when B does not start with A-Starter', function () {
    $checker = new BenchmarkQualityChecker;

    $blocks = [
        ['block_type' => 'B', 'content' => 'sitzen Sie im Buero und schauen auf die Zahlen', 'example_index' => 0, 'psychological_layer' => 'environment'],
    ];

    $result = $checker->checkBStarterOverlap($blocks);

    expect($result['passed'])->toBeTrue();
});

it('fails b_starter_overlap when B starts with vermutlich', function () {
    $checker = new BenchmarkQualityChecker;

    $blocks = [
        ['block_type' => 'B', 'content' => 'Vermutlich kennen Sie das Gefuehl', 'example_index' => 0, 'psychological_layer' => 'environment'],
    ];

    $result = $checker->checkBStarterOverlap($blocks);

    expect($result['passed'])->toBeFalse()
        ->and($result['violations'][0])->toContain('vermutlich')
        ->and($result['repairs'][0]['check'])->toBe('b_starter_overlap');
});

it('fails b_starter_overlap when B starts with wahrscheinlich', function () {
    $checker = new BenchmarkQualityChecker;

    $blocks = [
        ['block_type' => 'B', 'content' => 'wahrscheinlich haben Sie schon erlebt', 'example_index' => 0, 'psychological_layer' => 'experience'],
    ];

    $result = $checker->checkBStarterOverlap($blocks);

    expect($result['passed'])->toBeFalse();
});

// ==============================
// checkSceneCliche
// ==============================

it('passes scene_cliche when B has no cliche', function () {
    $checker = new BenchmarkQualityChecker;

    $blocks = [
        ['block_type' => 'B', 'content' => 'oeffnet man morgens das Logfile und sieht rote Warnmeldungen', 'example_index' => 0, 'psychological_layer' => 'environment'],
    ];

    $result = $checker->checkSceneCliche($blocks);

    expect($result['passed'])->toBeTrue();
});

it('fails scene_cliche when B contains Wohnzimmer without anchor', function () {
    $checker = new BenchmarkQualityChecker;

    $blocks = [
        ['block_type' => 'B', 'content' => 'sitzen Sie im Wohnzimmer und schauen auf den Vertrag', 'example_index' => 0, 'psychological_layer' => 'environment', 'meta' => null],
    ];

    $result = $checker->checkSceneCliche($blocks);

    expect($result['passed'])->toBeFalse()
        ->and($result['violations'][0])->toContain('wohnzimmer')
        ->and($result['repairs'][0]['check'])->toBe('scene_cliche');
});

it('passes scene_cliche when B contains Wohnzimmer with matching anchor', function () {
    $checker = new BenchmarkQualityChecker;

    $blocks = [
        [
            'block_type' => 'B',
            'content' => 'sitzen Sie im Wohnzimmer und der Nachbar fragt',
            'example_index' => 0,
            'psychological_layer' => 'environment',
            'meta' => [
                'used_scene_anchor' => [
                    'layer' => 'environment',
                    'ort' => 'Wohnzimmer',
                    'handlung' => 'Nachbar fragt',
                    'gegenstand' => 'Plastikfolie',
                ],
            ],
        ],
    ];

    $result = $checker->checkSceneCliche($blocks);

    expect($result['passed'])->toBeTrue();
});

it('fails scene_cliche when B contains cliche but anchor does not match', function () {
    $checker = new BenchmarkQualityChecker;

    $blocks = [
        [
            'block_type' => 'B',
            'content' => 'das Telefon klingelt und Sie greifen zum Hoerer',
            'example_index' => 0,
            'psychological_layer' => 'environment',
            'meta' => [
                'used_scene_anchor' => [
                    'layer' => 'environment',
                    'ort' => 'Buero',
                    'handlung' => 'Hoerer greifen',
                    'gegenstand' => 'Schreibtisch',
                ],
            ],
        ],
    ];

    $result = $checker->checkSceneCliche($blocks);

    expect($result['passed'])->toBeFalse()
        ->and($result['violations'][0])->toContain('telefon klingelt');
});

it('fails scene_cliche when B has cliche and no meta at all', function () {
    $checker = new BenchmarkQualityChecker;

    $blocks = [
        ['block_type' => 'B', 'content' => 'schlaflose Naechte quaelen Sie', 'example_index' => 0, 'psychological_layer' => 'values'],
    ];

    $result = $checker->checkSceneCliche($blocks);

    expect($result['passed'])->toBeFalse();
});

// ==============================
// checkAkademikInC
// ==============================

it('passes akademik_in_c when C has no akademik words', function () {
    $checker = new BenchmarkQualityChecker;

    $blocks = [
        ['block_type' => 'C', 'content' => 'weil echte Klarheit nur dort entsteht, wo man hinschaut', 'example_index' => 0, 'psychological_layer' => 'environment'],
    ];

    $result = $checker->checkAkademikInC($blocks);

    expect($result['passed'])->toBeTrue();
});

it('fails akademik_in_c when C contains Synergie', function () {
    $checker = new BenchmarkQualityChecker;

    $blocks = [
        ['block_type' => 'C', 'content' => 'weil echte Synergie der Schluessel zum Erfolg ist', 'example_index' => 0, 'psychological_layer' => 'environment'],
    ];

    $result = $checker->checkAkademikInC($blocks);

    expect($result['passed'])->toBeFalse()
        ->and($result['violations'][0])->toContain('synergie')
        ->and($result['repairs'][0]['check'])->toBe('akademik_in_c');
});

it('fails akademik_in_c when C contains Nachhaltigkeit', function () {
    $checker = new BenchmarkQualityChecker;

    $blocks = [
        ['block_type' => 'C', 'content' => 'weil Nachhaltigkeit immer mehr zaehlt', 'example_index' => 0, 'psychological_layer' => 'values'],
    ];

    $result = $checker->checkAkademikInC($blocks);

    expect($result['passed'])->toBeFalse();
});

it('fails akademik_in_c when C contains Werthaltigkeit', function () {
    $checker = new BenchmarkQualityChecker;

    $blocks = [
        ['block_type' => 'C', 'content' => 'weil Werthaltigkeit das Fundament ist', 'example_index' => 0, 'psychological_layer' => 'environment'],
    ];

    $result = $checker->checkAkademikInC($blocks);

    expect($result['passed'])->toBeFalse()
        ->and($result['violations'][0])->toContain('werthaltigkeit');
});

// ==============================
// enforceHardCaps with policy_audit
// ==============================

it('enforces hard cap from policy_audit hinge_in_b failure', function () {
    $checker = new BenchmarkQualityChecker;

    $blocks = [
        ['block_type' => 'A', 'content' => 'Vermutlich'],
        ['block_type' => 'B', 'content' => 'sitzen Sie im Buero'],
        ['block_type' => 'C', 'content' => 'weil Klarheit zaehlt'],
        ['block_type' => 'D', 'content' => 'oder?'],
    ];

    $aiEvaluation = [
        'evaluations' => [['overall' => 4.5, 'scores' => []]],
        'recommends_certification' => true,
    ];

    $policyAudit = [
        'checks' => [
            'hinge_in_b' => ['passed' => false, 'violations' => ['test'], 'repairs' => []],
        ],
    ];

    $result = $checker->enforceHardCaps($blocks, ['Belief'], $aiEvaluation, $policyAudit);

    expect($result['hard_cap_applied'])->toBeTrue()
        ->and($result['hard_cap_max_score'])->toBe(2.0)
        ->and($result['evaluation']['evaluations'][0]['overall'])->toBe(2.0);
});

it('enforces hard cap from policy_audit scene_cliche at 2.5', function () {
    $checker = new BenchmarkQualityChecker;

    $blocks = [
        ['block_type' => 'A', 'content' => 'Vermutlich'],
        ['block_type' => 'B', 'content' => 'sitzen Sie im Buero'],
        ['block_type' => 'C', 'content' => 'weil Klarheit zaehlt'],
        ['block_type' => 'D', 'content' => 'oder?'],
    ];

    $aiEvaluation = [
        'evaluations' => [['overall' => 4.0, 'scores' => []]],
        'recommends_certification' => true,
    ];

    $policyAudit = [
        'checks' => [
            'scene_cliche' => ['passed' => false, 'violations' => ['test'], 'repairs' => []],
        ],
    ];

    $result = $checker->enforceHardCaps($blocks, ['Belief'], $aiEvaluation, $policyAudit);

    expect($result['hard_cap_applied'])->toBeTrue()
        ->and($result['hard_cap_max_score'])->toBe(2.5)
        ->and($result['evaluation']['evaluations'][0]['overall'])->toBe(2.5);
});

it('applies lowest cap when multiple policy_audit checks fail', function () {
    $checker = new BenchmarkQualityChecker;

    $blocks = [
        ['block_type' => 'A', 'content' => 'Vermutlich'],
        ['block_type' => 'B', 'content' => 'sitzen Sie im Buero'],
        ['block_type' => 'C', 'content' => 'weil Klarheit zaehlt'],
        ['block_type' => 'D', 'content' => 'oder?'],
    ];

    $aiEvaluation = [
        'evaluations' => [['overall' => 4.5, 'scores' => []]],
        'recommends_certification' => true,
    ];

    $policyAudit = [
        'checks' => [
            'scene_cliche' => ['passed' => false, 'violations' => ['cliche'], 'repairs' => []],
            'akademik_in_c' => ['passed' => false, 'violations' => ['akademik'], 'repairs' => []],
            'hinge_in_b' => ['passed' => false, 'violations' => ['hinge'], 'repairs' => []],
        ],
    ];

    $result = $checker->enforceHardCaps($blocks, ['Belief'], $aiEvaluation, $policyAudit);

    expect($result['hard_cap_applied'])->toBeTrue()
        ->and($result['hard_cap_max_score'])->toBe(2.0);
});

it('does not apply policy_audit caps when all checks pass', function () {
    $checker = new BenchmarkQualityChecker;

    $blocks = [
        ['block_type' => 'A', 'content' => 'Vermutlich'],
        ['block_type' => 'B', 'content' => 'sitzen Sie im Buero'],
        ['block_type' => 'C', 'content' => 'weil Klarheit zaehlt'],
        ['block_type' => 'D', 'content' => 'oder?'],
    ];

    $aiEvaluation = [
        'evaluations' => [['overall' => 4.5, 'scores' => []]],
        'recommends_certification' => true,
    ];

    $policyAudit = [
        'checks' => [
            'hinge_in_b' => ['passed' => true, 'violations' => [], 'repairs' => []],
            'single_hinge_in_c' => ['passed' => true, 'violations' => [], 'repairs' => []],
        ],
    ];

    $result = $checker->enforceHardCaps($blocks, ['Belief'], $aiEvaluation, $policyAudit);

    expect($result['hard_cap_applied'])->toBeFalse()
        ->and($result['evaluation']['evaluations'][0]['overall'])->toBe(4.5);
});

it('works without policy_audit (backward compatible)', function () {
    $checker = new BenchmarkQualityChecker;

    $blocks = [
        ['block_type' => 'A', 'content' => 'Vermutlich'],
        ['block_type' => 'B', 'content' => 'sitzen Sie im Buero'],
        ['block_type' => 'C', 'content' => 'weil Klarheit zaehlt'],
        ['block_type' => 'D', 'content' => 'oder?'],
    ];

    $aiEvaluation = [
        'evaluations' => [['overall' => 4.5, 'scores' => []]],
        'recommends_certification' => true,
    ];

    $result = $checker->enforceHardCaps($blocks, ['Belief'], $aiEvaluation);

    expect($result['hard_cap_applied'])->toBeFalse()
        ->and($result['evaluation']['evaluations'][0]['overall'])->toBe(4.5);
});

// ==============================
// Repair hint structure
// ==============================

it('produces structured repair hints with preserve arrays', function () {
    $checker = new BenchmarkQualityChecker;

    $blocks = [
        ['block_type' => 'B', 'content' => 'sitzen Sie im Buero, weil die Zahlen stimmen', 'example_index' => 0, 'psychological_layer' => 'environment'],
    ];

    $result = $checker->checkHingeInB($blocks);

    expect($result['repairs'])->toHaveCount(1)
        ->and($result['repairs'][0])->toHaveKeys(['check', 'example_index', 'layer', 'hint', 'preserve'])
        ->and($result['repairs'][0]['check'])->toBe('hinge_in_b')
        ->and($result['repairs'][0]['example_index'])->toBe(0)
        ->and($result['repairs'][0]['layer'])->toBe('environment')
        ->and($result['repairs'][0]['hint'])->toBeString()
        ->and($result['repairs'][0]['preserve'])->toBeArray()
        ->and($result['repairs'][0]['preserve'])->not->toBeEmpty();
});

// ==============================
// enforceHardCaps caps formeltreue and natuerlichkeit scores
// ==============================

it('caps formeltreue score when hinge_in_b fails', function () {
    $checker = new BenchmarkQualityChecker;

    $blocks = [
        ['block_type' => 'A', 'content' => 'Vermutlich'],
        ['block_type' => 'B', 'content' => 'sitzen Sie im Buero'],
        ['block_type' => 'C', 'content' => 'weil Klarheit zaehlt'],
        ['block_type' => 'D', 'content' => 'oder?'],
    ];

    $aiEvaluation = [
        'evaluations' => [['overall' => 4.5, 'scores' => ['formeltreue' => 4.0, 'natuerlichkeit' => 4.0]]],
        'recommends_certification' => true,
    ];

    $policyAudit = [
        'checks' => [
            'hinge_in_b' => ['passed' => false, 'violations' => ['test'], 'repairs' => []],
        ],
    ];

    $result = $checker->enforceHardCaps($blocks, ['Belief'], $aiEvaluation, $policyAudit);

    expect($result['evaluation']['evaluations'][0]['scores']['formeltreue'])->toBe(2.0)
        ->and($result['evaluation']['evaluations'][0]['scores']['natuerlichkeit'])->toBe(4.0);
});

it('caps natuerlichkeit score when akademik_in_c fails', function () {
    $checker = new BenchmarkQualityChecker;

    $blocks = [
        ['block_type' => 'A', 'content' => 'Vermutlich'],
        ['block_type' => 'B', 'content' => 'sitzen Sie im Buero'],
        ['block_type' => 'C', 'content' => 'weil Klarheit zaehlt'],
        ['block_type' => 'D', 'content' => 'oder?'],
    ];

    $aiEvaluation = [
        'evaluations' => [['overall' => 4.5, 'scores' => ['formeltreue' => 4.0, 'natuerlichkeit' => 4.0]]],
        'recommends_certification' => true,
    ];

    $policyAudit = [
        'checks' => [
            'akademik_in_c' => ['passed' => false, 'violations' => ['test'], 'repairs' => []],
        ],
    ];

    $result = $checker->enforceHardCaps($blocks, ['Belief'], $aiEvaluation, $policyAudit);

    expect($result['evaluation']['evaluations'][0]['scores']['natuerlichkeit'])->toBe(2.0)
        ->and($result['evaluation']['evaluations'][0]['scores']['formeltreue'])->toBe(4.0);
});

// ==============================
// Config-sourced pattern verification
// ==============================

it('checkSceneCliche detects am_tisch from extended config list', function () {
    $checker = new BenchmarkQualityChecker;

    $blocks = [
        ['block_type' => 'B', 'content' => 'sitzen Sie am Tisch und blaettern durch die Unterlagen', 'example_index' => 0, 'psychological_layer' => 'environment', 'meta' => null],
    ];

    $result = $checker->checkSceneCliche($blocks);

    expect($result['passed'])->toBeFalse()
        ->and($result['violations'][0])->toContain('am tisch');
});

it('checkSceneCliche detects auf_dem_tisch from extended config list', function () {
    $checker = new BenchmarkQualityChecker;

    $blocks = [
        ['block_type' => 'B', 'content' => 'liegt das dritte Angebot auf dem Tisch', 'example_index' => 0, 'psychological_layer' => 'environment', 'meta' => null],
    ];

    $result = $checker->checkSceneCliche($blocks);

    expect($result['passed'])->toBeFalse()
        ->and($result['violations'][0])->toContain('auf dem tisch');
});

it('checkAkademikInC detects signifikant from extended config list', function () {
    $checker = new BenchmarkQualityChecker;

    $blocks = [
        ['block_type' => 'C', 'content' => 'weil signifikant bessere Ergebnisse moeglich sind', 'example_index' => 0, 'psychological_layer' => 'environment'],
    ];

    $result = $checker->checkAkademikInC($blocks);

    expect($result['passed'])->toBeFalse()
        ->and($result['violations'][0])->toContain('signifikant');
});

// ==============================
// checkCSchablonen
// ==============================

it('passes c_schablonen when C has no template phrases', function () {
    $checker = new BenchmarkQualityChecker;

    $blocks = [
        ['block_type' => 'C', 'content' => 'weil Sie dann von Anfang an wissen, was auf Sie zukommt', 'example_index' => 0, 'psychological_layer' => 'environment'],
    ];

    $result = $checker->checkCSchablonen($blocks);

    expect($result['passed'])->toBeTrue()
        ->and($result['violations'])->toBeEmpty();
});

it('fails c_schablonen when C contains echte_X_entsteht', function () {
    $checker = new BenchmarkQualityChecker;

    $blocks = [
        ['block_type' => 'C', 'content' => 'weil echte Klarheit nur dort entsteht, wo alle Fakten offen liegen', 'example_index' => 0, 'psychological_layer' => 'environment'],
    ];

    $result = $checker->checkCSchablonen($blocks);

    expect($result['passed'])->toBeFalse()
        ->and($result['violations'])->toHaveCount(1)
        ->and($result['violations'][0])->toContain('C-Schablone')
        ->and($result['repairs'][0]['check'])->toBe('c_schablonen');
});

it('fails c_schablonen when C contains bedeutet_dass', function () {
    $checker = new BenchmarkQualityChecker;

    $blocks = [
        ['block_type' => 'C', 'content' => 'weil echte Werthaltigkeit bedeutet, dass man langfristig denkt', 'example_index' => 0, 'psychological_layer' => 'values'],
    ];

    $result = $checker->checkCSchablonen($blocks);

    expect($result['passed'])->toBeFalse()
        ->and($result['violations'][0])->toContain('bedeutet');
});

it('fails c_schablonen when C contains zeigt_sich_darin', function () {
    $checker = new BenchmarkQualityChecker;

    $blocks = [
        ['block_type' => 'C', 'content' => 'weil echte Geborgenheit sich immer darin zeigt', 'example_index' => 0, 'psychological_layer' => 'values'],
    ];

    $result = $checker->checkCSchablonen($blocks);

    expect($result['passed'])->toBeFalse();
});

it('fails c_schablonen when C contains wahre_X_entsteht', function () {
    $checker = new BenchmarkQualityChecker;

    $blocks = [
        ['block_type' => 'C', 'content' => 'weil wahre Souveraenitaet entsteht, wenn man die Fakten kennt', 'example_index' => 0, 'psychological_layer' => 'experience'],
    ];

    $result = $checker->checkCSchablonen($blocks);

    expect($result['passed'])->toBeFalse();
});

it('fails c_schablonen when C contains nur_dort_entsteht', function () {
    $checker = new BenchmarkQualityChecker;

    $blocks = [
        ['block_type' => 'C', 'content' => 'da echte Klarheit nur dort entsteht wo Transparenz herrscht', 'example_index' => 0, 'psychological_layer' => 'environment'],
    ];

    $result = $checker->checkCSchablonen($blocks);

    expect($result['passed'])->toBeFalse();
});

it('detects multiple c_schablonen across wirklichkeiten', function () {
    $checker = new BenchmarkQualityChecker;

    $blocks = [
        ['block_type' => 'C', 'content' => 'weil echte Klarheit entsteht wenn man vergleicht', 'example_index' => 0, 'psychological_layer' => 'environment'],
        ['block_type' => 'C', 'content' => 'denn wahre Sicherheit zeigt sich darin wie man plant', 'example_index' => 1, 'psychological_layer' => 'experience'],
        ['block_type' => 'C', 'content' => 'weil Sie dann wissen was auf Sie zukommt', 'example_index' => 2, 'psychological_layer' => 'values'],
    ];

    $result = $checker->checkCSchablonen($blocks);

    expect($result['passed'])->toBeFalse()
        ->and($result['violations'])->toHaveCount(2);
});

it('enforces hard cap from policy_audit c_schablonen at 1.5', function () {
    $checker = new BenchmarkQualityChecker;

    $blocks = [
        ['block_type' => 'A', 'content' => 'Vermutlich'],
        ['block_type' => 'B', 'content' => 'sitzen Sie im Buero'],
        ['block_type' => 'C', 'content' => 'weil Klarheit zaehlt'],
        ['block_type' => 'D', 'content' => 'oder?'],
    ];

    $aiEvaluation = [
        'evaluations' => [['overall' => 4.5, 'scores' => ['formeltreue' => 4.0, 'natuerlichkeit' => 4.0]]],
        'recommends_certification' => true,
    ];

    $policyAudit = [
        'checks' => [
            'c_schablonen' => ['passed' => false, 'violations' => ['C-Schablone'], 'repairs' => []],
        ],
    ];

    $result = $checker->enforceHardCaps($blocks, ['Belief'], $aiEvaluation, $policyAudit);

    expect($result['hard_cap_applied'])->toBeTrue()
        ->and($result['hard_cap_max_score'])->toBe(1.5)
        ->and($result['evaluation']['evaluations'][0]['scores']['natuerlichkeit'])->toBe(1.5);
});

// ==============================
// checkForbiddenBStarters
// ==============================

it('passes forbidden_b_starters when B starts with a scene', function () {
    $checker = new BenchmarkQualityChecker;

    $blocks = [
        ['block_type' => 'B', 'content' => 'oeffnen Sie morgens die Logfiles und sehen rote Meldungen', 'example_index' => 0, 'psychological_layer' => 'environment'],
    ];

    $result = $checker->checkForbiddenBStarters($blocks);

    expect($result['passed'])->toBeTrue();
});

it('fails forbidden_b_starters when B starts with kennen_sie_das', function () {
    $checker = new BenchmarkQualityChecker;

    $blocks = [
        ['block_type' => 'B', 'content' => 'Kennen Sie das? Sie sitzen abends am Tisch', 'example_index' => 0, 'psychological_layer' => 'environment'],
    ];

    $result = $checker->checkForbiddenBStarters($blocks);

    expect($result['passed'])->toBeFalse()
        ->and($result['violations'][0])->toContain('kennen sie das')
        ->and($result['repairs'][0]['check'])->toBe('forbidden_b_starters');
});

it('fails forbidden_b_starters when B contains kennen_sie_diesen_moment mid-text', function () {
    $checker = new BenchmarkQualityChecker;

    $blocks = [
        ['block_type' => 'B', 'content' => 'Vielleicht kennen Sie diesen Moment: Sie vergleichen Angebote', 'example_index' => 0, 'psychological_layer' => 'environment'],
    ];

    $result = $checker->checkForbiddenBStarters($blocks);

    expect($result['passed'])->toBeFalse();
});

it('fails forbidden_b_starters when B contains sie_kennen_das', function () {
    $checker = new BenchmarkQualityChecker;

    $blocks = [
        ['block_type' => 'B', 'content' => 'Sie kennen das sicher: abends liegt der dritte Prospekt auf dem Tisch', 'example_index' => 0, 'psychological_layer' => 'environment'],
    ];

    $result = $checker->checkForbiddenBStarters($blocks);

    expect($result['passed'])->toBeFalse();
});

// ==============================
// checkLongingInC (refactored from checkLongingAndHingeInC)
// ==============================

it('checkLongingAndHingeInC checks longing only in C content, not B+C combined', function () {
    $checker = new BenchmarkQualityChecker;

    // C has longing "klarheit" but hinge is only in B (not C)
    // Old behavior: PASS (because B+C combined has hinge)
    // New behavior: Should still PASS for longing check (hinge is handled by separate checks)
    $blocks = [
        ['block_type' => 'B', 'content' => 'sitzen Sie im Buero weil die Zahlen stimmen', 'example_index' => 0, 'psychological_layer' => 'environment'],
        ['block_type' => 'C', 'content' => 'Klarheit entsteht nur wenn man hinschaut', 'example_index' => 0, 'psychological_layer' => 'environment'],
    ];

    $longings = ['klarheit', 'sicherheit'];

    $result = $checker->checkLongingAndHingeInC($blocks, $longings);

    // Should pass: longing "klarheit" IS in C
    // Hinge check is now irrelevant here (handled by single_hinge_in_c, c_starts_with_hinge)
    expect($result['passed'])->toBeTrue();
});

it('checkLongingAndHingeInC fails when C has no longing', function () {
    $checker = new BenchmarkQualityChecker;

    $blocks = [
        ['block_type' => 'B', 'content' => 'oeffnen Sie das Logfile', 'example_index' => 0, 'psychological_layer' => 'environment'],
        ['block_type' => 'C', 'content' => 'weil man dann weiss wo es hakt', 'example_index' => 0, 'psychological_layer' => 'environment'],
    ];

    $longings = ['klarheit', 'sicherheit'];

    $result = $checker->checkLongingAndHingeInC($blocks, $longings);

    expect($result['passed'])->toBeFalse()
        ->and($result['violations'][0])->toContain('Longing');
});

// ==============================
// Dorn-Check in B-blocks
// ==============================

it('detects thorn violation in B block not just C', function () {
    $checker = new BenchmarkQualityChecker;

    // "verkaufen" is in VERTRAUEN cluster — if belief references trust,
    // having "verkaufen" in B is a Dorn
    $blocks = [
        ['block_type' => 'A', 'content' => 'Vermutlich'],
        ['block_type' => 'B', 'content' => 'denkt man sofort: Der will nur verkaufen', 'psychological_layer' => 'environment'],
        ['block_type' => 'C', 'content' => 'weil Vertrauen zaehlt', 'psychological_layer' => 'environment'],
        ['block_type' => 'D', 'content' => 'oder?'],
    ];

    $beliefs = ['Viele Kunden haben Angst vor Provision und versteckten Gebuehren'];

    $aiEvaluation = [
        'evaluations' => [['overall' => 4.5, 'scores' => []]],
        'recommends_certification' => true,
    ];

    $result = $checker->enforceHardCaps($blocks, $beliefs, $aiEvaluation);

    expect($result['hard_cap_applied'])->toBeTrue()
        ->and($result['hard_cap_reason'])->toContain('Dornen-Verletzung');
});

// ==============================
// checkDornen policy_audit integration
// ==============================

it('checkDornen detects thorn words in B and C blocks', function () {
    $checker = new BenchmarkQualityChecker;

    $blocks = [
        ['block_type' => 'A', 'content' => 'Vermutlich', 'example_index' => 0, 'psychological_layer' => 'environment'],
        ['block_type' => 'B', 'content' => 'denkt man sofort: Der will nur verkaufen', 'example_index' => 0, 'psychological_layer' => 'environment'],
        ['block_type' => 'C', 'content' => 'weil Vertrauen zaehlt', 'example_index' => 0, 'psychological_layer' => 'environment'],
        ['block_type' => 'D', 'content' => 'oder?', 'example_index' => 0, 'psychological_layer' => 'environment'],
    ];

    $beliefs = ['Viele Kunden haben Angst vor Provision und versteckten Gebuehren'];

    $result = $checker->checkDornen($blocks, $beliefs);

    expect($result['passed'])->toBeFalse()
        ->and($result['violations'][0])->toContain('Dorn')
        ->and($result['violations'][0])->toContain('verkaufen')
        ->and($result['repairs'])->not->toBeEmpty()
        ->and($result['repairs'][0]['check'])->toBe('dornen');
});

it('checkDornen passes when no thorn words present', function () {
    $checker = new BenchmarkQualityChecker;

    $blocks = [
        ['block_type' => 'A', 'content' => 'Vermutlich', 'example_index' => 0, 'psychological_layer' => 'environment'],
        ['block_type' => 'B', 'content' => 'haben Sie gestern Abend noch ueber eine wichtige Entscheidung nachgedacht', 'example_index' => 0, 'psychological_layer' => 'environment'],
        ['block_type' => 'C', 'content' => 'weil man sich erst dann sicher fuehlt, wenn alles klar ist', 'example_index' => 0, 'psychological_layer' => 'environment'],
        ['block_type' => 'D', 'content' => 'oder?', 'example_index' => 0, 'psychological_layer' => 'environment'],
    ];

    $beliefs = ['Viele Kunden haben Angst vor Provision und versteckten Gebuehren'];

    $result = $checker->checkDornen($blocks, $beliefs);

    expect($result['passed'])->toBeTrue()
        ->and($result['violations'])->toBeEmpty();
});

it('checkDornen only checks B and C blocks, not A or D', function () {
    $checker = new BenchmarkQualityChecker;

    $blocks = [
        ['block_type' => 'A', 'content' => 'Provision ist teuer', 'example_index' => 0, 'psychological_layer' => 'environment'],
        ['block_type' => 'B', 'content' => 'haben Sie gestern nachgedacht', 'example_index' => 0, 'psychological_layer' => 'environment'],
        ['block_type' => 'C', 'content' => 'weil man sich sicher fuehlen will', 'example_index' => 0, 'psychological_layer' => 'environment'],
        ['block_type' => 'D', 'content' => 'Provision oder?', 'example_index' => 0, 'psychological_layer' => 'environment'],
    ];

    $beliefs = ['Viele Kunden haben Angst vor Provision'];

    $result = $checker->checkDornen($blocks, $beliefs);

    expect($result['passed'])->toBeTrue();
});

it('enforceHardCaps uses dornen from policy_audit checks', function () {
    $checker = new BenchmarkQualityChecker;

    $blocks = [
        ['block_type' => 'A', 'content' => 'Vermutlich', 'psychological_layer' => 'environment'],
        ['block_type' => 'B', 'content' => 'sauberer Text ohne Dornen', 'psychological_layer' => 'environment'],
        ['block_type' => 'C', 'content' => 'weil man sich sicher fuehlen will', 'psychological_layer' => 'environment'],
        ['block_type' => 'D', 'content' => 'oder?', 'psychological_layer' => 'environment'],
    ];

    $aiEvaluation = [
        'evaluations' => [['overall' => 4.5, 'scores' => ['natuerlichkeit' => 4.0]]],
        'recommends_certification' => true,
    ];

    $policyAudit = [
        'checks' => [
            'dornen' => ['passed' => false, 'violations' => ['Wirklichkeit 0: Dorn "verkaufen" in B-Teil']],
        ],
    ];

    $result = $checker->enforceHardCaps($blocks, [], $aiEvaluation, $policyAudit);

    expect($result['hard_cap_applied'])->toBeTrue()
        ->and($result['hard_cap_reason'])->toContain('dornen')
        ->and($result['evaluation']['evaluations'][0]['overall'])->toBeLessThanOrEqual(1.5);
});
