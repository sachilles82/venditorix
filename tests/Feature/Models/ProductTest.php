<?php

use App\Models\Industry;
use App\Models\Product;
use App\Models\User;

test('product belongs to a user', function () {
    $user = User::factory()->create();
    $product = Product::factory()->forUser($user)->create();

    expect($product->user)->toBeInstanceOf(User::class)
        ->and($product->user->id)->toBe($user->id);
});

test('product belongs to an industry', function () {
    $industry = Industry::factory()->create();
    $product = Product::factory()->forIndustry($industry)->create();

    expect($product->industry)->toBeInstanceOf(Industry::class)
        ->and($product->industry->id)->toBe($industry->id);
});

test('global product has no user', function () {
    $product = Product::factory()->create(['user_id' => null]);

    expect($product->user)->toBeNull();
});

test('availableFor scope returns global and user-owned products', function () {
    $user = User::factory()->create();
    $otherUser = User::factory()->create();
    $industry = Industry::factory()->create();

    $global = Product::factory()->forIndustry($industry)->create(['name' => 'Global Product', 'user_id' => null]);
    $own = Product::factory()->forIndustry($industry)->forUser($user)->create(['name' => 'My Product']);
    $other = Product::factory()->forIndustry($industry)->forUser($otherUser)->create(['name' => 'Other Product']);

    $available = Product::availableFor($user)->pluck('name')->all();

    expect($available)
        ->toContain('Global Product')
        ->toContain('My Product')
        ->not->toContain('Other Product');
});

test('forIndustry scope filters by industry', function () {
    $industry1 = Industry::factory()->create();
    $industry2 = Industry::factory()->create();

    Product::factory()->forIndustry($industry1)->create(['name' => 'Product A']);
    Product::factory()->forIndustry($industry2)->create(['name' => 'Product B']);

    $products = Product::forIndustry($industry1->id)->pluck('name')->all();

    expect($products)
        ->toContain('Product A')
        ->not->toContain('Product B');
});

test('unique constraint prevents duplicate name per industry and user', function () {
    $user = User::factory()->create();
    $industry = Industry::factory()->create();

    Product::factory()->forIndustry($industry)->forUser($user)->create(['name' => 'Test']);
    Product::factory()->forIndustry($industry)->forUser($user)->create(['name' => 'Test']);
})->throws(\Illuminate\Database\UniqueConstraintViolationException::class);

test('same name allowed for different industries', function () {
    $user = User::factory()->create();
    $industry1 = Industry::factory()->create();
    $industry2 = Industry::factory()->create();

    Product::factory()->forIndustry($industry1)->forUser($user)->create(['name' => 'Test']);
    $product2 = Product::factory()->forIndustry($industry2)->forUser($user)->create(['name' => 'Test']);

    expect($product2)->toBeInstanceOf(Product::class);
});

test('same name allowed for global and user-owned in same industry', function () {
    $industry = Industry::factory()->create();

    Product::factory()->forIndustry($industry)->create(['name' => 'Test', 'user_id' => null]);
    $userProduct = Product::factory()->forIndustry($industry)->create([
        'name' => 'Test',
        'user_id' => User::factory()->create()->id,
    ]);

    expect($userProduct)->toBeInstanceOf(Product::class);
});
