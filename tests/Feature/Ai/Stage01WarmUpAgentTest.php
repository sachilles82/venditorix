<?php

use App\Ai\Agents\Stage01WarmUpAgent;
use App\Models\Script;

test('agent returns stage number 1', function () {
    $script = Script::factory()->create();
    $agent = new Stage01WarmUpAgent($script);

    expect($agent->stageNumber())->toBe(1);
});

test('agent instructions contain syntax formula A+B+C+D', function () {
    $script = Script::factory()->create();
    $agent = new Stage01WarmUpAgent($script);

    $instructions = (string) $agent->instructions();

    expect($instructions)
        ->toContain('A+B+C+D')
        ->toContain('Startsequenz')
        ->toContain('Wahrnehmung')
        ->toContain('Volksglaubenssatz')
        ->toContain('Bestaetigungstag');
});

test('agent instructions contain type A start sequences', function () {
    $script = Script::factory()->create();
    $agent = new Stage01WarmUpAgent($script);

    $instructions = (string) $agent->instructions();

    expect($instructions)
        ->toContain('Vermutlich')
        ->toContain('Unter Umstaenden')
        ->toContain('Moeglicherweise')
        ->toContain('Vielleicht')
        ->toContain('Wahrscheinlich')
        ->toContain('Eventuell')
        ->toContain('Gegebenenfalls');
});

test('agent instructions contain type B perception verbs', function () {
    $script = Script::factory()->create();
    $agent = new Stage01WarmUpAgent($script);

    $instructions = (string) $agent->instructions();

    expect($instructions)
        ->toContain('gesehen')
        ->toContain('erlebt')
        ->toContain('gehoert')
        ->toContain('gefuehlt')
        ->toContain('Gedanken');
});

test('agent instructions contain type D confirmation tags', function () {
    $script = Script::factory()->create();
    $agent = new Stage01WarmUpAgent($script);

    $instructions = (string) $agent->instructions();

    expect($instructions)
        ->toContain('oder?')
        ->toContain('nicht wahr?')
        ->toContain("stimmt's?")
        ->toContain('sehe ich das richtig?');
});

test('agent instructions contain script context', function () {
    $script = Script::factory()->create([
        'industry' => 'Versicherung',
        'product' => 'Lebensversicherung',
        'customer_concerns' => ['Zu teuer', 'Nur Provision'],
    ]);
    $agent = new Stage01WarmUpAgent($script);

    $instructions = (string) $agent->instructions();

    expect($instructions)
        ->toContain('Versicherung')
        ->toContain('Lebensversicherung')
        ->toContain('Zu teuer, Nur Provision');
});

test('agent provides few-shot messages', function () {
    $script = Script::factory()->create();
    $agent = new Stage01WarmUpAgent($script);

    $messages = $agent->messages();

    // Should have at least 5 few-shot pairs (user + assistant = 10 messages)
    expect($messages)->toHaveCount(10)
        ->and($messages[0]->role->value)->toBe('user')
        ->and($messages[1]->role->value)->toBe('assistant');
});

test('agent few-shot assistant messages contain valid block JSON', function () {
    $script = Script::factory()->create();
    $agent = new Stage01WarmUpAgent($script);

    $messages = $agent->messages();

    // Check first assistant message
    $assistantContent = json_decode($messages[1]->content, true);

    expect($assistantContent)->toHaveKey('blocks')
        ->and($assistantContent['blocks'])->toBeArray()
        ->and($assistantContent['blocks'][0])->toHaveKeys(['block_type', 'label', 'content', 'sort_order']);
});

test('agent returns structured output with correct schema', function () {
    $script = Script::factory()->create();

    Stage01WarmUpAgent::fake();

    $response = (new Stage01WarmUpAgent($script))->prompt(
        'Generiere unbestreitbare Wirklichkeiten.'
    );

    expect($response['blocks'])->toBeArray();

    Stage01WarmUpAgent::assertPrompted('Generiere unbestreitbare Wirklichkeiten.');
});
