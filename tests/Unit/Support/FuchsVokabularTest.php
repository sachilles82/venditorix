<?php

use App\Support\FuchsVokabular;

it('contains all expected forbidden Berater-Sprech terms', function () {
    $expected = [
        'residieren', 'implementieren', 'optimieren', 'Wertschoepfungskette',
        'proaktiv', 'zielfuehrend', 'Synergie', 'ganzheitlich',
        'loesungsorientiert', 'Expertise', 'Loesungsansatz', 'Schnittstelle',
        'Fokus', 'individuell', 'innovativ', 'Mehrwert',
    ];

    foreach ($expected as $term) {
        expect(FuchsVokabular::FORBIDDEN_TERMS)->toContain($term);
    }

    expect(FuchsVokabular::FORBIDDEN_TERMS)->toHaveCount(16);
});

it('contains preferred Fuchs-Woerter', function () {
    $expected = ['liegen', 'machen', 'schauen', 'klappen', 'erledigen', 'anpacken', 'zeigen'];

    foreach ($expected as $term) {
        expect(FuchsVokabular::PREFERRED_TERMS)->toContain($term);
    }
});

it('returns refined term for known forbidden words', function (string $forbidden, string $expected) {
    $result = FuchsVokabular::getRefinedTerm($forbidden);

    expect($result)->toBe($expected);
})->with([
    ['residieren', 'liegen'],
    ['implementieren', 'einbauen / machen'],
    ['optimieren', 'verbessern / besser machen'],
    ['proaktiv', 'vorausschauend'],
    ['zielfuehrend', 'bringt weiter'],
    ['Synergie', 'Zusammenspiel'],
    ['ganzheitlich', 'von A bis Z'],
    ['loesungsorientiert', 'anpackend'],
    ['Expertise', 'Erfahrung / Wissen'],
    ['Loesungsansatz', 'Weg / Plan'],
    ['Schnittstelle', 'Zusammenarbeit'],
    ['Wertschoepfungskette', 'Kern-Geschaeft'],
    ['individuell', 'passend / genau auf Sie'],
    ['innovativ', 'neu / frisch'],
    ['Mehrwert', 'Nutzen / Vorteil'],
    ['Fokus', 'Augenmerk / Blick'],
]);

it('returns null for unknown terms', function () {
    expect(FuchsVokabular::getRefinedTerm('unbekannt'))->toBeNull();
    expect(FuchsVokabular::getRefinedTerm('Stammtisch'))->toBeNull();
});

it('builds a valid regex pattern for forbidden terms', function () {
    $pattern = FuchsVokabular::forbiddenTermsPattern();

    // Pattern should match forbidden terms
    expect(preg_match($pattern, 'Wir optimieren Ihre Prozesse'))->toBe(1);
    expect(preg_match($pattern, 'Die Implementierung erfolgt'))->toBe(0); // "Implementierung" != "implementieren"
    expect(preg_match($pattern, 'Wir implementieren das System'))->toBe(1);

    // Pattern should NOT match clean Fuchs-Sprache
    expect(preg_match($pattern, 'Wir machen das fertig'))->toBe(0);
    expect(preg_match($pattern, 'Das klappen wir zusammen'))->toBe(0);
});
