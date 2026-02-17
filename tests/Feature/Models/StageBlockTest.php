<?php

use App\Models\ScriptStage;
use App\Models\StageBlock;

test('stage block belongs to a script stage', function () {
    $block = StageBlock::factory()->create();

    expect($block->stage)->toBeInstanceOf(ScriptStage::class);
});

test('stage block casts is_user_edited to boolean', function () {
    $block = StageBlock::factory()->create(['is_user_edited' => true]);

    expect($block->is_user_edited)->toBeTrue();
});

test('script stage has ordered blocks', function () {
    $stage = ScriptStage::factory()->create();
    StageBlock::factory()->create(['script_stage_id' => $stage->id, 'sort_order' => 2, 'block_type' => 'B']);
    StageBlock::factory()->create(['script_stage_id' => $stage->id, 'sort_order' => 0, 'block_type' => 'A']);

    expect($stage->blocks->first()->block_type)->toBe('A');
});
