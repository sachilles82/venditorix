# Gemini SchemaMap Fix Implementation Plan

> **For Claude:** REQUIRED SUB-SKILL: Use superpowers:executing-plans to implement this plan task-by-task.

**Goal:** Fix Gemini benchmark failures by creating a SchemaMap override that recursively strips `additionalProperties` from nested schemas, while keeping OpenAI compatibility intact.

**Architecture:** Composer class override replaces Prism's `SchemaMap` with our version that adds a recursive `stripUnsupportedFields()` post-processing step. The original logic is preserved; we only add cleanup at the end.

**Tech Stack:** PHP 8.4, Prism PHP, Laravel AI, Pest 4

---

### Task 1: Create GeminiSchemaMap Override

**Files:**
- Create: `app/Ai/Support/GeminiSchemaMap.php`

**Step 1: Create the override class**

The file must use Prism's exact namespace so Composer's classmap replaces it. Copy the original class and add a `stripUnsupportedFields()` method that recursively removes `additionalProperties` and `name` from all nested arrays after `toArray()` runs.

```php
<?php

namespace Prism\Prism\Providers\Gemini\Maps;

use Prism\Prism\Contracts\HasSchemaType;
use Prism\Prism\Contracts\Schema;
use Prism\Prism\Schema\AnyOfSchema;
use Prism\Prism\Schema\ArraySchema;
use Prism\Prism\Schema\BooleanSchema;
use Prism\Prism\Schema\NumberSchema;
use Prism\Prism\Schema\ObjectSchema;
use Prism\Prism\Schema\RawSchema;

class SchemaMap
{
    public function __construct(
        private readonly Schema $schema,
    ) {}

    /**
     * @return array<mixed>
     */
    public function toArray(): array
    {
        $schemaArray = $this->schema->toArray();

        // Remove unsupported fields
        unset($schemaArray['additionalProperties'], $schemaArray['name']);

        if ($this->schema instanceof RawSchema) {
            return $this->stripUnsupportedFields($schemaArray);
        }

        // AnyOfSchema: recursively process nested schemas to remove unsupported fields
        if ($this->schema instanceof AnyOfSchema) {
            $processedSchemas = array_map(
                fn (Schema $schema): array => (new self($schema))->toArray(),
                $this->schema->schemas
            );

            // Preserve nullable marker
            if (! empty($schemaArray['anyOf'])) {
                $lastElement = end($schemaArray['anyOf']);
                if (isset($lastElement['type']) && $lastElement['type'] === 'null') {
                    $processedSchemas[] = $lastElement;
                }
            }

            $schemaArray['anyOf'] = $processedSchemas;

            return $this->stripUnsupportedFields($schemaArray);
        }

        $result = array_merge(
            array_filter([
                ...$schemaArray,
                'type' => $this->mapType(),
            ]),
            array_filter([
                'items' => property_exists($this->schema, 'items') && $this->schema->items
                    ? (new self($this->schema->items))->toArray()
                    : null,
                'properties' => $this->schema instanceof ObjectSchema && property_exists($this->schema, 'properties')
                    ? array_reduce($this->schema->properties, function (array $carry, Schema $property): array {
                        $carry[$property->name()] = (new self($property))->toArray();

                        return $carry;
                    }, [])
                    : null,
                'nullable' => property_exists($this->schema, 'nullable') && $this->schema->nullable
                    ? true
                    : null,
            ])
        );

        return $this->stripUnsupportedFields($result);
    }

    /**
     * Recursively remove fields unsupported by Gemini's schema format.
     *
     * Gemini does not support 'additionalProperties' or 'name' at any nesting level.
     * When Laravel AI's Serializer pre-serializes nested schemas, these fields leak
     * through because Prism's original SchemaMap only strips them at the top level.
     *
     * @param  array<mixed>  $schema
     * @return array<mixed>
     */
    private function stripUnsupportedFields(array $schema): array
    {
        unset($schema['additionalProperties'], $schema['name']);

        if (isset($schema['properties']) && is_array($schema['properties'])) {
            foreach ($schema['properties'] as $key => $value) {
                if (is_array($value)) {
                    $schema['properties'][$key] = $this->stripUnsupportedFields($value);
                }
            }
        }

        if (isset($schema['items']) && is_array($schema['items'])) {
            $schema['items'] = $this->stripUnsupportedFields($schema['items']);
        }

        if (isset($schema['anyOf']) && is_array($schema['anyOf'])) {
            foreach ($schema['anyOf'] as $key => $value) {
                if (is_array($value)) {
                    $schema['anyOf'][$key] = $this->stripUnsupportedFields($value);
                }
            }
        }

        return $schema;
    }

    protected function mapType(): string
    {
        if ($this->schema instanceof ArraySchema) {
            return 'array';
        }
        if ($this->schema instanceof BooleanSchema) {
            return 'boolean';
        }
        if ($this->schema instanceof NumberSchema) {
            return 'number';
        }
        if ($this->schema instanceof ObjectSchema) {
            return 'object';
        }
        if ($this->schema instanceof HasSchemaType) {
            return $this->schema->schemaType();
        }

        return 'string';
    }
}
```

**Step 2: Regenerate autoload**

Run: `composer dump-autoload`
Expected: No errors, classmap includes `app/Ai/Support/GeminiSchemaMap.php`

**Step 3: Commit**

```bash
git add app/Ai/Support/GeminiSchemaMap.php
git commit -m "feat: add Gemini SchemaMap override to recursively strip additionalProperties"
```

---

### Task 2: Write Tests for GeminiSchemaMap

**Files:**
- Create: `tests/Unit/Ai/GeminiSchemaMapTest.php`

**Step 1: Write test that verifies nested additionalProperties are stripped**

Use `laravel/ai`'s ObjectSchema (the same one our agent uses) to build a schema with nested objects and verify the SchemaMap output has no `additionalProperties` at any level.

```php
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

it('matches the exact Stage01WarmUpAgent schema structure', function () {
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
```

**Step 2: Run tests to verify they pass**

Run: `php.bat artisan test --compact --filter="GeminiSchemaMapTest"`
Expected: All 4 tests PASS

**Step 3: Commit**

```bash
git add tests/Unit/Ai/GeminiSchemaMapTest.php
git commit -m "test: add GeminiSchemaMap tests for recursive additionalProperties stripping"
```

---

### Task 3: Run Pint and Final Verification

**Step 1: Run Pint on changed files**

Run: `php.bat vendor/bin/pint --dirty --format agent`
Expected: No or minimal formatting changes

**Step 2: Run full test suite to ensure nothing is broken**

Run: `php.bat artisan test --compact`
Expected: All tests pass

**Step 3: Commit any Pint changes**

If Pint made changes:
```bash
git add -A
git commit -m "style: apply Pint formatting"
```
