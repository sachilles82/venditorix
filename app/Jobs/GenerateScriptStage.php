<?php

namespace App\Jobs;

use App\Ai\Agents\ScriptOrchestratorAgent;
use App\Enums\ExampleSize;
use App\Enums\ScriptStatus;
use App\Enums\StageStatus;
use App\Models\ScriptStage;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Log;

class GenerateScriptStage implements ShouldQueue
{
    use Queueable;

    public function __construct(
        public ScriptStage $stage,
    ) {}

    public function handle(ScriptOrchestratorAgent $orchestrator): void
    {
        $script = $this->stage->script;

        $this->stage->update(['status' => StageStatus::Generating]);

        try {
            $result = $orchestrator->generate(
                $script,
                $this->stage->stage_number,
                $this->stage->example_count ?? 3,
                $this->stage->example_size ?? ExampleSize::Mittel,
            );

            Log::info('Stage reasoning', [
                'stage_id' => $this->stage->id,
                'reasoning' => $result['reasoning'],
            ]);

            foreach ($result['blocks'] as $blockData) {
                $this->stage->blocks()->create($blockData);
            }

            $generatedText = $this->stage->blocks()
                ->orderBy('sort_order')
                ->pluck('content')
                ->implode(' ');

            $this->stage->update([
                'status' => StageStatus::Generated,
                'generated_text' => $generatedText,
                'reasoning' => $result['reasoning'],
            ]);

            $allStagesReady = $script->stages()
                ->whereNotIn('status', [StageStatus::Generated->value, StageStatus::Edited->value])
                ->doesntExist();

            $script->update([
                'status' => $allStagesReady ? ScriptStatus::Complete : ScriptStatus::Draft,
            ]);
        } catch (\Throwable $e) {
            Log::error('Stage generation failed', [
                'stage_id' => $this->stage->id,
                'error' => $e->getMessage(),
            ]);

            $this->stage->update(['status' => StageStatus::Pending]);
            $script->update(['status' => ScriptStatus::Error]);

            throw $e;
        }
    }
}
