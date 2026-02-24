<?php

namespace App\Support;

readonly class EbenenProfil
{
    /**
     * @param  array<int, string>  $markerWords
     * @param  array<int, string>  $forbiddenWords
     */
    public function __construct(
        public string $tonalitaet,
        public string $leitImpuls,
        public int $maxWordsPerSentence,
        public array $markerWords,
        public array $forbiddenWords,
    ) {}
}
