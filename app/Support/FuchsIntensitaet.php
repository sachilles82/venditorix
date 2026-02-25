<?php

namespace App\Support;

use InvalidArgumentException;

class FuchsIntensitaet
{
    /**
     * @var array<int, array{label: string, nominalisierungs_dichte: float, kamera_regel_schaerfe: float, forced_nominalisierungen: array<int, string>, additional_forbidden: array<int, string>, prompt_directive: string}>
     */
    private const LEVELS = [
        1 => [
            'label' => 'Standard-KI',
            'nominalisierungs_dichte' => 0.1,
            'kamera_regel_schaerfe' => 0.3,
            'forced_nominalisierungen' => [],
            'additional_forbidden' => [],
            'prompt_directive' => 'Natuerliche Alltagssprache. A+B+C+D Schema einhalten. Keine besonderen Anforderungen an Wortwahl.',
        ],
        2 => [
            'label' => 'Aufmerksamer Fuchs',
            'nominalisierungs_dichte' => 0.3,
            'kamera_regel_schaerfe' => 0.5,
            'forced_nominalisierungen' => [],
            'additional_forbidden' => [],
            'prompt_directive' => 'Bewusster Einsatz von Abstraktions-Lift in Teil C. Vermeide konkrete Zahlen und Features. Beginne, abstrakte Werte-Begriffe einzusetzen.',
        ],
        3 => [
            'label' => 'Strategie-Fuchs',
            'nominalisierungs_dichte' => 0.5,
            'kamera_regel_schaerfe' => 0.6,
            'forced_nominalisierungen' => ['Souveraenitaet', 'Klarheit', 'Handlungsfaehigkeit'],
            'additional_forbidden' => [],
            'prompt_directive' => "Aktiver Einsatz von Erickson'schen Nominalisierungen (Souveraenitaet, Klarheit, Handlungsfaehigkeit). Anti-Akademik-Filter greift voll. Jeder C-Teil muss den Dritter-Person-Test bestehen.",
        ],
        4 => [
            'label' => 'Meister-Fuchs',
            'nominalisierungs_dichte' => 0.7,
            'kamera_regel_schaerfe' => 0.8,
            'forced_nominalisierungen' => ['Souveraenitaet', 'Klarheit', 'Handlungsfaehigkeit', 'Planungssicherheit', 'Werthaltigkeit'],
            'additional_forbidden' => ['Loesung', 'Angebot', 'Ergebnis', 'Vorteil', 'Nutzen', 'Massnahme', 'Zusammenarbeit'],
            'prompt_directive' => "Verschaerfter Wortwahl-Filter: Neben Berater-Sprech sind auch 'mittelgute' Woerter verboten (Loesung, Angebot, Ergebnis → ersetze durch Nominalisierungen). Erickson'sche Satzmuster in Teil B Pflicht. Nutze 'Schulterschluss' oder 'Interessens-Gleichlauf' statt 'Zusammenarbeit'.",
        ],
        5 => [
            'label' => 'Radikaler Fuchs',
            'nominalisierungs_dichte' => 0.9,
            'kamera_regel_schaerfe' => 1.0,
            'forced_nominalisierungen' => ['Souveraenitaet', 'Klarheit', 'Handlungsfaehigkeit', 'Planungssicherheit', 'Werthaltigkeit', 'Bestaendigkeit', 'Markt-Dominanz'],
            'additional_forbidden' => ['Loesung', 'Angebot', 'Ergebnis', 'Vorteil', 'Nutzen', 'Massnahme', 'Zusammenarbeit', 'Moeglichkeit', 'Verbesserung', 'Unterstuetzung', 'Betreuung', 'Leistung', 'Qualitaet', 'Erfolg', 'Zukunft'],
            'prompt_directive' => "Maximale psychologische Verdichtung. Fast jedes Substantiv wird zur Erickson'schen Nominalisierung. Teil C muss auf philosophischem Niveau unbestreitbar sein — PHILOSOPHISCHER ABSTRAKTIONS-CHECK: 'Koennte dieser Satz in einem Philosophie-Buch stehen?' Kamera-Regel extrem: NUR unerwartete, filmbare Bilder in Teil B. Verbot von JEDEM abstrakten Begriff in Teil B. Nutze 'Markt-Dominanz' statt 'Erfolg', 'Bestaendigkeit' statt 'Zukunft'.",
        ],
    ];

    public static function forLevel(int $level): IntensityProfile
    {
        if (! isset(self::LEVELS[$level])) {
            throw new InvalidArgumentException("Fuchs-Intensitaet Level {$level} existiert nicht. Erlaubt: 1-5.");
        }

        $data = self::LEVELS[$level];

        return new IntensityProfile(
            level: $level,
            label: $data['label'],
            nominalisierungsDichte: $data['nominalisierungs_dichte'],
            kameraRegelSchaerfe: $data['kamera_regel_schaerfe'],
            forcedNominalisierungen: $data['forced_nominalisierungen'],
            additionalForbidden: $data['additional_forbidden'],
            promptDirective: $data['prompt_directive'],
        );
    }

    /**
     * Gibt alle Level-Labels zurueck (fuer Wizard-UI).
     *
     * @return array<int, string>
     */
    public static function labels(): array
    {
        return array_map(fn (array $data) => $data['label'], self::LEVELS);
    }
}
