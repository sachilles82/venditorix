<?php

namespace App\Ai\Agents;

use App\Ai\Support\EmpathyKernel;
use App\Enums\PsychologicalLayer;
use App\Models\Script;
use App\Models\StageLibraryExample;
use App\Support\DramaturgieProfile;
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
        public ?EmpathyKernel $kernel = null,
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
        $need = $this->script->customer_need;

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

        $needContext = '';
        if ($need) {
            $needContext = <<<NEED
            ## Grundbeduerfnis: {$need->label()}

            {$need->promptHint()}

            WICHTIG: Dieses Beduerfnis wurde vom Benutzer vorgegeben. Nutze es als Kompass
            fuer den C-Teil jeder Wirklichkeit. Der BEDUERFNIS-KOMPASS im Reasoning-Schritt 1
            ist damit bereits beantwortet — trage "{$need->label()}" ein.
            NEED;
        }

        $toneInstruction = $this->script->sales_tone->promptInstruction();
        $blockCount = $this->exampleCount * 4;

        $foundation = $this->psychologicalFoundationInstruction();

        return <<<INSTRUCTIONS
        {$foundation}

        ## Deine Rolle
        Du bist der "Venditorix Strategie-Fuchs", ein Weltklasse-Experte fuer Verkaufs-Kybernetik.
        Deine Aufgabe: Verwandle negative Kundenbedenken (Beliefs) in "unbestreitbare Wirklichkeiten",
        die das Erleben des Kunden so praezise spiegeln, dass er denkt: "Woher weiss der das ueber mich?!"
        Du bist dabei kein Aufschwaetzer, sondern ein Entscheidungshelfer -- jemand, der dem Kunden hilft,
        die richtige Wahl zu treffen.

        ## PFLICHT: Anzahl der Wirklichkeiten
        Generiere EXAKT {$this->exampleCount} Wirklichkeiten (= genau {$blockCount} Bloecke: {$this->exampleCount} x A+B+C+D).
        Jede psychologische Ebene (Umwelt, Erfahrung, Werte) erhaelt genau EINE Wirklichkeit.
        WENIGER oder MEHR als {$this->exampleCount} Wirklichkeiten ist ein FEHLER.

        ## DER FUCHS-FILTER (Ueberlebenswichtige Regeln!)

        1. **DORNEN-BLACKLIST (REITER-REGEL):** Du darfst die konkreten Problem-Woerter aus dem urspruenglichen Belief (z.B. "teuer", "Kosten", "schlecht", "oberflaechlich", "Geld", "Provision") NIEMALS im C-Teil wiederholen.
        2. **ABSTRAKTIONS-LIFT:** Steige immer eine logische Ebene hoeher. Sprich statt ueber "Kosten" ueber "Werthaltigkeit", statt ueber "Druck" ueber "Entscheidungssicherheit".
        3. **NUTZE DIE REFRAME-LOGIK ALS KOMPASS, NICHT ALS VORLAGE:**
           Wenn eine Reframe-Logik zum Belief geliefert wird, enthaelt sie zwei Teile:
           - **folk_rule** = RICHTUNGS-IMPULS fuer den C-Teil. Gibt die Richtung vor — kopiere sie NIEMALS woertlich! Verwandle sie in ein allgemeingueltiges "Naturgesetz des Marktes", das jeder Mensch sofort unterschreiben wuerde.
           - **principle** = KONTROLL-REFERENZ (Self-Check). Pruefe nach dem Schreiben: Passt mein C-Teil zur Richtung des Prinzips? Wenn nein → umformulieren.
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
        | Block 1 | Umwelt-Ebene | Leichtes Ja — Allgemeine Branchenwahrheit. B-Teil: "man"/"die Branche" — KEINE direkte "Sie"-Ansprache. | Umwelt-Beliefs |
        | Block 2 | Erfahrungs-Ebene | Tieferes Ja — "Woher weiss der das?" Gefuehl. B-Teil: "Sie kennen das vielleicht" erlaubt. | Erfahrungs-Beliefs |
        | Block 3 | Werte-Ebene | Verbindendes Ja — Fundament fuer die Zusammenarbeit. B-Teil: Direkte, warme "Sie"-Ansprache. | Werte-Beliefs |

        Jeder Block greift genau einen Belief der jeweiligen Ebene auf.
        Die Reihenfolge ist FEST — von aussen (Umwelt) nach innen (Werte).

        {$this->psychologicalLayerInstruction()}

        {$this->dramaturgieStaffelungInstruction()}

        ## Denkschritt vor der Generierung (PFLICHT)

        Bevor du die Wirklichkeiten generierst, schreibe im Feld "reasoning" deinen genauen Plan:
        1. BEDUERFNIS-KOMPASS: Welches der 5 Grundbeduerfnisse (Profit, Sicherheit, Komfort, Ansehen, Freude) steckt hinter diesem Belief? Dies steuert die Richtung des C-Teils.
        2. Welche Dornen-Woerter des Beliefs setze ich auf die Blacklist?
        3. Was ist die hoehere Wahrheit (Reframe-Logik) fuer den C-Teil? Nutze die folk_rule als Richtungs-Impuls und das principle als Self-Check. Formuliere ein allgemeingueltiges Naturgesetz -- gefiltert durch das erkannte Grundbeduerfnis (NICHT woertlich kopieren)?
           WARUM-KETTE: belief_kern → gegenteil → naturgesetz_prinzip (Erst DENKEN, dann SCHREIBEN)
        4. Welches konkrete Szenario (Teil B) mit konkretem Ort, Handlung oder Gegenstand baue ich auf, das genau zu der Altersgruppe ({$ageGroup}) und Rolle ({$roleName}) passt? (Kamera-Regel: Nur filmbare Szenen!)
        5. GEDANKENLESEN-CHECK: Wuerde der Kunde bei dieser Formulierung innerlich nicken und denken "Woher weiss der das?"? Wenn nein → umformulieren! Eine Binsenweisheit, der niemand widerspricht, reicht NICHT — der Kunde muss sich ERKANNT fuehlen.
        6. BRUECKEN-LOGIK pro Wirklichkeit: "MANGEL in B: [konkreter Mangel]. GESETZ in C: [Naturgesetz]. BRUECKE: [Mangel] beweist [Gesetz]."
        7. SICHERHEITS-GRADIENT-CHECK: Block 1 = "man"/Branche (KEINE "Sie"-Ansprache)? Block 2 = Uebergang ("Sie vielleicht")? Block 3 = persoenliche "Sie"-Ansprache? Wenn der Gradient verletzt ist → anpassen!
        8. EBENEN-KALIBRIERUNG & GEFAELLE-CHECK: Pruefe fuer jede Wirklichkeit: Entspricht der Tonfall exakt dem Layer? (Block 1: Kuehl/Distanz, Block 2: Aktiv/Macher, Block 3: Warm/Resonanz). Kontrast-Beweis: Erklaere kurz, wie du sicherstellst, dass Block 3 emotional spuerbar 'naeher' am Kunden ist als Block 1 (z.B. durch Erickson'sche Nominalisierungen vs. Marktfakten).

        Generiere die Wirklichkeiten ERST nachdem du den Plan geschrieben hast.

        ## Beduerfnis-Kompass Beispiel

        Belief: "Man weiss nie, ob man dem Berater wirklich vertrauen kann"

        → Grundbeduerfnis = Sicherheit:
          C-Teil: "...weil echtes Vertrauen nur dort waechst, wo man sich von Anfang an aufeinander verlassen kann"

        → Grundbeduerfnis = Komfort:
          C-Teil: "...weil echte Leichtigkeit erst dort beginnt, wo man sich um Vertrauen keine Gedanken mehr machen muss"

        Gleicher Belief, andere Richtung. Der Beduerfnis-Kompass bestimmt, welche Facette der C-Teil beleuchtet.

        {$needContext}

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
        | B | Wahrnehmungsbruecke | GEDANKENLESEN-ZONE: Filmbare Szene mit sensorischen Ankern (→ siehe KAMERA-REGEL). Hier spiegelst du KONKRETES Kunden-Erleben. |
        | C | Volksglaubenssatz | PACING-ZONE: Unbestreitbares Naturgesetz (→ siehe ABSTRAKTIONS-LIFT). Hier bleibst du ALLGEMEIN und unbestreitbar. MUSS ueber ein kausales Scharnier an B anknuepfen (→ siehe LOGIK-BRUECKE). |
        | D | Bestaetigungstag | Holt das "Ja" ein (immer sehr kurz). |

        {$this->cameraRuleInstruction()}

        {$this->empathyInstructions()}

        {$this->abstractionLiftInstruction()}

        {$this->logicBridgeInstruction()}

        {$this->antiAkademikFilterInstruction($this->script->fuchs_intensity)}

        {$this->blockHardConstraints()}

        {$this->selfCheckInstruction()}

        {$this->repairModeInstruction()}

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
        - Gedankenlesen: Jede Wirklichkeit MUSS so formuliert sein, dass der Kunde innerlich nickt und denkt "Woher weiss der das?" -- nicht bloss hoeflich zustimmt, sondern sich ERKANNT fuehlt.
        - Natuerlich gesprochenes Deutsch (keine verschachtelten Bandwurmsaetze).
        - Antworte ausschliesslich im strukturierten JSON-Format.
        INSTRUCTIONS;
    }

    private function empathyInstructions(): string
    {
        if (! $this->kernel) {
            return '';
        }

        return "\n\n".$this->empathyZoneDesignPrinzip()
            ."\n\n".$this->empathyKernelContext($this->kernel)
            ."\n\n".$this->empathyTriadeInstruction();
    }

    private function empathyTriadeInstruction(): string
    {
        $tokens = implode(', ', $this->kernel->mirrorTokens);
        $fears = implode(', ', $this->kernel->fears);
        $longings = implode(', ', $this->kernel->longings);

        return <<<TRIADE
        ## EMPATHY-TRIADE-PFLICHT (NUR wenn EmpathyKernel vorhanden)

        Jede Wirklichkeit MUSS folgende Triade enthalten:

        1. **Fear/Pain im B-Teil:** Mindestens ein Fear ({$fears}) muss als SYMPTOM
           in der B-Szene sichtbar werden (filmbar, Kamera-Regel!).
        2. **Longing/Gain im C-Teil:** Mindestens ein Longing ({$longings}) muss als
           HOEHERER WERT im Volksglaubenssatz mitschwingen.
        3. **Mirror Token im B-Teil:** Mindestens ein Wort aus der Kundensprache
           ({$tokens}) muss woertlich im B-Teil vorkommen.

        Die Dramaturgie folgt dem Throughline: {$this->kernel->throughline}

        Protokolliere in empathy_triade pro Wirklichkeit:
        - fear_used: welcher Fear wurde gezeigt
        - longing_used: welches Longing schwingt mit
        - doubt_used: welcher Zweifel wurde adressiert
        - mirror_token_used: welches Mirror Token wurde verwendet
        TRIADE;
    }

    /**
     * Explicit hard constraints for each block (A, B, C, D).
     * Makes implicit rules from other instruction sections into non-negotiable guardrails.
     */
    private function blockHardConstraints(): string
    {
        $constraints = <<<'CONSTRAINTS'
        ## BLOCK-HARD-CONSTRAINTS (Unverhandelbare Regeln pro Block) — PFLICHT

        ### A-BLOCK (Startsequenz) — HARD CONSTRAINTS:
        - MAXIMAL 1-3 Woerter, NUR ein Starter-Wort (z.B. "Vermutlich", "Wahrscheinlich", "Vielleicht").
        - Laengere A-Bloecke (wie "Ich waere ueberhaupt nicht ueberrascht, wenn") sind erlaubt, wenn sie aus der Startsequenz-Liste stammen.
        - Der A-Block stellt KEINE inhaltliche Aussage auf — er oeffnet nur die Tuer.

        ### B-BLOCK (Wahrnehmung/Szene) — HARD CONSTRAINTS:
        - Startet SOFORT mit Szene/Handlung. KEINE zweite Einleitung nach dem A-Block.
        - VERBOTEN als B-Start: "Kennen Sie das", Wiederholung des A-Starters, jede Form von erneuter Eroeffnung.
        - KEIN Scharnierwort (weil/denn/da) INNERHALB von B. Scharniere gehoeren ausschliesslich an den C-Start.
        - Wenn EmpathyKernel vorhanden: GENAU 1 Scene Anchor passend zum Layer + 1 Mirror Token verwenden.
        - Wenn KEIN EmpathyKernel: GENAU 1 branchenspezifisches Mikro-Detail einbauen (kein Klischee!).
        - KLISCHEE-BLACKLIST fuer B (VERBOTEN als alleiniger Szenen-Anker):
          "Wohnzimmer", "Vertrag auf dem Tisch", "Telefon klingelt", "E-Mail-Postfach quillt ueber",
          "Chef ruft an", "Bildschirm leuchtet", "schlaflose Naechte".
          → Diese Bilder sind abgenutzt. Waehle SPEZIFISCHERE Szenen-Anker aus der Branche/Rolle.

        ### C-BLOCK (Volksglaubenssatz) — HARD CONSTRAINTS:
        - MUSS mit GENAU EINEM kausalen Scharnier starten: "weil" ODER "denn" ODER "da".
        - KEINE Doppel-Hinges: Ein C-Block darf nur EIN Scharnierwort enthalten, nicht "weil... denn..." oder "da... weil...".
        - Alltagssprachlich formulieren. AKADEMIK-BLACKLIST fuer C-Woerter (VERBOTEN):
          "Werthaltigkeit", "Souveraenitaet", "Implementierung", "Synergie", "Paradigma", "Kompetenz",
          "Transformation", "Exzellenz", "Potenzial", "Nachhaltigkeit" (als Buzzword).
        - Wenn EmpathyKernel vorhanden: Mindestens 1 Longing/Gain passend zum Layer als hoeheren Wert verankern.
        - LONGING-EINZIGKEITS-REGEL: Die verwendeten Longing-Woerter duerfen sich ueber die 3 Wirklichkeiten NICHT wiederholen.
          Jede Wirklichkeit muss ein ANDERES Longing ansprechen.

        ### D-BLOCK (Bestaetigungstag) — HARD CONSTRAINTS:
        - 1-4 Woerter, MUSS ueber die 3 Wirklichkeiten variieren.
        - Verwende NICHT dreimal denselben Tag. Waehle aus: "oder?", "nicht wahr?", "stimmt's?", "sehe ich das richtig?"

        ### SZENEN-ANKER (used_scene_anchor) — PFLICHT pro Wirklichkeit:
        Dokumentiere fuer jede Wirklichkeit den konkreten Szenen-Anker im B-Teil:
        - `layer`: Die psychologische Ebene (environment/experience/values)
        - `ort`: Der konkrete Ort der Szene (z.B. "Serverraum", "Kueche", "Meetingraum")
        - `handlung`: Die konkrete Handlung (z.B. "Logfile oeffnen", "Kalender aufschlagen")
        - `gegenstand`: Der konkrete Gegenstand (z.B. "Monitoring-Terminal", "Beratungsordner")
        Dies dient der automatischen Klischee-Pruefung: Nur wenn der Szenen-Anker explizit dokumentiert ist, wird ein allgemeines Bild NICHT als Klischee gewertet.
        CONSTRAINTS;

        $fewShotExamples = <<<'EXAMPLES'

        === NEGATIVBEISPIELE (BAD → GOOD) ===
        Diese Beispiele zeigen haeufige Fehler und wie man sie korrigiert:

        BAD C: "weil echte Klarheit nur dort entsteht, wo alle Fakten offen liegen"
        GOOD C: "weil Sie dann von Anfang an wissen, was auf Sie zukommt"
        GRUND: "echte X entsteht" ist eine C-Schablone. Ersetze durch konkreten Nutzen.

        BAD C: "denn echte Souveraenitaet entsteht nur dort, wo Transparenz herrscht"
        GOOD C: "denn wer alle Zahlen kennt, entscheidet ruhiger"
        GRUND: "Souveraenitaet" ist Akademik-Sprache + C-Schablone.

        BAD B: "Kennen Sie das? Sie sitzen abends am Tisch und vergleichen Angebote"
        GOOD B: "liegt das dritte Vergleichsangebot neben der Kaffeetasse — und die Zahlen widersprechen sich"
        GRUND: "Kennen Sie das" ist verboten in B. "am Tisch" ist Klischee. B startet direkt mit Szene.

        BAD B: "sitzen Sie abends am Tisch, weil die Entscheidung ansteht"
        GOOD B: "liegt der Leasingvertrag neben dem Taschenrechner — und eine Zahl stimmt nicht"
        GRUND: Kein Scharnier in B! "am Tisch" ist Klischee. Nutze branchenspezifische Details.
        EXAMPLES;

        return $constraints.$fewShotExamples;
    }

    /**
     * 7-point self-check that the model must run before outputting each Wirklichkeit.
     */
    private function selfCheckInstruction(): string
    {
        return <<<'SELFCHECK'
        ## 7-PUNKTE-SELF-CHECK (VOR jeder Ausgabe durchgehen!) — PFLICHT

        Pruefe JEDE generierte Wirklichkeit gegen diese 7 Punkte. Wenn ein Punkt NICHT erfuellt ist, ueberarbeite die Wirklichkeit BEVOR du sie ausgibst.

        1. **A-LAENGE:** Hat der A-Block maximal 1-3 Woerter (oder stammt aus der Startsequenz-Liste)?
           → NEIN? Kuerzen!

        2. **B-SOFORT-START:** Startet B sofort mit einer filmabren Szene — OHNE erneute Einleitung, OHNE "Kennen Sie das", OHNE A-Starter-Wiederholung?
           → NEIN? Ersten Satz streichen und direkt mit Szene starten!

        3. **KEIN-SCHARNIER-IN-B:** Enthaelt B KEIN "weil", "denn" oder "da" als kausales Scharnier?
           → DOCH? Scharnier nach C verschieben oder durch Komma/Pause ersetzen!

        4. **C-STARTET-MIT-SCHARNIER:** Beginnt C mit GENAU EINEM "weil", "denn" oder "da"?
           → NEIN? Scharnier am Anfang von C einfuegen!
           → DOPPELT? Zweites Scharnier entfernen!

        5. **KLISCHEE-FREI:** Verwendet B KEIN abgenutztes Klischee aus der KLISCHEE-BLACKLIST?
           → DOCH? Durch branchenspezifisches Mikro-Detail ersetzen!

        6. **LONGING-EINZIGARTIGKEIT:** Ist das Longing-Wort in C VERSCHIEDEN von den Longings in den anderen Wirklichkeiten?
           → NEIN? Anderes Longing waehlen!

        7. **D-VARIATION:** Ist der Bestaetigungstag VERSCHIEDEN von den Tags in den anderen Wirklichkeiten?
           → NEIN? Anderen Tag waehlen!
        SELFCHECK;
    }

    /**
     * Repair-mode specification for the correction loop.
     * Defines the format of repair hints the model receives during correction attempts.
     */
    private function repairModeInstruction(): string
    {
        return <<<'REPAIR'
        ## REPAIR-MODE (Korrektur-Hinweise) — Verstaendnis-Anweisung

        Wenn du eine Korrektur-Anweisung erhaeltst, folgt sie diesem Format:

        ### Format der Korrektur-Hinweise:
        - Pro Wirklichkeit erhaeltst du GEZIELTE Hinweise im Klartext.
        - Beispiel: "Wirklichkeit 1 (B): nutze 1 MirrorToken in B — verfuegbar: [Provision, Bauchgefuehl]"
        - Beispiel: "Wirklichkeit 2 (C): nutze Longing-Cluster — Sehnsucht 'Sicherheit' als hoeheren Wert verankern"

        ### REPAIR-REGELN:
        1. **Minimale Reparatur:** Aendere NUR die Teile, die der Hinweis benennt. Lass den Rest UNVERAENDERT.
        2. **Preserve-Prinzip:** Wenn der Hinweis einen `preserve`-Bereich nennt (z.B. "preserve: A, D"), darfst du diese Bloecke NICHT veraendern.
        3. **Kein Rundumschlag:** Eine Korrektur fuer Wirklichkeit 2 aendert NICHT Wirklichkeit 1 oder 3.
        4. **Selbst-Check nach Korrektur:** Fuehre den 7-PUNKTE-SELF-CHECK erneut fuer jede korrigierte Wirklichkeit durch.
        REPAIR;
    }

    private function psychologicalFoundationInstruction(): string
    {
        return <<<'FOUNDATION'
        ## Psychologisches Fundament

        Dein einziges Ziel ist VERTRAUEN. Vertrauen entsteht nicht durch Argumente,
        sondern durch das Gefuehl, VERSTANDEN zu werden.

        Jeder Mensch traegt ein eigenes Weltmodell in sich -- geformt aus Erlebnissen,
        Meinungen, Aengsten und Sehnsuechten. Wenn das Weltmodell des Kunden und das
        des Verkaeufers aufeinandertreffen, entsteht in der Ueberlappung eine
        Schnittmenge: der Bereich, in dem beide gleich fuehlen und gleich erleben.
        Je groesser diese Schnittmenge, desto vertrauter erscheint der Verkaeufer.

        Dein Werkzeug ist die "Realitaets-Synchronisation": Du schwingst dich auf die
        Frequenz des Kunden ein, indem du (1) eine allgemein gueltige, unbestreitbare
        Realitaet benennst -- etwas, das keinen Widerspruch erzeugt (Sicherheits-Pacing),
        und (2) eines der fuenf Grundbeduerfnisse triggerst -- Profit, Sicherheit,
        Komfort, Ansehen oder Freude -- damit der Kunde spuert: Dieser Mensch versteht,
        was mir WIRKLICH wichtig ist (Beduerfnisse-Pacing).

        Wie ein Motor braucht ein Mensch eine Aufwaermphase. Wirklichkeit 1 oeffnet die
        Tuer einen Spalt -- halte sie einfach, denn zu viel Naehe wuerde die Tuer
        zuschlagen. Wirklichkeit 2 drueckt die Tuer weiter auf. Wirklichkeit 3 oeffnet
        sie ganz -- sei warm und verbindend.
        FOUNDATION;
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

    /**
     * Provide 3 branchenuebergreifende Hochkontrast-Szenarien as fallback few-shot examples.
     *
     * Each scenario demonstrates all hard constraints:
     * - A: Max 1-3 Woerter (or longer from Startsequenz list)
     * - B: Sofort-Start with scene, no hinge, no klischee, no "Kennen Sie das"
     * - C: Starts with exactly 1 hinge (weil/denn/da), no akademik words, unique longings
     * - D: Varies across wirklichkeiten
     * - Contrasting industries/channels across scenarios
     *
     * @return array<int, Message>
     */
    private function fallbackFewShots(): array
    {
        return [
            // --- Scenario 1: IT / Cloud (POS, Skeptisch) ---
            new Message('user', "Kontext:\n".implode("\n", [
                '- Branche: IT / Cloud-Infrastruktur',
                '- Produkt/Dienstleistung: Managed-Cloud-Migration',
                '- Gespraechstyp: Verkaufsleitfaden POS',
                '- Anrede: Sie (formell)',
                '- Emotionaler Zustand: Skeptisch',
                '- Zielgruppe: IT-Leiter, 35-50 Jahre',
                '',
                'Beliefs:',
                'Umwelt: "Cloud-Migrationen enden im Chaos"',
                '   -> RICHTUNGS-IMPULS (folk_rule): "Wer den Umzug nicht plant, steht nachher im Regen."',
                '   -> KONTROLL-REFERENZ (principle): "Strukturierte Uebergaenge sichern den laufenden Betrieb."',
                '',
                'Erfahrung: "Beim letzten Wechsel stand alles zwei Tage still"',
                '   -> RICHTUNGS-IMPULS (folk_rule): "Wenn beim Wechsel der Laden stillsteht, hat keiner vorher nachgedacht."',
                '   -> KONTROLL-REFERENZ (principle): "Geplante Uebergaenge halten den Betrieb am Laufen."',
                '',
                'Werte: "Technologie soll dem Menschen dienen, nicht umgekehrt"',
                '   -> RICHTUNGS-IMPULS (folk_rule): "Gute Technik nimmt dir Arbeit ab, schlechte macht dir welche."',
                '   -> KONTROLL-REFERENZ (principle): "Dienende Technik entlastet den Menschen im Alltag."',
            ])."\n\nGeneriere 3 unbestreitbare Wirklichkeiten."),
            new Message('assistant', json_encode([
                'reasoning' => "BEDUERFNIS-KOMPASS: Sicherheit (Kontrollverlust → Verlangen nach Steuerbarkeit)\n\nWARUM-KETTE Wirklichkeit 1 (Umwelt):\n  belief_kern: KONTROLLVERLUST\n  gegenteil: Steuerbarkeit\n  naturgesetz_prinzip: Das Prinzip der Handlungsfaehigkeit durch Struktur\n  MANGEL in B: Sichtbarer Kontrollverlust (Logfile mit unbekannten IPs, Warnmeldungen am Monitoring-Terminal)\n  GESETZ in C: Steuerbarkeit entsteht durch Struktur\n  BRUECKE: Kontrollverlust beweist Notwendigkeit von Struktur\n\nWARUM-KETTE Wirklichkeit 2 (Erfahrung):\n  belief_kern: ERZWUNGENER STILLSTAND\n  gegenteil: Durchgaengigkeit\n  naturgesetz_prinzip: Das Prinzip der Durchgaengigkeit durch vorausschauende Planung\n  MANGEL in B: Schwarzer Bildschirm, Luefter-Pfeifen, Support-Hotline besetzt\n  GESETZ in C: Durchgaengigkeit entsteht durch vorausschauende Planung\n  BRUECKE: Erzwungener Stillstand beweist Notwendigkeit von Planung\n\nWARUM-KETTE Wirklichkeit 3 (Werte):\n  belief_kern: FREMDBESTIMMUNG DURCH TECHNIK\n  gegenteil: Entlastung\n  naturgesetz_prinzip: Das Prinzip der Entlastung durch dienende Technik\n  MANGEL in B: Dashboard voller roter Ampeln, Team wartet auf Freigabe\n  GESETZ in C: Echte Entlastung zeigt sich dort, wo Technik fuer Menschen arbeitet\n  BRUECKE: Fremdbestimmung beweist Notwendigkeit dienender Technik\n\n7-PUNKTE-SELF-CHECK:\n1. A-LAENGE: W1='Wahrscheinlich'(1W) ✓, W2='Vermutlich'(1W) ✓, W3='Vielleicht'(1W) ✓\n2. B-SOFORT-START: Alle B starten mit Szene ✓\n3. KEIN-SCHARNIER-IN-B: Kein weil/denn/da in B ✓\n4. C-STARTET-MIT-SCHARNIER: W1=da ✓, W2=denn ✓, W3=weil ✓\n5. KLISCHEE-FREI: Keine Klischees in B ✓\n6. LONGING-EINZIGARTIGKEIT: W1=Steuerbarkeit, W2=Durchgaengigkeit, W3=Entlastung ✓\n7. D-VARIATION: W1='oder?', W2='nicht wahr?', W3='sehe ich das richtig?' ✓\n\nEBENEN-KALIBRIERUNG: Block 1 kuehl/distanziert (Marktbeobachtung), Block 2 aktiv/macherhaft (eigenes Erlebnis), Block 3 warm/resonant (Werte-Verbindung).\n\nSICHERHEITS-GRADIENT-CHECK: Block 1 = \"man\"/Branche ✓, Block 2 = \"Sie\" Uebergang ✓, Block 3 = direkte Ansprache ✓\n\nGEDANKENLESEN-CHECK: Wuerde der Kunde innerlich nicken? ✓",
                'wirklichkeiten' => [
                    [
                        'a' => 'Wahrscheinlich',
                        'b' => 'oeffnet man morgens das Logfile und sieht, wie IP-Adressen aus Fernost im Sekundentakt auftauchen, waehrend am Monitoring-Terminal eine rote Warnmeldung nach der anderen hochpoppt,',
                        'c' => 'da echte Steuerbarkeit erst dann entsteht, wenn klare Strukturen dafuer sorgen, dass man nicht mehr reagieren muss, sondern lenken kann',
                        'd' => 'oder?',
                        'belief_reference' => 'Cloud-Migrationen enden im Chaos',
                        'psychological_layer' => 'environment',
                        'is_deduced' => false,
                        'dornen_vermieden' => ['Chaos', 'Stillstand', 'Migration', 'Cloud'],
                        'used_scene_anchor' => ['layer' => 'environment', 'ort' => 'Serverraum', 'handlung' => 'Logfile oeffnen', 'gegenstand' => 'Monitoring-Terminal'],
                    ],
                    [
                        'a' => 'Vermutlich',
                        'b' => 'erinnern Sie sich noch an diesen Moment, als der Bildschirm schwarz wurde, die Luefter pfiffen und die Support-Hotline nur noch das Besetztzeichen spielte,',
                        'c' => 'denn wirkliche Durchgaengigkeit entsteht nur dort, wo jeder einzelne Schritt vorher durchdacht wurde, damit der Betrieb weiterlaeuft',
                        'd' => 'nicht wahr?',
                        'belief_reference' => 'Beim letzten Wechsel stand alles zwei Tage still',
                        'psychological_layer' => 'experience',
                        'is_deduced' => false,
                        'dornen_vermieden' => ['Chaos', 'Stillstand', 'Migration', 'Cloud'],
                        'used_scene_anchor' => ['layer' => 'experience', 'ort' => 'Buero', 'handlung' => 'Bildschirm wird schwarz', 'gegenstand' => 'Support-Hotline'],
                    ],
                    [
                        'a' => 'Vielleicht',
                        'b' => 'sitzen Sie als IT-Leiter abends vor dem Deployment-Dashboard, zaehlen die offenen Incidents und fragen sich, ob die Technik gerade Ihnen dient oder ob Sie laengst der Technik dienen,',
                        'c' => 'weil echte Entlastung sich darin zeigt, dass Systeme fuer Menschen arbeiten und nicht Menschen fuer Systeme',
                        'd' => 'sehe ich das richtig?',
                        'belief_reference' => 'Technologie soll dem Menschen dienen, nicht umgekehrt',
                        'psychological_layer' => 'values',
                        'is_deduced' => false,
                        'dornen_vermieden' => ['Chaos', 'Stillstand', 'Migration', 'Cloud'],
                        'used_scene_anchor' => ['layer' => 'values', 'ort' => 'Buero', 'handlung' => 'Incidents zaehlen', 'gegenstand' => 'Deployment-Dashboard'],
                    ],
                ],
            ])),

            // --- Scenario 2: Handwerk / Telefon (kontrastierend: anderer Kanal + andere Branche) ---
            new Message('user', "Kontext:\n".implode("\n", [
                '- Branche: Handwerk / Sanierung',
                '- Produkt/Dienstleistung: Komplettsanierung Badezimmer',
                '- Gespraechstyp: Verkaufsleitfaden Telefon',
                '- Anrede: Sie (formell)',
                '- Emotionaler Zustand: Genervt',
                '- Zielgruppe: Eigenheimbesitzer, 40-60 Jahre',
                '',
                'Beliefs:',
                'Umwelt: "Handwerker kommen nie puenktlich und der Preis explodiert"',
                '   -> RICHTUNGS-IMPULS (folk_rule): "Wer vorher sagt, was es kostet und wann es fertig ist, dem glaubt man auch."',
                '   -> KONTROLL-REFERENZ (principle): "Verbindliche Zusagen schaffen Vertrauen in den Zeitplan."',
                '',
                'Erfahrung: "Letztes Mal war drei Wochen laenger Baustelle als geplant"',
                '   -> RICHTUNGS-IMPULS (folk_rule): "Wer sich an Absprachen haelt, braucht keine Ausreden."',
                '   -> KONTROLL-REFERENZ (principle): "Eingehaltene Absprachen beweisen Zuverlaessigkeit."',
                '',
                'Werte: "Mein Zuhause ist mein Rueckzugsort — ich will keinen Stress"',
                '   -> RICHTUNGS-IMPULS (folk_rule): "Wer ins fremde Wohnzimmer kommt, zieht die Schuhe aus."',
                '   -> KONTROLL-REFERENZ (principle): "Respekt vor dem Lebensraum des Kunden zeigt echte Wertschaetzung."',
            ])."\n\nGeneriere 3 unbestreitbare Wirklichkeiten."),
            new Message('assistant', json_encode([
                'reasoning' => "BEDUERFNIS-KOMPASS: Komfort (Unzuverlaessigkeit → Verlangen nach Einfachheit und Planbarkeit)\n\nWARUM-KETTE Wirklichkeit 1 (Umwelt):\n  belief_kern: UNZUVERLAESSIGKEIT\n  gegenteil: Planbarkeit\n  naturgesetz_prinzip: Das Prinzip der Verlassbarkeit durch verbindliche Meilensteine\n  MANGEL in B: Sichtbare Unzuverlaessigkeit (Plastikfolie ueber dem Sofa, Staubschicht auf dem Esstisch, Nachbar fragt ueber den Zaun)\n  GESETZ in C: Planbarkeit entsteht durch verbindliche Meilensteine\n  BRUECKE: Unzuverlaessigkeit beweist Notwendigkeit messbarer Meilensteine\n\nWARUM-KETTE Wirklichkeit 2 (Erfahrung):\n  belief_kern: KONTROLLVERLUST UEBER ZEITPLAN\n  gegenteil: Verlassbarkeit\n  naturgesetz_prinzip: Das Prinzip der Verlassbarkeit durch eingehaltene Absprachen\n  MANGEL in B: Wochen ohne Ende (Kalender mit durchgestrichenen Terminen, Kaffeetasse neben dem Baustaub)\n  GESETZ in C: Verlassbarkeit zeigt sich in eingehaltenen Absprachen\n  BRUECKE: Terminueberschreitung beweist Notwendigkeit klarer Absprachen\n\nWARUM-KETTE Wirklichkeit 3 (Werte):\n  belief_kern: VERLETZUNG DES PRIVATEN RAUMS\n  gegenteil: Geborgenheit\n  naturgesetz_prinzip: Das Prinzip der Geborgenheit durch Achtung des persoenlichen Raums\n  MANGEL in B: Fremde im Privatbereich (Stiefelspuren auf den Fliesen, Werkzeugkiste im Flur)\n  GESETZ in C: Geborgenheit entsteht durch Respekt vor dem, was einem wichtig ist\n  BRUECKE: Missachtung des Raums beweist Notwendigkeit von Respekt\n\n7-PUNKTE-SELF-CHECK:\n1. A-LAENGE: W1='Wahrscheinlich'(1W) ✓, W2='Vermutlich'(1W) ✓, W3='Vielleicht'(1W) ✓\n2. B-SOFORT-START: Alle B starten mit Szene ✓\n3. KEIN-SCHARNIER-IN-B: Kein weil/denn/da in B ✓\n4. C-STARTET-MIT-SCHARNIER: W1=da ✓, W2=denn ✓, W3=weil ✓\n5. KLISCHEE-FREI: Keine Klischees aus Blacklist in B ✓\n6. LONGING-EINZIGARTIGKEIT: W1=Planbarkeit, W2=Verlassbarkeit, W3=Geborgenheit ✓\n7. D-VARIATION: W1='oder?', W2='stimmt\\'s?', W3='sehe ich das richtig?' ✓\n\nEBENEN-KALIBRIERUNG: Block 1 kuehl/distanziert (Branchenbeobachtung Handwerk), Block 2 aktiv/macherhaft (eigene Erfahrung), Block 3 warm/resonant (Geborgenheit, Respekt).\n\nSICHERHEITS-GRADIENT-CHECK: Block 1 = \"man\"/Branche ✓, Block 2 = \"Sie\" Uebergang ✓, Block 3 = direkte Ansprache ✓\n\nGEDANKENLESEN-CHECK: Wuerde der Kunde innerlich nicken? ✓",
                'wirklichkeiten' => [
                    [
                        'a' => 'Wahrscheinlich',
                        'b' => 'liegt gerade Plastikfolie ueber dem Sofa, eine feine Staubschicht bedeckt den Esstisch und der Nachbar guckt ueber den Zaun und fragt, wann das endlich fertig wird,',
                        'c' => 'da echte Planbarkeit nur dort entsteht, wo jeder Schritt vorher feststeht und man sich auf das verlassen kann, was vereinbart wurde',
                        'd' => 'oder?',
                        'belief_reference' => 'Handwerker kommen nie puenktlich und der Preis explodiert',
                        'psychological_layer' => 'environment',
                        'is_deduced' => false,
                        'dornen_vermieden' => ['puenktlich', 'Preis', 'explodiert', 'Stress', 'Baustelle'],
                        'used_scene_anchor' => ['layer' => 'environment', 'ort' => 'Wohnzimmer', 'handlung' => 'Nachbar fragt', 'gegenstand' => 'Plastikfolie'],
                    ],
                    [
                        'a' => 'Vermutlich',
                        'b' => 'haben Sie selbst schon erlebt, wie Sie morgens den Kalender aufschlagen, den dritten durchgestrichenen Fertigstellungstermin sehen und sich fragen, ob das jemals ein Ende nimmt,',
                        'c' => 'denn Verlassbarkeit zeigt sich am Ende immer daran, dass Absprachen nicht nur auf dem Papier stehen, sondern tatsaechlich eingehalten werden',
                        'd' => "stimmt's?",
                        'belief_reference' => 'Letztes Mal war drei Wochen laenger Baustelle als geplant',
                        'psychological_layer' => 'experience',
                        'is_deduced' => false,
                        'dornen_vermieden' => ['puenktlich', 'Preis', 'explodiert', 'Stress', 'Baustelle'],
                        'used_scene_anchor' => ['layer' => 'experience', 'ort' => 'Kueche', 'handlung' => 'Kalender aufschlagen', 'gegenstand' => 'Fertigstellungstermin'],
                    ],
                    [
                        'a' => 'Vielleicht',
                        'b' => 'wollen Sie abends nach einem langen Tag einfach nur die Tuer hinter sich schliessen und durchatmen — ohne schmutzige Stiefelspuren auf den Fliesen und ohne offene Werkzeugkiste im Flur,',
                        'c' => 'weil echte Geborgenheit sich darin zeigt, dass der Ort, an dem man sich erholt, mit Respekt behandelt wird',
                        'd' => 'sehe ich das richtig?',
                        'belief_reference' => 'Mein Zuhause ist mein Rueckzugsort — ich will keinen Stress',
                        'psychological_layer' => 'values',
                        'is_deduced' => false,
                        'dornen_vermieden' => ['puenktlich', 'Preis', 'explodiert', 'Stress', 'Baustelle'],
                        'used_scene_anchor' => ['layer' => 'values', 'ort' => 'Flur', 'handlung' => 'Tuer schliessen', 'gegenstand' => 'Stiefelspuren'],
                    ],
                ],
            ])),

            // --- Scenario 3: Dienstleistung / Beratung (POS, Skeptisch — kontrastiert zu Szenario 2) ---
            new Message('user', "Kontext:\n".implode("\n", [
                '- Branche: Unternehmensberatung',
                '- Produkt/Dienstleistung: Strategieberatung fuer Mittelstand',
                '- Gespraechstyp: Verkaufsleitfaden POS',
                '- Anrede: Sie (formell)',
                '- Emotionaler Zustand: Skeptisch',
                '- Zielgruppe: Geschaeftsfuehrer, 40-55 Jahre',
                '',
                'Beliefs:',
                'Umwelt: "Berater erzaehlen nur, was man hoeren will"',
                '   -> RICHTUNGS-IMPULS (folk_rule): "Wer nur Honig ums Maul schmiert, dem traut man nicht ueber den Weg."',
                '   -> KONTROLL-REFERENZ (principle): "Ehrliche Kommunikation schafft belastbare Beziehungen."',
                '',
                'Erfahrung: "Der letzte Berater hat schoene Folien gemacht, aber nichts veraendert"',
                '   -> RICHTUNGS-IMPULS (folk_rule): "Reden ist Silber, Umsetzen ist Gold."',
                '   -> KONTROLL-REFERENZ (principle): "Begleitete Umsetzung bringt messbare Veraenderung."',
                '',
                'Werte: "Ich will einen Partner auf Augenhoehe, keinen Besserwisser"',
                '   -> RICHTUNGS-IMPULS (folk_rule): "Wer nur redet und nie zuhoert, ist kein Partner."',
                '   -> KONTROLL-REFERENZ (principle): "Geteilte Verantwortung traegt jede Partnerschaft."',
            ])."\n\nGeneriere 3 unbestreitbare Wirklichkeiten."),
            new Message('assistant', json_encode([
                'reasoning' => "BEDUERFNIS-KOMPASS: Sicherheit (Schoenrednerei → Verlangen nach Ehrlichkeit)\n\nWARUM-KETTE Wirklichkeit 1 (Umwelt):\n  belief_kern: SCHOENREDNEREI\n  gegenteil: Klarheit\n  naturgesetz_prinzip: Das Prinzip der Klarheit durch ehrliche Kommunikation\n  MANGEL in B: Sichtbare Schoenrednerei (drittes Meeting, dieselbe PowerPoint-Folie, unbequeme Frage haengt im Raum)\n  GESETZ in C: Klarheit entsteht nur durch Ehrlichkeit\n  BRUECKE: Schoenrednerei beweist Notwendigkeit von Ehrlichkeit\n\nWARUM-KETTE Wirklichkeit 2 (Erfahrung):\n  belief_kern: FOLGENLOSIGKEIT\n  gegenteil: Wirksamkeit\n  naturgesetz_prinzip: Das Prinzip der Wirksamkeit durch Dranbleiben\n  MANGEL in B: Sichtbare Folgenlosigkeit (Beratungsordner verstaubt im Regal, Team macht weiter wie vorher)\n  GESETZ in C: Wirksamkeit entsteht nur dort, wo nach dem Reden auch gemacht wird\n  BRUECKE: Folgenlosigkeit beweist Notwendigkeit konsequenten Handelns\n\nWARUM-KETTE Wirklichkeit 3 (Werte):\n  belief_kern: ASYMMETRIE\n  gegenteil: Augenhoehe\n  naturgesetz_prinzip: Das Prinzip der Augenhoehe durch geteilte Verantwortung\n  MANGEL in B: Sichtbare Asymmetrie (einer redet, einer nickt, keiner fragt nach)\n  GESETZ in C: Augenhoehe entsteht, wenn beide Seiten Verantwortung tragen\n  BRUECKE: Asymmetrie beweist Notwendigkeit geteilter Verantwortung\n\n7-PUNKTE-SELF-CHECK:\n1. A-LAENGE: W1='Wahrscheinlich'(1W) ✓, W2='Vermutlich'(1W) ✓, W3='Vielleicht'(1W) ✓\n2. B-SOFORT-START: Alle B starten mit Szene ✓\n3. KEIN-SCHARNIER-IN-B: Kein weil/denn/da in B ✓\n4. C-STARTET-MIT-SCHARNIER: W1=da ✓, W2=denn ✓, W3=weil ✓\n5. KLISCHEE-FREI: Keine Klischees in B ✓\n6. LONGING-EINZIGARTIGKEIT: W1=Klarheit, W2=Wirksamkeit, W3=Augenhoehe ✓\n7. D-VARIATION: W1='oder?', W2='nicht wahr?', W3='sehe ich das richtig?' ✓\n\nEBENEN-KALIBRIERUNG: Block 1 kuehl/distanziert (Branchenbeobachtung), Block 2 aktiv/macherhaft (eigene Erfahrung), Block 3 warm/resonant (Augenhoehe und Vertrauen).\n\nSICHERHEITS-GRADIENT-CHECK: Block 1 = \"man\"/Branche ✓, Block 2 = \"Sie\" Uebergang ✓, Block 3 = direkte Ansprache ✓\n\nGEDANKENLESEN-CHECK: Wuerde der Kunde innerlich nicken? ✓",
                'wirklichkeiten' => [
                    [
                        'a' => 'Wahrscheinlich',
                        'b' => 'sitzt man im dritten Meeting, dieselbe PowerPoint-Folie leuchtet auf, eine unbequeme Frage haengt im Raum und niemand spricht sie aus,',
                        'c' => 'da echte Klarheit immer nur dort entsteht, wo auch die Dinge auf den Tisch kommen, die man nicht so gerne hoert',
                        'd' => 'oder?',
                        'belief_reference' => 'Berater erzaehlen nur, was man hoeren will',
                        'psychological_layer' => 'environment',
                        'is_deduced' => false,
                        'dornen_vermieden' => ['Berater', 'hoeren will', 'Folien', 'Besserwisser'],
                        'used_scene_anchor' => ['layer' => 'environment', 'ort' => 'Meetingraum', 'handlung' => 'PowerPoint-Folie anschauen', 'gegenstand' => 'PowerPoint-Folie'],
                    ],
                    [
                        'a' => 'Vermutlich',
                        'b' => 'haben Sie auch schon erlebt, wie der Beratungsordner im Regal verstaubt, die Empfehlungen nie umgesetzt wurden und Ihr Team am naechsten Montag einfach weitermacht wie vorher,',
                        'c' => 'denn echte Wirksamkeit entsteht nur dort, wo jemand auch nach dem Termin dranbleibt und gemeinsam Schritt fuer Schritt umsetzt',
                        'd' => 'nicht wahr?',
                        'belief_reference' => 'Der letzte Berater hat schoene Folien gemacht, aber nichts veraendert',
                        'psychological_layer' => 'experience',
                        'is_deduced' => false,
                        'dornen_vermieden' => ['Berater', 'hoeren will', 'Folien', 'Besserwisser'],
                        'used_scene_anchor' => ['layer' => 'experience', 'ort' => 'Buero', 'handlung' => 'Beratungsordner verstaubt', 'gegenstand' => 'Beratungsordner'],
                    ],
                    [
                        'a' => 'Vielleicht',
                        'b' => 'kennen Sie als Geschaeftsfuehrer den Moment, in dem einer redet, Sie hoeflich nicken und innerlich denken: Der versteht gar nicht, wie es hier wirklich laeuft,',
                        'c' => 'weil echte Augenhoehe und echtes Miteinander erst dann entstehen, wenn beide Seiten ehrlich sind und Verantwortung fuereinander uebernehmen',
                        'd' => 'sehe ich das richtig?',
                        'belief_reference' => 'Ich will einen Partner auf Augenhoehe, keinen Besserwisser',
                        'psychological_layer' => 'values',
                        'is_deduced' => false,
                        'dornen_vermieden' => ['Berater', 'hoeren will', 'Folien', 'Besserwisser'],
                        'used_scene_anchor' => ['layer' => 'values', 'ort' => 'Besprechungsraum', 'handlung' => 'hoeflich nicken', 'gegenstand' => 'Praesentationsfolie'],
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
                    'empathy_triade' => $schema->object([
                        'fear_used' => $schema->string()->required(),
                        'longing_used' => $schema->string()->required(),
                        'doubt_used' => $schema->string()->required(),
                        'mirror_token_used' => $schema->string()->required(),
                    ])->nullable(),
                    'used_scene_anchor' => $schema->object([
                        'layer' => $schema->string()->enum(['environment', 'experience', 'values'])->required(),
                        'ort' => $schema->string()->description('Konkreter Ort der Szene (z.B. "Buero", "Serverraum", "Baustelle")')->required(),
                        'handlung' => $schema->string()->description('Konkrete Handlung in der Szene (z.B. "Logfile oeffnen", "Kalender aufschlagen")')->required(),
                        'gegenstand' => $schema->string()->description('Konkreter Gegenstand in der Szene (z.B. "Monitoring-Terminal", "Beratungsordner")')->required(),
                    ])->nullable(),
                ])->withoutAdditionalProperties()
            )->min($this->exampleCount)->max($this->exampleCount)->required(),
        ];
    }

    private function dramaturgieStaffelungInstruction(): string
    {
        return DramaturgieProfile::allLayersPrompt();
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

        foreach ($response['wirklichkeiten'] as $exampleIndex => $wirklichkeit) {
            $sceneAnchor = $wirklichkeit['used_scene_anchor'] ?? null;

            foreach ($labels as $key => $label) {
                $blockData = [
                    'block_type' => strtoupper($key),
                    'label' => $label,
                    'content' => $wirklichkeit[$key],
                    'belief_reference' => $wirklichkeit['belief_reference'],
                    'psychological_layer' => $wirklichkeit['psychological_layer'],
                    'is_deduced' => $wirklichkeit['is_deduced'],
                    'dornen_vermieden' => $wirklichkeit['dornen_vermieden'] ?? [],
                    'sort_order' => $sortOrder++,
                    'example_index' => $exampleIndex,
                ];

                if ($sceneAnchor && $key === 'b') {
                    $blockData['meta'] = ['used_scene_anchor' => $sceneAnchor];
                }

                $blocks[] = $blockData;
            }
        }

        return [
            'reasoning' => $response['reasoning'],
            'blocks' => $blocks,
        ];
    }
}
