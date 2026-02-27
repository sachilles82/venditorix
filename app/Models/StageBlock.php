<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class StageBlock extends Model
{
    /** @use HasFactory<\Database\Factories\StageBlockFactory> */
    use HasFactory;

    protected $fillable = [
        'script_stage_id',
        'block_type',
        'label',
        'content',
        'original_content',
        'belief_reference',
        'psychological_layer',
        'is_deduced',
        'is_resonance_certified',
        'detected_vague_terms',
        'fuchs_ritterschlag',
        'sort_order',
        'example_index',
        'meta',
        'is_user_edited',
    ];

    protected function casts(): array
    {
        return [
            'is_user_edited' => 'boolean',
            'is_deduced' => 'boolean',
            'is_resonance_certified' => 'boolean',
            'detected_vague_terms' => 'array',
            'embedding' => 'array',
            'meta' => 'array',
        ];
    }

    public function stage(): BelongsTo
    {
        return $this->belongsTo(ScriptStage::class, 'script_stage_id');
    }
}
