<?php

namespace App\Enums;

enum BenchmarkResultStatus: string
{
    case Pending = 'pending';
    case Running = 'running';
    case Completed = 'completed';
    case Failed = 'failed';
    case Error = 'error';

    public function label(): string
    {
        return match ($this) {
            self::Pending => 'Ausstehend',
            self::Running => 'Läuft',
            self::Completed => 'Abgeschlossen',
            self::Failed => 'Fehlgeschlagen',
            self::Error => 'Fehler',
        };
    }

    public function color(): string
    {
        return match ($this) {
            self::Pending => 'zinc',
            self::Running => 'amber',
            self::Completed => 'green',
            self::Failed => 'red',
            self::Error => 'red',
        };
    }
}
