<div>
    {{-- Page Header --}}
    <div class="flex items-start justify-between gap-4">
        <div class="flex items-start gap-4">
            <div class="flex size-12 shrink-0 items-center justify-center rounded-xl bg-zinc-900 dark:bg-zinc-100">
                <flux:icon.beaker class="size-6 text-white dark:text-zinc-900" />
            </div>
            <div class="min-w-0">
                <flux:heading size="xl">{{ __('AI Benchmarks') }}</flux:heading>
                <flux:text class="mt-1">{{ __('Vergleichen Sie KI-Modelle anhand vordefinierter Verkaufsszenarien.') }}</flux:text>
            </div>
        </div>
        <flux:button variant="primary" :href="route('benchmarks.create')" wire:navigate icon="play">
            {{ __('Benchmark starten') }}
        </flux:button>
    </div>

    <flux:separator class="my-6" />

    {{-- Scenarios Section --}}
    <div class="mb-8">
        <div class="flex items-center justify-between">
            <flux:heading size="lg">{{ __('Szenarien') }}</flux:heading>
            <flux:badge size="sm" color="zinc">{{ $this->scenarios->count() }}</flux:badge>
        </div>
        <flux:text class="mt-1">{{ __('Testszenarien fuer den Modell-Vergleich.') }}</flux:text>
    </div>

    @if($this->scenarios->isEmpty())
        <div class="rounded-xl border-2 border-dashed border-zinc-200 bg-white px-6 py-12 text-center dark:border-zinc-700 dark:bg-zinc-800/50">
            <flux:text>{{ __('Noch keine Szenarien vorhanden. Fuehren Sie den Seeder aus oder erstellen Sie ein neues Szenario.') }}</flux:text>
        </div>
    @else
        <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
            @foreach($this->scenarios as $scenario)
                <div wire:key="scenario-{{ $scenario->id }}" class="group relative rounded-xl border border-zinc-200 bg-white p-5 shadow-sm dark:border-zinc-700 dark:bg-zinc-800">
                    <div class="flex items-start justify-between gap-2">
                        <flux:heading size="sm" class="line-clamp-1">{{ $scenario->name }}</flux:heading>
                        @if($scenario->is_seeded)
                            <flux:badge size="sm" color="sky">{{ __('Seeded') }}</flux:badge>
                        @else
                            <flux:button size="xs" variant="ghost" icon="trash" wire:click="deleteScenario({{ $scenario->id }})" wire:confirm="{{ __('Szenario wirklich löschen?') }}" />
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
    </div>

    @if($this->recentRuns->isEmpty())
        <div class="rounded-xl border-2 border-dashed border-zinc-200 bg-white px-6 py-12 text-center dark:border-zinc-700 dark:bg-zinc-800/50">
            <flux:text>{{ __('Noch keine Benchmarks ausgefuehrt.') }}</flux:text>
        </div>
    @else
        <div class="space-y-3">
            @foreach($this->recentRuns as $run)
                <a href="{{ route('benchmarks.show', $run) }}" wire:navigate class="flex items-center justify-between rounded-lg border border-zinc-200 bg-white px-5 py-4 transition-colors hover:bg-zinc-50 dark:border-zinc-700 dark:bg-zinc-800 dark:hover:bg-zinc-700/50">
                    <div class="flex items-center gap-4">
                        <flux:badge :color="$run->status->color()" size="sm">{{ $run->status->label() }}</flux:badge>
                        <span class="text-sm font-medium text-zinc-900 dark:text-zinc-100">{{ $run->scenario->name }}</span>
                        <span class="text-xs text-zinc-500">{{ $run->results->count() }} {{ __('Modelle') }}</span>
                    </div>
                    <flux:text class="text-xs">{{ $run->created_at->diffForHumans() }}</flux:text>
                </a>
            @endforeach
        </div>
    @endif
</div>
