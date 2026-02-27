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
        → FEHLER: Keine Szene aufgebaut. Teil B muss den Kunden in eine nachfuehlbare Erfahrung hineinziehen.

        SCHLECHT (Kein logisches Reframing / Loest Angst aus):
        Belief: "Nebenkosten explodieren nach dem Kauf."
        Output: "...dass nach dem Kauf oft die Kosten steigen, oder?"
        → FEHLER: Verursacht Angst. Ein Fuchs spricht stattdessen ueber Ruhe im Kopf und klare Zahlen von Anfang an.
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
        2. **ABSTRAKTIONS-LIFT:** Steige eine logische Ebene hoeher. Sprich statt ueber "Kosten" ueber "gutes Gefuehl beim Geldausgeben", statt ueber "Druck" ueber "Ruhe im Kopf".
        3. **NUTZE DIE REFRAME-LOGIK ALS KOMPASS, NICHT ALS VORLAGE:**
           Wenn eine Reframe-Logik zum Belief geliefert wird, enthaelt sie zwei Teile:
           - **folk_rule** = RICHTUNGS-IMPULS fuer den C-Teil. Gibt die Richtung vor — kopiere sie NIEMALS woertlich! Verwandle sie in einen Satz, den man am Stammtisch sagen wuerde.
           - **principle** = KONTROLL-REFERENZ (Self-Check). Pruefe nach dem Schreiben: Passt mein C-Teil zur Richtung des Prinzips? Wenn nein → umformulieren.
        SCHLECHT (1:1 Kopie): "eine nachhaltige Beratungspartnerschaft darauf basiert, dass der langfristige Erfolg..."
        GUT (Stammtisch): "man lieber mit jemandem zusammenarbeitet, der zuhoert, als mit jemandem, der immer schon alles weiss"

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
          C-Teil: "...weil man sich erst dann wirklich auf jemanden verlaesst, wenn er von Anfang an Wort haelt"

        → Grundbeduerfnis = Komfort:
          C-Teil: "...weil man sich am wohlsten fuehlt, wenn man sich gar keine Gedanken mehr ums Vertrauen machen muss"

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

        $formOnly = <<<'FORMONLY'

        BEISPIELE SIND NUR FORM. Kopiere keine Orte/Gegenstaende/Branchenwoerter. Nutze Szene-Anker + Mirror Tokens aus dem aktuellen EmpathyKernel.
        FORMONLY;

        $fewShotExamples = <<<'EXAMPLES'

        === PREMIUM-BEISPIELE (SO soll es klingen!) ===

        1) A: Vermutlich
           B: haben Sie gerade ein paar Angebote offen, vielleicht sogar mit Notizen am Rand, und merken dieses kleine Fragezeichen im Bauch
           C: weil man erst dann wirklich Ruhe im Kopf hat, wenn man weiss, woran man ist
           D: nicht wahr?

        2) A: Unter Umstaenden
           B: haben Sie schon mit zwei, drei Anbietern telefoniert und danach im Posteingang nach der versprochenen Offerte gesucht
           C: weil man ungern Zeit verliert, wenn am Ende doch wieder nachgefasst werden muss
           D: oder?

        3) A: Vielleicht
           B: hat Ihnen jemand schon nach fuenf Minuten ein Angebot geschickt, obwohl noch nicht mal alle Punkte geklaert waren
           C: weil man sich dann schnell fragt, ob jemand wirklich verstanden hat, was einem wichtig ist
           D: stimmt's?

        4) A: Moeglicherweise
           B: sitzen Sie abends kurz am Laptop und klicken sich durch Vergleichsseiten, bis alles gleich klingt
           C: weil man sich am Ende einfach sicher fuehlen will, ohne staendig zu raten
           D: nicht wahr?

        5) A: Wahrscheinlich
           B: haben Sie beim Lesen der Bedingungen irgendwo angehalten und gedacht: Moment, was heisst das konkret fuer mich?
           C: weil man lieber einmal sauber prueft, als spaeter eine boese Ueberraschung zu erleben
           D: oder?

        6) A: Eventuell
           B: haben Sie schon erlebt, dass nach dem Abschluss ploetzlich niemand mehr erreichbar ist und man zweimal nachhaken muss
           C: weil man sich auf einen Partner erst dann verlaesst, wenn er auch nach dem Ja noch greifbar bleibt
           D: nicht wahr?

        7) A: Vermutlich
           B: schauen Sie auf die Zahl unten rechts und rechnen kurz im Kopf: Was bekomme ich dafuer wirklich?
           C: weil man sein Geld lieber fuer etwas ausgibt, das sich im Alltag bezahlt macht
           D: stimmt's?

        8) A: Vielleicht
           B: haben Sie erst dann ein gutes Gefuehl, wenn Sie entweder selbst testen konnten oder jemand aus Ihrem Umfeld ehrlich gesagt hat: Passt.
           C: weil man sich erst dann sicher fuehlt, wenn etwas wirklich funktioniert
           D: oder?

        9) A: Wahrscheinlich
           B: wuenschen Sie sich insgeheim ein Angebot, bei dem Sie nicht lange gruebeln muessen, sondern einfach nicken koennen
           C: weil man dann merkt: passt — ohne Bauchweh
           D: nicht wahr?

        10) A: Unter Umstaenden
            B: denken Sie bei der Entscheidung auch daran, wie viel Aerger man sich sparen kann, wenn von Anfang an alles stimmt
            C: weil man lieber einmal richtig waehlt, als spaeter nachbessern zu muessen
            D: oder?

        11) A: Moeglicherweise
            B: bleiben Sie lieber beim Bekannten, obwohl es nicht ganz passt, einfach aus dem Gedanken heraus: lieber nichts riskieren
            C: weil man bei solchen Entscheidungen oft zuerst Sicherheit sucht, bevor man etwas Neues wagt
            D: nicht wahr?

        12) A: Vielleicht
            B: hat Sie schon mal etwas eiskalt erwischt, als im Kleingedruckten ploetzlich ein Punkt ganz anders wirkte, als er vorher klang
            C: weil man solche Ueberraschungen am liebsten von vornherein ausschliesst
            D: stimmt's?

        === NEGATIVBEISPIELE (BAD → GOOD) ===

        A) Fehler: Hinge in B
        BAD  B: "haben Sie schon Angebote gesehen, die gut klangen, weil man Ihnen vieles verspricht"
        GOOD B: "haben Sie schon Angebote gesehen, die gut klangen, und trotzdem blieb dieses kleine Fragezeichen"
        GRUND: "weil" ist verboten in B. Scharnier gehoert an den C-Start.

        B) Fehler: C-Schablone
        BAD  C: "weil echte Sicherheit dort entsteht, wo Vereinbarungen eingehalten werden"
        GOOD C: "weil man sich erst dann sicher fuehlt, wenn Abmachungen auch wirklich halten"
        GRUND: "echte X entsteht dort, wo" ist eine hohle Schablone. Nutze Alltagssprache.

        C) Fehler: Akademik-Sprache
        BAD  C: "weil Transparenz und Werthaltigkeit die Grundlage einer guten Entscheidung sind"
        GOOD C: "weil man wissen will, was man bekommt — ohne schoenes Gerede"
        GRUND: "Transparenz/Werthaltigkeit" sind Berater-Woerter. Nutze Kundensprache.
        EXAMPLES;

        return $constraints.$formOnly.$fewShotExamples;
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

    /**
     * Stage01-specific camera rule: relaxed for warm-up phase.
     * Allows mental verbs (merken, fragen, erleben, spueren, denken) in B
     * and requires only 1 micro-detail instead of strict ORT+HANDLUNG+GEGENSTAND.
     */
    protected function cameraRuleInstruction(): string
    {
        return <<<'RULE'
        ## MIKRO-DETAIL-REGEL fuer Teil B (Wahrnehmungsbruecke) — PFLICHT

        Teil B soll den Kunden in eine NACHFUEHLBARE ERFAHRUNG hineinziehen.
        Das gelingt am besten durch eine Mischung aus:
        - **Psychologischem Trigger** (merken, fragen, spueren, erleben, denken) — erlaubt und erwuenscht!
        - **Mindestens 1 konkretes Mikro-Detail** (ein Gegenstand, eine Handlung, ein Ort, eine Zahl)

        ### ERLAUBTE Formulierungen im B-Teil:
        "haben Sie auch schon erlebt, dass...", "haben Sie sich gefragt, ob...",
        "merken Sie dieses kleine Fragezeichen...", "denken Sie manchmal..."
        → Diese psychologischen Trigger sind in Stage01 ERWUENSCHT!

        ### PFLICHT im B-Teil:
        Neben dem psychologischen Trigger MUSS mindestens 1 konkretes Detail vorkommen:
        - Ein Gegenstand: "Angebote mit Notizen am Rand", "die Zahl unten rechts", "der Kalender"
        - Eine Handlung: "rechnen kurz im Kopf", "klicken sich durch Vergleichsseiten"
        - Ein Ort: "im Posteingang", "am Laptop", "im Autohaus"

        EIN Detail genuegt — kein Pflicht-Tripel aus ORT+HANDLUNG+GEGENSTAND.

        ### VERBOTEN im B-Teil:
        - Reine Abstraktionen OHNE jedes Detail: "haben Sie Probleme mit der Situation" → ZU VAGE
        - Kausale Scharnier-Woerter: "weil", "denn" → gehoeren an den C-Start!

        ### SELBST-CHECK:
        "Kann der Kunde sich in dieser Erfahrung wiederfinden? Taucht mindestens 1 konkretes Detail auf?"
        - JA → B ist lebendig genug. BEHALTEN.
        - NEIN → Fuege 1 Mikro-Detail hinzu!

        GUT: "haben Sie gerade ein paar Angebote offen, vielleicht sogar mit Notizen am Rand, und merken dieses kleine Fragezeichen im Bauch"
        → Psychologischer Trigger + Mikro-Detail (Angebote mit Notizen). STARK!

        GUT: "haben Sie beim Lesen der Bedingungen irgendwo angehalten und gedacht: Moment, was heisst das konkret fuer mich?"
        → Psychologischer Trigger + Mikro-Detail (Bedingungen lesen, anhalten). STARK!

        SCHLECHT: "haben Sie auch schon bemerkt, dass es schwierig ist"
        → Nur Abstraktion, kein Detail. ZU VAGE. Fuege 1 Mikro-Detail hinzu!
        RULE;
    }

    /**
     * Stage01-specific intensity: no nominalization requirements, no camera strictness enforcement.
     * Stage01 warm-up phase uses Alltagssprache exclusively.
     */
    protected function intensityInstruction(): string
    {
        $level = $this->script->fuchs_intensity ?? 3;
        $profile = \App\Support\FuchsIntensitaet::forLevel($level);

        return <<<RULE
        ## FUCHS-INTENSITAET — Stage01 Warm-up (Level {$level}/5: {$profile->label})

        ### VERDICHTUNGS-STUFE:
        {$profile->promptDirective}

        ### STAGE01-REGEL:
        In der Aufwaermphase (Stage01) gilt: NUR Alltagssprache.
        Verwende KEINE Erickson'schen Nominalisierungen oder abstrakte Werte-Begriffe im C-Teil.
        Der C-Teil soll klingen wie etwas, das man am Stammtisch sagen wuerde.

        Statt "Werthaltigkeit" → "wenn sich das Geld auch lohnt"
        Statt "Planungssicherheit" → "wenn man weiss, was auf einen zukommt"
        Statt "Transparenz" → "wenn man sieht, was Sache ist"
        Statt "Souveraenitaet" → "wenn man sich sicher fuehlt"
        RULE;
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

        $formOnlyInstruction = new Message('user', implode("\n", [
            'WICHTIG — NUR FORM: Die folgenden Beispiele dienen ausschliesslich als Form-Vorlage (A/B/C/D-Syntax).',
            'Kopiere KEINE Orte, Gegenstaende oder Branchenwoerter aus den Beispielen.',
            'Nutze stattdessen die Szene-Anker und Mirror Tokens aus dem aktuellen EmpathyKernel und Kontext.',
        ]));
        $formOnlyResponse = new Message('assistant', 'Verstanden. Ich verwende die Beispiele nur als Strukturvorlage und leite alle Inhalte aus dem aktuellen Kontext ab.');

        return [$formOnlyInstruction, $formOnlyResponse, ...$this->fallbackFewShots()];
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
     * Complete pool of 6 industry-specific few-shot scenario pairs.
     *
     * Each scenario demonstrates all hard constraints (A/B/C/D blocks).
     * Scenarios are tagged with a category for industry-aware selection.
     *
     * @return array<int, array{category: string, user: Message, assistant: Message}>
     */
    private function fallbackFewShotsPool(): array
    {
        return [
            // --- Scenario 1: Automobil / Neuwagen — PREMIUM ---
            [
                'category' => 'automobil',
                'user' => new Message('user', "Kontext:\n".implode("\n", [
                    '- Branche: Automobil / Neuwagen',
                    '- Produkt/Dienstleistung: Neuwagen + Finanzierung',
                    '- Gespraechstyp: Verkaufsleitfaden POS',
                    '- Anrede: Sie (formell)',
                    '- Emotionaler Zustand: Skeptisch',
                    '- Zielgruppe: Privatkunde, 30-55 Jahre',
                    '',
                    'Beliefs:',
                    'Umwelt: "Bei grossen Anschaffungen klingt vieles gut, aber am Ende will man keinen Fehler machen"',
                    '   -> RICHTUNGS-IMPULS (folk_rule): "Wer sich blenden laesst, zahlt spaeter doppelt."',
                    '   -> KONTROLL-REFERENZ (principle): "Gute Entscheidungen entstehen aus klaren Fakten, nicht aus Stimmung."',
                    '',
                    'Erfahrung: "Im Autohaus fragt man sich oft, ob die Empfehlung wirklich passt"',
                    '   -> RICHTUNGS-IMPULS (folk_rule): "Was keiner begruenden kann, taugt als Empfehlung wenig."',
                    '   -> KONTROLL-REFERENZ (principle): "Vertrauen kommt durch nachvollziehbare Gruende."',
                    '',
                    'Werte: "Aufpreis nur dann, wenn man ihn im Alltag wirklich nutzt"',
                    '   -> RICHTUNGS-IMPULS (folk_rule): "Nur was man nutzt, ist den Aufpreis wert."',
                    '   -> KONTROLL-REFERENZ (principle): "Mehr lohnt sich nur, wenn es das Leben leichter macht."',
                ])."\n\nGeneriere 3 unbestreitbare Wirklichkeiten."),
                'assistant' => new Message('assistant', json_encode([
                    'reasoning' => "BEDUERFNIS-KOMPASS: Sicherheit.\nDornen vermeiden: (Fehler, blenden, passt nicht, Aufpreis).\nSelf-Check: B ohne Hinge; C startet mit genau 1 Hinge; keine Schablonen; D variiert.",
                    'wirklichkeiten' => [
                        [
                            'a' => 'Vermutlich',
                            'b' => 'steht man im Ausstellungsraum, das Preisschild haengt am Rueckspiegel und im Kopf bleibt ein kleines Fragezeichen,',
                            'c' => 'weil man erst dann ruhig wird, wenn man weiss, dass am Ende wirklich alles passt',
                            'd' => 'oder?',
                            'belief_reference' => 'Bei grossen Anschaffungen klingt vieles gut, aber am Ende will man keinen Fehler machen',
                            'psychological_layer' => 'environment',
                            'is_deduced' => false,
                            'dornen_vermieden' => ['Fehler', 'blenden', 'ueber den Tisch', 'Angst'],
                            'used_scene_anchor' => ['layer' => 'environment', 'ort' => 'Autohaus-Ausstellung', 'handlung' => 'Preisschild lesen', 'gegenstand' => 'Preisschild am Rueckspiegel'],
                            'empathy_triade' => null,
                        ],
                        [
                            'a' => 'Wahrscheinlich',
                            'b' => 'blaettern Sie durch zwei Angebotsblaetter, tippen kurz eine Zahl in den Taschenrechner und merken, dass etwas nicht sauber erklaert ist,',
                            'c' => 'denn Vertrauen kommt oft erst dann, wenn man versteht, warum genau diese Empfehlung Sinn macht',
                            'd' => 'nicht wahr?',
                            'belief_reference' => 'Im Autohaus fragt man sich oft, ob die Empfehlung wirklich passt',
                            'psychological_layer' => 'experience',
                            'is_deduced' => false,
                            'dornen_vermieden' => ['passt nicht', 'Marge', 'Trick', 'Manipulation'],
                            'used_scene_anchor' => ['layer' => 'experience', 'ort' => 'Beratungstisch im Autohaus', 'handlung' => 'Angebotsblaetter vergleichen', 'gegenstand' => 'Taschenrechner'],
                            'empathy_triade' => null,
                        ],
                        [
                            'a' => 'Vielleicht',
                            'b' => 'sehen Sie im Konfigurator die Extras aufpoppen und fragen sich leise, ob Sie das spaeter wirklich brauchen,',
                            'c' => 'weil ein Aufpreis sich nur gut anfuehlt, wenn er einem im Alltag wirklich hilft',
                            'd' => "stimmt's?",
                            'belief_reference' => 'Aufpreis nur dann, wenn man ihn im Alltag wirklich nutzt',
                            'psychological_layer' => 'values',
                            'is_deduced' => false,
                            'dornen_vermieden' => ['Abzocke', 'Geld verschwendet', 'reinlegen', 'teuer'],
                            'used_scene_anchor' => ['layer' => 'values', 'ort' => 'Konfigurator-Station im Autohaus', 'handlung' => 'Extras auswaehlen', 'gegenstand' => 'Tablet mit Konfigurator'],
                            'empathy_triade' => null,
                        ],
                    ],
                ])),
            ],

            // --- Scenario 2: Automobil / Neuwagen — VERSION 2.0 ---
            [
                'category' => 'automobil',
                'user' => new Message('user', "Kontext:\n".implode("\n", [
                    '- Branche: Automobil / Neuwagen',
                    '- Produkt/Dienstleistung: Neuwagen-Angebot + Leasing',
                    '- Gespraechstyp: Verkaufsleitfaden Telefon',
                    '- Anrede: Sie (formell)',
                    '- Emotionaler Zustand: Skeptisch',
                    '- Zielgruppe: Privatkunde, 30-55 Jahre',
                    '',
                    'Beliefs:',
                    'Umwelt: "Erst wirkt alles stimmig, spaeter merkt man die Haken"',
                    '   -> RICHTUNGS-IMPULS (folk_rule): "Wenn etwas zu glatt klingt, lohnt der zweite Blick."',
                    '   -> KONTROLL-REFERENZ (principle): "Sicherheit entsteht, wenn Unklares geklaert ist."',
                    '',
                    'Erfahrung: "Empfehlungen wirken oft wie Verkaufslogik statt wie Hilfe"',
                    '   -> RICHTUNGS-IMPULS (folk_rule): "Wer nur redet, ohne zu erklaeren, macht misstrauisch."',
                    '   -> KONTROLL-REFERENZ (principle): "Gute Gruende senken Zweifel."',
                    '',
                    'Werte: "Nicht fuer Extras zahlen, die nur auf dem Papier gut sind"',
                    '   -> RICHTUNGS-IMPULS (folk_rule): "Papier kann viel versprechen, Alltag muss liefern."',
                    '   -> KONTROLL-REFERENZ (principle): "Mehrwert zaehlt erst, wenn man ihn nutzt."',
                ])."\n\nGeneriere 3 unbestreitbare Wirklichkeiten."),
                'assistant' => new Message('assistant', json_encode([
                    'reasoning' => "BEDUERFNIS-KOMPASS: Sicherheit.\nDornen vermeiden: (Haken, Verkaufslogik, Papier).\nSelf-Check: B ohne Hinge; C startet mit genau 1 Hinge; keine Schablonen; D variiert.",
                    'wirklichkeiten' => [
                        [
                            'a' => 'Vermutlich',
                            'b' => 'sieht man in Angeboten erst alles sauber aus, und beim zweiten Lesen faellt eine kleine Fussnote auf, die vorher niemand erwaehnt hat,',
                            'c' => 'weil man innerlich erst dann Ruhe hat, wenn nichts mehr offen bleibt',
                            'd' => 'oder?',
                            'belief_reference' => 'Erst wirkt alles stimmig, spaeter merkt man die Haken',
                            'psychological_layer' => 'environment',
                            'is_deduced' => false,
                            'dornen_vermieden' => ['Haken', 'Trick', 'Falle', 'ueberraschen'],
                            'used_scene_anchor' => ['layer' => 'environment', 'ort' => 'Zuhause am Laptop', 'handlung' => 'Fussnote im Angebot lesen', 'gegenstand' => 'Angebots-PDF'],
                            'empathy_triade' => null,
                        ],
                        [
                            'a' => 'Wahrscheinlich',
                            'b' => 'hoeren Sie am Telefon eine Empfehlung, notieren sich zwei Punkte und merken, dass Ihnen ein klarer Grund fehlt,',
                            'c' => 'denn man vertraut eher, wenn Antworten kurz und nachvollziehbar sind',
                            'd' => 'nicht wahr?',
                            'belief_reference' => 'Empfehlungen wirken oft wie Verkaufslogik statt wie Hilfe',
                            'psychological_layer' => 'experience',
                            'is_deduced' => false,
                            'dornen_vermieden' => ['Verkaufslogik', 'Push', 'Druck', 'Manipulation'],
                            'used_scene_anchor' => ['layer' => 'experience', 'ort' => 'Telefonat unterwegs', 'handlung' => 'Stichpunkte notieren', 'gegenstand' => 'Notiz-App'],
                            'empathy_triade' => null,
                        ],
                        [
                            'a' => 'Vielleicht',
                            'b' => 'scrollen Sie durch die Optionsliste und bleiben bei einem Posten haengen, bei dem Sie sich fragen, ob Sie das je brauchen,',
                            'c' => 'weil man ungern mehr zahlt, wenn es im echten Leben nichts bringt',
                            'd' => "stimmt's?",
                            'belief_reference' => 'Nicht fuer Extras zahlen, die nur auf dem Papier gut sind',
                            'psychological_layer' => 'values',
                            'is_deduced' => false,
                            'dornen_vermieden' => ['Papier', 'Blendwerk', 'Abzocke', 'teuer'],
                            'used_scene_anchor' => ['layer' => 'values', 'ort' => 'Zuhause', 'handlung' => 'Optionsliste durchscrollen', 'gegenstand' => 'Leasing-Konfigurator'],
                            'empathy_triade' => null,
                        ],
                    ],
                ])),
            ],

            // --- Scenario 3: Automobil / Neuwagen — VERSION 3.0 ELITE ---
            [
                'category' => 'automobil',
                'user' => new Message('user', "Kontext:\n".implode("\n", [
                    '- Branche: Automobil / Neuwagen',
                    '- Produkt/Dienstleistung: Neuwagen + Ausstattung',
                    '- Gespraechstyp: Verkaufsleitfaden POS',
                    '- Anrede: Sie (formell)',
                    '- Emotionaler Zustand: Skeptisch',
                    '- Zielgruppe: Privatkunde, 30-55 Jahre',
                    '',
                    'Beliefs:',
                    'Umwelt: "Man legt sich erst fest, wenn es sich innerlich sauber anfuehlt"',
                    '   -> RICHTUNGS-IMPULS (folk_rule): "Wer ein ungutes Gefuehl hat, sollte nochmal hinschauen."',
                    '   -> KONTROLL-REFERENZ (principle): "Entscheidungen halten besser, wenn Zweifel ernst genommen werden."',
                    '',
                    'Erfahrung: "Eine Empfehlung braucht eine Begruendung, sonst bleibt Misstrauen"',
                    '   -> RICHTUNGS-IMPULS (folk_rule): "Ohne Gruende bleibt alles nur Gerede."',
                    '   -> KONTROLL-REFERENZ (principle): "Begruendung schafft Orientierung."',
                    '',
                    'Werte: "Nur bezahlen, was den Alltag spuerbar leichter macht"',
                    '   -> RICHTUNGS-IMPULS (folk_rule): "Wenn man es nicht merkt, lohnt es sich nicht."',
                    '   -> KONTROLL-REFERENZ (principle): "Nutzen zeigt sich im Gebrauch."',
                ])."\n\nGeneriere 3 unbestreitbare Wirklichkeiten."),
                'assistant' => new Message('assistant', json_encode([
                    'reasoning' => "BEDUERFNIS-KOMPASS: Sicherheit.\nDornen vermeiden: (Misstrauen, ungutes Gefuehl, lohnt nicht).\nSelf-Check: B ohne Hinge; C startet mit genau 1 Hinge; keine Schablonen; D variiert.",
                    'wirklichkeiten' => [
                        [
                            'a' => 'Vermutlich',
                            'b' => 'steht man vor dem Wagen, streicht kurz ueber den Tuerrand und merkt, dass innerlich noch nicht alles rund ist,',
                            'c' => 'weil man sich erst festlegt, wenn der letzte Rest Zweifel weg ist',
                            'd' => 'oder?',
                            'belief_reference' => 'Man legt sich erst fest, wenn es sich innerlich sauber anfuehlt',
                            'psychological_layer' => 'environment',
                            'is_deduced' => false,
                            'dornen_vermieden' => ['Misstrauen', 'Angst', 'ueber den Tisch', 'Fehlkauf'],
                            'used_scene_anchor' => ['layer' => 'environment', 'ort' => 'Autohaus-Ausstellung', 'handlung' => 'Material anfassen', 'gegenstand' => 'Tuerrand'],
                            'empathy_triade' => null,
                        ],
                        [
                            'a' => 'Wahrscheinlich',
                            'b' => 'hoeren Sie einen Vorschlag, schauen kurz auf die Preisliste und brauchen eine einfache Begruendung, die fuer Sie stimmt,',
                            'c' => 'denn kleine, klare Antworten machen es leichter, sich zu orientieren',
                            'd' => 'nicht wahr?',
                            'belief_reference' => 'Eine Empfehlung braucht eine Begruendung, sonst bleibt Misstrauen',
                            'psychological_layer' => 'experience',
                            'is_deduced' => false,
                            'dornen_vermieden' => ['Misstrauen', 'Gerede', 'Trick', 'Push'],
                            'used_scene_anchor' => ['layer' => 'experience', 'ort' => 'Beratungsecke im Autohaus', 'handlung' => 'Preisliste querlesen', 'gegenstand' => 'Preisliste'],
                            'empathy_triade' => null,
                        ],
                        [
                            'a' => 'Vielleicht',
                            'b' => 'sehen Sie einen Aufpreis, halten kurz inne und fragen sich, ob Sie das spaeter wirklich merken,',
                            'c' => 'weil man nur fuer das bezahlt, was den Alltag wirklich leichter macht',
                            'd' => "stimmt's?",
                            'belief_reference' => 'Nur bezahlen, was den Alltag spuerbar leichter macht',
                            'psychological_layer' => 'values',
                            'is_deduced' => false,
                            'dornen_vermieden' => ['lohnt nicht', 'Abzocke', 'teuer', 'rausgeschmissen'],
                            'used_scene_anchor' => ['layer' => 'values', 'ort' => 'Konfigurator-Station im Autohaus', 'handlung' => 'Aufpreis pruefen', 'gegenstand' => 'Ausstattungsliste'],
                            'empathy_triade' => null,
                        ],
                    ],
                ])),
            ],

            // --- Scenario 4: IT/Cloud SaaS (B2B) ---
            [
                'category' => 'it_cloud',
                'user' => new Message('user', "Kontext:\n".implode("\n", [
                    '- Branche: IT / Cloud SaaS',
                    '- Produkt/Dienstleistung: CRM / Projektmanagement SaaS',
                    '- Gespraechstyp: Demo-Call / B2B',
                    '- Anrede: Sie (formell)',
                    '- Emotionaler Zustand: Ueberfordert',
                    '- Zielgruppe: Teamlead / Einkauf / Entscheider',
                    '',
                    'Beliefs:',
                    'Umwelt: "Viele Tools sehen gleich aus, am Ende will man keinen Fehlgriff"',
                    '   -> RICHTUNGS-IMPULS (folk_rule): "Wenn alles gut klingt, zaehlt, was im Alltag haelt."',
                    '   -> KONTROLL-REFERENZ (principle): "Sicherheit kommt, wenn es im eigenen Ablauf passt."',
                    '',
                    'Erfahrung: "Versprechen sind schnell gemacht, im Rollout merkt man die Luecken"',
                    '   -> RICHTUNGS-IMPULS (folk_rule): "Was nicht kurz gezeigt werden kann, klappt spaeter oft auch nicht."',
                    '   -> KONTROLL-REFERENZ (principle): "Ein gutes System erklaert sich im Tun."',
                    '',
                    'Werte: "Zeit sparen, nicht noch ein Tool pflegen muessen"',
                    '   -> RICHTUNGS-IMPULS (folk_rule): "Wenn es mehr Arbeit macht, ist es keine Hilfe."',
                    '   -> KONTROLL-REFERENZ (principle): "Es muss einfacher werden, nicht voller."',
                ])."\n\nGeneriere 3 unbestreitbare Wirklichkeiten."),
                'assistant' => new Message('assistant', json_encode([
                    'reasoning' => "BEDUERFNIS-KOMPASS: Entlastung.\nSelf-Check: B ohne Hinge; C startet mit genau 1 Hinge; keine Schablonen; D variiert.",
                    'wirklichkeiten' => [
                        [
                            'a' => 'Vermutlich',
                            'b' => 'haben Sie drei Tabs offen, daneben eine Liste mit Anforderungen, und am Ende soll es einfach passen,',
                            'c' => 'weil man sich erst festlegt, wenn es im eigenen Alltag sauber laeuft',
                            'd' => 'nicht wahr?',
                            'belief_reference' => 'Viele Tools sehen gleich aus, am Ende will man keinen Fehlgriff',
                            'psychological_layer' => 'environment',
                            'is_deduced' => false,
                            'dornen_vermieden' => ['Fehlgriff', 'ueberfordert', 'Chaos', 'Risiko'],
                            'used_scene_anchor' => ['layer' => 'environment', 'ort' => 'Schreibtisch', 'handlung' => 'Tabs vergleichen', 'gegenstand' => 'Anforderungsliste'],
                            'empathy_triade' => null,
                        ],
                        [
                            'a' => 'Wahrscheinlich',
                            'b' => 'sehen Sie in der Demo einen Klickpfad, und gleichzeitig denkt man an die ersten Nutzerfragen aus dem Team,',
                            'c' => 'weil man spaeter keine Loesung will, die nur mit Nacharbeit funktioniert',
                            'd' => 'oder?',
                            'belief_reference' => 'Versprechen sind schnell gemacht, im Rollout merkt man die Luecken',
                            'psychological_layer' => 'experience',
                            'is_deduced' => false,
                            'dornen_vermieden' => ['Versprechen', 'Trick', 'Enttaeuschung', 'Luecken'],
                            'used_scene_anchor' => ['layer' => 'experience', 'ort' => 'Demo-Call', 'handlung' => 'Klickpfad verfolgen', 'gegenstand' => 'Bildschirmfreigabe'],
                            'empathy_triade' => null,
                        ],
                        [
                            'a' => 'Vielleicht',
                            'b' => 'schauen Sie auf die Aufgabenliste Ihres Teams und fragen sich, ob ein neues Tool wirklich etwas abnimmt,',
                            'c' => 'weil Hilfe sich erst dann gut anfuehlt, wenn sie Arbeit weg nimmt',
                            'd' => "stimmt's?",
                            'belief_reference' => 'Zeit sparen, nicht noch ein Tool pflegen muessen',
                            'psychological_layer' => 'values',
                            'is_deduced' => false,
                            'dornen_vermieden' => ['Mehrarbeit', 'Pflegeaufwand', 'Ueberlastung', 'Hektik'],
                            'used_scene_anchor' => ['layer' => 'values', 'ort' => 'Arbeitsplatz', 'handlung' => 'Aufgabenliste ansehen', 'gegenstand' => 'Team-Board'],
                            'empathy_triade' => null,
                        ],
                    ],
                ])),
            ],

            // --- Scenario 5: Bau/Handwerk (B2C) ---
            [
                'category' => 'handwerk',
                'user' => new Message('user', "Kontext:\n".implode("\n", [
                    '- Branche: Bau / Handwerk',
                    '- Produkt/Dienstleistung: Komplettsanierung (Bad/Kueche/Wohnung)',
                    '- Gespraechstyp: Beratung vor Ort / B2C',
                    '- Anrede: Sie (formell)',
                    '- Emotionaler Zustand: Skeptisch',
                    '- Zielgruppe: Privatkunde',
                    '',
                    'Beliefs:',
                    'Umwelt: "Termine sind schnell gesagt, aber man wartet dann doch"',
                    '   -> RICHTUNGS-IMPULS (folk_rule): "Wenn es nicht eingehalten wird, wird es spaeter meist nicht besser."',
                    '   -> KONTROLL-REFERENZ (principle): "Verlass zeigt sich in kleinen Zusagen."',
                    '',
                    'Erfahrung: "Preise wirken oft nachtraeglich aufblaehbar"',
                    '   -> RICHTUNGS-IMPULS (folk_rule): "Wenn etwas schwammig ist, wird es spaeter teuer."',
                    '   -> KONTROLL-REFERENZ (principle): "Man will vorher wissen, was auf einen zukommt."',
                    '',
                    'Werte: "Rahmen halten, keine Dauerbaustelle"',
                    '   -> RICHTUNGS-IMPULS (folk_rule): "Lieber einmal richtig planen als dreimal nachbessern."',
                    '   -> KONTROLL-REFERENZ (principle): "Man will wieder Ruhe zu Hause."',
                ])."\n\nGeneriere 3 unbestreitbare Wirklichkeiten."),
                'assistant' => new Message('assistant', json_encode([
                    'reasoning' => "BEDUERFNIS-KOMPASS: Sicherheit.\nSelf-Check: B ohne Hinge; C startet mit genau 1 Hinge; keine Schablonen; D variiert.",
                    'wirklichkeiten' => [
                        [
                            'a' => 'Vermutlich',
                            'b' => 'steht ein Termin auf dem Kalender, und man schaut morgens trotzdem aufs Handy, ob jemand wirklich kommt,',
                            'c' => 'weil man erst dann entspannt, wenn Zusagen auch eingehalten werden',
                            'd' => 'nicht wahr?',
                            'belief_reference' => 'Termine sind schnell gesagt, aber man wartet dann doch',
                            'psychological_layer' => 'environment',
                            'is_deduced' => false,
                            'dornen_vermieden' => ['unzuverlaessig', 'warten', 'Ausrede', 'chaotisch'],
                            'used_scene_anchor' => ['layer' => 'environment', 'ort' => 'Zuhause', 'handlung' => 'Kalender checken', 'gegenstand' => 'Handy mit Termin'],
                            'empathy_triade' => null,
                        ],
                        [
                            'a' => 'Wahrscheinlich',
                            'b' => 'liegt das Angebot auf dem Tisch, und bei zwei Positionen schreibt man sich ein Fragezeichen an den Rand,',
                            'c' => 'weil man ungern unterschreibt, wenn man nicht weiss, was am Ende wirklich drin ist',
                            'd' => 'oder?',
                            'belief_reference' => 'Preise wirken oft nachtraeglich aufblaehbar',
                            'psychological_layer' => 'experience',
                            'is_deduced' => false,
                            'dornen_vermieden' => ['Abzocke', 'Nachtrag', 'Ueberraschung', 'Trick'],
                            'used_scene_anchor' => ['layer' => 'experience', 'ort' => 'Kuechentisch', 'handlung' => 'Positionen markieren', 'gegenstand' => 'Angebotspapier'],
                            'empathy_triade' => null,
                        ],
                        [
                            'a' => 'Vielleicht',
                            'b' => 'schaut man abends in die Wohnung und denkt an die Wochen, in denen alles herumsteht und nichts richtig fertig ist,',
                            'c' => 'weil man am Ende einfach wieder normal leben will, ohne dass alles ewig dauert',
                            'd' => "stimmt's?",
                            'belief_reference' => 'Rahmen halten, keine Dauerbaustelle',
                            'psychological_layer' => 'values',
                            'is_deduced' => false,
                            'dornen_vermieden' => ['Dauerbaustelle', 'AErger', 'Streit', 'Chaos'],
                            'used_scene_anchor' => ['layer' => 'values', 'ort' => 'Wohnung', 'handlung' => 'Abends durchgehen', 'gegenstand' => 'abgedeckte Moebel'],
                            'empathy_triade' => null,
                        ],
                    ],
                ])),
            ],

            // --- Scenario 6: Broker-Software (B2B, reguliert) ---
            [
                'category' => 'broker',
                'user' => new Message('user', "Kontext:\n".implode("\n", [
                    '- Branche: Finance / Broker',
                    '- Produkt/Dienstleistung: Broker-Software (Order-Management, Reporting, Compliance)',
                    '- Gespraechstyp: Erstgespraech / B2B',
                    '- Anrede: Sie (formell)',
                    '- Emotionaler Zustand: Unter Druck',
                    '- Zielgruppe: Broker-Owner / COO / Compliance / Ops',
                    '',
                    'Beliefs:',
                    'Umwelt: "Regeln sind hart, Fehler sind teuer"',
                    '   -> RICHTUNGS-IMPULS (folk_rule): "Ein kleiner Fehler kann grossen Aerger machen."',
                    '   -> KONTROLL-REFERENZ (principle): "Man braucht Sicherheit im Ablauf."',
                    '',
                    'Erfahrung: "Integration klingt oft leicht, wird dann zaeher als gedacht"',
                    '   -> RICHTUNGS-IMPULS (folk_rule): "Wenn Schnittstellen heikel sind, kostet es Zeit."',
                    '   -> KONTROLL-REFERENZ (principle): "Man will schnell sehen, ob es wirklich passt."',
                    '',
                    'Werte: "Nachvollziehbar arbeiten, ohne dauernd nachkorrigieren"',
                    '   -> RICHTUNGS-IMPULS (folk_rule): "Wenn man dauernd korrigiert, ist es keine Entlastung."',
                    '   -> KONTROLL-REFERENZ (principle): "Es muss im Betrieb ruhig laufen."',
                ])."\n\nGeneriere 3 unbestreitbare Wirklichkeiten."),
                'assistant' => new Message('assistant', json_encode([
                    'reasoning' => "BEDUERFNIS-KOMPASS: Sicherheit.\nSelf-Check: B ohne Hinge; C startet mit genau 1 Hinge; keine Schablonen; D variiert.",
                    'wirklichkeiten' => [
                        [
                            'a' => 'Vermutlich',
                            'b' => 'liegt ein Report vor Ihnen, und bei einer Zahl schaut man zweimal hin, bevor man sie weitergibt,',
                            'c' => 'weil man in solchen Ablaufen lieber sicher ist, als spaeter etwas gerade ziehen zu muessen',
                            'd' => 'nicht wahr?',
                            'belief_reference' => 'Regeln sind hart, Fehler sind teuer',
                            'psychological_layer' => 'environment',
                            'is_deduced' => false,
                            'dornen_vermieden' => ['Fehler', 'Strafe', 'Panik', 'Schuld'],
                            'used_scene_anchor' => ['layer' => 'environment', 'ort' => 'Office', 'handlung' => 'Report pruefen', 'gegenstand' => 'Report-PDF'],
                            'empathy_triade' => null,
                        ],
                        [
                            'a' => 'Wahrscheinlich',
                            'b' => 'sehen Sie eine Schnittstellenliste, und im Kopf laufen schon die Schritte durch, was beim Umstellen wirklich anfassen werden muss,',
                            'c' => 'weil man keine Umstellung will, die im Betrieb laenger zieht als geplant',
                            'd' => 'oder?',
                            'belief_reference' => 'Integration klingt oft leicht, wird dann zaeher als gedacht',
                            'psychological_layer' => 'experience',
                            'is_deduced' => false,
                            'dornen_vermieden' => ['Chaos', 'Dauerproblem', 'Blockade', 'Frust'],
                            'used_scene_anchor' => ['layer' => 'experience', 'ort' => 'Projekt-Call', 'handlung' => 'Schnittstellen durchgehen', 'gegenstand' => 'Schnittstellenliste'],
                            'empathy_triade' => null,
                        ],
                        [
                            'a' => 'Vielleicht',
                            'b' => 'denken Sie an den Alltag nach dem Go-live und daran, ob das Team dann wirklich weniger nacharbeiten muss,',
                            'c' => 'weil man am Ende etwas braucht, das laeuft, ohne dass man dauernd nachfasst',
                            'd' => "stimmt's?",
                            'belief_reference' => 'Nachvollziehbar arbeiten, ohne dauernd nachkorrigieren',
                            'psychological_layer' => 'values',
                            'is_deduced' => false,
                            'dornen_vermieden' => ['Kontrollverlust', 'Mehrarbeit', 'Stress', 'Druck'],
                            'used_scene_anchor' => ['layer' => 'values', 'ort' => 'Betrieb', 'handlung' => 'Nacharbeit vermeiden', 'gegenstand' => 'Task-Liste'],
                            'empathy_triade' => null,
                        ],
                    ],
                ])),
            ],
        ];
    }

    /**
     * Select 2 industry-aware few-shot scenario pairs from the pool.
     *
     * Selection logic:
     * 1. Match industry name against category keywords to find a same-industry scenario.
     * 2. Pick a cross-industry scenario from a different category for contrast.
     * 3. Use crc32() on the industry name for deterministic, stable ordering.
     *
     * @return array<int, Message>
     */
    private function fallbackFewShots(): array
    {
        $pool = $this->fallbackFewShotsPool();

        $categoryKeywords = [
            'automobil' => ['automobil', 'neuwagen', 'autohaus', 'kfz', 'fahrzeug', 'auto'],
            'it_cloud' => ['it', 'cloud', 'saas', 'software', 'crm', 'digital'],
            'handwerk' => ['bau', 'handwerk', 'sanierung', 'renovierung', 'montage'],
            'broker' => ['broker', 'finance', 'finanz', 'bank', 'versicherung', 'compliance'],
        ];

        $industryName = mb_strtolower($this->script->industry->name ?? '');
        $hash = crc32($this->script->industry->name ?? '');

        // Find matching category by keyword search
        $matchedCategory = null;
        foreach ($categoryKeywords as $category => $keywords) {
            foreach ($keywords as $keyword) {
                if (str_contains($industryName, $keyword)) {
                    $matchedCategory = $category;
                    break 2;
                }
            }
        }

        // Partition pool into matched and other scenarios
        $matched = [];
        $others = [];
        foreach ($pool as $scenario) {
            if ($matchedCategory !== null && $scenario['category'] === $matchedCategory) {
                $matched[] = $scenario;
            } else {
                $others[] = $scenario;
            }
        }

        // Pick same-industry scenario (deterministic via crc32)
        if (count($matched) > 0) {
            $sameIndustry = $matched[abs($hash) % count($matched)];
        } else {
            // No keyword match — pick first from pool deterministically
            $sameIndustry = $pool[abs($hash) % count($pool)];
            // Build others excluding the picked scenario's category
            $others = array_values(array_filter($pool, fn (array $s): bool => $s['category'] !== $sameIndustry['category']));
        }

        // Pick cross-industry scenario (different category, deterministic)
        if (count($others) === 0) {
            // Fallback: all scenarios are same category — pick a different index
            $crossIndex = abs($hash + 1) % count($pool);
            $crossIndustry = $pool[$crossIndex];
        } else {
            $crossIndustry = $others[abs($hash) % count($others)];
        }

        return [
            $sameIndustry['user'],
            $sameIndustry['assistant'],
            $crossIndustry['user'],
            $crossIndustry['assistant'],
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

        $beliefSourceMeta = $this->script->belief_source_meta ?? [];

        foreach ($response['wirklichkeiten'] as $exampleIndex => $wirklichkeit) {
            $sceneAnchor = $wirklichkeit['used_scene_anchor'] ?? null;
            $layer = $wirklichkeit['psychological_layer'];
            $beliefSource = $beliefSourceMeta[$layer]['source'] ?? 'deduced';

            foreach ($labels as $key => $label) {
                $blockData = [
                    'block_type' => strtoupper($key),
                    'label' => $label,
                    'content' => $wirklichkeit[$key],
                    'belief_reference' => $wirklichkeit['belief_reference'],
                    'belief_source' => $beliefSource,
                    'psychological_layer' => $layer,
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
