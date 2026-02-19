<?php

namespace App\Ai\Agents;

use App\Enums\ExampleSize;
use App\Models\Script;
use InvalidArgumentException;

class ScriptOrchestratorAgent
{
    public function resolveAgent(Script $script, int $stageNumber, int $exampleCount = 3, ExampleSize $exampleSize = ExampleSize::Mittel): StageAgent
    {
        return match ($stageNumber) {
            1 => new Stage01WarmUpAgent($script, $exampleCount, $exampleSize),
            default => throw new InvalidArgumentException(
                "Stage {$stageNumber} agent not implemented yet."
            ),
        };
    }

    /**
     * @return array{reasoning: string, blocks: array<int, array{block_type: string, label: string, content: string, sort_order: int}>}
     */
    public function generate(Script $script, int $stageNumber, int $exampleCount = 3, ExampleSize $exampleSize = ExampleSize::Mittel): array
    {
        $agent = $this->resolveAgent($script, $stageNumber, $exampleCount, $exampleSize);

        $response = $agent->prompt(
            "Generiere die Bausteine fuer Stufe {$stageNumber} basierend auf dem Kontext im System-Prompt."
        );

        return [
            'reasoning' => $response['reasoning'],
            'blocks' => $response['blocks'],
        ];
    }
}
