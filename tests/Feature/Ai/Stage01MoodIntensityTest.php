<?php

use App\Ai\Agents\Stage01WarmUpAgent;
use App\Enums\CustomerMood;
use App\Models\Script;

// Test 1: Der genervte IT-Leiter
it('builds strict prompt for genervter IT-Leiter at intensity 5', function () {
    $script = Script::factory()->create([
        'customer_mood' => CustomerMood::Genervt,
        'fuchs_intensity' => 5,
    ]);
    $script->load(['industry', 'product', 'targetAudience', 'beliefs']);
    $agent = new Stage01WarmUpAgent($script);

    $instructions = $agent->instructions();

    // Mood constraints
    expect($instructions)
        ->toContain('Maximale Satzlaenge: 8 Woerter')
        ->toContain('FEUERLOESCHER')
        ->toContain('Fuellwort-Toleranz: 0%');

    // Intensity constraints
    expect($instructions)
        ->toContain('Radikaler Fuchs')
        ->toContain('Level 5/5')
        ->toContain('Souveraenitaet');

    // Extended blacklist at level 5
    expect($instructions)
        ->toContain('ERWEITERTE BLACKLIST')
        ->toContain('Loesung')
        ->toContain('Erfolg')
        ->toContain('Zukunft');
});

// Test 2: Der ueberforderte Baecker
it('builds gentle prompt for ueberforderten Baecker at intensity 3', function () {
    $script = Script::factory()->create([
        'customer_mood' => CustomerMood::Ueberfordert,
        'fuchs_intensity' => 3,
    ]);
    $script->load(['industry', 'product', 'targetAudience', 'beliefs']);
    $agent = new Stage01WarmUpAgent($script);

    $instructions = $agent->instructions();

    // Mood constraints
    expect($instructions)
        ->toContain('Maximale Satzlaenge: 10 Woerter')
        ->toContain('BERGFUEHRER')
        ->toContain('Fokus-Teil: A')
        ->toContain('Ist-Aussagen');

    // Intensity at level 3 - no extended blacklist
    expect($instructions)
        ->toContain('Strategie-Fuchs')
        ->not->toContain('ERWEITERTE BLACKLIST');
});

// Test 3: Die skeptische CFO
it('builds evidence-heavy prompt for skeptische CFO at intensity 4', function () {
    $script = Script::factory()->create([
        'customer_mood' => CustomerMood::Skeptisch,
        'fuchs_intensity' => 4,
    ]);
    $script->load(['industry', 'product', 'targetAudience', 'beliefs']);
    $agent = new Stage01WarmUpAgent($script);

    $instructions = $agent->instructions();

    // Mood constraints
    expect($instructions)
        ->toContain('Maximale Satzlaenge: 12 Woerter')
        ->toContain('BEWEISFUEHRER')
        ->toContain('Fokus-Teil: C');

    // Intensity at level 4 - extended blacklist
    expect($instructions)
        ->toContain('Meister-Fuchs')
        ->toContain('ERWEITERTE BLACKLIST')
        ->toContain('Zusammenarbeit');
});

// Test 4: Dornen-Falle (Reject) -- tests FuchsVokabular + ThornMap integration
it('includes base forbidden terms in prompt regardless of intensity', function () {
    $script = Script::factory()->create(['fuchs_intensity' => 1]);
    $script->load(['industry', 'product', 'targetAudience', 'beliefs']);
    $agent = new Stage01WarmUpAgent($script);

    $instructions = $agent->instructions();

    // Base FuchsVokabular forbidden terms should always be present
    foreach (['optimieren', 'implementieren', 'Synergie', 'Expertise'] as $term) {
        expect($instructions)->toContain($term);
    }
});

// Test 5: Ebenen-Bruch -- tests EbenenResonanz integration
it('includes ebenen-kalibrierung with forbidden words per layer', function () {
    $script = Script::factory()->create();
    $script->load(['industry', 'product', 'targetAudience', 'beliefs']);
    $agent = new Stage01WarmUpAgent($script);

    $instructions = $agent->instructions();

    // Environment layer must forbid warm words
    expect($instructions)
        ->toContain('EBENEN-KALIBRIERUNG')
        ->toContain('Herzblut')      // forbidden on environment layer
        ->toContain('Verbundenheit')  // forbidden on environment layer
        ->toContain('KONTRAST-PFLICHT');
});
