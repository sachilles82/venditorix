<?php

use App\Enums\ScriptStatus;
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

test('script casts customer concerns to array', function () {
    $script = Script::factory()->create([
        'customer_concerns' => ['Zu teuer', 'Nur Provision'],
    ]);
    $script->refresh();

    expect($script->customer_concerns)->toBeArray()->toHaveCount(2);
});

test('user has many scripts', function () {
    $user = User::factory()->create();
    Script::factory()->count(3)->create(['user_id' => $user->id]);

    expect($user->scripts)->toHaveCount(3);
});
