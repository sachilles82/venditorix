<?php

namespace App\Livewire\Scripts;

use App\Enums\StageStatus;
use App\Jobs\GenerateScriptStage;
use App\Models\Script;
use App\Models\ScriptStage;
use App\Models\StageBlock;
use App\Services\Ai\AiProviderManager;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Computed;
use Livewire\Component;

class StageEditor extends Component
{
    public Script $script;

    public ScriptStage $stage;

    public ?int $editingBlockId = null;

    public string $editingContent = '';

    public function mount(Script $script, ScriptStage $stage): void
    {
        abort_unless($script->user_id === Auth::id(), 403);
        abort_unless($stage->script_id === $script->id, 404);

        $this->script = $script;
        $this->stage = $stage;
    }

    #[Computed]
    public function blocks()
    {
        return $this->stage->blocks()->orderBy('sort_order')->get();
    }

    #[Computed]
    public function preview(): string
    {
        return $this->blocks->pluck('content')->implode(' ');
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

        $this->stage->update([
            'status' => StageStatus::Edited,
            'generated_text' => $this->stage->blocks()->orderBy('sort_order')->pluck('content')->implode(' '),
        ]);

        $this->editingBlockId = null;
        $this->editingContent = '';
        unset($this->blocks, $this->preview);
    }

    public function regenerateBlock(int $blockId): void
    {
        $block = StageBlock::findOrFail($blockId);
        abort_unless($block->stage->script_id === $this->script->id, 403);

        $manager = app(AiProviderManager::class);
        $provider = $manager->resolve($this->script->ai_provider);

        $newContent = $provider->regenerateBlock($block);
        $block->update([
            'content' => $newContent,
            'is_user_edited' => false,
        ]);

        $this->stage->update([
            'generated_text' => $this->stage->blocks()->orderBy('sort_order')->pluck('content')->implode(' '),
        ]);

        unset($this->blocks, $this->preview);
    }

    public function regenerateStage(): void
    {
        $this->stage->blocks()->delete();
        $this->stage->update([
            'status' => StageStatus::Generating,
            'generated_text' => null,
        ]);

        GenerateScriptStage::dispatch($this->stage);
        unset($this->blocks, $this->preview);
    }

    public function render()
    {
        return view('livewire.scripts.stage-editor');
    }
}
