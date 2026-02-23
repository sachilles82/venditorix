<?php

namespace App\Livewire\Scripts;

use App\Ai\Agents\ScriptOrchestratorAgent;
use App\Enums\GenerationType;
use App\Enums\PsychologicalLayer;
use App\Enums\StageStatus;
use App\Jobs\GenerateScriptStage;
use App\Models\GenerationLog;
use App\Models\Script;
use App\Models\ScriptStage;
use App\Models\StageBlock;
use App\Services\AiProviderService;
use App\Support\VagueTerms;
use Flux;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;
use Livewire\Attributes\Computed;
use Livewire\Component;

class Show extends Component
{
    public Script $script;

    public ?int $selectedStageId = null;

    /** @var array<int, string> */
    protected static array $stageDefinitions = [
        1 => 'Aufwärmphase und Vertrauensaufbau',
        2 => 'Nutzenvermittlung und Erlaubnis einholen',
        3 => 'Einstieg mit 1. Wertefrage',
        4 => 'Vertiefung mittels weiterer Wertefragen',
        5 => 'Abstrakte Informationsbestandteile hinterfragen',
        6 => 'Bedarfsweckung mit offener Checkliste',
        7 => 'Wiederholung und Zusammenfassung',
        8 => 'Dominante Kaufmotive ermitteln',
        9 => 'Kaufbereitschaftstest und Vorabschluss',
        10 => 'Dominante Kaufmotive bedienen',
        11 => 'Kaufbereitschaftstest mit Erledigungsvermerk',
        12 => 'Verkaufsabschluss',
    ];

    public function mount(Script $script): void
    {
        abort_unless($script->user_id === Auth::id(), 403);
        $this->script = $script->load(['stages', 'industry', 'product', 'targetAudience', 'beliefs']);
    }

    /** @return array<int, array<string, mixed>> */
    #[Computed]
    public function stageCards(): array
    {
        $existingStages = $this->script->stages->keyBy('stage_number');

        $cards = [];
        foreach (static::$stageDefinitions as $number => $name) {
            $stage = $existingStages->get($number);
            $cards[] = [
                'number' => $number,
                'name' => $name,
                'stage' => $stage,
                'status' => $stage?->status,
                'preview' => $stage?->generated_text ? mb_substr($stage->generated_text, 0, 80).'...' : null,
                'locked' => $stage === null,
            ];
        }

        return $cards;
    }

    #[Computed]
    public function selectedStage(): ?ScriptStage
    {
        if (! $this->selectedStageId) {
            return null;
        }

        return ScriptStage::find($this->selectedStageId);
    }

    #[Computed]
    public function blocks(): Collection
    {
        return $this->selectedStage?->blocks()->orderBy('sort_order')->get() ?? collect();
    }

    #[Computed]
    public function preview(): string
    {
        return $this->blocks->pluck('content')->implode(' ');
    }

    /** @return array<int, array{index: int, number: int, blocks: \Illuminate\Support\Collection, preview: string, hasUserEdits: bool, firstBlockId: int, layer: ?PsychologicalLayer, isDeduced: bool}> */
    #[Computed]
    public function exampleGroups(): array
    {
        $groups = [];

        foreach ($this->blocks->groupBy(fn (StageBlock $block) => intdiv($block->sort_order, 4)) as $index => $blocks) {
            $firstBlock = $blocks->first();
            $layerValue = $firstBlock->psychological_layer;

            $groups[] = [
                'index' => $index,
                'number' => $index + 1,
                'blocks' => $blocks->values(),
                'preview' => $blocks->pluck('content')->implode(' '),
                'hasUserEdits' => $blocks->contains('is_user_edited', true),
                'firstBlockId' => $firstBlock->id,
                'layer' => $layerValue ? PsychologicalLayer::tryFrom($layerValue) : null,
                'isDeduced' => $firstBlock->is_deduced,
                'isCertified' => $firstBlock->is_resonance_certified ?? false,
                'vagueTerms' => VagueTerms::allForBlock($firstBlock),
            ];
        }

        return $groups;
    }

    public function openStage(int $stageId): void
    {
        $stage = ScriptStage::findOrFail($stageId);
        abort_unless($stage->script_id === $this->script->id, 404);

        $this->selectedStageId = $stage->id;
        $this->clearComputedCaches();

        Flux::modal('stage-flyout')->show();
    }

    public function closeStage(): void
    {
        Flux::modal('stage-flyout')->close();

        $this->selectedStageId = null;
        $this->clearComputedCaches();
    }

    public function resetExample(int $exampleIndex): void
    {
        $group = collect($this->exampleGroups)->firstWhere('index', $exampleIndex);
        if (! $group) {
            return;
        }

        foreach ($group['blocks'] as $block) {
            abort_unless($block->stage->script_id === $this->script->id, 403);

            if ($block->original_content) {
                $block->update([
                    'content' => $block->original_content,
                    'original_content' => null,
                    'is_user_edited' => false,
                ]);
            }
        }

        $this->syncGeneratedText($group['blocks']->first()->stage);
        $this->clearComputedCaches();
    }

    public function regenerateExample(int $exampleIndex): void
    {
        $group = collect($this->exampleGroups)->firstWhere('index', $exampleIndex);
        if (! $group) {
            return;
        }

        $firstBlock = $group['blocks']->first();
        abort_unless($firstBlock->stage->script_id === $this->script->id, 403);

        $orchestrator = app(ScriptOrchestratorAgent::class);
        $agent = $orchestrator->resolveAgent(
            $this->script,
            $firstBlock->stage->stage_number,
            $firstBlock->stage->example_count ?? 3,
        );

        $currentText = $group['blocks']->map(fn (StageBlock $b) => "{$b->block_type} ({$b->label}): \"{$b->content}\"")->implode(', ');

        $start = microtime(true);

        $response = $agent->prompt(
            "Schreibe die folgenden Bausteine eines Beispiels neu. Aktuelle Bausteine: {$currentText}. Generiere neue, verbesserte Versionen.",
            provider: $this->script->ai_provider ?: config('ai.default'),
            model: $this->script->ai_model,
        );

        $this->logGeneration($firstBlock->stage, $response, GenerationType::ExampleRegen, $start);

        $blocks = $response['blocks'];
        foreach ($group['blocks'] as $block) {
            $matchingBlock = collect($blocks)->firstWhere('block_type', $block->block_type);
            $block->update([
                'content' => $matchingBlock ? $matchingBlock['content'] : $block->content,
                'is_user_edited' => false,
                'original_content' => null,
            ]);
        }

        $this->syncGeneratedText($firstBlock->stage);
        $this->clearComputedCaches();
    }

    public function handleExampleSort(int $id, int $position): void
    {
        $this->findAuthorizedBlock($id);

        $groups = $this->exampleGroups;

        $currentPosition = null;
        foreach ($groups as $pos => $group) {
            if ($group['firstBlockId'] === $id) {
                $currentPosition = $pos;
                break;
            }
        }

        if ($currentPosition === null || $currentPosition === $position) {
            return;
        }

        $reordered = array_values($groups);
        $moved = array_splice($reordered, $currentPosition, 1);
        array_splice($reordered, $position, 0, $moved);

        foreach ($reordered as $groupPos => $group) {
            foreach ($group['blocks']->values() as $blockOffset => $block) {
                $newSortOrder = ($groupPos * 4) + $blockOffset;
                if ($block->sort_order !== $newSortOrder) {
                    $block->update(['sort_order' => $newSortOrder]);
                }
            }
        }

        $this->clearComputedCaches();
    }

    public function saveBlock(int $blockId, ?string $content = null): void
    {
        $block = $this->findAuthorizedBlock($blockId);

        if ($content === null) {
            return;
        }

        if (! $block->original_content && $block->content !== $content) {
            $block->original_content = $block->content;
        }

        $block->update([
            'content' => $content,
            'original_content' => $block->original_content,
            'is_user_edited' => true,
        ]);

        $block->stage->update(['status' => StageStatus::Edited]);
        $this->syncGeneratedText($block->stage);
        $this->clearComputedCaches();
    }

    public function restoreBlock(int $blockId): void
    {
        $block = $this->findAuthorizedBlock($blockId);

        if (! $block->original_content) {
            return;
        }

        $block->update([
            'content' => $block->original_content,
            'original_content' => null,
            'is_user_edited' => false,
        ]);

        $this->syncGeneratedText($block->stage);
        $this->clearComputedCaches();
    }

    public function regenerateBlock(int $blockId): void
    {
        $block = $this->findAuthorizedBlock($blockId);

        $orchestrator = app(ScriptOrchestratorAgent::class);
        $agent = $orchestrator->resolveAgent(
            $this->script,
            $block->stage->stage_number,
            $block->stage->example_count ?? 3,
        );

        $start = microtime(true);

        $response = $agent->prompt(
            "Schreibe den folgenden Baustein neu. Baustein-Typ: {$block->block_type} ({$block->label}). Bisheriger Text: \"{$block->content}\". Generiere eine neue, verbesserte Version.",
            provider: $this->script->ai_provider ?: config('ai.default'),
            model: $this->script->ai_model,
        );

        $this->logGeneration($block->stage, $response, GenerationType::BlockRegen, $start);

        $blocks = $response['blocks'];
        $matchingBlock = collect($blocks)->firstWhere('block_type', $block->block_type);

        $block->update([
            'content' => $matchingBlock ? $matchingBlock['content'] : $blocks[0]['content'],
            'is_user_edited' => false,
        ]);

        $this->syncGeneratedText($block->stage);
        $this->clearComputedCaches();
    }

    public function regenerateStage(): void
    {
        $stage = $this->selectedStage;
        abort_unless($stage && $stage->script_id === $this->script->id, 403);

        $stage->blocks()->delete();
        $stage->update([
            'status' => StageStatus::Generating,
            'generated_text' => null,
        ]);

        GenerateScriptStage::dispatch($stage);
        $this->clearComputedCaches();
    }

    public function toggleCertification(int $exampleIndex): void
    {
        $group = collect($this->exampleGroups)->firstWhere('index', $exampleIndex);
        if (! $group) {
            return;
        }

        $firstBlock = $group['blocks']->first();
        abort_unless($firstBlock->stage->script_id === $this->script->id, 403);

        $newValue = ! $firstBlock->is_resonance_certified;

        foreach ($group['blocks'] as $block) {
            $block->update(['is_resonance_certified' => $newValue]);
        }

        $this->clearComputedCaches();
    }

    private function findAuthorizedBlock(int $blockId): StageBlock
    {
        $block = StageBlock::findOrFail($blockId);
        abort_unless($block->stage->script_id === $this->script->id, 403);

        return $block;
    }

    private function syncGeneratedText(ScriptStage $stage): void
    {
        $stage->update([
            'generated_text' => $stage->blocks()->orderBy('sort_order')->pluck('content')->implode(' '),
        ]);
    }

    private function clearComputedCaches(): void
    {
        unset($this->selectedStage, $this->blocks, $this->preview, $this->stageCards, $this->exampleGroups);
    }

    private function logGeneration(ScriptStage $stage, mixed $response, GenerationType $type, float $start): void
    {
        $usage = $response->usage;
        $meta = $response->meta;
        $provider = $meta->provider ?? $this->script->ai_provider ?? config('ai.default');
        $model = $meta->model ?? $this->script->ai_model ?? '';
        $durationMs = (int) ((microtime(true) - $start) * 1000);

        $providerService = app(AiProviderService::class);
        $cost = $providerService->calculateCost($provider, $model, $usage->promptTokens, $usage->completionTokens);

        GenerationLog::create([
            'script_stage_id' => $stage->id,
            'generation_type' => $type,
            'ai_provider' => $provider,
            'ai_model' => $model,
            'prompt_tokens' => $usage->promptTokens,
            'completion_tokens' => $usage->completionTokens,
            'total_cost' => $cost,
            'duration_ms' => $durationMs,
        ]);

        $stage->increment('prompt_tokens', $usage->promptTokens);
        $stage->increment('completion_tokens', $usage->completionTokens);
        $stage->update(['total_cost' => ($stage->fresh()->total_cost ?? 0) + $cost]);
    }

    public function render(): View
    {
        return view('livewire.scripts.show');
    }
}
