<?php

use App\Enums\CustomerMood;
use App\Support\MoodConstraints;

it('returns MoodConstraints for every mood', function (CustomerMood $mood) {
    $constraints = $mood->hardConstraints();

    expect($constraints)->toBeInstanceOf(MoodConstraints::class)
        ->and($constraints->maxWordsPerSentence)->toBeGreaterThan(0)
        ->and($constraints->fillerWordAllowance)->toBeGreaterThanOrEqual(0.0)
        ->and($constraints->fillerWordAllowance)->toBeLessThanOrEqual(1.0)
        ->and($constraints->focusPart)->toBeIn(['A', 'B', 'C', 'D']);
})->with(CustomerMood::cases());

it('enforces strictest constraints for genervt', function () {
    $constraints = CustomerMood::Genervt->hardConstraints();

    expect($constraints->maxWordsPerSentence)->toBe(8)
        ->and($constraints->fillerWordAllowance)->toBe(0.0)
        ->and($constraints->focusPart)->toBe('C');
});

it('enforces most relaxed constraints for aufgeschlossen', function () {
    $constraints = CustomerMood::Aufgeschlossen->hardConstraints();

    expect($constraints->maxWordsPerSentence)->toBe(20)
        ->and($constraints->fillerWordAllowance)->toBe(0.7)
        ->and($constraints->focusPart)->toBe('B');
});

it('enforces sprinter constraints for unter zeitdruck', function () {
    $constraints = CustomerMood::UnterZeitdruck->hardConstraints();

    expect($constraints->maxWordsPerSentence)->toBe(7)
        ->and($constraints->fillerWordAllowance)->toBe(0.0)
        ->and($constraints->focusPart)->toBe('C');
});

it('has shorter max words for genervt than for aufgeschlossen', function () {
    $genervt = CustomerMood::Genervt->hardConstraints();
    $aufgeschlossen = CustomerMood::Aufgeschlossen->hardConstraints();

    expect($genervt->maxWordsPerSentence)->toBeLessThan($aufgeschlossen->maxWordsPerSentence);
});
