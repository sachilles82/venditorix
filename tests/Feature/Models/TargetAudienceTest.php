<?php

use App\Enums\AgeGroup;
use App\Enums\TargetAudienceRole;
use App\Models\TargetAudience;
use App\Models\User;

test('target audience belongs to a user', function () {
    $user = User::factory()->create();
    $ta = TargetAudience::factory()->forUser($user)->create();

    expect($ta->user)->toBeInstanceOf(User::class)
        ->and($ta->user->id)->toBe($user->id);
});

test('global target audience has no user', function () {
    $ta = TargetAudience::factory()->create(['user_id' => null]);

    expect($ta->user)->toBeNull();
});

test('availableFor scope returns global and user-owned target audiences', function () {
    $user = User::factory()->create();
    $otherUser = User::factory()->create();

    $global = TargetAudience::factory()->create(['name' => 'Global TA', 'user_id' => null]);
    $own = TargetAudience::factory()->forUser($user)->create(['name' => 'My TA']);
    $other = TargetAudience::factory()->forUser($otherUser)->create(['name' => 'Other TA']);

    $available = TargetAudience::availableFor($user)->pluck('name')->all();

    expect($available)
        ->toContain('Global TA')
        ->toContain('My TA')
        ->not->toContain('Other TA');
});

test('role is cast to TargetAudienceRole enum', function () {
    $ta = TargetAudience::factory()->create(['role' => TargetAudienceRole::Entscheider]);

    expect($ta->role)->toBe(TargetAudienceRole::Entscheider);
});

test('age_group is cast to AgeGroup enum', function () {
    $ta = TargetAudience::factory()->create(['age_group' => AgeGroup::From30To39]);

    expect($ta->age_group)->toBe(AgeGroup::From30To39);
});

test('unique constraint prevents duplicate name per user', function () {
    $user = User::factory()->create();
    TargetAudience::factory()->forUser($user)->create(['name' => 'Geschaeftsfuehrer']);

    TargetAudience::factory()->forUser($user)->create(['name' => 'Geschaeftsfuehrer']);
})->throws(\Illuminate\Database\UniqueConstraintViolationException::class);

test('same name allowed for different users', function () {
    $user1 = User::factory()->create();
    $user2 = User::factory()->create();

    TargetAudience::factory()->forUser($user1)->create(['name' => 'Geschaeftsfuehrer']);
    $ta2 = TargetAudience::factory()->forUser($user2)->create(['name' => 'Geschaeftsfuehrer']);

    expect($ta2)->toBeInstanceOf(TargetAudience::class);
});

test('same name allowed for global and user-owned', function () {
    TargetAudience::factory()->create(['name' => 'Geschaeftsfuehrer', 'user_id' => null]);
    $userTa = TargetAudience::factory()->create([
        'name' => 'Geschaeftsfuehrer',
        'user_id' => User::factory()->create()->id,
    ]);

    expect($userTa)->toBeInstanceOf(TargetAudience::class);
});
