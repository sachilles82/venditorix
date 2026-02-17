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
                    <flux:input
                        wire:model="industry"
                        :label="__('Branche')"
                        :placeholder="__('z.B. Versicherung')"
                        icon="building-office-2"
                        required
                    />

                    <flux:input
                        wire:model="product"
                        :label="__('Produkt / Dienstleistung')"
                        :placeholder="__('z.B. Lebensversicherung')"
                        icon="cube"
                        required
                    />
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

        {{-- Section 3: Customer Concerns --}}
        <flux:card class="space-y-1">
            <div class="flex items-center gap-3">
                <span class="flex size-7 shrink-0 items-center justify-center rounded-lg bg-zinc-900 text-xs font-bold text-white dark:bg-zinc-100 dark:text-zinc-900">3</span>
                <flux:heading size="lg">{{ __('Kundenbedenken') }}</flux:heading>
            </div>
            <flux:text class="mb-4 pl-10">{{ __('Typische Einwaende helfen der KI, passende Gegenargumente zu entwickeln.') }}</flux:text>

            <div class="pl-10">
                <flux:textarea
                    wire:model="customerConcerns"
                    label="{{ __('Typische Vorurteile & Bedenken der Zielgruppe') }}"
                    description="{{ __('Ein Bedenken pro Zeile eingeben.') }}"
                    placeholder="{{ __('Verkaeufer wollen nur Provision') }}&#10;{{ __('Zu teuer') }}&#10;{{ __('Brauche ich nicht') }}"
                    rows="5"
                    required
                />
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
</div>
