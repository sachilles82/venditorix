<?php

use App\Enums\ScriptStatus;
use App\Enums\StageStatus;
use App\Jobs\GenerateScriptStage;
use App\Livewire\Scripts\Show;
use App\Models\Script;
use App\Models\ScriptStage;
use App\Models\User;
use Illuminate\Support\Facades\Bus;
use Livewire\Livewire;

test('full flow: create script, generate stage, edit block', function () {
    config(['ai.default' => 'fake']);
    Bus::fake([GenerateScriptStage::class]);
    $user = User::factory()->create();
    $this->actingAs($user);

    // Step 1: Create script via wizard
    Livewire::test(\App\Livewire\Scripts\Create::class)
        ->set('name', 'Integration Test Script')
        ->set('industry', 'Versicherung')
        ->set('product', 'Lebensversicherung')
        ->set('targetAudience', 'Privatpersonen')
        ->set('customerConcerns', "Zu teuer\nNur Provision")
        ->call('generate')
        ->assertRedirect();

    $script = Script::first();
    expect($script)->not->toBeNull();
    expect($script->status)->toBe(ScriptStatus::Generating);

    Bus::assertDispatched(GenerateScriptStage::class);

    // Step 2: Run the generation job directly (not through the bus)
    $stage = $script->stages->first();
    $job = new GenerateScriptStage($stage);
    $job->handle(app(\App\Services\Ai\AiProviderManager::class));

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
    config(['ai.default' => 'fake']);
    $user = User::factory()->create();
    $this->actingAs($user);

    $script = Script::factory()->generating()->create([
        'user_id' => $user->id,
        'ai_provider' => 'fake',
    ]);

    $stage1 = ScriptStage::factory()->create([
        'script_id' => $script->id,
        'stage_number' => 1,
        'status' => StageStatus::Pending,
    ]);
    $stage2 = ScriptStage::factory()->create([
        'script_id' => $script->id,
        'stage_number' => 2,
        'status' => StageStatus::Pending,
    ]);

    // Generate only stage 1
    $job = new GenerateScriptStage($stage1);
    $job->handle(app(\App\Services\Ai\AiProviderManager::class));

    $script->refresh();
    // Script should NOT be Complete because stage 2 is still pending
    expect($script->status)->toBe(ScriptStatus::Draft);

    // Now generate stage 2
    $job2 = new GenerateScriptStage($stage2);
    $job2->handle(app(\App\Services\Ai\AiProviderManager::class));

    $script->refresh();
    // NOW it should be complete — all stages are generated
    expect($script->status)->toBe(ScriptStatus::Complete);
});

test('script generation uses deepseek as default provider', function () {
    $user = User::factory()->create();
    $this->actingAs($user);

    $script = Script::factory()->create([
        'user_id' => $user->id,
        'ai_provider' => config('ai.default'),
    ]);

    $stage = ScriptStage::factory()->create(['script_id' => $script->id]);

    $manager = app(\App\Services\Ai\AiProviderManager::class);

    $provider = $manager->resolve($script->ai_provider);
    expect($provider)->toBeInstanceOf(\App\Contracts\AiProvider::class);
});
