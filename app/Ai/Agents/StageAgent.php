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
        $audience = $this->script->targetAudience;

        return implode("\n", array_filter([
            "- Branche: {$this->script->industry->name}",
            "- Produkt/Dienstleistung: {$this->script->product?->name}",
            $this->script->product?->description
                ? "- Produktbeschreibung: {$this->script->product->description}"
                : null,
            "- Gespraechstyp: {$this->script->speech_type->label()}",
            "- Gespraechskategorie: {$this->script->speech_type->categoryLabel()}",
            "- Anrede: {$this->script->formality->label()}",
            "- Emotionaler Zustand: {$this->script->customer_mood->label()}",
            "- Zielgruppe: {$audience?->name}",
            $audience?->role
                ? "- Rolle: {$audience->role->label()} ({$audience->role->description()})"
                : null,
            $audience?->age_group
                ? "- Altersgruppe: {$audience->age_group->label()}"
                : null,
            $audience?->description
                ? "- Persona-Beschreibung: {$audience->description}"
                : null,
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
