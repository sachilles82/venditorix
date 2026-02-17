<div class="mx-auto max-w-2xl">
    {{-- Breadcrumbs --}}
    <flux:breadcrumbs class="mb-6">
        <flux:breadcrumbs.item :href="route('scripts.index')" wire:navigate>{{ __('Meine Scripts') }}</flux:breadcrumbs.item>
        <flux:breadcrumbs.item>{{ __('Neues Script') }}</flux:breadcrumbs.item>
    </flux:breadcrumbs>

    {{-- Page Header --}}
    <flux:heading size="xl">{{ __('Neues Verkaufsscript erstellen') }}</flux:heading>
    <flux:text class="mt-2">{{ __('Geben Sie die Basisdaten ein. Die KI generiert daraus Ihr personalisiertes Verkaufsscript.') }}</flux:text>

    {{-- Info Callout --}}
    <flux:callout variant="secondary" icon="sparkles" class="mt-6">
        <flux:callout.heading>{{ __('KI-gestuetzte Generierung') }}</flux:callout.heading>
        <flux:callout.text>{{ __('Basierend auf Ihren Angaben wird die KI einen vollstaendigen Gespraechsleitfaden fuer die Aufwaermphase erstellen. Sie koennen die einzelnen Bausteine danach individuell anpassen.') }}</flux:callout.text>
    </flux:callout>

    {{-- Form --}}
    <flux:card class="mt-8 space-y-6">
        <form wire:submit="generate" class="space-y-6">
            <flux:heading size="lg">{{ __('Script-Details') }}</flux:heading>

            <flux:input
                wire:model="name"
                :label="__('Script-Name')"
                :placeholder="__('z.B. Mein Versicherungs-Script')"
                icon="document-text"
                required
            />

            <flux:separator />

            <flux:heading size="sm">{{ __('Branche & Produkt') }}</flux:heading>

            <div class="grid gap-6 sm:grid-cols-2">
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

            <flux:separator />

            <flux:heading size="sm">{{ __('Kundenbedenken') }}</flux:heading>

            <flux:textarea
                wire:model="customerConcerns"
                :label="__('Typische Vorurteile & Bedenken der Zielgruppe')"
                :description="__('Ein Bedenken pro Zeile eingeben.')"
                :placeholder="__('Verkaeufer wollen nur Provision') . "\n" . __('Zu teuer') . "\n" . __('Brauche ich nicht')"
                rows="5"
                required
            />

            <flux:separator />

            <div class="flex items-center justify-between">
                <flux:button :href="route('scripts.index')" variant="ghost" wire:navigate icon="arrow-left">
                    {{ __('Abbrechen') }}
                </flux:button>

                <flux:button variant="primary" type="submit" icon="sparkles">
                    <span wire:loading.remove wire:target="generate">{{ __('Script generieren') }}</span>
                    <span wire:loading wire:target="generate">{{ __('Wird erstellt...') }}</span>
                </flux:button>
            </div>
        </form>
    </flux:card>
</div>
