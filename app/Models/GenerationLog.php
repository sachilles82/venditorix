<?php

namespace App\Models;

use App\Enums\GenerationType;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class GenerationLog extends Model
{
    /** @use HasFactory<\Database\Factories\GenerationLogFactory> */
    use HasFactory;

    protected $fillable = [
        'script_stage_id',
        'generation_type',
        'ai_provider',
        'ai_model',
        'prompt_tokens',
        'completion_tokens',
        'total_cost',
        'duration_ms',
    ];

    protected function casts(): array
    {
        return [
            'generation_type' => GenerationType::class,
            'prompt_tokens' => 'integer',
            'completion_tokens' => 'integer',
            'total_cost' => 'decimal:6',
            'duration_ms' => 'integer',
        ];
    }

    public function scriptStage(): BelongsTo
    {
        return $this->belongsTo(ScriptStage::class);
    }
}
