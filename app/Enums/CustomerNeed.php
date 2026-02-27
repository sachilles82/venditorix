<?php

namespace App\Enums;

enum CustomerNeed: string
{
    case Profit = 'profit';
    case Sicherheit = 'sicherheit';
    case Komfort = 'komfort';
    case Ansehen = 'ansehen';
    case Freude = 'freude';

    public function label(): string
    {
        return match ($this) {
            self::Profit => 'Profit',
            self::Sicherheit => 'Sicherheit',
            self::Komfort => 'Komfort',
            self::Ansehen => 'Ansehen',
            self::Freude => 'Freude',
        };
    }

    public function description(): string
    {
        return match ($this) {
            self::Profit => 'Was bringt mir das finanziell?',
            self::Sicherheit => 'Kann ich dem vertrauen? Bin ich abgesichert?',
            self::Komfort => 'Wie einfach und bequem ist das?',
            self::Ansehen => 'Was denken andere ueber mich?',
            self::Freude => 'Fuehlt sich das richtig und gut an?',
        };
    }

    public function promptHint(): string
    {
        return match ($this) {
            self::Profit => 'Der C-Teil soll in Richtung "rechnet sich" / "lohnt sich unterm Strich" / "Aufpreis zahlt sich aus" zeigen. Keine Akademik — sprich wie ein Kunde, der sein Geld zusammenhaelt.',
            self::Sicherheit => 'Der C-Teil soll in Richtung "ruhig im Kopf" / "keine boesen Ueberraschungen" / "weiss woran man ist" zeigen. Keine Akademik — sprich wie jemand, der nachts gut schlafen will.',
            self::Komfort => 'Der C-Teil soll in Richtung "laeuft einfach" / "weniger Aufwand" / "muss man sich nicht drum kuemmern" zeigen. Keine Akademik — sprich wie jemand, der es bequem haben will.',
            self::Ansehen => 'Der C-Teil soll in Richtung "kann man herzeigen" / "steckt was dahinter" / "gut dastehen" zeigen. Keine Akademik — sprich wie jemand, der stolz sein will.',
            self::Freude => 'Der C-Teil soll in Richtung "macht einfach Spass" / "freut man sich drauf" / "gutes Gefuehl dabei" zeigen. Keine Akademik — sprich wie jemand, der sich freuen will.',
        };
    }
}
