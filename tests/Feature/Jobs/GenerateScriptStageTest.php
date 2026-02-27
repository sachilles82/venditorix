<?php

use App\Ai\Agents\QualityEvaluatorAgent;
use App\Ai\Agents\Stage01WarmUpAgent;
use App\Enums\ScriptStatus;
use App\Enums\StageStatus;
use App\Jobs\GenerateScriptStage;
use App\Models\Belief;
use App\Models\Script;
use App\Models\ScriptStage;

function wirklichkeitenFake(string $reasoning = 'Test reasoning'): array
{
    return ['reasoning' => $reasoning, 'wirklichkeiten' => [
        ['a' => 'Vermutlich', 'b' => 'haben Sie erlebt', 'c' => 'weil Anbieter nur an Provision denken', 'd' => 'oder?', 'belief_reference' => 'Zu teuer', 'psychological_layer' => 'environment', 'is_deduced' => false],
        ['a' => 'Eventuell', 'b' => 'kennen Sie das Gefuehl', 'c' => 'denn echte Beratung zaehlt', 'd' => 'nicht wahr?', 'belief_reference' => 'Zu teuer', 'psychological_layer' => 'experience', 'is_deduced' => true],
        ['a' => 'Vielleicht', 'b' => 'legen Sie Wert darauf', 'c' => 'da Vertrauen entsteht', 'd' => 'oder?', 'belief_reference' => 'Zu teuer', 'psychological_layer' => 'values', 'is_deduced' => true],
    ]];
}

function passingCertificationFake(): array
{
    return ['reasoning' => 'Good quality', 'evaluations' => [['text_id' => 1, 'scores' => ['gedankenlesen_effekt' => 5, 'belief_stimmigkeit' => 5, 'natuerlichkeit' => 4, 'zielgruppen_passung' => 4, 'dramaturgie' => 4, 'formeltreue' => 5, 'kybernetische_reihenfolge' => 5, 'reframe_qualitaet' => 5], 'overall' => 4.6, 'summary' => 'Exzellente Fuchs-Qualitaet.']], 'ranking' => [1], 'recommends_certification' => true, 'detected_vague_terms' => [], 'syntax_valid' => true];
}

test('job generates blocks for a script stage', function () {
    Stage01WarmUpAgent::fake([wirklichkeitenFake()]);
    QualityEvaluatorAgent::fake([passingCertificationFake()]);

    $script = Script::factory()->create();
    $belief = Belief::factory()->general()->create(['text' => 'Zu teuer']);
    $script->beliefs()->attach($belief);
    $stage = ScriptStage::factory()->create([
        'script_id' => $script->id,
        'stage_number' => 1,
    ]);

    GenerateScriptStage::dispatchSync($stage);

    $stage->refresh();
    $script->refresh();

    expect($stage->blocks)->toHaveCount(12)
        ->and($stage->status)->toBe(StageStatus::Generated)
        ->and($stage->generated_text)->not->toBeNull()
        ->and($script->status)->toBe(ScriptStatus::Complete);
});

test('job sets error status on failure', function () {
    // Stage 99 is not implemented — will throw InvalidArgumentException
    $script = Script::factory()->create();
    $stage = ScriptStage::factory()->create([
        'script_id' => $script->id,
        'stage_number' => 99,
    ]);

    try {
        GenerateScriptStage::dispatchSync($stage);
    } catch (\Throwable) {
        // Expected
    }

    $script->refresh();
    expect($script->status)->toBe(ScriptStatus::Error);
});

test('job passes example count to orchestrator', function () {
    Stage01WarmUpAgent::fake([wirklichkeitenFake()]);
    QualityEvaluatorAgent::fake([passingCertificationFake()]);

    $script = Script::factory()->create();
    $stage = ScriptStage::factory()->create([
        'script_id' => $script->id,
        'stage_number' => 1,
        'example_count' => 4,
    ]);

    GenerateScriptStage::dispatchSync($stage);

    $stage->refresh();
    expect($stage->status)->toBe(StageStatus::Generated);
});

test('job stores reasoning from agent response', function () {
    Stage01WarmUpAgent::fake([
        wirklichkeitenFake('Belief "Zu teuer" (general) -> leichtes Ja. Tonalitaet: POS + skeptisch.'),
    ]);
    QualityEvaluatorAgent::fake([passingCertificationFake()]);

    $script = Script::factory()->create();
    $belief = Belief::factory()->general()->create(['text' => 'Zu teuer']);
    $script->beliefs()->attach($belief);
    $stage = ScriptStage::factory()->create([
        'script_id' => $script->id,
        'stage_number' => 1,
    ]);

    GenerateScriptStage::dispatchSync($stage);

    $stage->refresh();

    expect($stage->reasoning)->toBe('Belief "Zu teuer" (general) -> leichtes Ja. Tonalitaet: POS + skeptisch.');
});

test('job retries generation when certification score is below threshold', function () {
    // First call returns output (will fail certification), second call returns corrected output
    Stage01WarmUpAgent::fake([
        wirklichkeitenFake('Bad reasoning'),
        wirklichkeitenFake('Corrected reasoning'),
    ]);

    // Mock QualityEvaluatorAgent: first call returns low score, second returns high score
    QualityEvaluatorAgent::fake([
        ['reasoning' => 'Pitch detected', 'evaluations' => [['text_id' => 1, 'scores' => ['gedankenlesen_effekt' => 2, 'belief_stimmigkeit' => 2, 'natuerlichkeit' => 3, 'zielgruppen_passung' => 3, 'dramaturgie' => 2, 'formeltreue' => 3, 'kybernetische_reihenfolge' => 3, 'reframe_qualitaet' => 2], 'overall' => 2.5, 'summary' => 'Pitch-Verbot in C-Teil verletzt.']], 'ranking' => [1], 'recommends_certification' => false, 'detected_vague_terms' => [], 'syntax_valid' => true],
        passingCertificationFake(),
    ]);

    $script = Script::factory()->create();
    $belief = Belief::factory()->general()->create(['text' => 'Zu teuer']);
    $script->beliefs()->attach($belief);
    $stage = ScriptStage::factory()->create([
        'script_id' => $script->id,
        'stage_number' => 1,
    ]);

    GenerateScriptStage::dispatchSync($stage);

    $stage->refresh();

    // Second attempt's blocks should be saved (12 blocks from 3 wirklichkeiten)
    expect($stage->blocks)->toHaveCount(12)
        ->and($stage->status)->toBe(StageStatus::Generated);

    // The Stage01WarmUpAgent should have been prompted twice (initial + correction)
    Stage01WarmUpAgent::assertPrompted(fn ($prompt) => $prompt->contains('Korrektur-Anweisung'));
});

it('policy_audit includes all new checks after validation', function () {
    // Setup: Create a script with an attached belief
    $script = Script::factory()->create();
    $belief = Belief::factory()->environment()->create();
    $script->beliefs()->attach($belief);

    $stage = ScriptStage::factory()->create([
        'script_id' => $script->id,
        'stage_number' => 1,
        'example_count' => 1,
    ]);

    // Create blocks with known violations
    $stage->blocks()->createMany([
        ['block_type' => 'A', 'label' => 'Teil A', 'content' => 'Vermutlich', 'sort_order' => 0, 'example_index' => 0, 'psychological_layer' => 'environment'],
        ['block_type' => 'B', 'label' => 'Teil B', 'content' => 'Kennen Sie das? Sie sitzen am Tisch', 'sort_order' => 1, 'example_index' => 0, 'psychological_layer' => 'environment'],
        ['block_type' => 'C', 'label' => 'Teil C', 'content' => 'weil echte Klarheit nur dort entsteht wo man hinschaut', 'sort_order' => 2, 'example_index' => 0, 'psychological_layer' => 'environment'],
        ['block_type' => 'D', 'label' => 'Teil D', 'content' => 'oder?', 'sort_order' => 3, 'example_index' => 0, 'psychological_layer' => 'environment'],
    ]);

    // Call validateWirklichkeiten via reflection
    $job = new GenerateScriptStage($stage);
    $method = new \ReflectionMethod($job, 'validateWirklichkeiten');
    $method->setAccessible(true);
    $audit = $method->invoke($job, $stage);

    // Verify all expected checks are present
    expect($audit['checks'])->toHaveKeys([
        'a_staffelung',
        'd_variation',
        'single_hinge_in_c',
        'hinge_in_b',
        'c_starts_with_hinge',
        'b_starter_overlap',
        'scene_cliche',
        'akademik_in_c',
        'c_schablonen',
        'forbidden_b_starters',
    ]);

    // Verify our new checks caught the violations
    expect($audit['checks']['c_schablonen']['passed'])->toBeFalse()
        ->and($audit['checks']['forbidden_b_starters']['passed'])->toBeFalse()
        ->and($audit['checks']['scene_cliche']['passed'])->toBeFalse();
});
