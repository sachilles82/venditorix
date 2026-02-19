<?php

use App\Enums\CustomerMood;
use App\Enums\Formality;
use App\Jobs\GenerateScriptStage;
use App\Models\Belief;
use App\Models\Industry;
use App\Models\Product;
use App\Models\Script;
use App\Models\TargetAudience;
use App\Models\User;
use Illuminate\Support\Facades\Bus;
use Livewire\Livewire;

beforeEach(function () {
    Bus::fake([GenerateScriptStage::class]);
    $this->user = User::factory()->create();
    $this->actingAs($this->user);
    $this->industry = Industry::factory()->create(['user_id' => null]);
    $this->product = Product::factory()->forIndustry($this->industry)->create();
    $this->targetAudience = TargetAudience::factory()->create(['user_id' => $this->user->id]);
    $this->belief = Belief::factory()->general()->create();
});

test('generate stores formality on script', function () {
    Livewire::test(\App\Livewire\Scripts\Create::class)
        ->set('name', 'Test Script')
        ->set('speechType', 'verkaufsleitfaden-pos')
        ->set('formality', 'du')
        ->set('customerMood', 'skeptisch')
        ->set('industryId', $this->industry->id)
        ->set('productId', $this->product->id)
        ->set('targetAudienceId', $this->targetAudience->id)
        ->set('selectedBeliefIds', [$this->belief->id])
        ->call('generate')
        ->assertRedirect();

    $script = Script::first();
    expect($script->formality)->toBe(Formality::Du);
});

test('generate stores customer mood on script', function () {
    Livewire::test(\App\Livewire\Scripts\Create::class)
        ->set('name', 'Test Script')
        ->set('speechType', 'verkaufsleitfaden-pos')
        ->set('formality', 'sie')
        ->set('customerMood', 'genervt')
        ->set('industryId', $this->industry->id)
        ->set('productId', $this->product->id)
        ->set('targetAudienceId', $this->targetAudience->id)
        ->set('selectedBeliefIds', [$this->belief->id])
        ->call('generate')
        ->assertRedirect();

    $script = Script::first();
    expect($script->customer_mood)->toBe(CustomerMood::Genervt);
});

test('generate validates formality', function () {
    Livewire::test(\App\Livewire\Scripts\Create::class)
        ->set('name', 'Test Script')
        ->set('speechType', 'verkaufsleitfaden-pos')
        ->set('formality', 'invalid')
        ->set('customerMood', 'skeptisch')
        ->set('industryId', $this->industry->id)
        ->set('productId', $this->product->id)
        ->set('targetAudienceId', $this->targetAudience->id)
        ->set('selectedBeliefIds', [$this->belief->id])
        ->call('generate')
        ->assertHasErrors(['formality']);
});

test('generate validates customer mood', function () {
    Livewire::test(\App\Livewire\Scripts\Create::class)
        ->set('name', 'Test Script')
        ->set('speechType', 'verkaufsleitfaden-pos')
        ->set('formality', 'sie')
        ->set('customerMood', 'invalid')
        ->set('industryId', $this->industry->id)
        ->set('productId', $this->product->id)
        ->set('targetAudienceId', $this->targetAudience->id)
        ->set('selectedBeliefIds', [$this->belief->id])
        ->call('generate')
        ->assertHasErrors(['customerMood']);
});

test('create page renders formality and customer mood fields', function () {
    Livewire::test(\App\Livewire\Scripts\Create::class)
        ->assertSee('Anrede')
        ->assertSee('Emotionaler Zustand');
});
