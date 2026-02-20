<?php

use App\Enums\StageStatus;
use App\Livewire\Scripts\Show;
use App\Models\Script;
use App\Models\ScriptStage;
use App\Models\StageBlock;
use App\Models\User;
use Livewire\Livewire;

it('displays generation metadata in stage flyout', function () {
    $user = User::factory()->create();
    $this->actingAs($user);

    $script = Script::factory()->create(['user_id' => $user->id]);
    $stage = ScriptStage::factory()->create([
        'script_id' => $script->id,
        'stage_number' => 1,
        'status' => StageStatus::Generated,
        'ai_provider' => 'anthropic',
        'ai_model' => 'claude-sonnet-4-5-20250929',
        'prompt_tokens' => 1234,
        'completion_tokens' => 567,
        'total_cost' => 0.012345,
    ]);
    StageBlock::factory()->create(['script_stage_id' => $stage->id]);

    Livewire::test(Show::class, ['script' => $script])
        ->call('openStage', $stage->id)
        ->assertSee('Claude Sonnet 4.5')
        ->assertSee('Anthropic')
        ->assertSee('1.234')
        ->assertSee('567');
});

it('does not show metadata when ai_provider is null', function () {
    $user = User::factory()->create();
    $this->actingAs($user);

    $script = Script::factory()->create(['user_id' => $user->id]);
    $stage = ScriptStage::factory()->create([
        'script_id' => $script->id,
        'stage_number' => 1,
        'status' => StageStatus::Generated,
        'ai_provider' => null,
    ]);
    StageBlock::factory()->create(['script_stage_id' => $stage->id]);

    Livewire::test(Show::class, ['script' => $script])
        ->call('openStage', $stage->id)
        ->assertDontSee('Tokens');
});
