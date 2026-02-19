<?php

use App\Enums\BeliefScope;
use App\Models\Belief;
use App\Models\Industry;
use App\Models\Product;
use App\Models\User;

test('belief casts scope to enum', function () {
    $belief = Belief::factory()->create();

    expect($belief->scope)->toBeInstanceOf(BeliefScope::class);
});

test('belief belongs to industry', function () {
    $industry = Industry::factory()->create();
    $belief = Belief::factory()->forIndustry($industry)->create();

    expect($belief->industry->id)->toBe($industry->id);
});

test('belief belongs to product', function () {
    $industry = Industry::factory()->create();
    $product = Product::factory()->forIndustry($industry)->create();
    $belief = Belief::factory()->forProduct($product)->create();

    expect($belief->product->id)->toBe($product->id);
});

test('belief belongs to user', function () {
    $user = User::factory()->create();
    $belief = Belief::factory()->forUser($user)->create();

    expect($belief->user->id)->toBe($user->id);
});

test('general scope filters general beliefs', function () {
    Belief::factory()->general()->create(['text' => 'General one']);
    $industry = Industry::factory()->create();
    Belief::factory()->forIndustry($industry)->create(['text' => 'Industry one']);

    $generals = Belief::general()->get();

    expect($generals)->toHaveCount(1)
        ->and($generals->first()->text)->toBe('General one');
});

test('forIndustry scope filters by industry', function () {
    $industry1 = Industry::factory()->create();
    $industry2 = Industry::factory()->create();
    Belief::factory()->forIndustry($industry1)->create(['text' => 'Ind1']);
    Belief::factory()->forIndustry($industry2)->create(['text' => 'Ind2']);

    $beliefs = Belief::forIndustry($industry1->id)->get();

    expect($beliefs)->toHaveCount(1)
        ->and($beliefs->first()->text)->toBe('Ind1');
});

test('forProduct scope filters by product', function () {
    $industry = Industry::factory()->create();
    $product1 = Product::factory()->forIndustry($industry)->create();
    $product2 = Product::factory()->forIndustry($industry)->create();
    Belief::factory()->forProduct($product1)->create(['text' => 'Prod1']);
    Belief::factory()->forProduct($product2)->create(['text' => 'Prod2']);

    $beliefs = Belief::forProduct($product1->id)->get();

    expect($beliefs)->toHaveCount(1)
        ->and($beliefs->first()->text)->toBe('Prod1');
});

test('availableFor scope returns global and user beliefs', function () {
    $user = User::factory()->create();
    $other = User::factory()->create();

    Belief::factory()->create(['text' => 'Global', 'user_id' => null]);
    Belief::factory()->forUser($user)->create(['text' => 'Mine']);
    Belief::factory()->forUser($other)->create(['text' => 'Other']);

    $beliefs = Belief::availableFor($user)->get();

    expect($beliefs)->toHaveCount(2)
        ->and($beliefs->pluck('text')->all())->toContain('Global', 'Mine')
        ->and($beliefs->pluck('text')->all())->not->toContain('Other');
});
