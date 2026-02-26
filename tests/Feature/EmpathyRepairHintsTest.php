<?php

use App\Ai\Agents\ScriptOrchestratorAgent;
use App\Ai\Support\CertificationResult;
use App\Ai\Support\EmpathyKernel;

function makeTestKernel(): EmpathyKernel
{
    return EmpathyKernel::fromArray([
        'fears' => ['Angst vor Fehlentscheidung', 'Kontrollverlust'],
        'longings' => ['Sicherheit', 'Vertrauen in die eigene Wahl'],
        'doubts' => ['Ist das wirklich noetig?'],
        'mirrorTokens' => ['Provision', 'Bauchgefuehl', 'unsicher'],
        'sceneAnchors' => ['environment' => [], 'experience' => [], 'values' => []],
        'decisionCriteria' => ['Preis-Leistung'],
        'throughline' => 'Test throughline',
        'sourceMeta' => ['empathy_map_id' => 1, 'updated_at' => '2026-02-26', 'kernel_version' => '1.0'],
    ]);
}

test('it builds repair hints when empathy alignment is low', function () {
    $kernel = makeTestKernel();
    $orchestrator = app(ScriptOrchestratorAgent::class);

    $hints = $orchestrator->buildEmpathyRepairHints($kernel, 2);

    expect($hints)
        ->toContain('EMPATHY-KORREKTUR:')
        ->toContain('Provision')
        ->toContain('Bauchgefuehl')
        ->toContain('unsicher')
        ->toContain('Sicherheit')
        ->toContain('Vertrauen in die eigene Wahl')
        ->toContain('Angst vor Fehlentscheidung')
        ->toContain('Kontrollverlust')
        ->toContain('Mirror Token')
        ->toContain('Sehnsucht')
        ->toContain('Angst');
});

test('it returns empty string when no kernel', function () {
    $orchestrator = app(ScriptOrchestratorAgent::class);

    $hints = $orchestrator->buildEmpathyRepairHints(null, 2);

    expect($hints)->toBe('');
});

test('it returns empty string when empathy alignment is sufficient', function () {
    $kernel = makeTestKernel();
    $orchestrator = app(ScriptOrchestratorAgent::class);

    $hints = $orchestrator->buildEmpathyRepairHints($kernel, 3);

    expect($hints)->toBe('');
});

test('it returns empty string when empathy alignment is null', function () {
    $kernel = makeTestKernel();
    $orchestrator = app(ScriptOrchestratorAgent::class);

    $hints = $orchestrator->buildEmpathyRepairHints($kernel, null);

    expect($hints)->toBe('');
});

test('certification result carries empathy fields', function () {
    $result = new CertificationResult(
        passed: false,
        score: 3.0,
        critique: 'Test critique',
        isCertified: false,
        empathyAlignment: 2,
        mirrorTokensFound: ['Provision', 'Bauchgefuehl'],
    );

    expect($result->empathyAlignment)->toBe(2);
    expect($result->mirrorTokensFound)->toBe(['Provision', 'Bauchgefuehl']);
});

test('certification result empathy fields default to null', function () {
    $result = new CertificationResult(
        passed: true,
        score: 4.5,
        critique: '',
        isCertified: true,
    );

    expect($result->empathyAlignment)->toBeNull();
    expect($result->mirrorTokensFound)->toBeNull();
});
