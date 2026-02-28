<?php

namespace App\Models;

use App\Enums\BenchmarkResultStatus;
use App\Enums\ExampleSize;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class BenchmarkResult extends Model
{
    /** @use HasFactory<\Database\Factories\BenchmarkResultFactory> */
    use HasFactory;

    protected $fillable = [
        'benchmark_run_id',
        'script_id',
        'ai_provider',
        'ai_model',
        'example_size',
        'status',
        'started_at',
        'prompt_tokens',
        'completion_tokens',
        'total_cost',
        'duration_ms',
        'raw_output',
        'generated_blocks',
        'quality_score',
        'quality_details',
        'user_rating',
        'error_message',
    ];

    protected function casts(): array
    {
        return [
            'status' => BenchmarkResultStatus::class,
            'started_at' => 'datetime',
            'example_size' => ExampleSize::class,
            'prompt_tokens' => 'integer',
            'completion_tokens' => 'integer',
            'total_cost' => 'decimal:6',
            'duration_ms' => 'integer',
            'raw_output' => 'array',
            'generated_blocks' => 'array',
            'quality_score' => 'decimal:1',
            'quality_details' => 'array',
            'user_rating' => 'decimal:1',
        ];
    }

    public function run(): BelongsTo
    {
        return $this->belongsTo(BenchmarkRun::class, 'benchmark_run_id');
    }

    public function script(): BelongsTo
    {
        return $this->belongsTo(Script::class);
    }

    public function evaluations(): HasMany
    {
        return $this->hasMany(BenchmarkEvaluation::class);
    }

    public function modelLabel(): string
    {
        return config("ai.providers.{$this->ai_provider}.models.{$this->ai_model}.label", $this->ai_model);
    }

    public function providerLabel(): string
    {
        return config("ai.providers.{$this->ai_provider}.label", $this->ai_provider);
    }
}
