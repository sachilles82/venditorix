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

    /** @return array<int, array{block_a: string, block_b: string, block_c: string, block_d: string|null, full_text: string, category: string|null}> */
    private function stage1Examples(): array
    {
        return [
            // 1
            [
                'block_a' => 'Vermutlich',
                'block_b' => 'haben Sie sich an uns gewandt, weil',
                'block_c' => 'Sie auf der Suche nach einem wirklich guten Angebot sind,',
                'block_d' => 'oder?',
                'full_text' => 'Vermutlich haben Sie sich an uns gewandt, weil Sie auf der Suche nach einem wirklich guten Angebot sind, oder?',
                'category' => 'Anbietersuche',
            ],
            // 2
            [
                'block_a' => 'Unter Umständen',
                'block_b' => 'haben Sie hierzu bereits',
                'block_c' => 'bei mehreren Anbietern angefragt,',
                'block_d' => 'oder?',
                'full_text' => 'Unter Umständen haben Sie hierzu bereits bei mehreren Anbietern angefragt, oder?',
                'category' => 'Anbietersuche',
            ],
            // 3
            [
                'block_a' => 'Möglicherweise',
                'block_b' => 'liegen Ihnen dann sogar schon',
                'block_c' => 'einige Angebote vor,',
                'block_d' => 'nicht wahr?',
                'full_text' => 'Möglicherweise liegen Ihnen dann sogar schon einige Angebote vor, nicht wahr?',
                'category' => 'Anbietersuche',
            ],
            // 4
            [
                'block_a' => 'Vielleicht',
                'block_b' => 'sind Sie schon neugierig,',
                'block_c' => 'was wir Ihnen bieten können, wo andere Anbieter schon längst aufgeben,',
                'block_d' => "stimmt's?",
                'full_text' => "Vielleicht sind Sie schon neugierig, was wir Ihnen bieten können, wo andere Anbieter schon längst aufgeben, stimmt's?",
                'category' => 'Anbietersuche',
            ],
            // 5
            [
                'block_a' => 'Wahrscheinlich',
                'block_b' => 'sind Sie auf der Suche nach einem Angebot,',
                'block_c' => 'zu dem Sie ganz leicht ja sagen können, weil Sie wissen, dass alles stimmt,',
                'block_d' => 'nicht wahr?',
                'full_text' => 'Wahrscheinlich sind Sie auf der Suche nach einem Angebot, zu dem Sie ganz leicht ja sagen können, weil Sie wissen, dass alles stimmt, nicht wahr?',
                'category' => 'Entscheidung',
            ],
            // 6
            [
                'block_a' => 'Eventuell',
                'block_b' => 'sind Sie ja schon einmal auf den einen oder anderen Anbieter gestoßen,',
                'block_c' => 'der viel zu schnell ein Angebot unterbreitet, ohne sich vorher genau im Klaren zu sein, was Ihnen wirklich wichtig ist,',
                'block_d' => 'sehe ich das richtig?',
                'full_text' => 'Eventuell sind Sie ja schon einmal auf den einen oder anderen Anbieter gestoßen, der viel zu schnell ein Angebot unterbreitet, ohne sich vorher genau im Klaren zu sein, was Ihnen wirklich wichtig ist, sehe ich das richtig?',
                'category' => 'Erfahrung',
            ],
            // 7
            [
                'block_a' => 'Gegebenenfalls',
                'block_b' => 'gibt es da Dinge,',
                'block_c' => 'die auf keinen Fall unangesprochen bleiben dürfen,',
                'block_d' => 'oder?',
                'full_text' => 'Gegebenenfalls gibt es da Dinge, die auf keinen Fall unangesprochen bleiben dürfen, oder?',
                'category' => 'Vertrauen',
            ],
            // 8
            [
                'block_a' => 'Kommt es Ihnen nicht manchmal auch so vor, dass',
                'block_b' => 'man hin und wieder von Verkäufern angesprochen wird,',
                'block_c' => 'die einem nur ihren Schrott andrehen möchten?',
                'block_d' => null,
                'full_text' => 'Kommt es Ihnen nicht manchmal auch so vor, dass man hin und wieder von Verkäufern angesprochen wird, die einem nur ihren Schrott andrehen möchten?',
                'category' => 'Erfahrung',
            ],
            // 9
            [
                'block_a' => 'Haben Sie nicht manchmal auch das Gefühl, dass',
                'block_b' => 'es viel zu viele Verkäufer gibt,',
                'block_c' => 'die nur freundlich sind, so lange sie einem etwas verkaufen können?',
                'block_d' => null,
                'full_text' => 'Haben Sie nicht manchmal auch das Gefühl, dass es viel zu viele Verkäufer gibt, die nur freundlich sind, so lange sie einem etwas verkaufen können?',
                'category' => 'Erfahrung',
            ],
            // 10
            [
                'block_a' => 'Ich wäre jetzt überhaupt nicht überrascht, wenn',
                'block_b' => 'Sie gerade aus diesen Gründen besonders sicher sein möchten,',
                'block_c' => 'den richtigen Anbieter/Partner gefunden zu haben,',
                'block_d' => 'nicht wahr?',
                'full_text' => 'Ich wäre jetzt überhaupt nicht überrascht, wenn Sie gerade aus diesen Gründen besonders sicher sein möchten, den richtigen Anbieter/Partner gefunden zu haben, nicht wahr?',
                'category' => 'Vertrauen',
            ],
            // 11
            [
                'block_a' => 'Was macht man nicht alles, um',
                'block_b' => 'für sein hart verdientes Geld auch wirklich',
                'block_c' => 'ausgezeichnete Waren, Produkte, Leistungen und das beste Know-how zu bekommen,',
                'block_d' => "stimmt's?",
                'full_text' => "Was macht man nicht alles, um für sein hart verdientes Geld auch wirklich ausgezeichnete Waren, Produkte, Leistungen und das beste Know-how zu bekommen, stimmt's?",
                'category' => 'Qualitaet',
            ],
            // 12
            [
                'block_a' => 'Manchmal kommt es einem so vor, als ob',
                'block_b' => 'es immer schwieriger wird,',
                'block_c' => 'den gesamten Markt und die vielen Angebote zu überblicken,',
                'block_d' => 'nicht wahr?',
                'full_text' => 'Manchmal kommt es einem so vor, als ob es immer schwieriger wird, den gesamten Markt und die vielen Angebote zu überblicken, nicht wahr?',
                'category' => 'Marktuebersicht',
            ],
            // 13
            [
                'block_a' => 'Glücklicherweise',
                'block_b' => 'hat man ja immer die Möglichkeit,',
                'block_c' => 'die am Markt agierenden Anbieter genau zu prüfen, bevor man sich dann entscheidet,',
                'block_d' => 'nicht wahr?',
                'full_text' => 'Glücklicherweise hat man ja immer die Möglichkeit, die am Markt agierenden Anbieter genau zu prüfen, bevor man sich dann entscheidet, nicht wahr?',
                'category' => 'Marktuebersicht',
            ],
            // 14
            [
                'block_a' => 'Da ist es immer besser, wenn',
                'block_b' => 'man jemanden hat, der sich mit so was auskennt und',
                'block_c' => 'der einen dabei unterstützt, die guten von den weniger guten Angeboten sicher zu unterscheiden,',
                'block_d' => 'oder?',
                'full_text' => 'Da ist es immer besser, wenn man jemanden hat, der sich mit so was auskennt und der einen dabei unterstützt, die guten von den weniger guten Angeboten sicher zu unterscheiden, oder?',
                'category' => 'Partnerschaft',
            ],
            // 15
            [
                'block_a' => 'Man kann sich, lieber Herr Kunde, wenn',
                'block_b' => 'man den richtigen Partner hat,',
                'block_c' => 'eine ganze Menge Geld und Ärger sparen,',
                'block_d' => 'nicht wahr?',
                'full_text' => 'Man kann sich, lieber Herr Kunde, wenn man den richtigen Partner hat, eine ganze Menge Geld und Ärger sparen, nicht wahr?',
                'category' => 'Partnerschaft',
            ],
            // 16
            [
                'block_a' => 'Es ist immer gut, dass man, wenn',
                'block_b' => 'man mit jemandem eine Partnerschaft eingeht, weiß, dass',
                'block_c' => 'man sich voll und ganz auf diesen Partner verlassen kann,',
                'block_d' => "stimmt's?",
                'full_text' => "Es ist immer gut, dass man, wenn man mit jemandem eine Partnerschaft eingeht, weiß, dass man sich voll und ganz auf diesen Partner verlassen kann, stimmt's?",
                'category' => 'Partnerschaft',
            ],
            // 17
            [
                'block_a' => 'Ich frage mich, ob ich richtig mit meiner Vermutung liege, dass',
                'block_b' => 'auch Sie schon einmal',
                'block_c' => 'schlechte Erfahrungen mit einem Anbieter machen mussten,',
                'block_d' => 'oder?',
                'full_text' => 'Ich frage mich, ob ich richtig mit meiner Vermutung liege, dass auch Sie schon einmal schlechte Erfahrungen mit einem Anbieter machen mussten, oder?',
                'category' => 'Erfahrung',
            ],
            // 18
            [
                'block_a' => 'Es gibt Menschen, die',
                'block_b' => 'kaufen jahrelang bei ein und demselben Anbieter, obwohl',
                'block_c' => 'Sie wissen, dass es Firmen am Markt gibt, die schneller, zuverlässiger und sogar preiswerter sind,',
                'block_d' => 'nicht wahr?',
                'full_text' => 'Es gibt Menschen, die kaufen jahrelang bei ein und demselben Anbieter, obwohl Sie wissen, dass es Firmen am Markt gibt, die schneller, zuverlässiger und sogar preiswerter sind, nicht wahr?',
                'category' => 'Erfahrung',
            ],
            // 19
            [
                'block_a' => 'Sie sind ein Mensch, der',
                'block_b' => 'sich gerne überzeugen lässt, wenn',
                'block_c' => 'er sich sicher sein kann, dass unterm Strich wirklich alles stimmt,',
                'block_d' => 'nicht wahr?',
                'full_text' => 'Sie sind ein Mensch, der sich gerne überzeugen lässt, wenn er sich sicher sein kann, dass unterm Strich wirklich alles stimmt, nicht wahr?',
                'category' => 'Vertrauen',
            ],
            // 20
            [
                'block_a' => 'Haben Sie nicht auch schon mal daran gedacht, dass',
                'block_b' => 'es doch viel schöner wäre, wenn',
                'block_c' => 'man einige wichtige Dinge des Lebens für deutlich weniger Geld bekommen könnte?',
                'block_d' => null,
                'full_text' => 'Haben Sie nicht auch schon mal daran gedacht, dass es doch viel schöner wäre, wenn man einige wichtige Dinge des Lebens für deutlich weniger Geld bekommen könnte?',
                'category' => 'Preisbedenken',
            ],
            // 21
            [
                'block_a' => 'Man merkt zuerst, dass',
                'block_b' => 'etwas wirklich gut ist, wenn',
                'block_c' => 'man es selbst getestet hat oder wenn man von anderen zufriedenen Menschen hört, dass diese schon seit Jahren sehr zufrieden damit sind,',
                'block_d' => 'oder?',
                'full_text' => 'Man merkt zuerst, dass etwas wirklich gut ist, wenn man es selbst getestet hat oder wenn man von anderen zufriedenen Menschen hört, dass diese schon seit Jahren sehr zufrieden damit sind, oder?',
                'category' => 'Qualitaet',
            ],
            // 22
            [
                'block_a' => 'Kann es sein, dass',
                'block_b' => 'Sie auf der Suche nach',
                'block_c' => 'dem weltbesten Angebot sind?',
                'block_d' => null,
                'full_text' => 'Kann es sein, dass Sie auf der Suche nach dem weltbesten Angebot sind?',
                'category' => 'Anbietersuche',
            ],
            // 23
            [
                'block_a' => 'Ich habe das Gefühl, dass',
                'block_b' => 'Sie anderen Menschen',
                'block_c' => 'immer einen Schritt voraus sind,',
                'block_d' => "stimmt's?",
                'full_text' => "Ich habe das Gefühl, dass Sie anderen Menschen immer einen Schritt voraus sind, stimmt's?",
                'category' => 'Vertrauen',
            ],
            // 24
            [
                'block_a' => 'Sie brauchen',
                'block_b' => 'mehr/etwas/zusätzlich XY und Z, bevor',
                'block_c' => 'Sie eine gute Entscheidung treffen,',
                'block_d' => 'nicht wahr?',
                'full_text' => 'Sie brauchen mehr/etwas/zusätzlich XY und Z, bevor Sie eine gute Entscheidung treffen, nicht wahr?',
                'category' => 'Entscheidung',
            ],
            // 25
            [
                'block_a' => 'Es ist bemerkenswert, wie leicht',
                'block_b' => 'man eine gute Entscheidung treffen kann, wenn',
                'block_c' => "man weiß, dass man über Jahre hinweg Ruhe hat und man \u{2013} unterm Strich \u{2013} wirklich super damit fährt,",
                'block_d' => 'oder?',
                'full_text' => "Es ist bemerkenswert, wie leicht man eine gute Entscheidung treffen kann, wenn man weiß, dass man über Jahre hinweg Ruhe hat und man \u{2013} unterm Strich \u{2013} wirklich super damit fährt, oder?",
                'category' => 'Entscheidung',
            ],
            // 26
            [
                'block_a' => 'Sie fragen sich jetzt, wie',
                'block_b' => 'es sein kann, dass wir, trotz der guten Preise,',
                'block_c' => 'einen so tollen Service bieten können,',
                'block_d' => 'oder?',
                'full_text' => 'Sie fragen sich jetzt, wie es sein kann, dass wir, trotz der guten Preise, einen so tollen Service bieten können, oder?',
                'category' => 'Preisbedenken',
            ],
            // 27
            [
                'block_a' => 'Sie denken, dass',
                'block_b' => 'man mit vielen Anbietern sprechen muss, um',
                'block_c' => 'sich ein wirklich klares Bild von den bestehenden Möglichkeiten machen zu können,',
                'block_d' => 'nicht wahr?',
                'full_text' => 'Sie denken, dass man mit vielen Anbietern sprechen muss, um sich ein wirklich klares Bild von den bestehenden Möglichkeiten machen zu können, nicht wahr?',
                'category' => 'Marktuebersicht',
            ],
            // 28
            [
                'block_a' => 'Sie verstehen, was es bedeutet, wenn',
                'block_b' => 'man mit Unterstützung eines einzigen Partners',
                'block_c' => 'alle in Deutschland erhältlichen Angebote miteinander vergleichen und sich so ohne viel Aufwand für das beste Angebot entscheiden kann,',
                'block_d' => 'oder?',
                'full_text' => 'Sie verstehen, was es bedeutet, wenn man mit Unterstützung eines einzigen Partners alle in Deutschland erhältlichen Angebote miteinander vergleichen und sich so ohne viel Aufwand für das beste Angebot entscheiden kann, oder?',
                'category' => 'Partnerschaft',
            ],
            // 29
            [
                'block_a' => 'Gelegentlich',
                'block_b' => 'haben wir Menschen die bemerkenswerte Eigenschaft,',
                'block_c' => 'in alte Fahrwasser zurückzufallen, obwohl man auf diesen viel langsamer vorwärts kommt,',
                'block_d' => 'nicht wahr?',
                'full_text' => 'Gelegentlich haben wir Menschen die bemerkenswerte Eigenschaft, in alte Fahrwasser zurückzufallen, obwohl man auf diesen viel langsamer vorwärts kommt, nicht wahr?',
                'category' => 'Erfahrung',
            ],
            // 30
            [
                'block_a' => 'Es gibt Augenblicke, da',
                'block_b' => 'denkt man an überhaupt nichts Schlechtes und dann plötzlich',
                'block_c' => 'wird man eiskalt überrascht und ärgert sich grün und blau, weil man überhaupt nicht darauf vorbereitet gewesen ist,',
                'block_d' => "stimmt's?",
                'full_text' => "Es gibt Augenblicke, da denkt man an überhaupt nichts Schlechtes und dann plötzlich wird man eiskalt überrascht und ärgert sich grün und blau, weil man überhaupt nicht darauf vorbereitet gewesen ist, stimmt's?",
                'category' => 'Erfahrung',
            ],
            // 31
            [
                'block_a' => 'Ich kann mir ganz gut vorstellen, dass',
                'block_b' => 'auch Sie schon einmal etwas gekauft haben und im Nachhinein dachten, dass',
                'block_c' => 'nicht alles Gold ist, was glänzt,',
                'block_d' => 'nicht wahr?',
                'full_text' => 'Ich kann mir ganz gut vorstellen, dass auch Sie schon einmal etwas gekauft haben und im Nachhinein dachten, dass nicht alles Gold ist, was glänzt, nicht wahr?',
                'category' => 'Erfahrung',
            ],
            // 32
            [
                'block_a' => 'Nun, ich kann mir gut vorstellen, dass',
                'block_b' => 'Sie möglicherweise schon das eine oder andere Angebot im Auge haben oder sich hier und dort schon einmal mit meinem Produkt befasst haben,',
                'block_c' => 'nicht wahr? Ich meine, kein Mensch auf der ganzen Welt kauft etwas, ohne dass er prüft, ob alle wichtigen Dinge klargehen,',
                'block_d' => "stimmt's?",
                'full_text' => "Nun, ich kann mir gut vorstellen, dass Sie möglicherweise schon das eine oder andere Angebot im Auge haben oder sich hier und dort schon einmal mit meinem Produkt befasst haben, nicht wahr? Ich meine, kein Mensch auf der ganzen Welt kauft etwas, ohne dass er prüft, ob alle wichtigen Dinge klargehen, stimmt's?",
                'category' => 'Anbietersuche',
            ],
            // 33
            [
                'block_a' => 'Und ich wäre jetzt auch überhaupt nicht überrascht, wenn',
                'block_b' => 'Sie sich schon ein paar Gedanken gemacht haben, was wichtig und was weniger wichtig für Sie ist,',
                'block_c' => 'denn schließlich will man ja auf lange Zeit Ruhe und dass alles glatt läuft, oder? Um unangenehme Erfahrungen reißt sich ja am Ende wirklich keiner,',
                'block_d' => "stimmt's?",
                'full_text' => "Und ich wäre jetzt auch überhaupt nicht überrascht, wenn Sie sich schon ein paar Gedanken gemacht haben, was wichtig und was weniger wichtig für Sie ist, denn schließlich will man ja auf lange Zeit Ruhe und dass alles glatt läuft, oder? Um unangenehme Erfahrungen reißt sich ja am Ende wirklich keiner, stimmt's?",
                'category' => 'Entscheidung',
            ],
            // 34
            [
                'block_a' => 'Vielleicht',
                'block_b' => 'sind Sie bereits gespannt, was wir Ihnen alles zu bieten haben und weshalb Sie ausgerechnet bei uns kaufen sollten.',
                'block_c' => 'Und unter Umständen sind wir ja genau der richtige Partner für Sie, wenn wir es schaffen alle Dinge, die Ihnen wichtig sind, besonders gut zu erfüllen,',
                'block_d' => 'ist doch so, oder?',
                'full_text' => 'Vielleicht sind Sie bereits gespannt, was wir Ihnen alles zu bieten haben und weshalb Sie ausgerechnet bei uns kaufen sollten. Und unter Umständen sind wir ja genau der richtige Partner für Sie, wenn wir es schaffen alle Dinge, die Ihnen wichtig sind, besonders gut zu erfüllen, ist doch so, oder?',
                'category' => 'Partnerschaft',
            ],
        ];
    }
}
