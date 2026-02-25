<?php

namespace App\Support;

use App\Enums\PsychologicalLayer;

class EbenenResonanz
{
    /**
     * @var array<string, array{tonalitaet: string, leit_impuls: string, max_words_per_sentence: int, marker_words: array<int, string>, forbidden_words: array<int, string>}>
     */
    private const PROFILES = [
        'environment' => [
            'tonalitaet' => 'Der distanzierte Beobachter. Kuehl, sachlich, beilaeufig. Kurze Saetze (Staccato). Keine Wir-Botschaften, kein emotionales Einschleimen.',
            'leit_impuls' => 'Was ist im Markt fuer jeden sichtbar?',
            'max_words_per_sentence' => 12,
            'marker_words' => [
                'Man sieht', 'Der Markt', 'Branche', 'zeigt sich',
                'Trend', 'Man kennt das', 'Es ist kein Geheimnis', 'Beobachtungen',
            ],
            'forbidden_words' => [
                'Herzblut', 'Verbundenheit', 'gemeinsam', 'wir', 'Partnerschaft', 'Seele',
            ],
        ],
        'experience' => [
            'tonalitaet' => 'Der pragmatische Macher. Narrativ, detailliert, bewegungsorientiert. Mittellange Saetze. Handlungsverben dominieren.',
            'leit_impuls' => 'Was passiert konkret im Arbeitsalltag?',
            'max_words_per_sentence' => 20,
            'marker_words' => [
                'anpacken', 'laufen', 'erledigen', 'machen', 'greifen', 'bauen', 'Ablauf',
            ],
            'forbidden_words' => [
                'Der Markt zeigt', 'Statistisch', 'Trend',
            ],
        ],
        'values' => [
            'tonalitaet' => "Der weise Verbuendete. Getragen, emotional verbindend, Wir-Form. Fliessende, laengere Saetze. Werte-Begriffe und Erickson'sche Nominalisierungen.",
            'leit_impuls' => 'Was bedeutet das fuer die Identitaet/Souveraenitaet des Kunden?',
            'max_words_per_sentence' => 25,
            'marker_words' => [
                'Souveraenitaet', 'Freiheit', 'Vertrauen', 'Sicherheit', 'gemeinsam',
            ],
            'forbidden_words' => [
                'Man sieht', 'sachlich', 'nuechterner Blick',
            ],
        ],
    ];

    public static function forLayer(PsychologicalLayer $layer): EbenenProfil
    {
        $data = self::PROFILES[$layer->value];

        return new EbenenProfil(
            tonalitaet: $data['tonalitaet'],
            leitImpuls: $data['leit_impuls'],
            maxWordsPerSentence: $data['max_words_per_sentence'],
            markerWords: $data['marker_words'],
            forbiddenWords: $data['forbidden_words'],
        );
    }

    public static function promptFragment(PsychologicalLayer $layer): string
    {
        $profil = self::forLayer($layer);
        $markers = implode(', ', array_map(fn (string $w) => '"'.$w.'"', $profil->markerWords));
        $forbidden = implode(', ', array_map(fn (string $w) => '"'.$w.'"', $profil->forbiddenWords));
        $modus = match ($layer) {
            PsychologicalLayer::Environment => 'DISTANZ-MODUS',
            PsychologicalLayer::Experience => 'AKTIV-MODUS',
            PsychologicalLayer::Values => 'RESONANZ-MODUS',
        };

        $sicherheitsPacing = match ($layer) {
            PsychologicalLayer::Environment => 'SICHERHEITS-PACING: Adressierung im B-Teil NUR mit "man", "die Branche", "in der Branche". KEINE "Sie"- oder "Ihr"-Ansprache im B-Teil.',
            PsychologicalLayer::Experience => 'SICHERHEITS-PACING: "Sie kennen das vielleicht" und "Sie haben sicher auch schon" sind erlaubt. Mischung aus "man" und "Sie".',
            PsychologicalLayer::Values => 'SICHERHEITS-PACING: Direkte, warme "Sie"-Ansprache. Persoenlich und verbindend.',
        };

        return <<<PROMPT
        ### {$layer->label()} ({$modus})
        - Tonalitaet: {$profil->tonalitaet}
        - Leit-Impuls: "{$profil->leitImpuls}"
        - Satzbau: Maximal ca. {$profil->maxWordsPerSentence} Woerter pro Satz.
        - Anker-Begriffe (bevorzugt verwenden): {$markers}
        - VERBOTEN auf dieser Ebene: {$forbidden}
        - {$sicherheitsPacing}
        PROMPT;
    }

    public static function allLayersPrompt(): string
    {
        $fragments = [];
        foreach (PsychologicalLayer::cases() as $layer) {
            $fragments[] = self::promptFragment($layer);
        }

        $profiles = implode("\n\n", $fragments);

        return <<<PROMPT
        ## EBENEN-KALIBRIERUNG — Die 3-Ebenen-Resonanz (PFLICHT)

        Jede Wirklichkeit operiert auf einer anderen psychologischen Tiefe.
        Der Tonfall MUSS sich mit jeder Ebene veraendern — von eiskalt (Umwelt) ueber pragmatisch (Prozess) zu feurig warm (Werte).

        WARNUNG: Die KI neigt dazu, alle Bloecke gleich klingen zu lassen (Homogenisierung).
        Das ist ein SCHWERER FEHLER! Der Kunde muss das Gefaelle SPUEREN.
        Wenn Block 1 schon "Herzblut" enthaelt oder Block 3 zu sachlich ist, ist die gesamte Kette wertlos.

        {$profiles}

        ### KONTRAST-PFLICHT:
        Block 1 und Block 3 muessen sich wie zwei verschiedene Personen anhoeren.
        Block 1 = Der kuehle Analyst auf dem Podium.
        Block 3 = Der vertraute Mentor beim Kamingespraech.
        Wenn du den Unterschied beim Lesen nicht HOERST, schreibe um!
        PROMPT;
    }

    /**
     * Baut das Regex-Pattern fuer die programmatische Pruefung verbotener Woerter auf einer Ebene.
     */
    public static function forbiddenWordsPattern(PsychologicalLayer $layer): string
    {
        $profil = self::forLayer($layer);
        $escaped = array_map(
            fn (string $term) => preg_quote($term, '/'),
            $profil->forbiddenWords,
        );

        return '/('.implode('|', $escaped).')/ui';
    }
}
