<?php

use App\Ai\Agents\QualityEvaluatorAgent;
use App\Enums\BenchmarkResultStatus;
use App\Jobs\EvaluateBenchmarkRun;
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

    $this->run = BenchmarkRun::factory()->completed()->create([
        'benchmark_scenario_id' => $this->scenario->id,
    ]);

    $this->results = collect([
        BenchmarkResult::factory()->completed()->create([
            'benchmark_run_id' => $this->run->id,
            'ai_provider' => 'deepseek',
            'ai_model' => 'deepseek-chat',
        ]),
        BenchmarkResult::factory()->completed()->create([
            'benchmark_run_id' => $this->run->id,
            'ai_provider' => 'anthropic',
            'ai_model' => 'claude-sonnet-4-6',
        ]),
    ]);
});

it('evaluates all completed results of a run and stores scores', function () {
    $mockResponse = new StructuredAgentResponse(
        invocationId: 'eval-test',
        structured: [
            'reasoning' => 'Text 1 hat bessere Dramaturgie...',
            'evaluations' => [
                [
                    'text_id' => 1,
                    'scores' => [
                        'ja_zwang' => 4,
                        'belief_stimmigkeit' => 5,
                        'natuerlichkeit' => 4,
                        'zielgruppen_passung' => 3,
                        'dramaturgie' => 4,
                        'formeltreue' => 5,
                    ],
                    'overall' => 4.2,
                    'summary' => 'Starker Text mit gutem Ja-Zwang.',
                ],
                [
                    'text_id' => 2,
                    'scores' => [
                        'ja_zwang' => 3,
                        'belief_stimmigkeit' => 4,
                        'natuerlichkeit' => 3,
                        'zielgruppen_passung' => 4,
                        'dramaturgie' => 3,
                        'formeltreue' => 4,
                    ],
                    'overall' => 3.5,
                    'summary' => 'Solider Text, etwas steif.',
                ],
            ],
            'ranking' => [1, 2],
        ],
        text: '',
        usage: new Usage(promptTokens: 3000, completionTokens: 500),
        meta: new Meta(provider: 'anthropic', model: 'claude-sonnet-4-6'),
    );

    $mockAgent = Mockery::mock(QualityEvaluatorAgent::class);
    $mockAgent->shouldReceive('prompt')->once()->andReturn($mockResponse);

    $job = new EvaluateBenchmarkRun(
        run: $this->run,
        provider: 'anthropic',
        model: 'claude-sonnet-4-6',
    );

    $job->handleWithAgent($mockAgent);

    $this->results[0]->refresh();
    $this->results[1]->refresh();

    expect($this->results[0]->evaluation_overall)->toBe('4.2')
        ->and($this->results[0]->evaluation_scores)->toHaveKeys(['ja_zwang', 'belief_stimmigkeit'])
        ->and($this->results[0]->evaluation_summary)->toBe('Starker Text mit gutem Ja-Zwang.')
        ->and($this->results[0]->evaluation_provider)->toBe('anthropic')
        ->and($this->results[0]->evaluation_model)->toBe('claude-sonnet-4-6')
        ->and($this->results[0]->evaluation_tokens)->toBeGreaterThan(0);

    expect($this->results[1]->evaluation_overall)->toBe('3.5')
        ->and($this->results[1]->evaluation_summary)->toBe('Solider Text, etwas steif.');
});

it('skips non-completed results', function () {
    $pendingResult = BenchmarkResult::factory()->create([
        'benchmark_run_id' => $this->run->id,
        'ai_provider' => 'openai',
        'ai_model' => 'gpt-5.1',
        'status' => BenchmarkResultStatus::Pending,
    ]);

    $mockResponse = new StructuredAgentResponse(
        invocationId: 'eval-test',
        structured: [
            'reasoning' => 'Evaluation',
            'evaluations' => [
                ['text_id' => 1, 'scores' => ['ja_zwang' => 4, 'belief_stimmigkeit' => 4, 'natuerlichkeit' => 4, 'zielgruppen_passung' => 4, 'dramaturgie' => 4, 'formeltreue' => 4], 'overall' => 4.0, 'summary' => 'Good'],
                ['text_id' => 2, 'scores' => ['ja_zwang' => 3, 'belief_stimmigkeit' => 3, 'natuerlichkeit' => 3, 'zielgruppen_passung' => 3, 'dramaturgie' => 3, 'formeltreue' => 3], 'overall' => 3.0, 'summary' => 'OK'],
            ],
            'ranking' => [1, 2],
        ],
        text: '',
        usage: new Usage(promptTokens: 2000, completionTokens: 400),
        meta: new Meta(provider: 'anthropic', model: 'claude-sonnet-4-6'),
    );

    $mockAgent = Mockery::mock(QualityEvaluatorAgent::class);
    $mockAgent->shouldReceive('prompt')->once()->andReturn($mockResponse);

    $job = new EvaluateBenchmarkRun($this->run, 'anthropic', 'claude-sonnet-4-6');
    $job->handleWithAgent($mockAgent);

    $pendingResult->refresh();
    expect($pendingResult->evaluation_overall)->toBeNull();
});

it('handles agent exceptions gracefully', function () {
    $mockAgent = Mockery::mock(QualityEvaluatorAgent::class);
    $mockAgent->shouldReceive('prompt')->once()->andThrow(new RuntimeException('API error'));

    $job = new EvaluateBenchmarkRun($this->run, 'anthropic', 'claude-sonnet-4-6');

    $job->handleWithAgent($mockAgent);

    $this->results[0]->refresh();
    expect($this->results[0]->evaluation_overall)->toBeNull();
});
