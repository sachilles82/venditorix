<?php

namespace Database\Seeders;

use App\Models\EmpathyMap;
use Illuminate\Database\Seeder;

class EmpathyMapSeeder extends Seeder
{
    public function run(): void
    {
        foreach ($this->templates() as $template) {
            EmpathyMap::updateOrCreate(
                ['template_key' => $template['template_key']],
                $template,
            );
        }
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function templates(): array
    {
        return [
            [
                'template_key' => 'skeptisch-privat',
                'user_id' => null,
                'is_template' => true,
                'name' => 'Skeptischer Privatkunde',
                'persona_name' => 'Skeptischer Privatkunde',
                'age_range' => '35–55, verantwortungsbewusst',
                'product' => 'Neuwagen / größere Anschaffung',
                'market' => 'B2C / Automobil',
                'buying_stage' => 'vergleich',
                'data_sources' => null,
                'trust' => 2,
                'price_focus' => 4,
                'risk_aversion' => 5,
                'advice_need' => 4,
                'sees' => [
                    ['text' => 'viele ähnliche Angebote', 'evidence' => 'annahme'],
                    ['text' => 'aggressive Werbeversprechen', 'evidence' => 'annahme'],
                    ['text' => 'starken Wettbewerbsvergleich', 'evidence' => 'annahme'],
                    ['text' => 'Bewertungen und Sterne', 'evidence' => 'annahme'],
                ],
                'hears' => [
                    ['text' => 'Freunde warnen vor Fehlkäufen', 'evidence' => 'annahme'],
                    ['text' => 'Verkäufer übertreiben oft', 'evidence' => 'annahme'],
                    ['text' => 'man sollte hart verhandeln', 'evidence' => 'annahme'],
                    ['text' => 'Online-Bewertungen beeinflussen stark', 'evidence' => 'annahme'],
                ],
                'says_does' => [
                    ['text' => 'vergleicht lange', 'evidence' => 'annahme'],
                    ['text' => 'stellt viele Detailfragen', 'evidence' => 'annahme'],
                    ['text' => 'will Bedenkzeit', 'evidence' => 'annahme'],
                    ['text' => 'vermeidet zu schnelle Zusagen', 'evidence' => 'annahme'],
                ],
                'thinks_feels' => [
                    ['text' => 'ich will keinen Fehler machen', 'evidence' => 'annahme'],
                    ['text' => 'ich will nicht über den Tisch gezogen werden', 'evidence' => 'annahme'],
                    ['text' => 'ich brauche Sicherheit', 'evidence' => 'annahme'],
                    ['text' => 'ich will später nichts bereuen', 'evidence' => 'annahme'],
                ],
                'pains' => [
                    ['text' => 'Angst vor Fehlentscheidung', 'evidence' => 'annahme', 'priority' => 1],
                    ['text' => 'Misstrauen gegenüber Verkäufern', 'evidence' => 'annahme', 'priority' => 2],
                    ['text' => 'zu wenig Transparenz', 'evidence' => 'annahme', 'priority' => 3],
                    ['text' => 'unsichere Folgekosten', 'evidence' => 'annahme', 'priority' => 4],
                ],
                'gains' => [
                    ['text' => 'Sicherheit und Transparenz', 'evidence' => 'annahme', 'priority' => 1],
                    ['text' => 'klare und faire Entscheidung', 'evidence' => 'annahme', 'priority' => 2],
                    ['text' => 'gutes Gefühl nach dem Kauf', 'evidence' => 'annahme', 'priority' => 3],
                    ['text' => 'langfristiger Nutzen', 'evidence' => 'annahme', 'priority' => 4],
                ],
                'barriers' => [],
                'decision_criteria' => [],
                'custom_notes' => 'Reagiert schlecht auf Druck. Vertrauen entsteht durch Ehrlichkeit, Vergleichbarkeit und nachvollziehbare Argumente.',
                'generated_summary' => null,
                'ai_analysis' => null,
            ],
            [
                'template_key' => 'preisfokus-privat',
                'user_id' => null,
                'is_template' => true,
                'name' => 'Preisfokussierter Käufer',
                'persona_name' => 'Preisfokussierter Käufer',
                'age_range' => '25–45, budgetbewusst',
                'product' => 'Anschaffung mit Kostenfokus',
                'market' => 'B2C',
                'buying_stage' => 'evaluation',
                'data_sources' => null,
                'trust' => 3,
                'price_focus' => 5,
                'risk_aversion' => 4,
                'advice_need' => 3,
                'sees' => [
                    ['text' => 'Rabattaktionen und Bundles', 'evidence' => 'annahme'],
                    ['text' => 'steigende Preise', 'evidence' => 'annahme'],
                    ['text' => 'viele ähnliche Angebote', 'evidence' => 'annahme'],
                ],
                'hears' => [
                    ['text' => 'das günstigste Angebot reicht', 'evidence' => 'annahme'],
                    ['text' => 'man sollte hart verhandeln', 'evidence' => 'annahme'],
                    ['text' => 'Online-Bewertungen beeinflussen stark', 'evidence' => 'annahme'],
                ],
                'says_does' => [
                    ['text' => 'verhandelt stark über Preis', 'evidence' => 'annahme'],
                    ['text' => 'vergleicht lange', 'evidence' => 'annahme'],
                    ['text' => 'liest Bewertungen vor dem Kauf', 'evidence' => 'annahme'],
                ],
                'thinks_feels' => [
                    ['text' => 'ich möchte die beste Entscheidung', 'evidence' => 'annahme'],
                    ['text' => 'ich will Aufwand vermeiden', 'evidence' => 'annahme'],
                ],
                'pains' => [
                    ['text' => 'zu hohe Gesamtkosten', 'evidence' => 'annahme', 'priority' => 1],
                    ['text' => 'Zeitverlust durch Vergleich', 'evidence' => 'annahme', 'priority' => 2],
                    ['text' => 'unsichere Folgekosten', 'evidence' => 'annahme', 'priority' => 3],
                ],
                'gains' => [
                    ['text' => 'gutes Preis-Leistungs-Verhältnis', 'evidence' => 'annahme', 'priority' => 1],
                    ['text' => 'schnelle Orientierung', 'evidence' => 'annahme', 'priority' => 2],
                    ['text' => 'klare und faire Entscheidung', 'evidence' => 'annahme', 'priority' => 3],
                ],
                'barriers' => [],
                'decision_criteria' => [],
                'custom_notes' => 'Kauft nicht automatisch das Billigste, sondern das scheinbar vernünftigste Gesamtpaket.',
                'generated_summary' => null,
                'ai_analysis' => null,
            ],
            [
                'template_key' => 'qualitaet-privat',
                'user_id' => null,
                'is_template' => true,
                'name' => 'Qualitätsorientierter Käufer',
                'persona_name' => 'Qualitätsorientierter Käufer',
                'age_range' => '30–60, anspruchsvoll',
                'product' => 'Hochwertiges Produkt / Premium-Angebot',
                'market' => 'B2C',
                'buying_stage' => 'evaluation',
                'data_sources' => null,
                'trust' => 3,
                'price_focus' => 2,
                'risk_aversion' => 4,
                'advice_need' => 4,
                'sees' => [
                    ['text' => 'komplizierte Produktwelten', 'evidence' => 'annahme'],
                    ['text' => 'starken Wettbewerbsvergleich', 'evidence' => 'annahme'],
                    ['text' => 'Bewertungen und Sterne', 'evidence' => 'annahme'],
                ],
                'hears' => [
                    ['text' => 'Qualität zahlt sich aus', 'evidence' => 'annahme'],
                    ['text' => 'Expertenmeinungen sind wichtig', 'evidence' => 'annahme'],
                    ['text' => 'Service nach dem Kauf zählt', 'evidence' => 'annahme'],
                ],
                'says_does' => [
                    ['text' => 'stellt viele Detailfragen', 'evidence' => 'annahme'],
                    ['text' => 'fragt nach Referenzen', 'evidence' => 'annahme'],
                    ['text' => 'sucht eine zweite Meinung', 'evidence' => 'annahme'],
                ],
                'thinks_feels' => [
                    ['text' => 'ich möchte die beste Entscheidung', 'evidence' => 'annahme'],
                    ['text' => 'ich brauche Sicherheit', 'evidence' => 'annahme'],
                    ['text' => 'ich möchte kompetent wirken', 'evidence' => 'annahme'],
                ],
                'pains' => [
                    ['text' => 'zu wenig Transparenz', 'evidence' => 'annahme', 'priority' => 1],
                    ['text' => 'komplizierter Entscheidungsprozess', 'evidence' => 'annahme', 'priority' => 2],
                    ['text' => 'schlechte Erfahrungen aus der Vergangenheit', 'evidence' => 'annahme', 'priority' => 3],
                ],
                'gains' => [
                    ['text' => 'langfristiger Nutzen', 'evidence' => 'annahme', 'priority' => 1],
                    ['text' => 'verlässlicher Partner', 'evidence' => 'annahme', 'priority' => 2],
                    ['text' => 'gutes Gefühl nach dem Kauf', 'evidence' => 'annahme', 'priority' => 3],
                ],
                'barriers' => [],
                'decision_criteria' => [],
                'custom_notes' => 'Lässt sich durch Qualität, Belege und Seriosität überzeugen – nicht durch künstliche Verknappung.',
                'generated_summary' => null,
                'ai_analysis' => null,
            ],
            [
                'template_key' => 'b2b-einkauf',
                'user_id' => null,
                'is_template' => true,
                'name' => 'B2B Einkaufsleiter',
                'persona_name' => 'B2B Einkaufsleiter',
                'age_range' => '35–55, KPI-getrieben',
                'product' => 'B2B Lösung / Dienstleistung / Software',
                'market' => 'B2B',
                'buying_stage' => 'evaluation',
                'data_sources' => null,
                'trust' => 3,
                'price_focus' => 4,
                'risk_aversion' => 5,
                'advice_need' => 4,
                'sees' => [
                    ['text' => 'viele ähnliche Angebote', 'evidence' => 'annahme'],
                    ['text' => 'starken Wettbewerbsvergleich', 'evidence' => 'annahme'],
                    ['text' => 'komplizierte Produktwelten', 'evidence' => 'annahme'],
                ],
                'hears' => [
                    ['text' => 'Expertenmeinungen sind wichtig', 'evidence' => 'annahme'],
                    ['text' => 'Service nach dem Kauf zählt', 'evidence' => 'annahme'],
                    ['text' => 'Qualität zahlt sich aus', 'evidence' => 'annahme'],
                ],
                'says_does' => [
                    ['text' => 'fragt nach Referenzen', 'evidence' => 'annahme'],
                    ['text' => 'stellt viele Detailfragen', 'evidence' => 'annahme'],
                    ['text' => 'vergleicht lange', 'evidence' => 'annahme'],
                    ['text' => 'sucht eine zweite Meinung', 'evidence' => 'annahme'],
                ],
                'thinks_feels' => [
                    ['text' => 'ich will keinen Fehler machen', 'evidence' => 'annahme'],
                    ['text' => 'ich brauche Sicherheit', 'evidence' => 'annahme'],
                    ['text' => 'ich möchte kompetent wirken', 'evidence' => 'annahme'],
                ],
                'pains' => [
                    ['text' => 'Angst vor Fehlentscheidung', 'evidence' => 'annahme', 'priority' => 1],
                    ['text' => 'komplizierter Entscheidungsprozess', 'evidence' => 'annahme', 'priority' => 2],
                    ['text' => 'zu wenig Transparenz', 'evidence' => 'annahme', 'priority' => 3],
                ],
                'gains' => [
                    ['text' => 'verlässlicher Partner', 'evidence' => 'annahme', 'priority' => 1],
                    ['text' => 'Sicherheit und Transparenz', 'evidence' => 'annahme', 'priority' => 2],
                    ['text' => 'langfristiger Nutzen', 'evidence' => 'annahme', 'priority' => 3],
                ],
                'barriers' => [],
                'decision_criteria' => [],
                'custom_notes' => 'Muss intern Entscheidungen rechtfertigen. Braucht belastbare Beweise, Risikoreduktion und saubere Vergleichbarkeit.',
                'generated_summary' => null,
                'ai_analysis' => null,
            ],
            [
                'template_key' => 'geschaeftsfuehrer-kmu',
                'user_id' => null,
                'is_template' => true,
                'name' => 'Geschäftsführer KMU',
                'persona_name' => 'Geschäftsführer KMU',
                'age_range' => '40–60, unter Zeitdruck',
                'product' => 'Lösung mit direktem Business-Nutzen',
                'market' => 'B2B',
                'buying_stage' => 'entscheidung',
                'data_sources' => null,
                'trust' => 3,
                'price_focus' => 3,
                'risk_aversion' => 4,
                'advice_need' => 2,
                'sees' => [
                    ['text' => 'steigende Preise', 'evidence' => 'annahme'],
                    ['text' => 'starken Wettbewerbsvergleich', 'evidence' => 'annahme'],
                    ['text' => 'komplizierte Produktwelten', 'evidence' => 'annahme'],
                ],
                'hears' => [
                    ['text' => 'Service nach dem Kauf zählt', 'evidence' => 'annahme'],
                    ['text' => 'Qualität zahlt sich aus', 'evidence' => 'annahme'],
                ],
                'says_does' => [
                    ['text' => 'stellt viele Detailfragen', 'evidence' => 'annahme'],
                    ['text' => 'vermeidet zu schnelle Zusagen', 'evidence' => 'annahme'],
                ],
                'thinks_feels' => [
                    ['text' => 'ich will Aufwand vermeiden', 'evidence' => 'annahme'],
                    ['text' => 'ich brauche Sicherheit', 'evidence' => 'annahme'],
                    ['text' => 'ich möchte die beste Entscheidung', 'evidence' => 'annahme'],
                ],
                'pains' => [
                    ['text' => 'Zeitverlust durch Vergleich', 'evidence' => 'annahme', 'priority' => 1],
                    ['text' => 'zu wenig Transparenz', 'evidence' => 'annahme', 'priority' => 2],
                    ['text' => 'komplizierter Entscheidungsprozess', 'evidence' => 'annahme', 'priority' => 3],
                ],
                'gains' => [
                    ['text' => 'spürbare Entlastung', 'evidence' => 'annahme', 'priority' => 1],
                    ['text' => 'verlässlicher Partner', 'evidence' => 'annahme', 'priority' => 2],
                    ['text' => 'schnelle Orientierung', 'evidence' => 'annahme', 'priority' => 3],
                ],
                'barriers' => [],
                'decision_criteria' => [],
                'custom_notes' => 'Will schnelle Klarheit, keine unnötige Komplexität und einen Anbieter, der Verantwortung übernimmt.',
                'generated_summary' => null,
                'ai_analysis' => null,
            ],
            [
                'template_key' => 'early-adopter',
                'user_id' => null,
                'is_template' => true,
                'name' => 'Early Adopter / Innovator',
                'persona_name' => 'Early Adopter / Innovator',
                'age_range' => '25–45, offen für Neues',
                'product' => 'Neue Technologie / innovatives Angebot',
                'market' => 'B2C oder B2B',
                'buying_stage' => 'erstinformation',
                'data_sources' => null,
                'trust' => 4,
                'price_focus' => 2,
                'risk_aversion' => 2,
                'advice_need' => 2,
                'sees' => [
                    ['text' => 'aggressive Werbeversprechen', 'evidence' => 'annahme'],
                    ['text' => 'komplizierte Produktwelten', 'evidence' => 'annahme'],
                    ['text' => 'Freunde mit Alternativen', 'evidence' => 'annahme'],
                ],
                'hears' => [
                    ['text' => 'Expertenmeinungen sind wichtig', 'evidence' => 'annahme'],
                    ['text' => 'Qualität zahlt sich aus', 'evidence' => 'annahme'],
                ],
                'says_does' => [
                    ['text' => 'liest Bewertungen vor dem Kauf', 'evidence' => 'annahme'],
                    ['text' => 'sucht eine zweite Meinung', 'evidence' => 'annahme'],
                ],
                'thinks_feels' => [
                    ['text' => 'ich möchte die beste Entscheidung', 'evidence' => 'annahme'],
                    ['text' => 'ich möchte kompetent wirken', 'evidence' => 'annahme'],
                ],
                'pains' => [
                    ['text' => 'zu wenig Transparenz', 'evidence' => 'annahme', 'priority' => 1],
                    ['text' => 'komplizierter Entscheidungsprozess', 'evidence' => 'annahme', 'priority' => 2],
                ],
                'gains' => [
                    ['text' => 'langfristiger Nutzen', 'evidence' => 'annahme', 'priority' => 1],
                    ['text' => 'spürbare Entlastung', 'evidence' => 'annahme', 'priority' => 2],
                    ['text' => 'gutes Gefühl nach dem Kauf', 'evidence' => 'annahme', 'priority' => 3],
                ],
                'barriers' => [],
                'decision_criteria' => [],
                'custom_notes' => 'Ist offen für Innovation, erwartet aber ein starkes Nutzenbild und glaubwürdige Differenzierung.',
                'generated_summary' => null,
                'ai_analysis' => null,
            ],
        ];
    }
}
