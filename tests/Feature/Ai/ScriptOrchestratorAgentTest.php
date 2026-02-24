<?php

use App\Ai\Agents\ScriptOrchestratorAgent;
use App\Ai\Agents\Stage01WarmUpAgent;
use App\Models\Belief;
use App\Models\Industry;
use App\Models\Product;
use App\Models\Script;

test('orchestrator resolves Stage01WarmUpAgent for stage 1', function () {
    $script = Script::factory()->create();
    $orchestrator = app(ScriptOrchestratorAgent::class);

    $agent = $orchestrator->resolveAgent($script, 1);

    expect($agent)->toBeInstanceOf(Stage01WarmUpAgent::class)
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
    $belief = Belief::factory()->general()->create(['text' => 'Zu teuer']);
    $script->beliefs()->attach($belief);

    Stage01WarmUpAgent::fake([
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

    Stage01WarmUpAgent::assertPrompted('Generiere die Bausteine fuer Stufe 1 basierend auf dem Kontext im System-Prompt.');
});

test('orchestrator generate returns reasoning and blocks', function () {
    $industry = Industry::factory()->create(['name' => 'Versicherung']);
    $product = Product::factory()->forIndustry($industry)->create(['name' => 'Lebensversicherung']);
    $script = Script::factory()->create([
        'industry_id' => $industry->id,
        'product_id' => $product->id,
    ]);
    $belief = Belief::factory()->general()->create(['text' => 'Zu teuer']);
    $script->beliefs()->attach($belief);

    Stage01WarmUpAgent::fake([
        ['reasoning' => 'Test reasoning plan', 'wirklichkeiten' => [
            ['a' => 'Vermutlich', 'b' => 'haben Sie erlebt', 'c' => 'dass Versicherungen zu teuer sind', 'd' => 'oder?', 'belief_reference' => 'Zu teuer', 'psychological_layer' => 'environment', 'is_deduced' => false],
            ['a' => 'Eventuell', 'b' => 'kennen Sie das Gefuehl', 'c' => 'dass echte Beratung zaehlt', 'd' => 'nicht wahr?', 'belief_reference' => 'Zu teuer', 'psychological_layer' => 'experience', 'is_deduced' => true],
            ['a' => 'Vielleicht', 'b' => 'legen Sie Wert darauf', 'c' => 'dass Vertrauen entsteht', 'd' => 'oder?', 'belief_reference' => 'Zu teuer', 'psychological_layer' => 'values', 'is_deduced' => true],
        ]],
    ]);

    $orchestrator = app(ScriptOrchestratorAgent::class);
    $result = $orchestrator->generate($script, 1);

    expect($result)->toHaveKeys(['reasoning', 'blocks', 'usage', 'meta'])
        ->and($result['reasoning'])->toBe('Test reasoning plan')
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

    Stage01WarmUpAgent::fake([
        ['reasoning' => 'Corrected reasoning', 'wirklichkeiten' => [
            ['a' => 'Vermutlich', 'b' => 'haben Sie erlebt', 'c' => 'dass Transparenz zaehlt', 'd' => 'oder?', 'belief_reference' => 'Zu teuer', 'psychological_layer' => 'environment', 'is_deduced' => false],
            ['a' => 'Eventuell', 'b' => 'kennen Sie das Gefuehl', 'c' => 'dass echte Beratung zaehlt', 'd' => 'nicht wahr?', 'belief_reference' => 'Zu teuer', 'psychological_layer' => 'experience', 'is_deduced' => true],
            ['a' => 'Vielleicht', 'b' => 'legen Sie Wert darauf', 'c' => 'dass Vertrauen entsteht', 'd' => 'oder?', 'belief_reference' => 'Zu teuer', 'psychological_layer' => 'values', 'is_deduced' => true],
        ]],
    ]);

    $orchestrator = app(ScriptOrchestratorAgent::class);
    $result = $orchestrator->generate($script, 1, 3, 'Korrektur: Pitch-Verbot verletzt.');

    expect($result['blocks'])->toBeArray()->toHaveCount(12);

    Stage01WarmUpAgent::assertPrompted(fn ($prompt) => $prompt->contains('Korrektur: Pitch-Verbot verletzt.'));
});
