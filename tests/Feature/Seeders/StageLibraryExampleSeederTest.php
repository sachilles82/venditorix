<?php

use App\Models\StageLibraryExample;
use Database\Seeders\StageLibraryExampleSeeder;

test('seeder creates 34 stage 1 library examples', function () {
    $this->seed(StageLibraryExampleSeeder::class);

    expect(StageLibraryExample::where('stage_number', 1)->count())->toBe(37);
});

test('seeder examples have all required fields populated', function () {
    $this->seed(StageLibraryExampleSeeder::class);

    StageLibraryExample::where('stage_number', 1)->each(function ($example) {
        expect($example->block_a)->not->toBeEmpty()
            ->and($example->block_b)->not->toBeEmpty()
            ->and($example->block_c)->not->toBeEmpty()
            ->and($example->full_text)->not->toBeEmpty()
            ->and($example->example_number)->toBeGreaterThan(0);
    });
});

test('seeder is idempotent', function () {
    $this->seed(StageLibraryExampleSeeder::class);
    $this->seed(StageLibraryExampleSeeder::class);

    expect(StageLibraryExample::where('stage_number', 1)->count())->toBe(37);
});
