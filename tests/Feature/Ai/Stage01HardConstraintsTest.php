<?php

use App\Ai\Agents\Stage01WarmUpAgent;
use App\Models\Script;

// --- Block Hard Constraints ---

test('agent instructions contain B-block hard constraints', function () {
    $script = Script::factory()->create();
    $agent = new Stage01WarmUpAgent($script);

    $instructions = (string) $agent->instructions();

    expect($instructions)
        ->toContain('BLOCK-HARD-CONSTRAINTS')
        ->toContain('B-BLOCK')
        ->toContain('Startet SOFORT mit Szene/Handlung')
        ->toContain('Kennen Sie das')
        ->toContain('KEIN Scharnierwort (weil/denn/da) INNERHALB von B')
        ->toContain('KLISCHEE-BLACKLIST');
});

test('agent instructions contain C-block hard constraints with hinge rules', function () {
    $script = Script::factory()->create();
    $agent = new Stage01WarmUpAgent($script);

    $instructions = (string) $agent->instructions();

    expect($instructions)
        ->toContain('C-BLOCK')
        ->toContain('MUSS mit GENAU EINEM kausalen Scharnier starten')
        ->toContain('KEINE Doppel-Hinges')
        ->toContain('AKADEMIK-BLACKLIST')
        ->toContain('LONGING-EINZIGKEITS-REGEL');
});

test('agent instructions contain A-block max length constraint', function () {
    $script = Script::factory()->create();
    $agent = new Stage01WarmUpAgent($script);

    $instructions = (string) $agent->instructions();

    expect($instructions)
        ->toContain('A-BLOCK')
        ->toContain('MAXIMAL 1-3 Woerter');
});

test('agent instructions contain D-block variation constraint', function () {
    $script = Script::factory()->create();
    $agent = new Stage01WarmUpAgent($script);

    $instructions = (string) $agent->instructions();

    expect($instructions)
        ->toContain('D-BLOCK')
        ->toContain('MUSS ueber die 3 Wirklichkeiten variieren');
});

test('agent instructions contain klischee blacklist items', function () {
    $script = Script::factory()->create();
    $agent = new Stage01WarmUpAgent($script);

    $instructions = (string) $agent->instructions();

    expect($instructions)
        ->toContain('KLISCHEE-BLACKLIST')
        ->toContain('Wohnzimmer')
        ->toContain('Vertrag auf dem Tisch')
        ->toContain('schlaflose Naechte');
});

test('agent instructions contain akademik blacklist for C-block', function () {
    $script = Script::factory()->create();
    $agent = new Stage01WarmUpAgent($script);

    $instructions = (string) $agent->instructions();

    expect($instructions)
        ->toContain('AKADEMIK-BLACKLIST')
        ->toContain('Werthaltigkeit')
        ->toContain('Souveraenitaet')
        ->toContain('Synergie')
        ->toContain('Paradigma');
});

// --- 7-Point Self-Check ---

test('agent instructions contain 7-point self-check', function () {
    $script = Script::factory()->create();
    $agent = new Stage01WarmUpAgent($script);

    $instructions = (string) $agent->instructions();

    expect($instructions)
        ->toContain('7-PUNKTE-SELF-CHECK')
        ->toContain('A-LAENGE')
        ->toContain('B-SOFORT-START')
        ->toContain('KEIN-SCHARNIER-IN-B')
        ->toContain('C-STARTET-MIT-SCHARNIER')
        ->toContain('KLISCHEE-FREI')
        ->toContain('LONGING-EINZIGARTIGKEIT')
        ->toContain('D-VARIATION');
});

test('self-check contains actionable repair instructions for each point', function () {
    $script = Script::factory()->create();
    $agent = new Stage01WarmUpAgent($script);

    $instructions = (string) $agent->instructions();

    expect($instructions)
        ->toContain('Kuerzen!')
        ->toContain('Ersten Satz streichen')
        ->toContain('Scharnier nach C verschieben')
        ->toContain('Scharnier am Anfang von C einfuegen')
        ->toContain('branchenspezifisches Mikro-Detail ersetzen')
        ->toContain('Anderes Longing waehlen')
        ->toContain('Anderen Tag waehlen');
});

// --- Repair Mode ---

test('agent instructions contain repair mode specification', function () {
    $script = Script::factory()->create();
    $agent = new Stage01WarmUpAgent($script);

    $instructions = (string) $agent->instructions();

    expect($instructions)
        ->toContain('REPAIR-MODE')
        ->toContain('Korrektur-Hinweise')
        ->toContain('Minimale Reparatur')
        ->toContain('Preserve-Prinzip')
        ->toContain('Kein Rundumschlag');
});

test('repair mode contains natural language hint examples', function () {
    $script = Script::factory()->create();
    $agent = new Stage01WarmUpAgent($script);

    $instructions = (string) $agent->instructions();

    expect($instructions)
        ->toContain('Wirklichkeit 1 (B): nutze 1 MirrorToken in B')
        ->toContain('Wirklichkeit 2 (C): nutze Longing-Cluster');
});

test('repair mode specifies preserve array concept', function () {
    $script = Script::factory()->create();
    $agent = new Stage01WarmUpAgent($script);

    $instructions = (string) $agent->instructions();

    expect($instructions)
        ->toContain('preserve')
        ->toContain('NICHT veraendern');
});

// --- Few-Shot Compliance ---

test('fallback few-shots have B-blocks without hinges', function () {
    $script = Script::factory()->create();
    $agent = new Stage01WarmUpAgent($script);

    $ref = new ReflectionMethod($agent, 'fallbackFewShots');
    $messages = $ref->invoke($agent);

    $assistantMessages = array_filter($messages, fn ($m) => $m->role->value === 'assistant');

    foreach ($assistantMessages as $msg) {
        $decoded = json_decode($msg->content, true);
        foreach ($decoded['wirklichkeiten'] as $w) {
            $bText = $w['b'];
            // B-block should not contain hinge words as standalone causal connectors
            // Pattern: match standalone "weil", "denn", "da" as sentence connectors (not as part of words)
            expect($bText)->not->toMatch('/\b(weil|denn)\b/');
            // "da" at start of B would be caught as connector, but "da" within scene descriptions
            // like "darueber" is fine — only standalone "da" followed by space as connector matters
        }
    }
});

test('fallback few-shots have C-blocks starting with a hinge', function () {
    $script = Script::factory()->create();
    $agent = new Stage01WarmUpAgent($script);

    $ref = new ReflectionMethod($agent, 'fallbackFewShots');
    $messages = $ref->invoke($agent);

    $assistantMessages = array_filter($messages, fn ($m) => $m->role->value === 'assistant');

    foreach ($assistantMessages as $msg) {
        $decoded = json_decode($msg->content, true);
        foreach ($decoded['wirklichkeiten'] as $w) {
            $cText = trim($w['c']);
            expect($cText)->toMatch('/^(da|denn|weil)\b/');
        }
    }
});

test('fallback few-shots have no "Kennen Sie das" in B-blocks', function () {
    $script = Script::factory()->create();
    $agent = new Stage01WarmUpAgent($script);

    $ref = new ReflectionMethod($agent, 'fallbackFewShots');
    $messages = $ref->invoke($agent);

    $assistantMessages = array_filter($messages, fn ($m) => $m->role->value === 'assistant');

    foreach ($assistantMessages as $msg) {
        $decoded = json_decode($msg->content, true);
        foreach ($decoded['wirklichkeiten'] as $w) {
            expect(strtolower($w['b']))->not->toContain('kennen sie das');
        }
    }
});

test('fallback few-shots have varying D-blocks per scenario', function () {
    $script = Script::factory()->create();
    $agent = new Stage01WarmUpAgent($script);

    $ref = new ReflectionMethod($agent, 'fallbackFewShots');
    $messages = $ref->invoke($agent);

    $assistantMessages = array_values(array_filter($messages, fn ($m) => $m->role->value === 'assistant'));

    foreach ($assistantMessages as $msg) {
        $decoded = json_decode($msg->content, true);
        $dTags = collect($decoded['wirklichkeiten'])->pluck('d')->all();
        // All D-tags within one scenario should be unique
        expect(count(array_unique($dTags)))->toBe(count($dTags));
    }
});

test('fallback few-shots use different A-starters across wirklichkeiten', function () {
    $script = Script::factory()->create();
    $agent = new Stage01WarmUpAgent($script);

    $ref = new ReflectionMethod($agent, 'fallbackFewShots');
    $messages = $ref->invoke($agent);

    $assistantMessages = array_values(array_filter($messages, fn ($m) => $m->role->value === 'assistant'));

    foreach ($assistantMessages as $msg) {
        $decoded = json_decode($msg->content, true);
        $aStarters = collect($decoded['wirklichkeiten'])->pluck('a')->all();
        expect(count(array_unique($aStarters)))->toBe(count($aStarters));
    }
});

test('fallback few-shots reasoning includes self-check documentation', function () {
    $script = Script::factory()->create();
    $agent = new Stage01WarmUpAgent($script);

    $ref = new ReflectionMethod($agent, 'fallbackFewShots');
    $messages = $ref->invoke($agent);

    $assistantMessages = array_filter($messages, fn ($m) => $m->role->value === 'assistant');

    foreach ($assistantMessages as $msg) {
        $decoded = json_decode($msg->content, true);
        expect($decoded['reasoning'])
            ->toContain('BEDUERFNIS-KOMPASS')
            ->toContain('Self-Check')
            ->toContain('B ohne Hinge')
            ->toContain('C startet mit genau 1 Hinge')
            ->toContain('keine Schablonen')
            ->toContain('D variiert');
    }
});

test('fallback few-shots represent contrasting industries', function () {
    $script = Script::factory()->create();
    $agent = new Stage01WarmUpAgent($script);

    $ref = new ReflectionMethod($agent, 'fallbackFewShots');
    $messages = $ref->invoke($agent);

    $userMessages = array_values(array_filter($messages, fn ($m) => $m->role->value === 'user'));

    // Selector returns 2 user messages — they must reference different industries
    expect($userMessages)->toHaveCount(2);

    $first = $userMessages[0]->content;
    $second = $userMessages[1]->content;

    // Both must mention a Branche
    expect($first)->toContain('Branche:');
    expect($second)->toContain('Branche:');

    // Industries must differ (extract Branche line)
    preg_match('/Branche:\s*(.+)/i', $first, $m1);
    preg_match('/Branche:\s*(.+)/i', $second, $m2);
    expect($m1[1])->not->toBe($m2[1], 'Both scenarios should be from different industries');
});

test('fallback few-shots represent contrasting channels', function () {
    $script = Script::factory()->create();
    $agent = new Stage01WarmUpAgent($script);

    // The full pool must contain diverse channels
    $ref = new ReflectionMethod($agent, 'fallbackFewShotsPool');
    $ref->setAccessible(true);
    $pool = $ref->invoke($agent);

    $allContent = collect($pool)->map(fn ($item) => $item['user']->content)->implode(' ');

    // Pool should contain multiple channel types
    expect($allContent)->toContain('POS');
    expect($allContent)->toContain('Telefon');
});

// --- EMPATHY-DETAIL-KORREKTUR header fix ---

test('GenerateScriptStage uses EMPATHY-DETAIL-KORREKTUR for policy-based repair hints', function () {
    $reflection = new ReflectionClass(\App\Jobs\GenerateScriptStage::class);
    $source = file_get_contents($reflection->getFileName());

    expect($source)
        ->toContain('EMPATHY-DETAIL-KORREKTUR')
        ->not->toMatch('/"\n\nEMPATHY-KORREKTUR:\\\\n/');
});

test('ScriptOrchestratorAgent still uses EMPATHY-KORREKTUR for generic empathy hints', function () {
    $reflection = new ReflectionClass(\App\Ai\Agents\ScriptOrchestratorAgent::class);
    $source = file_get_contents($reflection->getFileName());

    expect($source)->toContain('EMPATHY-KORREKTUR:');
});
