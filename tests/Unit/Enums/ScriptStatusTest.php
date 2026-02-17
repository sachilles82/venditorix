<?php

use App\Enums\ScriptStatus;

test('script status has correct values', function () {
    expect(ScriptStatus::cases())->toHaveCount(4);
    expect(ScriptStatus::Draft->value)->toBe('draft');
    expect(ScriptStatus::Generating->label())->toBe('Wird generiert');
});
