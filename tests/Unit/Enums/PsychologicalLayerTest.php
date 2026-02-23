<?php

use App\Enums\PsychologicalLayer;

it('has three cases', function () {
    expect(PsychologicalLayer::cases())->toHaveCount(3);
});

it('has correct values', function () {
    expect(PsychologicalLayer::Environment->value)->toBe('environment')
        ->and(PsychologicalLayer::Experience->value)->toBe('experience')
        ->and(PsychologicalLayer::Values->value)->toBe('values');
});

it('has German labels', function () {
    expect(PsychologicalLayer::Environment->label())->toBe('Umwelt')
        ->and(PsychologicalLayer::Experience->label())->toBe('Erfahrung')
        ->and(PsychologicalLayer::Values->label())->toBe('Werte');
});

it('has icons', function () {
    expect(PsychologicalLayer::Environment->icon())->toBeString()
        ->and(PsychologicalLayer::Experience->icon())->toBeString()
        ->and(PsychologicalLayer::Values->icon())->toBeString();
});

it('has prompt descriptions for the agent', function () {
    expect(PsychologicalLayer::Environment->promptDescription())
        ->toContain('Markt-Realitaet')
        ->and(PsychologicalLayer::Experience->promptDescription())
        ->toContain('Branchen-Erlebnis')
        ->and(PsychologicalLayer::Values->promptDescription())
        ->toContain('Sicherheit');
});
