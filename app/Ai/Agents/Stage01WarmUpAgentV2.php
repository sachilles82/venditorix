<?php

namespace App\Ai\Agents;

use App\Ai\Prompts\WarmUpPromptComposer;
use App\Ai\Support\EmpathyKernel;
use App\Models\Script;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Ai\Attributes\Temperature;
use Laravel\Ai\Attributes\Timeout;
use Laravel\Ai\Messages\Message;

#[Temperature(0.65)]
#[Timeout(120)]
class Stage01WarmUpAgentV2 extends StageAgent
{
    private WarmUpPromptComposer $composer;

    public function __construct(
        public Script $script,
        public int $exampleCount = 3,
        public ?EmpathyKernel $kernel = null,
    ) {
        $this->composer = new WarmUpPromptComposer($script, $kernel);
    }

    public function stageNumber(): int
    {
        return 1;
    }

    public function instructions(): string
    {
        return $this->composer->systemPrompt();
    }

    public function messages(): iterable
    {
        $messages = [];

        foreach ($this->composer->referenceExamples() as $msg) {
            $messages[] = new Message($msg['role'], $msg['content']);
        }

        $messages[] = new Message('user', $this->composer->userMessage());

        return $messages;
    }

    public function schema(JsonSchema $schema): array
    {
        return [
            'type' => 'object',
            'properties' => [
                'wirklichkeiten' => [
                    'type' => 'array',
                    'items' => [
                        'type' => 'object',
                        'properties' => [
                            'a' => [
                                'type' => 'string',
                                'description' => "Startsequenz \u{2014} weiche Vermutung",
                            ],
                            'b' => [
                                'type' => 'string',
                                'description' => "Wahrnehmungsbr\u{00FC}cke \u{2014} was der Kunde erlebt, gef\u{00FC}hlt, gedacht hat",
                            ],
                            'c' => [
                                'type' => 'string',
                                'description' => "Volksglaubenssatz \u{2014} universelle Wahrheit mit kausalem Scharnier",
                            ],
                            'd' => [
                                'type' => 'string',
                                'description' => "Best\u{00E4}tigungstag \u{2014} holt das Ja ein",
                            ],
                            'belief_reference' => [
                                'type' => ['string', 'null'],
                                'description' => 'Welches Belief diese Wirklichkeit adressiert',
                            ],
                        ],
                        'required' => ['a', 'b', 'c', 'd'],
                    ],
                    'minItems' => $this->exampleCount,
                    'maxItems' => $this->exampleCount,
                ],
            ],
            'required' => ['wirklichkeiten'],
        ];
    }

    /**
     * @return array{reasoning: string|null, blocks: array}
     */
    public function transformResponse(array $response): array
    {
        $blocks = [];
        $sortOrder = 0;

        foreach ($response['wirklichkeiten'] as $w) {
            $layer = $w['psychological_layer'] ?? 'environment';
            $beliefRef = $w['belief_reference'] ?? null;

            foreach (['a', 'b', 'c', 'd'] as $type) {
                $blocks[] = [
                    'block_type' => strtoupper($type),
                    'content' => $w[$type],
                    'psychological_layer' => $layer,
                    'belief_reference' => $beliefRef,
                    'sort_order' => $sortOrder++,
                ];
            }
        }

        return [
            'reasoning' => null,
            'blocks' => $blocks,
        ];
    }

    public function composer(): WarmUpPromptComposer
    {
        return $this->composer;
    }
}
