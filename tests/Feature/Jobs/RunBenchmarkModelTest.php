<?php

use App\Ai\Agents\ScriptOrchestratorAgent;
use App\Enums\BenchmarkResultStatus;
use App\Enums\BenchmarkRunStatus;
use App\Jobs\RunBenchmarkModel;
use App\Models\Belief;
use App\Models\BenchmarkResult;
use App\Models\BenchmarkRun;
use App\Models\BenchmarkScenario;
use App\Models\Industry;
use App\Models\Product;
use App\Models\Script;
use App\Models\TargetAudience;
use App\Models\User;

beforeEach(function () {
    $this->user = User::factory()->create();
    $this->industry = Industry::factory()->create();
    $this->product = Product::factory()->create(['industry_id' => $this->industry->id]);
    $this->audience = TargetAudience::factory()->create();
    $this->beliefs = Belief::factory()->count(2)->create();

    $this->scenario = BenchmarkScenario::factory()->create([
        'industry_id' => $this->industry->id,
        'product_id' => $this->product->id,
        'target_audience_id' => $this->audience->id,
        'fuchs_intensity' => 3,
    ]);
    $this->scenario->beliefs()->attach($this->beliefs->pluck('id'));

    $this->run = BenchmarkRun::factory()->create([
        'benchmark_scenario_id' => $this->scenario->id,
        'status' => BenchmarkRunStatus::Running,
    ]);

    $this->result = BenchmarkResult::factory()->create([
        'benchmark_run_id' => $this->run->id,
        'ai_provider' => 'deepseek',
        'ai_model' => 'deepseek-chat',
        'status' => BenchmarkResultStatus::Pending,
    ]);
});

it('can be serialized and unserialized for queue transport', function () {
    $job = new RunBenchmarkModel($this->result, $this->scenario, $this->user->id);

    $serialized = serialize($job);
    $restored = unserialize($serialized);

    expect($restored)->toBeInstanceOf(RunBenchmarkModel::class)
        ->and($restored->result->id)->toBe($this->result->id)
        ->and($restored->scenario->id)->toBe($this->scenario->id)
        ->and($restored->userId)->toBe($this->user->id);
});

it('creates a real benchmark script with correct fields', function () {
    // GenerateScriptStage will fail because orchestrator is not mocked,
    // but the Script should still be created before the error
    $orchestrator = Mockery::mock(ScriptOrchestratorAgent::class);
    $orchestrator->shouldReceive('generate')->andThrow(new RuntimeException('Test'));
    $orchestrator->shouldReceive('resolveAgent')->andThrow(new RuntimeException('Test'));
    app()->instance(ScriptOrchestratorAgent::class, $orchestrator);

    (new RunBenchmarkModel($this->result, $this->scenario, $this->user->id))->handle();

    $script = Script::where('is_benchmark', true)->first();
    expect($script)->not->toBeNull()
        ->and($script->name)->toContain('Benchmark:')
        ->and($script->user_id)->toBe($this->user->id)
        ->and($script->industry_id)->toBe($this->industry->id)
        ->and($script->product_id)->toBe($this->product->id)
        ->and($script->target_audience_id)->toBe($this->audience->id)
        ->and($script->ai_provider)->toBe('deepseek')
        ->and($script->ai_model)->toBe('deepseek-chat')
        ->and($script->is_benchmark)->toBeTrue()
        ->and($script->beliefs)->toHaveCount(2);

    // Stage was created
    $stage = $script->stages->first();
    expect($stage)->not->toBeNull()
        ->and($stage->stage_number)->toBe(1)
        ->and($stage->example_count)->toBe(3);
});

it('creates benchmark script with fuchs_intensity from scenario', function () {
    $this->scenario->update(['fuchs_intensity' => 5]);

    $orchestrator = Mockery::mock(ScriptOrchestratorAgent::class);
    $orchestrator->shouldReceive('generate')->andThrow(new RuntimeException('Test'));
    $orchestrator->shouldReceive('resolveAgent')->andThrow(new RuntimeException('Test'));
    app()->instance(ScriptOrchestratorAgent::class, $orchestrator);

    (new RunBenchmarkModel($this->result, $this->scenario->fresh(), $this->user->id))->handle();

    $script = Script::where('is_benchmark', true)->first();
    expect($script)->not->toBeNull()
        ->and((int) $script->fuchs_intensity)->toBe(5);
});

it('marks result as error on exception and completes run', function () {
    $orchestrator = Mockery::mock(ScriptOrchestratorAgent::class);
    $orchestrator->shouldReceive('generate')->andThrow(new RuntimeException('API error'));
    $orchestrator->shouldReceive('resolveAgent')->andThrow(new RuntimeException('API error'));
    app()->instance(ScriptOrchestratorAgent::class, $orchestrator);

    (new RunBenchmarkModel($this->result, $this->scenario, $this->user->id))->handle();

    $this->result->refresh();
    expect($this->result->status)->toBe(BenchmarkResultStatus::Error)
        ->and($this->result->error_message)->not->toBeNull();

    $this->run->refresh();
    expect($this->run->status)->toBe(BenchmarkRunStatus::Failed);
});

it('links benchmark result to created script on success', function () {
    $orchestrator = Mockery::mock(ScriptOrchestratorAgent::class);
    $orchestrator->shouldReceive('generate')->andReturn([
        'blocks' => [
            ['block_type' => 'A', 'label' => 'Startsequenz', 'content' => 'Test A', 'belief_reference' => 'Test', 'psychological_layer' => 'environment', 'is_deduced' => false, 'sort_order' => 0, 'example_index' => 0],
            ['block_type' => 'B', 'label' => 'Wahrnehmung', 'content' => 'Test B', 'belief_reference' => 'Test', 'psychological_layer' => 'environment', 'is_deduced' => false, 'sort_order' => 1, 'example_index' => 0],
            ['block_type' => 'C', 'label' => 'Volksglaubenssatz', 'content' => 'weil Test C', 'belief_reference' => 'Test', 'psychological_layer' => 'environment', 'is_deduced' => false, 'sort_order' => 2, 'example_index' => 0],
            ['block_type' => 'D', 'label' => 'Bestaetigungstag', 'content' => 'Kennen Sie das?', 'belief_reference' => 'Test', 'psychological_layer' => 'environment', 'is_deduced' => false, 'sort_order' => 3, 'example_index' => 0],
        ],
        'reasoning' => 'Test reasoning',
        'usage' => new \Laravel\Ai\Responses\Data\Usage(promptTokens: 1000, completionTokens: 500),
        'meta' => new \Laravel\Ai\Responses\Data\Meta(provider: 'deepseek', model: 'deepseek-chat'),
        'empathy_kernel' => null,
        'empathy_kernel_hash' => null,
        'selection_meta' => null,
    ]);
    $orchestrator->shouldReceive('resolveAgent')->andReturn(
        Mockery::mock(\App\Ai\Agents\StageAgent::class, [
            'scriptContext' => 'Test context',
        ])
    );
    $orchestrator->shouldReceive('buildEmpathyRepairHints')->andReturn('');
    app()->instance(ScriptOrchestratorAgent::class, $orchestrator);

    (new RunBenchmarkModel($this->result, $this->scenario, $this->user->id))->handle();

    $this->result->refresh();
    $script = Script::where('is_benchmark', true)->first();

    expect($this->result->status)->toBe(BenchmarkResultStatus::Completed)
        ->and($this->result->script_id)->toBe($script->id)
        ->and($this->result->generated_blocks)->toBeArray()
        ->and($this->result->generated_blocks)->toHaveCount(4)
        ->and($this->result->quality_score)->not->toBeNull()
        ->and($this->result->duration_ms)->toBeGreaterThan(0);
});
