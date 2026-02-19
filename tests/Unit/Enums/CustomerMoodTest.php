<?php

use App\Enums\CustomerMood;

test('customer mood has label for all cases', function () {
    foreach (CustomerMood::cases() as $case) {
        expect($case->label())->toBeString()->not->toBeEmpty();
    }
});

test('customer mood has description for all cases', function () {
    foreach (CustomerMood::cases() as $case) {
        expect($case->description())->toBeString()->not->toBeEmpty();
    }
});

test('customer mood has promptInstruction for all cases', function () {
    foreach (CustomerMood::cases() as $case) {
        expect($case->promptInstruction())->toBeString()->not->toBeEmpty();
    }
});

test('customer mood has exactly 7 cases', function () {
    expect(CustomerMood::cases())->toHaveCount(7);
});

test('skeptisch description mentions zweifelt', function () {
    expect(CustomerMood::Skeptisch->description())->toContain('zweifelt');
});

test('genervt prompt instruction mentions respektvoll', function () {
    expect(CustomerMood::Genervt->promptInstruction())->toContain('respektvoll');
});

test('unter zeitdruck prompt instruction mentions knapp', function () {
    expect(CustomerMood::UnterZeitdruck->promptInstruction())->toContain('knapp');
});
