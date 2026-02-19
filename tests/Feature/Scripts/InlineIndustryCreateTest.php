<?php

use App\Models\Industry;
use App\Models\User;
use Livewire\Livewire;

beforeEach(function () {
    $this->user = User::factory()->create();
    $this->actingAs($this->user);
});

test('user can create an industry inline', function () {
    Livewire::test(\App\Livewire\Scripts\Create::class)
        ->set('newIndustryName', 'Meine Branche')
        ->call('createIndustry')
        ->assertHasNoErrors();

    expect(Industry::where('name', 'Meine Branche')->where('user_id', $this->user->id)->exists())->toBeTrue();
});

test('inline create sets industryId to new industry', function () {
    Livewire::test(\App\Livewire\Scripts\Create::class)
        ->set('newIndustryName', 'Neue Branche')
        ->call('createIndustry')
        ->assertSet('industryId', Industry::where('name', 'Neue Branche')->first()->id)
        ->assertSet('newIndustryName', '');
});

test('inline create reuses existing user industry', function () {
    $existing = Industry::factory()->forUser($this->user)->create(['name' => 'Versicherung']);

    Livewire::test(\App\Livewire\Scripts\Create::class)
        ->set('newIndustryName', 'Versicherung')
        ->call('createIndustry')
        ->assertSet('industryId', $existing->id);

    expect(Industry::where('name', 'Versicherung')->where('user_id', $this->user->id)->count())->toBe(1);
});

test('industries computed shows global and user-owned industries', function () {
    $global = Industry::factory()->create(['name' => 'Global', 'user_id' => null]);
    $own = Industry::factory()->forUser($this->user)->create(['name' => 'Eigene']);
    $other = Industry::factory()->forUser(User::factory()->create())->create(['name' => 'Andere']);

    $component = Livewire::test(\App\Livewire\Scripts\Create::class);

    $industries = $component->instance()->industries;
    $names = collect($industries)->pluck('name')->all();

    expect($names)
        ->toContain('Global')
        ->toContain('Eigene')
        ->not->toContain('Andere');
});

test('inline create validates name is required', function () {
    Livewire::test(\App\Livewire\Scripts\Create::class)
        ->set('newIndustryName', '')
        ->call('createIndustry')
        ->assertHasErrors(['newIndustryName']);
});
