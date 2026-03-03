<?php

use App\Ai\Prompts\WarmUpPromptComposer;
use App\Ai\Support\EmpathyKernel;
use App\Models\Script;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(Tests\TestCase::class, RefreshDatabase::class);

it('system prompt includes foundation and situation context', function () {
    $script = Script::factory()->create();
    $composer = new WarmUpPromptComposer($script);

    $prompt = $composer->systemPrompt();

    expect($prompt)->toContain('Verkaufs-Kybernetik');
    expect($prompt)->toContain('Verkaufssituation');
    expect($prompt)->toContain($script->industry->name);
});

it('user message contains count and formality', function () {
    $script = Script::factory()->create();
    $composer = new WarmUpPromptComposer($script);

    $message = $composer->userMessage();

    expect($message)->toContain('3');
    expect($message)->toContain($script->formality->label());
    expect($message)->toContain('JSON');
});

it('includes kundenpsychologie when kernel is present', function () {
    $script = Script::factory()->create();
    $kernel = new EmpathyKernel(
        fears: ['Kontrollverlust'],
        longings: ['Sicherheit'],
        doubts: ['Kann ich dem vertrauen?'],
        mirrorTokens: ['Überblick'],
        sceneAnchors: [],
        decisionCriteria: [],
        throughline: 'Von Unsicherheit zu Klarheit',
        sourceMeta: ['empathy_map_id' => 1, 'updated_at' => '2026-02-26', 'kernel_version' => '1.0'],
    );

    $composer = new WarmUpPromptComposer($script, $kernel);
    $prompt = $composer->systemPrompt();

    expect($prompt)->toContain('Kundenpsychologie');
    expect($prompt)->toContain('Kontrollverlust');
    expect($prompt)->toContain('Sicherheit');
});

it('excludes kundenpsychologie when kernel is null', function () {
    $script = Script::factory()->create();
    $composer = new WarmUpPromptComposer($script);

    $prompt = $composer->systemPrompt();

    expect($prompt)->not->toContain('Kundenpsychologie');
});

it('correction feedback only includes critical violations', function () {
    $script = Script::factory()->create();
    $composer = new WarmUpPromptComposer($script);

    $violations = [
        ['type' => 'pitch', 'severity' => 'critical', 'message' => 'Pitch detected', 'block_index' => 2],
        ['type' => 'scharnier', 'severity' => 'warning', 'message' => 'Missing hinge', 'block_index' => 0],
    ];

    $feedback = $composer->correctionFeedback($violations);

    expect($feedback)->toContain('Pitch detected');
    expect($feedback)->not->toContain('Missing hinge');
});

it('returns fallback examples when no library examples exist', function () {
    $script = Script::factory()->create();
    $composer = new WarmUpPromptComposer($script);

    $examples = $composer->referenceExamples();

    expect($examples)->not->toBeEmpty();
    expect($examples[0]['role'])->toBe('user');
    expect($examples[1]['role'])->toBe('assistant');
});
