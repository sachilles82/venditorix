<?php

use App\Livewire\Settings\Theme;
use App\Models\User;
use Livewire\Livewire;

test('theme settings page is displayed', function () {
    $this->actingAs(User::factory()->create());

    $this->get('/settings/theme')->assertOk();
});

test('theme page shows accent and base color options', function () {
    $this->actingAs(User::factory()->create());

    $this->get('/settings/theme')
        ->assertSee('Accent')
        ->assertSee('Base');
});

test('user can save theme preferences', function () {
    $user = User::factory()->create();

    $this->actingAs($user);

    Livewire::test(Theme::class)
        ->set('selectedAccent', 'blue')
        ->set('selectedBase', 'slate')
        ->call('saveTheme')
        ->assertHasNoErrors()
        ->assertDispatched('theme-updated');

    $user->refresh();

    expect($user->theme_accent)->toBe('blue');
    expect($user->theme_base)->toBe('slate');
});

test('user can reset theme to default', function () {
    $user = User::factory()->withTheme('blue', 'slate')->create();

    $this->actingAs($user);

    Livewire::test(Theme::class)
        ->call('resetTheme')
        ->assertDispatched('theme-updated');

    $user->refresh();

    expect($user->theme_accent)->toBeNull();
    expect($user->theme_base)->toBeNull();
});

test('theme rejects invalid accent color', function () {
    $user = User::factory()->create();

    $this->actingAs($user);

    Livewire::test(Theme::class)
        ->set('selectedAccent', 'neon-rainbow')
        ->call('saveTheme')
        ->assertHasErrors(['selectedAccent']);
});

test('theme rejects invalid base color', function () {
    $user = User::factory()->create();

    $this->actingAs($user);

    Livewire::test(Theme::class)
        ->set('selectedBase', 'neon-rainbow')
        ->call('saveTheme')
        ->assertHasErrors(['selectedBase']);
});

test('theme page loads current user theme', function () {
    $user = User::factory()->withTheme('rose', 'stone')->create();

    $this->actingAs($user);

    Livewire::test(Theme::class)
        ->assertSet('selectedAccent', 'rose')
        ->assertSet('selectedBase', 'stone');
});

test('unauthenticated users cannot access theme settings', function () {
    $this->get('/settings/theme')->assertRedirect('/login');
});
