<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class AiProviderSetting extends Model
{
    /** @use HasFactory<\Database\Factories\AiProviderSettingFactory> */
    use HasFactory;

    protected $fillable = [
        'provider_slug',
        'is_enabled',
        'default_model',
        'sort_order',
    ];

    protected function casts(): array
    {
        return [
            'is_enabled' => 'boolean',
            'sort_order' => 'integer',
        ];
    }
}
