<?php

use App\Ai\Validators\WarmUpValidationResult;

it('returns critical violations', function () {
    $result = new WarmUpValidationResult(
        violations: [
            ['type' => 'dornen', 'severity' => 'critical', 'message' => 'Dorn found', 'block_index' => 0],
            ['type' => 'scharnier', 'severity' => 'warning', 'message' => 'Missing hinge', 'block_index' => 1],
        ],
        hasCritical: true,
    );

    expect($result->critical())->toHaveCount(1);
    expect(array_values($result->critical())[0]['type'])->toBe('dornen');
});

it('returns warning violations', function () {
    $result = new WarmUpValidationResult(
        violations: [
            ['type' => 'dornen', 'severity' => 'critical', 'message' => 'Dorn found', 'block_index' => 0],
            ['type' => 'scharnier', 'severity' => 'warning', 'message' => 'Missing hinge', 'block_index' => 1],
            ['type' => 'laenge', 'severity' => 'warning', 'message' => 'Too long', 'block_index' => 2],
        ],
        hasCritical: true,
    );

    expect($result->warnings())->toHaveCount(2);
});

it('generates audit array with spec_version v2', function () {
    $result = new WarmUpValidationResult(
        violations: [
            ['type' => 'dornen', 'severity' => 'warning', 'message' => 'Dorn found', 'block_index' => 0],
        ],
        hasCritical: false,
    );

    $audit = $result->toAuditArray();

    expect($audit)->toHaveKeys(['checks', 'meta']);
    expect($audit['meta']['spec_version'])->toBe('v2');
    expect($audit['meta']['validator'])->toBe('WarmUpValidator');
    expect($audit['meta']['critical_count'])->toBe(0);
    expect($audit['meta']['warning_count'])->toBe(1);
    expect($audit['checks'])->toHaveKey('dornen');
});

it('handles empty violations', function () {
    $result = new WarmUpValidationResult(violations: [], hasCritical: false);

    expect($result->critical())->toBeEmpty();
    expect($result->warnings())->toBeEmpty();
    expect($result->toAuditArray()['checks'])->toBeEmpty();
});
