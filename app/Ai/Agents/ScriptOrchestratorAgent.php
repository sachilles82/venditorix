<?php

namespace App\Ai\Agents;

use App\Models\Script;
use InvalidArgumentException;

class ScriptOrchestratorAgent
{
    public function resolveAgent(Script $script, int $stageNumber): StageAgent
    {
        return match ($stageNumber) {
            1 => new Stage01WarmUpAgent($script),
            default => throw new InvalidArgumentException(
                "Stage {$stageNumber} agent not implemented yet."
            ),
        };
    }

    /**
     * @return array<int, array{block_type: string, label: string, content: string, sort_order: int}>
     */
    public function generate(Script $script, int $stageNumber): array
    {
        $agent = $this->resolveAgent($script, $stageNumber);

        $response = $agent->prompt(
            "Generiere die Bausteine fuer Stufe {$stageNumber} basierend auf dem Kontext im System-Prompt."
        );

        return $response['blocks'];
    }
}
