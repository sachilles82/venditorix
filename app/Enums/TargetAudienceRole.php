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
}
