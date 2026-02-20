<?php

namespace App\Models;

use App\Enums\BenchmarkRunStatus;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class BenchmarkRun extends Model
{
    /** @use HasFactory<\Database\Factories\BenchmarkRunFactory> */
    use HasFactory;

    protected $fillable = [
        'user_id',
        'benchmark_scenario_id',
        'status',
    ];

    protected function casts(): array
    {
        return [
            'status' => BenchmarkRunStatus::class,
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function scenario(): BelongsTo
    {
        return $this->belongsTo(BenchmarkScenario::class, 'benchmark_scenario_id');
    }

    public function results(): HasMany
    {
        return $this->hasMany(BenchmarkResult::class);
    }

    public function isFinished(): bool
    {
        return in_array($this->status, [BenchmarkRunStatus::Completed, BenchmarkRunStatus::Failed]);
    }
}
