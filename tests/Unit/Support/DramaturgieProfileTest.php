<?php

use App\Enums\PsychologicalLayer;
use App\Support\DramaturgieProfile;

uses(Tests\TestCase::class);

it('returns profile for environment layer', function () {
    $profile = DramaturgieProfile::forLayer(PsychologicalLayer::Environment);

    expect($profile->position)->toBe(1);
    expect($profile->aIntensitaet)->toBe('hoch');
    expect($profile->psychologischeFunktion)->toContain('Schutzlogik');
    expect($profile->dTags)->toContain('nicht wahr?');
    expect($profile->bFokus)->toContain('Unsicherheit');
    expect($profile->cSprachcharakter)->toContain('Breit');
});

it('returns profile for experience layer', function () {
    $profile = DramaturgieProfile::forLayer(PsychologicalLayer::Experience);

    expect($profile->position)->toBe(2);
    expect($profile->aIntensitaet)->toBe('mittel');
    expect($profile->dTags)->toContain('oder?');
});

it('returns profile for values layer', function () {
    $profile = DramaturgieProfile::forLayer(PsychologicalLayer::Values);

    expect($profile->position)->toBe(3);
    expect($profile->aIntensitaet)->toBe('niedrig');
    expect($profile->dTags)->toContain("stimmt's?");
});

it('generates prompt fragment per layer', function () {
    $fragment = DramaturgieProfile::promptFragment(PsychologicalLayer::Environment);

    expect($fragment)->toContain('DRAMATURGIE');
    expect($fragment)->toContain('Vermutlich');
    expect($fragment)->toContain('nicht wahr');
});

it('generates full dramaturgie prompt for all layers', function () {
    $prompt = DramaturgieProfile::allLayersPrompt();

    expect($prompt)->toContain('Umwelt');
    expect($prompt)->toContain('Erfahrung');
    expect($prompt)->toContain('Werte');
    expect($prompt)->toContain('SPANNUNGSBOGEN');
});

it('returns a_starter_set from config', function () {
    $profile = DramaturgieProfile::forLayer(PsychologicalLayer::Environment);
    expect($profile->aStarterSet)->toBeArray()->not->toBeEmpty();
    expect($profile->aStarterSet)->toContain('vermutlich');
});

it('returns kernel_fields mapping', function () {
    $profile = DramaturgieProfile::forLayer(PsychologicalLayer::Environment);
    expect($profile->kernelFields)->toBeArray()->not->toBeEmpty();
});
