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

    <form wire:submit="startBenchmark" class="space-y-8">
        {{-- Step 1: Scenario Selection --}}
        <flux:fieldset>
            <flux:legend>{{ __('1. Szenario auswählen') }}</flux:legend>
            <flux:description>{{ __('Welches Verkaufsszenario soll getestet werden?') }}</flux:description>

            <div class="mt-4">
                <flux:radio.group wire:model.live="scenarioId" variant="cards" class="flex-col">
                    @foreach($this->scenarios as $scenario)
                        <flux:radio :value="$scenario->id">
                            <div class="flex items-start justify-between gap-4">
                                <div class="min-w-0">
                                    <flux:heading size="sm">{{ $scenario->name }}</flux:heading>
                                    <div class="mt-1 flex flex-wrap items-center gap-1.5">
                                        <flux:badge size="sm" color="zinc">{{ $scenario->industry->name }}</flux:badge>
                                        @if($scenario->product)
                                            <flux:badge size="sm" color="zinc">{{ $scenario->product->name }}</flux:badge>
                                        @endif
                                    </div>
                                </div>
                            </div>
                            <flux:accordion transition class="mt-2 -mx-1">
                                <flux:accordion.item>
                                    <flux:accordion.heading>
                                        <flux:text class="text-xs">{{ __('Details') }}</flux:text>
                                    </flux:accordion.heading>
                                    <flux:accordion.content>
                                        <div class="flex flex-wrap items-center gap-1.5">
                                            @if($scenario->targetAudience)
                                                <flux:badge size="sm" color="zinc" icon="users">{{ $scenario->targetAudience->name }}</flux:badge>
                                            @endif
                                            <flux:badge size="sm" color="zinc">{{ $scenario->formality->label() }}</flux:badge>
                                            <flux:badge size="sm" color="zinc">{{ $scenario->customer_mood->label() }}</flux:badge>
                                            <flux:badge size="sm" color="zinc">{{ $scenario->speech_type->label() }}</flux:badge>
                                        </div>
                                    </flux:accordion.content>
                                </flux:accordion.item>
                            </flux:accordion>
                        </flux:radio>
                    @endforeach
                </flux:radio.group>
                @error('scenarioId') <flux:text class="mt-1 text-sm text-red-500">{{ $message }}</flux:text> @enderror
            </div>
        </flux:fieldset>

        {{-- Step 2: Size Selection --}}
        <flux:fieldset>
            <flux:legend>{{ __('2. Generierungslänge wählen') }}</flux:legend>
            <flux:description>{{ __('In welcher Länge sollen die Wirklichkeiten generiert werden?') }}</flux:description>

            @error('selectedSizes') <flux:text class="mt-3 text-sm text-red-500">{{ $message }}</flux:text> @enderror

            <div class="mt-4">
                <flux:checkbox.group wire:model.live="selectedSizes" variant="cards" class="max-sm:flex-col">
                    <flux:checkbox value="kurz" icon="bolt" label="Kurz" description="Prägnanter Einzeiler — Telefonakquise" />
                    <flux:checkbox value="mittel" icon="document-text" label="Mittel" description="Kompakter Absatz — Standard-Verkaufsgespräche" />
                    <flux:checkbox value="lang" icon="book-open" label="Lang" description="Volle Mini-Geschichte — ausführliche Beratung" />
                </flux:checkbox.group>
            </div>
        </flux:fieldset>

        {{-- Step 3: Model Selection --}}
        <flux:fieldset>
            <flux:legend>{{ __('3. Modelle auswählen') }}</flux:legend>
            <flux:description>{{ __('Welche KI-Modelle sollen verglichen werden?') }}</flux:description>

            @error('selectedModels') <flux:text class="mt-3 text-sm text-red-500">{{ $message }}</flux:text> @enderror

            <div class="mt-4">
                <flux:accordion transition>
                    @foreach($this->availableProviders as $providerSlug => $provider)
                        <flux:accordion.item :expanded="true">
                            <flux:accordion.heading>
                                <flux:heading size="sm">{{ $provider['label'] }}</flux:heading>
                            </flux:accordion.heading>
                            <flux:accordion.content>
                                <div class="grid grid-cols-1 gap-2.5 sm:grid-cols-2 xl:grid-cols-3">
                                    @foreach($provider['models'] as $key => $model)
                                        @php $isSelected = in_array($key, $selectedModels); @endphp
                                        <div
                                            wire:click="toggleModel('{{ $key }}')"
                                            @class([
                                                'group relative cursor-pointer rounded-lg border px-4 py-3 transition-all',
                                                'border-emerald-500/60 bg-emerald-50 dark:border-emerald-400/30 dark:bg-emerald-500/[8%]' => $isSelected,
                                                'border-zinc-200 bg-white hover:border-zinc-300 dark:border-zinc-700 dark:bg-zinc-800/50 dark:hover:border-zinc-600' => ! $isSelected,
                                            ])
                                        >
                                            <div class="flex items-center justify-between gap-2">
                                                <div class="flex items-center gap-2 min-w-0">
                                                    <span class="truncate text-sm font-medium text-zinc-900 dark:text-zinc-100">{{ $model['label'] }}</span>
                                                    @php
                                                        $statusColors = match($model['status']) {
                                                            'current' => 'text-emerald-600 dark:text-emerald-400',
                                                            'legacy' => 'text-amber-600 dark:text-amber-400',
                                                            'preview' => 'text-blue-600 dark:text-blue-400',
                                                            default => 'text-zinc-500',
                                                        };
                                                    @endphp
                                                    <span class="shrink-0 text-[11px] font-medium {{ $statusColors }}">{{ ucfirst($model['status']) }}</span>
                                                </div>
                                                @if($isSelected)
                                                    <flux:icon.check-circle class="size-5 shrink-0 text-emerald-500" />
                                                @endif
                                            </div>

                                            <div class="mt-1">
                                                <span class="text-base font-semibold tabular-nums text-zinc-900 dark:text-zinc-100">${{ number_format($model['blended_price'], 2) }}</span>
                                                <span class="text-[11px] text-zinc-500">/1M</span>
                                            </div>

                                            <div class="mt-0.5 flex flex-wrap items-center gap-x-3 text-[11px] text-zinc-500">
                                                <span>${{ number_format($model['input_price'], 2) }} in</span>
                                                <span>${{ number_format($model['output_price'], 2) }} out</span>
                                            </div>
                                        </div>
                                    @endforeach
                                </div>
                            </flux:accordion.content>
                        </flux:accordion.item>
                    @endforeach
                </flux:accordion>
            </div>
        </flux:fieldset>

        {{-- Actions --}}
        <div class="flex items-center gap-4 border-t border-zinc-200 pt-6 dark:border-zinc-700">
            <flux:button type="submit" variant="primary" icon="play">
                {{ __('Benchmark starten') }} ({{ count($selectedModels) * count($selectedSizes) }} {{ __('Kombinationen') }})
            </flux:button>
            <flux:button variant="ghost" :href="route('benchmarks.index')" wire:navigate>
                {{ __('Abbrechen') }}
            </flux:button>
        </div>
    </form>
</div>
