<?php

use App\Enums\ExampleSize;
use App\Enums\ScriptStatus;
use App\Jobs\GenerateScriptStage;
use App\Models\Industry;
use App\Models\Product;
use App\Models\Script;
use App\Models\User;
use Illuminate\Support\Facades\Queue;
use Livewire\Livewire;

beforeEach(function () {
    Queue::fake();
    $this->user = User::factory()->create();
    $this->actingAs($this->user);
    $this->industry = Industry::factory()->create(['name' => 'Versicherung', 'user_id' => null]);
    $this->product = Product::factory()->forIndustry($this->industry)->create(['name' => 'Lebensversicherung', 'user_id' => null]);
});

test('wizard page renders', function () {
    $this->get(route('scripts.create'))->assertOk();
});

test('wizard creates script with repeater concerns and dispatches job', function () {
    Livewire::test(\App\Livewire\Scripts\Create::class)
        ->set('name', 'Mein Test-Script')
        ->set('industryId', $this->industry->id)
        ->set('productId', $this->product->id)
        ->set('targetAudience', 'Privatpersonen 30-50')
        ->set('customerConcerns', ['Zu teuer', 'Nur Provision', 'Brauche ich nicht'])
        ->set('exampleCount', 3)
        ->set('exampleSize', 'mittel')
        ->call('generate')
        ->assertRedirect();

    $script = Script::first();
    expect($script)->not->toBeNull()
        ->and($script->name)->toBe('Mein Test-Script')
        ->and($script->industry_id)->toBe($this->industry->id)
        ->and($script->product_id)->toBe($this->product->id)
        ->and($script->status)->toBe(ScriptStatus::Generating)
        ->and($script->customer_concerns)->toBe(['Zu teuer', 'Nur Provision', 'Brauche ich nicht'])
        ->and($script->stages)->toHaveCount(1)
        ->and($script->stages->first()->example_count)->toBe(3)
        ->and($script->stages->first()->example_size)->toBe(ExampleSize::Mittel);

    Queue::assertPushed(GenerateScriptStage::class);
});

test('wizard validates required fields', function () {
    Livewire::test(\App\Livewire\Scripts\Create::class)
        ->set('name', '')
        ->call('generate')
        ->assertHasErrors(['name', 'industryId', 'productId', 'targetAudience', 'customerConcerns']);
});

test('wizard validates example count range', function () {
    Livewire::test(\App\Livewire\Scripts\Create::class)
        ->set('exampleCount', 5)
        ->call('generate')
        ->assertHasErrors(['exampleCount']);
});

test('wizard validates example size', function () {
    Livewire::test(\App\Livewire\Scripts\Create::class)
        ->set('exampleSize', 'riesig')
        ->call('generate')
        ->assertHasErrors(['exampleSize']);
});

test('wizard validates customer concerns must have at least one entry', function () {
    Livewire::test(\App\Livewire\Scripts\Create::class)
        ->set('name', 'Test')
        ->set('industryId', $this->industry->id)
        ->set('productId', $this->product->id)
        ->set('targetAudience', 'Test')
        ->set('customerConcerns', [])
        ->set('exampleCount', 3)
        ->set('exampleSize', 'mittel')
        ->call('generate')
        ->assertHasErrors(['customerConcerns']);
});

test('wizard filters empty concern entries', function () {
    Livewire::test(\App\Livewire\Scripts\Create::class)
        ->set('name', 'Test')
        ->set('industryId', $this->industry->id)
        ->set('productId', $this->product->id)
        ->set('targetAudience', 'Test')
        ->set('customerConcerns', ['Zu teuer', '', 'Nur Provision', '  '])
        ->set('exampleCount', 2)
        ->set('exampleSize', 'kurz')
        ->call('generate')
        ->assertRedirect();

    $script = Script::first();
    expect($script->customer_concerns)->toBe(['Zu teuer', 'Nur Provision'])
        ->and($script->stages->first()->example_size)->toBe(ExampleSize::Kurz);
});
