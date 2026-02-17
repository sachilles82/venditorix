<div wire:poll.5s>
    {{-- Breadcrumbs --}}
    <flux:breadcrumbs class="mb-6">
        <flux:breadcrumbs.item :href="route('scripts.index')" wire:navigate>{{ __('Meine Scripts') }}</flux:breadcrumbs.item>
        <flux:breadcrumbs.item>{{ $script->name }}</flux:breadcrumbs.item>
    </flux:breadcrumbs>

    {{-- Header --}}
    <div class="flex items-start justify-between gap-4">
        <div class="min-w-0 flex-1">
            <div class="flex items-center gap-3">
                <flux:heading size="xl" class="truncate">{{ $script->name }}</flux:heading>
                <flux:badge :color="match($script->status->value) { 'draft' => 'zinc', 'generating' => 'amber', 'complete' => 'green', 'error' => 'red' }" size="sm" class="shrink-0">
                    {{ $script->status->label() }}
                </flux:badge>
            </div>
            <div class="mt-2 flex flex-wrap items-center gap-x-4 gap-y-1">
                <div class="flex items-center gap-1.5">
                    <flux:icon.building-office-2 variant="micro" class="size-3.5 text-zinc-400" />
                    <flux:text class="text-sm">{{ $script->industry }}</flux:text>
                </div>
                <div class="flex items-center gap-1.5">
                    <flux:icon.cube variant="micro" class="size-3.5 text-zinc-400" />
                    <flux:text class="text-sm">{{ $script->product }}</flux:text>
                </div>
                <div class="flex items-center gap-1.5">
                    <flux:icon.users variant="micro" class="size-3.5 text-zinc-400" />
                    <flux:text class="text-sm">{{ $script->target_audience }}</flux:text>
                </div>
            </div>
        </div>
    </div>

    <flux:separator class="my-6" />

    {{-- Section Heading --}}
    <div class="mb-6">
        <flux:heading size="lg">{{ __('Verkaufsstufen') }}</flux:heading>
        <flux:text class="mt-1">{{ __('12 Stufen des NK-POS Verkaufsgespraeches. Klicken Sie auf eine aktive Stufe, um die Bausteine zu bearbeiten.') }}</flux:text>
    </div>

    {{-- Stage Cards Grid --}}
    <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4">
        @foreach($this->stageCards as $card)
            <div
                @class([
                    'group relative flex flex-col rounded-xl border p-5 transition-all duration-200',
                    'border-zinc-200 bg-white dark:border-zinc-700 dark:bg-zinc-800/50' => !$card['locked'],
                    'border-dashed border-zinc-200 bg-zinc-50/50 dark:border-zinc-700/50 dark:bg-zinc-900/30 opacity-60' => $card['locked'],
                    'cursor-pointer hover:shadow-lg hover:-translate-y-0.5 hover:border-zinc-300 dark:hover:border-zinc-600' => !$card['locked'] && $card['stage'],
                ])
                @if(!$card['locked'] && $card['stage'])
                    wire:click="$navigate('{{ route('scripts.stages.edit', [$script, $card['stage']]) }}')"
                @endif
            >
                {{-- Card Header --}}
                <div class="flex items-start justify-between gap-2">
                    <div class="flex items-center gap-2.5">
                        <span @class([
                            'flex size-8 shrink-0 items-center justify-center rounded-lg text-xs font-bold',
                            'bg-zinc-900 text-white dark:bg-zinc-100 dark:text-zinc-900' => !$card['locked'] && $card['stage'],
                            'bg-zinc-100 text-zinc-500 dark:bg-zinc-800 dark:text-zinc-400' => $card['locked'] || !$card['stage'],
                        ])>
                            {{ $card['number'] }}
                        </span>
                        <flux:heading size="sm" class="line-clamp-2 leading-tight">{{ $card['name'] }}</flux:heading>
                    </div>
                </div>

                {{-- Card Body --}}
                <div class="mt-3 flex-1">
                    @if($card['preview'])
                        <flux:text class="line-clamp-3 text-xs leading-relaxed">{{ $card['preview'] }}</flux:text>
                    @elseif($card['status']?->value === 'generating')
                        <div class="flex items-center gap-2 rounded-lg bg-amber-50 px-3 py-2 dark:bg-amber-900/20">
                            <flux:icon.arrow-path class="size-4 animate-spin text-amber-500" />
                            <flux:text class="text-xs font-medium text-amber-600 dark:text-amber-400">{{ __('Wird generiert...') }}</flux:text>
                        </div>
                    @elseif($card['locked'])
                        <div class="flex items-center gap-2">
                            <flux:icon.lock-closed variant="micro" class="size-3.5 text-zinc-300 dark:text-zinc-600" />
                            <flux:text class="text-xs italic">{{ __('Zukuenftige Version') }}</flux:text>
                        </div>
                    @endif
                </div>

                {{-- Card Footer --}}
                <div class="mt-3 flex items-center justify-between">
                    @if($card['locked'])
                        <flux:badge color="zinc" size="sm">{{ __('Gesperrt') }}</flux:badge>
                    @elseif($card['status'])
                        <flux:badge :color="$card['status']->color()" size="sm">
                            {{ $card['status']->label() }}
                        </flux:badge>
                    @else
                        <div></div>
                    @endif

                    @if(!$card['locked'] && $card['stage'])
                        <flux:icon.arrow-right class="size-4 text-zinc-400 transition-transform group-hover:translate-x-1" />
                    @endif
                </div>
            </div>
        @endforeach
    </div>
</div>
