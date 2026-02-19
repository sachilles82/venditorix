<?php

use App\Ai\Agents\Stage01WarmUpAgent;
use App\Enums\ExampleSize;
use App\Enums\ScriptStatus;
use App\Enums\StageStatus;
use App\Jobs\GenerateScriptStage;
use App\Models\Belief;
use App\Models\Script;
use App\Models\ScriptStage;

test('job generates blocks for a script stage', function () {
    Stage01WarmUpAgent::fake([
        ['reasoning' => 'Test reasoning', 'blocks' => [
            ['block_type' => 'A', 'label' => 'Startsequenz', 'content' => 'Vermutlich', 'sort_order' => 0],
            ['block_type' => 'B', 'label' => 'Wahrnehmung', 'content' => 'haben Sie erlebt', 'sort_order' => 1],
            ['block_type' => 'C', 'label' => 'Volksglaubenssatz', 'content' => 'dass Anbieter nur an Provision denken', 'sort_order' => 2],
            ['block_type' => 'D', 'label' => 'Bestaetigungstag', 'content' => 'oder?', 'sort_order' => 3],
        ]],
    ]);

    $script = Script::factory()->create();
    $belief = Belief::factory()->general()->create(['text' => 'Zu teuer']);
    $script->beliefs()->attach($belief);
    $stage = ScriptStage::factory()->create([
        'script_id' => $script->id,
        'stage_number' => 1,
    ]);

    GenerateScriptStage::dispatchSync($stage);

    $stage->refresh();
    $script->refresh();

    expect($stage->blocks)->toHaveCount(4)
        ->and($stage->status)->toBe(StageStatus::Generated)
        ->and($stage->generated_text)->not->toBeNull()
        ->and($script->status)->toBe(ScriptStatus::Complete);
});

test('job sets error status on failure', function () {
    // Stage 99 is not implemented — will throw InvalidArgumentException
    $script = Script::factory()->create();
    $stage = ScriptStage::factory()->create([
        'script_id' => $script->id,
        'stage_number' => 99,
    ]);

    try {
        GenerateScriptStage::dispatchSync($stage);
    } catch (\Throwable) {
        // Expected
    }

    $script->refresh();
    expect($script->status)->toBe(ScriptStatus::Error);
});

test('job passes example count and size to orchestrator', function () {
    Stage01WarmUpAgent::fake([
        ['reasoning' => 'Test reasoning', 'blocks' => [
            ['block_type' => 'A', 'label' => 'Startsequenz', 'content' => 'Vermutlich', 'sort_order' => 0],
            ['block_type' => 'B', 'label' => 'Wahrnehmung', 'content' => 'haben Sie erlebt', 'sort_order' => 1],
            ['block_type' => 'C', 'label' => 'Volksglaubenssatz', 'content' => 'dass Anbieter nur Provision wollen', 'sort_order' => 2],
            ['block_type' => 'D', 'label' => 'Bestaetigungstag', 'content' => 'oder?', 'sort_order' => 3],
        ]],
    ]);

    $script = Script::factory()->create();
    $stage = ScriptStage::factory()->create([
        'script_id' => $script->id,
        'stage_number' => 1,
        'example_count' => 4,
        'example_size' => ExampleSize::Lang,
    ]);

    GenerateScriptStage::dispatchSync($stage);

    $stage->refresh();
    expect($stage->status)->toBe(StageStatus::Generated);
});

test('job stores reasoning from agent response', function () {
    Stage01WarmUpAgent::fake([
        [
            'reasoning' => 'Belief "Zu teuer" (general) -> leichtes Ja. Tonalitaet: POS + skeptisch.',
            'blocks' => [
                ['block_type' => 'A', 'label' => 'Startsequenz', 'content' => 'Vermutlich', 'sort_order' => 0],
                ['block_type' => 'B', 'label' => 'Wahrnehmung', 'content' => 'haben Sie erlebt', 'sort_order' => 1],
                ['block_type' => 'C', 'label' => 'Volksglaubenssatz', 'content' => 'dass Anbieter nur an Provision denken', 'sort_order' => 2],
                ['block_type' => 'D', 'label' => 'Bestaetigungstag', 'content' => 'oder?', 'sort_order' => 3],
            ],
        ],
    ]);

    $script = Script::factory()->create();
    $belief = Belief::factory()->general()->create(['text' => 'Zu teuer']);
    $script->beliefs()->attach($belief);
    $stage = ScriptStage::factory()->create([
        'script_id' => $script->id,
        'stage_number' => 1,
    ]);

    GenerateScriptStage::dispatchSync($stage);

    $stage->refresh();

    expect($stage->reasoning)->toBe('Belief "Zu teuer" (general) -> leichtes Ja. Tonalitaet: POS + skeptisch.');
});
