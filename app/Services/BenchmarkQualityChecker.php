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
    private const HINGE_WORDS = ['weil', 'denn', 'da'];

    private const HINGE_PATTERN = '/\b(weil|denn|da)\b/ui';

    private const HINGE_PATTERN_START = '/^\s*(weil|denn|da)\b/ui';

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
     * @param  array{checks?: array}|null  $policyAudit  Policy audit from validateWirklichkeiten (single source of truth for new checks)
     * @return array{hard_cap_applied: bool, hard_cap_reason: ?string, hard_cap_max_score: ?float, thorn_violations: array<ThornViolation>, evaluation: array}
     */
    public function enforceHardCaps(array $blocks, array $beliefs, array $aiEvaluation, ?array $policyAudit = null): array
    {
        $violations = [];
        $capScore = null;
        $reasons = [];
        $formeltreueCapScore = null;
        $natuerlichkeitCapScore = null;

        // Check 1: Dornen-Cross-Match (B + C blocks)
        $bcBlocks = array_filter($blocks, fn (array $b) => in_array($b['block_type'] ?? '', ['B', 'C']));

        foreach ($beliefs as $belief) {
            foreach ($bcBlocks as $block) {
                $violation = PsychologicalThornMap::findViolation($belief, $block['content']);
                if ($violation) {
                    $violations[] = $violation;
                    $this->lowerCap($capScore, 1.5);
                    $blockType = $block['block_type'] ?? '?';
                    $reasons[] = "Dornen-Verletzung: \"{$violation->violatingWord}\" (Cluster {$violation->clusterName}) in {$blockType}-Teil";
                }
            }
        }

        // Check 2: Berater-Sprech (all blocks)
        $allText = implode(' ', array_column($blocks, 'content'));
        if (preg_match(FuchsVokabular::forbiddenTermsPattern(), $allText, $matches)) {
            $this->lowerCap($capScore, 2.0);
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
                $this->lowerCap($capScore, 1.5);
                $reasons[] = "Ebenen-Bruch: \"{$matches[0]}\" auf {$layer->label()}-Ebene verboten";
            }
        }

        // Check 4: Policy-audit-based hard caps (single source of truth)
        $policyChecks = $policyAudit['checks'] ?? [];

        $formeltreueChecks = ['hinge_in_b', 'single_hinge_in_c', 'c_starts_with_hinge'];
        foreach ($formeltreueChecks as $checkName) {
            if (isset($policyChecks[$checkName]) && ! ($policyChecks[$checkName]['passed'] ?? true)) {
                $this->lowerCap($formeltreueCapScore, 2.0);
                $reasons[] = "Formeltreue-Verletzung: {$checkName}";
            }
        }

        $natuerlichkeitChecks = [
            'b_starter_overlap' => 2.0,
            'scene_cliche' => 2.5,
            'akademik_in_c' => 2.0,
            'c_schablonen' => 1.5,
            'forbidden_b_starters' => 2.0,
            'dornen' => 1.5,
        ];
        foreach ($natuerlichkeitChecks as $checkName => $maxScore) {
            if (isset($policyChecks[$checkName]) && ! ($policyChecks[$checkName]['passed'] ?? true)) {
                $this->lowerCap($natuerlichkeitCapScore, $maxScore);
                $reasons[] = "Natuerlichkeit-Verletzung: {$checkName}";
            }
        }

        // Merge dimension-specific caps into overall cap
        if ($formeltreueCapScore !== null) {
            $this->lowerCap($capScore, $formeltreueCapScore);
        }
        if ($natuerlichkeitCapScore !== null) {
            $this->lowerCap($capScore, $natuerlichkeitCapScore);
        }

        // Apply caps
        $evaluation = $aiEvaluation;
        $hardCapApplied = $capScore !== null;

        if ($hardCapApplied) {
            foreach ($evaluation['evaluations'] as &$eval) {
                $eval['overall'] = min($eval['overall'], $capScore);

                if ($formeltreueCapScore !== null && isset($eval['scores']['formeltreue'])) {
                    $eval['scores']['formeltreue'] = min($eval['scores']['formeltreue'], $formeltreueCapScore);
                }
                if ($natuerlichkeitCapScore !== null && isset($eval['scores']['natuerlichkeit'])) {
                    $eval['scores']['natuerlichkeit'] = min($eval['scores']['natuerlichkeit'], $natuerlichkeitCapScore);
                }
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
     * Check C blocks contain longing/gain reference.
     * NOTE: Hinge checking is handled exclusively by checkSingleHingeInC(),
     * checkCStartsWithHinge(), and checkHingeInB(). This method only checks longing.
     *
     * @param  array<int, array{block_type: string, content: string, example_index?: int}>  $blocks
     * @param  array<string>  $longings
     * @return array{passed: bool, violations: array<string>, repairs: array<string>}
     */
    public function checkLongingAndHingeInC(array $blocks, array $longings): array
    {
        $cBlocks = collect($blocks)->where('block_type', 'C');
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

        foreach ($cBlocks as $cBlock) {
            $idx = $cBlock['example_index'] ?? '?';
            $cContent = mb_strtolower($cBlock['content']);

            // Check longing only (no hinge — that's handled by dedicated checks)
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

    /**
     * Check that each C block contains exactly one causal hinge word.
     *
     * @param  array<int, array{block_type: string, content: string, example_index?: int}>  $blocks
     * @return array{passed: bool, violations: array<string>, repairs: array<array{check: string, example_index: int|string, layer: string, hint: string, preserve: array<string>}>}
     */
    public function checkSingleHingeInC(array $blocks): array
    {
        $cBlocks = collect($blocks)->where('block_type', 'C');
        $violations = [];
        $repairs = [];

        foreach ($cBlocks as $cBlock) {
            $idx = $cBlock['example_index'] ?? '?';
            $layer = $cBlock['psychological_layer'] ?? 'unknown';
            $content = $cBlock['content'];

            preg_match_all(self::HINGE_PATTERN, $content, $matches);
            $count = count($matches[0] ?? []);

            if ($count !== 1) {
                $found = $count === 0 ? 'keines' : "{$count} Stueck";
                $violations[] = "Wirklichkeit {$idx}: C-Teil enthaelt {$found} Scharnier-Wort (erwartet: genau 1)";
                $repairs[] = [
                    'check' => 'single_hinge_in_c',
                    'example_index' => $idx,
                    'layer' => $layer,
                    'hint' => $count === 0
                        ? 'Fuege genau ein Scharnier-Wort (weil/denn/da) am Anfang von C ein.'
                        : 'Entferne ueberzaehlige Scharnier-Woerter aus C. Behalte nur das erste.',
                    'preserve' => ['a_staffelung', 'mirror_token_b', 'd_variation'],
                ];
            }
        }

        return [
            'passed' => empty($violations),
            'violations' => $violations,
            'repairs' => $repairs,
        ];
    }

    /**
     * Check that B blocks do NOT contain causal hinge words (weil/denn/da).
     *
     * @param  array<int, array{block_type: string, content: string, example_index?: int}>  $blocks
     * @return array{passed: bool, violations: array<string>, repairs: array<array{check: string, example_index: int|string, layer: string, hint: string, preserve: array<string>}>}
     */
    public function checkHingeInB(array $blocks): array
    {
        $bBlocks = collect($blocks)->where('block_type', 'B');
        $violations = [];
        $repairs = [];

        foreach ($bBlocks as $bBlock) {
            $idx = $bBlock['example_index'] ?? '?';
            $layer = $bBlock['psychological_layer'] ?? 'unknown';
            $content = $bBlock['content'];

            if (preg_match(self::HINGE_PATTERN, $content, $matches)) {
                $violations[] = "Wirklichkeit {$idx}: B-Teil enthaelt Scharnier-Wort '{$matches[1]}'";
                $repairs[] = [
                    'check' => 'hinge_in_b',
                    'example_index' => $idx,
                    'layer' => $layer,
                    'hint' => "Entferne '{$matches[1]}' aus B. C beginnt stattdessen mit '{$matches[1]}'.",
                    'preserve' => ['mirror_token_b', 'no_hinge_in_b', 'layer_dramaturgie'],
                ];
            }
        }

        return [
            'passed' => empty($violations),
            'violations' => $violations,
            'repairs' => $repairs,
        ];
    }

    /**
     * Check that each C block starts with a causal hinge word.
     *
     * @param  array<int, array{block_type: string, content: string, example_index?: int}>  $blocks
     * @return array{passed: bool, violations: array<string>, repairs: array<array{check: string, example_index: int|string, layer: string, hint: string, preserve: array<string>}>}
     */
    public function checkCStartsWithHinge(array $blocks): array
    {
        $cBlocks = collect($blocks)->where('block_type', 'C');
        $violations = [];
        $repairs = [];

        foreach ($cBlocks as $cBlock) {
            $idx = $cBlock['example_index'] ?? '?';
            $layer = $cBlock['psychological_layer'] ?? 'unknown';
            $content = $cBlock['content'];

            if (! preg_match(self::HINGE_PATTERN_START, $content)) {
                $violations[] = "Wirklichkeit {$idx}: C-Teil startet nicht mit Scharnier-Wort (weil/denn/da)";
                $repairs[] = [
                    'check' => 'c_starts_with_hinge',
                    'example_index' => $idx,
                    'layer' => $layer,
                    'hint' => "Setze 'weil', 'denn' oder 'da' an den Anfang von C.",
                    'preserve' => ['mirror_token_b', 'a_staffelung', 'layer_dramaturgie'],
                ];
            }
        }

        return [
            'passed' => empty($violations),
            'violations' => $violations,
            'repairs' => $repairs,
        ];
    }

    /**
     * Check that B blocks do NOT start with an A-Starter word.
     *
     * @param  array<int, array{block_type: string, content: string, example_index?: int}>  $blocks
     * @return array{passed: bool, violations: array<string>, repairs: array<array{check: string, example_index: int|string, layer: string, hint: string, preserve: array<string>}>}
     */
    public function checkBStarterOverlap(array $blocks): array
    {
        $aStarterSets = config('venditorix.wirklichkeit_spec.a_staffelung', []);
        $allStarters = collect($aStarterSets)->flatten()->map(fn (string $s) => mb_strtolower($s))->all();

        $bBlocks = collect($blocks)->where('block_type', 'B');
        $violations = [];
        $repairs = [];

        foreach ($bBlocks as $bBlock) {
            $idx = $bBlock['example_index'] ?? '?';
            $layer = $bBlock['psychological_layer'] ?? 'unknown';
            $contentLower = mb_strtolower(trim($bBlock['content']));

            foreach ($allStarters as $starter) {
                if (str_starts_with($contentLower, $starter)) {
                    $violations[] = "Wirklichkeit {$idx}: B-Teil startet mit A-Starter-Wort '{$starter}'";
                    $repairs[] = [
                        'check' => 'b_starter_overlap',
                        'example_index' => $idx,
                        'layer' => $layer,
                        'hint' => "Entferne '{$starter}' am B-Anfang. B muss sofort mit einer Szene starten.",
                        'preserve' => ['a_staffelung', 'mirror_token_b', 'layer_dramaturgie'],
                    ];

                    break;
                }
            }
        }

        return [
            'passed' => empty($violations),
            'violations' => $violations,
            'repairs' => $repairs,
        ];
    }

    /**
     * Check B blocks for forbidden starter phrases (e.g. "Kennen Sie das").
     * These are empathy-faking phrases that break immersion.
     *
     * @param  array<int, array{block_type: string, content: string, example_index?: int}>  $blocks
     * @return array{passed: bool, violations: array<string>, repairs: array<array{check: string, example_index: int|string, layer: string, hint: string, preserve: array<string>}>}
     */
    public function checkForbiddenBStarters(array $blocks): array
    {
        $forbidden = config('venditorix.wirklichkeit_spec.forbidden_b_starters', []);

        if (empty($forbidden)) {
            return ['passed' => true, 'violations' => [], 'repairs' => []];
        }

        $bBlocks = collect($blocks)->where('block_type', 'B');
        $violations = [];
        $repairs = [];

        foreach ($bBlocks as $bBlock) {
            $idx = $bBlock['example_index'] ?? '?';
            $layer = $bBlock['psychological_layer'] ?? 'unknown';
            $contentLower = mb_strtolower($bBlock['content']);

            foreach ($forbidden as $phrase) {
                if (str_contains($contentLower, $phrase)) {
                    $violations[] = "Wirklichkeit {$idx}: B-Teil enthaelt verbotene Phrase '{$phrase}'";
                    $repairs[] = [
                        'check' => 'forbidden_b_starters',
                        'example_index' => $idx,
                        'layer' => $layer,
                        'hint' => "Entferne '{$phrase}' und starte B direkt mit einer konkreten Szene/Handlung.",
                        'preserve' => ['mirror_token_b', 'a_staffelung', 'layer_dramaturgie'],
                    ];

                    break;
                }
            }
        }

        return [
            'passed' => empty($violations),
            'violations' => $violations,
            'repairs' => $repairs,
        ];
    }

    /**
     * Check B blocks for cliche patterns. Cliche is only allowed if used_scene_anchor explicitly contains it.
     *
     * @param  array<int, array{block_type: string, content: string, example_index?: int, meta?: array|null}>  $blocks
     * @return array{passed: bool, violations: array<string>, repairs: array<array{check: string, example_index: int|string, layer: string, hint: string, preserve: array<string>}>}
     */
    public function checkSceneCliche(array $blocks): array
    {
        $clichePatterns = config('venditorix.wirklichkeit_spec.scene_cliche_patterns', [
            'wohnzimmer', 'vertrag auf dem tisch', 'telefon klingelt',
            'e-mail-postfach quillt ueber', 'chef ruft an',
            'bildschirm leuchtet', 'schlaflose naechte',
        ]);

        $bBlocks = collect($blocks)->where('block_type', 'B');
        $violations = [];
        $repairs = [];

        foreach ($bBlocks as $bBlock) {
            $idx = $bBlock['example_index'] ?? '?';
            $layer = $bBlock['psychological_layer'] ?? 'unknown';
            $contentLower = mb_strtolower($bBlock['content']);

            $sceneAnchor = $bBlock['meta']['used_scene_anchor'] ?? null;
            $anchorValues = $sceneAnchor
                ? implode(' ', array_map(fn (mixed $v) => mb_strtolower((string) $v), array_values($sceneAnchor)))
                : '';

            foreach ($clichePatterns as $cliche) {
                if (str_contains($contentLower, $cliche)) {
                    if ($sceneAnchor && str_contains($anchorValues, $cliche)) {
                        continue;
                    }

                    $violations[] = "Wirklichkeit {$idx}: B-Teil enthaelt Klischee '{$cliche}'";
                    $repairs[] = [
                        'check' => 'scene_cliche',
                        'example_index' => $idx,
                        'layer' => $layer,
                        'hint' => "Ersetze '{$cliche}' durch ein branchenspezifisches Mikro-Detail.",
                        'preserve' => ['mirror_token_b', 'a_staffelung', 'layer_dramaturgie'],
                    ];
                }
            }
        }

        return [
            'passed' => empty($violations),
            'violations' => $violations,
            'repairs' => $repairs,
        ];
    }

    /**
     * Check C blocks for akademik-blacklist words.
     *
     * @param  array<int, array{block_type: string, content: string, example_index?: int}>  $blocks
     * @return array{passed: bool, violations: array<string>, repairs: array<array{check: string, example_index: int|string, layer: string, hint: string, preserve: array<string>}>}
     */
    public function checkAkademikInC(array $blocks): array
    {
        $blacklist = config('venditorix.wirklichkeit_spec.akademik_blacklist', [
            'werthaltigkeit', 'souveraenitaet', 'implementierung', 'synergie',
            'paradigma', 'kompetenz', 'transformation', 'exzellenz',
            'potenzial', 'nachhaltigkeit',
        ]);

        $blacklistRegex = '/\b('.implode('|', array_map(fn (string $w) => preg_quote($w, '/'), $blacklist)).')\b/ui';

        $cBlocks = collect($blocks)->where('block_type', 'C');
        $violations = [];
        $repairs = [];

        foreach ($cBlocks as $cBlock) {
            $idx = $cBlock['example_index'] ?? '?';
            $layer = $cBlock['psychological_layer'] ?? 'unknown';

            if (preg_match($blacklistRegex, $cBlock['content'], $matches)) {
                $found = mb_strtolower($matches[1]);
                $violations[] = "Wirklichkeit {$idx}: C-Teil enthaelt Akademik-Wort '{$found}'";
                $repairs[] = [
                    'check' => 'akademik_in_c',
                    'example_index' => $idx,
                    'layer' => $layer,
                    'hint' => "Ersetze '{$found}' durch ein alltagssprachliches Synonym.",
                    'preserve' => ['longing_hinge_c', 'mirror_token_b', 'layer_dramaturgie'],
                ];
            }
        }

        return [
            'passed' => empty($violations),
            'violations' => $violations,
            'repairs' => $repairs,
        ];
    }

    /**
     * Check C blocks for template/schablonen phrases that sound "almost good" but are hollow.
     *
     * @param  array<int, array{block_type: string, content: string, example_index?: int}>  $blocks
     * @return array{passed: bool, violations: array<string>, repairs: array<array{check: string, example_index: int|string, layer: string, hint: string, preserve: array<string>}>}
     */
    public function checkCSchablonen(array $blocks): array
    {
        $patterns = config('venditorix.wirklichkeit_spec.c_schablonen_patterns', []);

        if (empty($patterns)) {
            return ['passed' => true, 'violations' => [], 'repairs' => []];
        }

        $combinedRegex = '/('.implode('|', $patterns).')/ui';

        $cBlocks = collect($blocks)->where('block_type', 'C');
        $violations = [];
        $repairs = [];

        foreach ($cBlocks as $cBlock) {
            $idx = $cBlock['example_index'] ?? '?';
            $layer = $cBlock['psychological_layer'] ?? 'unknown';

            if (preg_match($combinedRegex, $cBlock['content'], $matches)) {
                $found = mb_strtolower(trim($matches[0]));
                $violations[] = "Wirklichkeit {$idx}: C-Schablone '{$found}' gefunden";
                $repairs[] = [
                    'check' => 'c_schablonen',
                    'example_index' => $idx,
                    'layer' => $layer,
                    'hint' => "Ersetze die Schablone '{$found}' durch einen konkreten, alltagssprachlichen Satz ohne abstrakte Formeln.",
                    'preserve' => ['longing_hinge_c', 'single_hinge_in_c', 'mirror_token_b'],
                ];
            }
        }

        return [
            'passed' => empty($violations),
            'violations' => $violations,
            'repairs' => $repairs,
        ];
    }

    /**
     * Check B and C blocks for Dornen (thorn words) that conflict with the belief cluster.
     *
     * @param  array<int, array{block_type: string, content: string, example_index?: int, psychological_layer?: string}>  $blocks
     * @param  array<string>  $beliefs
     * @return array{passed: bool, violations: array<string>, repairs: array<array{check: string, example_index: int|string, layer: string, hint: string, preserve: array<string>}>}
     */
    public function checkDornen(array $blocks, array $beliefs): array
    {
        $bcBlocks = collect($blocks)->whereIn('block_type', ['B', 'C']);
        $violations = [];
        $repairs = [];

        foreach ($beliefs as $belief) {
            foreach ($bcBlocks as $block) {
                $violation = PsychologicalThornMap::findViolation($belief, $block['content']);
                if ($violation) {
                    $idx = $block['example_index'] ?? '?';
                    $blockType = $block['block_type'] ?? '?';
                    $layer = $block['psychological_layer'] ?? 'unknown';
                    $violations[] = "Wirklichkeit {$idx}: Dorn \"{$violation->violatingWord}\" (Cluster {$violation->clusterName}) in {$blockType}-Teil";
                    $repairs[] = [
                        'check' => 'dornen',
                        'example_index' => $idx,
                        'layer' => $layer,
                        'hint' => "Ersetze \"{$violation->violatingWord}\" — Wort gehoert zum Dorn-Cluster {$violation->clusterName} und triggert den Belief \"{$belief}\".",
                        'preserve' => ['longing_hinge_c', 'single_hinge_in_c', 'mirror_token_b'],
                    ];
                }
            }
        }

        return [
            'passed' => empty($violations),
            'violations' => $violations,
            'repairs' => $repairs,
        ];
    }

    private function lowerCap(?float &$cap, float $max): void
    {
        $cap = min($cap ?? $max, $max);
    }

    private function containsAnyToken(string $haystack, array $tokens): bool
    {
        return collect($tokens)->contains(
            fn (string $token) => str_contains($haystack, mb_strtolower($token))
        );
    }
}
