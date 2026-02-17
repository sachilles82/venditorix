<?php

namespace App\Enums;

enum ScriptStatus: string
{
    case Draft = 'draft';
    case Generating = 'generating';
    case Complete = 'complete';
    case Error = 'error';

    public function label(): string
    {
        return match ($this) {
            self::Draft => 'Entwurf',
            self::Generating => 'Wird generiert',
            self::Complete => 'Fertig',
            self::Error => 'Fehler',
        };
    }
}
