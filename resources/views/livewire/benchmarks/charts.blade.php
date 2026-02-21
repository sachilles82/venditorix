<div>
    {{-- Section Header + Run Filter --}}
    <div class="flex items-start justify-between gap-4">
        <div>
            <flux:heading size="lg">{{ __('Modell-Vergleich') }}</flux:heading>
            <flux:text class="mt-1">{{ __('Leistungskennzahlen der getesteten KI-Modelle im Überblick.') }}</flux:text>
        </div>
        @if($this->availableRuns->isNotEmpty())
            <flux:select wire:model.live="selectedRunId" class="w-56 shrink-0" size="sm">
                <flux:select.option value="">{{ __('Alle Läufe') }}</flux:select.option>
                @foreach($this->availableRuns as $run)
                    <flux:select.option :value="$run->id">
                        {{ $run->scenario->name }} — {{ $run->created_at->format('d.m.Y') }}
                    </flux:select.option>
                @endforeach
            </flux:select>
        @endif
    </div>

    @if(empty($this->chartData))
        {{-- Empty State --}}
        <div class="mt-6 rounded-xl border-2 border-dashed border-zinc-200 bg-white dark:border-zinc-700 dark:bg-zinc-800/50">
            <div class="flex flex-col items-center justify-center px-6 py-12">
                <div class="flex size-14 items-center justify-center rounded-2xl bg-zinc-100 ring-1 ring-zinc-900/5 dark:bg-zinc-800 dark:ring-white/10">
                    <flux:icon.chart-bar class="size-7 text-zinc-400 dark:text-zinc-500" />
                </div>
                <flux:heading size="lg" class="mt-5">{{ __('Noch keine Ergebnisse') }}</flux:heading>
                <flux:text class="mt-2 max-w-sm text-center">{{ __('Führen Sie einen Benchmark durch, um Modell-Vergleiche zu sehen.') }}</flux:text>
            </div>
        </div>
    @else
      <div wire:key="charts-{{ $selectedRunId ?: 'all' }}">
        {{-- Row 1: Kosten, Geschwindigkeit, Qualität (each 1/3) --}}
        <div class="mt-4 grid gap-3 sm:grid-cols-3">
            {{-- Kosten Chart --}}
            <flux:card class="!p-4">
                <flux:heading size="sm" class="mb-2">{{ __('Kosten (Ø)') }}</flux:heading>
                <flux:chart wire:model="chartData" class="aspect-[2/1]">
                    <flux:chart.svg>
                        <flux:chart.bar field="cost" class="text-emerald-500 dark:text-emerald-400" radius="0" width="85%" />
                        <flux:chart.axis axis="x" field="model" scale="categorical">
                            <flux:chart.axis.tick />
                            <flux:chart.axis.line />
                        </flux:chart.axis>
                        <flux:chart.axis axis="y" tick-prefix="$" :format="['maximumFractionDigits' => 4]">
                            <flux:chart.axis.grid />
                            <flux:chart.axis.tick />
                        </flux:chart.axis>
                        <flux:chart.cursor type="area" />
                    </flux:chart.svg>
                    <flux:chart.tooltip>
                        <flux:chart.tooltip.heading field="model" />
                        <flux:chart.tooltip.value field="cost" label="{{ __('Kosten') }}" prefix="$" :format="['maximumFractionDigits' => 6]" />
                    </flux:chart.tooltip>
                </flux:chart>
            </flux:card>

            {{-- Geschwindigkeit Chart --}}
            <flux:card class="!p-4">
                <flux:heading size="sm" class="mb-2">{{ __('Geschwindigkeit (Ø)') }}</flux:heading>
                <flux:chart wire:model="chartData" class="aspect-[2/1]">
                    <flux:chart.svg>
                        <flux:chart.bar field="duration" class="text-sky-500 dark:text-sky-400" radius="0" width="85%" />
                        <flux:chart.axis axis="x" field="model" scale="categorical">
                            <flux:chart.axis.tick />
                            <flux:chart.axis.line />
                        </flux:chart.axis>
                        <flux:chart.axis axis="y" tick-suffix="s" :format="['maximumFractionDigits' => 1]">
                            <flux:chart.axis.grid />
                            <flux:chart.axis.tick />
                        </flux:chart.axis>
                        <flux:chart.cursor type="area" />
                    </flux:chart.svg>
                    <flux:chart.tooltip>
                        <flux:chart.tooltip.heading field="model" />
                        <flux:chart.tooltip.value field="duration" label="{{ __('Dauer') }}" :format="['maximumFractionDigits' => 1]" suffix="s" />
                    </flux:chart.tooltip>
                </flux:chart>
            </flux:card>

            {{-- Qualität Chart --}}
            <flux:card class="!p-4">
                <flux:heading size="sm" class="mb-2">{{ __('Qualität (Ø)') }}</flux:heading>
                <flux:chart wire:model="chartData" class="aspect-[2/1]">
                    <flux:chart.svg>
                        <flux:chart.bar field="quality" class="text-violet-500 dark:text-violet-400" radius="0" width="85%" />
                        <flux:chart.axis axis="x" field="model" scale="categorical">
                            <flux:chart.axis.tick />
                            <flux:chart.axis.line />
                        </flux:chart.axis>
                        <flux:chart.axis axis="y" tick-values="[0, 1, 2, 3, 4, 5]">
                            <flux:chart.axis.grid />
                            <flux:chart.axis.tick />
                        </flux:chart.axis>
                        <flux:chart.cursor type="area" />
                    </flux:chart.svg>
                    <flux:chart.tooltip>
                        <flux:chart.tooltip.heading field="model" />
                        <flux:chart.tooltip.value field="quality" label="{{ __('Score') }}" :format="['maximumFractionDigits' => 1]" />
                    </flux:chart.tooltip>
                </flux:chart>
            </flux:card>
        </div>

        {{-- Row 2: Gesamtbewertung (2/3) + Token-Nutzung (1/3) --}}
        <div class="mt-3 grid gap-3 sm:grid-cols-3">
            {{-- Gesamtbewertung Chart (2/3) --}}
            <flux:card class="!p-4 sm:col-span-2">
                <flux:heading size="sm" class="mb-2">{{ __('Gesamtbewertung') }}</flux:heading>
                <flux:chart wire:model="overviewData" class="aspect-[3/1]">
                    <flux:chart.svg>
                        <flux:chart.group>
                            <flux:chart.bar field="cost_pct" class="text-emerald-500 dark:text-emerald-400" radius="0" />
                            <flux:chart.bar field="speed_pct" class="text-sky-500 dark:text-sky-400" radius="0" />
                            <flux:chart.bar field="quality_pct" class="text-violet-500 dark:text-violet-400" radius="0" />
                        </flux:chart.group>
                        <flux:chart.axis axis="x" field="model" scale="categorical">
                            <flux:chart.axis.tick />
                            <flux:chart.axis.line />
                        </flux:chart.axis>
                        <flux:chart.axis axis="y" tick-suffix="%" tick-start="0" tick-end="100">
                            <flux:chart.axis.grid />
                            <flux:chart.axis.tick />
                        </flux:chart.axis>
                        <flux:chart.cursor type="area" />
                    </flux:chart.svg>
                    <div class="flex justify-center gap-4 pt-2 text-xs">
                        <flux:chart.legend label="{{ __('Kosten') }}">
                            <flux:chart.legend.indicator class="bg-emerald-500" />
                        </flux:chart.legend>
                        <flux:chart.legend label="{{ __('Geschwindigkeit') }}">
                            <flux:chart.legend.indicator class="bg-sky-500" />
                        </flux:chart.legend>
                        <flux:chart.legend label="{{ __('Qualität') }}">
                            <flux:chart.legend.indicator class="bg-violet-500" />
                        </flux:chart.legend>
                    </div>
                    <flux:chart.tooltip>
                        <flux:chart.tooltip.heading field="model" />
                        <flux:chart.tooltip.value field="cost_pct" label="{{ __('Kosten') }}" suffix="%" />
                        <flux:chart.tooltip.value field="speed_pct" label="{{ __('Geschwindigkeit') }}" suffix="%" />
                        <flux:chart.tooltip.value field="quality_pct" label="{{ __('Qualität') }}" suffix="%" />
                    </flux:chart.tooltip>
                </flux:chart>
            </flux:card>

            {{-- Token-Nutzung Chart (1/3) --}}
            <flux:card class="!p-4">
                <flux:heading size="sm" class="mb-2">{{ __('Token-Nutzung (Ø)') }}</flux:heading>
                <flux:chart wire:model="chartData" class="aspect-[2/1]">
                    <flux:chart.svg>
                        <flux:chart.stack width="65%">
                            <flux:chart.bar field="prompt_tokens" class="text-amber-500 dark:text-amber-400" />
                            <flux:chart.bar field="completion_tokens" class="text-orange-500 dark:text-orange-400" radius="0" />
                        </flux:chart.stack>
                        <flux:chart.axis axis="x" field="model" scale="categorical">
                            <flux:chart.axis.tick />
                            <flux:chart.axis.line />
                        </flux:chart.axis>
                        <flux:chart.axis axis="y" :format="['useGrouping' => true, 'notation' => 'compact']">
                            <flux:chart.axis.grid />
                            <flux:chart.axis.tick />
                        </flux:chart.axis>
                        <flux:chart.cursor type="area" />
                    </flux:chart.svg>
                    <div class="flex justify-center gap-4 pt-2 text-xs">
                        <flux:chart.legend label="Prompt">
                            <flux:chart.legend.indicator class="bg-amber-500" />
                        </flux:chart.legend>
                        <flux:chart.legend label="Completion">
                            <flux:chart.legend.indicator class="bg-orange-500" />
                        </flux:chart.legend>
                    </div>
                    <flux:chart.tooltip>
                        <flux:chart.tooltip.heading field="model" />
                        <flux:chart.tooltip.value field="prompt_tokens" label="Prompt" :format="['useGrouping' => true]" />
                        <flux:chart.tooltip.value field="completion_tokens" label="Completion" :format="['useGrouping' => true]" />
                    </flux:chart.tooltip>
                </flux:chart>
            </flux:card>
        </div>
      </div>
    @endif
</div>
