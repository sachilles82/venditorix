@php
    $isRunning = !$benchmarkRun->isFinished();
    $qualityChecks = [
        'has_valid_json' => 'JSON valide',
        'has_abcd_structure' => 'A+B+C+D Struktur',
        'formality_consistent' => 'Anrede konsistent',
        'belief_referenced' => 'Belief referenziert',
        'block_count_correct' => 'Block-Anzahl korrekt',
    ];
@endphp

<div @if($isRunning) wire:poll.2s @endif>
    {{-- Breadcrumbs --}}
    <flux:breadcrumbs class="mb-6">
        <flux:breadcrumbs.item :href="route('benchmarks.index')" wire:navigate>{{ __('Benchmarks') }}</flux:breadcrumbs.item>
        <flux:breadcrumbs.item>{{ $benchmarkRun->scenario->name }}</flux:breadcrumbs.item>
    </flux:breadcrumbs>

    {{-- Header --}}
    <div class="flex items-start justify-between gap-4">
        <div class="min-w-0 flex-1">
            <div class="flex items-center gap-3">
                <flux:heading size="xl" class="truncate">{{ $benchmarkRun->scenario->name }}</flux:heading>
                <flux:badge :color="$benchmarkRun->status->color()" size="sm" class="shrink-0">
                    {{ $benchmarkRun->status->label() }}
                </flux:badge>
            </div>
            <div class="mt-2 flex flex-wrap items-center gap-x-4 gap-y-1 text-sm">
                <flux:text>{{ $benchmarkRun->scenario->industry->name }}</flux:text>
                @if($benchmarkRun->scenario->product)
                    <flux:text>{{ $benchmarkRun->scenario->product->name }}</flux:text>
                @endif
                <flux:text>{{ $benchmarkRun->created_at->format('d.m.Y H:i') }}</flux:text>
            </div>
        </div>
    </div>

    <flux:separator class="my-6" />

    {{-- Section: Model Toggle Buttons --}}
    @if($this->results->isNotEmpty())
        <div class="mb-6">
            <flux:checkbox.group variant="buttons" wire:model.live="selectedModels">
                @foreach($this->results as $result)
                    <flux:checkbox
                        wire:key="toggle-{{ $result->id }}"
                        :value="$result->id"
                        :label="$result->modelLabel()"
                    />
                @endforeach
            </flux:checkbox.group>
        </div>
    @endif

    {{-- Section: Comparison Area --}}
    @if($this->selectedResults->isNotEmpty())
        <div class="overflow-x-auto rounded-xl border border-zinc-200 bg-white shadow-sm dark:border-zinc-700 dark:bg-zinc-800">

            {{-- Column headers: Model name + provider + quality badge --}}
            <table class="w-full text-sm">
                <thead>
                    <tr class="border-b border-zinc-200 dark:border-zinc-700">
                        <th class="sticky left-0 z-10 bg-white px-4 py-3 text-left font-medium text-zinc-500 dark:bg-zinc-800 dark:text-zinc-400">
                            {{ __('Modell') }}
                        </th>
                        @foreach($this->selectedResults as $result)
                            <th wire:key="th-{{ $result->id }}" class="min-w-[180px] px-4 py-3 text-center">
                                <div class="font-semibold text-zinc-900 dark:text-zinc-100">{{ $result->modelLabel() }}</div>
                                <div class="mt-0.5 text-xs font-normal text-zinc-500 dark:text-zinc-400">{{ $result->providerLabel() }}</div>
                                <div class="mt-1.5">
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
            </table>

            {{-- Accordion: Metriken (default expanded) + Qualitaetspruefungen (default collapsed) --}}
            <flux:accordion transition>
                <flux:accordion.item expanded>
                    <flux:accordion.heading>{{ __('Metriken') }}</flux:accordion.heading>
                    <flux:accordion.content>
                        <table class="w-full text-sm">
                            <tbody class="divide-y divide-zinc-100 dark:divide-zinc-700/50">
                                {{-- Tokens row --}}
                                <tr>
                                    <td class="sticky left-0 z-10 bg-white px-4 py-2.5 font-medium text-zinc-500 dark:bg-zinc-800 dark:text-zinc-400">
                                        {{ __('Tokens') }}
                                    </td>
                                    @foreach($this->selectedResults as $result)
                                        @if($result->status === \App\Enums\BenchmarkResultStatus::Completed)
                                            @php $totalTokens = $result->prompt_tokens + $result->completion_tokens; @endphp
                                            <td wire:key="tokens-{{ $result->id }}" @class([
                                                'min-w-[180px] px-4 py-2.5 text-center font-semibold text-zinc-900 dark:text-zinc-100',
                                                'bg-green-50 !text-green-700 dark:bg-green-900/20 dark:!text-green-300' => $totalTokens === $this->bestValues['tokens'],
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
                                <tr>
                                    <td class="sticky left-0 z-10 bg-white px-4 py-2.5 font-medium text-zinc-500 dark:bg-zinc-800 dark:text-zinc-400">
                                        {{ __('Kosten') }}
                                    </td>
                                    @foreach($this->selectedResults as $result)
                                        @if($result->status === \App\Enums\BenchmarkResultStatus::Completed)
                                            <td wire:key="cost-{{ $result->id }}" @class([
                                                'min-w-[180px] px-4 py-2.5 text-center font-semibold text-zinc-900 dark:text-zinc-100',
                                                'bg-green-50 !text-green-700 dark:bg-green-900/20 dark:!text-green-300' => $result->total_cost === $this->bestValues['cost'],
                                            ])>
                                                ${{ number_format($result->total_cost, 4, ',', '.') }}
                                            </td>
                                        @else
                                            <td wire:key="cost-{{ $result->id }}" class="min-w-[180px] px-4 py-2.5 text-center">
                                                @include('livewire.benchmarks.partials.status-cell', ['result' => $result])
                                            </td>
                                        @endif
                                    @endforeach
                                </tr>

                                {{-- Dauer row --}}
                                <tr>
                                    <td class="sticky left-0 z-10 bg-white px-4 py-2.5 font-medium text-zinc-500 dark:bg-zinc-800 dark:text-zinc-400">
                                        {{ __('Dauer') }}
                                    </td>
                                    @foreach($this->selectedResults as $result)
                                        @if($result->status === \App\Enums\BenchmarkResultStatus::Completed)
                                            <td wire:key="duration-{{ $result->id }}" @class([
                                                'min-w-[180px] px-4 py-2.5 text-center font-semibold text-zinc-900 dark:text-zinc-100',
                                                'bg-green-50 !text-green-700 dark:bg-green-900/20 dark:!text-green-300' => $result->duration_ms === $this->bestValues['duration'],
                                            ])>
                                                {{ number_format($result->duration_ms / 1000, 1, ',', '.') }}s
                                            </td>
                                        @else
                                            <td wire:key="duration-{{ $result->id }}" class="min-w-[180px] px-4 py-2.5 text-center">
                                                @include('livewire.benchmarks.partials.status-cell', ['result' => $result])
                                            </td>
                                        @endif
                                    @endforeach
                                </tr>
                            </tbody>
                        </table>
                    </flux:accordion.content>
                </flux:accordion.item>

                {{-- Accordion: Qualitaetspruefungen (default collapsed) --}}
                <flux:accordion.item>
                    <flux:accordion.heading>{{ __('Qualitätsprüfungen') }}</flux:accordion.heading>
                    <flux:accordion.content>
                        <table class="w-full text-sm">
                            <tbody class="divide-y divide-zinc-100 dark:divide-zinc-700/50">
                                @foreach($qualityChecks as $key => $label)
                                    <tr>
                                        <td class="sticky left-0 z-10 bg-white px-4 py-2 font-medium text-zinc-500 dark:bg-zinc-800 dark:text-zinc-400">
                                            {{ $label }}
                                        </td>
                                        @foreach($this->selectedResults as $result)
                                            <td wire:key="qc-{{ $key }}-{{ $result->id }}" class="min-w-[180px] px-4 py-2 text-center">
                                                @if($result->status === \App\Enums\BenchmarkResultStatus::Completed && $result->quality_details)
                                                    @if($result->quality_details[$key] ?? false)
                                                        <flux:icon.check class="mx-auto size-4 text-green-500" />
                                                    @else
                                                        <flux:icon.x-mark class="mx-auto size-4 text-red-500" />
                                                    @endif
                                                @else
                                                    <span class="text-zinc-400 dark:text-zinc-500">&mdash;</span>
                                                @endif
                                            </td>
                                        @endforeach
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </flux:accordion.content>
                </flux:accordion.item>
            </flux:accordion>

            {{-- Fixed footer: Meine Wertung --}}
            <div class="border-t border-zinc-200 dark:border-zinc-700">
                <table class="w-full text-sm">
                    <tbody>
                        <tr>
                            <td class="sticky left-0 z-10 bg-white px-4 py-3 font-medium text-zinc-500 dark:bg-zinc-800 dark:text-zinc-400">
                                {{ __('Meine Wertung') }}
                            </td>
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
                                    @elseif($result->status === \App\Enums\BenchmarkResultStatus::Running)
                                        <flux:icon.arrow-path class="mx-auto size-4 animate-spin text-amber-500" />
                                    @else
                                        <span class="text-zinc-400 dark:text-zinc-500">&mdash;</span>
                                    @endif
                                </td>
                            @endforeach
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>
    @endif

    {{-- Section: Generated Examples (side-by-side, grouped by Wirklichkeit) --}}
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
            <flux:heading size="lg" class="mb-4">{{ __('Generierte Antworten') }}</flux:heading>

            @for($w = 0; $w < $wirklichkeitCount; $w++)
                <div class="mb-6 overflow-x-auto rounded-xl border border-zinc-200 bg-white shadow-sm dark:border-zinc-700 dark:bg-zinc-800">
                    {{-- Wirklichkeit heading --}}
                    <div class="border-b border-zinc-200 bg-zinc-50 px-4 py-2 dark:border-zinc-700 dark:bg-zinc-900/50">
                        <span class="text-sm font-semibold text-zinc-600 dark:text-zinc-300">
                            {{ __('Wirklichkeit') }} {{ $w + 1 }}
                        </span>
                    </div>

                    <table class="w-full text-sm">
                        {{-- Column headers (model names) --}}
                        <thead>
                            <tr class="border-b border-zinc-100 dark:border-zinc-700/50">
                                <th class="sticky left-0 z-10 bg-white px-4 py-2 text-left font-medium text-zinc-500 dark:bg-zinc-800 dark:text-zinc-400"></th>
                                @foreach($this->selectedResults as $result)
                                    <th wire:key="ex-th-{{ $w }}-{{ $result->id }}" class="min-w-[220px] px-4 py-2 text-center text-xs font-semibold text-zinc-500 dark:text-zinc-400">
                                        {{ $result->modelLabel() }}
                                    </th>
                                @endforeach
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-zinc-100 dark:divide-zinc-700/50">
                            @foreach(['A', 'B', 'C', 'D'] as $blockIndex => $blockType)
                                <tr>
                                    <td class="sticky left-0 z-10 bg-white px-4 py-2.5 dark:bg-zinc-800">
                                        <span class="flex size-5 shrink-0 items-center justify-center rounded-md text-[10px] font-bold {{ $blockColors[$blockType] }}">
                                            {{ $blockType }}
                                        </span>
                                    </td>
                                    @foreach($this->selectedResults as $result)
                                        <td wire:key="block-{{ $w }}-{{ $blockType }}-{{ $result->id }}" class="min-w-[220px] px-4 py-2.5">
                                            @if($result->status === \App\Enums\BenchmarkResultStatus::Completed && $result->generated_blocks)
                                                @php
                                                    $block = $result->generated_blocks[$w * $blocksPerWirklichkeit + $blockIndex] ?? null;
                                                @endphp
                                                @if($block)
                                                    <p class="text-sm leading-relaxed text-zinc-700 dark:text-zinc-300">{{ $block['content'] }}</p>
                                                @else
                                                    <span class="text-zinc-400 dark:text-zinc-500">&mdash;</span>
                                                @endif
                                            @elseif($result->status === \App\Enums\BenchmarkResultStatus::Running)
                                                <flux:icon.arrow-path class="size-4 animate-spin text-amber-500" />
                                            @else
                                                <span class="text-zinc-400 dark:text-zinc-500">&mdash;</span>
                                            @endif
                                        </td>
                                    @endforeach
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endfor
        </div>
    @endif
</div>
