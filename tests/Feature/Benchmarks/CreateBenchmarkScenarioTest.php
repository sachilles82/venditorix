<?php

use App\Enums\BeliefScope;
use App\Enums\CustomerMood;
use App\Enums\Formality;
use App\Enums\SpeechType;
use App\Livewire\Benchmarks\ScenarioForm;
use App\Models\Belief;
use App\Models\BenchmarkScenario;
use App\Models\EmpathyMap;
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
    $this->empathyMap = EmpathyMap::factory()->forUser($this->user)->create();
});

test('computed industries returns available industries', function () {
    $component = Livewire::test(ScenarioForm::class);
    expect($component->instance()->industries)->toHaveCount(1);
});

test('computed products returns products for selected industry', function () {
    $component = Livewire::test(ScenarioForm::class)
        ->set('industryId', $this->industry->id);
    expect($component->instance()->products)->toHaveCount(1);
});

test('computed products returns empty when no industry selected', function () {
    $component = Livewire::test(ScenarioForm::class);
    expect($component->instance()->products)->toHaveCount(0);
});

test('computed target audiences returns available target audiences', function () {
    $component = Livewire::test(ScenarioForm::class);
    expect($component->instance()->targetAudiences)->toHaveCount(1);
});

test('computed general beliefs returns general beliefs', function () {
    $component = Livewire::test(ScenarioForm::class);
    expect($component->instance()->generalBeliefs)->toHaveCount(1);
});

test('computed industry beliefs returns beliefs for selected industry', function () {
    $component = Livewire::test(ScenarioForm::class)
        ->set('industryId', $this->industry->id);
    expect($component->instance()->industryBeliefs)->toHaveCount(1);
});

test('computed product beliefs returns beliefs for selected product', function () {
    $component = Livewire::test(ScenarioForm::class)
        ->set('industryId', $this->industry->id)
        ->set('productId', $this->product->id);
    expect($component->instance()->productBeliefs)->toHaveCount(1);
});

// -- Scenario CRUD --

test('saveScenario in create mode creates a new scenario with beliefs', function () {
    Livewire::test(ScenarioForm::class)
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
        ->set('fuchsIntensity', 4)
        ->set('empathyMapId', $this->empathyMap->id)
        ->call('saveScenario');

    $scenario = BenchmarkScenario::where('name', 'Neues Test-Szenario')->first();
    expect($scenario)->not->toBeNull()
        ->and($scenario->industry_id)->toBe($this->industry->id)
        ->and($scenario->product_id)->toBe($this->product->id)
        ->and($scenario->target_audience_id)->toBe($this->targetAudience->id)
        ->and($scenario->speech_type)->toBe(SpeechType::VerkaufsleitfadenPos)
        ->and($scenario->formality)->toBe(Formality::Sie)
        ->and($scenario->customer_mood)->toBe(CustomerMood::Skeptisch)
        ->and($scenario->fuchs_intensity)->toBe(4)
        ->and($scenario->is_seeded)->toBeFalse()
        ->and($scenario->beliefs)->toHaveCount(2);
});

test('saveScenario in edit mode updates existing scenario', function () {
    $scenario = BenchmarkScenario::factory()->create([
        'name' => 'Original Name',
        'industry_id' => $this->industry->id,
        'product_id' => $this->product->id,
        'target_audience_id' => $this->targetAudience->id,
    ]);
    $scenario->beliefs()->attach([$this->generalBelief->id]);

    Livewire::test(ScenarioForm::class)
        ->set('scenarioMode', 'edit')
        ->set('editingScenarioId', $scenario->id)
        ->set('scenarioName', 'Updated Name')
        ->set('speechType', $scenario->speech_type->value)
        ->set('industryId', $this->industry->id)
        ->set('productId', $this->product->id)
        ->set('targetAudienceId', $this->targetAudience->id)
        ->set('formality', $scenario->formality->value)
        ->set('customerMood', $scenario->customer_mood->value)
        ->set('selectedBeliefIds', [$this->generalBelief->id])
        ->set('empathyMapId', $this->empathyMap->id)
        ->call('saveScenario');

    expect($scenario->fresh()->name)->toBe('Updated Name');
});

test('saveScenario in copy mode creates a new scenario', function () {
    $scenario = BenchmarkScenario::factory()->create([
        'name' => 'Original',
        'industry_id' => $this->industry->id,
        'product_id' => $this->product->id,
        'target_audience_id' => $this->targetAudience->id,
        'speech_type' => 'verkaufsleitfaden-pos',
    ]);
    $scenario->beliefs()->attach([$this->generalBelief->id]);

    Livewire::test(ScenarioForm::class)
        ->set('scenarioMode', 'copy')
        ->set('scenarioName', 'Kopie von Original')
        ->set('speechType', 'verkaufsleitfaden-pos')
        ->set('industryId', $this->industry->id)
        ->set('productId', $this->product->id)
        ->set('targetAudienceId', $this->targetAudience->id)
        ->set('formality', $scenario->formality->value)
        ->set('customerMood', $scenario->customer_mood->value)
        ->set('selectedBeliefIds', [$this->generalBelief->id])
        ->set('empathyMapId', $this->empathyMap->id)
        ->call('saveScenario');

    expect(BenchmarkScenario::where('name', 'Kopie von Original')->count())->toBe(1)
        ->and(BenchmarkScenario::count())->toBe(2);
});

test('saveScenario validates required fields', function () {
    Livewire::test(ScenarioForm::class)
        ->set('scenarioName', '')
        ->call('saveScenario')
        ->assertHasErrors(['scenarioName', 'speechType', 'industryId']);
});

test('saveScenario redirects to benchmark create with scenario id', function () {
    Livewire::test(ScenarioForm::class)
        ->set('scenarioName', 'Redirect Test')
        ->set('speechType', 'verkaufsleitfaden-pos')
        ->set('industryId', $this->industry->id)
        ->set('productId', $this->product->id)
        ->set('targetAudienceId', $this->targetAudience->id)
        ->set('selectedBeliefIds', [$this->generalBelief->id])
        ->set('empathyMapId', $this->empathyMap->id)
        ->call('saveScenario')
        ->assertRedirect();
});

// -- Inline entity creation & helpers --

test('createIndustry creates new industry and sets industryId', function () {
    Livewire::test(ScenarioForm::class)
        ->set('newIndustryName', 'Pharma')
        ->call('createIndustry');

    $industry = Industry::where('name', 'Pharma')->first();
    expect($industry)->not->toBeNull()
        ->and($industry->user_id)->toBe($this->user->id);
});

test('createProduct creates new product for selected industry', function () {
    Livewire::test(ScenarioForm::class)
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
    Livewire::test(ScenarioForm::class)
        ->set('newTargetAudienceName', 'Freelancer')
        ->set('newTargetAudienceRole', 'entscheider')
        ->set('newTargetAudienceAgeGroup', '30-39')
        ->call('createTargetAudience');

    $ta = TargetAudience::where('name', 'Freelancer')->first();
    expect($ta)->not->toBeNull()
        ->and($ta->user_id)->toBe($this->user->id);
});

test('createBelief creates new belief and auto-selects it', function () {
    Livewire::test(ScenarioForm::class)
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
    Livewire::test(ScenarioForm::class)
        ->call('toggleBelief', $this->generalBelief->id)
        ->assertSet('selectedBeliefIds', [$this->generalBelief->id])
        ->call('toggleBelief', $this->generalBelief->id)
        ->assertSet('selectedBeliefIds', []);
});

test('changing industry resets product and belief selections', function () {
    $otherIndustry = Industry::factory()->create();

    Livewire::test(ScenarioForm::class)
        ->set('industryId', $this->industry->id)
        ->call('toggleBelief', $this->industryBelief->id)
        ->set('industryId', $otherIndustry->id)
        ->assertSet('productId', null)
        ->assertSet('selectedBeliefIds', fn ($ids) => ! in_array($this->industryBelief->id, $ids));
});

test('switching speech category resets speech type', function () {
    Livewire::test(ScenarioForm::class)
        ->set('speechCategory', 'telefon')
        ->set('speechType', 'termine-neukunden')
        ->set('speechCategory', 'pos')
        ->assertSet('speechType', null);
});

test('deleteScenario removes non-seeded scenario', function () {
    $scenario = BenchmarkScenario::factory()->create([
        'industry_id' => $this->industry->id,
        'is_seeded' => false,
    ]);

    Livewire::test(ScenarioForm::class)
        ->set('scenarioMode', 'edit')
        ->set('editingScenarioId', $scenario->id)
        ->call('deleteScenario');

    expect(BenchmarkScenario::find($scenario->id))->toBeNull();
});

test('deleteScenario does not remove seeded scenario', function () {
    $scenario = BenchmarkScenario::factory()->seeded()->create([
        'industry_id' => $this->industry->id,
    ]);

    Livewire::test(ScenarioForm::class)
        ->set('scenarioMode', 'edit')
        ->set('editingScenarioId', $scenario->id)
        ->call('deleteScenario');

    expect(BenchmarkScenario::find($scenario->id))->not->toBeNull();
});
