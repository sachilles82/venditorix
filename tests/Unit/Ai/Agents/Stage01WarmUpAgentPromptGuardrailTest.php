<?php

use App\Ai\Agents\Stage01WarmUpAgent;
use App\Models\Industry;
use App\Models\Script;

uses(Tests\TestCase::class, Illuminate\Foundation\Testing\RefreshDatabase::class);

// ==============================
// Guardrail: FULL POOL — no C-Schablonen, no Akademik, correct hinge placement
// ==============================

it('fallbackFewShotsPool contains no c_schablonen or akademik in C blocks and correct hinge placement', function () {
    $script = Script::factory()->create();
    $agent = new Stage01WarmUpAgent($script);
    $method = new ReflectionMethod($agent, 'fallbackFewShotsPool');
    $method->setAccessible(true);
    $messages = $method->invoke($agent);

    $cSchablonen = config('venditorix.wirklichkeit_spec.c_schablonen_patterns', [
        'echte\s+\w+\s+(entsteht|zeigt\s+sich|beginnt|waechst)',
        'wahre\s+\w+\s+(entsteht|zeigt\s+sich|beginnt)',
        'bedeutet,?\s+dass',
        'zeigt\s+sich\s+(immer\s+)?(darin|dort|dann)',
        'nur\s+dort\s+(entsteht|beginnt|waechst)',
    ]);

    $combinedRegex = '/('.implode('|', $cSchablonen).')/ui';

    $akademikBlacklist = config('venditorix.wirklichkeit_spec.akademik_blacklist', [
        'werthaltigkeit', 'souveraenitaet', 'implementierung', 'synergie',
        'paradigma', 'kompetenz', 'transformation', 'exzellenz',
        'potenzial', 'nachhaltigkeit', 'signifikant', 'manifestiert',
        'konsolidierung', 'valorisierung', 'partizipation',
    ]);

    $assistantCount = 0;

    foreach ($messages as $item) {
        // Each pool item is ['category' => string, 'user' => Message, 'assistant' => Message]
        $assistantMsg = $item['assistant'];

        $assistantCount++;
        $decoded = json_decode($assistantMsg->content, true);

        expect($decoded)->not->toBeNull('Assistant message is not valid JSON')
            ->and($decoded)->toHaveKey('wirklichkeiten');

        foreach ($decoded['wirklichkeiten'] as $i => $w) {
            $cContent = mb_strtolower($w['c']);
            $bContent = mb_strtolower($w['b']);

            // No C-Schablonen in C
            expect(preg_match($combinedRegex, $cContent))
                ->toBe(0, "Pool scenario {$assistantCount}, Wirklichkeit {$i}: C-Schablone in C: '{$cContent}'");

            // No Akademik in C
            foreach ($akademikBlacklist as $term) {
                expect(str_contains($cContent, $term))
                    ->toBeFalse("Pool scenario {$assistantCount}, W{$i}: akademik '{$term}' in C: '{$cContent}'");
            }

            // No standalone 'weil' or 'denn' in B
            expect(preg_match('/\bweil\b/ui', $bContent))
                ->toBe(0, "Pool scenario {$assistantCount}, W{$i}: hinge 'weil' in B: '{$bContent}'");
            expect(preg_match('/\bdenn\b/ui', $bContent))
                ->toBe(0, "Pool scenario {$assistantCount}, W{$i}: hinge 'denn' in B: '{$bContent}'");

            // C starts with exactly one hinge (weil|denn|da)
            expect(preg_match('/^(weil|denn|da)\b/ui', trim($cContent)))
                ->toBe(1, "Pool scenario {$assistantCount}, W{$i}: C does not start with hinge: '{$cContent}'");
        }
    }

    // Pool must contain at least 6 scenarios
    expect($assistantCount)->toBeGreaterThanOrEqual(6, 'Pool must have at least 6 scenario pairs');
});

// ==============================
// Selector: returns exactly 2 pairs (4 messages) and is deterministic
// ==============================

it('fallbackFewShots returns exactly 4 messages (2 user+assistant pairs)', function () {
    $script = Script::factory()->create();
    $agent = new Stage01WarmUpAgent($script);
    $method = new ReflectionMethod($agent, 'fallbackFewShots');
    $method->setAccessible(true);
    $messages = $method->invoke($agent);

    expect($messages)->toHaveCount(4);
    expect($messages[0]->role->value)->toBe('user');
    expect($messages[1]->role->value)->toBe('assistant');
    expect($messages[2]->role->value)->toBe('user');
    expect($messages[3]->role->value)->toBe('assistant');
});

it('fallbackFewShots is deterministic for the same script', function () {
    $script = Script::factory()->create();
    $agent = new Stage01WarmUpAgent($script);
    $method = new ReflectionMethod($agent, 'fallbackFewShots');
    $method->setAccessible(true);

    $first = $method->invoke($agent);
    $second = $method->invoke($agent);

    expect($first[0]->content)->toBe($second[0]->content);
    expect($first[1]->content)->toBe($second[1]->content);
    expect($first[2]->content)->toBe($second[2]->content);
    expect($first[3]->content)->toBe($second[3]->content);
});

it('fallbackFewShots selects matching + cross-industry for broker industry', function () {
    $industry = Industry::factory()->create(['name' => 'Finance / Broker']);
    $script = Script::factory()->create(['industry_id' => $industry->id]);
    $agent = new Stage01WarmUpAgent($script);
    $method = new ReflectionMethod($agent, 'fallbackFewShots');
    $method->setAccessible(true);
    $messages = $method->invoke($agent);

    // First user message should reference broker context
    $firstUser = mb_strtolower($messages[0]->content);
    expect(str_contains($firstUser, 'broker') || str_contains($firstUser, 'finance'))
        ->toBeTrue('First scenario should match broker industry');

    // Second user message should NOT be broker
    $secondUser = mb_strtolower($messages[2]->content);
    $isBroker = str_contains($secondUser, 'broker') || str_contains($secondUser, 'finance');
    expect($isBroker)->toBeFalse('Second scenario should be cross-industry (not broker)');
});

it('fallbackFewShots selects matching + cross-industry for handwerk industry', function () {
    $industry = Industry::factory()->create(['name' => 'Bau / Handwerk']);
    $script = Script::factory()->create(['industry_id' => $industry->id]);
    $agent = new Stage01WarmUpAgent($script);
    $method = new ReflectionMethod($agent, 'fallbackFewShots');
    $method->setAccessible(true);
    $messages = $method->invoke($agent);

    $firstUser = mb_strtolower($messages[0]->content);
    expect(
        str_contains($firstUser, 'bau') ||
        str_contains($firstUser, 'handwerk') ||
        str_contains($firstUser, 'sanierung')
    )->toBeTrue('First scenario should match handwerk industry');

    $secondUser = mb_strtolower($messages[2]->content);
    $isHandwerk = str_contains($secondUser, 'handwerk') || str_contains($secondUser, 'sanierung');
    expect($isHandwerk)->toBeFalse('Second scenario should be cross-industry');
});

// ==============================
// FORM ONLY instruction present in prompt
// ==============================

it('messages include form-only instruction before few-shots', function () {
    $script = Script::factory()->create();
    $agent = new Stage01WarmUpAgent($script);

    // messages() returns iterable — check that a form-only system hint is present
    $method = new ReflectionMethod($agent, 'messages');
    $messages = $method->invoke($agent);
    $allContent = collect($messages)->map(fn ($m) => $m->content)->implode(' ');

    expect(str_contains($allContent, 'NUR FORM') || str_contains($allContent, 'FORM'))
        ->toBeTrue('Messages should include a FORM-ONLY instruction');
});

// ==============================
// Guardrail: system prompt free of C-Schablonen as GOOD examples
// ==============================

it('system prompt contains no c_schablonen as GOOD examples', function () {
    $script = Script::factory()->create();
    $agent = new Stage01WarmUpAgent($script);
    $method = new ReflectionMethod($agent, 'instructions');
    $prompt = $method->invoke($agent);

    $forbiddenGoodPatterns = [
        'echte Partnerschaften nur dann entstehen',
        'echte Planungssicherheit nur dort entsteht',
        'nachhaltiges Vertrauen nur dort waechst',
        'echte Klarheit immer nur dort entsteht',
        'echte Wirksamkeit entsteht nur dort',
        'echte Augenhoehe und echtes Miteinander erst dann entstehen',
    ];

    foreach ($forbiddenGoodPatterns as $pattern) {
        expect(str_contains($prompt, $pattern))
            ->toBeFalse("System prompt still contains C-Schablone pattern: '{$pattern}'");
    }
});

// ==============================
// Guardrail: StageAgent helpers free of C-Schablonen as GOOD examples
// ==============================

it('StageAgent prompt helpers contain no c_schablonen as GOOD examples', function () {
    $script = Script::factory()->create();
    $agent = new Stage01WarmUpAgent($script);

    $methods = ['abstractionLiftInstruction', 'logicBridgeInstruction'];

    foreach ($methods as $methodName) {
        $method = new ReflectionMethod($agent, $methodName);
        $method->setAccessible(true);
        $text = $method->invoke($agent);

        $forbiddenInGood = [
            'entsteht nur dort',
            'entsteht, wo',
            'waechst nur dort',
            'zeigt sich darin',
            'nur dort entstehen',
        ];

        foreach ($forbiddenInGood as $pattern) {
            expect(preg_match('/(?:GUT|RICHTIG)[^"]*"[^"]*'.preg_quote($pattern).'/i', $text))
                ->toBe(0, "Method {$methodName} teaches C-Schablone as GOOD: '{$pattern}'");
        }
    }
});

// ==============================
// Guardrail: Stage01 camera rule allows mental verbs, no strict triplet
// ==============================

it('Stage01 prompt does not forbid mental verbs in B', function () {
    $script = Script::factory()->create();
    $agent = new Stage01WarmUpAgent($script);
    $method = new ReflectionMethod($agent, 'instructions');
    $prompt = $method->invoke($agent);

    $mentalVerbs = ['erleben', 'denken', 'spueren', 'fragen'];

    foreach ($mentalVerbs as $verb) {
        expect(preg_match('/VERBOT[^}]{0,200}'.preg_quote($verb).'/si', $prompt))
            ->toBe(0, "Stage01 prompt forbids mental verb '{$verb}' in B-Teil");
    }
});

it('Stage01 prompt does not require strict ORT+HANDLUNG+GEGENSTAND', function () {
    $script = Script::factory()->create();
    $agent = new Stage01WarmUpAgent($script);
    $method = new ReflectionMethod($agent, 'instructions');
    $prompt = $method->invoke($agent);

    expect(str_contains($prompt, 'mindestens 2 von 3'))
        ->toBeFalse('Stage01 prompt still requires strict ORT+HANDLUNG+GEGENSTAND (2 of 3)');
});

// ==============================
// Guardrail: Stage01 no nominalization density
// ==============================

it('Stage01 prompt does not contain nominalization density requirements', function () {
    $script = Script::factory()->create();
    $agent = new Stage01WarmUpAgent($script);
    $method = new ReflectionMethod($agent, 'instructions');
    $prompt = $method->invoke($agent);

    expect(str_contains($prompt, 'Nominalisierungs-Dichte'))
        ->toBeFalse('Stage01 prompt contains nominalization density requirement');
    expect(str_contains($prompt, 'Nominalisierungs-Pflicht'))
        ->toBeFalse('Stage01 prompt contains nominalization requirement');
});

// ==============================
// Guardrail: CustomerNeed promptHint — no akademik
// ==============================

it('CustomerNeed promptHint contains no akademik blacklist terms', function () {
    $akademikBlacklist = config('venditorix.wirklichkeit_spec.akademik_blacklist', [
        'werthaltigkeit', 'souveraenitaet', 'implementierung', 'synergie',
        'paradigma', 'kompetenz', 'transformation', 'exzellenz',
        'potenzial', 'nachhaltigkeit', 'signifikant', 'manifestiert',
        'konsolidierung', 'valorisierung', 'partizipation',
    ]);

    $extraForbidden = ['transparenz', 'planungssicherheit', 'klarheit', 'entscheidungssicherheit'];
    $allForbidden = array_merge($akademikBlacklist, $extraForbidden);

    foreach (\App\Enums\CustomerNeed::cases() as $need) {
        $hint = mb_strtolower($need->promptHint());

        foreach ($allForbidden as $term) {
            expect(str_contains($hint, $term))
                ->toBeFalse("CustomerNeed::{$need->name} promptHint contains akademik term '{$term}'");
        }
    }
});
