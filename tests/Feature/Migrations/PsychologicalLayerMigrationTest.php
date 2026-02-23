<?php

use App\Enums\PsychologicalLayer;
use App\Models\Belief;
use App\Models\Industry;
use App\Models\Product;

it('maps general beliefs to environment layer', function () {
    $belief = Belief::factory()->general()->create();

    expect($belief->fresh()->psychological_layer)->toBe(PsychologicalLayer::Environment);
});

it('maps industry beliefs to experience layer', function () {
    $belief = Belief::factory()->forIndustry(
        Industry::factory()->create()
    )->create();

    expect($belief->fresh()->psychological_layer)->toBe(PsychologicalLayer::Experience);
});

it('maps product beliefs to values layer', function () {
    $product = Product::factory()->create();
    $belief = Belief::factory()->forProduct($product)->create();

    expect($belief->fresh()->psychological_layer)->toBe(PsychologicalLayer::Values);
});

it('stores positive reframe logic', function () {
    $belief = Belief::factory()->create([
        'positive_reframe_logic' => 'Mein Verdienst ist die direkte Folge Ihres Nutzens.',
    ]);

    expect($belief->fresh()->positive_reframe_logic)->toBe('Mein Verdienst ist die direkte Folge Ihres Nutzens.');
});
