<?php

namespace App\Enums;

enum StageStatus: string
{
    case Pending = 'pending';
    case Generating = 'generating';
    case Generated = 'generated';
    case Edited = 'edited';

    public function label(): string
    {
        return match ($this) {
            self::Pending => 'Ausstehend',
            self::Generating => 'Wird generiert',
            self::Generated => 'Generiert',
            self::Edited => 'Bearbeitet',
        };
    }

    public function color(): string
    {
        return match ($this) {
            self::Pending => 'zinc',
            self::Generating => 'amber',
            self::Generated => 'green',
            self::Edited => 'blue',
        };
    }
}
