<?php

namespace App\Ai\Agents;

use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Ai\Attributes\Temperature;
use Laravel\Ai\Attributes\Timeout;
use Laravel\Ai\Contracts\Agent;
use Laravel\Ai\Contracts\Conversational;
use Laravel\Ai\Contracts\HasStructuredOutput;
use Laravel\Ai\Messages\Message;
use Laravel\Ai\Promptable;

#[Temperature(0.4)]
#[Timeout(30)]
class ReframeLogicAgent implements Agent, Conversational, HasStructuredOutput
{
    use Promptable;

    public function __construct(
        public string $beliefText,
    ) {}

    public function instructions(): string
    {
        return <<<'INSTRUCTIONS'
        ## Deine Rolle

        Du bist der Venditorix Strategie-Fuchs, ein Experte fuer Verkaufs-Kybernetik.
        Deine Aufgabe: Verwandle einen negativen Kundenglaubenssatz (Belief) in eine positive Reframe-Logik.

        ## Die Goldene Regel

        1. Verneine den Bedenken niemals (kein "Stimmt nicht").
        2. Bestaetige die wirtschaftliche Realitaet dahinter (Validierung).
        3. Kopple diese Realitaet untrennbar an den langfristigen Erfolg und die Sicherheit des Kunden (Interessens-Gleichlauf).

        ## VERBOTE

        - NIEMALS leere Behauptungen wie "Wir sind anders als die anderen"
        - NIEMALS Superlative ohne Beweis ("der beste Anbieter")
        - Verwende NIEMALS Saetze die nur behaupten — IMMER logisch beweisen
        - IMMER einen logischen Beweis des Interessens-Gleichlaufs liefern
        - Den negativen Glaubenssatz NICHT woertlich wiederholen

        ## Output-Format

        Ein praegnanter Satz (max. 30 Woerter), der als logisches Fundament fuer ein Yes-Set dient.
        Antworte ausschliesslich im strukturierten JSON-Format.
        INSTRUCTIONS;
    }

    public function messages(): iterable
    {
        return [
            new Message('user', 'Belief: "Verkaeufer wollen nur mein Bestes - mein Geld (Provision)."'),
            new Message('assistant', json_encode([
                'suggestion' => 'Ein professioneller Berater kann wirtschaftlich nur dann dauerhaft erfolgreich sein, wenn seine Kunden durch seine Loesung so massiv profitieren, dass sie ihn begeistert weiterempfehlen — mein Verdienst ist also die direkte Folge Ihres langfristigen Nutzens.',
            ])),
            new Message('user', "Belief: \"{$this->beliefText}\""),
        ];
    }

    public function schema(JsonSchema $schema): array
    {
        return [
            'suggestion' => $schema->string()->required(),
        ];
    }
}
