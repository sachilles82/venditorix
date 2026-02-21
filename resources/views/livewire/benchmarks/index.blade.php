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
                    @if($this->recentRuns->isNotEmpty())
                        <flux:badge color="zinc" size="sm">{{ $this->recentRuns->count() }} {{ __('Läufe') }}</flux:badge>
                    @endif
                </div>
                <flux:text class="mt-1">{{ __('Vergleichen Sie KI-Modelle anhand vordefinierter Verkaufsszenarien.') }}</flux:text>
            </div>
        </div>
        <flux:button variant="primary" :href="route('benchmarks.create')" wire:navigate icon="play" class="shrink-0">
            {{ __('Benchmark starten') }}
        </flux:button>
    </div>

    <flux:separator class="my-6" />

    {{-- Scenarios Section --}}
    <div class="mb-6">
        <div class="flex items-center gap-3">
            <flux:heading size="lg">{{ __('Szenarien') }}</flux:heading>
            @if($this->scenarios->isNotEmpty())
                <flux:badge size="sm" color="zinc">{{ $this->scenarios->count() }}</flux:badge>
            @endif
        </div>
        <flux:text class="mt-1">{{ __('Testszenarien für den Modell-Vergleich.') }}</flux:text>
    </div>

    @if($this->scenarios->isEmpty())
        <div class="rounded-xl border-2 border-dashed border-zinc-200 bg-white dark:border-zinc-700 dark:bg-zinc-800/50">
            <div class="flex flex-col items-center justify-center px-6 py-16">
                <div class="flex size-14 items-center justify-center rounded-2xl bg-zinc-100 ring-1 ring-zinc-900/5 dark:bg-zinc-800 dark:ring-white/10">
                    <flux:icon.beaker class="size-7 text-zinc-400 dark:text-zinc-500" />
                </div>
                <flux:heading size="lg" class="mt-5">{{ __('Noch keine Szenarien vorhanden') }}</flux:heading>
                <flux:text class="mt-2 max-w-sm text-center">{{ __('Führen Sie den Seeder aus oder erstellen Sie ein neues Szenario.') }}</flux:text>
            </div>
        </div>
    @else
        <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
            @foreach($this->scenarios as $scenario)
                <div wire:key="scenario-{{ $scenario->id }}" class="group relative rounded-xl border border-zinc-200 bg-white p-5 shadow-sm transition-all duration-200 hover:shadow-md dark:border-zinc-700 dark:bg-zinc-800 dark:hover:shadow-zinc-950/20">
                    <div class="flex items-start justify-between gap-2">
                        <flux:heading size="sm" class="line-clamp-1">{{ $scenario->name }}</flux:heading>
                        @if($scenario->is_seeded)
                            <flux:badge size="sm" color="sky" class="shrink-0">{{ __('Seeded') }}</flux:badge>
                        @else
                            <flux:button size="xs" variant="ghost" icon="trash" wire:click="deleteScenario({{ $scenario->id }})" wire:confirm="{{ __('Szenario wirklich löschen?') }}" class="shrink-0" />
                        @endif
                    </div>
                    @if($scenario->description)
                        <flux:text class="mt-2 line-clamp-2 text-xs">{{ $scenario->description }}</flux:text>
                    @endif
                    <div class="mt-3 flex flex-wrap gap-1.5">
                        <flux:badge size="sm" color="zinc">{{ $scenario->industry->name }}</flux:badge>
                        @if($scenario->product)
                            <flux:badge size="sm" color="zinc">{{ $scenario->product->name }}</flux:badge>
                        @endif
                        <flux:badge size="sm" color="zinc">{{ $scenario->formality->label() }}</flux:badge>
                        <flux:badge size="sm" color="zinc">{{ $scenario->customer_mood->label() }}</flux:badge>
                    </div>
                </div>
            @endforeach
        </div>
    @endif

    <flux:separator class="my-8" />

    {{-- Recent Runs Section --}}
    <div class="mb-6">
        <flux:heading size="lg">{{ __('Letzte Benchmark-Läufe') }}</flux:heading>
        <flux:text class="mt-1">{{ __('Ihre zuletzt durchgeführten Modell-Vergleiche.') }}</flux:text>
    </div>

    @if($this->recentRuns->isEmpty())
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
            @foreach($this->recentRuns as $run)
                <a href="{{ route('benchmarks.show', $run) }}" wire:navigate class="flex items-center justify-between rounded-xl border border-zinc-200 bg-white px-5 py-4 shadow-sm transition-all duration-200 hover:shadow-md dark:border-zinc-700 dark:bg-zinc-800 dark:hover:shadow-zinc-950/20">
                    <div class="flex items-center gap-4">
                        <flux:badge :color="$run->status->color()" size="sm">{{ $run->status->label() }}</flux:badge>
                        <div class="min-w-0">
                            <span class="text-sm font-medium text-zinc-900 dark:text-zinc-100">{{ $run->scenario->name }}</span>
                            <div class="mt-0.5 flex items-center gap-2 text-xs text-zinc-500 dark:text-zinc-400">
                                <span>{{ $run->results->count() }} {{ __('Modelle') }}</span>
                                <span>&middot;</span>
                                <span>{{ $run->created_at->diffForHumans() }}</span>
                            </div>
                        </div>
                    </div>
                    <flux:icon.chevron-right class="size-5 shrink-0 text-zinc-400 dark:text-zinc-500" />
                </a>
            @endforeach
        </div>
    @endif
</div>
