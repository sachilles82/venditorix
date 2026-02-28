<?php

namespace App\Models;

use App\Enums\CustomerMood;
use App\Enums\CustomerNeed;
use App\Enums\Formality;
use App\Enums\SalesTone;
use App\Enums\ScriptStatus;
use App\Enums\SpeechType;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Script extends Model
{
    /** @use HasFactory<\Database\Factories\ScriptFactory> */
    use HasFactory;

    protected $fillable = [
        'user_id',
        'name',
        'speech_type',
        'formality',
        'customer_mood',
        'sales_tone',
        'customer_need',
        'fuchs_intensity',
        'industry_id',
        'product_id',
        'target_audience_id',
        'empathy_map_id',
        'status',
        'ai_provider',
        'ai_model',
        'belief_source_meta',
        'is_benchmark',
    ];

    protected function casts(): array
    {
        return [
            'status' => ScriptStatus::class,
            'speech_type' => SpeechType::class,
            'formality' => Formality::class,
            'customer_mood' => CustomerMood::class,
            'sales_tone' => SalesTone::class,
            'customer_need' => CustomerNeed::class,
            'belief_source_meta' => 'array',
            'is_benchmark' => 'boolean',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function industry(): BelongsTo
    {
        return $this->belongsTo(Industry::class);
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function targetAudience(): BelongsTo
    {
        return $this->belongsTo(TargetAudience::class);
    }

    public function empathyMap(): BelongsTo
    {
        return $this->belongsTo(EmpathyMap::class);
    }

    public function beliefs(): BelongsToMany
    {
        return $this->belongsToMany(Belief::class);
    }

    public function stages(): HasMany
    {
        return $this->hasMany(ScriptStage::class)->orderBy('stage_number');
    }

    /** @param  Builder<Script>  $query */
    public function scopeNotBenchmark(Builder $query): void
    {
        $query->where('is_benchmark', false);
    }
}
