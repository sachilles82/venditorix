<?php

namespace App\Support;

readonly class IntensityProfile
{
    /**
     * @param  array<int, string>  $forcedNominalisierungen
     * @param  array<int, string>  $additionalForbidden
     */
    public function __construct(
        public int $level,
        public string $label,
        public float $nominalisierungsDichte,
        public float $kameraRegelSchaerfe,
        public array $forcedNominalisierungen,
        public array $additionalForbidden,
        public string $promptDirective,
    ) {}
}
