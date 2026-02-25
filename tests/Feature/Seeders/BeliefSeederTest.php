<?php

use App\Enums\BeliefScope;
use App\Enums\PsychologicalLayer;
use App\Models\Belief;
use Database\Seeders\BeliefSeeder;
use Database\Seeders\IndustrySeeder;
use Database\Seeders\ProductSeeder;

beforeEach(function () {
    $this->seed([
        IndustrySeeder::class,
        ProductSeeder::class,
        BeliefSeeder::class,
    ]);
});

test('Automobil has 3 branchenübergreifende industry beliefs', function () {
    $beliefs = Belief::where('scope', BeliefScope::Industry)
        ->whereHas('industry', fn ($q) => $q->where('name', 'Automobil'))
        ->whereNull('user_id')
        ->get();

    expect($beliefs)->toHaveCount(3)
        ->and($beliefs->pluck('text')->toArray())->toEqualCanonicalizing([
            'Der Listenpreis ist nie der echte Preis — man muss immer verhandeln',
            'Autohändler empfehlen immer das Modell, das ihnen die meiste Marge bringt',
            'Nach dem Kauf ist der Service plötzlich nicht mehr so freundlich',
        ])
        ->and($beliefs->pluck('psychological_layer')->unique()->toArray())
        ->toBe([PsychologicalLayer::Experience]);
});

test('Neuwagen has 3 product-level beliefs', function () {
    $beliefs = Belief::where('scope', BeliefScope::Product)
        ->whereHas('product', fn ($q) => $q->where('name', 'Neuwagen'))
        ->whereNull('user_id')
        ->get();

    expect($beliefs)->toHaveCount(3)
        ->and($beliefs->pluck('text')->toArray())->toEqualCanonicalizing([
            'Der Wertverlust im ersten Jahr ist enorm — bis zu 30%',
            'Die Sonderausstattung zahlt man teuer, aber beim Wiederverkauf ist sie fast nichts wert',
            'Lieferzeiten werden optimistisch versprochen und dann mehrfach verschoben',
        ])
        ->and($beliefs->pluck('psychological_layer')->unique()->toArray())
        ->toBe([PsychologicalLayer::Values]);
});

test('BeliefSeeder is idempotent for Automobil beliefs', function () {
    // Already seeded in beforeEach, seed again
    $this->seed(BeliefSeeder::class);

    $industryCount = Belief::where('scope', BeliefScope::Industry)
        ->whereHas('industry', fn ($q) => $q->where('name', 'Automobil'))
        ->whereNull('user_id')
        ->count();

    $neuwagenCount = Belief::where('scope', BeliefScope::Product)
        ->whereHas('product', fn ($q) => $q->where('name', 'Neuwagen'))
        ->whereNull('user_id')
        ->count();

    expect($industryCount)->toBe(3)
        ->and($neuwagenCount)->toBe(3);
});
