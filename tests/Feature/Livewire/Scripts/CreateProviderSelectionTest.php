<?php

use App\Livewire\Scripts\Create;
use App\Models\AiProviderSetting;
use App\Models\User;
use Livewire\Livewire;

beforeEach(function () {
    $this->user = User::factory()->create();
    $this->actingAs($this->user);
});

it('renders provider and model fields', function () {
    Livewire::test(Create::class)
        ->assertStatus(200)
        ->assertSee('Provider')
        ->assertSee('Model');
});

it('initializes with default provider and model', function () {
    $component = Livewire::test(Create::class);
    expect($component->get('aiProvider'))->toBe('deepseek')
        ->and($component->get('aiModel'))->toBe('deepseek-chat');
});

it('resets model when provider changes', function () {
    Livewire::test(Create::class)
        ->set('aiProvider', 'anthropic')
        ->assertSet('aiModel', null);
});

it('shows active providers in dropdown', function () {
    config()->set('ai.providers.anthropic.key', 'test-key');
    AiProviderSetting::create(['provider_slug' => 'anthropic', 'is_enabled' => true, 'sort_order' => 1]);

    Livewire::test(Create::class)
        ->assertSee('Anthropic');
});
