<?php

namespace App\Services\Scoring;

use App\Ai\Support\EmpathyKernel;
use App\Contracts\BeliefResonanceScorer;
use Illuminate\Support\Collection;

class KeywordResonanceScorer implements BeliefResonanceScorer
{
    /** @var array<int, string> */
    private const STOPWORDS = [
        'der', 'die', 'das', 'und', 'oder', 'ist', 'ein', 'eine',
        'zu', 'von', 'mit', 'auf', 'fuer', 'nicht', 'sich', 'den',
        'dem', 'des', 'dass', 'wie', 'auch', 'noch', 'nach', 'bei',
        'wir', 'sie', 'ihr', 'uns', 'man', 'es', 'ich', 'er', 'nur',
        'kann', 'schon', 'wenn', 'aber', 'hat', 'mehr', 'am', 'im',
        'an', 'so', 'als', 'vor', 'bis', 'ueber', 'um', 'was', 'mal',
        'alle',
    ];

    private const WEIGHT_MIRROR_TOKENS = 3.0;

    private const WEIGHT_FEARS_LONGINGS = 2.0;

    private const WEIGHT_DOUBTS = 1.5;

    private const WEIGHT_DECISION_CRITERIA = 1.0;

    private const PHRASE_MATCH_SCORE = 0.4;

    private const TOKEN_OVERLAP_SCORE = 0.4;

    public function scoreAndRank(Collection $beliefs, EmpathyKernel $kernel): array
    {
        $scored = $beliefs->mapWithKeys(fn ($belief) => [
            $belief->id => ['belief' => $belief, 'score' => $this->score($belief->text, $kernel)],
        ])->sortByDesc('score');

        $topK = (int) config('venditorix.belief_resonance.top_k', 3);
        $topBeliefs = $scored->take($topK);

        $primary = $topBeliefs->first()['belief'];
        $supporting = $topBeliefs->slice(1)->pluck('belief')->values()->all();
        $scores = $scored->map(fn ($item) => $item['score'])->all();

        return [
            'primary' => $primary,
            'supporting' => $supporting,
            'scores' => $scores,
        ];
    }

    private function score(string $beliefText, EmpathyKernel $kernel): float
    {
        $beliefTokens = $this->normalize($beliefText);
        $beliefLower = mb_strtolower($beliefText);

        if (empty($beliefTokens)) {
            return 0.0;
        }

        $totalScore = 0.0;
        $maxPossible = 0.0;

        $fields = [
            [$kernel->mirrorTokens, self::WEIGHT_MIRROR_TOKENS],
            [$kernel->fears, self::WEIGHT_FEARS_LONGINGS],
            [$kernel->longings, self::WEIGHT_FEARS_LONGINGS],
            [$kernel->doubts, self::WEIGHT_DOUBTS],
            [$kernel->decisionCriteria, self::WEIGHT_DECISION_CRITERIA],
        ];

        foreach ($fields as [$phrases, $weight]) {
            if (empty($phrases)) {
                continue;
            }

            $maxPossible += $weight * (self::PHRASE_MATCH_SCORE + self::TOKEN_OVERLAP_SCORE);

            $phraseMatch = 0.0;
            foreach ($phrases as $phrase) {
                if (str_contains($beliefLower, mb_strtolower($phrase))) {
                    $phraseMatch = self::PHRASE_MATCH_SCORE;
                    break;
                }
            }

            $kernelTokens = [];
            foreach ($phrases as $phrase) {
                $kernelTokens = array_merge($kernelTokens, $this->normalize($phrase));
            }
            $kernelTokens = array_unique($kernelTokens);

            if (! empty($kernelTokens)) {
                $overlap = count(array_intersect($beliefTokens, $kernelTokens));
                $tokenScore = ($overlap / count($kernelTokens)) * self::TOKEN_OVERLAP_SCORE;
            } else {
                $tokenScore = 0.0;
            }

            $totalScore += $weight * ($phraseMatch + $tokenScore);
        }

        if ($maxPossible <= 0.0) {
            return 0.0;
        }

        return round(min(max($totalScore / $maxPossible, 0.0), 1.0), 4);
    }

    /**
     * Normalize text: lowercase, strip punctuation, filter stopwords, return unique tokens.
     *
     * @return array<int, string>
     */
    private function normalize(string $text): array
    {
        $text = mb_strtolower($text);
        $text = preg_replace('/[^\p{L}\p{N}\s]/u', ' ', $text);
        $words = preg_split('/\s+/', trim($text), -1, PREG_SPLIT_NO_EMPTY);

        return array_values(array_unique(
            array_filter($words, fn ($w) => ! in_array($w, self::STOPWORDS) && mb_strlen($w) > 1)
        ));
    }
}
