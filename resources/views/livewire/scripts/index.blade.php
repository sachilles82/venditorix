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

    @if($this->scripts->isNotEmpty())
        <div class="mb-6 grid grid-cols-3 gap-4">
            {{-- Total Cost --}}
            <flux:card>
                <flux:text>{{ __('Gesamtkosten') }}</flux:text>
                <flux:heading size="xl" class="mt-2 tabular-nums">${{ number_format($this->totalCost, 2) }}</flux:heading>
            </flux:card>

            {{-- Cost per Model Chart --}}
            <flux:card class="col-span-2 !p-4">
                <flux:heading size="sm" class="mb-2">{{ __('Kosten pro Modell') }}</flux:heading>
                @if(count($this->costPerModel) > 0)
                    <flux:chart wire:model="costPerModel" class="aspect-[3/1]">
                        <flux:chart.svg>
                            <flux:chart.bar field="cost" class="text-emerald-500 dark:text-emerald-400" radius="0" width="85%" />
                            <flux:chart.axis axis="x" field="model" scale="categorical">
                                <flux:chart.axis.tick />
                                <flux:chart.axis.line />
                            </flux:chart.axis>
                            <flux:chart.axis axis="y" tick-prefix="$" :format="['maximumFractionDigits' => 4]">
                                <flux:chart.axis.grid />
                                <flux:chart.axis.tick />
                            </flux:chart.axis>
                        </flux:chart.svg>
                        <flux:chart.tooltip>
                            <flux:chart.tooltip.heading field="model" />
                            <flux:chart.tooltip.value field="cost" label="{{ __('Kosten') }}" prefix="$" :format="['maximumFractionDigits' => 4]" />
                        </flux:chart.tooltip>
                    </flux:chart>
                @else
                    <flux:text class="mt-2 text-zinc-400">{{ __('Noch keine Kostendaten.') }}</flux:text>
                @endif
            </flux:card>
        </div>
    @endif

    @if($this->scripts->isEmpty())
        {{-- Empty State --}}
        <div class="rounded-xl border-2 border-dashed border-zinc-200 bg-white dark:border-zinc-700 dark:bg-zinc-800/50">
            <div class="flex flex-col items-center justify-center px-6 py-16">
                <div class="flex size-14 items-center justify-center rounded-2xl bg-zinc-100 ring-1 ring-zinc-900/5 dark:bg-zinc-800 dark:ring-white/10">
                    <flux:icon.document-text class="size-7 text-zinc-400 dark:text-zinc-500" />
                </div>
                <flux:heading size="lg" class="mt-5">{{ __('Noch keine Scripts vorhanden') }}</flux:heading>
                <flux:text class="mt-2 max-w-sm text-center">{{ __('Erstellen Sie Ihr erstes Verkaufsscript. Die KI generiert personalisierte Gespraechsleitfaeden fuer Sie.') }}</flux:text>
                <flux:button variant="primary" :href="route('scripts.create')" wire:navigate class="mt-8" icon="plus">
                    {{ __('Erstes Script erstellen') }}
                </flux:button>
            </div>
        </div>
    @else
        {{-- Script Cards Grid --}}
        <ul role="list" class="grid gap-5 sm:grid-cols-2 lg:grid-cols-3">
            @foreach($this->scripts as $script)
                <li wire:key="script-{{ $script->id }}" class="group relative rounded-xl border border-zinc-200 bg-white shadow-sm transition-all duration-200 hover:shadow-md dark:border-zinc-700 dark:bg-zinc-800 dark:hover:shadow-zinc-950/20">
                    {{-- Card Header --}}
                    <div class="flex items-center gap-x-4 rounded-t-xl border-b border-zinc-900/5 bg-zinc-50 px-5 py-4 dark:border-white/5 dark:bg-zinc-800/80">
                        <div @class([
                            'flex size-10 shrink-0 items-center justify-center rounded-lg bg-white ring-1 ring-zinc-900/10 dark:bg-zinc-900 dark:ring-white/10',
                        ])>
                            <flux:icon.document-text @class([
                                'size-5',
                                'text-zinc-400 dark:text-zinc-500' => $script->status->value === 'draft',
                                'text-amber-500' => $script->status->value === 'generating',
                                'text-green-600 dark:text-green-400' => $script->status->value === 'complete',
                                'text-red-500' => $script->status->value === 'error',
                            ]) />
                        </div>
                        <div class="min-w-0 flex-1">
                            <a href="{{ route('scripts.show', $script) }}" wire:navigate class="truncate text-sm font-semibold text-zinc-900 dark:text-zinc-100">
                                <span class="absolute inset-0"></span>
                                {{ $script->name }}
                            </a>
                        </div>
                        <flux:dropdown>
                            <flux:button variant="ghost" size="xs" icon="ellipsis-vertical" class="relative z-10 shrink-0" />
                            <flux:menu>
                                <flux:menu.item :href="route('scripts.show', $script)" wire:navigate icon="eye">{{ __('Anzeigen') }}</flux:menu.item>
                                <flux:menu.item :href="route('scripts.edit', $script)" wire:navigate icon="pencil-square">{{ __('Bearbeiten') }}</flux:menu.item>
                            </flux:menu>
                        </flux:dropdown>
                    </div>

                    {{-- Card Body --}}
                    <dl class="-my-3 divide-y divide-zinc-100 px-5 py-4 text-sm dark:divide-zinc-700/50">
                        <div class="flex justify-between gap-x-4 py-3">
                            <dt class="text-zinc-500 dark:text-zinc-400">{{ __('Status') }}</dt>
                            <dd>
                                <flux:badge :color="match($script->status->value) { 'draft' => 'zinc', 'generating' => 'amber', 'complete' => 'green', 'error' => 'red' }" size="sm">
                                    {{ $script->status->label() }}
                                </flux:badge>
                            </dd>
                        </div>
                        <div class="flex justify-between gap-x-4 py-3">
                            <dt class="text-zinc-500 dark:text-zinc-400">{{ __('Branche') }}</dt>
                            <dd class="truncate text-right font-medium text-zinc-700 dark:text-zinc-300">{{ $script->industry->name }} &middot; {{ $script->product?->name }}</dd>
                        </div>
                        <div class="flex justify-between gap-x-4 py-3">
                            <dt class="text-zinc-500 dark:text-zinc-400">{{ __('Zielgruppe') }}</dt>
                            <dd class="truncate text-zinc-700 dark:text-zinc-300">{{ $script->targetAudience?->name }}</dd>
                        </div>
                        <div class="flex justify-between gap-x-4 py-3">
                            <dt class="text-zinc-500 dark:text-zinc-400">{{ __('Erstellt') }}</dt>
                            <dd class="text-zinc-700 dark:text-zinc-300">{{ $script->created_at->diffForHumans() }}</dd>
                        </div>
                        @if($script->ai_provider)
                            <div class="flex justify-between gap-x-4 py-3">
                                <dt class="text-zinc-500 dark:text-zinc-400">{{ __('KI') }}</dt>
                                <dd class="truncate text-right text-zinc-700 dark:text-zinc-300">
                                    <span class="font-medium">{{ config("ai.providers.{$script->ai_provider}.label", $script->ai_provider) }}</span>
                                    <span class="text-zinc-400 dark:text-zinc-500">&middot;</span>
                                    {{ config("ai.providers.{$script->ai_provider}.models.{$script->ai_model}.label", $script->ai_model) }}
                                    @php($totalCost = $script->stages->sum('total_cost'))
                                    @if($totalCost > 0)
                                        <span class="text-zinc-400 dark:text-zinc-500">&middot;</span>
                                        <span>{{ __('Kosten') }}: ${{ number_format($totalCost, 4, ',', '.') }}</span>
                                    @endif
                                </dd>
                            </div>
                        @endif
                    </dl>
                </li>
            @endforeach
        </ul>
    @endif
</div>
