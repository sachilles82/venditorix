<?php

use App\Livewire\Scripts\Create;
use App\Livewire\Scripts\Edit;
use App\Livewire\Scripts\Index;
use App\Livewire\Scripts\Show;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth', 'verified'])->group(function () {
    Route::livewire('scripts', Index::class)->name('scripts.index');
    Route::livewire('scripts/create', Create::class)->name('scripts.create');
    Route::livewire('scripts/{script}/edit', Edit::class)->name('scripts.edit');
    Route::livewire('scripts/{script}', Show::class)->name('scripts.show');
});
