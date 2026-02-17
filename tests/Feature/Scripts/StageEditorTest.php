<?php

use App\Jobs\GenerateScriptStage;
use App\Models\Script;
use App\Models\ScriptStage;
use App\Models\StageBlock;
use App\Models\User;
use Illuminate\Support\Facades\Queue;
use Livewire\Livewire;

beforeEach(function () {
    Queue::fake();
    $this->user = User::factory()->create();
    $this->script = Script::factory()->complete()->create(['user_id' => $this->user->id]);
    $this->stage = ScriptStage::factory()->generated()->create(['script_id' => $this->script->id]);
    StageBlock::factory()->create([
        'script_stage_id' => $this->stage->id,
        'block_type' => 'A',
        'label' => 'Startsequenz',
        'content' => 'Vermutlich',
        'sort_order' => 0,
    ]);
    StageBlock::factory()->create([
        'script_stage_id' => $this->stage->id,
        'block_type' => 'B',
        'label' => 'Wahrnehmung',
        'content' => 'haben Sie erlebt',
        'sort_order' => 1,
    ]);
    $this->actingAs($this->user);
});

test('stage editor page renders', function () {
    $this->get(route('scripts.stages.edit', [$this->script, $this->stage]))
        ->assertOk()
        ->assertSee('Startsequenz');
});

test('user can update a block', function () {
    $block = $this->stage->blocks->first();

    Livewire::test(\App\Livewire\Scripts\StageEditor::class, [
        'script' => $this->script,
        'stage' => $this->stage,
    ])
        ->call('saveBlock', $block->id, 'Wahrscheinlich')
        ->assertHasNoErrors();

    $block->refresh();
    expect($block->content)->toBe('Wahrscheinlich');
    expect($block->is_user_edited)->toBeTrue();
});

test('user can regenerate entire stage', function () {
    Livewire::test(\App\Livewire\Scripts\StageEditor::class, [
        'script' => $this->script,
        'stage' => $this->stage,
    ])
        ->call('regenerateStage');

    Queue::assertPushed(GenerateScriptStage::class);
});

test('stage editor denies access to other users', function () {
    $other = User::factory()->create();

    $this->actingAs($other)
        ->get(route('scripts.stages.edit', [$this->script, $this->stage]))
        ->assertForbidden();
});
