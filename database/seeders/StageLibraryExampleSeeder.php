<?php

namespace Database\Seeders;

use App\Enums\SpeechType;
use App\Models\StageLibraryExample;
use Illuminate\Database\Seeder;

class StageLibraryExampleSeeder extends Seeder
{
    public function run(): void
    {
        StageLibraryExample::query()->where('stage_number', 1)->delete();

        foreach ($this->stage1Examples() as $index => $example) {
            StageLibraryExample::create([
                'stage_number' => 1,
                'speech_type' => SpeechType::VerkaufsleitfadenPos->value,
                'example_number' => $index + 1,
                ...$example,
            ]);
        }
    }

    /**
     * Hochkontrast-Szenarien: 6 examples (2 per psychological layer)
     * distributed across IT, Handwerk, Dienstleistung.
     *
     * Each demonstrates filmbare B-Teil, Abstraktions-Lift C-Teil,
     * and Warum-Kette reasoning. Level-5 examples use word-avoidance.
     *
     * @return array<int, array{example_context: string, block_a: string, block_b: string, block_c: string, block_d: string|null, full_text: string, category: string|null, psychological_layer: string}>
     */
    private function stage1Examples(): array
    {
        $contexts = $this->exampleContexts();

        return [
            // 1 — IT: Environment layer (Cloud/Server-Security)
            // Belief: Kontrollverlust bei Migration
            // Level-5 word-avoidance: "Zukunft" → "Standfestigkeit", "Lösung" → "Klarheit"
            [
                'example_context' => $contexts[1],
                'block_a' => 'Wahrscheinlich',
                'block_b' => 'haben Sie auch schon einmal morgens das Logfile geoeffnet und gesehen, wie IP-Adressen aus unbekannten Regionen im Sekundentakt auftauchen, waehrend der Server-Luefter auf Hochtouren laeuft und am Monitor eine rote Warnung nach der anderen aufblinkt, da',
                'block_c' => 'echte Standfestigkeit erst dann entsteht, wenn klare Strukturen dafuer sorgen, dass man nicht mehr reagieren muss, sondern souveraen steuern kann',
                'block_d' => 'oder?',
                'full_text' => 'Wahrscheinlich haben Sie auch schon einmal morgens das Logfile geoeffnet und gesehen, wie IP-Adressen aus unbekannten Regionen im Sekundentakt auftauchen, waehrend der Server-Luefter auf Hochtouren laeuft und am Monitor eine rote Warnung nach der anderen aufblinkt, da echte Standfestigkeit erst dann entsteht, wenn klare Strukturen dafuer sorgen, dass man nicht mehr reagieren muss, sondern souveraen steuern kann, oder?',
                'category' => 'Vertrauen',
                'psychological_layer' => 'environment',
            ],
            // 2 — IT: Experience layer (IT-Projekt-Erfahrung)
            // Belief: IT-Projekte dauern immer laenger
            [
                'example_context' => $contexts[2],
                'block_a' => 'Vermutlich',
                'block_b' => 'erinnern Sie sich noch gut an diesen Moment, als der Bildschirm schwarz wurde, die Luefter pfiffen und das Telefon pausenlos klingelte, weil nach dem dritten verschobenen Go-Live nichts mehr ging, denn',
                'block_c' => 'wirkliche Kontinuitaet entsteht nur dort, wo jeder einzelne Schritt vorher durchdacht wurde, damit der Betrieb weiterlaeuft, als waere nichts geschehen',
                'block_d' => 'nicht wahr?',
                'full_text' => 'Vermutlich erinnern Sie sich noch gut an diesen Moment, als der Bildschirm schwarz wurde, die Luefter pfiffen und das Telefon pausenlos klingelte, weil nach dem dritten verschobenen Go-Live nichts mehr ging, denn wirkliche Kontinuitaet entsteht nur dort, wo jeder einzelne Schritt vorher durchdacht wurde, damit der Betrieb weiterlaeuft, als waere nichts geschehen, nicht wahr?',
                'category' => 'Erfahrung',
                'psychological_layer' => 'experience',
            ],
            // 3 — Handwerk: Environment layer (Badsanierung/Renovierung)
            // Belief: Handwerker sind unzuverlaessig
            [
                'example_context' => $contexts[3],
                'block_a' => 'Wahrscheinlich',
                'block_b' => 'kennen Sie das auch: Plastikfolie ueber dem Sofa, eine feine Staubschicht auf dem Esstisch und der Nachbar, der ueber den Zaun guckt und fragt, wann es denn endlich fertig wird, da',
                'block_c' => 'echte Planungssicherheit nur dort entsteht, wo jeder Schritt vorher feststeht und man sich auf das verlassen kann, was vereinbart wurde',
                'block_d' => 'oder?',
                'full_text' => 'Wahrscheinlich kennen Sie das auch: Plastikfolie ueber dem Sofa, eine feine Staubschicht auf dem Esstisch und der Nachbar, der ueber den Zaun guckt und fragt, wann es denn endlich fertig wird, da echte Planungssicherheit nur dort entsteht, wo jeder Schritt vorher feststeht und man sich auf das verlassen kann, was vereinbart wurde, oder?',
                'category' => 'Vertrauen',
                'psychological_layer' => 'environment',
            ],
            // 4 — Handwerk: Values layer (Qualitaet vs Preis)
            // Belief: Billig = gut genug
            // Level-5 word-avoidance: "Erfolg" → "Markt-Dominanz", "Lösung" → "Klarheit"
            [
                'example_context' => $contexts[4],
                'block_a' => 'Ich waere ueberhaupt nicht ueberrascht, wenn',
                'block_b' => 'Sie abends nach einem langen Tag einfach nur die Tuer hinter sich schliessen und durchatmen wollen — ohne tropfende Silikonfugen am Waschbecken und ohne knarrende Fliesen unter den Fuessen, weil',
                'block_c' => 'echte Wertbestaendigkeit und Geborgenheit sich darin zeigen, dass der Ort, an dem man sich erholt, mit derselben Sorgfalt behandelt wird, die man selbst hineinsteckt',
                'block_d' => 'sehe ich das richtig?',
                'full_text' => 'Ich waere ueberhaupt nicht ueberrascht, wenn Sie abends nach einem langen Tag einfach nur die Tuer hinter sich schliessen und durchatmen wollen — ohne tropfende Silikonfugen am Waschbecken und ohne knarrende Fliesen unter den Fuessen, weil echte Wertbestaendigkeit und Geborgenheit sich darin zeigen, dass der Ort, an dem man sich erholt, mit derselben Sorgfalt behandelt wird, die man selbst hineinsteckt, sehe ich das richtig?',
                'category' => 'Qualitaet',
                'psychological_layer' => 'values',
            ],
            // 5 — Dienstleistung: Experience layer (Beratung/Coaching)
            // Belief: Berater liefern keine messbaren Ergebnisse
            [
                'example_context' => $contexts[5],
                'block_a' => 'Vermutlich',
                'block_b' => 'haben Sie auch schon erlebt, wie der Beratungsordner im Regal verstaubt, die Empfehlungen nie umgesetzt wurden und Ihr Team am naechsten Montag einfach weitermacht wie vorher, denn',
                'block_c' => 'nachhaltige Veraenderung entsteht nur dort, wo jemand auch nach dem Termin dranbleibt und gemeinsam Schritt fuer Schritt umsetzt',
                'block_d' => 'nicht wahr?',
                'full_text' => 'Vermutlich haben Sie auch schon erlebt, wie der Beratungsordner im Regal verstaubt, die Empfehlungen nie umgesetzt wurden und Ihr Team am naechsten Montag einfach weitermacht wie vorher, denn nachhaltige Veraenderung entsteht nur dort, wo jemand auch nach dem Termin dranbleibt und gemeinsam Schritt fuer Schritt umsetzt, nicht wahr?',
                'category' => 'Erfahrung',
                'psychological_layer' => 'experience',
            ],
            // 6 — Dienstleistung: Values layer (Steuerberatung/Finanz)
            // Belief: Steuerberater sind austauschbar
            // Level-5 word-avoidance: "Erfolg" → "Markt-Dominanz", "Zukunft" → "Standfestigkeit"
            [
                'example_context' => $contexts[6],
                'block_a' => 'Ich waere ueberhaupt nicht ueberrascht, wenn',
                'block_b' => 'Sie als Unternehmer den Moment kennen, in dem Sie den Jahresabschluss durchblaettern, die Zahlenkolonnen verschwimmen und Sie sich fragen, ob Ihr Berater wirklich versteht, worauf es bei Ihrem Betrieb ankommt, weil',
                'block_c' => 'nachhaltiges Vertrauen und echte Markt-Dominanz erst dann entstehen, wenn jemand nicht nur die Paragraphen kennt, sondern auch die unternehmerische Denkweise teilt',
                'block_d' => 'sehe ich das richtig?',
                'full_text' => 'Ich waere ueberhaupt nicht ueberrascht, wenn Sie als Unternehmer den Moment kennen, in dem Sie den Jahresabschluss durchblaettern, die Zahlenkolonnen verschwimmen und Sie sich fragen, ob Ihr Berater wirklich versteht, worauf es bei Ihrem Betrieb ankommt, weil nachhaltiges Vertrauen und echte Markt-Dominanz erst dann entstehen, wenn jemand nicht nur die Paragraphen kennt, sondern auch die unternehmerische Denkweise teilt, sehe ich das richtig?',
                'category' => 'Partnerschaft',
                'psychological_layer' => 'values',
            ],
        ];
    }

    /** @return array<int, string> */
    private function exampleContexts(): array
    {
        return [
            // 1 — IT: Cloud/Server-Security (Environment)
            1 => implode("\n", [
                '- Branche: IT-Dienstleistung / Cloud-Infrastruktur',
                '- Produkt/Dienstleistung: Managed-Cloud-Security',
                '- Produktbeschreibung: Ganzheitliche Cloud-Sicherheitsarchitektur mit Echtzeit-Monitoring fuer mittelstaendische Unternehmen',
                '- Gespraechstyp: Verkaufsleitfaden POS',
                '- Gespraechskategorie: POS (Persoenliches Gespraech vor Ort, direkter Kontakt)',
                '- Anrede: Sie (formell)',
                '- Emotionaler Zustand: Skeptisch',
                '- Zielgruppe: IT-Leiter Mittelstand',
                '- Rolle: Entscheider (trifft die finale Kaufentscheidung und kontrolliert das Budget)',
                '- Altersgruppe: 40-49',
                '',
                'Beliefs:',
                'Umwelt: "Bei der Cloud-Migration verliert man die Kontrolle ueber die eigenen Daten"',
                'Reframe-Logik: "Strukturierte Uebergaenge schaffen operative Souveraenitaet statt Abhaengigkeit."',
                '',
                'Allgemeine Verkaufer-Vorbehalte:',
                '1. Man hat schon schlechte Erfahrungen mit IT-Anbietern gemacht',
                '',
                'Branchenspezifische Kundenbedenken (IT-Dienstleistung):',
                '1. Cloud-Anbieter versprechen Sicherheit die sie nicht halten koennen',
                '',
                'Produktspezifische Kundenbedenken (Managed-Cloud-Security):',
                '1. Bei der Migration verliert man die Kontrolle ueber die eigenen Daten',
            ]),
            // 2 — IT: IT-Projekt-Erfahrung (Experience)
            2 => implode("\n", [
                '- Branche: IT-Dienstleistung / Softwareentwicklung',
                '- Produkt/Dienstleistung: ERP-System-Einfuehrung',
                '- Produktbeschreibung: Massgeschneiderte ERP-Implementierung mit Migrations- und Schulungspaket',
                '- Gespraechstyp: Verkaufsleitfaden POS',
                '- Gespraechskategorie: POS (Persoenliches Gespraech vor Ort, direkter Kontakt)',
                '- Anrede: Sie (formell)',
                '- Emotionaler Zustand: Genervt',
                '- Zielgruppe: Geschaeftsfuehrer Mittelstand',
                '- Rolle: Entscheider (trifft die finale Kaufentscheidung und kontrolliert das Budget)',
                '- Altersgruppe: 40-49',
                '',
                'Beliefs:',
                'Erfahrung: "IT-Projekte dauern immer laenger als geplant und sprengen das Budget"',
                'Reframe-Logik: "Wer den Uebergang plant, gewinnt Handlungsfaehigkeit statt Stillstand."',
                '',
                'Allgemeine Verkaufer-Vorbehalte:',
                '1. IT-Dienstleister versprechen viel und liefern wenig',
                '',
                'Branchenspezifische Kundenbedenken (IT-Dienstleistung):',
                '1. IT-Projekte werden immer teurer als geplant',
                '',
                'Produktspezifische Kundenbedenken (ERP-System):',
                '1. ERP-Einfuehrungen legen den ganzen Betrieb lahm',
            ]),
            // 3 — Handwerk: Badsanierung (Environment)
            3 => implode("\n", [
                '- Branche: Handwerk / Sanierung',
                '- Produkt/Dienstleistung: Komplettsanierung Badezimmer',
                '- Produktbeschreibung: Schluesselfertige Badsanierung mit Design-Beratung und Festpreisgarantie',
                '- Gespraechstyp: Verkaufsleitfaden POS',
                '- Gespraechskategorie: POS (Persoenliches Gespraech vor Ort, direkter Kontakt)',
                '- Anrede: Sie (formell)',
                '- Emotionaler Zustand: Genervt',
                '- Zielgruppe: Eigentuemerin Bestandsimmobilie',
                '- Rolle: Entscheider (trifft die finale Kaufentscheidung und kontrolliert das Budget)',
                '- Altersgruppe: 40-49',
                '',
                'Beliefs:',
                'Umwelt: "Handwerker sind unzuverlaessig — sie kommen nie puenktlich und der Preis stimmt am Ende nie"',
                'Reframe-Logik: "Planungssicherheit entsteht durch verbindliche Zusagen mit messbaren Meilensteinen."',
                '',
                'Allgemeine Verkaufer-Vorbehalte:',
                '1. Man weiss nie ob der Preis am Ende stimmt',
                '',
                'Branchenspezifische Kundenbedenken (Handwerk):',
                '1. Handwerker halten selten ihre Termine und Zusagen',
                '',
                'Produktspezifische Kundenbedenken (Badsanierung):',
                '1. Komplettsanierungen sprengen immer den Zeitrahmen und das Budget',
            ]),
            // 4 — Handwerk: Qualitaet vs Preis (Values)
            4 => implode("\n", [
                '- Branche: Handwerk / Innenausbau',
                '- Produkt/Dienstleistung: Premium-Badsanierung',
                '- Produktbeschreibung: Hochwertige Badsanierung mit Markenkeramik und 10-Jahres-Garantie',
                '- Gespraechstyp: Verkaufsleitfaden POS',
                '- Gespraechskategorie: POS (Persoenliches Gespraech vor Ort, direkter Kontakt)',
                '- Anrede: Sie (formell)',
                '- Emotionaler Zustand: Skeptisch',
                '- Zielgruppe: Eigenheimbesitzer',
                '- Rolle: Entscheider (trifft die finale Kaufentscheidung und kontrolliert das Budget)',
                '- Altersgruppe: 50-59',
                '',
                'Beliefs:',
                'Werte: "Billig ist gut genug — Hauptsache es funktioniert"',
                'Reframe-Logik: "Echte Wertbestaendigkeit zeigt sich darin, dass man nicht zweimal investieren muss."',
                '',
                'Allgemeine Verkaufer-Vorbehalte:',
                '1. Gute Qualitaet ist immer ueberteuert',
                '',
                'Branchenspezifische Kundenbedenken (Handwerk):',
                '1. Handwerker rechnen Premium-Preise fuer Standard-Arbeit ab',
                '',
                'Produktspezifische Kundenbedenken (Premium-Badsanierung):',
                '1. Das guenstigste Angebot tut es auch — Fliese ist Fliese',
            ]),
            // 5 — Dienstleistung: Beratung/Coaching (Experience)
            5 => implode("\n", [
                '- Branche: Unternehmensberatung',
                '- Produkt/Dienstleistung: Strategieberatung fuer Mittelstand',
                '- Produktbeschreibung: Umsetzungsorientierte Strategieberatung mit messbaren KPI-Meilensteinen',
                '- Gespraechstyp: Verkaufsleitfaden POS',
                '- Gespraechskategorie: POS (Persoenliches Gespraech vor Ort, direkter Kontakt)',
                '- Anrede: Sie (formell)',
                '- Emotionaler Zustand: Skeptisch',
                '- Zielgruppe: Geschaeftsfuehrer Mittelstand',
                '- Rolle: Entscheider (trifft die finale Kaufentscheidung und kontrolliert das Budget)',
                '- Altersgruppe: 40-49',
                '',
                'Beliefs:',
                'Erfahrung: "Berater liefern keine messbaren Ergebnisse — nur schoene Praesentationen"',
                'Reframe-Logik: "Nachhaltige Veraenderung entsteht durch konsequente Umsetzungsbegleitung."',
                '',
                'Allgemeine Verkaufer-Vorbehalte:',
                '1. Berater versprechen viel und liefern wenig Greifbares',
                '',
                'Branchenspezifische Kundenbedenken (Beratung):',
                '1. Unternehmensberater verstehen die Praxis nicht',
                '',
                'Produktspezifische Kundenbedenken (Strategieberatung):',
                '1. Strategien klingen gut auf Papier aber scheitern in der Umsetzung',
            ]),
            // 6 — Dienstleistung: Steuerberatung/Finanz (Values)
            6 => implode("\n", [
                '- Branche: Steuerberatung / Finanzdienstleistung',
                '- Produkt/Dienstleistung: Steuerberatung fuer Unternehmer',
                '- Produktbeschreibung: Proaktive Steuergestaltung mit quartalsweisem Strategie-Review fuer KMU',
                '- Gespraechstyp: Verkaufsleitfaden POS',
                '- Gespraechskategorie: POS (Persoenliches Gespraech vor Ort, direkter Kontakt)',
                '- Anrede: Sie (formell)',
                '- Emotionaler Zustand: Skeptisch',
                '- Zielgruppe: Geschaeftsfuehrer KMU',
                '- Rolle: Entscheider (trifft die finale Kaufentscheidung und kontrolliert das Budget)',
                '- Altersgruppe: 40-49',
                '',
                'Beliefs:',
                'Werte: "Steuerberater sind austauschbar — einer macht den Jahresabschluss wie der andere"',
                'Reframe-Logik: "Echte Partnerschaft entsteht, wenn jemand die unternehmerische Denkweise teilt, nicht nur Paragraphen kennt."',
                '',
                'Allgemeine Verkaufer-Vorbehalte:',
                '1. Alle Steuerberater machen am Ende dasselbe',
                '',
                'Branchenspezifische Kundenbedenken (Steuerberatung):',
                '1. Steuerberater denken nur in Paragraphen nicht in Geschaeftsmodellen',
                '',
                'Produktspezifische Kundenbedenken (Steuerberatung fuer Unternehmer):',
                '1. Proaktive Beratung ist nur ein Marketing-Versprechen',
            ]),
        ];
    }
}
