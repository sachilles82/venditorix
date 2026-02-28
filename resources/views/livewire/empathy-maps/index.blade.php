<div>
    {{-- Page Header --}}
    <div class="flex items-start justify-between gap-4">
        <div class="flex items-start gap-4">
            <div class="flex size-12 shrink-0 items-center justify-center rounded-xl bg-zinc-900 dark:bg-zinc-100">
                <flux:icon.heart class="size-6 text-white dark:text-zinc-900" />
            </div>
            <div class="min-w-0">
                <div class="flex items-center gap-3">
                    <flux:heading size="xl">{{ __('Empathy Maps') }}</flux:heading>
                    @if($this->maps->isNotEmpty())
                        <flux:badge color="zinc" size="sm">{{ $this->maps->count() }}</flux:badge>
                    @endif
                </div>
                <flux:text class="mt-1">{{ __('Erstellen und verwalten Sie Ihre Kunden-Empathy-Maps.') }}</flux:text>
            </div>
        </div>

        <flux:button variant="primary" :href="route('empathy-maps.create')" wire:navigate icon="plus">
            {{ __('Neue Map') }}
        </flux:button>
    </div>

    {{-- Tabs --}}
    <div class="mt-8">
        <flux:tabs wire:model="tab">
            <flux:tab name="maps">{{ __('Meine Maps') }}</flux:tab>
            <flux:tab name="templates">{{ __('Templates') }}</flux:tab>
        </flux:tabs>

        <div class="mt-6">
            {{-- Maps Tab --}}
            <div x-show="$wire.tab === 'maps'">
                @if($this->maps->isEmpty())
                    <div class="flex flex-col items-center justify-center rounded-xl border-2 border-dashed border-zinc-300 p-12 text-center dark:border-zinc-700">
                        <flux:icon.heart class="mb-4 size-12 text-zinc-400 dark:text-zinc-600" />
                        <flux:heading size="lg">{{ __('Noch keine Empathy Maps') }}</flux:heading>
                        <flux:text class="mt-2 max-w-sm">{{ __('Erstellen Sie Ihre erste Kunden-Empathy-Map, um tiefere Einblicke in das Verhalten und die Bedürfnisse Ihrer Zielgruppe zu gewinnen.') }}</flux:text>
                        <flux:button variant="primary" :href="route('empathy-maps.create')" wire:navigate icon="plus" class="mt-6">
                            {{ __('Erste Map erstellen') }}
                        </flux:button>
                    </div>
                @else
                    <ul role="list" class="grid gap-5 sm:grid-cols-2 lg:grid-cols-3">
                        @foreach($this->maps as $map)
                            <li wire:key="map-{{ $map->id }}" class="group relative rounded-xl border border-zinc-200 bg-white p-5 transition-shadow hover:shadow-md dark:border-zinc-700 dark:bg-zinc-800">
                                <div class="mb-3 flex items-start justify-between">
                                    <div class="min-w-0 flex-1">
                                        <flux:heading size="lg" class="truncate">{{ $map->persona_name }}</flux:heading>
                                        <flux:text class="mt-0.5 truncate text-sm">{{ $map->name }}</flux:text>
                                    </div>
                                    <flux:badge size="sm" color="zinc">{{ $map->buying_stage?->label() }}</flux:badge>
                                </div>

                                @if($map->product || $map->market)
                                    <div class="mb-3 flex flex-wrap gap-2 text-sm text-zinc-500 dark:text-zinc-400">
                                        @if($map->product)
                                            <span>{{ $map->product }}</span>
                                        @endif
                                        @if($map->product && $map->market)
                                            <span>&middot;</span>
                                        @endif
                                        @if($map->market)
                                            <span>{{ $map->market }}</span>
                                        @endif
                                    </div>
                                @endif

                                <div class="flex items-center gap-4 text-xs text-zinc-400 dark:text-zinc-500">
                                    <span>{{ $map->updated_at->diffForHumans() }}</span>
                                </div>

                                <div class="mt-4 flex gap-2">
                                    <flux:button size="sm" :href="route('empathy-maps.show', $map)" wire:navigate icon="eye">
                                        {{ __('Anzeigen') }}
                                    </flux:button>
                                    <flux:button size="sm" variant="ghost" :href="route('empathy-maps.edit', $map)" wire:navigate icon="pencil-square">
                                        {{ __('Bearbeiten') }}
                                    </flux:button>
                                    <flux:button
                                        size="sm"
                                        variant="ghost"
                                        icon="clipboard-document"
                                        x-data="{ copied: false }"
                                        x-on:click="
                                            const text = JSON.stringify(@js($map->toExportArray()), null, 2);
                                            const ta = document.createElement('textarea');
                                            ta.value = text;
                                            ta.style.position = 'fixed';
                                            ta.style.left = '-9999px';
                                            document.body.appendChild(ta);
                                            ta.select();
                                            document.execCommand('copy');
                                            document.body.removeChild(ta);
                                            copied = true;
                                            setTimeout(() => copied = false, 2000);
                                        "
                                    >
                                        <span x-text="copied ? '{{ __('Kopiert!') }}' : '{{ __('JSON') }}'"></span>
                                    </flux:button>
                                    <flux:spacer />
                                    <flux:button size="sm" variant="ghost" icon="trash" wire:click="delete({{ $map->id }})" wire:confirm="{{ __('Diese Empathy Map wirklich löschen?') }}" />
                                </div>
                            </li>
                        @endforeach
                    </ul>
                @endif
            </div>

            {{-- Templates Tab --}}
            <div x-show="$wire.tab === 'templates'">
                @if($this->templates->isEmpty())
                    <div class="flex flex-col items-center justify-center rounded-xl border-2 border-dashed border-zinc-300 p-12 text-center dark:border-zinc-700">
                        <flux:icon.document-duplicate class="mb-4 size-12 text-zinc-400 dark:text-zinc-600" />
                        <flux:heading size="lg">{{ __('Keine Templates vorhanden') }}</flux:heading>
                        <flux:text class="mt-2 max-w-sm">{{ __('Templates erscheinen hier, wenn Sie eine Map als Template speichern oder wenn vordefinierte Templates geladen werden.') }}</flux:text>
                    </div>
                @else
                    <ul role="list" class="grid gap-5 sm:grid-cols-2 lg:grid-cols-3">
                        @foreach($this->templates as $template)
                            <li wire:key="template-{{ $template->id }}" class="group relative rounded-xl border border-zinc-200 bg-white p-5 transition-shadow hover:shadow-md dark:border-zinc-700 dark:bg-zinc-800">
                                <div class="mb-3 flex items-start justify-between">
                                    <div class="min-w-0 flex-1">
                                        <flux:heading size="lg" class="truncate">{{ $template->persona_name }}</flux:heading>
                                        <flux:text class="mt-0.5 truncate text-sm">{{ $template->name }}</flux:text>
                                    </div>
                                    @if($template->template_key)
                                        <flux:badge size="sm" color="blue">{{ __('Vordefiniert') }}</flux:badge>
                                    @else
                                        <flux:badge size="sm" color="green">{{ __('Eigenes') }}</flux:badge>
                                    @endif
                                </div>

                                @if($template->product || $template->market)
                                    <div class="mb-3 flex flex-wrap gap-2 text-sm text-zinc-500 dark:text-zinc-400">
                                        @if($template->product)
                                            <span>{{ $template->product }}</span>
                                        @endif
                                        @if($template->product && $template->market)
                                            <span>&middot;</span>
                                        @endif
                                        @if($template->market)
                                            <span>{{ $template->market }}</span>
                                        @endif
                                    </div>
                                @endif

                                <div class="mt-4 flex gap-2">
                                    <flux:button size="sm" variant="primary" :href="route('empathy-maps.create', ['template' => $template->id])" wire:navigate icon="plus">
                                        {{ __('Map erstellen') }}
                                    </flux:button>
                                    <flux:button
                                        size="sm"
                                        variant="ghost"
                                        icon="clipboard-document"
                                        x-data="{ copied: false }"
                                        x-on:click="
                                            const text = JSON.stringify(@js($template->toExportArray()), null, 2);
                                            const ta = document.createElement('textarea');
                                            ta.value = text;
                                            ta.style.position = 'fixed';
                                            ta.style.left = '-9999px';
                                            document.body.appendChild(ta);
                                            ta.select();
                                            document.execCommand('copy');
                                            document.body.removeChild(ta);
                                            copied = true;
                                            setTimeout(() => copied = false, 2000);
                                        "
                                    >
                                        <span x-text="copied ? '{{ __('Kopiert!') }}' : '{{ __('JSON') }}'"></span>
                                    </flux:button>
                                    @if($template->user_id === auth()->id())
                                        <flux:spacer />
                                        <flux:button size="sm" variant="ghost" icon="trash" wire:click="delete({{ $template->id }})" wire:confirm="{{ __('Dieses Template wirklich löschen?') }}" />
                                    @endif
                                </div>
                            </li>
                        @endforeach
                    </ul>
                @endif
            </div>
        </div>
    </div>
</div>
