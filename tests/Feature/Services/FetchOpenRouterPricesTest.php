<?php

use App\Models\AiModelPrice;
use App\Services\AiProviderService;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;

beforeEach(function () {
    config()->set('ai.providers', [
        'anthropic' => [
            'driver' => 'anthropic',
            'key' => 'test-key',
            'label' => 'Anthropic',
            'default_model' => 'claude-sonnet-4-6',
            'models' => [
                'claude-sonnet-4-6' => [
                    'label' => 'Claude Sonnet 4.6',
                    'openrouter_id' => 'anthropic/claude-sonnet-4.6',
                    'default_input_price_per_1m' => 3.00,
                    'default_output_price_per_1m' => 15.00,
                ],
            ],
        ],
        'deepseek' => [
            'driver' => 'deepseek',
            'key' => 'test-key',
            'label' => 'DeepSeek',
            'default_model' => 'deepseek-chat',
            'models' => [
                'deepseek-chat' => [
                    'label' => 'DeepSeek Chat',
                    'openrouter_id' => 'deepseek/deepseek-chat',
                    'default_input_price_per_1m' => 0.28,
                    'default_output_price_per_1m' => 0.42,
                ],
                'deepseek-no-router' => [
                    'label' => 'DeepSeek No Router',
                    'default_input_price_per_1m' => 1.00,
                    'default_output_price_per_1m' => 2.00,
                ],
            ],
        ],
    ]);
});

test('successful fetch stores all 4 price fields in DB', function () {
    Http::fake([
        'openrouter.ai/api/v1/models' => Http::response([
            'data' => [
                [
                    'id' => 'anthropic/claude-sonnet-4.6',
                    'pricing' => [
                        'prompt' => '0.000003',
                        'completion' => '0.000015',
                        'input_cache_read' => '0.0000003',
                        'input_cache_write' => '0.00000375',
                    ],
                ],
                [
                    'id' => 'deepseek/deepseek-chat',
                    'pricing' => [
                        'prompt' => '0.00000028',
                        'completion' => '0.00000042',
                    ],
                ],
            ],
        ]),
    ]);

    $service = app(AiProviderService::class);
    $count = $service->fetchPricesFromOpenRouter();

    expect($count)->toBe(2);

    $anthropicPrice = AiModelPrice::where('provider_slug', 'anthropic')
        ->where('model_slug', 'claude-sonnet-4-6')
        ->first();

    expect($anthropicPrice)->not->toBeNull()
        ->and((float) $anthropicPrice->input_price_per_1m)->toBe(3.0)
        ->and((float) $anthropicPrice->output_price_per_1m)->toBe(15.0)
        ->and((float) $anthropicPrice->cache_read_price_per_1m)->toBe(0.3)
        ->and((float) $anthropicPrice->cache_write_price_per_1m)->toBe(3.75);

    $deepseekPrice = AiModelPrice::where('provider_slug', 'deepseek')
        ->where('model_slug', 'deepseek-chat')
        ->first();

    expect($deepseekPrice)->not->toBeNull()
        ->and((float) $deepseekPrice->input_price_per_1m)->toBe(0.28)
        ->and((float) $deepseekPrice->output_price_per_1m)->toBe(0.42)
        ->and($deepseekPrice->cache_read_price_per_1m)->toBeNull()
        ->and($deepseekPrice->cache_write_price_per_1m)->toBeNull();
});

test('models without openrouter_id are skipped', function () {
    Http::fake([
        'openrouter.ai/api/v1/models' => Http::response([
            'data' => [
                [
                    'id' => 'deepseek/deepseek-chat',
                    'pricing' => [
                        'prompt' => '0.00000028',
                        'completion' => '0.00000042',
                    ],
                ],
            ],
        ]),
    ]);

    $service = app(AiProviderService::class);
    $count = $service->fetchPricesFromOpenRouter();

    expect($count)->toBe(1);
    expect(AiModelPrice::where('model_slug', 'deepseek-no-router')->exists())->toBeFalse();
});

test('models with null pricing fields are skipped', function () {
    Http::fake([
        'openrouter.ai/api/v1/models' => Http::response([
            'data' => [
                [
                    'id' => 'anthropic/claude-sonnet-4.6',
                    'pricing' => [
                        'prompt' => null,
                        'completion' => null,
                    ],
                ],
            ],
        ]),
    ]);

    $service = app(AiProviderService::class);
    $count = $service->fetchPricesFromOpenRouter();

    expect($count)->toBe(0);
    expect(AiModelPrice::count())->toBe(0);
});

test('connection failure throws ConnectionException', function () {
    Http::fake([
        'openrouter.ai/api/v1/models' => fn () => throw new ConnectionException('Connection refused'),
    ]);

    $service = app(AiProviderService::class);
    $service->fetchPricesFromOpenRouter();
})->throws(ConnectionException::class);
