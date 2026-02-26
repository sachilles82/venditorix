@props(['field', 'title', 'hint', 'options', 'customProp', 'customPlaceholder', 'sortable' => false])

<div class="rounded-xl border border-zinc-200 p-5 dark:border-zinc-700">
    <flux:heading size="base" class="mb-1">{{ __($title) }}</flux:heading>
    <flux:text class="mb-4 text-sm">{{ __($hint) }}</flux:text>

    {{-- Predefined chips --}}
    <div class="mb-4 flex flex-wrap gap-2">
        @foreach($options as $option)
            @php
                $isSelected = collect($this->$field)->contains('text', $option);
            @endphp
            <button
                type="button"
                wire:click="toggleItem('{{ $field }}', '{{ addslashes($option) }}')"
                @class([
                    'inline-flex items-center rounded-full px-3 py-1.5 text-sm font-medium transition-all duration-150 cursor-pointer border',
                    'bg-zinc-900 text-white border-zinc-900 dark:bg-zinc-100 dark:text-zinc-900 dark:border-zinc-100' => $isSelected,
                    'bg-zinc-100 text-zinc-700 border-zinc-200 hover:bg-zinc-200 dark:bg-zinc-800 dark:text-zinc-300 dark:border-zinc-700 dark:hover:bg-zinc-700' => ! $isSelected,
                ])
            >
                {{ $option }}
            </button>
        @endforeach
    </div>

    {{-- Custom input --}}
    <div class="mb-4 flex gap-2">
        <flux:input wire:model="{{ $customProp }}" :placeholder="__($customPlaceholder)" size="sm" class="flex-1" />
        <flux:button size="sm" wire:click="addCustomItem('{{ $field }}')" icon="plus">{{ __('Hinzufügen') }}</flux:button>
    </div>

    {{-- Selected items with evidence --}}
    @if(count($this->$field) > 0)
        <div class="space-y-2">
            @foreach($this->$field as $index => $item)
                <div class="flex items-center gap-2 rounded-lg border border-zinc-200 px-3 py-2 dark:border-zinc-700">
                    @if($sortable ?? false)
                        <span class="mr-1 text-xs font-bold text-zinc-400">{{ $index + 1 }}.</span>
                        @if($index <= 2)
                            <flux:badge size="xs" color="amber">Top {{ $index + 1 }}</flux:badge>
                        @endif
                    @endif
                    <span class="flex-1 text-sm">{{ $item['text'] }}</span>

                    {{-- Evidence dropdown --}}
                    <select
                        wire:change="updateEvidence('{{ $field }}', {{ $index }}, $event.target.value)"
                        class="rounded-lg border border-zinc-300 bg-transparent px-2 py-1 text-xs dark:border-zinc-600"
                    >
                        @foreach(\App\Enums\EvidenceLevel::cases() as $level)
                            <option value="{{ $level->value }}" @selected(($item['evidence'] ?? 'annahme') === $level->value)>
                                {{ $level->label() }}
                            </option>
                        @endforeach
                    </select>

                    @if($sortable ?? false)
                        <flux:button size="xs" variant="ghost" icon="chevron-up" wire:click="moveItem('{{ $field }}', {{ $index }}, 'up')" :disabled="$index === 0" />
                        <flux:button size="xs" variant="ghost" icon="chevron-down" wire:click="moveItem('{{ $field }}', {{ $index }}, 'down')" :disabled="$index === count($this->$field) - 1" />
                    @endif

                    <flux:button size="xs" variant="ghost" icon="x-mark" wire:click="removeItem('{{ $field }}', {{ $index }})" />
                </div>
            @endforeach
        </div>
    @endif
</div>
