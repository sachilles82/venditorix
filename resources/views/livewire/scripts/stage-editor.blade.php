<div>
    {{-- Breadcrumbs --}}
    <flux:breadcrumbs class="mb-6">
        <flux:breadcrumbs.item :href="route('scripts.index')" wire:navigate>{{ __('Meine Scripts') }}</flux:breadcrumbs.item>
        <flux:breadcrumbs.item :href="route('scripts.show', $script)" wire:navigate>{{ $script->name }}</flux:breadcrumbs.item>
        <flux:breadcrumbs.item>{{ __('Stufe :number', ['number' => $stage->stage_number]) }}</flux:breadcrumbs.item>
    </flux:breadcrumbs>

    {{-- Header --}}
    <div class="flex items-start justify-between gap-4">
        <div>
            <flux:heading size="xl">{{ __('Stufe :number', ['number' => $stage->stage_number]) }}: {{ $stage->name }}</flux:heading>
            <flux:text class="mt-2">{{ __('Formel: A + B + C + D = vollstaendiger Gespraechseinstieg') }}</flux:text>
        </div>
        <flux:badge :color="$stage->status->color()" size="sm" class="shrink-0">
            {{ $stage->status->label() }}
        </flux:badge>
    </div>

    <flux:separator class="my-6" />

    @if($stage->status->value === 'generating')
        {{-- Generating State --}}
        <flux:card class="mt-2">
            <div class="flex flex-col items-center justify-center py-12">
                <div class="flex size-16 items-center justify-center rounded-full bg-amber-50 dark:bg-amber-900/20">
                    <flux:icon.arrow-path class="size-8 animate-spin text-amber-500" />
                </div>
                <flux:heading size="lg" class="mt-5">{{ __('KI generiert Bausteine') }}</flux:heading>
                <flux:text class="mt-2 max-w-sm text-center">{{ __('Die KI erstellt die Bausteine fuer diese Stufe. Dies kann einen Moment dauern.') }}</flux:text>
            </div>
        </flux:card>
    @else
        {{-- Blocks --}}
        <div class="space-y-4">
            @foreach($this->blocks as $block)
                <flux:card class="relative overflow-hidden" wire:key="block-{{ $block->id }}">
                    {{-- Block type accent --}}
                    <div @class([
                        'absolute inset-y-0 left-0 w-1',
                        'bg-blue-500' => $block->block_type === 'A',
                        'bg-emerald-500' => $block->block_type === 'B',
                        'bg-amber-500' => $block->block_type === 'C',
                        'bg-purple-500' => $block->block_type === 'D',
                        'bg-zinc-400' => !in_array($block->block_type, ['A', 'B', 'C', 'D']),
                    ])></div>

                    <div class="pl-3">
                        {{-- Block Header --}}
                        <div class="flex items-center justify-between">
                            <div class="flex items-center gap-3">
                                <span @class([
                                    'flex size-8 items-center justify-center rounded-lg text-xs font-bold text-white',
                                    'bg-blue-500' => $block->block_type === 'A',
                                    'bg-emerald-500' => $block->block_type === 'B',
                                    'bg-amber-500' => $block->block_type === 'C',
                                    'bg-purple-500' => $block->block_type === 'D',
                                    'bg-zinc-500' => !in_array($block->block_type, ['A', 'B', 'C', 'D']),
                                ])>{{ $block->block_type }}</span>
                                <div>
                                    <flux:heading size="sm">{{ $block->label }}</flux:heading>
                                </div>
                                @if($block->is_user_edited)
                                    <flux:badge color="blue" size="sm">{{ __('Bearbeitet') }}</flux:badge>
                                @endif
                            </div>

                            @if($editingBlockId !== $block->id)
                                <flux:button.group>
                                    <flux:button size="sm" variant="ghost" wire:click="startEditing({{ $block->id }})" icon="pencil" tooltip="{{ __('Editieren') }}" />
                                    <flux:button size="sm" variant="ghost" wire:click="regenerateBlock({{ $block->id }})" wire:confirm="{{ __('Diesen Baustein wirklich neu generieren?') }}" icon="arrow-path" tooltip="{{ __('Neu generieren') }}" />
                                </flux:button.group>
                            @endif
                        </div>

                        {{-- Block Content --}}
                        @if($editingBlockId === $block->id)
                            <div class="mt-4">
                                <flux:textarea wire:model="editingContent" rows="3" />
                                <div class="mt-3 flex items-center gap-2">
                                    <flux:button size="sm" variant="primary" wire:click="saveBlock({{ $block->id }})" icon="check">
                                        {{ __('Speichern') }}
                                    </flux:button>
                                    <flux:button size="sm" variant="ghost" wire:click="cancelEditing" icon="x-mark">
                                        {{ __('Abbrechen') }}
                                    </flux:button>
                                </div>
                            </div>
                        @else
                            <div class="mt-3 rounded-lg bg-zinc-50 px-4 py-3 dark:bg-zinc-800/50">
                                <flux:text class="leading-relaxed">{{ $block->content }}</flux:text>
                            </div>
                        @endif
                    </div>
                </flux:card>
            @endforeach
        </div>

        {{-- Preview --}}
        @if($this->blocks->isNotEmpty())
            <flux:separator class="my-8" />

            <flux:card class="bg-zinc-50 dark:bg-zinc-800/50">
                <div class="flex items-start gap-3">
                    <div class="flex size-8 shrink-0 items-center justify-center rounded-lg bg-zinc-200 dark:bg-zinc-700">
                        <flux:icon.eye variant="mini" class="size-4 text-zinc-600 dark:text-zinc-300" />
                    </div>
                    <div>
                        <flux:heading size="sm">{{ __('Vorschau (zusammengefuegt)') }}</flux:heading>
                        <flux:text class="mt-2 italic leading-relaxed">"{{ $this->preview }}"</flux:text>
                    </div>
                </div>
            </flux:card>
        @endif

        {{-- Actions --}}
        <div class="mt-8 flex items-center justify-between">
            <flux:button :href="route('scripts.show', $script)" variant="ghost" wire:navigate icon="arrow-left">
                {{ __('Zurueck zum Cockpit') }}
            </flux:button>

            <flux:button
                variant="danger"
                wire:click="regenerateStage"
                wire:confirm="{{ __('Die komplette Stufe wirklich neu generieren? Alle Bausteine werden ersetzt.') }}"
                icon="arrow-path"
            >
                {{ __('Komplett neu generieren') }}
            </flux:button>
        </div>
    @endif
</div>
