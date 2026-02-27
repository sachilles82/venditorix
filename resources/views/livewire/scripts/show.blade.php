@use(App\Enums\PsychologicalLayer)

<div>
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
                    <flux:text class="text-sm">{{ $script->industry->name }}</flux:text>
                </div>
                <div class="flex items-center gap-1.5">
                    <flux:icon.cube variant="micro" class="size-3.5 text-zinc-400" />
                    <flux:text class="text-sm">{{ $script->product?->name }}</flux:text>
                </div>
                <div class="flex items-center gap-1.5">
                    <flux:icon.users variant="micro" class="size-3.5 text-zinc-400" />
                    <flux:text class="text-sm">{{ $script->targetAudience?->name }}</flux:text>
                </div>
                @if($script->sales_tone)
                    <div class="flex items-center gap-1.5">
                        <flux:icon.speaker-wave variant="micro" class="size-3.5 text-zinc-400" />
                        <flux:text class="text-sm">{{ $script->sales_tone->label() }}</flux:text>
                    </div>
                @endif
                @if($script->empathy_map_id)
                    <div class="flex items-center gap-1.5">
                        <flux:icon.heart variant="micro" class="size-3.5 text-amber-500" />
                        <flux:badge color="amber" size="sm">{{ __('Empathy Premium') }}</flux:badge>
                    </div>
                @endif
            </div>
        </div>
        <flux:button variant="ghost" :href="route('scripts.edit', $script)" wire:navigate icon="pencil-square" class="shrink-0">
            {{ __('Bearbeiten') }}
        </flux:button>
    </div>

    <flux:separator class="my-8" />

    {{-- Section Heading --}}
    <div class="mb-8">
        <flux:heading size="lg">{{ __('Verkaufsstufen') }}</flux:heading>
        <flux:text class="mt-1.5 max-w-2xl">{{ __('12 Stufen des NK-POS Verkaufsgespraeches. Klicken Sie auf eine aktive Stufe, um die Bausteine zu bearbeiten.') }}</flux:text>
    </div>

    {{-- Stage Cards Grid --}}
    <div class="grid gap-5 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4">
        @foreach($this->stageCards as $card)
            <div
                @class([
                    'group relative flex flex-col rounded-xl border p-5 transition-all duration-200 ease-out',
                    'border-zinc-200 bg-white shadow-sm dark:border-zinc-700 dark:bg-zinc-800/50 dark:shadow-zinc-950/5' => !$card['locked'],
                    'border-dashed border-zinc-200 bg-zinc-50/50 dark:border-zinc-700/50 dark:bg-zinc-900/30 opacity-60' => $card['locked'],
                    'cursor-pointer hover:shadow-md hover:-translate-y-0.5 hover:border-zinc-300 dark:hover:border-zinc-600' => !$card['locked'] && $card['stage'],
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
                            'bg-zinc-900 text-white shadow-sm dark:bg-zinc-100 dark:text-zinc-900' => !$card['locked'] && $card['stage'],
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
    <flux:modal name="stage-flyout" variant="flyout" class="md:w-[40rem]">
        @if($this->selectedStage)
            <div class="flex h-full flex-col">
                {{-- Header --}}
                <div class="border-b border-zinc-200/80 pb-6 dark:border-zinc-700/80">
                    <div class="flex items-start justify-between gap-4">
                        <div class="min-w-0 flex-1">
                            <div class="flex items-center gap-3">
                                <span class="flex size-8 shrink-0 items-center justify-center rounded-lg bg-zinc-900 text-xs font-bold text-white shadow-sm dark:bg-zinc-100 dark:text-zinc-900">
                                    {{ $this->selectedStage->stage_number }}
                                </span>
                                <flux:heading size="lg" class="truncate">{{ $this->selectedStage->name }}</flux:heading>
                            </div>
                            <div class="mt-3 inline-flex items-center gap-1 rounded-lg border border-zinc-100 bg-zinc-50/80 px-2 py-1 dark:border-zinc-700/50 dark:bg-zinc-800/40">
                                <span class="flex size-5 items-center justify-center rounded-md text-[10px] font-bold bg-sky-100 text-sky-700 dark:bg-sky-900/40 dark:text-sky-300">A</span>
                                <flux:icon.chevron-right class="size-3 text-zinc-300 dark:text-zinc-600" />
                                <span class="flex size-5 items-center justify-center rounded-md text-[10px] font-bold bg-teal-100 text-teal-700 dark:bg-teal-900/40 dark:text-teal-300">B</span>
                                <flux:icon.chevron-right class="size-3 text-zinc-300 dark:text-zinc-600" />
                                <span class="flex size-5 items-center justify-center rounded-md text-[10px] font-bold bg-orange-100 text-orange-700 dark:bg-orange-900/40 dark:text-orange-300">C</span>
                                <flux:icon.chevron-right class="size-3 text-zinc-300 dark:text-zinc-600" />
                                <span class="flex size-5 items-center justify-center rounded-md text-[10px] font-bold bg-violet-100 text-violet-700 dark:bg-violet-900/40 dark:text-violet-300">D</span>
                            </div>
                        </div>
                        <flux:badge :color="$this->selectedStage->status->color()" size="sm" class="shrink-0">
                            {{ $this->selectedStage->status->label() }}
                        </flux:badge>
                    </div>
                </div>

                @if($this->selectedStage->status->value === 'generating')
                    {{-- Generating State --}}
                    <div class="flex flex-1 flex-col items-center justify-center py-16">
                        <div class="flex size-16 items-center justify-center rounded-2xl bg-amber-50 shadow-sm shadow-amber-100/50 dark:bg-amber-900/20 dark:shadow-none">
                            <flux:icon.arrow-path class="size-7 animate-spin text-amber-500" />
                        </div>
                        <flux:heading size="lg" class="mt-5">{{ __('KI generiert Bausteine') }}</flux:heading>
                        <flux:text class="mt-2 max-w-xs text-center text-sm">{{ __('Die KI erstellt die Bausteine fuer diese Stufe. Dies kann einen Moment dauern.') }}</flux:text>
                    </div>
                @else
                    {{-- Example Groups --}}
                    <div class="flex-1 space-y-5 overflow-y-auto pt-6" wire:sort="handleExampleSort">
                        @foreach($this->exampleGroups as $group)
                            <div wire:key="example-{{ $group['firstBlockId'] }}" wire:sort:item="{{ $group['firstBlockId'] }}">
                                <div @class([
                                    'divide-y divide-zinc-100 overflow-hidden rounded-md bg-white shadow-sm outline -outline-offset-1 outline-zinc-200/80 dark:divide-zinc-700/80 dark:bg-zinc-800/50 dark:shadow-zinc-950/10 dark:outline-white/10',
                                    'border-l-4 border-sky-500' => $group['layer'] === PsychologicalLayer::Environment,
                                    'border-l-4 border-orange-500' => $group['layer'] === PsychologicalLayer::Experience,
                                    'border-l-4 border-amber-500' => $group['layer'] === PsychologicalLayer::Values,
                                    'bg-amber-50/50 shadow-md shadow-amber-200/30 dark:bg-amber-900/10 dark:shadow-amber-500/10' => ($group['layer'] === PsychologicalLayer::Values) && ($group['isCertified'] ?? false),
                                ])>
                                    {{-- Card Header --}}
                                    <div class="flex items-center justify-between px-4 py-3.5">
                                        <div class="flex items-center gap-2.5">
                                            <div wire:sort:handle class="cursor-grab rounded-md p-1 text-zinc-300 transition-all hover:bg-zinc-100 hover:text-zinc-500 dark:text-zinc-600 dark:hover:bg-zinc-700/50 dark:hover:text-zinc-400">
                                                <flux:icon.bars-3 class="size-4" />
                                            </div>
                                            @if($group['layer'])
                                                <span class="text-sm">{{ $group['layer']->icon() }}</span>
                                                <flux:badge size="sm" color="zinc">{{ $group['layer']->label() }}</flux:badge>
                                            @endif
                                            <flux:heading size="sm">{{ __('Beispiel :number', ['number' => $group['number']]) }}</flux:heading>
                                            @if($group['isDeduced'] ?? false)
                                                <flux:badge size="sm" color="zinc" icon="cpu-chip">{{ __('KI-deduziert') }}</flux:badge>
                                            @endif
                                        </div>
                                        <div class="flex items-center gap-2">
                                            @if($group['hasUserEdits'])
                                                <flux:badge color="sky" size="sm" icon="pencil-square">{{ __('Bearbeitet') }}</flux:badge>
                                            @endif
                                            <button
                                                type="button"
                                                wire:click="toggleCertification({{ $group['index'] }})"
                                                @class([
                                                    'flex items-center gap-1 rounded-full px-2 py-0.5 text-xs font-medium transition-all',
                                                    'bg-amber-100 text-amber-700 hover:bg-amber-200 dark:bg-amber-900/40 dark:text-amber-300' => $group['isCertified'] ?? false,
                                                    'bg-zinc-100 text-zinc-400 hover:bg-zinc-200 dark:bg-zinc-800 dark:text-zinc-500' => ! ($group['isCertified'] ?? false),
                                                ])
                                                title="{{ ($group['isCertified'] ?? false) ? __('Zertifizierung entziehen') : __('Du markierst diese Faehrte als meisterhaft. Waidmannsheil!') }}"
                                            >
                                                <span>🏅</span>
                                            </button>
                                        </div>
                                    </div>

                                    {{-- Card Body --}}
                                    <div class="px-4 py-4" wire:sort:ignore>
                                        {{-- Preview --}}
                                        <div class="mb-5 rounded-r-lg border-l-2 border-zinc-200/80 bg-zinc-50/60 px-3.5 py-3 dark:border-zinc-600/80 dark:bg-zinc-900/30">
                                            <flux:text class="text-sm italic leading-relaxed text-zinc-500 dark:text-zinc-400">{{ $group['preview'] }}</flux:text>
                                        </div>

                                        {{-- Block Breakdown with Inline Editing --}}
                                        <div class="space-y-2.5">
                                            @foreach($group['blocks'] as $block)
                                                <div
                                                    wire:key="block-{{ $block->id }}"
                                                    x-data="{
                                                        editing: false,
                                                        originalContent: '',
                                                        vagueTerms: @js($group['vagueTerms'] ?? []),
                                                        highlightVagueTerms(el) {
                                                            if (this.editing) return;
                                                            const text = el.innerText;
                                                            if (!this.vagueTerms.length) return;
                                                            const pattern = new RegExp('\\b(' + this.vagueTerms.join('|') + ')\\b', 'gi');
                                                            el.innerHTML = text.replace(pattern, '<span class=\'underline decoration-wavy decoration-yellow-400 cursor-help\' title=\'Achtung: Abstrakter Begriff. In Stufe 5 (Konkretisierung) hinterfragen!\'>$1</span>');
                                                        },
                                                        startEditing() {
                                                            if (this.editing) return;
                                                            window.dispatchEvent(new CustomEvent('save-active-editor'));
                                                            this.originalContent = this.$refs.content.innerText;
                                                            this.editing = true;
                                                            this.$nextTick(() => {
                                                                this.$refs.content.setAttribute('contenteditable', 'true');
                                                                this.$refs.content.focus();
                                                            });
                                                        },
                                                        cancelEditing() {
                                                            this.$refs.content.innerText = this.originalContent;
                                                            this.$refs.content.removeAttribute('contenteditable');
                                                            this.editing = false;
                                                            this.$nextTick(() => this.highlightVagueTerms(this.$refs.content));
                                                        },
                                                        save() {
                                                            if (!this.editing) return;
                                                            const content = this.$refs.content.innerText.trim();
                                                            this.$refs.content.removeAttribute('contenteditable');
                                                            this.editing = false;
                                                            if (content !== this.originalContent.trim()) {
                                                                $wire.saveBlock({{ $block->id }}, content);
                                                            }
                                                            this.$nextTick(() => this.highlightVagueTerms(this.$refs.content));
                                                        },
                                                        restore() {
                                                            this.$refs.content.removeAttribute('contenteditable');
                                                            this.editing = false;
                                                            $wire.restoreBlock({{ $block->id }});
                                                            this.$nextTick(() => this.highlightVagueTerms(this.$refs.content));
                                                        },
                                                        handlePaste(e) {
                                                            e.preventDefault();
                                                            const text = e.clipboardData.getData('text/plain');
                                                            const selection = window.getSelection();
                                                            if (!selection.rangeCount) return;
                                                            selection.deleteFromDocument();
                                                            selection.getRangeAt(0).insertNode(document.createTextNode(text));
                                                            selection.collapseToEnd();
                                                        }
                                                    }"
                                                    x-init="$nextTick(() => highlightVagueTerms($refs.content))"
                                                    @save-active-editor.window="if (editing) save()"
                                                    @click.outside="if (editing) save()"
                                                    class="group/block flex items-start gap-2.5"
                                                >
                                                    <span @class([
                                                        'mt-0.5 flex size-5 shrink-0 items-center justify-center rounded-md text-[10px] font-bold',
                                                        'bg-sky-100 text-sky-700 dark:bg-sky-900/40 dark:text-sky-300' => $block->block_type === 'A',
                                                        'bg-teal-100 text-teal-700 dark:bg-teal-900/40 dark:text-teal-300' => $block->block_type === 'B',
                                                        'bg-orange-100 text-orange-700 dark:bg-orange-900/40 dark:text-orange-300' => $block->block_type === 'C',
                                                        'bg-violet-100 text-violet-700 dark:bg-violet-900/40 dark:text-violet-300' => $block->block_type === 'D',
                                                    ])>{{ $block->block_type }}</span>
                                                    <div class="min-w-0 flex-1">
                                                        {{-- Label row with inline action icons --}}
                                                        <div class="flex items-center justify-between gap-2">
                                                            <flux:text class="text-[10px] font-semibold uppercase tracking-wider text-zinc-400 dark:text-zinc-500">{{ $block->label }}</flux:text>
                                                            <div class="flex shrink-0 items-center gap-0.5">
                                                                {{-- Hover: Edit pencil --}}
                                                                <button
                                                                    x-show="!editing"
                                                                    type="button"
                                                                    @click.stop="startEditing"
                                                                    class="rounded-md p-1 text-zinc-400 opacity-0 transition-opacity duration-150 group-hover/block:opacity-100 hover:text-zinc-600 dark:hover:text-zinc-300"
                                                                    title="{{ __('Bearbeiten') }}"
                                                                >
                                                                    <flux:icon.pencil-square class="size-3.5" />
                                                                </button>
                                                                {{-- Editing: Save --}}
                                                                <button
                                                                    x-show="editing"
                                                                    x-transition
                                                                    type="button"
                                                                    @click.stop="save"
                                                                    class="rounded-md p-1 text-zinc-400 transition-colors hover:bg-emerald-50 hover:text-emerald-600 dark:hover:bg-emerald-900/30 dark:hover:text-emerald-400"
                                                                    title="{{ __('Speichern') }}"
                                                                >
                                                                    <flux:icon.check class="size-3.5" />
                                                                </button>
                                                                {{-- Editing: Cancel --}}
                                                                <button
                                                                    x-show="editing"
                                                                    x-transition
                                                                    type="button"
                                                                    @click.stop="cancelEditing"
                                                                    class="rounded-md p-1 text-zinc-400 transition-colors hover:bg-red-50 hover:text-red-600 dark:hover:bg-red-900/30 dark:hover:text-red-400"
                                                                    title="{{ __('Abbrechen') }}"
                                                                >
                                                                    <flux:icon.x-mark class="size-3.5" />
                                                                </button>
                                                                {{-- Editing: Restore (only for user-edited blocks) --}}
                                                                @if($block->is_user_edited)
                                                                    <button
                                                                        x-show="editing"
                                                                        x-transition
                                                                        type="button"
                                                                        @click.stop="restore"
                                                                        class="rounded-md p-1 text-zinc-400 transition-colors hover:bg-amber-50 hover:text-amber-600 dark:hover:bg-amber-900/30 dark:hover:text-amber-400"
                                                                        title="{{ __('Wiederherstellen') }}"
                                                                    >
                                                                        <flux:icon.arrow-uturn-left class="size-3.5" />
                                                                    </button>
                                                                @endif
                                                            </div>
                                                        </div>
                                                        {{-- Editable content --}}
                                                        <div
                                                            class="relative mt-1 -mb-1.5 -mx-2.5 rounded-md px-2.5 py-1.5 transition-all duration-200"
                                                            :class="editing ? 'bg-zinc-100/80 ring-1 ring-zinc-200/80 dark:bg-zinc-700/40 dark:ring-zinc-600/60 cursor-text' : 'cursor-text'"
                                                        >
                                                            <p
                                                                x-ref="content"
                                                                class="text-sm leading-relaxed outline-none transition-colors duration-150 group-hover/block:text-zinc-900 dark:group-hover/block:text-zinc-200"
                                                                :class="editing ? 'text-zinc-900 dark:text-zinc-200' : 'text-zinc-600 dark:text-zinc-400'"
                                                                @click="startEditing"
                                                                @keydown.escape="cancelEditing"
                                                                @paste="handlePaste"
                                                            >{{ $block->content }}</p>
                                                        </div>
                                                    </div>
                                                </div>
                                            @endforeach
                                        </div>
                                    </div>

                                    {{-- Card Footer --}}
                                    <div class="flex items-center justify-end bg-zinc-50/80 px-4 py-3 dark:bg-zinc-900/20" wire:sort:ignore>
                                        <div class="flex items-center gap-1">
                                            <flux:button size="xs" variant="ghost" icon="arrow-path"
                                                wire:click="regenerateExample({{ $group['index'] }})"
                                                wire:confirm="{{ __('Dieses Beispiel wirklich neu generieren?') }}">
                                                {{ __('Regenerieren') }}
                                            </flux:button>
                                            @if($group['hasUserEdits'])
                                                <flux:button size="xs" variant="ghost" wire:click="resetExample({{ $group['index'] }})" wire:confirm="{{ __('Dieses Beispiel auf das Original zuruecksetzen?') }}" icon="arrow-uturn-left">
                                                    {{ __('Reset') }}
                                                </flux:button>
                                            @endif
                                        </div>
                                    </div>
                                </div>
                            </div>
                        @endforeach
                    </div>

                    {{-- Generation Metadata --}}
                    @if($this->selectedStage->ai_provider)
                        <div class="border-t border-zinc-100 px-1 py-4 dark:border-zinc-700/80">
                            <div class="flex flex-wrap items-center gap-x-4 gap-y-1.5 text-xs text-zinc-500 dark:text-zinc-400">
                                <span class="flex items-center gap-1.5">
                                    <flux:icon.cpu-chip class="size-3.5" />
                                    <span class="font-medium text-zinc-700 dark:text-zinc-300">
                                        {{ config("ai.providers.{$this->selectedStage->ai_provider}.models.{$this->selectedStage->ai_model}.label", $this->selectedStage->ai_model) }}
                                    </span>
                                    <span>({{ config("ai.providers.{$this->selectedStage->ai_provider}.label", $this->selectedStage->ai_provider) }})</span>
                                </span>
                                <span>{{ __('Tokens') }}: {{ number_format($this->selectedStage->prompt_tokens, 0, ',', '.') }} {{ __('Input') }} / {{ number_format($this->selectedStage->completion_tokens, 0, ',', '.') }} {{ __('Output') }}</span>
                                @if($this->selectedStage->total_cost)
                                    <span>{{ __('Kosten') }}: ${{ number_format($this->selectedStage->total_cost, 4) }}</span>
                                @endif
                            </div>
                        </div>
                    @endif

                    {{-- Footer --}}
                    <div class="space-y-5 border-t border-zinc-200/80 pt-6 dark:border-zinc-700/80">
                        {{-- Complete Preview --}}
                        @if($this->blocks->isNotEmpty())
                            <div class="overflow-hidden rounded-md bg-white shadow-sm outline -outline-offset-1 outline-zinc-200/80 dark:bg-zinc-800/50 dark:shadow-zinc-950/10 dark:outline-white/10">
                                <div class="flex items-center gap-2.5 border-b border-zinc-100 bg-zinc-50/50 px-4 py-3 dark:border-zinc-700 dark:bg-zinc-800/30">
                                    <flux:icon.eye class="size-4 text-zinc-400 dark:text-zinc-500" />
                                    <flux:heading size="sm">{{ __('Komplette Vorschau') }}</flux:heading>
                                </div>
                                <div class="px-4 py-3">
                                    <flux:text class="text-sm italic leading-relaxed text-zinc-500 dark:text-zinc-400">{{ $this->preview }}</flux:text>
                                </div>
                            </div>
                        @endif

                        {{-- Regenerate Stage --}}
                        <div class="flex items-center justify-between gap-4">
                            <flux:text class="text-xs text-zinc-400 dark:text-zinc-500">{{ __('Alle Bausteine werden ersetzt') }}</flux:text>
                            <flux:button size="sm" variant="danger" icon="arrow-path"
                                wire:click="regenerateStage"
                                wire:confirm="{{ __('Die komplette Stufe wirklich neu generieren? Alle Bausteine werden ersetzt.') }}">
                                {{ __('Komplett neu generieren') }}
                            </flux:button>
                        </div>
                    </div>
                @endif
            </div>
        @endif
    </flux:modal>
</div>
