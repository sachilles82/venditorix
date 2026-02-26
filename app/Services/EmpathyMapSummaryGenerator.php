<?php

namespace App\Services;

use App\Models\EmpathyMap;

class EmpathyMapSummaryGenerator
{
    /**
     * @return array{profile: string, insights: array<int, string>, approach: array<int, string>, donts: array<int, string>}
     */
    public function generate(EmpathyMap $map): array
    {
        return [
            'profile' => $this->buildProfileText($map),
            'insights' => $this->buildInsights($map),
            'approach' => $this->buildApproach($map),
            'donts' => $this->buildDonts($map),
        ];
    }

    private function buildProfileText(EmpathyMap $map): string
    {
        $trustText = match (true) {
            $map->trust <= 2 => 'ist anfangs misstrauisch und braucht belegbare Glaubwürdigkeit',
            $map->trust >= 4 => 'ist grundsätzlich offen und lässt sich schneller auf neue Anbieter ein',
            default => 'ist vorsichtig offen, wenn die Kommunikation konsistent und nachvollziehbar wirkt',
        };

        $priceText = match (true) {
            $map->price_focus >= 4 => 'bewertet Angebote stark nach Preis-Leistungs-Verhältnis und Gesamtkosten',
            $map->price_focus <= 2 => 'stellt Wert, Qualität und langfristigen Nutzen über den reinen Preis',
            default => 'prüft Preis und Wert relativ ausgewogen',
        };

        $riskText = match (true) {
            $map->risk_aversion >= 4 => 'möchte Risiken minimieren und Fehlentscheidungen möglichst ausschließen',
            $map->risk_aversion <= 2 => 'ist eher experimentierfreudig und toleriert Unsicherheit eher',
            default => 'balanciert Chancen und Risiken pragmatisch',
        };

        $adviceText = match (true) {
            $map->advice_need >= 4 => 'braucht Orientierung, Vergleichbarkeit und einen beratenden Kaufprozess',
            $map->advice_need <= 2 => 'möchte schnell zum Punkt kommen und keine überflüssige Beratung',
            default => 'schätzt Beratung, solange sie effizient und relevant bleibt',
        };

        $persona = $map->persona_name ?: 'Dieser Kundentyp';
        $stage = $map->buying_stage?->label() ?? 'nicht definiert';
        $market = $map->market ?: 'nicht definiert';
        $product = $map->product ?: 'nicht definiert';

        $behaviors = $this->extractTexts($map->says_does);
        $thoughts = $this->extractTexts($map->thinks_feels);

        $behaviorList = $this->formatNaturalList(array_slice($behaviors, 0, 3));
        $thoughtList = $this->formatNaturalList(array_slice($thoughts, 0, 3));

        $behaviorSentence = $behaviorList ? "Typisch ist ein Verhalten, bei dem {$behaviorList}." : '';
        $thoughtSentence = $thoughtList ? "Im Kern dreht sich die Entscheidung oft um {$thoughtList}." : '';

        return implode(' ', array_filter([
            "{$persona} befindet sich in der Phase \u{201E}{$stage}\u{201C} im Markt \u{201E}{$market}\u{201C} rund um das Angebot \u{201E}{$product}\u{201C}.",
            "Er/Sie {$trustText}, {$priceText}, {$riskText} und {$adviceText}.",
            $behaviorSentence,
            $thoughtSentence,
        ]));
    }

    /** @return array<int, string> */
    private function buildInsights(EmpathyMap $map): array
    {
        $insights = [];

        $pains = $this->extractTexts($map->pains);
        $gains = $this->extractTexts($map->gains);
        $thoughts = $this->extractTexts($map->thinks_feels);
        $behaviors = $this->extractTexts($map->says_does);
        $hears = $this->extractTexts($map->hears);
        $sees = $this->extractTexts($map->sees);

        if (! empty($pains[0])) {
            $insights[] = "Hauptschmerz: {$pains[0]}";
        }
        if (! empty($gains[0])) {
            $insights[] = "Hauptziel: {$gains[0]}";
        }
        if (! empty($thoughts[0])) {
            $insights[] = "Innerer Treiber: {$thoughts[0]}";
        }
        if (! empty($behaviors[0])) {
            $insights[] = "Sichtbares Verhalten: {$behaviors[0]}";
        }
        if (! empty($hears[0])) {
            $insights[] = "Wichtiger externer Einfluss: {$hears[0]}";
        }
        if (! empty($sees[0])) {
            $insights[] = "Marktsignal: {$sees[0]}";
        }

        return array_slice($insights, 0, 6);
    }

    /** @return array<int, string> */
    private function buildApproach(EmpathyMap $map): array
    {
        $approach = [];

        if ($map->trust <= 2) {
            $approach[] = 'Vertrauen zuerst aufbauen: transparent, ruhig, faktenbasiert kommunizieren';
        }
        if ($map->price_focus >= 4) {
            $approach[] = 'Nicht nur Preis verteidigen, sondern Gesamtnutzen und Folgekosten klar erklären';
        }
        if ($map->risk_aversion >= 4) {
            $approach[] = 'Risiko reduzieren: Referenzen, Vergleiche, Garantien und nachvollziehbare Sicherheit geben';
        }
        if ($map->advice_need >= 4) {
            $approach[] = 'Schritt-für-Schritt führen statt mit zu vielen Optionen zu überfordern';
        }
        if ($map->advice_need <= 2) {
            $approach[] = 'Kurz, klar und entscheidungsorientiert argumentieren';
        }
        if ($map->trust >= 4 && $map->risk_aversion <= 2) {
            $approach[] = 'Innovation und Differenzierung mutiger herausstellen';
        }

        $hears = $this->extractTexts($map->hears);
        $saysDoes = $this->extractTexts($map->says_does);

        if (in_array('Online-Bewertungen beeinflussen stark', $hears)) {
            $approach[] = 'Social Proof sichtbar machen: Bewertungen, Cases, Erfahrungen';
        }
        if (in_array('verhandelt stark über Preis', $saysDoes)) {
            $approach[] = 'Klare Preislogik und Abgrenzung zu Billiglösungen vorbereiten';
        }
        if (in_array('fragt nach Referenzen', $saysDoes)) {
            $approach[] = 'Belege und Referenzen frühzeitig einbauen';
        }
        if ($map->custom_notes) {
            $approach[] = 'Spezifischen Kontext aus den Notizen aktiv in Ansprache und Einwandbehandlung nutzen';
        }

        return $approach;
    }

    /** @return array<int, string> */
    private function buildDonts(EmpathyMap $map): array
    {
        $donts = [];

        if ($map->trust <= 2) {
            $donts[] = 'Kein Druck, keine übertriebenen Versprechen, keine Manipulation';
        }
        if ($map->price_focus >= 4) {
            $donts[] = 'Nicht nur Premium behaupten – den Wert konkret machen';
        }
        if ($map->risk_aversion >= 4) {
            $donts[] = 'Unklare Aussagen und vage Nutzenversprechen vermeiden';
        }
        if ($map->advice_need >= 4) {
            $donts[] = 'Zu viele Optionen gleichzeitig vermeiden';
        }

        return $donts;
    }

    /** @return array<int, string> */
    private function extractTexts(?array $items): array
    {
        return collect($items ?? [])
            ->pluck('text')
            ->filter()
            ->values()
            ->all();
    }

    private function formatNaturalList(array $items): string
    {
        if (empty($items)) {
            return '';
        }
        if (count($items) === 1) {
            return $items[0];
        }
        if (count($items) === 2) {
            return "{$items[0]} und {$items[1]}";
        }

        $last = array_pop($items);

        return implode(', ', $items)." und {$last}";
    }
}
