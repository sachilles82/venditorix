<?php

namespace App\Support;

readonly class ThornViolation
{
    public function __construct(
        public string $clusterName,
        public string $triggerWord,
        public string $violatingWord,
    ) {}
}
