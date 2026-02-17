<?php

use App\Enums\ScriptStatus;
use App\Enums\StageStatus;
use App\Jobs\GenerateScriptStage;
use App\Models\Script;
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

    // Step 4: Edit a block in the builder
    $block = $stage->blocks->first();
    Livewire::test(\App\Livewire\Scripts\StageEditor::class, [
        'script' => $script,
        'stage' => $stage,
    ])
        ->assertSee($block->content)
        ->call('saveBlock', $block->id, 'Mein eigener Text')
        ->assertHasNoErrors();

    $block->refresh();
    expect($block->content)->toBe('Mein eigener Text');
    expect($block->is_user_edited)->toBeTrue();
});
