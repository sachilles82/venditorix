<?php

use App\Livewire\Scripts\Show;
use App\Models\Script;
use App\Models\ScriptStage;
use App\Models\StageBlock;
use App\Models\User;
use Livewire\Livewire;

test('cockpit page renders for script owner', function () {
    $user = User::factory()->create();
    $script = Script::factory()->create(['user_id' => $user->id]);

    $this->actingAs($user)
        ->get(route('scripts.show', $script))
        ->assertOk()
        ->assertSee($script->name);
});

test('cockpit shows stage 1 card', function () {
    $user = User::factory()->create();
    $script = Script::factory()->complete()->create(['user_id' => $user->id]);
    ScriptStage::factory()->generated()->create([
        'script_id' => $script->id,
        'stage_number' => 1,
        'name' => 'Aufwärmphase und Vertrauensaufbau',
    ]);

    $this->actingAs($user)
        ->get(route('scripts.show', $script))
        ->assertSee('Aufwärmphase');
});

test('cockpit denies access to other users', function () {
    $user = User::factory()->create();
    $other = User::factory()->create();
    $script = Script::factory()->create(['user_id' => $other->id]);

    $this->actingAs($user)
        ->get(route('scripts.show', $script))
        ->assertForbidden();
});

test('restoreBlock resets a single block to its original content', function () {
    $user = User::factory()->create();
    $script = Script::factory()->complete()->create(['user_id' => $user->id]);
    $stage = ScriptStage::factory()->generated()->create([
        'script_id' => $script->id,
        'stage_number' => 1,
        'name' => 'Aufwärmphase und Vertrauensaufbau',
    ]);
    $block = StageBlock::factory()->userEdited()->create([
        'script_stage_id' => $stage->id,
        'block_type' => 'A',
        'label' => 'Startsequenz',
        'content' => 'Edited content',
        'original_content' => 'Original content',
        'sort_order' => 0,
    ]);

    Livewire::actingAs($user)
        ->test(Show::class, ['script' => $script])
        ->call('restoreBlock', $block->id);

    $block->refresh();
    expect($block->content)->toBe('Original content');
    expect($block->original_content)->toBeNull();
    expect($block->is_user_edited)->toBeFalse();
});

test('restoreBlock does nothing when block has no original content', function () {
    $user = User::factory()->create();
    $script = Script::factory()->complete()->create(['user_id' => $user->id]);
    $stage = ScriptStage::factory()->generated()->create([
        'script_id' => $script->id,
        'stage_number' => 1,
        'name' => 'Aufwärmphase und Vertrauensaufbau',
    ]);
    $block = StageBlock::factory()->create([
        'script_stage_id' => $stage->id,
        'content' => 'Generated content',
        'original_content' => null,
        'sort_order' => 0,
    ]);

    Livewire::actingAs($user)
        ->test(Show::class, ['script' => $script])
        ->call('restoreBlock', $block->id);

    $block->refresh();
    expect($block->content)->toBe('Generated content');
    expect($block->is_user_edited)->toBeFalse();
});

test('old batch editing methods are removed', function () {
    $show = new \ReflectionClass(Show::class);
    expect($show->hasMethod('startEditingExample'))->toBeFalse();
    expect($show->hasMethod('cancelEditingExample'))->toBeFalse();
    expect($show->hasMethod('saveExample'))->toBeFalse();
    expect($show->hasProperty('editingExampleIndex'))->toBeFalse();
    expect($show->hasProperty('editingContents'))->toBeFalse();
});

test('restoreBlock denies access to blocks from other scripts', function () {
    $user = User::factory()->create();
    $script = Script::factory()->complete()->create(['user_id' => $user->id]);
    $otherScript = Script::factory()->complete()->create();
    $otherStage = ScriptStage::factory()->generated()->create([
        'script_id' => $otherScript->id,
        'stage_number' => 1,
    ]);
    $block = StageBlock::factory()->userEdited()->create([
        'script_stage_id' => $otherStage->id,
        'sort_order' => 0,
    ]);

    Livewire::actingAs($user)
        ->test(Show::class, ['script' => $script])
        ->call('restoreBlock', $block->id)
        ->assertForbidden();
});
