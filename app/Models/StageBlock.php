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
        'sort_order',
        'is_user_edited',
    ];

    protected function casts(): array
    {
        return [
            'is_user_edited' => 'boolean',
            'embedding' => 'array',
        ];
    }

    public function stage(): BelongsTo
    {
        return $this->belongsTo(ScriptStage::class, 'script_stage_id');
    }
}
