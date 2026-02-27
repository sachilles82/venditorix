<?php

namespace App\Ai\Agents;

use App\Ai\Support\EmpathyKernel;
use App\Enums\PsychologicalLayer;
use App\Models\Script;
use App\Support\DramaturgieProfile;
use App\Support\EbenenResonanz;
use App\Support\FuchsIntensitaet;
use App\Support\FuchsVokabular;
use App\Support\PsychologicalThornMap;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\Support\Collection;
use Laravel\Ai\Contracts\Agent;
use Laravel\Ai\Contracts\Conversational;
use Laravel\Ai\Contracts\HasStructuredOutput;
use Laravel\Ai\Promptable;
use Stringable;

abstract class StageAgent implements Agent, Conversational, HasStructuredOutput
{
    use Promptable;

    public function __construct(public Script $script) {}

    abstract public function stageNumber(): int;

    abstract public function instructions(): Stringable|string;

    abstract public function messages(): iterable;

    abstract public function schema(JsonSchema $schema): array;

    /**
     * Transform the raw AI response into the flat blocks format for downstream processing.
     * Override in subclasses that use a different schema structure.
     *
     * @return array{reasoning: string, blocks: array}
     */
    public function transformResponse(array $response): array
    {
        return $response;
    }

    public function scriptContext(): string
    {
        $beliefs = $this->script->beliefs->groupBy(fn ($b) => $b->psychological_layer->value);
        $audience = $this->script->targetAudience;

        return implode("\n", array_filter([
            "- Branche: {$this->script->industry->name}",
            "- Produkt/Dienstleistung: {$this->script->product?->name}",
            $this->script->product?->description
                ? "- Produktbeschreibung: {$this->script->product->description}"
                : null,
            "- Gespraechstyp: {$this->script->speech_type->label()}",
            "- Gespraechskategorie: {$this->script->speech_type->categoryLabel()}",
            "- Anrede: {$this->script->formality->label()}",
            "- Emotionaler Zustand: {$this->script->customer_mood->label()}",
            "- Zielgruppe: {$audience?->name}",
            $audience?->role
                ? "- Rolle: {$audience->role->label()} ({$audience->role->description()})"
                : null,
            $audience?->age_group
                ? "- Altersgruppe: {$audience->age_group->label()}"
                : null,
            $audience?->description
                ? "- Persona-Beschreibung: {$audience->description}"
                : null,
            '',
            'Umwelt-Ebene (Block 1 — Leichtes Ja):',
            $this->formatLayerBeliefs($beliefs->get(PsychologicalLayer::Environment->value, collect())),
            '',
            'Erfahrungs-Ebene (Block 2 — Tieferes Ja):',
            $this->formatLayerBeliefs($beliefs->get(PsychologicalLayer::Experience->value, collect())),
            '',
            'Werte-Ebene (Block 3 — Verbindendes Ja):',
            $this->formatLayerBeliefs($beliefs->get(PsychologicalLayer::Values->value, collect())),
        ]));
    }

    /**
     * Kamera-Regel: Erzwingt sensorische, filmbare Szenen im B-Teil.
     * Verbietet abstrakte Verben und fordert konkrete Ort/Handlung/Gegenstand-Anker.
     */
    protected function cameraRuleInstruction(): string
    {
        return <<<'RULE'
        ## KAMERA-REGEL fuer Teil B (Wahrnehmungsbruecke) — PFLICHT

        Stelle dir eine Filmkamera vor: Teil B darf NUR beschreiben, was die Kamera sehen, hoeren oder aufnehmen koennte.

        ### VERBOTENE WOERTER im B-Teil (Abstraktions-Blacklist):
        "Gefuehl", "bemerken", "spueren", "ahnen", "wissen", "denken", "erleben", "empfinden",
        "Eindruck", "Stress", "Probleme", "Herausforderung", "Situation", "Umstaende"

        ### PFLICHT-ELEMENTE im B-Teil (mindestens 2 von 3):
        1. **ORT** — Wo steht/sitzt der Kunde? (Buero, Autohaus, Wohnzimmer, Konferenzraum...)
        2. **HANDLUNG** — Was TUT er/sie konkret? (blickt auf, blaettert durch, greift zum Telefon, tippt...)
        3. **GEGENSTAND** — Welches konkrete Objekt ist im Bild? (Rechnung, Bildschirm, Vertrag, Telefon...)

        ### SYMPTOM-PFLICHT:
        Die Szene in B MUSS das sichtbare Symptom des urspruenglichen Bedenkens (Beliefs) zeigen.
        Benenne den Belief NICHT — zeige seine filmbare Auswirkung!
        Beispiel: Belief = "Angst vor Kontrollverlust"
        → FALSCH: "Sie fuehlen, dass Ihnen die Kontrolle entgleitet"
        → RICHTIG: "Sie sitzen vor dem Bildschirm, eine Fehlermeldung blinkt rot, und niemand im Team kann Ihnen sagen, was genau passiert ist"

        ### SELBST-CHECK fuer den B-Teil:
        "Koennte ein Kameramann diese Szene filmen? Wenn nicht → umschreiben!"

        SCHLECHT: "haben Sie auch schon bemerkt, dass der Zeitdruck zunimmt"
        → Kamera sieht: NICHTS. "Zeitdruck" ist unsichtbar.

        GUT: "sitzen Sie im Buero, der naechste Termin klopft schon an, und auf dem Bildschirm blinken noch drei offene Angebote"
        → Kamera sieht: Buero, Tuer, Bildschirm, blinkende Angebote. BILD entsteht!

        GUT: "stehen Sie beim Kunden im Wohnzimmer, der alte Vertrag liegt aufgeschlagen auf dem Tisch, und die Frage nach den Konditionen haengt im Raum"
        → Kamera sieht: Wohnzimmer, Vertrag auf Tisch, Gespraechssituation. BILD entsteht!
        RULE;
    }

    /**
     * Abstraktions-Lift: Erzwingt den Dritter-Person-Test fuer den C-Teil.
     * Stellt sicher, dass C wie ein Naturgesetz klingt, nicht wie ein Pitch.
     */
    protected function abstractionLiftInstruction(): string
    {
        return <<<'RULE'
        ## ABSTRAKTIONS-LIFT fuer Teil C (Volksglaubenssatz) — PFLICHT

        Teil C ist das "Naturgesetz des Marktes". Er darf NIEMALS wie ein Verkaufsargument klingen.

        ### DER DRITTER-PERSON-TEST:
        Lies deinen C-Teil und frage: "Wuerde ein voellig unbeteiligter Dritter — ein Taxifahrer,
        eine Lehrerin, ein Rentner — diesem Satz sofort zustimmen, ohne den Kontext zu kennen?"
        - JA → Der Satz ist ein Truism. RICHTIG.
        - NEIN → Der Satz ist ein Pitch. FALSCH. Umformulieren!

        ### VERBOTENE MUSTER im C-Teil:
        1. **Pitch-Sprache:** "wir bieten", "unser Service", "unsere Loesung", Produktnamen, Firmennamen
        2. **Dornen-Woerter:** Die negativen Reizwoerter des Original-Beliefs (siehe DORNEN-BLACKLIST)
        3. **Vergleiche:** "besser als", "anders als andere", "im Gegensatz zu"
        4. **Superlative ohne Beweis:** "das Beste", "die sicherste", "einzigartig"
        5. **Bedingte Formulierungen:** "wenn Sie sich fuer X entscheiden", "mit dem richtigen Partner"

        ### PFLICHT-QUALITAET des C-Teils:
        Der Satz muss auf einer HOEHEREN logischen Ebene operieren als der Belief — aber in ALLTAGSSPRACHE.
        - Belief spricht ueber GELD → C spricht ueber "gutes Gefuehl beim Geldausgeben", "lohnt sich im Alltag"
        - Belief spricht ueber ZEIT → C spricht ueber "Ruhe im Kopf", "nicht staendig nachfragen muessen"
        - Belief spricht ueber VERTRAUEN → C spricht ueber "sich aufeinander verlassen koennen", "Wort halten"
        - Belief spricht ueber QUALITAET → C spricht ueber "funktioniert einfach", "macht was es soll"

        ### SELBST-CHECK fuer den C-Teil:
        "Klingt dieser Satz wie etwas, das man am Stammtisch oder in der Werkstatt sagen wuerde?"
        - JA → Einfach genug. RICHTIG.
        - NEIN → Klingt nach Unternehmensberatung. VEREINFACHEN!

        SCHLECHT: "dass ein guter Berater Ihnen dabei hilft, die richtige Entscheidung zu treffen"
        → PITCH! Klingt nach Werbung fuer den Berater.

        GUT: "dass man sich bei grossen Entscheidungen am wohlsten fuehlt, wenn man alle Fakten kennt"
        → STAMMTISCH! So redet man wirklich.

        SCHLECHT: "dass professionelle Begleitung den Unterschied macht"
        → PITCH! "professionelle Begleitung" = verkleidetes Verkaufsargument.

        GUT: "dass man die wirklich wichtigen Entscheidungen im Leben am liebsten trifft, wenn man sich rundum informiert fuehlt"
        → STAMMTISCH! Gilt fuer jeden Menschen, in jeder Situation.
        RULE;
    }

    /**
     * Logik-Bruecke: Erzwingt die Mangel-Gesetz-Kette zwischen B und C.
     * B zeigt den Mangel, C liefert das Gesetz. Kausale Scharniere sind Pflicht.
     */
    protected function logicBridgeInstruction(): string
    {
        return <<<'RULE'
        ## LOGIK-BRUECKE: B fuehrt zu C wie Beweis zu Urteil — PFLICHT

        Teil B und Teil C sind KEINE getrennten Saetze. Sie bilden eine logische Einheit:
        B zeigt den MANGEL → C liefert das GESETZ, das den Mangel erklaert.

        ### DIE MANGEL-GESETZ-FORMEL:
        1. Identifiziere den KERN-MANGEL des Beliefs (Was fehlt dem Kunden in seiner Welt?)
        2. Teil B: Zeige eine FILMBARE SZENE, in der dieser Mangel sichtbar wird (Kamera-Regel!)
        3. Teil C: Formuliere das NATURGESETZ, das erklaert, WARUM dieser Mangel existiert
           und wie die Welt OHNE diesen Mangel aussieht.

        ### KAUSALE SCHARNIERE (B → C Uebergangswoerter) — PFLICHT:
        Der Uebergang von B zu C MUSS ein kausales Scharnier enthalten:
        - "...weil..." / "...denn..." / "...da..."
        Diese Konjunktionen loesen im Gehirn des Kunden den "Beweis-Modus" aus:
        Er hoert die Szene (B), dann das "weil", "denn" oder "da" — und sein Verstand ERWARTET eine logische Wahrheit.
        Das Naturgesetz in C wird dadurch nicht als Meinung, sondern als Schlussfolgerung empfangen.

        PFLICHT: Teil C beginnt IMMER mit oder enthaelt ein kausales Scharnier-Wort.
        SCHLECHT: B endet. C beginnt neu als eigener Gedanke.
        GUT: "...und dabei im Hinterkopf gerechnet haben, weil man sich erst gut fuehlt, wenn man von Anfang an weiss, was auf einen zukommt"

        ### DER BRUECKEN-TEST:
        Lies B und C zusammen und pruefe: "Beweist die Szene in B, dass das Gesetz in C wahr sein MUSS?"
        - JA → Die Bruecke steht. Der Kunde denkt: "Stimmt, genau SO ist es!"
        - NEIN → B und C sind entkoppelt. Der Kunde denkt: "Was hat das eine mit dem anderen zu tun?"

        ### MANGEL-GESETZ-PAARE (Beispiele):

        Belief: "IT-Projekte werden immer teurer"
        MANGEL: Fehlende Kostenkontrolle
        B: "...auf eine Schlussrechnung starren, auf der Positionen auftauchen, die im ersten Angebot nirgends standen..."
        C: "...da man sich erst dann gut fuehlt, wenn man von Anfang an weiss, was auf einen zukommt"
        BRUECKE: Die unerwarteten Positionen (B) beweisen, dass man ohne klare Ansage nur raten kann (C). ✓

        Belief: "Berater erzaehlen nur, was man hoeren will"
        MANGEL: Fehlende Ehrlichkeit
        B: "...in einem Beratungsgespraech sitzen und merken, dass Ihnen zum dritten Mal dieselbe Folie mit denselben Zahlen gezeigt wird, ohne dass jemand die unbequeme Frage anspricht..."
        C: "...denn man vertraut jemandem erst dann, wenn er auch die Dinge anspricht, die man nicht so gerne hoert"
        BRUECKE: Die vermiedene unbequeme Frage (B) beweist, dass Vertrauen nur durch Ehrlichkeit entsteht (C). ✓

        ### ANTI-PATTERN: Entkoppelte B-C-Paare
        SCHLECHT:
        B: "...im Buero sitzen und telefonieren..."
        C: "...dass Qualitaet sich langfristig immer auszahlt"
        → ENTKOPPELT! Telefonieren beweist NICHTS ueber Qualitaet. Kein logischer Zusammenhang.

        ### REASONING-PFLICHT:
        Im "reasoning"-Feld MUSS fuer jede Wirklichkeit die Bruecken-Logik dokumentiert werden:
        "MANGEL in B: [konkreter Mangel]. GESETZ in C: [Naturgesetz]. BRUECKE: [Mangel] beweist [Gesetz]."
        RULE;
    }

    /**
     * Anti-Akademik-Filter: Erzwingt "Fuchs-Sprache" (einfach, direkt, bodenstaendig)
     * und verbietet akademisches Berater-Gequatsche.
     */
    protected function antiAkademikFilterInstruction(?int $intensityLevel = null): string
    {
        $forbidden = implode(', ', FuchsVokabular::FORBIDDEN_TERMS);
        $preferred = implode(', ', FuchsVokabular::PREFERRED_TERMS);

        $rule = <<<RULE
        ## ANTI-AKADEMIK-FILTER (Fuchs-Sprache vs. Berater-Sprech) — PFLICHT

        Du musst klingen wie ein erfahrener Praktiker, der sein Handwerk seit 20 Jahren beherrscht —
        NICHT wie ein Theoretiker, der gerade seine PowerPoint-Praesentation vorliest.

        ### K.O.-KRITERIUM: BERATER-SPRECH-BLACKLIST
        Die folgenden Woerter sind VERBOTEN und fuehren zum sofortigen Qualitaets-Reject:
        {$forbidden}

        ### FUCHS-WOERTER (nutze stattdessen einfache, aktive Verben):
        {$preferred}

        ### DIE STAMMTISCH-FORMEL:
        Lies jeden Satz und frage: "Wuerde man das so am Stammtisch oder in einer Werkstatt sagen?"
        - JA → Der Satz ist fuchsig. BEHALTEN.
        - NEIN → Der Satz klingt nach Unternehmensberatung. UMSCHREIBEN!

        ### DER 12-JAEHRIGEN-TEST:
        "Wuerde ein 12-Jaehriger diesen Satz verstehen?"
        - JA → Einfach genug. RICHTIG.
        - NEIN → Zu akademisch. VEREINFACHEN!

        In der Fuchs-Welt ist Einfachheit die hoechste Form der Raffinesse.

        ### BERATER-SPRECH vs. FUCHS-SPRACHE (Beispiele):

        SCHLECHT: "Wir optimieren Ihre Prozesse."
        GUT: "Wir schauen, dass es bei Ihnen runder laeuft."

        SCHLECHT: "Die Implementierung erfolgt zeitnah."
        GUT: "Wir machen das in den naechsten Tagen fertig."

        SCHLECHT: "Das ist fuer Sie zielfuehrend."
        GUT: "Das bringt Sie wirklich weiter."

        SCHLECHT: "Innerhalb der Wertschoepfungskette..."
        GUT: "Da, wo bei Ihnen das Geld verdient wird..."
        RULE;

        $intensityLevel ??= $this->script->fuchs_intensity ?? 3;

        if ($intensityLevel >= 4) {
            $profile = FuchsIntensitaet::forLevel($intensityLevel);
            if ($profile->additionalForbidden !== []) {
                $extraForbidden = implode(', ', $profile->additionalForbidden);
                $rule .= <<<EXTRA

        ### ERWEITERTE BLACKLIST (Fuchs-Intensitaet Level {$intensityLevel})
        Auf diesem Intensitaets-Level sind zusaetzlich VERBOTEN:
        {$extraForbidden}

        Ersetze diese Woerter durch Erickson'sche Nominalisierungen oder konkrete Fuchs-Sprache.
        EXTRA;
            }
        }

        return $rule;
    }

    /**
     * Mood-Amplification: Uebersetzt den CustomerMood in harte, unverhandelbare
     * Formatierungs-Befehle (Satzlaenge, Fuellwort-Toleranz, Fokus-Teil).
     */
    protected function moodAmplificationInstruction(): string
    {
        $constraints = $this->script->customer_mood->hardConstraints();
        $fillerPercent = (int) ($constraints->fillerWordAllowance * 100);

        return <<<RULE
        ## MOOD-AMPLIFICATION — Unverhandelbare Formatierungs-Befehle (PFLICHT)

        Der Kunde ist: {$this->script->customer_mood->label()}.
        Diese Befehle sind NICHT verhandelbar. Sie ueberschreiben alle anderen Laengen-Empfehlungen.

        ### HARTE REGELN:
        - **Maximale Satzlaenge: {$constraints->maxWordsPerSentence} Woerter.** Jeder Satz mit mehr Woertern ist ein FEHLER. Zaehle nach!
        - **Fuellwort-Toleranz: {$fillerPercent}%.** Reduziere Fuellwoerter (also, auch, eigentlich, halt, schon, ja, doch) auf dieses Maximum.
        - **Fokus-Teil: {$constraints->focusPart}.** Investiere die meiste sprachliche Energie in Teil {$constraints->focusPart}. Die anderen Teile duerfen kuerzer ausfallen.

        ### TONALITAET:
        {$constraints->tonalityDirective}
        RULE;
    }

    /**
     * Fuchs-Intensitaet: Steuert die psychologische Verdichtung (Nominalisierungs-Dichte,
     * Wortwahl-Verschaerfung, Kamera-Regel-Schaerfe) basierend auf dem Level 1-5.
     */
    protected function intensityInstruction(): string
    {
        $level = $this->script->fuchs_intensity ?? 3;
        $profile = FuchsIntensitaet::forLevel($level);
        $nominalisierungen = implode(', ', $profile->forcedNominalisierungen);
        $kameraPercent = (int) ($profile->kameraRegelSchaerfe * 100);

        $instruction = <<<RULE
        ## FUCHS-INTENSITAET — Psychologische Verdichtung (Level {$level}/5: {$profile->label})

        ### VERDICHTUNGS-STUFE:
        {$profile->promptDirective}

        ### NOMINALISIERUNGS-PFLICHT:
        RULE;

        if ($profile->forcedNominalisierungen !== []) {
            $instruction .= "\n    Verwende BEVORZUGT diese Erickson'schen Nominalisierungen: {$nominalisierungen}.";
            $instruction .= "\n    Nominalisierungs-Dichte: Mindestens ".(int) ($profile->nominalisierungsDichte * 100).'% der Substantive im C-Teil sollen abstrakte Werte-Begriffe sein.';
        }

        $instruction .= "\n\n    ### KAMERA-REGEL-SCHAERFE: {$kameraPercent}%";
        if ($profile->kameraRegelSchaerfe >= 0.8) {
            $instruction .= "\n    Teil B: NUR physisch greifbare, filmbare Bilder. Abstrakte Begriffe in Teil B sind VERBOTEN.";
        }

        return $instruction;
    }

    /**
     * Ebenen-Kalibrierung: Erzwingt unterschiedliche Tonfaelle pro psychologischer Ebene.
     * Umwelt = kuehl/distanziert, Prozess = pragmatisch/aktiv, Werte = warm/verbindend.
     */
    protected function psychologicalLayerInstruction(): string
    {
        return EbenenResonanz::allLayersPrompt();
    }

    /**
     * Designprinzip: B-Zone (Gedankenlesen, kundenspezifisch) vs. C-Zone (Pacing, universell).
     * Empathy befeuert B, Kybernetik stabilisiert C.
     */
    protected function empathyZoneDesignPrinzip(): string
    {
        $layerBFokus = collect(PsychologicalLayer::cases())
            ->map(function (PsychologicalLayer $layer) {
                $profile = DramaturgieProfile::forLayer($layer);

                return "        - {$layer->label()} (Wirklichkeit {$profile->position}): {$profile->bFokus}";
            })
            ->implode("\n");

        return <<<RULE
        ## DESIGNPRINZIP: B-Zone vs. C-Zone

        B = GEDANKENLESEN-ZONE (maximal kundenspezifisch)
        - Die Szene im B-Teil muss den Kunden in SEINER Welt zeigen
        - Nutze Mirror Tokens (Originalsprache des Kunden) woertlich
        - Zeige das SYMPTOM des Fears/Pain als filmbare Szene
        - Je praeziser die Szene, desto staerker der "Woher weiss der das?"-Effekt

        ### B-FOKUS PRO LAYER (was das Gedankenlesen pro Ebene zeigen muss):
        {$layerBFokus}

        C = PACING-ZONE (maximal allgemein)
        - Der Volksglaubenssatz im C-Teil muss universell sein
        - Taxifahrer-Test: Wuerde ein Unbeteiligter sofort nicken?
        - Das Longing/Gain schwingt als HOEHERER WERT mit, nicht als Pitch
        - Abstraktions-Lift: Problem-Ebene → Wert-Ebene

        REGEL: Empathy befeuert B. Kybernetik stabilisiert C.
        RULE;
    }

    /**
     * Render the EmpathyKernel as a structured prompt context block
     * for injection into stage agent instructions.
     */
    protected function empathyKernelContext(EmpathyKernel $kernel): string
    {
        $fears = implode(', ', $kernel->fears);
        $longings = implode(', ', $kernel->longings);
        $doubts = implode(', ', $kernel->doubts);
        $tokens = implode(', ', $kernel->mirrorTokens);
        $criteria = implode(', ', $kernel->decisionCriteria);

        $anchors = '';
        foreach ($kernel->sceneAnchors as $layer => $items) {
            $anchors .= "\n  {$layer}:";
            foreach ($items as $item) {
                $ort = $item['ort'] ?? '';
                $handlung = $item['handlung'] ?? '';
                $gegenstand = $item['gegenstand'] ?? '';
                $anchors .= "\n    - Ort: {$ort}, Handlung: {$handlung}, Gegenstand: {$gegenstand}";
            }
        }

        return <<<CONTEXT
        ## Kunden-Psychologie (EmpathyKernel)

        Aengste: {$fears}
        Sehnsuechte: {$longings}
        Zweifel: {$doubts}
        Kundensprache (Mirror Tokens): {$tokens}
        Entscheidungskriterien: {$criteria}
        Dramaturgie: {$kernel->throughline}

        Szene-Anker pro Ebene:
        {$anchors}
        CONTEXT;
    }

    private function formatLayerBeliefs(Collection $beliefs): string
    {
        if ($beliefs->isEmpty()) {
            return '- keine (kontextuelle Deduktion erforderlich)';
        }

        return $beliefs->values()->map(function ($belief, int $i) {
            $dornen = $this->extractDornen($belief->text);
            $dornenList = implode(', ', array_map(fn (string $w) => '"'.$w.'"', $dornen));

            $line = ($i + 1).'. Negatives Bedenken: "'.$belief->text.'"';
            $line .= "\n   DORNEN-BLACKLIST (diese Woerter NIEMALS im B- oder C-Teil verwenden!): [{$dornenList}]";

            if ($belief->positive_reframe_logic) {
                $reframe = $belief->positive_reframe_logic;
                $folkRule = $reframe['folk_rule'] ?? $reframe['suggestion'] ?? null;
                $principle = $reframe['principle'] ?? null;

                if ($folkRule) {
                    $line .= "\n   -> RICHTUNGS-IMPULS (folk_rule — Kompass fuer Teil C, nicht woertlich uebernehmen): \"{$folkRule}\"";
                }
                if ($principle) {
                    $line .= "\n   -> KONTROLL-REFERENZ (principle — Self-Check: Passt mein C-Teil zu diesem Prinzip?): \"{$principle}\"";
                }
            }

            return $line;
        })->implode("\n");
    }

    /**
     * Extract significant negative trigger words (Dornen) from a belief text.
     *
     * @return array<int, string>
     */
    private function extractDornen(string $beliefText): array
    {
        return PsychologicalThornMap::extractCoreKeywords($beliefText);
    }
}
