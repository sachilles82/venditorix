<?php

use App\Enums\ExampleSize;
use App\Enums\StageStatus;
use App\Models\Script;
use App\Models\ScriptStage;

test('script stage belongs to a script', function () {
    $stage = ScriptStage::factory()->create();

    expect($stage->script)->toBeInstanceOf(Script::class);
});

test('script stage casts status to enum', function () {
    $stage = ScriptStage::factory()->create();

    expect($stage->status)->toBeInstanceOf(StageStatus::class);
});

test('script has ordered stages', function () {
    $script = Script::factory()->create();
    ScriptStage::factory()->create(['script_id' => $script->id, 'stage_number' => 3]);
    ScriptStage::factory()->create(['script_id' => $script->id, 'stage_number' => 1]);

    expect($script->stages->first()->stage_number)->toBe(1);
});

test('script stage has default example count of 3', function () {
    $stage = ScriptStage::factory()->create();

    expect($stage->example_count)->toBe(3);
});

test('script stage has default example size of mittel', function () {
    $stage = ScriptStage::factory()->create();

    expect($stage->example_size)->toBe(ExampleSize::Mittel);
});

test('script stage casts example_size to enum', function () {
    $stage = ScriptStage::factory()->create(['example_size' => 'lang']);

    expect($stage->example_size)->toBe(ExampleSize::Lang);
});
