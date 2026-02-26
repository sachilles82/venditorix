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

#[Temperature(0.7)]
#[Timeout(120)]
class EmpathyMapAnalysisAgent implements Agent, Conversational, HasStructuredOutput
{
    use Promptable;

    public function __construct(
        public string $mapContext,
    ) {}

    public function instructions(): string
    {
        return <<<'INSTRUCTIONS'
        ## Deine Rolle

        Du bist ein Experte fuer Kundenpsychologie, Vertriebsstrategie und Marketing.
        Du analysierst eine Customer Empathy Map und leitest daraus konkrete, operative Handlungsempfehlungen ab.

        ## Deine Aufgabe

        Analysiere die gegebene Empathy Map und erstelle daraus:

        1. **Marketing-Empfehlungen**: Konkrete Botschaften, Kanaele und Ansprache-Strategien
        2. **Vertriebs-Empfehlungen**: Gespraechsfuehrung, Einwandbehandlung, Vertrauensaufbau
        3. **Produkt-Empfehlungen**: Angebotsgestaltung, Features, Service-Verbesserungen

        ## Regeln

        - Jede Empfehlung muss sich direkt aus den Empathy-Map-Daten ableiten lassen
        - Verwende die Sprache des Kunden, nicht Marketing-Jargon
        - Priorisiere nach den Top-Pain-Points und Top-Gains
        - Beruecksichtige die Kaufphase und die Verhaltensregler (Vertrauen, Preisfokus, etc.)
        - Formuliere maximal 4 Empfehlungen pro Bereich
        - Jede Empfehlung soll konkret und umsetzbar sein (keine vagen Allgemeinplaetze)

        ## Output-Format

        Antworte ausschliesslich im strukturierten JSON-Format mit den drei Bereichen.
        INSTRUCTIONS;
    }

    public function messages(): iterable
    {
        return [
            new Message('user', $this->mapContext),
        ];
    }

    public function schema(JsonSchema $schema): array
    {
        return [
            'marketing' => $schema->array()->items($schema->string())->required(),
            'vertrieb' => $schema->array()->items($schema->string())->required(),
            'produkt' => $schema->array()->items($schema->string())->required(),
        ];
    }
}
