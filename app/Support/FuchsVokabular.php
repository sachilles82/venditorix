<?php

namespace App\Support;

class FuchsVokabular
{
    /**
     * Berater-Sprech: Diese Woerter aktivieren das Sales-Radar des Kunden.
     * Kein generierter Text darf diese Woerter enthalten.
     *
     * @var array<int, string>
     */
    public const FORBIDDEN_TERMS = [
        'residieren',
        'implementieren',
        'optimieren',
        'Wertschoepfungskette',
        'proaktiv',
        'zielfuehrend',
        'Synergie',
        'ganzheitlich',
        'loesungsorientiert',
        'Expertise',
        'Loesungsansatz',
        'Schnittstelle',
        'Fokus',
        'individuell',
        'innovativ',
        'Mehrwert',
    ];

    /**
     * Fuchs-Sprache: Einfache, aktive Verben und Ausdruecke,
     * die ein erfahrener Praktiker am Stammtisch verwenden wuerde.
     *
     * @var array<int, string>
     */
    public const PREFERRED_TERMS = [
        'liegen',
        'machen',
        'schauen',
        'klappen',
        'sicher sein',
        'wissen',
        'erledigen',
        'anpacken',
        'zeigen',
    ];

    /**
     * Mapping: Berater-Sprech → Fuchs-Alternative.
     * Gibt null zurueck, wenn kein passendes Mapping existiert.
     *
     * @var array<string, string>
     */
    private const TERM_MAPPING = [
        'residieren' => 'liegen',
        'implementieren' => 'einbauen / machen',
        'optimieren' => 'verbessern / besser machen',
        'proaktiv' => 'vorausschauend',
        'zielfuehrend' => 'bringt weiter',
        'Synergie' => 'Zusammenspiel',
        'ganzheitlich' => 'von A bis Z',
        'loesungsorientiert' => 'anpackend',
        'Expertise' => 'Erfahrung / Wissen',
        'Loesungsansatz' => 'Weg / Plan',
        'Schnittstelle' => 'Zusammenarbeit',
        'Wertschoepfungskette' => 'Kern-Geschaeft',
        'individuell' => 'passend / genau auf Sie',
        'innovativ' => 'neu / frisch',
        'Mehrwert' => 'Nutzen / Vorteil',
        'Fokus' => 'Augenmerk / Blick',
    ];

    /**
     * Gibt die Fuchs-Alternative fuer ein verbotenes Berater-Wort zurueck.
     */
    public static function getRefinedTerm(string $forbiddenTerm): ?string
    {
        return self::TERM_MAPPING[$forbiddenTerm]
            ?? self::TERM_MAPPING[mb_strtolower($forbiddenTerm)]
            ?? null;
    }

    /**
     * Gibt die Akademik-Blacklist zurueck (Nominalisierungen, Consulting-Deutsch).
     *
     * @return array<int, string>
     */
    public static function akademikBlacklist(): array
    {
        return config('venditorix.wirklichkeit_spec.akademik_blacklist', [
            'werthaltigkeit', 'souveraenitaet', 'implementierung', 'synergie',
            'paradigma', 'kompetenz', 'transformation', 'exzellenz',
            'potenzial', 'nachhaltigkeit', 'signifikant', 'manifestiert',
            'konsolidierung', 'valorisierung', 'partizipation',
        ]);
    }

    /**
     * Baut das Regex-Pattern fuer die programmatische Pruefung.
     */
    public static function forbiddenTermsPattern(): string
    {
        $escaped = array_map(
            fn (string $term) => preg_quote($term, '/'),
            self::FORBIDDEN_TERMS,
        );

        return '/\b('.implode('|', $escaped).')\b/ui';
    }
}
