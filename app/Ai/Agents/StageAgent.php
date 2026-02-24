<?php

namespace App\Ai\Agents;

use App\Enums\PsychologicalLayer;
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

    /**
     * Transform the raw AI response into the flat blocks format for downstream processing.
     * Override in subclasses that use a different schema structure.
     *
     * @return array{reasoning: string, blocks: array}
     */
    public function transformResponse(array $response): array
    {
        return $response;
    }

    public function scriptContext(): string
    {
        $beliefs = $this->script->beliefs->groupBy(fn ($b) => $b->psychological_layer->value);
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
            'Umwelt-Ebene (Block 1 — Leichtes Ja):',
            $this->formatLayerBeliefs($beliefs->get(PsychologicalLayer::Environment->value, collect())),
            '',
            'Erfahrungs-Ebene (Block 2 — Tieferes Ja):',
            $this->formatLayerBeliefs($beliefs->get(PsychologicalLayer::Experience->value, collect())),
            '',
            'Werte-Ebene (Block 3 — Verbindendes Ja):',
            $this->formatLayerBeliefs($beliefs->get(PsychologicalLayer::Values->value, collect())),
        ]));
    }

    private function formatLayerBeliefs(Collection $beliefs): string
    {
        if ($beliefs->isEmpty()) {
            return '- keine (kontextuelle Deduktion erforderlich)';
        }

        return $beliefs->values()->map(function ($belief, int $i) {
            $dornen = $this->extractDornen($belief->text);
            $dornenList = implode(', ', array_map(fn (string $w) => '"'.$w.'"', $dornen));

            $line = ($i + 1).'. Negatives Bedenken: "'.$belief->text.'"';
            $line .= "\n   DORNEN-BLACKLIST (diese Woerter NIEMALS im B- oder C-Teil verwenden!): [{$dornenList}]";

            if ($belief->positive_reframe_logic) {
                $line .= "\n   -> ZWINGENDE REFRAME-LOGIK (Nur dies fuer Teil C nutzen): \"{$belief->positive_reframe_logic}\"";
            }

            return $line;
        })->implode("\n");
    }

    /**
     * Extract significant negative trigger words (Dornen) from a belief text.
     *
     * @return array<int, string>
     */
    private function extractDornen(string $beliefText): array
    {
        $stopWords = [
            'der', 'die', 'das', 'den', 'dem', 'des', 'ein', 'eine', 'einer', 'einem', 'einen', 'eines',
            'und', 'oder', 'aber', 'auch', 'als', 'ist', 'sind', 'war', 'hat', 'haben', 'wird', 'werden',
            'nur', 'noch', 'schon', 'doch', 'dann', 'wenn', 'weil', 'dass', 'nicht', 'sich', 'man',
            'mit', 'von', 'fuer', 'für', 'auf', 'aus', 'bei', 'nach', 'ueber', 'über', 'vor', 'zum', 'zur',
            'wie', 'was', 'wer', 'ich', 'mir', 'mein', 'meine', 'meinem', 'meinen', 'meiner', 'meines',
            'sie', 'ihr', 'ihre', 'ihrem', 'ihren', 'ihrer', 'ihres', 'bis', 'immer', 'wollen', 'kann',
            'alle', 'alles', 'jeder', 'jede', 'jedem', 'jeden', 'jedes', 'einem', 'eines',
        ];

        $cleaned = preg_replace('/[^\p{L}\s\-]/u', '', mb_strtolower($beliefText));
        $words = preg_split('/\s+/', $cleaned, -1, PREG_SPLIT_NO_EMPTY);

        return array_values(array_unique(array_filter(
            $words,
            fn (string $w) => mb_strlen($w) >= 3 && ! in_array($w, $stopWords, true),
        )));
    }
}
