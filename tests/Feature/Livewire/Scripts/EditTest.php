<?php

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
