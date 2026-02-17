<div>
    <div class="flex items-center justify-between">
        <div>
            <flux:heading size="xl">{{ __('Meine Scripts') }}</flux:heading>
            <flux:text class="mt-1">{{ __('Ihre personalisierten Verkaufsscripte') }}</flux:text>
        </div>

        <flux:button variant="primary" :href="route('scripts.create')" wire:navigate icon="plus">
            {{ __('Neues Script') }}
        </flux:button>
    </div>

    @if($this->scripts->isEmpty())
        <div class="mt-12 flex flex-col items-center justify-center rounded-xl border border-dashed border-zinc-300 p-12 dark:border-zinc-600">
            <flux:icon.document-text class="size-12 text-zinc-400" />
            <flux:heading size="lg" class="mt-4">{{ __('Noch keine Scripts') }}</flux:heading>
            <flux:text class="mt-2">{{ __('Erstellen Sie Ihr erstes Verkaufsscript mit dem Wizard.') }}</flux:text>
            <flux:button variant="primary" :href="route('scripts.create')" wire:navigate class="mt-6" icon="plus">
                {{ __('Erstes Script erstellen') }}
            </flux:button>
        </div>
    @else
        <div class="mt-6 grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
            @foreach($this->scripts as $script)
                <a href="{{ route('scripts.show', $script) }}" wire:navigate wire:key="script-{{ $script->id }}" class="block">
                    <flux:card class="cursor-pointer transition hover:shadow-md">
                        <div class="flex items-start justify-between">
                            <flux:heading size="lg">{{ $script->name }}</flux:heading>
                            <flux:badge :color="match($script->status->value) { 'draft' => 'zinc', 'generating' => 'amber', 'complete' => 'green', 'error' => 'red' }" size="sm">
                                {{ $script->status->label() }}
                            </flux:badge>
                        </div>
                        <flux:text class="mt-2">{{ $script->industry }} &middot; {{ $script->product }}</flux:text>
                        <flux:text class="mt-1 text-xs">{{ $script->created_at->diffForHumans() }}</flux:text>
                    </flux:card>
                </a>
            @endforeach
        </div>
    @endif
</div>
