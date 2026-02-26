<?php

use App\Livewire\EmpathyMaps\Create;
use App\Livewire\EmpathyMaps\Index;
use App\Models\EmpathyMap;
use App\Models\User;
use Livewire\Livewire;

beforeEach(function () {
    $this->user = User::factory()->create();
    $this->actingAs($this->user);
});

it('saves as template creates a copy', function () {
    Livewire::test(Create::class)
        ->set('name', 'Original Map')
        ->set('persona_name', 'Test Persona')
        ->set('buying_stage', 'erstinformation')
        ->set('save_as_template', true)
        ->set('step', 7)
        ->call('save')
        ->assertRedirect();

    $maps = EmpathyMap::where('user_id', $this->user->id)->get();

    expect($maps)->toHaveCount(2);
    expect($maps->where('is_template', false)->count())->toBe(1);
    expect($maps->where('is_template', true)->count())->toBe(1);
    expect($maps->where('is_template', true)->first()->name)->toBe('Original Map (Template)');
});

it('shows predefined templates to all users', function () {
    $template = EmpathyMap::factory()->template()->create(['name' => 'Globales Template']);

    Livewire::test(Index::class)
        ->set('tab', 'templates')
        ->assertSee('Globales Template');
});
