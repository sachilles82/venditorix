<?php

use App\Models\StageLibraryExample;
use Database\Seeders\StageLibraryExampleSeeder;

test('seeder creates 6 Hochkontrast stage 1 library examples', function () {
    $this->seed(StageLibraryExampleSeeder::class);

    expect(StageLibraryExample::where('stage_number', 1)->count())->toBe(6);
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

    expect(StageLibraryExample::where('stage_number', 1)->count())->toBe(6);
});

test('every example has a psychological_layer assigned', function () {
    $this->seed(StageLibraryExampleSeeder::class);

    StageLibraryExample::where('stage_number', 1)->each(function ($example) {
        expect($example->psychological_layer)->toBeIn(['environment', 'experience', 'values']);
    });
});

test('examples cover all three psychological layers with 2 each', function () {
    $this->seed(StageLibraryExampleSeeder::class);

    $counts = StageLibraryExample::where('stage_number', 1)
        ->selectRaw('psychological_layer, count(*) as cnt')
        ->groupBy('psychological_layer')
        ->pluck('cnt', 'psychological_layer');

    expect($counts->get('environment'))->toBe(2)
        ->and($counts->get('experience'))->toBe(2)
        ->and($counts->get('values'))->toBe(2);
});

test('examples have example_context with branch-specific content', function () {
    $this->seed(StageLibraryExampleSeeder::class);

    $contexts = StageLibraryExample::where('stage_number', 1)
        ->pluck('example_context')
        ->implode(' ');

    expect($contexts)->toContain('IT')
        ->and($contexts)->toContain('Handwerk')
        ->and($contexts)->toContain('Beratung', 'Steuerberatung');
});
