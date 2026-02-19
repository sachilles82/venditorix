<?php

namespace App\Enums;

enum AgeGroup: string
{
    case From18To29 = '18-29';
    case From30To39 = '30-39';
    case From40To49 = '40-49';
    case From50To59 = '50-59';
    case From60Plus = '60+';

    public function label(): string
    {
        return match ($this) {
            self::From18To29 => '18–29 Jahre',
            self::From30To39 => '30–39 Jahre',
            self::From40To49 => '40–49 Jahre',
            self::From50To59 => '50–59 Jahre',
            self::From60Plus => '60+ Jahre',
        };
    }
}
