<?php

namespace App\Models;

use App\Enums\BeliefScope;
use App\Enums\PsychologicalLayer;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class Belief extends Model
{
    /** @use HasFactory<\Database\Factories\BeliefFactory> */
    use HasFactory;

    protected $fillable = [
        'text',
        'scope',
        'psychological_layer',
        'positive_reframe_logic',
        'industry_id',
        'product_id',
        'user_id',
    ];

    protected function casts(): array
    {
        return [
            'scope' => BeliefScope::class,
            'psychological_layer' => PsychologicalLayer::class,
            'positive_reframe_logic' => 'array',
        ];
    }

    /**
     * Check if this belief needs re-enrichment (reframe_version < v2).
     */
    public function needsReframeEnrichment(): bool
    {
        if (empty($this->positive_reframe_logic)) {
            return true;
        }

        return ($this->positive_reframe_logic['reframe_version'] ?? null) !== 'v2';
    }

    /**
     * Get the folk_rule from the reframe logic, if available.
     */
    public function reframeFolkRule(): ?string
    {
        return $this->positive_reframe_logic['folk_rule'] ?? null;
    }

    /**
     * Get the principle from the reframe logic, if available.
     */
    public function reframePrinciple(): ?string
    {
        return $this->positive_reframe_logic['principle'] ?? null;
    }

    public function industry(): BelongsTo
    {
        return $this->belongsTo(Industry::class);
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function scripts(): BelongsToMany
    {
        return $this->belongsToMany(Script::class);
    }

    public function scopeAvailableFor(Builder $query, User $user): Builder
    {
        return $query->where(function (Builder $q) use ($user) {
            $q->whereNull('user_id')
                ->orWhere('user_id', $user->id);
        });
    }

    public function scopeGeneral(Builder $query): Builder
    {
        return $query->where('scope', BeliefScope::General);
    }

    public function scopeForIndustry(Builder $query, int $industryId): Builder
    {
        return $query->where('scope', BeliefScope::Industry)
            ->where('industry_id', $industryId);
    }

    public function scopeForProduct(Builder $query, int $productId): Builder
    {
        return $query->where('scope', BeliefScope::Product)
            ->where('product_id', $productId);
    }
}
