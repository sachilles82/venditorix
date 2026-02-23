<?php

use App\Enums\BeliefScope;
use App\Enums\ExampleSize;
use App\Enums\ScriptStatus;
use App\Enums\SpeechType;
use App\Jobs\GenerateScriptStage;
use App\Models\Belief;
use App\Models\Industry;
use App\Models\Product;
use App\Models\Script;
use App\Models\TargetAudience;
use App\Models\User;
use Illuminate\Support\Facades\Queue;
use Livewire\Livewire;

beforeEach(function () {
    Queue::fake();
    $this->user = User::factory()->create();
    $this->actingAs($this->user);
    $this->industry = Industry::factory()->create(['name' => 'Versicherung', 'user_id' => null]);
    $this->product = Product::factory()->forIndustry($this->industry)->create(['name' => 'Lebensversicherung', 'user_id' => null]);
    $this->generalBelief = Belief::factory()->general()->create(['text' => 'Verkäufer übertreiben']);
    $this->industryBelief = Belief::factory()->forIndustry($this->industry)->create(['text' => 'Versicherung zahlt nicht']);
    $this->productBelief = Belief::factory()->forProduct($this->product)->create(['text' => 'Rendite schlechter als Sparbuch']);
    $this->targetAudience = TargetAudience::factory()->create(['name' => 'Privatperson', 'user_id' => null]);
});

test('wizard page renders', function () {
    $this->get(route('scripts.create'))->assertOk();
});

test('wizard creates script with selected beliefs and dispatches job', function () {
    Livewire::test(\App\Livewire\Scripts\Create::class)
        ->set('name', 'Mein Test-Script')
        ->set('industryId', $this->industry->id)
        ->set('productId', $this->product->id)
        ->set('targetAudienceId', $this->targetAudience->id)
        ->set('selectedBeliefIds', [$this->generalBelief->id, $this->industryBelief->id])
        ->set('exampleCount', 3)
        ->set('exampleSize', 'mittel')
        ->set('speechType', 'verkaufsleitfaden-pos')
        ->call('generate')
        ->assertRedirect();

    $script = Script::first();
    expect($script)->not->toBeNull()
        ->and($script->name)->toBe('Mein Test-Script')
        ->and($script->industry_id)->toBe($this->industry->id)
        ->and($script->product_id)->toBe($this->product->id)
        ->and($script->status)->toBe(ScriptStatus::Generating)
        ->and($script->beliefs)->toHaveCount(2)
        ->and($script->stages)->toHaveCount(1)
        ->and($script->stages->first()->example_count)->toBe(3)
        ->and($script->stages->first()->example_size)->toBe(ExampleSize::Mittel);

    Queue::assertPushed(GenerateScriptStage::class);
});

test('wizard validates required fields', function () {
    Livewire::test(\App\Livewire\Scripts\Create::class)
        ->set('name', '')
        ->call('generate')
        ->assertHasErrors(['name', 'industryId', 'productId', 'targetAudienceId', 'selectedBeliefIds', 'speechType']);
});

test('wizard validates at least one belief must be selected', function () {
    Livewire::test(\App\Livewire\Scripts\Create::class)
        ->set('name', 'Test')
        ->set('industryId', $this->industry->id)
        ->set('productId', $this->product->id)
        ->set('targetAudienceId', $this->targetAudience->id)
        ->set('selectedBeliefIds', [])
        ->set('exampleCount', 3)
        ->set('exampleSize', 'mittel')
        ->call('generate')
        ->assertHasErrors(['selectedBeliefIds']);
});

test('wizard validates example count range', function () {
    Livewire::test(\App\Livewire\Scripts\Create::class)
        ->set('exampleCount', 5)
        ->call('generate')
        ->assertHasErrors(['exampleCount']);
});

test('wizard validates example size', function () {
    Livewire::test(\App\Livewire\Scripts\Create::class)
        ->set('exampleSize', 'riesig')
        ->call('generate')
        ->assertHasErrors(['exampleSize']);
});

test('toggleBelief adds and removes beliefs from selection', function () {
    Livewire::test(\App\Livewire\Scripts\Create::class)
        ->call('toggleBelief', $this->generalBelief->id)
        ->assertSet('selectedBeliefIds', [$this->generalBelief->id])
        ->call('toggleBelief', $this->generalBelief->id)
        ->assertSet('selectedBeliefIds', []);
});

test('industry beliefs load when industry is selected', function () {
    $component = Livewire::test(\App\Livewire\Scripts\Create::class)
        ->set('industryId', $this->industry->id);

    expect($component->instance()->industryBeliefs)->toHaveCount(1);
});

test('product beliefs load when product is selected', function () {
    $component = Livewire::test(\App\Livewire\Scripts\Create::class)
        ->set('industryId', $this->industry->id)
        ->set('productId', $this->product->id);

    expect($component->instance()->productBeliefs)->toHaveCount(1);
});

test('changing industry resets industry and product belief selections', function () {
    $otherIndustry = Industry::factory()->create();

    Livewire::test(\App\Livewire\Scripts\Create::class)
        ->set('industryId', $this->industry->id)
        ->call('toggleBelief', $this->industryBelief->id)
        ->call('toggleBelief', $this->productBelief->id)
        ->set('industryId', $otherIndustry->id)
        ->assertSet('selectedBeliefIds', fn ($ids) => ! in_array($this->industryBelief->id, $ids) && ! in_array($this->productBelief->id, $ids));
});

test('createBelief creates a new belief and auto-selects it', function () {
    Livewire::test(\App\Livewire\Scripts\Create::class)
        ->set('industryId', $this->industry->id)
        ->set('newBeliefText', 'Neuer branchenspezifischer Glaubenssatz')
        ->set('newBeliefScope', 'industry')
        ->call('createBelief');

    $newBelief = Belief::where('text', 'Neuer branchenspezifischer Glaubenssatz')->first();
    expect($newBelief)->not->toBeNull()
        ->and($newBelief->scope)->toBe(BeliefScope::Industry)
        ->and($newBelief->industry_id)->toBe($this->industry->id)
        ->and($newBelief->user_id)->toBe($this->user->id);
});

test('wizard validates speech type is required', function () {
    Livewire::test(\App\Livewire\Scripts\Create::class)
        ->set('speechType', '')
        ->call('generate')
        ->assertHasErrors(['speechType']);
});

test('wizard validates speech type must be valid enum value', function () {
    Livewire::test(\App\Livewire\Scripts\Create::class)
        ->set('speechType', 'invalid-type')
        ->call('generate')
        ->assertHasErrors(['speechType']);
});

test('wizard creates script with selected speech type', function () {
    Livewire::test(\App\Livewire\Scripts\Create::class)
        ->set('name', 'Mein Test-Script')
        ->set('speechCategory', 'telefon')
        ->set('speechType', 'termine-neukunden')
        ->set('industryId', $this->industry->id)
        ->set('productId', $this->product->id)
        ->set('targetAudienceId', $this->targetAudience->id)
        ->set('selectedBeliefIds', [$this->generalBelief->id])
        ->set('exampleCount', 3)
        ->set('exampleSize', 'mittel')
        ->call('generate')
        ->assertRedirect();

    $script = Script::first();
    expect($script->speech_type)->toBe(SpeechType::TermineNeukunden);
});

test('wizard validates sales tone', function () {
    Livewire::test(\App\Livewire\Scripts\Create::class)
        ->set('salesTone', 'invalid_tone')
        ->call('generate')
        ->assertHasErrors(['salesTone']);
});

test('wizard saves sales tone to script', function () {
    Livewire::test(\App\Livewire\Scripts\Create::class)
        ->set('name', 'Tone Test Script')
        ->set('speechType', 'verkaufsleitfaden-pos')
        ->set('formality', 'sie')
        ->set('customerMood', 'skeptisch')
        ->set('salesTone', 'analytical')
        ->set('industryId', $this->industry->id)
        ->set('productId', $this->product->id)
        ->set('targetAudienceId', $this->targetAudience->id)
        ->set('selectedBeliefIds', [$this->generalBelief->id])
        ->set('exampleCount', 3)
        ->set('exampleSize', 'mittel')
        ->call('generate')
        ->assertRedirect();

    expect(Script::first()->sales_tone->value)->toBe('analytical');
});

test('creates belief with positive reframe logic', function () {
    Livewire::test(\App\Livewire\Scripts\Create::class)
        ->set('newBeliefText', 'Verkaeufer wollen nur Provision')
        ->set('newBeliefScope', 'general')
        ->set('newBeliefReframeLogic', 'Mein Verdienst ist die Folge Ihres Nutzens.')
        ->call('createBelief');

    $belief = Belief::where('text', 'Verkaeufer wollen nur Provision')->first();
    expect($belief)->not->toBeNull()
        ->and($belief->positive_reframe_logic)->toBe('Mein Verdienst ist die Folge Ihres Nutzens.');
});

test('switching speech category resets speech type selection', function () {
    Livewire::test(\App\Livewire\Scripts\Create::class)
        ->set('speechCategory', 'telefon')
        ->set('speechType', 'termine-neukunden')
        ->set('speechCategory', 'pos')
        ->assertSet('speechType', null);
});
