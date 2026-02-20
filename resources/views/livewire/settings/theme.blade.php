<section class="w-full">
    @include('partials.settings-heading')

    <flux:heading class="sr-only">{{ __('Theme Settings') }}</flux:heading>

    <x-settings.layout :heading="__('Theme')" :subheading="__('Customize the accent and base colors of your application')">
        <div
            class="my-6 w-full space-y-6"
            x-data="{
                accent: @js($selectedAccent),
                base: @js($selectedBase),
                accents: @js($accents),
                bases: @js($bases),
                grayAccents: @js($grayAccents),
                shades: [50, 100, 200, 300, 400, 500, 600, 700, 800, 900, 950],
                applyPreview() {
                    const root = document.documentElement;
                    const isDark = root.classList.contains('dark');

                    if (this.accent === 'base') {
                        const grayKey = this.base || 'zinc';
                        const vars = isDark ? this.grayAccents[grayKey].dark : this.grayAccents[grayKey].light;
                        Object.entries(vars).forEach(([prop, value]) => root.style.setProperty(prop, value));
                    } else if (this.accent && this.accents[this.accent]?.light) {
                        const vars = isDark ? this.accents[this.accent].dark : this.accents[this.accent].light;
                        Object.entries(vars).forEach(([prop, value]) => root.style.setProperty(prop, value));
                    } else {
                        root.style.removeProperty('--color-accent');
                        root.style.removeProperty('--color-accent-content');
                        root.style.removeProperty('--color-accent-foreground');
                    }

                    if (this.base && this.base !== 'zinc') {
                        this.shades.forEach(shade => {
                            root.style.setProperty('--color-zinc-' + shade, 'var(--color-' + this.base + '-' + shade + ')');
                        });
                    } else {
                        this.shades.forEach(shade => root.style.removeProperty('--color-zinc-' + shade));
                    }
                },
                selectAccent(key) {
                    this.accent = key;
                    $wire.set('selectedAccent', key);
                    this.applyPreview();
                },
                selectBase(key) {
                    this.base = key;
                    $wire.set('selectedBase', key);
                    this.applyPreview();
                }
            }"
            x-init="applyPreview()"
            @theme-updated.window="
                const detail = $event.detail;
                let accentVars = null;
                if (detail.accent === 'base') {
                    const grayKey = detail.base || 'zinc';
                    accentVars = grayAccents[grayKey][document.documentElement.classList.contains('dark') ? 'dark' : 'light'];
                } else if (detail.accent && accents[detail.accent]?.light) {
                    accentVars = accents[detail.accent][document.documentElement.classList.contains('dark') ? 'dark' : 'light'];
                }
                localStorage.setItem('venditorix-theme', JSON.stringify({
                    accent: accentVars,
                    base: detail.base && detail.base !== 'zinc' ? Object.fromEntries(shades.map(s => ['--color-zinc-' + s, 'var(--color-' + detail.base + '-' + s + ')'])) : null,
                }));
            "
        >
            {{-- Accent Color --}}
            <flux:card class="space-y-4">
                <div class="flex items-start justify-between gap-4">
                    <div>
                        <flux:heading size="sm">{{ __('Accent Color') }}</flux:heading>
                        <flux:subheading size="sm">{{ __('Buttons, links and interactive elements') }}</flux:subheading>
                    </div>
                    <flux:badge size="sm" color="zinc" x-show="accent" x-cloak>
                        <span
                            class="inline-block size-2.5 rounded-full"
                            :style="accent === 'base'
                                ? 'background-color: ' + (bases[base]?.swatch || '#71717a')
                                : (accent && accents[accent]?.swatch ? 'background-color: ' + accents[accent].swatch : '')"
                        ></span>
                        <span x-text="accent === 'base' ? 'Base' : accents[accent]?.label"></span>
                    </flux:badge>
                </div>

                <div class="flex flex-wrap gap-2.5">
                    {{-- Base accent option --}}
                    <flux:tooltip content="{{ __('Base') }}" position="top">
                        <button
                            type="button"
                            x-on:click="selectAccent('base')"
                            class="relative size-8 cursor-pointer rounded-full shadow-sm ring-1 ring-black/10 transition-all duration-150 hover:scale-110 hover:shadow-md focus:outline-none dark:ring-white/15 bg-white dark:bg-zinc-800"
                            :class="accent === 'base' ? 'ring-2 ring-offset-2 ring-zinc-900 dark:ring-white dark:ring-offset-zinc-900' : ''"
                        >
                            <span
                                class="absolute inset-0 flex items-center justify-center transition-all duration-150"
                                :class="accent === 'base' ? 'opacity-100 scale-100' : 'opacity-0 scale-75'"
                            >
                                <svg class="size-3.5 text-zinc-900 dark:text-white drop-shadow" viewBox="0 0 16 16" fill="none">
                                    <path d="M4 8.5L6.5 11L12 5" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>
                                </svg>
                            </span>
                        </button>
                    </flux:tooltip>

                    @foreach($accents as $key => $accent)
                        @if($key === 'base') @continue @endif
                        <flux:tooltip content="{{ $accent['label'] }}" position="top">
                            <button
                                type="button"
                                x-on:click="selectAccent('{{ $key }}')"
                                class="relative size-8 cursor-pointer rounded-full shadow-sm ring-1 ring-black/10 transition-all duration-150 hover:scale-110 hover:shadow-md focus:outline-none dark:ring-white/15"
                                :class="accent === '{{ $key }}' ? 'ring-2 ring-offset-2 ring-zinc-900 dark:ring-white dark:ring-offset-zinc-900' : ''"
                                style="background-color: {{ $accent['swatch'] }}"
                            >
                                <span
                                    class="absolute inset-0 flex items-center justify-center transition-all duration-150"
                                    :class="accent === '{{ $key }}' ? 'opacity-100 scale-100' : 'opacity-0 scale-75'"
                                >
                                    <svg class="size-3.5 text-white drop-shadow" viewBox="0 0 16 16" fill="none">
                                        <path d="M4 8.5L6.5 11L12 5" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>
                                    </svg>
                                </span>
                            </button>
                        </flux:tooltip>
                    @endforeach
                </div>
            </flux:card>

            {{-- Base Color --}}
            <flux:card class="space-y-4">
                <div class="flex items-start justify-between gap-4">
                    <div>
                        <flux:heading size="sm">{{ __('Base Color') }}</flux:heading>
                        <flux:subheading size="sm">{{ __('Text, backgrounds and borders') }}</flux:subheading>
                    </div>
                    <flux:badge size="sm" color="zinc" x-show="base" x-cloak>
                        <span
                            class="inline-block size-2.5 rounded-full"
                            :style="base ? 'background-color: ' + bases[base]?.swatch : ''"
                        ></span>
                        <span x-text="bases[base]?.label"></span>
                    </flux:badge>
                </div>

                <div class="flex flex-wrap gap-2">
                    @foreach($bases as $key => $baseColor)
                        <button
                            type="button"
                            x-on:click="selectBase('{{ $key }}')"
                            class="flex cursor-pointer items-center gap-2 rounded-lg border px-3 py-2 transition-all duration-150 focus:outline-none"
                            :class="base === '{{ $key }}'
                                ? 'border-zinc-900 bg-zinc-100 dark:border-white dark:bg-zinc-700/50'
                                : 'border-zinc-200 hover:border-zinc-400 dark:border-zinc-700 dark:hover:border-zinc-500'"
                        >
                            <span class="size-5 rounded-full ring-1 ring-black/10 dark:ring-white/15" style="background-color: {{ $baseColor['swatch'] }}"></span>
                            <span
                                class="text-sm font-medium"
                                :class="base === '{{ $key }}'
                                    ? 'text-zinc-900 dark:text-white'
                                    : 'text-zinc-600 dark:text-zinc-400'"
                            >{{ $baseColor['label'] }}</span>
                        </button>
                    @endforeach
                </div>
            </flux:card>

            {{-- Live Preview --}}
            <flux:card class="space-y-3 border-dashed">
                <div class="flex items-center gap-2">
                    <span class="relative flex size-2">
                        <span class="absolute inline-flex h-full w-full animate-ping rounded-full bg-emerald-400 opacity-75"></span>
                        <span class="relative inline-flex size-2 rounded-full bg-emerald-500"></span>
                    </span>
                    <flux:text size="sm" class="font-medium uppercase tracking-wide">{{ __('Live Preview') }}</flux:text>
                </div>
                <div class="flex flex-wrap items-center gap-2">
                    <flux:button variant="primary" size="sm" disabled>{{ __('Primary') }}</flux:button>
                    <flux:button size="sm" disabled>{{ __('Secondary') }}</flux:button>
                    <span class="text-sm font-medium text-accent-content underline decoration-accent-content/30 underline-offset-2">{{ __('Link') }}</span>
                    <flux:badge color="accent">{{ __('Badge') }}</flux:badge>
                </div>
            </flux:card>

            {{-- Actions --}}
            <div class="flex items-center gap-3">
                <flux:button variant="primary" wire:click="saveTheme">{{ __('Save preferences') }}</flux:button>
                <flux:button variant="ghost" wire:click="resetTheme">{{ __('Reset') }}</flux:button>

                <x-action-message class="me-3" on="theme-updated">
                    {{ __('Saved.') }}
                </x-action-message>
            </div>
        </div>
    </x-settings.layout>
</section>
