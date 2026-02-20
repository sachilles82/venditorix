<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class AiModelPrice extends Model
{
    /** @use HasFactory<\Database\Factories\AiModelPriceFactory> */
    use HasFactory;

    protected $fillable = [
        'provider_slug',
        'model_slug',
        'input_price_per_1m',
        'output_price_per_1m',
        'cache_read_price_per_1m',
        'cache_write_price_per_1m',
    ];

    protected function casts(): array
    {
        return [
            'input_price_per_1m' => 'decimal:4',
            'output_price_per_1m' => 'decimal:4',
            'cache_read_price_per_1m' => 'decimal:4',
            'cache_write_price_per_1m' => 'decimal:4',
        ];
    }
}
