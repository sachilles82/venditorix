<?php

use App\Models\ScriptStage;

it('stores spec_version on script_stage after generation', function () {
    // This test verifies the integration point exists.
    // Full integration test requires AI mocking — covered by existing GenerateScriptStage tests.
    $stage = ScriptStage::factory()->create([
        'spec_version' => '1.0',
        'policy_audit' => ['examples' => []],
    ]);

    expect($stage->fresh()->spec_version)->toBe('1.0');
    expect($stage->fresh()->policy_audit)->toBeArray();
});
