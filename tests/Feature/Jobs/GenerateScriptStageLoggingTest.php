<?php

use App\Ai\Agents\QualityEvaluatorAgent;
use App\Ai\Agents\ScriptOrchestratorAgent;
use App\Enums\GenerationType;
use App\Jobs\GenerateScriptStage;
use App\Models\GenerationLog;
use App\Models\Script;
use App\Models\ScriptStage;

beforeEach(function () {
    $this->script = Script::factory()->create(['ai_provider' => 'deepseek', 'ai_model' => 'deepseek-chat']);
    $this->stage = ScriptStage::factory()->create([
        'script_id' => $this->script->id,
        'stage_number' => 1,
    ]);
});

it('creates a generation log entry on successful generation', function () {
    QualityEvaluatorAgent::fake([
        ['reasoning' => 'Good', 'evaluations' => [['text_id' => 1, 'scores' => ['gedankenlesen_effekt' => 5, 'belief_stimmigkeit' => 5, 'natuerlichkeit' => 5, 'zielgruppen_passung' => 5, 'dramaturgie' => 5, 'formeltreue' => 5, 'kybernetische_reihenfolge' => 5, 'reframe_qualitaet' => 5], 'overall' => 5.0, 'summary' => 'Excellent.']], 'ranking' => [1], 'recommends_certification' => true, 'detected_vague_terms' => [], 'syntax_valid' => true],
    ]);

    $mockUsage = new \stdClass;
    $mockUsage->promptTokens = 1500;
    $mockUsage->completionTokens = 800;

    $mockMeta = new \stdClass;
    $mockMeta->provider = 'deepseek';
    $mockMeta->model = 'deepseek-chat';

    $orchestrator = Mockery::mock(ScriptOrchestratorAgent::class);
    $orchestrator->shouldReceive('generate')
        ->once()
        ->andReturn([
            'reasoning' => 'Test reasoning',
            'blocks' => [
                ['block_type' => 'A', 'label' => 'Startsequenz', 'content' => 'Vermutlich', 'sort_order' => 0],
                ['block_type' => 'B', 'label' => 'Wahrnehmungsbruecke', 'content' => 'haben Sie erlebt', 'sort_order' => 1],
                ['block_type' => 'C', 'label' => 'Volksglaubenssatz', 'content' => 'weil echte Beratung zaehlt', 'sort_order' => 2],
                ['block_type' => 'D', 'label' => 'Bestaetigungstag', 'content' => 'oder?', 'sort_order' => 3],
            ],
            'usage' => $mockUsage,
            'meta' => $mockMeta,
        ]);

    (new GenerateScriptStage($this->stage))->handle($orchestrator);

    expect(GenerationLog::count())->toBe(1);

    $log = GenerationLog::first();
    expect($log->script_stage_id)->toBe($this->stage->id)
        ->and($log->generation_type)->toBe(GenerationType::Initial)
        ->and($log->ai_provider)->toBe('deepseek')
        ->and($log->ai_model)->toBe('deepseek-chat')
        ->and($log->prompt_tokens)->toBe(1500)
        ->and($log->completion_tokens)->toBe(800)
        ->and($log->duration_ms)->toBeGreaterThan(0);
});
