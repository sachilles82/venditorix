<?php

use App\Contracts\AiProvider;
use App\Models\Script;
use App\Services\Ai\AiProviderManager;
use App\Services\Ai\DeepSeekProvider;
use Illuminate\Support\Facades\Http;

test('manager resolves deepseek provider', function () {
    $manager = app(AiProviderManager::class);

    $provider = $manager->resolve('deepseek');

    expect($provider)->toBeInstanceOf(DeepSeekProvider::class);
});

test('deepseek provider generates stage blocks', function () {
    Http::fake([
        'api.deepseek.com/v1/chat/completions' => Http::response([
            'choices' => [
                [
                    'message' => [
                        'content' => json_encode([
                            ['block_type' => 'A', 'label' => 'Eröffnung', 'content' => 'Guten Tag,', 'sort_order' => 0],
                            ['block_type' => 'B', 'label' => 'Problem', 'content' => 'kennen Sie das Problem...', 'sort_order' => 1],
                            ['block_type' => 'C', 'label' => 'Lösung', 'content' => 'Wir bieten Ihnen...', 'sort_order' => 2],
                            ['block_type' => 'D', 'label' => 'Abschluss', 'content' => 'Wann passt es Ihnen?', 'sort_order' => 3],
                        ]),
                    ],
                ],
            ],
        ]),
    ]);

    config(['ai.providers.deepseek.api_key' => 'test-key']);

    $script = Script::factory()->create(['ai_provider' => 'deepseek']);
    $provider = new DeepSeekProvider;

    $blocks = $provider->generateStage($script, 1);

    expect($blocks)->toHaveCount(4)
        ->and($blocks[0]['block_type'])->toBe('A')
        ->and($blocks[0]['label'])->toBe('Eröffnung')
        ->and($blocks[0]['content'])->toBe('Guten Tag,')
        ->and($blocks[3]['sort_order'])->toBe(3);

    Http::assertSentCount(1);
});

test('deepseek provider regenerates a block', function () {
    Http::fake([
        'api.deepseek.com/v1/chat/completions' => Http::response([
            'choices' => [
                [
                    'message' => [
                        'content' => 'Neuer verbesserter Text für den Baustein.',
                    ],
                ],
            ],
        ]),
    ]);

    config(['ai.providers.deepseek.api_key' => 'test-key']);

    $script = Script::factory()->create(['ai_provider' => 'deepseek']);
    $stage = $script->stages()->create([
        'stage_number' => 1,
        'name' => 'Stufe 1',
        'status' => 'generated',
    ]);
    $block = $stage->blocks()->create([
        'block_type' => 'A',
        'label' => 'Eröffnung',
        'content' => 'Alter Text',
        'sort_order' => 0,
    ]);

    $provider = new DeepSeekProvider;
    $result = $provider->regenerateBlock($block);

    expect($result)->toBe('Neuer verbesserter Text für den Baustein.');
    Http::assertSentCount(1);
});

test('deepseek provider throws on api failure', function () {
    Http::fake([
        'api.deepseek.com/v1/chat/completions' => Http::response('Unauthorized', 401),
    ]);

    config(['ai.providers.deepseek.api_key' => 'invalid-key']);

    $script = Script::factory()->create(['ai_provider' => 'deepseek']);
    $provider = new DeepSeekProvider;

    $provider->generateStage($script, 1);
})->throws(RuntimeException::class, 'DeepSeek API error');

test('deepseek provider throws on invalid json response', function () {
    Http::fake([
        'api.deepseek.com/v1/chat/completions' => Http::response([
            'choices' => [
                [
                    'message' => [
                        'content' => 'This is not valid JSON',
                    ],
                ],
            ],
        ]),
    ]);

    config(['ai.providers.deepseek.api_key' => 'test-key']);

    $script = Script::factory()->create(['ai_provider' => 'deepseek']);
    $provider = new DeepSeekProvider;

    $provider->generateStage($script, 1);
})->throws(RuntimeException::class, 'DeepSeek returned invalid block data');

test('container resolves deepseek when configured as default', function () {
    config(['ai.default' => 'deepseek']);

    $provider = app(AiProvider::class);

    expect($provider)->toBeInstanceOf(DeepSeekProvider::class);
});
