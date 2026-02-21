<?php

/**
 * Override of Prism\Prism\Providers\Gemini\Maps\SchemaMap
 * Based on prism-php/prism v0.99.19
 *
 * Adds recursive stripping of 'additionalProperties' and 'name' fields
 * that Gemini's API does not support at nested levels.
 *
 * @see docs/plans/2026-02-21-gemini-schema-fix-design.md
 */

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
