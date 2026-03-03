<?php

use App\Ai\Support\EmpathyKernel;
use App\Ai\Validators\WarmUpValidator;
use App\Models\Belief;
use App\Models\Script;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(Tests\TestCase::class, RefreshDatabase::class);

function createScriptForValidator(array $overrides = []): Script
{
    return Script::factory()
        ->has(Belief::factory()->state(['text' => 'Das ist zu teuer']))
        ->create($overrides);
}

function sampleWirklichkeiten(): array
{
    return [
        [
            'a' => 'Ich kann mir gut vorstellen, dass',
            'b' => 'Sie beim Vergleichen gemerkt haben, dass die Details den Unterschied machen',
            'c' => 'weil man sich erst dann sicher fühlt, wenn man alle Fakten kennt',
            'd' => 'nicht wahr?',
            'psychological_layer' => 'environment',
            'belief_reference' => null,
        ],
        [
            'a' => 'Vielleicht',
            'b' => 'haben Sie sich auch schon Gedanken gemacht, was Ihnen wirklich wichtig ist',
            'c' => 'denn am Ende will man ja einfach Ruhe im Kopf haben',
            'd' => 'oder?',
            'psychological_layer' => 'experience',
            'belief_reference' => null,
        ],
        [
            'a' => 'Und möglicherweise',
            'b' => 'sind Sie gespannt, ob es etwas gibt, das wirklich zu Ihrer Situation passt',
            'c' => 'und unter Umständen sind wir der richtige Partner, wenn wir das hinbekommen',
            'd' => 'ist doch so, oder?',
            'psychological_layer' => 'values',
            'belief_reference' => null,
        ],
    ];
}

it('assigns layers by position', function () {
    $script = createScriptForValidator();
    $validator = new WarmUpValidator($script);

    $input = [
        ['a' => 'A1', 'b' => 'B1', 'c' => 'C1', 'd' => 'D1'],
        ['a' => 'A2', 'b' => 'B2', 'c' => 'C2', 'd' => 'D2'],
        ['a' => 'A3', 'b' => 'B3', 'c' => 'C3', 'd' => 'D3'],
    ];

    $result = $validator->assignLayers($input);

    expect($result[0]['psychological_layer'])->toBe('environment');
    expect($result[1]['psychological_layer'])->toBe('experience');
    expect($result[2]['psychological_layer'])->toBe('values');
});

it('detects identical d-tags as warning', function () {
    $script = createScriptForValidator();
    $validator = new WarmUpValidator($script);

    $wirklichkeiten = sampleWirklichkeiten();
    $wirklichkeiten[0]['d'] = 'oder?';
    $wirklichkeiten[1]['d'] = 'oder?';
    $wirklichkeiten[2]['d'] = 'oder?';

    $result = $validator->validate($wirklichkeiten);

    $dtagViolations = array_filter($result->violations, fn ($v) => $v['type'] === 'monotonie_dtag');
    expect($dtagViolations)->not->toBeEmpty();
});

it('detects pitch in last c-teil as critical', function () {
    $script = createScriptForValidator();
    $validator = new WarmUpValidator($script);

    $wirklichkeiten = sampleWirklichkeiten();
    $wirklichkeiten[2]['c'] = 'weil wir bieten die beste Lösung für Sie';

    $result = $validator->validate($wirklichkeiten);

    expect($result->hasCritical)->toBeTrue();
    $pitchViolations = array_filter($result->violations, fn ($v) => $v['type'] === 'pitch');
    expect($pitchViolations)->not->toBeEmpty();
});

it('detects missing scharnier in c-teil', function () {
    $script = createScriptForValidator();
    $validator = new WarmUpValidator($script);

    $wirklichkeiten = sampleWirklichkeiten();
    $wirklichkeiten[0]['c'] = 'man fühlt sich besser wenn man Bescheid weiss';

    $result = $validator->validate($wirklichkeiten);

    $scharnierViolations = array_filter($result->violations, fn ($v) => $v['type'] === 'scharnier');
    expect($scharnierViolations)->not->toBeEmpty();
});

it('detects mirror token absence with kernel', function () {
    $script = createScriptForValidator();
    $kernel = new EmpathyKernel(
        fears: ['Kontrollverlust'],
        longings: ['Sicherheit'],
        doubts: ['Kann ich dem vertrauen?'],
        mirrorTokens: ['Überblick', 'durchblicken'],
        sceneAnchors: [],
        decisionCriteria: [],
        throughline: 'Von Unsicherheit zu Klarheit',
        sourceMeta: ['empathy_map_id' => 1, 'updated_at' => '2026-02-26', 'kernel_version' => '1.0'],
    );
    $validator = new WarmUpValidator($script, $kernel);

    $wirklichkeiten = sampleWirklichkeiten();

    $result = $validator->validate($wirklichkeiten);

    $mirrorViolations = array_filter($result->violations, fn ($v) => $v['type'] === 'mirror_token');
    expect($mirrorViolations)->not->toBeEmpty();
});

it('passes clean wirklichkeiten without critical violations', function () {
    $script = createScriptForValidator();
    $validator = new WarmUpValidator($script);

    $wirklichkeiten = sampleWirklichkeiten();

    $result = $validator->validate($wirklichkeiten);

    expect($result->hasCritical)->toBeFalse();
});
