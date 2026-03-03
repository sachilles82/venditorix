<?php

use App\Ai\Agents\QualityEvaluatorAgent;
use App\Ai\Agents\ScriptOrchestratorAgent;
use App\Ai\Agents\Stage01WarmUpAgentV2;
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

function fullFlowWirklichkeitenFake(string $reasoning = 'Test reasoning'): array
{
    return ['reasoning' => $reasoning, 'wirklichkeiten' => [
        ['a' => 'Vermutlich', 'b' => 'haben Sie erlebt', 'c' => 'dass Versicherungen zu teuer sind', 'd' => 'oder?', 'belief_reference' => 'Zu teuer', 'psychological_layer' => 'environment', 'is_deduced' => false],
        ['a' => 'Eventuell', 'b' => 'kennen Sie das Gefuehl', 'c' => 'dass echte Beratung zaehlt', 'd' => 'nicht wahr?', 'belief_reference' => 'Zu teuer', 'psychological_layer' => 'experience', 'is_deduced' => true],
        ['a' => 'Vielleicht', 'b' => 'legen Sie Wert darauf', 'c' => 'dass Vertrauen entsteht', 'd' => 'oder?', 'belief_reference' => 'Zu teuer', 'psychological_layer' => 'values', 'is_deduced' => true],
    ]];
}

function fullFlowPassingCertFake(): array
{
    return ['reasoning' => 'Good', 'evaluations' => [['text_id' => 1, 'scores' => ['gedankenlesen_effekt' => 5, 'belief_stimmigkeit' => 5, 'natuerlichkeit' => 5, 'zielgruppen_passung' => 5, 'dramaturgie' => 5, 'formeltreue' => 5, 'kybernetische_reihenfolge' => 5, 'reframe_qualitaet' => 5], 'overall' => 5.0, 'summary' => 'Excellent.']], 'ranking' => [1], 'recommends_certification' => true, 'detected_vague_terms' => [], 'syntax_valid' => true];
}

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
        ->call('generate')
        ->assertRedirect();

    $script = Script::first();
    expect($script)->not->toBeNull();
    expect($script->status)->toBe(ScriptStatus::Generating);

    Bus::assertDispatched(GenerateScriptStage::class);

    // Step 2: Run the generation job directly with faked agent
    Stage01WarmUpAgentV2::fake([fullFlowWirklichkeitenFake()]);
    QualityEvaluatorAgent::fake([fullFlowPassingCertFake()]);

    $stage = $script->stages->first();
    $job = new GenerateScriptStage($stage);
    $job->handle(app(ScriptOrchestratorAgent::class));

    $script->refresh();
    $stage->refresh();
    expect($script->status)->toBe(ScriptStatus::Complete);
    expect($stage->status)->toBe(StageStatus::Generated);
    expect($stage->blocks)->toHaveCount(12);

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

    Stage01WarmUpAgentV2::fake([
        fullFlowWirklichkeitenFake('Test reasoning 1'),
        fullFlowWirklichkeitenFake('Test reasoning 2'),
    ]);
    QualityEvaluatorAgent::fake([
        fullFlowPassingCertFake(),
        fullFlowPassingCertFake(),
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
