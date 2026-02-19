<?php

use App\Ai\Agents\ScriptOrchestratorAgent;
use App\Ai\Agents\Stage01WarmUpAgent;
use App\Enums\ScriptStatus;
use App\Enums\StageStatus;
use App\Jobs\GenerateScriptStage;
use App\Livewire\Scripts\Show;
use App\Models\Belief;
use App\Models\Industry;
use App\Models\Product;
use App\Models\Script;
use App\Models\ScriptStage;
use App\Models\TargetAudience;
use App\Models\User;
use Illuminate\Support\Facades\Bus;
use Livewire\Livewire;

test('full flow: create script, generate stage, edit block', function () {
    Bus::fake([GenerateScriptStage::class]);
    $user = User::factory()->create();
    $this->actingAs($user);
    $industry = Industry::factory()->create(['name' => 'Versicherung', 'user_id' => null]);
    $product = Product::factory()->forIndustry($industry)->create(['name' => 'Lebensversicherung']);
    $targetAudience = TargetAudience::factory()->create(['name' => 'Privatpersonen', 'user_id' => $user->id]);
    $belief = Belief::factory()->general()->create(['text' => 'Zu teuer']);

    // Step 1: Create script via wizard
    Livewire::test(\App\Livewire\Scripts\Create::class)
        ->set('name', 'Integration Test Script')
        ->set('industryId', $industry->id)
        ->set('productId', $product->id)
        ->set('targetAudienceId', $targetAudience->id)
        ->set('speechType', 'verkaufsleitfaden-pos')
        ->set('formality', 'sie')
        ->set('customerMood', 'skeptisch')
        ->set('selectedBeliefIds', [$belief->id])
        ->set('exampleCount', 3)
        ->set('exampleSize', 'mittel')
        ->call('generate')
        ->assertRedirect();

    $script = Script::first();
    expect($script)->not->toBeNull();
    expect($script->status)->toBe(ScriptStatus::Generating);

    Bus::assertDispatched(GenerateScriptStage::class);

    // Step 2: Run the generation job directly with faked agent
    Stage01WarmUpAgent::fake([
        ['reasoning' => 'Test reasoning', 'blocks' => [
            ['block_type' => 'A', 'label' => 'Startsequenz', 'content' => 'Vermutlich', 'sort_order' => 0],
            ['block_type' => 'B', 'label' => 'Wahrnehmung', 'content' => 'haben Sie erlebt', 'sort_order' => 1],
            ['block_type' => 'C', 'label' => 'Volksglaubenssatz', 'content' => 'dass Versicherungen zu teuer sind', 'sort_order' => 2],
            ['block_type' => 'D', 'label' => 'Bestaetigungstag', 'content' => 'oder?', 'sort_order' => 3],
        ]],
    ]);

    $stage = $script->stages->first();
    $job = new GenerateScriptStage($stage);
    $job->handle(app(ScriptOrchestratorAgent::class));

    $script->refresh();
    $stage->refresh();
    expect($script->status)->toBe(ScriptStatus::Complete);
    expect($stage->status)->toBe(StageStatus::Generated);
    expect($stage->blocks)->toHaveCount(4);

    // Step 3: View cockpit
    $this->get(route('scripts.show', $script))
        ->assertOk()
        ->assertSee('Integration Test Script')
        ->assertSee('Aufwärmphase');

    // Step 4: Edit a block via stage flyout
    $block = $stage->blocks->first();
    Livewire::test(Show::class, ['script' => $script])
        ->call('openStage', $stage->id)
        ->assertSee($block->content)
        ->call('saveBlock', $block->id, 'Mein eigener Text')
        ->assertHasNoErrors();

    $block->refresh();
    expect($block->content)->toBe('Mein eigener Text');
    expect($block->is_user_edited)->toBeTrue();
});

test('script stays draft when not all stages are generated', function () {
    $user = User::factory()->create();
    $this->actingAs($user);

    Stage01WarmUpAgent::fake([
        ['reasoning' => 'Test reasoning 1', 'blocks' => [
            ['block_type' => 'A', 'label' => 'Startsequenz', 'content' => 'Vermutlich', 'sort_order' => 0],
            ['block_type' => 'B', 'label' => 'Wahrnehmung', 'content' => 'haben Sie erlebt', 'sort_order' => 1],
            ['block_type' => 'C', 'label' => 'Volksglaubenssatz', 'content' => 'Test', 'sort_order' => 2],
            ['block_type' => 'D', 'label' => 'Bestaetigungstag', 'content' => 'oder?', 'sort_order' => 3],
        ]],
        ['reasoning' => 'Test reasoning 2', 'blocks' => [
            ['block_type' => 'A', 'label' => 'Startsequenz', 'content' => 'Möglicherweise', 'sort_order' => 0],
            ['block_type' => 'B', 'label' => 'Wahrnehmung', 'content' => 'kennen Sie das', 'sort_order' => 1],
            ['block_type' => 'C', 'label' => 'Volksglaubenssatz', 'content' => 'Test 2', 'sort_order' => 2],
            ['block_type' => 'D', 'label' => 'Bestaetigungstag', 'content' => 'nicht wahr?', 'sort_order' => 3],
        ]],
    ]);

    $script = Script::factory()->generating()->create([
        'user_id' => $user->id,
    ]);

    $stage1 = ScriptStage::factory()->create([
        'script_id' => $script->id,
        'stage_number' => 1,
        'status' => StageStatus::Pending,
    ]);
    $stage2 = ScriptStage::factory()->create([
        'script_id' => $script->id,
        'stage_number' => 1, // Use stage 1 for both since only stage 1 agent exists
        'status' => StageStatus::Pending,
    ]);

    // Generate only stage 1
    $job = new GenerateScriptStage($stage1);
    $job->handle(app(ScriptOrchestratorAgent::class));

    $script->refresh();
    expect($script->status)->toBe(ScriptStatus::Draft);

    // Now generate stage 2
    $job2 = new GenerateScriptStage($stage2);
    $job2->handle(app(ScriptOrchestratorAgent::class));

    $script->refresh();
    expect($script->status)->toBe(ScriptStatus::Complete);
});
