@php
    $isRunning = !$benchmarkRun->isFinished();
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

    {{-- Results Grid --}}
    <div class="grid gap-5 md:grid-cols-2 xl:grid-cols-3">
        @foreach($this->results as $result)
            <div wire:key="result-{{ $result->id }}" class="flex flex-col rounded-xl border border-zinc-200 bg-white shadow-sm dark:border-zinc-700 dark:bg-zinc-800">
                {{-- Card Header --}}
                <div class="flex items-center justify-between border-b border-zinc-100 px-5 py-4 dark:border-zinc-700">
                    <div class="min-w-0">
                        <div class="text-sm font-semibold text-zinc-900 dark:text-zinc-100">{{ $result->modelLabel() }}</div>
                        <div class="text-xs text-zinc-500 dark:text-zinc-400">{{ $result->providerLabel() }}</div>
                    </div>
                    <flux:badge :color="$result->status->color()" size="sm">
                        {{ $result->status->label() }}
                    </flux:badge>
                </div>

                @if($result->status->value === 'completed')
                    {{-- Metrics --}}
                    <div class="grid grid-cols-3 gap-px border-b border-zinc-100 bg-zinc-50 dark:border-zinc-700 dark:bg-zinc-800/50">
                        <div class="bg-white px-3 py-3 text-center dark:bg-zinc-800">
                            <div class="text-xs text-zinc-500">{{ __('Tokens') }}</div>
                            <div class="mt-0.5 text-sm font-semibold text-zinc-900 dark:text-zinc-100">{{ number_format($result->prompt_tokens + $result->completion_tokens, 0, ',', '.') }}</div>
                        </div>
                        <div class="bg-white px-3 py-3 text-center dark:bg-zinc-800">
                            <div class="text-xs text-zinc-500">{{ __('Kosten') }}</div>
                            <div class="mt-0.5 text-sm font-semibold text-zinc-900 dark:text-zinc-100">${{ number_format($result->total_cost, 4, ',', '.') }}</div>
                        </div>
                        <div class="bg-white px-3 py-3 text-center dark:bg-zinc-800">
                            <div class="text-xs text-zinc-500">{{ __('Dauer') }}</div>
                            <div class="mt-0.5 text-sm font-semibold text-zinc-900 dark:text-zinc-100">{{ number_format($result->duration_ms / 1000, 1, ',', '.') }}s</div>
                        </div>
                    </div>

                    {{-- Quality Score --}}
                    @if($result->quality_details)
                        <div class="border-b border-zinc-100 px-5 py-3 dark:border-zinc-700">
                            <div class="flex items-center justify-between">
                                <span class="text-xs font-medium text-zinc-500">{{ __('Qualität') }}</span>
                                <span @class([
                                    'text-sm font-bold',
                                    'text-green-600' => $result->quality_score >= 4,
                                    'text-amber-600' => $result->quality_score >= 2 && $result->quality_score < 4,
                                    'text-red-600' => $result->quality_score < 2,
                                ])>{{ $result->quality_score }}/5</span>
                            </div>
                            <div class="mt-2 space-y-1">
                                @foreach([
                                    'has_valid_json' => 'JSON valide',
                                    'has_abcd_structure' => 'A+B+C+D Struktur',
                                    'formality_consistent' => 'Anrede konsistent',
                                    'belief_referenced' => 'Belief referenziert',
                                    'block_count_correct' => 'Block-Anzahl korrekt',
                                ] as $key => $label)
                                    <div class="flex items-center gap-2 text-xs">
                                        @if($result->quality_details[$key] ?? false)
                                            <flux:icon.check class="size-3.5 text-green-500" />
                                        @else
                                            <flux:icon.x-mark class="size-3.5 text-red-500" />
                                        @endif
                                        <span class="text-zinc-600 dark:text-zinc-400">{{ $label }}</span>
                                    </div>
                                @endforeach
                            </div>
                        </div>
                    @endif

                    {{-- Generated Blocks --}}
                    @if($result->generated_blocks)
                        <div class="flex-1 space-y-2 px-5 py-4">
                            @foreach($result->generated_blocks as $block)
                                <div class="flex items-start gap-2">
                                    <span @class([
                                        'mt-0.5 flex size-5 shrink-0 items-center justify-center rounded-md text-[10px] font-bold',
                                        'bg-sky-100 text-sky-700 dark:bg-sky-900/40 dark:text-sky-300' => $block['block_type'] === 'A',
                                        'bg-teal-100 text-teal-700 dark:bg-teal-900/40 dark:text-teal-300' => $block['block_type'] === 'B',
                                        'bg-orange-100 text-orange-700 dark:bg-orange-900/40 dark:text-orange-300' => $block['block_type'] === 'C',
                                        'bg-violet-100 text-violet-700 dark:bg-violet-900/40 dark:text-violet-300' => $block['block_type'] === 'D',
                                    ])>{{ $block['block_type'] }}</span>
                                    <flux:text class="text-xs leading-relaxed">{{ $block['content'] }}</flux:text>
                                </div>
                            @endforeach
                        </div>
                    @endif

                @elseif($result->status->value === 'running')
                    <div class="flex flex-1 items-center justify-center py-12">
                        <div class="text-center">
                            <flux:icon.arrow-path class="mx-auto size-6 animate-spin text-amber-500" />
                            <flux:text class="mt-2 text-sm">{{ __('Wird generiert...') }}</flux:text>
                        </div>
                    </div>

                @elseif($result->status->value === 'error')
                    <div class="flex flex-1 items-center justify-center px-5 py-12">
                        <div class="text-center">
                            <flux:icon.exclamation-triangle class="mx-auto size-6 text-red-500" />
                            <flux:text class="mt-2 text-sm text-red-600">{{ $result->error_message }}</flux:text>
                        </div>
                    </div>

                @else
                    <div class="flex flex-1 items-center justify-center py-12">
                        <flux:text class="text-sm text-zinc-400">{{ __('Ausstehend...') }}</flux:text>
                    </div>
                @endif
            </div>
        @endforeach
    </div>
</div>
