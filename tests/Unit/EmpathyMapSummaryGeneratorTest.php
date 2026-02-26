<?php

use App\Enums\BuyingStage;
use App\Models\EmpathyMap;
use App\Services\EmpathyMapSummaryGenerator;

beforeEach(function () {
    $this->generator = new EmpathyMapSummaryGenerator;
});

test('generates profile text from slider values and inputs', function () {
    $map = EmpathyMap::factory()->make([
        'user_id' => 1,
        'persona_name' => 'Martin',
        'product' => 'Neuwagen',
        'market' => 'Automobil',
        'buying_stage' => BuyingStage::Vergleich,
        'trust' => 2,
        'price_focus' => 4,
        'risk_aversion' => 5,
        'advice_need' => 4,
    ]);

    $result = $this->generator->generate($map);

    expect($result)
        ->toHaveKey('profile')
        ->toHaveKey('insights')
        ->toHaveKey('approach')
        ->toHaveKey('donts');

    expect($result['profile'])
        ->toContain('Martin')
        ->toContain('Vergleichsphase')
        ->toContain('Automobil');
});

test('generates approach recommendations based on low trust', function () {
    $map = EmpathyMap::factory()->make(['user_id' => 1, 'trust' => 1]);

    $result = $this->generator->generate($map);

    expect($result['approach'])->toContain('Vertrauen zuerst aufbauen: transparent, ruhig, faktenbasiert kommunizieren');
    expect($result['donts'])->toContain('Kein Druck, keine übertriebenen Versprechen, keine Manipulation');
});

test('generates approach recommendations based on high price focus', function () {
    $map = EmpathyMap::factory()->make(['user_id' => 1, 'price_focus' => 5]);

    $result = $this->generator->generate($map);

    expect($result['approach'])->toContain('Nicht nur Preis verteidigen, sondern Gesamtnutzen und Folgekosten klar erklären');
});

test('generates approach recommendations based on high risk aversion', function () {
    $map = EmpathyMap::factory()->make(['user_id' => 1, 'risk_aversion' => 5]);

    $result = $this->generator->generate($map);

    expect($result['approach'])->toContain('Risiko reduzieren: Referenzen, Vergleiche, Garantien und nachvollziehbare Sicherheit geben');
});

test('generates key insights from map data', function () {
    $map = EmpathyMap::factory()->make([
        'user_id' => 1,
        'pains' => [
            ['text' => 'Angst vor Fehlentscheidung', 'evidence' => 'beobachtet', 'priority' => 1],
            ['text' => 'Zeitverlust', 'evidence' => 'annahme', 'priority' => 2],
        ],
        'gains' => [
            ['text' => 'Sicherheit und Transparenz', 'evidence' => 'beobachtet', 'priority' => 1],
        ],
        'thinks_feels' => [
            ['text' => 'ich will keinen Fehler machen', 'evidence' => 'wahrscheinlich'],
        ],
        'says_does' => [
            ['text' => 'vergleicht lange', 'evidence' => 'beobachtet'],
        ],
        'hears' => [
            ['text' => 'Freunde warnen vor Fehlkäufen', 'evidence' => 'beobachtet'],
        ],
        'sees' => [
            ['text' => 'viele ähnliche Angebote', 'evidence' => 'beobachtet'],
        ],
    ]);

    $result = $this->generator->generate($map);

    expect($result['insights'])->toContain('Hauptschmerz: Angst vor Fehlentscheidung');
    expect($result['insights'])->toContain('Hauptziel: Sicherheit und Transparenz');
});

test('handles empty map fields gracefully', function () {
    $map = EmpathyMap::factory()->make([
        'user_id' => 1,
        'sees' => [],
        'hears' => [],
        'says_does' => [],
        'thinks_feels' => [],
        'pains' => [],
        'gains' => [],
        'barriers' => [],
        'decision_criteria' => [],
    ]);

    $result = $this->generator->generate($map);

    expect($result['profile'])->toBeString();
    expect($result['insights'])->toBeArray();
});

test('generates donts for high advice need', function () {
    $map = EmpathyMap::factory()->make(['user_id' => 1, 'advice_need' => 5]);

    $result = $this->generator->generate($map);

    expect($result['approach'])->toContain('Schritt-für-Schritt führen statt mit zu vielen Optionen zu überfordern');
    expect($result['donts'])->toContain('Zu viele Optionen gleichzeitig vermeiden');
});

test('generates innovation approach for high trust low risk', function () {
    $map = EmpathyMap::factory()->make(['user_id' => 1, 'trust' => 5, 'risk_aversion' => 1]);

    $result = $this->generator->generate($map);

    expect($result['approach'])->toContain('Innovation und Differenzierung mutiger herausstellen');
});
