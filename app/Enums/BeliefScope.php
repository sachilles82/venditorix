<?php

namespace App\Enums;

enum BeliefScope: string
{
    case General = 'general';
    case Industry = 'industry';
    case Product = 'product';

    public function label(): string
    {
        return match ($this) {
            self::General => 'Allgemein',
            self::Industry => 'Branchenspezifisch',
            self::Product => 'Produktspezifisch',
        };
    }
}
