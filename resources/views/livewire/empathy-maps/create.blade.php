<div class="mx-auto max-w-3xl">
    {{-- Page title --}}
    <flux:heading size="xl" class="mb-8">{{ __('Neue Empathy Map') }}</flux:heading>

    {{-- Progress bar --}}
    <nav class="mb-8">
        <ol class="flex items-center gap-2">
            @foreach([
                1 => 'Profil',
                2 => 'Regler',
                3 => 'Sieht & Hört',
                4 => 'Sagt & Denkt',
                5 => 'Pain & Gain',
                6 => 'Barrieren',
                7 => 'Review',
            ] as $num => $label)
                <li class="flex items-center gap-2">
                    <button
                        wire:click="goToStep({{ $num }})"
                        @class([
                            'flex size-8 items-center justify-center rounded-full text-sm font-medium transition-colors',
                            'bg-green-600 text-white' => $num < $step,
                            'bg-zinc-900 text-white dark:bg-zinc-100 dark:text-zinc-900' => $num === $step,
                            'bg-zinc-200 text-zinc-500 dark:bg-zinc-700 dark:text-zinc-400' => $num > $step,
                        ])
                    >{{ $num }}</button>
                    <span @class([
                        'hidden text-xs sm:inline',
                        'font-medium text-zinc-900 dark:text-zinc-100' => $num === $step,
                        'text-zinc-500 dark:text-zinc-400' => $num !== $step,
                    ])>{{ $label }}</span>
                    @if($num < 7)
                        <div class="h-px w-4 bg-zinc-300 dark:bg-zinc-600"></div>
                    @endif
                </li>
            @endforeach
        </ol>
    </nav>

    {{-- Step 1: Grundprofil --}}
    @if($step === 1)
        <div class="space-y-6">
            <flux:heading size="lg">{{ __('1. Grundprofil') }}</flux:heading>
            <flux:text>{{ __('Definieren Sie die Persona, das Produkt und den Kontext.') }}</flux:text>

            {{-- Template selector --}}
            <flux:select wire:model.live="templateId" :label="__('Von Template laden')" :placeholder="__('Leer starten...')" variant="listbox">
                <flux:select.option :value="null">{{ __('Leer starten') }}</flux:select.option>
                @foreach($this->availableTemplates as $t)
                    <flux:select.option :value="$t->id">{{ $t->persona_name }} ({{ $t->market }})</flux:select.option>
                @endforeach
            </flux:select>

            <flux:input wire:model="name" :label="__('Map-Name')" :placeholder="__('z.B. Skeptischer Autokäufer Q1 2026')" required />
            <flux:input wire:model="persona_name" :label="__('Persona-Name')" :placeholder="__('z.B. Martin, skeptischer Käufer')" required />

            <div class="grid gap-4 sm:grid-cols-2">
                <flux:input wire:model="age_range" :label="__('Alter / Phase')" :placeholder="__('z.B. 35–50, Familienphase')" />
                <flux:input wire:model="product" :label="__('Produkt / Angebot')" :placeholder="__('z.B. Neuwagen, SaaS')" />
            </div>

            <div class="grid gap-4 sm:grid-cols-2">
                <flux:input wire:model="market" :label="__('Markt / Branche')" :placeholder="__('z.B. Automobil, B2B Software')" />
                <flux:select wire:model="buying_stage" :label="__('Kaufphase')" variant="listbox">
                    @foreach(\App\Enums\BuyingStage::cases() as $stage)
                        <flux:select.option :value="$stage->value">{{ $stage->label() }}</flux:select.option>
                    @endforeach
                </flux:select>
            </div>

            <flux:textarea wire:model="data_sources" :label="__('Datenquellen')" :placeholder="__('z.B. Kundeninterviews, Verkaufsgespräche, Bewertungen')" rows="2" />
        </div>
    @endif

    {{-- Step 2: Verhaltensregler --}}
    @if($step === 2)
        <div class="space-y-6">
            <flux:heading size="lg">{{ __('2. Verhaltensregler') }}</flux:heading>
            <flux:text>{{ __('Skalieren Sie die psychographischen Merkmale des Kundentyps.') }}</flux:text>

            @foreach([
                ['trust', 'Vertrauen', 'Wie viel Grundvertrauen bringt der Kunde mit?'],
                ['price_focus', 'Preisfokus', 'Wie stark orientiert sich der Kunde am Preis?'],
                ['risk_aversion', 'Risikoscheu', 'Wie stark will der Kunde Risiken vermeiden?'],
                ['advice_need', 'Beratungsbedarf', 'Wie viel Beratung braucht der Kunde?'],
            ] as [$field, $label, $hint])
                <div class="rounded-xl border border-zinc-200 p-4 dark:border-zinc-700">
                    <div class="mb-2 flex items-center justify-between">
                        <div>
                            <flux:label>{{ __($label) }}</flux:label>
                            <flux:text class="text-xs">{{ __($hint) }}</flux:text>
                        </div>
                        <flux:badge size="sm" color="zinc">{{ $this->$field }} / 5</flux:badge>
                    </div>
                    <input type="range" min="1" max="5" wire:model.live="{{ $field }}"
                        class="w-full accent-zinc-900 dark:accent-zinc-100" />
                    <div class="mt-1 flex justify-between text-xs text-zinc-400">
                        <span>{{ __('sehr niedrig') }}</span>
                        <span>{{ __('sehr hoch') }}</span>
                    </div>
                </div>
            @endforeach
        </div>
    @endif

    {{-- Step 3: Sieht & Hört --}}
    @if($step === 3)
        <div class="space-y-8">
            <flux:heading size="lg">{{ __('3. Was sieht und hört der Kunde?') }}</flux:heading>
            <flux:text>{{ __('Beginnen Sie mit äußeren, beobachtbaren Einflüssen.') }}</flux:text>

            @include('livewire.empathy-maps.partials.chip-section', [
                'field' => 'sees',
                'title' => 'Was sieht der Kunde?',
                'hint' => 'Umfeld, Markt, Konkurrenz, sichtbare Reize',
                'options' => [
                    'viele ähnliche Angebote',
                    'aggressive Werbeversprechen',
                    'starken Wettbewerbsvergleich',
                    'steigende Preise',
                    'komplizierte Produktwelten',
                    'Bewertungen und Sterne',
                    'Freunde mit Alternativen',
                    'Rabattaktionen und Bundles',
                ],
                'customProp' => 'customSees',
                'customPlaceholder' => 'Eigene Beobachtung hinzufügen',
            ])

            @include('livewire.empathy-maps.partials.chip-section', [
                'field' => 'hears',
                'title' => 'Was hört der Kunde?',
                'hint' => 'Meinungen, Empfehlungen, Medien, Familie',
                'options' => [
                    'Freunde warnen vor Fehlkäufen',
                    'Online-Bewertungen beeinflussen stark',
                    'Verkäufer übertreiben oft',
                    'man sollte hart verhandeln',
                    'Qualität zahlt sich aus',
                    'das günstigste Angebot reicht',
                    'Expertenmeinungen sind wichtig',
                    'Service nach dem Kauf zählt',
                ],
                'customProp' => 'customHears',
                'customPlaceholder' => 'Eigenen Einfluss hinzufügen',
            ])
        </div>
    @endif

    {{-- Step 4: Sagt & Denkt --}}
    @if($step === 4)
        <div class="space-y-8">
            <flux:heading size="lg">{{ __('4. Was sagt/tut und denkt/fühlt der Kunde?') }}</flux:heading>
            <flux:text>{{ __('Jetzt von außen nach innen: erst Verhalten, dann innere Motive.') }}</flux:text>

            @include('livewire.empathy-maps.partials.chip-section', [
                'field' => 'says_does',
                'title' => 'Was sagt und tut der Kunde?',
                'hint' => 'Außenverhalten, Einwände, Vergleichsverhalten',
                'options' => [
                    'vergleicht lange',
                    'stellt viele Detailfragen',
                    'will Bedenkzeit',
                    'fragt nach Referenzen',
                    'verhandelt stark über Preis',
                    'vermeidet zu schnelle Zusagen',
                    'liest Bewertungen vor dem Kauf',
                    'sucht eine zweite Meinung',
                ],
                'customProp' => 'customSaysDoes',
                'customPlaceholder' => 'Eigene Verhaltensbeobachtung hinzufügen',
            ])

            @include('livewire.empathy-maps.partials.chip-section', [
                'field' => 'thinks_feels',
                'title' => 'Was denkt und fühlt der Kunde?',
                'hint' => 'Innere Motive, Unsicherheiten, Wünsche',
                'options' => [
                    'ich will keinen Fehler machen',
                    'ich möchte fair behandelt werden',
                    'ich brauche Sicherheit',
                    'ich will nicht über den Tisch gezogen werden',
                    'ich möchte die beste Entscheidung',
                    'ich will Aufwand vermeiden',
                    'ich will später nichts bereuen',
                    'ich möchte kompetent wirken',
                ],
                'customProp' => 'customThinksFeels',
                'customPlaceholder' => 'Eigenen inneren Trigger hinzufügen',
            ])
        </div>
    @endif

    {{-- Step 5: Pain & Gain --}}
    @if($step === 5)
        <div class="space-y-8">
            <flux:heading size="lg">{{ __('5. Pain & Gain') }}</flux:heading>
            <flux:text>{{ __('Schmerzpunkte und gewünschter Nutzen. Die Reihenfolge bestimmt die Priorität — die obersten 3 werden als Top-3 markiert.') }}</flux:text>

            @include('livewire.empathy-maps.partials.chip-section', [
                'field' => 'pains',
                'title' => 'Pain (Schmerzpunkte)',
                'hint' => 'Ängste, Frust, Risiken, Hindernisse',
                'options' => [
                    'Angst vor Fehlentscheidung',
                    'Misstrauen gegenüber Verkäufern',
                    'zu wenig Transparenz',
                    'zu hohe Gesamtkosten',
                    'Zeitverlust durch Vergleich',
                    'komplizierter Entscheidungsprozess',
                    'schlechte Erfahrungen aus der Vergangenheit',
                    'unsichere Folgekosten',
                ],
                'customProp' => 'customPains',
                'customPlaceholder' => 'Eigenen Schmerzpunkt hinzufügen',
                'sortable' => true,
            ])

            @include('livewire.empathy-maps.partials.chip-section', [
                'field' => 'gains',
                'title' => 'Gain (gewünschter Nutzen)',
                'hint' => 'Erfolg, Sicherheit, positives Zielbild',
                'options' => [
                    'klare und faire Entscheidung',
                    'Sicherheit und Transparenz',
                    'gutes Preis-Leistungs-Verhältnis',
                    'spürbare Entlastung',
                    'verlässlicher Partner',
                    'schnelle Orientierung',
                    'gutes Gefühl nach dem Kauf',
                    'langfristiger Nutzen',
                ],
                'customProp' => 'customGains',
                'customPlaceholder' => 'Eigenen Nutzen hinzufügen',
                'sortable' => true,
            ])
        </div>
    @endif

    {{-- Step 6: Barrieren & Entscheidungskriterien --}}
    @if($step === 6)
        <div class="space-y-8">
            <flux:heading size="lg">{{ __('6. Kaufbarrieren & Entscheidungskriterien') }}</flux:heading>

            @include('livewire.empathy-maps.partials.chip-section', [
                'field' => 'barriers',
                'title' => 'Kaufbarrieren',
                'hint' => 'Was hält den Kunden vom Kauf ab?',
                'options' => [
                    'Angst vor Fehlkauf',
                    'zu viel zahlen',
                    'Technikunsicherheit',
                    'widersprüchliche Empfehlungen',
                    'fehlende Vergleichbarkeit',
                    'Misstrauen gegenüber Markenversprechen',
                ],
                'customProp' => 'customBarriers',
                'customPlaceholder' => 'Eigene Barriere hinzufügen',
            ])

            {{-- Decision Criteria with weight sliders --}}
            <div class="rounded-xl border border-zinc-200 p-5 dark:border-zinc-700">
                <flux:heading size="base" class="mb-1">{{ __('Entscheidungskriterien') }}</flux:heading>
                <flux:text class="mb-4 text-sm">{{ __('Welche Kriterien bestimmen die Kaufentscheidung? Gewichten Sie 1-5.') }}</flux:text>

                <div class="mb-4 flex gap-2">
                    <flux:input wire:model="customCriterion" :placeholder="__('z.B. Preis, Langlebigkeit, Design')" size="sm" class="flex-1" />
                    <flux:button size="sm" wire:click="addCustomItem('decision_criteria')" icon="plus">{{ __('Hinzufügen') }}</flux:button>
                </div>

                @if(count($decision_criteria) > 0)
                    <div class="space-y-3">
                        @foreach($decision_criteria as $index => $criterion)
                            <div class="flex items-center gap-3 rounded-lg border border-zinc-200 p-3 dark:border-zinc-700">
                                <span class="flex-1 text-sm">{{ $criterion['text'] }}</span>
                                <input type="range" min="1" max="5" value="{{ $criterion['weight'] ?? 3 }}"
                                    wire:change="updateWeight({{ $index }}, $event.target.value)"
                                    class="w-24 accent-zinc-900 dark:accent-zinc-100" />
                                <flux:badge size="sm" color="zinc">{{ $criterion['weight'] ?? 3 }}</flux:badge>
                                <flux:button size="xs" variant="ghost" icon="x-mark" wire:click="removeItem('decision_criteria', {{ $index }})" />
                            </div>
                        @endforeach
                    </div>
                @endif
            </div>
        </div>
    @endif

    {{-- Step 7: Review --}}
    @if($step === 7)
        <div class="space-y-6">
            <flux:heading size="lg">{{ __('7. Review & Speichern') }}</flux:heading>
            <flux:text>{{ __('Überprüfen Sie Ihre Eingaben und speichern Sie die Empathy Map.') }}</flux:text>

            {{-- Review summary cards --}}
            <div class="grid gap-4 sm:grid-cols-2">
                <div class="rounded-xl border border-zinc-200 p-4 dark:border-zinc-700">
                    <flux:label class="mb-2">{{ __('Persona') }}</flux:label>
                    <p class="text-sm font-medium">{{ $persona_name }}</p>
                    <p class="text-xs text-zinc-500">{{ $product }} &middot; {{ $market }}</p>
                </div>
                <div class="rounded-xl border border-zinc-200 p-4 dark:border-zinc-700">
                    <flux:label class="mb-2">{{ __('Verhaltensregler') }}</flux:label>
                    <div class="grid grid-cols-2 gap-1 text-xs">
                        <span>{{ __('Vertrauen') }}: {{ $trust }}/5</span>
                        <span>{{ __('Preis') }}: {{ $price_focus }}/5</span>
                        <span>{{ __('Risiko') }}: {{ $risk_aversion }}/5</span>
                        <span>{{ __('Beratung') }}: {{ $advice_need }}/5</span>
                    </div>
                </div>
            </div>

            {{-- Selected items summary --}}
            @foreach([
                'sees' => 'Sieht',
                'hears' => 'Hört',
                'says_does' => 'Sagt & Tut',
                'thinks_feels' => 'Denkt & Fühlt',
                'pains' => 'Pain',
                'gains' => 'Gain',
                'barriers' => 'Barrieren',
            ] as $field => $label)
                @if(count($this->$field) > 0)
                    <div class="rounded-xl border border-zinc-200 p-4 dark:border-zinc-700">
                        <flux:label class="mb-2">{{ __($label) }} ({{ count($this->$field) }})</flux:label>
                        <div class="flex flex-wrap gap-1.5">
                            @foreach($this->$field as $item)
                                <span @class([
                                    'inline-flex items-center rounded-full border px-2.5 py-1 text-xs',
                                    \App\Enums\EvidenceLevel::tryFrom($item['evidence'] ?? 'annahme')?->tailwindClasses() ?? 'bg-zinc-100 dark:bg-zinc-800',
                                ])>{{ $item['text'] }}</span>
                            @endforeach
                        </div>
                    </div>
                @endif
            @endforeach

            <flux:textarea wire:model="custom_notes" :label="__('Spezielle Beobachtungen / Notizen')" :placeholder="__('z.B. hatte schlechte Erfahrungen, vergleicht stark online')" rows="3" />

            <flux:checkbox wire:model="save_as_template" :label="__('Als eigenes Template speichern')" />
        </div>
    @endif

    {{-- Navigation buttons --}}
    <div class="mt-8 flex items-center justify-between">
        @if($step > 1)
            <flux:button wire:click="previousStep" variant="ghost" icon="arrow-left">{{ __('Zurück') }}</flux:button>
        @else
            <div></div>
        @endif

        @if($step < 7)
            <flux:button wire:click="nextStep" variant="primary" icon-trailing="arrow-right">{{ __('Weiter') }}</flux:button>
        @else
            <flux:button wire:click="save" variant="primary" icon="check">
                <span wire:loading.remove wire:target="save">{{ __('Empathy Map speichern') }}</span>
                <span wire:loading wire:target="save">{{ __('Wird gespeichert...') }}</span>
            </flux:button>
        @endif
    </div>
</div>
