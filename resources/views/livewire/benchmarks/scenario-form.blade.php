<div>
    {{-- Breadcrumbs --}}
    <flux:breadcrumbs class="mb-6">
        <flux:breadcrumbs.item :href="route('benchmarks.index')" wire:navigate>{{ __('Benchmarks') }}</flux:breadcrumbs.item>
        <flux:breadcrumbs.item :href="route('benchmarks.create')" wire:navigate>{{ __('Neuer Benchmark') }}</flux:breadcrumbs.item>
        <flux:breadcrumbs.item>
            @if($scenarioMode === 'edit')
                {{ __('Szenario bearbeiten') }}
            @elseif($scenarioMode === 'copy')
                {{ __('Szenario kopieren') }}
            @else
                {{ __('Neues Szenario') }}
            @endif
        </flux:breadcrumbs.item>
    </flux:breadcrumbs>

    {{-- Page Header --}}
    <div class="flex items-start gap-4">
        <div class="flex size-12 shrink-0 items-center justify-center rounded-xl bg-zinc-900 dark:bg-zinc-100">
            <flux:icon.document-text class="size-6 text-white dark:text-zinc-900" />
        </div>
        <div class="min-w-0">
            <flux:heading size="xl">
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
    </div>

    <flux:separator class="my-6" />

    {{-- Main Form --}}
    <form wire:submit="saveScenario" class="space-y-8">
        {{-- Name --}}
        <flux:fieldset>
            <flux:legend>{{ __('Szenario-Name') }}</flux:legend>
            <flux:input
                wire:model="scenarioName"
                :placeholder="__('z.B. Versicherung — Skeptischer GF')"
                required
            />
        </flux:fieldset>

        {{-- Gespraechsart & Leitfaden --}}
        <flux:fieldset>
            <flux:legend>{{ __('Gespraechsart & Leitfaden') }}</flux:legend>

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
        </flux:fieldset>

        {{-- Branche & Produkt --}}
        <flux:fieldset>
            <flux:legend>{{ __('Branche & Produkt') }}</flux:legend>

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
        </flux:fieldset>

        {{-- Zielgruppe & Stimmung --}}
        <flux:fieldset>
            <flux:legend>{{ __('Zielgruppe & Stimmung') }}</flux:legend>

            <div class="space-y-3">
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
        </flux:fieldset>

        {{-- Empathy Map --}}
        <flux:fieldset>
            <flux:legend>{{ __('Empathy Map') }}</flux:legend>

            <div class="space-y-3">
                <flux:select
                    wire:model.live="empathyMapId"
                    variant="listbox"
                    :label="__('Kunden-Persona')"
                    :placeholder="__('Empathy Map waehlen...')"
                    required
                >
                    @foreach($this->empathyMaps as $map)
                        <flux:select.option :value="$map->id">{{ $map->name }} ({{ $map->persona_name }})</flux:select.option>
                    @endforeach
                </flux:select>
                <flux:error name="empathyMapId" />

                @if($this->kernelPreview)
                    <div class="rounded-lg border border-zinc-200 bg-zinc-50 p-4 dark:border-zinc-700 dark:bg-zinc-800/50">
                        <flux:heading size="sm" class="mb-2">{{ __('Kernel-Vorschau') }}</flux:heading>
                        <div class="grid gap-2 text-sm text-zinc-600 dark:text-zinc-400">
                            @if($this->kernelPreview['fears'])
                                <div>
                                    <span class="font-medium text-zinc-700 dark:text-zinc-300">{{ __('Fears:') }}</span>
                                    {{ implode(', ', $this->kernelPreview['fears']) }}
                                </div>
                            @endif
                            @if($this->kernelPreview['longings'])
                                <div>
                                    <span class="font-medium text-zinc-700 dark:text-zinc-300">{{ __('Longings:') }}</span>
                                    {{ implode(', ', $this->kernelPreview['longings']) }}
                                </div>
                            @endif
                            <div>
                                <span class="font-medium text-zinc-700 dark:text-zinc-300">{{ __('Mirror Tokens:') }}</span>
                                {{ count($this->kernelPreview['mirrorTokens']) }} {{ __('Tokens') }}
                            </div>
                            @if($this->kernelPreview['throughline'])
                                <div>
                                    <span class="font-medium text-zinc-700 dark:text-zinc-300">{{ __('Throughline:') }}</span>
                                    {{ $this->kernelPreview['throughline'] }}
                                </div>
                            @endif
                        </div>
                    </div>
                @endif

                @if($scenarioMode === 'edit' && $this->kernelPreview)
                    <flux:button
                        type="button"
                        wire:click="rebuildKernel"
                        wire:loading.attr="disabled"
                        variant="subtle"
                        size="sm"
                        icon="arrow-path"
                    >
                        <span wire:loading.remove wire:target="rebuildKernel">{{ __('Kernel neu bauen') }}</span>
                        <span wire:loading wire:target="rebuildKernel">{{ __('Baut Kernel...') }}</span>
                    </flux:button>
                @endif
            </div>
        </flux:fieldset>

        {{-- Verkaufs-Tonalitaet --}}
        <flux:fieldset>
            <flux:legend>{{ __('Verkaufs-Tonalitaet') }}</flux:legend>

            <flux:radio.group wire:model="salesTone" :label="__('Tonalitaet')" variant="cards" class="flex-wrap">
                @foreach(\App\Enums\SalesTone::cases() as $tone)
                    <flux:radio :value="$tone->value" :label="$tone->label()" :description="$tone->description()" />
                @endforeach
            </flux:radio.group>
        </flux:fieldset>

        {{-- Grundbeduerfnis --}}
        <flux:fieldset>
            <flux:legend>{{ __('Grundbeduerfnis') }}</flux:legend>
            <flux:text class="mb-3">{{ __('Optional: Welches Grundbeduerfnis soll der Agent ansprechen? Wenn leer, leitet der Agent es automatisch ab.') }}</flux:text>

            <flux:select
                wire:model="customerNeed"
                :label="__('Grundbeduerfnis')"
                :placeholder="__('Agent entscheidet automatisch')"
            >
                @foreach(\App\Enums\CustomerNeed::cases() as $need)
                    <flux:select.option :value="$need->value">{{ $need->label() }} — {{ $need->description() }}</flux:select.option>
                @endforeach
            </flux:select>
        </flux:fieldset>

        {{-- Glaubenssaetze --}}
        <flux:fieldset>
            <flux:legend>{{ __('Glaubenssaetze') }}</flux:legend>

            <div class="space-y-3">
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
        </flux:fieldset>

        {{-- Fuchs-Intensitaet --}}
        <flux:fieldset>
            <flux:legend>{{ __('Fuchs-Intensitaet') }}</flux:legend>
            <flux:text class="mb-3">{{ __('Psychologische Verdichtung der generierten Texte.') }}</flux:text>

            <flux:select wire:model="fuchsIntensity" :label="__('Intensitaetsstufe')">
                @foreach(\App\Support\FuchsIntensitaet::labels() as $level => $label)
                    <flux:select.option :value="$level">Level {{ $level }}: {{ $label }}</flux:select.option>
                @endforeach
            </flux:select>
        </flux:fieldset>

        {{-- Generierungseinstellungen --}}
        <flux:fieldset>
            <flux:legend>{{ __('Generierungseinstellungen') }}</flux:legend>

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
        </flux:fieldset>

        {{-- Footer --}}
        <div class="flex items-center justify-between border-t border-zinc-200 pt-6 dark:border-zinc-700">
            <div>
                @if($scenarioMode === 'edit' && $this->editingScenario && ! $this->editingScenario->is_seeded)
                    <flux:button
                        size="sm"
                        variant="danger"
                        icon="trash"
                        x-on:click="$flux.modal('delete-scenario-confirm').show()"
                    >
                        {{ __('Loeschen') }}
                    </flux:button>
                @endif
            </div>
            <div class="flex items-center gap-4">
                <flux:button variant="ghost" :href="route('benchmarks.create')" wire:navigate>
                    {{ __('Abbrechen') }}
                </flux:button>
                <flux:button type="submit" variant="primary" icon="check">
                    {{ __('Speichern') }}
                </flux:button>
            </div>
        </div>
    </form>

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
</div>
