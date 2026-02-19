<?php

use App\Enums\SpeechType;

test('speech type has categoryLabel for all cases', function () {
    foreach (SpeechType::cases() as $type) {
        expect($type->categoryLabel())->toBeString()->not->toBeEmpty();
    }
});

test('telefon category label contains Telefon', function () {
    expect(SpeechType::TermineNeukunden->categoryLabel())
        ->toContain('Telefon');
});

test('pos category label contains POS', function () {
    expect(SpeechType::VerkaufsleitfadenPos->categoryLabel())
        ->toContain('POS');
});

test('telefon category label mentions Ferngespraech', function () {
    expect(SpeechType::TermineNeukunden->categoryLabel())
        ->toContain('Ferngespraech');
});

test('pos category label mentions Persoenliches Gespraech', function () {
    expect(SpeechType::VerkaufsleitfadenPos->categoryLabel())
        ->toContain('Persoenliches Gespraech');
});
