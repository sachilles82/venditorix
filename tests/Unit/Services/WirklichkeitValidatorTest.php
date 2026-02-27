<?php

use App\Services\BenchmarkQualityChecker;

uses(Tests\TestCase::class);

it('detects correct a_staffelung across 3 wirklichkeiten', function () {
    $checker = app(BenchmarkQualityChecker::class);

    $blocks = [
        // W1: Environment — hoch (via DramaturgieProfile)
        ['block_type' => 'A', 'content' => 'Vermutlich kennt man das', 'example_index' => 0, 'psychological_layer' => 'environment'],
        ['block_type' => 'B', 'content' => 'test b', 'example_index' => 0, 'psychological_layer' => 'environment'],
        ['block_type' => 'C', 'content' => 'test c', 'example_index' => 0, 'psychological_layer' => 'environment'],
        ['block_type' => 'D', 'content' => 'oder?', 'example_index' => 0, 'psychological_layer' => 'environment'],
        // W2: Experience — mittel (via DramaturgieProfile)
        ['block_type' => 'A', 'content' => 'Wahrscheinlich haben Sie', 'example_index' => 1, 'psychological_layer' => 'experience'],
        ['block_type' => 'B', 'content' => 'test b', 'example_index' => 1, 'psychological_layer' => 'experience'],
        ['block_type' => 'C', 'content' => 'test c', 'example_index' => 1, 'psychological_layer' => 'experience'],
        ['block_type' => 'D', 'content' => 'nicht wahr?', 'example_index' => 1, 'psychological_layer' => 'experience'],
        // W3: Values — niedrig (via DramaturgieProfile)
        ['block_type' => 'A', 'content' => 'Vielleicht kennen Sie', 'example_index' => 2, 'psychological_layer' => 'values'],
        ['block_type' => 'B', 'content' => 'test b', 'example_index' => 2, 'psychological_layer' => 'values'],
        ['block_type' => 'C', 'content' => 'test c', 'example_index' => 2, 'psychological_layer' => 'values'],
        ['block_type' => 'D', 'content' => "stimmt's?", 'example_index' => 2, 'psychological_layer' => 'values'],
    ];

    $result = $checker->checkAStaffelung($blocks);

    expect($result['passed'])->toBeTrue();
    expect($result['violations'])->toBeEmpty();
});

it('detects wrong a_staffelung when all start with same intensity', function () {
    $checker = app(BenchmarkQualityChecker::class);

    // Alle 3 mit "Vermutlich" (hoch) — aber experience erwartet mittel, values erwartet niedrig
    $blocks = [
        ['block_type' => 'A', 'content' => 'Vermutlich', 'example_index' => 0, 'psychological_layer' => 'environment'],
        ['block_type' => 'B', 'content' => 'b', 'example_index' => 0, 'psychological_layer' => 'environment'],
        ['block_type' => 'C', 'content' => 'c', 'example_index' => 0, 'psychological_layer' => 'environment'],
        ['block_type' => 'D', 'content' => 'd', 'example_index' => 0, 'psychological_layer' => 'environment'],
        ['block_type' => 'A', 'content' => 'Vermutlich', 'example_index' => 1, 'psychological_layer' => 'experience'],
        ['block_type' => 'B', 'content' => 'b', 'example_index' => 1, 'psychological_layer' => 'experience'],
        ['block_type' => 'C', 'content' => 'c', 'example_index' => 1, 'psychological_layer' => 'experience'],
        ['block_type' => 'D', 'content' => 'd', 'example_index' => 1, 'psychological_layer' => 'experience'],
        ['block_type' => 'A', 'content' => 'Vermutlich', 'example_index' => 2, 'psychological_layer' => 'values'],
        ['block_type' => 'B', 'content' => 'b', 'example_index' => 2, 'psychological_layer' => 'values'],
        ['block_type' => 'C', 'content' => 'c', 'example_index' => 2, 'psychological_layer' => 'values'],
        ['block_type' => 'D', 'content' => 'd', 'example_index' => 2, 'psychological_layer' => 'values'],
    ];

    $result = $checker->checkAStaffelung($blocks);

    expect($result['passed'])->toBeFalse();
    // Environment (hoch) passt, aber experience+values sollten violations haben
    expect($result['violations'])->not->toBeEmpty();
    expect($result['repairs'])->not->toBeEmpty();
});

it('detects d_variation across wirklichkeiten — uniqueness', function () {
    $checker = app(BenchmarkQualityChecker::class);

    $blocks = [
        ['block_type' => 'D', 'content' => 'oder?', 'example_index' => 0, 'psychological_layer' => 'environment'],
        ['block_type' => 'D', 'content' => 'oder?', 'example_index' => 1, 'psychological_layer' => 'experience'],
        ['block_type' => 'D', 'content' => 'oder?', 'example_index' => 2, 'psychological_layer' => 'values'],
    ];

    $result = $checker->checkDVariation($blocks);
    expect($result['passed'])->toBeFalse();
    expect($result['violations'])->toContain('Alle D-Teile verwenden denselben Tag — Variation fehlt');
});

it('detects d_variation layer conformity — wrong tag for layer', function () {
    $checker = app(BenchmarkQualityChecker::class);

    $blocks = [
        // "stimmt's?" gehoert zu values, nicht zu environment
        ['block_type' => 'D', 'content' => "stimmt's?", 'example_index' => 0, 'psychological_layer' => 'environment'],
        ['block_type' => 'D', 'content' => 'oder?', 'example_index' => 1, 'psychological_layer' => 'experience'],
        ['block_type' => 'D', 'content' => 'nicht wahr?', 'example_index' => 2, 'psychological_layer' => 'values'],
    ];

    $result = $checker->checkDVariation($blocks);
    expect($result['passed'])->toBeFalse();
    // Should flag environment block having a values-layer tag
    expect(collect($result['violations'])->filter(fn ($v) => str_contains($v, 'environment')))->not->toBeEmpty();
});

it('detects mirror token in B block', function () {
    $checker = app(BenchmarkQualityChecker::class);

    $blocks = [
        ['block_type' => 'B', 'content' => 'Sie sitzen skeptisch vor dem Bildschirm', 'example_index' => 0],
    ];

    $mirrorTokens = ['skeptisch', 'vorsichtig', 'unsicher'];

    $result = $checker->checkMirrorTokenInB($blocks, $mirrorTokens);
    expect($result['passed'])->toBeTrue();
});

it('fails mirror token check when no token found', function () {
    $checker = app(BenchmarkQualityChecker::class);

    $blocks = [
        ['block_type' => 'B', 'content' => 'Sie sitzen vor dem Bildschirm', 'example_index' => 0],
    ];

    $mirrorTokens = ['skeptisch', 'vorsichtig'];

    $result = $checker->checkMirrorTokenInB($blocks, $mirrorTokens);
    expect($result['passed'])->toBeFalse();
    expect($result['repairs'])->toContain('skeptisch');
});

it('detects longing + hinge in C block', function () {
    $checker = app(BenchmarkQualityChecker::class);

    $blocks = [
        ['block_type' => 'B', 'content' => 'test', 'example_index' => 0],
        ['block_type' => 'C', 'content' => 'echte Sicherheit nur dort entsteht, weil Klarheit', 'example_index' => 0],
    ];

    $longings = ['Sicherheit', 'Klarheit'];

    $result = $checker->checkLongingAndHingeInC($blocks, $longings);
    expect($result['passed'])->toBeTrue();
});
