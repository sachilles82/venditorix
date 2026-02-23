<?php

use App\Livewire\Benchmarks\Create;
use App\Livewire\Benchmarks\Index;
use App\Livewire\Benchmarks\ScenarioForm;
use App\Livewire\Benchmarks\Show;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth', 'verified'])->group(function () {
    Route::livewire('benchmarks', Index::class)->name('benchmarks.index');
    Route::livewire('benchmarks/create', Create::class)->name('benchmarks.create');
    Route::livewire('benchmarks/scenarios/create', ScenarioForm::class)->name('benchmarks.scenarios.create');
    Route::livewire('benchmarks/scenarios/{scenario}/edit', ScenarioForm::class)->name('benchmarks.scenarios.edit');
    Route::livewire('benchmarks/scenarios/{scenario}/copy', ScenarioForm::class)->name('benchmarks.scenarios.copy');
    Route::livewire('benchmarks/{benchmarkRun}', Show::class)->name('benchmarks.show');
});
