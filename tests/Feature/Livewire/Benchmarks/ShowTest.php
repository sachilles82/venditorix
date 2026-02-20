<?php

use App\Enums\BenchmarkResultStatus;
use App\Enums\BenchmarkRunStatus;
use App\Livewire\Benchmarks\Show;
use App\Models\BenchmarkResult;
use App\Models\BenchmarkRun;
use App\Models\User;
use Livewire\Livewire;

beforeEach(function () {
    $this->user = User::factory()->create();
    $this->actingAs($this->user);
});

it('renders the show page for own run', function () {
    $run = BenchmarkRun::factory()->create(['user_id' => $this->user->id]);

    $this->get(route('benchmarks.show', $run))->assertOk();
});

it('denies access to other users run', function () {
    $run = BenchmarkRun::factory()->create();

    $this->get(route('benchmarks.show', $run))->assertForbidden();
});

it('displays completed results with metrics', function () {
    $run = BenchmarkRun::factory()->completed()->create(['user_id' => $this->user->id]);
    $result = BenchmarkResult::factory()->completed()->create([
        'benchmark_run_id' => $run->id,
        'ai_provider' => 'deepseek',
        'ai_model' => 'deepseek-chat',
        'prompt_tokens' => 1500,
        'completion_tokens' => 800,
    ]);

    Livewire::test(Show::class, ['benchmarkRun' => $run])
        ->assertSee('2.300')
        ->assertSee('Abgeschlossen');
});

it('polls while run is in progress', function () {
    $run = BenchmarkRun::factory()->create([
        'user_id' => $this->user->id,
        'status' => BenchmarkRunStatus::Running,
    ]);
    BenchmarkResult::factory()->create([
        'benchmark_run_id' => $run->id,
        'status' => BenchmarkResultStatus::Running,
    ]);

    Livewire::test(Show::class, ['benchmarkRun' => $run])
        ->assertSee('Läuft');
});
