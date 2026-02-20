<section class="w-full">
    @include('partials.settings-heading')

    <x-settings.layout :heading="__('AI Provider')" :subheading="__('Provider aktivieren, Standard-Model festlegen und Failover-Reihenfolge konfigurieren.')" :wide="true">

        <div wire:sort="updateSortOrder">
            <flux:accordion transition>
                @foreach($this->providers as $slug => $provider)
                    <flux:accordion.item wire:key="provider-{{ $slug }}" :expanded="$provider['is_enabled']">
                        <flux:accordion.heading>
                            <div wire:sort:item="{{ $slug }}" class="flex w-full items-center justify-between">
                                {{-- Left side: drag handle, name, API warning, priority badge --}}
                                <div class="flex items-center gap-3">
                                    @if($provider['activatable'] && $provider['is_enabled'])
                                        <div wire:sort:handle class="cursor-grab rounded p-1 text-zinc-300 hover:bg-zinc-100 hover:text-zinc-500 dark:text-zinc-600 dark:hover:bg-zinc-700 dark:hover:text-zinc-400">
                                            <flux:icon.bars-3 class="size-4" />
                                        </div>
                                    @else
                                        <div class="p-1"><div class="size-4"></div></div>
                                    @endif

                                    <div class="flex items-center gap-2">
                                        <flux:heading size="sm">{{ $provider['label'] }}</flux:heading>
                                        @if(! $provider['activatable'])
                                            <flux:text class="text-xs! text-amber-600 dark:text-amber-400">{{ __('API-Key nicht konfiguriert (.env)') }}</flux:text>
                                        @endif
                                        @if($provider['priority_label'])
                                            @php
                                                $badgeColor = match($provider['priority_label']) {
                                                    'Primär' => 'lime',
                                                    'Fallback' => 'amber',
                                                    default => 'zinc',
                                                };
                                            @endphp
                                            <flux:badge :color="$badgeColor" size="sm">{{ $provider['priority_label'] }}</flux:badge>
                                        @endif
                                    </div>
                                </div>

                                {{-- Right side: summary text + visibility radio --}}
                                <div class="flex items-center gap-4">
                                    @if($provider['is_enabled'] && $provider['default_model'] && isset($provider['models'][$provider['default_model']]))
                                        @php $summaryModel = $provider['models'][$provider['default_model']]; @endphp
                                        <flux:text class="hidden text-xs! sm:block">
                                            {{ $summaryModel['label'] }} &mdash; ${{ number_format($summaryModel['blended_price'], 2) }}/1M
                                        </flux:text>
                                    @endif

                                    <div
                                        x-data="{ visible: @js($provider['is_enabled']) }"
                                        x-on:click.stop
                                    >
                                        <flux:radio.group
                                            variant="segmented"
                                            size="sm"
                                            x-model="visible"
                                            x-on:change="$wire.toggleProvider('{{ $slug }}')"
                                            :disabled="! $provider['activatable']"
                                        >
                                            <flux:radio value="true" icon="eye" />
                                            <flux:radio value="false" icon="eye-slash" />
                                        </flux:radio.group>
                                    </div>
                                </div>
                            </div>
                        </flux:accordion.heading>

                        <flux:accordion.content>
                            @if($provider['is_enabled'] && count($provider['models']) > 0)
                                <div class="grid grid-cols-1 gap-4 lg:grid-cols-2 xl:grid-cols-3" wire:sort:ignore>
                                    @foreach($provider['models'] as $modelSlug => $model)
                                        <div class="rounded-lg border border-zinc-100 bg-zinc-50 p-4 dark:border-zinc-700 dark:bg-zinc-800">
                                            {{-- Row 1 - Header: label + status badge + edit button --}}
                                            <div class="flex items-start justify-between">
                                                <div class="flex items-center gap-2">
                                                    <span class="text-sm font-semibold text-zinc-900 dark:text-zinc-100">{{ $model['label'] }}</span>
                                                    @php
                                                        $statusColors = match($model['status']) {
                                                            'current' => 'bg-emerald-50 text-emerald-700 ring-emerald-600/20 dark:bg-emerald-500/10 dark:text-emerald-400 dark:ring-emerald-500/20',
                                                            'legacy' => 'bg-amber-50 text-amber-700 ring-amber-600/20 dark:bg-amber-500/10 dark:text-amber-400 dark:ring-amber-500/20',
                                                            'preview' => 'bg-blue-50 text-blue-700 ring-blue-600/20 dark:bg-blue-500/10 dark:text-blue-400 dark:ring-blue-500/20',
                                                            default => 'bg-zinc-50 text-zinc-600 ring-zinc-500/10 dark:bg-zinc-400/10 dark:text-zinc-400 dark:ring-zinc-400/20',
                                                        };
                                                    @endphp
                                                    <span class="inline-flex shrink-0 items-center rounded-md px-2 py-1 text-xs font-medium ring-1 ring-inset {{ $statusColors }}">
                                                        {{ ucfirst($model['status']) }}
                                                    </span>
                                                </div>
                                                <flux:button variant="ghost" size="xs" icon="pencil-square" wire:click="openSinglePriceEditor('{{ $slug }}', '{{ $modelSlug }}')" />
                                            </div>

                                            {{-- Row 2 - Slug --}}
                                            <code class="text-xs text-zinc-500 dark:text-zinc-400">{{ $modelSlug }}</code>

                                            {{-- Row 3 - Stats (horizontal) --}}
                                            <div class="mt-3 flex flex-wrap items-center gap-x-4 gap-y-1 border-t border-zinc-200/60 pt-3 text-xs dark:border-zinc-700">
                                                <span><span class="text-zinc-500 dark:text-zinc-400">In</span> <span class="font-medium text-zinc-900 dark:text-zinc-100">${{ number_format($model['input_price'], 2) }}</span></span>
                                                <span><span class="text-zinc-500 dark:text-zinc-400">Out</span> <span class="font-medium text-zinc-900 dark:text-zinc-100">${{ number_format($model['output_price'], 2) }}</span></span>
                                                <span><span class="text-zinc-500 dark:text-zinc-400">Blend</span> <span class="font-medium text-zinc-900 dark:text-zinc-100">${{ number_format($model['blended_price'], 2) }}</span></span>
                                                <span><span class="text-zinc-500 dark:text-zinc-400">Ctx</span> <span class="font-medium text-zinc-900 dark:text-zinc-100">{{ $model['context_window'] }}</span></span>
                                                <span><span class="text-zinc-500 dark:text-zinc-400">Max</span> <span class="font-medium text-zinc-900 dark:text-zinc-100">{{ $model['max_output'] }}</span></span>
                                            </div>

                                            {{-- Row 4 - Feature badges --}}
                                            <div class="mt-3 flex flex-wrap gap-1.5 border-t border-zinc-200/60 pt-3 dark:border-zinc-700">
                                                <span class="inline-flex items-center rounded-md bg-zinc-100 px-2 py-0.5 text-xs text-zinc-700 dark:bg-zinc-700 dark:text-zinc-300">
                                                    JSON: {{ $model['json_support'] }}
                                                </span>
                                                @if($model['batch_discount'] !== "\u{2014}")
                                                    <span class="inline-flex items-center rounded-md bg-zinc-100 px-2 py-0.5 text-xs text-zinc-700 dark:bg-zinc-700 dark:text-zinc-300">
                                                        Batch: {{ $model['batch_discount'] }}
                                                    </span>
                                                @endif
                                                @if($model['cache_discount'] !== "\u{2014}")
                                                    <span class="inline-flex items-center rounded-md bg-zinc-100 px-2 py-0.5 text-xs text-zinc-700 dark:bg-zinc-700 dark:text-zinc-300">
                                                        Cache: {{ $model['cache_discount'] }}
                                                    </span>
                                                @endif
                                            </div>

                                            {{-- Row 5 - Footer: suitability + source --}}
                                            <div class="mt-3 flex items-center justify-between border-t border-zinc-200/60 pt-3 dark:border-zinc-700">
                                                @php
                                                    $suitColors = match($model['suitability']) {
                                                        'high' => 'text-emerald-600 dark:text-emerald-400',
                                                        'medium' => 'text-amber-600 dark:text-amber-400',
                                                        'low' => 'text-red-600 dark:text-red-400',
                                                        default => 'text-zinc-500',
                                                    };
                                                    $suitLabel = match($model['suitability']) {
                                                        'high' => __('Hoch'),
                                                        'medium' => __('Mittel'),
                                                        'low' => __('Niedrig'),
                                                        default => "\u{2014}",
                                                    };
                                                @endphp
                                                <span class="text-xs font-medium {{ $suitColors }}">{{ __('Eignung') }}: {{ $suitLabel }}</span>
                                                @if($model['source_url'])
                                                    <a href="{{ $model['source_url'] }}" target="_blank" rel="noopener" class="text-xs text-zinc-400 hover:text-zinc-600 dark:hover:text-zinc-300">
                                                        {{ __('Quelle') }} &rarr;
                                                    </a>
                                                @endif
                                            </div>

                                            {{-- Row 6 - Selection badge --}}
                                            <div class="mt-3 border-t border-zinc-200/60 pt-3 dark:border-zinc-700">
                                                @if($provider['default_model'] === $modelSlug)
                                                    <flux:badge color="lime" size="sm">{{ __('Aktuelles Model') }} &#10003;</flux:badge>
                                                @else
                                                    <button type="button" wire:click="setDefaultModel('{{ $slug }}', '{{ $modelSlug }}')">
                                                        <flux:badge color="amber" size="sm" class="cursor-pointer hover:opacity-80">{{ __('Verfügbar') }}</flux:badge>
                                                    </button>
                                                @endif
                                            </div>
                                        </div>
                                    @endforeach
                                </div>
                            @else
                                <div class="opacity-50">
                                    <p class="text-sm text-zinc-500 dark:text-zinc-400">{{ __('Provider deaktiviert') }}</p>
                                </div>
                            @endif
                        </flux:accordion.content>
                    </flux:accordion.item>
                @endforeach
            </flux:accordion>
        </div>

        {{-- Single-Model Price Editing Modal --}}
        <flux:modal name="edit-single-price" class="md:w-80">
            <form wire:submit="savePrices" class="space-y-6">
                <div>
                    <flux:heading size="lg">{{ __('Token-Preise bearbeiten') }}</flux:heading>
                </div>
                @if($editingProvider && $editingModel && isset($this->providers[$editingProvider]['models'][$editingModel]))
                    @php $editModel = $this->providers[$editingProvider]['models'][$editingModel]; @endphp
                    <div>
                        <flux:heading size="sm" class="mb-2">{{ $editModel['label'] }}</flux:heading>
                        <div class="grid grid-cols-2 gap-3">
                            <flux:input wire:model="editingPrices.{{ $editingModel }}.input"
                                :label="__('Input/1M')" type="number" step="0.0001" min="0" size="sm" />
                            <flux:input wire:model="editingPrices.{{ $editingModel }}.output"
                                :label="__('Output/1M')" type="number" step="0.0001" min="0" size="sm" />
                        </div>
                    </div>
                @endif
                <div class="flex justify-end gap-2">
                    <flux:button variant="ghost" x-on:click="$flux.modal('edit-single-price').close()">{{ __('Abbrechen') }}</flux:button>
                    <flux:button type="submit" variant="primary">{{ __('Speichern') }}</flux:button>
                </div>
            </form>
        </flux:modal>

        {{-- Bulk Price Editing Modal --}}
        <flux:modal name="edit-prices" class="md:w-96">
            <form wire:submit="savePrices" class="space-y-6">
                <div>
                    <flux:heading size="lg">{{ __('Token-Preise bearbeiten') }}</flux:heading>
                    <flux:text class="mt-2">{{ __('Preise pro 1M Tokens in USD.') }}</flux:text>
                </div>

                @if($editingProvider && isset($this->providers[$editingProvider]))
                    @foreach($this->providers[$editingProvider]['models'] as $modelSlug => $model)
                        <div>
                            <flux:heading size="sm" class="mb-2">{{ $model['label'] }}</flux:heading>
                            <div class="grid grid-cols-2 gap-3">
                                <flux:input
                                    wire:model="editingPrices.{{ $modelSlug }}.input"
                                    :label="__('Input/1M')"
                                    type="number"
                                    step="0.0001"
                                    min="0"
                                    size="sm"
                                />
                                <flux:input
                                    wire:model="editingPrices.{{ $modelSlug }}.output"
                                    :label="__('Output/1M')"
                                    type="number"
                                    step="0.0001"
                                    min="0"
                                    size="sm"
                                />
                            </div>
                        </div>
                    @endforeach
                @endif

                <div class="flex justify-end gap-2">
                    <flux:button variant="ghost" x-on:click="$flux.modal('edit-prices').close()">{{ __('Abbrechen') }}</flux:button>
                    <flux:button type="submit" variant="primary">{{ __('Speichern') }}</flux:button>
                </div>
            </form>
        </flux:modal>

    </x-settings.layout>
</section>
