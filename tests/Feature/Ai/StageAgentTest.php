<?php

use App\Ai\Agents\StageAgent;
use App\Models\Script;

test('stage agent formats script context correctly', function () {
    $script = Script::factory()->create([
        'industry' => 'Versicherung',
        'product' => 'Lebensversicherung',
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
        ->toContain('Zu teuer, Nur Provision')
        ->toContain('nk-pos');
});
