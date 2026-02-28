<?php

namespace App\Models;

use App\Enums\BuyingStage;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class EmpathyMap extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'name',
        'persona_name',
        'age_range',
        'product',
        'market',
        'buying_stage',
        'data_sources',
        'trust',
        'price_focus',
        'risk_aversion',
        'advice_need',
        'sees',
        'hears',
        'says_does',
        'thinks_feels',
        'pains',
        'gains',
        'barriers',
        'decision_criteria',
        'custom_notes',
        'generated_summary',
        'ai_analysis',
        'ai_analysis_meta',
        'is_template',
        'template_key',
    ];

    protected function casts(): array
    {
        return [
            'buying_stage' => BuyingStage::class,
            'sees' => 'array',
            'hears' => 'array',
            'says_does' => 'array',
            'thinks_feels' => 'array',
            'pains' => 'array',
            'gains' => 'array',
            'barriers' => 'array',
            'decision_criteria' => 'array',
            'ai_analysis' => 'array',
            'ai_analysis_meta' => 'array',
            'is_template' => 'boolean',
            'trust' => 'integer',
            'price_focus' => 'integer',
            'risk_aversion' => 'integer',
            'advice_need' => 'integer',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function scripts(): HasMany
    {
        return $this->hasMany(Script::class);
    }

    public function scopeForUser($query, int $userId)
    {
        return $query->where('user_id', $userId)->where('is_template', false);
    }

    public function scopeTemplatesFor($query, int $userId)
    {
        return $query->where('is_template', true)
            ->where(function ($q) use ($userId) {
                $q->whereNull('user_id')
                    ->orWhere('user_id', $userId);
            });
    }

    public function scopePredefined($query)
    {
        return $query->where('is_template', true)->whereNull('user_id');
    }

    /**
     * @return array<int, string>
     */
    public function textsFrom(string $field): array
    {
        return collect($this->$field ?? [])
            ->pluck('text')
            ->filter()
            ->values()
            ->all();
    }

    /**
     * @return array<int, array{text: string, evidence: string}>
     */
    public function topItems(string $field, int $count = 3): array
    {
        return array_slice($this->$field ?? [], 0, $count);
    }

    /**
     * @return array{created_at: string, input: array<string, mixed>, generated: ?array<string, mixed>, ai_analysis: ?array<string, mixed>, ai_analysis_meta: ?array<string, mixed>}
     */
    public function toExportArray(): array
    {
        return [
            'created_at' => $this->created_at->toIso8601String(),
            'input' => $this->only([
                'name', 'persona_name', 'age_range', 'product', 'market',
                'buying_stage', 'data_sources', 'trust', 'price_focus',
                'risk_aversion', 'advice_need', 'sees', 'hears', 'says_does',
                'thinks_feels', 'pains', 'gains', 'barriers', 'decision_criteria',
                'custom_notes',
            ]),
            'generated' => $this->generated_summary ? json_decode($this->generated_summary, true) : null,
            'ai_analysis' => $this->ai_analysis,
            'ai_analysis_meta' => $this->ai_analysis_meta,
        ];
    }

    public static function scoreLabel(int $value): string
    {
        return match (true) {
            $value <= 1 => 'sehr niedrig',
            $value <= 2 => 'niedrig',
            $value <= 3 => 'mittel',
            $value <= 4 => 'hoch',
            default => 'sehr hoch',
        };
    }
}
