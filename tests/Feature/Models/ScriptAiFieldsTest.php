<?php

use App\Models\Script;
use App\Models\ScriptStage;

it('stores ai_model on script', function () {
    $script = Script::factory()->create([
        'ai_provider' => 'anthropic',
        'ai_model' => 'claude-sonnet-4-5-20250929',
    ]);
    expect($script->ai_model)->toBe('claude-sonnet-4-5-20250929');
});

it('stores ai tracking data on script stage', function () {
    $stage = ScriptStage::factory()->create([
        'ai_provider' => 'anthropic',
        'ai_model' => 'claude-sonnet-4-5-20250929',
        'prompt_tokens' => 1234,
        'completion_tokens' => 567,
        'total_cost' => 0.012345,
    ]);
    expect($stage->ai_provider)->toBe('anthropic')
        ->and($stage->ai_model)->toBe('claude-sonnet-4-5-20250929')
        ->and($stage->prompt_tokens)->toBe(1234)
        ->and($stage->completion_tokens)->toBe(567)
        ->and((float) $stage->total_cost)->toBe(0.012345);
});
