<?php

uses(Tests\TestCase::class);

it('has wirklichkeit spec config section', function () {
    expect(config('venditorix.wirklichkeit_spec'))->toBeArray();
    expect(config('venditorix.wirklichkeit_spec.version'))->toBe('1.0');
});

it('has a_staffelung synonym sets', function () {
    $sets = config('venditorix.wirklichkeit_spec.a_staffelung');
    expect($sets)->toHaveKeys(['hoch', 'mittel', 'niedrig']);
    expect($sets['hoch'])->toContain('vermutlich');
    expect($sets['mittel'])->toContain('wahrscheinlich');
    expect($sets['niedrig'])->toContain('vielleicht');
});

it('has d_variation tag sets', function () {
    $sets = config('venditorix.wirklichkeit_spec.d_variation');
    expect($sets)->toHaveKeys(['environment', 'experience', 'values']);
});

it('has hinge patterns', function () {
    $patterns = config('venditorix.wirklichkeit_spec.hinge_patterns');
    expect($patterns)->toContain('weil', 'denn', 'da', 'damit', 'sodass');
});

it('has no overlap between longing_clusters and akademik_blacklist', function () {
    $longings = config('venditorix.wirklichkeit_spec.longing_clusters');
    $blacklist = config('venditorix.wirklichkeit_spec.akademik_blacklist');

    $allLongingWords = collect($longings)->flatten()->map(fn ($w) => mb_strtolower($w))->all();
    $blacklistLower = array_map('mb_strtolower', $blacklist);

    $overlap = array_intersect($allLongingWords, $blacklistLower);

    expect($overlap)->toBeEmpty('Longing clusters must not contain akademik_blacklist words: '.implode(', ', $overlap));
});

it('has premium mode config', function () {
    expect(config('venditorix.wirklichkeit_spec.require_empathy_map_for_premium'))->toBeFalse();
    expect(config('venditorix.wirklichkeit_spec.hard_reject_on_spec_violation'))->toBeFalse();
});
