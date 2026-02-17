<div>
    {{-- Page Header --}}
    <div class="flex items-center justify-between">
        <div>
            <flux:heading size="xl">{{ __('Meine Scripts') }}</flux:heading>
            <flux:text class="mt-1">{{ __('Ihre personalisierten Verkaufsscripte auf einen Blick.') }}</flux:text>
        </div>

        <flux:button variant="primary" :href="route('scripts.create')" wire:navigate icon="plus">
            {{ __('Neues Script') }}
        </flux:button>
    </div>

    <flux:separator class="my-6" />

    @if($this->scripts->isEmpty())
        {{-- Empty State --}}
        <div class="mt-6 flex flex-col items-center justify-center rounded-2xl border-2 border-dashed border-zinc-200 px-6 py-16 dark:border-zinc-700">
            <div class="flex size-16 items-center justify-center rounded-full bg-zinc-100 dark:bg-zinc-800">
                <flux:icon.document-text class="size-8 text-zinc-400 dark:text-zinc-500" />
            </div>
            <flux:heading size="lg" class="mt-5">{{ __('Noch keine Scripts vorhanden') }}</flux:heading>
            <flux:text class="mt-2 max-w-sm text-center">{{ __('Erstellen Sie Ihr erstes Verkaufsscript. Die KI generiert personalisierte Gespraechsleitfaeden fuer Sie.') }}</flux:text>
            <flux:button variant="primary" :href="route('scripts.create')" wire:navigate class="mt-8" icon="plus">
                {{ __('Erstes Script erstellen') }}
            </flux:button>
        </div>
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

                        <div class="pt-2">
                            <div class="flex items-start justify-between gap-3">
                                <flux:heading size="lg" class="line-clamp-1">{{ $script->name }}</flux:heading>
                                <flux:badge :color="match($script->status->value) { 'draft' => 'zinc', 'generating' => 'amber', 'complete' => 'green', 'error' => 'red' }" size="sm" class="shrink-0">
                                    {{ $script->status->label() }}
                                </flux:badge>
                            </div>

                            <div class="mt-3 flex items-center gap-2">
                                <flux:icon.building-office-2 variant="mini" class="size-4 text-zinc-400" />
                                <flux:text class="text-sm">{{ $script->industry }}</flux:text>
                                <span class="text-zinc-300 dark:text-zinc-600">&middot;</span>
                                <flux:text class="text-sm">{{ $script->product }}</flux:text>
                            </div>

                            <div class="mt-3 flex items-center gap-2">
                                <flux:icon.users variant="mini" class="size-4 text-zinc-400" />
                                <flux:text class="text-sm">{{ $script->target_audience }}</flux:text>
                            </div>

                            <flux:separator class="my-3" />

                            <div class="flex items-center justify-between">
                                <flux:text class="text-xs">{{ $script->created_at->diffForHumans() }}</flux:text>
                                <flux:icon.arrow-right class="size-4 text-zinc-400 transition-transform group-hover:translate-x-1" />
                            </div>
                        </div>
                    </flux:card>
                </a>
            @endforeach
        </div>
    @endif
</div>
