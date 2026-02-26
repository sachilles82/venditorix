<?php

namespace App\Services\Scoring;

use App\Ai\Support\EmpathyKernel;
use App\Contracts\BeliefResonanceScorer;
use Illuminate\Support\Collection;

class NullResonanceScorer implements BeliefResonanceScorer
{
    public function scoreAndRank(Collection $beliefs, EmpathyKernel $kernel): array
    {
        return [
            'primary' => $beliefs->first(),
            'supporting' => $beliefs->slice(1)->values()->all(),
            'scores' => $beliefs->mapWithKeys(fn ($b) => [$b->id => 0.0])->all(),
        ];
    }
}
