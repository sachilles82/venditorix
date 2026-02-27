<div class="mx-auto max-w-2xl">
    {{-- Breadcrumbs --}}
    <flux:breadcrumbs class="mb-6">
        <flux:breadcrumbs.item :href="route('scripts.index')" wire:navigate>{{ __('Meine Scripts') }}</flux:breadcrumbs.item>
        <flux:breadcrumbs.item>{{ __('Neues Script') }}</flux:breadcrumbs.item>
    </flux:breadcrumbs>

    {{-- Page Header --}}
    <div class="flex items-start gap-4">
        <div class="flex size-12 shrink-0 items-center justify-center rounded-xl bg-zinc-900 dark:bg-zinc-100">
            <flux:icon.document-plus class="size-6 text-white dark:text-zinc-900" />
        </div>
        <div class="min-w-0 flex-1">
            <flux:heading size="xl">{{ __('Neues Verkaufsscript erstellen') }}</flux:heading>
            <flux:text class="mt-1">{{ __('Geben Sie die Basisdaten ein. Die KI generiert daraus Ihr personalisiertes Verkaufsscript.') }}</flux:text>
        </div>
    </div>

    <flux:separator class="my-6" />

    {{-- Form --}}
    <form wire:submit="generate" class="space-y-6">

        {{-- Section 1: Script Name --}}
        <flux:card>
            <div class="flex items-center gap-3">
                <span class="flex size-7 shrink-0 items-center justify-center rounded-lg bg-zinc-900 text-xs font-bold text-white dark:bg-zinc-100 dark:text-zinc-900">1</span>
                <flux:heading size="lg">{{ __('Script benennen') }}</flux:heading>
            </div>
            <flux:text class="mt-1 pl-10">{{ __('Waehlen Sie einen aussagekraeftigen Namen fuer Ihr Script.') }}</flux:text>

            <div class="mt-4 pl-10">
                <flux:input
                    wire:model="name"
                    :label="__('Script-Name')"
                    :placeholder="__('z.B. Mein Versicherungs-Script')"
                    icon="document-text"
                    required
                />
            </div>
        </flux:card>

        {{-- Section 2: Leitfaden --}}
        <flux:card>
            <div class="flex items-center gap-3">
                <span class="flex size-7 shrink-0 items-center justify-center rounded-lg bg-zinc-900 text-xs font-bold text-white dark:bg-zinc-100 dark:text-zinc-900">2</span>
                <flux:heading size="lg">{{ __('Leitfaden waehlen') }}</flux:heading>
            </div>
            <flux:text class="mt-1 pl-10">{{ __('Waehlen Sie die Art des Verkaufsgespraeches und den passenden Leitfaden.') }}</flux:text>

            <div class="mt-4 space-y-4 pl-10">
                <flux:radio.group wire:model.live="speechCategory" :label="__('Gespraechsart')" variant="segmented">
                    <flux:radio value="telefon" label="Telefon" icon="phone" />
                    <flux:radio value="pos" label="POS" icon="building-storefront" />
                </flux:radio.group>

                <flux:radio.group wire:model="speechType" :label="__('Leitfaden')" variant="cards" class="flex-wrap">
                    @foreach(\App\Enums\SpeechType::forCategory($speechCategory) as $type)
                        <flux:radio :value="$type->value" :label="$type->label()" />
                    @endforeach
                </flux:radio.group>

                <flux:error name="speechType" />
            </div>
        </flux:card>

        {{-- Section 3: Industry & Product --}}
        <flux:card>
            <div class="flex items-center gap-3">
                <span class="flex size-7 shrink-0 items-center justify-center rounded-lg bg-zinc-900 text-xs font-bold text-white dark:bg-zinc-100 dark:text-zinc-900">3</span>
                <flux:heading size="lg">{{ __('Branche & Produkt') }}</flux:heading>
            </div>
            <flux:text class="mt-1 pl-10">{{ __('Definieren Sie den Kontext fuer Ihr Verkaufsgespraech.') }}</flux:text>

            <div class="mt-4 space-y-4 pl-10">
                <div class="grid gap-4 sm:grid-cols-2">
                    <flux:select
                        wire:model.live="industryId"
                        variant="listbox"
                        :label="__('Branche')"
                        :placeholder="__('Branche waehlen...')"
                        required
                    >
                        @foreach($this->industries as $industry)
                            <flux:select.option :value="$industry->id">{{ $industry->name }}</flux:select.option>
                        @endforeach
                        <flux:select.option.create modal="create-industry">{{ __('Neue Branche erstellen') }}</flux:select.option.create>
                    </flux:select>

                    <flux:select
                        wire:model="productId"
                        variant="listbox"
                        :label="__('Produkt / Dienstleistung')"
                        :placeholder="__('Produkt waehlen...')"
                        :disabled="! $industryId"
                        required
                    >
                        @foreach($this->products as $product)
                            <flux:select.option :value="$product->id">{{ $product->name }}</flux:select.option>
                        @endforeach
                        @if($industryId)
                            <flux:select.option.create modal="create-product">{{ __('Neues Produkt erstellen') }}</flux:select.option.create>
                        @endif
                    </flux:select>
                </div>
            </div>
        </flux:card>

        {{-- Section 4: Target Audience --}}
        <flux:card>
            <div class="flex items-center gap-3">
                <span class="flex size-7 shrink-0 items-center justify-center rounded-lg bg-zinc-900 text-xs font-bold text-white dark:bg-zinc-100 dark:text-zinc-900">4</span>
                <flux:heading size="lg">{{ __('Zielgruppe / Persona') }}</flux:heading>
            </div>
            <flux:text class="mt-1 pl-10">{{ __('Wer genau ist der Gespraechspartner? Je schaerfer das Bild vom Gegenueber, desto besser trifft die Wirklichkeit den Nerv.') }}</flux:text>

            <div class="mt-4 space-y-4 pl-10">
                <flux:select
                    wire:model="targetAudienceId"
                    variant="listbox"
                    :label="__('Zielgruppe')"
                    :placeholder="__('Zielgruppe waehlen...')"
                    required
                >
                    @foreach($this->targetAudiences as $ta)
                        <flux:select.option :value="$ta->id">{{ $ta->name }}</flux:select.option>
                    @endforeach
                    <flux:select.option.create modal="create-target-audience">{{ __('Neue Zielgruppe erstellen') }}</flux:select.option.create>
                </flux:select>

                <flux:radio.group wire:model="formality" :label="__('Anrede')" variant="segmented">
                    @foreach(\App\Enums\Formality::cases() as $f)
                        <flux:radio :value="$f->value" :label="$f->label()" />
                    @endforeach
                </flux:radio.group>

                <flux:radio.group wire:model="customerMood" :label="__('Emotionaler Zustand des Kunden')" variant="cards" class="flex-wrap">
                    @foreach(\App\Enums\CustomerMood::cases() as $mood)
                        <flux:radio :value="$mood->value" :label="$mood->label()" :description="$mood->description()" />
                    @endforeach
                </flux:radio.group>

                <flux:radio.group wire:model="customerNeed" :label="__('Grundbeduerfnis des Kunden')" variant="cards" class="flex-wrap">
                    @foreach(\App\Enums\CustomerNeed::cases() as $need)
                        <flux:radio :value="$need->value" :label="$need->label()" :description="$need->description()" />
                    @endforeach
                </flux:radio.group>
            </div>
        </flux:card>

        {{-- Section 5: Empathy Map (optional Premium) --}}
        <flux:card>
            <div class="flex items-center gap-3">
                <span class="flex size-7 shrink-0 items-center justify-center rounded-lg bg-zinc-900 text-xs font-bold text-white dark:bg-zinc-100 dark:text-zinc-900">5</span>
                <flux:heading size="lg">{{ __('Empathy Map') }}</flux:heading>
                <flux:badge color="amber" size="sm">{{ __('Premium') }}</flux:badge>
            </div>
            <flux:text class="mt-1 pl-10">{{ __('Verknuepfen Sie eine Empathy Map fuer psychologisch praezisere Wirklichkeiten mit Mirror Tokens, Sehnsuchts-Ankern und Empathie-Korrektur.') }}</flux:text>

            <div class="mt-4 pl-10">
                @if($this->empathyMaps->isNotEmpty())
                    <flux:select
                        wire:model="empathyMapId"
                        variant="listbox"
                        :label="__('Kunden-Persona')"
                        :placeholder="__('Empathy Map waehlen (optional)...')"
                    >
                        @foreach($this->empathyMaps as $map)
                            <flux:select.option :value="$map->id">{{ $map->name }} ({{ $map->persona_name }})</flux:select.option>
                        @endforeach
                    </flux:select>
                @else
                    <flux:callout icon="light-bulb" class="!border-amber-200 !bg-amber-50/50 dark:!border-amber-800/50 dark:!bg-amber-950/20">
                        <flux:callout.heading>{{ __('Fuer optimale Ergebnisse: Empathy Map verknuepfen') }}</flux:callout.heading>
                        <flux:callout.text>{{ __('Erstellen Sie zuerst eine Empathy Map unter Benchmarks, um die KI-Generierung mit psychologischen Empathie-Daten anzureichern.') }}</flux:callout.text>
                    </flux:callout>
                @endif
            </div>
        </flux:card>

        {{-- Section 6: Verkaufs-Tonalitaet --}}
        <flux:card>
            <div class="flex items-center gap-3">
                <span class="flex size-7 shrink-0 items-center justify-center rounded-lg bg-zinc-900 text-xs font-bold text-white dark:bg-zinc-100 dark:text-zinc-900">6</span>
                <flux:heading size="lg">{{ __('Verkaufs-Tonalitaet') }}</flux:heading>
            </div>
            <flux:text class="mt-1 pl-10">{{ __('Wie soll der Verkaufstext klingen? Die Tonalitaet beeinflusst Wortwahl und Startsequenzen.') }}</flux:text>

            <div class="mt-4 pl-10">
                <flux:radio.group wire:model="salesTone" :label="__('Tonalitaet')" variant="cards" class="flex-wrap">
                    @foreach(\App\Enums\SalesTone::cases() as $tone)
                        <flux:radio :value="$tone->value" :label="$tone->label()" :description="$tone->description()" />
                    @endforeach
                </flux:radio.group>
            </div>
        </flux:card>

        {{-- Section 7: Fuchs-Intensitaet --}}
        <flux:card>
            <div class="flex items-center gap-3">
                <span class="flex size-7 shrink-0 items-center justify-center rounded-lg bg-zinc-900 text-xs font-bold text-white dark:bg-zinc-100 dark:text-zinc-900">7</span>
                <flux:heading size="lg">{{ __('Fuchs-Intensitaet') }}</flux:heading>
            </div>
            <flux:text class="mt-1 pl-10">{{ __('Psychologische Verdichtung der generierten Texte.') }}</flux:text>

            <div class="mt-4 pl-10">
                <flux:select wire:model="fuchsIntensity" :label="__('Intensitaetsstufe')">
                    @foreach(\App\Support\FuchsIntensitaet::labels() as $level => $label)
                        <flux:select.option :value="$level">Level {{ $level }}: {{ $label }}</flux:select.option>
                    @endforeach
                </flux:select>
            </div>
        </flux:card>

        {{-- Section 8: Glaubenssaetze / Beliefs — Layer-Slots --}}
        <flux:card>
            <div class="flex items-center gap-3">
                <span class="flex size-7 shrink-0 items-center justify-center rounded-lg bg-zinc-900 text-xs font-bold text-white dark:bg-zinc-100 dark:text-zinc-900">8</span>
                <flux:heading size="lg">{{ __('Glaubenssaetze') }}</flux:heading>
            </div>
            <flux:text class="mt-1 pl-10">{{ __('Waehlen Sie pro psychologischer Ebene ein Bedenken aus, das Ihre Kunden typischerweise haben.') }}</flux:text>

            @if($this->coveredLayerCount < 3)
                <div class="mt-3 pl-10">
                    <flux:callout icon="exclamation-triangle" class="!border-amber-200 !bg-amber-50/50 dark:!border-amber-800/50 dark:!bg-amber-950/20">
                        <flux:callout.text>{{ __(':count von 3 Ebenen abgedeckt. Fehlende Ebenen werden von der KI deduziert.', ['count' => $this->coveredLayerCount]) }}</flux:callout.text>
                    </flux:callout>
                </div>
            @endif

            <div class="mt-4 space-y-5 pl-10">
                @foreach(\App\Enums\PsychologicalLayer::cases() as $layer)
                    @php
                        $layerValue = $layer->value;
                        $layerBeliefs = $this->beliefsByLayer[$layerValue] ?? collect();
                        $selectedBelief = $this->selectedBeliefPerLayer[$layerValue] ?? null;
                        $suggestion = $empathySuggestions[$layerValue] ?? null;
                        $isConfirmed = $confirmedSuggestions[$layerValue] ?? false;
                        $scopeForLayer = match($layerValue) {
                            'environment' => 'general',
                            'experience' => 'industry',
                            'values' => 'product',
                        };
                        $layerLabels = [
                            'environment' => __('Umwelt-Ebene'),
                            'experience' => __('Erfahrungs-Ebene'),
                            'values' => __('Werte-Ebene'),
                        ];
                        $layerDescriptions = [
                            'environment' => __('Was der Markt dem Kunden zeigt — Leichtes Ja'),
                            'experience' => __('Was der Kunde selbst erlebt — Tieferes Ja'),
                            'values' => __('Was dem Kunden wichtig ist — Verbindendes Ja'),
                        ];
                    @endphp

                    <div wire:key="layer-slot-{{ $layerValue }}" class="rounded-lg border border-zinc-200 p-4 dark:border-zinc-700">
                        <div class="flex items-center gap-2">
                            <span class="text-base">{{ $layer->icon() }}</span>
                            <flux:heading size="sm">{{ $layerLabels[$layerValue] }}</flux:heading>
                            @if($selectedBelief || $isConfirmed)
                                <flux:badge color="green" size="sm">{{ __('Abgedeckt') }}</flux:badge>
                            @else
                                <flux:badge color="zinc" size="sm">{{ __('Offen') }}</flux:badge>
                            @endif
                        </div>
                        <flux:text class="mt-1 text-xs">{{ $layerDescriptions[$layerValue] }}</flux:text>

                        {{-- Currently selected belief --}}
                        @if($selectedBelief)
                            <div class="mt-3 flex items-center gap-2 rounded-md bg-zinc-900/5 px-3 py-2 dark:bg-zinc-100/5">
                                <flux:icon.check-circle class="size-4 shrink-0 text-green-600 dark:text-green-400" />
                                <flux:text class="flex-1 text-sm font-medium">{{ $selectedBelief->text }}</flux:text>
                                <flux:badge size="sm">{{ $selectedBelief->scope->label() }}</flux:badge>
                            </div>
                        @elseif($isConfirmed && $suggestion)
                            <div class="mt-3 flex items-center gap-2 rounded-md bg-amber-50 px-3 py-2 dark:bg-amber-950/20">
                                <flux:icon.light-bulb class="size-4 shrink-0 text-amber-600 dark:text-amber-400" />
                                <flux:text class="flex-1 text-sm font-medium">{{ $suggestion }}</flux:text>
                                <flux:badge color="amber" size="sm">{{ __('Empathy') }}</flux:badge>
                                <flux:button
                                    type="button"
                                    wire:click="dismissSuggestion('{{ $layerValue }}')"
                                    variant="ghost"
                                    size="xs"
                                    icon="x-mark"
                                />
                            </div>
                        @endif

                        {{-- Empathy suggestion (not yet confirmed) --}}
                        @if(!$selectedBelief && !$isConfirmed && $suggestion)
                            <div class="mt-3 rounded-md border border-dashed border-amber-300 bg-amber-50/50 p-3 dark:border-amber-700 dark:bg-amber-950/10">
                                <flux:text class="text-sm">{{ __('Vorschlag aus EmpathyMap:') }}</flux:text>
                                <flux:text class="mt-1 text-sm font-medium italic">{{ $suggestion }}</flux:text>
                                <div class="mt-2 flex gap-2">
                                    <flux:button
                                        type="button"
                                        wire:click="confirmSuggestion('{{ $layerValue }}')"
                                        variant="primary"
                                        size="xs"
                                        icon="check"
                                    >
                                        {{ __('Uebernehmen') }}
                                    </flux:button>
                                    <flux:button
                                        type="button"
                                        wire:click="dismissSuggestion('{{ $layerValue }}')"
                                        variant="ghost"
                                        size="xs"
                                        icon="x-mark"
                                    >
                                        {{ __('Verwerfen') }}
                                    </flux:button>
                                </div>
                            </div>
                        @endif

                        {{-- Suggest from EmpathyMap button --}}
                        @if(!$selectedBelief && !$isConfirmed && !$suggestion && $empathyMapId)
                            <div class="mt-3">
                                <flux:button
                                    type="button"
                                    wire:click="suggestFromEmpathy('{{ $layerValue }}')"
                                    wire:loading.attr="disabled"
                                    variant="ghost"
                                    size="sm"
                                    icon="light-bulb"
                                >
                                    <span wire:loading.remove wire:target="suggestFromEmpathy('{{ $layerValue }}')">{{ __('Vorschlag aus EmpathyMap') }}</span>
                                    <span wire:loading wire:target="suggestFromEmpathy('{{ $layerValue }}')">{{ __('Wird geladen...') }}</span>
                                </flux:button>
                            </div>
                        @endif

                        {{-- Available beliefs for this layer --}}
                        @if($layerBeliefs->isNotEmpty())
                            <div class="mt-3 flex flex-wrap gap-2">
                                @foreach($layerBeliefs as $belief)
                                    <button
                                        type="button"
                                        wire:click="toggleBelief({{ $belief->id }})"
                                        wire:key="belief-chip-{{ $belief->id }}"
                                        @class([
                                            'inline-flex items-center rounded-full px-3 py-1.5 text-sm font-medium transition-all duration-150 cursor-pointer',
                                            'bg-zinc-900 text-white dark:bg-zinc-100 dark:text-zinc-900' => $selectedBelief?->id === $belief->id,
                                            'bg-zinc-100 text-zinc-700 hover:bg-zinc-200 dark:bg-zinc-800 dark:text-zinc-300 dark:hover:bg-zinc-700' => $selectedBelief?->id !== $belief->id,
                                        ])
                                    >
                                        <span class="mr-1 text-xs opacity-70">{{ $belief->scope->label() }}</span>{{ $belief->text }}
                                    </button>
                                @endforeach

                                <button
                                    type="button"
                                    wire:click="$set('newBeliefScope', '{{ $scopeForLayer }}')"
                                    x-on:click="$flux.modal('create-belief').show()"
                                    class="inline-flex items-center gap-1 rounded-full border border-dashed border-zinc-300 px-3 py-1.5 text-sm text-zinc-500 transition-colors hover:border-zinc-400 hover:text-zinc-700 dark:border-zinc-600 dark:text-zinc-400 dark:hover:border-zinc-500 dark:hover:text-zinc-300"
                                >
                                    <flux:icon.plus class="size-3.5" />
                                    {{ __('Eigenen hinzufuegen') }}
                                </button>
                            </div>
                        @else
                            <div class="mt-3">
                                <button
                                    type="button"
                                    wire:click="$set('newBeliefScope', '{{ $scopeForLayer }}')"
                                    x-on:click="$flux.modal('create-belief').show()"
                                    class="inline-flex items-center gap-1 rounded-full border border-dashed border-zinc-300 px-3 py-1.5 text-sm text-zinc-500 transition-colors hover:border-zinc-400 hover:text-zinc-700 dark:border-zinc-600 dark:text-zinc-400 dark:hover:border-zinc-500 dark:hover:text-zinc-300"
                                >
                                    <flux:icon.plus class="size-3.5" />
                                    {{ __('Glaubenssatz hinzufuegen') }}
                                </button>
                            </div>
                        @endif
                    </div>
                @endforeach

                <flux:error name="selectedBeliefIds" />
            </div>
        </flux:card>

        {{-- Section 9: Generation Settings --}}
        <flux:card>
            <div class="flex items-center gap-3">
                <span class="flex size-7 shrink-0 items-center justify-center rounded-lg bg-zinc-900 text-xs font-bold text-white dark:bg-zinc-100 dark:text-zinc-900">9</span>
                <flux:heading size="lg">{{ __('Generierungseinstellungen') }}</flux:heading>
            </div>
            <flux:text class="mt-1 pl-10">{{ __('Legen Sie Anzahl und Ausfuehrlichkeit der Wirklichkeiten fest.') }}</flux:text>

            <div class="mt-4 pl-10">
                <div class="grid gap-4 sm:grid-cols-2">
                    <flux:select wire:model.live="aiProvider" :label="__('Provider')">
                        @foreach($this->availableProviders as $slug => $label)
                            <flux:select.option :value="$slug">{{ $label }}</flux:select.option>
                        @endforeach
                    </flux:select>

                    <flux:select wire:model="aiModel" :label="__('Model')">
                        @foreach($this->availableModels as $slug => $label)
                            <flux:select.option :value="$slug">{{ $label }}</flux:select.option>
                        @endforeach
                    </flux:select>
                </div>

                <flux:separator class="my-4" />

                <div class="grid gap-4 sm:grid-cols-2">
                    <flux:select wire:model="exampleCount" :label="__('Anzahl Wirklichkeiten')">
                        <flux:select.option value="2">2</flux:select.option>
                        <flux:select.option value="3">3 ({{ __('Empfohlen') }})</flux:select.option>
                        <flux:select.option value="4">4</flux:select.option>
                    </flux:select>
                </div>
            </div>
        </flux:card>

        {{-- AI Callout --}}
        <flux:callout icon="sparkles" class="!border-amber-200 !bg-amber-50/50 dark:!border-amber-800/50 dark:!bg-amber-950/20">
            <flux:callout.heading>{{ __('KI-gestuetzte Generierung') }}</flux:callout.heading>
            <flux:callout.text>{{ __('Basierend auf Ihren Angaben wird die KI einen vollstaendigen Gespraechsleitfaden fuer die Aufwaermphase erstellen. Sie koennen die einzelnen Bausteine danach individuell anpassen.') }}</flux:callout.text>
        </flux:callout>

        {{-- Actions --}}
        <div class="flex items-center justify-between pt-2">
            <flux:button :href="route('scripts.index')" variant="ghost" wire:navigate icon="arrow-left">
                {{ __('Abbrechen') }}
            </flux:button>

            <flux:button variant="primary" type="submit" icon="sparkles">
                <span wire:loading.remove wire:target="generate">{{ __('Script generieren') }}</span>
                <span wire:loading wire:target="generate">{{ __('Wird erstellt...') }}</span>
            </flux:button>
        </div>

    </form>

    <flux:modal name="create-industry" class="md:w-96">
        <form wire:submit="createIndustry" class="space-y-6">
            <div>
                <flux:heading size="lg">{{ __('Neue Branche erstellen') }}</flux:heading>
                <flux:text class="mt-2">{{ __('Name der neuen Branche eingeben.') }}</flux:text>
            </div>
            <flux:input wire:model="newIndustryName" :label="__('Name')" :placeholder="__('z.B. Versicherung')" required />
            <div class="flex">
                <flux:spacer />
                <flux:button type="submit" variant="primary">{{ __('Erstellen') }}</flux:button>
            </div>
        </form>
    </flux:modal>

    <flux:modal name="create-product" class="md:w-96">
        <form wire:submit="createProduct" class="space-y-6">
            <div>
                <flux:heading size="lg">{{ __('Neues Produkt erstellen') }}</flux:heading>
                <flux:text class="mt-2">{{ __('Produkt fuer die ausgewaehlte Branche erstellen.') }}</flux:text>
            </div>
            <flux:input wire:model="newProductName" :label="__('Name')" :placeholder="__('z.B. Lebensversicherung')" required />
            <flux:textarea wire:model="newProductDescription" :label="__('Beschreibung (optional)')" :placeholder="__('Kurze Beschreibung des Produkts...')" rows="3" />
            <div class="flex">
                <flux:spacer />
                <flux:button type="submit" variant="primary">{{ __('Erstellen') }}</flux:button>
            </div>
        </form>
    </flux:modal>

    <flux:modal name="create-belief" class="md:w-96">
        <form wire:submit="createBelief" class="space-y-6">
            <div>
                <flux:heading size="lg">{{ __('Neuen Glaubenssatz erstellen') }}</flux:heading>
                <flux:text class="mt-2">{{ __('Dieser Glaubenssatz wird dauerhaft gespeichert und ist bei zukuenftigen Scripts verfuegbar.') }}</flux:text>
            </div>
            <div>
                <div class="flex items-end gap-2">
                    <div class="flex-1">
                        <flux:textarea wire:model="newBeliefText" :label="__('Glaubenssatz')" :placeholder="__('z.B. Verkaeufer wollen nur Provision...')" rows="3" required />
                    </div>
                    <flux:button
                        type="button"
                        wire:click="suggestReframeLogic"
                        wire:loading.attr="disabled"
                        variant="ghost"
                        size="sm"
                        class="mb-1 shrink-0"
                        :title="__('Fuchs-Vorschlag generieren')"
                    >
                        <span wire:loading.remove wire:target="suggestReframeLogic">&#10024;</span>
                        <flux:icon.arrow-path wire:loading wire:target="suggestReframeLogic" class="size-4 animate-spin" />
                    </flux:button>
                </div>
            </div>
            <div>
                <flux:textarea
                    wire:model="newBeliefReframeLogic"
                    :label="__('Positive Reframe-Logik (optional)')"
                    :placeholder="__('KI-Vorschlag oder eigene Logik eingeben...')"
                    rows="3"
                />
                @if($newBeliefReframeLogic)
                    <flux:button
                        type="button"
                        wire:click="suggestReframeLogic"
                        wire:loading.attr="disabled"
                        variant="ghost"
                        size="xs"
                        class="mt-1"
                    >
                        <span wire:loading.remove wire:target="suggestReframeLogic">&#8635; {{ __('Neu generieren') }}</span>
                        <span wire:loading wire:target="suggestReframeLogic">{{ __('Generiert...') }}</span>
                    </flux:button>
                @endif
            </div>
            <div class="flex">
                <flux:spacer />
                <flux:button type="submit" variant="primary">{{ __('Erstellen') }}</flux:button>
            </div>
        </form>
    </flux:modal>

    <flux:modal name="create-target-audience" class="md:w-96">
        <form wire:submit="createTargetAudience" class="space-y-6">
            <div>
                <flux:heading size="lg">{{ __('Neue Zielgruppe erstellen') }}</flux:heading>
                <flux:text class="mt-2">{{ __('Beschreiben Sie die Persona Ihres Gespraechspartners.') }}</flux:text>
            </div>
            <flux:input wire:model="newTargetAudienceName" :label="__('Name')" :placeholder="__('z.B. Geschaeftsfuehrer KMU')" required />
            <flux:radio.group wire:model="newTargetAudienceRole" :label="__('Rolle')" variant="segmented">
                @foreach(\App\Enums\TargetAudienceRole::cases() as $role)
                    <flux:radio :value="$role->value" :label="$role->label()" />
                @endforeach
            </flux:radio.group>
            <flux:select wire:model="newTargetAudienceAgeGroup" :label="__('Altersgruppe')">
                @foreach(\App\Enums\AgeGroup::cases() as $ageGroup)
                    <flux:select.option :value="$ageGroup->value">{{ $ageGroup->label() }}</flux:select.option>
                @endforeach
            </flux:select>
            <flux:textarea wire:model="newTargetAudienceDescription" :label="__('Beschreibung (optional)')" :placeholder="__('z.B. Konservativer Entscheider, skeptisch gegenueber Neuem...')" rows="3" />
            <div class="flex">
                <flux:spacer />
                <flux:button type="submit" variant="primary">{{ __('Erstellen') }}</flux:button>
            </div>
        </form>
    </flux:modal>
</div>
