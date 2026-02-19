<?php

use App\Ai\Agents\StageAgent;
use App\Models\Industry;
use App\Models\Product;
use App\Models\Script;

test('stage agent formats script context correctly', function () {
    $industry = Industry::factory()->create(['name' => 'Versicherung']);
    $product = Product::factory()->create(['name' => 'Lebensversicherung', 'industry_id' => $industry->id]);
    $script = Script::factory()->create([
        'industry_id' => $industry->id,
        'product_id' => $product->id,
        'target_audience' => 'Privatpersonen ab 30',
        'customer_concerns' => ['Zu teuer', 'Nur Provision'],
        'speech_type' => 'nk-pos',
    ]);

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
        ->toContain('2. Nur Provision')
        ->toContain('nk-pos');
});

test('stage agent formats customer concerns as numbered list', function () {
    $script = Script::factory()->create([
        'customer_concerns' => ['Zu teuer', 'Nur Provision', 'Brauche ich nicht'],
    ]);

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
        ->toContain('1. Zu teuer')
        ->toContain('2. Nur Provision')
        ->toContain('3. Brauche ich nicht');
});
