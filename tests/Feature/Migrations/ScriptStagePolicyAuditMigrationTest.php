<?php

use App\Models\ScriptStage;
use Illuminate\Support\Facades\Schema;

it('has policy_audit column on script_stages', function () {
    expect(Schema::hasColumn('script_stages', 'policy_audit'))->toBeTrue();
});

it('has spec_version column on script_stages', function () {
    expect(Schema::hasColumn('script_stages', 'spec_version'))->toBeTrue();
});

it('has selection_meta column on script_stages', function () {
    expect(Schema::hasColumn('script_stages', 'selection_meta'))->toBeTrue();
});

it('has error_message column on script_stages', function () {
    expect(Schema::hasColumn('script_stages', 'error_message'))->toBeTrue();
});

it('can store policy audit with checks, examples, and meta structure', function () {
    $stage = ScriptStage::factory()->create([
        'policy_audit' => [
            'checks' => [
                'a_staffelung' => ['passed' => true, 'violations' => [], 'repairs' => []],
                'd_variation' => ['passed' => false, 'violations' => ['Alle D-Teile identisch'], 'repairs' => ['Variiere D-Tags']],
            ],
            'examples' => [
                0 => ['passed' => true, 'violations' => [], 'repairs' => []],
                1 => ['passed' => false, 'violations' => ['missing_mirror_token'], 'repairs' => ['Verwende: skeptisch']],
                2 => ['passed' => true, 'violations' => [], 'repairs' => []],
            ],
            'meta' => [
                'spec_version' => '1.0',
                'hard_mode' => false,
                'generated_at' => now()->toIso8601String(),
            ],
        ],
        'spec_version' => '1.0',
    ]);

    expect($stage->fresh()->policy_audit['checks']['d_variation']['passed'])->toBeFalse();
    expect($stage->fresh()->policy_audit['examples'][1]['violations'])->toContain('missing_mirror_token');
    expect($stage->fresh()->policy_audit['meta']['spec_version'])->toBe('1.0');
    expect($stage->fresh()->spec_version)->toBe('1.0');
});
