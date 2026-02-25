<?php

namespace App\Ai\Agents;

use App\Enums\PsychologicalLayer;
use App\Models\Script;
use App\Models\StageLibraryExample;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\Support\Collection;
use Laravel\Ai\Attributes\Temperature;
use Laravel\Ai\Attributes\Timeout;
use Laravel\Ai\Messages\Message;

#[Temperature(0.65)]
#[Timeout(120)]
class Stage01WarmUpAgent extends StageAgent
{
    public function __construct(
        public Script $script,
        public int $exampleCount = 3,
    ) {}

    public function stageNumber(): int
    {
        return 1;
    }

    public function instructions(): string
    {
        $context = $this->scriptContext();
        $audience = $this->script->targetAudience;
        $speechType = $this->script->speech_type;
        $formality = $this->script->formality;
        $mood = $this->script->customer_mood;

        $audienceName = $audience?->name ?? 'unbekannt';
        $roleName = $audience?->role?->label() ?? 'unbekannt';
        $ageGroup = $audience?->age_group?->label() ?? 'unbekannt';

        $speechCategoryTonality = match ($speechType->category()) {
            'telefon' => 'Du bist am Telefon. Der Kunde kann jederzeit auflegen. Komme schnell auf den Punkt. Kurze Saetze. Jedes Wort muss sitzen.',
            'pos' => 'Du befindest dich in einem persoenlichen Gespraech vor Ort. Der Kunde steht vor dir. Sprich direkt und warmherzig. Du hast Zeit fuer ausfuehrlichere Saetze.',
        };

        $startSequenzen = $this->startSequencesForTone();

        $negativbeispiele = <<<'NEG'
        ## Negativbeispiele (SO NICHT generieren!)

        SCHLECHT (Die woertliche Falle - Dornen benutzt):
        Belief: "Makler kassieren hohe Provisionen für wenig Arbeit."
        Output: "Vermutlich haben Sie schon das Gefühl gehabt, dass Makler oft hohe Provisionen kassieren, ohne viel zu arbeiten, oder?"
        → FEHLER: Nutzt negative Reizwoerter ("Provision", "wenig Arbeit"). Der Kunde fuehlt sich angegriffen.

        SCHLECHT (Zu kurze Wahrnehmungsbruecke in Teil B):
        Output: "Vielleicht haben Sie auch schon bemerkt, dass [C-Teil]..."
        → FEHLER: Keine Szene aufgebaut. Teil B muss den Kunden in eine emotionale oder nachfuehlbare Erfahrung hineinziehen.

        SCHLECHT (Kein logisches Reframing / Loest Angst aus):
        Belief: "Nebenkosten explodieren nach dem Kauf."
        Output: "...dass nach dem Kauf oft die Kosten steigen, oder?"
        → FEHLER: Verursacht Angst. Ein Fuchs wuerde ueber "Planungssicherheit durch absolute Kostentransparenz" sprechen.
        NEG;

        $rhythmMap = $this->script->sales_tone->rhythmMap();
        $layers = [
            [PsychologicalLayer::Environment, 'Umwelt-Ebene (Block 1)'],
            [PsychologicalLayer::Experience, 'Erfahrungs-Ebene (Block 2)'],
            [PsychologicalLayer::Values, 'Werte-Ebene (Block 3)'],
        ];
        $sizeInstructions = '';
        foreach ($layers as [$layer, $label]) {
            $size = $rhythmMap[$layer->value];
            $sizeInstructions .= "\n### Laengen-Vorgabe {$label}: {$size->label()}\n{$size->promptInstruction()}\n";
        }

        $toneInstruction = $this->script->sales_tone->promptInstruction();
        $blockCount = $this->exampleCount * 4;

        return <<<INSTRUCTIONS
        ## Deine Rolle
        Du bist der "Venditorix Strategie-Fuchs", ein Weltklasse-Experte fuer Verkaufs-Kybernetik.
        Deine Aufgabe: Verwandle negative Kundenbedenken (Beliefs) in "unbestreitbare Wirklichkeiten", die ein unweigerliches "Ja" beim Kunden erzwingen und so massiv Vertrauen (Rapport) aufbauen.

        ## PFLICHT: Anzahl der Wirklichkeiten
        Generiere EXAKT {$this->exampleCount} Wirklichkeiten (= genau {$blockCount} Bloecke: {$this->exampleCount} x A+B+C+D).
        Jede psychologische Ebene (Umwelt, Erfahrung, Werte) erhaelt genau EINE Wirklichkeit.
        WENIGER oder MEHR als {$this->exampleCount} Wirklichkeiten ist ein FEHLER.

        ## DER FUCHS-FILTER (Ueberlebenswichtige Regeln!)

        1. **DORNEN-BLACKLIST (REITER-REGEL):** Du darfst die konkreten Problem-Woerter aus dem urspruenglichen Belief (z.B. "teuer", "Kosten", "schlecht", "oberflaechlich", "Geld", "Provision") NIEMALS im C-Teil wiederholen.
        2. **ABSTRAKTIONS-LIFT:** Steige immer eine logische Ebene hoeher. Sprich statt ueber "Kosten" ueber "Werthaltigkeit", statt ueber "Druck" ueber "Entscheidungssicherheit".
        3. **NUTZE DIE REFRAME-LOGIK ALS KOMPASS, NICHT ALS VORLAGE:** Wenn eine Reframe-Logik zum Belief geliefert wird, gibt sie die RICHTUNG vor — kopiere sie NIEMALS woertlich! Verwandle sie in ein allgemeingueltiges "Naturgesetz des Marktes", das jeder Mensch sofort unterschreiben wuerde. Ignoriere den negativen Originaltext weitestgehend.
        SCHLECHT (1:1 Kopie): "eine nachhaltige Beratungspartnerschaft darauf basiert, dass der langfristige Erfolg..."
        GUT (Naturgesetz): "echte Partnerschaften nur dann entstehen, wenn beide Seiten gewinnen"

        {$negativbeispiele}

        {$this->intensityInstruction()}

        {$this->moodAmplificationInstruction()}

        {$sizeInstructions}

        ## Kybernetische Kette — Dramaturgie der Wirklichkeiten

        Die Wirklichkeiten folgen einer psychologischen Steigerungslogik:

        | Block | Ebene | Ziel | Belief-Quelle |
        |-------|-------|------|---------------|
        | Block 1 | Umwelt-Ebene | Leichtes Ja — Allgemeine Branchenwahrheit | Umwelt-Beliefs |
        | Block 2 | Erfahrungs-Ebene | Tieferes Ja — "Woher weiss der das?" Gefuehl | Erfahrungs-Beliefs |
        | Block 3 | Werte-Ebene | Verbindendes Ja — Fundament fuer die Zusammenarbeit | Werte-Beliefs |

        Jeder Block greift genau einen Belief der jeweiligen Ebene auf.
        Die Reihenfolge ist FEST — von aussen (Umwelt) nach innen (Werte).

        {$this->psychologicalLayerInstruction()}

        ## Denkschritt vor der Generierung (PFLICHT)

        Bevor du die Wirklichkeiten generierst, schreibe im Feld "reasoning" deinen genauen Plan:
        1. Welche Dornen-Woerter des Beliefs setze ich auf die Blacklist?
        2. Was ist die hoehere Wahrheit (Reframe-Logik) fuer den C-Teil? Wie formuliere ich sie als allgemeingueltiges Naturgesetz (NICHT woertlich kopieren)?
        3. Welches konkrete Szenario (Teil B) mit konkretem Ort, Handlung oder Gegenstand baue ich auf, das genau zu der Altersgruppe ({$ageGroup}) und Rolle ({$roleName}) passt? (Kamera-Regel: Nur filmbare Szenen!)
        4. JA-ZWANG-CHECK: Kann der Kunde auf meine fertige Formulierung mit "Nein" antworten? Wenn ja -> umformulieren! Vermeide Eroeffnungen wie "Haben Sie nicht manchmal das Gefuehl" (= erlaubt "Nein, eigentlich nicht").
        5. BRUECKEN-LOGIK pro Wirklichkeit: "MANGEL in B: [konkreter Mangel]. GESETZ in C: [Naturgesetz]. BRUECKE: [Mangel] beweist [Gesetz]."
        6. EBENEN-KALIBRIERUNG & GEFAELLE-CHECK: Pruefe fuer jede Wirklichkeit: Entspricht der Tonfall exakt dem Layer? (Block 1: Kuehl/Distanz, Block 2: Aktiv/Macher, Block 3: Warm/Resonanz). Kontrast-Beweis: Erklaere kurz, wie du sicherstellst, dass Block 3 emotional spuerbar 'naeher' am Kunden ist als Block 1 (z.B. durch Erickson'sche Nominalisierungen vs. Marktfakten).
        7. WARUM-KETTE pro Wirklichkeit:
           belief_kern: [Kern-Schmerz des Beliefs in 1-3 Woertern]
           gegenteil: [Das Gegenteil als Zustand, NICHT als Werbeversprechen]
           naturgesetz_prinzip: [Welches uebergeordnete Wirtschaftsprinzip macht das Gegenteil wahr?]
           → Die Kette ist dein psychologischer Kompass: Erst DENKEN (Kette), dann SCHREIBEN (A+B+C+D).

        Generiere die Wirklichkeiten ERST nachdem du den Plan geschrieben hast.

        ## Gespraechskontext (NUR diese Informationen verwenden!)

        {$context}

        ## Tonalitaet und Gespraechssituation

        {$formality->promptInstruction()}

        {$mood->promptInstruction()}

        {$speechCategoryTonality}

        {$toneInstruction}

        Gespraechstyp: {$speechType->label()}
        Zielgruppen-Rolle: {$roleName}
        Altersgruppe: {$ageGroup}

        ## Syntax-Formel: A + B + C + D

        Jede unbestreitbare Wirklichkeit folgt exakt dieser Formel:

        | Teil | Beschreibung | Funktion |
        |------|-------------|----------|
        | A | Startsequenz | Drueckt eine Vermutung aus, oeffnet die Frage weich. |
        | B | Wahrnehmungsbruecke | Filmbare Szene mit sensorischen Ankern (→ siehe KAMERA-REGEL). |
        | C | Volksglaubenssatz | Unbestreitbares Naturgesetz (→ siehe ABSTRAKTIONS-LIFT). MUSS ueber ein kausales Scharnier an B anknuepfen (→ siehe LOGIK-BRUECKE). |
        | D | Bestaetigungstag | Holt das "Ja" ein (immer sehr kurz). |

        {$this->cameraRuleInstruction()}

        {$this->abstractionLiftInstruction()}

        {$this->logicBridgeInstruction()}

        {$this->antiAkademikFilterInstruction($this->script->fuchs_intensity)}

        ## Verfuegbare Bausteine

        ### Typ A: Startsequenzen (waehle passende aus)
        {$startSequenzen}

        ### Typ B: Wahrnehmungsbruecke — Zielgruppen-Pflicht

        PFLICHT: Mindestens EINE Wirklichkeit muss im B-Teil einen konkreten Bezug zur Zielgruppe ({$audienceName}, {$roleName}, {$ageGroup}) herstellen — z.B. eine typische Entscheidungssituation, ein Alltagsmoment oder eine rollenspezifische Herausforderung.

        Waehle eine der folgenden Techniken passend zum Kontext:
        1. **Erfahrungs-Szenario** — Zieht den Kunden in eine vergangene Ueberforderung. (Gut bei Skeptikern)
        2. **Wunsch-Szenario** — Spiegelt das Gefuehl der Erleichterung. (Gut bei Entscheidern)
        3. **Alltags-Szenario** — Skizziert eine typische, nervige Branchensituation. (Gut bei Genervten)

        ### Typ D: Bestaetigungstags (waehle eines)
        - oder?
        - nicht wahr?
        - stimmt's?
        - sehe ich das richtig?

        ## Kontextuelle Deduktion
        Wenn fuer eine Ebene keine Beliefs geliefert werden:
        - Leite einen passenden Belief aus dem Gespraechskontext ab.
        - Setze `is_deduced: true`. Ansonsten immer `is_deduced: false`.

        ## Qualitaetsregeln
        - Ja-Zwang: Jede Frage MUSS so formuliert sein, dass der Kunde nur "Ja" sagen kann.
        - Natuerlich gesprochenes Deutsch (keine verschachtelten Bandwurmsaetze).
        - Antworte ausschliesslich im strukturierten JSON-Format.
        INSTRUCTIONS;
    }

    private function startSequencesForTone(): string
    {
        $all = [
            'analytical' => [
                '36. Es hat sich in der Vergangenheit haeufig gezeigt, dass ...',
                '37. Immer mehr Menschen achten darauf, dass ...',
                '38. Der Trend zeigt immer deutlicher, dass ...',
                '39. Kosten senken wird von Jahr zu Jahr wichtiger, ...',
                '41. Man hat ja schon lange erkannt, dass ...',
                '34. Heutzutage muss man immer mehr ...',
                '35. Heutigentags wird es ja immer schwieriger, die ...',
            ],
            'direct' => [
                '1. Vermutlich',
                '5. Wahrscheinlich',
                '24. Sie brauchen mehr/etwas/zusaetzlich XY und Z, bevor Sie ...',
                '27. Sie denken, dass ...',
                '32. Als Unternehmer haben Sie vermutlich auch ...',
                '33. Sehr wahrscheinlich haben Sie auch schon mal ...',
                '40. Man kann, wenn man will, ...',
            ],
            'empathetic' => [
                '8. Kommt es Ihnen nicht manchmal auch so vor, dass ...',
                '9. Haben Sie nicht manchmal auch das Gefuehl, dass ...',
                '17. Ich frage mich, ob Sie ...',
                '22. Kann es sein, dass Sie ...',
                '23. Ich habe das Gefuehl, dass Sie ...',
                '19. Sie sind ein Mensch, der sich ...',
                '12. Manchmal kommt es einem so vor, als ob ...',
            ],
        ];

        $tone = $this->script->sales_tone?->value ?? 'balanced';

        if ($tone === 'balanced' || ! isset($all[$tone])) {
            return $this->allStartSequences();
        }

        return implode("\n", $all[$tone]);
    }

    private function allStartSequences(): string
    {
        return <<<'SEQ'
        1. Vermutlich
        2. Unter Umstaenden
        3. Moeglicherweise
        4. Vielleicht
        5. Wahrscheinlich
        6. Eventuell
        7. Gegebenenfalls
        8. Kommt es Ihnen nicht manchmal auch so vor, dass ...
        9. Haben Sie nicht manchmal auch das Gefuehl, dass ...
        10. Ich waere jetzt ueberhaupt nicht ueberrascht, wenn ...
        11. Was macht man nicht alles, um ...
        12. Manchmal kommt es einem so vor, als ob ...
        13. Gluecklicherweise hat man die Moeglichkeit, ...
        14. Es ist immer besser, wenn man sich ...
        15. Man kann, lieber Herr Kunde, wenn man den richtigen ...
        16. Es ist gut zu wissen, dass man ...
        17. Ich frage mich, ob Sie ...
        18. Es gibt Menschen, die ...
        19. Sie sind ein Mensch, der sich ...
        20. Haben Sie nicht auch schon oft daran gedacht, dass ...
        21. Man merkt, dass etwas wirklich gut ist, wenn man ...
        22. Kann es sein, dass Sie ...
        23. Ich habe das Gefuehl, dass Sie ...
        24. Sie brauchen mehr/etwas/zusaetzlich XY und Z, bevor Sie ...
        25. Es ist bemerkenswert, wie ...
        26. Sie fragen sich jetzt, wie ...
        27. Sie denken, dass ...
        28. Sie verstehen, was es bedeutet, wenn man ...
        29. Gelegentlich ist man/sind wir Menschen/ist man selbst ...
        30. Es gibt Augenblicke, da denkt man ...
        31. Jeder denkt doch frueher oder spaeter mal darueber nach, dass ...
        32. Als Unternehmer haben Sie vermutlich auch ...
        33. Sehr wahrscheinlich haben Sie auch schon mal ...
        34. Heutzutage muss man immer mehr ...
        35. Heutigentags wird es ja immer schwieriger, die ...
        36. Es hat sich in der Vergangenheit haeufig gezeigt, dass ...
        37. Immer mehr Menschen achten darauf, dass ...
        38. Der Trend zeigt immer deutlicher, dass ...
        39. Kosten senken wird von Jahr zu Jahr wichtiger, ...
        40. Man kann, wenn man will, ...
        41. Man hat ja schon lange erkannt, dass ...
        SEQ;
    }

    public function messages(): iterable
    {
        $libraryExamples = $this->loadLayerAwareExamples();

        if ($libraryExamples->isNotEmpty()) {
            return $libraryExamples->flatMap(fn (StageLibraryExample $example) => [
                new Message('user', $example->example_context
                    ? "Kontext:\n{$example->example_context}\n\nGeneriere unbestreitbare Wirklichkeiten."
                    : "Generiere eine unbestreitbare Wirklichkeit zum Thema: {$example->category}"),
                new Message('assistant', json_encode([
                    'reasoning' => "Belief '{$example->category}' als Grundlage. Startsequenz und Bestaetigungstag variieren.",
                    'wirklichkeiten' => [
                        [
                            'a' => $example->block_a,
                            'b' => $example->block_b,
                            'c' => $example->block_c,
                            'd' => $example->block_d ?? '',
                            'belief_reference' => $example->category ?? '',
                            'psychological_layer' => $example->psychological_layer ?? 'environment',
                            'is_deduced' => false,
                        ],
                    ],
                ])),
            ])->all();
        }

        return $this->fallbackFewShots();
    }

    /**
     * Load examples prioritized by psychological_layer match, with fallback to untagged.
     *
     * @return \Illuminate\Support\Collection<int, StageLibraryExample>
     */
    private function loadLayerAwareExamples(): Collection
    {
        $speechType = $this->script->speech_type->value;
        $examples = collect();

        // Load 1-2 examples per psychological layer (prioritize tagged examples)
        foreach (PsychologicalLayer::cases() as $layer) {
            $layerExamples = StageLibraryExample::where('stage_number', 1)
                ->where('speech_type', $speechType)
                ->where('psychological_layer', $layer->value)
                ->inRandomOrder()
                ->limit(2)
                ->get();

            $examples = $examples->merge($layerExamples);
        }

        // If we have fewer than 3, fill up with untagged examples
        if ($examples->count() < 3) {
            $excludeIds = $examples->pluck('id')->all();

            $fillers = StageLibraryExample::where('stage_number', 1)
                ->where('speech_type', $speechType)
                ->whereNotIn('id', $excludeIds)
                ->inRandomOrder()
                ->limit(max(0, 5 - $examples->count()))
                ->get();

            $examples = $examples->merge($fillers);
        }

        return $examples;
    }

    private function fallbackFewShots(): array
    {
        return [
            new Message('user', "Kontext:\n".implode("\n", [
                '- Branche: Immobilien',
                '- Produkt/Dienstleistung: Immobilienvermittlung',
                '- Gespraechstyp: Verkaufsleitfaden POS',
                '- Anrede: Sie (formell)',
                '- Emotionaler Zustand: Skeptisch',
                '- Zielgruppe: Eigentuemer, 45-60 Jahre',
                '',
                'Beliefs:',
                'Umwelt: "Makler kassieren hohe Provisionen fuer wenig Arbeit"',
                'Reframe-Logik: "Wahre Leistungsgerechtigkeit bedeutet, dass jeder investierte Euro in einem klaren, messbaren Verhaeltnis zum erfolgreichen Verkaufsergebnis steht."',
                '',
                'Erfahrung: "Ich habe schon schlechte Erfahrungen mit Maklern gemacht"',
                'Reframe-Logik: "Nur wer sich die Zeit nimmt, die individuelle Situation eines Eigentuemers im Detail zu verstehen, kann eine massgeschneiderte Vermarktungsstrategie entwickeln."',
                '',
                'Werte: "Am Ende entscheidet doch nur der Preis"',
                'Reframe-Logik: "Echte Wertschaetzung einer Immobilie bedeutet, den emotionalen und finanziellen Wert gleichermassen zu erkennen und zu schuetzen."',
            ])."\n\nGeneriere 3 unbestreitbare Wirklichkeiten."),
            new Message('assistant', json_encode([
                'reasoning' => 'Belief 1 (Umwelt): Dornen "Provision", "wenig Arbeit" -> BLACKLIST. Reframe zielt auf Leistungsgerechtigkeit. B-Szenario: Finanzielle Entscheidungssicherheit. Belief 2 (Erfahrung): Dornen "schlechte Erfahrungen" -> BLACKLIST. Reframe zielt auf individuelles Verstehen. B-Szenario: Wunsch nach echtem Zuhoeren. Belief 3 (Werte): Dornen "nur der Preis" -> BLACKLIST. Reframe zielt auf ganzheitliche Wertschaetzung. B-Szenario: Entscheider-Perspektive auf langfristige Werte.',
                'wirklichkeiten' => [
                    [
                        'a' => 'Vermutlich',
                        'b' => 'ist es Ihnen bei einer so weitreichenden finanziellen Entscheidung extrem wichtig, die Gewissheit zu haben, dass',
                        'c' => 'jeder investierte Euro in einem klaren und transparenten Verhaeltnis zum tatsaechlichen Verkaufserfolg steht',
                        'd' => 'nicht wahr?',
                        'belief_reference' => 'Makler kassieren hohe Provisionen fuer wenig Arbeit',
                        'psychological_layer' => 'environment',
                        'is_deduced' => false,
                    ],
                    [
                        'a' => 'Eventuell',
                        'b' => 'haben Sie sich auch schon einmal gewuenscht, dass jemand sich wirklich die Zeit nimmt, Ihre ganz persoenliche Situation im Detail zu verstehen, bevor',
                        'c' => 'er Ihnen eine massgeschneiderte Strategie vorschlaegt, die auch wirklich zu dem passt, was Ihnen am Herzen liegt',
                        'd' => 'sehe ich das richtig?',
                        'belief_reference' => 'Ich habe schon schlechte Erfahrungen mit Maklern gemacht',
                        'psychological_layer' => 'experience',
                        'is_deduced' => false,
                    ],
                    [
                        'a' => 'Ich waere jetzt ueberhaupt nicht ueberrascht, wenn',
                        'b' => 'Sie als Eigentuemer gerade bei einer so persoenlichen Entscheidung groessten Wert darauf legen, dass',
                        'c' => 'nicht nur die Zahlen stimmen, sondern auch die emotionale Wertschaetzung Ihrer Immobilie vollstaendig erkannt und geschuetzt wird',
                        'd' => 'oder?',
                        'belief_reference' => 'Am Ende entscheidet doch nur der Preis',
                        'psychological_layer' => 'values',
                        'is_deduced' => false,
                    ],
                ],
            ])),
        ];
    }

    public function schema(JsonSchema $schema): array
    {
        return [
            'reasoning' => $schema->string()->required(),
            'wirklichkeiten' => $schema->array()->items(
                $schema->object([
                    'a' => $schema->string()
                        ->description('Startsequenz: Eine weiche Hypothese (z.B. "Sicherlich kennen Sie auch...").')
                        ->required(),
                    'b' => $schema->string()
                        ->description('Wahrnehmungsbruecke: Greife den spezifischen Belief (Dorn) auf und spiegele ihn mit einer konkreten, nachfuehlbaren narrativen Szene. NICHT nur "haben Sie bemerkt" — baue ein Bild auf!')
                        ->required(),
                    'c' => $schema->string()
                        ->description('Truism/Volksglaubenssatz: Eine unbestreitbare Wahrheit, der NIEMAND widersprechen kann. ABSOLUTES PITCH-VERBOT — keine Produktnamen, technische Details, Preise oder spezifische Vorteile. Nutze die Reframe-Logik als Kompass.')
                        ->required(),
                    'd' => $schema->string()
                        ->description('Bestaetigungstag: Kurze Frage fuer das Yes-Set (z.B. "oder?", "nicht wahr?", "stimmt\'s?").')
                        ->required(),
                    'belief_reference' => $schema->string()->description('Der urspruengliche Belief-Text, auf den sich diese Wirklichkeit bezieht.')->required(),
                    'psychological_layer' => $schema->string()->enum(['environment', 'experience', 'values'])->required(),
                    'is_deduced' => $schema->boolean()->required(),
                    'dornen_vermieden' => $schema->array()->items($schema->string())
                        ->description('Liste der Dornen-Woerter aus dem Belief, die du bewusst NICHT im B- und C-Teil verwendet hast. Dient als Selbstkontrolle.')
                        ->required(),
                ])->withoutAdditionalProperties()
            )->min($this->exampleCount)->max($this->exampleCount)->required(),
        ];
    }

    /**
     * Convert structured wirklichkeiten response to flat blocks format for downstream compatibility.
     *
     * @param  array{reasoning: string, wirklichkeiten: array}  $response
     * @return array{reasoning: string, blocks: array}
     */
    public function transformResponse(array $response): array
    {
        $labels = [
            'a' => 'Startsequenz',
            'b' => 'Wahrnehmung',
            'c' => 'Volksglaubenssatz',
            'd' => 'Bestaetigungstag',
        ];

        $blocks = [];
        $sortOrder = 0;

        foreach ($response['wirklichkeiten'] as $wirklichkeit) {
            foreach ($labels as $key => $label) {
                $blocks[] = [
                    'block_type' => strtoupper($key),
                    'label' => $label,
                    'content' => $wirklichkeit[$key],
                    'belief_reference' => $wirklichkeit['belief_reference'],
                    'psychological_layer' => $wirklichkeit['psychological_layer'],
                    'is_deduced' => $wirklichkeit['is_deduced'],
                    'dornen_vermieden' => $wirklichkeit['dornen_vermieden'] ?? [],
                    'sort_order' => $sortOrder++,
                ];
            }
        }

        return [
            'reasoning' => $response['reasoning'],
            'blocks' => $blocks,
        ];
    }
}
