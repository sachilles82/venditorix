<?php

use App\Enums\Formality;
use App\Services\BenchmarkQualityChecker;
use App\Support\ThornViolation;

it('scores perfect output with 5 points', function () {
    $checker = new BenchmarkQualityChecker;

    $blocks = [
        ['block_type' => 'A', 'label' => 'Startsequenz', 'content' => 'Herr Müller, Sie kennen das sicher...'],
        ['block_type' => 'B', 'label' => 'Wahrnehmungsbrücke', 'content' => 'Und wenn Sie dann im Büro sitzen und auf die Uhr schauen...'],
        ['block_type' => 'C', 'label' => 'Volksglaubenssatz', 'content' => 'weil Viele Kunden sagen, Versicherungsvertreter wechseln ständig...'],
        ['block_type' => 'D', 'label' => 'Bestätigungstag', 'content' => 'Kennen Sie das auch so?'],
        ['block_type' => 'A', 'label' => 'Startsequenz', 'content' => 'Und gerade Sie als Geschäftsführer...'],
        ['block_type' => 'B', 'label' => 'Wahrnehmungsbrücke', 'content' => 'Wenn Sie sich dann die Abrechnung anschauen...'],
        ['block_type' => 'C', 'label' => 'Volksglaubenssatz', 'content' => 'denn im Schadensfall zählt nur Transparenz...'],
        ['block_type' => 'D', 'label' => 'Bestätigungstag', 'content' => 'Stimmt das auch für Sie?'],
        ['block_type' => 'A', 'label' => 'Startsequenz', 'content' => 'Und wenn Sie ehrlich sind...'],
        ['block_type' => 'B', 'label' => 'Wahrnehmungsbrücke', 'content' => 'Dann blättern Sie durch den Vertrag und suchen die Details...'],
        ['block_type' => 'C', 'label' => 'Volksglaubenssatz', 'content' => 'weil Das Kleingedruckte macht vielen Sorgen...'],
        ['block_type' => 'D', 'label' => 'Bestätigungstag', 'content' => 'Geht Ihnen das auch so?'],
    ];

    $beliefs = [
        'Versicherungsvertreter wechseln ständig, man hat nie einen festen Ansprechpartner',
        'Man zahlt jahrelang ein und im Schadensfall wird nicht gezahlt',
        'Das Kleingedruckte ist immer zu meinem Nachteil',
    ];

    $result = $checker->evaluate($blocks, Formality::Sie, $beliefs, 3);

    expect($result['score'])->toBe(7)
        ->and($result['has_valid_json'])->toBeTrue()
        ->and($result['has_abcd_structure'])->toBeTrue()
        ->and($result['formality_consistent'])->toBeTrue()
        ->and($result['belief_referenced'])->toBeTrue()
        ->and($result['block_count_correct'])->toBeTrue()
        ->and($result['has_causal_hinge'])->toBeTrue()
        ->and($result['has_no_berater_sprech'])->toBeTrue();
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

it('detects causal hinge when B or C contains weil/denn/da', function () {
    $checker = new BenchmarkQualityChecker;

    $blocks = [
        ['block_type' => 'A', 'label' => 'Startsequenz', 'content' => 'Vermutlich'],
        ['block_type' => 'B', 'label' => 'Wahrnehmungsbrücke', 'content' => 'sitzen Sie im Büro und starren auf die Rechnung'],
        ['block_type' => 'C', 'label' => 'Volksglaubenssatz', 'content' => 'weil echte Planungssicherheit nur dort entsteht, wo Transparenz herrscht'],
        ['block_type' => 'D', 'label' => 'Bestätigungstag', 'content' => 'oder?'],
    ];

    $result = $checker->evaluate($blocks, Formality::Sie, ['Belief'], 1);

    expect($result['has_causal_hinge'])->toBeTrue();
});

it('fails causal hinge check when no weil/denn/da present', function () {
    $checker = new BenchmarkQualityChecker;

    $blocks = [
        ['block_type' => 'A', 'label' => 'Startsequenz', 'content' => 'Vermutlich'],
        ['block_type' => 'B', 'label' => 'Wahrnehmungsbrücke', 'content' => 'haben Sie auch schon bemerkt'],
        ['block_type' => 'C', 'label' => 'Volksglaubenssatz', 'content' => 'dass Qualität sich langfristig auszahlt'],
        ['block_type' => 'D', 'label' => 'Bestätigungstag', 'content' => 'oder?'],
    ];

    $result = $checker->evaluate($blocks, Formality::Sie, ['Belief'], 1);

    expect($result['has_causal_hinge'])->toBeFalse();
});

it('passes causal hinge when 2 of 3 wirklichkeiten have hinges', function () {
    $checker = new BenchmarkQualityChecker;

    $blocks = [
        ['block_type' => 'A', 'label' => 'Startsequenz', 'content' => 'Vermutlich'],
        ['block_type' => 'B', 'label' => 'Wahrnehmungsbrücke', 'content' => 'sitzen Sie im Büro'],
        ['block_type' => 'C', 'label' => 'Volksglaubenssatz', 'content' => 'weil Transparenz wichtig ist'],
        ['block_type' => 'D', 'label' => 'Bestätigungstag', 'content' => 'oder?'],
        ['block_type' => 'A', 'label' => 'Startsequenz', 'content' => 'Eventuell'],
        ['block_type' => 'B', 'label' => 'Wahrnehmungsbrücke', 'content' => 'stehen Sie beim Kunden'],
        ['block_type' => 'C', 'label' => 'Volksglaubenssatz', 'content' => 'denn echte Partnerschaft braucht Vertrauen'],
        ['block_type' => 'D', 'label' => 'Bestätigungstag', 'content' => 'nicht wahr?'],
        ['block_type' => 'A', 'label' => 'Startsequenz', 'content' => 'Wahrscheinlich'],
        ['block_type' => 'B', 'label' => 'Wahrnehmungsbrücke', 'content' => 'schauen Sie auf den Vertrag'],
        ['block_type' => 'C', 'label' => 'Volksglaubenssatz', 'content' => 'dass man die besten Entscheidungen trifft'],
        ['block_type' => 'D', 'label' => 'Bestätigungstag', 'content' => 'stimmt es?'],
    ];

    $result = $checker->evaluate($blocks, Formality::Sie, ['Belief'], 3);

    expect($result['has_causal_hinge'])->toBeTrue();
});

it('detects forbidden Berater-Sprech terms in blocks', function () {
    $checker = new BenchmarkQualityChecker;

    $blocks = [
        ['block_type' => 'A', 'label' => 'Startsequenz', 'content' => 'Vermutlich'],
        ['block_type' => 'B', 'label' => 'Wahrnehmungsbrücke', 'content' => 'wollen Sie Ihre Prozesse optimieren'],
        ['block_type' => 'C', 'label' => 'Volksglaubenssatz', 'content' => 'weil Synergie der Schlüssel zum Erfolg ist'],
        ['block_type' => 'D', 'label' => 'Bestätigungstag', 'content' => 'oder?'],
    ];

    $result = $checker->evaluate($blocks, Formality::Sie, ['Belief'], 1);

    expect($result['has_no_berater_sprech'])->toBeFalse();
});

it('passes Berater-Sprech check when text uses Fuchs-Sprache', function () {
    $checker = new BenchmarkQualityChecker;

    $blocks = [
        ['block_type' => 'A', 'label' => 'Startsequenz', 'content' => 'Vermutlich'],
        ['block_type' => 'B', 'label' => 'Wahrnehmungsbrücke', 'content' => 'sitzen Sie im Buero und schauen auf die Zahlen'],
        ['block_type' => 'C', 'label' => 'Volksglaubenssatz', 'content' => 'weil echte Klarheit dort entsteht, wo alle Fakten auf dem Tisch liegen'],
        ['block_type' => 'D', 'label' => 'Bestätigungstag', 'content' => 'oder?'],
    ];

    $result = $checker->evaluate($blocks, Formality::Sie, ['Belief'], 1);

    expect($result['has_no_berater_sprech'])->toBeTrue();
});

it('fails causal hinge when only 1 of 3 wirklichkeiten has hinge', function () {
    $checker = new BenchmarkQualityChecker;

    $blocks = [
        ['block_type' => 'A', 'label' => 'Startsequenz', 'content' => 'Vermutlich'],
        ['block_type' => 'B', 'label' => 'Wahrnehmungsbrücke', 'content' => 'sitzen Sie im Büro'],
        ['block_type' => 'C', 'label' => 'Volksglaubenssatz', 'content' => 'weil Transparenz wichtig ist'],
        ['block_type' => 'D', 'label' => 'Bestätigungstag', 'content' => 'oder?'],
        ['block_type' => 'A', 'label' => 'Startsequenz', 'content' => 'Eventuell'],
        ['block_type' => 'B', 'label' => 'Wahrnehmungsbrücke', 'content' => 'stehen Sie beim Kunden'],
        ['block_type' => 'C', 'label' => 'Volksglaubenssatz', 'content' => 'dass Partnerschaft Vertrauen braucht'],
        ['block_type' => 'D', 'label' => 'Bestätigungstag', 'content' => 'nicht wahr?'],
        ['block_type' => 'A', 'label' => 'Startsequenz', 'content' => 'Wahrscheinlich'],
        ['block_type' => 'B', 'label' => 'Wahrnehmungsbrücke', 'content' => 'schauen Sie auf den Vertrag'],
        ['block_type' => 'C', 'label' => 'Volksglaubenssatz', 'content' => 'dass man die besten Entscheidungen trifft'],
        ['block_type' => 'D', 'label' => 'Bestätigungstag', 'content' => 'stimmt es?'],
    ];

    $result = $checker->evaluate($blocks, Formality::Sie, ['Belief'], 3);

    expect($result['has_causal_hinge'])->toBeFalse();
});

it('enforces hard cap when C-block contains thorn from belief cluster', function () {
    $checker = new BenchmarkQualityChecker;

    $blocks = [
        ['block_type' => 'A', 'content' => 'Vermutlich'],
        ['block_type' => 'B', 'content' => 'sitzen Sie im Buero und starren auf die Rechnung'],
        ['block_type' => 'C', 'content' => 'dass der Preis eines Produktes seine Qualitaet widerspiegelt'],
        ['block_type' => 'D', 'content' => 'oder?'],
    ];

    $beliefs = ['Das ist mir viel zu teuer.'];

    $aiEvaluation = [
        'evaluations' => [['overall' => 4.5, 'scores' => []]],
        'recommends_certification' => true,
    ];

    $result = $checker->enforceHardCaps($blocks, $beliefs, $aiEvaluation);

    expect($result['hard_cap_applied'])->toBeTrue()
        ->and($result['hard_cap_max_score'])->toBe(1.5)
        ->and($result['evaluation']['evaluations'][0]['overall'])->toBe(1.5)
        ->and($result['evaluation']['recommends_certification'])->toBeFalse()
        ->and($result['thorn_violations'])->toHaveCount(1)
        ->and($result['thorn_violations'][0])->toBeInstanceOf(ThornViolation::class)
        ->and($result['thorn_violations'][0]->clusterName)->toBe('GELD');
});

it('enforces hard cap for Berater-Sprech at 2.0', function () {
    $checker = new BenchmarkQualityChecker;

    $blocks = [
        ['block_type' => 'A', 'content' => 'Vermutlich'],
        ['block_type' => 'B', 'content' => 'wollen Sie Ihre Prozesse optimieren'],
        ['block_type' => 'C', 'content' => 'weil Synergie der Schluessel ist'],
        ['block_type' => 'D', 'content' => 'oder?'],
    ];

    $beliefs = ['Ich bin zufrieden.'];

    $aiEvaluation = [
        'evaluations' => [['overall' => 4.0, 'scores' => []]],
        'recommends_certification' => true,
    ];

    $result = $checker->enforceHardCaps($blocks, $beliefs, $aiEvaluation);

    expect($result['hard_cap_applied'])->toBeTrue()
        ->and($result['hard_cap_max_score'])->toBe(2.0)
        ->and($result['evaluation']['evaluations'][0]['overall'])->toBe(2.0)
        ->and($result['evaluation']['recommends_certification'])->toBeFalse();
});

it('enforces hard cap for Ebenen-Bruch at 1.5', function () {
    $checker = new BenchmarkQualityChecker;

    $blocks = [
        ['block_type' => 'A', 'content' => 'Vermutlich', 'psychological_layer' => 'environment'],
        ['block_type' => 'B', 'content' => 'sehen Sie mit Herzblut auf Ihr Geschaeft', 'psychological_layer' => 'environment'],
        ['block_type' => 'C', 'content' => 'weil echte Verbundenheit zaehlt', 'psychological_layer' => 'environment'],
        ['block_type' => 'D', 'content' => 'oder?', 'psychological_layer' => 'environment'],
    ];

    $beliefs = ['Ich bin zufrieden.'];

    $aiEvaluation = [
        'evaluations' => [['overall' => 4.2, 'scores' => []]],
        'recommends_certification' => true,
    ];

    $result = $checker->enforceHardCaps($blocks, $beliefs, $aiEvaluation);

    expect($result['hard_cap_applied'])->toBeTrue()
        ->and($result['hard_cap_max_score'])->toBe(1.5);
});

it('returns unchanged evaluation when no violations found', function () {
    $checker = new BenchmarkQualityChecker;

    $blocks = [
        ['block_type' => 'A', 'content' => 'Vermutlich'],
        ['block_type' => 'B', 'content' => 'sitzen Sie im Buero und schauen auf die Zahlen'],
        ['block_type' => 'C', 'content' => 'weil Substanz langfristige Ruhe schenkt'],
        ['block_type' => 'D', 'content' => 'oder?'],
    ];

    $beliefs = ['Das ist mir viel zu teuer.'];

    $aiEvaluation = [
        'evaluations' => [['overall' => 4.5, 'scores' => []]],
        'recommends_certification' => true,
    ];

    $result = $checker->enforceHardCaps($blocks, $beliefs, $aiEvaluation);

    expect($result['hard_cap_applied'])->toBeFalse()
        ->and($result['evaluation']['evaluations'][0]['overall'])->toBe(4.5)
        ->and($result['evaluation']['recommends_certification'])->toBeTrue()
        ->and($result['thorn_violations'])->toBeEmpty();
});

it('applies lowest cap when multiple violations exist', function () {
    $checker = new BenchmarkQualityChecker;

    $blocks = [
        ['block_type' => 'A', 'content' => 'Vermutlich'],
        ['block_type' => 'B', 'content' => 'wollen Sie Ihre Prozesse optimieren'],
        ['block_type' => 'C', 'content' => 'weil der Preis die Qualitaet bestimmt'],
        ['block_type' => 'D', 'content' => 'oder?'],
    ];

    $beliefs = ['Das ist mir viel zu teuer.'];

    $aiEvaluation = [
        'evaluations' => [['overall' => 4.8, 'scores' => []]],
        'recommends_certification' => true,
    ];

    $result = $checker->enforceHardCaps($blocks, $beliefs, $aiEvaluation);

    expect($result['hard_cap_applied'])->toBeTrue()
        ->and($result['hard_cap_max_score'])->toBe(1.5);
});

it('does not raise score when AI already scored below cap', function () {
    $checker = new BenchmarkQualityChecker;

    $blocks = [
        ['block_type' => 'A', 'content' => 'Vermutlich'],
        ['block_type' => 'B', 'content' => 'sitzen Sie im Buero'],
        ['block_type' => 'C', 'content' => 'dass der Preis fair sein muss'],
        ['block_type' => 'D', 'content' => 'oder?'],
    ];

    $beliefs = ['Das ist mir viel zu teuer.'];

    $aiEvaluation = [
        'evaluations' => [['overall' => 1.2, 'scores' => []]],
        'recommends_certification' => false,
    ];

    $result = $checker->enforceHardCaps($blocks, $beliefs, $aiEvaluation);

    expect($result['hard_cap_applied'])->toBeTrue()
        ->and($result['evaluation']['evaluations'][0]['overall'])->toBe(1.2);
});
