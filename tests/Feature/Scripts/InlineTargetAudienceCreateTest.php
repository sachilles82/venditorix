<?php

use App\Models\TargetAudience;
use App\Models\User;
use Livewire\Livewire;

beforeEach(function () {
    $this->user = User::factory()->create();
    $this->actingAs($this->user);
});

test('user can create a target audience inline', function () {
    Livewire::test(\App\Livewire\Scripts\Create::class)
        ->set('newTargetAudienceName', 'Meine Zielgruppe')
        ->set('newTargetAudienceRole', 'entscheider')
        ->set('newTargetAudienceAgeGroup', '30-39')
        ->call('createTargetAudience')
        ->assertHasNoErrors();

    expect(TargetAudience::where('name', 'Meine Zielgruppe')->where('user_id', $this->user->id)->exists())->toBeTrue();
});

test('inline create sets targetAudienceId to new target audience', function () {
    Livewire::test(\App\Livewire\Scripts\Create::class)
        ->set('newTargetAudienceName', 'Neue Zielgruppe')
        ->set('newTargetAudienceRole', 'beeinflusser')
        ->set('newTargetAudienceAgeGroup', '40-49')
        ->call('createTargetAudience')
        ->assertSet('targetAudienceId', TargetAudience::where('name', 'Neue Zielgruppe')->first()->id)
        ->assertSet('newTargetAudienceName', '')
        ->assertSet('newTargetAudienceRole', 'entscheider')
        ->assertSet('newTargetAudienceAgeGroup', '30-39')
        ->assertSet('newTargetAudienceDescription', '');
});

test('inline create reuses existing user target audience', function () {
    $existing = TargetAudience::factory()->forUser($this->user)->create(['name' => 'Geschaeftsfuehrer']);

    Livewire::test(\App\Livewire\Scripts\Create::class)
        ->set('newTargetAudienceName', 'Geschaeftsfuehrer')
        ->call('createTargetAudience')
        ->assertSet('targetAudienceId', $existing->id);

    expect(TargetAudience::where('name', 'Geschaeftsfuehrer')->where('user_id', $this->user->id)->count())->toBe(1);
});

test('inline create saves role and age group', function () {
    Livewire::test(\App\Livewire\Scripts\Create::class)
        ->set('newTargetAudienceName', 'Test Persona')
        ->set('newTargetAudienceRole', 'nutzer')
        ->set('newTargetAudienceAgeGroup', '50-59')
        ->set('newTargetAudienceDescription', 'Eine Beschreibung')
        ->call('createTargetAudience')
        ->assertHasNoErrors();

    $ta = TargetAudience::where('name', 'Test Persona')->first();
    expect($ta->role->value)->toBe('nutzer')
        ->and($ta->age_group->value)->toBe('50-59')
        ->and($ta->description)->toBe('Eine Beschreibung');
});

test('targetAudiences computed shows global and user-owned target audiences', function () {
    $global = TargetAudience::factory()->create(['name' => 'Global', 'user_id' => null]);
    $own = TargetAudience::factory()->forUser($this->user)->create(['name' => 'Eigene']);
    $other = TargetAudience::factory()->forUser(User::factory()->create())->create(['name' => 'Andere']);

    $component = Livewire::test(\App\Livewire\Scripts\Create::class);

    $audiences = $component->instance()->targetAudiences;
    $names = collect($audiences)->pluck('name')->all();

    expect($names)
        ->toContain('Global')
        ->toContain('Eigene')
        ->not->toContain('Andere');
});

test('inline create validates name is required', function () {
    Livewire::test(\App\Livewire\Scripts\Create::class)
        ->set('newTargetAudienceName', '')
        ->call('createTargetAudience')
        ->assertHasErrors(['newTargetAudienceName']);
});
