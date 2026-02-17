<?php

use App\Livewire\Scripts\Create;
use App\Livewire\Scripts\Index;
use App\Livewire\Scripts\Show;
use App\Livewire\Scripts\StageEditor;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth', 'verified'])->group(function () {
    Route::livewire('scripts', Index::class)->name('scripts.index');
    Route::livewire('scripts/create', Create::class)->name('scripts.create');
    Route::livewire('scripts/{script}', Show::class)->name('scripts.show');
    Route::livewire('scripts/{script}/stages/{stage}', StageEditor::class)->name('scripts.stages.edit');
});
