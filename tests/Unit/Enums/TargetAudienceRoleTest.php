<?php

use App\Enums\TargetAudienceRole;

test('target audience role has description for all cases', function () {
    foreach (TargetAudienceRole::cases() as $role) {
        expect($role->description())->toBeString()->not->toBeEmpty();
    }
});

test('entscheider description mentions Kaufentscheidung', function () {
    expect(TargetAudienceRole::Entscheider->description())
        ->toContain('Kaufentscheidung');
});

test('beeinflusser description mentions beeinflusst', function () {
    expect(TargetAudienceRole::Beeinflusser->description())
        ->toContain('beeinflusst');
});

test('nutzer description mentions nutzt', function () {
    expect(TargetAudienceRole::Nutzer->description())
        ->toContain('nutzt');
});
