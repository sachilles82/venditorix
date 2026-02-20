<section class="w-full">
    @include('partials.settings-heading')

    <x-settings.layout :heading="__('AI Provider')" :subheading="__('Provider aktivieren, Standard-Model festlegen und Failover-Reihenfolge konfigurieren.')" :wide="true">

        <div class="space-y-8" wire:sort="updateSortOrder">
            @foreach($this->providers as $slug => $provider)
                <div wire:key="provider-{{ $slug }}" wire:sort:item="{{ $slug }}"
                    class="rounded-xl border border-zinc-200 bg-white dark:border-zinc-700 dark:bg-zinc-900">

                    {{-- Provider Header --}}
                    <div class="flex items-center justify-between border-b border-zinc-100 px-5 py-4 dark:border-zinc-800">
                        <div class="flex items-center gap-3">
                            @if($provider['activatable'] && $provider['is_enabled'])
                                <div wire:sort:handle class="cursor-grab rounded p-1 text-zinc-300 hover:bg-zinc-100 hover:text-zinc-500 dark:text-zinc-600 dark:hover:bg-zinc-700 dark:hover:text-zinc-400">
                                    <flux:icon.bars-3 class="size-4" />
                                </div>
                            @else
                                <div class="p-1"><div class="size-4"></div></div>
                            @endif

                            <div>
                                <flux:heading size="sm">{{ $provider['label'] }}</flux:heading>
                                @if(! $provider['activatable'])
                                    <flux:text class="text-xs! text-amber-600 dark:text-amber-400">{{ __('API-Key nicht konfiguriert (.env)') }}</flux:text>
                                @endif
                            </div>
                        </div>

                        <div class="flex items-center gap-4">
                            @if($provider['is_enabled'] && count($provider['models']) > 0)
                                <div wire:sort:ignore>
                                    <flux:select
                                        wire:change="setDefaultModel('{{ $slug }}', $event.target.value)"
                                        size="sm"
                                        class="max-w-xs"
                                    >
                                        @foreach($provider['models'] as $modelSlug => $model)
                                            <flux:select.option
                                                :value="$modelSlug"
                                                :selected="$provider['default_model'] === $modelSlug"
                                            >{{ $model['label'] }}</flux:select.option>
                                        @endforeach
                                    </flux:select>
                                </div>

                                <flux:button size="sm" variant="ghost" wire:click="openPriceEditor('{{ $slug }}')">
                                    {{ __('Preise') }}
                                </flux:button>
                            @endif

                            <div
                                x-data="{ enabled: @js($provider['is_enabled']) }"
                                x-on:click="if (!{{ $provider['activatable'] ? 'false' : 'true' }}) { enabled = !enabled; $wire.toggleProvider('{{ $slug }}') }"
                            >
                                <flux:switch x-model="enabled" :disabled="! $provider['activatable']" />
                            </div>
                        </div>
                    </div>

                    {{-- Model Cards Grid --}}
                    @if($provider['is_enabled'] && count($provider['models']) > 0)
                        <div class="p-5" wire:sort:ignore>
                            <div class="grid grid-cols-1 gap-4 lg:grid-cols-2 xl:grid-cols-3">
                                @foreach($provider['models'] as $modelSlug => $model)
                                    <div class="rounded-lg border border-zinc-100 bg-zinc-50 p-4 dark:border-zinc-700 dark:bg-zinc-800">
                                        {{-- Model Header --}}
                                        <div class="flex items-start justify-between">
                                            <div class="min-w-0">
                                                <p class="text-sm font-semibold text-zinc-900 dark:text-zinc-100">{{ $model['label'] }}</p>
                                                <code class="text-xs text-zinc-500 dark:text-zinc-400">{{ $modelSlug }}</code>
                                            </div>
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

                                        {{-- Prices --}}
                                        <div class="mt-3 grid grid-cols-3 gap-2 border-t border-zinc-200/60 pt-3 dark:border-zinc-700">
                                            <div>
                                                <p class="text-xs text-zinc-500 dark:text-zinc-400">Input/1M</p>
                                                <p class="text-sm font-medium text-zinc-900 dark:text-zinc-100">${{ number_format($model['input_price'], 2) }}</p>
                                            </div>
                                            <div>
                                                <p class="text-xs text-zinc-500 dark:text-zinc-400">Output/1M</p>
                                                <p class="text-sm font-medium text-zinc-900 dark:text-zinc-100">${{ number_format($model['output_price'], 2) }}</p>
                                            </div>
                                            <div>
                                                <p class="text-xs text-zinc-500 dark:text-zinc-400">Blended/1M</p>
                                                <p class="text-sm font-medium text-zinc-900 dark:text-zinc-100">${{ number_format($model['blended_price'], 2) }}</p>
                                            </div>
                                        </div>

                                        {{-- Specs --}}
                                        <div class="mt-3 grid grid-cols-2 gap-2 border-t border-zinc-200/60 pt-3 dark:border-zinc-700">
                                            <div>
                                                <p class="text-xs text-zinc-500 dark:text-zinc-400">{{ __('Kontext') }}</p>
                                                <p class="text-sm text-zinc-900 dark:text-zinc-100">{{ $model['context_window'] }}</p>
                                            </div>
                                            <div>
                                                <p class="text-xs text-zinc-500 dark:text-zinc-400">Max Output</p>
                                                <p class="text-sm text-zinc-900 dark:text-zinc-100">{{ $model['max_output'] }}</p>
                                            </div>
                                        </div>

                                        {{-- Feature Badges --}}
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

                                        {{-- Footer --}}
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
                                    </div>
                                @endforeach
                            </div>
                        </div>
                    @elseif(! $provider['is_enabled'])
                        <div class="px-5 py-4 opacity-50">
                            <p class="text-sm text-zinc-500 dark:text-zinc-400">{{ __('Provider deaktiviert') }}</p>
                        </div>
                    @endif
                </div>
            @endforeach
        </div>

        {{-- Price Editing Modal --}}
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
