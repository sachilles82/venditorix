<?php

namespace App\Contracts;

use App\Ai\Support\EmpathyKernel;
use App\Models\Belief;
use Illuminate\Support\Collection;

interface BeliefResonanceScorer
{
    /**
     * @param  Collection<int, Belief>  $beliefs
     * @return array{primary: Belief, supporting: array<int, Belief>, scores: array<int, float>}
     */
    public function scoreAndRank(Collection $beliefs, EmpathyKernel $kernel): array;
}
