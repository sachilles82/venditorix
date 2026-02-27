<?php

namespace App\Ai\Agents;

use App\Ai\Support\EmpathyKernel;
use App\Enums\PsychologicalLayer;
use App\Support\DramaturgieProfile;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Ai\Attributes\Temperature;
use Laravel\Ai\Attributes\Timeout;
use Laravel\Ai\Contracts\Agent;
use Laravel\Ai\Contracts\Conversational;
use Laravel\Ai\Contracts\HasStructuredOutput;
use Laravel\Ai\Messages\Message;
use Laravel\Ai\Promptable;

#[Temperature(0.4)]
#[Timeout(45)]
class EmpathyBeliefDistiller implements Agent, Conversational, HasStructuredOutput
{
    use Promptable;

    public function __construct(
        public EmpathyKernel $kernel,
        public string $industry,
        public string $product,
        public ?string $targetAudience = null,
    ) {}

    public function instructions(): string
    {
        $layerDescriptions = collect(PsychologicalLayer::cases())
            ->map(function (PsychologicalLayer $layer) {
                $profile = DramaturgieProfile::forLayer($layer);

                return "### Layer: {$layer->label()} (Position {$profile->position})\n"
                    ."- Psychologische Funktion: {$profile->psychologischeFunktion}\n"
                    ."- Zweck: {$profile->zweck}\n"
                    ."- B-Fokus: {$profile->bFokus}\n"
                    .'- Kernel-Felder: '.implode(', ', $profile->kernelFields);
            })
            ->implode("\n\n");

        $fears = implode(', ', $this->kernel->fears);
        $longings = implode(', ', $this->kernel->longings);
        $doubts = implode(', ', $this->kernel->doubts);
        $mirrorTokens = implode(', ', $this->kernel->mirrorTokens);
        $decisionCriteria = implode(', ', $this->kernel->decisionCriteria);

        $audienceContext = $this->targetAudience
            ? "\n- Zielgruppe: {$this->targetAudience}"
            : '';

        return <<<INSTRUCTIONS
        ## Deine Rolle

        Du bist der Venditorix Empathy-Belief-Destillierer. Deine Aufgabe: Aus einer Empathy Map
        und dem Branchenkontext genau 3 optimale Glaubenssaetze (Beliefs) vorschlagen — einen pro
        psychologischer Ebene (Environment, Experience, Values).

        ## Kontext

        - Branche: {$this->industry}
        - Produkt: {$this->product}{$audienceContext}

        ## Empathy-Kernel-Daten

        - Aengste: [{$fears}]
        - Sehnsuchte: [{$longings}]
        - Zweifel: [{$doubts}]
        - Mirror Tokens: [{$mirrorTokens}]
        - Entscheidungskriterien: [{$decisionCriteria}]
        - Throughline: {$this->kernel->throughline}

        ## Die 3 Ebenen (Layer)

        {$layerDescriptions}

        ## Destillierungs-Regeln

        1. **Pro Layer genau 1 Belief** — nicht mehr, nicht weniger.
        2. **Environment-Belief:** Muss allgemein-menschlich sein. Basiert auf den Kernel-Feldern
           `fears` und `thinks_feels`. Formuliere ein Bedenken, das JEDER Kunde hat (nicht branchenspezifisch).
        3. **Experience-Belief:** Muss branchenspezifisch sein. Basiert auf den Kernel-Feldern
           `doubts` und `hears`. Formuliere ein Branchenvorurteil oder erlebtes Misstrauen.
        4. **Values-Belief:** Muss produktspezifisch sein. Basiert auf den Kernel-Feldern
           `decisionCriteria` und `says_does`. Formuliere einen konkreten Kaufzweifel.
        5. **Evidence-Pointer:** Gib fuer jeden Belief an, welche konkreten Empathy-Map-Daten
           (fears, longings, doubts, etc.) als Evidenz dienen.
        6. **Confidence-Score:** Bewerte 1-5, wie sicher du bist, dass dieser Belief
           im Verkaufsgespraech resoniert.
        7. **Keine Pitch-Sprache:** Beliefs sind Kunden-Bedenken, NICHT Verkaufsargumente.
        8. **Max. 50 Woerter pro Belief.**

        ## Output-Format

        Antworte ausschliesslich im strukturierten JSON-Format mit genau 3 Suggestions.
        INSTRUCTIONS;
    }

    public function messages(): iterable
    {
        return [
            new Message('user', 'Destilliere 3 optimale Beliefs aus der Empathy Map fuer den gegebenen Kontext.'),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function schema(JsonSchema $schema): array
    {
        return [
            'suggestions' => $schema->array()->items($schema->object()->properties([
                'layer' => $schema->enum(['environment', 'experience', 'values'])->required(),
                'belief_text' => $schema->string()->required(),
                'scope' => $schema->enum(['general', 'industry', 'product'])->required(),
                'evidence_fields' => $schema->array()->items($schema->string())->required(),
                'evidence_summary' => $schema->string()->required(),
                'confidence' => $schema->integer()->required(),
                'reasoning' => $schema->string()->required(),
            ]))->required(),
        ];
    }
}
