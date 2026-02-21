<?php

use App\Ai\Agents\QualityEvaluatorAgent;

it('provides instructions containing evaluation criteria for stage 1', function () {
    $agent = new QualityEvaluatorAgent(
        stageNumber: 1,
        scenarioContext: "- Branche: Versicherung\n- Produkt: Lebensversicherung",
        beliefs: ['Versicherungsvertreter wechseln ständig'],
        texts: [
            ['id' => 1, 'blocks' => [
                ['block_type' => 'A', 'content' => 'Vermutlich'],
                ['block_type' => 'B', 'content' => 'kennen Sie das Gefühl'],
                ['block_type' => 'C', 'content' => 'dass man nie einen festen Ansprechpartner hat'],
                ['block_type' => 'D', 'content' => 'oder?'],
            ]],
        ],
    );

    $instructions = (string) $agent->instructions();

    expect($instructions)
        ->toContain('Ja-Zwang')
        ->toContain('Belief-Stimmigkeit')
        ->toContain('Natuerlichkeit')
        ->toContain('Zielgruppen-Passung')
        ->toContain('Dramaturgie')
        ->toContain('Formeltreue')
        ->toContain('Text 1')
        ->not->toContain('deepseek')
        ->not->toContain('claude');
});

it('provides structured output schema with evaluations array', function () {
    $agent = new QualityEvaluatorAgent(
        stageNumber: 1,
        scenarioContext: '',
        beliefs: [],
        texts: [],
    );

    $schema = new \Illuminate\JsonSchema\JsonSchemaTypeFactory;
    $result = $agent->schema($schema);

    expect($result)->toHaveKeys(['reasoning', 'evaluations']);
});

it('formats texts anonymously without model names', function () {
    $agent = new QualityEvaluatorAgent(
        stageNumber: 1,
        scenarioContext: '- Branche: Test',
        beliefs: ['Test belief'],
        texts: [
            ['id' => 42, 'blocks' => [
                ['block_type' => 'A', 'content' => 'Test A'],
                ['block_type' => 'B', 'content' => 'Test B'],
                ['block_type' => 'C', 'content' => 'Test C'],
                ['block_type' => 'D', 'content' => 'Test D'],
            ]],
        ],
    );

    $instructions = (string) $agent->instructions();

    expect($instructions)
        ->toContain('Text 1')
        ->not->toContain('42');
});
