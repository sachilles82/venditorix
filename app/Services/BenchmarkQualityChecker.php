<?php

namespace App\Services;

use App\Enums\Formality;
use App\Enums\PsychologicalLayer;
use App\Support\DramaturgieProfile;
use App\Support\EbenenResonanz;
use App\Support\FuchsVokabular;
use App\Support\PsychologicalThornMap;
use App\Support\ThornViolation;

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

    /**
     * Phase 2: Deterministic post-AI sanitizer.
     * Checks for K.O. violations and overrides scores when the AI missed them.
     *
     * @param  array<int, array{block_type: string, content: string, psychological_layer?: string}>  $blocks
     * @param  array<string>  $beliefs
     * @return array{hard_cap_applied: bool, hard_cap_reason: ?string, hard_cap_max_score: ?float, thorn_violations: array<ThornViolation>, evaluation: array}
     */
    public function enforceHardCaps(array $blocks, array $beliefs, array $aiEvaluation): array
    {
        $violations = [];
        $capScore = null;
        $reasons = [];

        // Check 1: Dornen-Cross-Match (only C-blocks)
        $cBlocks = array_filter($blocks, fn (array $b) => ($b['block_type'] ?? '') === 'C');

        foreach ($beliefs as $belief) {
            foreach ($cBlocks as $block) {
                $violation = PsychologicalThornMap::findViolation($belief, $block['content']);
                if ($violation) {
                    $violations[] = $violation;
                    $capScore = min($capScore ?? 1.5, 1.5);
                    $reasons[] = "Dornen-Verletzung: \"{$violation->violatingWord}\" (Cluster {$violation->clusterName}) in C-Teil";
                }
            }
        }

        // Check 2: Berater-Sprech (all blocks)
        $allText = implode(' ', array_column($blocks, 'content'));
        if (preg_match(FuchsVokabular::forbiddenTermsPattern(), $allText, $matches)) {
            $capScore = min($capScore ?? 2.0, 2.0);
            $reasons[] = "Berater-Sprech: \"{$matches[1]}\" gefunden";
        }

        // Check 3: Ebenen-Bruch (per layer)
        foreach ($blocks as $block) {
            $layerValue = $block['psychological_layer'] ?? null;
            if (! $layerValue) {
                continue;
            }

            $layer = PsychologicalLayer::tryFrom($layerValue);
            if (! $layer) {
                continue;
            }

            $pattern = EbenenResonanz::forbiddenWordsPattern($layer);
            if (preg_match($pattern, $block['content'], $matches)) {
                $capScore = min($capScore ?? 1.5, 1.5);
                $reasons[] = "Ebenen-Bruch: \"{$matches[0]}\" auf {$layer->label()}-Ebene verboten";
            }
        }

        // Apply caps
        $evaluation = $aiEvaluation;
        $hardCapApplied = $capScore !== null;

        if ($hardCapApplied) {
            foreach ($evaluation['evaluations'] as &$eval) {
                $eval['overall'] = min($eval['overall'], $capScore);
            }
            unset($eval);

            $evaluation['recommends_certification'] = false;
        }

        return [
            'hard_cap_applied' => $hardCapApplied,
            'hard_cap_reason' => $hardCapApplied ? implode('; ', $reasons) : null,
            'hard_cap_max_score' => $capScore,
            'thorn_violations' => $violations,
            'evaluation' => $evaluation,
        ];
    }

    /**
     * Check A-Teil intensity descends across wirklichkeiten (hoch → mittel → niedrig).
     *
     * @param  array<int, array{block_type: string, content: string, example_index?: int, psychological_layer?: string}>  $blocks
     * @return array{passed: bool, violations: array<string>, repairs: array<string>}
     */
    public function checkAStaffelung(array $blocks): array
    {
        $aBlocks = collect($blocks)->where('block_type', 'A')->sortBy('example_index')->values();
        $sets = config('venditorix.wirklichkeit_spec.a_staffelung', []);
        $violations = [];
        $repairs = [];

        foreach ($aBlocks as $block) {
            $idx = $block['example_index'] ?? '?';
            $layer = $block['psychological_layer'] ?? null;
            $psychLayer = $layer ? PsychologicalLayer::tryFrom($layer) : null;

            if (! $psychLayer) {
                continue;
            }

            $profile = DramaturgieProfile::forLayer($psychLayer);
            $expectedLevel = $profile->aIntensitaet;
            $content = mb_strtolower($block['content']);

            if (! $this->containsAnyToken($content, $sets[$expectedLevel] ?? [])) {
                $violations[] = "Wirklichkeit {$idx} ({$layer}): A-Teil erwartet Intensitaet '{$expectedLevel}', kein passendes Synonym gefunden";
                $suggestedStarters = implode(', ', array_map(fn (string $s) => '"'.ucfirst($s).'"', $sets[$expectedLevel] ?? []));
                $repairs[] = "Wirklichkeit {$idx}: Verwende A-Starter aus Set {$expectedLevel}: {$suggestedStarters}";
            }
        }

        return [
            'passed' => empty($violations),
            'violations' => $violations,
            'repairs' => $repairs,
        ];
    }

    /**
     * Check D-Teil varies across wirklichkeiten (not all the same tag).
     *
     * @param  array<int, array{block_type: string, content: string, example_index?: int, psychological_layer?: string}>  $blocks
     * @return array{passed: bool, violations: array<string>, repairs: array<string>}
     */
    public function checkDVariation(array $blocks): array
    {
        $configTags = config('venditorix.wirklichkeit_spec.d_variation', []);
        $groups = collect($blocks)->groupBy('example_index');
        $violations = [];
        $repairs = [];
        $dContents = [];

        foreach ($groups as $idx => $group) {
            $dBlock = $group->firstWhere('block_type', 'D');
            if (! $dBlock) {
                continue;
            }

            $content = mb_strtolower(trim($dBlock['content']));
            $dContents[] = $content;

            // Layer-conformity check
            $layer = $group->first()['psychological_layer'] ?? null;
            if ($layer && isset($configTags[$layer]) && ! $this->containsAnyToken($content, $configTags[$layer])) {
                $expected = implode(', ', $configTags[$layer]);
                $violations[] = "Wirklichkeit {$idx}: D-Tag gehoert nicht zum Layer '{$layer}' — erwartet: {$expected}";
                $repairs[] = "Wirklichkeit {$idx}: Verwende D-Tag aus Layer {$layer}: {$expected}";
            }
        }

        // Uniqueness check
        if (count(array_unique($dContents)) < min(2, count($dContents))) {
            $allTags = collect($configTags)->flatten()->unique()->implode(', ');
            array_unshift($violations, 'Alle D-Teile verwenden denselben Tag — Variation fehlt');
            array_unshift($repairs, "Variiere D-Tags, z.B.: {$allTags}");
        }

        return [
            'passed' => empty($violations),
            'violations' => $violations,
            'repairs' => $repairs,
        ];
    }

    /**
     * Check B blocks contain at least one mirror token (case-insensitive substring match).
     *
     * @param  array<int, array{block_type: string, content: string, example_index?: int}>  $blocks
     * @param  array<string>  $mirrorTokens
     * @return array{passed: bool, violations: array<string>, repairs: array<string>}
     */
    public function checkMirrorTokenInB(array $blocks, array $mirrorTokens): array
    {
        if (empty($mirrorTokens)) {
            return ['passed' => true, 'violations' => [], 'repairs' => []];
        }

        $bBlocks = collect($blocks)->where('block_type', 'B');
        $violations = [];

        foreach ($bBlocks as $block) {
            if (! $this->containsAnyToken(mb_strtolower($block['content']), $mirrorTokens)) {
                $idx = $block['example_index'] ?? '?';
                $violations[] = "Wirklichkeit {$idx}: Kein Mirror Token im B-Teil gefunden";
            }
        }

        return [
            'passed' => empty($violations),
            'violations' => $violations,
            'repairs' => empty($violations) ? [] : $mirrorTokens,
        ];
    }

    /**
     * Check C blocks contain longing/gain reference AND a causal hinge.
     *
     * @param  array<int, array{block_type: string, content: string, example_index?: int}>  $blocks
     * @param  array<string>  $longings
     * @return array{passed: bool, violations: array<string>, repairs: array<string>}
     */
    public function checkLongingAndHingeInC(array $blocks, array $longings): array
    {
        $cBlocks = collect($blocks)->where('block_type', 'C');
        $bBlocks = collect($blocks)->where('block_type', 'B');
        $hingePatterns = config('venditorix.wirklichkeit_spec.hinge_patterns', ['weil', 'denn', 'da']);
        $longingClusters = config('venditorix.wirklichkeit_spec.longing_clusters', []);
        $violations = [];
        $repairs = [];

        // Build expanded longing set from clusters
        $normalizedLongings = collect($longings)->map(fn (string $l) => mb_strtolower($l));
        $expandedLongings = collect($longingClusters)
            ->filter(fn (array $terms) => $normalizedLongings->intersect(
                collect($terms)->map(fn (string $t) => mb_strtolower($t))
            )->isNotEmpty())
            ->flatten()
            ->merge($longings)
            ->map(fn (string $l) => mb_strtolower($l))
            ->unique()
            ->values()
            ->all();

        // Pre-build combined hinge regex
        $hingeRegex = '/\b('.implode('|', array_map(
            fn (string $p) => preg_quote($p, '/'),
            $hingePatterns
        )).')\b/ui';

        foreach ($cBlocks as $cBlock) {
            $idx = $cBlock['example_index'] ?? '?';
            $cContent = mb_strtolower($cBlock['content']);

            // Check hinge in B→C transition
            $bContent = $bBlocks->firstWhere('example_index', $cBlock['example_index'] ?? null);
            $combinedText = ($bContent['content'] ?? '').' '.$cContent;

            if (! preg_match($hingeRegex, $combinedText)) {
                $hingeList = implode(', ', $hingePatterns);
                $violations[] = "Wirklichkeit {$idx}: Kein kausales Scharnier im B→C-Uebergang";
                $repairs[] = "Verwende ein Scharnier-Wort: {$hingeList}";
            }

            // Check longing
            if (! $this->containsAnyToken($cContent, $expandedLongings)) {
                $longingList = implode(', ', array_slice($longings, 0, 5));
                $violations[] = "Wirklichkeit {$idx}: Kein Longing/Gain-Anker im C-Teil";
                $repairs[] = "Verankere ein Longing: {$longingList}";
            }
        }

        return [
            'passed' => empty($violations),
            'violations' => $violations,
            'repairs' => $repairs,
        ];
    }

    private function containsAnyToken(string $haystack, array $tokens): bool
    {
        return collect($tokens)->contains(
            fn (string $token) => str_contains($haystack, mb_strtolower($token))
        );
    }
}
