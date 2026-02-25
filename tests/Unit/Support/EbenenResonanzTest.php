<?php

use App\Enums\PsychologicalLayer;
use App\Support\EbenenProfil;
use App\Support\EbenenResonanz;

it('returns profil for each psychological layer', function () {
    foreach (PsychologicalLayer::cases() as $layer) {
        $profil = EbenenResonanz::forLayer($layer);

        expect($profil)->toBeInstanceOf(EbenenProfil::class)
            ->and($profil->tonalitaet)->not->toBeEmpty()
            ->and($profil->leitImpuls)->not->toBeEmpty()
            ->and($profil->maxWordsPerSentence)->toBeGreaterThan(0)
            ->and($profil->markerWords)->not->toBeEmpty()
            ->and($profil->forbiddenWords)->not->toBeEmpty();
    }
});

it('environment has strictest sentence length', function () {
    $environment = EbenenResonanz::forLayer(PsychologicalLayer::Environment);
    $experience = EbenenResonanz::forLayer(PsychologicalLayer::Experience);
    $values = EbenenResonanz::forLayer(PsychologicalLayer::Values);

    expect($environment->maxWordsPerSentence)
        ->toBeLessThan($experience->maxWordsPerSentence)
        ->and($experience->maxWordsPerSentence)
        ->toBeLessThan($values->maxWordsPerSentence);
});

it('marker words of one layer appear in forbidden words of others', function () {
    $environment = EbenenResonanz::forLayer(PsychologicalLayer::Environment);
    $values = EbenenResonanz::forLayer(PsychologicalLayer::Values);

    // Werte-Marker words should be forbidden in Umwelt
    $werteMarkerInUmweltForbidden = array_intersect(
        array_map('mb_strtolower', $values->markerWords),
        array_map('mb_strtolower', $environment->forbiddenWords),
    );
    expect($werteMarkerInUmweltForbidden)->not->toBeEmpty();

    // No layer should forbid its own marker words
    foreach (PsychologicalLayer::cases() as $layer) {
        $profil = EbenenResonanz::forLayer($layer);
        $overlap = array_intersect(
            array_map('mb_strtolower', $profil->markerWords),
            array_map('mb_strtolower', $profil->forbiddenWords),
        );
        expect($overlap)->toBeEmpty("Layer {$layer->value} forbids its own marker words");
    }
});

it('each layer has a leit_impuls as question', function () {
    foreach (PsychologicalLayer::cases() as $layer) {
        $profil = EbenenResonanz::forLayer($layer);

        expect($profil->leitImpuls)
            ->not->toBeEmpty()
            ->toContain('?');
    }
});

it('forbidden words pattern builds valid regex per layer', function () {
    $pattern = EbenenResonanz::forbiddenWordsPattern(PsychologicalLayer::Environment);

    // "Herzblut" is forbidden in environment
    expect(preg_match($pattern, 'Mit Herzblut und Leidenschaft'))->toBe(1);

    // "Markt" is NOT forbidden in environment (it's a marker)
    expect(preg_match($pattern, 'Der Markt zeigt einen klaren Trend'))->toBe(0);

    // Values layer should NOT forbid "Herzblut"
    $valuesPattern = EbenenResonanz::forbiddenWordsPattern(PsychologicalLayer::Values);
    expect(preg_match($valuesPattern, 'Mit Herzblut dabei'))->toBe(0);
});

it('prompt fragment contains tonality and rules per layer', function () {
    $envFragment = EbenenResonanz::promptFragment(PsychologicalLayer::Environment);
    $valFragment = EbenenResonanz::promptFragment(PsychologicalLayer::Values);

    expect($envFragment)
        ->toContain('DISTANZ-MODUS')
        ->toContain('Staccato')
        ->toContain('Herzblut');

    expect($valFragment)
        ->toContain('RESONANZ-MODUS')
        ->toContain('verbindend')
        ->toContain('Souveraenitaet');
});

it('allLayersPrompt contains contrast instruction', function () {
    $prompt = EbenenResonanz::allLayersPrompt();

    expect($prompt)
        ->toContain('EBENEN-KALIBRIERUNG')
        ->toContain('DISTANZ-MODUS')
        ->toContain('AKTIV-MODUS')
        ->toContain('RESONANZ-MODUS')
        ->toContain('KONTRAST-PFLICHT')
        ->toContain('Homogenisierung');
});

it('includes sicherheits-pacing instruction per layer in allLayersPrompt', function () {
    $prompt = EbenenResonanz::allLayersPrompt();
    expect($prompt)
        ->toContain('SICHERHEITS-PACING')
        ->toContain('NUR mit "man"')
        ->toContain('Direkte, warme');
});
