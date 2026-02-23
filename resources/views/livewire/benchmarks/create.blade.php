<div>
    {{-- Breadcrumbs --}}
    <flux:breadcrumbs class="mb-6">
        <flux:breadcrumbs.item :href="route('benchmarks.index')" wire:navigate>{{ __('Benchmarks') }}</flux:breadcrumbs.item>
        <flux:breadcrumbs.item>{{ __('Neuer Benchmark') }}</flux:breadcrumbs.item>
    </flux:breadcrumbs>

    {{-- Page Header --}}
    <div class="flex items-start gap-4">
        <div class="flex size-12 shrink-0 items-center justify-center rounded-xl bg-zinc-900 dark:bg-zinc-100">
            <flux:icon.play class="size-6 text-white dark:text-zinc-900" />
        </div>
        <div class="min-w-0">
            <flux:heading size="xl">{{ __('Benchmark konfigurieren') }}</flux:heading>
            <flux:text class="mt-1">{{ __('Wählen Sie ein Szenario und die Modelle, die verglichen werden sollen.') }}</flux:text>
        </div>
    </div>

    <flux:separator class="my-6" />

    <form wire:submit="startBenchmark" class="space-y-8">
        {{-- Step 1: Scenario Selection --}}
        <flux:fieldset>
            <div class="flex items-center justify-between">
                <div>
                    <flux:legend>{{ __('1. Szenario auswählen') }}</flux:legend>
                    <flux:description>{{ __('Welches Verkaufsszenario soll getestet werden?') }}</flux:description>
                </div>
                <flux:button size="sm" variant="primary" icon="plus" wire:click="openCreateScenario">
                    {{ __('Neues Szenario') }}
                </flux:button>
            </div>

            <div class="mt-4 grid grid-cols-1 gap-2.5 sm:grid-cols-2 xl:grid-cols-3">
                @foreach($this->scenarios as $scenario)
                    @php $isSelected = $scenarioId === $scenario->id; @endphp
                    <div
                        wire:key="scenario-{{ $scenario->id }}"
                        wire:click="$set('scenarioId', {{ $scenario->id }})"
                        @class([
                            'group relative cursor-pointer rounded-lg border px-4 py-3 transition-all',
                            'border-emerald-500/60 bg-emerald-50 dark:border-emerald-400/30 dark:bg-emerald-500/[8%]' => $isSelected,
                            'border-zinc-200 bg-white hover:border-zinc-300 dark:border-zinc-700 dark:bg-zinc-800/50 dark:hover:border-zinc-600' => ! $isSelected,
                        ])
                    >
                        <div class="flex items-center justify-between gap-2">
                            <div class="flex items-center gap-2 min-w-0">
                                <span class="truncate text-sm font-medium text-zinc-900 dark:text-zinc-100">{{ $scenario->name }}</span>
                                @if($scenario->is_seeded)
                                    <flux:badge size="sm" color="zinc" class="shrink-0">{{ __('Vorlage') }}</flux:badge>
                                @endif
                            </div>
                            @if($isSelected)
                                <flux:icon.check-circle class="size-5 shrink-0 text-emerald-500" />
                            @endif
                        </div>
                        <div class="mt-1.5 flex flex-wrap items-center gap-1.5">
                            <flux:badge size="sm" color="zinc">{{ $scenario->industry->name }}</flux:badge>
                            @if($scenario->product)
                                <flux:badge size="sm" color="zinc">{{ $scenario->product->name }}</flux:badge>
                            @endif
                            <flux:badge size="sm" color="zinc">{{ $scenario->formality->label() }}</flux:badge>
                            <flux:badge size="sm" color="zinc">{{ $scenario->customer_mood->label() }}</flux:badge>
                        </div>
                        <div class="mt-2 flex items-center gap-1 border-t border-zinc-100 pt-2 dark:border-zinc-700/50">
                            <flux:button
                                size="xs"
                                variant="ghost"
                                icon="pencil-square"
                                wire:click.stop="editScenario({{ $scenario->id }})"
                            >
                                {{ __('Bearbeiten') }}
                            </flux:button>
                            <flux:button
                                size="xs"
                                variant="ghost"
                                icon="document-duplicate"
                                wire:click.stop="copyScenario({{ $scenario->id }})"
                            >
                                {{ __('Kopieren') }}
                            </flux:button>
                        </div>
                    </div>
                @endforeach
            </div>
            @error('scenarioId') <flux:text class="mt-1 text-sm text-red-500">{{ $message }}</flux:text> @enderror
        </flux:fieldset>

        {{-- Step 2: Size Selection --}}
        <flux:fieldset>
            <flux:legend>{{ __('2. Generierungslänge wählen') }}</flux:legend>
            <flux:description>{{ __('In welcher Länge sollen die Wirklichkeiten generiert werden?') }}</flux:description>

            @error('selectedSizes') <flux:text class="mt-3 text-sm text-red-500">{{ $message }}</flux:text> @enderror

            <div class="mt-4 flex items-center gap-2">
                <flux:button size="sm" :variant="in_array('kurz', $selectedSizes) ? 'primary' : 'filled'" wire:click="toggleSize('kurz')" icon="bolt">
                    {{ __('Kurz') }}
                </flux:button>
                <flux:button size="sm" :variant="in_array('mittel', $selectedSizes) ? 'primary' : 'filled'" wire:click="toggleSize('mittel')" icon="document-text">
                    {{ __('Mittel') }}
                </flux:button>
                <flux:button size="sm" :variant="in_array('lang', $selectedSizes) ? 'primary' : 'filled'" wire:click="toggleSize('lang')" icon="book-open">
                    {{ __('Lang') }}
                </flux:button>
            </div>
        </flux:fieldset>

        {{-- Step 3: Model Selection --}}
        <flux:fieldset>
            <flux:legend>{{ __('3. Modelle auswählen') }}</flux:legend>
            <flux:description>{{ __('Welche KI-Modelle sollen verglichen werden?') }}</flux:description>

            @error('selectedModels') <flux:text class="mt-3 text-sm text-red-500">{{ $message }}</flux:text> @enderror

            <div class="mt-4">
                <flux:accordion transition>
                    @foreach($this->availableProviders as $providerSlug => $provider)
                        <flux:accordion.item :expanded="true">
                            <flux:accordion.heading>
                                <flux:heading size="sm">{{ $provider['label'] }}</flux:heading>
                            </flux:accordion.heading>
                            <flux:accordion.content>
                                <div class="grid grid-cols-1 gap-2.5 sm:grid-cols-2 xl:grid-cols-3">
                                    @foreach($provider['models'] as $key => $model)
                                        @php $isSelected = in_array($key, $selectedModels); @endphp
                                        <div
                                            wire:click="toggleModel('{{ $key }}')"
                                            @class([
                                                'group relative cursor-pointer rounded-lg border px-4 py-3 transition-all',
                                                'border-emerald-500/60 bg-emerald-50 dark:border-emerald-400/30 dark:bg-emerald-500/[8%]' => $isSelected,
                                                'border-zinc-200 bg-white hover:border-zinc-300 dark:border-zinc-700 dark:bg-zinc-800/50 dark:hover:border-zinc-600' => ! $isSelected,
                                            ])
                                        >
                                            <div class="flex items-center justify-between gap-2">
                                                <div class="flex items-center gap-2 min-w-0">
                                                    <span class="truncate text-sm font-medium text-zinc-900 dark:text-zinc-100">{{ $model['label'] }}</span>
                                                    @php
                                                        $statusColors = match($model['status']) {
                                                            'current' => 'text-emerald-600 dark:text-emerald-400',
                                                            'legacy' => 'text-amber-600 dark:text-amber-400',
                                                            'preview' => 'text-blue-600 dark:text-blue-400',
                                                            default => 'text-zinc-500',
                                                        };
                                                    @endphp
                                                    <span class="shrink-0 text-[11px] font-medium {{ $statusColors }}">{{ ucfirst($model['status']) }}</span>
                                                </div>
                                                @if($isSelected)
                                                    <flux:icon.check-circle class="size-5 shrink-0 text-emerald-500" />
                                                @endif
                                            </div>

                                            <div class="mt-1">
                                                <span class="text-base font-semibold tabular-nums text-zinc-900 dark:text-zinc-100">${{ number_format($model['blended_price'], 2) }}</span>
                                                <span class="text-[11px] text-zinc-500">/1M</span>
                                            </div>

                                            <div class="mt-0.5 flex flex-wrap items-center gap-x-3 text-[11px] text-zinc-500">
                                                <span>${{ number_format($model['input_price'], 2) }} in</span>
                                                <span>${{ number_format($model['output_price'], 2) }} out</span>
                                            </div>
                                        </div>
                                    @endforeach
                                </div>
                            </flux:accordion.content>
                        </flux:accordion.item>
                    @endforeach
                </flux:accordion>
            </div>
        </flux:fieldset>

        {{-- Actions --}}
        <div class="flex items-center gap-4 border-t border-zinc-200 pt-6 dark:border-zinc-700">
            <flux:button type="submit" variant="primary" icon="play">
                {{ __('Benchmark starten') }} ({{ count($selectedModels) * count($selectedSizes) }} {{ __('Kombinationen') }})
            </flux:button>
            <flux:button variant="ghost" :href="route('benchmarks.index')" wire:navigate>
                {{ __('Abbrechen') }}
            </flux:button>
        </div>
    </form>

    {{-- Scenario Form Flyout --}}
    <flux:modal name="scenario-form" variant="flyout" class="w-[28rem]">
        <form wire:submit="saveScenario" class="flex h-full flex-col">
            <div class="flex-1 space-y-6 overflow-y-auto">
                <div>
                    <flux:heading size="lg">
                        @if($scenarioMode === 'edit')
                            {{ __('Szenario bearbeiten') }}
                        @elseif($scenarioMode === 'copy')
                            {{ __('Szenario kopieren') }}
                        @else
                            {{ __('Neues Szenario erstellen') }}
                        @endif
                    </flux:heading>
                    <flux:text class="mt-1">{{ __('Konfigurieren Sie die Parameter fuer das Verkaufsszenario.') }}</flux:text>
                </div>

                {{-- Name --}}
                <flux:input
                    wire:model="scenarioName"
                    :label="__('Szenario-Name')"
                    :placeholder="__('z.B. Versicherung — Skeptischer GF')"
                    required
                />

                {{-- Leitfaden --}}
                <div class="space-y-3">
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

                {{-- Branche & Produkt --}}
                <div class="space-y-3">
                    <flux:heading size="sm">{{ __('Branche & Produkt') }}</flux:heading>
                    <div class="grid gap-3 sm:grid-cols-2">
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

                {{-- Zielgruppe --}}
                <div class="space-y-3">
                    <flux:heading size="sm">{{ __('Zielgruppe & Stimmung') }}</flux:heading>
                    <flux:select
                        wire:model="targetAudienceId"
                        variant="listbox"
                        :label="__('Zielgruppe')"
                        :placeholder="__('Zielgruppe waehlen...')"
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

                    <flux:radio.group wire:model="customerMood" :label="__('Emotionaler Zustand')" variant="cards" class="flex-wrap">
                        @foreach(\App\Enums\CustomerMood::cases() as $mood)
                            <flux:radio :value="$mood->value" :label="$mood->label()" :description="$mood->description()" />
                        @endforeach
                    </flux:radio.group>
                </div>

                {{-- Glaubenssaetze --}}
                <div class="space-y-3">
                    <flux:heading size="sm">{{ __('Glaubenssaetze') }}</flux:heading>

                    <x-belief-chips
                        :beliefs="$this->generalBeliefs"
                        :selected-belief-ids="$selectedBeliefIds"
                        scope="general"
                        :label="__('Allgemeine Vorbehalte')"
                    />

                    @if($industryId)
                        <x-belief-chips
                            :beliefs="$this->industryBeliefs"
                            :selected-belief-ids="$selectedBeliefIds"
                            scope="industry"
                            :label="__('Branchenspezifisch') . ': ' . $this->industries->firstWhere('id', $industryId)?->name"
                        />
                    @endif

                    @if($productId)
                        <x-belief-chips
                            :beliefs="$this->productBeliefs"
                            :selected-belief-ids="$selectedBeliefIds"
                            scope="product"
                            :label="__('Produktspezifisch') . ': ' . $this->products->firstWhere('id', $productId)?->name"
                        />
                    @endif

                    <flux:error name="selectedBeliefIds" />
                </div>

                {{-- Generierungseinstellungen --}}
                <div class="space-y-3">
                    <flux:heading size="sm">{{ __('Generierungseinstellungen') }}</flux:heading>
                    <div class="grid gap-3 sm:grid-cols-2">
                        <flux:select wire:model="exampleCount" :label="__('Anzahl Wirklichkeiten')">
                            <flux:select.option value="2">2</flux:select.option>
                            <flux:select.option value="3">3 ({{ __('Empfohlen') }})</flux:select.option>
                            <flux:select.option value="4">4</flux:select.option>
                        </flux:select>

                        <flux:select wire:model="exampleSize" :label="__('Ausfuehrlichkeit')">
                            <flux:select.option value="kurz">{{ __('Praegnanter Einzeiler') }}</flux:select.option>
                            <flux:select.option value="mittel">{{ __('Kompakter Absatz') }} ({{ __('Empfohlen') }})</flux:select.option>
                            <flux:select.option value="lang">{{ __('Volle Mini-Geschichte') }}</flux:select.option>
                        </flux:select>
                    </div>
                </div>
            </div>

            {{-- Footer --}}
            <div class="mt-6 flex items-center justify-between border-t border-zinc-200 pt-4 dark:border-zinc-700">
                <div>
                    @if($scenarioMode === 'edit' && $editingScenarioId)
                        @php $editingScenario = $this->scenarios->firstWhere('id', $editingScenarioId); @endphp
                        @if($editingScenario && ! $editingScenario->is_seeded)
                            <flux:button
                                size="sm"
                                variant="danger"
                                icon="trash"
                                x-on:click="$flux.modal('delete-scenario-confirm').show()"
                            >
                                {{ __('Loeschen') }}
                            </flux:button>
                        @endif
                    @endif
                </div>
                <flux:button type="submit" variant="primary" icon="check">
                    {{ __('Speichern') }}
                </flux:button>
            </div>
        </form>
    </flux:modal>

    {{-- Delete Confirmation --}}
    <flux:modal name="delete-scenario-confirm" class="md:w-96">
        <div class="space-y-6">
            <div>
                <flux:heading size="lg">{{ __('Szenario loeschen?') }}</flux:heading>
                <flux:text class="mt-2">{{ __('Dieses Szenario wird unwiderruflich geloescht. Bestehende Benchmark-Runs bleiben erhalten.') }}</flux:text>
            </div>
            <div class="flex justify-end gap-3">
                <flux:button variant="ghost" x-on:click="$flux.modal('delete-scenario-confirm').close()">
                    {{ __('Abbrechen') }}
                </flux:button>
                <flux:button variant="danger" wire:click="deleteScenario" icon="trash">
                    {{ __('Ja, loeschen') }}
                </flux:button>
            </div>
        </div>
    </flux:modal>

    {{-- Inline Create Modals --}}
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
            <flux:textarea wire:model="newTargetAudienceDescription" :label="__('Beschreibung (optional)')" :placeholder="__('z.B. Konservativer Entscheider...')" rows="3" />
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
                <flux:text class="mt-2">{{ __('Dieser Glaubenssatz wird dauerhaft gespeichert.') }}</flux:text>
            </div>
            <flux:textarea wire:model="newBeliefText" :label="__('Glaubenssatz')" :placeholder="__('z.B. Viele haben erlebt, dass...')" rows="3" required />
            <div class="flex">
                <flux:spacer />
                <flux:button type="submit" variant="primary">{{ __('Erstellen') }}</flux:button>
            </div>
        </form>
    </flux:modal>
</div>
