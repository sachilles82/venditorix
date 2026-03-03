<?php

use App\Ai\Agents\Stage01WarmUpAgentV2;
use App\Ai\Prompts\WarmUpPromptComposer;
use App\Models\Script;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\JsonSchema\JsonSchemaTypeFactory;

uses(Tests\TestCase::class, RefreshDatabase::class);

it('returns stage number 1', function () {
    $script = Script::factory()->create();
    $agent = new Stage01WarmUpAgentV2($script);

    expect($agent->stageNumber())->toBe(1);
});

it('generates slim schema with only a b c d belief_reference', function () {
    $script = Script::factory()->create();
    $agent = new Stage01WarmUpAgentV2($script);

    $schema = $agent->schema(new JsonSchemaTypeFactory);

    expect($schema['properties']['wirklichkeiten']['items']['properties'])->toHaveKeys(['a', 'b', 'c', 'd', 'belief_reference']);
    expect($schema['properties']['wirklichkeiten']['items']['required'])->toBe(['a', 'b', 'c', 'd']);
});

it('transforms response into flat blocks', function () {
    $script = Script::factory()->create();
    $agent = new Stage01WarmUpAgentV2($script);

    $response = [
        'wirklichkeiten' => [
            [
                'a' => 'Start A',
                'b' => 'Bridge B',
                'c' => 'Truism C',
                'd' => 'Tag D',
                'psychological_layer' => 'environment',
                'belief_reference' => 'test belief',
            ],
        ],
    ];

    $result = $agent->transformResponse($response);

    expect($result['reasoning'])->toBeNull();
    expect($result['blocks'])->toHaveCount(4);
    expect($result['blocks'][0]['block_type'])->toBe('A');
    expect($result['blocks'][0]['content'])->toBe('Start A');
    expect($result['blocks'][0]['psychological_layer'])->toBe('environment');
    expect($result['blocks'][1]['block_type'])->toBe('B');
    expect($result['blocks'][2]['block_type'])->toBe('C');
    expect($result['blocks'][3]['block_type'])->toBe('D');
});

it('has composer accessible', function () {
    $script = Script::factory()->create();
    $agent = new Stage01WarmUpAgentV2($script);

    expect($agent->composer())->toBeInstanceOf(WarmUpPromptComposer::class);
});

it('instructions contain foundation and situation context', function () {
    $script = Script::factory()->create();
    $agent = new Stage01WarmUpAgentV2($script);

    $instructions = $agent->instructions();

    expect($instructions)->toContain('Verkaufs-Kybernetik');
    expect($instructions)->toContain('A+B+C+D');

    expect($instructions)->toContain($script->industry->name);
});
