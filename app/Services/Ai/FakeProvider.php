<?php

namespace App\Services\Ai;

use App\Contracts\AiProvider;
use App\Models\Script;
use App\Models\StageBlock;

class FakeProvider implements AiProvider
{
    public function generateStage(Script $script, int $stageNumber): array
    {
        return [
            ['block_type' => 'A', 'label' => 'Startsequenz', 'content' => 'Vermutlich', 'sort_order' => 0],
            ['block_type' => 'B', 'label' => 'Wahrnehmung', 'content' => 'haben Sie auch schon die Erfahrung gemacht', 'sort_order' => 1],
            ['block_type' => 'C', 'label' => 'Volksglaubenssatz', 'content' => 'dass '.$script->industry.'-Anbieter oft nur an den Abschluss denken', 'sort_order' => 2],
            ['block_type' => 'D', 'label' => 'Bestätigungstag', 'content' => 'oder?', 'sort_order' => 3],
        ];
    }

    public function regenerateBlock(StageBlock $block): string
    {
        return 'Regenerated: '.$block->content;
    }
}
