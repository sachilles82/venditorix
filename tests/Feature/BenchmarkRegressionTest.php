<?php

use App\Ai\Support\EmpathyKernel;

/**
 * Load all gold fixture files from the empathy-benchmarks directory.
 *
 * @return array<string, array{0: string, 1: array}>
 */
function loadGoldFixtures(): array
{
    $dir = dirname(__DIR__, 2).'/database/fixtures/empathy-benchmarks';
    $fixtures = [];

    foreach (glob("{$dir}/*.json") as $file) {
        $name = basename($file, '.json');
        $data = json_decode(file_get_contents($file), true);
        $fixtures[$name] = [$name, $data];
    }

    return $fixtures;
}

test('gold fixtures directory exists and contains files', function () {
    $dir = database_path('fixtures/empathy-benchmarks');

    expect(is_dir($dir))->toBeTrue();
    expect(glob("{$dir}/*.json"))->not->toBeEmpty();
});

test('all gold fixtures have valid JSON structure', function (string $name, array $fixture) {
    expect($fixture)->toHaveKeys([
        'name',
        'empathy_kernel',
        'beliefs',
        'script_config',
        'expected_patterns',
    ]);

    // Kernel structure
    expect($fixture['empathy_kernel'])->toHaveKeys([
        'fears', 'longings', 'doubts', 'mirrorTokens',
        'sceneAnchors', 'decisionCriteria', 'throughline', 'sourceMeta',
    ]);

    // Scene anchors have all 3 layers
    expect($fixture['empathy_kernel']['sceneAnchors'])->toHaveKeys([
        'environment', 'experience', 'values',
    ]);

    // Beliefs have all 3 layers
    expect($fixture['beliefs'])->toHaveKeys([
        'environment', 'experience', 'values',
    ]);

    // Each belief has text and reframe logic
    foreach (['environment', 'experience', 'values'] as $layer) {
        expect($fixture['beliefs'][$layer])->toHaveKeys(['text', 'positive_reframe_logic']);
    }

    // Script config
    expect($fixture['script_config'])->toHaveKeys([
        'speech_type', 'product', 'market', 'customer_need', 'age_range',
    ]);

    // Expected patterns
    expect($fixture['expected_patterns'])->toHaveKeys([
        'mirror_tokens_required', 'longing_anchors_required',
        'min_empathy_alignment', 'min_overall',
    ]);
})->with(loadGoldFixtures());

test('all gold fixtures produce valid EmpathyKernel', function (string $name, array $fixture) {
    $kernel = EmpathyKernel::fromArray($fixture['empathy_kernel']);

    expect($kernel)->toBeInstanceOf(EmpathyKernel::class);
    expect($kernel->fears)->not->toBeEmpty();
    expect($kernel->longings)->not->toBeEmpty();
    expect($kernel->mirrorTokens)->not->toBeEmpty();
    expect($kernel->hash())->toBeString()->not->toBeEmpty();
})->with(loadGoldFixtures());

test('all gold fixture kernels produce deterministic hashes', function (string $name, array $fixture) {
    $kernel1 = EmpathyKernel::fromArray($fixture['empathy_kernel']);
    $kernel2 = EmpathyKernel::fromArray($fixture['empathy_kernel']);

    expect($kernel1->hash())->toBe($kernel2->hash());
})->with(loadGoldFixtures());

test('all gold fixtures have required mirror tokens as subset of kernel tokens', function (string $name, array $fixture) {
    $kernelTokens = $fixture['empathy_kernel']['mirrorTokens'];
    $requiredTokens = $fixture['expected_patterns']['mirror_tokens_required'];

    foreach ($requiredTokens as $token) {
        expect($kernelTokens)->toContain($token);
    }
})->with(loadGoldFixtures());

test('all gold fixtures have required longing anchors as subset of kernel longings', function (string $name, array $fixture) {
    $kernelLongings = $fixture['empathy_kernel']['longings'];
    $requiredLongings = $fixture['expected_patterns']['longing_anchors_required'];

    foreach ($requiredLongings as $longing) {
        expect($kernelLongings)->toContain($longing);
    }
})->with(loadGoldFixtures());

test('all gold fixtures have valid scene anchor triplets', function (string $name, array $fixture) {
    $sceneAnchors = $fixture['empathy_kernel']['sceneAnchors'];

    foreach (['environment', 'experience', 'values'] as $layer) {
        expect($sceneAnchors[$layer])->not->toBeEmpty();

        foreach ($sceneAnchors[$layer] as $anchor) {
            expect($anchor)->toHaveKeys(['ort', 'handlung', 'gegenstand']);
            expect($anchor['ort'])->toBeString()->not->toBeEmpty();
            expect($anchor['handlung'])->toBeString()->not->toBeEmpty();
            expect($anchor['gegenstand'])->toBeString()->not->toBeEmpty();
        }
    }
})->with(loadGoldFixtures());

test('exactly 5 gold fixtures exist', function () {
    $dir = database_path('fixtures/empathy-benchmarks');
    $files = glob("{$dir}/*.json");

    expect($files)->toHaveCount(5);
});
