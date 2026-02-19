<?php

use App\Enums\Formality;

test('formality has label for all cases', function () {
    foreach (Formality::cases() as $case) {
        expect($case->label())->toBeString()->not->toBeEmpty();
    }
});

test('formality has promptInstruction for all cases', function () {
    foreach (Formality::cases() as $case) {
        expect($case->promptInstruction())->toBeString()->not->toBeEmpty();
    }
});

test('sie label contains formell', function () {
    expect(Formality::Sie->label())->toContain('formell');
});

test('du label contains informell', function () {
    expect(Formality::Du->label())->toContain('informell');
});

test('sie prompt instruction enforces Sie-Form', function () {
    expect(Formality::Sie->promptInstruction())->toContain('Sie-Form');
});

test('du prompt instruction enforces Du-Form', function () {
    expect(Formality::Du->promptInstruction())->toContain('Du-Form');
});
