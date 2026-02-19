<?php

namespace App\Enums;

enum TargetAudienceRole: string
{
    case Entscheider = 'entscheider';
    case Beeinflusser = 'beeinflusser';
    case Nutzer = 'nutzer';

    public function label(): string
    {
        return match ($this) {
            self::Entscheider => 'Entscheider',
            self::Beeinflusser => 'Beeinflusser',
            self::Nutzer => 'Nutzer',
        };
    }

    public function description(): string
    {
        return match ($this) {
            self::Entscheider => 'trifft die finale Kaufentscheidung und kontrolliert das Budget',
            self::Beeinflusser => 'beeinflusst die Kaufentscheidung, hat aber nicht das letzte Wort',
            self::Nutzer => 'nutzt das Produkt/die Dienstleistung im Alltag, entscheidet aber nicht ueber den Kauf',
        };
    }
}
