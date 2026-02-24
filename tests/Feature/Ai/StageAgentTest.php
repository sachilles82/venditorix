<?php

use App\Ai\Agents\StageAgent;
use App\Enums\AgeGroup;
use App\Enums\CustomerMood;
use App\Enums\Formality;
use App\Enums\SpeechType;
use App\Enums\TargetAudienceRole;
use App\Models\Belief;
use App\Models\Industry;
use App\Models\Product;
use App\Models\Script;
use App\Models\TargetAudience;

function createTestableStageAgent(Script $script): object
{
    return new class($script) extends StageAgent
    {
        public function stageNumber(): int
        {
            return 99;
        }

        public function instructions(): string
        {
            return 'Test instructions';
        }

        public function messages(): iterable
        {
            return [];
        }

        public function schema(\Illuminate\Contracts\JsonSchema\JsonSchema $schema): array
        {
            return [];
        }

        public function getScriptContext(): string
        {
            return $this->scriptContext();
        }

        public function getPsychologicalLayerInstruction(): string
        {
            return $this->psychologicalLayerInstruction();
        }
    };
}

test('stage agent formats script context with all required fields', function () {
    $industry = Industry::factory()->create(['name' => 'Versicherung']);
    $product = Product::factory()->forIndustry($industry)->create([
        'name' => 'Lebensversicherung',
        'description' => 'Kapitalbildende Lebensversicherung mit Garantiezins',
    ]);
    $targetAudience = TargetAudience::factory()->create([
        'name' => 'Geschaeftsfuehrer KMU',
        'role' => TargetAudienceRole::Entscheider,
        'age_group' => AgeGroup::From40To49,
        'description' => 'Konservativer Entscheider, skeptisch gegenueber Neuem',
    ]);
    $script = Script::factory()->create([
        'industry_id' => $industry->id,
        'product_id' => $product->id,
        'target_audience_id' => $targetAudience->id,
        'speech_type' => SpeechType::VerkaufsleitfadenPos,
        'formality' => Formality::Sie,
        'customer_mood' => CustomerMood::Skeptisch,
    ]);

    $general = Belief::factory()->general()->create(['text' => 'Zu teuer']);
    $industryBelief = Belief::factory()->forIndustry($industry)->create(['text' => 'Nur Provision']);
    $script->beliefs()->attach([$general->id, $industryBelief->id]);
    $script->load('beliefs');

    $agent = createTestableStageAgent($script);
    $context = $agent->getScriptContext();

    expect($context)
        ->toContain('Versicherung')
        ->toContain('Lebensversicherung')
        ->toContain('Kapitalbildende Lebensversicherung mit Garantiezins')
        ->toContain('Geschaeftsfuehrer KMU')
        ->toContain('Entscheider')
        ->toContain('Kaufentscheidung')
        ->toContain('40')
        ->toContain('Konservativer Entscheider')
        ->toContain('Verkaufsleitfaden POS')
        ->toContain('POS')
        ->toContain('formell')
        ->toContain('Skeptisch')
        ->toContain('Zu teuer')
        ->toContain('Nur Provision');
});

test('stage agent uses speech type label instead of slug', function () {
    $script = Script::factory()->create([
        'speech_type' => SpeechType::TermineNeukunden,
    ]);
    $script->load('beliefs');

    $agent = createTestableStageAgent($script);
    $context = $agent->getScriptContext();

    expect($context)
        ->toContain('Termine mit neuen Kunden abmachen')
        ->not->toContain('termine-neukunden');
});

test('stage agent includes speech type category label', function () {
    $script = Script::factory()->create([
        'speech_type' => SpeechType::TermineNeukunden,
    ]);
    $script->load('beliefs');

    $agent = createTestableStageAgent($script);
    $context = $agent->getScriptContext();

    expect($context)->toContain('Telefon');
});

test('stage agent omits optional fields when null', function () {
    $targetAudience = TargetAudience::factory()->create([
        'description' => null,
    ]);
    $product = Product::factory()->create([
        'description' => null,
    ]);
    $script = Script::factory()->create([
        'product_id' => $product->id,
        'target_audience_id' => $targetAudience->id,
    ]);
    $script->load('beliefs');

    $agent = createTestableStageAgent($script);
    $context = $agent->getScriptContext();

    expect($context)
        ->not->toContain('Produktbeschreibung')
        ->not->toContain('Persona-Beschreibung');
});

test('stage agent formats beliefs as numbered lists grouped by scope', function () {
    $industry = Industry::factory()->create();
    $product = Product::factory()->forIndustry($industry)->create();
    $script = Script::factory()->create([
        'industry_id' => $industry->id,
        'product_id' => $product->id,
    ]);

    $general = Belief::factory()->general()->create(['text' => 'Zu teuer']);
    $industryBelief = Belief::factory()->forIndustry($industry)->create(['text' => 'Nur Provision']);
    $productBelief = Belief::factory()->forProduct($product)->create(['text' => 'Brauche ich nicht']);
    $script->beliefs()->attach([$general->id, $industryBelief->id, $productBelief->id]);
    $script->load('beliefs');

    $agent = createTestableStageAgent($script);
    $context = $agent->getScriptContext();

    expect($context)
        ->toContain('Umwelt-Ebene (Block 1')
        ->toContain('Zu teuer')
        ->toContain('Erfahrungs-Ebene (Block 2')
        ->toContain('Nur Provision')
        ->toContain('Werte-Ebene (Block 3')
        ->toContain('Brauche ich nicht');
});

test('stage agent includes customer mood in context', function () {
    $script = Script::factory()->create([
        'customer_mood' => CustomerMood::Genervt,
    ]);
    $script->load('beliefs');

    $agent = createTestableStageAgent($script);
    $context = $agent->getScriptContext();

    expect($context)->toContain('Genervt');
});

test('stage agent includes formality in context', function () {
    $script = Script::factory()->create([
        'formality' => Formality::Du,
    ]);
    $script->load('beliefs');

    $agent = createTestableStageAgent($script);
    $context = $agent->getScriptContext();

    expect($context)->toContain('informell');
});

test('stage agent transformResponse returns input unchanged by default', function () {
    $script = Script::factory()->create();
    $agent = createTestableStageAgent($script);

    $input = ['reasoning' => 'test', 'blocks' => [['content' => 'foo']]];

    expect($agent->transformResponse($input))->toBe($input);
});

test('stage agent context contains explicit dornen blacklist per belief', function () {
    $industry = Industry::factory()->create();
    $script = Script::factory()->create([
        'industry_id' => $industry->id,
    ]);

    $belief = Belief::factory()->general()->create([
        'text' => 'Verkäufer wollen nur mein Bestes — mein Geld',
    ]);
    $script->beliefs()->attach([$belief->id]);
    $script->load('beliefs');

    $agent = createTestableStageAgent($script);
    $context = $agent->getScriptContext();

    expect($context)
        ->toContain('DORNEN-BLACKLIST')
        ->toContain('NIEMALS im B- oder C-Teil verwenden');
});

test('stage agent extracts significant words as dornen from belief text', function () {
    $industry = Industry::factory()->create();
    $script = Script::factory()->create([
        'industry_id' => $industry->id,
    ]);

    $belief = Belief::factory()->general()->create([
        'text' => 'Gebrauchtwagen haben immer versteckte Mängel',
    ]);
    $script->beliefs()->attach([$belief->id]);
    $script->load('beliefs');

    $agent = createTestableStageAgent($script);
    $context = $agent->getScriptContext();

    expect($context)
        ->toContain('"gebrauchtwagen"')
        ->toContain('"versteckte"')
        ->toContain('"mängel"');
});

test('stage agent filters stop words from dornen extraction', function () {
    $industry = Industry::factory()->create();
    $script = Script::factory()->create([
        'industry_id' => $industry->id,
    ]);

    $belief = Belief::factory()->general()->create([
        'text' => 'Die sind alle nur auf Geld aus',
    ]);
    $script->beliefs()->attach([$belief->id]);
    $script->load('beliefs');

    $agent = createTestableStageAgent($script);
    $context = $agent->getScriptContext();

    // "die", "sind", "alle", "nur", "auf", "aus" are stop words
    expect($context)
        ->toContain('"geld"')
        ->not->toContain('"die"')
        ->not->toContain('"nur"');
});

test('psychologicalLayerInstruction returns all three layer profiles', function () {
    $script = Script::factory()->create();
    $script->load('beliefs');

    $agent = createTestableStageAgent($script);
    $instruction = $agent->getPsychologicalLayerInstruction();

    expect($instruction)
        ->toContain('DISTANZ-MODUS')
        ->toContain('AKTIV-MODUS')
        ->toContain('RESONANZ-MODUS')
        ->toContain('EBENEN-KALIBRIERUNG')
        ->toContain('KONTRAST-PFLICHT');
});

test('psychologicalLayerInstruction includes forbidden words from EbenenResonanz', function () {
    $script = Script::factory()->create();
    $script->load('beliefs');

    $agent = createTestableStageAgent($script);
    $instruction = $agent->getPsychologicalLayerInstruction();

    // Environment forbidden words are embedded
    expect($instruction)->toContain('Herzblut');

    // Values marker words are embedded
    expect($instruction)->toContain('Souveraenitaet');

    // Homogenisierung warning is present
    expect($instruction)->toContain('Homogenisierung');
});
