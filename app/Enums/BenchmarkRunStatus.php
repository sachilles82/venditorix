<?php

namespace App\Enums;

enum BenchmarkRunStatus: string
{
    case Pending = 'pending';
    case Running = 'running';
    case Completed = 'completed';
    case Failed = 'failed';

    public function label(): string
    {
        return match ($this) {
            self::Pending => 'Ausstehend',
            self::Running => 'Läuft',
            self::Completed => 'Abgeschlossen',
            self::Failed => 'Fehlgeschlagen',
        };
    }

    public function color(): string
    {
        return match ($this) {
            self::Pending => 'zinc',
            self::Running => 'amber',
            self::Completed => 'green',
            self::Failed => 'red',
        };
    }
}
