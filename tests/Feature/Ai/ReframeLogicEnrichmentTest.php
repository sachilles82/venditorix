<?php

use App\Ai\Agents\ReframeLogicAgent;
use App\Ai\Agents\ScriptOrchestratorAgent;
use App\Ai\Agents\Stage01WarmUpAgentV2;
use App\Models\Belief;
use App\Models\Industry;
use App\Models\Product;
use App\Models\Script;

test('belief with no reframe logic needs enrichment', function () {
    $belief = Belief::factory()->create([
        'positive_reframe_logic' => null,
    ]);

    expect($belief->needsReframeEnrichment())->toBeTrue();
});

test('belief with v1 reframe logic needs re-enrichment', function () {
    $belief = Belief::factory()->create([
        'positive_reframe_logic' => [
            'suggestion' => 'Old suggestion text.',
            'reframe_version' => 'v1',
        ],
    ]);

    expect($belief->needsReframeEnrichment())->toBeTrue();
});

test('belief with v2 reframe logic does not need enrichment', function () {
    $belief = Belief::factory()->withReframeLogicV2()->create();

    expect($belief->needsReframeEnrichment())->toBeFalse();
});

test('belief reframe accessors return correct values', function () {
    $belief = Belief::factory()->withReframeLogicV2(
        principle: 'Dauerhafte Beziehungen brauchen Fairness.',
        folkRule: 'Wo nur einer verdient, kauft bald keiner mehr.',
    )->create();

    expect($belief->reframePrinciple())->toBe('Dauerhafte Beziehungen brauchen Fairness.')
        ->and($belief->reframeFolkRule())->toBe('Wo nur einer verdient, kauft bald keiner mehr.');
});

test('belief reframe accessors return null for empty reframe logic', function () {
    $belief = Belief::factory()->create(['positive_reframe_logic' => null]);

    expect($belief->reframePrinciple())->toBeNull()
        ->and($belief->reframeFolkRule())->toBeNull();
});

test('belief reframe accessors work with v1 data', function () {
    $belief = Belief::factory()->create([
        'positive_reframe_logic' => [
            'suggestion' => 'Old text.',
            'reframe_version' => 'v1',
        ],
    ]);

    expect($belief->reframePrinciple())->toBeNull()
        ->and($belief->reframeFolkRule())->toBeNull();
});

test('positive_reframe_logic is cast to array', function () {
    $belief = Belief::factory()->withReframeLogicV2()->create();
    $belief->refresh();

    expect($belief->positive_reframe_logic)->toBeArray()
        ->toHaveKey('principle')
        ->toHaveKey('folk_rule')
        ->toHaveKey('reframe_version');
});

test('withReframeLogic factory accepts string and wraps in v1', function () {
    $belief = Belief::factory()->withReframeLogic('Legacy plain text.')->create();
    $belief->refresh();

    expect($belief->positive_reframe_logic)->toBeArray()
        ->and($belief->positive_reframe_logic['suggestion'])->toBe('Legacy plain text.')
        ->and($belief->positive_reframe_logic['reframe_version'])->toBe('v1');
});

test('withReframeLogic factory accepts array', function () {
    $belief = Belief::factory()->withReframeLogic([
        'principle' => 'Test principle.',
        'folk_rule' => 'Test folk rule.',
        'reframe_version' => 'v2',
    ])->create();
    $belief->refresh();

    expect($belief->positive_reframe_logic['reframe_version'])->toBe('v2');
});

test('enrichment stores v2 format with principle and folk_rule', function () {
    $industry = Industry::factory()->create();
    $product = Product::factory()->forIndustry($industry)->create();
    $script = Script::factory()->create([
        'industry_id' => $industry->id,
        'product_id' => $product->id,
    ]);
    $belief = Belief::factory()->general()->create([
        'text' => 'Zu teuer',
        'positive_reframe_logic' => null,
    ]);
    $script->beliefs()->attach($belief);

    ReframeLogicAgent::fake([
        [
            'belief_kern' => 'KOSTEN',
            'gegenteil' => 'Werthaltigkeit',
            'naturgesetz_prinzip' => 'Fairness-Prinzip',
            'principle' => 'Faire Gegenleistung schafft langfristige Sicherheit.',
            'folk_rule' => 'Billig kauft man zweimal.',
        ],
    ]);

    Stage01WarmUpAgentV2::fake([
        ['reasoning' => 'Test', 'wirklichkeiten' => [
            ['a' => 'V', 'b' => 'b', 'c' => 'c', 'd' => 'd', 'belief_reference' => 'Zu teuer', 'psychological_layer' => 'environment', 'is_deduced' => false],
            ['a' => 'V', 'b' => 'b', 'c' => 'c', 'd' => 'd', 'belief_reference' => 'Zu teuer', 'psychological_layer' => 'experience', 'is_deduced' => true],
            ['a' => 'V', 'b' => 'b', 'c' => 'c', 'd' => 'd', 'belief_reference' => 'Zu teuer', 'psychological_layer' => 'values', 'is_deduced' => true],
        ]],
    ]);

    $orchestrator = app(ScriptOrchestratorAgent::class);
    $orchestrator->generate($script, 1);

    $belief->refresh();

    expect($belief->positive_reframe_logic)->toBeArray()
        ->and($belief->positive_reframe_logic['principle'])->toBe('Faire Gegenleistung schafft langfristige Sicherheit.')
        ->and($belief->positive_reframe_logic['folk_rule'])->toBe('Billig kauft man zweimal.')
        ->and($belief->positive_reframe_logic['reframe_version'])->toBe('v2');
});

test('enrichment re-enriches v1 beliefs to v2', function () {
    $industry = Industry::factory()->create();
    $product = Product::factory()->forIndustry($industry)->create();
    $script = Script::factory()->create([
        'industry_id' => $industry->id,
        'product_id' => $product->id,
    ]);
    $belief = Belief::factory()->general()->create([
        'text' => 'Zu teuer',
        'positive_reframe_logic' => [
            'suggestion' => 'Old v1 suggestion.',
            'reframe_version' => 'v1',
        ],
    ]);
    $script->beliefs()->attach($belief);

    ReframeLogicAgent::fake([
        [
            'belief_kern' => 'KOSTEN',
            'gegenteil' => 'Werthaltigkeit',
            'naturgesetz_prinzip' => 'Fairness-Prinzip',
            'principle' => 'Upgrade to v2 principle.',
            'folk_rule' => 'Upgrade to v2 folk rule.',
        ],
    ]);

    Stage01WarmUpAgentV2::fake([
        ['reasoning' => 'Test', 'wirklichkeiten' => [
            ['a' => 'V', 'b' => 'b', 'c' => 'c', 'd' => 'd', 'belief_reference' => 'Zu teuer', 'psychological_layer' => 'environment', 'is_deduced' => false],
            ['a' => 'V', 'b' => 'b', 'c' => 'c', 'd' => 'd', 'belief_reference' => 'Zu teuer', 'psychological_layer' => 'experience', 'is_deduced' => true],
            ['a' => 'V', 'b' => 'b', 'c' => 'c', 'd' => 'd', 'belief_reference' => 'Zu teuer', 'psychological_layer' => 'values', 'is_deduced' => true],
        ]],
    ]);

    $orchestrator = app(ScriptOrchestratorAgent::class);
    $orchestrator->generate($script, 1);

    $belief->refresh();

    expect($belief->positive_reframe_logic['reframe_version'])->toBe('v2')
        ->and($belief->positive_reframe_logic['principle'])->toBe('Upgrade to v2 principle.')
        ->and($belief->positive_reframe_logic['folk_rule'])->toBe('Upgrade to v2 folk rule.');
});

test('enrichment skips beliefs already at v2', function () {
    $industry = Industry::factory()->create();
    $product = Product::factory()->forIndustry($industry)->create();
    $script = Script::factory()->create([
        'industry_id' => $industry->id,
        'product_id' => $product->id,
    ]);
    $belief = Belief::factory()->general()->withReframeLogicV2(
        principle: 'Already enriched.',
        folkRule: 'Already enriched folk.',
    )->create(['text' => 'Zu teuer']);
    $script->beliefs()->attach($belief);

    Stage01WarmUpAgentV2::fake([
        ['reasoning' => 'Test', 'wirklichkeiten' => [
            ['a' => 'V', 'b' => 'b', 'c' => 'c', 'd' => 'd', 'belief_reference' => 'Zu teuer', 'psychological_layer' => 'environment', 'is_deduced' => false],
            ['a' => 'V', 'b' => 'b', 'c' => 'c', 'd' => 'd', 'belief_reference' => 'Zu teuer', 'psychological_layer' => 'experience', 'is_deduced' => true],
            ['a' => 'V', 'b' => 'b', 'c' => 'c', 'd' => 'd', 'belief_reference' => 'Zu teuer', 'psychological_layer' => 'values', 'is_deduced' => true],
        ]],
    ]);

    $orchestrator = app(ScriptOrchestratorAgent::class);
    $orchestrator->generate($script, 1);

    $belief->refresh();

    expect($belief->positive_reframe_logic['principle'])->toBe('Already enriched.')
        ->and($belief->positive_reframe_logic['folk_rule'])->toBe('Already enriched folk.');

    ReframeLogicAgent::assertNotPrompted(fn ($prompt) => true);
});
