<?php

use App\Enums\Formality;
use App\Services\BenchmarkQualityChecker;

it('scores perfect output with 5 points', function () {
    $checker = new BenchmarkQualityChecker;

    $blocks = [
        ['block_type' => 'A', 'label' => 'Startsequenz', 'content' => 'Herr Müller, Sie kennen das sicher...'],
        ['block_type' => 'B', 'label' => 'Wahrnehmungsbrücke', 'content' => 'Und wenn Sie dann merken...'],
        ['block_type' => 'C', 'label' => 'Volksglaubenssatz', 'content' => 'Viele Kunden sagen, Versicherungsvertreter wechseln ständig...'],
        ['block_type' => 'D', 'label' => 'Bestätigungstag', 'content' => 'Kennen Sie das auch so?'],
        ['block_type' => 'A', 'label' => 'Startsequenz', 'content' => 'Und gerade Sie als Geschäftsführer...'],
        ['block_type' => 'B', 'label' => 'Wahrnehmungsbrücke', 'content' => 'Wenn Sie sich dann überlegen...'],
        ['block_type' => 'C', 'label' => 'Volksglaubenssatz', 'content' => 'Oft hört man, im Schadensfall wird nicht gezahlt...'],
        ['block_type' => 'D', 'label' => 'Bestätigungstag', 'content' => 'Stimmt das auch für Sie?'],
        ['block_type' => 'A', 'label' => 'Startsequenz', 'content' => 'Und wenn Sie ehrlich sind...'],
        ['block_type' => 'B', 'label' => 'Wahrnehmungsbrücke', 'content' => 'Dann wissen Sie bestimmt...'],
        ['block_type' => 'C', 'label' => 'Volksglaubenssatz', 'content' => 'Das Kleingedruckte macht vielen Sorgen...'],
        ['block_type' => 'D', 'label' => 'Bestätigungstag', 'content' => 'Geht Ihnen das auch so?'],
    ];

    $beliefs = [
        'Versicherungsvertreter wechseln ständig, man hat nie einen festen Ansprechpartner',
        'Man zahlt jahrelang ein und im Schadensfall wird nicht gezahlt',
        'Das Kleingedruckte ist immer zu meinem Nachteil',
    ];

    $result = $checker->evaluate($blocks, Formality::Sie, $beliefs, 3);

    expect($result['score'])->toBe(5)
        ->and($result['has_valid_json'])->toBeTrue()
        ->and($result['has_abcd_structure'])->toBeTrue()
        ->and($result['formality_consistent'])->toBeTrue()
        ->and($result['belief_referenced'])->toBeTrue()
        ->and($result['block_count_correct'])->toBeTrue();
});

it('detects missing block types', function () {
    $checker = new BenchmarkQualityChecker;

    $blocks = [
        ['block_type' => 'A', 'label' => 'Startsequenz', 'content' => 'Test A'],
        ['block_type' => 'B', 'label' => 'Brücke', 'content' => 'Test B'],
        // Missing C and D
    ];

    $result = $checker->evaluate($blocks, Formality::Sie, ['Some belief'], 3);

    expect($result['has_abcd_structure'])->toBeFalse();
});

it('detects formality inconsistency for Sie', function () {
    $checker = new BenchmarkQualityChecker;

    $blocks = [
        ['block_type' => 'A', 'label' => 'Startsequenz', 'content' => 'Du kennst das sicher...'],
        ['block_type' => 'B', 'label' => 'Brücke', 'content' => 'Und wenn du dann merkst...'],
        ['block_type' => 'C', 'label' => 'Volksglaubenssatz', 'content' => 'Viele sagen dein Problem...'],
        ['block_type' => 'D', 'label' => 'Tag', 'content' => 'Kennst du das?'],
    ];

    $result = $checker->evaluate($blocks, Formality::Sie, ['belief'], 1);

    expect($result['formality_consistent'])->toBeFalse();
});

it('detects missing belief reference in C blocks', function () {
    $checker = new BenchmarkQualityChecker;

    $blocks = [
        ['block_type' => 'A', 'label' => 'Startsequenz', 'content' => 'Herr Müller, Sie kennen das...'],
        ['block_type' => 'B', 'label' => 'Brücke', 'content' => 'Und wenn Sie dann...'],
        ['block_type' => 'C', 'label' => 'Volksglaubenssatz', 'content' => 'Das Wetter ist heute schön.'],
        ['block_type' => 'D', 'label' => 'Tag', 'content' => 'Kennen Sie das?'],
    ];

    $beliefs = ['Versicherungsvertreter wechseln ständig und man hat nie einen Ansprechpartner'];

    $result = $checker->evaluate($blocks, Formality::Sie, $beliefs, 1);

    expect($result['belief_referenced'])->toBeFalse();
});

it('detects wrong block count', function () {
    $checker = new BenchmarkQualityChecker;

    $blocks = [
        ['block_type' => 'A', 'label' => 'Startsequenz', 'content' => 'Test'],
        ['block_type' => 'B', 'label' => 'Brücke', 'content' => 'Test'],
        ['block_type' => 'C', 'label' => 'Volksglaubenssatz', 'content' => 'Belief text here'],
        ['block_type' => 'D', 'label' => 'Tag', 'content' => 'Test'],
    ];

    // Expected 3 examples (12 blocks), got 1 example (4 blocks)
    $result = $checker->evaluate($blocks, Formality::Sie, ['Belief'], 3);

    expect($result['block_count_correct'])->toBeFalse();
});

it('passes belief check when belief_reference matches even if content does not overlap', function () {
    $checker = new BenchmarkQualityChecker;

    $blocks = [
        ['block_type' => 'A', 'label' => 'Startsequenz', 'content' => 'Vermutlich'],
        ['block_type' => 'B', 'label' => 'Wahrnehmungsbrücke', 'content' => 'kennen Sie das Gefühl, wenn man'],
        ['block_type' => 'C', 'label' => 'Volksglaubenssatz', 'content' => 'das Beste für sein Geld bekommen möchte', 'belief_reference' => 'Qualität stimmt oft nicht mit dem Preis überein'],
        ['block_type' => 'D', 'label' => 'Bestätigungstag', 'content' => 'oder?'],
    ];

    $beliefs = ['Qualität stimmt oft nicht mit dem Preis überein'];

    $result = $checker->evaluate($blocks, Formality::Sie, $beliefs, 1);

    expect($result['belief_referenced'])->toBeTrue();
});

it('fails belief check when belief_reference does not match any belief', function () {
    $checker = new BenchmarkQualityChecker;

    $blocks = [
        ['block_type' => 'A', 'label' => 'Startsequenz', 'content' => 'Vermutlich'],
        ['block_type' => 'B', 'label' => 'Wahrnehmungsbrücke', 'content' => 'kennen Sie das Gefühl'],
        ['block_type' => 'C', 'label' => 'Volksglaubenssatz', 'content' => 'unrelated content here without overlap', 'belief_reference' => 'völlig anderes Thema ohne Bezug'],
        ['block_type' => 'D', 'label' => 'Bestätigungstag', 'content' => 'oder?'],
    ];

    $beliefs = ['Qualität stimmt oft nicht mit dem Preis überein'];

    $result = $checker->evaluate($blocks, Formality::Sie, $beliefs, 1);

    expect($result['belief_referenced'])->toBeFalse();
});
