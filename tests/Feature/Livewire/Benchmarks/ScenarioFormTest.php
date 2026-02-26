<?php

use App\Livewire\Benchmarks\ScenarioForm;
use App\Models\Belief;
use App\Models\BenchmarkScenario;
use App\Models\EmpathyMap;
use App\Models\Industry;
use App\Models\User;
use Livewire\Livewire;

beforeEach(function () {
    $this->user = User::factory()->create();
    $this->actingAs($this->user);
});

it('renders the create page', function () {
    $this->get(route('benchmarks.scenarios.create'))->assertOk();
});

it('renders the edit page', function () {
    $scenario = BenchmarkScenario::factory()->create();

    $this->get(route('benchmarks.scenarios.edit', $scenario))->assertOk();
});

it('renders the copy page', function () {
    $scenario = BenchmarkScenario::factory()->create();

    $this->get(route('benchmarks.scenarios.copy', $scenario))->assertOk();
});

it('creates a scenario and redirects to benchmark create', function () {
    $industry = Industry::factory()->create();
    $belief = Belief::factory()->general()->create();
    $map = EmpathyMap::factory()->forUser($this->user)->create();

    Livewire::test(ScenarioForm::class)
        ->set('scenarioName', 'Test Scenario')
        ->set('speechType', 'verkaufsleitfaden-pos')
        ->set('industryId', $industry->id)
        ->set('formality', 'sie')
        ->set('customerMood', 'skeptisch')
        ->set('selectedBeliefIds', [$belief->id])
        ->set('exampleCount', 3)
        ->set('exampleSize', 'mittel')
        ->set('empathyMapId', $map->id)
        ->call('saveScenario')
        ->assertRedirect();

    $scenario = BenchmarkScenario::first();

    expect($scenario)->not->toBeNull()
        ->and($scenario->name)->toBe('Test Scenario')
        ->and($scenario->speech_type->value)->toBe('verkaufsleitfaden-pos')
        ->and($scenario->industry_id)->toBe($industry->id)
        ->and($scenario->beliefs->pluck('id')->all())->toBe([$belief->id]);
});

it('updates an existing scenario', function () {
    $scenario = BenchmarkScenario::factory()->create();
    $belief = Belief::factory()->general()->create();
    $map = EmpathyMap::factory()->forUser($this->user)->create();

    Livewire::test(ScenarioForm::class)
        ->set('scenarioMode', 'edit')
        ->set('editingScenarioId', $scenario->id)
        ->set('scenarioName', 'Updated Name')
        ->set('speechType', $scenario->speech_type->value)
        ->set('industryId', $scenario->industry_id)
        ->set('formality', $scenario->formality->value)
        ->set('customerMood', $scenario->customer_mood->value)
        ->set('selectedBeliefIds', [$belief->id])
        ->set('exampleCount', $scenario->example_count)
        ->set('exampleSize', $scenario->example_size->value)
        ->set('empathyMapId', $map->id)
        ->call('saveScenario')
        ->assertRedirect();

    expect($scenario->fresh()->name)->toBe('Updated Name');
});

it('copies a scenario as a new record', function () {
    $scenario = BenchmarkScenario::factory()->create();
    $belief = Belief::factory()->general()->create();
    $map = EmpathyMap::factory()->forUser($this->user)->create();

    Livewire::test(ScenarioForm::class)
        ->set('scenarioMode', 'copy')
        ->set('scenarioName', 'Kopie von '.$scenario->name)
        ->set('speechType', $scenario->speech_type->value)
        ->set('industryId', $scenario->industry_id)
        ->set('formality', $scenario->formality->value)
        ->set('customerMood', $scenario->customer_mood->value)
        ->set('selectedBeliefIds', [$belief->id])
        ->set('exampleCount', $scenario->example_count)
        ->set('exampleSize', $scenario->example_size->value)
        ->set('empathyMapId', $map->id)
        ->call('saveScenario')
        ->assertRedirect();

    expect(BenchmarkScenario::count())->toBe(2);
});

it('deletes a non-seeded scenario', function () {
    $scenario = BenchmarkScenario::factory()->create(['is_seeded' => false]);

    Livewire::test(ScenarioForm::class)
        ->set('editingScenarioId', $scenario->id)
        ->call('deleteScenario')
        ->assertRedirect();

    expect(BenchmarkScenario::count())->toBe(0);
});

it('cannot delete a seeded scenario', function () {
    $scenario = BenchmarkScenario::factory()->seeded()->create();

    Livewire::test(ScenarioForm::class)
        ->set('editingScenarioId', $scenario->id)
        ->call('deleteScenario')
        ->assertNoRedirect();

    expect(BenchmarkScenario::count())->toBe(1);
});

it('validates required fields', function () {
    Livewire::test(ScenarioForm::class)
        ->set('scenarioName', '')
        ->set('speechType', null)
        ->set('industryId', null)
        ->set('selectedBeliefIds', [])
        ->set('empathyMapId', null)
        ->call('saveScenario')
        ->assertHasErrors(['scenarioName', 'speechType', 'industryId', 'selectedBeliefIds', 'empathyMapId']);
});

it('creates an industry inline', function () {
    Livewire::test(ScenarioForm::class)
        ->set('newIndustryName', 'Neue Branche')
        ->call('createIndustry');

    $industry = Industry::where('name', 'Neue Branche')->first();

    expect($industry)->not->toBeNull()
        ->and($industry->user_id)->toBe($this->user->id);
});

it('saves sales tone to scenario', function () {
    $industry = Industry::factory()->create();
    $belief = Belief::factory()->general()->create();
    $map = EmpathyMap::factory()->forUser($this->user)->create();

    Livewire::test(ScenarioForm::class)
        ->set('scenarioName', 'Tone Test')
        ->set('speechType', 'verkaufsleitfaden-pos')
        ->set('industryId', $industry->id)
        ->set('formality', 'sie')
        ->set('customerMood', 'skeptisch')
        ->set('salesTone', 'empathetic')
        ->set('selectedBeliefIds', [$belief->id])
        ->set('exampleCount', 3)
        ->set('exampleSize', 'mittel')
        ->set('empathyMapId', $map->id)
        ->call('saveScenario')
        ->assertRedirect();

    expect(BenchmarkScenario::first()->sales_tone->value)->toBe('empathetic');
});

it('loads sales tone from existing scenario on edit page', function () {
    $scenario = BenchmarkScenario::factory()->create([
        'sales_tone' => 'direct',
    ]);

    $this->get(route('benchmarks.scenarios.edit', $scenario))
        ->assertOk()
        ->assertSeeLivewire(ScenarioForm::class);
});

it('toggles belief selection', function () {
    $belief = Belief::factory()->general()->create();

    Livewire::test(ScenarioForm::class)
        ->call('toggleBelief', $belief->id)
        ->assertSet('selectedBeliefIds', [$belief->id])
        ->call('toggleBelief', $belief->id)
        ->assertSet('selectedBeliefIds', []);
});

it('saves customer need to scenario', function () {
    $industry = Industry::factory()->create();
    $belief = Belief::factory()->general()->create();
    $map = EmpathyMap::factory()->forUser($this->user)->create();

    Livewire::test(ScenarioForm::class)
        ->set('scenarioName', 'Need Test')
        ->set('speechType', 'verkaufsleitfaden-pos')
        ->set('industryId', $industry->id)
        ->set('formality', 'sie')
        ->set('customerMood', 'skeptisch')
        ->set('salesTone', 'balanced')
        ->set('customerNeed', 'sicherheit')
        ->set('selectedBeliefIds', [$belief->id])
        ->set('exampleCount', 3)
        ->set('exampleSize', 'mittel')
        ->set('empathyMapId', $map->id)
        ->call('saveScenario')
        ->assertRedirect();

    expect(BenchmarkScenario::first()->customer_need)->toBe(\App\Enums\CustomerNeed::Sicherheit);
});

it('allows null customer need', function () {
    $industry = Industry::factory()->create();
    $belief = Belief::factory()->general()->create();
    $map = EmpathyMap::factory()->forUser($this->user)->create();

    Livewire::test(ScenarioForm::class)
        ->set('scenarioName', 'No Need Test')
        ->set('speechType', 'verkaufsleitfaden-pos')
        ->set('industryId', $industry->id)
        ->set('formality', 'sie')
        ->set('customerMood', 'skeptisch')
        ->set('salesTone', 'balanced')
        ->set('customerNeed', null)
        ->set('selectedBeliefIds', [$belief->id])
        ->set('exampleCount', 3)
        ->set('exampleSize', 'mittel')
        ->set('empathyMapId', $map->id)
        ->call('saveScenario')
        ->assertRedirect();

    expect(BenchmarkScenario::first()->customer_need)->toBeNull();
});

it('loads customer need from existing scenario', function () {
    $scenario = BenchmarkScenario::factory()->withNeed(\App\Enums\CustomerNeed::Profit)->create();

    $this->get(route('benchmarks.scenarios.edit', $scenario))
        ->assertOk();
});

it('requires empathy map id to save scenario', function () {
    Livewire::test(ScenarioForm::class)
        ->set('scenarioName', 'Test')
        ->set('speechType', 'verkaufsleitfaden-pos')
        ->set('industryId', Industry::factory()->create()->id)
        ->set('formality', 'sie')
        ->set('customerMood', 'skeptisch')
        ->set('selectedBeliefIds', [Belief::factory()->general()->create()->id])
        ->set('exampleCount', 3)
        ->set('exampleSize', 'mittel')
        ->set('empathyMapId', null)
        ->call('saveScenario')
        ->assertHasErrors(['empathyMapId']);
});

it('saves scenario with empathy map and builds kernel fixture', function () {
    $map = EmpathyMap::factory()->forUser($this->user)->create([
        'pains' => [
            ['text' => 'Angst vor Fehlentscheidung', 'evidence' => 'annahme', 'priority' => 1],
            ['text' => 'Kontrollverlust', 'evidence' => 'annahme', 'priority' => 2],
        ],
        'gains' => [
            ['text' => 'Sicherheit', 'evidence' => 'annahme', 'priority' => 1],
        ],
    ]);
    $industry = Industry::factory()->create();
    $belief = Belief::factory()->general()->create();

    Livewire::test(ScenarioForm::class)
        ->set('scenarioName', 'Empathy Test')
        ->set('speechType', 'verkaufsleitfaden-pos')
        ->set('industryId', $industry->id)
        ->set('formality', 'sie')
        ->set('customerMood', 'skeptisch')
        ->set('selectedBeliefIds', [$belief->id])
        ->set('exampleCount', 3)
        ->set('exampleSize', 'mittel')
        ->set('empathyMapId', $map->id)
        ->call('saveScenario')
        ->assertRedirect();

    $scenario = BenchmarkScenario::first();

    expect($scenario->empathy_map_id)->toBe($map->id)
        ->and($scenario->empathy_kernel_fixture)->not->toBeNull()
        ->and($scenario->empathy_kernel_fixture)->toHaveKeys(['fears', 'longings', 'mirrorTokens', 'throughline']);
});

it('loads empathy map id from existing scenario on edit', function () {
    $map = EmpathyMap::factory()->forUser($this->user)->create([
        'name' => 'Test Empathy Map',
        'persona_name' => 'Skeptischer Kunde',
    ]);
    $scenario = BenchmarkScenario::factory()->create([
        'empathy_map_id' => $map->id,
    ]);

    $this->get(route('benchmarks.scenarios.edit', $scenario))
        ->assertOk()
        ->assertSeeLivewire(ScenarioForm::class)
        ->assertSee('Test Empathy Map');
});

it('rebuilds kernel fixture when rebuildKernel is called', function () {
    $map = EmpathyMap::factory()->forUser($this->user)->create();
    $scenario = BenchmarkScenario::factory()->create([
        'empathy_map_id' => $map->id,
        'empathy_kernel_fixture' => ['old' => 'data'],
    ]);

    Livewire::test(ScenarioForm::class)
        ->set('scenarioMode', 'edit')
        ->set('editingScenarioId', $scenario->id)
        ->set('empathyMapId', $map->id)
        ->call('rebuildKernel');

    $fresh = $scenario->fresh();

    expect($fresh->empathy_kernel_fixture)->not->toBe(['old' => 'data'])
        ->and($fresh->empathy_kernel_fixture)->toHaveKeys(['fears', 'longings', 'mirrorTokens']);
});
