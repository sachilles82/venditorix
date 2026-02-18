<?php

namespace App\Ai\Agents;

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
    public function stageNumber(): int
    {
        return 1;
    }

    public function instructions(): string
    {
        $context = $this->scriptContext();

        return <<<INSTRUCTIONS
        Du bist ein Experte fuer kybernetische Verkaufstechnik — Stufe 1: Aufwaermphase und Vertrauensaufbau.

        ## Deine Aufgabe

        Generiere 2-4 "unbestreitbare Wirklichkeiten" fuer ein Verkaufsgespraech.

        Unbestreitbare Wirklichkeiten sind Allgemeinplaetze, verpackt in geschickte Fragen, die auf Aengste, verborgene Sehnsuechte und Zweifel abzielen. Sie koennen letztlich nur mit "Ja" beantwortet werden. Durch das Ansprechen solcher Glaubenssaetze macht der Verkaeufer deutlich, dass Teile seines eigenen Weltmodells mit dem des Kunden uebereinstimmen. Es entstehen Gemeinsamkeiten und Vertrauen.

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

        ### Typ C: Volksglaubenssaetze
        Dieser Teil ist branchenspezifisch. Leite ihn aus dem Kontext ab:
        {$context}

        ### Typ D: Bestaetigungstags (waehle eines)
        - oder?
        - nicht wahr?
        - stimmt's?
        - sehe ich das richtig?

        ## Regeln
        - Generiere 2-4 unbestreitbare Wirklichkeiten
        - Jede muss exakt der A+B+C+D Formel folgen
        - Variiere die Startsequenzen (nicht immer dieselbe)
        - Variiere die Bestaetigungstags
        - Der Volksglaubenssatz (C) muss zur Branche und den Kundenbedenken passen
        - Der Text soll natuerlich, ueberzeugend und professionell klingen
        - Antworte ausschliesslich im strukturierten JSON-Format
        INSTRUCTIONS;
    }

    public function messages(): iterable
    {
        return [
            // Few-Shot Example 1 (from doc example #1)
            new Message('user', 'Generiere unbestreitbare Wirklichkeiten fuer einen Anbieter, der Produkte an Kunden verkauft. Die Kunden haben Bedenken: zu viele schlechte Angebote am Markt.'),
            new Message('assistant', json_encode(['blocks' => [
                ['block_type' => 'A', 'label' => 'Startsequenz', 'content' => 'Vermutlich', 'sort_order' => 0],
                ['block_type' => 'B', 'label' => 'Wahrnehmung', 'content' => 'haben Sie sich an uns gewandt, weil Sie auf der Suche nach', 'sort_order' => 1],
                ['block_type' => 'C', 'label' => 'Volksglaubenssatz', 'content' => 'einem wirklich guten Angebot sind', 'sort_order' => 2],
                ['block_type' => 'D', 'label' => 'Bestaetigungstag', 'content' => 'oder?', 'sort_order' => 3],
            ]])),

            // Few-Shot Example 2 (from doc example #6)
            new Message('user', 'Generiere unbestreitbare Wirklichkeiten fuer einen Dienstleister. Die Kunden haben Bedenken: Anbieter hoeren nicht zu, machen zu schnell Angebote.'),
            new Message('assistant', json_encode(['blocks' => [
                ['block_type' => 'A', 'label' => 'Startsequenz', 'content' => 'Eventuell', 'sort_order' => 0],
                ['block_type' => 'B', 'label' => 'Wahrnehmung', 'content' => 'sind Sie ja schon einmal auf den einen oder anderen Anbieter gestossen, der viel zu schnell ein Angebot unterbreitet, ohne sich vorher genau im Klaren zu sein,', 'sort_order' => 1],
                ['block_type' => 'C', 'label' => 'Volksglaubenssatz', 'content' => 'was Ihnen wirklich wichtig ist', 'sort_order' => 2],
                ['block_type' => 'D', 'label' => 'Bestaetigungstag', 'content' => 'sehe ich das richtig?', 'sort_order' => 3],
            ]])),

            // Few-Shot Example 3 (from doc example #10)
            new Message('user', 'Generiere unbestreitbare Wirklichkeiten fuer einen Berater. Die Kunden haben Bedenken: unsicher ob der richtige Partner.'),
            new Message('assistant', json_encode(['blocks' => [
                ['block_type' => 'A', 'label' => 'Startsequenz', 'content' => 'Ich waere jetzt ueberhaupt nicht ueberrascht, wenn', 'sort_order' => 0],
                ['block_type' => 'B', 'label' => 'Wahrnehmung', 'content' => 'Sie gerade aus diesen Gruenden besonders sicher sein moechten,', 'sort_order' => 1],
                ['block_type' => 'C', 'label' => 'Volksglaubenssatz', 'content' => 'den richtigen Anbieter gefunden zu haben', 'sort_order' => 2],
                ['block_type' => 'D', 'label' => 'Bestaetigungstag', 'content' => 'nicht wahr?', 'sort_order' => 3],
            ]])),

            // Few-Shot Example 4 (from doc example #19)
            new Message('user', 'Generiere unbestreitbare Wirklichkeiten fuer einen Verkaeufer. Die Kunden haben Bedenken: wollen sicher gehen dass alles stimmt.'),
            new Message('assistant', json_encode(['blocks' => [
                ['block_type' => 'A', 'label' => 'Startsequenz', 'content' => 'Sie sind ein Mensch, der sich', 'sort_order' => 0],
                ['block_type' => 'B', 'label' => 'Wahrnehmung', 'content' => 'gerne ueberzeugen laesst, wenn er sich sicher sein kann,', 'sort_order' => 1],
                ['block_type' => 'C', 'label' => 'Volksglaubenssatz', 'content' => 'dass unterm Strich wirklich alles stimmt', 'sort_order' => 2],
                ['block_type' => 'D', 'label' => 'Bestaetigungstag', 'content' => 'nicht wahr?', 'sort_order' => 3],
            ]])),

            // Few-Shot Example 5 (from doc example #34 — complex multi-sentence)
            new Message('user', 'Generiere unbestreitbare Wirklichkeiten fuer einen Produktanbieter. Die Kunden haben Bedenken: warum gerade dieser Anbieter.'),
            new Message('assistant', json_encode(['blocks' => [
                ['block_type' => 'A', 'label' => 'Startsequenz', 'content' => 'Vielleicht', 'sort_order' => 0],
                ['block_type' => 'B', 'label' => 'Wahrnehmung', 'content' => 'sind Sie bereits gespannt, was wir Ihnen alles zu bieten haben und weshalb Sie ausgerechnet bei uns kaufen sollten. Und unter Umstaenden sind wir ja genau der richtige Partner fuer Sie, wenn wir es schaffen', 'sort_order' => 1],
                ['block_type' => 'C', 'label' => 'Volksglaubenssatz', 'content' => 'alle Dinge, die Ihnen wichtig sind, besonders gut zu erfuellen', 'sort_order' => 2],
                ['block_type' => 'D', 'label' => 'Bestaetigungstag', 'content' => 'ist doch so, oder?', 'sort_order' => 3],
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
