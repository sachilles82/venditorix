<div>
    {{-- Page Header --}}
    <div class="flex items-start justify-between gap-4">
        <div class="flex items-start gap-4">
            <div class="flex size-12 shrink-0 items-center justify-center rounded-xl bg-zinc-900 dark:bg-zinc-100">
                <flux:icon.beaker class="size-6 text-white dark:text-zinc-900" />
            </div>
            <div class="min-w-0">
                <div class="flex items-center gap-3">
                    <flux:heading size="xl">{{ __('AI Benchmarks') }}</flux:heading>
                    @if($runs->total() > 0)
                        <flux:badge color="zinc" size="sm">{{ $runs->total() }} {{ __('Läufe') }}</flux:badge>
                    @endif
                </div>
                <flux:text class="mt-1">{{ __('Vergleichen Sie KI-Modelle anhand vordefinierter Verkaufsszenarien.') }}</flux:text>
            </div>
        </div>
        <flux:button variant="primary" :href="route('benchmarks.create')" wire:navigate icon="play" class="shrink-0">
            {{ __('Benchmark starten') }}
        </flux:button>
    </div>

    @if($this->totalRunsExist)
        {{-- Tabs --}}
        <flux:tabs wire:model="tab" class="mt-6">
            <flux:tab name="runs" icon="table-cells">{{ __('Läufe') }}</flux:tab>
            <flux:tab name="charts" icon="chart-bar">{{ __('Charts') }}</flux:tab>
        </flux:tabs>

        {{-- Runs Tab --}}
        <div x-show="$wire.tab === 'runs'" class="mt-4">
            {{-- Cost Cards --}}
            <div class="mb-4 grid grid-cols-3 gap-4">
                <flux:card>
                    <flux:text>{{ __('Gesamtkosten') }}</flux:text>
                    <flux:heading size="xl" class="mt-2 tabular-nums">${{ number_format($this->totalCost, 2) }}</flux:heading>
                    @if($this->totalEvaluationCost > 0)
                        <flux:text class="mt-1 text-xs text-zinc-400">
                            {{ __('davon Bewertung') }}:
                            @foreach($this->evaluationCostBreakdown as $label => $cost)
                                {{ $label }}: ${{ number_format($cost, 4) }}@if(! $loop->last) · @endif
                            @endforeach
                            @if(count($this->evaluationCostBreakdown) > 1)
                                · {{ __('Gesamt') }}: ${{ number_format($this->totalEvaluationCost, 4) }}
                            @endif
                        </flux:text>
                    @endif
                </flux:card>

                <flux:card class="col-span-2 !p-4">
                    <flux:heading size="sm" class="mb-2">{{ $this->costChartHeading }}</flux:heading>
                    @if(count($this->costPerModel) > 0)
                        <flux:chart wire:model="costPerModel" wire:key="cost-chart-{{ $this->selectedRunId }}-{{ $this->scenarioFilter }}" class="aspect-[3/1]">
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
                            </flux:chart.svg>
                            <flux:chart.tooltip>
                                <flux:chart.tooltip.heading field="model" />
                                <flux:chart.tooltip.value field="cost" label="{{ __('Kosten') }}" prefix="$" :format="['maximumFractionDigits' => 4]" />
                            </flux:chart.tooltip>
                        </flux:chart>
                    @else
                        <flux:text class="mt-2 text-zinc-400">{{ __('Noch keine Kostendaten.') }}</flux:text>
                    @endif
                </flux:card>
            </div>

            {{-- Filters --}}
            <div class="mb-4 flex flex-wrap items-end justify-end gap-3">
                <div class="w-52">
                    <flux:select wire:model.live="scenarioFilter" size="sm">
                        <flux:select.option value="">{{ __('Alle Szenarien') }}</flux:select.option>
                        @foreach($this->scenarios as $scenario)
                            <flux:select.option value="{{ $scenario->id }}">{{ $scenario->name }}</flux:select.option>
                        @endforeach
                    </flux:select>
                </div>
                <div class="w-44">
                    <flux:select wire:model.live="statusFilter" size="sm">
                        <flux:select.option value="">{{ __('Alle Status') }}</flux:select.option>
                        @foreach(\App\Enums\BenchmarkRunStatus::cases() as $status)
                            <flux:select.option value="{{ $status->value }}">{{ $status->label() }}</flux:select.option>
                        @endforeach
                    </flux:select>
                </div>
                <div class="w-28">
                    <flux:select wire:model.live="perPage" size="sm">
                        <flux:select.option value="10">10</flux:select.option>
                        <flux:select.option value="20">20</flux:select.option>
                        <flux:select.option value="50">50</flux:select.option>
                    </flux:select>
                </div>
            </div>

            {{-- Selected Run Badge --}}
            @if($this->selectedRunId)
                <div class="mb-2">
                    <flux:badge color="blue" size="sm">
                        <flux:icon.chart-bar class="size-3" />
                        <span>{{ $this->selectedRunLabel }}</span>
                        <button type="button" wire:click="clearRunCost" class="-mr-1 ml-1">
                            <flux:icon.x-mark class="size-3" />
                        </button>
                    </flux:badge>
                </div>
            @endif

            {{-- Table --}}
            <flux:table :paginate="$runs">
                <flux:table.columns>
                    <flux:table.column class="w-12"></flux:table.column>
                    <flux:table.column sortable :sorted="$sortBy === 'scenario'" :direction="$sortDirection" wire:click="sort('scenario')">{{ __('Szenario') }}</flux:table.column>
                    <flux:table.column sortable :sorted="$sortBy === 'results_count'" :direction="$sortDirection" wire:click="sort('results_count')">{{ __('Modelle') }}</flux:table.column>
                    <flux:table.column>{{ __('Größen') }}</flux:table.column>
                    <flux:table.column sortable :sorted="$sortBy === 'results_sum_total_cost'" :direction="$sortDirection" wire:click="sort('results_sum_total_cost')">{{ __('Kosten') }}</flux:table.column>
                    <flux:table.column sortable :sorted="$sortBy === 'status'" :direction="$sortDirection" wire:click="sort('status')">{{ __('Status') }}</flux:table.column>
                    <flux:table.column sortable :sorted="$sortBy === 'created_at'" :direction="$sortDirection" wire:click="sort('created_at')">{{ __('Datum') }}</flux:table.column>
                </flux:table.columns>

                <flux:table.rows>
                    @forelse($runs as $run)
                        <flux:table.row :key="$run->id">
                            <flux:table.cell>
                                <flux:button variant="ghost" size="xs" icon="chart-bar" wire:click="showRunCost({{ $run->id }})" />
                            </flux:table.cell>
                            <flux:table.cell variant="strong">
                                <a href="{{ route('benchmarks.show', $run) }}" wire:navigate class="underline decoration-zinc-300 underline-offset-4 hover:decoration-zinc-500 dark:decoration-zinc-600 dark:hover:decoration-zinc-400">{{ $run->scenario->name }}</a>
                            </flux:table.cell>
                            <flux:table.cell>{{ $run->results_count }}</flux:table.cell>
                            <flux:table.cell>
                                <div class="flex gap-1">
                                    @foreach($run->selected_sizes ?? [] as $size)
                                        <flux:badge color="zinc" size="sm" inset="top bottom">{{ strtoupper(mb_substr($size, 0, 1)) }}</flux:badge>
                                    @endforeach
                                </div>
                            </flux:table.cell>
                            <flux:table.cell class="whitespace-nowrap">${{ number_format($run->results_sum_total_cost ?? 0, 2) }}</flux:table.cell>
                            <flux:table.cell>
                                <flux:badge :color="$run->status->color()" size="sm" inset="top bottom">{{ $run->status->label() }}</flux:badge>
                            </flux:table.cell>
                            <flux:table.cell class="whitespace-nowrap">{{ $run->created_at->format('d.m.Y H:i') }}</flux:table.cell>
                        </flux:table.row>
                    @empty
                        <flux:table.row>
                            <flux:table.cell colspan="7" class="text-center">
                                <flux:text>{{ __('Keine Benchmark-Läufe gefunden.') }}</flux:text>
                            </flux:table.cell>
                        </flux:table.row>
                    @endforelse
                </flux:table.rows>
            </flux:table>
        </div>

        {{-- Charts Tab --}}
        <div x-show="$wire.tab === 'charts'" class="mt-4">
            <livewire:benchmarks.charts :scenario-filter="$scenarioFilter" />
        </div>
    @else
        {{-- Empty State --}}
        <div class="mt-6 rounded-xl border-2 border-dashed border-zinc-200 bg-white dark:border-zinc-700 dark:bg-zinc-800/50">
            <div class="flex flex-col items-center justify-center px-6 py-16">
                <div class="flex size-14 items-center justify-center rounded-2xl bg-zinc-100 ring-1 ring-zinc-900/5 dark:bg-zinc-800 dark:ring-white/10">
                    <flux:icon.chart-bar class="size-7 text-zinc-400 dark:text-zinc-500" />
                </div>
                <flux:heading size="lg" class="mt-5">{{ __('Noch keine Benchmarks ausgeführt') }}</flux:heading>
                <flux:text class="mt-2 max-w-sm text-center">{{ __('Starten Sie Ihren ersten Benchmark, um KI-Modelle zu vergleichen.') }}</flux:text>
                <flux:button variant="primary" :href="route('benchmarks.create')" wire:navigate class="mt-8" icon="play">
                    {{ __('Ersten Benchmark starten') }}
                </flux:button>
            </div>
        </div>
    @endif
</div>
