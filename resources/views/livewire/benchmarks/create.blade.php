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
            <div class="flex items-center justify-between">
                <div>
                    <flux:legend>{{ __('1. Szenario auswählen') }}</flux:legend>
                    <flux:description>{{ __('Welches Verkaufsszenario soll getestet werden?') }}</flux:description>
                </div>
                <flux:button size="sm" variant="primary" icon="plus" :href="route('benchmarks.scenarios.create')" wire:navigate>
                    {{ __('Neues Szenario') }}
                </flux:button>
            </div>

            <div class="mt-4 grid grid-cols-1 gap-2.5 sm:grid-cols-2 xl:grid-cols-3">
                @foreach($this->scenarios as $scenario)
                    @php $isSelected = $scenarioId === $scenario->id; @endphp
                    <div
                        wire:key="scenario-{{ $scenario->id }}"
                        wire:click="$set('scenarioId', {{ $scenario->id }})"
                        @class([
                            'group relative cursor-pointer rounded-lg border px-4 py-3 transition-all',
                            'border-emerald-500/60 bg-emerald-50 dark:border-emerald-400/30 dark:bg-emerald-500/[8%]' => $isSelected,
                            'border-zinc-200 bg-white hover:border-zinc-300 dark:border-zinc-700 dark:bg-zinc-800/50 dark:hover:border-zinc-600' => ! $isSelected,
                        ])
                    >
                        <div class="flex items-center justify-between gap-2">
                            <div class="flex items-center gap-2 min-w-0">
                                <span class="truncate text-sm font-medium text-zinc-900 dark:text-zinc-100">{{ $scenario->name }}</span>
                                @if($scenario->is_seeded)
                                    <flux:badge size="sm" color="zinc" class="shrink-0">{{ __('Vorlage') }}</flux:badge>
                                @endif
                            </div>
                            @if($isSelected)
                                <flux:icon.check-circle class="size-5 shrink-0 text-emerald-500" />
                            @endif
                        </div>
                        <div class="mt-1.5 flex flex-wrap items-center gap-1.5">
                            <flux:badge size="sm" color="zinc">{{ $scenario->industry->name }}</flux:badge>
                            @if($scenario->product)
                                <flux:badge size="sm" color="zinc">{{ $scenario->product->name }}</flux:badge>
                            @endif
                            <flux:badge size="sm" color="zinc">{{ $scenario->formality->label() }}</flux:badge>
                            <flux:badge size="sm" color="zinc">{{ $scenario->customer_mood->label() }}</flux:badge>
                        </div>
                        <div class="mt-2 flex items-center gap-1 border-t border-zinc-100 pt-2 dark:border-zinc-700/50">
                            <flux:button
                                size="xs"
                                variant="ghost"
                                icon="pencil-square"
                                :href="route('benchmarks.scenarios.edit', $scenario)"
                                wire:navigate
                            >
                                {{ __('Bearbeiten') }}
                            </flux:button>
                            <flux:button
                                size="xs"
                                variant="ghost"
                                icon="document-duplicate"
                                :href="route('benchmarks.scenarios.copy', $scenario)"
                                wire:navigate
                            >
                                {{ __('Kopieren') }}
                            </flux:button>
                        </div>
                    </div>
                @endforeach
            </div>
            @if($this->selectedScenarioKernel)
                <div class="mt-3 rounded-lg border border-emerald-200 bg-emerald-50/50 px-4 py-3 dark:border-emerald-800/30 dark:bg-emerald-900/10">
                    <div class="flex items-center gap-2 text-sm text-emerald-800 dark:text-emerald-300">
                        <flux:icon.heart class="size-4 shrink-0" />
                        <span class="font-medium">{{ __('Empathy Kernel:') }}</span>
                        <span>
                            {{ count($this->selectedScenarioKernel['fears'] ?? []) }} Fears,
                            {{ count($this->selectedScenarioKernel['longings'] ?? []) }} Longings,
                            {{ count($this->selectedScenarioKernel['mirrorTokens'] ?? []) }} Mirror Tokens
                        </span>
                    </div>
                    @if($this->selectedScenarioKernel['throughline'] ?? null)
                        <div class="mt-1 text-xs text-emerald-600 dark:text-emerald-400">
                            {{ $this->selectedScenarioKernel['throughline'] }}
                        </div>
                    @endif
                </div>
            @endif
            @error('scenarioId') <flux:text class="mt-1 text-sm text-red-500">{{ $message }}</flux:text> @enderror
        </flux:fieldset>

        {{-- Step 2: Size Selection --}}
        <flux:fieldset>
            <flux:legend>{{ __('2. Generierungslänge wählen') }}</flux:legend>
            <flux:description>{{ __('In welcher Länge sollen die Wirklichkeiten generiert werden?') }}</flux:description>

            @error('selectedSizes') <flux:text class="mt-3 text-sm text-red-500">{{ $message }}</flux:text> @enderror

            <div class="mt-4 flex items-center gap-2">
                <flux:button size="sm" :variant="in_array('kurz', $selectedSizes) ? 'primary' : 'filled'" wire:click="toggleSize('kurz')" icon="bolt">
                    {{ __('Kurz') }}
                </flux:button>
                <flux:button size="sm" :variant="in_array('mittel', $selectedSizes) ? 'primary' : 'filled'" wire:click="toggleSize('mittel')" icon="document-text">
                    {{ __('Mittel') }}
                </flux:button>
                <flux:button size="sm" :variant="in_array('lang', $selectedSizes) ? 'primary' : 'filled'" wire:click="toggleSize('lang')" icon="book-open">
                    {{ __('Lang') }}
                </flux:button>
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
