<?php

namespace App\Services;

use App\Ai\Support\EmpathyKernel;
use App\Models\EmpathyMap;

class EmpathyKernelBuilder
{
    private const int MAX_FEARS = 3;

    private const int MAX_LONGINGS = 3;

    private const int MAX_DOUBTS = 3;

    private const int MIN_MIRROR_TOKENS = 8;

    private const int MAX_MIRROR_TOKENS = 15;

    private const int MAX_DECISION_CRITERIA = 5;

    private const array GERMAN_STOPWORDS = [
        'der', 'die', 'das', 'und', 'oder', 'ist', 'ein', 'eine',
        'zu', 'von', 'mit', 'auf', 'fuer', 'nicht', 'sich', 'den',
        'dem', 'des', 'dass', 'wie', 'auch', 'noch', 'nach', 'bei',
        'wir', 'sie', 'ihr', 'uns', 'ich', 'er', 'es', 'man',
    ];

    public function build(EmpathyMap $map): EmpathyKernel
    {
        $fears = $this->extractFears($map);
        $longings = $this->extractLongings($map);
        $doubts = $this->extractDoubts($map);
        $mirrorTokens = $this->extractMirrorTokens($map);
        $sceneAnchors = $this->extractSceneAnchors($map);
        $decisionCriteria = $this->extractDecisionCriteria($map);
        $throughline = $this->buildThroughline($fears, $doubts, $longings);
        $sourceMeta = $this->sourceMeta($map);

        return new EmpathyKernel(
            fears: $fears,
            longings: $longings,
            doubts: $doubts,
            mirrorTokens: $mirrorTokens,
            sceneAnchors: $sceneAnchors,
            decisionCriteria: $decisionCriteria,
            throughline: $throughline,
            sourceMeta: $sourceMeta,
        );
    }

    public function needsLlmEnrichment(EmpathyKernel $kernel): bool
    {
        if (empty($kernel->throughline) || mb_strlen($kernel->throughline) < 10) {
            return true;
        }

        foreach (['environment', 'experience', 'values'] as $layer) {
            $items = $kernel->forLayer($layer);

            if (count($items) < 2) {
                return true;
            }

            foreach ($items as $item) {
                if (empty($item['ort']) || empty($item['handlung']) || empty($item['gegenstand'])) {
                    return true;
                }
            }
        }

        return false;
    }

    /**
     * @return array<int, string>
     */
    private function extractFears(EmpathyMap $map): array
    {
        $combined = array_merge($map->pains ?? [], $map->barriers ?? []);

        usort($combined, fn (array $a, array $b) => ($a['priority'] ?? PHP_INT_MAX) <=> ($b['priority'] ?? PHP_INT_MAX));

        return array_values(
            array_slice(
                array_map(fn (array $item) => $item['text'], $combined),
                0,
                self::MAX_FEARS,
            )
        );
    }

    /**
     * @return array<int, string>
     */
    private function extractLongings(EmpathyMap $map): array
    {
        $gains = $map->gains ?? [];

        usort($gains, fn (array $a, array $b) => ($a['priority'] ?? PHP_INT_MAX) <=> ($b['priority'] ?? PHP_INT_MAX));

        return array_values(
            array_slice(
                array_map(fn (array $item) => $item['text'], $gains),
                0,
                self::MAX_LONGINGS,
            )
        );
    }

    /**
     * @return array<int, string>
     */
    private function extractDoubts(EmpathyMap $map): array
    {
        $barriers = $map->barriers ?? [];

        usort($barriers, fn (array $a, array $b) => ($a['priority'] ?? PHP_INT_MAX) <=> ($b['priority'] ?? PHP_INT_MAX));

        return array_values(
            array_slice(
                array_map(fn (array $item) => $item['text'], $barriers),
                0,
                self::MAX_DOUBTS,
            )
        );
    }

    /**
     * @return array<int, string>
     */
    private function extractMirrorTokens(EmpathyMap $map): array
    {
        $texts = array_merge(
            $map->textsFrom('says_does'),
            $map->textsFrom('thinks_feels'),
        );

        $words = [];
        foreach ($texts as $text) {
            $split = preg_split('/\s+/', mb_strtolower(trim($text)));
            foreach ($split as $word) {
                $word = trim($word, '.,;:!?()[]{}"\'-');
                if ($word !== '' && ! in_array($word, self::GERMAN_STOPWORDS, true)) {
                    $words[] = $word;
                }
            }
        }

        $unique = array_values(array_unique($words));

        if (count($unique) > self::MAX_MIRROR_TOKENS) {
            return array_slice($unique, 0, self::MAX_MIRROR_TOKENS);
        }

        return $unique;
    }

    /**
     * @return array<int, string>
     */
    private function extractDecisionCriteria(EmpathyMap $map): array
    {
        return array_slice(
            $map->textsFrom('decision_criteria'),
            0,
            self::MAX_DECISION_CRITERIA,
        );
    }

    /**
     * @return array{environment: array, experience: array, values: array}
     */
    private function extractSceneAnchors(EmpathyMap $map): array
    {
        return [
            'environment' => $this->mapToTriplets($map->textsFrom('sees')),
            'experience' => $this->mapToTriplets($map->textsFrom('says_does')),
            'values' => $this->mapToTriplets($map->textsFrom('thinks_feels')),
        ];
    }

    /**
     * @param  array<int, string>  $texts
     * @return array<int, array{ort: string, handlung: string, gegenstand: string}>
     */
    private function mapToTriplets(array $texts): array
    {
        $triplets = [];

        foreach ($texts as $text) {
            $parts = preg_split('/\s+/', trim($text));

            if (count($parts) < 1) {
                continue;
            }

            $triplets[] = match (true) {
                count($parts) === 1 => [
                    'ort' => $parts[0],
                    'handlung' => '',
                    'gegenstand' => '',
                ],
                count($parts) === 2 => [
                    'ort' => $parts[0],
                    'handlung' => $parts[1],
                    'gegenstand' => '',
                ],
                default => [
                    'ort' => $parts[0],
                    'handlung' => $parts[(int) floor(count($parts) / 2)],
                    'gegenstand' => $parts[count($parts) - 1],
                ],
            };
        }

        return $triplets;
    }

    private function buildThroughline(array $fears, array $doubts, array $longings): string
    {
        $parts = [];

        if (! empty($fears)) {
            $parts[] = $fears[0];
        }

        if (! empty($doubts)) {
            $parts[] = $doubts[0];
        }

        if (! empty($longings)) {
            $parts[] = $longings[0];
        }

        if (empty($parts)) {
            return '';
        }

        return implode(' → ', $parts);
    }

    /**
     * @return array{empathy_map_id: int|null, updated_at: string, kernel_version: string}
     */
    private function sourceMeta(EmpathyMap $map): array
    {
        return [
            'empathy_map_id' => $map->id,
            'updated_at' => $map->updated_at?->toDateString() ?? now()->toDateString(),
            'kernel_version' => '1.0',
        ];
    }
}
