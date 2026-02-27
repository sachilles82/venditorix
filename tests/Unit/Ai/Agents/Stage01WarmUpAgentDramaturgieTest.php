<?php

use App\Ai\Agents\Stage01WarmUpAgent;
use App\Models\Script;

uses(Tests\TestCase::class, Illuminate\Foundation\Testing\RefreshDatabase::class);

it('includes dramaturgie staffelung in instructions', function () {
    $script = Script::factory()
        ->hasBeliefs(3)
        ->create();

    $agent = new Stage01WarmUpAgent($script);
    $instructions = $agent->instructions();

    expect($instructions)->toContain('DRAMATURGIE-STAFFELUNG');
    expect($instructions)->toContain('SPANNUNGSBOGEN');
    expect($instructions)->toContain('Vermutlich');
    expect($instructions)->toContain('Wahrscheinlich');
    expect($instructions)->toContain('Vielleicht');
});
