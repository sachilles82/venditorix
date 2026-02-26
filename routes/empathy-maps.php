<?php

use App\Livewire\EmpathyMaps\Create;
use App\Livewire\EmpathyMaps\Edit;
use App\Livewire\EmpathyMaps\Index;
use App\Livewire\EmpathyMaps\Show;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth', 'verified'])->group(function () {
    Route::livewire('empathy-maps', Index::class)->name('empathy-maps.index');
    Route::livewire('empathy-maps/create', Create::class)->name('empathy-maps.create');
    Route::livewire('empathy-maps/{empathyMap}/edit', Edit::class)->name('empathy-maps.edit');
    Route::livewire('empathy-maps/{empathyMap}', Show::class)->name('empathy-maps.show');
});
