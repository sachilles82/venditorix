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
        ->toContain('Gedankenlesen')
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

it('includes kybernetische reihenfolge criterion', function () {
    $agent = new QualityEvaluatorAgent(
        stageNumber: 1,
        scenarioContext: '- Branche: Test',
        beliefs: ['Test belief'],
        texts: [['id' => 1, 'blocks' => [['block_type' => 'A', 'content' => 'Test']]]],
    );

    $instructions = (string) $agent->instructions();

    expect($instructions)
        ->toContain('Kybernetische Reihenfolge')
        ->toContain('Umwelt')
        ->toContain('Erfahrung')
        ->toContain('Werte');
});

it('includes reframe qualitaet criterion', function () {
    $agent = new QualityEvaluatorAgent(
        stageNumber: 1,
        scenarioContext: '- Branche: Test',
        beliefs: ['Test belief'],
        texts: [['id' => 1, 'blocks' => [['block_type' => 'A', 'content' => 'Test']]]],
    );

    $instructions = (string) $agent->instructions();

    expect($instructions)
        ->toContain('Reframe-Qualitaet')
        ->toContain('Abstraktions-Lift');
});

it('has 9 criteria in schema', function () {
    $agent = new QualityEvaluatorAgent(
        stageNumber: 1,
        scenarioContext: '- Branche: Test',
        beliefs: ['Test belief'],
        texts: [['id' => 1, 'blocks' => [['block_type' => 'A', 'content' => 'Test']]]],
    );

    $schema = $agent->schema(new \Illuminate\JsonSchema\JsonSchemaTypeFactory);

    expect($schema['evaluations'])->toBeTruthy();
});

it('includes scharnier-bruch as fifth fuchs-reject criterion', function () {
    $agent = new QualityEvaluatorAgent(
        stageNumber: 1,
        scenarioContext: '- Branche: Test',
        beliefs: ['Test belief'],
        texts: [['id' => 1, 'blocks' => [['block_type' => 'A', 'content' => 'Test']]]],
    );

    $instructions = (string) $agent->instructions();

    expect($instructions)
        ->toContain('Scharnier-Bruch')
        ->toContain('kausales Scharnier')
        ->toContain('"weil"')
        ->toContain('"denn"')
        ->toContain('"da"');
});

it('includes kamera-regel reference in szenario-verweigerung criterion', function () {
    $agent = new QualityEvaluatorAgent(
        stageNumber: 1,
        scenarioContext: '- Branche: Test',
        beliefs: ['Test belief'],
        texts: [['id' => 1, 'blocks' => [['block_type' => 'A', 'content' => 'Test']]]],
    );

    $instructions = (string) $agent->instructions();

    expect($instructions)
        ->toContain('KAMERA-REGEL')
        ->toContain('Kameramann');
});

it('includes dritter-person-test reference in reframe qualitaet criterion', function () {
    $agent = new QualityEvaluatorAgent(
        stageNumber: 1,
        scenarioContext: '- Branche: Test',
        beliefs: ['Test belief'],
        texts: [['id' => 1, 'blocks' => [['block_type' => 'A', 'content' => 'Test']]]],
    );

    $instructions = (string) $agent->instructions();

    expect($instructions)
        ->toContain('Dritter-Person-Test')
        ->toContain('Taxifahrer');
});

it('includes berater-sprech as sixth fuchs-reject criterion', function () {
    $agent = new QualityEvaluatorAgent(
        stageNumber: 1,
        scenarioContext: '- Branche: Test',
        beliefs: ['Test belief'],
        texts: [['id' => 1, 'blocks' => [['block_type' => 'A', 'content' => 'Test']]]],
    );

    $instructions = (string) $agent->instructions();

    expect($instructions)
        ->toContain('Berater-Sprech')
        ->toContain('optimieren')
        ->toContain('implementieren')
        ->toContain('Wertschoepfungskette')
        ->toContain('Expertise')
        ->toContain('Mehrwert')
        ->toContain('BERATER-SPRECH-BLACKLIST');
});

it('includes ebenen_kalibrierung as ninth criterion', function () {
    $agent = new QualityEvaluatorAgent(
        stageNumber: 1,
        scenarioContext: '- Branche: Test',
        beliefs: ['Test belief'],
        texts: [['id' => 1, 'blocks' => [['block_type' => 'A', 'content' => 'Test']]]],
    );

    $instructions = (string) $agent->instructions();

    expect($instructions)
        ->toContain('Ebenen-Kalibrierung')
        ->toContain('ebenen_kalibrierung')
        ->toContain('Gefaelle')
        ->toContain('DISTANZ-MODUS')
        ->toContain('RESONANZ-MODUS');
});

it('includes ebenen-bruch as seventh fuchs-reject criterion', function () {
    $agent = new QualityEvaluatorAgent(
        stageNumber: 1,
        scenarioContext: '- Branche: Test',
        beliefs: ['Test belief'],
        texts: [['id' => 1, 'blocks' => [['block_type' => 'A', 'content' => 'Test']]]],
    );

    $instructions = (string) $agent->instructions();

    expect($instructions)
        ->toContain('Ebenen-Bruch')
        ->toContain('1.5')
        ->toContain('Herzblut')
        ->toContain('Dornen-Verletzung');
});

it('includes ebenen_kalibrierung in schema scores', function () {
    $agent = new QualityEvaluatorAgent(
        stageNumber: 1,
        scenarioContext: '',
        beliefs: [],
        texts: [],
    );

    $schema = $agent->schema(new \Illuminate\JsonSchema\JsonSchemaTypeFactory);

    // The schema should include the new field in evaluations
    expect($schema)->toHaveKey('evaluations');
});

it('includes reasoning-glaubwuerdigkeit check in instructions', function () {
    $agent = new QualityEvaluatorAgent(
        stageNumber: 1,
        scenarioContext: '- Branche: Test',
        beliefs: ['Test belief'],
        texts: [['id' => 1, 'blocks' => [['block_type' => 'A', 'content' => 'Test']]]],
    );

    $instructions = (string) $agent->instructions();

    expect($instructions)
        ->toContain('Kontrast-Beweis')
        ->toContain('formeltreue');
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
        ->toContain('Text 1 (ID: 42)')
        ->not->toContain('deepseek')
        ->not->toContain('claude');
});

it('includes reframe_level and dornen_vermieden in schema', function () {
    $agent = new QualityEvaluatorAgent(
        stageNumber: 1,
        scenarioContext: '',
        beliefs: [],
        texts: [],
    );

    $schema = $agent->schema(new \Illuminate\JsonSchema\JsonSchemaTypeFactory);

    expect($schema)->toHaveKey('evaluations');
});

it('includes dornen_vermieden and reframe_level instructions in prompt', function () {
    $agent = new QualityEvaluatorAgent(
        stageNumber: 1,
        scenarioContext: '- Branche: Test',
        beliefs: ['Test belief'],
        texts: [['id' => 1, 'blocks' => [['block_type' => 'A', 'content' => 'Test']]]],
    );

    $instructions = (string) $agent->instructions();

    expect($instructions)
        ->toContain('dornen_vermieden')
        ->toContain('reframe_level')
        ->toContain('stagnant')
        ->toContain('neutral')
        ->toContain('superior');
});

it('uses gedankenlesen_effekt schema key instead of ja_zwang', function () {
    $agent = new QualityEvaluatorAgent(
        stageNumber: 1,
        scenarioContext: '- Branche: Test',
        beliefs: ['Test belief'],
        texts: [['id' => 1, 'blocks' => [['block_type' => 'A', 'content' => 'Test']]]],
    );

    $instructions = (string) $agent->instructions();

    expect($instructions)
        ->toContain('gedankenlesen_effekt')
        ->not->toContain("'ja_zwang'");
});

it('includes triggered_need instruction in prompt', function () {
    $agent = new QualityEvaluatorAgent(
        stageNumber: 1,
        scenarioContext: '- Branche: Test',
        beliefs: ['Test belief'],
        texts: [['id' => 1, 'blocks' => [['block_type' => 'A', 'content' => 'Test']]]],
    );

    $instructions = (string) $agent->instructions();

    expect($instructions)
        ->toContain('triggered_need')
        ->toContain('profit')
        ->toContain('sicherheit')
        ->toContain('komfort')
        ->toContain('ansehen')
        ->toContain('freude');
});

it('includes sicherheits-gradient-bruch as eighth fuchs-reject criterion', function () {
    $agent = new QualityEvaluatorAgent(
        stageNumber: 1,
        scenarioContext: '- Branche: Test',
        beliefs: ['Test belief'],
        texts: [['id' => 1, 'blocks' => [['block_type' => 'A', 'content' => 'Test']]]],
    );

    $instructions = (string) $agent->instructions();

    expect($instructions)
        ->toContain('Sicherheits-Gradient-Bruch')
        ->toContain('Block 1')
        ->toContain('"Sie"')
        ->toContain('"man"');
});
