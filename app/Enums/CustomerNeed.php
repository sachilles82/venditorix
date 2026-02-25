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
            self::Profit => 'Der Kunde denkt in ROI, Ersparnis, Gewinn. Der C-Teil sollte Werthaltigkeit, Rendite oder wirtschaftlichen Mehrwert als Naturgesetz formulieren.',
            self::Sicherheit => 'Der Kunde sucht Absicherung, Verlaesslichkeit, Kontrolle. Der C-Teil sollte Planungssicherheit, Vertrauen oder Stabilitaet als Naturgesetz formulieren.',
            self::Komfort => 'Der Kunde will Einfachheit, Entlastung, weniger Komplexitaet. Der C-Teil sollte Leichtigkeit, Klarheit oder Reduktion auf das Wesentliche als Naturgesetz formulieren.',
            self::Ansehen => 'Der Kunde achtet auf Status, Reputation, Anerkennung. Der C-Teil sollte Souveraenitaet, Vorreiterschaft oder Handlungsfaehigkeit als Naturgesetz formulieren.',
            self::Freude => 'Der Kunde sucht ein gutes Gefuehl, Begeisterung, emotionale Resonanz. Der C-Teil sollte Lebensqualitaet, Erfuellung oder innere Stimmigkeit als Naturgesetz formulieren.',
        };
    }
}
