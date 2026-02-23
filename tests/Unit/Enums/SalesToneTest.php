<?php

use App\Enums\SalesTone;

it('has four cases', function () {
    expect(SalesTone::cases())->toHaveCount(4);
});

it('has correct values', function () {
    expect(SalesTone::Balanced->value)->toBe('balanced')
        ->and(SalesTone::Analytical->value)->toBe('analytical')
        ->and(SalesTone::Direct->value)->toBe('direct')
        ->and(SalesTone::Empathetic->value)->toBe('empathetic');
});

it('has German labels', function () {
    expect(SalesTone::Balanced->label())->toBe('Ausgewogen')
        ->and(SalesTone::Analytical->label())->toBe('Analytisch')
        ->and(SalesTone::Direct->label())->toBe('Direkt')
        ->and(SalesTone::Empathetic->label())->toBe('Empathisch');
});

it('has descriptions', function () {
    expect(SalesTone::Analytical->description())->toContain('Eulen-Fuchs')
        ->and(SalesTone::Direct->description())->toContain('Jagd-Fuchs')
        ->and(SalesTone::Empathetic->description())->toContain('Schmuser-Fuchs');
});

it('has prompt instructions', function () {
    foreach (SalesTone::cases() as $tone) {
        expect($tone->promptInstruction())->toBeString()->not->toBeEmpty();
    }
});
