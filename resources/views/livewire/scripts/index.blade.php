<div>
    {{-- Page Header --}}
    <div class="flex items-start justify-between gap-4">
        <div class="flex items-start gap-4">
            <div class="flex size-12 shrink-0 items-center justify-center rounded-xl bg-zinc-900 dark:bg-zinc-100">
                <flux:icon.document-text class="size-6 text-white dark:text-zinc-900" />
            </div>
            <div class="min-w-0">
                <div class="flex items-center gap-3">
                    <flux:heading size="xl">{{ __('Meine Scripts') }}</flux:heading>
                    @if($this->scripts->isNotEmpty())
                        <flux:badge color="zinc" size="sm">{{ $this->scripts->count() }}</flux:badge>
                    @endif
                </div>
                <flux:text class="mt-1">{{ __('Ihre personalisierten Verkaufsscripte auf einen Blick.') }}</flux:text>
            </div>
        </div>

        <flux:button variant="primary" :href="route('scripts.create')" wire:navigate icon="plus" class="shrink-0">
            {{ __('Neues Script') }}
        </flux:button>
    </div>

    <flux:separator class="my-6" />

    @if($this->scripts->isEmpty())
        {{-- Empty State --}}
        <flux:card class="!border-dashed">
            <div class="flex flex-col items-center justify-center py-12">
                <div class="flex size-14 items-center justify-center rounded-2xl bg-zinc-100 dark:bg-zinc-800">
                    <flux:icon.document-text class="size-7 text-zinc-400 dark:text-zinc-500" />
                </div>
                <flux:heading size="lg" class="mt-5">{{ __('Noch keine Scripts vorhanden') }}</flux:heading>
                <flux:text class="mt-2 max-w-sm text-center">{{ __('Erstellen Sie Ihr erstes Verkaufsscript. Die KI generiert personalisierte Gespraechsleitfaeden fuer Sie.') }}</flux:text>
                <flux:button variant="primary" :href="route('scripts.create')" wire:navigate class="mt-8" icon="plus">
                    {{ __('Erstes Script erstellen') }}
                </flux:button>
            </div>
        </flux:card>
    @else
        {{-- Script Cards Grid --}}
        <div class="grid gap-5 sm:grid-cols-2 lg:grid-cols-3">
            @foreach($this->scripts as $script)
                <a href="{{ route('scripts.show', $script) }}" wire:navigate wire:key="script-{{ $script->id }}" class="group block">
                    <flux:card class="relative overflow-hidden transition-all duration-200 group-hover:shadow-lg group-hover:-translate-y-0.5">
                        {{-- Status accent bar --}}
                        <div @class([
                            'absolute inset-x-0 top-0 h-1',
                            'bg-zinc-300 dark:bg-zinc-600' => $script->status->value === 'draft',
                            'bg-amber-400' => $script->status->value === 'generating',
                            'bg-green-500' => $script->status->value === 'complete',
                            'bg-red-500' => $script->status->value === 'error',
                        ])></div>

                        <div class="flex flex-col pt-2">
                            {{-- Card Header --}}
                            <div class="flex items-start justify-between gap-3">
                                <div class="flex items-center gap-3 min-w-0">
                                    <span @class([
                                        'flex size-8 shrink-0 items-center justify-center rounded-lg',
                                        'bg-zinc-100 dark:bg-zinc-800' => $script->status->value === 'draft',
                                        'bg-amber-50 dark:bg-amber-900/20' => $script->status->value === 'generating',
                                        'bg-green-50 dark:bg-green-900/20' => $script->status->value === 'complete',
                                        'bg-red-50 dark:bg-red-900/20' => $script->status->value === 'error',
                                    ])>
                                        <flux:icon.document-text @class([
                                            'size-4',
                                            'text-zinc-400 dark:text-zinc-500' => $script->status->value === 'draft',
                                            'text-amber-500' => $script->status->value === 'generating',
                                            'text-green-600 dark:text-green-400' => $script->status->value === 'complete',
                                            'text-red-500' => $script->status->value === 'error',
                                        ]) />
                                    </span>
                                    <flux:heading size="lg" class="line-clamp-1">{{ $script->name }}</flux:heading>
                                </div>
                                <flux:badge :color="match($script->status->value) { 'draft' => 'zinc', 'generating' => 'amber', 'complete' => 'green', 'error' => 'red' }" size="sm" class="shrink-0">
                                    {{ $script->status->label() }}
                                </flux:badge>
                            </div>

                            {{-- Metadata --}}
                            <div class="mt-4 space-y-2">
                                <div class="flex items-center gap-2">
                                    <flux:icon.building-office-2 variant="mini" class="size-4 shrink-0 text-zinc-400" />
                                    <flux:text class="text-sm">{{ $script->industry->name }}</flux:text>
                                    <span class="text-zinc-300 dark:text-zinc-600">&middot;</span>
                                    <flux:text class="text-sm">{{ $script->product?->name }}</flux:text>
                                </div>
                                <div class="flex items-center gap-2">
                                    <flux:icon.users variant="mini" class="size-4 shrink-0 text-zinc-400" />
                                    <flux:text class="line-clamp-1 text-sm">{{ $script->targetAudience?->name }}</flux:text>
                                </div>
                            </div>

                            {{-- Footer --}}
                            <div class="mt-4 flex items-center justify-between border-t border-zinc-100 pt-3 dark:border-zinc-700/50">
                                <flux:text class="text-xs">{{ $script->created_at->diffForHumans() }}</flux:text>
                                <flux:dropdown>
                                    <flux:button variant="ghost" size="xs" icon="ellipsis-vertical" class="relative z-10" @click.prevent @click.stop />
                                    <flux:menu>
                                        <flux:menu.item :href="route('scripts.show', $script)" wire:navigate icon="eye">{{ __('Anzeigen') }}</flux:menu.item>
                                        <flux:menu.item :href="route('scripts.edit', $script)" wire:navigate icon="pencil-square">{{ __('Bearbeiten') }}</flux:menu.item>
                                    </flux:menu>
                                </flux:dropdown>
                            </div>
                        </div>
                    </flux:card>
                </a>
            @endforeach
        </div>
    @endif
</div>
