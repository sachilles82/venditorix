<?php

use App\Support\MoodConstraints;

it('can be constructed with all properties', function () {
    $constraints = new MoodConstraints(
        maxWordsPerSentence: 8,
        fillerWordAllowance: 0.0,
        tonalityDirective: 'Unbestreitbare Fakten. Keine Floskeln.',
        focusPart: 'C',
    );

    expect($constraints->maxWordsPerSentence)->toBe(8)
        ->and($constraints->fillerWordAllowance)->toBe(0.0)
        ->and($constraints->tonalityDirective)->toBe('Unbestreitbare Fakten. Keine Floskeln.')
        ->and($constraints->focusPart)->toBe('C');
});

it('is readonly', function () {
    $constraints = new MoodConstraints(
        maxWordsPerSentence: 8,
        fillerWordAllowance: 0.0,
        tonalityDirective: 'Test',
        focusPart: 'C',
    );

    $ref = new ReflectionClass($constraints);
    expect($ref->isReadonly())->toBeTrue();
});
