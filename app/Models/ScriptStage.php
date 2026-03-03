<?php

namespace App\Models;

use App\Enums\StageStatus;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ScriptStage extends Model
{
    /** @use HasFactory<\Database\Factories\ScriptStageFactory> */
    use HasFactory;

    protected $fillable = [
        'script_id',
        'stage_number',
        'name',
        'generated_text',
        'reasoning',
        'status',
        'example_count',
        'ai_provider',
        'ai_model',
        'prompt_tokens',
        'completion_tokens',
        'total_cost',
        'empathy_kernel_snapshot',
        'empathy_kernel_hash',
        'policy_audit',
        'spec_version',
        'selection_meta',
        'generation_meta',
        'error_message',
    ];

    protected function casts(): array
    {
        return [
            'status' => StageStatus::class,
            'prompt_tokens' => 'integer',
            'completion_tokens' => 'integer',
            'total_cost' => 'decimal:6',
            'empathy_kernel_snapshot' => 'array',
            'policy_audit' => 'array',
            'selection_meta' => 'array',
            'generation_meta' => 'array',
        ];
    }

    public function script(): BelongsTo
    {
        return $this->belongsTo(Script::class);
    }

    public function blocks(): HasMany
    {
        return $this->hasMany(StageBlock::class)->orderBy('sort_order');
    }

    public function generationLogs(): HasMany
    {
        return $this->hasMany(GenerationLog::class);
    }
}
