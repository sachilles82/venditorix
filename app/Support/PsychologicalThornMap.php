<?php

namespace App\Support;

class PsychologicalThornMap
{
    /** @var array<string, array<int, string>> */
    private const CLUSTERS = [
        'GELD' => [
            'teuer', 'billig', 'Preis', 'Kosten', 'bezahlen', 'Geld',
            'Budget', 'Euro', 'Finanzierung', 'Ausgabe', 'Betrag',
            'Konditionen', 'Rabatt',
        ],
        'ZEIT' => [
            'langsam', 'dauert', 'Zeitaufwand', 'warten', 'verzoegern',
            'muehsam', 'langwierig', 'Zeitfresser', 'Stunden', 'Prozessdauer',
            'Geduld',
        ],
        'VERTRAUEN' => [
            'Provision', 'Courtage', 'Gebuehr', 'Makler', 'Vermittler',
            'Honorar', 'verkaufen', 'aufschwatzen', 'Prozente', 'Abschluss',
            'Vertrag', 'Berater',
        ],
        'RISIKO' => [
            'Risiko', 'gefaehrlich', 'unsicher', 'Angst', 'Fehler',
            'scheitern', 'probieren', 'Versuch', 'ungewiss', 'Problem',
            'Gefahr', 'Schaden',
        ],
        'KOMPLEXITAET' => [
            'kompliziert', 'schwer', 'verstehen', 'lernen', 'Schulung',
            'umstellen', 'schwierig', 'Anleitung', 'komplex', 'Technik',
            'Fachchinesisch',
        ],
    ];

    /** @var array<int, string> */
    private const STOP_WORDS = [
        'der', 'die', 'das', 'den', 'dem', 'des', 'ein', 'eine', 'einer', 'einem', 'einen', 'eines',
        'und', 'oder', 'aber', 'auch', 'als', 'ist', 'sind', 'war', 'hat', 'haben', 'wird', 'werden',
        'nur', 'noch', 'schon', 'doch', 'dann', 'wenn', 'weil', 'dass', 'nicht', 'sich', 'man',
        'mit', 'von', 'fuer', 'für', 'auf', 'aus', 'bei', 'nach', 'ueber', 'über', 'vor', 'zum', 'zur',
        'wie', 'was', 'wer', 'ich', 'mir', 'mein', 'meine', 'meinem', 'meinen', 'meiner', 'meines',
        'sie', 'ihr', 'ihre', 'ihrem', 'ihren', 'ihrer', 'ihres', 'bis', 'immer', 'wollen', 'kann',
        'alle', 'alles', 'jeder', 'jede', 'jedem', 'jeden', 'jedes',
    ];

    /**
     * @return array<string, array<int, string>>
     */
    public static function clusters(): array
    {
        return self::CLUSTERS;
    }

    /**
     * Find which clusters are activated by the given belief text.
     *
     * @return array<int, string>
     */
    public static function activeClusters(string $beliefText): array
    {
        $lowerBelief = mb_strtolower($beliefText);
        $active = [];

        foreach (self::CLUSTERS as $name => $terms) {
            foreach ($terms as $term) {
                if (mb_stripos($lowerBelief, mb_strtolower($term)) !== false) {
                    $active[] = $name;

                    break;
                }
            }
        }

        return $active;
    }

    /**
     * Return all blocked terms for a given belief (union of all active cluster terms).
     *
     * @return array<int, string>
     */
    public static function blockedTerms(string $beliefText): array
    {
        $activeClusters = self::activeClusters($beliefText);
        $blocked = [];

        foreach ($activeClusters as $clusterName) {
            $blocked = array_merge($blocked, self::CLUSTERS[$clusterName]);
        }

        return array_values(array_unique($blocked));
    }

    /**
     * Check if a C-block violates the thorn map for the given belief.
     * Returns the first violation found, or null if clean.
     */
    public static function findViolation(string $beliefText, string $cBlockContent): ?ThornViolation
    {
        $lowerBelief = mb_strtolower($beliefText);
        $lowerContent = mb_strtolower($cBlockContent);

        foreach (self::CLUSTERS as $clusterName => $terms) {
            $triggerWord = null;

            foreach ($terms as $term) {
                if (mb_stripos($lowerBelief, mb_strtolower($term)) !== false) {
                    $triggerWord = $term;

                    break;
                }
            }

            if ($triggerWord === null) {
                continue;
            }

            foreach ($terms as $term) {
                if (mb_stripos($lowerContent, mb_strtolower($term)) !== false) {
                    return new ThornViolation(
                        clusterName: $clusterName,
                        triggerWord: $triggerWord,
                        violatingWord: $term,
                    );
                }
            }
        }

        return null;
    }

    /**
     * Extract significant keywords from text, removing stopwords and short words.
     *
     * @return array<int, string>
     */
    public static function extractCoreKeywords(string $text): array
    {
        $cleaned = preg_replace('/[^\p{L}\s\-]/u', '', mb_strtolower($text));
        $words = preg_split('/\s+/', $cleaned, -1, PREG_SPLIT_NO_EMPTY);

        return array_values(array_unique(array_filter(
            $words,
            fn (string $w) => mb_strlen($w) >= 3 && ! in_array($w, self::STOP_WORDS, true),
        )));
    }
}
