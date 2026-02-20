<section class="w-full">
    @include('partials.settings-heading')

    <x-settings.layout :heading="__('AI Provider')" :subheading="__('Provider aktivieren, Standard-Model festlegen und Failover-Reihenfolge konfigurieren.')" :wide="true">

        <div class="mb-4 flex items-center gap-3">
            <flux:button wire:click="refreshPrices" variant="primary" size="sm" icon="arrow-path">
                {{ __('Preise aktualisieren') }}
            </flux:button>
            @if($this->pricesLastUpdated)
                <flux:text class="text-xs">{{ __('Zuletzt') }}: {{ $this->pricesLastUpdated }}</flux:text>
            @endif
        </div>

        <div wire:sort="updateSortOrder">
            <flux:accordion transition>
                @foreach($this->providers as $slug => $provider)
                    @php $hasContent = $provider['is_enabled'] && count($provider['models']) > 0; @endphp
                    <flux:accordion.item wire:key="provider-{{ $slug }}" :expanded="$hasContent" :disabled="! $hasContent">
                        <flux:accordion.heading>
                            <div wire:sort:item="{{ $slug }}" class="flex w-full items-center justify-between">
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
                                            <flux:text class="text-xs! text-amber-600 dark:text-amber-400">{{ __('API-Key fehlt') }}</flux:text>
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

                                <div class="flex items-center gap-4">
                                    @if($provider['is_enabled'] && $provider['default_model'] && isset($provider['models'][$provider['default_model']]))
                                        @php $summaryModel = $provider['models'][$provider['default_model']]; @endphp
                                        <span class="hidden text-xs text-zinc-400 sm:block">
                                            {{ $summaryModel['label'] }} &mdash; ${{ number_format($summaryModel['blended_price'], 2) }}/1M
                                        </span>
                                    @endif

                                    <div x-data="{ visible: @js($provider['is_enabled']) }" x-on:click.stop>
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
                            @if($hasContent)
                                <div class="grid grid-cols-1 gap-2.5 sm:grid-cols-2 xl:grid-cols-3" wire:sort:ignore>
                                    @foreach($provider['models'] as $modelSlug => $model)
                                        @php
                                            $isSelected = $provider['default_model'] === $modelSlug;
                                            $statusColors = match($model['status']) {
                                                'current' => 'text-emerald-600 dark:text-emerald-400',
                                                'legacy' => 'text-amber-600 dark:text-amber-400',
                                                'preview' => 'text-blue-600 dark:text-blue-400',
                                                default => 'text-zinc-500',
                                            };
                                        @endphp
                                        <div
                                            class="group relative rounded-lg border px-4 py-3 transition-all {{ $isSelected ? 'border-emerald-500/60 bg-emerald-50 dark:border-emerald-400/30 dark:bg-emerald-500/[8%]' : 'border-zinc-200 bg-white hover:border-zinc-300 dark:border-zinc-700 dark:bg-zinc-800/50 dark:hover:border-zinc-600 cursor-pointer' }}"
                                            @if(! $isSelected) wire:click="setDefaultModel('{{ $slug }}', '{{ $modelSlug }}')" @endif
                                        >
                                            <div class="flex items-center justify-between gap-2">
                                                <div class="flex items-center gap-2 min-w-0">
                                                    <span class="truncate text-sm font-medium text-zinc-900 dark:text-zinc-100">{{ $model['label'] }}</span>
                                                    <span class="shrink-0 text-[11px] font-medium {{ $statusColors }}">{{ ucfirst($model['status']) }}</span>
                                                </div>
                                                <div class="flex items-center gap-1.5">
                                                    @if($isSelected)
                                                        <flux:badge color="green" size="sm">{{ __('ausgewählt') }}</flux:badge>
                                                    @else
                                                        <flux:badge color="zinc" size="sm">{{ __('verfügbar') }}</flux:badge>
                                                    @endif
                                                    <button type="button" wire:click.stop="openSinglePriceEditor('{{ $slug }}', '{{ $modelSlug }}')"
                                                        class="shrink-0 rounded p-1 text-zinc-400 opacity-0 transition-opacity hover:text-zinc-600 dark:text-zinc-500 dark:hover:text-zinc-300 group-hover:opacity-100"
                                                    >
                                                        <flux:icon.pencil-square class="size-3.5" />
                                                    </button>
                                                </div>
                                            </div>

                                            <div class="mt-1">
                                                <span class="text-base font-semibold tabular-nums text-zinc-900 dark:text-zinc-100">${{ number_format($model['blended_price'], 2) }}</span>
                                                <span class="text-[11px] text-zinc-500">/1M</span>
                                            </div>

                                            <div class="mt-0.5 flex flex-wrap items-center gap-x-3 text-[11px] text-zinc-500">
                                                <span>${{ number_format($model['input_price'], 2) }} in</span>
                                                <span>${{ number_format($model['output_price'], 2) }} out</span>
                                                <span>{{ $model['context_window'] }} ctx</span>
                                                <span>{{ $model['max_output'] }} max</span>
                                            </div>
                                        </div>
                                    @endforeach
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
