<?php

namespace App\Ai\Agents;

use App\Enums\BeliefScope;
use App\Models\Script;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\Support\Collection;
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

        return implode("\n", array_filter([
            "- Branche: {$this->script->industry->name}",
            "- Produkt/Dienstleistung: {$this->script->product?->name}",
            "- Zielgruppe: {$this->script->targetAudience?->name}",
            "- Gesprächstyp: {$this->script->speech_type->value}",
            '',
            'Allgemeine Verkaufer-Vorbehalte:',
            $this->formatBeliefs($beliefs->get(BeliefScope::General->value, collect())),
            '',
            "Branchenspezifische Kundenbedenken ({$this->script->industry->name}):",
            $this->formatBeliefs($beliefs->get(BeliefScope::Industry->value, collect())),
            '',
            "Produktspezifische Kundenbedenken ({$this->script->product?->name}):",
            $this->formatBeliefs($beliefs->get(BeliefScope::Product->value, collect())),
        ]));
    }

    private function formatBeliefs(Collection $beliefs): string
    {
        return $beliefs->pluck('text')
            ->map(fn (string $t, int $i) => ($i + 1).'. '.$t)
            ->implode("\n") ?: '- keine';
    }
}
