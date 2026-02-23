<?php

use App\Enums\ExampleSize;
use App\Enums\PsychologicalLayer;
use App\Enums\SalesTone;

test('direct tone rhythm map returns kurz for all layers', function () {
    $map = SalesTone::Direct->rhythmMap();

    expect($map[PsychologicalLayer::Environment->value])->toBe(ExampleSize::Kurz)
        ->and($map[PsychologicalLayer::Experience->value])->toBe(ExampleSize::Kurz)
        ->and($map[PsychologicalLayer::Values->value])->toBe(ExampleSize::Kurz);
});

test('balanced tone rhythm map returns mittel/kurz/lang', function () {
    $map = SalesTone::Balanced->rhythmMap();

    expect($map[PsychologicalLayer::Environment->value])->toBe(ExampleSize::Mittel)
        ->and($map[PsychologicalLayer::Experience->value])->toBe(ExampleSize::Kurz)
        ->and($map[PsychologicalLayer::Values->value])->toBe(ExampleSize::Lang);
});

test('empathetic tone rhythm map returns lang/mittel/lang', function () {
    $map = SalesTone::Empathetic->rhythmMap();

    expect($map[PsychologicalLayer::Environment->value])->toBe(ExampleSize::Lang)
        ->and($map[PsychologicalLayer::Experience->value])->toBe(ExampleSize::Mittel)
        ->and($map[PsychologicalLayer::Values->value])->toBe(ExampleSize::Lang);
});

test('analytical tone rhythm map returns mittel/mittel/lang', function () {
    $map = SalesTone::Analytical->rhythmMap();

    expect($map[PsychologicalLayer::Environment->value])->toBe(ExampleSize::Mittel)
        ->and($map[PsychologicalLayer::Experience->value])->toBe(ExampleSize::Mittel)
        ->and($map[PsychologicalLayer::Values->value])->toBe(ExampleSize::Lang);
});

test('each tone has a fuchs name', function () {
    expect(SalesTone::Direct->fuchsName())->toBe('Fuchssprung')
        ->and(SalesTone::Balanced->fuchsName())->toBe('Faehrtenleser')
        ->and(SalesTone::Empathetic->fuchsName())->toBe('Goldener Bau')
        ->and(SalesTone::Analytical->fuchsName())->toBe('Zahlenleser');
});

test('rhythm map returns all three layers', function () {
    foreach (SalesTone::cases() as $tone) {
        $map = $tone->rhythmMap();

        expect($map)->toHaveCount(3)
            ->toHaveKeys([
                PsychologicalLayer::Environment->value,
                PsychologicalLayer::Experience->value,
                PsychologicalLayer::Values->value,
            ]);
    }
});
