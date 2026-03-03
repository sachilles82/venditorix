<?php

use App\Ai\Agents\ScriptOrchestratorAgent;
use App\Ai\Agents\Stage01WarmUpAgentV2;
use App\Enums\ScriptStatus;
use App\Enums\StageStatus;
use App\Jobs\GenerateScriptStage;
use App\Models\Script;
use App\Models\ScriptStage;

it('stores ai provider and model on stage after generation', function () {
    $script = Script::factory()->create([
        'ai_provider' => 'deepseek',
        'ai_model' => 'deepseek-chat',
        'status' => ScriptStatus::Generating,
    ]);
    $stage = ScriptStage::factory()->create([
        'script_id' => $script->id,
        'stage_number' => 1,
        'status' => StageStatus::Pending,
    ]);

    Stage01WarmUpAgentV2::fake();

    (new GenerateScriptStage($stage))->handle(app(ScriptOrchestratorAgent::class));

    $stage->refresh();
    expect($stage->ai_provider)->not->toBeNull()
        ->and($stage->ai_model)->not->toBeNull();
});

it('stores token counts on stage after generation', function () {
    $script = Script::factory()->create([
        'ai_provider' => 'deepseek',
        'ai_model' => 'deepseek-chat',
        'status' => ScriptStatus::Generating,
    ]);
    $stage = ScriptStage::factory()->create([
        'script_id' => $script->id,
        'stage_number' => 1,
        'status' => StageStatus::Pending,
    ]);

    Stage01WarmUpAgentV2::fake();

    (new GenerateScriptStage($stage))->handle(app(ScriptOrchestratorAgent::class));

    $stage->refresh();
    expect($stage->prompt_tokens)->toBeInt()
        ->and($stage->completion_tokens)->toBeInt();
});

it('stores total cost on stage after generation', function () {
    $script = Script::factory()->create([
        'ai_provider' => 'deepseek',
        'ai_model' => 'deepseek-chat',
        'status' => ScriptStatus::Generating,
    ]);
    $stage = ScriptStage::factory()->create([
        'script_id' => $script->id,
        'stage_number' => 1,
        'status' => StageStatus::Pending,
    ]);

    Stage01WarmUpAgentV2::fake();

    (new GenerateScriptStage($stage))->handle(app(ScriptOrchestratorAgent::class));

    $stage->refresh();
    expect($stage->total_cost)->not->toBeNull();
});

it('sets error status when all providers fail', function () {
    $script = Script::factory()->create([
        'ai_provider' => 'deepseek',
        'status' => ScriptStatus::Generating,
    ]);
    $stage = ScriptStage::factory()->create([
        'script_id' => $script->id,
        'stage_number' => 99, // Will throw InvalidArgumentException
        'status' => StageStatus::Pending,
    ]);

    try {
        (new GenerateScriptStage($stage))->handle(app(ScriptOrchestratorAgent::class));
    } catch (\Throwable) {
        // Expected
    }

    $stage->refresh();
    $script->refresh();
    expect($stage->status)->toBe(StageStatus::Pending)
        ->and($script->status)->toBe(ScriptStatus::Error);
});
