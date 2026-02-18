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

    public ?int $editingBlockId = null;

    public string $editingContent = '';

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

    public function openStage(int $stageId): void
    {
        $stage = ScriptStage::findOrFail($stageId);
        abort_unless($stage->script_id === $this->script->id, 404);

        $this->selectedStageId = $stage->id;
        $this->editingBlockId = null;
        $this->editingContent = '';
        unset($this->selectedStage, $this->blocks, $this->preview);

        Flux::modal('stage-flyout')->show();
    }

    public function closeStage(): void
    {
        Flux::modal('stage-flyout')->close();

        $this->selectedStageId = null;
        $this->editingBlockId = null;
        $this->editingContent = '';
        unset($this->selectedStage, $this->blocks, $this->preview, $this->stageCards);
    }

    public function startEditing(int $blockId): void
    {
        $block = StageBlock::findOrFail($blockId);
        $this->editingBlockId = $block->id;
        $this->editingContent = $block->content;
    }

    public function cancelEditing(): void
    {
        $this->editingBlockId = null;
        $this->editingContent = '';
    }

    public function saveBlock(int $blockId, ?string $content = null): void
    {
        $block = StageBlock::findOrFail($blockId);
        abort_unless($block->stage->script_id === $this->script->id, 403);

        $newContent = $content ?? $this->editingContent;

        $block->update([
            'content' => $newContent,
            'is_user_edited' => true,
        ]);

        $block->stage->update([
            'status' => StageStatus::Edited,
            'generated_text' => $block->stage->blocks()->orderBy('sort_order')->pluck('content')->implode(' '),
        ]);

        $this->editingBlockId = null;
        $this->editingContent = '';
        unset($this->blocks, $this->preview, $this->stageCards);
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

        unset($this->blocks, $this->preview, $this->stageCards);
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
        unset($this->blocks, $this->preview, $this->stageCards);
    }

    public function render()
    {
        return view('livewire.scripts.show');
    }
}
