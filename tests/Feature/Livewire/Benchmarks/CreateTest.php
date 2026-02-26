<?php

use App\Enums\BenchmarkResultStatus;
use App\Enums\BenchmarkRunStatus;
use App\Enums\ExampleSize;
use App\Livewire\Benchmarks\Create;
use App\Models\BenchmarkResult;
use App\Models\BenchmarkRun;
use App\Models\BenchmarkScenario;
use App\Models\EmpathyMap;
use App\Models\User;
use Livewire\Livewire;

beforeEach(function () {
    $this->user = User::factory()->create();
    $this->actingAs($this->user);
    $this->scenario = BenchmarkScenario::factory()->create();
});

it('renders the create page', function () {
    $this->get(route('benchmarks.create'))->assertOk();
});

it('creates pending results for selected models and redirects', function () {
    Livewire::test(Create::class)
        ->set('scenarioId', $this->scenario->id)
        ->set('selectedModels', ['deepseek:deepseek-chat', 'openai:gpt-4o'])
        ->call('startBenchmark')
        ->assertRedirect();

    expect(BenchmarkRun::count())->toBe(1);
    expect(BenchmarkResult::count())->toBe(2);

    $run = BenchmarkRun::first();
    expect($run->status)->toBe(BenchmarkRunStatus::Pending)
        ->and($run->benchmark_scenario_id)->toBe($this->scenario->id)
        ->and($run->selected_sizes)->toBe(['mittel']);

    $results = BenchmarkResult::all();
    expect($results->every(fn ($r) => $r->status === BenchmarkResultStatus::Pending))->toBeTrue()
        ->and($results->every(fn ($r) => $r->example_size === ExampleSize::Mittel))->toBeTrue();
});

it('creates results for each model and size combination', function () {
    Livewire::test(Create::class)
        ->set('scenarioId', $this->scenario->id)
        ->set('selectedModels', ['deepseek:deepseek-chat'])
        ->set('selectedSizes', ['kurz', 'lang'])
        ->call('startBenchmark')
        ->assertRedirect();

    expect(BenchmarkResult::count())->toBe(2);
    expect(BenchmarkResult::where('example_size', 'kurz')->count())->toBe(1);
    expect(BenchmarkResult::where('example_size', 'lang')->count())->toBe(1);
});

it('requires scenario and at least one model', function () {
    Livewire::test(Create::class)
        ->set('scenarioId', null)
        ->set('selectedModels', [])
        ->call('startBenchmark')
        ->assertHasErrors(['scenarioId', 'selectedModels']);
});

it('requires at least one size', function () {
    Livewire::test(Create::class)
        ->set('scenarioId', $this->scenario->id)
        ->set('selectedModels', ['deepseek:deepseek-chat'])
        ->set('selectedSizes', [])
        ->call('startBenchmark')
        ->assertHasErrors(['selectedSizes']);
});

it('displays scenarios with industry badges', function () {
    Livewire::test(Create::class)
        ->assertSee($this->scenario->name)
        ->assertSee($this->scenario->industry->name);
});

it('pre-selects scenario from query parameter', function () {
    Livewire::withQueryParams(['scenario' => $this->scenario->id])
        ->test(Create::class)
        ->assertSet('scenarioId', $this->scenario->id);
});

it('ignores invalid scenario query parameter', function () {
    Livewire::withQueryParams(['scenario' => 99999])
        ->test(Create::class)
        ->assertSet('scenarioId', null);
});

it('shows kernel summary when scenario with kernel is selected', function () {
    $map = EmpathyMap::factory()->forUser($this->user)->create();
    $scenario = BenchmarkScenario::factory()->create([
        'empathy_map_id' => $map->id,
        'empathy_kernel_fixture' => [
            'fears' => ['Kontrollverlust', 'Stillstand'],
            'longings' => ['Souveraenitaet'],
            'mirrorTokens' => ['Token1', 'Token2', 'Token3'],
            'throughline' => 'Kontrollverlust -> Unsicherheit -> Souveraenitaet',
            'doubts' => [],
            'sceneAnchors' => [],
            'decisionCriteria' => [],
            'sourceMeta' => [],
        ],
    ]);

    Livewire::test(Create::class)
        ->set('scenarioId', $scenario->id)
        ->assertSee('Empathy Kernel:')
        ->assertSee('2 Fears')
        ->assertSee('1 Longings')
        ->assertSee('3 Mirror Tokens')
        ->assertSee('Kontrollverlust -> Unsicherheit -> Souveraenitaet');
});

it('does not show kernel info when scenario has no kernel', function () {
    $scenario = BenchmarkScenario::factory()->create([
        'empathy_kernel_fixture' => null,
    ]);

    Livewire::test(Create::class)
        ->set('scenarioId', $scenario->id)
        ->assertDontSee('Empathy Kernel:');
});
