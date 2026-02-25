<?php

use App\Support\FuchsIntensitaet;
use App\Support\IntensityProfile;

it('returns IntensityProfile for all levels', function (int $level) {
    $profile = FuchsIntensitaet::forLevel($level);

    expect($profile)->toBeInstanceOf(IntensityProfile::class)
        ->and($profile->level)->toBe($level)
        ->and($profile->label)->toBeString()->not->toBeEmpty()
        ->and($profile->nominalisierungsDichte)->toBeGreaterThanOrEqual(0.0)
        ->and($profile->nominalisierungsDichte)->toBeLessThanOrEqual(1.0)
        ->and($profile->kameraRegelSchaerfe)->toBeGreaterThanOrEqual(0.0)
        ->and($profile->kameraRegelSchaerfe)->toBeLessThanOrEqual(1.0);
})->with([1, 2, 3, 4, 5]);

it('increases nominalisierungsDichte with level', function () {
    $level1 = FuchsIntensitaet::forLevel(1);
    $level3 = FuchsIntensitaet::forLevel(3);
    $level5 = FuchsIntensitaet::forLevel(5);

    expect($level1->nominalisierungsDichte)->toBeLessThan($level3->nominalisierungsDichte)
        ->and($level3->nominalisierungsDichte)->toBeLessThan($level5->nominalisierungsDichte);
});

it('increases kameraRegelSchaerfe with level', function () {
    $level1 = FuchsIntensitaet::forLevel(1);
    $level5 = FuchsIntensitaet::forLevel(5);

    expect($level1->kameraRegelSchaerfe)->toBeLessThan($level5->kameraRegelSchaerfe)
        ->and($level5->kameraRegelSchaerfe)->toBe(1.0);
});

it('has no additional forbidden words at levels 1-3', function (int $level) {
    $profile = FuchsIntensitaet::forLevel($level);

    expect($profile->additionalForbidden)->toBeEmpty();
})->with([1, 2, 3]);

it('adds forbidden words at level 4', function () {
    $profile = FuchsIntensitaet::forLevel(4);

    expect($profile->additionalForbidden)
        ->toContain('Loesung')
        ->toContain('Zusammenarbeit')
        ->toContain('Angebot');
});

it('adds more forbidden words at level 5', function () {
    $profile = FuchsIntensitaet::forLevel(5);

    expect($profile->additionalForbidden)
        ->toContain('Erfolg')
        ->toContain('Zukunft')
        ->toContain('Qualitaet')
        ->toContain('Loesung');
});

it('throws for invalid levels', function (int $level) {
    FuchsIntensitaet::forLevel($level);
})->with([0, 6, -1])->throws(InvalidArgumentException::class);

it('has correct labels', function () {
    expect(FuchsIntensitaet::forLevel(1)->label)->toBe('Standard-KI')
        ->and(FuchsIntensitaet::forLevel(3)->label)->toBe('Strategie-Fuchs')
        ->and(FuchsIntensitaet::forLevel(5)->label)->toBe('Radikaler Fuchs');
});
