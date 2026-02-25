<?php

namespace Database\Seeders;

use App\Enums\BeliefScope;
use App\Enums\PsychologicalLayer;
use App\Models\Belief;
use App\Models\Industry;
use App\Models\Product;
use Illuminate\Database\Seeder;

class BeliefSeeder extends Seeder
{
    public function run(): void
    {
        $this->seedGeneral();
        $this->seedIndustryBeliefs();
        $this->seedProductBeliefs();
    }

    private function seedGeneral(): void
    {
        $beliefs = [
            'Verkäufer wollen nur mein Bestes — mein Geld',
            'Die übertreiben immer bei ihren Versprechen',
            'Ich werde über den Tisch gezogen',
            'Der will mir nur etwas andrehen',
            'Wenn ich Interesse zeige, werde ich bedrängt',
            'Verkäufer hören nie richtig zu',
            'Am Ende zahlt man immer drauf',
        ];

        foreach ($beliefs as $text) {
            Belief::firstOrCreate([
                'text' => $text,
                'scope' => BeliefScope::General,
                'industry_id' => null,
                'product_id' => null,
                'user_id' => null,
            ], [
                'psychological_layer' => PsychologicalLayer::Environment,
            ]);
        }
    }

    private function seedIndustryBeliefs(): void
    {
        $beliefs = [
            'Versicherung' => [
                'Man zahlt jahrelang ein und im Schadensfall wird nicht gezahlt',
                'Das Kleingedruckte ist immer zu meinem Nachteil',
                'Versicherungsvertreter wechseln ständig, man hat nie einen festen Ansprechpartner',
            ],
            'Immobilien' => [
                'Makler kassieren hohe Provisionen für wenig Arbeit',
                'Die Exposés versprechen mehr als die Realität hergibt',
                'Versteckte Mängel werden bewusst verschwiegen',
            ],
            'Finanzen' => [
                'Bankberater empfehlen nur Produkte, die ihnen selbst Provision bringen',
                'Die versprochenen Renditen werden nie erreicht',
                'Gebühren fressen die Gewinne auf',
            ],
            'Automobil' => [
                'Der Listenpreis ist nie der echte Preis — man muss immer verhandeln',
                'Autohändler empfehlen immer das Modell, das ihnen die meiste Marge bringt',
                'Nach dem Kauf ist der Service plötzlich nicht mehr so freundlich',
            ],
            'IT' => [
                'IT-Projekte werden immer teurer als geplant',
                'Die Software kann am Ende weniger als versprochen',
                'Nach dem Verkauf ist der Support plötzlich schwer erreichbar',
            ],
            'Gesundheit' => [
                'Ärzte und Therapeuten empfehlen teure Behandlungen, die nicht nötig sind',
                'Zusatzleistungen kosten viel und bringen wenig',
                'Die Wartezeiten sind unzumutbar lang',
            ],
            'Telekommunikation' => [
                'Der günstige Tarif gilt nur die ersten Monate',
                'Die versprochene Geschwindigkeit wird nie erreicht',
                'Aus dem Vertrag kommt man kaum wieder raus',
            ],
            'Energie' => [
                'Die versprochenen Einsparungen werden nie erreicht',
                'Ökostrom ist nur ein Marketing-Trick',
                'Nach Vertragsabschluss steigen die Preise sofort',
            ],
        ];

        foreach ($beliefs as $industryName => $texts) {
            $industry = Industry::where('name', $industryName)->whereNull('user_id')->first();
            if (! $industry) {
                continue;
            }

            foreach ($texts as $text) {
                Belief::firstOrCreate([
                    'text' => $text,
                    'scope' => BeliefScope::Industry,
                    'industry_id' => $industry->id,
                    'product_id' => null,
                    'user_id' => null,
                ], [
                    'psychological_layer' => PsychologicalLayer::Experience,
                ]);
            }
        }
    }

    private function seedProductBeliefs(): void
    {
        $beliefs = [
            'Versicherung' => [
                'Lebensversicherung' => [
                    'Die Rendite einer Lebensversicherung ist heute schlechter als ein Sparbuch',
                    'Im Todesfall wird nur ein Bruchteil der eingezahlten Summe ausgezahlt',
                ],
                'KFZ-Versicherung' => [
                    'Nach einem Schadensfall wird man hochgestuft und zahlt jahrelang drauf',
                    'Die Versicherung findet immer einen Grund, nicht zu zahlen',
                ],
                'Hausratversicherung' => [
                    'Bei Einbruch streitet die Versicherung über den Wert der gestohlenen Sachen',
                    'Viele Schäden sind durch Ausschlussklauseln nicht abgedeckt',
                ],
            ],
            'Immobilien' => [
                'Eigentumswohnung' => [
                    'Die Nebenkosten explodieren nach dem Kauf',
                    'Die Hausverwaltung kümmert sich nicht um die Instandhaltung',
                ],
                'Einfamilienhaus' => [
                    'Die tatsächlichen Baukosten liegen immer 20-30% über dem Angebot',
                    'Versteckte Sanierungskosten werden beim Kauf verschwiegen',
                ],
            ],
            'Energie' => [
                'Solaranlage' => [
                    'Viele haben erlebt, dass 70% Ersparnis versprochen wurde und am Ende war es die Hälfte',
                    'Die Batteriespeicher halten keine 10 Jahre, obwohl 20 versprochen werden',
                ],
                'Stromtarif' => [
                    'Der günstige Neukundenbonus verfällt und danach zahlt man mehr als vorher',
                ],
            ],
            'IT' => [
                'Cloud-Loesung' => [
                    'Die Daten liegen auf fremden Servern und man verliert die Kontrolle',
                    'Nach der Migration ist man vom Anbieter abhängig und kann nicht mehr wechseln',
                ],
            ],
            'Automobil' => [
                'Neuwagen' => [
                    'Der Wertverlust im ersten Jahr ist enorm — bis zu 30%',
                    'Die Sonderausstattung zahlt man teuer, aber beim Wiederverkauf ist sie fast nichts wert',
                    'Lieferzeiten werden optimistisch versprochen und dann mehrfach verschoben',
                ],
                'Gebrauchtwagen' => [
                    'Der Tacho wurde gedreht, das merkt man erst später',
                    'Unfallwagen werden als unfallfrei verkauft',
                ],
                'Leasing' => [
                    'Am Ende kommen versteckte Rückgabekosten für jeden kleinen Kratzer',
                ],
            ],
        ];

        foreach ($beliefs as $industryName => $products) {
            $industry = Industry::where('name', $industryName)->whereNull('user_id')->first();
            if (! $industry) {
                continue;
            }

            foreach ($products as $productName => $texts) {
                $product = Product::where('name', $productName)
                    ->where('industry_id', $industry->id)
                    ->whereNull('user_id')
                    ->first();

                if (! $product) {
                    continue;
                }

                foreach ($texts as $text) {
                    Belief::firstOrCreate([
                        'text' => $text,
                        'scope' => BeliefScope::Product,
                        'industry_id' => $industry->id,
                        'product_id' => $product->id,
                        'user_id' => null,
                    ], [
                        'psychological_layer' => PsychologicalLayer::Values,
                    ]);
                }
            }
        }
    }
}
