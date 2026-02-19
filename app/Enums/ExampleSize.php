<?php

namespace App\Enums;

enum ExampleSize: string
{
    case Kurz = 'kurz';
    case Mittel = 'mittel';
    case Lang = 'lang';

    public function label(): string
    {
        return match ($this) {
            self::Kurz => 'Kurz',
            self::Mittel => 'Mittel',
            self::Lang => 'Lang',
        };
    }

    public function description(): string
    {
        return match ($this) {
            self::Kurz => 'Prägnanter Einzeiler — Telefonakquise',
            self::Mittel => 'Kompakter Absatz — Standard-Verkaufsgespräche',
            self::Lang => 'Volle Mini-Geschichte — ausführliche Beratung',
        };
    }

    public function promptInstruction(): string
    {
        return match ($this) {
            self::Kurz => 'Jede Wirklichkeit ist ein einziger praegnanter Satz (max 2 Zeilen). Knapp, direkt, auf den Punkt. Gut fuer: Telefonakquise, schnelle Gespraeche, Einstieg.',
            self::Mittel => 'Jede Wirklichkeit besteht aus 2-3 Saetzen. Etwas mehr emotionaler Kontext, aber noch kompakt. Gut fuer: Standard-Verkaufsgespraeche, Ersttermine.',
            self::Lang => 'Jede Wirklichkeit besteht aus 3-5 Saetzen mit vollem Erzaehlbogen. Baue ein Szenario auf, das den Kunden emotional mitnimmt. Gut fuer: ausfuehrliche Beratungsgespraeche, sensible Themen.',
        };
    }
}
