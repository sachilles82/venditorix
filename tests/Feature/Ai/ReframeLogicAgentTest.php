<?php

use App\Ai\Agents\ReframeLogicAgent;

it('has correct system instructions', function () {
    $agent = new ReframeLogicAgent('Verkaeufer wollen nur Provision.');

    $instructions = $agent->instructions();

    expect($instructions)
        ->toContain('Strategie-Fuchs')
        ->toContain('Interessens-Gleichlauf')
        ->toContain('Verneine das Bedenken niemals');
});

it('includes prohibition rules', function () {
    $agent = new ReframeLogicAgent('Berater versprechen viel.');

    $instructions = $agent->instructions();

    expect($instructions)
        ->toContain('Wir sind anders als die anderen')
        ->toContain('Superlative ohne Beweis');
});

it('includes warum-kette instructions', function () {
    $agent = new ReframeLogicAgent('Test belief');

    $instructions = $agent->instructions();

    expect($instructions)
        ->toContain('Warum-Kette')
        ->toContain('BELIEF benennen')
        ->toContain('GEGENTEIL definieren')
        ->toContain('NATURGESETZ ableiten');
});

it('includes dreifach-zustimmungstest', function () {
    $agent = new ReframeLogicAgent('Test belief');

    $instructions = $agent->instructions();

    expect($instructions)
        ->toContain('Dreifach-Zustimmungstest')
        ->toContain('WETTBEWERBER')
        ->toContain('KUNDE')
        ->toContain('UNBETEILIGTER');
});

it('includes erickson nominalisierungen', function () {
    $agent = new ReframeLogicAgent('Test belief');

    $instructions = $agent->instructions();

    expect($instructions)
        ->toContain('Erickson')
        ->toContain('Nominalisierung')
        ->toContain('Handlungsfaehigkeit')
        ->toContain('Souveraenitaet')
        ->toContain('Werthaltigkeit');
});

it('includes the belief text in messages', function () {
    $beliefText = 'Verkaeufer wollen nur mein Geld.';
    $agent = new ReframeLogicAgent($beliefText);

    $messages = iterator_to_array($agent->messages());

    expect($messages)->toHaveCount(7)
        ->and($messages[6]->content)->toContain($beliefText);
});

it('includes three few-shot examples with warum-kette', function () {
    $agent = new ReframeLogicAgent('Test belief');

    $messages = iterator_to_array($agent->messages());

    // 3 user/assistant pairs + 1 final user message = 7
    expect($messages)->toHaveCount(7);

    // Example 1: Umwelt-Ebene
    $example1 = json_decode($messages[1]->content, true);
    expect($example1)
        ->toHaveKey('belief_kern')
        ->toHaveKey('gegenteil')
        ->toHaveKey('naturgesetz_prinzip')
        ->toHaveKey('suggestion');

    // Example 2: Prozess-Ebene
    $example2 = json_decode($messages[3]->content, true);
    expect($example2)
        ->toHaveKey('belief_kern')
        ->toHaveKey('gegenteil')
        ->toHaveKey('naturgesetz_prinzip')
        ->toHaveKey('suggestion');

    // Example 3: Identitaets-Ebene
    $example3 = json_decode($messages[5]->content, true);
    expect($example3)
        ->toHaveKey('belief_kern')
        ->toHaveKey('gegenteil')
        ->toHaveKey('naturgesetz_prinzip')
        ->toHaveKey('suggestion');
});

it('has structured output schema with all four fields', function () {
    $agent = new ReframeLogicAgent('Test belief');

    $schema = $agent->schema(new \Illuminate\JsonSchema\JsonSchemaTypeFactory);

    expect($schema)
        ->toHaveKey('belief_kern')
        ->toHaveKey('gegenteil')
        ->toHaveKey('naturgesetz_prinzip')
        ->toHaveKey('suggestion');
});

it('accepts optional customer need parameter', function () {
    $agent = new ReframeLogicAgent('Test belief', \App\Enums\CustomerNeed::Sicherheit);

    expect($agent->need)->toBe(\App\Enums\CustomerNeed::Sicherheit);
});

it('defaults need to null', function () {
    $agent = new ReframeLogicAgent('Test belief');

    expect($agent->need)->toBeNull();
});

it('includes customer need instruction when need is set', function () {
    $agent = new ReframeLogicAgent('Test belief', \App\Enums\CustomerNeed::Profit);

    $instructions = $agent->instructions();

    expect($instructions)->toContain('BEDUERFNIS-FILTER')
        ->toContain('Profit');
});

it('does not include beduerfnis filter when need is null', function () {
    $agent = new ReframeLogicAgent('Test belief');

    $instructions = $agent->instructions();

    expect($instructions)->not->toContain('BEDUERFNIS-FILTER');
});
