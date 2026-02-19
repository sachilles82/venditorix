<?php

namespace Database\Seeders;

use App\Models\Industry;
use App\Models\Product;
use Illuminate\Database\Seeder;

class ProductSeeder extends Seeder
{
    public function run(): void
    {
        $products = [
            'Versicherung' => [
                ['name' => 'Lebensversicherung', 'description' => 'Absicherung fuer den Todesfall und Altersvorsorge'],
                ['name' => 'KFZ-Versicherung', 'description' => 'Haftpflicht-, Teilkasko- und Vollkaskoversicherung'],
                ['name' => 'Hausratversicherung', 'description' => 'Schutz fuer Einrichtung und persoenliche Gegenstaende'],
            ],
            'Immobilien' => [
                ['name' => 'Eigentumswohnung', 'description' => 'Wohnungen zum Kauf als Eigennutzung oder Kapitalanlage'],
                ['name' => 'Einfamilienhaus', 'description' => 'Freistehendes Wohnhaus fuer Familien'],
                ['name' => 'Grundstueck', 'description' => 'Unbebaute Flaechen fuer individuelle Bebauung'],
            ],
            'Finanzen' => [
                ['name' => 'Girokonto', 'description' => 'Konto fuer den taeglichen Zahlungsverkehr'],
                ['name' => 'Investmentfonds', 'description' => 'Gemanagte Anlageprodukte fuer Vermoegensaufbau'],
                ['name' => 'Baufinanzierung', 'description' => 'Kredite fuer den Erwerb oder Bau von Immobilien'],
            ],
            'Automobil' => [
                ['name' => 'Neuwagen', 'description' => 'Fabrikneue Fahrzeuge direkt vom Haendler'],
                ['name' => 'Gebrauchtwagen', 'description' => 'Gepruefte Fahrzeuge aus zweiter Hand'],
                ['name' => 'Leasing', 'description' => 'Fahrzeugnutzung ueber monatliche Raten'],
            ],
            'IT' => [
                ['name' => 'Cloud-Loesung', 'description' => 'Skalierbare IT-Infrastruktur in der Cloud'],
                ['name' => 'Software-Lizenz', 'description' => 'Lizenzen fuer Unternehmens- und Fachanwendungen'],
                ['name' => 'IT-Beratung', 'description' => 'Strategische Beratung zur Digitalisierung'],
            ],
            'Gesundheit' => [
                ['name' => 'Zahnzusatzversicherung', 'description' => 'Ergaenzende Absicherung fuer Zahnbehandlungen'],
                ['name' => 'Vorsorgepaket', 'description' => 'Praeventive Gesundheitschecks und Vorsorgeuntersuchungen'],
                ['name' => 'Therapieangebot', 'description' => 'Therapeutische Leistungen und Rehabilitationsprogramme'],
            ],
            'Telekommunikation' => [
                ['name' => 'Mobilfunkvertrag', 'description' => 'Tarife fuer mobile Telefonie und Datennutzung'],
                ['name' => 'Internet-Tarif', 'description' => 'Breitband-Internetzugang fuer Privat und Gewerbe'],
                ['name' => 'Business-Loesung', 'description' => 'Ganzheitliche Kommunikationsloesungen fuer Unternehmen'],
            ],
            'Energie' => [
                ['name' => 'Stromtarif', 'description' => 'Oekostrom und konventionelle Stromtarife'],
                ['name' => 'Gastarif', 'description' => 'Erdgas-Tarife fuer Heizung und Warmwasser'],
                ['name' => 'Solaranlage', 'description' => 'Photovoltaik-Anlagen fuer private Stromerzeugung'],
            ],
        ];

        foreach ($products as $industryName => $industryProducts) {
            $industry = Industry::where('name', $industryName)->whereNull('user_id')->first();

            if (! $industry) {
                continue;
            }

            foreach ($industryProducts as $productData) {
                Product::firstOrCreate(
                    ['name' => $productData['name'], 'industry_id' => $industry->id, 'user_id' => null],
                    ['description' => $productData['description']],
                );
            }
        }
    }
}
