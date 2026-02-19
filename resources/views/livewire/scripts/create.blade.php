<div class="mx-auto max-w-2xl">
    {{-- Breadcrumbs --}}
    <flux:breadcrumbs class="mb-6">
        <flux:breadcrumbs.item :href="route('scripts.index')" wire:navigate icon="home" />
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
        <flux:card class="space-y-1">
            <div class="flex items-center gap-3">
                <span class="flex size-7 shrink-0 items-center justify-center rounded-lg bg-zinc-900 text-xs font-bold text-white dark:bg-zinc-100 dark:text-zinc-900">1</span>
                <flux:heading size="lg">{{ __('Script benennen') }}</flux:heading>
            </div>
            <flux:text class="mb-4 pl-10">{{ __('Waehlen Sie einen aussagekraeftigen Namen fuer Ihr Script.') }}</flux:text>

            <div class="pl-10">
                <flux:input
                    wire:model="name"
                    :label="__('Script-Name')"
                    :placeholder="__('z.B. Mein Versicherungs-Script')"
                    icon="document-text"
                    required
                />
            </div>
        </flux:card>

        {{-- Section 2: Industry & Product --}}
        <flux:card class="space-y-1">
            <div class="flex items-center gap-3">
                <span class="flex size-7 shrink-0 items-center justify-center rounded-lg bg-zinc-900 text-xs font-bold text-white dark:bg-zinc-100 dark:text-zinc-900">2</span>
                <flux:heading size="lg">{{ __('Branche & Produkt') }}</flux:heading>
            </div>
            <flux:text class="mb-4 pl-10">{{ __('Definieren Sie den Kontext fuer Ihr Verkaufsgespraech.') }}</flux:text>

            <div class="space-y-4 pl-10">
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

                <flux:input
                    wire:model="targetAudience"
                    :label="__('Zielgruppe')"
                    :placeholder="__('z.B. Privatpersonen 30-50, KMU-Geschaeftsfuehrer')"
                    icon="users"
                    required
                />
            </div>
        </flux:card>

        {{-- Section 3: Glaubenssaetze / Beliefs --}}
        <flux:card class="space-y-1">
            <div class="flex items-center gap-3">
                <span class="flex size-7 shrink-0 items-center justify-center rounded-lg bg-zinc-900 text-xs font-bold text-white dark:bg-zinc-100 dark:text-zinc-900">3</span>
                <flux:heading size="lg">{{ __('Glaubenssaetze') }}</flux:heading>
            </div>
            <flux:text class="mb-4 pl-10">{{ __('Waehlen Sie typische Bedenken und Vorurteile aus, die Ihre Kunden haben.') }}</flux:text>

            <div class="space-y-5 pl-10">
                {{-- General Beliefs --}}
                <div>
                    <flux:label>{{ __('Allgemeine Verkaufer-Vorbehalte') }}</flux:label>
                    <div class="mt-2 flex flex-wrap gap-2">
                        @foreach($this->generalBeliefs as $belief)
                            <button
                                type="button"
                                wire:click="toggleBelief({{ $belief->id }})"
                                @class([
                                    'inline-flex items-center rounded-full px-3 py-1.5 text-sm font-medium transition-all duration-150 cursor-pointer',
                                    'bg-zinc-900 text-white dark:bg-zinc-100 dark:text-zinc-900' => in_array($belief->id, $selectedBeliefIds),
                                    'bg-zinc-100 text-zinc-700 hover:bg-zinc-200 dark:bg-zinc-800 dark:text-zinc-300 dark:hover:bg-zinc-700' => ! in_array($belief->id, $selectedBeliefIds),
                                ])
                            >
                                {{ $belief->text }}
                            </button>
                        @endforeach
                        <button
                            type="button"
                            wire:click="$set('newBeliefScope', 'general')"
                            x-on:click="$flux.modal('create-belief').show()"
                            class="inline-flex items-center gap-1 rounded-full border border-dashed border-zinc-300 px-3 py-1.5 text-sm text-zinc-500 transition-colors hover:border-zinc-400 hover:text-zinc-700 dark:border-zinc-600 dark:text-zinc-400 dark:hover:border-zinc-500 dark:hover:text-zinc-300"
                        >
                            <flux:icon.plus class="size-3.5" />
                            {{ __('Eigenen hinzufuegen') }}
                        </button>
                    </div>
                </div>

                {{-- Industry Beliefs --}}
                @if($industryId)
                    <div>
                        <flux:label>{{ __('Branchenspezifisch') }}: {{ $this->industries->firstWhere('id', $industryId)?->name }}</flux:label>
                        <div class="mt-2 flex flex-wrap gap-2">
                            @foreach($this->industryBeliefs as $belief)
                                <button
                                    type="button"
                                    wire:click="toggleBelief({{ $belief->id }})"
                                    @class([
                                        'inline-flex items-center rounded-full px-3 py-1.5 text-sm font-medium transition-all duration-150 cursor-pointer',
                                        'bg-zinc-900 text-white dark:bg-zinc-100 dark:text-zinc-900' => in_array($belief->id, $selectedBeliefIds),
                                        'bg-zinc-100 text-zinc-700 hover:bg-zinc-200 dark:bg-zinc-800 dark:text-zinc-300 dark:hover:bg-zinc-700' => ! in_array($belief->id, $selectedBeliefIds),
                                    ])
                                >
                                    {{ $belief->text }}
                                </button>
                            @endforeach
                            <button
                                type="button"
                                wire:click="$set('newBeliefScope', 'industry')"
                                x-on:click="$flux.modal('create-belief').show()"
                                class="inline-flex items-center gap-1 rounded-full border border-dashed border-zinc-300 px-3 py-1.5 text-sm text-zinc-500 transition-colors hover:border-zinc-400 hover:text-zinc-700 dark:border-zinc-600 dark:text-zinc-400 dark:hover:border-zinc-500 dark:hover:text-zinc-300"
                            >
                                <flux:icon.plus class="size-3.5" />
                                {{ __('Eigenen hinzufuegen') }}
                            </button>
                        </div>
                    </div>
                @endif

                {{-- Product Beliefs --}}
                @if($productId)
                    <div>
                        <flux:label>{{ __('Produktspezifisch') }}: {{ $this->products->firstWhere('id', $productId)?->name }}</flux:label>
                        <div class="mt-2 flex flex-wrap gap-2">
                            @foreach($this->productBeliefs as $belief)
                                <button
                                    type="button"
                                    wire:click="toggleBelief({{ $belief->id }})"
                                    @class([
                                        'inline-flex items-center rounded-full px-3 py-1.5 text-sm font-medium transition-all duration-150 cursor-pointer',
                                        'bg-zinc-900 text-white dark:bg-zinc-100 dark:text-zinc-900' => in_array($belief->id, $selectedBeliefIds),
                                        'bg-zinc-100 text-zinc-700 hover:bg-zinc-200 dark:bg-zinc-800 dark:text-zinc-300 dark:hover:bg-zinc-700' => ! in_array($belief->id, $selectedBeliefIds),
                                    ])
                                >
                                    {{ $belief->text }}
                                </button>
                            @endforeach
                            <button
                                type="button"
                                wire:click="$set('newBeliefScope', 'product')"
                                x-on:click="$flux.modal('create-belief').show()"
                                class="inline-flex items-center gap-1 rounded-full border border-dashed border-zinc-300 px-3 py-1.5 text-sm text-zinc-500 transition-colors hover:border-zinc-400 hover:text-zinc-700 dark:border-zinc-600 dark:text-zinc-400 dark:hover:border-zinc-500 dark:hover:text-zinc-300"
                            >
                                <flux:icon.plus class="size-3.5" />
                                {{ __('Eigenen hinzufuegen') }}
                            </button>
                        </div>
                    </div>
                @endif

                <flux:error name="selectedBeliefIds" />
            </div>
        </flux:card>

        {{-- Section 4: Example Count --}}
        <flux:card class="space-y-1">
            <div class="flex items-center gap-3">
                <span class="flex size-7 shrink-0 items-center justify-center rounded-lg bg-zinc-900 text-xs font-bold text-white dark:bg-zinc-100 dark:text-zinc-900">4</span>
                <flux:heading size="lg">{{ __('Anzahl Wirklichkeiten') }}</flux:heading>
            </div>
            <flux:text class="mb-4 pl-10">{{ __('Wie viele Wirklichkeiten sollen generiert werden?') }}</flux:text>

            <div class="pl-10">
                <flux:select wire:model="exampleCount" :label="__('Wie viele Wirklichkeiten sollen generiert werden?')">
                    <flux:select.option value="2">2</flux:select.option>
                    <flux:select.option value="3">3 ({{ __('Empfohlen') }})</flux:select.option>
                    <flux:select.option value="4">4</flux:select.option>
                </flux:select>
            </div>
        </flux:card>

        {{-- Section 5: Example Size --}}
        <flux:card class="space-y-1">
            <div class="flex items-center gap-3">
                <span class="flex size-7 shrink-0 items-center justify-center rounded-lg bg-zinc-900 text-xs font-bold text-white dark:bg-zinc-100 dark:text-zinc-900">5</span>
                <flux:heading size="lg">{{ __('Ausfuehrlichkeit') }}</flux:heading>
            </div>
            <flux:text class="mb-4 pl-10">{{ __('Wie ausfuehrlich sollen die Wirklichkeiten sein?') }}</flux:text>

            <div class="pl-10">
                <flux:select wire:model="exampleSize" :label="__('Wie ausfuehrlich sollen die Wirklichkeiten sein?')">
                    <flux:select.option value="kurz">{{ __('Praegnanter Einzeiler — Telefonakquise') }}</flux:select.option>
                    <flux:select.option value="mittel">{{ __('Kompakter Absatz — Standard-Verkaufsgespraeche') }} ({{ __('Empfohlen') }})</flux:select.option>
                    <flux:select.option value="lang">{{ __('Volle Mini-Geschichte — ausfuehrliche Beratung') }}</flux:select.option>
                </flux:select>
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
            <flux:textarea wire:model="newBeliefText" :label="__('Glaubenssatz')" :placeholder="__('z.B. Viele haben erlebt, dass...')" rows="3" required />
            <div class="flex">
                <flux:spacer />
                <flux:button type="submit" variant="primary">{{ __('Erstellen') }}</flux:button>
            </div>
        </form>
    </flux:modal>
</div>
