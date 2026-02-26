<?php

use App\Ai\Agents\QualityEvaluatorAgent;
use App\Ai\Support\EmpathyKernel;

test('empathy_alignment appears in criteria when kernel is provided', function () {
    $kernel = EmpathyKernel::fromArray([
        'fears' => ['Angst vor Fehlentscheidung'],
        'longings' => ['Sicherheit'],
        'doubts' => ['Ist das noetig?'],
        'mirrorTokens' => ['Provision', 'Vertrauen'],
        'sceneAnchors' => ['environment' => [], 'experience' => [], 'values' => []],
        'decisionCriteria' => ['Preis-Leistung'],
        'throughline' => 'Test',
        'sourceMeta' => ['empathy_map_id' => 1, 'updated_at' => '2026-02-26', 'kernel_version' => '1.0'],
    ]);

    $agent = new QualityEvaluatorAgent(
        stageNumber: 1,
        scenarioContext: 'Test',
        beliefs: ['Test belief'],
        texts: [],
        kernel: $kernel,
    );

    $instructions = $agent->instructions();

    expect($instructions)
        ->toContain('Empathy-Verankerung')
        ->toContain('empathy_alignment')
        ->toContain('Mirror Token');
});

test('empathy_alignment does NOT appear when kernel is null', function () {
    $agent = new QualityEvaluatorAgent(
        stageNumber: 1,
        scenarioContext: 'Test',
        beliefs: ['Test belief'],
        texts: [],
    );

    $instructions = $agent->instructions();

    expect($instructions)->not->toContain('empathy_alignment');
});

test('schema includes empathy_alignment and mirror_tokens_found when kernel present', function () {
    $kernel = EmpathyKernel::fromArray([
        'fears' => ['Angst'],
        'longings' => ['Sicherheit'],
        'doubts' => ['Zweifel'],
        'mirrorTokens' => ['Token'],
        'sceneAnchors' => ['environment' => [], 'experience' => [], 'values' => []],
        'decisionCriteria' => [],
        'throughline' => 'Test',
        'sourceMeta' => ['empathy_map_id' => 1, 'updated_at' => '2026-02-26', 'kernel_version' => '1.0'],
    ]);

    $agent = new QualityEvaluatorAgent(
        stageNumber: 1,
        scenarioContext: '',
        beliefs: [],
        texts: [],
        kernel: $kernel,
    );

    $schema = new \Illuminate\JsonSchema\JsonSchemaTypeFactory;
    $result = $agent->schema($schema);

    expect($result)->toHaveKey('evaluations');
    // Serialize the evaluations schema to check for empathy fields
    $schemaJson = json_encode($result['evaluations']->toArray());
    expect($schemaJson)->toContain('empathy_alignment');
    expect($schemaJson)->toContain('mirror_tokens_found');
});

test('empathy reject rules appear when config empathy_rejects_hard is true and kernel present', function () {
    config(['venditorix.evaluator.empathy_rejects_hard' => true]);

    $kernel = EmpathyKernel::fromArray([
        'fears' => ['Angst'],
        'longings' => ['Sicherheit'],
        'doubts' => ['Zweifel'],
        'mirrorTokens' => ['Token'],
        'sceneAnchors' => ['environment' => [], 'experience' => [], 'values' => []],
        'decisionCriteria' => [],
        'throughline' => 'Test',
        'sourceMeta' => ['empathy_map_id' => 1, 'updated_at' => '2026-02-26', 'kernel_version' => '1.0'],
    ]);

    $agent = new QualityEvaluatorAgent(
        stageNumber: 1,
        scenarioContext: 'Test',
        beliefs: ['Test belief'],
        texts: [],
        kernel: $kernel,
    );

    $instructions = $agent->instructions();

    expect($instructions)
        ->toContain('Mirror-Token-Verweigerung')
        ->toContain('Longing-Vakuum');
});

test('empathy reject rules do NOT appear when empathy_rejects_hard is false', function () {
    config(['venditorix.evaluator.empathy_rejects_hard' => false]);

    $kernel = EmpathyKernel::fromArray([
        'fears' => ['Angst'],
        'longings' => ['Sicherheit'],
        'doubts' => ['Zweifel'],
        'mirrorTokens' => ['Token'],
        'sceneAnchors' => ['environment' => [], 'experience' => [], 'values' => []],
        'decisionCriteria' => [],
        'throughline' => 'Test',
        'sourceMeta' => ['empathy_map_id' => 1, 'updated_at' => '2026-02-26', 'kernel_version' => '1.0'],
    ]);

    $agent = new QualityEvaluatorAgent(
        stageNumber: 1,
        scenarioContext: 'Test',
        beliefs: ['Test belief'],
        texts: [],
        kernel: $kernel,
    );

    $instructions = $agent->instructions();

    expect($instructions)->not->toContain('Mirror-Token-Verweigerung');
});
