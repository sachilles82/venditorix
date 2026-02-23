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
            self::Sie => 'Schreibe alle Ausgaben konsequent in der Sie-Form (Sie, Ihnen, Ihr). '
                .'Achte auf grammatikalische Korrektheit in allen Kasus (Nominativ, Dativ, Akkusativ). '
                .'Wechsle unter keinen Umstaenden zur Du-Form.',
            self::Du => 'Schreibe alle Ausgaben konsequent in der Du-Form (du, dir, dein). '
                .'Achte auf grammatikalische Korrektheit in allen Kasus (Nominativ, Dativ, Akkusativ). '
                .'Wechsle unter keinen Umstaenden zur Sie-Form. '
                .'Hinweis: Referenzbeispiele im Prompt koennen in Sie-Form vorliegen — generiere trotzdem ausschliesslich in Du-Form.',
        };
    }
}
