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
                        'gedankenlesen_effekt' => 4,
                        'belief_stimmigkeit' => 5,
                        'natuerlichkeit' => 4,
                        'zielgruppen_passung' => 3,
                        'dramaturgie' => 4,
                        'formeltreue' => 5,
                    ],
                    'overall' => 4.2,
                    'summary' => 'Starker Text mit gutem Gedankenlesen-Effekt.',
                ],
                [
                    'text_id' => 2,
                    'scores' => [
                        'gedankenlesen_effekt' => 3,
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

    $eval0 = $this->results[0]->evaluations()->where('provider', 'anthropic')->where('model', 'claude-sonnet-4-6')->first();
    $eval1 = $this->results[1]->evaluations()->where('provider', 'anthropic')->where('model', 'claude-sonnet-4-6')->first();

    expect($eval0->overall)->toBe('4.2')
        ->and($eval0->scores)->toHaveKeys(['gedankenlesen_effekt', 'belief_stimmigkeit'])
        ->and($eval0->summary)->toBe('Starker Text mit gutem Gedankenlesen-Effekt.')
        ->and($eval0->provider)->toBe('anthropic')
        ->and($eval0->model)->toBe('claude-sonnet-4-6')
        ->and($eval0->tokens)->toBeGreaterThan(0);

    expect($eval1->overall)->toBe('3.5')
        ->and($eval1->summary)->toBe('Solider Text, etwas steif.');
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
                ['text_id' => 1, 'scores' => ['gedankenlesen_effekt' => 4, 'belief_stimmigkeit' => 4, 'natuerlichkeit' => 4, 'zielgruppen_passung' => 4, 'dramaturgie' => 4, 'formeltreue' => 4], 'overall' => 4.0, 'summary' => 'Good'],
                ['text_id' => 2, 'scores' => ['gedankenlesen_effekt' => 3, 'belief_stimmigkeit' => 3, 'natuerlichkeit' => 3, 'zielgruppen_passung' => 3, 'dramaturgie' => 3, 'formeltreue' => 3], 'overall' => 3.0, 'summary' => 'OK'],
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

    expect($pendingResult->evaluations()->count())->toBe(0);
});

it('handles agent exceptions gracefully', function () {
    $mockAgent = Mockery::mock(QualityEvaluatorAgent::class);
    $mockAgent->shouldReceive('prompt')->once()->andThrow(new RuntimeException('API error'));

    $job = new EvaluateBenchmarkRun($this->run, 'anthropic', 'claude-sonnet-4-6');

    $job->handleWithAgent($mockAgent);

    expect($this->results[0]->evaluations()->count())->toBe(0);
});

it('persists mirror_tokens_found in evaluation scores when present', function () {
    $mockResponse = new StructuredAgentResponse(
        invocationId: 'eval-test',
        structured: [
            'reasoning' => 'Empathie-Evaluation',
            'evaluations' => [
                [
                    'text_id' => 1,
                    'scores' => [
                        'gedankenlesen_effekt' => 4,
                        'belief_stimmigkeit' => 5,
                        'natuerlichkeit' => 4,
                        'zielgruppen_passung' => 3,
                        'dramaturgie' => 4,
                        'formeltreue' => 5,
                        'empathy_alignment' => 4,
                    ],
                    'overall' => 4.2,
                    'summary' => 'Starker Text mit gutem Gedankenlesen-Effekt.',
                    'mirror_tokens_found' => ['Kontrollverlust', 'Stillstand'],
                ],
                [
                    'text_id' => 2,
                    'scores' => [
                        'gedankenlesen_effekt' => 3,
                        'belief_stimmigkeit' => 4,
                        'natuerlichkeit' => 3,
                        'zielgruppen_passung' => 4,
                        'dramaturgie' => 3,
                        'formeltreue' => 4,
                        'empathy_alignment' => 3,
                    ],
                    'overall' => 3.5,
                    'summary' => 'Solider Text, etwas steif.',
                    'mirror_tokens_found' => ['Unsicherheit'],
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

    $eval0 = $this->results[0]->evaluations()->where('provider', 'anthropic')->where('model', 'claude-sonnet-4-6')->first();
    $eval1 = $this->results[1]->evaluations()->where('provider', 'anthropic')->where('model', 'claude-sonnet-4-6')->first();

    expect($eval0->scores)->toHaveKey('mirror_tokens_found')
        ->and($eval0->scores['mirror_tokens_found'])->toBe(['Kontrollverlust', 'Stillstand'])
        ->and($eval1->scores)->toHaveKey('mirror_tokens_found')
        ->and($eval1->scores['mirror_tokens_found'])->toBe(['Unsicherheit']);
});

it('allows multiple evaluators to coexist for the same results', function () {
    $mockResponse = new StructuredAgentResponse(
        invocationId: 'eval-test',
        structured: [
            'reasoning' => 'Evaluation',
            'evaluations' => [
                ['text_id' => 1, 'scores' => ['gedankenlesen_effekt' => 4, 'belief_stimmigkeit' => 4, 'natuerlichkeit' => 4, 'zielgruppen_passung' => 4, 'dramaturgie' => 4, 'formeltreue' => 4], 'overall' => 4.0, 'summary' => 'Good from evaluator 1'],
                ['text_id' => 2, 'scores' => ['gedankenlesen_effekt' => 3, 'belief_stimmigkeit' => 3, 'natuerlichkeit' => 3, 'zielgruppen_passung' => 3, 'dramaturgie' => 3, 'formeltreue' => 3], 'overall' => 3.0, 'summary' => 'OK from evaluator 1'],
            ],
            'ranking' => [1, 2],
        ],
        text: '',
        usage: new Usage(promptTokens: 2000, completionTokens: 400),
        meta: new Meta(provider: 'anthropic', model: 'claude-sonnet-4-6'),
    );

    $mockAgent1 = Mockery::mock(QualityEvaluatorAgent::class);
    $mockAgent1->shouldReceive('prompt')->once()->andReturn($mockResponse);

    $mockAgent2 = Mockery::mock(QualityEvaluatorAgent::class);
    $mockAgent2->shouldReceive('prompt')->once()->andReturn($mockResponse);

    $job1 = new EvaluateBenchmarkRun($this->run, 'anthropic', 'claude-sonnet-4-6');
    $job1->handleWithAgent($mockAgent1);

    $job2 = new EvaluateBenchmarkRun($this->run, 'deepseek', 'deepseek-chat');
    $job2->handleWithAgent($mockAgent2);

    expect($this->results[0]->evaluations()->count())->toBe(2)
        ->and($this->results[1]->evaluations()->count())->toBe(2);

    $anthropicEval = $this->results[0]->evaluations()->where('provider', 'anthropic')->first();
    $deepseekEval = $this->results[0]->evaluations()->where('provider', 'deepseek')->first();

    expect($anthropicEval)->not->toBeNull()
        ->and($deepseekEval)->not->toBeNull();
});
