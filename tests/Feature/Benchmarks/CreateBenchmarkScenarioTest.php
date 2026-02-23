<?php

use App\Enums\BeliefScope;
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

// -- Task 2: Scenario CRUD --

test('openCreateScenario sets mode and resets form', function () {
    Livewire::test(\App\Livewire\Benchmarks\Create::class)
        ->set('scenarioName', 'leftover')
        ->call('openCreateScenario')
        ->assertSet('scenarioMode', 'create')
        ->assertSet('editingScenarioId', null)
        ->assertSet('scenarioName', '');
});

test('saveScenario in create mode creates a new scenario with beliefs', function () {
    Livewire::test(\App\Livewire\Benchmarks\Create::class)
        ->call('openCreateScenario')
        ->set('scenarioName', 'Neues Test-Szenario')
        ->set('speechCategory', 'pos')
        ->set('speechType', 'verkaufsleitfaden-pos')
        ->set('industryId', $this->industry->id)
        ->set('productId', $this->product->id)
        ->set('targetAudienceId', $this->targetAudience->id)
        ->set('formality', 'sie')
        ->set('customerMood', 'skeptisch')
        ->set('selectedBeliefIds', [$this->generalBelief->id, $this->industryBelief->id])
        ->set('exampleCount', 3)
        ->set('exampleSize', 'mittel')
        ->call('saveScenario');

    $scenario = \App\Models\BenchmarkScenario::where('name', 'Neues Test-Szenario')->first();
    expect($scenario)->not->toBeNull()
        ->and($scenario->industry_id)->toBe($this->industry->id)
        ->and($scenario->product_id)->toBe($this->product->id)
        ->and($scenario->target_audience_id)->toBe($this->targetAudience->id)
        ->and($scenario->speech_type)->toBe(\App\Enums\SpeechType::VerkaufsleitfadenPos)
        ->and($scenario->formality)->toBe(\App\Enums\Formality::Sie)
        ->and($scenario->customer_mood)->toBe(\App\Enums\CustomerMood::Skeptisch)
        ->and($scenario->is_seeded)->toBeFalse()
        ->and($scenario->beliefs)->toHaveCount(2);
});

test('editScenario loads scenario data into form', function () {
    $scenario = \App\Models\BenchmarkScenario::factory()->create([
        'name' => 'Existing Scenario',
        'industry_id' => $this->industry->id,
        'product_id' => $this->product->id,
        'target_audience_id' => $this->targetAudience->id,
        'formality' => 'sie',
        'customer_mood' => 'skeptisch',
        'speech_type' => 'verkaufsleitfaden-pos',
    ]);
    $scenario->beliefs()->attach([$this->generalBelief->id]);

    Livewire::test(\App\Livewire\Benchmarks\Create::class)
        ->call('editScenario', $scenario->id)
        ->assertSet('scenarioMode', 'edit')
        ->assertSet('editingScenarioId', $scenario->id)
        ->assertSet('scenarioName', 'Existing Scenario')
        ->assertSet('industryId', $this->industry->id)
        ->assertSet('productId', $this->product->id)
        ->assertSet('targetAudienceId', $this->targetAudience->id)
        ->assertSet('speechCategory', 'pos')
        ->assertSet('speechType', 'verkaufsleitfaden-pos')
        ->assertSet('selectedBeliefIds', [$this->generalBelief->id]);
});

test('saveScenario in edit mode updates existing scenario', function () {
    $scenario = \App\Models\BenchmarkScenario::factory()->create([
        'name' => 'Original Name',
        'industry_id' => $this->industry->id,
        'product_id' => $this->product->id,
        'target_audience_id' => $this->targetAudience->id,
    ]);
    $scenario->beliefs()->attach([$this->generalBelief->id]);

    Livewire::test(\App\Livewire\Benchmarks\Create::class)
        ->call('editScenario', $scenario->id)
        ->set('scenarioName', 'Updated Name')
        ->call('saveScenario');

    expect($scenario->fresh()->name)->toBe('Updated Name');
});

test('copyScenario prefills form with copy prefix and sets mode to copy', function () {
    $scenario = \App\Models\BenchmarkScenario::factory()->create([
        'name' => 'Original Scenario',
        'industry_id' => $this->industry->id,
        'product_id' => $this->product->id,
        'target_audience_id' => $this->targetAudience->id,
    ]);
    $scenario->beliefs()->attach([$this->generalBelief->id]);

    Livewire::test(\App\Livewire\Benchmarks\Create::class)
        ->call('copyScenario', $scenario->id)
        ->assertSet('scenarioMode', 'copy')
        ->assertSet('editingScenarioId', null)
        ->assertSet('scenarioName', 'Kopie von Original Scenario')
        ->assertSet('industryId', $this->industry->id)
        ->assertSet('selectedBeliefIds', [$this->generalBelief->id]);
});

test('saveScenario in copy mode creates a new scenario', function () {
    $scenario = \App\Models\BenchmarkScenario::factory()->create([
        'name' => 'Original',
        'industry_id' => $this->industry->id,
        'product_id' => $this->product->id,
        'target_audience_id' => $this->targetAudience->id,
        'speech_type' => 'verkaufsleitfaden-pos',
    ]);
    $scenario->beliefs()->attach([$this->generalBelief->id]);

    Livewire::test(\App\Livewire\Benchmarks\Create::class)
        ->call('copyScenario', $scenario->id)
        ->set('scenarioName', 'Kopie von Original')
        ->call('saveScenario');

    expect(\App\Models\BenchmarkScenario::where('name', 'Kopie von Original')->count())->toBe(1)
        ->and(\App\Models\BenchmarkScenario::count())->toBe(2);
});

test('saveScenario validates required fields', function () {
    Livewire::test(\App\Livewire\Benchmarks\Create::class)
        ->call('openCreateScenario')
        ->set('scenarioName', '')
        ->call('saveScenario')
        ->assertHasErrors(['scenarioName', 'speechType', 'industryId']);
});

test('saveScenario auto-selects the newly created scenario', function () {
    Livewire::test(\App\Livewire\Benchmarks\Create::class)
        ->call('openCreateScenario')
        ->set('scenarioName', 'Auto-Select Test')
        ->set('speechType', 'verkaufsleitfaden-pos')
        ->set('industryId', $this->industry->id)
        ->set('productId', $this->product->id)
        ->set('targetAudienceId', $this->targetAudience->id)
        ->set('selectedBeliefIds', [$this->generalBelief->id])
        ->call('saveScenario')
        ->assertSet('scenarioId', fn ($id) => $id === \App\Models\BenchmarkScenario::where('name', 'Auto-Select Test')->first()->id);
});

// -- Task 3: Inline entity creation & helpers --

test('createIndustry creates new industry and sets industryId', function () {
    Livewire::test(\App\Livewire\Benchmarks\Create::class)
        ->set('newIndustryName', 'Pharma')
        ->call('createIndustry');

    $industry = Industry::where('name', 'Pharma')->first();
    expect($industry)->not->toBeNull()
        ->and($industry->user_id)->toBe($this->user->id);
});

test('createProduct creates new product for selected industry', function () {
    Livewire::test(\App\Livewire\Benchmarks\Create::class)
        ->set('industryId', $this->industry->id)
        ->set('newProductName', 'Unfallversicherung')
        ->set('newProductDescription', 'Test')
        ->call('createProduct');

    $product = Product::where('name', 'Unfallversicherung')->first();
    expect($product)->not->toBeNull()
        ->and($product->industry_id)->toBe($this->industry->id)
        ->and($product->user_id)->toBe($this->user->id);
});

test('createTargetAudience creates new target audience', function () {
    Livewire::test(\App\Livewire\Benchmarks\Create::class)
        ->set('newTargetAudienceName', 'Freelancer')
        ->set('newTargetAudienceRole', 'entscheider')
        ->set('newTargetAudienceAgeGroup', '30-39')
        ->call('createTargetAudience');

    $ta = TargetAudience::where('name', 'Freelancer')->first();
    expect($ta)->not->toBeNull()
        ->and($ta->user_id)->toBe($this->user->id);
});

test('createBelief creates new belief and auto-selects it', function () {
    Livewire::test(\App\Livewire\Benchmarks\Create::class)
        ->set('industryId', $this->industry->id)
        ->set('newBeliefText', 'Neuer Glaubenssatz')
        ->set('newBeliefScope', 'industry')
        ->call('createBelief');

    $belief = Belief::where('text', 'Neuer Glaubenssatz')->first();
    expect($belief)->not->toBeNull()
        ->and($belief->scope)->toBe(BeliefScope::Industry)
        ->and($belief->industry_id)->toBe($this->industry->id)
        ->and($belief->user_id)->toBe($this->user->id);
});

test('toggleBelief adds and removes beliefs', function () {
    Livewire::test(\App\Livewire\Benchmarks\Create::class)
        ->call('toggleBelief', $this->generalBelief->id)
        ->assertSet('selectedBeliefIds', [$this->generalBelief->id])
        ->call('toggleBelief', $this->generalBelief->id)
        ->assertSet('selectedBeliefIds', []);
});

test('changing industry resets product and belief selections', function () {
    $otherIndustry = Industry::factory()->create();

    Livewire::test(\App\Livewire\Benchmarks\Create::class)
        ->set('industryId', $this->industry->id)
        ->call('toggleBelief', $this->industryBelief->id)
        ->set('industryId', $otherIndustry->id)
        ->assertSet('productId', null)
        ->assertSet('selectedBeliefIds', fn ($ids) => ! in_array($this->industryBelief->id, $ids));
});

test('switching speech category resets speech type', function () {
    Livewire::test(\App\Livewire\Benchmarks\Create::class)
        ->set('speechCategory', 'telefon')
        ->set('speechType', 'termine-neukunden')
        ->set('speechCategory', 'pos')
        ->assertSet('speechType', null);
});

test('deleteScenario removes non-seeded scenario', function () {
    $scenario = \App\Models\BenchmarkScenario::factory()->create([
        'industry_id' => $this->industry->id,
        'is_seeded' => false,
    ]);

    Livewire::test(\App\Livewire\Benchmarks\Create::class)
        ->call('editScenario', $scenario->id)
        ->call('deleteScenario');

    expect(\App\Models\BenchmarkScenario::find($scenario->id))->toBeNull();
});

test('deleteScenario does not remove seeded scenario', function () {
    $scenario = \App\Models\BenchmarkScenario::factory()->seeded()->create([
        'industry_id' => $this->industry->id,
    ]);

    Livewire::test(\App\Livewire\Benchmarks\Create::class)
        ->call('editScenario', $scenario->id)
        ->call('deleteScenario');

    expect(\App\Models\BenchmarkScenario::find($scenario->id))->not->toBeNull();
});
