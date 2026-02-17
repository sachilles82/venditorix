<?php

use App\Enums\ScriptStatus;
use App\Enums\StageStatus;
use App\Jobs\GenerateScriptStage;
use App\Models\Script;
use App\Models\ScriptStage;

beforeEach(function () {
    config(['ai.default' => 'fake']);
});

test('job generates blocks for a script stage', function () {
    $script = Script::factory()->create(['ai_provider' => 'fake']);
    $stage = ScriptStage::factory()->create(['script_id' => $script->id]);

    GenerateScriptStage::dispatchSync($stage);

    $stage->refresh();
    $script->refresh();

    expect($stage->blocks)->toHaveCount(4);
    expect($stage->status)->toBe(StageStatus::Generated);
    expect($stage->generated_text)->not->toBeNull();
    expect($script->status)->toBe(ScriptStatus::Complete);
});

test('job sets error status on failure', function () {
    $script = Script::factory()->create(['ai_provider' => 'nonexistent']);
    $stage = ScriptStage::factory()->create(['script_id' => $script->id]);

    try {
        GenerateScriptStage::dispatchSync($stage);
    } catch (\Throwable) {
        // Expected
    }

    $script->refresh();
    expect($script->status)->toBe(ScriptStatus::Error);
});
