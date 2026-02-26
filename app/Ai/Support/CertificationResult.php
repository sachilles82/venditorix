<?php

namespace App\Ai\Support;

class CertificationResult
{
    public function __construct(
        public bool $passed,
        public float $score,
        public string $critique,
        public bool $isCertified,
        /** @var array<string> */
        public array $vagueTerms = [],
        public bool $hardCapApplied = false,
        public ?string $hardCapReason = null,
        public ?string $reframeLevel = null,
        public ?int $empathyAlignment = null,
        /** @var array<string>|null */
        public ?array $mirrorTokensFound = null,
    ) {}
}
