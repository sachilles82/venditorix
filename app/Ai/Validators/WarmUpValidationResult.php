<?php

namespace App\Ai\Validators;

class WarmUpValidationResult
{
    public function __construct(
        public array $violations,
        public bool $hasCritical,
    ) {}

    public function critical(): array
    {
        return array_filter($this->violations, fn ($v) => $v['severity'] === 'critical');
    }

    public function warnings(): array
    {
        return array_filter($this->violations, fn ($v) => $v['severity'] === 'warning');
    }

    public function toAuditArray(): array
    {
        return [
            'checks' => collect($this->violations)
                ->groupBy('type')
                ->map(fn ($group, $type) => [
                    'passed' => $group->every(fn ($v) => $v['severity'] !== 'critical'),
                    'violations' => $group->pluck('message')->all(),
                    'repairs' => $group->map(fn ($v) => $v['details'] ?? null)->filter()->values()->all(),
                ])
                ->all(),
            'meta' => [
                'spec_version' => 'v2',
                'validator' => 'WarmUpValidator',
                'critical_count' => count($this->critical()),
                'warning_count' => count($this->warnings()),
                'generated_at' => now()->toIso8601String(),
            ],
        ];
    }
}
