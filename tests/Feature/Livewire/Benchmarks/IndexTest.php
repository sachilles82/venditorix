<?php

use App\Livewire\Benchmarks\Index;
use App\Models\BenchmarkRun;
use App\Models\User;
use Livewire\Livewire;

beforeEach(function () {
    $this->user = User::factory()->create();
    $this->actingAs($this->user);
});

it('renders the benchmarks index page', function () {
    $this->get(route('benchmarks.index'))->assertOk();
});

it('displays recent benchmark runs', function () {
    $run = BenchmarkRun::factory()->create();

    Livewire::test(Index::class)
        ->assertSee($run->scenario->name);
});

it('embeds the benchmark charts component', function () {
    Livewire::test(Index::class)
        ->assertSeeLivewire(\App\Livewire\Benchmarks\Charts::class);
});
