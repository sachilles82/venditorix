<?php

namespace App\Ai\Prompts;

use App\Ai\Support\EmpathyKernel;
use App\Models\Script;
use App\Models\StageLibraryExample;
use App\Support\PsychologicalThornMap;
use Illuminate\Support\Collection;

class WarmUpPromptComposer
{
    public function __construct(
        private Script $script,
        private ?EmpathyKernel $kernel = null,
    ) {}

    public function foundation(): string
    {
        return file_get_contents(resource_path('ai/foundation-warmup.md'));
    }

    public function situationContext(): string
    {
        return implode("\n\n", array_filter([
            $this->verkaufssituation(),
            $this->kundenprofil(),
            $this->kundenpsychologie(),
            $this->beliefs(),
        ]));
    }

    /**
     * @return array<int, array{role: string, content: string}>
     */
    public function referenceExamples(): array
    {
        $examples = $this->selectExamples();

        if ($examples->isEmpty()) {
            return $this->fallbackExamples();
        }

        $messages = [];

        foreach ($examples as $example) {
            $messages[] = [
                'role' => 'user',
                'content' => "Generiere 3 Wirklichkeiten f\u{00FC}r: {$example->scenario_label}",
            ];
            $messages[] = [
                'role' => 'assistant',
                'content' => $example->formatted_output,
            ];
        }

        return $messages;
    }

    public function systemPrompt(): string
    {
        return $this->foundation()."\n\n---\n\n".$this->situationContext();
    }

    public function userMessage(): string
    {
        $count = $this->script->example_count ?? 3;
        $formality = $this->script->formality->label();

        return "Generiere {$count} unbestreitbare Wirklichkeiten f\u{00FC}r diese Verkaufssituation. "
            ."Anrede: {$formality}. Antworte ausschliesslich im JSON-Format.";
    }

    /**
     * @param  array<int, array{type: string, severity: string, message: string, block_index: int|null}>  $violations
     */
    public function correctionFeedback(array $violations): string
    {
        $critical = array_filter($violations, fn ($v) => $v['severity'] === 'critical');

        if (empty($critical)) {
            return '';
        }

        $lines = ["Korrigiere folgende Probleme:\n"];

        foreach ($critical as $v) {
            $blockRef = $v['block_index'] !== null
                ? 'In Wirklichkeit '.($v['block_index'] + 1).': '
                : '';

            $lines[] = "- {$blockRef}{$v['message']}";
        }

        $lines[] = "\nBehalte alles andere bei. Nur die genannten Probleme beheben.";

        return implode("\n", $lines);
    }

    private function verkaufssituation(): string
    {
        $script = $this->script;
        $industry = $script->industry->name;
        $product = $script->product->name;
        $productDesc = $script->product->description;
        $speechType = $script->speech_type->label();
        $category = $script->speech_type->categoryLabel();
        $formality = $script->formality->label();

        $lines = [
            '## Verkaufssituation',
            "- Branche: {$industry}",
            "- Produkt: {$product}".($productDesc ? " \u{2014} {$productDesc}" : ''),
            "- Kanal: {$category}",
            "- Gespr\u{00E4}chstyp: {$speechType}",
            "- Anrede: {$formality}",
        ];

        return implode("\n", $lines);
    }

    private function kundenprofil(): string
    {
        $script = $this->script;
        $ta = $script->targetAudience;
        $mood = $script->customer_mood;
        $need = $script->customer_need;
        $tone = $script->sales_tone;

        $lines = ['## Kundenprofil'];

        if ($ta) {
            $role = $ta->role?->label() ?? '';
            $age = $ta->age_group?->label() ?? '';
            $persona = $ta->description ?? '';

            $zielgruppe = "Zielgruppe: {$ta->name}";
            if ($role) {
                $zielgruppe .= ", {$role}";
            }
            if ($age) {
                $zielgruppe .= ", {$age}";
            }
            $zielgruppe .= '.';
            $lines[] = $zielgruppe;

            if ($persona) {
                $lines[] = "Persona: {$persona}";
            }
        }

        $lines[] = "Stimmung: {$mood->label()} \u{2014} {$mood->promptInstruction()}";

        if ($need) {
            $lines[] = "Grundbed\u{00FC}rfnis: {$need->label()} \u{2014} {$need->promptHint()}";
        }

        $lines[] = "Ton: {$tone->label()} \u{2014} {$tone->description()}";

        $channelHint = $this->channelHint();
        if ($channelHint) {
            $lines[] = $channelHint;
        }

        return implode("\n", $lines);
    }

    private function kundenpsychologie(): ?string
    {
        if (! $this->kernel) {
            return null;
        }

        $k = $this->kernel;

        $fears = implode(', ', array_slice($k->fears, 0, 3));
        $longings = implode(', ', array_slice($k->longings, 0, 3));
        $tokens = implode('", "', array_slice($k->mirrorTokens, 0, 4));
        $throughline = $k->throughline;

        $text = "## Kundenpsychologie\n\n"
            ."Er hat Angst vor {$fears}. "
            ."Er sehnt sich nach {$longings}. "
            ."In seiner Sprache sagt er \"{$tokens}\". "
            ."Seine innere Linie: {$throughline}.";

        $text .= "\n\n"
            .'Nutze diese Informationen, um die B-Teile lebensnah und '
            .'die C-Teile auf die Sehns\u{00FC}chte ausgerichtet zu formulieren. '
            .'Verwende mindestens ein Wort aus der Kundensprache im B-Teil.';

        return $text;
    }

    private function beliefs(): string
    {
        $script = $this->script;
        $beliefs = $script->beliefs()->with('industry', 'product')->get();

        if ($beliefs->isEmpty()) {
            return '';
        }

        $lines = ['## Kundenbedenken (Beliefs)'];

        foreach ($beliefs as $belief) {
            $layer = $belief->psychological_layer->label();
            $text = $belief->text;
            $folkRule = $belief->reframeFolkRule();

            $thorns = PsychologicalThornMap::extractCoreKeywords($text);
            $thornList = implode(', ', $thorns);

            $lines[] = '';
            $lines[] = "{$layer}: \"{$text}\"";

            if ($folkRule) {
                $lines[] = "  \u{2192} Kompass: \"{$folkRule}\"";
                $lines[] = "  \u{2192} Spiegle das Bedenken und l\u{00F6}se es wertorientiert auf.";
            }

            if (! empty($thorns)) {
                $lines[] = "  \u{2192} Dornen (nicht verwenden!): {$thornList}";
            }
        }

        return implode("\n", $lines);
    }

    private function channelHint(): ?string
    {
        return match ($this->script->speech_type->category()) {
            'telefon' => "Kanal-Hinweis: Am Telefon \u{2014} kurze S\u{00E4}tze, schnell auf den Punkt.",
            'pos' => "Kanal-Hinweis: Pers\u{00F6}nliches Gespr\u{00E4}ch \u{2014} direkter, warmherziger Ton.",
            default => null,
        };
    }

    private function selectExamples(): Collection
    {
        $industryId = $this->script->industry_id;

        $sameIndustry = StageLibraryExample::query()
            ->where('stage_number', 1)
            ->where('industry_id', $industryId)
            ->where('is_premium', true)
            ->inRandomOrder()
            ->limit(1)
            ->get();

        $otherIndustry = StageLibraryExample::query()
            ->where('stage_number', 1)
            ->where('industry_id', '!=', $industryId)
            ->where('is_premium', true)
            ->inRandomOrder()
            ->limit(2 - $sameIndustry->count())
            ->get();

        return $sameIndustry->merge($otherIndustry);
    }

    /**
     * @return array<int, array{role: string, content: string}>
     */
    private function fallbackExamples(): array
    {
        return [
            [
                'role' => 'user',
                'content' => "Generiere 3 Wirklichkeiten f\u{00FC}r einen Versicherungsberater im Erstgespr\u{00E4}ch.",
            ],
            [
                'role' => 'assistant',
                'content' => <<<'EXAMPLE'
{
  "wirklichkeiten": [
    {
      "a": "Ich kann mir gut vorstellen, dass",
      "b": "Sie möglicherweise schon das eine oder andere Angebot verglichen und dabei gemerkt haben, dass die Unterschiede im Kleingedruckten stecken",
      "c": "weil man erst dann wirklich Ruhe im Kopf hat, wenn man weiss, woran man ist",
      "d": "nicht wahr?",
      "belief_reference": null
    },
    {
      "a": "Und ich wäre jetzt auch überhaupt nicht überrascht, wenn",
      "b": "Sie sich schon ein paar Gedanken gemacht haben, was Ihnen bei einer Absicherung wirklich wichtig ist und was eher Beiwerk",
      "c": "denn schliesslich will man ja auf lange Sicht Ruhe und dass alles glatt läuft",
      "d": "oder?",
      "belief_reference": null
    },
    {
      "a": "Vielleicht",
      "b": "sind Sie bereits gespannt, ob wir Ihnen wirklich etwas bieten können, das zu Ihrer Situation passt",
      "c": "und unter Umständen sind wir ja genau der richtige Partner für Sie, wenn wir es schaffen, alle Dinge, die Ihnen wichtig sind, besonders gut zu erfüllen",
      "d": "ist doch so, oder?",
      "belief_reference": null
    }
  ]
}
EXAMPLE,
            ],
        ];
    }
}
