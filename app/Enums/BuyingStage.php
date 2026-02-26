<?php

namespace App\Enums;

enum BuyingStage: string
{
    case Erstinformation = 'erstinformation';
    case Vergleich = 'vergleich';
    case Evaluation = 'evaluation';
    case Entscheidung = 'entscheidung';
    case Bestandskunde = 'bestandskunde';

    public function label(): string
    {
        return match ($this) {
            self::Erstinformation => 'Erstinformation',
            self::Vergleich => 'Vergleichsphase',
            self::Evaluation => 'Konkrete Evaluation',
            self::Entscheidung => 'Kurz vor Entscheidung',
            self::Bestandskunde => 'Bestandskunde / Erneuerung',
        };
    }
}
