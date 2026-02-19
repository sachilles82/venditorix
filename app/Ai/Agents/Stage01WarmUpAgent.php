<?php

namespace App\Ai\Agents;

use App\Enums\ExampleSize;
use App\Models\Script;
use App\Models\StageLibraryExample;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Ai\Attributes\Provider;
use Laravel\Ai\Attributes\Temperature;
use Laravel\Ai\Attributes\Timeout;
use Laravel\Ai\Messages\Message;

#[Provider('deepseek')]
#[Temperature(0.7)]
#[Timeout(120)]
class Stage01WarmUpAgent extends StageAgent
{
    public function __construct(
        public Script $script,
        public int $exampleCount = 3,
        public ExampleSize $exampleSize = ExampleSize::Mittel,
    ) {}

    public function stageNumber(): int
    {
        return 1;
    }

    public function instructions(): string
    {
        $context = $this->scriptContext();

        return <<<INSTRUCTIONS
        ## Deine Rolle
        Du bist ein Experte fuer kybernetische Verkaufstechnik — Stufe 1: Aufwaermphase und Vertrauensaufbau.

        ## Theoretisches Fundament

        Jeder Mensch verfuegt ueber ein eigenes Weltmodell — bestehend aus Ueberzeugungen, Erfahrungen, Meinungen und Redewendungen. Im Verkaufsgespraech treffen zwei Weltmodelle aufeinander: das des Kunden und das des Verkaeufers.

        Die Schnittmenge der gemeinsamen Ueberzeugungen bildet die Basis fuer Vertrauen (auch Rapport genannt). Je groesser diese Schnittmenge, desto vertrauter erscheint der Verkaeufer dem Kunden — und desto weiter oeffnet sich der Kunde.

        Unbestreitbare Wirklichkeiten zielen darauf ab, diese Schnittmenge gezielt sichtbar zu machen. Durch das Ansprechen gemeinsamer Glaubenssaetze, Aengste und Erfahrungen zeigt der Verkaeufer, dass Teile seines Weltmodells mit dem des Kunden uebereinstimmen. Es entstehen Gemeinsamkeiten und Vertrauen.

        ## Deine Aufgabe

        Generiere genau {$this->exampleCount} "unbestreitbare Wirklichkeiten" fuer das folgende Verkaufsgespraech:

        {$context}

        ## Syntax-Formel: A + B + C + D

        Jede unbestreitbare Wirklichkeit folgt exakt dieser Formel:

        | Teil | Beschreibung | Funktion |
        |------|-------------|----------|
        | A | Startsequenz (Vermutungsrahmen) | Drueckt eine Vermutung aus, oeffnet die Frage |
        | B | Wahrnehmung / Gefuehl / Taetigkeit | Ein Verb des Wahrnehmens oder Erlebens |
        | C | Volksglaubenssatz / Kundenbedenken | Branchenspezifisch — was die Masse glaubt |
        | D | Bestaetigungstag | Holt die Bestaetigung ein |

        ## Verfuegbare Bausteine

        ### Typ A: Startsequenzen (waehle passende aus)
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

        ### Typ B: Wahrnehmungsverben (baue eines ein)
        - gesehen
        - erlebt
        - gehoert
        - gefuehlt
        - Gedanken machen

        ### Typ D: Bestaetigungstags (waehle eines)
        - oder?
        - nicht wahr?
        - stimmt's?
        - sehe ich das richtig?

        ## Dramaturgie der Reihenfolge

        Die {$this->exampleCount} Wirklichkeiten sollen einer emotionalen Steigerung folgen:

        1. **Leichtes Ja** — Beginne mit einer leichten, allgemeinen Wirklichkeit. Der Kunde soll muehelos zustimmen koennen.
        2. **Tieferes Ja** — Gehe auf ein spezifischeres Bedenken ein. Zeige Verstaendnis fuer eine konkrete Erfahrung.
        3. **Verbindendes Ja** — Schliesse mit einer emotionalen Wirklichkeit, die echtes Verstaendnis signalisiert und eine Bruecke zum weiteren Gespraech baut.

        ## Laenge

        {$this->exampleSize->promptInstruction()}

        ## Qualitaetsregeln
        - Jede Wirklichkeit muss exakt der A+B+C+D Formel folgen
        - Variiere die Startsequenzen (nicht immer dieselbe)
        - Variiere die Bestaetigungstags
        - Der Volksglaubenssatz (C) muss zur Branche und den Kundenbedenken passen
        - Tiefe statt Oberflaechlichkeit: Greife den Glaubenssatz nicht woertlich auf. Verwandle ihn in eine emotionale Erfahrung, die der Kunde nachfuehlen kann.
        - Ja-Zwang: Jede Frage muss so formuliert sein, dass der Gespraechspartner sie nur mit Ja beantworten kann.
        - Gesprochenes Deutsch: Natuerlich, fliessend, so wie ein erfahrener empathischer Verkaeufer wirklich spricht. Keine steife Schriftsprache.
        - Antworte ausschliesslich im strukturierten JSON-Format
        INSTRUCTIONS;
    }

    public function messages(): iterable
    {
        $libraryExamples = StageLibraryExample::where('stage_number', 1)
            ->inRandomOrder()
            ->limit(5)
            ->get();

        if ($libraryExamples->isNotEmpty()) {
            return $libraryExamples->flatMap(fn (StageLibraryExample $example) => [
                new Message('user', "Generiere eine unbestreitbare Wirklichkeit zum Thema: {$example->category}"),
                new Message('assistant', json_encode(['blocks' => [
                    ['block_type' => 'A', 'label' => 'Startsequenz', 'content' => $example->block_a, 'sort_order' => 0],
                    ['block_type' => 'B', 'label' => 'Wahrnehmung', 'content' => $example->block_b, 'sort_order' => 1],
                    ['block_type' => 'C', 'label' => 'Volksglaubenssatz', 'content' => $example->block_c, 'sort_order' => 2],
                    ['block_type' => 'D', 'label' => 'Bestaetigungstag', 'content' => $example->block_d ?? '', 'sort_order' => 3],
                ]])),
            ])->all();
        }

        return [
            new Message('user', 'Generiere unbestreitbare Wirklichkeiten fuer einen Anbieter, der Produkte an Kunden verkauft. Die Kunden haben Bedenken: zu viele schlechte Angebote am Markt.'),
            new Message('assistant', json_encode(['blocks' => [
                ['block_type' => 'A', 'label' => 'Startsequenz', 'content' => 'Vermutlich', 'sort_order' => 0],
                ['block_type' => 'B', 'label' => 'Wahrnehmung', 'content' => 'haben Sie sich an uns gewandt, weil Sie auf der Suche nach', 'sort_order' => 1],
                ['block_type' => 'C', 'label' => 'Volksglaubenssatz', 'content' => 'einem wirklich guten Angebot sind', 'sort_order' => 2],
                ['block_type' => 'D', 'label' => 'Bestaetigungstag', 'content' => 'oder?', 'sort_order' => 3],
            ]])),
            new Message('user', 'Generiere unbestreitbare Wirklichkeiten fuer einen Dienstleister. Die Kunden haben Bedenken: Anbieter hoeren nicht zu, machen zu schnell Angebote.'),
            new Message('assistant', json_encode(['blocks' => [
                ['block_type' => 'A', 'label' => 'Startsequenz', 'content' => 'Eventuell', 'sort_order' => 0],
                ['block_type' => 'B', 'label' => 'Wahrnehmung', 'content' => 'sind Sie ja schon einmal auf den einen oder anderen Anbieter gestossen, der viel zu schnell ein Angebot unterbreitet, ohne sich vorher genau im Klaren zu sein,', 'sort_order' => 1],
                ['block_type' => 'C', 'label' => 'Volksglaubenssatz', 'content' => 'was Ihnen wirklich wichtig ist', 'sort_order' => 2],
                ['block_type' => 'D', 'label' => 'Bestaetigungstag', 'content' => 'sehe ich das richtig?', 'sort_order' => 3],
            ]])),
            new Message('user', 'Generiere unbestreitbare Wirklichkeiten fuer einen Berater. Die Kunden haben Bedenken: unsicher ob der richtige Partner.'),
            new Message('assistant', json_encode(['blocks' => [
                ['block_type' => 'A', 'label' => 'Startsequenz', 'content' => 'Ich waere jetzt ueberhaupt nicht ueberrascht, wenn', 'sort_order' => 0],
                ['block_type' => 'B', 'label' => 'Wahrnehmung', 'content' => 'Sie gerade aus diesen Gruenden besonders sicher sein moechten,', 'sort_order' => 1],
                ['block_type' => 'C', 'label' => 'Volksglaubenssatz', 'content' => 'den richtigen Anbieter gefunden zu haben', 'sort_order' => 2],
                ['block_type' => 'D', 'label' => 'Bestaetigungstag', 'content' => 'nicht wahr?', 'sort_order' => 3],
            ]])),
        ];
    }

    public function schema(JsonSchema $schema): array
    {
        return [
            'blocks' => $schema->array()->items(
                $schema->object([
                    'block_type' => $schema->string()->enum(['A', 'B', 'C', 'D'])->required(),
                    'label' => $schema->string()->required(),
                    'content' => $schema->string()->required(),
                    'sort_order' => $schema->integer()->min(0)->required(),
                ])
            )->required(),
        ];
    }
}
