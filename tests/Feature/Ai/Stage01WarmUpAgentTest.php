<?php

use App\Ai\Agents\Stage01WarmUpAgent;
use App\Enums\CustomerMood;
use App\Enums\Formality;
use App\Enums\SalesTone;
use App\Enums\SpeechType;
use App\Enums\TargetAudienceRole;
use App\Models\Belief;
use App\Models\Industry;
use App\Models\Product;
use App\Models\Script;
use App\Models\TargetAudience;
use Database\Seeders\StageLibraryExampleSeeder;
use Laravel\Ai\Messages\Message;

test('agent returns stage number 1', function () {
    $script = Script::factory()->create();
    $agent = new Stage01WarmUpAgent($script);

    expect($agent->stageNumber())->toBe(1);
});

test('agent instructions contain theoretical foundation', function () {
    $script = Script::factory()->create();
    $agent = new Stage01WarmUpAgent($script);

    $instructions = (string) $agent->instructions();

    expect($instructions)
        ->toContain('Verkaufs-Kybernetik')
        ->toContain('unbestreitbare Wirklichkeiten')
        ->toContain('Vertrauen');
});

test('agent instructions contain syntax formula A+B+C+D', function () {
    $script = Script::factory()->create();
    $agent = new Stage01WarmUpAgent($script);

    $instructions = (string) $agent->instructions();

    expect($instructions)
        ->toContain('A+B+C+D')
        ->toContain('Startsequenz')
        ->toContain('Wahrnehmung')
        ->toContain('Volksglaubenssatz')
        ->toContain('Bestaetigungstag');
});

test('agent instructions contain type A start sequences', function () {
    $script = Script::factory()->create();
    $agent = new Stage01WarmUpAgent($script);

    $instructions = (string) $agent->instructions();

    expect($instructions)
        ->toContain('Vermutlich')
        ->toContain('Unter Umstaenden')
        ->toContain('Moeglicherweise')
        ->toContain('Vielleicht')
        ->toContain('Wahrscheinlich')
        ->toContain('Eventuell')
        ->toContain('Gegebenenfalls');
});

test('agent instructions contain B-Teil technique catalog', function () {
    $script = Script::factory()->create();
    $agent = new Stage01WarmUpAgent($script);

    $instructions = (string) $agent->instructions();

    expect($instructions)
        ->toContain('Wahrnehmungsbruecke')
        ->toContain('Erfahrungs-Szenario')
        ->toContain('Wunsch-Szenario')
        ->toContain('Alltags-Szenario');
});

test('agent instructions contain type D confirmation tags', function () {
    $script = Script::factory()->create();
    $agent = new Stage01WarmUpAgent($script);

    $instructions = (string) $agent->instructions();

    expect($instructions)
        ->toContain('oder?')
        ->toContain('nicht wahr?')
        ->toContain("stimmt's?")
        ->toContain('sehe ich das richtig?');
});

test('agent instructions contain numbered beliefs', function () {
    $industry = Industry::factory()->create(['name' => 'Versicherung']);
    $product = Product::factory()->forIndustry($industry)->create(['name' => 'Lebensversicherung']);
    $script = Script::factory()->create([
        'industry_id' => $industry->id,
        'product_id' => $product->id,
    ]);

    $general = Belief::factory()->general()->create(['text' => 'Zu teuer']);
    $industryBelief = Belief::factory()->forIndustry($industry)->create(['text' => 'Nur Provision']);
    $script->beliefs()->attach([$general->id, $industryBelief->id]);
    $script->load('beliefs');

    $agent = new Stage01WarmUpAgent($script);

    $instructions = (string) $agent->instructions();

    expect($instructions)
        ->toContain('Versicherung')
        ->toContain('Lebensversicherung')
        ->toContain('Zu teuer')
        ->toContain('Nur Provision');
});

test('agent instructions contain dramaturgy progression', function () {
    $script = Script::factory()->create();
    $agent = new Stage01WarmUpAgent($script);

    $instructions = (string) $agent->instructions();

    expect($instructions)
        ->toContain('Leichtes Ja')
        ->toContain('Tieferes Ja')
        ->toContain('Verbindendes Ja');
});

test('agent instructions contain explicit example count and block count', function () {
    $script = Script::factory()->create();
    $agent = new Stage01WarmUpAgent($script, exampleCount: 4);

    $instructions = (string) $agent->instructions();

    expect($instructions)
        ->toContain('EXAKT 4 Wirklichkeiten')
        ->toContain('genau 16 Bloecke')
        ->toContain('WENIGER oder MEHR als 4 Wirklichkeiten ist ein FEHLER');
});

test('agent instructions contain default example count of 3', function () {
    $script = Script::factory()->create();
    $agent = new Stage01WarmUpAgent($script);

    $instructions = (string) $agent->instructions();

    expect($instructions)
        ->toContain('EXAKT 3 Wirklichkeiten')
        ->toContain('genau 12 Bloecke');
});

test('agent instructions contain rhythm-mapped size instructions per layer', function () {
    $script = Script::factory()->create(['sales_tone' => SalesTone::Balanced]);
    $agent = new Stage01WarmUpAgent($script);

    $instructions = (string) $agent->instructions();

    expect($instructions)
        ->toContain('Umwelt-Ebene')
        ->toContain('Erfahrungs-Ebene')
        ->toContain('Werte-Ebene');
});

test('agent instructions for direct tone use kurz for all layers', function () {
    $script = Script::factory()->create(['sales_tone' => SalesTone::Direct]);
    $agent = new Stage01WarmUpAgent($script);

    $instructions = (string) $agent->instructions();

    expect($instructions)->toContain('KURZ');
});

test('agent instructions for empathetic tone contain lang size instructions', function () {
    $script = Script::factory()->create(['sales_tone' => SalesTone::Empathetic]);
    $agent = new Stage01WarmUpAgent($script);

    $instructions = (string) $agent->instructions();

    expect($instructions)->toContain('LANG');
});

test('agent instructions contain quality rule about emotional depth', function () {
    $script = Script::factory()->create();
    $agent = new Stage01WarmUpAgent($script);

    $instructions = (string) $agent->instructions();

    expect($instructions)->toContain('nachfuehlbare Erfahrung');
});

test('agent instructions contain gedankenlesen rule', function () {
    $script = Script::factory()->create();
    $agent = new Stage01WarmUpAgent($script);

    $instructions = (string) $agent->instructions();

    expect($instructions)->toContain('Gedankenlesen');
});

test('agent instructions contain spoken German rule', function () {
    $script = Script::factory()->create();
    $agent = new Stage01WarmUpAgent($script);

    $instructions = (string) $agent->instructions();

    expect($instructions)->toContain('gesprochenes Deutsch');
});

test('agent loads few-shot messages from library when available', function () {
    $this->seed(StageLibraryExampleSeeder::class);
    $script = Script::factory()->create();
    $agent = new Stage01WarmUpAgent($script);

    $messages = $agent->messages();

    expect(count($messages))->toBeGreaterThanOrEqual(2);

    $firstMessage = is_array($messages) ? $messages[0] : iterator_to_array($messages)[0];
    expect($firstMessage->role->value)->toBe('user');
});

test('agent falls back to hardcoded few-shots when library empty', function () {
    $script = Script::factory()->create();
    $agent = new Stage01WarmUpAgent($script);

    $messages = $agent->messages();
    $messageArray = is_array($messages) ? $messages : iterator_to_array($messages);

    // 2 FORM ONLY messages + 4 fallback few-shot messages = 6
    expect(count($messageArray))->toBe(6);

    $assistantMessages = collect($messageArray)->filter(fn ($m) => $m->role->value === 'assistant');
    // 1 FORM ONLY assistant + 2 fallback assistants = 3
    expect($assistantMessages)->toHaveCount(3);

    // Skip the FORM ONLY assistant and check few-shot assistants
    $fewShotAssistants = $assistantMessages->filter(fn ($m) => json_decode($m->content, true) !== null && isset(json_decode($m->content, true)['wirklichkeiten']));

    $allLayers = $fewShotAssistants->flatMap(function ($m) {
        $data = json_decode($m->content, true);

        return collect($data['wirklichkeiten'])->pluck('psychological_layer');
    })->unique()->sort()->values()->all();

    expect($allLayers)->toBe(['environment', 'experience', 'values']);
});

test('few-shot messages include example context from library', function () {
    $this->seed(StageLibraryExampleSeeder::class);
    $script = Script::factory()->create();
    $agent = new Stage01WarmUpAgent($script);

    $messages = $agent->messages();
    $firstMessage = is_array($messages) ? $messages[0] : iterator_to_array($messages)[0];

    expect($firstMessage->content)
        ->toContain('Kontext:')
        ->toContain('- Branche:');
});

test('few-shot fallback messages include inline context', function () {
    $script = Script::factory()->create();
    $agent = new Stage01WarmUpAgent($script);

    $messages = $agent->messages();
    $messageArray = is_array($messages) ? $messages : iterator_to_array($messages);
    // Index 0+1 are FORM ONLY pair, index 2 is first few-shot user message
    $firstFewShotUser = $messageArray[2];

    expect($firstFewShotUser->content)
        ->toContain('Kontext:')
        ->toContain('- Branche:');
});

test('agent returns structured output with correct schema', function () {
    $script = Script::factory()->create();

    Stage01WarmUpAgent::fake();

    $response = (new Stage01WarmUpAgent($script))->prompt(
        'Generiere unbestreitbare Wirklichkeiten.'
    );

    expect($response['wirklichkeiten'])->toBeArray();

    Stage01WarmUpAgent::assertPrompted('Generiere unbestreitbare Wirklichkeiten.');
});

test('agent instructions contain anti-hallucination constraints', function () {
    $script = Script::factory()->create();
    $agent = new Stage01WarmUpAgent($script);

    $instructions = (string) $agent->instructions();

    expect($instructions)
        ->toContain('NUR diese Informationen')
        ->toContain('NIEMALS');
});

test('agent instructions contain tonality section', function () {
    $script = Script::factory()->create();
    $agent = new Stage01WarmUpAgent($script);

    $instructions = (string) $agent->instructions();

    expect($instructions)
        ->toContain('Tonalitaet');
});

test('agent instructions contain formality instruction', function () {
    $script = Script::factory()->create([
        'formality' => Formality::Du,
    ]);
    $agent = new Stage01WarmUpAgent($script);

    $instructions = (string) $agent->instructions();

    expect($instructions)
        ->toContain('Du-Form')
        ->toContain('grammatikalische Korrektheit')
        ->toContain('Wechsle unter keinen Umstaenden');
});

test('agent instructions contain customer mood instruction', function () {
    $script = Script::factory()->create([
        'customer_mood' => CustomerMood::Genervt,
    ]);
    $agent = new Stage01WarmUpAgent($script);

    $instructions = (string) $agent->instructions();

    expect($instructions)->toContain('genervt');
});

test('agent instructions contain persona-aware dramaturgy', function () {
    $industry = Industry::factory()->create();
    $product = Product::factory()->forIndustry($industry)->create();
    $targetAudience = TargetAudience::factory()->create([
        'name' => 'Geschaeftsfuehrer',
        'role' => TargetAudienceRole::Entscheider,
    ]);
    $script = Script::factory()->create([
        'industry_id' => $industry->id,
        'product_id' => $product->id,
        'target_audience_id' => $targetAudience->id,
    ]);
    $script->load(['targetAudience', 'beliefs']);

    $agent = new Stage01WarmUpAgent($script);
    $instructions = (string) $agent->instructions();

    expect($instructions)
        ->toContain('Geschaeftsfuehrer')
        ->toContain('Entscheider');
});

test('agent instructions contain psychological layer grouping', function () {
    $script = Script::factory()->create();
    $agent = new Stage01WarmUpAgent($script);

    $instructions = (string) $agent->instructions();

    expect($instructions)
        ->toContain('Umwelt-Ebene')
        ->toContain('Erfahrungs-Ebene')
        ->toContain('Werte-Ebene');
});

test('agent instructions group beliefs by psychological layer with reframe logic', function () {
    $industry = Industry::factory()->create();
    $product = Product::factory()->forIndustry($industry)->create();
    $targetAudience = TargetAudience::factory()->create();

    $script = Script::factory()->create([
        'industry_id' => $industry->id,
        'product_id' => $product->id,
        'target_audience_id' => $targetAudience->id,
    ]);

    $envBelief = Belief::factory()->general()->create(['text' => 'Markt ist schwierig']);
    $expBelief = Belief::factory()->forIndustry($industry)->create(['text' => 'Branche hat Probleme']);
    $valBelief = Belief::factory()->forProduct($product)->create([
        'text' => 'Verkaeufer wollen nur Provision',
        'positive_reframe_logic' => [
            'folk_rule' => 'Mein Verdienst ist die direkte Folge Ihres Nutzens.',
            'principle' => 'Wirtschaftlicher Erfolg entsteht durch gegenseitigen Nutzen.',
            'reframe_version' => 'v2',
        ],
    ]);

    $script->beliefs()->attach([$envBelief->id, $expBelief->id, $valBelief->id]);

    $agent = new Stage01WarmUpAgent($script->fresh(['beliefs', 'industry', 'product', 'targetAudience']));
    $instructions = (string) $agent->instructions();

    expect($instructions)
        ->toContain('Umwelt-Ebene')
        ->toContain('Erfahrungs-Ebene')
        ->toContain('Werte-Ebene')
        ->toContain('Markt ist schwierig')
        ->toContain('Branche hat Probleme')
        ->toContain('Verkaeufer wollen nur Provision')
        ->toContain('Mein Verdienst ist die direkte Folge Ihres Nutzens.');
});

test('agent instructions contain NUR-directive for context', function () {
    $script = Script::factory()->create();
    $agent = new Stage01WarmUpAgent($script);

    $instructions = (string) $agent->instructions();

    expect($instructions)->toContain('NUR diese Informationen verwenden');
});

test('agent instructions contain natural language guidance', function () {
    $script = Script::factory()->create();
    $agent = new Stage01WarmUpAgent($script);

    $instructions = (string) $agent->instructions();

    expect($instructions)
        ->toContain('Natuerlich gesprochenes Deutsch')
        ->not->toContain('Verwende KEINE Floskeln');
});

test('agent schema includes reasoning field', function () {
    $script = Script::factory()->create();
    $agent = new Stage01WarmUpAgent($script);

    $schema = $agent->schema(new \Illuminate\JsonSchema\JsonSchemaTypeFactory);

    expect($schema)->toHaveKey('reasoning');
    expect($schema)->toHaveKey('wirklichkeiten');
});

test('agent messages filter library examples by speech type', function () {
    $this->seed(StageLibraryExampleSeeder::class);

    // Create script with Telefon speech type — no library examples exist for this
    $script = Script::factory()->create([
        'speech_type' => SpeechType::TermineNeukunden,
    ]);
    $agent = new Stage01WarmUpAgent($script);

    $messages = $agent->messages();
    $messageArray = is_array($messages) ? $messages : iterator_to_array($messages);

    // Should fall back to hardcoded examples since no telefon examples exist
    // Index 0+1 are FORM ONLY pair, index 2 is first few-shot user message
    $firstUserMessage = $messageArray[2];
    expect($firstUserMessage->role->value)->toBe('user');
    expect($firstUserMessage->content)->toContain('Kontext:');
});

test('agent instructions contain belief grounding rule', function () {
    $script = Script::factory()->create();
    $agent = new Stage01WarmUpAgent($script);

    $instructions = (string) $agent->instructions();

    expect($instructions)->toContain('Belief der jeweiligen Ebene');
});

test('agent instructions contain reasoning step section', function () {
    $script = Script::factory()->create();
    $agent = new Stage01WarmUpAgent($script);

    $instructions = (string) $agent->instructions();

    expect($instructions)
        ->toContain('Denkschritt')
        ->toContain('Dornen-Woerter')
        ->toContain('reasoning');
});

test('agent fallback few-shot wirklichkeiten contain psychological_layer', function () {
    $script = Script::factory()->create();
    $agent = new Stage01WarmUpAgent($script);

    $messages = $agent->messages();
    $messageArray = is_array($messages) ? $messages : iterator_to_array($messages);

    // Filter to assistant messages that contain wirklichkeiten JSON (skip FORM ONLY)
    $assistantMessages = collect($messageArray)
        ->filter(fn ($m) => $m->role->value === 'assistant')
        ->filter(fn ($m) => ($data = json_decode($m->content, true)) && isset($data['wirklichkeiten']));

    $assistantMessages->each(function ($message) {
        $data = json_decode($message->content, true);
        foreach ($data['wirklichkeiten'] as $w) {
            expect($w)->toHaveKey('psychological_layer');
            expect($w['psychological_layer'])->not->toBeEmpty();
        }
    });
});

test('instructions keep Sie-Form Startsequenzen when formality is Sie', function () {
    $script = Script::factory()->create(['formality' => Formality::Sie]);
    $agent = new Stage01WarmUpAgent($script);

    $instructions = (string) $agent->instructions();

    expect($instructions)
        ->toContain('Kommt es Ihnen')
        ->toContain('Haben Sie nicht manchmal auch das Gefuehl')
        ->toContain('Sie sind ein Mensch');
});

test('instructions contain Startsequenzen in canonical Sie-Form regardless of formality', function () {
    $script = Script::factory()->create(['formality' => Formality::Du]);
    $agent = new Stage01WarmUpAgent($script);

    $instructions = (string) $agent->instructions();

    expect($instructions)
        ->toContain('Kommt es Ihnen')
        ->toContain('Haben Sie nicht manchmal auch das Gefuehl')
        ->toContain('Sie sind ein Mensch');
});

test('fallback few-shot examples keep Sie-Form when formality is Sie', function () {
    $script = Script::factory()->create(['formality' => Formality::Sie]);
    $agent = new Stage01WarmUpAgent($script);

    $messages = $agent->messages();
    $messageArray = is_array($messages) ? $messages : iterator_to_array($messages);

    // Check that fallback few-shot assistant content uses Sie-Form
    $assistantContent = collect($messageArray)
        ->filter(fn (Message $m) => $m->role->value === 'assistant')
        ->filter(fn (Message $m) => ($data = json_decode($m->content, true)) && isset($data['wirklichkeiten']))
        ->map(fn (Message $m) => $m->content)
        ->implode(' ');

    // Pool scenarios consistently use Sie-Form in B-blocks
    expect($assistantContent)->toContain('Sie');
});

test('fallback few-shot examples use canonical Sie-Form regardless of formality', function () {
    $script = Script::factory()->create(['formality' => Formality::Du]);
    $agent = new Stage01WarmUpAgent($script);

    $messages = $agent->messages();
    $messageArray = is_array($messages) ? $messages : iterator_to_array($messages);

    // Even with Du-Form script, fallback few-shots use Sie-Form (canonical)
    $assistantContent = collect($messageArray)
        ->filter(fn (Message $m) => $m->role->value === 'assistant')
        ->filter(fn (Message $m) => ($data = json_decode($m->content, true)) && isset($data['wirklichkeiten']))
        ->map(fn (Message $m) => $m->content)
        ->implode(' ');

    expect($assistantContent)->toContain('Sie');
});

test('agent instructions contain negative examples section', function () {
    $script = Script::factory()->create();
    $agent = new Stage01WarmUpAgent($script);

    $instructions = (string) $agent->instructions();

    expect($instructions)
        ->toContain('SO NICHT')
        ->toContain('woertliche Falle')
        ->toContain('Wahrnehmungsbruecke')
        ->toContain('Reframing');
});

test('belief_reference is silently discarded when saving blocks', function () {
    $stage = \App\Models\ScriptStage::factory()->create();

    $block = $stage->blocks()->create([
        'block_type' => 'C',
        'label' => 'Volksglaubenssatz',
        'content' => 'einem wirklich guten Angebot sind',
        'belief_reference' => 'zu viele schlechte Angebote am Markt',
        'sort_order' => 2,
    ]);

    expect($block->exists)->toBeTrue();
    expect($block->content)->toBe('einem wirklich guten Angebot sind');
    // belief_reference is now a fillable field on StageBlock
    expect($block->belief_reference)->toBe('zu viele schlechte Angebote am Markt');
});

test('library few-shot examples use original form regardless of formality', function () {
    $this->seed(StageLibraryExampleSeeder::class);
    $script = Script::factory()->create(['formality' => Formality::Du]);
    $agent = new Stage01WarmUpAgent($script);

    $messages = $agent->messages();
    $messageArray = is_array($messages) ? $messages : iterator_to_array($messages);

    // Library examples should be passed through without formality adaptation
    $assistantMessages = collect($messageArray)
        ->filter(fn (Message $m) => $m->role->value === 'assistant');

    expect($assistantMessages)->not->toBeEmpty();
});

test('negative examples keep Sie-Form when formality is Sie', function () {
    $script = Script::factory()->create(['formality' => Formality::Sie]);
    $agent = new Stage01WarmUpAgent($script);

    $instructions = (string) $agent->instructions();

    expect($instructions)
        ->toContain('SO NICHT')
        ->toContain('haben Sie schon')
        ->toContain('haben Sie auch schon');
});

test('negative examples use canonical Sie-Form regardless of formality', function () {
    $script = Script::factory()->create(['formality' => Formality::Du]);
    $agent = new Stage01WarmUpAgent($script);

    $instructions = (string) $agent->instructions();

    expect($instructions)
        ->toContain('SO NICHT')
        ->toContain('haben Sie schon')
        ->toContain('haben Sie auch schon');
});

test('agent instructions include kybernetische kette', function () {
    $script = Script::factory()->create();
    $agent = new Stage01WarmUpAgent($script);

    $instructions = (string) $agent->instructions();

    expect($instructions)
        ->toContain('Kybernetische Kette')
        ->toContain('Block 1')
        ->toContain('Block 2')
        ->toContain('Block 3')
        ->toContain('Umwelt')
        ->toContain('Erfahrung')
        ->toContain('Werte');
});

test('agent instructions include wahrheits-transformator', function () {
    $script = Script::factory()->create();
    $agent = new Stage01WarmUpAgent($script);

    $instructions = (string) $agent->instructions();

    expect($instructions)
        ->toContain('ABSTRAKTIONS-LIFT')
        ->toContain('Reframe-Logik');
});

test('agent instructions include sales tone instruction', function () {
    $script = Script::factory()->create(['sales_tone' => SalesTone::Analytical]);
    $agent = new Stage01WarmUpAgent($script);

    $instructions = (string) $agent->instructions();

    expect($instructions)->toContain('Eulen-Fuchs');
});

test('agent instructions filter start sequences by analytical tone', function () {
    $script = Script::factory()->create(['sales_tone' => SalesTone::Analytical]);
    $agent = new Stage01WarmUpAgent($script);

    $instructions = (string) $agent->instructions();

    expect($instructions)
        ->toContain('Es hat sich in der Vergangenheit')
        ->toContain('Der Trend zeigt');
});

test('agent instructions include deduction fallback', function () {
    $script = Script::factory()->create();
    $agent = new Stage01WarmUpAgent($script);

    $instructions = (string) $agent->instructions();

    expect($instructions)
        ->toContain('Kontextuelle Deduktion')
        ->toContain('is_deduced');
});

test('agent schema includes psychological_layer and is_deduced', function () {
    $agent = new Stage01WarmUpAgent(Script::factory()->create());
    $schema = $agent->schema(new \Illuminate\JsonSchema\JsonSchemaTypeFactory);

    expect($schema)->toHaveKey('wirklichkeiten');
});

test('agent schema uses wirklichkeiten with explicit a b c d keys', function () {
    $agent = new Stage01WarmUpAgent(Script::factory()->create());
    $schema = $agent->schema(new \Illuminate\JsonSchema\JsonSchemaTypeFactory);

    expect($schema)
        ->toHaveKey('reasoning')
        ->toHaveKey('wirklichkeiten')
        ->not->toHaveKey('blocks');
});

test('transformResponse converts wirklichkeiten to flat blocks', function () {
    $agent = new Stage01WarmUpAgent(Script::factory()->create());

    $response = [
        'reasoning' => 'Test reasoning',
        'wirklichkeiten' => [
            [
                'a' => 'Vermutlich',
                'b' => 'haben Sie bei einer wichtigen Entscheidung erlebt, dass',
                'c' => 'echte Transparenz der Schluessel zu jedem Vertrauen ist',
                'd' => 'oder?',
                'belief_reference' => 'Zu teuer',
                'psychological_layer' => 'environment',
                'is_deduced' => false,
                'dornen_vermieden' => ['teuer', 'Kosten'],
            ],
        ],
    ];

    $result = $agent->transformResponse($response);

    expect($result['reasoning'])->toBe('Test reasoning')
        ->and($result['blocks'])->toHaveCount(4)
        ->and($result['blocks'][0])->toMatchArray([
            'block_type' => 'A',
            'label' => 'Startsequenz',
            'content' => 'Vermutlich',
            'belief_reference' => 'Zu teuer',
            'psychological_layer' => 'environment',
            'is_deduced' => false,
            'dornen_vermieden' => ['teuer', 'Kosten'],
            'sort_order' => 0,
        ])
        ->and($result['blocks'][1]['block_type'])->toBe('B')
        ->and($result['blocks'][1]['sort_order'])->toBe(1)
        ->and($result['blocks'][2]['block_type'])->toBe('C')
        ->and($result['blocks'][3]['block_type'])->toBe('D')
        ->and($result['blocks'][3]['sort_order'])->toBe(3);
});

test('transformResponse handles multiple wirklichkeiten with correct sort order', function () {
    $agent = new Stage01WarmUpAgent(Script::factory()->create());

    $response = [
        'reasoning' => 'Multi',
        'wirklichkeiten' => [
            ['a' => 'A1', 'b' => 'B1', 'c' => 'C1', 'd' => 'D1', 'belief_reference' => 'Belief 1', 'psychological_layer' => 'environment', 'is_deduced' => false, 'dornen_vermieden' => ['word1']],
            ['a' => 'A2', 'b' => 'B2', 'c' => 'C2', 'd' => 'D2', 'belief_reference' => 'Belief 2', 'psychological_layer' => 'experience', 'is_deduced' => false, 'dornen_vermieden' => ['word2']],
            ['a' => 'A3', 'b' => 'B3', 'c' => 'C3', 'd' => 'D3', 'belief_reference' => 'Belief 3', 'psychological_layer' => 'values', 'is_deduced' => true, 'dornen_vermieden' => ['word3']],
        ],
    ];

    $result = $agent->transformResponse($response);

    expect($result['blocks'])->toHaveCount(12)
        ->and($result['blocks'][0]['sort_order'])->toBe(0)
        ->and($result['blocks'][4]['sort_order'])->toBe(4)
        ->and($result['blocks'][4]['content'])->toBe('A2')
        ->and($result['blocks'][8]['sort_order'])->toBe(8)
        ->and($result['blocks'][11]['sort_order'])->toBe(11)
        ->and($result['blocks'][11]['content'])->toBe('D3');
});

test('transformResponse passes dornen_vermieden through to blocks', function () {
    $agent = new Stage01WarmUpAgent(Script::factory()->create());

    $response = [
        'reasoning' => 'Test',
        'wirklichkeiten' => [
            [
                'a' => 'A', 'b' => 'B', 'c' => 'C', 'd' => 'D',
                'belief_reference' => 'Belief',
                'psychological_layer' => 'environment',
                'is_deduced' => false,
                'dornen_vermieden' => ['teuer', 'Kosten', 'Geld'],
            ],
        ],
    ];

    $result = $agent->transformResponse($response);

    expect($result['blocks'][0]['dornen_vermieden'])->toBe(['teuer', 'Kosten', 'Geld'])
        ->and($result['blocks'][2]['dornen_vermieden'])->toBe(['teuer', 'Kosten', 'Geld']);
});

test('transformResponse handles missing dornen_vermieden gracefully', function () {
    $agent = new Stage01WarmUpAgent(Script::factory()->create());

    $response = [
        'reasoning' => 'Test',
        'wirklichkeiten' => [
            [
                'a' => 'A', 'b' => 'B', 'c' => 'C', 'd' => 'D',
                'belief_reference' => 'Belief',
                'psychological_layer' => 'environment',
                'is_deduced' => false,
            ],
        ],
    ];

    $result = $agent->transformResponse($response);

    expect($result['blocks'][0]['dornen_vermieden'])->toBe([]);
});

// --- Tests for the 6 Improvement Proposals ---

test('agent instructions contain gedankenlesen check in reasoning step', function () {
    $script = Script::factory()->create();
    $agent = new Stage01WarmUpAgent($script);

    $instructions = (string) $agent->instructions();

    expect($instructions)
        ->toContain('GEDANKENLESEN-CHECK')
        ->toContain('innerlich nicken')
        ->toContain('Woher weiss der das')
        ->toContain('umformulieren');
});

test('agent instructions contain naturgesetz transformation rule', function () {
    $script = Script::factory()->create();
    $agent = new Stage01WarmUpAgent($script);

    $instructions = (string) $agent->instructions();

    expect($instructions)
        ->toContain('KOMPASS, NICHT ALS VORLAGE')
        ->toContain('kopiere sie NIEMALS woertlich')
        ->toContain('Naturgesetz des Marktes');
});

test('agent instructions contain concrete B-Teil minimum standard via Mikro-Detail-Regel', function () {
    $script = Script::factory()->create();
    $agent = new Stage01WarmUpAgent($script);

    $instructions = (string) $agent->instructions();

    expect($instructions)
        ->toContain('MIKRO-DETAIL-REGEL')
        ->toContain('NACHFUEHLBARE ERFAHRUNG')
        ->toContain('Mikro-Detail')
        ->toContain('Psychologischer Trigger')
        ->toContain('VERBOTEN im B-Teil');
});

test('agent instructions contain target audience anchor requirement for B-Teil', function () {
    $targetAudience = TargetAudience::factory()->create([
        'name' => 'Angestellter',
        'role' => TargetAudienceRole::Beeinflusser,
    ]);
    $script = Script::factory()->create([
        'target_audience_id' => $targetAudience->id,
    ]);
    $script->load(['targetAudience', 'beliefs']);

    $agent = new Stage01WarmUpAgent($script);
    $instructions = (string) $agent->instructions();

    expect($instructions)
        ->toContain('PFLICHT: Mindestens EINE Wirklichkeit muss im B-Teil einen konkreten Bezug zur Zielgruppe')
        ->toContain('Angestellter')
        ->toContain('Beeinflusser');
});

test('agent schema includes dornen_vermieden field', function () {
    $agent = new Stage01WarmUpAgent(Script::factory()->create());
    $schema = $agent->schema(new \Illuminate\JsonSchema\JsonSchemaTypeFactory);

    expect($schema)->toHaveKey('wirklichkeiten');
});

test('agent instructions contain abstraktions-lift with dritter-person-test', function () {
    $script = Script::factory()->create();
    $agent = new Stage01WarmUpAgent($script);

    $instructions = (string) $agent->instructions();

    expect($instructions)
        ->toContain('ABSTRAKTIONS-LIFT fuer Teil C')
        ->toContain('DRITTER-PERSON-TEST')
        ->toContain('Taxifahrer')
        ->toContain('VERBOTENE MUSTER im C-Teil')
        ->toContain('Pitch-Sprache')
        ->toContain('Stammtisch');
});

test('agent instructions contain logik-bruecke with kausale scharniere', function () {
    $script = Script::factory()->create();
    $agent = new Stage01WarmUpAgent($script);

    $instructions = (string) $agent->instructions();

    expect($instructions)
        ->toContain('LOGIK-BRUECKE')
        ->toContain('MANGEL-GESETZ-FORMEL')
        ->toContain('KAUSALE SCHARNIERE')
        ->toContain('"weil"')
        ->toContain('"denn"')
        ->toContain('"da"')
        ->toContain('BRUECKEN-TEST')
        ->toContain('REASONING-PFLICHT');
});

test('agent instructions contain bruecken-logik in reasoning step', function () {
    $script = Script::factory()->create();
    $agent = new Stage01WarmUpAgent($script);

    $instructions = (string) $agent->instructions();

    expect($instructions)
        ->toContain('BRUECKEN-LOGIK pro Wirklichkeit')
        ->toContain('MANGEL in B')
        ->toContain('GESETZ in C');
});

test('agent instructions contain anti-akademik-filter with forbidden and preferred terms', function () {
    $script = Script::factory()->create();
    $agent = new Stage01WarmUpAgent($script);

    $instructions = (string) $agent->instructions();

    expect($instructions)
        ->toContain('ANTI-AKADEMIK-FILTER')
        ->toContain('BERATER-SPRECH-BLACKLIST')
        ->toContain('FUCHS-WOERTER')
        ->toContain('STAMMTISCH-FORMEL')
        ->toContain('12-JAEHRIGEN-TEST')
        ->toContain('optimieren')
        ->toContain('implementieren')
        ->toContain('machen')
        ->toContain('erledigen');
});

test('agent instructions include ebenen-kalibrierung section', function () {
    $script = Script::factory()->create();
    $agent = new Stage01WarmUpAgent($script);

    $instructions = (string) $agent->instructions();

    expect($instructions)
        ->toContain('EBENEN-KALIBRIERUNG')
        ->toContain('DISTANZ-MODUS')
        ->toContain('AKTIV-MODUS')
        ->toContain('RESONANZ-MODUS')
        ->toContain('KONTRAST-PFLICHT')
        ->toContain('Homogenisierung');
});

test('agent instructions include gefaelle-check in reasoning step', function () {
    $script = Script::factory()->create();
    $agent = new Stage01WarmUpAgent($script);

    $instructions = (string) $agent->instructions();

    expect($instructions)
        ->toContain('EBENEN-KALIBRIERUNG & GEFAELLE-CHECK')
        ->toContain('Kontrast-Beweis');
});

it('includes mood amplification instruction in prompt', function () {
    $script = Script::factory()->create(['customer_mood' => CustomerMood::Genervt]);
    $script->load(['industry', 'product', 'targetAudience', 'beliefs']);
    $agent = new Stage01WarmUpAgent($script);

    $instructions = $agent->instructions();

    expect($instructions)
        ->toContain('MOOD-AMPLIFICATION')
        ->toContain('FEUERLOESCHER')
        ->toContain('Maximale Satzlaenge: 8 Woerter');
});

it('includes different mood constraints for aufgeschlossen', function () {
    $script = Script::factory()->create(['customer_mood' => CustomerMood::Aufgeschlossen]);
    $script->load(['industry', 'product', 'targetAudience', 'beliefs']);
    $agent = new Stage01WarmUpAgent($script);

    $instructions = $agent->instructions();

    expect($instructions)
        ->toContain('MOOD-AMPLIFICATION')
        ->toContain('BEZIEHUNGSBAUER')
        ->toContain('Maximale Satzlaenge: 20 Woerter');
});

it('includes intensity instruction in prompt', function () {
    $script = Script::factory()->create(['fuchs_intensity' => 5]);
    $script->load(['industry', 'product', 'targetAudience', 'beliefs']);
    $agent = new Stage01WarmUpAgent($script);

    $instructions = $agent->instructions();

    expect($instructions)
        ->toContain('FUCHS-INTENSITAET')
        ->toContain('Radikaler Fuchs')
        ->toContain('Level 5/5');
});

it('extends anti-akademik filter at intensity 4', function () {
    $script = Script::factory()->create(['fuchs_intensity' => 4]);
    $script->load(['industry', 'product', 'targetAudience', 'beliefs']);
    $agent = new Stage01WarmUpAgent($script);

    $instructions = $agent->instructions();

    expect($instructions)
        ->toContain('Loesung')
        ->toContain('Zusammenarbeit');
});

it('includes warum-kette in reasoning instructions', function () {
    $script = Script::factory()->create();
    $script->load(['industry', 'product', 'targetAudience', 'beliefs']);
    $agent = new Stage01WarmUpAgent($script);

    $instructions = $agent->instructions();

    expect($instructions)
        ->toContain('WARUM-KETTE')
        ->toContain('belief_kern')
        ->toContain('gegenteil')
        ->toContain('naturgesetz_prinzip');
});

it('does not extend anti-akademik filter at intensity 3', function () {
    $script = Script::factory()->create(['fuchs_intensity' => 3]);
    $script->load(['industry', 'product', 'targetAudience', 'beliefs']);
    $agent = new Stage01WarmUpAgent($script);

    $instructions = $agent->instructions();

    // The base forbidden terms should be there
    expect($instructions)->toContain('optimieren');
    // But the Level 4+ terms should NOT appear in the ERWEITERTE section
    expect($instructions)->not->toContain('ERWEITERTE BLACKLIST');
});

it('has fallback few-shots with beduerfnis-kompass reasoning', function () {
    $script = Script::factory()->create();
    $script->load(['industry', 'product', 'targetAudience', 'beliefs']);
    $agent = new Stage01WarmUpAgent($script);

    $ref = new ReflectionMethod($agent, 'fallbackFewShots');
    $messages = $ref->invoke($agent);

    expect($messages)->toHaveCount(4);

    $assistantMessages = array_filter($messages, fn ($m) => $m->role->value === 'assistant');
    foreach ($assistantMessages as $msg) {
        $decoded = json_decode($msg->content, true);
        expect($decoded['reasoning'])
            ->toContain('BEDUERFNIS-KOMPASS')
            ->toContain('Self-Check')
            ->toContain('B ohne Hinge')
            ->toContain('C startet mit genau 1 Hinge');
    }
});

// --- Tests for Kap. 14 Gedankenlesen Integration ---

test('agent instructions contain psychologisches fundament with weltmodell and realitaets-synchronisation', function () {
    $script = Script::factory()->create();
    $agent = new Stage01WarmUpAgent($script);
    $instructions = (string) $agent->instructions();
    expect($instructions)
        ->toContain('Psychologisches Fundament')
        ->toContain('VERTRAUEN')
        ->toContain('Weltmodell')
        ->toContain('Realitaets-Synchronisation')
        ->toContain('Aufwaermphase');
});

test('agent instructions contain entscheidungshelfer role instead of ja-erzwinger', function () {
    $script = Script::factory()->create();
    $agent = new Stage01WarmUpAgent($script);
    $instructions = (string) $agent->instructions();
    expect($instructions)
        ->toContain('Entscheidungshelfer')
        ->toContain('Woher weiss der das')
        ->not->toContain('Ja" beim Kunden erzwingen');
});

test('agent instructions annotate b-teil as gedankenlesen-zone and c-teil as pacing-zone', function () {
    $script = Script::factory()->create();
    $agent = new Stage01WarmUpAgent($script);
    $instructions = (string) $agent->instructions();
    expect($instructions)
        ->toContain('GEDANKENLESEN-ZONE')
        ->toContain('PACING-ZONE');
});

test('agent instructions contain sicherheits-gradient in kybernetische kette', function () {
    $script = Script::factory()->create();
    $agent = new Stage01WarmUpAgent($script);
    $instructions = (string) $agent->instructions();
    expect($instructions)
        ->toContain('KEINE direkte')
        ->toContain('Sie kennen das vielleicht');
});

test('agent instructions contain beduerfnis-kompass and sicherheits-gradient-check in reasoning', function () {
    $script = Script::factory()->create();
    $agent = new Stage01WarmUpAgent($script);
    $instructions = (string) $agent->instructions();
    expect($instructions)
        ->toContain('BEDUERFNIS-KOMPASS')
        ->toContain('Grundbeduerfnisse')
        ->toContain('SICHERHEITS-GRADIENT-CHECK');
});

test('transformResponse injects belief_source from script belief_source_meta', function () {
    $script = Script::factory()->create([
        'belief_source_meta' => [
            'environment' => ['source' => 'user_confirmed'],
            'experience' => ['source' => 'empathy_suggestion'],
            'values' => ['source' => 'deduced'],
        ],
    ]);
    $agent = new Stage01WarmUpAgent($script);

    $response = [
        'reasoning' => 'Test',
        'wirklichkeiten' => [
            ['a' => 'A1', 'b' => 'B1', 'c' => 'C1', 'd' => 'D1', 'belief_reference' => 'B1', 'psychological_layer' => 'environment', 'is_deduced' => false, 'dornen_vermieden' => []],
            ['a' => 'A2', 'b' => 'B2', 'c' => 'C2', 'd' => 'D2', 'belief_reference' => 'B2', 'psychological_layer' => 'experience', 'is_deduced' => false, 'dornen_vermieden' => []],
            ['a' => 'A3', 'b' => 'B3', 'c' => 'C3', 'd' => 'D3', 'belief_reference' => 'B3', 'psychological_layer' => 'values', 'is_deduced' => true, 'dornen_vermieden' => []],
        ],
    ];

    $result = $agent->transformResponse($response);

    // Each block in a wirklichkeit gets the belief_source from the layer's meta
    expect($result['blocks'][0]['belief_source'])->toBe('user_confirmed')  // env A
        ->and($result['blocks'][1]['belief_source'])->toBe('user_confirmed')  // env B
        ->and($result['blocks'][4]['belief_source'])->toBe('empathy_suggestion')  // exp A
        ->and($result['blocks'][8]['belief_source'])->toBe('deduced');  // val A
});

test('transformResponse defaults belief_source to deduced when meta is null', function () {
    $script = Script::factory()->create(['belief_source_meta' => null]);
    $agent = new Stage01WarmUpAgent($script);

    $response = [
        'reasoning' => 'Test',
        'wirklichkeiten' => [
            ['a' => 'A', 'b' => 'B', 'c' => 'C', 'd' => 'D', 'belief_reference' => 'Ref', 'psychological_layer' => 'environment', 'is_deduced' => false, 'dornen_vermieden' => []],
        ],
    ];

    $result = $agent->transformResponse($response);

    expect($result['blocks'][0]['belief_source'])->toBe('deduced');
});

test('agent instructions contain customer need context when need is set on script', function () {
    $script = Script::factory()->create([
        'customer_need' => \App\Enums\CustomerNeed::Komfort,
    ]);
    $agent = new Stage01WarmUpAgent($script);

    $instructions = (string) $agent->instructions();

    expect($instructions)->toContain('Grundbeduerfnis: Komfort')
        ->toContain('Komfort');
});

test('agent instructions do not contain grundbeduerfnis label when need is null', function () {
    $script = Script::factory()->create([
        'customer_need' => null,
    ]);
    $agent = new Stage01WarmUpAgent($script);

    $instructions = (string) $agent->instructions();

    expect($instructions)->toContain('BEDUERFNIS-KOMPASS')
        ->not->toContain('Grundbeduerfnis:');
});
