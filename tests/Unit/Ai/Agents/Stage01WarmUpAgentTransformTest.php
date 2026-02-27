<?php

use App\Ai\Agents\Stage01WarmUpAgent;
use App\Models\Script;

uses(Tests\TestCase::class, Illuminate\Foundation\Testing\RefreshDatabase::class);

it('assigns example_index to each block group', function () {
    $script = Script::factory()->hasBeliefs(3)->create();
    $agent = new Stage01WarmUpAgent($script, 3);

    $response = [
        'reasoning' => 'Test reasoning',
        'wirklichkeiten' => [
            ['a' => 'Vermutlich', 'b' => 'test b1', 'c' => 'test c1', 'd' => 'oder?', 'belief_reference' => 'b1', 'psychological_layer' => 'environment', 'is_deduced' => false, 'dornen_vermieden' => []],
            ['a' => 'Wahrscheinlich', 'b' => 'test b2', 'c' => 'test c2', 'd' => 'nicht wahr?', 'belief_reference' => 'b2', 'psychological_layer' => 'experience', 'is_deduced' => false, 'dornen_vermieden' => []],
            ['a' => 'Vielleicht', 'b' => 'test b3', 'c' => 'test c3', 'd' => "stimmt's?", 'belief_reference' => 'b3', 'psychological_layer' => 'values', 'is_deduced' => false, 'dornen_vermieden' => []],
        ],
    ];

    $result = $agent->transformResponse($response);

    // All blocks in first wirklichkeit should have example_index 0
    expect($result['blocks'][0]['example_index'])->toBe(0);
    expect($result['blocks'][1]['example_index'])->toBe(0);
    expect($result['blocks'][2]['example_index'])->toBe(0);
    expect($result['blocks'][3]['example_index'])->toBe(0);

    // Second wirklichkeit = example_index 1
    expect($result['blocks'][4]['example_index'])->toBe(1);

    // Third wirklichkeit = example_index 2
    expect($result['blocks'][8]['example_index'])->toBe(2);
});
