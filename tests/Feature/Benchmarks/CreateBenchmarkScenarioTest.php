<?php

use App\Models\Belief;
use App\Models\Industry;
use App\Models\Product;
use App\Models\TargetAudience;
use App\Models\User;
use Livewire\Livewire;

beforeEach(function () {
    $this->user = User::factory()->create();
    $this->actingAs($this->user);
    $this->industry = Industry::factory()->create(['name' => 'Versicherung', 'user_id' => null]);
    $this->product = Product::factory()->forIndustry($this->industry)->create(['name' => 'Lebensversicherung', 'user_id' => null]);
    $this->generalBelief = Belief::factory()->general()->create(['text' => 'Verkäufer übertreiben']);
    $this->industryBelief = Belief::factory()->forIndustry($this->industry)->create(['text' => 'Versicherung zahlt nicht']);
    $this->productBelief = Belief::factory()->forProduct($this->product)->create(['text' => 'Rendite schlechter als Sparbuch']);
    $this->targetAudience = TargetAudience::factory()->create(['name' => 'Privatperson', 'user_id' => null]);
});

test('computed industries returns available industries', function () {
    $component = Livewire::test(\App\Livewire\Benchmarks\Create::class);
    expect($component->instance()->industries)->toHaveCount(1);
});

test('computed products returns products for selected industry', function () {
    $component = Livewire::test(\App\Livewire\Benchmarks\Create::class)
        ->set('industryId', $this->industry->id);
    expect($component->instance()->products)->toHaveCount(1);
});

test('computed products returns empty when no industry selected', function () {
    $component = Livewire::test(\App\Livewire\Benchmarks\Create::class);
    expect($component->instance()->products)->toHaveCount(0);
});

test('computed target audiences returns available target audiences', function () {
    $component = Livewire::test(\App\Livewire\Benchmarks\Create::class);
    expect($component->instance()->targetAudiences)->toHaveCount(1);
});

test('computed general beliefs returns general beliefs', function () {
    $component = Livewire::test(\App\Livewire\Benchmarks\Create::class);
    expect($component->instance()->generalBeliefs)->toHaveCount(1);
});

test('computed industry beliefs returns beliefs for selected industry', function () {
    $component = Livewire::test(\App\Livewire\Benchmarks\Create::class)
        ->set('industryId', $this->industry->id);
    expect($component->instance()->industryBeliefs)->toHaveCount(1);
});

test('computed product beliefs returns beliefs for selected product', function () {
    $component = Livewire::test(\App\Livewire\Benchmarks\Create::class)
        ->set('industryId', $this->industry->id)
        ->set('productId', $this->product->id);
    expect($component->instance()->productBeliefs)->toHaveCount(1);
});
