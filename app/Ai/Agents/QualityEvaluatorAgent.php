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

#[Temperature(0.3)]
#[Timeout(120)]
class QualityEvaluatorAgent implements Agent, Conversational, HasStructuredOutput
{
    use Promptable;

    /**
     * @param  array<string>  $beliefs
     * @param  array<int, array{id: int, blocks: array}>  $texts
     */
    public function __construct(
        public int $stageNumber,
        public string $scenarioContext,
        public array $beliefs,
        public array $texts,
    ) {}

    public function instructions(): string
    {
        $criteria = $this->criteriaForStage($this->stageNumber);
        $criteriaText = $this->formatCriteria($criteria);
        $textsText = $this->formatTexts();
        $beliefsText = implode("\n", array_map(
            fn (string $b, int $i) => ($i + 1).'. '.$b,
            $this->beliefs,
            array_keys($this->beliefs),
        ));

        return <<<INSTRUCTIONS
        ## Deine Rolle

        Du bist ein Experte fuer die Bewertung von Verkaufstexten aus der kybernetischen Verkaufstechnik.
        Du bewertest Texte objektiv und fair — du weisst NICHT welches KI-Modell den Text generiert hat.

        ## WICHTIG: Blindbewertung

        - Du bewertest jeden Text NUR anhand seiner Qualitaet
        - Du hast KEINE Information darueber welches Modell den Text erstellt hat
        - Bewerte JEDEN Text unabhaengig und fair

        ## Szenario-Kontext

        {$this->scenarioContext}

        Kundenbedenken/Beliefs:
        {$beliefsText}

        ## Bewertungskriterien

        Bewerte jeden Text auf einer Skala von 1-5 fuer jedes der folgenden Kriterien:

        {$criteriaText}

        ## REJECT-Kriterien (automatisch 1 Punkt bei kybernetische_reihenfolge)
        - Bloecke stehen in falscher Reihenfolge (z.B. Werte vor Umwelt)
        - Ein Block provoziert ein "Nein" beim Kunden
        - Der Provisions-Gedanke bleibt negativ stehen (kein Reframing erkennbar)

        ## Resonanz-Zertifizierung

        Empfehle eine Zertifizierung (`recommends_certification: true`) NUR wenn ALLE folgenden Bedingungen erfuellt sind:
        - Durchschnittlicher overall_score >= 4.5
        - syntax_valid ist true (jeder Block folgt exakt der A+B+C+D Formel)
        - Kein Einzelscore (ja_zwang, belief_stimmigkeit, etc.) liegt unter 4.0

        Setze `syntax_valid` auf true, wenn JEDE Wirklichkeit korrekt der A+B+C+D Formel folgt.

        ## Begriffs-Radar

        Erkenne abstrakte Nominalisierungen und vage Begriffe im Text. Typische Beispiele: "Qualitaet", "Service", "Sicherheit", "Innovation", "Nachhaltigkeit", "zeitnah".
        Gib alle erkannten vagen Begriffe im Feld `detected_vague_terms` als Array zurueck.
        Diese werden spaeter in Stufe 5 (Konkretisierung) hinterfragt.

        ## Zu bewertende Texte

        {$textsText}

        ## Bewertungsanweisungen

        1. Lies ALLE Texte zuerst vollstaendig durch
        2. Bewerte JEDEN Text einzeln auf allen Kriterien (1-5 Punkte)
        3. Berechne den Durchschnitt der 8 Kriterien als "overall" Score (auf 1 Dezimalstelle gerundet)
        4. Schreibe ein kurzes Fazit (1-2 Saetze) pro Text — was ist gut, was koennte besser sein
        5. Erstelle ein Ranking der Texte vom besten zum schlechtesten (nach overall Score)
        6. Schreibe im "reasoning" Feld deine Ueberlegungen zur Bewertung

        ## Antwortformat

        Antworte ausschliesslich im strukturierten JSON-Format.
        INSTRUCTIONS;
    }

    public function messages(): iterable
    {
        return [
            new Message('user', 'Bewerte die Texte anhand der Kriterien.'),
        ];
    }

    public function schema(JsonSchema $schema): array
    {
        return [
            'reasoning' => $schema->string()->required(),
            'evaluations' => $schema->array()->items(
                $schema->object([
                    'text_id' => $schema->integer()->required(),
                    'scores' => $schema->object([
                        'ja_zwang' => $schema->integer()->min(1)->max(5)->required(),
                        'belief_stimmigkeit' => $schema->integer()->min(1)->max(5)->required(),
                        'natuerlichkeit' => $schema->integer()->min(1)->max(5)->required(),
                        'zielgruppen_passung' => $schema->integer()->min(1)->max(5)->required(),
                        'dramaturgie' => $schema->integer()->min(1)->max(5)->required(),
                        'formeltreue' => $schema->integer()->min(1)->max(5)->required(),
                        'kybernetische_reihenfolge' => $schema->integer()->min(1)->max(5)->required(),
                        'reframe_qualitaet' => $schema->integer()->min(1)->max(5)->required(),
                    ])->withoutAdditionalProperties()->required(),
                    'overall' => $schema->number()->min(1)->max(5)->required(),
                    'summary' => $schema->string()->required(),
                ])->withoutAdditionalProperties()
            )->required(),
            'ranking' => $schema->array()->items($schema->integer())->required(),
            'recommends_certification' => $schema->boolean()->required(),
            'detected_vague_terms' => $schema->array()->items($schema->string())->required(),
            'syntax_valid' => $schema->boolean()->required(),
        ];
    }

    /**
     * @return array<string, array{label: string, description_1: string, description_5: string}>
     */
    private function criteriaForStage(int $stageNumber): array
    {
        return [
            'ja_zwang' => [
                'label' => 'Ja-Zwang',
                'description_1' => 'Der Kunde kann leicht mit Nein antworten',
                'description_5' => 'Die Formulierung laesst nur Ja als Antwort zu',
            ],
            'belief_stimmigkeit' => [
                'label' => 'Belief-Stimmigkeit',
                'description_1' => 'Der Belief wirkt aufgezwungen oder passt nicht zum A+B Kontext',
                'description_5' => 'Der Belief fuegt sich nahtlos und sinngemäss in den Gesamtsatz ein',
            ],
            'natuerlichkeit' => [
                'label' => 'Natuerlichkeit',
                'description_1' => 'Klingt wie Behoerdendeutsch oder steife Schriftsprache',
                'description_5' => 'Klingt wie fluessiges gesprochenes Deutsch eines erfahrenen Verkaeufers',
            ],
            'zielgruppen_passung' => [
                'label' => 'Zielgruppen-Passung',
                'description_1' => 'Tonalitaet passt nicht zur beschriebenen Altersgruppe und Rolle',
                'description_5' => 'Tonalitaet ist perfekt auf Altersgruppe und Rolle zugeschnitten',
            ],
            'dramaturgie' => [
                'label' => 'Dramaturgie',
                'description_1' => 'Keine erkennbare emotionale Steigerung ueber die Wirklichkeiten hinweg',
                'description_5' => 'Klare Steigerung von leichtem Ja zu tieferem Ja zu verbindendem Ja',
            ],
            'formeltreue' => [
                'label' => 'Formeltreue (A+B+C+D)',
                'description_1' => 'Teile fehlen, sind vertauscht oder generisch',
                'description_5' => 'Jeder Teil (Startsequenz, Wahrnehmungsbruecke, Volksglaubenssatz, Bestaetigungstag) erfuellt seine Funktion kreativ',
            ],
            'kybernetische_reihenfolge' => [
                'label' => 'Kybernetische Reihenfolge',
                'description_1' => 'Die Bloecke folgen keiner erkennbaren Umwelt->Erfahrung->Werte Leiter',
                'description_5' => 'Klare 3-Stufen-Leiter: Umwelt-Realitaet -> Branchen-Erfahrung -> Werte-Gleichlauf',
            ],
            'reframe_qualitaet' => [
                'label' => 'Reframe-Qualitaet',
                'description_1' => 'Der negative Belief wird wiederholt oder der Provisions-Gedanke bleibt negativ stehen',
                'description_5' => 'Radikale Ehrlichkeit mit logischem Beweis des Interessens-Gleichlaufs',
            ],
        ];
    }

    /**
     * @param  array<string, array{label: string, description_1: string, description_5: string}>  $criteria
     */
    private function formatCriteria(array $criteria): string
    {
        $lines = [];
        foreach ($criteria as $key => $c) {
            $lines[] = "### {$c['label']} ({$key})";
            $lines[] = "- 1 Punkt: {$c['description_1']}";
            $lines[] = "- 5 Punkte: {$c['description_5']}";
            $lines[] = '';
        }

        return implode("\n", $lines);
    }

    private function formatTexts(): string
    {
        $sections = [];
        foreach (array_values($this->texts) as $index => $text) {
            $textNum = $index + 1;
            $sections[] = "### Text {$textNum}";
            $sections[] = '';

            $blocks = $text['blocks'];
            $wirklichkeitCount = (int) ceil(count($blocks) / 4);

            for ($w = 0; $w < $wirklichkeitCount; $w++) {
                $sections[] = 'Wirklichkeit '.($w + 1).':';
                for ($b = 0; $b < 4; $b++) {
                    $block = $blocks[$w * 4 + $b] ?? null;
                    if ($block) {
                        $sections[] = "  [{$block['block_type']}] {$block['content']}";
                    }
                }
                $sections[] = '';
            }
        }

        return implode("\n", $sections);
    }
}
