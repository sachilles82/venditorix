<div>
    {{-- Breadcrumbs --}}
    <flux:breadcrumbs class="mb-6">
        <flux:breadcrumbs.item :href="route('benchmarks.index')" wire:navigate>{{ __('Benchmarks') }}</flux:breadcrumbs.item>
        <flux:breadcrumbs.item>{{ __('Neuer Benchmark') }}</flux:breadcrumbs.item>
    </flux:breadcrumbs>

    {{-- Page Header --}}
    <div class="flex items-start gap-4">
        <div class="flex size-12 shrink-0 items-center justify-center rounded-xl bg-zinc-900 dark:bg-zinc-100">
            <flux:icon.play class="size-6 text-white dark:text-zinc-900" />
        </div>
        <div class="min-w-0">
            <flux:heading size="xl">{{ __('Benchmark konfigurieren') }}</flux:heading>
            <flux:text class="mt-1">{{ __('Wählen Sie ein Szenario und die Modelle, die verglichen werden sollen.') }}</flux:text>
        </div>
    </div>

    <flux:separator class="my-6" />

    <form wire:submit="startBenchmark" class="max-w-3xl space-y-8">
        {{-- Step 1: Scenario Selection --}}
        <flux:fieldset>
            <flux:legend>{{ __('1. Szenario auswählen') }}</flux:legend>
            <flux:description>{{ __('Welches Verkaufsszenario soll getestet werden?') }}</flux:description>

            <div class="mt-4">
                <flux:select wire:model.live="scenarioId" variant="listbox" :label="__('Szenario')" :placeholder="__('Szenario auswählen...')">
                    @foreach($this->scenarios as $scenario)
                        <flux:select.option :value="$scenario->id">
                            {{ $scenario->name }} ({{ $scenario->industry->name }})
                        </flux:select.option>
                    @endforeach
                </flux:select>
                @error('scenarioId') <flux:text class="mt-1 text-sm text-red-500">{{ $message }}</flux:text> @enderror
            </div>
        </flux:fieldset>

        {{-- Step 2: Model Selection --}}
        <flux:fieldset>
            <flux:legend>{{ __('2. Modelle auswählen') }}</flux:legend>
            <flux:description>{{ __('Welche KI-Modelle sollen verglichen werden?') }}</flux:description>

            @error('selectedModels') <flux:text class="mt-3 text-sm text-red-500">{{ $message }}</flux:text> @enderror

            <div class="mt-4 space-y-4">
                @foreach($this->availableProviders as $providerSlug => $provider)
                    <div class="rounded-xl border border-zinc-200 bg-white p-4 dark:border-zinc-700 dark:bg-zinc-800">
                        <flux:checkbox.group wire:model.live="selectedModels" :label="$provider['label']">
                            @foreach($provider['models'] as $key => $label)
                                <flux:checkbox :value="$key" :label="$label" />
                            @endforeach
                        </flux:checkbox.group>
                    </div>
                @endforeach
            </div>
        </flux:fieldset>

        {{-- Actions --}}
        <div class="flex items-center gap-4 border-t border-zinc-200 pt-6 dark:border-zinc-700">
            <flux:button type="submit" variant="primary" icon="play">
                {{ __('Benchmark starten') }} ({{ count($selectedModels) }} {{ __('Modelle') }})
            </flux:button>
            <flux:button variant="ghost" :href="route('benchmarks.index')" wire:navigate>
                {{ __('Abbrechen') }}
            </flux:button>
        </div>
    </form>
</div>
