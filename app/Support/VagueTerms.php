<?php

namespace App\Support;

use App\Models\StageBlock;

class VagueTerms
{
    /** @var array<int, string> */
    private const BASE_TERMS = [
        'Qualitaet', 'Service', 'Sicherheit', 'Vertrauen',
        'Zuverlaessigkeit', 'Kompetenz', 'Erfahrung', 'Flexibilitaet',
        'Innovation', 'Nachhaltigkeit', 'Partnerschaft', 'Mehrwert',
        'Zufriedenheit', 'Professionalitaet', 'Transparenz',
        'zeitnah', 'schnell', 'guenstig', 'hochwertig', 'optimal',
    ];

    /** @return array<int, string> */
    public static function allForBlock(StageBlock $block): array
    {
        return array_values(array_unique(array_merge(
            self::BASE_TERMS,
            $block->detected_vague_terms ?? [],
        )));
    }
}
