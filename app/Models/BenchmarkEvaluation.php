<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class BenchmarkEvaluation extends Model
{
    /** @use HasFactory<\Database\Factories\BenchmarkEvaluationFactory> */
    use HasFactory;

    protected $fillable = [
        'benchmark_result_id',
        'scores',
        'summary',
        'overall',
        'cost',
        'provider',
        'model',
        'tokens',
    ];

    protected function casts(): array
    {
        return [
            'scores' => 'array',
            'overall' => 'decimal:1',
            'cost' => 'decimal:6',
            'tokens' => 'integer',
        ];
    }

    public function result(): BelongsTo
    {
        return $this->belongsTo(BenchmarkResult::class, 'benchmark_result_id');
    }

    public function modelLabel(): string
    {
        return config("ai.providers.{$this->provider}.models.{$this->model}.label", $this->model);
    }
}
