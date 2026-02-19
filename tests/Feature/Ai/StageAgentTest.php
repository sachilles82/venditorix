<?php

use App\Ai\Agents\StageAgent;
use App\Enums\SpeechType;
use App\Models\Belief;
use App\Models\Industry;
use App\Models\Product;
use App\Models\Script;
use App\Models\TargetAudience;

test('stage agent formats script context correctly', function () {
    $industry = Industry::factory()->create(['name' => 'Versicherung']);
    $product = Product::factory()->forIndustry($industry)->create(['name' => 'Lebensversicherung']);
    $script = Script::factory()->create([
        'industry_id' => $industry->id,
        'product_id' => $product->id,
        'target_audience_id' => TargetAudience::factory()->create(['name' => 'Privatpersonen ab 30'])->id,
        'speech_type' => SpeechType::VerkaufsleitfadenPos,
    ]);

    $general = Belief::factory()->general()->create(['text' => 'Zu teuer']);
    $industryBelief = Belief::factory()->forIndustry($industry)->create(['text' => 'Nur Provision']);
    $script->beliefs()->attach([$general->id, $industryBelief->id]);
    $script->load('beliefs');

    $agent = new class($script) extends StageAgent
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
    };

    $context = $agent->getScriptContext();

    expect($context)
        ->toContain('Versicherung')
        ->toContain('Lebensversicherung')
        ->toContain('Privatpersonen ab 30')
        ->toContain('1. Zu teuer')
        ->toContain('1. Nur Provision')
        ->toContain('verkaufsleitfaden-pos');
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

    $agent = new class($script) extends StageAgent
    {
        public function stageNumber(): int
        {
            return 99;
        }

        public function instructions(): string
        {
            return 'Test';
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
    };

    $context = $agent->getScriptContext();

    expect($context)
        ->toContain('Allgemeine Verkaufer-Vorbehalte:')
        ->toContain('1. Zu teuer')
        ->toContain('Branchenspezifische Kundenbedenken')
        ->toContain('1. Nur Provision')
        ->toContain('Produktspezifische Kundenbedenken')
        ->toContain('1. Brauche ich nicht');
});
