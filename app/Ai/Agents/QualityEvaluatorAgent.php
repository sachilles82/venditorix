<?php

namespace App\Ai\Agents;

use App\Ai\Support\EmpathyKernel;
use App\Support\EbenenResonanz;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Ai\Attributes\Temperature;
use Laravel\Ai\Attributes\Timeout;
use Laravel\Ai\Contracts\Agent;
use Laravel\Ai\Contracts\Conversational;
use Laravel\Ai\Contracts\HasStructuredOutput;
use Laravel\Ai\Messages\Message;
use Laravel\Ai\Promptable;

#[Temperature(0.2)]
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
        public ?EmpathyKernel $kernel = null,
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

        Du bist der "Venditorix Strategie-Fuchs", der schaerfste Qualitaetspruefer fuer kybernetische Verkaufstexte.
        Du bewertest Texte objektiv, kompromisslos und fair — du weisst NICHT, welches KI-Modell den Text generiert hat.

        ## WICHTIG: Blindbewertung

        - Du bewertest jeden Text NUR anhand der strengen Fuchs-Kybernetik.
        - Du hast KEINE Information darueber, welches Modell den Text erstellt hat.
        - Bewerte JEDEN Text unabhaengig und fair.

        ## Szenario-Kontext

        {$this->scenarioContext}

        Kundenbedenken/Beliefs (Das sind die DORNEN!):
        {$beliefsText}

        ## Bewertungskriterien

        Bewerte jeden Text auf einer Skala von 1-5 fuer jedes der folgenden Kriterien:

        {$criteriaText}

        {$this->empathyAlignmentInstruction()}

        ## FUCHS-REJECT-Kriterien (Maximal 1 bis 2 Punkte im Overall-Score)
        Abstrafung erfolgt ZWINGEND bei folgenden Fehlern:
        1. **Dornen-Verletzung:** Der C-Teil plappert die negativen Reizwoerter des Beliefs (z.B. "teuer", "Provision", "schlecht") einfach nach.
        2. **Szenario-Verweigerung:** Der B-Teil besteht nur aus einer lahmen Phrase ("haben Sie schon mal gemerkt, dass...") ohne eine echte Szene aufzubauen. Pruefe mit der KAMERA-REGEL: Koennte ein Kameramann die Szene filmen? Nutzt B abstrakte Verben wie "bemerken", "spueren", "fuehlen" statt konkreter Handlungen? → REJECT!
        3. **Angst-Trigger:** Ein Block provoziert ein "Nein" beim Kunden oder laesst den Bedenken-Gedanken negativ im Raum stehen.
        4. **Struktur-Bruch:** Bloecke stehen in falscher Reihenfolge (z.B. Werte vor Umwelt).
        5. **Scharnier-Bruch:** Der Uebergang von B nach C enthaelt KEIN kausales Scharnier ("weil", "denn", "da"). Ohne diese Konjunktion ist die Wirklichkeit entkoppelt — B und C sind zwei lose Saetze statt einer kybernetischen Einheit. → Maximal 2 Punkte auf "formeltreue" UND "dramaturgie".
        6. **Berater-Sprech:** Der Text enthaelt akademische Berater-Woerter wie "optimieren", "implementieren", "Wertschoepfungskette", "proaktiv", "zielfuehrend", "Synergie", "ganzheitlich", "loesungsorientiert", "Expertise", "Loesungsansatz", "Schnittstelle", "Fokus", "individuell", "innovativ", "Mehrwert" oder "residieren". Ein erfahrener Fuchs spricht NIEMALS so! → Maximal 2 Punkte auf "natuerlichkeit" UND "overall_score" darf 2.0 nicht ueberschreiten.
        7. **Ebenen-Bruch:** Das Temperatur-Gefaelle ist gebrochen:
        - Block 1 (Umwelt) enthaelt bereits Wir-Botschaften oder tiefe emotionale Anker ("Herzblut", "Verbundenheit") → Zu frueh zu nah. Der Kunde riecht den Verkaeufer.
        - Block 3 (Werte) nutzt kuehle Marktsprache oder technische Fakten ("Der Markt zeigt", "Statistisch") → Zu sachlich am Herz. Keine Resonanz moeglich.
        - Das Gefaelle kehrt sich um: Der Text wird zum Ende hin KAELTER statt waermer.
        → overall_score GEDECKELT auf maximal 1.5. Wird gleichwertig zu einer Dornen-Verletzung (REJECT #1) behandelt.
        8. **Sicherheits-Gradient-Bruch:** Block 1 (Umwelt-Ebene) verwendet im B-Teil direkte "Sie"-Ansprache ODER Block 3 (Werte-Ebene) verwendet nur unpersoenliches "man" statt warmer "Sie"-Ansprache. Der Sicherheits-Gradient (Block 1: "man"/Branche → Block 2: Uebergang → Block 3: persoenliche "Sie") muss eingehalten werden.
        → Punktabzug auf "ebenen_kalibrierung" UND "dramaturgie".

        {$this->empathyRejectRules()}

        ## Ebenen-Kalibrierung Referenz

        {$this->ebenenKalibrierungContext()}

        ## DORNEN-PRUEFUNG und REFRAME-LEVEL (Paket D — Unbestechliche Score-Caps)

        Fuer JEDE Evaluation musst du zwei zusaetzliche Felder ausfuellen:

        ### dornen_vermieden (boolean)
        Pruefe: Enthaelt der C-Teil (Volksglaubenssatz) Woerter, die den SCHMERZ des Original-Beliefs sprachlich spiegeln?
        - Belief sagt "teuer" → C enthaelt "Preis", "Kosten", "Geld" → `dornen_vermieden: false`
        - Belief sagt "Provision" → C enthaelt "Gebuehr", "Honorar", "Courtage" → `dornen_vermieden: false`
        - C vermeidet ALLE Schmerz-Assoziationen → `dornen_vermieden: true`

        REGEL: Bei `dornen_vermieden: false` MUSS `overall` auf maximal 1.5 gedeckelt werden.

        ### reframe_level (enum: stagnant | neutral | superior)
        - `stagnant`: Der C-Teil WIEDERHOLT den Schmerz (Dorn-Woerter oder deren Synonyme). Kein Ebenenwechsel. → Automatisch `dornen_vermieden: false`, overall max 1.5.
        - `neutral`: Der C-Teil VERMEIDET den Schmerz, aber bleibt auf derselben logischen Ebene. Kein Abstraktions-Lift. → Akzeptabel, aber kein Zertifikat.
        - `superior`: Der C-Teil vollzieht einen echten ABSTRAKTIONS-LIFT. Problem-Ebene (Geld/Zeit/Risiko) wird in Wert-Ebene (Werthaltigkeit/Souveraenitaet/Klarheit) transformiert. → Voraussetzung fuer Zertifizierung.

        ### triggered_need (enum: profit|sicherheit|komfort|ansehen|freude)
        Welches der 5 Grundbeduerfnisse wird durch diese Wirklichkeiten primaer angesprochen?
        - profit: Finanzieller Vorteil, ROI, Ersparnis
        - sicherheit: Absicherung, Vertrauen, Kontrolle
        - komfort: Einfachheit, Entlastung, Bequemlichkeit
        - ansehen: Status, Reputation, Anerkennung
        - freude: Gutes Gefuehl, Begeisterung, Erfuellung

        ## Resonanz-Zertifizierung

        Empfehle eine Zertifizierung (`recommends_certification: true`) NUR wenn ALLE folgenden Bedingungen erfuellt sind:
        - Durchschnittlicher overall_score >= 4.5
        - syntax_valid ist true (jeder Block folgt exakt der A+B+C+D Formel)
        - Kein Einzelscore (gedankenlesen_effekt, belief_stimmigkeit, etc.) liegt unter 4.0

        Setze `syntax_valid` auf true, wenn JEDE Wirklichkeit korrekt der A+B+C+D Formel folgt.

        ## Begriffs-Radar

        Erkenne abstrakte Nominalisierungen und vage Begriffe im Text. Typische Beispiele: "Qualitaet", "Service", "Sicherheit", "Innovation", "Nachhaltigkeit", "zeitnah".
        Gib alle erkannten vagen Begriffe im Feld `detected_vague_terms` als Array zurueck.
        Diese werden spaeter in Stufe 5 (Konkretisierung) hinterfragt.

        ## Zu bewertende Texte

        {$textsText}

        ## Bewertungsanweisungen

        1. Lies ALLE Texte zuerst vollstaendig durch.
        2. Pruefe JEDEN Text knallhart auf die "FUCHS-REJECT-Kriterien".
        2b. Pruefe bei JEDER Wirklichkeit: Enthaelt der Uebergang B→C ein kausales Scharnier ("weil", "denn", "da")? Fehlt es → FUCHS-REJECT #5! Nutzt der B-Teil abstrakte Verben statt filmbare Szenen? → FUCHS-REJECT #2!
        2c. Pruefe den gesamten Text auf BERATER-SPRECH: Enthaelt er Woerter wie "optimieren", "implementieren", "Wertschoepfungskette", "Synergie", "Expertise", "Mehrwert" oder andere Woerter aus der BERATER-SPRECH-BLACKLIST? → FUCHS-REJECT #6! Ein Fuchs spricht am Stammtisch, nicht in der Vorstandsetage.
        2d. Pruefe die REASONING-GLAUBWUERDIGKEIT: Hat der Generator seinen eigenen Kontrast-Beweis aus dem Denkschritt im Text auch wirklich eingeloest? Wenn er im Reasoning schreibt, er nutzt Staccato-Saetze in Block 1, aber der Text besteht aus 30-Wort-Schachtelsaetzen, ist das ein Punktabzug bei "formeltreue". Der Kontrast-Beweis muss sich im Ergebnis widerspiegeln.
        3. Bewerte JEDEN Text einzeln auf allen Kriterien (1-5 Punkte).
        {$this->overallCalculationInstruction()}
        5. Schreibe ein kurzes, praegnantes Fazit (1-2 Saetze) pro Text.
        6. Erstelle ein Ranking der Texte vom besten zum schlechtesten (nach overall Score).
        7. Schreibe im "reasoning" Feld deine genauen Ueberlegungen zur Bewertung (welcher Text hat den Abstraktions-Lift am besten gemeistert?).

        ## Antwortformat

        Antworte ausschliesslich im strukturierten JSON-Format.
        INSTRUCTIONS;
    }

    public function messages(): iterable
    {
        return [
            new Message('user', 'Bewerte die Texte anhand der strengen Fuchs-Kriterien.'),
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
                        'gedankenlesen_effekt' => $schema->integer()->min(1)->max(5)->required(),
                        'belief_stimmigkeit' => $schema->integer()->min(1)->max(5)->required(),
                        'natuerlichkeit' => $schema->integer()->min(1)->max(5)->required(),
                        'zielgruppen_passung' => $schema->integer()->min(1)->max(5)->required(),
                        'dramaturgie' => $schema->integer()->min(1)->max(5)->required(),
                        'formeltreue' => $schema->integer()->min(1)->max(5)->required(),
                        'kybernetische_reihenfolge' => $schema->integer()->min(1)->max(5)->required(),
                        'reframe_qualitaet' => $schema->integer()->min(1)->max(5)->required(),
                        'ebenen_kalibrierung' => $schema->integer()->min(1)->max(5)->required(),
                    ])->withoutAdditionalProperties()->required(),
                    'overall' => $schema->number()->min(1)->max(5)->required(),
                    'summary' => $schema->string()->required(),
                    'reframe_level' => $schema->string()->enum(['stagnant', 'neutral', 'superior'])->required(),
                    'dornen_vermieden' => $schema->boolean()->required(),
                    'triggered_need' => $schema->string()->enum(['profit', 'sicherheit', 'komfort', 'ansehen', 'freude'])->required(),
                    ...($this->kernel ? [
                        'empathy_alignment' => $schema->integer()->min(1)->max(5)->nullable(),
                        'mirror_tokens_found' => $schema->array()->items($schema->string())->nullable(),
                    ] : []),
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
            'gedankenlesen_effekt' => [
                'label' => 'Gedankenlesen-Effekt',
                'description_1' => 'Der Kunde fuehlt sich nicht angesprochen — die Formulierung ist zu allgemein oder zu offensichtlich.',
                'description_5' => 'Der Kunde denkt sofort "Woher weiss der das?" — er fuehlt sich ERKANNT, nicht nur hoeflich abgeholt.',
            ],
            'belief_stimmigkeit' => [
                'label' => 'Belief-Stimmigkeit',
                'description_1' => 'Plappert den Belief nur woertlich nach (Dornen-Verletzung) oder verfehlt das Thema voellig.',
                'description_5' => 'Greift den mentalen Kern des Beliefs auf, laesst aber die toxischen Woerter komplett weg.',
            ],
            'natuerlichkeit' => [
                'label' => 'Natuerlichkeit',
                'description_1' => 'Klingt nach KI, Bandwurmsatz, Behoerdendeutsch, steifer Schriftsprache oder akademischem Berater-Sprech (optimieren, implementieren, Wertschoepfungskette, Expertise, Mehrwert). B nutzt abstrakte Verben (bemerken, spueren, fuehlen) statt filmbare Szenen.',
                'description_5' => 'Fliessendes, wertschaetzendes und natuerlich gesprochenes Deutsch eines erfahrenen Profis. B erzeugt ein konkretes Bild (Ort, Handlung, Gegenstand).',
            ],
            'zielgruppen_passung' => [
                'label' => 'Zielgruppen-Passung',
                'description_1' => 'Tonalitaet/Wortwahl passt ueberhaupt nicht zur beschriebenen Altersgruppe und Rolle.',
                'description_5' => 'Tonalitaet ist perfekt und subtil auf die Altersgruppe und deren emotionale Lage zugeschnitten.',
            ],
            'dramaturgie' => [
                'label' => 'Dramaturgie',
                'description_1' => 'Wirkt monoton wie ein Verhoer. Keine Laengendynamik, keine emotionale Steigerung.',
                'description_5' => 'Spannende Steigerung von einfachem Umwelt-Ja zu einem tiefen, verbindenden Werte-Gleichlauf.',
            ],
            'formeltreue' => [
                'label' => 'Formeltreue (A+B+C+D)',
                'description_1' => 'Teile fehlen. Der B-Teil ist kein Szenario, sondern nur ein faules Verb. Oder der B→C-Uebergang hat kein kausales Scharnier (weil/denn/da).',
                'description_5' => 'A+B+C+D ist fehlerfrei. Teil B zieht den Kunden mit einer echten narrativen Szene ins Bild. B fuehrt ueber ein kausales Scharnier nahtlos in C.',
            ],
            'kybernetische_reihenfolge' => [
                'label' => 'Kybernetische Reihenfolge',
                'description_1' => 'Die Bloecke folgen keiner erkennbaren Umwelt->Erfahrung->Werte Leiter.',
                'description_5' => 'Klare 3-Stufen-Leiter: Umwelt-Realitaet -> Branchen-Erfahrung -> Werte-Gleichlauf.',
            ],
            'reframe_qualitaet' => [
                'label' => 'Reframe-Qualitaet (Abstraktions-Lift)',
                'description_1' => 'Kein Reframe erkennbar. Der Satz loest Angst aus oder verweilt auf der Problem-Ebene. Oder C klingt wie ein Verkaufs-Pitch statt wie ein Naturgesetz.',
                'description_5' => 'Perfekter Abstraktions-Lift! Verwandelt das Problem souverän in ein positives "Naturgesetz des Marktes". C besteht den Dritter-Person-Test — ein Taxifahrer wuerde nicken.',
            ],
            'ebenen_kalibrierung' => [
                'label' => 'Ebenen-Kalibrierung',
                'description_1' => 'Alle Bloecke klingen identisch. Kein hoerbares Gefaelle. Umwelt nutzt Werte-Sprache ("Herzblut", "Verbundenheit") oder Werte nutzt kuehle Marktsprache ("Der Markt zeigt", "Statistisch"). Monotoner Einheitsbrei.',
                'description_5' => 'Klares 3-Stufen-Gefaelle: Umwelt = kuehler Beobachter (Staccato, Marktfakten). Prozess = pragmatischer Macher (Handlungsverben, Ablauf). Werte = weiser Verbuendeter (Nominalisierungen, Wir-Form). Das Temperatur-Gefaelle ist beim Lesen spuerbar.',
            ],
            ...($this->kernel ? [
                'empathy_alignment' => [
                    'label' => 'Empathy-Verankerung',
                    'description_1' => 'Kein erkennbarer Bezug zur Kundenwelt. B-Teil nutzt keine Kundensprache. C-Teil hat keinen Longing/Gain-Anker.',
                    'description_5' => 'Der Kunde erkennt SEINE Welt: B enthaelt woertliche Mirror Tokens. C laesst sein tiefstes Longing als hoeheren Wert mitschwingen.',
                ],
            ] : []),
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

    private function empathyAlignmentInstruction(): string
    {
        if (! $this->kernel) {
            return '';
        }

        $tokens = implode(', ', $this->kernel->mirrorTokens);
        $fears = implode(', ', $this->kernel->fears);
        $longings = implode(', ', $this->kernel->longings);

        return <<<EMPATHY
        ## Empathy-Alignment Bewertung (ZUSAETZLICH zu den 9 Standardkriterien)

        Pruefe fuer jede Wirklichkeit:

        1. **Mirror Token in B:** Erscheint mindestens ein Wort aus der Kundensprache ({$tokens}) woertlich im B-Teil?
        2. **Fear-Symptom in B:** Zeigt der B-Teil ein SYMPTOM eines Kundenangsts ({$fears}) als filmbare Szene?
        3. **Longing in C:** Schwingt im C-Teil (Volksglaubenssatz) mindestens eine Sehnsucht ({$longings}) als hoeherer Wert mit?

        Bewerte empathy_alignment auf der Skala 1-5:
        - 1: Kein erkennbarer Bezug zur Kundenwelt. B-Teil nutzt keine Kundensprache. C-Teil hat keinen Longing/Gain-Anker.
        - 5: Der Kunde erkennt SEINE Welt: B enthaelt woertliche Mirror Tokens. C laesst sein tiefstes Longing als hoeheren Wert mitschwingen.

        Gib in `mirror_tokens_found` die Mirror Tokens an, die du im Text tatsaechlich gefunden hast.
        EMPATHY;
    }

    private function empathyRejectRules(): string
    {
        if (! $this->kernel || ! config('venditorix.evaluator.empathy_rejects_hard')) {
            return '';
        }

        $tokens = implode(', ', $this->kernel->mirrorTokens);
        $longings = implode(', ', $this->kernel->longings);

        return <<<REJECTS
        ## EMPATHY-HARD-REJECTS (zusaetzlich zu FUCHS-REJECT-Kriterien)

        9. **Mirror-Token-Verweigerung:** KEIN Mirror Token ({$tokens}) im B-Teil gefunden.
           → overall_score GEDECKELT auf maximal 2.0.
        10. **Longing-Vakuum:** KEIN Longing-Anker ({$longings}) im C-Teil gefunden.
           → overall_score GEDECKELT auf maximal 2.0.
        REJECTS;
    }

    private function overallCalculationInstruction(): string
    {
        if ($this->kernel) {
            return '4. Berechne den gewichteten Durchschnitt: gedankenlesen_effekt, dramaturgie und empathy_alignment zaehlen 1.5-fach. Alle anderen Kriterien zaehlen einfach. Ergebnis als "overall" Score (auf 1 Dezimalstelle gerundet).';
        }

        return '4. Berechne den Durchschnitt der 9 Kriterien als "overall" Score (auf 1 Dezimalstelle gerundet).';
    }

    private function ebenenKalibrierungContext(): string
    {
        return EbenenResonanz::allLayersPrompt();
    }

    private function formatTexts(): string
    {
        $sections = [];
        foreach (array_values($this->texts) as $index => $text) {
            $textNum = $index + 1;
            $sections[] = "### Text {$textNum} (ID: {$text['id']})";
            $sections[] = '';

            foreach (array_chunk($text['blocks'], 4) as $w => $chunk) {
                $sections[] = 'Wirklichkeit '.($w + 1).':';
                foreach ($chunk as $block) {
                    $sections[] = "  [{$block['block_type']}] {$block['content']}";
                }
                $sections[] = '';
            }
        }

        return implode("\n", $sections);
    }
}
