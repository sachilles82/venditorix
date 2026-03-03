<?php

use App\Ai\Agents\QualityEvaluatorAgent;
use App\Ai\Agents\Stage01WarmUpAgentV2;
use App\Ai\Support\EmpathyKernel;
use App\Enums\StageStatus;
use App\Jobs\GenerateScriptStage;
use App\Models\Belief;
use App\Models\Script;
use App\Models\ScriptStage;

function kernelWirklichkeitenFake(string $reasoning = 'Kernel test reasoning'): array
{
    return ['reasoning' => $reasoning, 'wirklichkeiten' => [
        ['a' => 'Vermutlich', 'b' => 'haben Sie beim vergleichen lange ueberlegt', 'c' => 'weil echte Sicherheit zaehlt', 'd' => 'oder?', 'belief_reference' => 'Zu teuer', 'psychological_layer' => 'environment', 'is_deduced' => false],
        ['a' => 'Eventuell', 'b' => 'kennen Sie das fehler Gefuehl', 'c' => 'denn Vertrauen entsteht durch Klarheit', 'd' => 'nicht wahr?', 'belief_reference' => 'Zu teuer', 'psychological_layer' => 'experience', 'is_deduced' => true],
        ['a' => 'Vielleicht', 'b' => 'legen Sie Wert darauf machen', 'c' => 'weil Planungssicherheit zaehlt', 'd' => 'oder?', 'belief_reference' => 'Zu teuer', 'psychological_layer' => 'values', 'is_deduced' => true],
    ]];
}

function kernelPassingCertificationFake(): array
{
    return [
        'reasoning' => 'Good quality with empathy',
        'evaluations' => [[
            'text_id' => 1,
            'scores' => [
                'gedankenlesen_effekt' => 5,
                'belief_stimmigkeit' => 5,
                'natuerlichkeit' => 4,
                'zielgruppen_passung' => 4,
                'dramaturgie' => 4,
                'formeltreue' => 5,
                'kybernetische_reihenfolge' => 5,
                'reframe_qualitaet' => 5,
                'ebenen_kalibrierung' => 5,
            ],
            'overall' => 4.6,
            'summary' => 'Exzellente Fuchs-Qualitaet.',
            'reframe_level' => 'superior',
            'dornen_vermieden' => true,
            'triggered_need' => 'sicherheit',
            'empathy_alignment' => 4,
            'mirror_tokens_found' => ['vergleicht'],
        ]],
        'ranking' => [1],
        'recommends_certification' => true,
        'detected_vague_terms' => [],
        'syntax_valid' => true,
    ];
}

/**
 * Helper to create a script with empathy map and a belief that has pre-set reframe logic.
 *
 * @return array{script: Script, stage: ScriptStage}
 */
function createKernelTestSetup(): array
{
    $script = Script::factory()->withEmpathyMap()->create();
    $belief = Belief::factory()->general()->withReframeLogicV2(
        principle: 'Echte Sicherheit entsteht durch Werthaltigkeit.',
        folkRule: 'Wer billig kauft, kauft zweimal.',
    )->create(['text' => 'Zu teuer']);
    $script->beliefs()->attach($belief);
    $stage = ScriptStage::factory()->create([
        'script_id' => $script->id,
        'stage_number' => 1,
    ]);

    return ['script' => $script, 'stage' => $stage];
}

// --- A) Kernel Persistence ---

test('kernel snapshot and hash are persisted to stage after orchestrator generate', function () {
    Stage01WarmUpAgentV2::fake([kernelWirklichkeitenFake()]);
    QualityEvaluatorAgent::fake([kernelPassingCertificationFake()]);

    ['stage' => $stage] = createKernelTestSetup();

    GenerateScriptStage::dispatchSync($stage);

    $stage->refresh();

    expect($stage->empathy_kernel_snapshot)->toBeArray()
        ->and($stage->empathy_kernel_snapshot)->toHaveKeys(['fears', 'longings', 'mirrorTokens', 'sceneAnchors'])
        ->and($stage->empathy_kernel_hash)->toBeString()->not->toBeEmpty();

    $kernel = EmpathyKernel::fromArray($stage->empathy_kernel_snapshot);
    expect($kernel->hash())->toBe($stage->empathy_kernel_hash);
});

test('kernel snapshot is available before validateWirklichkeiten runs', function () {
    Stage01WarmUpAgentV2::fake([kernelWirklichkeitenFake()]);
    QualityEvaluatorAgent::fake([kernelPassingCertificationFake()]);

    ['stage' => $stage] = createKernelTestSetup();

    GenerateScriptStage::dispatchSync($stage);

    $stage->refresh();

    $audit = $stage->policy_audit;
    expect($audit['checks'])->toHaveKeys(['mirror_token_b', 'longing_hinge_c']);
});

test('kernel hash in DB matches kernel content hash', function () {
    Stage01WarmUpAgentV2::fake([kernelWirklichkeitenFake()]);
    QualityEvaluatorAgent::fake([kernelPassingCertificationFake()]);

    ['stage' => $stage] = createKernelTestSetup();

    GenerateScriptStage::dispatchSync($stage);

    $stage->refresh();

    $expectedHash = hash('sha256', json_encode($stage->empathy_kernel_snapshot));
    expect($stage->empathy_kernel_hash)->toBe($expectedHash);
});

// --- B) certifyBlocks reads kernel from stage snapshot ---

test('policy audit contains mirror_token_b and longing_hinge_c when kernel present', function () {
    Stage01WarmUpAgentV2::fake([kernelWirklichkeitenFake()]);
    QualityEvaluatorAgent::fake([kernelPassingCertificationFake()]);

    ['stage' => $stage] = createKernelTestSetup();

    GenerateScriptStage::dispatchSync($stage);

    $stage->refresh();
    $checks = $stage->policy_audit['checks'];

    expect($checks)->toHaveKeys(['mirror_token_b', 'longing_hinge_c'])
        ->and($checks['mirror_token_b'])->toHaveKey('passed')
        ->and($checks['longing_hinge_c'])->toHaveKey('passed');
});

test('policy audit does NOT contain empathy checks when no empathy map', function () {
    Stage01WarmUpAgentV2::fake([kernelWirklichkeitenFake()]);
    QualityEvaluatorAgent::fake([kernelPassingCertificationFake()]);

    $script = Script::factory()->create();
    $belief = Belief::factory()->general()->withReframeLogicV2(
        principle: 'Reframe vorhanden.',
        folkRule: 'Wer billig kauft, kauft zweimal.',
    )->create(['text' => 'Zu teuer']);
    $script->beliefs()->attach($belief);
    $stage = ScriptStage::factory()->create([
        'script_id' => $script->id,
        'stage_number' => 1,
    ]);

    GenerateScriptStage::dispatchSync($stage);

    $stage->refresh();
    $checks = $stage->policy_audit['checks'];

    expect($checks)->not->toHaveKey('mirror_token_b')
        ->and($checks)->not->toHaveKey('longing_hinge_c');
});

// --- C) Empathy Repair Hints per example_index/layer ---

test('correction feedback includes per-example empathy repair hints on check failure', function () {
    Stage01WarmUpAgentV2::fake([
        kernelWirklichkeitenFake('Bad output'),
        kernelWirklichkeitenFake('Corrected output'),
    ]);

    QualityEvaluatorAgent::fake([
        [
            'reasoning' => 'Low quality',
            'evaluations' => [[
                'text_id' => 1,
                'scores' => [
                    'gedankenlesen_effekt' => 2,
                    'belief_stimmigkeit' => 2,
                    'natuerlichkeit' => 3,
                    'zielgruppen_passung' => 3,
                    'dramaturgie' => 2,
                    'formeltreue' => 3,
                    'kybernetische_reihenfolge' => 3,
                    'reframe_qualitaet' => 2,
                    'ebenen_kalibrierung' => 2,
                ],
                'overall' => 2.5,
                'summary' => 'Mangelhaft.',
                'reframe_level' => 'stagnant',
                'dornen_vermieden' => false,
                'triggered_need' => 'sicherheit',
                'empathy_alignment' => 1,
                'mirror_tokens_found' => [],
            ]],
            'ranking' => [1],
            'recommends_certification' => false,
            'detected_vague_terms' => [],
            'syntax_valid' => true,
        ],
        kernelPassingCertificationFake(),
    ]);

    ['stage' => $stage] = createKernelTestSetup();

    GenerateScriptStage::dispatchSync($stage);

    $stage->refresh();
    expect($stage->status)->toBe(StageStatus::Generated);

    Stage01WarmUpAgentV2::assertPrompted(fn ($prompt) => $prompt->contains('Korrektur-Anweisung'));
});

// --- D) Kernel-Persistierungs-Guardrail ---

test('kernel_missing flag is set in policy_audit when empathy_map_id set but kernel null', function () {
    QualityEvaluatorAgent::fake([kernelPassingCertificationFake()]);

    $script = Script::factory()->withEmpathyMap()->create();
    $belief = Belief::factory()->general()->withReframeLogicV2(
        principle: 'Reframe vorhanden.',
        folkRule: 'Wer billig kauft, kauft zweimal.',
    )->create(['text' => 'Zu teuer']);
    $script->beliefs()->attach($belief);
    $stage = ScriptStage::factory()->create([
        'script_id' => $script->id,
        'stage_number' => 1,
    ]);

    $mockOrchestrator = Mockery::mock(\App\Ai\Agents\ScriptOrchestratorAgent::class)->makePartial();
    $mockOrchestrator->shouldReceive('generate')->once()->andReturn([
        'reasoning' => 'Test',
        'blocks' => [
            ['block_type' => 'A', 'label' => 'A1', 'content' => 'Vermutlich', 'sort_order' => 1, 'example_index' => 1, 'psychological_layer' => 'environment'],
            ['block_type' => 'B', 'label' => 'B1', 'content' => 'haben Sie erlebt', 'sort_order' => 2, 'example_index' => 1, 'psychological_layer' => 'environment'],
            ['block_type' => 'C', 'label' => 'C1', 'content' => 'weil Sicherheit zaehlt', 'sort_order' => 3, 'example_index' => 1, 'psychological_layer' => 'environment'],
            ['block_type' => 'D', 'label' => 'D1', 'content' => 'oder?', 'sort_order' => 4, 'example_index' => 1, 'psychological_layer' => 'environment'],
            ['block_type' => 'A', 'label' => 'A2', 'content' => 'Eventuell', 'sort_order' => 5, 'example_index' => 2, 'psychological_layer' => 'experience'],
            ['block_type' => 'B', 'label' => 'B2', 'content' => 'kennen Sie das', 'sort_order' => 6, 'example_index' => 2, 'psychological_layer' => 'experience'],
            ['block_type' => 'C', 'label' => 'C2', 'content' => 'denn Beratung zaehlt', 'sort_order' => 7, 'example_index' => 2, 'psychological_layer' => 'experience'],
            ['block_type' => 'D', 'label' => 'D2', 'content' => 'nicht wahr?', 'sort_order' => 8, 'example_index' => 2, 'psychological_layer' => 'experience'],
            ['block_type' => 'A', 'label' => 'A3', 'content' => 'Vielleicht', 'sort_order' => 9, 'example_index' => 3, 'psychological_layer' => 'values'],
            ['block_type' => 'B', 'label' => 'B3', 'content' => 'legen Sie Wert', 'sort_order' => 10, 'example_index' => 3, 'psychological_layer' => 'values'],
            ['block_type' => 'C', 'label' => 'C3', 'content' => 'da Vertrauen entsteht', 'sort_order' => 11, 'example_index' => 3, 'psychological_layer' => 'values'],
            ['block_type' => 'D', 'label' => 'D3', 'content' => 'oder?', 'sort_order' => 12, 'example_index' => 3, 'psychological_layer' => 'values'],
        ],
        'usage' => new \Laravel\Ai\Responses\Data\Usage(100, 200),
        'meta' => new \Laravel\Ai\Responses\Data\Meta(provider: 'deepseek', model: 'deepseek-chat'),
        'empathy_kernel' => null,
        'empathy_kernel_hash' => null,
        'selection_meta' => [],
    ]);
    $mockOrchestrator->shouldReceive('buildEmpathyRepairHints')->andReturn('');

    $job = new GenerateScriptStage($stage);
    $job->handle($mockOrchestrator);

    $stage->refresh();

    expect($stage->policy_audit['meta'])->toHaveKey('kernel_missing')
        ->and($stage->policy_audit['meta']['kernel_missing'])->toBeTrue();
});

test('correction feedback includes kernel_missing warning when empathy_map_id set but kernel null', function () {
    $failingEval = [
        'reasoning' => 'Low quality',
        'evaluations' => [[
            'text_id' => 1,
            'scores' => [
                'gedankenlesen_effekt' => 2,
                'belief_stimmigkeit' => 2,
                'natuerlichkeit' => 3,
                'zielgruppen_passung' => 3,
                'dramaturgie' => 2,
                'formeltreue' => 3,
                'kybernetische_reihenfolge' => 3,
                'reframe_qualitaet' => 2,
                'ebenen_kalibrierung' => 2,
            ],
            'overall' => 2.5,
            'summary' => 'Mangelhaft.',
            'reframe_level' => 'stagnant',
            'dornen_vermieden' => false,
            'triggered_need' => 'sicherheit',
            'empathy_alignment' => 1,
            'mirror_tokens_found' => [],
        ]],
        'ranking' => [1],
        'recommends_certification' => false,
        'detected_vague_terms' => [],
        'syntax_valid' => true,
    ];

    QualityEvaluatorAgent::fake([$failingEval, kernelPassingCertificationFake()]);

    $script = Script::factory()->withEmpathyMap()->create();
    $belief = Belief::factory()->general()->withReframeLogicV2(
        principle: 'Reframe vorhanden.',
        folkRule: 'Wer billig kauft, kauft zweimal.',
    )->create(['text' => 'Zu teuer']);
    $script->beliefs()->attach($belief);
    $stage = ScriptStage::factory()->create([
        'script_id' => $script->id,
        'stage_number' => 1,
    ]);

    $blocks = [
        ['block_type' => 'A', 'label' => 'A1', 'content' => 'Vermutlich', 'sort_order' => 1, 'example_index' => 1, 'psychological_layer' => 'environment'],
        ['block_type' => 'B', 'label' => 'B1', 'content' => 'haben Sie erlebt', 'sort_order' => 2, 'example_index' => 1, 'psychological_layer' => 'environment'],
        ['block_type' => 'C', 'label' => 'C1', 'content' => 'weil Sicherheit zaehlt', 'sort_order' => 3, 'example_index' => 1, 'psychological_layer' => 'environment'],
        ['block_type' => 'D', 'label' => 'D1', 'content' => 'oder?', 'sort_order' => 4, 'example_index' => 1, 'psychological_layer' => 'environment'],
        ['block_type' => 'A', 'label' => 'A2', 'content' => 'Eventuell', 'sort_order' => 5, 'example_index' => 2, 'psychological_layer' => 'experience'],
        ['block_type' => 'B', 'label' => 'B2', 'content' => 'kennen Sie das', 'sort_order' => 6, 'example_index' => 2, 'psychological_layer' => 'experience'],
        ['block_type' => 'C', 'label' => 'C2', 'content' => 'denn Beratung zaehlt', 'sort_order' => 7, 'example_index' => 2, 'psychological_layer' => 'experience'],
        ['block_type' => 'D', 'label' => 'D2', 'content' => 'nicht wahr?', 'sort_order' => 8, 'example_index' => 2, 'psychological_layer' => 'experience'],
        ['block_type' => 'A', 'label' => 'A3', 'content' => 'Vielleicht', 'sort_order' => 9, 'example_index' => 3, 'psychological_layer' => 'values'],
        ['block_type' => 'B', 'label' => 'B3', 'content' => 'legen Sie Wert', 'sort_order' => 10, 'example_index' => 3, 'psychological_layer' => 'values'],
        ['block_type' => 'C', 'label' => 'C3', 'content' => 'da Vertrauen entsteht', 'sort_order' => 11, 'example_index' => 3, 'psychological_layer' => 'values'],
        ['block_type' => 'D', 'label' => 'D3', 'content' => 'oder?', 'sort_order' => 12, 'example_index' => 3, 'psychological_layer' => 'values'],
    ];

    $baseResponse = [
        'reasoning' => 'Test',
        'blocks' => $blocks,
        'usage' => new \Laravel\Ai\Responses\Data\Usage(100, 200),
        'meta' => new \Laravel\Ai\Responses\Data\Meta(provider: 'deepseek', model: 'deepseek-chat'),
        'empathy_kernel' => null,
        'empathy_kernel_hash' => null,
        'selection_meta' => [],
    ];

    $capturedPrompts = [];

    $mockOrchestrator = Mockery::mock(\App\Ai\Agents\ScriptOrchestratorAgent::class)->makePartial();
    $mockOrchestrator->shouldReceive('generate')->twice()->andReturnUsing(
        function ($script, $stageNumber, $exampleCount, $correctionFeedback) use ($baseResponse, &$capturedPrompts) {
            $capturedPrompts[] = $correctionFeedback;

            return $baseResponse;
        }
    );
    $mockOrchestrator->shouldReceive('buildEmpathyRepairHints')->andReturn('');

    $job = new GenerateScriptStage($stage);
    $job->handle($mockOrchestrator);

    expect($capturedPrompts)->toHaveCount(2)
        ->and($capturedPrompts[0])->toBeNull()
        ->and($capturedPrompts[1])->toContain('WARNUNG: Empathy-Kernel fehlt trotz verknuepfter EmpathyMap')
        ->and($capturedPrompts[1])->toContain('Korrektur-Anweisung');
});

test('kernel_missing flag is NOT set when kernel is properly persisted', function () {
    Stage01WarmUpAgentV2::fake([kernelWirklichkeitenFake()]);
    QualityEvaluatorAgent::fake([kernelPassingCertificationFake()]);

    ['stage' => $stage] = createKernelTestSetup();

    GenerateScriptStage::dispatchSync($stage);

    $stage->refresh();

    expect($stage->policy_audit['meta'])->not->toHaveKey('kernel_missing');
});

// --- Empathy kernel snapshot null when no empathy map ---

test('empathy kernel snapshot remains null when script has no empathy map', function () {
    Stage01WarmUpAgentV2::fake([kernelWirklichkeitenFake()]);
    QualityEvaluatorAgent::fake([kernelPassingCertificationFake()]);

    $script = Script::factory()->create();
    $belief = Belief::factory()->general()->withReframeLogicV2(
        principle: 'Reframe vorhanden.',
        folkRule: 'Wer billig kauft, kauft zweimal.',
    )->create(['text' => 'Zu teuer']);
    $script->beliefs()->attach($belief);
    $stage = ScriptStage::factory()->create([
        'script_id' => $script->id,
        'stage_number' => 1,
    ]);

    GenerateScriptStage::dispatchSync($stage);

    $stage->refresh();

    expect($stage->empathy_kernel_snapshot)->toBeNull()
        ->and($stage->empathy_kernel_hash)->toBeNull();
});
