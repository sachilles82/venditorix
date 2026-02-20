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

test('user can save base as accent', function () {
    $user = User::factory()->create();

    $this->actingAs($user);

    Livewire::test(Theme::class)
        ->set('selectedAccent', 'base')
        ->set('selectedBase', 'slate')
        ->call('saveTheme')
        ->assertHasNoErrors()
        ->assertDispatched('theme-updated');

    $user->refresh();

    expect($user->theme_accent)->toBe('base');
    expect($user->theme_base)->toBe('slate');
});

test('theme injector resolves base accent to current base gray', function () {
    $user = User::factory()->withTheme('base', 'slate')->create();

    $this->actingAs($user);

    $component = new \App\View\Components\ThemeInjector;

    expect($component->accentVarsLight)->toBe([
        '--color-accent' => 'var(--color-slate-800)',
        '--color-accent-content' => 'var(--color-slate-800)',
        '--color-accent-foreground' => 'var(--color-white)',
    ]);
    expect($component->accentVarsDark)->toBe([
        '--color-accent' => 'var(--color-white)',
        '--color-accent-content' => 'var(--color-white)',
        '--color-accent-foreground' => 'var(--color-slate-800)',
    ]);
});

test('theme injector resolves base accent to zinc when no base selected', function () {
    $user = User::factory()->withTheme('base', null)->create();

    $this->actingAs($user);

    $component = new \App\View\Components\ThemeInjector;

    expect($component->accentVarsLight)->toBe([
        '--color-accent' => 'var(--color-zinc-800)',
        '--color-accent-content' => 'var(--color-zinc-800)',
        '--color-accent-foreground' => 'var(--color-white)',
    ]);
});

test('unauthenticated users cannot access theme settings', function () {
    $this->get('/settings/theme')->assertRedirect('/login');
});
