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

it('includes principle and folk_rule constraints', function () {
    $agent = new ReframeLogicAgent('Test belief');

    $instructions = $agent->instructions();

    expect($instructions)
        ->toContain('principle')
        ->toContain('folk_rule')
        ->toContain('Stammtisch-Deutsch')
        ->toContain('Max 16 Woerter')
        ->toContain('Max 20 Woerter')
        ->toContain('Hinge-Wort')
        ->toContain('AKADEMIK-BLACKLIST')
        ->toContain('No-Overlap-Regel')
        ->toContain('C-Schablonen');
});

it('does not reference suggestion in instructions', function () {
    $agent = new ReframeLogicAgent('Test belief');

    $instructions = $agent->instructions();

    expect($instructions)->not->toContain('suggestion');
});

it('includes the belief text in messages', function () {
    $beliefText = 'Verkaeufer wollen nur mein Geld.';
    $agent = new ReframeLogicAgent($beliefText);

    $messages = iterator_to_array($agent->messages());

    expect($messages)->toHaveCount(7)
        ->and($messages[6]->content)->toContain($beliefText);
});

it('includes three few-shot examples with principle and folk_rule', function () {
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
        ->toHaveKey('principle')
        ->toHaveKey('folk_rule')
        ->not->toHaveKey('suggestion');

    // Example 2: Prozess-Ebene
    $example2 = json_decode($messages[3]->content, true);
    expect($example2)
        ->toHaveKey('principle')
        ->toHaveKey('folk_rule')
        ->not->toHaveKey('suggestion');

    // Example 3: Identitaets-Ebene
    $example3 = json_decode($messages[5]->content, true);
    expect($example3)
        ->toHaveKey('principle')
        ->toHaveKey('folk_rule')
        ->not->toHaveKey('suggestion');
});

it('has structured output schema with principle and folk_rule instead of suggestion', function () {
    $agent = new ReframeLogicAgent('Test belief');

    $schema = $agent->schema(new \Illuminate\JsonSchema\JsonSchemaTypeFactory);

    expect($schema)
        ->toHaveKey('belief_kern')
        ->toHaveKey('gegenteil')
        ->toHaveKey('naturgesetz_prinzip')
        ->toHaveKey('principle')
        ->toHaveKey('folk_rule')
        ->not->toHaveKey('suggestion');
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

it('few-shot folk_rules contain no hinge words', function () {
    $agent = new ReframeLogicAgent('Test belief');
    $messages = iterator_to_array($agent->messages());

    $hingeWords = ['weil', 'denn', 'da ', 'deshalb', 'daher', 'sodass', 'damit'];

    $assistantMessages = array_filter($messages, fn ($m) => $m->role === \Laravel\Ai\Messages\MessageRole::Assistant);

    foreach ($assistantMessages as $msg) {
        $data = json_decode($msg->content, true);
        if (isset($data['folk_rule'])) {
            foreach ($hingeWords as $hinge) {
                $pattern = '/\b'.preg_quote(trim($hinge), '/').'\b/iu';
                expect(preg_match($pattern, $data['folk_rule']))->toBe(0, "folk_rule contains hinge word: {$hinge}");
            }
        }
    }
});

it('few-shot principles contain no hinge words', function () {
    $agent = new ReframeLogicAgent('Test belief');
    $messages = iterator_to_array($agent->messages());

    $hingeWords = ['weil', 'denn', 'deshalb', 'daher', 'sodass', 'damit'];

    $assistantMessages = array_filter($messages, fn ($m) => $m->role === \Laravel\Ai\Messages\MessageRole::Assistant);

    foreach ($assistantMessages as $msg) {
        $data = json_decode($msg->content, true);
        if (isset($data['principle'])) {
            foreach ($hingeWords as $hinge) {
                $pattern = '/\b'.preg_quote(trim($hinge), '/').'\b/iu';
                expect(preg_match($pattern, $data['principle']))->toBe(0, "principle contains hinge word: {$hinge}");
            }
        }
    }
});
