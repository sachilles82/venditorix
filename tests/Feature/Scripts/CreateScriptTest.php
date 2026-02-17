<?php

use App\Enums\ScriptStatus;
use App\Jobs\GenerateScriptStage;
use App\Models\Script;
use App\Models\User;
use Illuminate\Support\Facades\Queue;
use Livewire\Livewire;

beforeEach(function () {
    Queue::fake();
    $this->user = User::factory()->create();
    $this->actingAs($this->user);
});

test('wizard page renders', function () {
    $this->get(route('scripts.create'))->assertOk();
});

test('wizard creates script and dispatches generation job', function () {
    Livewire::test(\App\Livewire\Scripts\Create::class)
        ->set('name', 'Mein Test-Script')
        ->set('industry', 'Versicherung')
        ->set('product', 'Lebensversicherung')
        ->set('targetAudience', 'Privatpersonen 30-50')
        ->set('customerConcerns', "Zu teuer\nNur Provision")
        ->call('generate')
        ->assertRedirect();

    $script = Script::first();
    expect($script)->not->toBeNull();
    expect($script->name)->toBe('Mein Test-Script');
    expect($script->industry)->toBe('Versicherung');
    expect($script->status)->toBe(ScriptStatus::Generating);
    expect($script->stages)->toHaveCount(1);

    Queue::assertPushed(GenerateScriptStage::class);
});

test('wizard validates required fields', function () {
    Livewire::test(\App\Livewire\Scripts\Create::class)
        ->set('name', '')
        ->set('industry', '')
        ->call('generate')
        ->assertHasErrors(['name', 'industry', 'product', 'targetAudience', 'customerConcerns']);
});
