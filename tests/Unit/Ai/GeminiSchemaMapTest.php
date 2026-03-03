<?php

use Illuminate\JsonSchema\JsonSchemaTypeFactory;
use Laravel\Ai\ObjectSchema;
use Prism\Prism\Providers\Gemini\Maps\SchemaMap;

it('strips additionalProperties from nested object schemas', function () {
    $schema = new JsonSchemaTypeFactory;

    $objectSchema = new ObjectSchema([
        'reasoning' => $schema->string()->required(),
        'blocks' => $schema->array()->items(
            $schema->object([
                'block_type' => $schema->string()->enum(['A', 'B', 'C', 'D'])->required(),
                'content' => $schema->string()->required(),
            ])->withoutAdditionalProperties()
        )->required(),
    ]);

    $result = (new SchemaMap($objectSchema))->toArray();

    // Top level must not have additionalProperties
    expect($result)->not->toHaveKey('additionalProperties');

    // Nested items must not have additionalProperties
    expect($result['properties']['blocks']['items'])->not->toHaveKey('additionalProperties');
});

it('strips name from nested schemas', function () {
    $schema = new JsonSchemaTypeFactory;

    $objectSchema = new ObjectSchema([
        'blocks' => $schema->array()->items(
            $schema->object([
                'content' => $schema->string()->required(),
            ])->withoutAdditionalProperties()
        )->required(),
    ]);

    $result = (new SchemaMap($objectSchema))->toArray();

    expect($result)->not->toHaveKey('name');
    expect($result['properties']['blocks']['items'])->not->toHaveKey('name');
});

it('preserves schema structure and types', function () {
    $schema = new JsonSchemaTypeFactory;

    $objectSchema = new ObjectSchema([
        'reasoning' => $schema->string()->required(),
        'blocks' => $schema->array()->items(
            $schema->object([
                'block_type' => $schema->string()->enum(['A', 'B', 'C', 'D'])->required(),
                'label' => $schema->string()->required(),
                'content' => $schema->string()->required(),
                'sort_order' => $schema->integer()->min(0)->required(),
            ])->withoutAdditionalProperties()
        )->required(),
    ]);

    $result = (new SchemaMap($objectSchema))->toArray();

    expect($result['properties'])->toHaveKeys(['reasoning', 'blocks']);
    expect($result['properties']['blocks']['items']['properties'])->toHaveKeys([
        'block_type', 'label', 'content', 'sort_order',
    ]);
    expect($result['properties']['blocks']['items']['properties']['block_type']['enum'])
        ->toBe(['A', 'B', 'C', 'D']);
});

it('matches the exact Stage01WarmUpAgentV2 schema structure', function () {
    $schema = new JsonSchemaTypeFactory;

    $objectSchema = new ObjectSchema([
        'reasoning' => $schema->string()->required(),
        'blocks' => $schema->array()->items(
            $schema->object([
                'block_type' => $schema->string()->enum(['A', 'B', 'C', 'D'])->required(),
                'label' => $schema->string()->required(),
                'content' => $schema->string()->required(),
                'belief_reference' => $schema->string()->required(),
                'sort_order' => $schema->integer()->min(0)->required(),
            ])->withoutAdditionalProperties()
        )->required(),
    ]);

    $result = (new SchemaMap($objectSchema))->toArray();

    // Recursively check no additionalProperties anywhere
    $json = json_encode($result);
    expect($json)->not->toContain('additionalProperties');
    expect($json)->not->toContain('"name"');

    // Structure is intact
    expect($result['properties']['blocks']['items']['properties'])->toHaveCount(5);
});
