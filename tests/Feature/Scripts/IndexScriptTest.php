<?php

use App\Models\Script;
use App\Models\User;

test('index page renders', function () {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->get(route('scripts.index'))
        ->assertOk();
});

test('index shows user scripts', function () {
    $user = User::factory()->create();
    $script = Script::factory()->create(['user_id' => $user->id, 'name' => 'Mein Script']);

    $this->actingAs($user)
        ->get(route('scripts.index'))
        ->assertSee('Mein Script');
});

test('index does not show other users scripts', function () {
    $user = User::factory()->create();
    $other = User::factory()->create();
    Script::factory()->create(['user_id' => $other->id, 'name' => 'Fremdes Script']);

    $this->actingAs($user)
        ->get(route('scripts.index'))
        ->assertDontSee('Fremdes Script');
});
