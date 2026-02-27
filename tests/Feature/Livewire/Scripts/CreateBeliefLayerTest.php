<?php

use App\Jobs\GenerateScriptStage;
use App\Livewire\Scripts\Create;
use App\Models\Belief;
use App\Models\EmpathyMap;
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
});

test('create page renders layer slot headings', function () {
    Livewire::test(Create::class)
        ->assertSee('Umwelt-Ebene')
        ->assertSee('Erfahrungs-Ebene')
        ->assertSee('Werte-Ebene');
});

test('beliefs are grouped by psychological layer', function () {
    $envBelief = Belief::factory()->general()->environment()->create(['text' => 'Umwelt-Belief Test']);
    $expBelief = Belief::factory()->forIndustry($this->industry)->experience()->create(['text' => 'Erfahrungs-Belief Test']);
    $valBelief = Belief::factory()->forProduct($this->product)->values()->create(['text' => 'Werte-Belief Test']);

    $component = Livewire::test(Create::class)
        ->set('industryId', $this->industry->id)
        ->set('productId', $this->product->id);

    $beliefsByLayer = $component->get('beliefsByLayer');

    expect($beliefsByLayer['environment']->pluck('text')->toArray())->toContain('Umwelt-Belief Test')
        ->and($beliefsByLayer['experience']->pluck('text')->toArray())->toContain('Erfahrungs-Belief Test')
        ->and($beliefsByLayer['values']->pluck('text')->toArray())->toContain('Werte-Belief Test');
});

test('toggleBelief selects one belief per layer replacing previous', function () {
    $belief1 = Belief::factory()->general()->environment()->create(['text' => 'Env Belief 1']);
    $belief2 = Belief::factory()->general()->environment()->create(['text' => 'Env Belief 2']);

    $component = Livewire::test(Create::class)
        ->call('toggleBelief', $belief1->id);

    expect($component->get('selectedBeliefIds'))->toContain($belief1->id);

    $component->call('toggleBelief', $belief2->id);

    expect($component->get('selectedBeliefIds'))
        ->toContain($belief2->id)
        ->not->toContain($belief1->id);
});

test('toggleBelief allows different layers simultaneously', function () {
    $envBelief = Belief::factory()->general()->environment()->create();
    $expBelief = Belief::factory()->forIndustry($this->industry)->experience()->create();

    $component = Livewire::test(Create::class)
        ->set('industryId', $this->industry->id)
        ->call('toggleBelief', $envBelief->id)
        ->call('toggleBelief', $expBelief->id);

    expect($component->get('selectedBeliefIds'))
        ->toContain($envBelief->id)
        ->toContain($expBelief->id);
});

test('toggleBelief deselects when clicking same belief', function () {
    $belief = Belief::factory()->general()->environment()->create();

    $component = Livewire::test(Create::class)
        ->call('toggleBelief', $belief->id);

    expect($component->get('selectedBeliefIds'))->toContain($belief->id);

    $component->call('toggleBelief', $belief->id);

    expect($component->get('selectedBeliefIds'))->not->toContain($belief->id);
});

test('coveredLayerCount reflects selected beliefs', function () {
    $envBelief = Belief::factory()->general()->environment()->create();
    $expBelief = Belief::factory()->forIndustry($this->industry)->experience()->create();

    $component = Livewire::test(Create::class)
        ->set('industryId', $this->industry->id);

    expect($component->get('coveredLayerCount'))->toBe(0);

    $component->call('toggleBelief', $envBelief->id);
    expect($component->get('coveredLayerCount'))->toBe(1);

    $component->call('toggleBelief', $expBelief->id);
    expect($component->get('coveredLayerCount'))->toBe(2);
});

test('suggestFromEmpathy generates suggestion for layer', function () {
    $empathyMap = EmpathyMap::factory()->forUser($this->user)->create([
        'pains' => [['text' => 'Angst vor Fehlentscheidung', 'evidence' => 'annahme', 'priority' => 1]],
        'sees' => [['text' => 'viele aehnliche Angebote', 'evidence' => 'annahme']],
    ]);

    $component = Livewire::test(Create::class)
        ->set('empathyMapId', $empathyMap->id)
        ->call('suggestFromEmpathy', 'environment');

    expect($component->get('empathySuggestions.environment'))->not->toBeNull();
});

test('suggestFromEmpathy does nothing without empathyMapId', function () {
    $component = Livewire::test(Create::class)
        ->call('suggestFromEmpathy', 'environment');

    expect($component->get('empathySuggestions.environment'))->toBeNull();
});

test('confirmSuggestion marks layer as confirmed', function () {
    $empathyMap = EmpathyMap::factory()->forUser($this->user)->create([
        'pains' => [['text' => 'Angst vor Fehlentscheidung', 'evidence' => 'annahme', 'priority' => 1]],
        'sees' => [['text' => 'viele aehnliche Angebote', 'evidence' => 'annahme']],
    ]);

    $component = Livewire::test(Create::class)
        ->set('empathyMapId', $empathyMap->id)
        ->call('suggestFromEmpathy', 'environment')
        ->call('confirmSuggestion', 'environment');

    expect($component->get('confirmedSuggestions.environment'))->toBeTrue()
        ->and($component->get('coveredLayerCount'))->toBe(1);
});

test('confirmSuggestion removes library belief selection for that layer', function () {
    $envBelief = Belief::factory()->general()->environment()->create();
    $empathyMap = EmpathyMap::factory()->forUser($this->user)->create([
        'pains' => [['text' => 'Angst', 'evidence' => 'annahme', 'priority' => 1]],
        'sees' => [['text' => 'Angebote', 'evidence' => 'annahme']],
    ]);

    $component = Livewire::test(Create::class)
        ->call('toggleBelief', $envBelief->id)
        ->set('empathyMapId', $empathyMap->id)
        ->call('suggestFromEmpathy', 'environment')
        ->call('confirmSuggestion', 'environment');

    expect($component->get('selectedBeliefIds'))->not->toContain($envBelief->id)
        ->and($component->get('confirmedSuggestions.environment'))->toBeTrue();
});

test('dismissSuggestion clears suggestion and confirmation', function () {
    $empathyMap = EmpathyMap::factory()->forUser($this->user)->create([
        'pains' => [['text' => 'Angst', 'evidence' => 'annahme', 'priority' => 1]],
        'sees' => [['text' => 'Angebote', 'evidence' => 'annahme']],
    ]);

    $component = Livewire::test(Create::class)
        ->set('empathyMapId', $empathyMap->id)
        ->call('suggestFromEmpathy', 'environment')
        ->call('confirmSuggestion', 'environment')
        ->call('dismissSuggestion', 'environment');

    expect($component->get('empathySuggestions.environment'))->toBeNull()
        ->and($component->get('confirmedSuggestions.environment'))->toBeFalse();
});

test('updatedEmpathyMapId resets suggestions and confirmations', function () {
    $empathyMap = EmpathyMap::factory()->forUser($this->user)->create([
        'pains' => [['text' => 'Angst', 'evidence' => 'annahme', 'priority' => 1]],
        'sees' => [['text' => 'Angebote', 'evidence' => 'annahme']],
    ]);

    $component = Livewire::test(Create::class)
        ->set('empathyMapId', $empathyMap->id)
        ->call('suggestFromEmpathy', 'environment')
        ->call('confirmSuggestion', 'environment');

    expect($component->get('confirmedSuggestions.environment'))->toBeTrue();

    $component->set('empathyMapId', null);

    expect($component->get('empathySuggestions.environment'))->toBeNull()
        ->and($component->get('confirmedSuggestions.environment'))->toBeFalse();
});

test('generate stores belief_source_meta on script', function () {
    $envBelief = Belief::factory()->general()->environment()->create();

    Livewire::test(Create::class)
        ->set('name', 'Test Script')
        ->set('speechType', 'verkaufsleitfaden-pos')
        ->set('formality', 'sie')
        ->set('customerMood', 'skeptisch')
        ->set('salesTone', 'balanced')
        ->set('industryId', $this->industry->id)
        ->set('productId', $this->product->id)
        ->set('targetAudienceId', $this->targetAudience->id)
        ->set('selectedBeliefIds', [$envBelief->id])
        ->call('generate')
        ->assertRedirect();

    $script = Script::first();
    expect($script->belief_source_meta)->toBeArray()
        ->and($script->belief_source_meta['environment']['source'])->toBe('user_confirmed')
        ->and($script->belief_source_meta['experience']['source'])->toBe('deduced')
        ->and($script->belief_source_meta['values']['source'])->toBe('deduced');
});

test('generate stores empathy_suggestion source when suggestion is confirmed', function () {
    $empathyMap = EmpathyMap::factory()->forUser($this->user)->create([
        'pains' => [['text' => 'Angst', 'evidence' => 'annahme', 'priority' => 1]],
        'sees' => [['text' => 'Angebote', 'evidence' => 'annahme']],
    ]);

    $envBelief = Belief::factory()->general()->environment()->create();

    Livewire::test(Create::class)
        ->set('name', 'Test Script')
        ->set('speechType', 'verkaufsleitfaden-pos')
        ->set('formality', 'sie')
        ->set('customerMood', 'skeptisch')
        ->set('salesTone', 'balanced')
        ->set('industryId', $this->industry->id)
        ->set('productId', $this->product->id)
        ->set('targetAudienceId', $this->targetAudience->id)
        ->set('empathyMapId', $empathyMap->id)
        ->set('selectedBeliefIds', [$envBelief->id])
        ->call('suggestFromEmpathy', 'experience')
        ->call('confirmSuggestion', 'experience')
        ->call('generate')
        ->assertRedirect();

    $script = Script::first();
    expect($script->belief_source_meta['environment']['source'])->toBe('user_confirmed')
        ->and($script->belief_source_meta['experience']['source'])->toBe('empathy_suggestion')
        ->and($script->belief_source_meta['experience']['text'])->not->toBeNull();
});
