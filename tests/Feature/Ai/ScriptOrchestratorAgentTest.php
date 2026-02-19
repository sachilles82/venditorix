<?php

use App\Ai\Agents\ScriptOrchestratorAgent;
use App\Ai\Agents\Stage01WarmUpAgent;
use App\Models\Industry;
use App\Models\Product;
use App\Models\Script;

test('orchestrator resolves Stage01WarmUpAgent for stage 1', function () {
    $script = Script::factory()->create();
    $orchestrator = new ScriptOrchestratorAgent;

    $agent = $orchestrator->resolveAgent($script, 1);

    expect($agent)->toBeInstanceOf(Stage01WarmUpAgent::class)
        ->and($agent->script->id)->toBe($script->id);
});

test('orchestrator throws for unimplemented stage numbers', function () {
    $script = Script::factory()->create();
    $orchestrator = new ScriptOrchestratorAgent;

    $orchestrator->resolveAgent($script, 2);
})->throws(InvalidArgumentException::class, 'Stage 2 agent not implemented');

test('orchestrator generate returns blocks array', function () {
    $industry = Industry::factory()->create(['name' => 'Versicherung']);
    $product = Product::factory()->create(['name' => 'Lebensversicherung', 'industry_id' => $industry->id]);
    $script = Script::factory()->create([
        'industry_id' => $industry->id,
        'product_id' => $product->id,
        'customer_concerns' => ['Zu teuer'],
    ]);

    Stage01WarmUpAgent::fake([
        ['blocks' => [
            ['block_type' => 'A', 'label' => 'Startsequenz', 'content' => 'Vermutlich', 'sort_order' => 0],
            ['block_type' => 'B', 'label' => 'Wahrnehmung', 'content' => 'haben Sie erlebt', 'sort_order' => 1],
            ['block_type' => 'C', 'label' => 'Volksglaubenssatz', 'content' => 'dass Versicherungen zu teuer sind', 'sort_order' => 2],
            ['block_type' => 'D', 'label' => 'Bestaetigungstag', 'content' => 'oder?', 'sort_order' => 3],
        ]],
    ]);

    $orchestrator = new ScriptOrchestratorAgent;
    $blocks = $orchestrator->generate($script, 1);

    expect($blocks)->toBeArray()
        ->toHaveCount(4)
        ->and($blocks[0]['block_type'])->toBe('A')
        ->and($blocks[3]['block_type'])->toBe('D');

    Stage01WarmUpAgent::assertPrompted('Generiere die Bausteine fuer Stufe 1 basierend auf dem Kontext im System-Prompt.');
});
