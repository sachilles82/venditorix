<?php

use App\Ai\Agents\Stage01WarmUpAgent;
use App\Enums\CustomerMood;
use App\Enums\ExampleSize;
use App\Enums\Formality;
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
        ->toContain('Weltmodell')
        ->toContain('Schnittmenge')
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
        ->toContain('Erfahrungsfrage')
        ->toContain('Emotionaler Zustand')
        ->toContain('Szenario-Aufbau')
        ->toContain('Charakter-Attribution')
        ->toContain('Bedingungs-Bruecke')
        ->toContain('Kontext-Bruecke')
        ->toContain('Wahrnehmungsverb');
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
        ->toContain('1. Zu teuer')
        ->toContain('1. Nur Provision');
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

test('agent instructions contain example count', function () {
    $script = Script::factory()->create();
    $agent = new Stage01WarmUpAgent($script, exampleCount: 4);

    $instructions = (string) $agent->instructions();

    expect($instructions)->toContain('4');
});

test('agent instructions contain size-specific instructions for kurz', function () {
    $script = Script::factory()->create();
    $agent = new Stage01WarmUpAgent($script, exampleSize: ExampleSize::Kurz);

    $instructions = (string) $agent->instructions();

    expect($instructions)->toContain(ExampleSize::Kurz->promptInstruction());
});

test('agent instructions contain size-specific instructions for lang', function () {
    $script = Script::factory()->create();
    $agent = new Stage01WarmUpAgent($script, exampleSize: ExampleSize::Lang);

    $instructions = (string) $agent->instructions();

    expect($instructions)->toContain(ExampleSize::Lang->promptInstruction());
});

test('agent instructions contain quality rule about emotional depth', function () {
    $script = Script::factory()->create();
    $agent = new Stage01WarmUpAgent($script);

    $instructions = (string) $agent->instructions();

    expect($instructions)->toContain('emotionale Erfahrung');
});

test('agent instructions contain ja-zwang rule', function () {
    $script = Script::factory()->create();
    $agent = new Stage01WarmUpAgent($script);

    $instructions = (string) $agent->instructions();

    expect($instructions)->toContain('nur mit Ja beantworten');
});

test('agent instructions contain spoken German rule', function () {
    $script = Script::factory()->create();
    $agent = new Stage01WarmUpAgent($script);

    $instructions = (string) $agent->instructions();

    expect($instructions)->toContain('Schriftsprache');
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
    $count = is_array($messages) ? count($messages) : count(iterator_to_array($messages));

    expect($count)->toBeGreaterThanOrEqual(2);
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
    $firstMessage = $messageArray[0];

    expect($firstMessage->content)
        ->toContain('Kontext:')
        ->toContain('- Branche:');
});

test('agent returns structured output with correct schema', function () {
    $script = Script::factory()->create();

    Stage01WarmUpAgent::fake();

    $response = (new Stage01WarmUpAgent($script))->prompt(
        'Generiere unbestreitbare Wirklichkeiten.'
    );

    expect($response['blocks'])->toBeArray();

    Stage01WarmUpAgent::assertPrompted('Generiere unbestreitbare Wirklichkeiten.');
});

test('agent instructions contain anti-hallucination constraints', function () {
    $script = Script::factory()->create();
    $agent = new Stage01WarmUpAgent($script);

    $instructions = (string) $agent->instructions();

    expect($instructions)
        ->toContain('AUSSCHLIESSLICH')
        ->toContain('Erfinde KEINE');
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

test('agent instructions contain belief-scope-to-dramaturgy mapping', function () {
    $script = Script::factory()->create();
    $agent = new Stage01WarmUpAgent($script);

    $instructions = (string) $agent->instructions();

    expect($instructions)
        ->toContain('ALLGEMEINER')
        ->toContain('BRANCHENSPEZIFISCHER')
        ->toContain('PRODUKTSPEZIFISCHER');
});

test('agent instructions contain NUR-directive for context', function () {
    $script = Script::factory()->create();
    $agent = new Stage01WarmUpAgent($script);

    $instructions = (string) $agent->instructions();

    expect($instructions)->toContain('NUR diese Informationen verwenden');
});

test('agent instructions contain floskeln guidance not total ban', function () {
    $script = Script::factory()->create();
    $agent = new Stage01WarmUpAgent($script);

    $instructions = (string) $agent->instructions();

    expect($instructions)
        ->toContain('NICHT pauschal verboten')
        ->not->toContain('Verwende KEINE Floskeln');
});

test('agent schema includes reasoning field', function () {
    $script = Script::factory()->create();
    $agent = new Stage01WarmUpAgent($script);

    $schema = $agent->schema(new \Illuminate\JsonSchema\JsonSchemaTypeFactory);

    expect($schema)->toHaveKey('reasoning');
    expect($schema)->toHaveKey('blocks');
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
    $firstUserMessage = $messageArray[0];
    expect($firstUserMessage->role->value)->toBe('user');
    expect($firstUserMessage->content)->toContain('Kontext:');
});

test('adaptFormality transforms Sie-Form to Du-Form', function () {
    $script = Script::factory()->create(['formality' => Formality::Du]);
    $agent = new Stage01WarmUpAgent($script);

    $method = new ReflectionMethod($agent, 'adaptFormality');

    expect($method->invoke($agent, 'Haben Sie nicht manchmal auch das Gefuehl, dass ...'))
        ->toBe('Hast du nicht manchmal auch das Gefuehl, dass ...');
    expect($method->invoke($agent, 'Kommt es Ihnen nicht manchmal auch so vor'))
        ->toBe('Kommt es dir nicht manchmal auch so vor');
    expect($method->invoke($agent, 'Sie sind ein Mensch, der sich'))
        ->toBe('Du bist ein Mensch, der sich');
});

test('adaptFormality returns text unchanged for Sie-Form', function () {
    $script = Script::factory()->create(['formality' => Formality::Sie]);
    $agent = new Stage01WarmUpAgent($script);

    $method = new ReflectionMethod($agent, 'adaptFormality');
    $text = 'Haben Sie nicht manchmal auch das Gefuehl, dass ...';

    expect($method->invoke($agent, $text))->toBe($text);
});

test('agent instructions contain belief_reference grounding rule', function () {
    $script = Script::factory()->create();
    $agent = new Stage01WarmUpAgent($script);

    $instructions = (string) $agent->instructions();

    expect($instructions)->toContain('belief_reference');
});

test('agent instructions contain reasoning step section', function () {
    $script = Script::factory()->create();
    $agent = new Stage01WarmUpAgent($script);

    $instructions = (string) $agent->instructions();

    expect($instructions)
        ->toContain('Denkschritt')
        ->toContain('Belief-Zuordnung')
        ->toContain('reasoning');
});

test('instructions adapt Startsequenzen to Du-Form when formality is Du', function () {
    $script = Script::factory()->create(['formality' => Formality::Du]);
    $agent = new Stage01WarmUpAgent($script);

    $instructions = (string) $agent->instructions();

    expect($instructions)
        ->not->toContain('Kommt es Ihnen')
        ->not->toContain('Haben Sie nicht manchmal auch das Gefuehl')
        ->not->toContain('lieber Herr Kunde')
        ->not->toContain('Sie sind ein Mensch')
        ->not->toContain('ob Sie')
        ->toContain('Kommt es dir')
        ->toContain('Hast du nicht manchmal auch das Gefuehl')
        ->toContain('Du bist ein Mensch');
});

test('agent fallback few-shot C-blocks contain belief_reference', function () {
    $script = Script::factory()->create();
    $agent = new Stage01WarmUpAgent($script);

    $messages = $agent->messages();
    $messageArray = is_array($messages) ? $messages : iterator_to_array($messages);

    // Check assistant messages contain belief_reference in C-blocks
    $assistantMessages = collect($messageArray)->filter(fn ($m) => $m->role->value === 'assistant');

    $assistantMessages->each(function ($message) {
        $data = json_decode($message->content, true);
        $cBlocks = collect($data['blocks'])->where('block_type', 'C');

        $cBlocks->each(function ($block) {
            expect($block)->toHaveKey('belief_reference');
            expect($block['belief_reference'])->not->toBeEmpty();
        });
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

test('fallback few-shot examples adapt to Du-Form when formality is Du', function () {
    $script = Script::factory()->create(['formality' => Formality::Du]);
    $agent = new Stage01WarmUpAgent($script);

    $messages = $agent->messages();
    $messageArray = is_array($messages) ? $messages : iterator_to_array($messages);

    $assistantContent = collect($messageArray)
        ->filter(fn (Message $m) => $m->role->value === 'assistant')
        ->map(fn (Message $m) => $m->content)
        ->implode(' ');

    expect($assistantContent)
        ->not->toContain('haben Sie sich')
        ->not->toContain('weil Sie')
        ->not->toContain('sind Sie')
        ->not->toContain('was Ihnen')
        ->toContain('hast du dich')
        ->toContain('weil du')
        ->toContain('bist du')
        ->toContain('was dir');
});

test('fallback few-shot examples keep Sie-Form when formality is Sie', function () {
    $script = Script::factory()->create(['formality' => Formality::Sie]);
    $agent = new Stage01WarmUpAgent($script);

    $messages = $agent->messages();
    $messageArray = is_array($messages) ? $messages : iterator_to_array($messages);

    $assistantContent = collect($messageArray)
        ->filter(fn (Message $m) => $m->role->value === 'assistant')
        ->map(fn (Message $m) => $m->content)
        ->implode(' ');

    expect($assistantContent)
        ->toContain('haben Sie sich')
        ->toContain('was Ihnen');
});

test('library few-shot examples adapt to Du-Form when formality is Du', function () {
    $this->seed(StageLibraryExampleSeeder::class);
    $script = Script::factory()->create(['formality' => Formality::Du]);
    $agent = new Stage01WarmUpAgent($script);

    $messages = $agent->messages();
    $messageArray = is_array($messages) ? $messages : iterator_to_array($messages);

    $assistantMessages = collect($messageArray)
        ->filter(fn (Message $m) => $m->role->value === 'assistant');

    $assistantMessages->each(function (Message $m) {
        $data = json_decode($m->content, true);
        foreach ($data['blocks'] as $block) {
            expect($block['content'])
                ->not->toContain('Kommt es Ihnen')
                ->not->toContain('Haben Sie nicht manchmal');
        }
    });
});

test('agent instructions contain negative examples section', function () {
    $script = Script::factory()->create();
    $agent = new Stage01WarmUpAgent($script);

    $instructions = (string) $agent->instructions();

    expect($instructions)
        ->toContain('SO NICHT')
        ->toContain('zu generisch')
        ->toContain('halluziniert Fakten')
        ->toContain('Schriftsprache')
        ->toContain('Anrede-Wechsel')
        ->toContain('Ja-Zwang');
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
    // belief_reference should not be a model attribute
    expect($block->getAttributes())->not->toHaveKey('belief_reference');
});

test('negative examples adapt to Du-Form when formality is Du', function () {
    $script = Script::factory()->create(['formality' => Formality::Du]);
    $agent = new Stage01WarmUpAgent($script);

    $instructions = (string) $agent->instructions();

    // The Sie-form negative examples should be transformed
    expect($instructions)
        ->toContain('SO NICHT')
        ->not->toContain('haben Sie sich schon oft gefragt')
        ->not->toContain('wissen Sie, dass')
        ->not->toContain('haben Sie die Erfahrung gemacht')
        ->not->toContain('haben Sie schon mal ein Angebot')
        ->toContain('hast du dich schon oft gefragt')
        ->toContain('weisst du');
});

test('negative examples keep Sie-Form when formality is Sie', function () {
    $script = Script::factory()->create(['formality' => Formality::Sie]);
    $agent = new Stage01WarmUpAgent($script);

    $instructions = (string) $agent->instructions();

    expect($instructions)
        ->toContain('SO NICHT')
        ->toContain('haben Sie sich schon oft gefragt')
        ->toContain('wissen Sie, dass');
});
