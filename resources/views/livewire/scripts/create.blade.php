<div class="mx-auto max-w-2xl">
    <flux:heading size="xl">{{ __('Neues Verkaufsscript erstellen') }}</flux:heading>
    <flux:text class="mt-2">{{ __('Geben Sie die Basisdaten ein. Die KI generiert daraus Ihr personalisiertes Verkaufsscript.') }}</flux:text>

    <form wire:submit="generate" class="mt-8 space-y-6">
        <flux:input
            wire:model="name"
            :label="__('Script-Name')"
            :placeholder="__('z.B. Mein Versicherungs-Script')"
            required
        />

        <flux:input
            wire:model="industry"
            :label="__('Branche')"
            :placeholder="__('z.B. Versicherung, Immobilien, Automotive')"
            required
        />

        <flux:input
            wire:model="product"
            :label="__('Produkt / Dienstleistung')"
            :placeholder="__('z.B. Lebensversicherung, Einbauküchen')"
            required
        />

        <flux:input
            wire:model="targetAudience"
            :label="__('Zielgruppe')"
            :placeholder="__('z.B. Privatpersonen 30-50, KMU-Geschäftsführer')"
            required
        />

        <flux:textarea
            wire:model="customerConcerns"
            :label="__('Kundenbedenken / Vorurteile')"
            :placeholder="__('Ein Bedenken pro Zeile, z.B.:') . '\n' . __('Verkäufer wollen nur Provision') . '\n' . __('Zu teuer') . '\n' . __('Brauche ich nicht')"
            rows="5"
            required
        />

        <div class="flex items-center gap-4">
            <flux:button variant="primary" type="submit" wire:loading.attr="disabled">
                <span wire:loading.remove>{{ __('Script generieren') }}</span>
                <span wire:loading>{{ __('Wird erstellt...') }}</span>
            </flux:button>

            <flux:button :href="route('scripts.index')" variant="ghost" wire:navigate>
                {{ __('Abbrechen') }}
            </flux:button>
        </div>
    </form>
</div>
