<?php

namespace App\Support;

readonly class MoodConstraints
{
    public function __construct(
        public int $maxWordsPerSentence,
        public float $fillerWordAllowance,
        public string $tonalityDirective,
        public string $focusPart,
    ) {}
}
