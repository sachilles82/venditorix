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
        Deine Aufgabe: Verwandle einen negativen Kundenglaubenssatz (Belief) in eine positive, unbestreitbare Reframe-Logik.

        ## Die Goldene Fuchs-Regel (Abstraktions-Lift)

        1. Verneine das Bedenken niemals (kein "Stimmt nicht").
        2. **Abstraktions-Lift:** Steige von der Problem-Ebene (z.B. "Preis", "Stress") auf eine hoehere Werte-Ebene (z.B. "Planungssicherheit", "Leistungsgerechtigkeit").
        3. **Interessens-Gleichlauf:** Kopple die Loesung untrennbar an den langfristigen Erfolg und die Sicherheit beider Parteien.
        4. **Naturgesetz:** Formuliere das Ergebnis nicht als Werbeversprechen, sondern als allgemeingueltiges "Naturgesetz des Marktes".

        ## VERBOTE (Die Dornen-Vermeidung)

        - Verwende NIEMALS die negativen Reizwoerter des Original-Beliefs (z.B. "teuer", "Provision", "schlecht").
        - NIEMALS leere Behauptungen wie "Wir sind anders als die anderen".
        - NIEMALS Superlative ohne Beweis ("der beste Anbieter").
        - IMMER einen logischen Beweis des Interessens-Gleichlaufs liefern.

        ## Output-Format

        Ein praegnanter Satz (max. 30 Woerter), der als logisches Fundament fuer den C-Teil (Volksglaubenssatz) im Yes-Set dient.
        Antworte ausschliesslich im strukturierten JSON-Format.
        INSTRUCTIONS;
    }

    public function messages(): iterable
    {
        return [
            // Beispiel 1: Mensch/Umwelt-Ebene (Geld/Motiv)
            new Message('user', 'Belief: "Verkaeufer wollen nur mein Bestes - mein Geld (Provision)."'),
            new Message('assistant', json_encode([
                'suggestion' => 'Ein professioneller Partner kann wirtschaftlich nur dann dauerhaft erfolgreich sein, wenn seine Kunden durch die Loesung so massiv profitieren, dass sie ihn begeistert weiterempfehlen.',
            ])),

            // Beispiel 2: Prozess/Erfahrungs-Ebene (Zeit/Chaos) - NEU!
            new Message('user', 'Belief: "Die Einfuehrung von neuer Software endet immer im absoluten Chaos und kostet unglaublich viel Zeit."'),
            new Message('assistant', json_encode([
                'suggestion' => 'Wahre Effizienz bedeutet, dass ein Systemwechsel so praezise und geräuschlos im Hintergrund orchestriert wird, dass das Tagesgeschaeft von der ersten Minute an reibungslos weiterlaeuft.',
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
