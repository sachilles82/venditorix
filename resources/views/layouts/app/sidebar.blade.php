<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="dark">
    <head>
        @include('partials.head')
    </head>
    <body class="min-h-screen bg-white dark:bg-zinc-800">
        <flux:sidebar sticky collapsible class="border-e border-zinc-200 bg-zinc-50 dark:border-zinc-700 dark:bg-zinc-900">
            <flux:sidebar.header>
                <x-app-logo :sidebar="true" href="{{ route('dashboard') }}" wire:navigate />
                <flux:sidebar.collapse class="in-data-flux-sidebar-on-desktop:not-in-data-flux-sidebar-collapsed-desktop:-mr-2" />
            </flux:sidebar.header>

            <flux:sidebar.nav>
                <flux:sidebar.item icon="home" :href="route('dashboard')" :current="request()->routeIs('dashboard')" wire:navigate>
                    {{ __('Dashboard') }}
                </flux:sidebar.item>
                <flux:sidebar.item icon="document-text" :href="route('scripts.index')" :current="request()->routeIs('scripts.*')" wire:navigate>
                    {{ __('Meine Scripts') }}
                </flux:sidebar.item>
                <flux:sidebar.item icon="beaker" :href="route('benchmarks.index')" :current="request()->routeIs('benchmarks.*')" wire:navigate>
                    {{ __('Benchmarks') }}
                </flux:sidebar.item>
                <flux:sidebar.item icon="heart" :href="route('empathy-maps.index')" :current="request()->routeIs('empathy-maps.*')" wire:navigate>
                    {{ __('Empathy Maps') }}
                </flux:sidebar.item>
                <flux:sidebar.item icon="cpu-chip" :href="route('ai-providers.edit')" :current="request()->routeIs('ai-providers.*')" wire:navigate>
                    {{ __('AI Providers') }}
                </flux:sidebar.item>
                <flux:sidebar.item icon="map" :href="route('workflow')" :current="request()->routeIs('workflow')" wire:navigate>
                    {{ __('Workflow') }}
                </flux:sidebar.item>
            </flux:sidebar.nav>

            <flux:spacer />

            <flux:sidebar.nav>
                <div class="px-3 py-1">
                    <flux:radio.group x-data variant="segmented" size="sm" x-model="$flux.appearance">
                        <flux:radio value="light" icon="sun" />
                        <flux:radio value="dark" icon="moon" />
                        <flux:radio value="system" icon="computer-desktop" />
                    </flux:radio.group>
                </div>

                <flux:modal.trigger name="theme-picker">
                    <flux:sidebar.item icon="swatch" tooltip="Theme">
                        {{ __('Theme') }}
                    </flux:sidebar.item>
                </flux:modal.trigger>
            </flux:sidebar.nav>

            <flux:sidebar.nav>
                <flux:sidebar.item icon="folder-git-2" href="https://github.com/laravel/livewire-starter-kit" target="_blank">
                    {{ __('Repository') }}
                </flux:sidebar.item>

                <flux:sidebar.item icon="book-open-text" href="https://laravel.com/docs/starter-kits#livewire" target="_blank">
                    {{ __('Documentation') }}
                </flux:sidebar.item>
            </flux:sidebar.nav>

            <x-desktop-user-menu class="hidden lg:block" :name="auth()->user()->name" />
        </flux:sidebar>

        <flux:modal name="theme-picker" class="md:w-96">
            @livewire('sidebar-theme-picker')
        </flux:modal>

        <!-- Mobile User Menu -->
        <flux:header class="lg:hidden">
            <flux:sidebar.toggle class="lg:hidden" icon="bars-2" inset="left" />

            <flux:spacer />

            <flux:dropdown position="top" align="end">
                <flux:profile
                    :initials="auth()->user()->initials()"
                    icon-trailing="chevron-down"
                />

                <flux:menu>
                    <flux:menu.radio.group>
                        <div class="p-0 text-sm font-normal">
                            <div class="flex items-center gap-2 px-1 py-1.5 text-start text-sm">
                                <flux:avatar
                                    :name="auth()->user()->name"
                                    :initials="auth()->user()->initials()"
                                />

                                <div class="grid flex-1 text-start text-sm leading-tight">
                                    <flux:heading class="truncate">{{ auth()->user()->name }}</flux:heading>
                                    <flux:text class="truncate">{{ auth()->user()->email }}</flux:text>
                                </div>
                            </div>
                        </div>
                    </flux:menu.radio.group>

                    <flux:menu.separator />

                    <flux:menu.radio.group>
                        <div class="px-1 py-1.5">
                            <flux:radio.group x-data variant="segmented" size="sm" x-model="$flux.appearance">
                                <flux:radio value="light" icon="sun" />
                                <flux:radio value="dark" icon="moon" />
                                <flux:radio value="system" icon="computer-desktop" />
                            </flux:radio.group>
                        </div>
                        <flux:modal.trigger name="theme-picker">
                            <flux:menu.item icon="swatch">
                                {{ __('Theme') }}
                            </flux:menu.item>
                        </flux:modal.trigger>
                    </flux:menu.radio.group>

                    <flux:menu.separator />

                    <flux:menu.radio.group>
                        <flux:menu.item :href="route('profile.edit')" icon="cog" wire:navigate>
                            {{ __('Settings') }}
                        </flux:menu.item>
                    </flux:menu.radio.group>

                    <flux:menu.separator />

                    <form method="POST" action="{{ route('logout') }}" class="w-full">
                        @csrf
                        <flux:menu.item
                            as="button"
                            type="submit"
                            icon="arrow-right-start-on-rectangle"
                            class="w-full cursor-pointer"
                            data-test="logout-button"
                        >
                            {{ __('Log Out') }}
                        </flux:menu.item>
                    </form>
                </flux:menu>
            </flux:dropdown>
        </flux:header>

        {{ $slot }}

        <flux:toast />

        @fluxScripts
    </body>
</html>
