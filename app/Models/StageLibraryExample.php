<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class StageLibraryExample extends Model
{
    /** @use HasFactory<\Database\Factories\StageLibraryExampleFactory> */
    use HasFactory;

    protected $fillable = [
        'stage_number',
        'speech_type',
        'example_number',
        'block_a',
        'block_b',
        'block_c',
        'block_d',
        'full_text',
        'category',
        'example_context',
        'psychological_layer',
    ];
}
