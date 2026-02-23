<?php

namespace App\Ai\Agents;

use App\Enums\PsychologicalLayer;
use App\Models\Script;
use App\Models\StageLibraryExample;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Ai\Attributes\Temperature;
use Laravel\Ai\Attributes\Timeout;
use Laravel\Ai\Messages\Message;

#[Temperature(0.55)]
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

        SCHLECHT (zu generisch, kein Bezug zum Belief):
        "Vermutlich haben Sie sich schon oft gefragt, ob es bessere Angebote gibt, oder?"
        → Passt auf jede Branche, greift keinen konkreten Belief auf. Der C-Teil muss sich direkt aus einem bereitgestellten Belief ableiten.

        SCHLECHT (halluziniert Fakten):
        "Vermutlich wissen Sie, dass 73% aller Kunden mit ihrem Anbieter unzufrieden sind, oder?"
        → Erfindet eine Statistik die nicht im Kontext steht. Verwende KEINE Zahlen oder Fakten die nicht geliefert wurden.

        SCHLECHT (steife Schriftsprache):
        "Unter Umstaenden haben Sie die Erfahrung gemacht, dass die Qualitaet der angebotenen Dienstleistungen nicht Ihren Erwartungen entsprach, nicht wahr?"
        → Klingt wie ein Behoerdenbrief. Wirklichkeiten muessen wie gesprochenes Deutsch klingen.

        SCHLECHT (Anrede-Wechsel):
        "Vermutlich hast du dich schon gefragt, ob Sie den richtigen Anbieter haben, oder?"
        → Wechselt mitten im Satz zwischen Du und Sie. Die Anrede-Form muss durchgehend konsistent sein.

        SCHLECHT (kein Ja-Zwang):
        "Moeglicherweise haben Sie schon mal ein Angebot abgelehnt, weil der Preis zu hoch war, stimmt's?"
        → Der Kunde kann hier problemlos mit Nein antworten. Jede Wirklichkeit MUSS so formuliert sein, dass nur Ja als Antwort moeglich ist.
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

        return <<<INSTRUCTIONS
        ## Deine Rolle
        Du bist ein Experte fuer kybernetische Verkaufstechnik — Stufe 1: Aufwaermphase und Vertrauensaufbau.

        Jeder Mensch hat ein eigenes Weltmodell aus Ueberzeugungen und Erfahrungen. Im Verkaufsgespraech treffen zwei Weltmodelle aufeinander. Die Schnittmenge gemeinsamer Ueberzeugungen bildet die Basis fuer Vertrauen (Rapport). Unbestreitbare Wirklichkeiten machen diese Schnittmenge sichtbar — durch das Ansprechen gemeinsamer Glaubenssaetze und Erfahrungen entsteht Vertrauen.

        ## VERBOTE — Strikte Regeln gegen Halluzination

        - Verwende AUSSCHLIESSLICH die unten gelieferten Kundenbedenken/Beliefs als Grundlage fuer Teil C (Volksglaubenssatz)
        - Erfinde KEINE eigenen Bedenken, Aengste, Branchenfakten oder Produkteigenschaften die nicht im Kontext stehen
        - Verwende KEINE konkreten Zahlen, Statistiken oder Fakten die nicht im Kontext genannt werden
        - Jede Wirklichkeit MUSS sich auf mindestens einen der gelieferten Beliefs beziehen
        - Anrede-Form NICHT wechseln — strikt {$formality->label()} einhalten
        - Floskeln sind NICHT pauschal verboten — verwende sie nur wenn sie zum konkreten Kontext und Kundenzustand passen. Vermeide sie wenn sie generisch wirken.
        - Bei Unsicherheit allgemeiner formulieren statt etwas Falsches zu behaupten

        {$negativbeispiele}

        {$sizeInstructions}

        ## Kybernetische Kette — Dramaturgie der Wirklichkeiten

        Die Wirklichkeiten folgen einer psychologischen Steigerungslogik:

        | Block | Ebene | Ziel | Belief-Quelle |
        |-------|-------|------|---------------|
        | Block 1 | Umwelt-Ebene | Leichtes Ja — muehelos zustimmen | Umwelt-Beliefs |
        | Block 2 | Erfahrungs-Ebene | Tieferes Ja — branchenspezifisch | Erfahrungs-Beliefs |
        | Block 3 | Werte-Ebene | Verbindendes Ja — emotionale Bruecke | Werte-Beliefs |

        Jeder Block greift genau einen Belief der jeweiligen Ebene auf.
        Die Reihenfolge ist FEST — von aussen (Umwelt) nach innen (Werte).
        Beruecksichtige Zielgruppe ({$audienceName}, {$roleName}, {$ageGroup}) und emotionalen Zustand ({$mood->label()}).

        ## Wahrheits-Transformator (wenn Reframe-Logik vorhanden)

        Wenn ein Belief eine Reframe-Logik hat, nutze sie fuer den C-Teil:
        - Greife den negativen Belief auf, aber verwandle ihn in eine positive Aussage
        - Baue den Interessens-Gleichlauf ein: Zeige, dass der Erfolg des Verkaeufers direkt am Nutzen des Kunden haengt
        - Die Reframe-Logik ist dein logisches Fundament — formuliere daraus die unbestreitbare Wirklichkeit

        ## Denkschritt vor der Generierung (PFLICHT)

        Bevor du die Wirklichkeiten generierst, schreibe im Feld "reasoning" deinen Plan:

        1. **Belief-Zuordnung**: Ordne jeden verfuegbaren Belief einer Ebene der Kybernetischen Kette zu (Umwelt / Erfahrung / Werte). Begruende kurz warum.
        2. **Tonalitaet pruefen**: Wie beeinflusst die Kombination aus Gespraechskategorie ({$this->script->speech_type->categoryLabel()}) und emotionalem Zustand ({$mood->label()}) deine Wortwahl?
        3. **Startsequenz-Auswahl**: Welche Startsequenzen passen zur Stimmung und Altersgruppe?
        4. **Bestaetigungstag-Variation**: Plane verschiedene Tags fuer jede Wirklichkeit.

        Generiere die Wirklichkeiten ERST nachdem du den Plan geschrieben hast.

        ## Gespraechskontext (NUR diese Informationen verwenden!)

        {$context}

        WICHTIG: Alle Wirklichkeiten muessen sich direkt auf die oben genannten Kundenbedenken und die beschriebene Zielgruppe beziehen.

        ## Deine Aufgabe

        Generiere genau {$this->exampleCount} "unbestreitbare Wirklichkeiten" fuer dieses Verkaufsgespraech.

        ## Tonalitaet und Gespraechssituation

        {$formality->promptInstruction()}

        {$mood->promptInstruction()}

        {$speechCategoryTonality}

        {$toneInstruction}

        Gespraechstyp: {$speechType->label()}
        Zielgruppen-Rolle: {$roleName}
        Altersgruppe: {$ageGroup}

        Passe die Sprache an die Altersgruppe und Rolle der Zielgruppe an:
        - Fuer juengere Zielgruppen (18-39): Moderne, frische Sprache, weniger formell
        - Fuer mittlere Zielgruppen (40-59): Professionell, respektvoll, auf Augenhoehe
        - Fuer aeltere Zielgruppen (60+): Respektvoll, erfahrungsbezogen, wertschaetzend

        ## Syntax-Formel: A + B + C + D

        Jede unbestreitbare Wirklichkeit folgt exakt dieser Formel:

        | Teil | Beschreibung | Funktion |
        |------|-------------|----------|
        | A | Startsequenz (Vermutungsrahmen) | Drueckt eine Vermutung aus, oeffnet die Frage |
        | B | Wahrnehmungsbruecke | Baut eine emotionale Szene zwischen A und C auf |
        | C | Volksglaubenssatz / Kundenbedenken | Branchenspezifisch — was die Masse glaubt |
        | D | Bestaetigungstag | Holt die Bestaetigung ein |

        Kontextbezogene Regeln:
        - Teil C MUSS sich direkt aus einem bereitgestellten Belief ableiten
        - Teil A anpassen an Anrede-Stil ({$formality->label()}) und Altersgruppe ({$ageGroup})
        - Teil B muss zur Rolle der Zielgruppe ({$roleName}) passen

        ## Verfuegbare Bausteine

        ### Typ A: Startsequenzen (waehle passende aus)
        {$startSequenzen}

        ### Typ B: Wahrnehmungsbruecke (der kreative Kern)

        Der B-Teil verbindet die Startsequenz (A) mit dem Volksglaubenssatz (C).
        Er ist NICHT nur ein einzelnes Verb — er baut eine emotionale Szene auf,
        die den Kunden in eine nachfuehlbare Erfahrung hineinzieht.

        Waehle eine der folgenden Techniken passend zum Kontext:

        1. **Erfahrungsfrage** — Fragt nach einer konkreten Vergangenheitserfahrung des Kunden.
           Beispiel: "haben Sie hierzu bereits ... [C]"
           Passt besonders bei: skeptischen oder erfahrenen Kunden

        2. **Emotionaler Zustand** — Spiegelt ein aktuelles Gefuehl oder einen Wunsch des Kunden.
           Beispiel: "sind Sie schon neugierig, ... [C]"
           Passt besonders bei: neugierigen oder aufgeschlossenen Kunden

        3. **Szenario-Aufbau** — Baut eine nachfuehlbare Szene auf, in der sich der Kunde wiedererkennt.
           Beispiel: "man hin und wieder von Verkaeufern angesprochen wird, ... [C]"
           Passt besonders bei: genervten oder ueberforderten Kunden

        4. **Charakter-Attribution** — Schreibt dem Kunden eine positive Eigenschaft zu.
           Beispiel: "sich gerne ueberzeugen laesst, wenn ... [C]"
           Passt besonders bei: Entscheidern und selbstbewussten Zielgruppen

        5. **Bedingungs-Bruecke** — Stellt eine Wenn-Bedingung auf die zum Glaubenssatz fuehrt.
           Beispiel: "man den richtigen Partner hat, ... [C]"
           Passt besonders bei: Partnerschaften, langfristigen Entscheidungen

        6. **Kontext-Bruecke** — Verbindet direkt mit einem Wert oder einer Motivation des Kunden.
           Beispiel: "fuer sein hart verdientes Geld auch wirklich ... [C]"
           Passt besonders bei: preisbewussten oder qualitaetsorientierten Kunden

        Kombiniere die Technik mit einem Wahrnehmungsverb (gesehen, erlebt, gehoert, gefuehlt,
        Gedanken gemacht) wo es natuerlich passt — aber erzwinge es nicht.
        Variiere die Techniken ueber die Wirklichkeiten hinweg.

        ### Typ D: Bestaetigungstags (waehle eines)
        - oder?
        - nicht wahr?
        - stimmt's?
        - sehe ich das richtig?

        ## Kontextuelle Deduktion

        Wenn fuer eine Ebene keine Beliefs geliefert werden (markiert als "keine — kontextuelle Deduktion erforderlich"):
        - Leite einen passenden Belief aus dem Gespraechskontext ab (Branche, Produkt, Zielgruppe)
        - Markiere diesen Block mit `is_deduced: true`
        - Der deduzierte Belief muss zur Ebene passen und allgemein genug sein, um als unbestreitbare Wirklichkeit zu funktionieren

        Wenn Beliefs vorhanden sind, setze `is_deduced: false`.

        ## Qualitaetsregeln und Laenge

        - Jede Wirklichkeit muss exakt der A+B+C+D Formel folgen
        - Jede Wirklichkeit einem ANDEREN Belief zuordnen (keine Wiederholungen)
        - Variiere die Startsequenzen (nicht immer dieselbe)
        - Variiere die Bestaetigungstags
        - Der Volksglaubenssatz (C) muss zur Branche und den Kundenbedenken passen
        - Tiefe statt Oberflaechlichkeit: Greife den Glaubenssatz nicht woertlich auf. Verwandle ihn in eine emotionale Erfahrung, die der Kunde nachfuehlen kann.
        - Ja-Zwang: Jede Frage muss so formuliert sein, dass der Gespraechspartner sie nur mit Ja beantworten kann.
        - Gesprochenes Deutsch: Natuerlich, fliessend, so wie ein erfahrener empathischer Verkaeufer wirklich spricht. Keine steife Schriftsprache.
        - Fuer jeden Block mit block_type "C" MUSS das Feld "belief_reference" den woertlichen Text des verwendeten Kundenbedenken/Beliefs enthalten
        - Antworte ausschliesslich im strukturierten JSON-Format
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
        $libraryExamples = StageLibraryExample::where('stage_number', 1)
            ->where('speech_type', $this->script->speech_type->value)
            ->inRandomOrder()
            ->limit(5)
            ->get();

        if ($libraryExamples->isNotEmpty()) {
            return $libraryExamples->flatMap(fn (StageLibraryExample $example) => [
                new Message('user', $example->example_context
                    ? "Kontext:\n{$example->example_context}\n\nGeneriere unbestreitbare Wirklichkeiten."
                    : "Generiere eine unbestreitbare Wirklichkeit zum Thema: {$example->category}"),
                new Message('assistant', json_encode([
                    'reasoning' => "Belief '{$example->category}' als Grundlage fuer den Volksglaubenssatz. Startsequenz und Bestaetigungstag variieren.",
                    'blocks' => [
                        ['block_type' => 'A', 'label' => 'Startsequenz', 'content' => $example->block_a, 'sort_order' => 0],
                        ['block_type' => 'B', 'label' => 'Wahrnehmung', 'content' => $example->block_b, 'sort_order' => 1],
                        ['block_type' => 'C', 'label' => 'Volksglaubenssatz', 'content' => $example->block_c, 'belief_reference' => $example->category, 'sort_order' => 2],
                        ['block_type' => 'D', 'label' => 'Bestaetigungstag', 'content' => $example->block_d ?? '', 'sort_order' => 3],
                    ],
                ])),
            ])->all();
        }

        return [
            new Message('user', "Kontext:\n".implode("\n", [
                '- Branche: Handel',
                '- Produkt/Dienstleistung: Konsumgueter',
                '- Produktbeschreibung: Hochwertige Konsumgueter fuer Endkunden',
                '- Gespraechstyp: Verkaufsleitfaden POS',
                '- Gespraechskategorie: POS (Persoenliches Gespraech vor Ort, direkter Kontakt)',
                '- Anrede: Sie (formell)',
                '- Emotionaler Zustand: Skeptisch',
                '- Zielgruppe: Privatkunde',
                '- Rolle: Entscheider (trifft die finale Kaufentscheidung und kontrolliert das Budget)',
                '- Altersgruppe: 40-49',
                '',
                'Allgemeine Verkaufer-Vorbehalte:',
                '1. Zu viele schlechte Angebote am Markt',
                '',
                'Branchenspezifische Kundenbedenken (Handel):',
                '1. Schwer den richtigen Anbieter zu finden',
                '',
                'Produktspezifische Kundenbedenken (Konsumgueter):',
                '1. Qualitaet stimmt oft nicht mit dem Preis ueberein',
            ])."\n\nGeneriere unbestreitbare Wirklichkeiten."),
            new Message('assistant', json_encode([
                'reasoning' => 'Belief "zu viele schlechte Angebote" (general) -> leichtes Ja. Startsequenz: Vermutungsrahmen. Bestaetigungstag: oder?',
                'blocks' => [
                    ['block_type' => 'A', 'label' => 'Startsequenz', 'content' => 'Vermutlich', 'sort_order' => 0],
                    ['block_type' => 'B', 'label' => 'Wahrnehmung', 'content' => 'haben Sie sich an uns gewandt, weil Sie auf der Suche nach', 'sort_order' => 1],
                    ['block_type' => 'C', 'label' => 'Volksglaubenssatz', 'content' => 'einem wirklich guten Angebot sind', 'belief_reference' => 'zu viele schlechte Angebote am Markt', 'sort_order' => 2],
                    ['block_type' => 'D', 'label' => 'Bestaetigungstag', 'content' => 'oder?', 'sort_order' => 3],
                ],
            ])),
            new Message('user', "Kontext:\n".implode("\n", [
                '- Branche: Dienstleistung',
                '- Produkt/Dienstleistung: Beratungsleistung',
                '- Produktbeschreibung: Individuelle Beratung fuer Geschaeftskunden',
                '- Gespraechstyp: Verkaufsleitfaden POS',
                '- Gespraechskategorie: POS (Persoenliches Gespraech vor Ort, direkter Kontakt)',
                '- Anrede: Sie (formell)',
                '- Emotionaler Zustand: Genervt',
                '- Zielgruppe: Geschaeftsfuehrer KMU',
                '- Rolle: Entscheider (trifft die finale Kaufentscheidung und kontrolliert das Budget)',
                '- Altersgruppe: 40-49',
                '',
                'Allgemeine Verkaufer-Vorbehalte:',
                '1. Anbieter hoeren nicht zu',
                '',
                'Branchenspezifische Kundenbedenken (Dienstleistung):',
                '1. Berater machen zu schnell Angebote ohne zuzuhoeren',
                '',
                'Produktspezifische Kundenbedenken (Beratungsleistung):',
                '1. Beratung ist oft oberflaechlich und nicht individuell',
            ])."\n\nGeneriere unbestreitbare Wirklichkeiten."),
            new Message('assistant', json_encode([
                'reasoning' => 'Belief "Anbieter hoeren nicht zu" (industry) -> tieferes Ja. Startsequenz: Eventuell. Bestaetigungstag: sehe ich das richtig?',
                'blocks' => [
                    ['block_type' => 'A', 'label' => 'Startsequenz', 'content' => 'Eventuell', 'sort_order' => 0],
                    ['block_type' => 'B', 'label' => 'Wahrnehmung', 'content' => 'sind Sie ja schon einmal auf den einen oder anderen Anbieter gestossen, der viel zu schnell ein Angebot unterbreitet, ohne sich vorher genau im Klaren zu sein,', 'sort_order' => 1],
                    ['block_type' => 'C', 'label' => 'Volksglaubenssatz', 'content' => 'was Ihnen wirklich wichtig ist', 'belief_reference' => 'Anbieter hoeren nicht zu, machen zu schnell Angebote', 'sort_order' => 2],
                    ['block_type' => 'D', 'label' => 'Bestaetigungstag', 'content' => 'sehe ich das richtig?', 'sort_order' => 3],
                ],
            ])),
            new Message('user', "Kontext:\n".implode("\n", [
                '- Branche: Beratung',
                '- Produkt/Dienstleistung: Unternehmensberatung',
                '- Produktbeschreibung: Strategische Unternehmensberatung fuer den Mittelstand',
                '- Gespraechstyp: Verkaufsleitfaden POS',
                '- Gespraechskategorie: POS (Persoenliches Gespraech vor Ort, direkter Kontakt)',
                '- Anrede: Sie (formell)',
                '- Emotionaler Zustand: Skeptisch',
                '- Zielgruppe: Geschaeftsfuehrer Mittelstand',
                '- Rolle: Entscheider (trifft die finale Kaufentscheidung und kontrolliert das Budget)',
                '- Altersgruppe: 50-59',
                '',
                'Allgemeine Verkaufer-Vorbehalte:',
                '1. Unsicher ob der richtige Partner',
                '',
                'Branchenspezifische Kundenbedenken (Beratung):',
                '1. Berater versprechen viel und halten wenig',
                '',
                'Produktspezifische Kundenbedenken (Unternehmensberatung):',
                '1. Beratungsergebnisse sind schwer messbar',
            ])."\n\nGeneriere unbestreitbare Wirklichkeiten."),
            new Message('assistant', json_encode([
                'reasoning' => 'Belief "unsicher ob der richtige Partner" (product) -> verbindendes Ja. Startsequenz: Ich waere nicht ueberrascht. Bestaetigungstag: nicht wahr?',
                'blocks' => [
                    ['block_type' => 'A', 'label' => 'Startsequenz', 'content' => 'Ich waere jetzt ueberhaupt nicht ueberrascht, wenn', 'sort_order' => 0],
                    ['block_type' => 'B', 'label' => 'Wahrnehmung', 'content' => 'Sie gerade aus diesen Gruenden besonders sicher sein moechten,', 'sort_order' => 1],
                    ['block_type' => 'C', 'label' => 'Volksglaubenssatz', 'content' => 'den richtigen Anbieter gefunden zu haben', 'belief_reference' => 'unsicher ob der richtige Partner', 'sort_order' => 2],
                    ['block_type' => 'D', 'label' => 'Bestaetigungstag', 'content' => 'nicht wahr?', 'sort_order' => 3],
                ],
            ])),
        ];
    }

    public function schema(JsonSchema $schema): array
    {
        return [
            'reasoning' => $schema->string()->required(),
            'blocks' => $schema->array()->items(
                $schema->object([
                    'block_type' => $schema->string()->enum(['A', 'B', 'C', 'D'])->required(),
                    'label' => $schema->string()->required(),
                    'content' => $schema->string()->required(),
                    'belief_reference' => $schema->string()->required(),
                    'psychological_layer' => $schema->string()->enum(['environment', 'experience', 'values'])->required(),
                    'is_deduced' => $schema->boolean()->required(),
                    'sort_order' => $schema->integer()->min(0)->required(),
                ])->withoutAdditionalProperties()
            )->required(),
        ];
    }
}
