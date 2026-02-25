<?php

use App\Support\IntensityProfile;

it('can be constructed with all properties', function () {
    $profile = new IntensityProfile(
        level: 5,
        label: 'Radikaler Fuchs',
        nominalisierungsDichte: 0.9,
        kameraRegelSchaerfe: 1.0,
        forcedNominalisierungen: ['Souveraenitaet', 'Handlungsfaehigkeit'],
        additionalForbidden: ['Erfolg', 'Zukunft'],
        promptDirective: 'Maximale Verdichtung.',
    );

    expect($profile->level)->toBe(5)
        ->and($profile->label)->toBe('Radikaler Fuchs')
        ->and($profile->nominalisierungsDichte)->toBe(0.9)
        ->and($profile->kameraRegelSchaerfe)->toBe(1.0)
        ->and($profile->forcedNominalisierungen)->toBe(['Souveraenitaet', 'Handlungsfaehigkeit'])
        ->and($profile->additionalForbidden)->toBe(['Erfolg', 'Zukunft'])
        ->and($profile->promptDirective)->toContain('Maximale Verdichtung');
});

it('is readonly', function () {
    $profile = new IntensityProfile(
        level: 1,
        label: 'Standard-KI',
        nominalisierungsDichte: 0.1,
        kameraRegelSchaerfe: 0.3,
        forcedNominalisierungen: [],
        additionalForbidden: [],
        promptDirective: 'Test',
    );

    $ref = new ReflectionClass($profile);
    expect($ref->isReadonly())->toBeTrue();
});
