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

    /*
    |--------------------------------------------------------------------------
    | Wirklichkeit Spec (Unbestreitbare Wirklichkeiten)
    |--------------------------------------------------------------------------
    */

    'wirklichkeit_spec' => [
        'version' => env('VENDITORIX_WIRKLICHKEIT_SPEC_VERSION', '1.0'),

        // A-Teil Intensitaets-Staffelung: Synonym-Sets pro Stufe
        'a_staffelung' => [
            'hoch' => ['vermutlich', 'sehr wahrscheinlich', 'erfahrungsgemaess', 'typischerweise', 'sicherlich', 'zweifellos'],
            'mittel' => ['wahrscheinlich', 'oft', 'nicht selten', 'ich koennte mir vorstellen', 'es hat sich gezeigt'],
            'niedrig' => ['vielleicht', 'moeglicherweise', 'kann sein', 'koennte', 'unter umstaenden', 'eventuell'],
        ],

        // D-Teil Variations-Tags pro Layer
        'd_variation' => [
            'environment' => ['nicht wahr?', 'oder?', 'kennen Sie das?'],
            'experience' => ['oder?', 'nicht wahr?', 'stimmt das?'],
            'values' => ["stimmt's?", 'sehe ich das richtig?', 'oder nicht?'],
        ],

        // Kausale Scharnier-Woerter (Hinge)
        'hinge_patterns' => ['weil', 'denn', 'da', 'damit', 'sodass', 'nur wenn', 'erst wenn', 'sobald'],

        // Longing/Gain Synonym-Cluster fuer C-Teil-Validierung
        'longing_clusters' => [
            'sicherheit' => ['sicherheit', 'klarheit', 'kontrolle', 'ruhe', 'vertrauen', 'gewissheit', 'planungssicherheit'],
            'freiheit' => ['freiheit', 'souveraenitaet', 'unabhaengigkeit', 'selbstbestimmung', 'entlastung'],
            'wertschaetzung' => ['wertschaetzung', 'respekt', 'anerkennung', 'partnerschaft', 'augenhoehe'],
            'qualitaet' => ['qualitaet', 'nachhaltigkeit', 'verbindlichkeit', 'messbarkeit', 'bestaendigkeit'],
        ],

        // Premium/Hard-Mode Steuerung
        'require_empathy_map_for_premium' => (bool) env('VENDITORIX_REQUIRE_EMPATHY_MAP_PREMIUM', false),
        'hard_reject_on_spec_violation' => (bool) env('VENDITORIX_HARD_REJECT_SPEC', false),

        // Validierungs-Thresholds
        'thresholds' => [
            'mirror_token_min' => 1,
            'longing_min' => 1,
            'hinge_required' => true,
            'a_staffelung_required' => true,
            'd_variation_required' => true,
        ],

        // Scene-Klischee-Blacklist fuer B-Teile
        'scene_cliche_patterns' => [
            'wohnzimmer',
            'vertrag auf dem tisch',
            'telefon klingelt',
            'e-mail-postfach quillt ueber',
            'chef ruft an',
            'bildschirm leuchtet',
            'schlaflose naechte',
            'am tisch',
            'auf dem tisch',
            'broschuere',
            'prospekt',
            'kuechentisch',
            'sofa',
            'am schreibtisch',
        ],

        // Akademik-Blacklist fuer C-Teile
        'akademik_blacklist' => [
            'werthaltigkeit', 'souveraenitaet', 'implementierung', 'synergie',
            'paradigma', 'kompetenz', 'transformation', 'exzellenz',
            'potenzial', 'nachhaltigkeit', 'signifikant', 'manifestiert',
            'konsolidierung', 'valorisierung', 'partizipation',
        ],

        // C-Schablonen-Patterns (Regex) — Phrasen die "fast-gut" klingen aber hohl sind
        'c_schablonen_patterns' => [
            'echte\s+\w+\s+(entsteht|zeigt\s+sich|beginnt|waechst)',
            'wahre\s+\w+\s+(entsteht|zeigt\s+sich|beginnt)',
            'bedeutet,?\s+dass',
            'zeigt\s+sich\s+(immer\s+)?(darin|dort|dann)',
            'sich\s+(immer\s+)?(darin|dort|dann)\s+zeigt',
            'nur\s+dort\s+(entsteht|beginnt|waechst)',
        ],

        // Verbotene B-Starter-Phrasen (zusaetzlich zu A-Staffelung-Overlap)
        'forbidden_b_starters' => [
            'kennen sie das',
            'kennen sie diesen moment',
            'sie kennen das',
            'sie kennen sicher',
            'man kennt das',
        ],
    ],

];
