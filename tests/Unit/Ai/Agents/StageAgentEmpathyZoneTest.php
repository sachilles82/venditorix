<?php

use App\Ai\Agents\Stage01WarmUpAgent;
use App\Ai\Support\EmpathyKernel;
use App\Models\Script;

uses(Tests\TestCase::class, Illuminate\Foundation\Testing\RefreshDatabase::class);

it('includes layer-specific B-Fokus in empathy zone design prinzip', function () {
    $script = Script::factory()
        ->hasBeliefs(3)
        ->create();

    $kernel = new EmpathyKernel(
        fears: ['Verlust', 'Fehlentscheidung'],
        longings: ['Sicherheit', 'Vertrauen'],
        doubts: ['Ist das serioes?'],
        mirrorTokens: ['unsicher', 'Bauchgefuehl'],
        sceneAnchors: ['environment' => [], 'experience' => [], 'values' => []],
        decisionCriteria: ['Preis', 'Qualitaet'],
        throughline: 'Sicherheit bei wichtigen Entscheidungen',
        sourceMeta: ['empathy_map_id' => 1, 'updated_at' => '2026-01-01', 'kernel_version' => '1.0'],
    );

    $agent = new Stage01WarmUpAgent($script, 3, $kernel);
    $instructions = $agent->instructions();

    expect($instructions)->toContain('B-FOKUS PRO LAYER');
    expect($instructions)->toContain('Innere Unsicherheit bei grossen Entscheidungen');
    expect($instructions)->toContain('Erlebtes Misstrauen gegenueber Anbietern');
    expect($instructions)->toContain('Konkrete Kosten-Nutzen-Abwaegung im Alltag');
});
