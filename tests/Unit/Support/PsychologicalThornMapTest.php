<?php

use App\Support\PsychologicalThornMap;
use App\Support\ThornViolation;

it('creates a ThornViolation with cluster, trigger and violating word', function () {
    $violation = new ThornViolation(
        clusterName: 'GELD',
        triggerWord: 'teuer',
        violatingWord: 'Kosten',
    );

    expect($violation->clusterName)->toBe('GELD')
        ->and($violation->triggerWord)->toBe('teuer')
        ->and($violation->violatingWord)->toBe('Kosten');
});

it('has five psychological clusters defined', function () {
    $clusters = PsychologicalThornMap::clusters();

    expect($clusters)->toHaveCount(5)
        ->toHaveKeys(['GELD', 'ZEIT', 'VERTRAUEN', 'RISIKO', 'KOMPLEXITAET']);
});

it('activates GELD cluster when belief contains teuer', function () {
    $active = PsychologicalThornMap::activeClusters('Das ist mir viel zu teuer.');

    expect($active)->toContain('GELD')
        ->not->toContain('ZEIT');
});

it('activates multiple clusters when belief spans domains', function () {
    $active = PsychologicalThornMap::activeClusters('Das dauert zu lange und kostet zu viel Geld.');

    expect($active)->toContain('GELD')
        ->and($active)->toContain('ZEIT');
});

it('activates VERTRAUEN cluster for Provision', function () {
    $active = PsychologicalThornMap::activeClusters('Makler kassieren hohe Provisionen.');

    expect($active)->toContain('VERTRAUEN');
});

it('activates RISIKO cluster for unsicher', function () {
    $active = PsychologicalThornMap::activeClusters('Das ist mir zu unsicher.');

    expect($active)->toContain('RISIKO');
});

it('activates KOMPLEXITAET cluster for kompliziert', function () {
    $active = PsychologicalThornMap::activeClusters('Das ist viel zu kompliziert fuer uns.');

    expect($active)->toContain('KOMPLEXITAET');
});

it('returns empty array when belief matches no cluster', function () {
    $active = PsychologicalThornMap::activeClusters('Ich bin zufrieden.');

    expect($active)->toBeEmpty();
});

it('matches case-insensitively', function () {
    $active = PsychologicalThornMap::activeClusters('Der PREIS ist zu hoch.');

    expect($active)->toContain('GELD');
});

it('returns all blocked terms for belief with GELD cluster', function () {
    $blocked = PsychologicalThornMap::blockedTerms('Das ist mir zu teuer.');

    expect($blocked)->toContain('teuer')
        ->and($blocked)->toContain('Preis')
        ->and($blocked)->toContain('Kosten')
        ->and($blocked)->toContain('Budget');
});

it('returns blocked terms from multiple active clusters', function () {
    $blocked = PsychologicalThornMap::blockedTerms('Das dauert lange und die Kosten sind hoch.');

    expect($blocked)->toContain('Kosten')
        ->and($blocked)->toContain('warten');
});

it('finds violation when C-block contains word from active cluster', function () {
    $violation = PsychologicalThornMap::findViolation(
        beliefText: 'Das ist mir viel zu teuer.',
        cBlockContent: 'dass der Preis eines Produktes seine Qualitaet widerspiegelt',
    );

    expect($violation)->not->toBeNull()
        ->and($violation->clusterName)->toBe('GELD')
        ->and($violation->triggerWord)->toBe('teuer')
        ->and($violation->violatingWord)->toBe('Preis');
});

it('returns null when C-block is clean', function () {
    $violation = PsychologicalThornMap::findViolation(
        beliefText: 'Das ist mir viel zu teuer.',
        cBlockContent: 'dass echte Werthaltigkeit dort entsteht, wo Substanz regiert',
    );

    expect($violation)->toBeNull();
});

it('extracts core keywords excluding stopwords', function () {
    $keywords = PsychologicalThornMap::extractCoreKeywords('Makler kassieren hohe Provisionen fuer wenig Arbeit');

    expect($keywords)->toContain('makler')
        ->and($keywords)->toContain('kassieren')
        ->and($keywords)->toContain('provisionen')
        ->and($keywords)->toContain('arbeit')
        ->and($keywords)->not->toContain('fuer')
        ->and($keywords)->not->toContain('für');
});

it('filters words shorter than 3 characters', function () {
    $keywords = PsychologicalThornMap::extractCoreKeywords('Es ist zu viel');

    expect($keywords)->not->toContain('es')
        ->and($keywords)->not->toContain('zu');
});

it('finds cross-cluster violation for Provision belief with Gebuehr in C', function () {
    $violation = PsychologicalThornMap::findViolation(
        beliefText: 'Makler kassieren hohe Provisionen.',
        cBlockContent: 'dass die Gebuehr fuer gute Beratung sich immer lohnt',
    );

    expect($violation)->not->toBeNull()
        ->and($violation->clusterName)->toBe('VERTRAUEN')
        ->and($violation->violatingWord)->toBe('Gebuehr');
});
