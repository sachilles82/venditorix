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

it('includes the belief text in messages', function () {
    $beliefText = 'Verkaeufer wollen nur mein Geld.';
    $agent = new ReframeLogicAgent($beliefText);

    $messages = iterator_to_array($agent->messages());

    expect($messages)->toHaveCount(5)
        ->and($messages[4]->content)->toContain($beliefText);
});

it('includes few-shot example in messages', function () {
    $agent = new ReframeLogicAgent('Test belief');

    $messages = iterator_to_array($agent->messages());

    expect($messages[0]->content)->toContain('Provision')
        ->and($messages[1]->content)->toContain('weiterempfehlen');
});

it('has structured output schema with suggestion field', function () {
    $agent = new ReframeLogicAgent('Test belief');

    $schema = $agent->schema(new \Illuminate\JsonSchema\JsonSchemaTypeFactory);

    expect($schema)->toHaveKey('suggestion');
});
