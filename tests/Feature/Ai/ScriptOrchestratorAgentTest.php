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
        ['reasoning' => 'Test reasoning', 'blocks' => [
            ['block_type' => 'A', 'label' => 'Startsequenz', 'content' => 'Vermutlich', 'sort_order' => 0],
            ['block_type' => 'B', 'label' => 'Wahrnehmung', 'content' => 'haben Sie erlebt', 'sort_order' => 1],
            ['block_type' => 'C', 'label' => 'Volksglaubenssatz', 'content' => 'dass Versicherungen zu teuer sind', 'sort_order' => 2],
            ['block_type' => 'D', 'label' => 'Bestaetigungstag', 'content' => 'oder?', 'sort_order' => 3],
        ]],
    ]);

    $orchestrator = app(ScriptOrchestratorAgent::class);
    $result = $orchestrator->generate($script, 1);

    expect($result['blocks'])->toBeArray()
        ->toHaveCount(4)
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
        [
            'reasoning' => 'Test reasoning plan',
            'blocks' => [
                ['block_type' => 'A', 'label' => 'Startsequenz', 'content' => 'Vermutlich', 'sort_order' => 0],
                ['block_type' => 'B', 'label' => 'Wahrnehmung', 'content' => 'haben Sie erlebt', 'sort_order' => 1],
                ['block_type' => 'C', 'label' => 'Volksglaubenssatz', 'content' => 'dass Versicherungen zu teuer sind', 'sort_order' => 2],
                ['block_type' => 'D', 'label' => 'Bestaetigungstag', 'content' => 'oder?', 'sort_order' => 3],
            ],
        ],
    ]);

    $orchestrator = app(ScriptOrchestratorAgent::class);
    $result = $orchestrator->generate($script, 1);

    expect($result)->toHaveKeys(['reasoning', 'blocks', 'usage', 'meta'])
        ->and($result['reasoning'])->toBe('Test reasoning plan')
        ->and($result['blocks'])->toHaveCount(4);
});
