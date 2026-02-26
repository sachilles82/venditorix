<?php

namespace App\Enums;

enum EvidenceLevel: string
{
    case Beobachtet = 'beobachtet';
    case Wahrscheinlich = 'wahrscheinlich';
    case Annahme = 'annahme';

    public function label(): string
    {
        return match ($this) {
            self::Beobachtet => 'Beobachtet',
            self::Wahrscheinlich => 'Wahrscheinlich',
            self::Annahme => 'Annahme',
        };
    }

    public function color(): string
    {
        return match ($this) {
            self::Beobachtet => 'green',
            self::Wahrscheinlich => 'yellow',
            self::Annahme => 'orange',
        };
    }

    public function tailwindClasses(): string
    {
        return match ($this) {
            self::Beobachtet => 'bg-green-500/15 text-green-700 dark:text-green-400 border-green-500/25',
            self::Wahrscheinlich => 'bg-yellow-500/15 text-yellow-700 dark:text-yellow-400 border-yellow-500/25',
            self::Annahme => 'bg-orange-500/15 text-orange-700 dark:text-orange-400 border-orange-500/25',
        };
    }
}
