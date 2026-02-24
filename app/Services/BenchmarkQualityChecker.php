<?php

namespace App\Services;

use App\Enums\Formality;
use App\Support\FuchsVokabular;

class BenchmarkQualityChecker
{
    /** @var array<string> */
    private array $stopWords = ['der', 'die', 'das', 'ein', 'eine', 'und', 'oder', 'ist', 'sind', 'hat', 'haben', 'wird', 'werden', 'zu', 'von', 'mit', 'auf', 'in', 'an', 'für', 'nicht', 'sich', 'es', 'dass', 'auch', 'man', 'noch', 'wie', 'nur', 'aber', 'so', 'bei', 'nach', 'aus', 'wenn', 'dann', 'schon', 'sehr', 'viele', 'immer'];

    /**
     * @param  array<int, array{block_type: string, label: string, content: string, belief_reference?: string}>  $blocks
     * @param  array<string>  $beliefs
     * @return array{has_valid_json: bool, has_abcd_structure: bool, formality_consistent: bool, belief_referenced: bool, block_count_correct: bool, has_causal_hinge: bool, has_no_berater_sprech: bool, score: int}
     */
    public function evaluate(array $blocks, Formality $formality, array $beliefs, int $expectedExamples): array
    {
        $results = [
            'has_valid_json' => $this->checkValidJson($blocks),
            'has_abcd_structure' => $this->checkAbcdStructure($blocks),
            'formality_consistent' => $this->checkFormality($blocks, $formality),
            'belief_referenced' => $this->checkBeliefReference($blocks, $beliefs),
            'block_count_correct' => $this->checkBlockCount($blocks, $expectedExamples),
            'has_causal_hinge' => $this->checkCausalHinge($blocks),
            'has_no_berater_sprech' => $this->checkForbiddenTerms($blocks),
        ];

        return [...$results, 'score' => count(array_filter($results))];
    }

    /** @param array<int, array{block_type: string, label: string, content: string, belief_reference?: string}> $blocks */
    private function checkValidJson(array $blocks): bool
    {
        if (empty($blocks)) {
            return false;
        }

        foreach ($blocks as $block) {
            if (! isset($block['block_type'], $block['content'])) {
                return false;
            }
        }

        return true;
    }

    /** @param array<int, array{block_type: string, label: string, content: string, belief_reference?: string}> $blocks */
    private function checkAbcdStructure(array $blocks): bool
    {
        if (count($blocks) < 4) {
            return false;
        }

        // Check that blocks come in A, B, C, D groups
        $types = array_column($blocks, 'block_type');
        $chunks = array_chunk($types, 4);

        foreach ($chunks as $chunk) {
            if ($chunk !== ['A', 'B', 'C', 'D']) {
                return false;
            }
        }

        return true;
    }

    /** @param array<int, array{block_type: string, label: string, content: string, belief_reference?: string}> $blocks */
    private function checkFormality(array $blocks, Formality $formality): bool
    {
        $text = implode(' ', array_column($blocks, 'content'));

        if ($formality === Formality::Sie) {
            // Should NOT contain informal Du/dein/dir/dich as standalone words
            return ! preg_match('/\b(du|dein|deiner|deinem|deinen|dir|dich)\b/ui', $text);
        }

        // Du formality: should NOT contain formal Sie/Ihnen/Ihr in address context
        // Simple heuristic: look for "Sie" at word boundaries (capital S)
        return ! preg_match('/\b(Sie|Ihnen|Ihrem|Ihres|Ihrer)\b/u', $text);
    }

    /**
     * @param  array<int, array{block_type: string, label: string, content: string, belief_reference?: string}>  $blocks
     * @param  array<string>  $beliefs
     */
    private function checkBeliefReference(array $blocks, array $beliefs): bool
    {
        $cBlocks = array_filter($blocks, fn (array $b) => $b['block_type'] === 'C');

        if (empty($cBlocks)) {
            return false;
        }

        // Check 1: belief_reference field (explicit grounding signal)
        foreach ($cBlocks as $block) {
            $ref = $block['belief_reference'] ?? null;
            if ($ref) {
                $refWords = $this->extractMeaningfulWords(mb_strtolower($ref));
                foreach ($beliefs as $belief) {
                    $beliefWords = $this->extractMeaningfulWords(mb_strtolower($belief));
                    if (count(array_intersect($refWords, $beliefWords)) >= 3) {
                        return true;
                    }
                }
            }
        }

        // Check 2: C-block content word overlap (existing fallback)
        $cText = mb_strtolower(implode(' ', array_column($cBlocks, 'content')));
        $cWords = $this->extractMeaningfulWords($cText);

        foreach ($beliefs as $belief) {
            $beliefWords = $this->extractMeaningfulWords(mb_strtolower($belief));

            $overlap = count(array_intersect($cWords, $beliefWords));
            if ($overlap >= 3) {
                return true;
            }
        }

        return false;
    }

    /** @param array<int, array{block_type: string, label: string, content: string, belief_reference?: string}> $blocks */
    private function checkBlockCount(array $blocks, int $expectedExamples): bool
    {
        return count($blocks) === $expectedExamples * 4;
    }

    /**
     * Check if B→C transitions contain causal hinges ("weil", "denn", "da").
     * Returns true if at least 2/3 of the Wirklichkeiten have a causal hinge.
     *
     * @param  array<int, array{block_type: string, label: string, content: string, belief_reference?: string}>  $blocks
     */
    private function checkCausalHinge(array $blocks): bool
    {
        $chunks = array_chunk($blocks, 4);
        $totalWirklichkeiten = count($chunks);

        if ($totalWirklichkeiten === 0) {
            return false;
        }

        $hingeCount = 0;

        foreach ($chunks as $chunk) {
            $bContent = '';
            $cContent = '';

            foreach ($chunk as $block) {
                if (($block['block_type'] ?? '') === 'B') {
                    $bContent = $block['content'] ?? '';
                }
                if (($block['block_type'] ?? '') === 'C') {
                    $cContent = $block['content'] ?? '';
                }
            }

            $combinedText = $bContent.' '.$cContent;

            if (preg_match('/\b(weil|denn|da)\b/ui', $combinedText)) {
                $hingeCount++;
            }
        }

        $threshold = max(1, (int) ceil($totalWirklichkeiten * 2 / 3));

        return $hingeCount >= $threshold;
    }

    /**
     * Check if blocks contain forbidden Berater-Sprech terms.
     * Returns true if the text is CLEAN (no forbidden terms found).
     *
     * @param  array<int, array{block_type: string, label: string, content: string, belief_reference?: string}>  $blocks
     */
    private function checkForbiddenTerms(array $blocks): bool
    {
        $text = implode(' ', array_column($blocks, 'content'));

        return ! preg_match(FuchsVokabular::forbiddenTermsPattern(), $text);
    }

    /** @return array<string> */
    private function extractMeaningfulWords(string $text): array
    {
        $words = preg_split('/[\s,.\-;:!?()]+/', $text, -1, PREG_SPLIT_NO_EMPTY);

        return array_values(array_diff($words ?: [], $this->stopWords));
    }
}
