<div wire:poll.5s>
    {{-- Header --}}
    <div class="flex items-start justify-between">
        <div>
            <div class="flex items-center gap-3">
                <flux:button variant="ghost" :href="route('scripts.index')" wire:navigate icon="arrow-left" size="sm" />
                <flux:heading size="xl">{{ $script->name }}</flux:heading>
            </div>
            <flux:text class="mt-2">
                {{ $script->industry }} &middot; {{ $script->product }} &middot; {{ $script->target_audience }}
            </flux:text>
        </div>
        <flux:badge :color="match($script->status->value) { 'draft' => 'zinc', 'generating' => 'amber', 'complete' => 'green', 'error' => 'red' }" size="sm">
            {{ $script->status->label() }}
        </flux:badge>
    </div>

    {{-- Stage Cards Grid --}}
    <div class="mt-8 grid gap-4 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4">
        @foreach($this->stageCards as $card)
            <div
                @class([
                    'relative rounded-xl border p-5 transition',
                    'border-zinc-200 dark:border-zinc-700' => !$card['locked'],
                    'border-dashed border-zinc-300 dark:border-zinc-600 opacity-50' => $card['locked'],
                    'cursor-pointer hover:shadow-md hover:border-zinc-400 dark:hover:border-zinc-500' => !$card['locked'] && $card['stage'],
                ])
                @if(!$card['locked'] && $card['stage'])
                    wire:click="$navigate('{{ route('scripts.stages.edit', [$script, $card['stage']]) }}')"
                @endif
            >
                <div class="flex items-start justify-between gap-2">
                    <div class="flex items-center gap-2">
                        <span class="flex size-7 shrink-0 items-center justify-center rounded-full bg-zinc-100 text-xs font-semibold dark:bg-zinc-800">
                            {{ $card['number'] }}
                        </span>
                        <flux:heading size="sm" class="line-clamp-2">{{ $card['name'] }}</flux:heading>
                    </div>

                    @if($card['locked'])
                        <flux:badge color="zinc" size="sm">Locked</flux:badge>
                    @elseif($card['status'])
                        <flux:badge :color="$card['status']->color()" size="sm">
                            {{ $card['status']->label() }}
                        </flux:badge>
                    @endif
                </div>

                @if($card['preview'])
                    <flux:text class="mt-3 line-clamp-3 text-xs">{{ $card['preview'] }}</flux:text>
                @elseif($card['status']?->value === 'generating')
                    <div class="mt-3 flex items-center gap-2">
                        <flux:icon.arrow-path class="size-4 animate-spin text-amber-500" />
                        <flux:text class="text-xs text-amber-600 dark:text-amber-400">{{ __('Wird generiert...') }}</flux:text>
                    </div>
                @elseif($card['locked'])
                    <flux:text class="mt-3 text-xs italic">{{ __('Wird in einer zukünftigen Version verfügbar sein.') }}</flux:text>
                @endif
            </div>
        @endforeach
    </div>
</div>
