<?php

namespace App\Enums;

enum SpeechType: string
{
    // Telefon
    case TermineNeukunden = 'termine-neukunden';
    case WeiterempfehlungenHolen = 'weiterempfehlungen-holen';
    case WeiterempfehlungenTerminieren = 'weiterempfehlungen-terminieren';
    case AnfragenTerminieren = 'anfragen-terminieren';
    case AngeboteVerfolgen = 'angebote-verfolgen';
    case ZusatzQuerverkauf = 'zusatz-querverkauf';
    case StornosHeilen = 'stornos-heilen';

    // POS
    case VerkaufsleitfadenPos = 'verkaufsleitfaden-pos';
    case VerkaufsleitfadenKundenbesuch = 'verkaufsleitfaden-kundenbesuch';
    case VerkaufsleitfadenMesse = 'verkaufsleitfaden-messe';

    public function category(): string
    {
        return match ($this) {
            self::TermineNeukunden,
            self::WeiterempfehlungenHolen,
            self::WeiterempfehlungenTerminieren,
            self::AnfragenTerminieren,
            self::AngeboteVerfolgen,
            self::ZusatzQuerverkauf,
            self::StornosHeilen => 'telefon',

            self::VerkaufsleitfadenPos,
            self::VerkaufsleitfadenKundenbesuch,
            self::VerkaufsleitfadenMesse => 'pos',
        };
    }

    public function label(): string
    {
        return match ($this) {
            self::TermineNeukunden => 'Termine mit neuen Kunden abmachen',
            self::WeiterempfehlungenHolen => 'Weiterempfehlungen holen',
            self::WeiterempfehlungenTerminieren => 'Weiterempfehlungen terminieren',
            self::AnfragenTerminieren => 'Eingehende Anfragen terminieren',
            self::AngeboteVerfolgen => 'Angebote verfolgen und zum Abschluss fuehren',
            self::ZusatzQuerverkauf => 'Termine fuer Zusatz- und Querverkaeufe abmachen',
            self::StornosHeilen => 'Stornos, Kuendigungen und Reklamationen heilen',
            self::VerkaufsleitfadenPos => 'Verkaufsleitfaden POS',
            self::VerkaufsleitfadenKundenbesuch => 'Verkaufsleitfaden Kundenbesuch',
            self::VerkaufsleitfadenMesse => 'Verkaufsleitfaden Messe & Veranstaltungen',
        };
    }

    public function categoryLabel(): string
    {
        return match ($this->category()) {
            'telefon' => 'Telefon (Ferngespraech, Kunde kann jederzeit auflegen)',
            'pos' => 'POS (Persoenliches Gespraech vor Ort, direkter Kontakt)',
        };
    }

    /** @return array<int, self> */
    public static function forCategory(string $category): array
    {
        return array_values(array_filter(
            self::cases(),
            fn (self $case) => $case->category() === $category,
        ));
    }
}
