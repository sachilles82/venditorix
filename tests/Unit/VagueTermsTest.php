<?php

use App\Models\StageBlock;
use App\Support\VagueTerms;

test('base terms include common nominalizations', function () {
    $block = new StageBlock;
    $terms = VagueTerms::allForBlock($block);

    expect($terms)
        ->toContain('Qualitaet')
        ->toContain('Service')
        ->toContain('Sicherheit')
        ->toContain('Vertrauen');
});

test('all for block merges ki-detected terms with base terms', function () {
    $block = new StageBlock;
    $block->detected_vague_terms = ['Synergien', 'Mehrwert'];

    $terms = VagueTerms::allForBlock($block);

    expect($terms)
        ->toContain('Synergien')
        ->toContain('Mehrwert')
        ->toContain('Service');
});

test('all for block deduplicates terms', function () {
    $block = new StageBlock;
    $block->detected_vague_terms = ['Service', 'Neuartig'];

    $terms = VagueTerms::allForBlock($block);

    $serviceCount = array_count_values($terms)['Service'] ?? 0;
    expect($serviceCount)->toBe(1);
});

test('all for block handles null detected_vague_terms', function () {
    $block = new StageBlock;
    $block->detected_vague_terms = null;

    $terms = VagueTerms::allForBlock($block);

    expect($terms)->not->toBeEmpty();
});
