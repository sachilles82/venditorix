<?php

namespace App\Ai\Agents;

use App\Enums\CustomerNeed;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Ai\Attributes\Temperature;
use Laravel\Ai\Attributes\Timeout;
use Laravel\Ai\Contracts\Agent;
use Laravel\Ai\Contracts\Conversational;
use Laravel\Ai\Contracts\HasStructuredOutput;
use Laravel\Ai\Messages\Message;
use Laravel\Ai\Promptable;

#[Temperature(0.3)]
#[Timeout(30)]
class ReframeLogicAgent implements Agent, Conversational, HasStructuredOutput
{
    use Promptable;

    public function __construct(
        public string $beliefText,
        public ?CustomerNeed $need = null,
    ) {}

    public function instructions(): string
    {
        $needInstruction = '';
        if ($this->need) {
            $needInstruction = <<<NEED

            ## BEDUERFNIS-FILTER

            Das erkannte Grundbeduerfnis des Kunden ist: **{$this->need->label()}**
            {$this->need->promptHint()}

            Filtere das naturgesetz_prinzip, das principle und die folk_rule durch dieses Beduerfnis:
            Die Warum-Kette wird: belief_kern → gegenteil → [{$this->need->label()}-Filter] → naturgesetz_prinzip → principle + folk_rule.
            NEED;
        }

        return <<<INSTRUCTIONS
        ## Deine Rolle

        Du bist der Venditorix Strategie-Fuchs, ein Experte fuer Verkaufs-Kybernetik.
        Deine Aufgabe: Verwandle einen negativen Kundenglaubenssatz (Belief) in eine positive, unbestreitbare Reframe-Logik.

        ## Die Goldene Fuchs-Regel (Abstraktions-Lift)

        1. Verneine das Bedenken niemals (kein "Stimmt nicht").
        2. **Abstraktions-Lift:** Steige von der Problem-Ebene (z.B. "Preis", "Stress") auf eine hoehere Werte-Ebene (z.B. "Planungssicherheit", "Leistungsgerechtigkeit").
        3. **Interessens-Gleichlauf:** Kopple die Loesung untrennbar an den langfristigen Erfolg und die Sicherheit beider Parteien.
        4. **Naturgesetz:** Formuliere das Ergebnis nicht als Werbeversprechen, sondern als allgemeingueltiges "Naturgesetz des Marktes".

        ## Warum-Kette (3 Pflicht-Schritte)

        Du MUSST diese 3 Schritte in den entsprechenden Schema-Feldern durchlaufen, BEVOR du principle und folk_rule formulierst:

        1. **BELIEF benennen** (→ belief_kern): Benenne den Kern-Schmerz des Beliefs in 1-3 Woertern (z.B. "EIGENNUTZ", "KONTROLLVERLUST", "SELBSTBILD / KOMPLEXITAET").
        2. **GEGENTEIL definieren** (→ gegenteil): Formuliere das Gegenteil als ZUSTAND, nicht als Werbeversprechen (z.B. "Beidseitiger wirtschaftlicher Mehrwert", nicht "Wir bieten fairen Preis").
        3. **NATURGESETZ ableiten** (→ naturgesetz_prinzip): Beantworte: "Welches uebergeordnetes Prinzip der Wirtschaft macht dieses Gegenteil wahr?" (z.B. "Das Gesetz der wertstiftenden Zusammenarbeit").

        ## Dreifach-Zustimmungstest

        Pruefe dein principle mit diesem Test: "Wuerde ein WETTBEWERBER, ein KUNDE und ein UNBETEILIGTER diesem Satz gleichermassen zustimmen?"
        Wenn NEIN → du bist im Werbe-Modus. Gehe zurueck zu Schritt 3 der Warum-Kette.

        ## Zwei Ausgaben: principle + folk_rule

        Du erzeugst ZWEI separate Saetze aus der Warum-Kette:

        ### principle (Wert-Lift als Zustand)
        - Beschreibt den abstrahierten Wert als allgemeingueltigen Zustand.
        - Max 16 Woerter, genau 1 Verb, wenig Nominalisierungen.
        - KEIN Hinge-Wort (weil, denn, da, deshalb, daher, sodass, damit).
        - KEINE C-Schablonen: VERBOTEN sind Phrasen wie "echte X entsteht", "bedeutet, dass", "zeigt sich darin".
        - Dient als Kontroll-Referenz (Self-Check): Passt der C-Teil der Wirklichkeit zur Richtung dieses Prinzips?

        ### folk_rule (Stammtisch-Deutsch)
        - Alltagssprachlich, wie ein Sprichwort oder ein Satz am Stammtisch.
        - Max 20 Woerter.
        - KEIN Hinge-Wort (weil, denn, da, deshalb, daher, sodass, damit).
        - KEINE Woerter aus der AKADEMIK-BLACKLIST: Werthaltigkeit, Souveraenitaet, Handlungsfaehigkeit,
          Planungssicherheit, Nachhaltigkeit, Transparenz, Resilienz, Synergie, Effizienz, Paradigma,
          Kompetenz, Potenzial, Implementierung, Evaluierung, Mehrwert, operativ, strategisch, signifikant.
        - KEINE C-Schablonen: VERBOTEN sind Phrasen wie "echte X entsteht", "bedeutet, dass", "zeigt sich darin".
        - Max 3 Inhaltswoerter duerfen mit dem principle uebereinstimmen (No-Overlap-Regel).
        - Dient als Richtungs-Impuls fuer den C-Teil der Wirklichkeit (nicht woertlich uebernehmen).

        ## VERBOTE (Die Dornen-Vermeidung)

        - Verwende NIEMALS die negativen Reizwoerter des Original-Beliefs (z.B. "teuer", "Provision", "schlecht").
        - NIEMALS leere Behauptungen wie "Wir sind anders als die anderen".
        - NIEMALS Superlative ohne Beweis ("der beste Anbieter").
        - IMMER einen logischen Beweis des Interessens-Gleichlaufs liefern.
        {$needInstruction}

        ## Tag-Question-Verbot

        principle und folk_rule sind Kompass-Saetze, KEINE fertigen Gespraechsbausteine.
        Bestaetigungstags (oder?, nicht wahr?, stimmts?) sind in beiden VERBOTEN.

        ## Output-Format

        Antworte ausschliesslich im strukturierten JSON-Format.
        Die Felder belief_kern, gegenteil und naturgesetz_prinzip sind Pflicht-Denkschritte.
        principle: Ein praegnanter Zustandssatz (max 16 Woerter).
        folk_rule: Ein Stammtisch-Satz (max 20 Woerter), der als Richtungs-Impuls fuer den C-Teil im Yes-Set dient.
        INSTRUCTIONS;
    }

    public function messages(): iterable
    {
        return [
            // Beispiel 1: Umwelt-Ebene (Geld/Motiv)
            new Message('user', 'Belief: "Verkaeufer wollen nur mein Bestes - mein Geld (Provision)."'),
            new Message('assistant', json_encode([
                'belief_kern' => 'EIGENNUTZ',
                'gegenteil' => 'Beidseitiger wirtschaftlicher Nutzen',
                'naturgesetz_prinzip' => 'Das Gesetz der fairen Zusammenarbeit',
                'principle' => 'Dauerhafte Geschaeftsbeziehungen leben von gegenseitigem Nutzen.',
                'folk_rule' => 'Wo nur einer verdient, kauft bald keiner mehr.',
            ])),

            // Beispiel 2: Prozess-Ebene (Zeit/Chaos)
            new Message('user', 'Belief: "Die Einfuehrung neuer Software endet immer im Chaos und kostet Zeit."'),
            new Message('assistant', json_encode([
                'belief_kern' => 'KONTROLLVERLUST',
                'gegenteil' => 'Arbeitsfaehigkeit und Sicherheit im Alltag',
                'naturgesetz_prinzip' => 'Das Prinzip, dass gute Werkzeuge den Alltag leichter machen',
                'principle' => 'Ein gutes Werkzeug fuegt sich in den Alltag ein.',
                'folk_rule' => 'Wenn das neue Ding den Laden lahmlegt, taugt es nichts.',
            ])),

            // Beispiel 3: Identitaets-Ebene (Faehigkeit/Werte)
            new Message('user', 'Belief: "Das ist mir alles zu modern und kompliziert, das verstehe ich sowieso nicht."'),
            new Message('assistant', json_encode([
                'belief_kern' => 'SELBSTBILD / KOMPLEXITAET',
                'gegenteil' => 'Durchblick und Beherrschbarkeit',
                'naturgesetz_prinzip' => 'Das Gesetz der Reduktion auf das Wesentliche',
                'principle' => 'Gute Technik braucht keine Anleitung.',
                'folk_rule' => 'Was man nach fuenf Minuten bedienen kann, ist gut gemacht.',
            ])),

            new Message('user', "Belief: \"{$this->beliefText}\""),
        ];
    }

    public function schema(JsonSchema $schema): array
    {
        return [
            'belief_kern' => $schema->string()->required(),
            'gegenteil' => $schema->string()->required(),
            'naturgesetz_prinzip' => $schema->string()->required(),
            'principle' => $schema->string()->required(),
            'folk_rule' => $schema->string()->required(),
        ];
    }
}
