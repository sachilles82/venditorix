<?php

use App\Jobs\GenerateScriptStage;
use App\Livewire\Scripts\Show;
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

test('stage flyout opens and shows blocks', function () {
    Livewire::test(Show::class, ['script' => $this->script])
        ->call('openStage', $this->stage->id)
        ->assertSet('selectedStageId', $this->stage->id)
        ->assertSee('Startsequenz')
        ->assertSee('Vermutlich');
});

test('user can update a block via flyout', function () {
    $block = $this->stage->blocks->first();

    Livewire::test(Show::class, ['script' => $this->script])
        ->call('openStage', $this->stage->id)
        ->call('saveBlock', $block->id, 'Wahrscheinlich')
        ->assertHasNoErrors();

    $block->refresh();
    expect($block->content)->toBe('Wahrscheinlich');
    expect($block->is_user_edited)->toBeTrue();
});

test('user can regenerate entire stage via flyout', function () {
    Livewire::test(Show::class, ['script' => $this->script])
        ->call('openStage', $this->stage->id)
        ->call('regenerateStage');

    Queue::assertPushed(GenerateScriptStage::class);
});

test('cockpit denies opening stage from another script', function () {
    $otherScript = Script::factory()->create();
    $otherStage = ScriptStage::factory()->create(['script_id' => $otherScript->id]);

    Livewire::test(Show::class, ['script' => $this->script])
        ->call('openStage', $otherStage->id)
        ->assertNotFound();
});
