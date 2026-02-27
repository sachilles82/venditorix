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
    $this->belief = Belief::factory()->general()->create();
});

test('generate stores empathy_map_id on script', function () {
    $empathyMap = EmpathyMap::factory()->create(['user_id' => $this->user->id]);

    Livewire::test(Create::class)
        ->set('name', 'Empathy Test Script')
        ->set('speechType', 'verkaufsleitfaden-pos')
        ->set('formality', 'sie')
        ->set('customerMood', 'skeptisch')
        ->set('industryId', $this->industry->id)
        ->set('productId', $this->product->id)
        ->set('targetAudienceId', $this->targetAudience->id)
        ->set('selectedBeliefIds', [$this->belief->id])
        ->set('empathyMapId', $empathyMap->id)
        ->call('generate')
        ->assertRedirect();

    $script = Script::first();
    expect($script->empathy_map_id)->toBe($empathyMap->id);
});

test('generate works without empathy map', function () {
    Livewire::test(Create::class)
        ->set('name', 'No Empathy Script')
        ->set('speechType', 'verkaufsleitfaden-pos')
        ->set('formality', 'sie')
        ->set('customerMood', 'skeptisch')
        ->set('industryId', $this->industry->id)
        ->set('productId', $this->product->id)
        ->set('targetAudienceId', $this->targetAudience->id)
        ->set('selectedBeliefIds', [$this->belief->id])
        ->call('generate')
        ->assertRedirect();

    $script = Script::first();
    expect($script->empathy_map_id)->toBeNull();
});

test('empathy maps computed property returns user maps', function () {
    $ownMap = EmpathyMap::factory()->create(['user_id' => $this->user->id, 'name' => 'My Map']);
    $otherMap = EmpathyMap::factory()->create(['user_id' => User::factory()->create()->id, 'name' => 'Other Map']);
    $templateMap = EmpathyMap::factory()->create(['user_id' => $this->user->id, 'is_template' => true, 'name' => 'Template']);

    $component = Livewire::test(Create::class);
    $maps = $component->viewData('empathyMaps') ?? invade($component->instance())->empathyMaps();

    expect($maps)->toHaveCount(1);
    expect($maps->first()->id)->toBe($ownMap->id);
});
