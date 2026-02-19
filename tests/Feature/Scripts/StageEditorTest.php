<?php

use App\Ai\Agents\Stage01WarmUpAgent;
use App\Enums\ExampleSize;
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

test('example groups are computed correctly', function () {
    // Add blocks C and D to complete example 1, plus a full example 2
    StageBlock::factory()->create([
        'script_stage_id' => $this->stage->id,
        'block_type' => 'C',
        'label' => 'Volksglaubenssatz',
        'content' => 'dass es schwer ist',
        'sort_order' => 2,
    ]);
    StageBlock::factory()->create([
        'script_stage_id' => $this->stage->id,
        'block_type' => 'D',
        'label' => 'Bestaetigungstag',
        'content' => 'oder?',
        'sort_order' => 3,
    ]);
    StageBlock::factory()->create([
        'script_stage_id' => $this->stage->id,
        'block_type' => 'A',
        'label' => 'Startsequenz',
        'content' => 'Möglicherweise',
        'sort_order' => 4,
    ]);
    StageBlock::factory()->create([
        'script_stage_id' => $this->stage->id,
        'block_type' => 'B',
        'label' => 'Wahrnehmung',
        'content' => 'kennen Sie das',
        'sort_order' => 5,
    ]);
    StageBlock::factory()->create([
        'script_stage_id' => $this->stage->id,
        'block_type' => 'C',
        'label' => 'Volksglaubenssatz',
        'content' => 'dass man aufpassen muss',
        'sort_order' => 6,
    ]);
    StageBlock::factory()->create([
        'script_stage_id' => $this->stage->id,
        'block_type' => 'D',
        'label' => 'Bestaetigungstag',
        'content' => 'richtig?',
        'sort_order' => 7,
    ]);

    $component = Livewire::test(Show::class, ['script' => $this->script])
        ->call('openStage', $this->stage->id);

    $groups = $component->instance()->exampleGroups;

    expect($groups)->toHaveCount(2)
        ->and($groups[0]['number'])->toBe(1)
        ->and($groups[0]['blocks'])->toHaveCount(4)
        ->and($groups[0]['preview'])->toBe('Vermutlich haben Sie erlebt dass es schwer ist oder?')
        ->and($groups[1]['number'])->toBe(2)
        ->and($groups[1]['blocks'])->toHaveCount(4)
        ->and($groups[1]['preview'])->toBe('Möglicherweise kennen Sie das dass man aufpassen muss richtig?');
});

test('user can edit and save individual blocks inline', function () {
    $blockA = $this->stage->blocks()->where('block_type', 'A')->first();
    $blockB = $this->stage->blocks()->where('block_type', 'B')->first();

    Livewire::test(Show::class, ['script' => $this->script])
        ->call('openStage', $this->stage->id)
        ->call('saveBlock', $blockA->id, 'Wahrscheinlich')
        ->call('saveBlock', $blockB->id, 'ist Ihnen aufgefallen')
        ->assertHasNoErrors();

    $blockA->refresh();
    $blockB->refresh();

    expect($blockA->content)->toBe('Wahrscheinlich')
        ->and($blockA->is_user_edited)->toBeTrue()
        ->and($blockA->original_content)->toBe('Vermutlich')
        ->and($blockB->content)->toBe('ist Ihnen aufgefallen')
        ->and($blockB->is_user_edited)->toBeTrue()
        ->and($blockB->original_content)->toBe('haben Sie erlebt');
});

test('user can reset an example to original', function () {
    $blockA = $this->stage->blocks()->where('block_type', 'A')->first();

    // First edit the block inline
    Livewire::test(Show::class, ['script' => $this->script])
        ->call('openStage', $this->stage->id)
        ->call('saveBlock', $blockA->id, 'Geaendert');

    $blockA->refresh();
    expect($blockA->content)->toBe('Geaendert')
        ->and($blockA->original_content)->toBe('Vermutlich');

    // Now reset
    Livewire::test(Show::class, ['script' => $this->script])
        ->call('openStage', $this->stage->id)
        ->call('resetExample', 0);

    $blockA->refresh();
    expect($blockA->content)->toBe('Vermutlich')
        ->and($blockA->original_content)->toBeNull()
        ->and($blockA->is_user_edited)->toBeFalse();
});

test('user can reorder examples via drag and drop', function () {
    // Create full example 1 (sort_order 0-3) and example 2 (sort_order 4-7)
    StageBlock::factory()->create([
        'script_stage_id' => $this->stage->id,
        'block_type' => 'C',
        'label' => 'Volksglaubenssatz',
        'content' => 'C1',
        'sort_order' => 2,
    ]);
    StageBlock::factory()->create([
        'script_stage_id' => $this->stage->id,
        'block_type' => 'D',
        'label' => 'Bestaetigungstag',
        'content' => 'D1',
        'sort_order' => 3,
    ]);
    $example2A = StageBlock::factory()->create([
        'script_stage_id' => $this->stage->id,
        'block_type' => 'A',
        'label' => 'Startsequenz',
        'content' => 'A2',
        'sort_order' => 4,
    ]);
    StageBlock::factory()->create([
        'script_stage_id' => $this->stage->id,
        'block_type' => 'B',
        'label' => 'Wahrnehmung',
        'content' => 'B2',
        'sort_order' => 5,
    ]);
    StageBlock::factory()->create([
        'script_stage_id' => $this->stage->id,
        'block_type' => 'C',
        'label' => 'Volksglaubenssatz',
        'content' => 'C2',
        'sort_order' => 6,
    ]);
    StageBlock::factory()->create([
        'script_stage_id' => $this->stage->id,
        'block_type' => 'D',
        'label' => 'Bestaetigungstag',
        'content' => 'D2',
        'sort_order' => 7,
    ]);

    // Drag example 2 (firstBlockId = $example2A->id) to position 0
    Livewire::test(Show::class, ['script' => $this->script])
        ->call('openStage', $this->stage->id)
        ->call('handleExampleSort', $example2A->id, 0);

    // Example 2 blocks should now have sort_orders 0-3
    $example2A->refresh();
    expect($example2A->sort_order)->toBe(0);

    // Original example 1 block A should now be at sort_order 4
    $originalBlockA = $this->stage->blocks()->where('content', 'Vermutlich')->first();
    expect($originalBlockA->sort_order)->toBe(4);
});

test('regenerate example calls AI agent', function () {
    Stage01WarmUpAgent::fake([
        ['blocks' => [
            ['block_type' => 'A', 'label' => 'Startsequenz', 'content' => 'Neuer A-Text'],
            ['block_type' => 'B', 'label' => 'Wahrnehmung', 'content' => 'Neuer B-Text'],
        ]],
    ]);

    Livewire::test(Show::class, ['script' => $this->script])
        ->call('openStage', $this->stage->id)
        ->call('regenerateExample', 0)
        ->assertHasNoErrors();

    $blocks = $this->stage->blocks()->orderBy('sort_order')->get();
    expect($blocks[0]->content)->toBe('Neuer A-Text')
        ->and($blocks[0]->is_user_edited)->toBeFalse()
        ->and($blocks[1]->content)->toBe('Neuer B-Text')
        ->and($blocks[1]->is_user_edited)->toBeFalse();
});

test('regenerate stage with size option updates stage and dispatches job', function () {
    Livewire::test(Show::class, ['script' => $this->script])
        ->call('openStage', $this->stage->id)
        ->call('regenerateStage', 'lang');

    Queue::assertPushed(GenerateScriptStage::class);

    $this->stage->refresh();
    expect($this->stage->example_size)->toBe(ExampleSize::Lang);
});

test('regenerate example with size option updates stage size', function () {
    Stage01WarmUpAgent::fake([
        ['blocks' => [
            ['block_type' => 'A', 'label' => 'Startsequenz', 'content' => 'Neuer A-Text'],
            ['block_type' => 'B', 'label' => 'Wahrnehmung', 'content' => 'Neuer B-Text'],
        ]],
    ]);

    Livewire::test(Show::class, ['script' => $this->script])
        ->call('openStage', $this->stage->id)
        ->call('regenerateExample', 0, 'kurz')
        ->assertHasNoErrors();

    $this->stage->refresh();
    expect($this->stage->example_size)->toBe(ExampleSize::Kurz);
});
