<?php

use App\Models\Script;
use App\Models\ScriptStage;
use App\Models\User;

test('cockpit page renders for script owner', function () {
    $user = User::factory()->create();
    $script = Script::factory()->create(['user_id' => $user->id]);

    $this->actingAs($user)
        ->get(route('scripts.show', $script))
        ->assertOk()
        ->assertSee($script->name);
});

test('cockpit shows stage 1 card', function () {
    $user = User::factory()->create();
    $script = Script::factory()->complete()->create(['user_id' => $user->id]);
    ScriptStage::factory()->generated()->create([
        'script_id' => $script->id,
        'stage_number' => 1,
        'name' => 'Aufwärmphase und Vertrauensaufbau',
    ]);

    $this->actingAs($user)
        ->get(route('scripts.show', $script))
        ->assertSee('Aufwärmphase');
});

test('cockpit denies access to other users', function () {
    $user = User::factory()->create();
    $other = User::factory()->create();
    $script = Script::factory()->create(['user_id' => $other->id]);

    $this->actingAs($user)
        ->get(route('scripts.show', $script))
        ->assertForbidden();
});
