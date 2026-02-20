<div>
    {{-- Breadcrumbs --}}
    <flux:breadcrumbs class="mb-6">
        <flux:breadcrumbs.item :href="route('benchmarks.index')" wire:navigate>{{ __('Benchmarks') }}</flux:breadcrumbs.item>
        <flux:breadcrumbs.item>{{ __('Neuer Benchmark') }}</flux:breadcrumbs.item>
    </flux:breadcrumbs>

    <flux:heading size="xl">{{ __('Benchmark konfigurieren') }}</flux:heading>
    <flux:text class="mt-1 mb-8">{{ __('Wählen Sie ein Szenario und die Modelle, die verglichen werden sollen.') }}</flux:text>

    <div class="max-w-3xl space-y-8">
        {{-- Scenario Selection --}}
        <div>
            <flux:select wire:model.live="scenarioId" label="{{ __('Szenario') }}" placeholder="{{ __('Szenario auswählen...') }}">
                @foreach($this->scenarios as $scenario)
                    <flux:select.option :value="$scenario->id">
                        {{ $scenario->name }} ({{ $scenario->industry->name }})
                    </flux:select.option>
                @endforeach
            </flux:select>
            @error('scenarioId') <flux:text class="mt-1 text-sm text-red-500">{{ $message }}</flux:text> @enderror
        </div>

        {{-- Model Selection --}}
        <div>
            <flux:heading size="sm" class="mb-3">{{ __('Modelle auswählen') }}</flux:heading>
            @error('selectedModels') <flux:text class="mb-3 text-sm text-red-500">{{ $message }}</flux:text> @enderror

            <div class="space-y-4">
                @foreach($this->availableProviders as $providerSlug => $provider)
                    <div class="rounded-lg border border-zinc-200 bg-white p-4 dark:border-zinc-700 dark:bg-zinc-800">
                        <flux:heading size="sm" class="mb-3">{{ $provider['label'] }}</flux:heading>
                        <div class="grid gap-2 sm:grid-cols-2">
                            @foreach($provider['models'] as $key => $label)
                                <label class="flex cursor-pointer items-center gap-3 rounded-lg border px-4 py-3 transition-colors {{ in_array($key, $selectedModels) ? 'border-zinc-900 bg-zinc-50 dark:border-zinc-400 dark:bg-zinc-700/50' : 'border-zinc-200 hover:border-zinc-300 dark:border-zinc-700 dark:hover:border-zinc-600' }}">
                                    <flux:checkbox wire:click="toggleModel('{{ $key }}')" :checked="in_array($key, $selectedModels)" />
                                    <span class="text-sm font-medium text-zinc-900 dark:text-zinc-100">{{ $label }}</span>
                                </label>
                            @endforeach
                        </div>
                    </div>
                @endforeach
            </div>
        </div>

        {{-- Start Button --}}
        <div class="flex items-center gap-4">
            <flux:button variant="primary" wire:click="startBenchmark" icon="play">
                {{ __('Benchmark starten') }} ({{ count($selectedModels) }} {{ __('Modelle') }})
            </flux:button>
            <flux:button variant="ghost" :href="route('benchmarks.index')" wire:navigate>
                {{ __('Abbrechen') }}
            </flux:button>
        </div>
    </div>
</div>
