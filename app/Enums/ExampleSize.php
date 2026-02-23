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
            self::Kurz => <<<'SIZE'
            ## Laengen-Vorgabe: KURZ (Einzeiler)
            Jede Wirklichkeit ist ein einziger praegnanter Satz.
            - Teil A: 1-2 Woerter Startsequenz
            - Teil B: 1 kurzer Halbsatz
            - Teil C: Kompakter Kern (max 10 Woerter)
            - Teil D: 1 Wort Bestaetigungstag (IMMER kurz — der Ball muss sofort beim Kunden landen)
            Gut fuer: Telefonakquise, schnelle Gespraeche, Einstieg.
            Bei Reframing: Knapper Interessens-Gleichlauf in einem Halbsatz.
            SIZE,
            self::Mittel => <<<'SIZE'
            ## Laengen-Vorgabe: MITTEL (Standard)
            Jede Wirklichkeit besteht aus 2-3 Saetzen.
            - Teil A: 2-4 Woerter Startsequenz
            - Teil B: 1-2 Saetze, emotionale Szene (narrative Tiefe fliesst hierhin)
            - Teil C: Ausformuliert (15-25 Woerter, die Transformations-Logik fliesst hierhin)
            - Teil D: Max 4 Woerter Bestaetigungstag (IMMER kurz — praeziser Klick-Moment)
            Gut fuer: Standard-Verkaufsgespraeche, Ersttermine.
            Bei Reframing: Vollstaendiger Interessens-Gleichlauf mit Begruendung.
            SIZE,
            self::Lang => <<<'SIZE'
            ## Laengen-Vorgabe: LANG (Mini-Geschichte)
            Jede Wirklichkeit besteht aus 3-5 Saetzen mit vollem Erzaehlbogen.
            WICHTIG: Die Struktur bleibt kybernetisch — Einladen (A), Aufbauen (B), Transformieren (C), Bestaetigen (D).
            Auch bei langen Wirklichkeiten KEIN Monolog — ein Yes-Set lebt von Resonanz!
            - Teil A: 3-6 Woerter Startsequenz
            - Teil B: Mehrsaetzige narrative Szene (hier fliesst die narrative Tiefe — die emotionale Szene aufbauen)
            - Teil C: Vollstaendiges Reframing-Szenario (30+ Woerter, hier fliesst die Transformations-Logik)
            - Teil D: Max 4 Woerter Bestaetigungstag (IMMER kurz und knackig — der Ball landet sofort beim Kunden)
            Gut fuer: ausfuehrliche Beratungsgespraeche, sensible Themen.
            Bei Reframing: Vollstaendige Ehrlichkeits-Argumentation mit logischem Beweis in C, aber D bleibt ein praeziser Klick-Moment.
            SIZE,
        };
    }
}
