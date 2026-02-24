<?php

use App\Ai\Agents\ScriptOrchestratorAgent;
use App\Ai\Agents\StageAgent;
use App\Enums\BenchmarkResultStatus;
use App\Enums\BenchmarkRunStatus;
use App\Jobs\RunBenchmarkModel;
use App\Models\AiModelPrice;
use App\Models\Belief;
use App\Models\BenchmarkResult;
use App\Models\BenchmarkRun;
use App\Models\BenchmarkScenario;
use App\Models\Industry;
use App\Models\Product;
use App\Models\TargetAudience;
use Laravel\Ai\Responses\Data\Meta;
use Laravel\Ai\Responses\Data\Usage;
use Laravel\Ai\Responses\StructuredAgentResponse;

beforeEach(function () {
    $this->industry = Industry::factory()->create();
    $this->product = Product::factory()->create(['industry_id' => $this->industry->id]);
    $this->audience = TargetAudience::factory()->create();
    $this->beliefs = Belief::factory()->count(2)->create();

    $this->scenario = BenchmarkScenario::factory()->create([
        'industry_id' => $this->industry->id,
        'product_id' => $this->product->id,
        'target_audience_id' => $this->audience->id,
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
    $job = new RunBenchmarkModel($this->result, $this->scenario);

    $serialized = serialize($job);
    $restored = unserialize($serialized);

    expect($restored)->toBeInstanceOf(RunBenchmarkModel::class)
        ->and($restored->result->id)->toBe($this->result->id)
        ->and($restored->scenario->id)->toBe($this->scenario->id);
});

it('generates benchmark result and scores quality', function () {
    $wirklichkeitenResponse = [
        'reasoning' => 'Test reasoning',
        'wirklichkeiten' => [
            [
                'a' => 'Sie kennen das...',
                'b' => 'Wenn Sie dann...',
                'c' => 'Test C text',
                'd' => 'Kennen Sie das?',
                'belief_reference' => 'Test belief',
                'psychological_layer' => 'environment',
                'is_deduced' => false,
            ],
        ],
    ];

    $mockResponse = new StructuredAgentResponse(
        invocationId: 'test-invocation',
        structured: $wirklichkeitenResponse,
        text: '',
        usage: new Usage(promptTokens: 1500, completionTokens: 800),
        meta: new Meta(provider: 'deepseek', model: 'deepseek-chat'),
    );

    $mockAgent = Mockery::mock(StageAgent::class);
    $mockAgent->shouldReceive('prompt')->once()->andReturn($mockResponse);
    $mockAgent->shouldReceive('transformResponse')
        ->once()
        ->with($wirklichkeitenResponse)
        ->andReturn([
            'reasoning' => 'Test reasoning',
            'blocks' => [
                ['block_type' => 'A', 'label' => 'Startsequenz', 'content' => 'Sie kennen das...', 'belief_reference' => 'Test belief', 'psychological_layer' => 'environment', 'is_deduced' => false, 'sort_order' => 0],
                ['block_type' => 'B', 'label' => 'Wahrnehmung', 'content' => 'Wenn Sie dann...', 'belief_reference' => 'Test belief', 'psychological_layer' => 'environment', 'is_deduced' => false, 'sort_order' => 1],
                ['block_type' => 'C', 'label' => 'Volksglaubenssatz', 'content' => 'Test C text', 'belief_reference' => 'Test belief', 'psychological_layer' => 'environment', 'is_deduced' => false, 'sort_order' => 2],
                ['block_type' => 'D', 'label' => 'Bestaetigungstag', 'content' => 'Kennen Sie das?', 'belief_reference' => 'Test belief', 'psychological_layer' => 'environment', 'is_deduced' => false, 'sort_order' => 3],
            ],
        ]);

    $orchestrator = Mockery::mock(ScriptOrchestratorAgent::class);
    $orchestrator->shouldReceive('resolveAgent')->once()->andReturn($mockAgent);
    app()->instance(ScriptOrchestratorAgent::class, $orchestrator);

    (new RunBenchmarkModel($this->result, $this->scenario))->handle();

    $this->result->refresh();
    expect($this->result->status)->toBe(BenchmarkResultStatus::Completed)
        ->and($this->result->prompt_tokens)->toBe(1500)
        ->and($this->result->completion_tokens)->toBe(800)
        ->and($this->result->duration_ms)->toBeGreaterThan(0)
        ->and($this->result->generated_blocks)->toBeArray()
        ->and($this->result->generated_blocks)->toHaveCount(4)
        ->and($this->result->quality_score)->not->toBeNull()
        ->and($this->result->quality_details)->toBeArray()
        ->and($this->result->started_at)->not->toBeNull();
});

it('calculates cost using config slug even when API returns versioned model name', function () {
    AiModelPrice::factory()->create([
        'provider_slug' => 'openai',
        'model_slug' => 'gpt-5.1',
        'input_price_per_1m' => 1.25,
        'output_price_per_1m' => 10.0,
    ]);

    $result = BenchmarkResult::factory()->create([
        'benchmark_run_id' => $this->run->id,
        'ai_provider' => 'openai',
        'ai_model' => 'gpt-5.1',
        'status' => BenchmarkResultStatus::Pending,
    ]);

    $wirklichkeitenResponse = [
        'reasoning' => 'Test reasoning',
        'wirklichkeiten' => [
            [
                'a' => 'Test A',
                'b' => 'Test B',
                'c' => 'Test C',
                'd' => 'Test D',
                'belief_reference' => 'Test belief',
                'psychological_layer' => 'environment',
                'is_deduced' => false,
            ],
        ],
    ];

    $mockResponse = new StructuredAgentResponse(
        invocationId: 'test-invocation',
        structured: $wirklichkeitenResponse,
        text: '',
        usage: new Usage(promptTokens: 2000, completionTokens: 1000),
        meta: new Meta(provider: 'openai', model: 'gpt-5.1-2025-04-14'),
    );

    $mockAgent = Mockery::mock(StageAgent::class);
    $mockAgent->shouldReceive('prompt')->once()->andReturn($mockResponse);
    $mockAgent->shouldReceive('transformResponse')
        ->once()
        ->with($wirklichkeitenResponse)
        ->andReturn([
            'reasoning' => 'Test reasoning',
            'blocks' => [
                ['block_type' => 'A', 'label' => 'Startsequenz', 'content' => 'Test A', 'belief_reference' => 'Test belief', 'psychological_layer' => 'environment', 'is_deduced' => false, 'sort_order' => 0],
                ['block_type' => 'B', 'label' => 'Wahrnehmung', 'content' => 'Test B', 'belief_reference' => 'Test belief', 'psychological_layer' => 'environment', 'is_deduced' => false, 'sort_order' => 1],
                ['block_type' => 'C', 'label' => 'Volksglaubenssatz', 'content' => 'Test C', 'belief_reference' => 'Test belief', 'psychological_layer' => 'environment', 'is_deduced' => false, 'sort_order' => 2],
                ['block_type' => 'D', 'label' => 'Bestaetigungstag', 'content' => 'Test D', 'belief_reference' => 'Test belief', 'psychological_layer' => 'environment', 'is_deduced' => false, 'sort_order' => 3],
            ],
        ]);

    $orchestrator = Mockery::mock(ScriptOrchestratorAgent::class);
    $orchestrator->shouldReceive('resolveAgent')->once()->andReturn($mockAgent);
    app()->instance(ScriptOrchestratorAgent::class, $orchestrator);

    (new RunBenchmarkModel($result, $this->scenario))->handle();

    $result->refresh();
    // Cost = (2000 / 1_000_000 * 1.25) + (1000 / 1_000_000 * 10.0) = 0.0025 + 0.01 = 0.0125
    expect($result->status)->toBe(BenchmarkResultStatus::Completed)
        ->and((float) $result->total_cost)->toBe(0.0125);
});

it('marks result as error on exception and completes run', function () {
    $orchestrator = Mockery::mock(ScriptOrchestratorAgent::class);
    $orchestrator->shouldReceive('resolveAgent')->once()->andThrow(new RuntimeException('API error'));
    app()->instance(ScriptOrchestratorAgent::class, $orchestrator);

    (new RunBenchmarkModel($this->result, $this->scenario))->handle();

    $this->result->refresh();
    expect($this->result->status)->toBe(BenchmarkResultStatus::Error)
        ->and($this->result->error_message)->toContain('API error');

    $this->run->refresh();
    expect($this->run->status)->toBe(BenchmarkRunStatus::Failed);
});
