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
                    wire:click="openStage({{ $card['stage']->id }})"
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

    {{-- Stage Flyout --}}
    <flux:modal name="stage-flyout" variant="flyout" class="md:w-[32rem]">
        @if($this->selectedStage)
            <div class="flex h-full flex-col">
                {{-- Flyout Header --}}
                <div>
                    <div class="flex items-start justify-between gap-4">
                        <div>
                            <flux:heading size="lg">{{ __('Stufe :number', ['number' => $this->selectedStage->stage_number]) }}: {{ $this->selectedStage->name }}</flux:heading>
                            <div class="mt-2.5 flex items-center gap-1.5">
                                <flux:text class="text-sm text-zinc-500 dark:text-zinc-400">{{ __('Formel:') }}</flux:text>
                                <flux:badge color="sky" size="sm">A</flux:badge>
                                <span class="text-xs text-zinc-300 dark:text-zinc-600">+</span>
                                <flux:badge color="teal" size="sm">B</flux:badge>
                                <span class="text-xs text-zinc-300 dark:text-zinc-600">+</span>
                                <flux:badge color="orange" size="sm">C</flux:badge>
                                <span class="text-xs text-zinc-300 dark:text-zinc-600">+</span>
                                <flux:badge color="violet" size="sm">D</flux:badge>
                            </div>
                        </div>
                        <flux:badge :color="$this->selectedStage->status->color()" size="sm" class="shrink-0">
                            {{ $this->selectedStage->status->label() }}
                        </flux:badge>
                    </div>

                    <flux:separator class="mt-4" />
                </div>

                @if($this->selectedStage->status->value === 'generating')
                    {{-- Generating State --}}
                    <div class="flex flex-1 flex-col items-center justify-center py-12">
                        <div class="flex size-16 items-center justify-center rounded-full bg-amber-50 dark:bg-amber-900/20">
                            <flux:icon.arrow-path class="size-8 animate-spin text-amber-500" />
                        </div>
                        <flux:heading size="lg" class="mt-5">{{ __('KI generiert Bausteine') }}</flux:heading>
                        <flux:text class="mt-2 max-w-sm text-center">{{ __('Die KI erstellt die Bausteine fuer diese Stufe. Dies kann einen Moment dauern.') }}</flux:text>
                    </div>
                @else
                    {{-- Example Groups --}}
                    <div class="flex-1 space-y-4 pt-4" wire:sort="handleExampleSort">
                        @foreach($this->exampleGroups as $group)
                            <div wire:key="example-{{ $group['firstBlockId'] }}" wire:sort:item="{{ $group['firstBlockId'] }}">
                                <flux:card class="transition-shadow duration-200 hover:shadow-md">
                                    <div class="space-y-3 p-1">
                                        {{-- Card Header --}}
                                        <div class="flex items-center justify-between">
                                            <div class="flex items-center gap-2.5">
                                                <div wire:sort:handle class="cursor-grab rounded p-0.5 text-zinc-300 transition-colors hover:text-zinc-500 dark:text-zinc-600 dark:hover:text-zinc-400">
                                                    <flux:icon.bars-3 class="size-4" />
                                                </div>
                                                <flux:heading size="sm">{{ __('Beispiel :number', ['number' => $group['number']]) }}</flux:heading>
                                            </div>
                                            @if($group['hasUserEdits'])
                                                <flux:badge color="sky" size="sm" icon="pencil-square">{{ __('Bearbeitet') }}</flux:badge>
                                            @endif
                                        </div>

                                        <flux:separator />

                                        {{-- Card Body --}}
                                        <div wire:sort:ignore>
                                            @if($editingExampleIndex === $group['index'])
                                                {{-- Edit Mode --}}
                                                <div class="space-y-4">
                                                    @foreach($group['blocks'] as $block)
                                                        <div class="rounded-lg border border-zinc-100 bg-zinc-50/50 p-3 dark:border-zinc-700/50 dark:bg-zinc-800/30">
                                                            <div class="mb-2 flex items-center gap-2">
                                                                <span @class([
                                                                    'flex size-5 shrink-0 items-center justify-center rounded text-[10px] font-semibold',
                                                                    'bg-sky-100 text-sky-700 dark:bg-sky-900/40 dark:text-sky-300' => $block->block_type === 'A',
                                                                    'bg-teal-100 text-teal-700 dark:bg-teal-900/40 dark:text-teal-300' => $block->block_type === 'B',
                                                                    'bg-orange-100 text-orange-700 dark:bg-orange-900/40 dark:text-orange-300' => $block->block_type === 'C',
                                                                    'bg-violet-100 text-violet-700 dark:bg-violet-900/40 dark:text-violet-300' => $block->block_type === 'D',
                                                                ])>{{ $block->block_type }}</span>
                                                                <flux:text class="text-xs font-medium text-zinc-600 dark:text-zinc-300">{{ $block->label }}</flux:text>
                                                            </div>
                                                            <flux:textarea wire:model="editingContents.{{ $block->id }}" rows="2" />
                                                        </div>
                                                    @endforeach
                                                    <div class="flex items-center gap-2 pt-1">
                                                        <flux:button size="sm" variant="primary" wire:click="saveExample({{ $group['index'] }})" icon="check">
                                                            {{ __('Speichern') }}
                                                        </flux:button>
                                                        <flux:button size="sm" variant="ghost" wire:click="cancelEditingExample">
                                                            {{ __('Abbrechen') }}
                                                        </flux:button>
                                                    </div>
                                                </div>
                                            @else
                                                {{-- View Mode --}}
                                                <div @class([
                                                    'mb-3 rounded-lg border-l-3 bg-zinc-50 px-4 py-3 dark:bg-zinc-800/50',
                                                    'border-l-sky-400 dark:border-l-sky-500',
                                                ])>
                                                    <svg class="mb-1 size-4 text-zinc-300 dark:text-zinc-600" viewBox="0 0 24 24" fill="currentColor"><path d="M4.583 17.321C3.553 16.227 3 15 3 13.011c0-3.5 2.457-6.637 6.03-8.188l.893 1.378c-3.335 1.804-3.987 4.145-4.247 5.621.537-.278 1.24-.375 1.929-.311 1.804.167 3.226 1.648 3.226 3.489a3.5 3.5 0 01-3.5 3.5c-1.073 0-2.099-.49-2.748-1.179zm10 0C13.553 16.227 13 15 13 13.011c0-3.5 2.457-6.637 6.03-8.188l.893 1.378c-3.335 1.804-3.987 4.145-4.247 5.621.537-.278 1.24-.375 1.929-.311 1.804.167 3.226 1.648 3.226 3.489a3.5 3.5 0 01-3.5 3.5c-1.073 0-2.099-.49-2.748-1.179z"/></svg>
                                                    <flux:text class="text-sm italic leading-relaxed">{{ $group['preview'] }}</flux:text>
                                                </div>
                                                <div class="space-y-2.5">
                                                    @foreach($group['blocks'] as $block)
                                                        <div class="flex items-start gap-2.5">
                                                            <span @class([
                                                                'mt-0.5 flex size-5 shrink-0 items-center justify-center rounded text-[10px] font-semibold',
                                                                'bg-sky-100 text-sky-700 dark:bg-sky-900/40 dark:text-sky-300' => $block->block_type === 'A',
                                                                'bg-teal-100 text-teal-700 dark:bg-teal-900/40 dark:text-teal-300' => $block->block_type === 'B',
                                                                'bg-orange-100 text-orange-700 dark:bg-orange-900/40 dark:text-orange-300' => $block->block_type === 'C',
                                                                'bg-violet-100 text-violet-700 dark:bg-violet-900/40 dark:text-violet-300' => $block->block_type === 'D',
                                                            ])>{{ $block->block_type }}</span>
                                                            <div class="min-w-0 flex-1">
                                                                <flux:text class="text-xs font-medium text-zinc-400 dark:text-zinc-500">{{ $block->label }}</flux:text>
                                                                <flux:text class="text-sm leading-relaxed">{{ $block->content }}</flux:text>
                                                            </div>
                                                        </div>
                                                    @endforeach
                                                </div>
                                            @endif
                                        </div>

                                        {{-- Card Footer --}}
                                        @if($editingExampleIndex !== $group['index'])
                                            <flux:separator />
                                            <div class="flex items-center justify-end" wire:sort:ignore>
                                                <flux:button.group>
                                                    <flux:button size="xs" variant="ghost" wire:click="startEditingExample({{ $group['index'] }})" icon="pencil">
                                                        {{ __('Bearbeiten') }}
                                                    </flux:button>
                                                    <flux:button size="xs" variant="ghost" wire:click="regenerateExample({{ $group['index'] }})" wire:confirm="{{ __('Dieses Beispiel wirklich neu generieren?') }}" icon="arrow-path">
                                                        {{ __('Regenerieren') }}
                                                    </flux:button>
                                                    @if($group['hasUserEdits'])
                                                        <flux:button size="xs" variant="ghost" wire:click="resetExample({{ $group['index'] }})" wire:confirm="{{ __('Dieses Beispiel auf das Original zuruecksetzen?') }}" icon="arrow-uturn-left">
                                                            {{ __('Reset') }}
                                                        </flux:button>
                                                    @endif
                                                </flux:button.group>
                                            </div>
                                        @endif
                                    </div>
                                </flux:card>
                            </div>
                        @endforeach
                    </div>

                    {{-- Footer: Preview + Actions --}}
                    <div class="space-y-4 pt-4">
                        <flux:separator />

                        {{-- Complete Preview --}}
                        @if($this->blocks->isNotEmpty())
                            <div class="rounded-lg border border-zinc-200 border-l-3 border-l-emerald-400 bg-gradient-to-r from-zinc-50 to-white p-4 dark:border-zinc-700 dark:border-l-emerald-500 dark:from-zinc-800/50 dark:to-zinc-800/30">
                                <div class="flex items-start gap-3">
                                    <div class="flex size-8 shrink-0 items-center justify-center rounded-lg bg-emerald-50 dark:bg-emerald-900/30">
                                        <flux:icon.eye variant="mini" class="size-4 text-emerald-600 dark:text-emerald-400" />
                                    </div>
                                    <div class="min-w-0 flex-1">
                                        <flux:heading size="sm">{{ __('Komplette Vorschau') }}</flux:heading>
                                        <div class="mt-2">
                                            <svg class="mb-1 size-3.5 text-zinc-300 dark:text-zinc-600" viewBox="0 0 24 24" fill="currentColor"><path d="M4.583 17.321C3.553 16.227 3 15 3 13.011c0-3.5 2.457-6.637 6.03-8.188l.893 1.378c-3.335 1.804-3.987 4.145-4.247 5.621.537-.278 1.24-.375 1.929-.311 1.804.167 3.226 1.648 3.226 3.489a3.5 3.5 0 01-3.5 3.5c-1.073 0-2.099-.49-2.748-1.179zm10 0C13.553 16.227 13 15 13 13.011c0-3.5 2.457-6.637 6.03-8.188l.893 1.378c-3.335 1.804-3.987 4.145-4.247 5.621.537-.278 1.24-.375 1.929-.311 1.804.167 3.226 1.648 3.226 3.489a3.5 3.5 0 01-3.5 3.5c-1.073 0-2.099-.49-2.748-1.179z"/></svg>
                                            <flux:text class="text-sm italic leading-relaxed">{{ $this->preview }}</flux:text>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        @endif

                        {{-- Regenerate Stage --}}
                        <div class="flex items-center justify-end gap-3 pt-2">
                            <flux:text class="text-xs text-zinc-400 dark:text-zinc-500">{{ __('Alle Bausteine werden ersetzt') }}</flux:text>
                            <flux:button
                                size="sm"
                                variant="danger"
                                wire:click="regenerateStage"
                                wire:confirm="{{ __('Die komplette Stufe wirklich neu generieren? Alle Bausteine werden ersetzt.') }}"
                                icon="arrow-path"
                            >
                                {{ __('Komplett neu generieren') }}
                            </flux:button>
                        </div>
                    </div>
                @endif
            </div>
        @endif
    </flux:modal>
</div>
