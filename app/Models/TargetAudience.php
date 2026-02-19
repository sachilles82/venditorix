<?php

namespace App\Models;

use App\Enums\AgeGroup;
use App\Enums\TargetAudienceRole;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class TargetAudience extends Model
{
    /** @use HasFactory<\Database\Factories\TargetAudienceFactory> */
    use HasFactory;

    protected $fillable = [
        'name',
        'role',
        'age_group',
        'description',
        'user_id',
    ];

    protected function casts(): array
    {
        return [
            'role' => TargetAudienceRole::class,
            'age_group' => AgeGroup::class,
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

    public function scopeAvailableFor(Builder $query, User $user): Builder
    {
        return $query->where(function (Builder $q) use ($user) {
            $q->whereNull('user_id')
                ->orWhere('user_id', $user->id);
        });
    }
}
