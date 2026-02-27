<?php

use App\Ai\Agents\Stage01WarmUpAgent;
use App\Models\Script;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(Tests\TestCase::class, RefreshDatabase::class);

it('maps used_scene_anchor to B-block meta in transformResponse', function () {
    $script = Script::factory()->create();
    $agent = new Stage01WarmUpAgent($script);

    $response = [
        'reasoning' => 'Test reasoning',
        'wirklichkeiten' => [
            [
                'a' => 'Vermutlich',
                'b' => 'sitzen Sie im Buero und schauen auf den Bildschirm',
                'c' => 'weil echte Klarheit zaehlt',
                'd' => 'oder?',
                'belief_reference' => 'Test belief',
                'psychological_layer' => 'environment',
                'is_deduced' => false,
                'dornen_vermieden' => ['test'],
                'used_scene_anchor' => [
                    'layer' => 'environment',
                    'ort' => 'Buero',
                    'handlung' => 'auf Bildschirm schauen',
                    'gegenstand' => 'Monitoring-Terminal',
                ],
            ],
        ],
    ];

    $result = $agent->transformResponse($response);

    $blocks = $result['blocks'];

    // A block should NOT have meta
    expect($blocks[0]['block_type'])->toBe('A')
        ->and($blocks[0])->not->toHaveKey('meta');

    // B block should have meta with used_scene_anchor
    expect($blocks[1]['block_type'])->toBe('B')
        ->and($blocks[1]['meta'])->toBeArray()
        ->and($blocks[1]['meta']['used_scene_anchor'])->toBe([
            'layer' => 'environment',
            'ort' => 'Buero',
            'handlung' => 'auf Bildschirm schauen',
            'gegenstand' => 'Monitoring-Terminal',
        ]);

    // C block should NOT have meta
    expect($blocks[2]['block_type'])->toBe('C')
        ->and($blocks[2])->not->toHaveKey('meta');

    // D block should NOT have meta
    expect($blocks[3]['block_type'])->toBe('D')
        ->and($blocks[3])->not->toHaveKey('meta');
});

it('handles missing used_scene_anchor gracefully', function () {
    $script = Script::factory()->create();
    $agent = new Stage01WarmUpAgent($script);

    $response = [
        'reasoning' => 'Test reasoning',
        'wirklichkeiten' => [
            [
                'a' => 'Vermutlich',
                'b' => 'sitzen Sie im Buero',
                'c' => 'weil Klarheit zaehlt',
                'd' => 'oder?',
                'belief_reference' => 'Test belief',
                'psychological_layer' => 'environment',
                'is_deduced' => false,
                'dornen_vermieden' => ['test'],
            ],
        ],
    ];

    $result = $agent->transformResponse($response);
    $blocks = $result['blocks'];

    // B block should NOT have meta when scene_anchor is missing
    expect($blocks[1]['block_type'])->toBe('B')
        ->and($blocks[1])->not->toHaveKey('meta');
});
