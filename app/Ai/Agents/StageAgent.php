<?php

namespace App\Ai\Agents;

use App\Models\Script;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Ai\Contracts\Agent;
use Laravel\Ai\Contracts\Conversational;
use Laravel\Ai\Contracts\HasStructuredOutput;
use Laravel\Ai\Promptable;
use Stringable;

abstract class StageAgent implements Agent, Conversational, HasStructuredOutput
{
    use Promptable;

    public function __construct(public Script $script) {}

    abstract public function stageNumber(): int;

    abstract public function instructions(): Stringable|string;

    abstract public function messages(): iterable;

    abstract public function schema(JsonSchema $schema): array;

    protected function scriptContext(): string
    {
        $beliefs = $this->script->beliefs->groupBy('scope');

        $generalBeliefs = $beliefs->get('general', collect())
            ->pluck('text')
            ->map(fn (string $t, int $i) => ($i + 1).'. '.$t)
            ->implode("\n");

        $industryBeliefs = $beliefs->get('industry', collect())
            ->pluck('text')
            ->map(fn (string $t, int $i) => ($i + 1).'. '.$t)
            ->implode("\n");

        $productBeliefs = $beliefs->get('product', collect())
            ->pluck('text')
            ->map(fn (string $t, int $i) => ($i + 1).'. '.$t)
            ->implode("\n");

        return implode("\n", array_filter([
            "- Branche: {$this->script->industry->name}",
            "- Produkt/Dienstleistung: {$this->script->product?->name}",
            "- Zielgruppe: {$this->script->target_audience}",
            "- Gesprächstyp: {$this->script->speech_type}",
            '',
            'Allgemeine Verkaufer-Vorbehalte:',
            $generalBeliefs ?: '- keine',
            '',
            "Branchenspezifische Kundenbedenken ({$this->script->industry->name}):",
            $industryBeliefs ?: '- keine',
            '',
            "Produktspezifische Kundenbedenken ({$this->script->product?->name}):",
            $productBeliefs ?: '- keine',
        ]));
    }
}
