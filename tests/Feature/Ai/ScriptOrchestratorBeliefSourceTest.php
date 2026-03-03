<?php

use App\Ai\Agents\ScriptOrchestratorAgent;
use App\Ai\Agents\Stage01WarmUpAgentV2;
use App\Models\Belief;
use App\Models\Industry;
use App\Models\Product;
use App\Models\Script;

test('orchestrator attaches belief_source to block meta', function () {
    $industry = Industry::factory()->create(['name' => 'Versicherung']);
    $product = Product::factory()->forIndustry($industry)->create(['name' => 'Lebensversicherung']);
    $script = Script::factory()->create([
        'industry_id' => $industry->id,
        'product_id' => $product->id,
        'belief_source_meta' => [
            'environment' => ['source' => 'user_confirmed', 'belief_id' => 1],
            'experience' => ['source' => 'empathy_suggestion', 'text' => 'Test suggestion'],
            'values' => ['source' => 'deduced'],
        ],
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

    $environmentBlocks = array_filter($result['blocks'], fn ($b) => ($b['psychological_layer'] ?? '') === 'environment');
    $experienceBlocks = array_filter($result['blocks'], fn ($b) => ($b['psychological_layer'] ?? '') === 'experience');
    $valuesBlocks = array_filter($result['blocks'], fn ($b) => ($b['psychological_layer'] ?? '') === 'values');

    foreach ($environmentBlocks as $block) {
        expect($block['meta']['belief_source'])->toBe('user_confirmed');
    }

    foreach ($experienceBlocks as $block) {
        expect($block['meta']['belief_source'])->toBe('empathy_suggestion');
    }

    foreach ($valuesBlocks as $block) {
        expect($block['meta']['belief_source'])->toBe('deduced');
        expect($block['is_deduced'])->toBeTrue();
    }
});

test('orchestrator selection_meta includes belief_source field', function () {
    $industry = Industry::factory()->create(['name' => 'Versicherung']);
    $product = Product::factory()->forIndustry($industry)->create(['name' => 'Lebensversicherung']);
    $script = Script::factory()->create([
        'industry_id' => $industry->id,
        'product_id' => $product->id,
        'belief_source_meta' => [
            'environment' => ['source' => 'user_confirmed', 'belief_id' => 1],
        ],
    ]);
    $belief = Belief::factory()->general()->withReframeLogicV2()->create(['text' => 'Zu teuer']);
    $script->beliefs()->attach($belief);

    Stage01WarmUpAgentV2::fake([
        ['reasoning' => 'Test', 'wirklichkeiten' => [
            ['a' => 'V', 'b' => 'b', 'c' => 'c', 'd' => 'd', 'belief_reference' => 'Zu teuer', 'psychological_layer' => 'environment', 'is_deduced' => false],
            ['a' => 'V', 'b' => 'b', 'c' => 'c', 'd' => 'd', 'belief_reference' => 'Zu teuer', 'psychological_layer' => 'experience', 'is_deduced' => true],
            ['a' => 'V', 'b' => 'b', 'c' => 'c', 'd' => 'd', 'belief_reference' => 'Zu teuer', 'psychological_layer' => 'values', 'is_deduced' => true],
        ]],
    ]);

    $orchestrator = app(ScriptOrchestratorAgent::class);
    $result = $orchestrator->generate($script, 1);

    $envMeta = collect($result['selection_meta'])->firstWhere('layer', 'environment');
    expect($envMeta)->not->toBeNull()
        ->and($envMeta['belief_source'])->toBe('user_confirmed');

    $deducedMeta = collect($result['selection_meta'])->where('belief_source', 'deduced');
    expect($deducedMeta->count())->toBeGreaterThanOrEqual(1);
});

test('orchestrator marks deduced layers when no belief available', function () {
    $industry = Industry::factory()->create(['name' => 'Versicherung']);
    $product = Product::factory()->forIndustry($industry)->create(['name' => 'Lebensversicherung']);
    $script = Script::factory()->create([
        'industry_id' => $industry->id,
        'product_id' => $product->id,
        'belief_source_meta' => null,
    ]);

    $belief = Belief::factory()->general()->environment()->withReframeLogicV2()->create(['text' => 'Zu teuer']);
    $script->beliefs()->attach($belief);

    Stage01WarmUpAgentV2::fake([
        ['reasoning' => 'Test', 'wirklichkeiten' => [
            ['a' => 'V', 'b' => 'b', 'c' => 'c', 'd' => 'd', 'belief_reference' => 'Zu teuer', 'psychological_layer' => 'environment', 'is_deduced' => false],
            ['a' => 'V', 'b' => 'b', 'c' => 'c', 'd' => 'd', 'belief_reference' => 'Zu teuer', 'psychological_layer' => 'experience', 'is_deduced' => true],
            ['a' => 'V', 'b' => 'b', 'c' => 'c', 'd' => 'd', 'belief_reference' => 'Zu teuer', 'psychological_layer' => 'values', 'is_deduced' => true],
        ]],
    ]);

    $orchestrator = app(ScriptOrchestratorAgent::class);
    $result = $orchestrator->generate($script, 1);

    $deducedEntries = collect($result['selection_meta'])->where('belief_source', 'deduced');

    expect($deducedEntries->where('layer', 'experience')->count())->toBe(1)
        ->and($deducedEntries->where('layer', 'values')->count())->toBe(1);
});
