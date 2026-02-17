<?php

use App\Enums\StageStatus;

test('stage status has correct values', function () {
    expect(StageStatus::cases())->toHaveCount(4);
    expect(StageStatus::Generated->color())->toBe('green');
});
