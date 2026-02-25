<?php

use App\Enums\CustomerNeed;

test('customer need has five cases', function () {
    expect(CustomerNeed::cases())->toHaveCount(5);
});

test('customer need cases have correct values', function () {
    expect(CustomerNeed::Profit->value)->toBe('profit')
        ->and(CustomerNeed::Sicherheit->value)->toBe('sicherheit')
        ->and(CustomerNeed::Komfort->value)->toBe('komfort')
        ->and(CustomerNeed::Ansehen->value)->toBe('ansehen')
        ->and(CustomerNeed::Freude->value)->toBe('freude');
});

test('customer need has label method', function () {
    expect(CustomerNeed::Profit->label())->toBe('Profit')
        ->and(CustomerNeed::Sicherheit->label())->toBe('Sicherheit')
        ->and(CustomerNeed::Komfort->label())->toBe('Komfort')
        ->and(CustomerNeed::Ansehen->label())->toBe('Ansehen')
        ->and(CustomerNeed::Freude->label())->toBe('Freude');
});

test('customer need has prompt hint method', function () {
    expect(CustomerNeed::Profit->promptHint())->toBeString()->not->toBeEmpty()
        ->and(CustomerNeed::Sicherheit->promptHint())->toBeString()->not->toBeEmpty()
        ->and(CustomerNeed::Komfort->promptHint())->toBeString()->not->toBeEmpty()
        ->and(CustomerNeed::Ansehen->promptHint())->toBeString()->not->toBeEmpty()
        ->and(CustomerNeed::Freude->promptHint())->toBeString()->not->toBeEmpty();
});

test('customer need has description method', function () {
    expect(CustomerNeed::Profit->description())->toBeString()->not->toBeEmpty()
        ->and(CustomerNeed::Sicherheit->description())->toBeString()->not->toBeEmpty();
});
