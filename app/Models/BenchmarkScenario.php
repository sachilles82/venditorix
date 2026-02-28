<?php

namespace App\Models;

use App\Enums\CustomerMood;
use App\Enums\CustomerNeed;
use App\Enums\ExampleSize;
use App\Enums\Formality;
use App\Enums\SalesTone;
use App\Enums\SpeechType;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class BenchmarkScenario extends Model
{
    /** @use HasFactory<\Database\Factories\BenchmarkScenarioFactory> */
    use HasFactory;

    protected $fillable = [
        'name',
        'description',
        'industry_id',
        'product_id',
        'target_audience_id',
        'empathy_map_id',
        'formality',
        'customer_mood',
        'sales_tone',
        'customer_need',
        'speech_type',
        'example_count',
        'example_size',
        'fuchs_intensity',
        'is_seeded',
        'empathy_kernel_fixture',
        'belief_source_meta',
    ];

    protected function casts(): array
    {
        return [
            'formality' => Formality::class,
            'customer_mood' => CustomerMood::class,
            'sales_tone' => SalesTone::class,
            'customer_need' => CustomerNeed::class,
            'speech_type' => SpeechType::class,
            'example_size' => ExampleSize::class,
            'example_count' => 'integer',
            'fuchs_intensity' => 'integer',
            'is_seeded' => 'boolean',
            'empathy_kernel_fixture' => 'array',
            'belief_source_meta' => 'array',
        ];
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

    public function beliefs(): BelongsToMany
    {
        return $this->belongsToMany(Belief::class);
    }

    public function runs(): HasMany
    {
        return $this->hasMany(BenchmarkRun::class);
    }

    public function empathyMap(): BelongsTo
    {
        return $this->belongsTo(EmpathyMap::class);
    }
}
