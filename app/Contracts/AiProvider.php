<?php

namespace App\Contracts;

use App\Models\Script;
use App\Models\StageBlock;

interface AiProvider
{
    /**
     * Generate all blocks for a given script stage.
     *
     * @return array<int, array{block_type: string, label: string, content: string, sort_order: int}>
     */
    public function generateStage(Script $script, int $stageNumber): array;

    /**
     * Regenerate a single block's content.
     */
    public function regenerateBlock(StageBlock $block): string;
}
