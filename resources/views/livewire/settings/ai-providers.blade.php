<section class="w-full">
    @include('partials.settings-heading')

    <x-settings.layout :heading="__('AI Provider')" :subheading="__('Provider aktivieren, Standard-Model festlegen und Failover-Reihenfolge konfigurieren.')">

        <div class="space-y-4" wire:sort="updateSortOrder">
            @foreach($this->providers as $slug => $provider)
                <div wire:key="provider-{{ $slug }}" wire:sort:item="{{ $slug }}" class="rounded-lg border border-zinc-200 bg-white p-4 dark:border-zinc-700 dark:bg-zinc-800">
                    <div class="flex items-center justify-between">
                        <div class="flex items-center gap-3">
                            @if($provider['activatable'] && $provider['is_enabled'])
                                <div wire:sort:handle class="cursor-grab rounded p-1 text-zinc-300 hover:bg-zinc-100 hover:text-zinc-500 dark:text-zinc-600 dark:hover:bg-zinc-700 dark:hover:text-zinc-400">
                                    <flux:icon.bars-3 class="size-4" />
                                </div>
                            @else
                                <div class="p-1">
                                    <div class="size-4"></div>
                                </div>
                            @endif

                            <div>
                                <flux:heading size="sm">{{ $provider['label'] }}</flux:heading>
                                @if(! $provider['activatable'])
                                    <flux:text class="text-xs! text-amber-600 dark:text-amber-400">{{ __('API-Key nicht konfiguriert (.env)') }}</flux:text>
                                @endif
                            </div>
                        </div>

                        <div
                            x-data="{ enabled: @js($provider['is_enabled']) }"
                            x-on:click="if (!{{ $provider['activatable'] ? 'false' : 'true' }}) { enabled = !enabled; $wire.toggleProvider('{{ $slug }}') }"
                        >
                            <flux:switch
                                x-model="enabled"
                                :disabled="! $provider['activatable']"
                            />
                        </div>
                    </div>

                    @if($provider['is_enabled'] && count($provider['models']) > 0)
                        <div class="mt-3 border-t border-zinc-100 pt-3 dark:border-zinc-700" wire:sort:ignore>
                            <div class="flex items-center justify-between gap-3">
                                <flux:select
                                    wire:change="setDefaultModel('{{ $slug }}', $event.target.value)"
                                    :label="__('Standard-Model')"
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

                                <flux:button size="sm" variant="ghost" wire:click="openPriceEditor('{{ $slug }}')">
                                    {{ __('Preise') }}
                                </flux:button>
                            </div>

                            <div class="mt-2 space-y-1">
                                @foreach($provider['models'] as $modelSlug => $model)
                                    <div class="flex items-center justify-between text-xs text-zinc-500 dark:text-zinc-400">
                                        <span>{{ $model['label'] }}</span>
                                        <span>${{ number_format($model['input_price'], 2) }} / ${{ number_format($model['output_price'], 2) }}</span>
                                    </div>
                                @endforeach
                            </div>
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
