<?php

use App\Ai\Agents\ReframeLogicAgent;
use App\Ai\Agents\ScriptOrchestratorAgent;
use App\Ai\Agents\Stage01WarmUpAgentV2;
use App\Enums\CustomerNeed;
use App\Models\Belief;
use App\Models\Industry;
use App\Models\Product;
use App\Models\Script;

test('orchestrator resolves Stage01WarmUpAgentV2 for stage 1', function () {
    $script = Script::factory()->create();
    $orchestrator = app(ScriptOrchestratorAgent::class);

    $agent = $orchestrator->resolveAgent($script, 1);

    expect($agent)->toBeInstanceOf(Stage01WarmUpAgentV2::class)
        ->and($agent->script->id)->toBe($script->id);
});

test('orchestrator throws for unimplemented stage numbers', function () {
    $script = Script::factory()->create();
    $orchestrator = app(ScriptOrchestratorAgent::class);

    $orchestrator->resolveAgent($script, 2);
})->throws(InvalidArgumentException::class, 'Stage 2 agent not implemented');

test('orchestrator generate returns blocks array', function () {
    $industry = Industry::factory()->create(['name' => 'Versicherung']);
    $product = Product::factory()->forIndustry($industry)->create(['name' => 'Lebensversicherung']);
    $script = Script::factory()->create([
        'industry_id' => $industry->id,
        'product_id' => $product->id,
    ]);
    $belief = Belief::factory()->general()->withReframeLogicV2()->create(['text' => 'Zu teuer']);
    $script->beliefs()->attach($belief);

    Stage01WarmUpAgentV2::fake([
        ['reasoning' => 'Test reasoning', 'wirklichkeiten' => [
            ['a' => 'Vermutlich', 'b' => 'haben Sie erlebt', 'c' => 'dass Versicherungen zu teuer sind', 'd' => 'oder?', 'belief_reference' => 'Zu teuer', 'psychological_layer' => 'environment', 'is_deduced' => false],
            ['a' => 'Eventuell', 'b' => 'kennen Sie das Gefuehl', 'c' => 'dass echte Beratung zaehlt', 'd' => 'nicht wahr?', 'belief_reference' => 'Zu teuer', 'psychological_layer' => 'experience', 'is_deduced' => true],
            ['a' => 'Vielleicht', 'b' => 'legen Sie Wert darauf', 'c' => 'dass Vertrauen entsteht', 'd' => 'oder?', 'belief_reference' => 'Zu teuer', 'psychological_layer' => 'values', 'is_deduced' => true],
        ]],
    ]);

    $orchestrator = app(ScriptOrchestratorAgent::class);
    $result = $orchestrator->generate($script, 1);

    expect($result['blocks'])->toBeArray()
        ->toHaveCount(12)
        ->and($result['blocks'][0]['block_type'])->toBe('A')
        ->and($result['blocks'][3]['block_type'])->toBe('D');

    Stage01WarmUpAgentV2::assertPrompted('Generiere die Bausteine fuer Stufe 1 basierend auf dem Kontext im System-Prompt.');
});

test('orchestrator generate returns reasoning and blocks', function () {
    $industry = Industry::factory()->create(['name' => 'Versicherung']);
    $product = Product::factory()->forIndustry($industry)->create(['name' => 'Lebensversicherung']);
    $script = Script::factory()->create([
        'industry_id' => $industry->id,
        'product_id' => $product->id,
    ]);
    $belief = Belief::factory()->general()->withReframeLogicV2()->create(['text' => 'Zu teuer']);
    $script->beliefs()->attach($belief);

    Stage01WarmUpAgentV2::fake([
        ['reasoning' => 'Test reasoning plan', 'wirklichkeiten' => [
            ['a' => 'Vermutlich', 'b' => 'haben Sie erlebt', 'c' => 'dass Versicherungen zu teuer sind', 'd' => 'oder?', 'belief_reference' => 'Zu teuer', 'psychological_layer' => 'environment', 'is_deduced' => false],
            ['a' => 'Eventuell', 'b' => 'kennen Sie das Gefuehl', 'c' => 'dass echte Beratung zaehlt', 'd' => 'nicht wahr?', 'belief_reference' => 'Zu teuer', 'psychological_layer' => 'experience', 'is_deduced' => true],
            ['a' => 'Vielleicht', 'b' => 'legen Sie Wert darauf', 'c' => 'dass Vertrauen entsteht', 'd' => 'oder?', 'belief_reference' => 'Zu teuer', 'psychological_layer' => 'values', 'is_deduced' => true],
        ]],
    ]);

    $orchestrator = app(ScriptOrchestratorAgent::class);
    $result = $orchestrator->generate($script, 1);

    expect($result)->toHaveKeys(['reasoning', 'blocks', 'usage', 'meta'])
        ->and($result['reasoning'])->toBeNull()
        ->and($result['blocks'])->toHaveCount(12);
});

test('orchestrator generate accepts correction feedback and includes it in prompt', function () {
    $industry = Industry::factory()->create(['name' => 'Versicherung']);
    $product = Product::factory()->forIndustry($industry)->create(['name' => 'Lebensversicherung']);
    $script = Script::factory()->create([
        'industry_id' => $industry->id,
        'product_id' => $product->id,
    ]);
    $belief = Belief::factory()->general()->create(['text' => 'Zu teuer']);
    $script->beliefs()->attach($belief);

    Stage01WarmUpAgentV2::fake([
        ['reasoning' => 'Corrected reasoning', 'wirklichkeiten' => [
            ['a' => 'Vermutlich', 'b' => 'haben Sie erlebt', 'c' => 'dass Transparenz zaehlt', 'd' => 'oder?', 'belief_reference' => 'Zu teuer', 'psychological_layer' => 'environment', 'is_deduced' => false],
            ['a' => 'Eventuell', 'b' => 'kennen Sie das Gefuehl', 'c' => 'dass echte Beratung zaehlt', 'd' => 'nicht wahr?', 'belief_reference' => 'Zu teuer', 'psychological_layer' => 'experience', 'is_deduced' => true],
            ['a' => 'Vielleicht', 'b' => 'legen Sie Wert darauf', 'c' => 'dass Vertrauen entsteht', 'd' => 'oder?', 'belief_reference' => 'Zu teuer', 'psychological_layer' => 'values', 'is_deduced' => true],
        ]],
    ]);

    $orchestrator = app(ScriptOrchestratorAgent::class);
    $result = $orchestrator->generate($script, 1, 3, 'Korrektur: Pitch-Verbot verletzt.');

    expect($result['blocks'])->toBeArray()->toHaveCount(12);

    Stage01WarmUpAgentV2::assertPrompted(fn ($prompt) => $prompt->contains('Korrektur: Pitch-Verbot verletzt.'));
});

test('orchestrator passes customer need to reframe logic agent', function () {
    $industry = Industry::factory()->create(['name' => 'Versicherung']);
    $product = Product::factory()->forIndustry($industry)->create(['name' => 'Lebensversicherung']);
    $script = Script::factory()->create([
        'industry_id' => $industry->id,
        'product_id' => $product->id,
        'customer_need' => CustomerNeed::Sicherheit,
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
            'naturgesetz_prinzip' => 'Sicherheitsprinzip',
            'principle' => 'Langfristige Sicherheit entsteht durch faire Gegenleistung.',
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

    ReframeLogicAgent::assertPrompted(fn ($prompt) => $prompt->contains('Reframe-Logik'));
});
