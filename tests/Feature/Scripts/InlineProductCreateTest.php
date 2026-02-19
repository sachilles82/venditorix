<?php

use App\Models\Industry;
use App\Models\Product;
use App\Models\User;
use Livewire\Livewire;

beforeEach(function () {
    $this->user = User::factory()->create();
    $this->actingAs($this->user);
    $this->industry = Industry::factory()->create(['name' => 'Versicherung', 'user_id' => null]);
});

test('user can create a product inline', function () {
    Livewire::test(\App\Livewire\Scripts\Create::class)
        ->set('industryId', $this->industry->id)
        ->set('newProductName', 'Mein Produkt')
        ->call('createProduct')
        ->assertHasNoErrors();

    expect(Product::where('name', 'Mein Produkt')
        ->where('industry_id', $this->industry->id)
        ->where('user_id', $this->user->id)
        ->exists())->toBeTrue();
});

test('inline create sets productId to new product', function () {
    Livewire::test(\App\Livewire\Scripts\Create::class)
        ->set('industryId', $this->industry->id)
        ->set('newProductName', 'Neues Produkt')
        ->call('createProduct')
        ->assertSet('productId', Product::where('name', 'Neues Produkt')->first()->id)
        ->assertSet('newProductName', '')
        ->assertSet('newProductDescription', '');
});

test('inline create reuses existing user product', function () {
    $existing = Product::factory()
        ->forIndustry($this->industry)
        ->forUser($this->user)
        ->create(['name' => 'Lebensversicherung']);

    Livewire::test(\App\Livewire\Scripts\Create::class)
        ->set('industryId', $this->industry->id)
        ->set('newProductName', 'Lebensversicherung')
        ->call('createProduct')
        ->assertSet('productId', $existing->id);

    expect(Product::where('name', 'Lebensversicherung')
        ->where('user_id', $this->user->id)
        ->where('industry_id', $this->industry->id)
        ->count())->toBe(1);
});

test('inline create saves description', function () {
    Livewire::test(\App\Livewire\Scripts\Create::class)
        ->set('industryId', $this->industry->id)
        ->set('newProductName', 'Produkt mit Beschreibung')
        ->set('newProductDescription', 'Eine Beschreibung')
        ->call('createProduct')
        ->assertHasNoErrors();

    $product = Product::where('name', 'Produkt mit Beschreibung')->first();
    expect($product->description)->toBe('Eine Beschreibung');
});

test('products computed shows global and user-owned products for selected industry', function () {
    $global = Product::factory()->forIndustry($this->industry)->create(['name' => 'Global', 'user_id' => null]);
    $own = Product::factory()->forIndustry($this->industry)->forUser($this->user)->create(['name' => 'Eigenes']);
    $other = Product::factory()->forIndustry($this->industry)->forUser(User::factory()->create())->create(['name' => 'Anderes']);

    $otherIndustry = Industry::factory()->create();
    $wrongIndustry = Product::factory()->forIndustry($otherIndustry)->create(['name' => 'Falsche Branche']);

    $component = Livewire::test(\App\Livewire\Scripts\Create::class)
        ->set('industryId', $this->industry->id);

    $products = $component->instance()->products;
    $names = collect($products)->pluck('name')->all();

    expect($names)
        ->toContain('Global')
        ->toContain('Eigenes')
        ->not->toContain('Anderes')
        ->not->toContain('Falsche Branche');
});

test('products computed returns empty collection when no industry selected', function () {
    $component = Livewire::test(\App\Livewire\Scripts\Create::class);

    $products = $component->instance()->products;

    expect($products)->toBeEmpty();
});

test('changing industry resets productId', function () {
    $industry2 = Industry::factory()->create();
    $product = Product::factory()->forIndustry($this->industry)->create();

    Livewire::test(\App\Livewire\Scripts\Create::class)
        ->set('industryId', $this->industry->id)
        ->set('productId', $product->id)
        ->set('industryId', $industry2->id)
        ->assertSet('productId', null);
});

test('inline create validates name is required', function () {
    Livewire::test(\App\Livewire\Scripts\Create::class)
        ->set('industryId', $this->industry->id)
        ->set('newProductName', '')
        ->call('createProduct')
        ->assertHasErrors(['newProductName']);
});
