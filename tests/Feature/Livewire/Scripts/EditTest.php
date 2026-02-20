<?php

use App\Enums\CustomerMood;
use App\Enums\Formality;
use App\Livewire\Scripts\Edit;
use App\Models\Belief;
use App\Models\Industry;
use App\Models\Product;
use App\Models\Script;
use App\Models\TargetAudience;
use App\Models\User;
use Livewire\Livewire;

beforeEach(function () {
    $this->user = User::factory()->create();
    $this->actingAs($this->user);
    $this->industry = Industry::factory()->create(['user_id' => null]);
    $this->product = Product::factory()->forIndustry($this->industry)->create();
    $this->targetAudience = TargetAudience::factory()->create(['user_id' => $this->user->id]);
    $this->belief = Belief::factory()->general()->create();
    $this->script = Script::factory()->create([
        'user_id' => $this->user->id,
        'name' => 'Original Script',
        'industry_id' => $this->industry->id,
        'product_id' => $this->product->id,
        'target_audience_id' => $this->targetAudience->id,
        'formality' => 'du',
        'customer_mood' => 'genervt',
    ]);
    $this->script->beliefs()->sync([$this->belief->id]);
});

test('cannot edit another users script', function () {
    $otherUser = User::factory()->create();
    $otherScript = Script::factory()->create(['user_id' => $otherUser->id]);

    Livewire::test(Edit::class, ['script' => $otherScript])
        ->assertForbidden();
});

test('mount pre-fills properties from script', function () {
    Livewire::test(Edit::class, ['script' => $this->script])
        ->assertSet('name', 'Original Script')
        ->assertSet('industryId', $this->industry->id)
        ->assertSet('productId', $this->product->id)
        ->assertSet('targetAudienceId', $this->targetAudience->id)
        ->assertSet('formality', 'du')
        ->assertSet('customerMood', 'genervt')
        ->assertSet('selectedBeliefIds', [$this->belief->id]);
});

test('update persists changes to script', function () {
    $newIndustry = Industry::factory()->create(['user_id' => null]);
    $newProduct = Product::factory()->forIndustry($newIndustry)->create();
    $newTargetAudience = TargetAudience::factory()->create(['user_id' => $this->user->id]);
    $newBelief = Belief::factory()->general()->create();

    Livewire::test(Edit::class, ['script' => $this->script])
        ->set('name', 'Updated Script')
        ->set('industryId', $newIndustry->id)
        ->set('productId', $newProduct->id)
        ->set('targetAudienceId', $newTargetAudience->id)
        ->set('formality', 'sie')
        ->set('customerMood', 'neugierig')
        ->set('selectedBeliefIds', [$newBelief->id])
        ->call('update');

    $this->script->refresh();
    expect($this->script->name)->toBe('Updated Script')
        ->and($this->script->industry_id)->toBe($newIndustry->id)
        ->and($this->script->product_id)->toBe($newProduct->id)
        ->and($this->script->target_audience_id)->toBe($newTargetAudience->id)
        ->and($this->script->formality)->toBe(Formality::Sie)
        ->and($this->script->customer_mood)->toBe(CustomerMood::Neugierig)
        ->and($this->script->beliefs->pluck('id')->all())->toBe([$newBelief->id]);
});

test('update validates required fields', function () {
    Livewire::test(Edit::class, ['script' => $this->script])
        ->set('name', '')
        ->call('update')
        ->assertHasErrors(['name']);
});

test('update validates formality enum', function () {
    Livewire::test(Edit::class, ['script' => $this->script])
        ->set('formality', 'invalid')
        ->call('update')
        ->assertHasErrors(['formality']);
});

test('update validates customer mood enum', function () {
    Livewire::test(Edit::class, ['script' => $this->script])
        ->set('customerMood', 'invalid')
        ->call('update')
        ->assertHasErrors(['customerMood']);
});

test('speech type remains unchanged after update', function () {
    $originalSpeechType = $this->script->speech_type;

    Livewire::test(Edit::class, ['script' => $this->script])
        ->set('name', 'Updated Name')
        ->call('update');

    $this->script->refresh();
    expect($this->script->speech_type)->toBe($originalSpeechType);
});
