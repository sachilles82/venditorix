<?php

namespace App\Ai\Pipelines;

use App\Ai\Agents\Stage01WarmUpAgentV2;
use App\Ai\Support\EmpathyKernel;
use App\Ai\Validators\WarmUpValidationResult;
use App\Ai\Validators\WarmUpValidator;
use App\Enums\StageStatus;
use App\Models\Script;
use App\Models\ScriptStage;
use App\Services\AiProviderService;
use Illuminate\Support\Facades\Log;
use Laravel\Ai\Messages\Message;

class GenerateWarmUpStage
{
    private const MAX_CORRECTIONS = 1;

    public function __construct(
        private AiProviderService $aiProvider,
    ) {}

    /**
     * Generiert die Stufe-1-Wirklichkeiten mit dem V2-Agent.
     *
     * Pipeline:
     * 1. Generierung mit schlankem Prompt (~1100 Tokens)
     * 2. Layer-Zuweisung (programmatisch per Position)
     * 3. Validation (programmatisch)
     * 4. Bei kritischen Violations: 1 gezielter Correction-Loop
     * 5. Speichern + Audit-Log
     */
    public function handle(Script $script, ?EmpathyKernel $kernel = null, ?ScriptStage $existingStage = null): ScriptStage
    {
        $agent = new Stage01WarmUpAgentV2(
            script: $script,
            exampleCount: $script->example_count ?? 3,
            kernel: $kernel,
        );

        $validator = new WarmUpValidator($script, $kernel);

        // 1. Erste Generierung
        $response = $this->generate($agent);
        $wirklichkeiten = $response['wirklichkeiten'] ?? [];

        // 2. Layer zuweisen (programmatisch per Position)
        $wirklichkeiten = $validator->assignLayers($wirklichkeiten);
        $response['wirklichkeiten'] = $wirklichkeiten;

        // 3. Validation
        $result = $validator->validate($wirklichkeiten);

        // 4. Correction (nur bei critical, max 1x)
        $correctionCount = 0;

        if ($result->hasCritical && $correctionCount < self::MAX_CORRECTIONS) {
            $feedback = $agent->composer()->correctionFeedback($result->violations);

            Log::info('WarmUp V2: Correction triggered', [
                'script_id' => $script->id,
                'critical_count' => count($result->critical()),
                'feedback' => $feedback,
            ]);

            $response = $this->generateWithCorrection($agent, $response, $feedback);
            $wirklichkeiten = $response['wirklichkeiten'] ?? [];

            // Layer erneut zuweisen nach Correction
            $wirklichkeiten = $validator->assignLayers($wirklichkeiten);
            $response['wirklichkeiten'] = $wirklichkeiten;

            $correctionCount++;

            // Re-validate
            $result = $validator->validate($wirklichkeiten);
        }

        // 5. Speichern
        $transformed = $agent->transformResponse($response);

        $stage = $this->saveStage($script, $transformed, $result, $correctionCount, $existingStage);

        return $stage;
    }

    private function generate(Stage01WarmUpAgentV2 $agent): array
    {
        return $this->aiProvider->structured(
            instructions: $agent->instructions(),
            messages: $agent->messages(),
            schema: $agent->schema(app(\Illuminate\Contracts\JsonSchema\JsonSchema::class)),
        );
    }

    private function generateWithCorrection(
        Stage01WarmUpAgentV2 $agent,
        array $previousResponse,
        string $feedback,
    ): array {
        $messages = collect($agent->messages())
            ->push(new Message('assistant', json_encode($previousResponse, JSON_UNESCAPED_UNICODE)))
            ->push(new Message('user', $feedback))
            ->all();

        return $this->aiProvider->structured(
            instructions: $agent->instructions(),
            messages: $messages,
            schema: $agent->schema(app(\Illuminate\Contracts\JsonSchema\JsonSchema::class)),
        );
    }

    private function saveStage(
        Script $script,
        array $transformed,
        WarmUpValidationResult $result,
        int $correctionCount,
        ?ScriptStage $existingStage = null,
    ): ScriptStage {
        $stageData = [
            'stage_number' => 1,
            'status' => StageStatus::Generated,
            'spec_version' => 'v2',
            'policy_audit' => $result->toAuditArray(),
            'generation_meta' => [
                'agent' => 'Stage01WarmUpAgentV2',
                'correction_count' => $correctionCount,
                'warnings' => count($result->warnings()),
            ],
        ];

        if ($existingStage) {
            $existingStage->blocks()->delete();
            $existingStage->update($stageData);
            $stage = $existingStage;
        } else {
            $stage = $script->stages()->create($stageData);
        }

        foreach ($transformed['blocks'] as $blockData) {
            $stage->blocks()->create($blockData);
        }

        if (! empty($result->warnings())) {
            Log::info('WarmUp V2: Warnings', [
                'script_id' => $script->id,
                'stage_id' => $stage->id,
                'warnings' => array_map(fn ($w) => $w['message'], $result->warnings()),
            ]);
        }

        return $stage;
    }
}
