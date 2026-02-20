<?php

use App\Enums\BenchmarkRunStatus;
use App\Jobs\RunBenchmarkModel;
use App\Livewire\Benchmarks\Create;
use App\Models\BenchmarkResult;
use App\Models\BenchmarkRun;
use App\Models\BenchmarkScenario;
use App\Models\User;
use Illuminate\Support\Facades\Queue;
use Livewire\Livewire;

beforeEach(function () {
    $this->user = User::factory()->create();
    $this->actingAs($this->user);
    $this->scenario = BenchmarkScenario::factory()->create();
});

it('renders the create page', function () {
    $this->get(route('benchmarks.create'))->assertOk();
});

it('dispatches jobs for selected models and redirects', function () {
    Queue::fake();

    Livewire::test(Create::class)
        ->set('scenarioId', $this->scenario->id)
        ->set('selectedModels', ['deepseek:deepseek-chat', 'openai:gpt-4o'])
        ->call('startBenchmark')
        ->assertRedirect();

    expect(BenchmarkRun::count())->toBe(1);
    expect(BenchmarkResult::count())->toBe(2);

    $run = BenchmarkRun::first();
    expect($run->status)->toBe(BenchmarkRunStatus::Pending)
        ->and($run->user_id)->toBe($this->user->id)
        ->and($run->benchmark_scenario_id)->toBe($this->scenario->id);

    Queue::assertPushed(RunBenchmarkModel::class, 2);
});

it('requires scenario and at least one model', function () {
    Livewire::test(Create::class)
        ->set('scenarioId', null)
        ->set('selectedModels', [])
        ->call('startBenchmark')
        ->assertHasErrors(['scenarioId', 'selectedModels']);
});
