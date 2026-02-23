<?php

namespace App\Enums;

enum SalesTone: string
{
    case Balanced = 'balanced';
    case Analytical = 'analytical';
    case Direct = 'direct';
    case Empathetic = 'empathetic';

    public function label(): string
    {
        return match ($this) {
            self::Balanced => 'Ausgewogen',
            self::Analytical => 'Analytisch',
            self::Direct => 'Direkt',
            self::Empathetic => 'Empathisch',
        };
    }

    public function description(): string
    {
        return match ($this) {
            self::Balanced => 'Vielseitig einsetzbar',
            self::Analytical => 'Eulen-Fuchs: faktenbasiert, sachlich, logisch argumentierend',
            self::Direct => 'Jagd-Fuchs: zielorientiert, klar, handlungsorientiert',
            self::Empathetic => 'Schmuser-Fuchs: einfuehlsam, verbindend, beziehungsorientiert',
        };
    }

    public function promptInstruction(): string
    {
        return match ($this) {
            self::Balanced => 'Tonalitaet: Ausgewogen. Nutze eine Mischung aus allen verfuegbaren Startsequenzen. Variiere frei zwischen sachlich und emotional.',
            self::Analytical => 'Tonalitaet: Analytisch (Eulen-Fuchs). Bevorzuge sachliche, faktenbasierte Startsequenzen. Argumentiere logisch. Vermeide zu emotionale Formulierungen.',
            self::Direct => 'Tonalitaet: Direkt (Jagd-Fuchs). Komme schnell auf den Punkt. Kurze, klare Saetze. Bevorzuge direkte Startsequenzen wie "Vermutlich", "Wahrscheinlich", "Sie brauchen".',
            self::Empathetic => 'Tonalitaet: Empathisch (Schmuser-Fuchs). Bevorzuge einfuehlsame Startsequenzen. Baue emotionale Bruecken. Nutze Gefuehls-Formulierungen wie "Haben Sie nicht manchmal das Gefuehl", "Kann es sein".',
        };
    }

    /**
     * @return array<string, ExampleSize>
     */
    public function rhythmMap(): array
    {
        return match ($this) {
            self::Direct => [
                PsychologicalLayer::Environment->value => ExampleSize::Kurz,
                PsychologicalLayer::Experience->value => ExampleSize::Kurz,
                PsychologicalLayer::Values->value => ExampleSize::Kurz,
            ],
            self::Balanced => [
                PsychologicalLayer::Environment->value => ExampleSize::Mittel,
                PsychologicalLayer::Experience->value => ExampleSize::Kurz,
                PsychologicalLayer::Values->value => ExampleSize::Lang,
            ],
            self::Empathetic => [
                PsychologicalLayer::Environment->value => ExampleSize::Lang,
                PsychologicalLayer::Experience->value => ExampleSize::Mittel,
                PsychologicalLayer::Values->value => ExampleSize::Lang,
            ],
            self::Analytical => [
                PsychologicalLayer::Environment->value => ExampleSize::Mittel,
                PsychologicalLayer::Experience->value => ExampleSize::Mittel,
                PsychologicalLayer::Values->value => ExampleSize::Lang,
            ],
        };
    }

    public function fuchsName(): string
    {
        return match ($this) {
            self::Direct => 'Fuchssprung',
            self::Balanced => 'Faehrtenleser',
            self::Empathetic => 'Goldener Bau',
            self::Analytical => 'Zahlenleser',
        };
    }
}
