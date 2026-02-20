<?php

use App\Livewire\Benchmarks\Index;
use App\Models\BenchmarkRun;
use App\Models\BenchmarkScenario;
use App\Models\User;
use Livewire\Livewire;

beforeEach(function () {
    $this->user = User::factory()->create();
    $this->actingAs($this->user);
});

it('renders the benchmarks index page', function () {
    $this->get(route('benchmarks.index'))->assertOk();
});

it('displays benchmark scenarios', function () {
    $scenario = BenchmarkScenario::factory()->create(['name' => 'Test Scenario']);

    Livewire::test(Index::class)
        ->assertSee('Test Scenario');
});

it('displays recent benchmark runs', function () {
    $run = BenchmarkRun::factory()->create(['user_id' => $this->user->id]);

    Livewire::test(Index::class)
        ->assertSee($run->scenario->name);
});

it('can delete a non-seeded scenario', function () {
    $scenario = BenchmarkScenario::factory()->create(['is_seeded' => false]);

    Livewire::test(Index::class)
        ->call('deleteScenario', $scenario->id);

    expect(BenchmarkScenario::find($scenario->id))->toBeNull();
});

it('cannot delete a seeded scenario', function () {
    $scenario = BenchmarkScenario::factory()->create(['is_seeded' => true]);

    Livewire::test(Index::class)
        ->call('deleteScenario', $scenario->id);

    expect(BenchmarkScenario::find($scenario->id))->not->toBeNull();
});
