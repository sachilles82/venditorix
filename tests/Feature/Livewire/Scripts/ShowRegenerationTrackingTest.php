<?php

use App\Ai\Agents\ScriptOrchestratorAgent;
use App\Ai\Agents\StageAgent;
use App\Enums\GenerationType;
use App\Enums\StageStatus;
use App\Livewire\Scripts\Show;
use App\Models\GenerationLog;
use App\Models\Script;
use App\Models\ScriptStage;
use App\Models\StageBlock;
use App\Models\User;
use Laravel\Ai\Responses\Data\Meta;
use Laravel\Ai\Responses\Data\Usage;
use Laravel\Ai\Responses\StructuredAgentResponse;
use Livewire\Livewire;

beforeEach(function () {
    $this->user = User::factory()->create();
    $this->actingAs($this->user);

    $this->script = Script::factory()->create([
        'user_id' => $this->user->id,
        'ai_provider' => 'deepseek',
        'ai_model' => 'deepseek-chat',
    ]);
    $this->stage = ScriptStage::factory()->create([
        'script_id' => $this->script->id,
        'stage_number' => 1,
        'status' => StageStatus::Generated,
        'ai_provider' => 'deepseek',
        'ai_model' => 'deepseek-chat',
        'prompt_tokens' => 1000,
        'completion_tokens' => 500,
        'total_cost' => 0.000490,
    ]);
    $this->block = StageBlock::factory()->create([
        'script_stage_id' => $this->stage->id,
        'block_type' => 'A',
        'label' => 'Startsequenz',
        'content' => 'Original content',
        'sort_order' => 0,
    ]);
});

it('creates generation log and updates stage totals on block regeneration', function () {
    $usage = new Usage(promptTokens: 800, completionTokens: 300);
    $meta = new Meta(provider: 'deepseek', model: 'deepseek-chat');

    $mockResponse = new StructuredAgentResponse(
        invocationId: 'test-id',
        structured: [
            'blocks' => [
                ['block_type' => 'A', 'label' => 'Startsequenz', 'content' => 'Regenerated content'],
            ],
        ],
        text: '',
        usage: $usage,
        meta: $meta,
    );

    $mockAgent = Mockery::mock(StageAgent::class);
    $mockAgent->shouldReceive('prompt')->once()->andReturn($mockResponse);

    $orchestrator = Mockery::mock(ScriptOrchestratorAgent::class);
    $orchestrator->shouldReceive('resolveAgent')->once()->andReturn($mockAgent);
    app()->instance(ScriptOrchestratorAgent::class, $orchestrator);

    Livewire::test(Show::class, ['script' => $this->script])
        ->call('openStage', $this->stage->id)
        ->call('regenerateBlock', $this->block->id);

    expect(GenerationLog::count())->toBe(1);

    $log = GenerationLog::first();
    expect($log->generation_type)->toBe(GenerationType::BlockRegen)
        ->and($log->prompt_tokens)->toBe(800)
        ->and($log->completion_tokens)->toBe(300);

    $this->stage->refresh();
    expect($this->stage->prompt_tokens)->toBe(1800)
        ->and($this->stage->completion_tokens)->toBe(800);
});

it('creates generation log on example regeneration', function () {
    StageBlock::factory()->create(['script_stage_id' => $this->stage->id, 'block_type' => 'B', 'label' => 'Wahrnehmungsbruecke', 'content' => 'B', 'sort_order' => 1]);
    StageBlock::factory()->create(['script_stage_id' => $this->stage->id, 'block_type' => 'C', 'label' => 'Volksglaubenssatz', 'content' => 'C', 'sort_order' => 2]);
    StageBlock::factory()->create(['script_stage_id' => $this->stage->id, 'block_type' => 'D', 'label' => 'Bestaetigungstag', 'content' => 'D', 'sort_order' => 3]);

    $usage = new Usage(promptTokens: 1200, completionTokens: 600);
    $meta = new Meta(provider: 'deepseek', model: 'deepseek-chat');

    $mockResponse = new StructuredAgentResponse(
        invocationId: 'test-id',
        structured: [
            'blocks' => [
                ['block_type' => 'A', 'label' => 'Startsequenz', 'content' => 'New A'],
                ['block_type' => 'B', 'label' => 'Wahrnehmungsbruecke', 'content' => 'New B'],
                ['block_type' => 'C', 'label' => 'Volksglaubenssatz', 'content' => 'New C'],
                ['block_type' => 'D', 'label' => 'Bestaetigungstag', 'content' => 'New D'],
            ],
        ],
        text: '',
        usage: $usage,
        meta: $meta,
    );

    $mockAgent = Mockery::mock(StageAgent::class);
    $mockAgent->shouldReceive('prompt')->once()->andReturn($mockResponse);

    $orchestrator = Mockery::mock(ScriptOrchestratorAgent::class);
    $orchestrator->shouldReceive('resolveAgent')->once()->andReturn($mockAgent);
    app()->instance(ScriptOrchestratorAgent::class, $orchestrator);

    Livewire::test(Show::class, ['script' => $this->script])
        ->call('openStage', $this->stage->id)
        ->call('regenerateExample', 0, 'mittel');

    expect(GenerationLog::count())->toBe(1);

    $log = GenerationLog::first();
    expect($log->generation_type)->toBe(GenerationType::ExampleRegen)
        ->and($log->prompt_tokens)->toBe(1200)
        ->and($log->completion_tokens)->toBe(600);
});
