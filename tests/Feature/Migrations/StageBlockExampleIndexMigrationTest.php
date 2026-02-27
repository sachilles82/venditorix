<?php

use App\Models\StageBlock;
use Illuminate\Support\Facades\Schema;

it('has example_index column on stage_blocks', function () {
    expect(Schema::hasColumn('stage_blocks', 'example_index'))->toBeTrue();
});

it('can create block with example_index', function () {
    $block = StageBlock::factory()->create(['example_index' => 0]);
    expect($block->example_index)->toBe(0);
});
