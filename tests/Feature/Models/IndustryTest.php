<?php

use App\Models\Industry;
use App\Models\User;

test('industry belongs to a user', function () {
    $user = User::factory()->create();
    $industry = Industry::factory()->forUser($user)->create();

    expect($industry->user)->toBeInstanceOf(User::class)
        ->and($industry->user->id)->toBe($user->id);
});

test('global industry has no user', function () {
    $industry = Industry::factory()->create(['user_id' => null]);

    expect($industry->user)->toBeNull();
});

test('availableFor scope returns global and user-owned industries', function () {
    $user = User::factory()->create();
    $otherUser = User::factory()->create();

    $global = Industry::factory()->create(['name' => 'Global Industry', 'user_id' => null]);
    $own = Industry::factory()->forUser($user)->create(['name' => 'My Industry']);
    $other = Industry::factory()->forUser($otherUser)->create(['name' => 'Other Industry']);

    $available = Industry::availableFor($user)->pluck('name')->all();

    expect($available)
        ->toContain('Global Industry')
        ->toContain('My Industry')
        ->not->toContain('Other Industry');
});

test('unique constraint prevents duplicate name per user', function () {
    $user = User::factory()->create();
    Industry::factory()->forUser($user)->create(['name' => 'Versicherung']);

    Industry::factory()->forUser($user)->create(['name' => 'Versicherung']);
})->throws(\Illuminate\Database\UniqueConstraintViolationException::class);

test('same name allowed for different users', function () {
    $user1 = User::factory()->create();
    $user2 = User::factory()->create();

    Industry::factory()->forUser($user1)->create(['name' => 'Versicherung']);
    $industry2 = Industry::factory()->forUser($user2)->create(['name' => 'Versicherung']);

    expect($industry2)->toBeInstanceOf(Industry::class);
});

test('same name allowed for global and user-owned', function () {
    Industry::factory()->create(['name' => 'Versicherung', 'user_id' => null]);
    $userIndustry = Industry::factory()->create([
        'name' => 'Versicherung',
        'user_id' => User::factory()->create()->id,
    ]);

    expect($userIndustry)->toBeInstanceOf(Industry::class);
});

test('user has many industries', function () {
    $user = User::factory()->create();
    Industry::factory()->forUser($user)->create(['name' => 'Versicherung']);
    Industry::factory()->forUser($user)->create(['name' => 'Immobilien']);

    expect($user->industries)->toHaveCount(2);
});
