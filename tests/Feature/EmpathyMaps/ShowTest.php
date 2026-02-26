<?php

use App\Models\EmpathyMap;
use App\Models\User;

beforeEach(function () {
    $this->user = User::factory()->create();
    $this->actingAs($this->user);
});

it('renders show page for own map', function () {
    $map = EmpathyMap::factory()->forUser($this->user)->create();

    $this->get(route('empathy-maps.show', $map))->assertOk();
});

it('returns 403 for other user map', function () {
    $otherUser = User::factory()->create();
    $map = EmpathyMap::factory()->forUser($otherUser)->create();

    $this->get(route('empathy-maps.show', $map))->assertForbidden();
});

it('displays persona name', function () {
    $map = EmpathyMap::factory()->forUser($this->user)->create([
        'persona_name' => 'Skeptischer Privatkunde',
    ]);

    $this->get(route('empathy-maps.show', $map))
        ->assertOk()
        ->assertSee('Skeptischer Privatkunde');
});
