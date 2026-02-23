<?php

namespace App\Enums;

enum PsychologicalLayer: string
{
    case Environment = 'environment';
    case Experience = 'experience';
    case Values = 'values';

    public function label(): string
    {
        return match ($this) {
            self::Environment => 'Umwelt',
            self::Experience => 'Erfahrung',
            self::Values => 'Werte',
        };
    }

    public function icon(): string
    {
        return match ($this) {
            self::Environment => "\u{1F30D}",
            self::Experience => "\u{1F6E0}",
            self::Values => "\u{2764}",
        };
    }

    public function promptDescription(): string
    {
        return match ($this) {
            self::Environment => 'Fokus: Markt-Realitaeten, aeussere Umstaende. Leichtes Ja — der Kunde stimmt muehelos zu.',
            self::Experience => 'Fokus: Branchen-Erlebnisse, persoenliche Erfahrungen. Tieferes Ja — der Kunde erkennt sich wieder.',
            self::Values => 'Fokus: Sicherheit, Interessens-Gleichlauf, innere Werte. Verbindendes Ja — emotionale Bruecke.',
        };
    }
}
