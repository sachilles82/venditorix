<div>
    {{-- Header --}}
    <div class="flex items-start justify-between">
        <div>
            <div class="flex items-center gap-3">
                <flux:button variant="ghost" :href="route('scripts.show', $script)" wire:navigate icon="arrow-left" size="sm" />
                <flux:heading size="xl">{{ __('Stufe :number', ['number' => $stage->stage_number]) }}: {{ $stage->name }}</flux:heading>
            </div>
            <flux:text class="mt-2">{{ __('Syntax: A + B + C + D') }}</flux:text>
        </div>
        <flux:badge :color="$stage->status->color()" size="sm">
            {{ $stage->status->label() }}
        </flux:badge>
    </div>

    @if($stage->status->value === 'generating')
        <div class="mt-8 flex flex-col items-center justify-center rounded-xl border border-dashed border-amber-300 p-12 dark:border-amber-600">
            <flux:icon.arrow-path class="size-8 animate-spin text-amber-500" />
            <flux:text class="mt-4">{{ __('Die KI generiert die Bausteine... Bitte warten.') }}</flux:text>
        </div>
    @else
        {{-- Blocks --}}
        <div class="mt-8 space-y-6">
            @foreach($this->blocks as $block)
                <div class="rounded-xl border border-zinc-200 p-5 dark:border-zinc-700" wire:key="block-{{ $block->id }}">
                    <div class="flex items-center justify-between">
                        <div class="flex items-center gap-2">
                            <span class="rounded bg-zinc-100 px-2 py-0.5 text-xs font-bold dark:bg-zinc-800">{{ $block->block_type }}</span>
                            <flux:heading size="sm">{{ $block->label }}</flux:heading>
                            @if($block->is_user_edited)
                                <flux:badge color="blue" size="sm">{{ __('Bearbeitet') }}</flux:badge>
                            @endif
                        </div>
                    </div>

                    @if($editingBlockId === $block->id)
                        <div class="mt-3">
                            <flux:textarea wire:model="editingContent" rows="3" />
                            <div class="mt-2 flex gap-2">
                                <flux:button size="sm" variant="primary" wire:click="saveBlock({{ $block->id }})">
                                    {{ __('Speichern') }}
                                </flux:button>
                                <flux:button size="sm" variant="ghost" wire:click="cancelEditing">
                                    {{ __('Abbrechen') }}
                                </flux:button>
                            </div>
                        </div>
                    @else
                        <flux:text class="mt-3">{{ $block->content }}</flux:text>
                        <div class="mt-3 flex gap-2">
                            <flux:button size="sm" variant="subtle" wire:click="startEditing({{ $block->id }})" icon="pencil">
                                {{ __('Editieren') }}
                            </flux:button>
                            <flux:button size="sm" variant="subtle" wire:click="regenerateBlock({{ $block->id }})" wire:confirm="{{ __('Diesen Baustein wirklich neu generieren?') }}" icon="arrow-path">
                                {{ __('Neu generieren') }}
                            </flux:button>
                        </div>
                    @endif
                </div>
            @endforeach
        </div>

        {{-- Preview --}}
        @if($this->blocks->isNotEmpty())
            <div class="mt-8 rounded-xl border border-zinc-200 bg-zinc-50 p-6 dark:border-zinc-700 dark:bg-zinc-900">
                <flux:heading size="sm">{{ __('Vorschau (zusammengefügt)') }}</flux:heading>
                <flux:text class="mt-3 italic leading-relaxed">"{{ $this->preview }}"</flux:text>
            </div>
        @endif

        {{-- Full Regenerate --}}
        <div class="mt-6 flex justify-end">
            <flux:button
                variant="danger"
                wire:click="regenerateStage"
                wire:confirm="{{ __('Die komplette Stufe wirklich neu generieren? Alle Bausteine werden ersetzt.') }}"
                icon="arrow-path"
            >
                {{ __('Komplette Stufe neu generieren') }}
            </flux:button>
        </div>
    @endif
</div>
