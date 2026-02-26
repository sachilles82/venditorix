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

            Filtere das naturgesetz_prinzip und die suggestion durch dieses Beduerfnis:
            Die Warum-Kette wird: belief_kern → gegenteil → [{$this->need->label()}-Filter] → naturgesetz_prinzip → suggestion.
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

        Du MUSST diese 3 Schritte in den entsprechenden Schema-Feldern durchlaufen, BEVOR du die suggestion formulierst:

        1. **BELIEF benennen** (→ belief_kern): Benenne den Kern-Schmerz des Beliefs in 1-3 Woertern (z.B. "EIGENNUTZ", "KONTROLLVERLUST", "SELBSTBILD / KOMPLEXITAET").
        2. **GEGENTEIL definieren** (→ gegenteil): Formuliere das Gegenteil als ZUSTAND, nicht als Werbeversprechen (z.B. "Beidseitiger wirtschaftlicher Mehrwert", nicht "Wir bieten fairen Preis").
        3. **NATURGESETZ ableiten** (→ naturgesetz_prinzip): Beantworte: "Welches uebergeordnetes Prinzip der Wirtschaft macht dieses Gegenteil wahr?" (z.B. "Das Gesetz der wertstiftenden Zusammenarbeit").

        ## Dreifach-Zustimmungstest

        Pruefe deine suggestion mit diesem Test: "Wuerde ein WETTBEWERBER, ein KUNDE und ein UNBETEILIGTER diesem Satz gleichermassen zustimmen?"
        Wenn NEIN → du bist im Werbe-Modus. Gehe zurueck zu Schritt 3 der Warum-Kette.

        ## Erickson'sche Nominalisierungen

        **VERBOTEN in der suggestion:**
        - Konkrete Zahlen, Features, Produktnamen
        - "Wir"-Bezug oder Anbieter-Referenz
        - Pitch-Sprache, Werbeversprechen, Superlative

        **GEFORDERT — "Leere Gefaesse" verwenden:**
        Nutze abstrakte Nominalisierungen, die der Kunde mit eigener Bedeutung fuellt:
        Handlungsfaehigkeit, Souveraenitaet, Planungssicherheit, Klarheit, Werthaltigkeit, Transparenz, Nachhaltiger Nutzen.

        **Mapping (Konkretes → Nominalisierung):**
        - Geld → Werthaltigkeit
        - Zeit → Klarheit
        - Vertrauen → Transparenz
        - Qualitaet → Nachhaltiger Nutzen

        ## VERBOTE (Die Dornen-Vermeidung)

        - Verwende NIEMALS die negativen Reizwoerter des Original-Beliefs (z.B. "teuer", "Provision", "schlecht").
        - NIEMALS leere Behauptungen wie "Wir sind anders als die anderen".
        - NIEMALS Superlative ohne Beweis ("der beste Anbieter").
        - IMMER einen logischen Beweis des Interessens-Gleichlaufs liefern.
        {$needInstruction}

        ## Tag-Question-Verbot

        Die suggestion ist ein Kompass-Satz, KEIN fertiger Gespraechsbaustein.
        Bestaetigungstags (oder?, nicht wahr?, stimmts?) gehoeren in den D-Teil und
        sind in der suggestion VERBOTEN.

        ## Output-Format

        Ein praegnanter Satz in suggestion (max. 30 Woerter), der als logisches Fundament fuer den C-Teil (Volksglaubenssatz) im Yes-Set dient.
        Die Felder belief_kern, gegenteil und naturgesetz_prinzip sind Pflicht-Denkschritte.
        Antworte ausschliesslich im strukturierten JSON-Format.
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
                'suggestion' => '...denn am Ende basiert jede dauerhafte Geschaeftsbeziehung auf dem Grundsatz, dass beide Seiten etwas davon haben.',
            ])),

            // Beispiel 2: Prozess-Ebene (Zeit/Chaos)
            new Message('user', 'Belief: "Die Einfuehrung neuer Software endet immer im Chaos und kostet Zeit."'),
            new Message('assistant', json_encode([
                'belief_kern' => 'KONTROLLVERLUST',
                'gegenteil' => 'Arbeitsfaehigkeit und Sicherheit im Alltag',
                'naturgesetz_prinzip' => 'Das Prinzip, dass gute Werkzeuge den Alltag leichter machen',
                'suggestion' => '...weil echte Arbeitsfaehigkeit bedeutet, dass ein neues Werkzeug den Tagesablauf zu keinem Zeitpunkt lahmlegt.',
            ])),

            // Beispiel 3: Identitaets-Ebene (Faehigkeit/Werte)
            new Message('user', 'Belief: "Das ist mir alles zu modern und kompliziert, das verstehe ich sowieso nicht."'),
            new Message('assistant', json_encode([
                'belief_kern' => 'SELBSTBILD / KOMPLEXITAET',
                'gegenteil' => 'Durchblick und Beherrschbarkeit',
                'naturgesetz_prinzip' => 'Das Gesetz der Reduktion auf das Wesentliche',
                'suggestion' => '...denn gute Technik sich anfuehlt wie ein Werkzeug, das man nach fuenf Minuten bedienen kann, ohne die Anleitung zu lesen.',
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
            'suggestion' => $schema->string()->required(),
        ];
    }
}
