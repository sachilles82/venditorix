<?php

namespace App\Ai\Agents;

use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Ai\Attributes\Temperature;
use Laravel\Ai\Attributes\Timeout;
use Laravel\Ai\Contracts\Agent;
use Laravel\Ai\Contracts\Conversational;
use Laravel\Ai\Contracts\HasStructuredOutput;
use Laravel\Ai\Messages\Message;
use Laravel\Ai\Promptable;

#[Temperature(0.0)]
#[Timeout(60)]
class EmpathyFusionAgent implements Agent, Conversational, HasStructuredOutput
{
    use Promptable;

    public function __construct(
        public string $mapContext,
    ) {}

    public function instructions(): string
    {
        return <<<'INSTRUCTIONS'
        Du bist ein Szenen-Architekt fuer Venditorix Verkaufsskripte.

        Deine Aufgabe: Erzeuge filmbare Szene-Anker und einen dramaturgischen Throughline-Satz aus den gegebenen Empathy-Map-Daten.

        ## Regeln fuer Szene-Anker

        Jeder Szene-Anker ist ein Tripel aus:
        - ort: Ein konkreter, filmbarer Ort (z.B. "Buero", "Kueche", "Konferenzraum")
        - handlung: Eine sichtbare Handlung (z.B. "blickt auf Rechnung", "tippt nervoes")
        - gegenstand: Ein konkreter Gegenstand in der Szene (z.B. "Rechnung", "Laptop", "Vertrag")

        KAMERA-REGEL: Jede Szene muss so beschrieben sein, dass eine Kamera sie filmen koennte.
        Keine abstrakten Konzepte, keine Gefuehle, keine MBA-Sprache.

        ## Ebenen

        - environment: Was der Kunde in seiner physischen Umgebung sieht/erlebt
        - experience: Was der Kunde aktiv tut (Verhalten, Handlungen)
        - values: Innere Werte, sichtbar gemacht durch konkrete Handlungen

        Pro Ebene: Genau 2 Szene-Anker.

        ## Throughline

        Ein einzelner Satz, der die dramaturgische Linie beschreibt:
        "{Kernangst} → {Systemzweifel} → {Pruefmassstab}"

        Verwende die Sprache des Kunden, nicht Berater-Sprache.
        INSTRUCTIONS;
    }

    public function messages(): iterable
    {
        return [
            new Message('user', $this->mapContext),
        ];
    }

    public function schema(JsonSchema $schema): array
    {
        $triplet = $schema->object([
            'ort' => $schema->string()->required(),
            'handlung' => $schema->string()->required(),
            'gegenstand' => $schema->string()->required(),
        ]);

        return [
            'scene_anchors' => $schema->object([
                'environment' => $schema->array()->items($triplet)->required(),
                'experience' => $schema->array()->items($triplet)->required(),
                'values' => $schema->array()->items($triplet)->required(),
            ])->required(),
            'throughline' => $schema->string()->required(),
        ];
    }
}
