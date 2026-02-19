<?php

namespace App\Enums;

enum Formality: string
{
    case Sie = 'sie';
    case Du = 'du';

    public function label(): string
    {
        return match ($this) {
            self::Sie => 'Sie (formell)',
            self::Du => 'Du (informell)',
        };
    }

    public function promptInstruction(): string
    {
        return match ($this) {
            self::Sie => 'Verwende ausschliesslich die Sie-Form. Sprich den Kunden mit "Sie" und "Ihnen" an.',
            self::Du => 'Verwende ausschliesslich die Du-Form. Sprich den Kunden mit "du" und "dir" an.',
        };
    }
}
