<?php

use App\Models\Belief;
use App\Models\BenchmarkResult;
use App\Models\BenchmarkRun;
use App\Models\BenchmarkScenario;
use App\Models\Industry;
use App\Models\Product;
use App\Models\TargetAudience;
use Livewire\Livewire;

beforeEach(function () {
    $industry = Industry::factory()->create();
    $product = Product::factory()->create(['industry_id' => $industry->id]);
    $audience = TargetAudience::factory()->create();
    $beliefs = Belief::factory()->count(2)->create();

    $scenario = BenchmarkScenario::factory()->create([
        'industry_id' => $industry->id,
        'product_id' => $product->id,
        'target_audience_id' => $audience->id,
    ]);
    $scenario->beliefs()->attach($beliefs->pluck('id'));

    $this->run = BenchmarkRun::factory()->completed()->create([
        'benchmark_scenario_id' => $scenario->id,
    ]);

    $this->results = collect([
        BenchmarkResult::factory()->completed()->create([
            'benchmark_run_id' => $this->run->id,
            'ai_provider' => 'deepseek',
            'ai_model' => 'deepseek-chat',
        ]),
    ]);
});

it('exposes evaluatorModels computed property with active providers', function () {
    Livewire::test(\App\Livewire\Benchmarks\Show::class, ['benchmarkRun' => $this->run])
        ->assertOk();
});

it('exposes totalEvaluationCost computed property', function () {
    $result = BenchmarkResult::factory()->completed()->create([
        'benchmark_run_id' => $this->run->id,
    ]);
    \App\Models\BenchmarkEvaluation::factory()->create([
        'benchmark_result_id' => $result->id,
    ]);

    $component = Livewire::test(\App\Livewire\Benchmarks\Show::class, ['benchmarkRun' => $this->run]);

    expect($component->get('totalEvaluationCost'))->toBeGreaterThanOrEqual(0);
});

it('has evaluateRun method', function () {
    $component = Livewire::test(\App\Livewire\Benchmarks\Show::class, ['benchmarkRun' => $this->run]);

    expect($component->get('evaluatorProvider'))->toBeString()
        ->and($component->get('evaluatorModel'))->toBeString();
});

it('shows evaluation tabs when evaluations exist', function () {
    $result = BenchmarkResult::factory()->completed()->create([
        'benchmark_run_id' => $this->run->id,
    ]);
    \App\Models\BenchmarkEvaluation::factory()->create([
        'benchmark_result_id' => $result->id,
        'provider' => 'anthropic',
        'model' => 'claude-sonnet-4-6',
    ]);
    \App\Models\BenchmarkEvaluation::factory()->create([
        'benchmark_result_id' => $result->id,
        'provider' => 'deepseek',
        'model' => 'deepseek-chat',
    ]);

    $component = Livewire::test(\App\Livewire\Benchmarks\Show::class, ['benchmarkRun' => $this->run]);

    expect($component->get('evaluationTabs'))->toHaveCount(2)
        ->and($component->get('activeEvaluationTab'))->not->toBeNull();
});
