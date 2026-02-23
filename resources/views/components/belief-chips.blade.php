@props(['beliefs', 'selectedBeliefIds', 'scope', 'label'])

<div>
    <flux:label>{{ $label }}</flux:label>
    <div class="mt-2 flex flex-wrap gap-2">
        @foreach($beliefs as $belief)
            <button
                type="button"
                wire:click="toggleBelief({{ $belief->id }})"
                @class([
                    'inline-flex items-center rounded-full px-3 py-1.5 text-sm font-medium transition-all duration-150 cursor-pointer',
                    'bg-zinc-900 text-white dark:bg-zinc-100 dark:text-zinc-900' => in_array($belief->id, $selectedBeliefIds),
                    'bg-zinc-100 text-zinc-700 hover:bg-zinc-200 dark:bg-zinc-800 dark:text-zinc-300 dark:hover:bg-zinc-700' => ! in_array($belief->id, $selectedBeliefIds),
                ])
            >
                <span class="mr-1 text-xs opacity-70">{{ $belief->psychological_layer?->icon() }}</span>{{ $belief->text }}
            </button>
        @endforeach
        <button
            type="button"
            wire:click="$set('newBeliefScope', '{{ $scope }}')"
            x-on:click="$flux.modal('create-belief').show()"
            class="inline-flex items-center gap-1 rounded-full border border-dashed border-zinc-300 px-3 py-1.5 text-sm text-zinc-500 transition-colors hover:border-zinc-400 hover:text-zinc-700 dark:border-zinc-600 dark:text-zinc-400 dark:hover:border-zinc-500 dark:hover:text-zinc-300"
        >
            <flux:icon.plus class="size-3.5" />
            {{ __('Eigenen hinzufuegen') }}
        </button>
    </div>
</div>
