<div class="mx-auto max-w-2xl">
    {{-- Breadcrumbs --}}
    <flux:breadcrumbs class="mb-6">
        <flux:breadcrumbs.item :href="route('scripts.index')" wire:navigate>{{ __('Meine Scripts') }}</flux:breadcrumbs.item>
        <flux:breadcrumbs.item :href="route('scripts.show', $script)" wire:navigate>{{ $script->name }}</flux:breadcrumbs.item>
        <flux:breadcrumbs.item>{{ __('Bearbeiten') }}</flux:breadcrumbs.item>
    </flux:breadcrumbs>

    {{-- Page Header --}}
    <div class="flex items-start gap-4">
        <div class="flex size-12 shrink-0 items-center justify-center rounded-xl bg-zinc-900 dark:bg-zinc-100">
            <flux:icon.pencil-square class="size-6 text-white dark:text-zinc-900" />
        </div>
        <div class="min-w-0 flex-1">
            <flux:heading size="xl">{{ __('Script bearbeiten') }}</flux:heading>
            <flux:text class="mt-1">{{ __('Passen Sie die Basisdaten Ihres Scripts an.') }}</flux:text>
        </div>
    </div>

    <flux:separator class="my-6" />

    {{-- Form --}}
    <form wire:submit="update" class="space-y-8">

        {{-- Section 1: Script Name --}}
        <flux:card>
            <div class="flex items-center gap-3">
                <span class="flex size-7 shrink-0 items-center justify-center rounded-full bg-zinc-900 text-xs font-bold text-white dark:bg-zinc-100 dark:text-zinc-900">1</span>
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
                <span class="flex size-7 shrink-0 items-center justify-center rounded-full bg-zinc-900 text-xs font-bold text-white dark:bg-zinc-100 dark:text-zinc-900">2</span>
                <flux:heading size="lg">{{ __('Leitfaden') }}</flux:heading>
            </div>
            <flux:text class="mt-1 pl-10">{{ __('Der Leitfaden-Typ ist nach der Erstellung fixiert.') }}</flux:text>

            <div class="mt-4 pl-10">
                <flux:callout icon="information-circle">
                    <flux:callout.heading>{{ $script->speech_type->categoryLabel() }}</flux:callout.heading>
                    <flux:callout.text>{{ $script->speech_type->label() }}</flux:callout.text>
                </flux:callout>
            </div>
        </flux:card>

        {{-- Section 3: Industry & Product --}}
        <flux:card>
            <div class="flex items-center gap-3">
                <span class="flex size-7 shrink-0 items-center justify-center rounded-full bg-zinc-900 text-xs font-bold text-white dark:bg-zinc-100 dark:text-zinc-900">3</span>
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
                <span class="flex size-7 shrink-0 items-center justify-center rounded-full bg-zinc-900 text-xs font-bold text-white dark:bg-zinc-100 dark:text-zinc-900">4</span>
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
            </div>
        </flux:card>

        {{-- Section 5: Glaubenssaetze / Beliefs --}}
        <flux:card>
            <div class="flex items-center gap-3">
                <span class="flex size-7 shrink-0 items-center justify-center rounded-full bg-zinc-900 text-xs font-bold text-white dark:bg-zinc-100 dark:text-zinc-900">5</span>
                <flux:heading size="lg">{{ __('Glaubenssaetze') }}</flux:heading>
            </div>
            <flux:text class="mt-1 pl-10">{{ __('Waehlen Sie typische Bedenken und Vorurteile aus, die Ihre Kunden haben.') }}</flux:text>

            <div class="mt-4 space-y-5 pl-10">
                <x-belief-chips
                    :beliefs="$this->generalBeliefs"
                    :selected-belief-ids="$selectedBeliefIds"
                    scope="general"
                    :label="__('Allgemeine Verkaufer-Vorbehalte')"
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
        </flux:card>

        {{-- Section 6: Generation Settings --}}
        <flux:card>
            <div class="flex items-center gap-3">
                <span class="flex size-7 shrink-0 items-center justify-center rounded-full bg-zinc-900 text-xs font-bold text-white dark:bg-zinc-100 dark:text-zinc-900">6</span>
                <flux:heading size="lg">{{ __('Generierungseinstellungen') }}</flux:heading>
            </div>
            <flux:text class="mt-1 pl-10">{{ __('Legen Sie Anzahl und Ausfuehrlichkeit der Wirklichkeiten fest.') }}</flux:text>

            <div class="mt-4 pl-10">
                <div class="grid gap-4 sm:grid-cols-2">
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
        </flux:card>

        {{-- AI Callout --}}
        <flux:callout icon="sparkles" class="!border-amber-200 !bg-amber-50/50 dark:!border-amber-800/50 dark:!bg-amber-950/20">
            <flux:callout.heading>{{ __('Hinweis zu KI-relevanten Feldern') }}</flux:callout.heading>
            <flux:callout.text>{{ __('Aenderungen an Branche, Produkt, Zielgruppe, Glaubenssaetzen, Anrede oder Kundenstimmung koennen eine Neugenerierung der Stufen erfordern.') }}</flux:callout.text>
        </flux:callout>

        {{-- Actions --}}
        <div class="flex items-center justify-between border-t border-zinc-200 pt-6 dark:border-zinc-700">
            <flux:button :href="route('scripts.show', $script)" variant="ghost" wire:navigate icon="arrow-left">
                {{ __('Abbrechen') }}
            </flux:button>

            <flux:button variant="primary" type="submit" icon="check">
                <span wire:loading.remove wire:target="update">{{ __('Aenderungen speichern') }}</span>
                <span wire:loading wire:target="update">{{ __('Wird gespeichert...') }}</span>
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

    <flux:modal name="regenerate-confirm" class="md:w-96">
        <div class="space-y-6">
            <div>
                <flux:heading size="lg">{{ __('Stufen neu generieren?') }}</flux:heading>
                <flux:text class="mt-2">{{ __('Sie haben KI-relevante Einstellungen geaendert. Moechten Sie die generierten Stufen neu generieren lassen?') }}</flux:text>
            </div>
            <div class="flex justify-end gap-3">
                <flux:button variant="ghost" wire:click="skipRegenerateAndRedirect">
                    {{ __('Nein, nur speichern') }}
                </flux:button>
                <flux:button variant="primary" wire:click="regenerateAndRedirect" icon="arrow-path">
                    {{ __('Ja, neu generieren') }}
                </flux:button>
            </div>
        </div>
    </flux:modal>
</div>
