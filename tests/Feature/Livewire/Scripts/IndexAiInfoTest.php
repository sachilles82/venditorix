<?php

use App\Enums\StageStatus;
use App\Livewire\Scripts\Index;
use App\Models\Script;
use App\Models\ScriptStage;
use App\Models\User;
use Livewire\Livewire;

beforeEach(function () {
    $this->user = User::factory()->create();
    $this->actingAs($this->user);
});

it('displays AI provider, model and total cost on script card', function () {
    $script = Script::factory()->create([
        'user_id' => $this->user->id,
        'ai_provider' => 'deepseek',
        'ai_model' => 'deepseek-chat',
    ]);
    ScriptStage::factory()->create([
        'script_id' => $script->id,
        'stage_number' => 1,
        'status' => StageStatus::Generated,
        'ai_provider' => 'deepseek',
        'ai_model' => 'deepseek-chat',
        'prompt_tokens' => 2000,
        'completion_tokens' => 800,
        'total_cost' => 0.000896,
    ]);

    Livewire::test(Index::class)
        ->assertSee('DeepSeek')
        ->assertSee('DeepSeek Chat')
        ->assertSee('$0,0009');
});

it('does not display cost when stages have zero total cost', function () {
    $script = Script::factory()->create([
        'user_id' => $this->user->id,
        'ai_provider' => 'deepseek',
        'ai_model' => 'deepseek-chat',
    ]);
    ScriptStage::factory()->create([
        'script_id' => $script->id,
        'stage_number' => 1,
        'status' => StageStatus::Generated,
        'total_cost' => 0,
    ]);

    Livewire::test(Index::class)
        ->assertDontSee('Kosten: $');
});
