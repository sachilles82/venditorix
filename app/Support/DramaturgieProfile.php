<?php

namespace App\Support;

use App\Enums\PsychologicalLayer;

readonly class DramaturgieProfile
{
    /**
     * @param  array<int, string>  $aStarterSet
     * @param  array<int, string>  $dTags
     * @param  array<int, string>  $kernelFields
     */
    public function __construct(
        public PsychologicalLayer $layer,
        public int $position,
        public string $aIntensitaet,
        public string $psychologischeFunktion,
        public string $zweck,
        public string $bFokus,
        public string $cSprachcharakter,
        public array $aStarterSet,
        public array $dTags,
        public array $kernelFields,
    ) {}

    private const PROFILES = [
        'environment' => [
            'position' => 1,
            'a_intensitaet' => 'hoch',
            'psychologische_funktion' => 'Innere Schutzlogik spiegeln',
            'zweck' => 'Maximale Zustimmung, keine Konfrontation',
            'b_fokus' => 'Innere Unsicherheit bei grossen Entscheidungen',
            'c_sprachcharakter' => 'Breit, allgemein — allgemein-menschliche Kaufvorsicht',
            'd_tags' => ['nicht wahr?', 'oder?', 'kennen Sie das?'],
            'kernel_fields' => ['fears', 'thinks_feels'],
        ],
        'experience' => [
            'position' => 2,
            'a_intensitaet' => 'mittel',
            'psychologische_funktion' => 'Branchenmisstrauen bestaetigen',
            'zweck' => 'Schnittmenge vergroessern, Volksglaubenssatz ansprechen',
            'b_fokus' => 'Erlebtes Misstrauen gegenueber Anbietern',
            'c_sprachcharakter' => 'Branchenspezifisch — volksnaher Branchenglaubenssatz',
            'd_tags' => ['oder?', 'nicht wahr?', 'stimmt das?'],
            'kernel_fields' => ['doubts', 'hears'],
        ],
        'values' => [
            'position' => 3,
            'a_intensitaet' => 'niedrig',
            'psychologische_funktion' => 'Konkreten Kaufzweifel zuspitzen',
            'zweck' => 'Kaufnahe Relevanz, wirtschaftlicher Pruefmassstab',
            'b_fokus' => 'Konkrete Kosten-Nutzen-Abwaegung im Alltag',
            'c_sprachcharakter' => 'Konkret, alltagsnah — wirtschaftlicher Pruefmassstab fuer den Alltag',
            'd_tags' => ["stimmt's?", 'sehe ich das richtig?', 'oder nicht?'],
            'kernel_fields' => ['decisionCriteria', 'says_does'],
        ],
    ];

    public static function forLayer(PsychologicalLayer $layer): self
    {
        $data = self::PROFILES[$layer->value];
        $configStarters = config("venditorix.wirklichkeit_spec.a_staffelung.{$data['a_intensitaet']}", []);

        return new self(
            layer: $layer,
            position: $data['position'],
            aIntensitaet: $data['a_intensitaet'],
            psychologischeFunktion: $data['psychologische_funktion'],
            zweck: $data['zweck'],
            bFokus: $data['b_fokus'],
            cSprachcharakter: $data['c_sprachcharakter'],
            aStarterSet: $configStarters,
            dTags: $data['d_tags'],
            kernelFields: $data['kernel_fields'],
        );
    }

    public static function promptFragment(PsychologicalLayer $layer): string
    {
        $profile = self::forLayer($layer);
        $starters = implode(', ', array_map(fn (string $s) => '"'.ucfirst($s).'"', $profile->aStarterSet));
        $dTags = implode(', ', array_map(fn (string $s) => '"'.$s.'"', $profile->dTags));

        return <<<PROMPT
        ### DRAMATURGIE {$layer->label()} (Wirklichkeit {$profile->position})
        - Psychologische Funktion: {$profile->psychologischeFunktion}
        - Zweck: {$profile->zweck}
        - A-STARTER (Intensitaet {$profile->aIntensitaet}): Verwende bevorzugt: {$starters}
        - B-FOKUS: {$profile->bFokus}
        - C-SPRACHCHARAKTER: {$profile->cSprachcharakter}
        - D-ABSCHLUSS: Verwende bevorzugt: {$dTags}
        PROMPT;
    }

    public static function allLayersPrompt(): string
    {
        $fragments = [];
        foreach (PsychologicalLayer::cases() as $layer) {
            $fragments[] = self::promptFragment($layer);
        }

        $profiles = implode("\n\n", $fragments);

        return <<<PROMPT
        ## DRAMATURGIE-STAFFELUNG (PFLICHT)

        Die 3 Wirklichkeiten bilden einen SPANNUNGSBOGEN — von breit-sicher zu kaufnah-konkret.
        Sie sind NICHT 3 isolierte Saetze, sondern eine psychologische Vertrauensrampe:

        {$profiles}

        ### STAFFELUNGS-REGEL:
        - A-Teil wird WEICHER von Wirklichkeit zu Wirklichkeit (hoch → mittel → niedrig)
        - D-Teil VARIIERT (nicht 3x dasselbe Tag!)
        - C-Teil wird KONKRETER und ALLTAGSNAEHER (breit → branchennah → alltagsnah)
        PROMPT;
    }
}
