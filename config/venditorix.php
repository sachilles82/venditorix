<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Empathy Kernel
    |--------------------------------------------------------------------------
    */

    'empathy_kernel' => [
        'required' => (bool) env('VENDITORIX_EMPATHY_KERNEL_REQUIRED', true),
        'llm_enrichment' => (bool) env('VENDITORIX_EMPATHY_LLM_ENRICHMENT', true),
        'llm_mode' => env('VENDITORIX_EMPATHY_LLM_MODE', 'fallback'),
    ],

    /*
    |--------------------------------------------------------------------------
    | Belief Resonance
    |--------------------------------------------------------------------------
    */

    'belief_resonance' => [
        'scorer' => env('VENDITORIX_BELIEF_SCORER', 'keyword'),
        'top_k' => (int) env('VENDITORIX_BELIEF_TOP_K', 3),
    ],

    /*
    |--------------------------------------------------------------------------
    | Quality Evaluator
    |--------------------------------------------------------------------------
    */

    'evaluator' => [
        'empathy_rejects_hard' => (bool) env('VENDITORIX_EMPATHY_REJECTS_HARD', false),
    ],

];
