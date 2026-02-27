<?php

namespace App\Services;

use App\Enums\PsychologicalLayer;
use App\Models\EmpathyMap;

class EmpathyBeliefSuggester
{
    /**
     * Suggest belief sentences for each psychological layer based on EmpathyMap data.
     *
     * Rule-based V1: No LLM call, pure extraction + formatting.
     *
     * @return array{environment: ?string, experience: ?string, values: ?string}
     */
    public function suggest(EmpathyMap $map): array
    {
        return [
            PsychologicalLayer::Environment->value => $this->suggestForEnvironment($map),
            PsychologicalLayer::Experience->value => $this->suggestForExperience($map),
            PsychologicalLayer::Values->value => $this->suggestForValues($map),
        ];
    }

    /**
     * Environment layer: from pains + sees.
     * "Was der Markt dem Kunden zeigt"
     */
    private function suggestForEnvironment(EmpathyMap $map): ?string
    {
        $painTexts = $this->extractTopTexts($map->pains, 1);
        $seesTexts = $this->extractTopTexts($map->sees, 1);

        if (empty($painTexts) && empty($seesTexts)) {
            return null;
        }

        $pain = $painTexts[0] ?? null;
        $sees = $seesTexts[0] ?? null;

        if ($pain && $sees) {
            return "Man sieht {$sees}, und dabei spuert man {$pain}.";
        }

        if ($pain) {
            return "Im Markt begegnet man immer wieder {$pain}.";
        }

        return "Man sieht ueberall {$sees}.";
    }

    /**
     * Experience layer: from barriers + hears + says_does.
     * "Was der Kunde selbst erlebt"
     */
    private function suggestForExperience(EmpathyMap $map): ?string
    {
        $barrierTexts = $this->extractTopTexts($map->barriers, 1);
        $hearsTexts = $this->extractTopTexts($map->hears, 1);
        $saysDoesTexts = $this->extractTopTexts($map->says_does, 1);

        $primary = $barrierTexts[0] ?? $hearsTexts[0] ?? $saysDoesTexts[0] ?? null;

        if (! $primary) {
            return null;
        }

        $secondary = $hearsTexts[0] ?? $saysDoesTexts[0] ?? null;

        if ($secondary && $secondary !== $primary) {
            return "Man hat selbst erlebt, dass {$primary}, und hoert immer wieder {$secondary}.";
        }

        return "Man hat selbst erlebt, dass {$primary}.";
    }

    /**
     * Values layer: from gains + decision_criteria + thinks_feels.
     * "Was dem Kunden wichtig ist"
     */
    private function suggestForValues(EmpathyMap $map): ?string
    {
        $gainTexts = $this->extractTopTexts($map->gains, 1);
        $criteriaTexts = $this->extractTopTexts($map->decision_criteria, 1);
        $thinksFeelsTexts = $this->extractTopTexts($map->thinks_feels, 1);

        $primary = $gainTexts[0] ?? $criteriaTexts[0] ?? $thinksFeelsTexts[0] ?? null;

        if (! $primary) {
            return null;
        }

        $secondary = $thinksFeelsTexts[0] ?? $criteriaTexts[0] ?? null;

        if ($secondary && $secondary !== $primary) {
            return "Am Ende zaehlt {$primary}, weil man innerlich denkt: {$secondary}.";
        }

        return "Am Ende zaehlt {$primary}.";
    }

    /**
     * Extract top text items from an EmpathyMap field array.
     *
     * @param  array<int, array{text: string, evidence?: string, priority?: int}>|null  $items
     * @return array<int, string>
     */
    private function extractTopTexts(?array $items, int $count = 1): array
    {
        if (empty($items)) {
            return [];
        }

        return collect($items)
            ->sortBy('priority')
            ->pluck('text')
            ->filter()
            ->take($count)
            ->values()
            ->all();
    }
}
