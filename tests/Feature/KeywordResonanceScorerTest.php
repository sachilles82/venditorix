<?php

use App\Ai\Support\EmpathyKernel;
use App\Models\Belief;
use App\Services\Scoring\KeywordResonanceScorer;

beforeEach(function () {
    $this->scorer = new KeywordResonanceScorer;
    $this->kernel = EmpathyKernel::fromArray([
        'fears' => ['Angst vor Fehlentscheidung', 'versteckte Kosten'],
        'longings' => ['Sicherheit', 'Transparenz'],
        'doubts' => ['Ist das wirklich noetig?'],
        'mirrorTokens' => ['Provision', 'aufgeschwatzt', 'Vertrauen'],
        'sceneAnchors' => ['environment' => [], 'experience' => [], 'values' => []],
        'decisionCriteria' => ['Preis-Leistung'],
        'throughline' => 'Test',
        'sourceMeta' => ['empathy_map_id' => 1, 'updated_at' => '2026-02-26', 'kernel_version' => '1.0'],
    ]);
});

test('belief with mirror token match scores higher than unrelated belief', function () {
    $relevant = Belief::factory()->create(['text' => 'Verkaeufern kann man nicht vertrauen, die wollen nur Provision']);
    $irrelevant = Belief::factory()->create(['text' => 'Das Wetter ist heute schoen']);

    $result = $this->scorer->scoreAndRank(collect([$relevant, $irrelevant]), $this->kernel);

    expect($result['primary']->id)->toBe($relevant->id);
    expect($result['scores'][$relevant->id])->toBeGreaterThan($result['scores'][$irrelevant->id]);
});

test('belief with no keyword overlap scores zero', function () {
    $belief = Belief::factory()->create(['text' => 'Blumen brauchen Wasser und Licht']);

    $result = $this->scorer->scoreAndRank(collect([$belief]), $this->kernel);

    expect($result['scores'][$belief->id])->toBe(0.0);
});

test('multiple beliefs are sorted by score with primary as top-1', function () {
    $high = Belief::factory()->create(['text' => 'Angst vor versteckten Kosten und fehlender Transparenz bei der Provision']);
    $medium = Belief::factory()->create(['text' => 'Sicherheit ist wichtig bei Entscheidungen']);
    $low = Belief::factory()->create(['text' => 'Katzen sind niedliche Haustiere']);

    $result = $this->scorer->scoreAndRank(collect([$low, $high, $medium]), $this->kernel);

    expect($result['primary']->id)->toBe($high->id);
    expect($result['scores'][$high->id])->toBeGreaterThan($result['scores'][$medium->id]);
    expect($result['scores'][$medium->id])->toBeGreaterThan($result['scores'][$low->id]);
});

test('top_k config limits supporting beliefs', function () {
    config(['venditorix.belief_resonance.top_k' => 2]);

    $b1 = Belief::factory()->create(['text' => 'Provision und Vertrauen']);
    $b2 = Belief::factory()->create(['text' => 'Sicherheit und Angst']);
    $b3 = Belief::factory()->create(['text' => 'Katzen und Hunde']);

    $result = $this->scorer->scoreAndRank(collect([$b1, $b2, $b3]), $this->kernel);

    // primary + supporting = top_k total
    expect(count($result['supporting']))->toBeLessThanOrEqual(1);
});

test('scoring is case insensitive', function () {
    $belief = Belief::factory()->create(['text' => 'ANGST VOR FEHLENTSCHEIDUNG']);

    $result = $this->scorer->scoreAndRank(collect([$belief]), $this->kernel);

    expect($result['scores'][$belief->id])->toBeGreaterThan(0.0);
});

test('german stopwords do not contribute to score', function () {
    $stopwordOnly = Belief::factory()->create(['text' => 'der die das und oder ist ein eine']);
    $withContent = Belief::factory()->create(['text' => 'Provision und Vertrauen']);

    $result = $this->scorer->scoreAndRank(collect([$stopwordOnly, $withContent]), $this->kernel);

    expect($result['scores'][$stopwordOnly->id])->toBe(0.0);
    expect($result['scores'][$withContent->id])->toBeGreaterThan(0.0);
});
