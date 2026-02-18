<?php

namespace App\Livewire\Scripts;

use App\Enums\StageStatus;
use App\Jobs\GenerateScriptStage;
use App\Models\Script;
use App\Models\ScriptStage;
use App\Models\StageBlock;
use Flux;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Computed;
use Livewire\Component;

class Show extends Component
{
    public Script $script;

    public ?int $selectedStageId = null;

    public ?int $editingExampleIndex = null;

    /** @var array<int, string> */
    public array $editingContents = [];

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
        $this->script = $script->load('stages');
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
    public function blocks()
    {
        return $this->selectedStage?->blocks()->orderBy('sort_order')->get() ?? collect();
    }

    #[Computed]
    public function preview(): string
    {
        return $this->blocks->pluck('content')->implode(' ');
    }

    /** @return array<int, array{index: int, number: int, blocks: \Illuminate\Support\Collection, preview: string, hasUserEdits: bool, firstBlockId: int}> */
    #[Computed]
    public function exampleGroups(): array
    {
        $groups = [];

        foreach ($this->blocks->groupBy(fn (StageBlock $block) => intdiv($block->sort_order, 4)) as $index => $blocks) {
            $groups[] = [
                'index' => $index,
                'number' => $index + 1,
                'blocks' => $blocks->values(),
                'preview' => $blocks->pluck('content')->implode(' '),
                'hasUserEdits' => $blocks->contains('is_user_edited', true),
                'firstBlockId' => $blocks->first()->id,
            ];
        }

        return $groups;
    }

    public function openStage(int $stageId): void
    {
        $stage = ScriptStage::findOrFail($stageId);
        abort_unless($stage->script_id === $this->script->id, 404);

        $this->selectedStageId = $stage->id;
        $this->editingExampleIndex = null;
        $this->editingContents = [];
        unset($this->selectedStage, $this->blocks, $this->preview, $this->exampleGroups);

        Flux::modal('stage-flyout')->show();
    }

    public function closeStage(): void
    {
        Flux::modal('stage-flyout')->close();

        $this->selectedStageId = null;
        $this->editingExampleIndex = null;
        $this->editingContents = [];
        unset($this->selectedStage, $this->blocks, $this->preview, $this->stageCards, $this->exampleGroups);
    }

    public function startEditingExample(int $exampleIndex): void
    {
        $group = collect($this->exampleGroups)->firstWhere('index', $exampleIndex);
        if (! $group) {
            return;
        }

        $this->editingExampleIndex = $exampleIndex;
        $this->editingContents = [];

        foreach ($group['blocks'] as $block) {
            $this->editingContents[$block->id] = $block->content;
        }
    }

    public function cancelEditingExample(): void
    {
        $this->editingExampleIndex = null;
        $this->editingContents = [];
    }

    public function saveExample(int $exampleIndex): void
    {
        $group = collect($this->exampleGroups)->firstWhere('index', $exampleIndex);
        if (! $group) {
            return;
        }

        foreach ($group['blocks'] as $block) {
            abort_unless($block->stage->script_id === $this->script->id, 403);

            $newContent = $this->editingContents[$block->id] ?? $block->content;

            if ($newContent !== $block->content) {
                if (! $block->original_content) {
                    $block->original_content = $block->content;
                }

                $block->update([
                    'content' => $newContent,
                    'original_content' => $block->original_content,
                    'is_user_edited' => true,
                ]);
            }
        }

        $stage = $group['blocks']->first()->stage;
        $stage->update([
            'status' => StageStatus::Edited,
            'generated_text' => $stage->blocks()->orderBy('sort_order')->pluck('content')->implode(' '),
        ]);

        $this->editingExampleIndex = null;
        $this->editingContents = [];
        unset($this->blocks, $this->preview, $this->stageCards, $this->exampleGroups);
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

        $stage = $group['blocks']->first()->stage;
        $stage->update([
            'generated_text' => $stage->blocks()->orderBy('sort_order')->pluck('content')->implode(' '),
        ]);

        unset($this->blocks, $this->preview, $this->stageCards, $this->exampleGroups);
    }

    public function regenerateExample(int $exampleIndex): void
    {
        $group = collect($this->exampleGroups)->firstWhere('index', $exampleIndex);
        if (! $group) {
            return;
        }

        $firstBlock = $group['blocks']->first();
        abort_unless($firstBlock->stage->script_id === $this->script->id, 403);

        $orchestrator = app(\App\Ai\Agents\ScriptOrchestratorAgent::class);
        $agent = $orchestrator->resolveAgent($this->script, $firstBlock->stage->stage_number);

        $currentText = $group['blocks']->map(fn (StageBlock $b) => "{$b->block_type} ({$b->label}): \"{$b->content}\"")->implode(', ');

        $response = $agent->prompt(
            "Schreibe die folgenden Bausteine eines Beispiels neu. Aktuelle Bausteine: {$currentText}. Generiere neue, verbesserte Versionen."
        );

        $blocks = $response['blocks'];
        foreach ($group['blocks'] as $block) {
            $matchingBlock = collect($blocks)->firstWhere('block_type', $block->block_type);
            $block->update([
                'content' => $matchingBlock ? $matchingBlock['content'] : $block->content,
                'is_user_edited' => false,
                'original_content' => null,
            ]);
        }

        $stage = $firstBlock->stage;
        $stage->update([
            'generated_text' => $stage->blocks()->orderBy('sort_order')->pluck('content')->implode(' '),
        ]);

        unset($this->blocks, $this->preview, $this->stageCards, $this->exampleGroups);
    }

    public function handleExampleSort(int $id, int $position): void
    {
        $block = StageBlock::findOrFail($id);
        abort_unless($block->stage->script_id === $this->script->id, 403);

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

        unset($this->blocks, $this->preview, $this->stageCards, $this->exampleGroups);
    }

    public function saveBlock(int $blockId, ?string $content = null): void
    {
        $block = StageBlock::findOrFail($blockId);
        abort_unless($block->stage->script_id === $this->script->id, 403);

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

        $block->stage->update([
            'status' => StageStatus::Edited,
            'generated_text' => $block->stage->blocks()->orderBy('sort_order')->pluck('content')->implode(' '),
        ]);

        unset($this->blocks, $this->preview, $this->stageCards, $this->exampleGroups);
    }

    public function restoreBlock(int $blockId): void
    {
        $block = StageBlock::findOrFail($blockId);
        abort_unless($block->stage->script_id === $this->script->id, 403);

        if (! $block->original_content) {
            return;
        }

        $block->update([
            'content' => $block->original_content,
            'original_content' => null,
            'is_user_edited' => false,
        ]);

        $block->stage->update([
            'generated_text' => $block->stage->blocks()->orderBy('sort_order')->pluck('content')->implode(' '),
        ]);

        unset($this->blocks, $this->preview, $this->stageCards, $this->exampleGroups);
    }

    public function regenerateBlock(int $blockId): void
    {
        $block = StageBlock::findOrFail($blockId);
        abort_unless($block->stage->script_id === $this->script->id, 403);

        $orchestrator = app(\App\Ai\Agents\ScriptOrchestratorAgent::class);
        $agent = $orchestrator->resolveAgent($this->script, $block->stage->stage_number);

        $response = $agent->prompt(
            "Schreibe den folgenden Baustein neu. Baustein-Typ: {$block->block_type} ({$block->label}). Bisheriger Text: \"{$block->content}\". Generiere eine neue, verbesserte Version."
        );

        $blocks = $response['blocks'];
        $matchingBlock = collect($blocks)->firstWhere('block_type', $block->block_type);

        $block->update([
            'content' => $matchingBlock ? $matchingBlock['content'] : $blocks[0]['content'],
            'is_user_edited' => false,
        ]);

        $block->stage->update([
            'generated_text' => $block->stage->blocks()->orderBy('sort_order')->pluck('content')->implode(' '),
        ]);

        unset($this->blocks, $this->preview, $this->stageCards, $this->exampleGroups);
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
        unset($this->blocks, $this->preview, $this->stageCards, $this->exampleGroups);
    }

    public function render()
    {
        return view('livewire.scripts.show');
    }
}
