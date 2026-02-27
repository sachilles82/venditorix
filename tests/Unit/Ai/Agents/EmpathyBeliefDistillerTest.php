<?php

use App\Ai\Agents\EmpathyBeliefDistiller;
use App\Ai\Support\EmpathyKernel;

it('builds instructions with all three layers from kernel', function () {
    $kernel = new EmpathyKernel(
        fears: ['Kontrollverlust', 'falsche Entscheidung'],
        longings: ['Sicherheit', 'Klarheit'],
        doubts: ['Anbieter uebertreiben', 'versteckte Kosten'],
        mirrorTokens: ['skeptisch', 'vorsichtig', 'unsicher'],
        sceneAnchors: [
            'environment' => [['ort' => 'Buerostuhl', 'handlung' => 'recherchiert', 'gegenstand' => 'Angebote']],
            'experience' => [['ort' => 'Branchentreff', 'handlung' => 'hoert', 'gegenstand' => 'Beschwerden']],
            'values' => [['ort' => 'Schreibtisch', 'handlung' => 'rechnet', 'gegenstand' => 'ROI']],
        ],
        decisionCriteria: ['Preis-Leistung', 'Referenzen'],
        throughline: 'Sicherheit durch Transparenz',
        sourceMeta: ['empathy_map_id' => 1, 'updated_at' => now()->toIso8601String(), 'kernel_version' => '1.0'],
    );

    $agent = new EmpathyBeliefDistiller(
        kernel: $kernel,
        industry: 'Versicherung',
        product: 'Lebensversicherung',
        targetAudience: 'Geschaeftsfuehrer KMU',
    );

    $instructions = $agent->instructions();

    // Layer descriptions present
    expect($instructions)->toContain('Environment');
    expect($instructions)->toContain('Experience');
    expect($instructions)->toContain('Values');

    // Kernel data present
    expect($instructions)->toContain('Kontrollverlust');
    expect($instructions)->toContain('Sicherheit');
    expect($instructions)->toContain('Anbieter uebertreiben');
    expect($instructions)->toContain('skeptisch');
    expect($instructions)->toContain('Preis-Leistung');
    expect($instructions)->toContain('Sicherheit durch Transparenz');

    // Context present
    expect($instructions)->toContain('Versicherung');
    expect($instructions)->toContain('Lebensversicherung');
    expect($instructions)->toContain('Geschaeftsfuehrer KMU');
});

it('includes dramaturgie profile info per layer', function () {
    $kernel = new EmpathyKernel(
        fears: ['Angst'],
        longings: ['Sicherheit'],
        doubts: ['Zweifel'],
        mirrorTokens: ['skeptisch'],
        sceneAnchors: ['environment' => [], 'experience' => [], 'values' => []],
        decisionCriteria: ['Preis'],
        throughline: 'Test',
        sourceMeta: ['empathy_map_id' => 1, 'updated_at' => now()->toIso8601String(), 'kernel_version' => '1.0'],
    );

    $agent = new EmpathyBeliefDistiller(
        kernel: $kernel,
        industry: 'IT',
        product: 'SaaS',
    );

    $instructions = $agent->instructions();

    // DramaturgieProfile B-Fokus per layer should be present
    expect($instructions)->toContain('Innere Unsicherheit bei grossen Entscheidungen');
    expect($instructions)->toContain('Erlebtes Misstrauen gegenueber Anbietern');
    expect($instructions)->toContain('Konkrete Kosten-Nutzen-Abwaegung im Alltag');
});

it('has correct schema with 3 required suggestion fields', function () {
    $kernel = new EmpathyKernel(
        fears: ['Angst'],
        longings: ['Sicherheit'],
        doubts: ['Zweifel'],
        mirrorTokens: ['skeptisch'],
        sceneAnchors: ['environment' => [], 'experience' => [], 'values' => []],
        decisionCriteria: ['Preis'],
        throughline: 'Test',
        sourceMeta: ['empathy_map_id' => 1, 'updated_at' => now()->toIso8601String(), 'kernel_version' => '1.0'],
    );

    $agent = new EmpathyBeliefDistiller(
        kernel: $kernel,
        industry: 'IT',
        product: 'SaaS',
    );

    $schema = $agent->schema(app(\Illuminate\Contracts\JsonSchema\JsonSchema::class));

    expect($schema)->toHaveKey('suggestions');
});

it('omits target audience context when not provided', function () {
    $kernel = new EmpathyKernel(
        fears: ['Angst'],
        longings: ['Sicherheit'],
        doubts: ['Zweifel'],
        mirrorTokens: ['skeptisch'],
        sceneAnchors: ['environment' => [], 'experience' => [], 'values' => []],
        decisionCriteria: ['Preis'],
        throughline: 'Test',
        sourceMeta: ['empathy_map_id' => 1, 'updated_at' => now()->toIso8601String(), 'kernel_version' => '1.0'],
    );

    $agent = new EmpathyBeliefDistiller(
        kernel: $kernel,
        industry: 'IT',
        product: 'SaaS',
    );

    $instructions = $agent->instructions();

    expect($instructions)->not->toContain('Zielgruppe:');
});
