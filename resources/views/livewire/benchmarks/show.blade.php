@php
    $isRunning = !$benchmarkRun->isFinished();
    $pendingResults = $this->results->filter(fn($r) => $r->status === \App\Enums\BenchmarkResultStatus::Pending);
    $qualityChecks = [
        'has_valid_json' => 'JSON valide',
        'has_abcd_structure' => 'A+B+C+D Struktur',
        'formality_consistent' => 'Anrede konsistent',
        'belief_referenced' => 'Belief referenziert',
        'block_count_correct' => 'Block-Anzahl korrekt',
    ];
    $evaluationCriteria = [
        'gedankenlesen_effekt' => 'Gedankenlesen-Effekt',
        'belief_stimmigkeit' => 'Belief-Stimmigkeit',
        'natuerlichkeit' => 'Natürlichkeit',
        'zielgruppen_passung' => 'Zielgruppen-Passung',
        'dramaturgie' => 'Dramaturgie',
        'formeltreue' => 'Formeltreue',
    ];

    if ($this->scenarioKernel) {
        $evaluationCriteria['empathy_alignment'] = 'Empathy-Verankerung';
    }
@endphp

<div
    @if($isRunning || $isEvaluating) wire:poll.2s @endif
    @if($pendingResults->isNotEmpty())
        x-init="$wire.startRun()"
    @endif
>
    {{-- Breadcrumbs --}}
    <flux:breadcrumbs class="mb-6">
        <flux:breadcrumbs.item :href="route('benchmarks.index')" wire:navigate>{{ __('Benchmarks') }}</flux:breadcrumbs.item>
        <flux:breadcrumbs.item>{{ $benchmarkRun->scenario->name }}</flux:breadcrumbs.item>
    </flux:breadcrumbs>

    {{-- Header --}}
    <div class="flex items-start justify-between gap-4">
        <div class="flex items-start gap-4">
            <div class="flex size-12 shrink-0 items-center justify-center rounded-xl bg-zinc-900 dark:bg-zinc-100">
                <flux:icon.chart-bar-square class="size-6 text-white dark:text-zinc-900" />
            </div>
            <div class="min-w-0">
                <div class="flex items-center gap-3">
                    <flux:heading size="xl" class="truncate">{{ $benchmarkRun->scenario->name }}</flux:heading>
                    <flux:badge :color="$benchmarkRun->status->color()" size="sm" class="shrink-0">
                        {{ $benchmarkRun->status->label() }}
                    </flux:badge>
                </div>
                <div class="mt-1.5 flex flex-wrap items-center gap-x-3 gap-y-1">
                    <flux:badge size="sm" color="zinc">{{ $benchmarkRun->scenario->industry->name }}</flux:badge>
                    @if($benchmarkRun->scenario->product)
                        <flux:badge size="sm" color="zinc">{{ $benchmarkRun->scenario->product->name }}</flux:badge>
                    @endif
                    <flux:text class="text-xs">{{ $benchmarkRun->created_at->format('d.m.Y H:i') }}</flux:text>
                </div>
                @if($this->scenarioKernel)
                    <div class="mt-2 flex items-center gap-2 text-xs text-emerald-600 dark:text-emerald-400">
                        <flux:icon.heart class="size-3.5" />
                        <span class="font-medium">{{ __('Empathy Kernel:') }}</span>
                        <span>
                            {{ count($this->scenarioKernel['fears'] ?? []) }} Fears,
                            {{ count($this->scenarioKernel['longings'] ?? []) }} Longings,
                            {{ count($this->scenarioKernel['mirrorTokens'] ?? []) }} Tokens
                        </span>
                    </div>
                @endif
            </div>
        </div>

        @if($benchmarkRun->isFinished())
            <div class="flex items-center gap-2 shrink-0" wire:key="eval-controls">
                <flux:select wire:model.live="evaluatorProvider" size="sm" class="w-40">
                    @foreach($this->evaluatorModels as $slug => $provider)
                        <flux:select.option value="{{ $slug }}">{{ $provider['label'] }}</flux:select.option>
                    @endforeach
                </flux:select>
                <flux:select wire:model.live="evaluatorModel" size="sm" class="w-48">
                    @foreach($this->evaluatorModels[$evaluatorProvider]['models'] ?? [] as $modelSlug => $modelConfig)
                        <flux:select.option value="{{ $modelSlug }}">{{ $modelConfig['label'] }}</flux:select.option>
                    @endforeach
                </flux:select>
                <flux:button
                    wire:click="evaluateRun"
                    :disabled="$isEvaluating"
                    size="sm"
                    variant="primary"
                    :icon="$isEvaluating ? 'arrow-path' : 'sparkles'"
                    :class="$isEvaluating ? '[&_[data-flux-icon]]:animate-spin' : ''"
                >
                    {{ $isEvaluating ? __('Bewerte...') : __('KI-Bewertung') }}
                </flux:button>
            </div>
        @endif
    </div>

    <flux:separator class="my-6" />

    {{-- Section: Model Toggle Buttons + Sort --}}
    @if($this->results->isNotEmpty())
        <div class="mb-8 flex flex-wrap items-center justify-between gap-4">
            <div class="flex flex-wrap items-center gap-2">
                @foreach($this->results as $result)
                    <flux:button
                        wire:key="toggle-{{ $result->id }}"
                        wire:click="toggleModel({{ $result->id }})"
                        size="sm"
                        :variant="in_array($result->id, $selectedModels) ? 'filled' : 'subtle'"
                    >{{ $result->modelLabel() }}</flux:button>
                @endforeach
            </div>

            <flux:radio.group wire:model.live="sortBy" variant="segmented" size="sm">
                <flux:radio value="quality" icon="sparkles" label="Beste" />
                <flux:radio value="cost" icon="currency-dollar" label="Preis" />
                <flux:radio value="speed" icon="bolt" label="Schnelligkeit" />
            </flux:radio.group>
        </div>

        @if($this->availableSizes && count($this->availableSizes) > 1)
            <div class="mb-8 flex items-center gap-3">
                <flux:text class="text-xs font-medium text-zinc-500">{{ __('Länge') }}:</flux:text>
                <flux:radio.group wire:model.live="selectedSize" variant="segmented" size="sm">
                    @foreach($this->availableSizes as $size)
                        @php
                            $sizeLabel = match($size) {
                                'kurz' => __('Kurz'),
                                'mittel' => __('Mittel'),
                                'lang' => __('Lang'),
                                default => $size,
                            };
                            $sizeIcon = match($size) {
                                'kurz' => 'bolt',
                                'mittel' => 'document-text',
                                'lang' => 'book-open',
                                default => 'document',
                            };
                        @endphp
                        <flux:radio :value="$size" :icon="$sizeIcon" :label="$sizeLabel" />
                    @endforeach
                </flux:radio.group>
            </div>
        @endif
    @endif

    {{-- Section: Comparison Area --}}
    @if($this->selectedResults->isNotEmpty())
        <div class="overflow-x-auto rounded-md border border-zinc-200 bg-white shadow-sm dark:border-zinc-700 dark:bg-zinc-800">

            {{-- Column headers: Model name + badge inline --}}
            <table class="w-full text-sm">
                <thead>
                    <tr class="border-b border-zinc-200 dark:border-zinc-700">
                        <th class="sticky left-0 z-10 bg-white px-4 py-3 dark:bg-zinc-800"></th>
                        @foreach($this->selectedResults as $result)
                            <th wire:key="th-{{ $result->id }}" class="min-w-[180px] px-4 py-3 text-center">
                                <div class="flex items-center justify-center gap-2">
                                    <span class="font-semibold text-zinc-900 dark:text-zinc-100">{{ $result->modelLabel() }}</span>
                                    @if($result->status === \App\Enums\BenchmarkResultStatus::Completed && $result->quality_score !== null)
                                        <flux:badge
                                            size="sm"
                                            :color="$result->quality_score >= 4 ? 'green' : ($result->quality_score >= 2 ? 'amber' : 'red')"
                                        >{{ $result->quality_score }}/5</flux:badge>
                                    @else
                                        <flux:badge size="sm" :color="$result->status->color()">
                                            {{ $result->status->label() }}
                                        </flux:badge>
                                    @endif
                                </div>
                            </th>
                        @endforeach
                    </tr>
                </thead>

                <tbody x-data="{ metriken: true, qualitaet: false, kiBewertung: true }">
                    {{-- Metriken sub-header (collapsible) --}}
                    <tr class="cursor-pointer select-none" @click="metriken = !metriken">
                        <td class="sticky left-0 z-10 bg-zinc-50 px-4 py-2.5 dark:bg-zinc-900/50" colspan="{{ $this->selectedResults->count() + 1 }}">
                            <div class="flex items-center justify-between">
                                <span class="whitespace-nowrap text-xs font-bold tracking-wider text-zinc-600 uppercase dark:text-zinc-300">
                                    {{ __('Metriken') }}
                                </span>
                                <flux:icon.chevron-down class="size-4 text-zinc-400 transition-transform duration-200" ::class="metriken ? 'rotate-180' : ''" />
                            </div>
                        </td>
                    </tr>

                    {{-- Tokens row --}}
                    <tr x-show="metriken" x-collapse class="border-t border-zinc-100 dark:border-zinc-700/50">
                        <td class="sticky left-0 z-10 bg-white px-4 py-2.5 text-left font-medium text-zinc-500 dark:bg-zinc-800 dark:text-zinc-400">
                            {{ __('Tokens') }}
                        </td>
                        @foreach($this->selectedResults as $result)
                            @if($result->status === \App\Enums\BenchmarkResultStatus::Completed)
                                @php $totalTokens = $result->prompt_tokens + $result->completion_tokens; @endphp
                                <td wire:key="tokens-{{ $result->id }}" @class([
                                    'min-w-[180px] px-4 py-2.5 text-center font-semibold text-zinc-900 dark:text-zinc-100',
                                    '!text-green-600 dark:!text-green-400' => $totalTokens === $this->bestValues['tokens'],
                                ])>
                                    {{ number_format($totalTokens, 0, ',', '.') }}
                                </td>
                            @else
                                <td wire:key="tokens-{{ $result->id }}" class="min-w-[180px] px-4 py-2.5 text-center">
                                    @include('livewire.benchmarks.partials.status-cell', ['result' => $result])
                                </td>
                            @endif
                        @endforeach
                    </tr>

                    {{-- Kosten row --}}
                    <tr x-show="metriken" x-collapse class="border-t border-zinc-100 dark:border-zinc-700/50">
                        <td class="sticky left-0 z-10 bg-white px-4 py-2.5 text-left font-medium text-zinc-500 dark:bg-zinc-800 dark:text-zinc-400">
                            {{ __('Kosten') }}
                        </td>
                        @foreach($this->selectedResults as $result)
                            @if($result->status === \App\Enums\BenchmarkResultStatus::Completed)
                                @php
                                    $currentCost = $this->currentCosts[$result->id] ?? 0;
                                    $isCheapest = $this->bestValues['cost'] !== null && abs($currentCost - $this->bestValues['cost']) < 0.000001;
                                    $costMultiplier = ($this->bestValues['cost'] && $this->bestValues['cost'] > 0) ? $currentCost / $this->bestValues['cost'] : null;
                                @endphp
                                <td wire:key="cost-{{ $result->id }}" @class([
                                    'min-w-[180px] px-4 py-2.5 text-center text-zinc-900 dark:text-zinc-100',
                                    '!text-green-600 dark:!text-green-400' => $isCheapest,
                                ])>
                                    <span class="font-semibold">${{ number_format($currentCost, 4, ',', '.') }}</span>
                                    @if($costMultiplier !== null)
                                        <div class="mt-0.5">
                                            @if($isCheapest)
                                                <span class="text-[10px] font-medium text-green-600 dark:text-green-400">{{ __('günstigste') }}</span>
                                            @else
                                                <span class="text-[10px] font-medium text-zinc-400 dark:text-zinc-500">{{ number_format($costMultiplier, 1, ',', '.') }}x</span>
                                            @endif
                                        </div>
                                    @endif
                                </td>
                            @else
                                <td wire:key="cost-{{ $result->id }}" class="min-w-[180px] px-4 py-2.5 text-center">
                                    @include('livewire.benchmarks.partials.status-cell', ['result' => $result])
                                </td>
                            @endif
                        @endforeach
                    </tr>

                    {{-- Dauer row --}}
                    <tr x-show="metriken" x-collapse class="border-t border-zinc-100 dark:border-zinc-700/50">
                        <td class="sticky left-0 z-10 bg-white px-4 py-2.5 text-left font-medium text-zinc-500 dark:bg-zinc-800 dark:text-zinc-400">
                            {{ __('Dauer') }}
                        </td>
                        @foreach($this->selectedResults as $result)
                            @if($result->status === \App\Enums\BenchmarkResultStatus::Completed)
                                @php
                                    $isFastest = $result->duration_ms === $this->bestValues['duration'];
                                    $durationMultiplier = ($this->bestValues['duration'] && $this->bestValues['duration'] > 0) ? $result->duration_ms / $this->bestValues['duration'] : null;
                                @endphp
                                <td wire:key="duration-{{ $result->id }}" @class([
                                    'min-w-[180px] px-4 py-2.5 text-center text-zinc-900 dark:text-zinc-100',
                                    '!text-green-600 dark:!text-green-400' => $isFastest,
                                ])>
                                    <span class="font-semibold">{{ number_format($result->duration_ms / 1000, 1, ',', '.') }}s</span>
                                    @if($durationMultiplier !== null)
                                        <div class="mt-0.5">
                                            @if($isFastest)
                                                <span class="text-[10px] font-medium text-green-600 dark:text-green-400">{{ __('schnellste') }}</span>
                                            @else
                                                <span class="text-[10px] font-medium text-zinc-400 dark:text-zinc-500">{{ number_format($durationMultiplier, 1, ',', '.') }}x</span>
                                            @endif
                                        </div>
                                    @endif
                                </td>
                            @elseif($result->status === \App\Enums\BenchmarkResultStatus::Failed || $result->status === \App\Enums\BenchmarkResultStatus::Error)
                                <td wire:key="duration-{{ $result->id }}" class="min-w-[180px] px-4 py-2.5 text-center">
                                    <span class="text-zinc-400 dark:text-zinc-500">&mdash;</span>
                                </td>
                            @elseif($result->started_at)
                                {{-- Running with started_at: live counter from actual start time --}}
                                <td wire:key="duration-{{ $result->id }}" class="min-w-[180px] px-4 py-2.5 text-center"
                                    x-data="{ start: {{ $result->started_at->getTimestampMs() }}, elapsed: 0, interval: null }"
                                    x-init="elapsed = (Date.now() - start) / 1000; interval = setInterval(() => elapsed = (Date.now() - start) / 1000, 100)"
                                    x-on:remove.window="clearInterval(interval)"
                                >
                                    <span class="tabular-nums font-semibold text-amber-600 dark:text-amber-400" x-text="elapsed.toFixed(1).replace('.', ',') + 's'">0,0s</span>
                                </td>
                            @else
                                {{-- Pending, no started_at yet: static 0,0s --}}
                                <td wire:key="duration-{{ $result->id }}" class="min-w-[180px] px-4 py-2.5 text-center">
                                    <span class="tabular-nums font-semibold text-zinc-400 dark:text-zinc-500">0,0s</span>
                                </td>
                            @endif
                        @endforeach
                    </tr>

                    {{-- Bewertungskosten row --}}
                    @if($this->hasEvaluation)
                        <tr x-show="metriken" x-collapse class="border-t border-zinc-100 dark:border-zinc-700/50">
                            <td class="sticky left-0 z-10 bg-white px-4 py-2.5 text-left font-medium text-zinc-500 dark:bg-zinc-800 dark:text-zinc-400">
                                {{ __('Bewertung') }}
                            </td>
                            @foreach($this->selectedResults as $result)
                                @php $eval = $this->activeEvaluations[$result->id] ?? null; @endphp
                                <td wire:key="eval-cost-{{ $result->id }}-{{ $activeEvaluationTab }}" class="min-w-[180px] px-4 py-2.5 text-center">
                                    @if($eval?->cost)
                                        <span class="font-semibold text-zinc-900 dark:text-zinc-100">${{ number_format($eval->cost, 4, ',', '.') }}</span>
                                        <div class="mt-0.5">
                                            <span class="text-[10px] font-medium text-zinc-400 dark:text-zinc-500">
                                                {{ $eval->modelLabel() }}
                                            </span>
                                        </div>
                                    @else
                                        <span class="text-zinc-400 dark:text-zinc-500">&mdash;</span>
                                    @endif
                                </td>
                            @endforeach
                        </tr>
                    @endif

                    {{-- Qualitätsprüfungen sub-header (collapsible) --}}
                    <tr class="cursor-pointer select-none border-t border-zinc-200 dark:border-zinc-700" @click="qualitaet = !qualitaet">
                        <td class="sticky left-0 z-10 bg-zinc-50 px-4 py-2.5 dark:bg-zinc-900/50" colspan="{{ $this->selectedResults->count() + 1 }}">
                            <div class="flex items-center justify-between">
                                <span class="whitespace-nowrap text-xs font-bold tracking-wider text-zinc-600 uppercase dark:text-zinc-300">
                                    {{ __('Qualitätsprüfungen') }}
                                </span>
                                <flux:icon.chevron-down class="size-4 text-zinc-400 transition-transform duration-200" ::class="qualitaet ? 'rotate-180' : ''" />
                            </div>
                        </td>
                    </tr>

                    @foreach($qualityChecks as $key => $label)
                        <tr x-show="qualitaet" x-collapse class="border-t border-zinc-100 dark:border-zinc-700/50">
                            <td class="sticky left-0 z-10 bg-white px-4 py-2.5 text-left font-medium text-zinc-500 dark:bg-zinc-800 dark:text-zinc-400">
                                {{ $label }}
                            </td>
                            @foreach($this->selectedResults as $result)
                                <td wire:key="qc-{{ $key }}-{{ $result->id }}" class="min-w-[180px] px-4 py-2.5 text-center">
                                    @if($result->status === \App\Enums\BenchmarkResultStatus::Completed && $result->quality_details)
                                        @if($result->quality_details[$key] ?? false)
                                            <flux:icon.check class="mx-auto size-4 text-green-500" />
                                        @else
                                            <flux:icon.x-mark class="mx-auto size-4 text-red-500" />
                                        @endif
                                    @elseif($result->status === \App\Enums\BenchmarkResultStatus::Failed || $result->status === \App\Enums\BenchmarkResultStatus::Error)
                                        <span class="text-zinc-400 dark:text-zinc-500">&mdash;</span>
                                    @else
                                        <flux:skeleton class="mx-auto size-4 rounded" animate="shimmer" />
                                    @endif
                                </td>
                            @endforeach
                        </tr>
                    @endforeach

                    {{-- KI-Bewertung sub-header (collapsible, always visible) --}}
                    <tr class="cursor-pointer select-none border-t border-zinc-200 dark:border-zinc-700" @click="kiBewertung = !kiBewertung">
                        <td class="sticky left-0 z-10 bg-zinc-50 px-4 py-2.5 dark:bg-zinc-900/50" colspan="{{ $this->selectedResults->count() + 1 }}">
                            <div class="flex items-center justify-between">
                                <div class="flex items-center gap-2">
                                    <span class="whitespace-nowrap text-xs font-bold tracking-wider text-zinc-600 uppercase dark:text-zinc-300">
                                        {{ __('KI-Bewertung') }}
                                    </span>
                                    @foreach($this->evaluationTabs as $tabKey => $tabLabel)
                                        <button
                                            type="button"
                                            wire:click.stop="$set('activeEvaluationTab', '{{ $tabKey }}')"
                                            @class([
                                                'inline-flex items-center rounded-md px-2 py-0.5 text-xs font-medium transition-colors',
                                                'bg-blue-100 text-blue-700 dark:bg-blue-900/50 dark:text-blue-300' => $activeEvaluationTab === $tabKey,
                                                'bg-zinc-100 text-zinc-500 hover:bg-zinc-200 dark:bg-zinc-700 dark:text-zinc-400 dark:hover:bg-zinc-600' => $activeEvaluationTab !== $tabKey,
                                            ])
                                        >{{ $tabLabel }}</button>
                                    @endforeach
                                </div>
                                <flux:icon.chevron-down class="size-4 text-zinc-400 transition-transform duration-200" ::class="kiBewertung ? 'rotate-180' : ''" />
                            </div>
                        </td>
                    </tr>

                    @if($this->hasEvaluation)
                        {{-- Overall score row --}}
                        <tr x-show="kiBewertung" x-collapse class="border-t border-zinc-100 dark:border-zinc-700/50">
                            <td class="sticky left-0 z-10 bg-white px-4 py-2.5 text-left font-medium text-zinc-500 dark:bg-zinc-800 dark:text-zinc-400">
                                {{ __('Gesamt') }}
                            </td>
                            @foreach($this->selectedResults as $result)
                                @php $eval = $this->activeEvaluations[$result->id] ?? null; @endphp
                                <td wire:key="eval-overall-{{ $result->id }}-{{ $activeEvaluationTab }}" class="min-w-[180px] px-4 py-2.5 text-center">
                                    @if($eval?->overall)
                                        <div class="flex items-center justify-center gap-1">
                                            @for($star = 1; $star <= 5; $star++)
                                                <flux:icon.star
                                                    variant="solid"
                                                    @class([
                                                        'size-4',
                                                        'text-amber-400' => $eval->overall >= $star,
                                                        'text-amber-400/50' => $eval->overall >= ($star - 0.5) && $eval->overall < $star,
                                                        'text-zinc-300 dark:text-zinc-600' => $eval->overall < ($star - 0.5),
                                                    ])
                                                />
                                            @endfor
                                            <span class="ml-1 text-sm font-bold text-zinc-900 dark:text-zinc-100">{{ number_format($eval->overall, 1) }}</span>
                                        </div>
                                    @else
                                        <span class="text-zinc-400 dark:text-zinc-500">&mdash;</span>
                                    @endif
                                </td>
                            @endforeach
                        </tr>

                        {{-- Individual criteria rows --}}
                        @foreach($evaluationCriteria as $key => $label)
                            <tr x-show="kiBewertung" x-collapse class="border-t border-zinc-100 dark:border-zinc-700/50">
                                <td class="sticky left-0 z-10 bg-white px-4 py-2.5 text-left font-medium text-zinc-500 dark:bg-zinc-800 dark:text-zinc-400">
                                    {{ $label }}
                                </td>
                                @foreach($this->selectedResults as $result)
                                    @php $eval = $this->activeEvaluations[$result->id] ?? null; @endphp
                                    <td wire:key="eval-{{ $key }}-{{ $result->id }}-{{ $activeEvaluationTab }}" class="min-w-[180px] px-4 py-2.5 text-center">
                                        @if($eval?->scores && isset($eval->scores[$key]))
                                            @php $score = $eval->scores[$key]; @endphp
                                            <div class="flex items-center justify-center gap-2">
                                                <div class="h-1.5 w-16 overflow-hidden rounded-full bg-zinc-200 dark:bg-zinc-700">
                                                    <div @class([
                                                        'h-full rounded-full',
                                                        'bg-red-500' => $score <= 2,
                                                        'bg-amber-500' => $score === 3,
                                                        'bg-green-500' => $score >= 4,
                                                    ]) style="width: {{ $score * 20 }}%"></div>
                                                </div>
                                                <span class="text-xs font-semibold tabular-nums text-zinc-700 dark:text-zinc-300">{{ $score }}/5</span>
                                            </div>
                                        @else
                                            <span class="text-zinc-400 dark:text-zinc-500">&mdash;</span>
                                        @endif
                                    </td>
                                @endforeach
                            </tr>
                        @endforeach

                        {{-- Empathy Alignment Detail (expandable) --}}
                        @if($this->scenarioKernel)
                            <tbody x-data="{ open: false }" x-show="kiBewertung">
                                <tr class="border-t border-zinc-100 dark:border-zinc-700/50">
                                    <td
                                        class="sticky left-0 z-10 cursor-pointer bg-white px-4 py-2.5 text-left dark:bg-zinc-800"
                                        x-on:click="open = !open"
                                        colspan="{{ count($this->selectedResults) + 1 }}"
                                    >
                                        <div class="flex items-center gap-2 text-xs font-medium text-zinc-500 dark:text-zinc-400">
                                            <flux:icon.chevron-right class="size-3 transition-transform" ::class="open && 'rotate-90'" />
                                            <span>{{ __('Empathy-Details anzeigen') }}</span>
                                        </div>
                                    </td>
                                </tr>
                                <tr x-show="open" x-collapse class="border-t border-zinc-100 dark:border-zinc-700/50">
                                    <td class="sticky left-0 z-10 bg-white px-4 py-2.5 align-top dark:bg-zinc-800">
                                        <div class="space-y-1 text-xs text-zinc-500 dark:text-zinc-400">
                                            <div class="font-medium text-zinc-700 dark:text-zinc-300">{{ __('Kernel-Daten') }}</div>
                                            <div>{{ __('Fears:') }} {{ implode(', ', $this->scenarioKernel['fears'] ?? []) }}</div>
                                            <div>{{ __('Longings:') }} {{ implode(', ', $this->scenarioKernel['longings'] ?? []) }}</div>
                                            <div>{{ __('Mirror Tokens:') }} {{ count($this->scenarioKernel['mirrorTokens'] ?? []) }}</div>
                                        </div>
                                    </td>
                                    @foreach($this->selectedResults as $result)
                                        @php $eval = $this->activeEvaluations[$result->id] ?? null; @endphp
                                        <td class="min-w-[180px] px-4 py-2.5 align-top">
                                            @if($eval?->scores && isset($eval->scores['mirror_tokens_found']))
                                                <div class="flex flex-wrap gap-1">
                                                    @foreach($eval->scores['mirror_tokens_found'] as $token)
                                                        <span class="inline-flex items-center gap-1 rounded-full bg-emerald-100 px-2 py-0.5 text-xs text-emerald-700 dark:bg-emerald-900/30 dark:text-emerald-400">
                                                            <flux:icon.check class="size-3" />
                                                            {{ $token }}
                                                        </span>
                                                    @endforeach
                                                </div>
                                                <div class="mt-1 text-xs text-zinc-500">
                                                    {{ count($eval->scores['mirror_tokens_found']) }} / {{ count($this->scenarioKernel['mirrorTokens'] ?? []) }} {{ __('gefunden') }}
                                                </div>
                                            @else
                                                <span class="text-zinc-400 dark:text-zinc-500">&mdash;</span>
                                            @endif
                                        </td>
                                    @endforeach
                                </tr>
                            </tbody>
                        @endif

                        {{-- Summary row --}}
                        <tr x-show="kiBewertung" x-collapse class="border-t border-zinc-100 dark:border-zinc-700/50">
                            <td class="sticky left-0 z-10 bg-white px-4 py-2.5 text-left font-medium text-zinc-500 dark:bg-zinc-800 dark:text-zinc-400">
                                {{ __('Fazit') }}
                            </td>
                            @foreach($this->selectedResults as $result)
                                @php $eval = $this->activeEvaluations[$result->id] ?? null; @endphp
                                <td wire:key="eval-summary-{{ $result->id }}-{{ $activeEvaluationTab }}" class="min-w-[180px] px-4 py-2.5">
                                    @if($eval?->summary)
                                        <p class="text-xs leading-relaxed text-zinc-600 dark:text-zinc-400">{{ $eval->summary }}</p>
                                    @else
                                        <span class="text-zinc-400 dark:text-zinc-500">&mdash;</span>
                                    @endif
                                </td>
                            @endforeach
                        </tr>

                        {{-- Copy button row --}}
                        <tr x-show="kiBewertung" x-collapse class="border-t border-zinc-100 dark:border-zinc-700/50">
                            <td class="sticky left-0 z-10 bg-white px-4 py-2.5 text-left font-medium text-zinc-500 dark:bg-zinc-800 dark:text-zinc-400">
                                {{ __('Kopieren') }}
                            </td>
                            @foreach($this->selectedResults as $result)
                                @php $eval = $this->activeEvaluations[$result->id] ?? null; @endphp
                                <td wire:key="copy-{{ $result->id }}-{{ $activeEvaluationTab }}" class="min-w-[180px] px-4 py-2.5 text-center">
                                    @if($eval)
                                        <div
                                            x-data="{ copied: false }"
                                            x-on:copy-to-clipboard.window="
                                                if ($event.detail.resultId === {{ $result->id }}) {
                                                    const text = $event.detail.text;
                                                    const done = () => { copied = true; setTimeout(() => copied = false, 2000) };
                                                    if (navigator.clipboard && window.isSecureContext) {
                                                        navigator.clipboard.writeText(text).then(done);
                                                    } else {
                                                        const ta = Object.assign(document.createElement('textarea'), { value: text });
                                                        ta.style.cssText = 'position:fixed;opacity:0';
                                                        document.body.appendChild(ta);
                                                        ta.select();
                                                        document.execCommand('copy');
                                                        ta.remove();
                                                        done();
                                                    }
                                                }
                                            "
                                            class="flex items-center justify-center gap-1"
                                        >
                                            <flux:button
                                                size="xs"
                                                variant="subtle"
                                                wire:click="copyResultText({{ $result->id }}, false)"
                                                x-show="!copied"
                                                icon="clipboard-document"
                                            />
                                            <flux:button
                                                size="xs"
                                                variant="subtle"
                                                wire:click="copyResultText({{ $result->id }}, true)"
                                                x-show="!copied"
                                                icon="clipboard-document-list"
                                                x-bind:title="'{{ __('Alle Bewertungen kopieren') }}'"
                                            />
                                            <flux:icon.check x-show="copied" x-cloak class="size-4 text-green-500" />
                                        </div>
                                    @else
                                        <span class="text-zinc-400 dark:text-zinc-500">&mdash;</span>
                                    @endif
                                </td>
                            @endforeach
                        </tr>
                    @else
                        {{-- Placeholder row when no evaluations exist --}}
                        <tr x-show="kiBewertung" x-collapse class="border-t border-zinc-100 dark:border-zinc-700/50">
                            <td class="sticky left-0 z-10 bg-white px-4 py-2.5 dark:bg-zinc-800"></td>
                            @foreach($this->selectedResults as $result)
                                <td wire:key="eval-placeholder-{{ $result->id }}" class="min-w-[180px] px-4 py-2.5 text-center">
                                    <span class="text-xs text-zinc-400 dark:text-zinc-500">{{ __('Noch keine KI-Bewertung') }}</span>
                                </td>
                            @endforeach
                        </tr>
                    @endif

                    {{-- Meine Wertung sub-header --}}
                    <tr class="border-t border-zinc-200 dark:border-zinc-700">
                        <td class="sticky left-0 z-10 bg-zinc-50 px-4 py-2.5 dark:bg-zinc-900/50" colspan="{{ $this->selectedResults->count() + 1 }}">
                            <span class="whitespace-nowrap text-xs font-bold tracking-wider text-zinc-600 uppercase dark:text-zinc-300">
                                {{ __('Meine Wertung') }}
                            </span>
                        </td>
                    </tr>

                    <tr class="border-t border-zinc-100 dark:border-zinc-700/50">
                        <td class="sticky left-0 z-10 bg-white px-4 py-3 dark:bg-zinc-800"></td>
                        @foreach($this->selectedResults as $result)
                            <td wire:key="rating-{{ $result->id }}" class="min-w-[180px] px-4 py-3 text-center">
                                @if($result->status === \App\Enums\BenchmarkResultStatus::Completed)
                                    <div class="flex items-center justify-center gap-0.5">
                                        @for($star = 1; $star <= 5; $star++)
                                            <button
                                                type="button"
                                                wire:click="rateResult({{ $result->id }}, {{ $star }})"
                                                class="cursor-pointer p-0.5"
                                            >
                                                <flux:icon.star
                                                    variant="solid"
                                                    @class([
                                                        'size-5',
                                                        'text-amber-400' => ($result->user_rating ?? 0) >= $star,
                                                        'text-zinc-300 dark:text-zinc-600' => ($result->user_rating ?? 0) < $star,
                                                    ])
                                                />
                                            </button>
                                        @endfor
                                        <span class="ml-1.5 text-xs font-medium text-zinc-500">
                                            {{ $result->user_rating ? number_format($result->user_rating, 1) : '—' }}
                                        </span>
                                    </div>
                                @elseif($result->status === \App\Enums\BenchmarkResultStatus::Failed || $result->status === \App\Enums\BenchmarkResultStatus::Error)
                                    <span class="text-zinc-400 dark:text-zinc-500">&mdash;</span>
                                @else
                                    <div class="flex items-center justify-center gap-0.5">
                                        @for($star = 1; $star <= 5; $star++)
                                            <flux:skeleton class="size-5 rounded" animate="shimmer" />
                                        @endfor
                                    </div>
                                @endif
                            </td>
                        @endforeach
                    </tr>
                </tbody>
            </table>
        </div>

        @if($this->hasEvaluation)
            <div class="mt-2 flex items-center justify-end gap-2">
                <flux:text class="text-xs text-zinc-400">
                    {{ __('Bewertungskosten') }}: ${{ number_format($this->totalEvaluationCost, 4) }}
                </flux:text>
            </div>
        @endif
    @endif

    {{-- Section: Generated Examples (one continuous table, grouped by Wirklichkeit) --}}
    @if($this->selectedResults->isNotEmpty())
        @php
            $wirklichkeitCount = 3;
            $blocksPerWirklichkeit = 4;
            $blockColors = [
                'A' => 'bg-sky-100 text-sky-700 dark:bg-sky-900/40 dark:text-sky-300',
                'B' => 'bg-teal-100 text-teal-700 dark:bg-teal-900/40 dark:text-teal-300',
                'C' => 'bg-orange-100 text-orange-700 dark:bg-orange-900/40 dark:text-orange-300',
                'D' => 'bg-violet-100 text-violet-700 dark:bg-violet-900/40 dark:text-violet-300',
            ];
        @endphp

        <div class="mt-8">
            <div class="mb-4">
                <flux:heading size="lg">{{ __('Generierte Antworten') }}</flux:heading>
                <flux:text class="mt-1">{{ __('Vergleich der generierten Wirklichkeiten je Modell.') }}</flux:text>
            </div>

            <div class="overflow-x-auto rounded-md border border-zinc-200 bg-white shadow-sm dark:border-zinc-700 dark:bg-zinc-800">
                <table class="w-full text-sm">
                    {{-- Header: Model name + badge inline, quality stars below --}}
                    <thead>
                        <tr class="border-b border-zinc-200 dark:border-zinc-700">
                            <th class="sticky left-0 z-10 bg-white px-4 py-3 dark:bg-zinc-800"></th>
                            @foreach($this->selectedResults as $result)
                                <th wire:key="ex-th-{{ $result->id }}" class="min-w-[250px] px-4 py-3 text-center">
                                    <div class="flex items-center justify-center gap-2">
                                        <span class="font-semibold text-zinc-900 dark:text-zinc-100">{{ $result->modelLabel() }}</span>
                                        @if($result->status === \App\Enums\BenchmarkResultStatus::Completed && $result->quality_score !== null)
                                            <flux:badge
                                                size="sm"
                                                :color="$result->quality_score >= 4 ? 'green' : ($result->quality_score >= 2 ? 'amber' : 'red')"
                                            >{{ $result->quality_score }}/5</flux:badge>
                                        @endif
                                    </div>
                                    @if($result->status === \App\Enums\BenchmarkResultStatus::Completed)
                                        <div class="mt-1.5 flex items-center justify-center gap-1.5">
                                            <div class="flex items-center gap-0.5">
                                                @for($star = 1; $star <= 5; $star++)
                                                    <flux:icon.star
                                                        variant="solid"
                                                        @class([
                                                            'size-3.5',
                                                            'text-amber-400' => ($result->quality_score ?? 0) >= $star,
                                                            'text-zinc-300 dark:text-zinc-600' => ($result->quality_score ?? 0) < $star,
                                                        ])
                                                    />
                                                @endfor
                                            </div>
                                            <div
                                                x-data="{ copied: false }"
                                                x-on:copy-to-clipboard.window="
                                                    if ($event.detail.resultId === {{ $result->id }}) {
                                                        const text = $event.detail.text;
                                                        const done = () => { copied = true; setTimeout(() => copied = false, 2000) };
                                                        if (navigator.clipboard && window.isSecureContext) {
                                                            navigator.clipboard.writeText(text).then(done);
                                                        } else {
                                                            const ta = Object.assign(document.createElement('textarea'), { value: text });
                                                            ta.style.cssText = 'position:fixed;opacity:0';
                                                            document.body.appendChild(ta);
                                                            ta.select();
                                                            document.execCommand('copy');
                                                            ta.remove();
                                                            done();
                                                        }
                                                    }
                                                "
                                            >
                                                <flux:button
                                                    size="xs"
                                                    variant="subtle"
                                                    wire:click="copyResultText({{ $result->id }}, true)"
                                                    x-show="!copied"
                                                    icon="clipboard-document"
                                                    x-bind:title="'{{ __('Ergebnis kopieren') }}'"
                                                />
                                                <flux:icon.check x-show="copied" x-cloak class="size-4 text-green-500" />
                                            </div>
                                        </div>
                                    @elseif($result->status !== \App\Enums\BenchmarkResultStatus::Failed && $result->status !== \App\Enums\BenchmarkResultStatus::Error)
                                        <div class="mt-1.5 flex items-center justify-center gap-0.5">
                                            @for($star = 1; $star <= 5; $star++)
                                                <flux:skeleton class="size-3.5 rounded" animate="shimmer" />
                                            @endfor
                                        </div>
                                    @endif
                                </th>
                            @endforeach
                        </tr>
                    </thead>
                    <tbody x-data="{ wirklichkeit: { 0: true, 1: true, 2: true } }">
                        @for($w = 0; $w < $wirklichkeitCount; $w++)
                            {{-- Wirklichkeit sub-header row (collapsible) --}}
                            <tr @class([
                                'cursor-pointer select-none',
                                'border-t border-zinc-200 dark:border-zinc-700' => $w > 0,
                            ]) @click="wirklichkeit[{{ $w }}] = !wirklichkeit[{{ $w }}]">
                                <td class="sticky left-0 z-10 bg-zinc-50 px-4 py-2.5 dark:bg-zinc-900/50" colspan="{{ $this->selectedResults->count() + 1 }}">
                                    <div class="flex items-center justify-between">
                                        <span class="whitespace-nowrap text-xs font-bold tracking-wider text-zinc-600 uppercase dark:text-zinc-300">
                                            {{ __('Wirklichkeit') }} {{ $w + 1 }}
                                        </span>
                                        <flux:icon.chevron-down class="size-4 text-zinc-400 transition-transform duration-200" ::class="wirklichkeit[{{ $w }}] ? 'rotate-180' : ''" />
                                    </div>
                                </td>
                            </tr>

                            {{-- ABCD block rows --}}
                            @foreach(['A', 'B', 'C', 'D'] as $blockIndex => $blockType)
                                <tr x-show="wirklichkeit[{{ $w }}]" x-collapse>
                                    <td class="sticky left-0 z-10 h-px bg-white px-4 py-2.5 align-top dark:bg-zinc-800">
                                        <div class="flex h-full flex-col items-center">
                                            <span class="flex size-5 shrink-0 items-center justify-center rounded-md text-[10px] font-bold {{ $blockColors[$blockType] }}">
                                                {{ $blockType }}
                                            </span>
                                            @if($blockType !== 'D')
                                                <div class="mt-1.5 w-px flex-1 bg-zinc-300 dark:bg-zinc-600"></div>
                                            @endif
                                        </div>
                                    </td>
                                    @foreach($this->selectedResults as $result)
                                        <td wire:key="block-{{ $w }}-{{ $blockType }}-{{ $result->id }}" class="min-w-[250px] px-4 py-1.5 align-top">
                                            @if($result->status === \App\Enums\BenchmarkResultStatus::Completed && $result->generated_blocks)
                                                @php
                                                    $block = $result->generated_blocks[$w * $blocksPerWirklichkeit + $blockIndex] ?? null;
                                                @endphp
                                                @if($block)
                                                    <p class="rounded-md px-2 py-1 text-sm leading-relaxed italic text-zinc-500 transition-colors hover:bg-zinc-100 hover:text-zinc-700 dark:text-zinc-400 dark:hover:bg-zinc-700/50 dark:hover:text-zinc-200">{{ $block['content'] }}</p>
                                                @else
                                                    <span class="text-zinc-600 dark:text-zinc-300">&mdash;</span>
                                                @endif
                                            @elseif($result->status === \App\Enums\BenchmarkResultStatus::Failed || $result->status === \App\Enums\BenchmarkResultStatus::Error)
                                                <span class="text-zinc-400 dark:text-zinc-500">&mdash;</span>
                                            @else
                                                <flux:skeleton.group animate="shimmer" class="px-2 py-1">
                                                    <flux:skeleton.line />
                                                    <flux:skeleton.line class="w-3/4" />
                                                </flux:skeleton.group>
                                            @endif
                                        </td>
                                    @endforeach
                                </tr>
                            @endforeach
                        @endfor
                    </tbody>
                </table>
            </div>
        </div>
    @endif
</div>
