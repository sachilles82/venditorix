<?php

use App\Ai\Support\EmpathyKernel;

test('creates kernel from constructor and serializes to array', function () {
    $kernel = new EmpathyKernel(
        fears: ['Angst vor Fehlentscheidung', 'versteckte Kosten'],
        longings: ['Sicherheit', 'Transparenz'],
        doubts: ['Ist das wirklich das Richtige?'],
        mirrorTokens: ['Provision', 'aufgeschwatzt', 'Vertrauen'],
        sceneAnchors: [
            'environment' => [
                ['ort' => 'Buero', 'handlung' => 'blickt auf Rechnung', 'gegenstand' => 'Rechnung'],
                ['ort' => 'Wohnzimmer', 'handlung' => 'blaettert durch Vertrag', 'gegenstand' => 'Vertrag'],
            ],
            'experience' => [
                ['ort' => 'Konferenzraum', 'handlung' => 'nickt hoeflich', 'gegenstand' => 'PowerPoint'],
                ['ort' => 'Telefon', 'handlung' => 'wartet in Warteschleife', 'gegenstand' => 'Hoerer'],
            ],
            'values' => [
                ['ort' => 'Kueche', 'handlung' => 'liest Kleingedrucktes', 'gegenstand' => 'Vertrag'],
                ['ort' => 'Schreibtisch', 'handlung' => 'rechnet nach', 'gegenstand' => 'Taschenrechner'],
            ],
        ],
        decisionCriteria: ['Preis-Leistung', 'Unabhaengigkeit'],
        throughline: 'Selbstschutz vor Uebervorteiltwerden → Systemmisstrauen gegenueber Beratern → Pruefmassstab: nur messbare Ergebnisse zaehlen',
        sourceMeta: ['empathy_map_id' => 1, 'updated_at' => '2026-02-26', 'kernel_version' => '1.0'],
    );

    $array = $kernel->toArray();

    expect($array)->toHaveKeys([
        'fears', 'longings', 'doubts', 'mirrorTokens', 'sceneAnchors',
        'decisionCriteria', 'throughline', 'sourceMeta',
    ]);
    expect($array['fears'])->toBe(['Angst vor Fehlentscheidung', 'versteckte Kosten']);
});

test('creates kernel from array (roundtrip)', function () {
    $data = [
        'fears' => ['Fehlkauf'],
        'longings' => ['Sicherheit'],
        'doubts' => ['Stimmt das?'],
        'mirrorTokens' => ['teuer', 'Risiko'],
        'sceneAnchors' => [
            'environment' => [],
            'experience' => [],
            'values' => [],
        ],
        'decisionCriteria' => ['Preis'],
        'throughline' => 'Test throughline',
        'sourceMeta' => ['empathy_map_id' => 1, 'updated_at' => '2026-02-26', 'kernel_version' => '1.0'],
    ];

    $kernel = EmpathyKernel::fromArray($data);

    expect($kernel->toArray())->toBe($data);
});

test('hash is deterministic for same data', function () {
    $data = [
        'fears' => ['A'],
        'longings' => ['B'],
        'doubts' => ['C'],
        'mirrorTokens' => ['D'],
        'sceneAnchors' => ['environment' => [], 'experience' => [], 'values' => []],
        'decisionCriteria' => ['E'],
        'throughline' => 'F',
        'sourceMeta' => ['empathy_map_id' => 1, 'updated_at' => '2026-02-26', 'kernel_version' => '1.0'],
    ];

    $kernel1 = EmpathyKernel::fromArray($data);
    $kernel2 = EmpathyKernel::fromArray($data);

    expect($kernel1->hash())->toBe($kernel2->hash());
});

test('hash changes when data changes', function () {
    $data1 = [
        'fears' => ['A'],
        'longings' => ['B'],
        'doubts' => ['C'],
        'mirrorTokens' => ['D'],
        'sceneAnchors' => ['environment' => [], 'experience' => [], 'values' => []],
        'decisionCriteria' => ['E'],
        'throughline' => 'F',
        'sourceMeta' => ['empathy_map_id' => 1, 'updated_at' => '2026-02-26', 'kernel_version' => '1.0'],
    ];
    $data2 = $data1;
    $data2['fears'] = ['X'];

    $kernel1 = EmpathyKernel::fromArray($data1);
    $kernel2 = EmpathyKernel::fromArray($data2);

    expect($kernel1->hash())->not->toBe($kernel2->hash());
});

test('forLayer returns scene anchors for specific layer', function () {
    $kernel = new EmpathyKernel(
        fears: [],
        longings: [],
        doubts: [],
        mirrorTokens: [],
        sceneAnchors: [
            'environment' => [['ort' => 'Buero', 'handlung' => 'tippt', 'gegenstand' => 'Laptop']],
            'experience' => [],
            'values' => [],
        ],
        decisionCriteria: [],
        throughline: '',
        sourceMeta: ['empathy_map_id' => 1, 'updated_at' => '2026-02-26', 'kernel_version' => '1.0'],
    );

    expect($kernel->forLayer('environment'))->toHaveCount(1);
    expect($kernel->forLayer('environment')[0]['ort'])->toBe('Buero');
    expect($kernel->forLayer('values'))->toBeEmpty();
});

test('allWordingMarkers merges mirrorTokens fears and longings', function () {
    $kernel = new EmpathyKernel(
        fears: ['Angst'],
        longings: ['Sicherheit'],
        doubts: [],
        mirrorTokens: ['teuer', 'Risiko'],
        sceneAnchors: ['environment' => [], 'experience' => [], 'values' => []],
        decisionCriteria: [],
        throughline: '',
        sourceMeta: ['empathy_map_id' => 1, 'updated_at' => '2026-02-26', 'kernel_version' => '1.0'],
    );

    $markers = $kernel->allWordingMarkers();

    expect($markers)->toContain('teuer', 'Risiko', 'Angst', 'Sicherheit');
});
