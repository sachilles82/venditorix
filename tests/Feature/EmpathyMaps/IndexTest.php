<?php

use App\Livewire\EmpathyMaps\Index;
use App\Models\EmpathyMap;
use App\Models\User;
use Livewire\Livewire;

beforeEach(function () {
    $this->user = User::factory()->create();
    $this->actingAs($this->user);
});

it('renders the index page', function () {
    $this->get(route('empathy-maps.index'))->assertOk();
});

it('shows only own maps', function () {
    $ownMap = EmpathyMap::factory()->forUser($this->user)->create(['persona_name' => 'Mein Kunde']);
    $otherMap = EmpathyMap::factory()->create(['persona_name' => 'Fremder Kunde']);

    Livewire::test(Index::class)
        ->assertSee('Mein Kunde')
        ->assertDontSee('Fremder Kunde');
});

it('requires authentication', function () {
    auth()->logout();

    $this->get(route('empathy-maps.index'))->assertRedirect(route('login'));
});

it('shows templates tab', function () {
    $template = EmpathyMap::factory()->template()->create(['name' => 'Skeptiker Template']);

    Livewire::test(Index::class)
        ->set('tab', 'templates')
        ->assertSee('Skeptiker Template');
});
