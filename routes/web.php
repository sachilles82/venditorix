<?php

use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
})->name('home');

Route::view('dashboard', 'dashboard')
    ->middleware(['auth', 'verified'])
    ->name('dashboard');

Route::view('workflow', 'workflow')
    ->middleware(['auth', 'verified'])
    ->name('workflow');

require __DIR__.'/settings.php';
require __DIR__.'/scripts.php';
require __DIR__.'/benchmarks.php';
require __DIR__.'/empathy-maps.php';
