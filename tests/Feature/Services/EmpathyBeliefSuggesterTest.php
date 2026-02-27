<?php

use App\Models\EmpathyMap;
use App\Models\User;
use App\Services\EmpathyBeliefSuggester;

beforeEach(function () {
    $this->suggester = new EmpathyBeliefSuggester;
    $this->user = User::factory()->create();
});

test('suggest returns array with all three layer keys', function () {
    $map = EmpathyMap::factory()->forUser($this->user)->create();

    $result = $this->suggester->suggest($map);

    expect($result)->toHaveKeys(['environment', 'experience', 'values']);
});

test('suggest environment combines pains and sees', function () {
    $map = EmpathyMap::factory()->forUser($this->user)->create([
        'pains' => [['text' => 'Angst vor Fehlentscheidung', 'evidence' => 'annahme', 'priority' => 1]],
        'sees' => [['text' => 'viele aehnliche Angebote', 'evidence' => 'annahme']],
    ]);

    $result = $this->suggester->suggest($map);

    expect($result['environment'])
        ->toContain('viele aehnliche Angebote')
        ->toContain('Angst vor Fehlentscheidung');
});

test('suggest environment returns pain only when sees is empty', function () {
    $map = EmpathyMap::factory()->forUser($this->user)->create([
        'pains' => [['text' => 'Angst vor Fehlentscheidung', 'evidence' => 'annahme', 'priority' => 1]],
        'sees' => [],
    ]);

    $result = $this->suggester->suggest($map);

    expect($result['environment'])
        ->toContain('Angst vor Fehlentscheidung')
        ->not->toBeNull();
});

test('suggest environment returns null when pains and sees are empty', function () {
    $map = EmpathyMap::factory()->forUser($this->user)->create([
        'pains' => [],
        'sees' => [],
    ]);

    $result = $this->suggester->suggest($map);

    expect($result['environment'])->toBeNull();
});

test('suggest experience uses barriers primarily', function () {
    $map = EmpathyMap::factory()->forUser($this->user)->create([
        'barriers' => [['text' => 'komplizierter Antragsprozess', 'evidence' => 'annahme']],
        'hears' => [['text' => 'Freunde warnen vor Fehlkaeufen', 'evidence' => 'annahme']],
        'says_does' => [['text' => 'vergleicht lange', 'evidence' => 'annahme']],
    ]);

    $result = $this->suggester->suggest($map);

    expect($result['experience'])
        ->toContain('komplizierter Antragsprozess')
        ->toContain('Freunde warnen vor Fehlkaeufen');
});

test('suggest experience returns null when all sources are empty', function () {
    $map = EmpathyMap::factory()->forUser($this->user)->create([
        'barriers' => [],
        'hears' => [],
        'says_does' => [],
    ]);

    $result = $this->suggester->suggest($map);

    expect($result['experience'])->toBeNull();
});

test('suggest values uses gains primarily', function () {
    $map = EmpathyMap::factory()->forUser($this->user)->create([
        'gains' => [['text' => 'Sicherheit und Transparenz', 'evidence' => 'annahme', 'priority' => 1]],
        'decision_criteria' => [['text' => 'Preis-Leistung', 'evidence' => 'annahme']],
        'thinks_feels' => [['text' => 'ich will keinen Fehler machen', 'evidence' => 'annahme']],
    ]);

    $result = $this->suggester->suggest($map);

    expect($result['values'])
        ->toContain('Sicherheit und Transparenz')
        ->toContain('ich will keinen Fehler machen');
});

test('suggest values returns null when all sources are empty', function () {
    $map = EmpathyMap::factory()->forUser($this->user)->create([
        'gains' => [],
        'decision_criteria' => [],
        'thinks_feels' => [],
    ]);

    $result = $this->suggester->suggest($map);

    expect($result['values'])->toBeNull();
});

test('suggest handles null fields gracefully', function () {
    $map = EmpathyMap::factory()->forUser($this->user)->create([
        'pains' => null,
        'sees' => null,
        'barriers' => null,
        'hears' => null,
        'says_does' => null,
        'gains' => null,
        'decision_criteria' => null,
        'thinks_feels' => null,
    ]);

    $result = $this->suggester->suggest($map);

    expect($result['environment'])->toBeNull()
        ->and($result['experience'])->toBeNull()
        ->and($result['values'])->toBeNull();
});
