<?php

use App\Models\User;

test('guests cannot access script routes', function () {
    $this->get(route('scripts.index'))->assertRedirect(route('login'));
    $this->get(route('scripts.create'))->assertRedirect(route('login'));
});

test('authenticated users can access scripts index', function () {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->get(route('scripts.index'))
        ->assertOk();
});

test('authenticated users can access scripts create', function () {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->get(route('scripts.create'))
        ->assertOk();
});
