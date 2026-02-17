<section class="w-full">
    @include('partials.settings-heading')

    <flux:heading class="sr-only">{{ __('Theme Settings') }}</flux:heading>

    <x-settings.layout :heading="__('Theme')" :subheading="__('Customize the accent and base colors of your application')">
        <div
            class="my-6 w-full space-y-8"
            x-data="{
                accent: @js($selectedAccent),
                base: @js($selectedBase),
                accents: @js($accents),
                bases: @js($bases),
                shades: [50, 100, 200, 300, 400, 500, 600, 700, 800, 900, 950],
                applyPreview() {
                    const root = document.documentElement;
                    if (this.accent && this.accents[this.accent]) {
                        const isDark = document.documentElement.classList.contains('dark');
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
                localStorage.setItem('venditorix-theme', JSON.stringify({
                    accent: detail.accent && accents[detail.accent] ? accents[detail.accent][document.documentElement.classList.contains('dark') ? 'dark' : 'light'] : null,
                    base: detail.base && detail.base !== 'zinc' ? Object.fromEntries(shades.map(s => ['--color-zinc-' + s, 'var(--color-' + detail.base + '-' + s + ')'])) : null,
                }));
            "
        >
            {{-- Accent Color --}}
            <div>
                <flux:heading size="sm">{{ __('Accent Color') }}</flux:heading>
                <flux:subheading size="sm" class="mb-3">{{ __('Choose the primary color for buttons and interactive elements') }}</flux:subheading>

                <div class="flex flex-wrap gap-2">
                    @foreach($accents as $key => $accent)
                        <button
                            type="button"
                            x-on:click="selectAccent('{{ $key }}')"
                            class="size-8 rounded-full border-2 transition-all hover:scale-110"
                            :class="accent === '{{ $key }}' ? 'border-zinc-900 dark:border-white ring-2 ring-offset-2 ring-zinc-900 dark:ring-white' : 'border-transparent'"
                            style="background-color: {{ $accent['swatch'] }}"
                            title="{{ $accent['label'] }}"
                        ></button>
                    @endforeach
                </div>

                <flux:text class="mt-2" variant="subtle">
                    {{ __('Selected:') }}
                    <span x-text="accent ? accents[accent]?.label : '{{ __('Default') }}'"></span>
                </flux:text>
            </div>

            {{-- Base Color --}}
            <div>
                <flux:heading size="sm">{{ __('Base Color') }}</flux:heading>
                <flux:subheading size="sm" class="mb-3">{{ __('Choose the gray tone for text, backgrounds and borders') }}</flux:subheading>

                <div class="flex flex-wrap gap-2">
                    @foreach($bases as $key => $baseColor)
                        <button
                            type="button"
                            x-on:click="selectBase('{{ $key }}')"
                            class="size-8 rounded-full border-2 transition-all hover:scale-110"
                            :class="base === '{{ $key }}' ? 'border-zinc-900 dark:border-white ring-2 ring-offset-2 ring-zinc-900 dark:ring-white' : 'border-transparent'"
                            style="background-color: {{ $baseColor['swatch'] }}"
                            title="{{ $baseColor['label'] }}"
                        ></button>
                    @endforeach
                </div>

                <flux:text class="mt-2" variant="subtle">
                    {{ __('Selected:') }}
                    <span x-text="base ? bases[base]?.label : '{{ __('Default') }}'"></span>
                </flux:text>
            </div>

            {{-- Actions --}}
            <div class="flex items-center gap-4">
                <flux:button variant="primary" wire:click="saveTheme">{{ __('Save') }}</flux:button>
                <flux:button variant="ghost" wire:click="resetTheme">{{ __('Reset to Default') }}</flux:button>

                <x-action-message class="me-3" on="theme-updated">
                    {{ __('Saved.') }}
                </x-action-message>
            </div>
        </div>
    </x-settings.layout>
</section>
