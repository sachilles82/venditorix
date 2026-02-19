<?php

use App\Enums\SpeechType;
use App\Models\StageLibraryExample;

test('library example has required attributes', function () {
    $example = StageLibraryExample::factory()->create([
        'stage_number' => 1,
        'speech_type' => SpeechType::VerkaufsleitfadenPos->value,
        'example_number' => 1,
        'block_a' => 'Vermutlich',
        'block_b' => 'haben Sie sich an uns gewandt, weil Sie auf der Suche nach',
        'block_c' => 'einem wirklich guten Angebot sind',
        'block_d' => 'oder?',
        'full_text' => 'Vermutlich haben Sie sich an uns gewandt, weil Sie auf der Suche nach einem wirklich guten Angebot sind, oder?',
        'category' => 'Anbietersuche',
    ]);

    expect($example->stage_number)->toBe(1)
        ->and($example->speech_type)->toBe(SpeechType::VerkaufsleitfadenPos->value)
        ->and($example->block_a)->toBe('Vermutlich')
        ->and($example->block_d)->toBe('oder?')
        ->and($example->full_text)->toContain('Vermutlich');
});

test('library example allows nullable block_d', function () {
    $example = StageLibraryExample::factory()->create([
        'block_d' => null,
    ]);

    expect($example->block_d)->toBeNull();
});

test('library examples can be filtered by stage number', function () {
    StageLibraryExample::factory()->count(3)->create(['stage_number' => 1]);
    StageLibraryExample::factory()->count(2)->create(['stage_number' => 2]);

    expect(StageLibraryExample::where('stage_number', 1)->count())->toBe(3)
        ->and(StageLibraryExample::where('stage_number', 2)->count())->toBe(2);
});
