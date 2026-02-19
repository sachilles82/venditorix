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
        $concerns = is_array($this->script->customer_concerns)
            ? $this->script->customer_concerns
            : [];

        $numberedConcerns = collect($concerns)
            ->map(fn (string $c, int $i) => ($i + 1).'. '.$c)
            ->implode("\n");

        return implode("\n", [
            "- Branche: {$this->script->industry->name}",
            "- Produkt/Dienstleistung: {$this->script->product}",
            "- Zielgruppe: {$this->script->target_audience}",
            "- Gesprächstyp: {$this->script->speech_type}",
            '',
            'Kundenbedenken (unbestreitbare Wirklichkeiten der Branche):',
            $numberedConcerns ?: '- keine',
        ]);
    }
}
