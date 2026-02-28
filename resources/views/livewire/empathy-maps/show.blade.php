<div>
    {{-- Action bar --}}
    <div class="mb-6 flex items-center justify-between">
        <flux:button variant="ghost" :href="route('empathy-maps.index')" wire:navigate icon="arrow-left">
            {{ __('Zurück') }}
        </flux:button>
        <div class="flex gap-2">
            <flux:button :href="route('empathy-maps.edit', $empathyMap)" wire:navigate icon="pencil-square">
                {{ __('Bearbeiten') }}
            </flux:button>
            <flux:button
                x-data="{ copied: false }"
                x-on:click="
                    const text = JSON.stringify(@js($empathyMap->toExportArray()), null, 2);
                    const ta = document.createElement('textarea');
                    ta.value = text;
                    ta.style.position = 'fixed';
                    ta.style.left = '-9999px';
                    document.body.appendChild(ta);
                    ta.select();
                    document.execCommand('copy');
                    document.body.removeChild(ta);
                    copied = true;
                    setTimeout(() => copied = false, 2000);
                "
                icon="clipboard-document"
            >
                <span x-text="copied ? '{{ __('Kopiert!') }}' : '{{ __('JSON kopieren') }}'"></span>
            </flux:button>
            <flux:button wire:click="exportJson" icon="arrow-down-tray">
                {{ __('JSON Export') }}
            </flux:button>
        </div>
    </div>

    {{-- Profi-Header --}}
    <div class="mb-8 rounded-2xl border border-zinc-200 bg-white p-6 dark:border-zinc-700 dark:bg-zinc-800">
        <div class="grid gap-4 sm:grid-cols-3">
            <div>
                <flux:text class="text-xs uppercase tracking-wider text-zinc-400">{{ __('Persona') }}</flux:text>
                <flux:heading size="lg" class="mt-1">{{ $empathyMap->persona_name }}</flux:heading>
                <flux:text class="text-sm">{{ $empathyMap->name }}</flux:text>
            </div>
            <div>
                <flux:text class="text-xs uppercase tracking-wider text-zinc-400">{{ __('Kontext') }}</flux:text>
                <p class="mt-1 text-sm font-medium text-zinc-900 dark:text-zinc-100">{{ $empathyMap->product ?? '–' }} &middot; {{ $empathyMap->market ?? '–' }}</p>
                <p class="text-sm text-zinc-500">{{ __('Kaufphase') }}: {{ $empathyMap->buying_stage?->label() }}</p>
            </div>
            <div>
                <flux:text class="text-xs uppercase tracking-wider text-zinc-400">{{ __('Meta') }}</flux:text>
                @if($empathyMap->data_sources)
                    <p class="mt-1 text-sm text-zinc-600 dark:text-zinc-400">{{ __('Quellen') }}: {{ $empathyMap->data_sources }}</p>
                @endif
                <p class="text-sm text-zinc-500">{{ __('Stand') }}: {{ $empathyMap->updated_at->format('d.m.Y') }}</p>
            </div>
        </div>
    </div>

    {{-- Stat Cards --}}
    <div class="mb-8 grid grid-cols-2 gap-4 sm:grid-cols-4">
        @foreach([
            ['Vertrauen', $empathyMap->trust],
            ['Preisfokus', $empathyMap->price_focus],
            ['Risikoscheu', $empathyMap->risk_aversion],
            ['Beratungsbedarf', $empathyMap->advice_need],
        ] as [$label, $value])
            <div class="rounded-xl border border-zinc-200 p-4 dark:border-zinc-700">
                <flux:text class="text-xs text-zinc-400">{{ __($label) }}</flux:text>
                <p class="mt-1 text-xl font-bold text-zinc-900 dark:text-zinc-100">{{ \App\Models\EmpathyMap::scoreLabel($value) }}</p>
                <div class="mt-2 h-1.5 w-full rounded-full bg-zinc-200 dark:bg-zinc-700">
                    <div class="h-1.5 rounded-full bg-zinc-900 dark:bg-zinc-100" style="width: {{ $value * 20 }}%"></div>
                </div>
            </div>
        @endforeach
    </div>

    {{-- Classic Empathy Map Cross-Layout --}}
    <div class="mb-8">
        <flux:heading size="lg" class="mb-4">{{ __('Empathy Map') }}</flux:heading>

        <div class="relative mx-auto max-w-4xl">
            {{-- The cross layout container --}}
            <div class="relative overflow-hidden rounded-2xl border border-zinc-200 bg-white dark:border-zinc-700 dark:bg-zinc-800" style="aspect-ratio: 4/3;">

                {{-- Diagonal lines via SVG --}}
                <svg class="absolute inset-0 h-full w-full" preserveAspectRatio="none">
                    <line x1="0" y1="0" x2="100%" y2="100%" stroke="currentColor" class="text-zinc-200 dark:text-zinc-700" stroke-width="1" />
                    <line x1="100%" y1="0" x2="0" y2="100%" stroke="currentColor" class="text-zinc-200 dark:text-zinc-700" stroke-width="1" />
                </svg>

                {{-- Center persona avatar --}}
                <div class="absolute left-1/2 top-1/2 z-10 -translate-x-1/2 -translate-y-1/2">
                    <div class="flex size-20 items-center justify-center rounded-full border-2 border-zinc-300 bg-zinc-100 shadow-lg dark:border-zinc-600 dark:bg-zinc-700">
                        <span class="text-2xl font-bold text-zinc-600 dark:text-zinc-300">
                            {{ strtoupper(mb_substr($empathyMap->persona_name, 0, 2)) }}
                        </span>
                    </div>
                </div>

                {{-- Top: Denkt & Fühlt --}}
                <div class="absolute left-1/2 top-0 z-20 w-3/5 -translate-x-1/2 px-4 pb-20 pt-4 text-center">
                    <span class="inline-block rounded-full bg-red-500/15 px-3 py-1 text-xs font-semibold text-red-700 dark:text-red-400">
                        {{ __('Denkt & Fühlt') }}
                    </span>
                    <div class="mt-3 space-y-1.5">
                        @foreach($empathyMap->thinks_feels ?? [] as $item)
                            <p @class([
                                'text-xs leading-relaxed',
                                \App\Enums\EvidenceLevel::tryFrom($item['evidence'] ?? 'annahme')?->color() === 'green' ? 'text-green-700 dark:text-green-400' : '',
                                \App\Enums\EvidenceLevel::tryFrom($item['evidence'] ?? 'annahme')?->color() === 'yellow' ? 'text-yellow-700 dark:text-yellow-400' : '',
                                \App\Enums\EvidenceLevel::tryFrom($item['evidence'] ?? 'annahme')?->color() === 'orange' ? 'text-orange-700 dark:text-orange-400' : '',
                            ])>{{ $item['text'] }}</p>
                        @endforeach
                    </div>
                </div>

                {{-- Left: Hört --}}
                <div class="absolute left-0 top-1/2 z-20 w-2/5 -translate-y-1/2 py-4 pl-4 pr-20 text-left">
                    <span class="inline-block rounded-full bg-green-500/15 px-3 py-1 text-xs font-semibold text-green-700 dark:text-green-400">
                        {{ __('Hört') }}
                    </span>
                    <div class="mt-3 space-y-1.5">
                        @foreach($empathyMap->hears ?? [] as $item)
                            <p @class([
                                'text-xs leading-relaxed',
                                \App\Enums\EvidenceLevel::tryFrom($item['evidence'] ?? 'annahme')?->color() === 'green' ? 'text-green-700 dark:text-green-400' : '',
                                \App\Enums\EvidenceLevel::tryFrom($item['evidence'] ?? 'annahme')?->color() === 'yellow' ? 'text-yellow-700 dark:text-yellow-400' : '',
                                \App\Enums\EvidenceLevel::tryFrom($item['evidence'] ?? 'annahme')?->color() === 'orange' ? 'text-orange-700 dark:text-orange-400' : '',
                            ])>{{ $item['text'] }}</p>
                        @endforeach
                    </div>
                </div>

                {{-- Right: Sieht --}}
                <div class="absolute right-0 top-1/2 z-20 w-2/5 -translate-y-1/2 py-4 pl-20 pr-4 text-right">
                    <span class="inline-block rounded-full bg-blue-500/15 px-3 py-1 text-xs font-semibold text-blue-700 dark:text-blue-400">
                        {{ __('Sieht') }}
                    </span>
                    <div class="mt-3 space-y-1.5">
                        @foreach($empathyMap->sees ?? [] as $item)
                            <p @class([
                                'text-xs leading-relaxed',
                                \App\Enums\EvidenceLevel::tryFrom($item['evidence'] ?? 'annahme')?->color() === 'green' ? 'text-green-700 dark:text-green-400' : '',
                                \App\Enums\EvidenceLevel::tryFrom($item['evidence'] ?? 'annahme')?->color() === 'yellow' ? 'text-yellow-700 dark:text-yellow-400' : '',
                                \App\Enums\EvidenceLevel::tryFrom($item['evidence'] ?? 'annahme')?->color() === 'orange' ? 'text-orange-700 dark:text-orange-400' : '',
                            ])>{{ $item['text'] }}</p>
                        @endforeach
                    </div>
                </div>

                {{-- Bottom: Sagt & Tut --}}
                <div class="absolute bottom-0 left-1/2 z-20 w-3/5 -translate-x-1/2 px-4 pb-4 pt-20 text-center">
                    <span class="inline-block rounded-full bg-blue-500/15 px-3 py-1 text-xs font-semibold text-blue-700 dark:text-blue-400">
                        {{ __('Sagt & Tut') }}
                    </span>
                    <div class="mt-3 space-y-1.5">
                        @foreach($empathyMap->says_does ?? [] as $item)
                            <p @class([
                                'text-xs leading-relaxed',
                                \App\Enums\EvidenceLevel::tryFrom($item['evidence'] ?? 'annahme')?->color() === 'green' ? 'text-green-700 dark:text-green-400' : '',
                                \App\Enums\EvidenceLevel::tryFrom($item['evidence'] ?? 'annahme')?->color() === 'yellow' ? 'text-yellow-700 dark:text-yellow-400' : '',
                                \App\Enums\EvidenceLevel::tryFrom($item['evidence'] ?? 'annahme')?->color() === 'orange' ? 'text-orange-700 dark:text-orange-400' : '',
                            ])>{{ $item['text'] }}</p>
                        @endforeach
                    </div>
                </div>
            </div>
        </div>

        {{-- Evidence legend --}}
        <div class="mt-3 flex items-center justify-center gap-4 text-xs text-zinc-500">
            <span class="flex items-center gap-1"><span class="size-2 rounded-full bg-green-500"></span> {{ __('Beobachtet') }}</span>
            <span class="flex items-center gap-1"><span class="size-2 rounded-full bg-yellow-500"></span> {{ __('Wahrscheinlich') }}</span>
            <span class="flex items-center gap-1"><span class="size-2 rounded-full bg-orange-500"></span> {{ __('Annahme') }}</span>
        </div>
    </div>

    {{-- Pain & Gain --}}
    <div class="mb-8 grid gap-4 sm:grid-cols-2">
        {{-- Pain --}}
        <div class="rounded-xl border border-red-200 bg-red-50/50 p-5 dark:border-red-900/30 dark:bg-red-950/20">
            <span class="inline-block rounded-full bg-red-500/15 px-3 py-1 text-sm font-semibold text-red-700 dark:text-red-400">
                {{ __('Pain (Schmerzpunkte)') }}
            </span>
            <div class="mt-4 space-y-2">
                @foreach($empathyMap->pains ?? [] as $index => $item)
                    <div class="flex items-start gap-2">
                        @if($index < 3)
                            <flux:badge size="xs" color="red">Top {{ $index + 1 }}</flux:badge>
                        @endif
                        <span @class([
                            'text-sm',
                            'font-medium' => $index < 3,
                        ])>{{ $item['text'] }}</span>
                    </div>
                @endforeach
            </div>
        </div>

        {{-- Gain --}}
        <div class="rounded-xl border border-green-200 bg-green-50/50 p-5 dark:border-green-900/30 dark:bg-green-950/20">
            <span class="inline-block rounded-full bg-green-500/15 px-3 py-1 text-sm font-semibold text-green-700 dark:text-green-400">
                {{ __('Gain (Nutzen)') }}
            </span>
            <div class="mt-4 space-y-2">
                @foreach($empathyMap->gains ?? [] as $index => $item)
                    <div class="flex items-start gap-2">
                        @if($index < 3)
                            <flux:badge size="xs" color="green">Top {{ $index + 1 }}</flux:badge>
                        @endif
                        <span @class([
                            'text-sm',
                            'font-medium' => $index < 3,
                        ])>{{ $item['text'] }}</span>
                    </div>
                @endforeach
            </div>
        </div>
    </div>

    {{-- Barriers & Decision Criteria --}}
    @if(count($empathyMap->barriers ?? []) > 0 || count($empathyMap->decision_criteria ?? []) > 0)
        <div class="mb-8 grid gap-4 sm:grid-cols-2">
            @if(count($empathyMap->barriers ?? []) > 0)
                <div class="rounded-xl border border-zinc-200 p-5 dark:border-zinc-700">
                    <flux:heading size="base" class="mb-3">{{ __('Kaufbarrieren') }}</flux:heading>
                    <div class="space-y-2">
                        @foreach($empathyMap->barriers as $item)
                            <div class="flex items-center gap-2">
                                <span @class([
                                    'inline-flex rounded-full border px-2 py-0.5 text-xs',
                                    \App\Enums\EvidenceLevel::tryFrom($item['evidence'] ?? 'annahme')?->tailwindClasses(),
                                ])>{{ \App\Enums\EvidenceLevel::tryFrom($item['evidence'] ?? 'annahme')?->label() }}</span>
                                <span class="text-sm">{{ $item['text'] }}</span>
                            </div>
                        @endforeach
                    </div>
                </div>
            @endif

            @if(count($empathyMap->decision_criteria ?? []) > 0)
                <div class="rounded-xl border border-zinc-200 p-5 dark:border-zinc-700">
                    <flux:heading size="base" class="mb-3">{{ __('Entscheidungskriterien') }}</flux:heading>
                    <div class="space-y-3">
                        @foreach($empathyMap->decision_criteria as $criterion)
                            <div>
                                <div class="mb-1 flex items-center justify-between text-sm">
                                    <span>{{ $criterion['text'] }}</span>
                                    <span class="text-zinc-400">{{ $criterion['weight'] ?? 3 }}/5</span>
                                </div>
                                <div class="h-2 w-full rounded-full bg-zinc-200 dark:bg-zinc-700">
                                    <div class="h-2 rounded-full bg-zinc-900 dark:bg-zinc-100" style="width: {{ ($criterion['weight'] ?? 3) * 20 }}%"></div>
                                </div>
                            </div>
                        @endforeach
                    </div>
                </div>
            @endif
        </div>
    @endif

    {{-- Analysis Tabs --}}
    <div class="mb-8">
        <flux:tabs wire:model="tab">
            <flux:tab name="deterministic">{{ __('Deterministische Analyse') }}</flux:tab>
            <flux:tab name="ai">{{ __('KI-Analyse') }}</flux:tab>
        </flux:tabs>

        {{-- Tab: Deterministic Analysis --}}
        <div x-show="$wire.tab === 'deterministic'" class="mt-6 space-y-6">
            @if($this->summary)
                {{-- Profile text --}}
                <div class="rounded-xl border border-zinc-200 p-5 dark:border-zinc-700">
                    <flux:heading size="base" class="mb-2">{{ __('Kundenprofil') }}</flux:heading>
                    <p class="text-sm leading-relaxed text-zinc-700 dark:text-zinc-300">{{ $this->summary['profile'] ?? '' }}</p>
                </div>

                {{-- Key Insights --}}
                @if(! empty($this->summary['insights']))
                    <div class="rounded-xl border border-zinc-200 p-5 dark:border-zinc-700">
                        <flux:heading size="base" class="mb-3">{{ __('Schlüssel-Erkenntnisse') }}</flux:heading>
                        <div class="space-y-2">
                            @foreach($this->summary['insights'] as $insight)
                                <div class="flex items-start gap-2 text-sm">
                                    <flux:icon.light-bulb class="mt-0.5 size-4 shrink-0 text-amber-500" />
                                    <span>{{ $insight }}</span>
                                </div>
                            @endforeach
                        </div>
                    </div>
                @endif

                {{-- Approach recommendations --}}
                @if(! empty($this->summary['approach']))
                    <div class="rounded-xl border border-green-200 bg-green-50/30 p-5 dark:border-green-900/30 dark:bg-green-950/10">
                        <flux:heading size="base" class="mb-3">{{ __('Empfohlene Ansprache') }}</flux:heading>
                        <ul class="space-y-2">
                            @foreach($this->summary['approach'] as $item)
                                <li class="flex items-start gap-2 text-sm">
                                    <flux:icon.check-circle class="mt-0.5 size-4 shrink-0 text-green-600 dark:text-green-400" />
                                    <span>{{ $item }}</span>
                                </li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                {{-- Donts --}}
                @if(! empty($this->summary['donts']))
                    <div class="rounded-xl border border-red-200 bg-red-50/30 p-5 dark:border-red-900/30 dark:bg-red-950/10">
                        <flux:heading size="base" class="mb-3">{{ __('Vermeiden') }}</flux:heading>
                        <ul class="space-y-2">
                            @foreach($this->summary['donts'] as $item)
                                <li class="flex items-start gap-2 text-sm">
                                    <flux:icon.x-circle class="mt-0.5 size-4 shrink-0 text-red-600 dark:text-red-400" />
                                    <span>{{ $item }}</span>
                                </li>
                            @endforeach
                        </ul>
                    </div>
                @endif
            @else
                <div class="rounded-xl border-2 border-dashed border-zinc-300 p-6 text-center dark:border-zinc-600">
                    <p class="text-sm text-zinc-500 dark:text-zinc-400">
                        {{ __('Keine deterministische Analyse vorhanden. Erstellen Sie die Empathy Map neu, um eine Analyse zu generieren.') }}
                    </p>
                </div>
            @endif
        </div>

        {{-- Tab: AI Analysis --}}
        <div x-show="$wire.tab === 'ai'" class="mt-6">
            @if($empathyMap->ai_analysis)
                {{-- Metadata line --}}
                @if($empathyMap->ai_analysis_meta)
                    <p class="mb-4 text-xs text-zinc-400">
                        {{ $empathyMap->ai_analysis_meta['provider'] ?? '' }}/{{ $empathyMap->ai_analysis_meta['model'] ?? '' }}
                        &middot;
                        {{ number_format($empathyMap->ai_analysis_meta['prompt_tokens'] ?? 0, 0, ',', '.') }} + {{ number_format($empathyMap->ai_analysis_meta['completion_tokens'] ?? 0, 0, ',', '.') }} Tokens
                        &middot;
                        {{ number_format($empathyMap->ai_analysis_meta['cost'] ?? 0, 4, ',', '.') }} &euro;
                        &middot;
                        {{ isset($empathyMap->ai_analysis_meta['generated_at']) ? \Carbon\Carbon::parse($empathyMap->ai_analysis_meta['generated_at'])->format('d.m.Y H:i') : '' }}
                    </p>
                @endif

                <div class="mb-4 grid grid-cols-1 gap-4 md:grid-cols-3">
                    {{-- Marketing --}}
                    <div class="rounded-lg border border-blue-200 bg-blue-50 p-4 dark:border-blue-800 dark:bg-blue-900/20">
                        <h4 class="mb-3 font-semibold text-blue-700 dark:text-blue-300">{{ __('Marketing') }}</h4>
                        <ul class="space-y-2">
                            @foreach($empathyMap->ai_analysis['marketing'] ?? [] as $item)
                                <li class="text-sm text-zinc-700 dark:text-zinc-300">{{ $item }}</li>
                            @endforeach
                        </ul>
                    </div>

                    {{-- Vertrieb --}}
                    <div class="rounded-lg border border-green-200 bg-green-50 p-4 dark:border-green-800 dark:bg-green-900/20">
                        <h4 class="mb-3 font-semibold text-green-700 dark:text-green-300">{{ __('Vertrieb') }}</h4>
                        <ul class="space-y-2">
                            @foreach($empathyMap->ai_analysis['vertrieb'] ?? [] as $item)
                                <li class="text-sm text-zinc-700 dark:text-zinc-300">{{ $item }}</li>
                            @endforeach
                        </ul>
                    </div>

                    {{-- Produkt --}}
                    <div class="rounded-lg border border-purple-200 bg-purple-50 p-4 dark:border-purple-800 dark:bg-purple-900/20">
                        <h4 class="mb-3 font-semibold text-purple-700 dark:text-purple-300">{{ __('Produkt') }}</h4>
                        <ul class="space-y-2">
                            @foreach($empathyMap->ai_analysis['produkt'] ?? [] as $item)
                                <li class="text-sm text-zinc-700 dark:text-zinc-300">{{ $item }}</li>
                            @endforeach
                        </ul>
                    </div>
                </div>

                <flux:button
                    wire:click="generateAiAnalysis"
                    wire:loading.attr="disabled"
                    wire:target="generateAiAnalysis"
                    variant="ghost"
                    size="sm"
                >
                    <span wire:loading.remove wire:target="generateAiAnalysis">{{ __('Erneut generieren') }}</span>
                    <span wire:loading wire:target="generateAiAnalysis">{{ __('Generiere...') }}</span>
                </flux:button>
            @else
                <div class="rounded-xl border-2 border-dashed border-zinc-300 p-6 text-center dark:border-zinc-600">
                    <flux:icon.sparkles class="mx-auto mb-3 size-8 text-zinc-400" />
                    <p class="mb-4 text-sm text-zinc-500 dark:text-zinc-400">
                        {{ __('Lassen Sie die Empathy Map von der KI analysieren, um operative Handlungsempfehlungen fuer Marketing, Vertrieb und Produkt zu erhalten.') }}
                    </p>
                    <flux:button
                        wire:click="generateAiAnalysis"
                        wire:loading.attr="disabled"
                        wire:target="generateAiAnalysis"
                        variant="primary"
                    >
                        <span wire:loading.remove wire:target="generateAiAnalysis">{{ __('AI-Analyse generieren') }}</span>
                        <span wire:loading wire:target="generateAiAnalysis">{{ __('Generiere...') }}</span>
                    </flux:button>
                </div>
            @endif
        </div>
    </div>

    {{-- Custom Notes --}}
    @if($empathyMap->custom_notes)
        <div class="rounded-xl border border-zinc-200 p-5 dark:border-zinc-700">
            <flux:heading size="base" class="mb-2">{{ __('Notizen') }}</flux:heading>
            <p class="text-sm leading-relaxed text-zinc-600 dark:text-zinc-400">{{ $empathyMap->custom_notes }}</p>
        </div>
    @endif
</div>
