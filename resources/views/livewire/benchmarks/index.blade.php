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
                    @if($runs->isNotEmpty())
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

    {{-- Charts Section --}}
    <div class="mt-8">
        <livewire:benchmarks.charts />
    </div>

    <flux:separator class="my-6" />

    {{-- Recent Runs Section --}}
    <div class="mb-6">
        <flux:heading size="lg">{{ __('Letzte Benchmark-Läufe') }}</flux:heading>
        <flux:text class="mt-1">{{ __('Ihre zuletzt durchgeführten Modell-Vergleiche.') }}</flux:text>
    </div>

    @if($runs->isEmpty())
        <div class="rounded-xl border-2 border-dashed border-zinc-200 bg-white dark:border-zinc-700 dark:bg-zinc-800/50">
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
    @else
        <div class="space-y-3">
            @foreach($runs as $run)
                <a href="{{ route('benchmarks.show', $run) }}" wire:navigate class="flex items-center justify-between rounded-xl border border-zinc-200 bg-white px-5 py-4 shadow-sm transition-all duration-200 hover:shadow-md dark:border-zinc-700 dark:bg-zinc-800 dark:hover:shadow-zinc-950/20">
                    <div class="flex items-center gap-4">
                        <flux:badge :color="$run->status->color()" size="sm">{{ $run->status->label() }}</flux:badge>
                        <div class="min-w-0">
                            <span class="text-sm font-medium text-zinc-900 dark:text-zinc-100">{{ $run->scenario->name }}</span>
                            <div class="mt-0.5 flex items-center gap-2 text-xs text-zinc-500 dark:text-zinc-400">
                                <span>{{ $run->results_count }} {{ __('Modelle') }}</span>
                                <span>&middot;</span>
                                <span>{{ $run->created_at->diffForHumans() }}</span>
                            </div>
                        </div>
                    </div>
                    <flux:icon.chevron-right class="size-5 shrink-0 text-zinc-400 dark:text-zinc-500" />
                </a>
            @endforeach
        </div>

        <div class="mt-4">
            {{ $runs->links() }}
        </div>
    @endif
</div>
