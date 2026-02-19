<?php

use App\Enums\ScriptStatus;
use App\Models\Belief;
use App\Models\Script;
use App\Models\User;

test('script belongs to a user', function () {
    $script = Script::factory()->create();

    expect($script->user)->toBeInstanceOf(User::class);
});

test('script casts status to enum', function () {
    $script = Script::factory()->create();

    expect($script->status)->toBeInstanceOf(ScriptStatus::class);
});

test('script has many beliefs through pivot', function () {
    $script = Script::factory()->create();
    $beliefs = Belief::factory()->count(2)->create();
    $script->beliefs()->attach($beliefs);

    expect($script->beliefs)->toHaveCount(2);
});

test('user has many scripts', function () {
    $user = User::factory()->create();
    Script::factory()->count(3)->create(['user_id' => $user->id]);

    expect($user->scripts)->toHaveCount(3);
});
