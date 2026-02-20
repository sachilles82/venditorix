<?php

use App\Livewire\SidebarThemePicker;
use App\Models\User;
use Livewire\Livewire;

test('sidebar theme picker loads current user theme', function () {
    $user = User::factory()->withTheme('rose', 'stone')->create();

    $this->actingAs($user);

    Livewire::test(SidebarThemePicker::class)
        ->assertSet('selectedAccent', 'rose')
        ->assertSet('selectedBase', 'stone');
});

test('sidebar theme picker can save theme preferences', function () {
    $user = User::factory()->create();

    $this->actingAs($user);

    Livewire::test(SidebarThemePicker::class)
        ->set('selectedAccent', 'blue')
        ->set('selectedBase', 'slate')
        ->call('saveTheme')
        ->assertHasNoErrors()
        ->assertDispatched('theme-updated');

    $user->refresh();

    expect($user->theme_accent)->toBe('blue');
    expect($user->theme_base)->toBe('slate');
});

test('sidebar theme picker can reset theme to default', function () {
    $user = User::factory()->withTheme('blue', 'slate')->create();

    $this->actingAs($user);

    Livewire::test(SidebarThemePicker::class)
        ->call('resetTheme')
        ->assertDispatched('theme-updated');

    $user->refresh();

    expect($user->theme_accent)->toBeNull();
    expect($user->theme_base)->toBeNull();
});

test('sidebar theme picker can save base as accent', function () {
    $user = User::factory()->create();

    $this->actingAs($user);

    Livewire::test(SidebarThemePicker::class)
        ->set('selectedAccent', 'base')
        ->set('selectedBase', 'slate')
        ->call('saveTheme')
        ->assertHasNoErrors()
        ->assertDispatched('theme-updated');

    $user->refresh();

    expect($user->theme_accent)->toBe('base');
    expect($user->theme_base)->toBe('slate');
});

test('sidebar theme picker rejects invalid accent color', function () {
    $user = User::factory()->create();

    $this->actingAs($user);

    Livewire::test(SidebarThemePicker::class)
        ->set('selectedAccent', 'neon-rainbow')
        ->call('saveTheme')
        ->assertHasErrors(['selectedAccent']);
});

test('sidebar theme picker rejects invalid base color', function () {
    $user = User::factory()->create();

    $this->actingAs($user);

    Livewire::test(SidebarThemePicker::class)
        ->set('selectedBase', 'neon-rainbow')
        ->call('saveTheme')
        ->assertHasErrors(['selectedBase']);
});
